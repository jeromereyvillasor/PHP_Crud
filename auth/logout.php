<?php
/**
 * Logout Handler
 */

require_once __DIR__ . '/../includes/init.php';

// Log logout action before destroying session
if (isset($_SESSION['user_id'])) {
    logAudit($_SESSION['user_id'], 'User Logout');
}

// Clear all session data
$_SESSION = [];

// Destroy session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

// Destroy session
session_destroy();

// Set flash message and redirect
setFlashMessage('You have been successfully logged out.', 'info');
header('Location: /Crud/auth/login.php');
exit;
