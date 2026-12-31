<?php
require_once __DIR__ . '/../../includes/api.php';
$user = api_init(["methods" => ["POST"], "auth" => "manager"]);
$r = notice_save($user, $_POST, uploaded_files("attachments"));
$msg = !$r["created"] ? "Notice updated." : ($r["status"] === "published" ? "Notice published." : "Notice saved as " . $r["status"] . ".");
json_ok(["id" => $r["id"], "redirect" => ($user["role"] === "admin" ? "admin" : "manager") . "/manage-notices.php"], $msg, $r["created"] ? 201 : 200);
