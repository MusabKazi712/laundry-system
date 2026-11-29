<?php
/**
 * Application Entry Point
 * Laundry Management System
 * 
 * Inspects authentication status and redirects user accordingly:
 * - If logged in: redirects to dashboard.php
 * - If not logged in: redirects to login.php
 */

// Allow guest execution to check session status
$allowGuest = true;
require_once __DIR__ . '/includes/auth.php';

$root = getAppRootPath();

if (isLoggedIn()) {
    header('Location: ' . $root . 'dashboard.php');
} else {
    header('Location: ' . $root . 'login.php');
}
exit;
