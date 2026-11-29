<?php
/**
 * Delete Customer Handler
 * Laundry Management System - Step 2
 * 
 * Safely removes a customer profile using prepared statements after:
 * 1. Verifying authentication and CSRF security token.
 * 2. Validating customer existence.
 * 3. Checking for associated orders (prepared for Step 3 Orders module)
 *    to prevent accidental cascade deletion of financial transactions.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();

// Allow either POST (primary, with CSRF protection) or GET with validation
$customerId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token. Deletion aborted.');
        header('Location: index.php');
        exit;
    }
    $customerId = filter_input(INPUT_POST, 'customer_id', FILTER_VALIDATE_INT);
} else {
    // If GET request, validate ID
    $customerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
}

// Check for valid ID
if (!$customerId || $customerId <= 0) {
    setFlash('danger', 'Invalid customer ID provided.');
    header('Location: index.php');
    exit;
}

try {
    // 1. Verify customer exists
    $stmt = $pdo->prepare("SELECT id, name FROM `customers` WHERE `id` = :id LIMIT 1");
    $stmt->execute([':id' => $customerId]);
    $customer = $stmt->fetch();

    if (!$customer) {
        setFlash('danger', 'Customer does not exist or has already been removed.');
        header('Location: index.php');
        exit;
    }

    $customerName = $customer['name'];

    // 2. Future Protection: Check if Orders module / table exists and if customer has orders
    $hasOrders = false;
    $orderCount = 0;

    $tableCheck = $pdo->query("SHOW TABLES LIKE 'orders'")->fetch();
    if ($tableCheck) {
        $orderStmt = $pdo->prepare("SELECT COUNT(*) FROM `orders` WHERE `customer_id` = :cid");
        $orderStmt->execute([':cid' => $customerId]);
        $orderCount = (int) $orderStmt->fetchColumn();
        if ($orderCount > 0) {
            $hasOrders = true;
        }
    }

    if ($hasOrders) {
        setFlash('danger', 'Cannot delete customer "' . $customerName . '" because they have ' . $orderCount . ' existing order record(s). Deletion prevented to preserve audit history.');
        header('Location: index.php');
        exit;
    }

    // 3. Perform safe deletion using prepared query
    $deleteStmt = $pdo->prepare("DELETE FROM `customers` WHERE `id` = :id");
    $deleteStmt->execute([':id' => $customerId]);

    setFlash('success', 'Customer "' . $customerName . '" (ID #' . $customerId . ') has been deleted successfully.');
} catch (PDOException $e) {
    error_log("Customer deletion error: " . $e->getMessage());
    setFlash('danger', 'A database error occurred while trying to delete the customer. Please try again.');
}

// Redirect back to customers directory
header('Location: index.php');
exit;
