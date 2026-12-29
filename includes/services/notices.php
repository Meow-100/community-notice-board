<?php
/** Notices and attachments (tables `notices`, `attachments`, `user_notice_views`). */

/** SQL condition for "residents may read this notice now". Uses alias n. */
const NOTICE_VISIBLE = "n.status = 'published' AND n.publish_at IS NOT NULL AND n.publish_at <= NOW() AND (n.expires_at IS NULL OR n.expires_at > NOW())";
const NOTICE_PRIORITIES = ['normal', 'important', 'urgent'];
const NOTICE_STATUSES = ['draft', 'published', 'archived'];

function notice_select_sql(): string
{
    return "SELECT n.id, n.title, SUBSTRING(n.body, 1, 171) AS excerpt_src, n.category_id, c.name AS category_name, c.slug AS category_slug,
        c.colour AS category_colour, n.author_id, a.full_name AS author_name, n.priority, n.status, n.publish_at, n.expires_at,
        n.comments_enabled, n.created_at, n.updated_at, (" . NOTICE_VISIBLE . ") AS is_visible,
        (SELECT COALESCE(SUM(v.view_count), 0) FROM user_notice_views v WHERE v.notice_id = n.id) AS views,
        (SELECT COUNT(*) FROM comments m WHERE m.notice_id = n.id AND m.status = 'approved') AS comment_count,
        (SELECT COUNT(*) FROM attachments t WHERE t.notice_id = n.id) AS attachment_count,
        (SELECT COUNT(*) FROM bookmarks b WHERE b.notice_id = n.id AND b.user_id = :viewer) AS bookmarked
        FROM notices n JOIN categories c ON c.id = n.category_id JOIN users a ON a.id = n.author_id";
}

/** Turns a joined database row into the JSON shape documented in docs/api.md. */
function notice_shape(array $r): array
{
    $excerpt = $r['excerpt_src'];
    unset($r['excerpt_src'], $r['is_visible']);
    $r['excerpt'] = text_len($excerpt) > 170 ? rtrim(text_cut($excerpt, 167)) . '…' : $excerpt;
    foreach (['id', 'category_id', 'author_id', 'comments_enabled', 'views', 'comment_count', 'attachment_count'] as $k) {
        $r[$k] = (int)$r[$k];
    }
    $r['bookmarked'] = (int)$r['bookmarked'] > 0;
    return $r;
}

function notice_can_manage(array $user, array $notice): bool
{
    return $user['role'] === 'admin' || ($user['role'] === 'manager' && (int)$notice['author_id'] === (int)$user['id']);
}

function notices_list(?array $user, array $src): array
{
    $scope = in_str($src, 'scope') === 'manage' ? 'manage' : 'public';
    $where = [];
    $p = [];
    if ($scope === 'manage') {
        if ($user === null || !in_array($user['role'], ['manager', 'admin'], true)) {
            api_fail($user === null ? 401 : 403, $user === null ? 'Please log in to continue.' : 'You do not have permission to do that.');
        }
        if ($user['role'] === 'manager') { $where[] = 'n.author_id = :author'; $p['author'] = (int)$user['id']; }
        if (in_array(($st = in_str($src, 'status')), NOTICE_STATUSES, true)) { $where[] = 'n.status = :status'; $p['status'] = $st; }
    } else {
        $where[] = '(' . NOTICE_VISIBLE . ')';
    }
    if (in_flag($src, 'bookmarked')) {
        if ($user === null) {
            api_fail(401, 'Please log in to continue.');
        }
        $where[] = 'EXISTS (SELECT 1 FROM bookmarks bm WHERE bm.notice_id = n.id AND bm.user_id = :bmuser)';
        $p['bmuser'] = (int)$user['id'];
    }
    if (($q = in_str($src, 'q')) !== '') {
        $where[] = "(n.title LIKE :q1 ESCAPE '!' OR n.body LIKE :q2 ESCAPE '!')";
        $p['q1'] = $p['q2'] = '%' . like_escape($q) . '%';
    }
    if (($cat = in_int($src, 'category_id')) !== null) { $where[] = 'n.category_id = :cat'; $p['cat'] = $cat; }
    if (in_array(($pr = in_str($src, 'priority')), NOTICE_PRIORITIES, true)) { $where[] = 'n.priority = :prio'; $p['prio'] = $pr; }
    if (($from = in_str($src, 'from')) !== '' && valid_date($from)) { $where[] = 'DATE(COALESCE(n.publish_at, n.created_at)) >= :dfrom'; $p['dfrom'] = $from; }
    if (($to = in_str($src, 'to')) !== '' && valid_date($to)) { $where[] = 'DATE(COALESCE(n.publish_at, n.created_at)) <= :dto'; $p['dto'] = $to; }
    $w = $where ? implode(' AND ', $where) : '1=1';

    $date = 'COALESCE(n.publish_at, n.created_at)';
    $order = [
        'oldest'   => "$date ASC, n.id ASC",
        'priority' => "FIELD(n.priority, 'urgent', 'important', 'normal'), $date DESC, n.id DESC",
        'views'    => "views DESC, $date DESC, n.id DESC",
    ][in_str($src, 'sort')] ?? "$date DESC, n.id DESC";

    $total = (int)db_val("SELECT COUNT(*) FROM notices n WHERE $w", $p);
    $default = $scope === 'public' ? max(1, (int)setting('notices_per_page', '9')) : 10;
    $win = page_window(page_params($src, $default), $total);
    $rows = db_all(notice_select_sql() . " WHERE $w ORDER BY $order LIMIT :lim OFFSET :off",
        $p + ['viewer' => $user ? (int)$user['id'] : null, 'lim' => $win['limit'], 'off' => $win['offset']]);
    return ['items' => array_map('notice_shape', $rows), 'pagination' => $win['meta']];
}

