<?php
/**
 * Billing & Payments Overview
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Billing & Payments - Laundry Management System';
$topbarTitle = 'Payments';
$activePage = 'payments';

$pdo = getDBConnection();

$totalPaid = 0.00;
$totalPending = 0.00;
$paymentRecords = [];

try {
    // Financial metrics
    $totalPaid = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM `orders` WHERE `payment_status` = 'Paid'")->fetchColumn();
    $totalPending = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM `orders` WHERE `payment_status` != 'Paid'")->fetchColumn();

    // Query transactions from orders
    $stmt = $pdo->query("SELECT o.id, o.order_number, o.order_date, o.subtotal, o.discount, o.total_amount, o.payment_status, o.order_status, c.name as customer_name, c.phone as customer_phone
                         FROM `orders` o
                         INNER JOIN `customers` c ON o.customer_id = c.id
                         ORDER BY o.id DESC");
    $paymentRecords = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Payments load error: " . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header Row -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h1 class="h3 fw-bold mb-0 text-main">Billing & Payment Records</h1>
            <span class="status-pill status-pill-washing" style="font-size: 0.74rem;">
                <span class="status-dot"></span> <?= count($paymentRecords) ?> Transactions
            </span>
        </div>
        <p class="text-secondary small mb-0">Track cash, card, and digital payment collections against customer laundry orders.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="../orders/index.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-clipboard-list me-1"></i> Orders Directory
        </a>
    </div>
</div>

<!-- Financial KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-md-4">
        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-label">Total Realized Revenue</span>
                <div class="stat-card-icon">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
            <div class="stat-card-number">₹<?= number_format($totalPaid, 2) ?></div>
            <div class="stat-card-footer">
                <span class="text-muted">Settled in full</span>
                <span class="stat-trend">Paid</span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-md-4">
        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-label">Pending Receivables</span>
                <div class="stat-card-icon">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
            </div>
            <div class="stat-card-number text-main">₹<?= number_format($totalPending, 2) ?></div>
            <div class="stat-card-footer">
                <span class="text-muted">Awaiting counter collection</span>
                <span class="text-secondary small">Pending</span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-md-4">
        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-label">Gross Order Volume</span>
                <div class="stat-card-icon">
                    <i class="fa-solid fa-receipt"></i>
                </div>
            </div>
            <div class="stat-card-number">₹<?= number_format($totalPaid + $totalPending, 2) ?></div>
            <div class="stat-card-footer">
                <span class="text-muted">All active bookings</span>
                <span class="stat-trend">Total</span>
            </div>
        </div>
    </div>
</div>

<!-- Transactions Table Card -->
<div class="content-card">
    <div class="content-card-header">
        <div>
            <h2 class="header-title">Payment Ledger</h2>
            <p class="header-subtitle">Itemized order payment settlement records</p>
        </div>
        <span class="text-secondary small">INR (₹)</span>
    </div>
    <div class="content-card-body p-0">
        <?php if (!empty($paymentRecords)): ?>
            <div class="table-responsive">
                <table class="table custom-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 140px;">Order #</th>
                            <th>Customer</th>
                            <th>Order Date</th>
                            <th>Gross Amount</th>
                            <th>Discount</th>
                            <th>Net Total (₹)</th>
                            <th>Payment Status</th>
                            <th class="text-end" style="width: 110px;">Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($paymentRecords as $pr): ?>
                            <tr>
                                <td>
                                    <a href="../orders/view.php?id=<?= (int)$pr['id'] ?>" class="font-monospace fw-bold text-primary text-decoration-none">
                                        <?= htmlspecialchars($pr['order_number']) ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="fw-semibold text-main"><?= htmlspecialchars($pr['customer_name']) ?></div>
                                    <div class="text-secondary small"><?= htmlspecialchars($pr['customer_phone']) ?></div>
                                </td>
                                <td class="text-secondary small">
                                    <i class="fa-regular fa-calendar me-1"></i>
                                    <?= date('d M Y', strtotime($pr['order_date'])) ?>
                                </td>
                                <td class="font-monospace text-secondary">
                                    ₹<?= number_format((float)$pr['subtotal'], 2) ?>
                                </td>
                                <td class="font-monospace text-secondary">
                                    <?= ((float)$pr['discount'] > 0) ? '-₹' . number_format((float)$pr['discount'], 2) : '—' ?>
                                </td>
                                <td>
                                    <span class="fw-bold font-monospace text-main">
                                        ₹<?= number_format((float)$pr['total_amount'], 2) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($pr['payment_status'] === 'Paid'): ?>
                                        <span class="status-pill status-pill-paid">
                                            <span class="status-dot"></span> Paid
                                        </span>
                                    <?php elseif ($pr['payment_status'] === 'Partially Paid'): ?>
                                        <span class="status-pill status-pill-partial">
                                            <span class="status-dot"></span> Partial
                                        </span>
                                    <?php else: ?>
                                        <span class="status-pill status-pill-unpaid">
                                            <span class="status-dot"></span> Pending
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="../orders/invoice.php?id=<?= (int)$pr['id'] ?>" class="btn btn-secondary btn-sm" target="_blank" title="Print Invoice">
                                        <i class="fa-solid fa-print me-1"></i> Invoice
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fa-solid fa-credit-card fs-2 mb-2 text-muted"></i>
                <div class="fw-semibold text-main">No payment transactions recorded yet</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
