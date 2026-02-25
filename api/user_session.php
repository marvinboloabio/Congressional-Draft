<?php
// api/user_session.php - returns logged-in user info
require_once __DIR__ . '/../helpers/auth.php';

// Make sure session is active and user is logged in
require_auth();

// Return session user details
json_response([
    'success' => true,
    'user' => $_SESSION['user']
]);
?>