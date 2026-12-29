<?php
/** Dashboard numbers for the three dashboards. */

function dashboard_notices(string $where, array $p, string $order, int $limit, ?array $user): array
{
    $rows = db_all(notice_select_sql() . " WHERE $where ORDER BY $order LIMIT $limit", $p + ['viewer' => $user ? (int)$user['id'] : null]);
    return array_map('notice_shape', $rows);
}

function dashboard_stats(array $user, array $src): array
{
    $scope = in_str($src, 'scope');
    $uid = (int)$user['id'];
    $date = 'COALESCE(n.publish_at, n.created_at)';
    if ($scope === 'resident') {
        return [
            'bookmarks' => (int)db_val('SELECT COUNT(*) FROM bookmarks WHERE user_id = :u', ['u' => $uid]),
            'unread' => notifications_unread($uid),
            'notices_viewed' => (int)db_val('SELECT COUNT(*) FROM user_notice_views WHERE user_id = :u', ['u' => $uid]),
            'comments' => (int)db_val('SELECT COUNT(*) FROM comments WHERE user_id = :u', ['u' => $uid]),
            'latest' => dashboard_notices(NOTICE_VISIBLE, [], "$date DESC, n.id DESC", 4, $user),
            'urgent' => dashboard_notices(NOTICE_VISIBLE . " AND n.priority = 'urgent'", [], "$date DESC, n.id DESC", 2, $user),
        ];
    }
    if ($scope === 'manager') {
        if (!in_array($user['role'], ['manager', 'admin'], true)) {
            api_fail(403, 'You do not have permission to do that.');
        }
        $mgr = $user['role'] === 'manager';
        $own = $mgr ? 'n.author_id = :a' : '1=1';
        $p = $mgr ? ['a' => $uid] : [];
        $by = [];
        foreach (db_all("SELECT n.status, COUNT(*) c FROM notices n WHERE $own GROUP BY n.status", $p) as $r) { $by[$r['status']] = (int)$r['c']; }
        $cm = [];
        foreach (db_all("SELECT m.status, COUNT(*) c FROM comments m JOIN notices n ON n.id = m.notice_id WHERE $own GROUP BY m.status", $p) as $r) { $cm[$r['status']] = (int)$r['c']; }
        $pending = db_all(comment_select_sql() . " WHERE m.status = 'pending' AND $own ORDER BY m.created_at DESC LIMIT 5", $p + ['viewer' => $uid]);
        return [
            'published' => $by['published'] ?? 0, 'drafts' => $by['draft'] ?? 0, 'archived' => $by['archived'] ?? 0,
            'views' => (int)db_val("SELECT COALESCE(SUM(v.view_count), 0) FROM user_notice_views v JOIN notices n ON n.id = v.notice_id WHERE $own", $p),
            'comments' => array_sum($cm), 'pending_comments' => $cm['pending'] ?? 0,
            'recent_notices' => dashboard_notices($own, $p, 'n.updated_at DESC, n.id DESC', 5, $user),
            'pending_list' => array_map('comment_shape', $pending),
            'top_notices' => dashboard_notices($own . " AND n.status = 'published'", $p, 'views DESC, n.id DESC', 4, $user),
        ];
    }
    if ($user['role'] !== 'admin') {
        api_fail(403, 'You do not have permission to do that.');
    }
    $count = function (string $table) {
        $o = [];
        foreach (db_all("SELECT status, COUNT(*) c FROM $table GROUP BY status") as $r) { $o[$r['status']] = (int)$r['c']; }
        return $o;
    };
    $us = $count('users'); $ns = $count('notices'); $cs = $count('comments');
    $pendingUsers = array_map('user_public', db_all('SELECT ' . USER_COLUMNS . " FROM users WHERE status = 'pending' ORDER BY created_at DESC LIMIT 5"));
    $activity = db_all('SELECT l.id, l.user_id, l.action, l.entity_type, l.entity_id, l.description, l.ip_address, l.created_at,
        COALESCE(u.full_name, \'System / visitor\') AS user_name FROM audit_logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.created_at DESC, l.id DESC LIMIT 7');
    $cats = db_all("SELECT c.name, c.colour, (SELECT COUNT(*) FROM notices n WHERE n.category_id = c.id AND n.status = 'published') AS count FROM categories c ORDER BY count DESC, c.name");
    foreach ($cats as &$c) { $c['count'] = (int)$c['count']; }
    return [
        'users' => ['total' => array_sum($us), 'active' => $us['active'] ?? 0, 'pending' => $us['pending'] ?? 0, 'suspended' => $us['suspended'] ?? 0],
        'notices' => ['published' => $ns['published'] ?? 0, 'draft' => $ns['draft'] ?? 0, 'archived' => $ns['archived'] ?? 0, 'total' => array_sum($ns)],
        'comments' => ['approved' => $cs['approved'] ?? 0, 'pending' => $cs['pending'] ?? 0, 'hidden' => $cs['hidden'] ?? 0],
        'views' => (int)db_val('SELECT COALESCE(SUM(view_count), 0) FROM user_notice_views'),
        'by_category' => $cats, 'pending_users' => $pendingUsers, 'recent_activity' => $activity,
    ];
}
