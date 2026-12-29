<?php
/**
 * Authentication: sessions, "remember me", login lockout, role checks.
 * Pages call current_user(), require_login() and require_role(). API files go through api_init() in api.php.
 */
const ROLE_HOME = [
    'resident' => 'user/dashboard.php',
    'manager'  => 'manager/dashboard.php',
    'admin'    => 'admin/dashboard.php',
];

const USER_COLUMNS = 'id, full_name, email, role, status, phone, unit_address, last_login_at, created_at';

function role_label(string $role): string
{
    return ['resident' => 'Resident', 'manager' => 'Community Manager', 'admin' => 'Administrator'][$role] ?? ucfirst($role);
}

/**
 * The signed-in user, or null. Re-read from the database on every request, so a suspended account
 * or a changed role takes effect immediately.
 */
function current_user(): ?array
{
    static $resolved = false, $user = null;
    if ($resolved) {
        return $user;
    }
    $resolved = true;
    start_session_once();

    if (!empty($_SESSION['uid'])) {
        $idle = time() - (int)($_SESSION['last_activity'] ?? 0);
        if ($idle <= SESSION_IDLE_SECONDS) {
            $row = db_one('SELECT ' . USER_COLUMNS . ' FROM users WHERE id = :id', ['id' => (int)$_SESSION['uid']]);
            if ($row !== null && $row['status'] === 'active') {
                $user = $row;
            }
        }
        if ($user === null) {
            unset($_SESSION['uid'], $_SESSION['last_activity']);
        }
    }
    if ($user === null) {
        $user = remember_login();
    }
    if ($user !== null) {
        $_SESSION['last_activity'] = time();
    }
    return $user;
}

function user_public(array $u): array
{
    return [
        'id' => (int)$u['id'], 'full_name' => $u['full_name'], 'email' => $u['email'], 'role' => $u['role'], 'status' => $u['status'],
        'phone' => $u['phone'], 'unit_address' => $u['unit_address'], 'last_login_at' => $u['last_login_at'], 'created_at' => $u['created_at'],
    ];
}

/** Starts a fresh session for a user (session id is regenerated to prevent fixation). */
function start_user_session(array $user): void
{
    start_session_once();
    session_regenerate_id(true);
    $_SESSION = ['uid' => (int)$user['id'], 'last_activity' => time(), 'csrf_token' => bin2hex(random_bytes(32))];
}

function password_problem(string $pw): ?string
{
    if (strlen($pw) < 8 || strlen($pw) > 72 || !preg_match('/[a-z]/', $pw) || !preg_match('/[A-Z]/', $pw) || !preg_match('/\d/', $pw)) {
        return 'Use 8 to 72 characters with an uppercase letter, a lowercase letter and a number.';
    }
    return null;
}

/* ---------- remember me: random selector + hashed validator stored on the user row ---------- */

function remember_cookie_options(int $expires): array
{
    return [
        'expires' => $expires, 'path' => BASE_URL === '' ? '/' : BASE_URL,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly' => true, 'samesite' => 'Lax',
    ];
}

function remember_issue(int $userId): void
{
    $selector  = bin2hex(random_bytes(12));          // 24 hex characters = users.remember_selector CHAR(24)
    $validator = bin2hex(random_bytes(32));
    db_exec('UPDATE users SET remember_selector = :s, remember_hash = :h, remember_expires_at = DATE_ADD(NOW(), INTERVAL ' . (int)REMEMBER_DAYS . ' DAY) WHERE id = :id',
        ['s' => $selector, 'h' => hash('sha256', $validator), 'id' => $userId]);
    setcookie(REMEMBER_COOKIE, $selector . ':' . $validator, remember_cookie_options(time() + REMEMBER_DAYS * 86400));
}

function remember_clear(?int $userId): void
{
    if ($userId !== null) {
        db_exec('UPDATE users SET remember_selector = NULL, remember_hash = NULL, remember_expires_at = NULL WHERE id = :id', ['id' => $userId]);
    }
    if (isset($_COOKIE[REMEMBER_COOKIE])) {
        setcookie(REMEMBER_COOKIE, '', remember_cookie_options(time() - 3600));
        unset($_COOKIE[REMEMBER_COOKIE]);
    }
}

function remember_login(): ?array
{
    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (!is_string($cookie) || !preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $cookie, $m)) {
        return null;
    }
    $row = db_one('SELECT ' . USER_COLUMNS . ', remember_hash FROM users WHERE remember_selector = :s AND remember_expires_at > NOW()', ['s' => $m[1]]);
    if ($row === null || $row['status'] !== 'active' || !hash_equals((string)$row['remember_hash'], hash('sha256', $m[2]))) {
        remember_clear(null);
        return null;
    }
    unset($row['remember_hash']);
    start_user_session($row);
    return $row;
}

/* ---------- login / logout ---------- */

