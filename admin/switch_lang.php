<?php
session_start();
$current = $_SESSION['lang'] ?? 'am';
$_SESSION['lang'] = ($current === 'am') ? 'en' : 'am';
$back = $_SERVER['HTTP_REFERER'] ?? 'dashboard.php';
$parsedBack = parse_url($back);
$parsedSelf = parse_url('http' . (isset($_SERVER['HTTPS']) ? 's' : '') . '://' . $_SERVER['HTTP_HOST']);
if (isset($parsedBack['host']) && $parsedBack['host'] !== $parsedSelf['host']) {
    $back = 'dashboard.php';
}
header('Location: ' . $back);
exit;
