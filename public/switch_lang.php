<?php
/**
 * Language switcher — toggles $_SESSION['lang'] and redirects back.
 * Called by the Globe icon button via a simple link/form POST.
 */
session_start();

$supported = ['am', 'en'];
$current   = $_SESSION['lang'] ?? 'am';

// Toggle between am ↔ en
$_SESSION['lang'] = ($current === 'am') ? 'en' : 'am';

// Redirect back to the referring page, or home as fallback
$back = $_SERVER['HTTP_REFERER'] ?? 'index.php';

// Security: only redirect to same-origin URLs
$parsedBack = parse_url($back);
$parsedSelf = parse_url('http' . (isset($_SERVER['HTTPS']) ? 's' : '') . '://' . $_SERVER['HTTP_HOST']);

if (isset($parsedBack['host']) && $parsedBack['host'] !== $parsedSelf['host']) {
    $back = 'index.php';
}

header('Location: ' . $back);
exit;
