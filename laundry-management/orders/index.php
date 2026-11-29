<?php
/**
 * Order Management - Order Listing & Tracking
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Order Management - Laundry Management System';
$topbarTitle = 'Orders';
$activePage = 'orders';

$pdo = getDBConnection();

// Fetch filter inputs
$search        = trim($_GET['search'] ?? '');
$statusFilter  = trim($_GET['status'] ?? '');
$paymentFilter = trim($_GET['payment'] ?? '');

// Base Query with Customer Join & Items Aggregation
$sql = "SELECT 
            o.id,
            o.order_number,
            o.customer_id,
            o.order_date,
            o.delivery_date,
            o.subtotal,
            o.discount,
            o.total_amount,
            o.payment_status,
            o.order_status,
            o.created_at,
            c.name AS customer_name,
            c.phone AS customer_phone,
            COUNT(oi.id) AS items_count,
            COALESCE(SUM(oi.quantity), 0) AS total_pieces,
            GROUP_CONCAT(CONCAT(oi.quantity, ' ', oi.item_name) SEPARATOR ', ') AS item_summary
        FROM `orders` o
        INNER JOIN `customers` c ON o.customer_id = c.id
        LEFT JOIN `order_items` oi ON o.id = oi.order_id
        WHERE 1=1";

$params = [];

if ($search !== '') {
    $sql .= " AND (o.order_number LIKE :searchNumber 
              OR c.name LIKE :searchCustomer 
              OR c.phone LIKE :searchPhone)";
    $searchTerm = '%' . $search . '%';
    $params[':searchNumber']   = $searchTerm;
    $params[':searchCustomer'] = $searchTerm;
    $params[':searchPhone']    = $searchTerm;
}

if ($statusFilter !== '') {
    $sql .= " AND o.order_status = :statusFilter";
    $params[':statusFilter'] = $statusFilter;
}

if ($paymentFilter !== '') {
    $sql .= " AND o.payment_status = :paymentFilter";
    $params[':paymentFilter'] = $paymentFilter;
}

$sql .= " GROUP BY o.id ORDER BY o.id DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();

    // Summary Metrics for Top KPI Cards
    $kpiTotal = (int)$pdo->query("SELECT COUNT(*) FROM `orders`")->fetchColumn();
    $kpiPending = (int)$pdo->query("SELECT COUNT(*) FROM `orders` WHERE `order_status` IN ('Pending', 'In Progress')")->fetchColumn();
    $kpiReady = (int)$pdo->query("SELECT COUNT(*) FROM `orders` WHERE `order_status` = 'Ready for Delivery'")->fetchColumn();
    $kpiDelivered = (int)$pdo->query("SELECT COUNT(*) FROM `orders` WHERE `order_status` = 'Delivered'")->fetchColumn();

} catch (PDOException $e) {
    error_log("Orders query error: " . $e->getMessage());
    $orders = [];
    $kpiTotal = $kpiPending = $kpiReady = $kpiDelivered = 0;
}

$flashSuccess = getFlash('success');
$flashDanger = getFlash('danger');

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header & Create Order Action Row -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h1 class="h3 fw-bold mb-0 text-main">Order Management</h1>
            <span class="status-pill status-pill-washing" style="font-size: 0.74rem;">
                <span class="status-dot"></span> <?= count($orders) ?> <?= (count($orders) === 1) ? 'Order' : 'Orders' ?>
            </span>
        </div>
        <p class="text-secondary small mb-0">
            Intake laundry orders, track garment progress, monitor delivery deadlines, and manage billing.
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="add.php" class="btn btn-primary d-inline-flex align-items-center gap-2">
            <i class="fa-solid fa-plus"></i>
            <span>+ Create Order</span>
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

<!-- 4 Top KPI Cards: White cards with subtle teal accents -->
<div class="row g-3 mb-4">
    <!-- Total Orders -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-label">Total Orders</span>
                <div class="stat-card-icon">
                    <i class="fa-solid fa-clipboard-list"></i>
                </div>
            </div>
            <div class="stat-card-number"><?= number_format($kpiTotal) ?></div>
            <div class="stat-card-footer">
                <span class="text-muted">Recorded lifetime</span>
                <span class="stat-trend">All jobs</span>
            </div>
        </div>
    </div>

    <!-- In Processing -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-label">In Processing</span>
                <div class="stat-card-icon">
                    <i class="fa-solid fa-soap"></i>
                </div>
            </div>
            <div class="stat-card-number"><?= number_format($kpiPending) ?></div>
            <div class="stat-card-footer">
                <span class="text-muted">Washing, dry, press</span>
                <span class="stat-trend">Active</span>
            </div>
        </div>
    </div>

    <!-- Ready for Pickup -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-label">Ready for Pickup</span>
                <div class="stat-card-icon">
                    <i class="fa-solid fa-box-archive"></i>
                </div>
            </div>
            <div class="stat-card-number"><?= number_format($kpiReady) ?></div>
            <div class="stat-card-footer">
                <span class="text-muted">Packed on hanger</span>
                <span class="stat-trend">Ready</span>
            </div>
        </div>
    </div>

    <!-- Delivered -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-label">Completed & Delivered</span>
                <div class="stat-card-icon">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
            <div class="stat-card-number"><?= number_format($kpiDelivered) ?></div>
            <div class="stat-card-footer">
                <span class="text-muted">Dispatched to client</span>
                <span class="stat-trend">Finished</span>
            </div>
        </div>
    </div>
</div>

<!-- Search & Status Filter Toolbar -->
<div class="content-card mb-4">
    <div class="content-card-body py-3">
        <form method="GET" action="index.php" class="row g-2 align-items-center">
            <!-- Search Input -->
            <div class="col-12 col-md-5 col-lg-4">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input type="text" 
                           name="search" 
                           class="form-control border-start-0 ps-0" 
                           placeholder="Search order #, customer, phone..." 
                           value="<?= htmlspecialchars($search) ?>"
                           autocomplete="off">
                </div>
            </div>

            <!-- Order Status Filter -->
            <div class="col-6 col-md-3 col-lg-3">
                <select name="status" class="form-select" onchange="this.form.submit()">
                    <option value="">All Order Statuses</option>
                    <option value="Pending" <?= ($statusFilter === 'Pending') ? 'selected' : '' ?>>Received / Pending</option>
                    <option value="In Progress" <?= ($statusFilter === 'In Progress') ? 'selected' : '' ?>>Washing / In Progress</option>
                    <option value="Ready for Delivery" <?= ($statusFilter === 'Ready for Delivery') ? 'selected' : '' ?>>Ready for Pickup</option>
                    <option value="Delivered" <?= ($statusFilter === 'Delivered') ? 'selected' : '' ?>>Delivered</option>
                    <option value="Cancelled" <?= ($statusFilter === 'Cancelled') ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>

            <!-- Payment Status Filter -->
            <div class="col-6 col-md-3 col-lg-3">
                <select name="payment" class="form-select" onchange="this.form.submit()">
                    <option value="">All Payment Statuses</option>
                    <option value="Pending" <?= ($paymentFilter === 'Pending') ? 'selected' : '' ?>>Payment: Pending</option>
                    <option value="Partially Paid" <?= ($paymentFilter === 'Partially Paid') ? 'selected' : '' ?>>Payment: Partial</option>
                    <option value="Paid" <?= ($paymentFilter === 'Paid') ? 'selected' : '' ?>>Payment: Paid</option>
                </select>
            </div>

            <!-- Filter Buttons -->
            <div class="col-12 col-md-1 col-lg-2 d-flex gap-2 justify-content-md-end">
                <button type="submit" class="btn btn-primary px-3" title="Filter Orders">
                    <i class="fa-solid fa-filter"></i>
                </button>
                <?php if ($search !== '' || $statusFilter !== '' || $paymentFilter !== ''): ?>
                    <a href="index.php" class="btn btn-secondary border" title="Reset Filters">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Order Records Table Card -->
<div class="content-card">
    <div class="content-card-header">
        <div>
            <h2 class="header-title">Order Records</h2>
            <p class="header-subtitle">Live tracking of customer garment packages</p>
        </div>
        <span class="text-secondary small"><?= count($orders) ?> Records</span>
    </div>
    <div class="content-card-body p-0">
        <?php if (!empty($orders)): ?>
            <div class="table-responsive">
                <table class="table custom-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 130px;">Order</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th class="text-end" style="width: 140px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <!-- Order -->
                                <td>
                                    <a href="view.php?id=<?= (int)$o['id'] ?>" class="fw-bold font-monospace text-primary text-decoration-none">
                                        <?= htmlspecialchars($o['order_number']) ?>
                                    </a>
                                </td>

                                <!-- Customer -->
                                <td>
                                    <div class="fw-semibold text-main">
                                        <a href="../customers/view.php?id=<?= (int)$o['customer_id'] ?>" class="text-main text-decoration-none hover-primary">
                                            <?= htmlspecialchars($o['customer_name']) ?>
                                        </a>
                                    </div>
                                    <div class="text-secondary small">
                                        <i class="fa-solid fa-phone me-1 text-muted small"></i>
                                        <?= htmlspecialchars($o['customer_phone']) ?>
                                    </div>
                                </td>

                                <!-- Items -->
                                <td>
                                    <span class="text-secondary small text-truncate d-inline-block" style="max-width: 220px;" title="<?= htmlspecialchars($o['item_summary'] ?? '') ?>">
                                        <?= htmlspecialchars(!empty($o['item_summary']) ? $o['item_summary'] : ($o['total_pieces'] . ' items')) ?>
                                    </span>
                                </td>

                                <!-- Amount -->
                                <td>
                                    <span class="fw-bold font-monospace text-main">
                                        ₹<?= number_format((float)$o['total_amount'], 2) ?>
                                    </span>
                                    <?php if ((float)$o['discount'] > 0): ?>
                                        <div class="text-secondary small" style="font-size: 0.72rem;">
                                            -₹<?= number_format((float)$o['discount'], 2) ?> off
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Payment Status Pill -->
                                <td>
                                    <?php if ($o['payment_status'] === 'Paid'): ?>
                                        <span class="status-pill status-pill-paid">
                                            <span class="status-dot"></span> Paid
                                        </span>
                                    <?php elseif ($o['payment_status'] === 'Partially Paid'): ?>
                                        <span class="status-pill status-pill-partial">
                                            <span class="status-dot"></span> Partial
                                        </span>
                                    <?php else: ?>
                                        <span class="status-pill status-pill-unpaid">
                                            <span class="status-dot"></span> Unpaid
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Order Status Pill -->
                                <td>
                                    <?php
                                    $pillClass = match($o['order_status']) {
                                        'Delivered'          => 'status-pill-delivered',
                                        'Ready for Delivery' => 'status-pill-ready',
                                        'In Progress'        => 'status-pill-washing',
                                        'Cancelled'          => 'status-pill-cancelled',
                                        default              => 'status-pill-received',
                                    };
                                    ?>
                                    <span class="status-pill <?= $pillClass ?>">
                                        <span class="status-dot"></span>
                                        <span><?= htmlspecialchars($o['order_status']) ?></span>
                                    </span>
                                </td>

                                <!-- Date -->
                                <td class="text-secondary small">
                                    <?= date('d M Y', strtotime($o['order_date'])) ?>
                                </td>

                                <!-- Actions -->
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="view.php?id=<?= (int)$o['id'] ?>" class="btn-action-icon" title="View Order">
                                            <i class="fa-solid fa-eye text-primary"></i>
                                        </a>
                                        <a href="invoice.php?id=<?= (int)$o['id'] ?>" class="btn-action-icon" title="Print Invoice" target="_blank">
                                            <i class="fa-solid fa-print"></i>
                                        </a>
                                        <a href="edit.php?id=<?= (int)$o['id'] ?>" class="btn-action-icon" title="Edit Order">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <button type="button" 
                                                class="btn-action-icon danger" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#deleteOrderModal" 
                                                data-order-id="<?= (int)$o['id'] ?>" 
                                                data-order-number="<?= htmlspecialchars($o['order_number'], ENT_QUOTES) ?>"
                                                title="Delete Order">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fa-solid fa-box-open fs-2 mb-2 text-muted"></i>
                <div class="fw-semibold text-main">No orders found</div>
                <p class="small text-muted mb-3">
                    <?php if ($search !== '' || $statusFilter !== '' || $paymentFilter !== ''): ?>
                        No orders match your filter criteria.
                    <?php else: ?>
                        No orders have been recorded in the system yet.
                    <?php endif; ?>
                </p>
                <a href="add.php" class="btn btn-primary btn-sm">
                    + Create First Order
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Order Modal -->
<div class="modal fade" id="deleteOrderModal" tabindex="-1" aria-labelledby="deleteOrderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-card);">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fs-6 fw-bold text-main" id="deleteOrderModalLabel">
                    <i class="fa-solid fa-triangle-exclamation text-danger me-2"></i> Confirm Order Deletion
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-3">
                <p class="text-secondary small mb-2">
                    Are you sure you want to permanently delete order <strong class="text-main" id="modalOrderNumber"></strong>?
                </p>
                <div class="p-2 bg-light rounded text-muted" style="font-size: 0.78rem;">
                    <i class="fa-solid fa-circle-info me-1"></i> This action removes all associated garment line items and transactions.
                </div>
            </div>
            <div class="modal-footer border-top py-2">
                <form method="POST" action="delete.php" id="deleteOrderForm">
                    <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
                    <input type="hidden" name="order_id" id="modalOrderId" value="">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm">Delete Order</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const deleteOrderModal = document.getElementById('deleteOrderModal');
    if (deleteOrderModal) {
        deleteOrderModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const orderId = button.getAttribute('data-order-id');
            const orderNumber = button.getAttribute('data-order-number');

            document.getElementById('modalOrderId').value = orderId;
            document.getElementById('modalOrderNumber').textContent = orderNumber;
        });
    }
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
