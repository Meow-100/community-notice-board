<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["auth" => "user"]);
json_ok(["user" => user_public($user)]);
