<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init();
json_ok(settings_public());
