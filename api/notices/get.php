<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init();
json_ok(notice_get($user, $_GET));
