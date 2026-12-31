<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init();
json_ok(notices_list($user, $_GET));
