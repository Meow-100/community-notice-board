<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["methods" => ["POST"], "auth" => "manager"]);
$created = categories_save($user, $_POST);
json_ok([], $created ? "Category created." : "Category updated.", $created ? 201 : 200);
