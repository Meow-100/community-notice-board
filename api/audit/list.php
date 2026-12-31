<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["auth" => "admin"]);
json_ok(audit_list($_GET));
