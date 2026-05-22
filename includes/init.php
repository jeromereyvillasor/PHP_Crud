<?php
/**
 * Initialization File
 * Must be included at the beginning of every page
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Set timezone
date_default_timezone_set('Asia/Manila');

// Include database configuration
require_once __DIR__ . '/../config/database.php';

// Include authentication functions
require_once __DIR__ . '/auth_check.php';
