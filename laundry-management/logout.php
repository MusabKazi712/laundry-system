<?php
/**
 * Logout Handler
 * Laundry Management System
 * 
 * Safely unsets session variables, invalidates the session cookie,
 * destroys the session on the server, and redirects to login.php.
 */

// Allow guest execution to process logout cleanly
$allowGuest = true;
require_once __DIR__ . '/includes/auth.php';

// Unset all session variables
$_SESSION = [];

// Delete the session cookie in the browser if active
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Destroy session data on the server
session_destroy();

// Redirect back to login page with a success indicator
$root = getAppRootPath();
header('Location: ' . $root . 'login.php?logout=1');
exit;
