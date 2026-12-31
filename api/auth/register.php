<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["methods" => ["POST"]]);
$row = register_user($_POST);
if ($row["status"] === "pending") {
    json_ok(["pending" => true], "Registration received. You can log in once the management office approves your account.", 201);
}
start_user_session($row);
db_exec("UPDATE users SET last_login_at = NOW() WHERE id = :id", ["id" => $row["id"]]);
json_ok(["user" => user_public($row), "redirect" => ROLE_HOME[$row["role"]]], "Welcome, " . explode(" ", $row["full_name"])[0] . ". Your account is ready.", 201);
