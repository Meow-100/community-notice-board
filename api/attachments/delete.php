<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["methods" => ["POST"], "auth" => "manager"]);
attachment_delete($user, $_POST);
json_ok([], "Attachment removed.");
