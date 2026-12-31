<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["methods" => ["POST"], "auth" => "manager"]);
$status = notice_set_status($user, $_POST);
json_ok(["status" => $status], "Notice is now " . $status . ".");
