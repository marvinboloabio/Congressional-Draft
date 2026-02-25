<?php
// api/logout.php - safely destroy session
require_once __DIR__ . '/../helpers/auth.php';

// ✅ Disable all notices/warnings in output
error_reporting(0);
ini_set('display_errors', 0);

// ✅ Start session only if not already active
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// ✅ Destroy session cleanly
session_unset();
session_destroy();

// ✅ Return pure JSON
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'message' => 'You have been logged out successfully.'
]);
exit;
?>
