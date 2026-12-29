<?php
/** Audit trail (table `audit_logs`). */

function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';   // X-Forwarded-For is deliberately ignored: clients can fake it
    return substr((string)$ip, 0, 45);
}

function audit_log(?int $userId, string $action, ?string $entityType, ?int $entityId, string $description): void
{
    db_exec('INSERT INTO audit_logs (user_id, action, entity_type, entity_id, description, ip_address) VALUES (:u, :a, :t, :i, :d, :ip)', [
        'u' => $userId, 'a' => substr($action, 0, 60), 't' => $entityType, 'i' => $entityId, 'd' => text_cut($description, 255), 'ip' => client_ip(),
    ]);
}

function audit_list(array $src): array
{
    $where = ['1=1'];
    $p = [];
    if (($q = in_str($src, 'q')) !== '') {
        $where[] = "(l.description LIKE :q1 ESCAPE '!' OR l.action LIKE :q2 ESCAPE '!' OR u.full_name LIKE :q3 ESCAPE '!')";
        $p['q1'] = $p['q2'] = $p['q3'] = '%' . like_escape($q) . '%';
    }
    if (($a = in_str($src, 'action')) !== '') { $where[] = 'l.action = :action'; $p['action'] = $a; }
    if (($uid = in_int($src, 'user_id')) !== null) { $where[] = 'l.user_id = :uid'; $p['uid'] = $uid; }
    if (($from = in_str($src, 'from')) !== '' && valid_date($from)) { $where[] = 'DATE(l.created_at) >= :from'; $p['from'] = $from; }
    if (($to = in_str($src, 'to')) !== '' && valid_date($to)) { $where[] = 'DATE(l.created_at) <= :to'; $p['to'] = $to; }
    $w = implode(' AND ', $where);

    $total = (int)db_val("SELECT COUNT(*) FROM audit_logs l LEFT JOIN users u ON u.id = l.user_id WHERE $w", $p);
    $win = page_window(page_params($src, 15), $total);
    $rows = db_all("SELECT l.id, l.user_id, COALESCE(u.full_name, 'System / visitor') AS user_name, l.action, l.entity_type, l.entity_id, l.description, l.ip_address, l.created_at
        FROM audit_logs l LEFT JOIN users u ON u.id = l.user_id WHERE $w ORDER BY l.created_at DESC, l.id DESC LIMIT :lim OFFSET :off",
        $p + ['lim' => $win['limit'], 'off' => $win['offset']]);
    foreach ($rows as &$r) {
        $r['id'] = (int)$r['id'];
        $r['user_id'] = $r['user_id'] === null ? null : (int)$r['user_id'];
        $r['entity_id'] = $r['entity_id'] === null ? null : (int)$r['entity_id'];
    }
    return [
        'items' => $rows, 'pagination' => $win['meta'],
        'actions' => array_column(db_all('SELECT DISTINCT action FROM audit_logs ORDER BY action'), 'action'),
        'users' => array_map(function ($u) { return ['id' => (int)$u['id'], 'full_name' => $u['full_name']]; }, db_all('SELECT id, full_name FROM users ORDER BY full_name')),
    ];
}
