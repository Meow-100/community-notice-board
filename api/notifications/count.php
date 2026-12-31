<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["auth" => "user"]);
json_ok(["unread" => notifications_unread((int)$user["id"])]);
