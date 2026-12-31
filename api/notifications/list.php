<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["auth" => "user"]);
json_ok(notifications_list($user, $_GET));
