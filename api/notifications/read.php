<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["methods" => ["POST"], "auth" => "user"]);
notifications_mark_read($user, $_POST);
json_ok([], in_flag($_POST, "all") ? "All notifications marked as read." : "");
