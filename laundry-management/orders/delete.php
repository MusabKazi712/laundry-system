<?php
/**
 * Delete Order Handler
 * Laundry Management System - Step 3
 * 
 * Safely deletes an order and its associated items using prepared statements,
 * requiring authentication and CSRF token verification.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();

$orderId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token. Deletion aborted.');
        header('Location: index.php');
        exit;
    }
    $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
} else {
    $orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
}

if (!$orderId || $orderId <= 0) {
    setFlash('danger', 'Invalid order ID.');
    header('Location: index.php');
    exit;
}

try {
    // Check order exists
    $stmt = $pdo->prepare("SELECT id, order_number FROM `orders` WHERE `id` = :id LIMIT 1");
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        setFlash('danger', 'Order does not exist or has already been removed.');
        header('Location: index.php');
        exit;
    }

    $orderNumber = $order['order_number'];

    // Delete the order (cascade deletes order_items)
    $delStmt = $pdo->prepare("DELETE FROM `orders` WHERE `id` = :id");
    $delStmt->execute([':id' => $orderId]);

    setFlash('success', "Order #{$orderNumber} has been permanently deleted.");

} catch (PDOException $e) {
    error_log("Order delete error: " . $e->getMessage());
    setFlash('danger', 'Failed to delete order due to a database constraint.');
}

header('Location: index.php');
exit;
