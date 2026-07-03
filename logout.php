<?php
require_once __DIR__ . '/config.php';

// Unset all session variables
$_SESSION = [];

// Destroy session cookie if it exists
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Start fresh session to display confirmation flash message
session_start();
require_once __DIR__ . '/functions.php';
set_flash('success', 'You have been logged out successfully.');
redirect('login.php');
?>
