<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["methods" => ["POST"], "auth" => "admin"]);
$created = users_save($user, $_POST);
json_ok([], $created ? "User created." : "User updated.", $created ? 201 : 200);