function notice_attachments(int $noticeId): array
{
    $rows = db_all('SELECT id, original_name, mime_type, file_size FROM attachments WHERE notice_id = :n ORDER BY id', ['n' => $noticeId]);
    foreach ($rows as &$a) {
        $a['id'] = (int)$a['id'];
        $a['file_size'] = (int)$a['file_size'];
        $a['url'] = url('download.php?id=' . $a['id']);
    }
    return $rows;
}

function notice_fetch(int $id, ?array $user): ?array
{
    return db_one(notice_select_sql() . ' WHERE n.id = :id', ['id' => $id, 'viewer' => $user ? (int)$user['id'] : null]);
}

/** Full notice for the detail page. $track = count this as a view (logged-in users only, published notices only). */
function notice_get(?array $user, array $src): array
{
    $id = in_int($src, 'id');
    $row = $id === null ? null : notice_fetch($id, $user);
    $staff = $row !== null && $user !== null && notice_can_manage($user, $row);
    if ($row === null || (!(int)$row['is_visible'] && !$staff)) {
        api_fail(404, 'This notice was not found. It may have been removed or expired.');
    }
    if ($user !== null && (int)$row['is_visible'] && ($src['track'] ?? '1') !== '0') {
        db_exec('INSERT INTO user_notice_views (user_id, notice_id, view_count) VALUES (:u, :n, 1)
                 ON DUPLICATE KEY UPDATE view_count = view_count + 1, last_viewed_at = NOW()', ['u' => (int)$user['id'], 'n' => $id]);
        $row = notice_fetch($id, $user);
    }
    $body = (string)db_val('SELECT body FROM notices WHERE id = :id', ['id' => $id]);
    $isVisible = (int)$row['is_visible'] === 1;
    $notice = notice_shape($row);
    $notice['body'] = $body;
    $notice['attachments'] = notice_attachments($id);
    $notice['can_comment'] = $user !== null && $isVisible && $notice['comments_enabled'] === 1;
    $notice['can_edit'] = $user !== null && notice_can_manage($user, $notice);
    return ['notice' => $notice];
}

/* ---------- attachments ---------- */

/** Reorders $_FILES['attachments'] into a list of single-file arrays, skipping empty slots. */
function uploaded_files(string $field): array
{
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) {
        return [];
    }
    $out = [];
    foreach ($_FILES[$field]['name'] as $i => $name) {
        if ($_FILES[$field]['error'][$i] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $out[] = ['name' => (string)$name, 'tmp_name' => $_FILES[$field]['tmp_name'][$i], 'size' => (int)$_FILES[$field]['size'][$i], 'error' => $_FILES[$field]['error'][$i]];
    }
    return $out;
}

/**
 * Checks one uploaded file. Returns [extension, mime type] or an error string.
 * The type is read from the file contents (finfo), not from the name or the browser's claim.
 */
function check_upload(array $f)
{
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) { return $f['name'] . ' is larger than the server allows.'; }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) { return $f['name'] . ' could not be uploaded. Please try again.'; }
    $maxMb = max(1, (int)setting('max_upload_mb', '5'));
    if ($f['size'] <= 0 || $f['size'] > $maxMb * 1048576) { return $f['name'] . ' is larger than ' . $maxMb . ' MB.'; }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $allowed = allowed_upload_types();
    if (!in_array($ext, $allowed, true)) { return $f['name'] . ': only ' . strtoupper(implode(', ', $allowed)) . ' files are allowed.'; }
    $map = ['pdf' => ['application/pdf'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png']];
    if (!class_exists('finfo')) { return 'File checking is not available on this server (enable the PHP fileinfo extension).'; }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!in_array($mime, $map[$ext], true)) { return $f['name'] . ' does not look like a real ' . strtoupper($ext) . ' file.'; }
    return [$ext, $mime];
}

