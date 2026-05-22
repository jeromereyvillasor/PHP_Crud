<?php
/**
 * CRUD System - Entry Point
 * Redirects to appropriate page based on authentication status
 */

require_once __DIR__ . '/includes/init.php';

if (isLoggedIn()) {
    header('Location: /Crud/dashboard.php');
} else {
    header('Location: /Crud/auth/login.php');
}
exit;
