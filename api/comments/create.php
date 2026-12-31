<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["methods" => ["POST"], "auth" => "user"]);
[$comment, $msg] = comment_create($user, $_POST);
json_ok(["comment" => $comment], $msg, 201);
