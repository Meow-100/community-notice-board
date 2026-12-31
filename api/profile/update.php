<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["methods" => ["POST"], "auth" => "user"]);
json_ok(["user" => user_public(profile_update($user, $_POST))], "Profile updated.");
