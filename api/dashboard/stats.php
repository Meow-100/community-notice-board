<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["auth" => "user"]);
json_ok(dashboard_stats($user, $_GET));
