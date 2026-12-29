<?php
/** Comments (table `comments`). */

const COMMENT_STATUSES = ['pending', 'approved', 'hidden'];

function comment_select_sql(): string
{
    return "SELECT m.id, m.notice_id, n.title AS notice_title, m.user_id, u.full_name AS user_name, u.role AS user_role,
        m.body, m.status, m.created_at, (m.user_id = :viewer) AS is_mine
        FROM comments m JOIN notices n ON n.id = m.notice_id JOIN users u ON u.id = m.user_id";
}

function comment_shape(array $r): array
{
    foreach (['id', 'notice_id', 'user_id'] as $k) { $r[$k] = (int)$r[$k]; }
    $r['is_mine'] = (int)$r['is_mine'] === 1;
    return $r;
}

function comments_list(?array $user, array $src): array
{
    $viewer = $user ? (int)$user['id'] : 0;
    if (in_str($src, 'scope') === 'manage') {
        if ($user === null || !in_array($user['role'], ['manager', 'admin'], true)) {
            api_fail($user === null ? 401 : 403, $user === null ? 'Please log in to continue.' : 'You do not have permission to do that.');
        }
        $own = $user['role'] === 'manager' ? ' AND n.author_id = :author' : '';
        $ownP = $user['role'] === 'manager' ? ['author' => $viewer] : [];
        $counts = ['all' => 0, 'pending' => 0, 'approved' => 0, 'hidden' => 0];
        foreach (db_all("SELECT m.status, COUNT(*) c FROM comments m JOIN notices n ON n.id = m.notice_id WHERE 1=1 $own GROUP BY m.status", $ownP) as $r) {
            $counts[$r['status']] = (int)$r['c'];
            $counts['all'] += (int)$r['c'];
        }
        $where = ['1=1'];
        $p = $ownP;
        if (in_array(($st = in_str($src, 'status')), COMMENT_STATUSES, true)) { $where[] = 'm.status = :st'; $p['st'] = $st; }
        if (($q = in_str($src, 'q')) !== '') {
            $where[] = "(m.body LIKE :q1 ESCAPE '!' OR u.full_name LIKE :q2 ESCAPE '!' OR n.title LIKE :q3 ESCAPE '!')";
            $p['q1'] = $p['q2'] = $p['q3'] = '%' . like_escape($q) . '%';
        }
        $w = implode(' AND ', $where) . $own;
        $total = (int)db_val("SELECT COUNT(*) FROM comments m JOIN notices n ON n.id = m.notice_id JOIN users u ON u.id = m.user_id WHERE $w", $p);
        $win = page_window(page_params($src, 10), $total);
        $rows = db_all(comment_select_sql() . " WHERE $w ORDER BY m.created_at DESC, m.id DESC LIMIT :lim OFFSET :off",
            $p + ['viewer' => $viewer, 'lim' => $win['limit'], 'off' => $win['offset']]);
        return ['items' => array_map('comment_shape', $rows), 'pagination' => $win['meta'], 'counts' => $counts];
    }
    $noticeId = in_int($src, 'notice_id');
    $n = $noticeId === null ? null : db_one('SELECT n.id, n.author_id, (' . NOTICE_VISIBLE . ') AS is_visible FROM notices n WHERE n.id = :id', ['id' => $noticeId]);
    if ($n === null || (!(int)$n['is_visible'] && !($user && notice_can_manage($user, $n)))) {
        api_fail(404, 'Notice not found.');
    }
    $w = "m.notice_id = :nid AND (m.status = 'approved' OR (m.user_id = :me AND m.status = 'pending'))";
    $total = (int)db_val("SELECT COUNT(*) FROM comments m WHERE $w", ['nid' => $noticeId, 'me' => $viewer]);
    $win = page_window(page_params($src, 10), $total);
    $rows = db_all(comment_select_sql() . " WHERE $w ORDER BY m.created_at ASC, m.id ASC LIMIT :lim OFFSET :off",
        ['viewer' => $viewer, 'nid' => $noticeId, 'me' => $viewer, 'lim' => $win['limit'], 'off' => $win['offset']]);
    return ['items' => array_map('comment_shape', $rows), 'pagination' => $win['meta']];
}

/** Returns [comment array, message]. */
function comment_create(array $user, array $in): array
{
    $noticeId = in_int($in, 'notice_id');
    $n = $noticeId === null ? null : db_one('SELECT n.id, n.title, n.author_id, n.comments_enabled, (' . NOTICE_VISIBLE . ') AS is_visible FROM notices n WHERE n.id = :id', ['id' => $noticeId]);
    if ($n === null || !(int)$n['is_visible']) {
        api_fail(404, 'Notice not found.');
    }
    if (!(int)$n['comments_enabled']) {
        api_fail(403, 'Comments are turned off for this notice.');
    }
    $body = in_str($in, 'body');
    if ($body === '') { validation_fail(['body' => 'Write a comment first.']); }
    if (text_len($body) > 1000) { validation_fail(['body' => 'Keep comments under 1000 characters.']); }
    $pending = setting_flag('comment_moderation');
    $id = db_insert('INSERT INTO comments (notice_id, user_id, body, status) VALUES (:n, :u, :b, :s)',
        ['n' => $noticeId, 'u' => (int)$user['id'], 'b' => $body, 's' => $pending ? 'pending' : 'approved']);
    if ((int)$n['author_id'] !== (int)$user['id']) {
        notify_user((int)$n['author_id'], $noticeId, 'new_comment', $pending ? 'Comment awaiting review' : 'New comment', $user['full_name'] . ' commented on "' . $n['title'] . '".');
    }
    audit_log((int)$user['id'], 'comment.create', 'comment', $id, 'Commented on ' . $n['title']);
    $row = db_one(comment_select_sql() . ' WHERE m.id = :id', ['viewer' => (int)$user['id'], 'id' => $id]);
    return [comment_shape($row), $pending ? 'Your comment was sent and will appear after review.' : 'Comment posted.'];
}

/** Returns [message, data]. */
function comment_moderate(array $user, array $in): array
{
    $id = in_int($in, 'id');
    $c = $id === null ? null : db_one('SELECT m.id, m.status, n.author_id FROM comments m JOIN notices n ON n.id = m.notice_id WHERE m.id = :id', ['id' => $id]);
    if ($c === null) {
        api_fail(404, 'Comment not found.');
    }
    if ($user['role'] === 'manager' && (int)$c['author_id'] !== (int)$user['id']) {
        api_fail(403, 'You can only moderate comments on your own notices.');
    }
    $action = in_str($in, 'action');
    if (!in_array($action, ['approve', 'hide', 'delete'], true)) {
        validation_fail(['action' => 'Unknown action.']);
    }
    if ($action === 'delete') {
        db_exec('DELETE FROM comments WHERE id = :id', ['id' => $id]);
        audit_log((int)$user['id'], 'comment.delete', 'comment', $id, 'Deleted a comment');
        return ['Comment deleted.', []];
    }
    $status = $action === 'approve' ? 'approved' : 'hidden';
    db_exec('UPDATE comments SET status = :s, moderated_by = :u, moderated_at = NOW() WHERE id = :id', ['s' => $status, 'u' => (int)$user['id'], 'id' => $id]);
    audit_log((int)$user['id'], 'comment.' . $action, 'comment', $id, ($action === 'approve' ? 'Approved' : 'Hid') . ' a comment');
    return [$action === 'approve' ? 'Comment approved.' : 'Comment hidden.', ['status' => $status]];
}
