<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["methods" => ["POST"]]);
logout_current();
json_ok([], "Logged out.");
