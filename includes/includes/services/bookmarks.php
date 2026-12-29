<?php
/** Bookmarks (table `bookmarks`). */

/** Adds or removes the bookmark. Returns true when the notice is now bookmarked. */
function bookmark_toggle(array $user, array $in): bool
{
    $noticeId = in_int($in, 'notice_id');
    $notice = $noticeId === null ? null : db_one('SELECT n.id, (' . NOTICE_VISIBLE . ') AS is_visible FROM notices n WHERE n.id = :id', ['id' => $noticeId]);
    if ($notice === null) {
        api_fail(404, 'Notice not found.');
    }
    $removed = db_exec('DELETE FROM bookmarks WHERE user_id = :u AND notice_id = :n', ['u' => (int)$user['id'], 'n' => $noticeId]);
    if ($removed > 0) {
        return false;
    }
    if (!(int)$notice['is_visible']) {
        api_fail(404, 'Notice not found.');
    }
    try {
        db_exec('INSERT INTO bookmarks (user_id, notice_id) VALUES (:u, :n)', ['u' => (int)$user['id'], 'n' => $noticeId]);
    } catch (PDOException $e) {
        if ($e->getCode() !== '23000') {   // 23000 = a double click already added it
            throw $e;
        }
    }
    return true;
}
