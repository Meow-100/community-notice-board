<?php
/**
 * Central configuration. Every other file reads settings from here.
 *
 * Machine-specific values (database host, user, password) can be overridden in includes/config.local.php,
 * which is NOT part of the shared project. With default XAMPP no override is needed.
 */
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

const APP_NAME = 'Community Notice Board';

/* Database credentials: the only place they appear in the project. XAMPP defaults. */
if (!defined('DB_HOST')) { define('DB_HOST', 'localhost'); }
if (!defined('DB_PORT')) { define('DB_PORT', ''); }          // empty = driver default (3306)
if (!defined('DB_NAME')) { define('DB_NAME', 'community_notice_board'); }
if (!defined('DB_USER')) { define('DB_USER', 'root'); }
if (!defined('DB_PASS')) { define('DB_PASS', ''); }

/* Security and behaviour settings */
const SESSION_NAME = 'CNBSSESSID';
const SESSION_IDLE_SECONDS = 1800;   // log out after 30 minutes without activity
const REMEMBER_COOKIE = 'cnbs_remember';
const REMEMBER_DAYS = 30;
const MAX_FAILED_LOGINS = 5;         // lock the account after this many wrong passwords in a row
const LOCKOUT_MINUTES = 15;
const MAX_ATTACHMENTS = 5;           // per notice
const UPLOAD_DIR = __DIR__ . '/../uploads';

/** URL prefix of the project, e.g. "/community-notice-board" under XAMPP htdocs. Define BASE_URL in config.local.php to override. */
if (!defined('BASE_URL')) {
    $docRoot = rtrim(str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $appDir  = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
    define('BASE_URL', ($docRoot !== '' && strpos($appDir, $docRoot) === 0) ? substr($appDir, strlen($docRoot)) : '');
}
