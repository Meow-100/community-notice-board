<?php
/** Registration, profile and user management (table `users`). */

function register_user(array $in): array
{
    if (!setting_flag('allow_registration')) {
        api_fail(403, 'Registration is currently closed.');
    }
    $name = in_str($in, 'full_name');
    $email = strtolower(in_str($in, 'email'));
    $pw = is_string($in['password'] ?? null) ? $in['password'] : '';
    $phone = in_str($in, 'phone');
    $unit = in_str($in, 'unit_address');
    $errors = [];
    if (text_len($name) < 2 || text_len($name) > 100) { $errors['full_name'] = 'Enter your full name (2 to 100 characters).'; }
    if (!valid_email($email)) { $errors['email'] = 'Enter a valid email address.'; }
    elseif (db_val('SELECT 1 FROM users WHERE email = :e', ['e' => $email])) { $errors['email'] = 'An account with this email already exists.'; }
    if (($pp = password_problem($pw)) !== null) { $errors['password'] = $pp; }
    elseif ($pw !== ($in['password_confirm'] ?? null)) { $errors['password_confirm'] = 'Passwords do not match.'; }
    if ($phone !== '' && !valid_phone($phone)) { $errors['phone'] = 'Use digits, spaces, + or - only (7 to 20 characters).'; }
    if (text_len($unit) > 150) { $errors['unit_address'] = 'Keep this under 150 characters.'; }
    if ($errors) {
        validation_fail($errors);
    }
    $needsApproval = setting_flag('require_user_approval');
    try {
        $id = db_insert('INSERT INTO users (full_name, email, password_hash, role, status, phone, unit_address) VALUES (:n, :e, :h, \'resident\', :s, :p, :u)', [
            'n' => $name, 'e' => $email, 'h' => password_hash($pw, PASSWORD_DEFAULT), 's' => $needsApproval ? 'pending' : 'active',
            'p' => $phone === '' ? null : $phone, 'u' => $unit === '' ? null : $unit,
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {   // two people registering the same email at once
            validation_fail(['email' => 'An account with this email already exists.']);
        }
        throw $e;
    }
    audit_log($id, 'auth.register', 'user', $id, $name . ' registered');
    if ($needsApproval) {
        notify_admins('New registration', $name . ' has registered and is awaiting approval.');
    } else {
        notify_user($id, null, 'account', 'Welcome', 'Your resident account is ready to use.');
    }
    return db_one('SELECT ' . USER_COLUMNS . ' FROM users WHERE id = :id', ['id' => $id]);
}

function profile_update(array $user, array $in): array
{
    $name = in_str($in, 'full_name');
    $phone = in_str($in, 'phone');
    $unit = in_str($in, 'unit_address');
    $errors = [];
    if (text_len($name) < 2 || text_len($name) > 100) { $errors['full_name'] = 'Enter your full name (2 to 100 characters).'; }
    if ($phone !== '' && !valid_phone($phone)) { $errors['phone'] = 'Use digits, spaces, + or - only (7 to 20 characters).'; }
    if (text_len($unit) > 150) { $errors['unit_address'] = 'Keep this under 150 characters.'; }
    if ($errors) {
        validation_fail($errors);
    }
    db_exec('UPDATE users SET full_name = :n, phone = :p, unit_address = :u WHERE id = :id',
        ['n' => $name, 'p' => $phone === '' ? null : $phone, 'u' => $unit === '' ? null : $unit, 'id' => (int)$user['id']]);
    audit_log((int)$user['id'], 'profile.update', 'user', (int)$user['id'], 'Updated profile');
    return db_one('SELECT ' . USER_COLUMNS . ' FROM users WHERE id = :id', ['id' => (int)$user['id']]);
}

function profile_change_password(array $user, array $in): void
{
    $cur = is_string($in['current_password'] ?? null) ? $in['current_password'] : '';
    $new = is_string($in['new_password'] ?? null) ? $in['new_password'] : '';
    $errors = [];
    $hash = (string)db_val('SELECT password_hash FROM users WHERE id = :id', ['id' => (int)$user['id']]);
    if ($cur === '' || !password_verify($cur, $hash)) { $errors['current_password'] = 'Current password is incorrect.'; }
    if (($pp = password_problem($new)) !== null) { $errors['new_password'] = $pp; }
    elseif ($new !== ($in['new_password_confirm'] ?? null)) { $errors['new_password_confirm'] = 'Passwords do not match.'; }
    if ($errors) {
        validation_fail($errors);
    }
    db_exec('UPDATE users SET password_hash = :h WHERE id = :id', ['h' => password_hash($new, PASSWORD_DEFAULT), 'id' => (int)$user['id']]);
    remember_clear((int)$user['id']);   // a changed password signs out every remembered device
    audit_log((int)$user['id'], 'profile.password', 'user', (int)$user['id'], 'Changed password');
}

/* ---------- administrator: user management ---------- */

function users_list(array $src): array
{
    $where = ['1=1'];
    $p = [];
    if (($q = in_str($src, 'q')) !== '') {
        $where[] = "(full_name LIKE :q1 ESCAPE '!' OR email LIKE :q2 ESCAPE '!' OR unit_address LIKE :q3 ESCAPE '!')";
        $p['q1'] = $p['q2'] = $p['q3'] = '%' . like_escape($q) . '%';
    }
    if (in_array(($r = in_str($src, 'role')), ['resident', 'manager', 'admin'], true)) { $where[] = 'role = :role'; $p['role'] = $r; }
    if (in_array(($s = in_str($src, 'status')), ['pending', 'active', 'suspended'], true)) { $where[] = 'status = :status'; $p['status'] = $s; }
    $w = implode(' AND ', $where);
    $total = (int)db_val("SELECT COUNT(*) FROM users WHERE $w", $p);
    $win = page_window(page_params($src, 10), $total);
    $items = db_all('SELECT ' . USER_COLUMNS . " FROM users WHERE $w ORDER BY created_at DESC, id DESC LIMIT :lim OFFSET :off", $p + ['lim' => $win['limit'], 'off' => $win['offset']]);
    $counts = ['total' => 0, 'active' => 0, 'pending' => 0, 'suspended' => 0];
    foreach (db_all('SELECT status, COUNT(*) AS c FROM users GROUP BY status') as $row) {
        $counts[$row['status']] = (int)$row['c'];
        $counts['total'] += (int)$row['c'];
    }
    return ['items' => array_map('user_public', $items), 'pagination' => $win['meta'], 'counts' => $counts];
}

/** Creates (no id) or updates (id) a user. Returns true when a user was created. */
function users_save(array $admin, array $in): bool
{
    $id = in_int($in, 'id');
    $target = null;
    if (in_str($in, 'id') !== '' && $id === null) {
        api_fail(404, 'User not found.');
    }
    if ($id !== null) {
        $target = db_one('SELECT ' . USER_COLUMNS . ' FROM users WHERE id = :id', ['id' => $id]);
        if ($target === null) {
            api_fail(404, 'User not found.');
        }
    }
    $name = in_str($in, 'full_name');
    $role = in_str($in, 'role');
    $status = in_str($in, 'status');
    $phone = in_str($in, 'phone');
    $unit = in_str($in, 'unit_address');
    $errors = [];
    if (text_len($name) < 2 || text_len($name) > 100) { $errors['full_name'] = 'Enter a full name (2 to 100 characters).'; }
    if (!in_array($role, ['resident', 'manager', 'admin'], true)) { $errors['role'] = 'Choose a role.'; }
    if (!in_array($status, ['pending', 'active', 'suspended'], true)) { $errors['status'] = 'Choose a status.'; }
    if ($phone !== '' && !valid_phone($phone)) { $errors['phone'] = 'Use digits, spaces, + or - only (7 to 20 characters).'; }
    if (text_len($unit) > 150) { $errors['unit_address'] = 'Keep this under 150 characters.'; }

    if ($target === null) {
        $email = strtolower(in_str($in, 'email'));
        $pw = is_string($in['password'] ?? null) ? $in['password'] : '';
        if (!valid_email($email)) { $errors['email'] = 'Enter a valid email address.'; }
        elseif (db_val('SELECT 1 FROM users WHERE email = :e', ['e' => $email])) { $errors['email'] = 'An account with this email already exists.'; }
        if (($pp = password_problem($pw)) !== null) { $errors['password'] = $pp; }
    } else {
        $newPw = is_string($in['new_password'] ?? null) ? $in['new_password'] : '';
        if ($newPw !== '' && ($pp = password_problem($newPw)) !== null) { $errors['new_password'] = $pp; }
    }
    if ($errors) {
        validation_fail($errors);
    }

    if ($target === null) {
        $newId = db_insert('INSERT INTO users (full_name, email, password_hash, role, status, phone, unit_address) VALUES (:n, :e, :h, :r, :s, :p, :u)', [
            'n' => $name, 'e' => $email, 'h' => password_hash($pw, PASSWORD_DEFAULT), 'r' => $role, 's' => $status,
            'p' => $phone === '' ? null : $phone, 'u' => $unit === '' ? null : $unit,
        ]);
        audit_log((int)$admin['id'], 'user.create', 'user', $newId, "Created $name ($role)");
        return true;
    }

    if ((int)$target['id'] === (int)$admin['id'] && ($role !== $target['role'] || $status !== $target['status'])) {
        api_fail(409, 'You cannot change your own role or status.');
    }
    db_exec('UPDATE users SET full_name = :n, role = :r, status = :s, phone = :p, unit_address = :u WHERE id = :id', [
        'n' => $name, 'r' => $role, 's' => $status, 'p' => $phone === '' ? null : $phone, 'u' => $unit === '' ? null : $unit, 'id' => (int)$target['id'],
    ]);
    if ($newPw !== '') {
        db_exec('UPDATE users SET password_hash = :h WHERE id = :id', ['h' => password_hash($newPw, PASSWORD_DEFAULT), 'id' => (int)$target['id']]);
    }
    if ($newPw !== '' || $status !== 'active' || $role !== $target['role']) {
        remember_clear((int)$target['id']);   // stored "remember me" token must not outlive a reset, suspension or role change
    }
    if ($target['status'] === 'pending' && $status === 'active') {
        notify_user((int)$target['id'], null, 'account', 'Account approved', 'Your account has been approved. You can now comment and bookmark notices.');
    }
    audit_log((int)$admin['id'], 'user.update', 'user', (int)$target['id'], "Updated $name ($role, $status)");
    return false;
}
