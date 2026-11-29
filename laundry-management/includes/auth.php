<?php
/**
 * Authentication and Session Management
 * Laundry Management System
 * 
 * Manages PHP sessions, checks authentication state,
 * and guards protected pages from unauthorized access.
 */

// 1. Initialize session with secure configuration if not already active
if (session_status() === PHP_SESSION_NONE) {
    if (!headers_sent()) {
        // Configure session cookie parameters for better security
        session_set_cookie_params([
            'lifetime' => 0,            // Until browser closes
            'path'     => '/',
            'domain'   => '',
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,         // Prevent JavaScript access to session cookie
            'samesite' => 'Lax'
        ]);
    }
    session_start();
}

/**
 * Calculates the relative path back to the application root directory.
 * Works whether the current file is in the root or a subfolder (e.g., customers/, orders/).
 * Handles Windows directory junctions and symlinks consistently.
 * 
 * @return string Relative path prefix (e.g., './' or '../')
 */
function getAppRootPath(): string {
    // Project root directory (parent of includes/)
    $projectRoot = str_replace('\\', '/', realpath(dirname(__DIR__)));
    
    // Determine the directory of the currently executing script
    $scriptFilename = $_SERVER['SCRIPT_FILENAME'] ?? '';
    if (!empty($scriptFilename)) {
        $realScript = realpath($scriptFilename);
        $resolvedScript = ($realScript !== false) ? $realScript : $scriptFilename;
        $currentScriptDir = str_replace('\\', '/', dirname($resolvedScript));

        if (!empty($currentScriptDir) && !empty($projectRoot) && str_starts_with($currentScriptDir, $projectRoot)) {
            $relative = trim(substr($currentScriptDir, strlen($projectRoot)), '/');
            if ($relative === '') {
                return './';
            }
            $depth = count(explode('/', $relative));
            return str_repeat('../', $depth);
        }
    }

    // Secondary fallback based on SCRIPT_NAME / PHP_SELF web path depth
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? ''));
    if (!empty($scriptName)) {
        // If script is in a known 1st-level module directory (e.g. customers, orders, services, etc.)
        if (preg_match('#/(customers|orders|services|reports|settings|staff|pickup|delivery|invoice|payments)/#i', $scriptName)) {
            return '../';
        }
    }

    return './';
}

/**
 * Checks if the current user is authenticated.
 * 
 * @return bool True if logged in, false otherwise.
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Requires the user to be logged in to access the page.
 * If not authenticated, redirects immediately to login.php.
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        $root = getAppRootPath();
        header('Location: ' . $root . 'login.php');
        exit;
    }
}

/**
 * Requires the user to be a guest (not logged in).
 * If already authenticated, redirects to dashboard.php.
 */
function requireGuest(): void {
    if (isLoggedIn()) {
        $root = getAppRootPath();
        header('Location: ' . $root . 'dashboard.php');
        exit;
    }
}

/**
 * Retrieves the currently logged-in user profile from session.
 * 
 * @return array|null User details array or null if unauthenticated.
 */
function getCurrentUser(): ?array {
    if (isLoggedIn()) {
        return [
            'id'    => $_SESSION['user_id'],
            'name'  => $_SESSION['user_name'] ?? 'Administrator',
            'email' => $_SESSION['user_email'] ?? '',
            'role'  => $_SESSION['user_role'] ?? 'Admin',
        ];
    }
    return null;
}

/**
 * Generates or retrieves the existing session CSRF token.
 * 
 * @return string 64-character hexadecimal token
 */
function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validates a submitted CSRF token against the current session token.
 * 
 * @param string|null $token
 * @return bool True if valid, false otherwise.
 */
function validateCsrfToken(?string $token): bool {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sets a session flash notification message.
 * 
 * @param string $type ('success', 'danger', 'warning', 'info')
 * @param string $message
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash_' . $type] = $message;
}

/**
 * Retrieves and clears a session flash notification message.
 * 
 * @param string $type ('success', 'danger', 'warning', 'info')
 * @return string|null
 */
function getFlash(string $type): ?string {
    if (isset($_SESSION['flash_' . $type])) {
        $message = $_SESSION['flash_' . $type];
        unset($_SESSION['flash_' . $type]);
        return $message;
    }
    return null;
}

// 2. Automated Route Guard:
// If the including page does NOT explicitly allow guest access ($allowGuest = true),
// automatically enforce login check to protect the page.
if (!isset($allowGuest) || $allowGuest !== true) {
    requireLogin();
}

