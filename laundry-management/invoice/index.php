<?php
/**
 * Invoices & Receipts Management
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Invoices & Receipts - Laundry Management System';
$topbarTitle = 'Invoices';
$activePage = 'orders';

$pdo = getDBConnection();

$invoices = [];
try {
    $stmt = $pdo->query("SELECT o.id, o.order_number, o.order_date, o.total_amount, o.payment_status, o.order_status, c.name as customer_name, c.phone as customer_phone
                         FROM `orders` o
                         INNER JOIN `customers` c ON o.customer_id = c.id
                         ORDER BY o.id DESC");
    $invoices = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Invoices load error: " . $e->getMessage());
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header Row -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h1 class="h3 fw-bold mb-0 text-main">Tax Invoices & Receipts</h1>
            <span class="status-pill status-pill-washing" style="font-size: 0.74rem;">
                <span class="status-dot"></span> <?= count($invoices) ?> Issued
            </span>
        </div>
        <p class="text-secondary small mb-0">Generate, print, and audit itemized customer tax invoices.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="../orders/index.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Orders Directory
        </a>
    </div>
</div>

<!-- Invoices Table Card -->
<div class="content-card">
    <div class="content-card-header">
        <div>
            <h2 class="header-title">Invoice Archive</h2>
            <p class="header-subtitle">Printable receipts for customer orders</p>
        </div>
        <span class="text-secondary small">INR (₹)</span>
    </div>
    <div class="content-card-body p-0">
        <?php if (!empty($invoices)): ?>
            <div class="table-responsive">
                <table class="table custom-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 150px;">Invoice / Order</th>
                            <th>Customer Name</th>
                            <th>Issue Date</th>
                            <th>Payable (₹)</th>
                            <th>Payment Status</th>
                            <th class="text-end" style="width: 140px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($invoices as $inv): ?>
                            <tr>
                                <td>
                                    <span class="font-monospace fw-bold text-main">
                                        <?= htmlspecialchars($inv['order_number']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-main"><?= htmlspecialchars($inv['customer_name']) ?></div>
                                    <div class="text-secondary small"><?= htmlspecialchars($inv['customer_phone']) ?></div>
                                </td>
                                <td class="text-secondary small">
                                    <i class="fa-regular fa-calendar me-1"></i>
                                    <?= date('d M Y', strtotime($inv['order_date'])) ?>
                                </td>
                                <td>
                                    <span class="fw-bold font-monospace text-main">
                                        ₹<?= number_format((float)$inv['total_amount'], 2) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($inv['payment_status'] === 'Paid'): ?>
                                        <span class="status-pill status-pill-paid">
                                            <span class="status-dot"></span> Paid
                                        </span>
                                    <?php else: ?>
                                        <span class="status-pill status-pill-unpaid">
                                            <span class="status-dot"></span> <?= htmlspecialchars($inv['payment_status']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="../orders/invoice.php?id=<?= (int)$inv['id'] ?>" class="btn btn-primary btn-sm" target="_blank" title="Print Tax Invoice">
                                        <i class="fa-solid fa-print me-1"></i> Print
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fa-solid fa-file-invoice fs-2 mb-2 text-muted"></i>
                <div class="fw-semibold text-main">No invoices issued yet</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
