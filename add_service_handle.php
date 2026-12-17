<?php
session_start();
require_once("classes.php");

$user = current_user();
if (empty($user)) {
    header("location:index.php?msg=noAuth");
    exit;
}

$title = trim($_POST["title"] ?? '');
$describe = trim($_POST["describe"] ?? '');

if ($_SERVER["REQUEST_METHOD"] === "POST" && $title !== '' && $describe !== '') {
    $user->store_projects(
        trim($_POST["depart"] ?? ''),
        $title,
        $describe,
        trim($_POST["experince"] ?? ''),
        trim($_POST["price"] ?? ''),
        $user->user_id
    );
    header("location:find_one.php");
} else {
    header("location:add_service.php?msg=field");
}
exit;