function clean_filename(string $name): string
{
    $name = basename(str_replace('\\', '/', $name));
    $name = preg_replace('/[\x00-\x1F\x7F<>:"|?*]+/', '', $name);
    return text_cut($name === '' ? 'file' : $name, 255);
}

function remove_stored_files(array $storedNames): void
{
    foreach ($storedNames as $n) {
        $path = UPLOAD_DIR . '/' . basename($n);
        if (is_file($path)) { @unlink($path); }
    }
}

/* ---------- create, update, status, delete ---------- */

/**
 * Creates (no id) or updates (id) a notice with its attachments, in one transaction.
 * Returns ['id' => int, 'created' => bool, 'status' => string].
 */
function notice_save(array $user, array $in, array $files): array
{
    $id = in_int($in, 'id');
    $existing = null;
    if (in_str($in, 'id') !== '' && $id === null) {
        api_fail(404, 'Notice not found.');
    }
    if ($id !== null) {
        $existing = db_one('SELECT id, author_id, status, category_id, publish_at FROM notices WHERE id = :id', ['id' => $id]);
        if ($existing === null) {
            api_fail(404, 'Notice not found.');
        }
        if (!notice_can_manage($user, $existing)) {
            api_fail(403, 'You can only edit your own notices.');
        }
    }
    $title = in_str($in, 'title');
    $body = in_str($in, 'body');
    $catId = in_int($in, 'category_id');
    $priority = in_str($in, 'priority');
    $status = in_str($in, 'status');
    $errors = [];
    if (text_len($title) < 3 || text_len($title) > 150) { $errors['title'] = 'Enter a title of 3 to 150 characters.'; }
    if (text_len($body) < 10) { $errors['body'] = 'Write at least 10 characters.'; }
    elseif (text_len($body) > 5000) { $errors['body'] = 'Keep the message under 5000 characters.'; }
    $cat = $catId === null ? null : db_one('SELECT id, is_active FROM categories WHERE id = :id', ['id' => $catId]);
    if ($cat === null || (!(int)$cat['is_active'] && !($existing && (int)$existing['category_id'] === $catId))) { $errors['category_id'] = 'Choose an active category.'; }
    if (!in_array($priority, NOTICE_PRIORITIES, true)) { $errors['priority'] = 'Choose a priority.'; }
    if (!in_array($status, NOTICE_STATUSES, true)) { $errors['status'] = 'Choose a status.'; }

    $publishAt = null;
    $expiresAt = null;
    if (in_str($in, 'publish_at') !== '' && ($publishAt = parse_datetime(in_str($in, 'publish_at'))) === null) { $errors['publish_at'] = 'Enter a valid date and time.'; }
    if (in_str($in, 'expires_at') !== '' && ($expiresAt = parse_datetime(in_str($in, 'expires_at'))) === null) { $errors['expires_at'] = 'Enter a valid date and time.'; }
    if ($status === 'published' && $publishAt === null && !isset($errors['publish_at'])) { $publishAt = db_now(); }
    if ($publishAt !== null && $expiresAt !== null && $expiresAt <= $publishAt) { $errors['expires_at'] = 'Expiry must be after the publish date.'; }

    $haveFiles = $existing ? (int)db_val('SELECT COUNT(*) FROM attachments WHERE notice_id = :n', ['n' => (int)$existing['id']]) : 0;
    if (count($files) + $haveFiles > MAX_ATTACHMENTS) { $errors['attachments[]'] = 'A notice can have at most ' . MAX_ATTACHMENTS . ' attachments.'; }
    $checked = [];
    if (!isset($errors['attachments[]'])) {
        foreach ($files as $f) {
            $r = check_upload($f);
            if (is_string($r)) { $errors['attachments[]'] = $r; break; }
            $checked[] = [$f, $r[0], $r[1]];
        }
    }
    if ($errors) {
        validation_fail($errors);
    }

    $nowStr = db_now();
    $moved = [];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $params = ['c' => $catId, 't' => $title, 'b' => $body, 'p' => $priority, 's' => $status, 'pa' => $publishAt, 'ea' => $expiresAt, 'ce' => in_flag($in, 'comments_enabled')];
        if ($existing) {
            db_exec('UPDATE notices SET category_id = :c, title = :t, body = :b, priority = :p, status = :s, publish_at = :pa, expires_at = :ea, comments_enabled = :ce WHERE id = :id',
                $params + ['id' => (int)$existing['id']]);
            $noticeId = (int)$existing['id'];
        } else {
            $noticeId = db_insert('INSERT INTO notices (category_id, author_id, title, body, priority, status, publish_at, expires_at, comments_enabled)
                                   VALUES (:c, :a, :t, :b, :p, :s, :pa, :ea, :ce)', $params + ['a' => (int)$user['id']]);
        }
        foreach ($checked as [$f, $ext, $mime]) {
            $stored = bin2hex(random_bytes(16)) . '.' . $ext;
            if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $stored)) {
                throw new RuntimeException('Could not store the uploaded file.');
            }
            $moved[] = $stored;
            db_exec('INSERT INTO attachments (notice_id, uploaded_by, original_name, stored_name, mime_type, file_size) VALUES (:n, :u, :o, :s, :m, :z)',
                ['n' => $noticeId, 'u' => (int)$user['id'], 'o' => clean_filename($f['name']), 's' => $stored, 'm' => $mime, 'z' => $f['size']]);
        }
        $wasPublished = $existing && $existing['status'] === 'published';
        $liveNow = $status === 'published' && $publishAt !== null && $publishAt <= $nowStr;
        if ($liveNow && !$wasPublished) {
            notify_active_users($noticeId, (int)$user['id'], 'new_notice', $priority === 'urgent' ? 'New urgent notice' : 'New notice', $title);
        } elseif ($liveNow && $wasPublished) {
            notify_bookmarkers($noticeId, (int)$user['id'], 'notice_updated', 'Notice updated', $title . ' was updated.');
        }
        audit_log((int)$user['id'], $existing ? 'notice.update' : 'notice.create', 'notice', $noticeId, ($existing ? 'Updated ' : 'Created ') . $title);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        remove_stored_files($moved);
        throw $e;
    }
    return ['id' => $noticeId, 'created' => $existing === null, 'status' => $status];
}

