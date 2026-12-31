<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init();
$manage = in_str($_GET, "scope") === "manage";
if ($manage && ($user === null || !in_array($user["role"], ["manager", "admin"], true))) {
    api_fail($user === null ? 401 : 403, $user === null ? "Please log in to continue." : "You do not have permission to do that.");
}
json_ok(["items" => categories_list($manage)]);
