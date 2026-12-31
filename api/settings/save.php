<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["methods" => ["POST"], "auth" => "admin"]);
settings_save($user, $_POST["settings"] ?? null);
json_ok([], "Settings saved.");
