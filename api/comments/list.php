<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init();
json_ok(comments_list($user, $_GET));
