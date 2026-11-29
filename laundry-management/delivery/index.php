<?php
/**
 * Logistics - Delivery Management
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Logistics - Delivery Management - Laundry Management System';
$topbarTitle = 'Delivery';
$activePage = 'delivery';

$pdo = getDBConnection();

$deliveries = [];
try {
    $stmt = $pdo->query("SELECT o.*, c.name as customer_name, c.phone as customer_phone, c.address as customer_address, c.city as customer_city 
                         FROM `orders` o 
                         INNER JOIN `customers` c ON o.customer_id = c.id 
                         WHERE o.order_status IN ('Ready for Delivery', 'Delivered') 
                         ORDER BY o.delivery_date ASC, o.id DESC");
    $deliveries = $stmt->fetchAll();
} catch (Exception $e) {
    $deliveries = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header Row -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h1 class="h3 fw-bold mb-0 text-main">Garment Delivery Queue</h1>
            <span class="status-pill status-pill-ready" style="font-size: 0.74rem;">
                <span class="status-dot"></span> <?= count($deliveries) ?> In Queue
            </span>
        </div>
        <p class="text-secondary small mb-0">Packed garments ready for store counter pickup or home delivery dispatch.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="../orders/index.php?status=Ready+for+Delivery" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-filter me-1"></i> Ready Only
        </a>
    </div>
</div>

<!-- Deliveries Table Card -->
<div class="content-card">
    <div class="content-card-header">
        <div>
            <h2 class="header-title">Delivery Schedule</h2>
            <p class="header-subtitle">Orders packaged and ready for handover</p>
        </div>
    </div>
    <div class="content-card-body p-0">
        <?php if (!empty($deliveries)): ?>
            <div class="table-responsive">
                <table class="table custom-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 140px;">Order #</th>
                            <th>Customer</th>
                            <th>Destination Address</th>
                            <th>Promised Date</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th class="text-end" style="width: 100px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($deliveries as $d): ?>
                            <tr>
                                <td>
                                    <a href="../orders/view.php?id=<?= (int)$d['id'] ?>" class="font-monospace fw-bold text-primary text-decoration-none">
                                        <?= htmlspecialchars($d['order_number']) ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="fw-semibold text-main"><?= htmlspecialchars($d['customer_name']) ?></div>
                                    <div class="text-secondary small"><?= htmlspecialchars($d['customer_phone']) ?></div>
                                </td>
                                <td>
                                    <span class="text-secondary small text-truncate d-inline-block" style="max-width: 250px;">
                                        <?= !empty($d['customer_address']) ? htmlspecialchars($d['customer_address'] . ', ' . $d['customer_city']) : 'Counter Pickup' ?>
                                    </span>
                                </td>
                                <td class="text-secondary small">
                                    <i class="fa-regular fa-calendar me-1"></i>
                                    <?= !empty($d['delivery_date']) ? date('d M Y', strtotime($d['delivery_date'])) : 'Standard' ?>
                                </td>
                                <td>
                                    <?php if ($d['payment_status'] === 'Paid'): ?>
                                        <span class="status-pill status-pill-paid">
                                            <span class="status-dot"></span> Paid
                                        </span>
                                    <?php else: ?>
                                        <span class="status-pill status-pill-unpaid">
                                            <span class="status-dot"></span> Unpaid
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($d['order_status'] === 'Delivered'): ?>
                                        <span class="status-pill status-pill-delivered">
                                            <span class="status-dot"></span> Delivered
                                        </span>
                                    <?php else: ?>
                                        <span class="status-pill status-pill-ready">
                                            <span class="status-dot"></span> Ready for Pickup
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="../orders/view.php?id=<?= (int)$d['id'] ?>" class="btn btn-secondary btn-sm">
                                        View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fa-solid fa-truck-fast fs-2 mb-2 text-muted"></i>
                <div class="fw-semibold text-main">No orders currently waiting for delivery</div>
                <p class="small text-muted mb-0">When orders are marked "Ready for Pickup", they appear here automatically.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
