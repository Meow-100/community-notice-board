<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["methods" => ["POST"]]);
$email = strtolower(in_str($_POST, "email"));
$password = is_string($_POST["password"] ?? null) ? $_POST["password"] : "";
$errors = [];
if ($email === "") { $errors["email"] = "Enter your email address."; }
if ($password === "") { $errors["password"] = "Enter your password."; }
if ($errors) { validation_fail($errors); }
$row = login_attempt($email, $password, in_flag($_POST, "remember") === 1);
$redirect = safe_next_path(in_str($_POST, "next")) ?? ROLE_HOME[$row["role"]];
json_ok(["user" => user_public($row), "redirect" => $redirect], "Welcome back, " . explode(" ", $row["full_name"])[0] . ".");
