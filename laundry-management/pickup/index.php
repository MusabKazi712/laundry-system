<?php
/**
 * Logistics - Pickup Management
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Logistics - Pickup Management - Laundry Management System';
$topbarTitle = 'Pickup';
$activePage = 'pickup';

$pdo = getDBConnection();

// Fetch orders needing customer garment intake / pickup
$pickups = [];
try {
    $stmt = $pdo->query("SELECT o.*, c.name as customer_name, c.phone as customer_phone, c.address as customer_address, c.city as customer_city 
                         FROM `orders` o 
                         INNER JOIN `customers` c ON o.customer_id = c.id 
                         WHERE o.order_status IN ('Pending', 'In Progress') 
                         ORDER BY o.order_date DESC");
    $pickups = $stmt->fetchAll();
} catch (Exception $e) {
    $pickups = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header Row -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h1 class="h3 fw-bold mb-0 text-main">Garment Pickup Queue</h1>
            <span class="status-pill status-pill-washing" style="font-size: 0.74rem;">
                <span class="status-dot"></span> <?= count($pickups) ?> Scheduled
            </span>
        </div>
        <p class="text-secondary small mb-0">Customer drop-off reception, home garment pickup dispatch, and intake coordination.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="../orders/add.php" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus me-1"></i> + New Pickup Order
        </a>
    </div>
</div>

<!-- Pickups Table Card -->
<div class="content-card">
    <div class="content-card-header">
        <div>
            <h2 class="header-title">Pickup Schedule</h2>
            <p class="header-subtitle">Orders requiring pickup verification</p>
        </div>
    </div>
    <div class="content-card-body p-0">
        <?php if (!empty($pickups)): ?>
            <div class="table-responsive">
                <table class="table custom-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 140px;">Order #</th>
                            <th>Customer</th>
                            <th>Pickup Address</th>
                            <th>Intake Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th class="text-end" style="width: 100px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pickups as $p): ?>
                            <tr>
                                <td>
                                    <a href="../orders/view.php?id=<?= (int)$p['id'] ?>" class="font-monospace fw-bold text-primary text-decoration-none">
                                        <?= htmlspecialchars($p['order_number']) ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="fw-semibold text-main"><?= htmlspecialchars($p['customer_name']) ?></div>
                                    <div class="text-secondary small"><?= htmlspecialchars($p['customer_phone']) ?></div>
                                </td>
                                <td>
                                    <span class="text-secondary small text-truncate d-inline-block" style="max-width: 250px;">
                                        <?= !empty($p['customer_address']) ? htmlspecialchars($p['customer_address'] . ', ' . $p['customer_city']) : 'Store Drop-off' ?>
                                    </span>
                                </td>
                                <td class="text-secondary small">
                                    <i class="fa-regular fa-calendar me-1"></i>
                                    <?= date('d M Y', strtotime($p['order_date'])) ?>
                                </td>
                                <td class="fw-bold font-monospace text-main">
                                    ₹<?= number_format((float)$p['total_amount'], 2) ?>
                                </td>
                                <td>
                                    <span class="status-pill status-pill-washing">
                                        <span class="status-dot"></span> <?= htmlspecialchars($p['order_status']) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="../orders/view.php?id=<?= (int)$p['id'] ?>" class="btn btn-secondary btn-sm">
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
                <i class="fa-solid fa-box-archive fs-2 mb-2 text-muted"></i>
                <div class="fw-semibold text-main">No pending pickups</div>
                <p class="small text-muted mb-0">All customer garment intake orders have been collected.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
