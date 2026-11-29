<?php
/**
 * View Order Details & Workflow Management
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Order Details - Laundry Management System';
$topbarTitle = 'Orders';
$activePage = 'orders';

$pdo = getDBConnection();

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$orderId || $orderId <= 0) {
    setFlash('danger', 'Invalid order ID provided.');
    header('Location: index.php');
    exit;
}

// Handle In-Place Status Update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token.');
    } else {
        $newOrderStatus = trim($_POST['order_status'] ?? '');
        $newPaymentStatus = trim($_POST['payment_status'] ?? '');

        $validOrderStatuses = ['Pending', 'In Progress', 'Ready for Delivery', 'Delivered', 'Cancelled'];
        $validPaymentStatuses = ['Pending', 'Partially Paid', 'Paid'];

        if (in_array($newOrderStatus, $validOrderStatuses, true) && in_array($newPaymentStatus, $validPaymentStatuses, true)) {
            try {
                $updStmt = $pdo->prepare("UPDATE `orders` SET `order_status` = :os, `payment_status` = :ps, `updated_at` = NOW() WHERE `id` = :id");
                $updStmt->execute([
                    ':os' => $newOrderStatus,
                    ':ps' => $newPaymentStatus,
                    ':id' => $orderId,
                ]);
                setFlash('success', 'Order status updated successfully.');
            } catch (PDOException $e) {
                error_log("Status update error: " . $e->getMessage());
                setFlash('danger', 'Could not update status due to a database error.');
            }
        }
    }
    header("Location: view.php?id={$orderId}");
    exit;
}

// Fetch Order and Customer details
try {
    $orderSql = "SELECT 
                    o.*,
                    c.name AS customer_name,
                    c.phone AS customer_phone,
                    c.email AS customer_email,
                    c.address AS customer_address,
                    c.city AS customer_city
                 FROM `orders` o
                 INNER JOIN `customers` c ON o.customer_id = c.id
                 WHERE o.id = :id
                 LIMIT 1";
    $stmt = $pdo->prepare($orderSql);
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        setFlash('danger', 'Order not found or has been removed.');
        header('Location: index.php');
        exit;
    }

    $itemsStmt = $pdo->prepare("SELECT oi.*, s.name AS catalog_name, s.unit 
                                FROM `order_items` oi
                                LEFT JOIN `services` s ON oi.service_id = s.id
                                WHERE oi.order_id = :order_id
                                ORDER BY oi.id ASC");
    $itemsStmt->execute([':order_id' => $orderId]);
    $items = $itemsStmt->fetchAll();

} catch (PDOException $e) {
    error_log("Fetch order view error: " . $e->getMessage());
    setFlash('danger', 'Database error retrieving order.');
    header('Location: index.php');
    exit;
}

$flashSuccess = getFlash('success');
$flashDanger = getFlash('danger');

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header & Quick Actions -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h1 class="h3 fw-bold mb-0 text-main">Order <?= htmlspecialchars($order['order_number']) ?></h1>
            <?php
            $pillClass = match($order['order_status']) {
                'Delivered'          => 'status-pill-delivered',
                'Ready for Delivery' => 'status-pill-ready',
                'In Progress'        => 'status-pill-washing',
                'Cancelled'          => 'status-pill-cancelled',
                default              => 'status-pill-received',
            };
            ?>
            <span class="status-pill <?= $pillClass ?>">
                <span class="status-dot"></span> <?= htmlspecialchars($order['order_status']) ?>
            </span>
        </div>
        <p class="text-secondary small mb-0">
            Intake on <?= date('l, d M Y', strtotime($order['order_date'])) ?> &bull; Customer: <strong class="text-main"><?= htmlspecialchars($order['customer_name']) ?></strong>
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="invoice.php?id=<?= (int)$orderId ?>" class="btn btn-secondary btn-sm" target="_blank">
            <i class="fa-solid fa-print me-1"></i> Print Receipt
        </a>
        <a href="edit.php?id=<?= (int)$orderId ?>" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-pen-to-square me-1"></i> Edit Order
        </a>
        <a href="index.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Orders Directory
        </a>
    </div>
</div>

<!-- Flash Alerts -->
<?php if (!empty($flashSuccess)): ?>
    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="fa-solid fa-circle-check fs-6"></i>
        <div><?= htmlspecialchars($flashSuccess) ?></div>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (!empty($flashDanger)): ?>
    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="fa-solid fa-circle-exclamation fs-6"></i>
        <div><?= htmlspecialchars($flashDanger) ?></div>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Workflow Progress Stage Distribution -->
<div class="content-card mb-4">
    <div class="content-card-body py-3">
        <?php
        $currentStatus = $order['order_status'];
        $stagesList = [
            'Pending'            => ['label' => 'Received',      'step' => 1],
            'In Progress'        => ['label' => 'Washing/Press', 'step' => 2],
            'Ready for Delivery' => ['label' => 'Ready',         'step' => 3],
            'Delivered'          => ['label' => 'Delivered',     'step' => 4],
        ];
        $currentStep = $stagesList[$currentStatus]['step'] ?? 1;
        if ($currentStatus === 'Cancelled') $currentStep = 0;
        ?>
        <div class="d-flex justify-content-between align-items-center position-relative">
            <?php foreach ($stagesList as $key => $stg): 
                $isActive = ($stg['step'] <= $currentStep && $currentStatus !== 'Cancelled');
                $isCurrent = ($key === $currentStatus);
            ?>
                <div class="d-flex flex-column align-items-center flex-fill text-center">
                    <div style="width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 700; background-color: <?= $isActive ? 'var(--color-primary)' : '#E5E9EF' ?>; color: <?= $isActive ? '#FFFFFF' : '#8E9CA8' ?>; margin-bottom: 4px; transition: var(--transition);">
                        <?php if ($isActive && $stg['step'] < $currentStep): ?>
                            <i class="fa-solid fa-check" style="font-size: 0.65rem;"></i>
                        <?php else: ?>
                            <?= $stg['step'] ?>
                        <?php endif; ?>
                    </div>
                    <span class="small fw-semibold <?= $isCurrent ? 'text-primary' : ($isActive ? 'text-main' : 'text-muted') ?>" style="font-size: 0.78rem;">
                        <?= htmlspecialchars($stg['label']) ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Line Items & Customer Information -->
    <div class="col-lg-8">
        <!-- Laundry Items Card -->
        <div class="content-card mb-4">
            <div class="content-card-header">
                <div>
                    <h2 class="header-title">Garments & Line Items</h2>
                    <p class="header-subtitle"><?= count($items) ?> distinct item lines registered</p>
                </div>
                <span class="text-secondary small">Currency: INR (₹)</span>
            </div>
            <div class="content-card-body p-0">
                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Item / Clothing</th>
                                <th>Service Category</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Unit Rate</th>
                                <th class="text-end">Line Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $totalQuantity = 0;
                            foreach ($items as $item): 
                                $totalQuantity += (int)$item['quantity'];
                            ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-main"><?= htmlspecialchars($item['item_name']) ?></div>
                                    </td>
                                    <td>
                                        <span class="status-pill status-pill-washing" style="font-size: 0.72rem;">
                                            <span class="status-dot"></span>
                                            <?= htmlspecialchars(!empty($item['catalog_name']) ? $item['catalog_name'] : 'Standard Wash') ?>
                                        </span>
                                    </td>
                                    <td class="text-center font-monospace">
                                        <?= (int)$item['quantity'] ?>
                                    </td>
                                    <td class="text-end font-monospace text-secondary">
                                        ₹<?= number_format((float)$item['unit_price'], 2) ?>
                                    </td>
                                    <td class="text-end font-monospace fw-bold text-main">
                                        ₹<?= number_format((float)$item['subtotal'], 2) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-light">
                            <tr>
                                <th colspan="2" class="text-main">Total Piece Count:</th>
                                <th class="text-center font-monospace"><?= $totalQuantity ?> pcs</th>
                                <th class="text-end text-secondary">Subtotal:</th>
                                <th class="text-end font-monospace text-main">₹<?= number_format((float)$order['subtotal'], 2) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Special Instructions / Notes -->
        <?php if (!empty($order['notes'])): ?>
            <div class="content-card mb-4">
                <div class="content-card-header py-2">
                    <h2 class="header-title fs-6">
                        <i class="fa-solid fa-note-sticky text-muted me-1"></i> Special Wash Notes
                    </h2>
                </div>
                <div class="content-card-body py-3">
                    <p class="text-secondary small mb-0"><?= nl2br(htmlspecialchars($order['notes'])) ?></p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Right Column: Customer Details, Invoicing Summary, and In-place Status Form -->
    <div class="col-lg-4">
        <!-- In-Place Status Workflow Form -->
        <div class="content-card mb-4">
            <div class="content-card-header">
                <div>
                    <h2 class="header-title">Update Workflow Status</h2>
                    <p class="header-subtitle">Real-time order stage update</p>
                </div>
            </div>
            <div class="content-card-body">
                <form method="POST" action="view.php?id=<?= (int)$orderId ?>">
                    <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
                    <input type="hidden" name="action" value="update_status">

                    <div class="mb-3">
                        <label for="order_status" class="form-label">Processing Stage</label>
                        <select name="order_status" id="order_status" class="form-select">
                            <option value="Pending" <?= ($order['order_status'] === 'Pending') ? 'selected' : '' ?>>● Received (Pending)</option>
                            <option value="In Progress" <?= ($order['order_status'] === 'In Progress') ? 'selected' : '' ?>>● Washing / In Progress</option>
                            <option value="Ready for Delivery" <?= ($order['order_status'] === 'Ready for Delivery') ? 'selected' : '' ?>>● Ready for Pickup</option>
                            <option value="Delivered" <?= ($order['order_status'] === 'Delivered') ? 'selected' : '' ?>>● Delivered</option>
                            <option value="Cancelled" <?= ($order['order_status'] === 'Cancelled') ? 'selected' : '' ?>>● Cancelled</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="payment_status" class="form-label">Payment Status</label>
                        <select name="payment_status" id="payment_status" class="form-select">
                            <option value="Pending" <?= ($order['payment_status'] === 'Pending') ? 'selected' : '' ?>>● Pending (Unpaid)</option>
                            <option value="Partially Paid" <?= ($order['payment_status'] === 'Partially Paid') ? 'selected' : '' ?>>● Partially Paid</option>
                            <option value="Paid" <?= ($order['payment_status'] === 'Paid') ? 'selected' : '' ?>>● Paid in Full</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        Update Status
                    </button>
                </form>
            </div>
        </div>

        <!-- Customer Summary Card -->
        <div class="content-card mb-4">
            <div class="content-card-header">
                <h2 class="header-title">Customer Contact</h2>
                <a href="../customers/view.php?id=<?= (int)$order['customer_id'] ?>" class="text-primary small text-decoration-none">
                    View Profile <i class="fa-solid fa-arrow-right small ms-1"></i>
                </a>
            </div>
            <div class="content-card-body">
                <div class="fw-bold text-main fs-6 mb-1"><?= htmlspecialchars($order['customer_name']) ?></div>
                <div class="text-secondary small mb-2">
                    <i class="fa-solid fa-phone me-1 text-muted small"></i>
                    <a href="tel:<?= htmlspecialchars($order['customer_phone']) ?>" class="text-secondary text-decoration-none">
                        <?= htmlspecialchars($order['customer_phone']) ?>
                    </a>
                </div>
                <?php if (!empty($order['customer_email'])): ?>
                    <div class="text-secondary small mb-2">
                        <i class="fa-solid fa-envelope me-1 text-muted small"></i>
                        <a href="mailto:<?= htmlspecialchars($order['customer_email']) ?>" class="text-secondary text-decoration-none">
                            <?= htmlspecialchars($order['customer_email']) ?>
                        </a>
                    </div>
                <?php endif; ?>
                <?php if (!empty($order['customer_address'])): ?>
                    <div class="text-secondary small pt-2 border-top">
                        <i class="fa-solid fa-location-dot me-1 text-muted small"></i>
                        <?= htmlspecialchars($order['customer_address']) ?><?= !empty($order['customer_city']) ? ', ' . htmlspecialchars($order['customer_city']) : '' ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Financial Calculation Summary Card -->
        <div class="content-card mb-0">
            <div class="content-card-header py-2">
                <h2 class="header-title fs-6">Pricing Summary</h2>
                <span class="text-muted small">INR (₹)</span>
            </div>
            <div class="content-card-body p-3">
                <div class="pricing-summary-row">
                    <span>Gross Subtotal:</span>
                    <span class="font-monospace fw-semibold text-main">₹<?= number_format((float)$order['subtotal'], 2) ?></span>
                </div>
                <?php if ((float)$order['discount'] > 0): ?>
                    <div class="pricing-summary-row">
                        <span>Discount applied:</span>
                        <span class="font-monospace text-secondary">-₹<?= number_format((float)$order['discount'], 2) ?></span>
                    </div>
                <?php endif; ?>
                <div class="pricing-summary-row total-row">
                    <div>
                        <div class="text-main fw-bold">Grand Total</div>
                        <div class="text-secondary" style="font-size: 0.72rem; font-weight: normal;">Net payable</div>
                    </div>
                    <div class="pricing-grand-total">₹<?= number_format((float)$order['total_amount'], 2) ?></div>
                </div>

                <div class="mt-3 pt-3 border-top d-flex justify-content-between align-items-center">
                    <span class="text-secondary small">Payment Record:</span>
                    <?php if ($order['payment_status'] === 'Paid'): ?>
                        <span class="status-pill status-pill-paid">
                            <span class="status-dot"></span> Paid
                        </span>
                    <?php else: ?>
                        <span class="status-pill status-pill-unpaid">
                            <span class="status-dot"></span> <?= htmlspecialchars($order['payment_status']) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
