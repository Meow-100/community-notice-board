<?php
/** Database backup (admin only): table counts and a streamed SQL dump. */

const BACKUP_TABLES = ['users', 'categories', 'notices', 'comments', 'attachments', 'user_notice_views', 'bookmarks', 'notifications', 'settings', 'audit_logs'];

function backup_summary(): array
{
    $tables = [];
    foreach (BACKUP_TABLES as $t) {
        $tables[] = ['name' => $t, 'rows' => (int)db_val("SELECT COUNT(*) FROM `$t`")];
    }
    return ['tables' => $tables, 'generated_at' => db_now()];
}

function backup_quote($v): string
{
    if ($v === null) { return 'NULL'; }
    if (is_int($v) || (is_string($v) && preg_match('/^-?[1-9][0-9]{0,17}$|^0$/', $v))) { return (string)$v; }
    return db()->quote((string)$v);
}

/** Streams the dump row by row so large tables do not exhaust memory. */
function backup_stream(): void
{
    echo "-- CNBS backup, " . db_now() . "\n-- Restore with phpMyAdmin > Import into an empty database, or the mysql command line.\n";
    echo "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";
    foreach (array_reverse(BACKUP_TABLES) as $t) {
        echo "DROP TABLE IF EXISTS `$t`;\n";
    }
    echo "\n";
    foreach (BACKUP_TABLES as $t) {
        $create = db_one("SHOW CREATE TABLE `$t`");
        echo "-- $t\n" . $create['Create Table'] . ";\n";
        $stmt = db()->query("SELECT * FROM `$t` ORDER BY 1");
        $cols = null;
        $batch = [];
        $flush = function () use (&$batch, &$cols, $t) {
            if ($batch) {
                echo "INSERT INTO `$t` (" . $cols . ") VALUES\n" . implode(",\n", $batch) . ";\n";
                $batch = [];
            }
        };
        while ($row = $stmt->fetch()) {
            if ($cols === null) { $cols = '`' . implode('`, `', array_keys($row)) . '`'; }
            $batch[] = '(' . implode(', ', array_map('backup_quote', array_values($row))) . ')';
            if (count($batch) >= 100) { $flush(); }
        }
        $flush();
        echo "\n";
    }
    echo "SET FOREIGN_KEY_CHECKS = 1;\n";
}
