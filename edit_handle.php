<?php
session_start();
require_once("classes.php");

$user = current_user();
if (empty($user) || $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("location:index.php?msg=noAuth");
    exit();
}

$pick = function (string $key, $old) {
    $value = trim($_POST[$key] ?? '');
    return $value !== '' ? $value : $old;
};
$first_name = $pick("first_name", $user->first_name);
$last_name = $pick("last_name", $user->last_name);
$status = $pick("status", $user->status);
$information = $pick("information", $user->information);

$password = $_POST["pw"] ?? '';
$confirmation = $_POST["pc"] ?? '';
if ($password !== '' && ($password !== $confirmation || strlen($password) < 8)) {
    header("location:portfolio.php?msg=edit_failed");
    exit();
}

$imgname = $user->img;
if (!empty($_FILES["image"]["name"])) {
    $saved = save_uploaded_image($_FILES["image"], "IMGS/users");
    if ($saved !== null) {
        $imgname = $saved;
    }
}
$result = user::edit($imgname, $first_name, $last_name, $status, $information, $password, $user->user_id);

if ($result) {
    $_SESSION["user"] = serialize(user::get_by_id($user->user_id));
    header("location:portfolio.php?msg=done_edit");
} else {
    header("location:portfolio.php?msg=edit_failed");
}
exit();
