<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["methods" => ["POST"], "auth" => "admin"]);
audit_log((int)$user["id"], "backup.download", null, null, "Downloaded a database backup");
$name = "cnbs-backup-" . date("Y-m-d-His") . ".sql";
header("Content-Type: application/sql; charset=utf-8");
header("Content-Disposition: attachment; filename=\"" . $name . "\"");
backup_stream();
exit;
