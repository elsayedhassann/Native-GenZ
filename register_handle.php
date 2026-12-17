<?php
session_start();

$errors = [];
$first_name = trim($_POST["first_name"] ?? '');
$last_name = trim($_POST["last_name"] ?? '');
$email = trim($_POST["email"] ?? '');
$phone = trim($_POST["phone"] ?? '');
$password = $_POST["pw"] ?? '';
$confirmation = $_POST["pc"] ?? '';

if ($first_name === '') $errors["first_name"] = "first name is required";
if ($last_name === '') $errors["last_name"] = "last name is required";
if ($email === '') {
    $errors["email"] = "email is required";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors["email"] = "invalid email";
}
if ($password === '' || $confirmation === '') {
    $errors["pw"] = "password is required";
} elseif ($password !== $confirmation) {
    $errors["pc"] = "password must equal confirmation";
} elseif (strlen($password) < 8) {
    $errors["pw"] = "password must be at least 8 characters";
}

if (empty($errors)) {
    require_once("classes.php");
    try {
        // user::register() hashes the password with password_hash().
        // Output is escaped when displayed, so the data is stored as typed.
        job_seeker::register($first_name, $last_name, $email, $phone, $password);
        header("location:index.php?msg=done register");
    } catch (\Throwable $th) {
        header("location:index.php?msg=some error");
    }
} else {
    $_SESSION["errors"] = $errors;
    header("location:index.php");
}
exit;
