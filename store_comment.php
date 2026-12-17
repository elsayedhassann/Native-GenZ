<?php
session_start();
require_once("classes.php");

$user = current_user();
if (empty($user)) {
    header("location:index.php?msg=noAuth");
    exit;
}

// Go back to the page the comment came from, but only to a known page of this app
// (never redirect to an arbitrary client-supplied Referer URL).
$allowed = ['find_one.php', 'depart.php', 'search.php', 'Portfolio.php', 'home.php'];
$ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
$back = basename((string) parse_url($ref, PHP_URL_PATH));
$query = (string) parse_url($ref, PHP_URL_QUERY);
if (!in_array($back, $allowed, true)) {
    $back = 'find_one.php';
    $query = '';
}
$target = $back . ($query !== '' ? '?' . $query : '');

$content = trim($_POST["content"] ?? '');
if ($_SERVER["REQUEST_METHOD"] === "POST" && $content !== '') {
    $user->store_comment($content, (int) ($_POST["project_id"] ?? 0), $user->user_id);
}
header("location:" . $target);
exit;
