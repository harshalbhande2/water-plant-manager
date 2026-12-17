<?php
require __DIR__ . '/lib.php';
if (!has_users()) { header('Location: install.php'); exit; }
if (!logged_in()) { header('Location: login.php'); exit; }
header('X-Frame-Options: SAMEORIGIN');
$html = file_get_contents(__DIR__ . '/app.html');
$meta = '<meta name="csrf" content="' . h(csrf_token()) . '"><meta name="pm-user" content="' . h($_SESSION['user'] ?? '') . '">';
echo str_replace('<!--PM_META-->', $meta, $html);
