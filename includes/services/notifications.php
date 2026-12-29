<?php
/** In-app notifications (table `notifications`, one row per recipient). */

function notify_user(int $userId, ?int $noticeId, string $type, string $title, string $message): void
{
    db_exec('INSERT INTO notifications (user_id, notice_id, type, title, message) VALUES (:u, :n, :t, :ti, :m)',
        ['u' => $userId, 'n' => $noticeId, 't' => $type, 'ti' => text_cut($title, 150), 'm' => text_cut($message, 255)]);
}

/** One notification for every active user except $exceptId. */
function notify_active_users(int $noticeId, int $exceptId, string $type, string $title, string $message): void
{
    db_exec("INSERT INTO notifications (user_id, notice_id, type, title, message)
             SELECT u.id, :n, :t, :ti, :m FROM users u WHERE u.status = 'active' AND u.id <> :e",
        ['n' => $noticeId, 't' => $type, 'ti' => text_cut($title, 150), 'm' => text_cut($message, 255), 'e' => $exceptId]);
}

function notify_bookmarkers(int $noticeId, int $exceptId, string $type, string $title, string $message): void
{
    db_exec("INSERT INTO notifications (user_id, notice_id, type, title, message)
             SELECT b.user_id, :n, :t, :ti, :m FROM bookmarks b JOIN users u ON u.id = b.user_id
             WHERE b.notice_id = :n2 AND u.status = 'active' AND b.user_id <> :e",
        ['n' => $noticeId, 't' => $type, 'ti' => text_cut($title, 150), 'm' => text_cut($message, 255), 'n2' => $noticeId, 'e' => $exceptId]);
}

function notify_admins(string $title, string $message): void
{
    foreach (db_all("SELECT id FROM users WHERE role = 'admin' AND status = 'active'") as $a) {
        notify_user((int)$a['id'], null, 'account', $title, $message);
    }
}

function notifications_unread(int $userId): int
{
    return (int)db_val('SELECT COUNT(*) FROM notifications WHERE user_id = :u AND read_at IS NULL', ['u' => $userId]);
}

function notifications_list(array $user, array $src): array
{
    $unreadOnly = in_str($src, 'filter') === 'unread';
    $w = 'user_id = :u' . ($unreadOnly ? ' AND read_at IS NULL' : '');
    $total = (int)db_val("SELECT COUNT(*) FROM notifications WHERE $w", ['u' => (int)$user['id']]);
    $win = page_window(page_params($src, 10), $total);
    $rows = db_all("SELECT id, notice_id, type, title, message, read_at, created_at FROM notifications WHERE $w
                    ORDER BY created_at DESC, id DESC LIMIT :lim OFFSET :off", ['u' => (int)$user['id'], 'lim' => $win['limit'], 'off' => $win['offset']]);
    foreach ($rows as &$r) {
        $r['id'] = (int)$r['id'];
        $r['notice_id'] = $r['notice_id'] === null ? null : (int)$r['notice_id'];
    }
    return ['items' => $rows, 'pagination' => $win['meta'], 'unread' => notifications_unread((int)$user['id'])];
}

function notifications_mark_read(array $user, array $src): void
{
    if (in_flag($src, 'all')) {
        db_exec('UPDATE notifications SET read_at = NOW() WHERE user_id = :u AND read_at IS NULL', ['u' => (int)$user['id']]);
        return;
    }
    $id = in_int($src, 'id');
    if ($id === null) {
        validation_fail(['id' => 'Choose a notification.']);
    }
    db_exec('UPDATE notifications SET read_at = NOW() WHERE id = :id AND user_id = :u AND read_at IS NULL', ['id' => $id, 'u' => (int)$user['id']]);
}