/**
 * Checks credentials. Returns the user row or throws ApiException.
 * Unknown email and wrong password give the same message. After MAX_FAILED_LOGINS wrong passwords the account is locked for LOCKOUT_MINUTES.
 */
function login_attempt(string $email, string $password, bool $remember): array
{
    $row = db_one('SELECT ' . USER_COLUMNS . ', password_hash, failed_logins, (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked, '
        . 'GREATEST(1, CEILING(TIMESTAMPDIFF(SECOND, NOW(), locked_until) / 60)) AS wait_minutes FROM users WHERE email = :e', ['e' => $email]);

    // Always run one hash check so timing does not reveal whether the email exists.
    $hash = $row['password_hash'] ?? '$2y$10$vM8VRRQ0m/pEQfZj0I3T2.ZMD1vWGGYMydWgROG3hchE.TAC4FVKy';
    $valid = password_verify($password, $hash);

    if ($row !== null && (int)$row['is_locked'] === 1) {
        audit_log((int)$row['id'], 'auth.login_blocked', 'user', (int)$row['id'], 'Sign in refused: account temporarily locked');
        api_fail(429, 'Too many failed attempts. Try again in ' . (int)$row['wait_minutes'] . ' minute(s).');
    }
    if ($row === null || !$valid) {
        if ($row !== null) {
            $fails = (int)$row['failed_logins'] + 1;
            if ($fails >= MAX_FAILED_LOGINS) {
                db_exec('UPDATE users SET failed_logins = 0, locked_until = DATE_ADD(NOW(), INTERVAL ' . (int)LOCKOUT_MINUTES . ' MINUTE) WHERE id = :id', ['id' => $row['id']]);
            } else {
                db_exec('UPDATE users SET failed_logins = :f WHERE id = :id', ['f' => $fails, 'id' => $row['id']]);
            }
        }
        audit_log($row ? (int)$row['id'] : null, 'auth.login_failed', $row ? 'user' : null, $row ? (int)$row['id'] : null,
            'Failed sign in for ' . mb_substr($email, 0, 100));
        api_fail(401, 'Incorrect email or password.');
    }
    if ($row['status'] === 'pending') {
        api_fail(403, 'Your account is waiting for approval by the management office.');
    }
    if ($row['status'] === 'suspended') {
        api_fail(403, 'This account has been suspended. Please contact the management office.');
    }

    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        db_exec('UPDATE users SET password_hash = :h WHERE id = :id', ['h' => password_hash($password, PASSWORD_DEFAULT), 'id' => $row['id']]);
    }
    db_exec('UPDATE users SET failed_logins = 0, locked_until = NULL, last_login_at = NOW() WHERE id = :id', ['id' => $row['id']]);
    unset($row['password_hash'], $row['failed_logins'], $row['is_locked'], $row['wait_minutes']);
    start_user_session($row);
    if ($remember) {
        remember_issue((int)$row['id']);
    } else {
        remember_clear((int)$row['id']);
    }
    audit_log((int)$row['id'], 'auth.login', 'user', (int)$row['id'], role_label($row['role']) . ' signed in');
    return $row;
}

function logout_current(): void
{
    $user = current_user();
    if ($user !== null) {
        audit_log((int)$user['id'], 'auth.logout', 'user', (int)$user['id'], 'Signed out');
        remember_clear((int)$user['id']);
    }
    start_session_once();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
    }
    session_destroy();
}

/** Only site-relative page paths are accepted as a post-login target. Returns a path relative to the project root, or null. */
function safe_next_path(string $next): ?string
{
    $prefix = BASE_URL . '/';
    if ($next === '' || strpos($next, $prefix) !== 0) {
        return null;
    }
    $rel = substr($next, strlen($prefix));
    if (!preg_match('/^[A-Za-z0-9_\-\/]+\.php(\?[A-Za-z0-9_=&%\-]*)?$/', $rel) || preg_match('#(^|/)(login|register)\.php#', $rel) || strpos($rel, '..') !== false) {
        return null;
    }
    return $rel;
}

/* ---------- page guards ---------- */

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        header('Location: ' . url('login.php') . '?next=' . rawurlencode($_SERVER['REQUEST_URI'] ?? ''));
        exit;
    }
    return $user;
}

/** Sends logged-out visitors to login and shows a 403 page to users whose role is not allowed. */
function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        page_start(['title' => 'Access denied', 'page' => 'error']);
        echo '<main class="container py-5 text-center" id="main"><i class="bi bi-shield-lock display-3 text-danger"></i>'
            . '<h1 class="h3 mt-3">Access denied</h1><p class="text-muted">Your account does not have permission to open this page.</p>'
            . '<a class="btn btn-primary" href="' . e(url(ROLE_HOME[$user['role']])) . '">Go to my dashboard</a></main>';
        page_end();
        exit;
    }
    return $user;
}
