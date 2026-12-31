<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["methods" => ["POST"], "auth" => "user"]);
$on = bookmark_toggle($user, $_POST);
json_ok(["bookmarked" => $on], $on ? "Notice bookmarked." : "Bookmark removed.");
