<?php
/**
 * Reports & Business Analytics
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Reports & Analytics - Laundry Management System';
$topbarTitle = 'Reports';
$activePage = 'reports';

$pdo = getDBConnection();

$totalRevenue = 0.00;
$totalOrders = 0;
$totalCustomers = 0;
$topServices = [];

try {
    $totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM `orders` WHERE `payment_status` = 'Paid'")->fetchColumn();
    $totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM `orders`")->fetchColumn();
    $totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM `customers`")->fetchColumn();

    // Top services by volume
    $topServicesStmt = $pdo->query("SELECT oi.item_name, COUNT(oi.id) as order_count, SUM(oi.quantity) as total_qty, SUM(oi.subtotal) as total_revenue
                                    FROM `order_items` oi
                                    GROUP BY oi.item_name
                                    ORDER BY total_qty DESC
                                    LIMIT 5");
    $topServices = $topServicesStmt->fetchAll();

} catch (Exception $e) {
    error_log("Reports load error: " . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header Row -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h1 class="h3 fw-bold mb-0 text-main">Business Reports & Analytics</h1>
            <span class="status-pill status-pill-washing" style="font-size: 0.74rem;">
                <span class="status-dot"></span> Operations Summary
            </span>
        </div>
        <p class="text-secondary small mb-0">Financial statements, customer acquisition, and service utilization reports.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <button onclick="window.print()" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-print me-1"></i> Print Report
        </button>
    </div>
</div>

<!-- Key Performance Indicators -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-md-4">
        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-label">Settled Revenue</span>
                <div class="stat-card-icon">
                    <i class="fa-solid fa-indian-rupee-sign"></i>
                </div>
            </div>
            <div class="stat-card-number">₹<?= number_format($totalRevenue, 2) ?></div>
            <div class="stat-card-footer">
                <span class="text-muted">Realized turnover</span>
                <span class="stat-trend">Financial</span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-md-4">
        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-label">Total Jobs Executed</span>
                <div class="stat-card-icon">
                    <i class="fa-solid fa-clipboard-check"></i>
                </div>
            </div>
            <div class="stat-card-number"><?= number_format($totalOrders) ?></div>
            <div class="stat-card-footer">
                <span class="text-muted">Laundry bookings</span>
                <span class="stat-trend">Volume</span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-md-4">
        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-label">Client Base</span>
                <div class="stat-card-icon">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>
            <div class="stat-card-number"><?= number_format($totalCustomers) ?></div>
            <div class="stat-card-footer">
                <span class="text-muted">Registered accounts</span>
                <span class="stat-trend">Customers</span>
            </div>
        </div>
    </div>
</div>

<!-- Service Performance Breakdown -->
<div class="content-card">
    <div class="content-card-header">
        <div>
            <h2 class="header-title">Popular Laundry Services</h2>
            <p class="header-subtitle">Top garments by processing volume and billing turnover</p>
        </div>
        <span class="text-secondary small">Volume Breakdown</span>
    </div>
    <div class="content-card-body p-0">
        <?php if (!empty($topServices)): ?>
            <div class="table-responsive">
                <table class="table custom-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Clothing Item / Service</th>
                            <th class="text-center">Orders Included</th>
                            <th class="text-center">Total Pieces Processed</th>
                            <th class="text-end">Revenue Generated (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topServices as $ts): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold text-main"><?= htmlspecialchars($ts['item_name']) ?></div>
                                </td>
                                <td class="text-center text-secondary small">
                                    <?= (int)$ts['order_count'] ?> orders
                                </td>
                                <td class="text-center font-monospace">
                                    <span class="status-pill status-pill-washing">
                                        <span class="status-dot"></span> <?= (int)$ts['total_qty'] ?> pcs
                                    </span>
                                </td>
                                <td class="text-end font-monospace fw-bold text-main">
                                    ₹<?= number_format((float)$ts['total_revenue'], 2) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fa-solid fa-chart-pie fs-2 mb-2 text-muted"></i>
                <div class="fw-semibold text-main">No service statistics available yet</div>
                <p class="small text-muted mb-0">Analytics will generate as orders are recorded.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