function notice_set_status(array $user, array $in): string
{
    $id = in_int($in, 'id');
    $n = $id === null ? null : db_one('SELECT id, author_id, title, status, publish_at, priority FROM notices WHERE id = :id', ['id' => $id]);
    if ($n === null) {
        api_fail(404, 'Notice not found.');
    }
    if (!notice_can_manage($user, $n)) {
        api_fail(403, 'You can only change your own notices.');
    }
    $status = in_str($in, 'status');
    if (!in_array($status, NOTICE_STATUSES, true)) {
        validation_fail(['status' => 'Choose a status.']);
    }
    $publishAt = $n['publish_at'];
    if ($status === 'published' && $publishAt === null) {
        $publishAt = db_now();
    }
    db_exec('UPDATE notices SET status = :s, publish_at = :pa WHERE id = :id', ['s' => $status, 'pa' => $publishAt, 'id' => $id]);
    if ($status === 'published' && $n['status'] !== 'published' && $publishAt <= db_now()) {
        notify_active_users($id, (int)$user['id'], 'new_notice', $n['priority'] === 'urgent' ? 'New urgent notice' : 'New notice', $n['title']);
    }
    audit_log((int)$user['id'], 'notice.status', 'notice', $id, 'Set "' . $n['title'] . '" to ' . $status);
    return $status;
}

function notice_delete(array $user, array $in): void
{
    $id = in_int($in, 'id');
    $n = $id === null ? null : db_one('SELECT id, author_id, title FROM notices WHERE id = :id', ['id' => $id]);
    if ($n === null) {
        api_fail(404, 'Notice not found.');
    }
    if (!notice_can_manage($user, $n)) {
        api_fail(403, 'You can only delete your own notices.');
    }
    $files = array_column(db_all('SELECT stored_name FROM attachments WHERE notice_id = :id', ['id' => $id]), 'stored_name');
    db_exec('DELETE FROM notices WHERE id = :id', ['id' => $id]);   // comments, attachments, views, bookmarks, notifications cascade
    remove_stored_files($files);
    audit_log((int)$user['id'], 'notice.delete', 'notice', $id, 'Deleted ' . $n['title']);
}

function attachment_delete(array $user, array $in): void
{
    $id = in_int($in, 'id');
    $a = $id === null ? null : db_one('SELECT a.id, a.stored_name, a.original_name, n.author_id FROM attachments a JOIN notices n ON n.id = a.notice_id WHERE a.id = :id', ['id' => $id]);
    if ($a === null) {
        api_fail(404, 'Attachment not found.');
    }
    if (!notice_can_manage($user, $a)) {
        api_fail(403, 'You can only edit your own notices.');
    }
    db_exec('DELETE FROM attachments WHERE id = :id', ['id' => $id]);
    remove_stored_files([$a['stored_name']]);
    audit_log((int)$user['id'], 'attachment.delete', 'attachment', $id, 'Removed ' . $a['original_name']);
}
