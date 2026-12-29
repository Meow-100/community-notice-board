<?php
/**
 * Shared bootstrap for every file under /api. Provides:
 *   api_init()      method check, authentication, role check, CSRF check, error handling
 *   json_ok()       success response   { ok:true,  message, data,  errors:{} }
 *   api_fail()      failure response   { ok:false, message, data:null, errors:{field:message} }
 *   in_str() ...    input readers, validation helpers and pagination helpers
 * Business logic lives in includes/services/*.php.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
foreach (glob(__DIR__ . '/services/*.php') as $service) {
    require_once $service;
}

class ApiException extends RuntimeException
{
    public $status;
    public $errors;

    public function __construct(int $status, string $message, array $errors = [])
    {
        parent::__construct($message);
        $this->status = $status;
        $this->errors = $errors;
    }
}

function api_fail(int $status, string $message, array $errors = []): void
{
    throw new ApiException($status, $message, $errors);
}

function validation_fail(array $errors, string $message = 'Please fix the highlighted fields.'): void
{
    api_fail(422, $message, $errors);
}

function json_response(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

function json_ok(array $data = [], string $message = '', int $status = 200): void
{
    json_response($status, ['ok' => true, 'message' => $message, 'data' => $data === [] ? new stdClass() : $data, 'errors' => new stdClass()]);
}

/**
 * Call first in every endpoint.
 * $opts: methods (default GET), auth = public | user | manager | admin.
 * Returns the signed-in user (or null for public endpoints).
 */
function api_init(array $opts = []): ?array
{
    ini_set('display_errors', '0');   // never print PHP errors into JSON; they go to the error log
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');

    set_exception_handler(function (Throwable $e) {
        if ($e instanceof ApiException) {
            json_response($e->status, ['ok' => false, 'message' => $e->getMessage(), 'data' => null, 'errors' => $e->errors === [] ? new stdClass() : $e->errors]);
        }
        error_log('CNBS API error: ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        $msg = $e instanceof PDOException ? 'The database is not available right now. Please try again.' : 'Something went wrong on the server.';
        json_response(500, ['ok' => false, 'message' => $msg, 'data' => null, 'errors' => new stdClass()]);
    });

    $methods = $opts['methods'] ?? ['GET'];
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', $methods, true)) {
        header('Allow: ' . implode(', ', $methods));
        api_fail(405, 'Method not allowed. Use ' . implode(' or ', $methods) . '.');
    }

    $user = current_user();
    $auth = $opts['auth'] ?? 'public';
    if ($auth !== 'public') {
        if ($user === null) {
            api_fail(401, 'Please log in to continue.');
        }
        $allowed = ['user' => ['resident', 'manager', 'admin'], 'manager' => ['manager', 'admin'], 'admin' => ['admin']][$auth];
        if (!in_array($user['role'], $allowed, true)) {
            api_fail(403, 'You do not have permission to do that.');
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            api_fail(413, 'The upload is too large for the server. Try smaller files.');
        }
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
        if (!csrf_valid(is_string($token) ? $token : '')) {
            api_fail(403, 'Your session has expired. Reload the page and try again.');
        }
    }
    return $user;
}

/* ---------- input readers (always return plain values, never arrays) ---------- */

function in_str(array $src, string $key): string
{
    $v = $src[$key] ?? '';
    return is_string($v) ? trim(str_replace("\0", '', $v)) : '';
}

function in_int(array $src, string $key): ?int
{
    $v = $src[$key] ?? null;
    return (is_string($v) || is_int($v)) && preg_match('/^\d{1,10}$/', (string)$v) ? (int)$v : null;
}

function in_flag(array $src, string $key): int
{
    return (($src[$key] ?? '') === '1' || ($src[$key] ?? '') === 1) ? 1 : 0;
}

function text_len(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

function text_cut(string $s, int $max): string
{
    return function_exists('mb_substr') ? mb_substr($s, 0, $max, 'UTF-8') : substr($s, 0, $max);
}

function valid_email(string $e): bool
{
    return text_len($e) <= 190 && filter_var($e, FILTER_VALIDATE_EMAIL) !== false;
}

/** Accepts YYYY-MM-DD, YYYY-MM-DDTHH:MM or YYYY-MM-DD HH:MM[:SS]; returns 'Y-m-d H:i:s' or null if invalid or empty. */
function parse_datetime(string $v): ?string
{
    $v = str_replace('T', ' ', trim($v));
    foreach (['Y-m-d H:i:s', 'Y-m-d H:i'] as $fmt) {
        $d = DateTime::createFromFormat('!' . $fmt, $v);
        if ($d && $d->format($fmt) === $v) {
            return $d->format('Y-m-d H:i:s');
        }
    }
    return null;
}

function valid_date(string $v): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v;
}

function valid_phone(string $v): bool
{
    return (bool)preg_match('/^[0-9+\- ]{7,20}$/', $v);
}

/** Reads page and per_page from the query string. */
function page_params(array $src, int $defaultPer = 10): array
{
    $per = min(100, max(1, in_int($src, 'per_page') ?? $defaultPer));
    return ['page' => max(1, in_int($src, 'page') ?? 1), 'per' => $per];
}

/** Builds the pagination block and the final offset for a total row count. */
function page_window(array $p, int $total): array
{
    $pages = max(1, (int)ceil($total / $p['per']));
    $page = min($p['page'], $pages);
    return ['meta' => ['page' => $page, 'per_page' => $p['per'], 'total' => $total, 'pages' => $pages], 'offset' => ($page - 1) * $p['per'], 'limit' => $p['per']];
}
