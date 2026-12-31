<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["methods" => ["POST"], "auth" => "manager"]);
[$msg, $data] = comment_moderate($user, $_POST);
json_ok($data, $msg);
