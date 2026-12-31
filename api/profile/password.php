<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["methods" => ["POST"], "auth" => "user"]);
profile_change_password($user, $_POST);
json_ok([], "Password changed.");
