<?php
/**
 * View Customer Profile & Order History
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Customer Profile - Laundry Management System';
$topbarTitle = 'Customers';
$activePage = 'customers';

$pdo = getDBConnection();

$customerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$customerId || $customerId <= 0) {
    setFlash('danger', 'Invalid customer ID provided.');
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM `customers` WHERE `id` = :id LIMIT 1");
    $stmt->execute([':id' => $customerId]);
    $customer = $stmt->fetch();

    if (!$customer) {
        setFlash('danger', 'Customer not found or has been removed.');
        header('Location: index.php');
        exit;
    }

    // Customer order history
    $orderStmt = $pdo->prepare("SELECT o.*, COUNT(oi.id) as items_count, COALESCE(SUM(oi.quantity), 0) as total_pieces
                                FROM `orders` o
                                LEFT JOIN `order_items` oi ON o.id = oi.order_id
                                WHERE o.customer_id = :cid
                                GROUP BY o.id
                                ORDER BY o.id DESC");
    $orderStmt->execute([':cid' => $customerId]);
    $customerOrders = $orderStmt->fetchAll();

} catch (PDOException $e) {
    error_log("Fetch customer error in view.php: " . $e->getMessage());
    setFlash('danger', 'Unable to retrieve customer details.');
    header('Location: index.php');
    exit;
}

$nameParts = explode(' ', trim($customer['name']));
$initials = (count($nameParts) >= 2) 
    ? strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[1], 0, 1))
    : strtoupper(substr($customer['name'], 0, 2));

$flashSuccess = getFlash('success');
$flashDanger = getFlash('danger');

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header & Quick Actions -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div class="d-flex align-items-center gap-3">
        <div class="customer-avatar" style="width: 44px; height: 44px; font-size: 1rem;">
            <?= htmlspecialchars($initials) ?>
        </div>
        <div>
            <div class="d-flex align-items-center gap-2">
                <h1 class="h3 fw-bold mb-0 text-main"><?= htmlspecialchars($customer['name']) ?></h1>
                <?php if (strcasecmp($customer['status'], 'Active') === 0): ?>
                    <span class="status-pill status-pill-active">
                        <span class="status-dot"></span> Active
                    </span>
                <?php else: ?>
                    <span class="status-pill status-pill-inactive">
                        <span class="status-dot"></span> Inactive
                    </span>
                <?php endif; ?>
            </div>
            <div class="text-secondary small">Customer Account: <span class="font-monospace fw-semibold text-main">#<?= htmlspecialchars($customer['id']) ?></span> &bull; Member since <?= date('M Y', strtotime($customer['created_at'])) ?></div>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="../orders/add.php?customer_id=<?= (int)$customer['id'] ?>" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus me-1"></i> + Create Order
        </a>
        <a href="edit.php?id=<?= (int)$customer['id'] ?>" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-pen-to-square me-1"></i> Edit Profile
        </a>
        <a href="index.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Directory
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

<!-- Contact Details Row -->
<div class="row g-4 mb-4">
    <!-- Phone -->
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-label">Primary Phone</span>
                <div class="stat-card-icon">
                    <i class="fa-solid fa-phone"></i>
                </div>
            </div>
            <div class="fw-bold text-main fs-6 mb-1"><?= htmlspecialchars($customer['phone']) ?></div>
            <div class="text-secondary small">Direct contact</div>
        </div>
    </div>

    <!-- Email -->
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-label">Email Address</span>
                <div class="stat-card-icon">
                    <i class="fa-solid fa-envelope"></i>
                </div>
            </div>
            <div class="fw-bold text-main fs-6 mb-1 text-truncate" title="<?= htmlspecialchars($customer['email'] ?? 'Not provided') ?>">
                <?= !empty($customer['email']) ? htmlspecialchars($customer['email']) : '<span class="text-muted fw-normal">Not provided</span>' ?>
            </div>
            <div class="text-secondary small">Billing & notifications</div>
        </div>
    </div>

    <!-- City -->
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-label">City / Hub</span>
                <div class="stat-card-icon">
                    <i class="fa-solid fa-location-dot"></i>
                </div>
            </div>
            <div class="fw-bold text-main fs-6 mb-1">
                <?= !empty($customer['city']) ? htmlspecialchars($customer['city']) : '<span class="text-muted fw-normal">Unspecified</span>' ?>
            </div>
            <div class="text-secondary small">Service area</div>
        </div>
    </div>

    <!-- Orders Placed -->
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-card-header">
                <span class="stat-card-label">Total Orders</span>
                <div class="stat-card-icon">
                    <i class="fa-solid fa-receipt"></i>
                </div>
            </div>
            <div class="stat-card-number mb-1"><?= count($customerOrders) ?></div>
            <div class="text-secondary small">Lifetime activity</div>
        </div>
    </div>
</div>

<!-- Street Address Notice if available -->
<?php if (!empty($customer['address'])): ?>
    <div class="content-card mb-4">
        <div class="content-card-body py-3 d-flex align-items-center gap-3">
            <div class="stat-card-icon" style="width: 32px; height: 32px; font-size: 0.85rem;">
                <i class="fa-solid fa-truck-ramp-box"></i>
            </div>
            <div>
                <div class="fw-semibold text-main small">Pickup & Delivery Address:</div>
                <div class="text-secondary small"><?= htmlspecialchars($customer['address']) ?></div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Order History for this Customer -->
<div class="content-card">
    <div class="content-card-header">
        <div>
            <h2 class="header-title">Order History</h2>
            <p class="header-subtitle">All laundry drop-offs recorded for this customer</p>
        </div>
        <a href="../orders/add.php?customer_id=<?= (int)$customer['id'] ?>" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus me-1"></i> New Order
        </a>
    </div>
    <div class="content-card-body p-0">
        <?php if (!empty($customerOrders)): ?>
            <div class="table-responsive">
                <table class="table custom-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 140px;">Order #</th>
                            <th>Intake Date</th>
                            <th>Delivery Target</th>
                            <th>Pieces</th>
                            <th>Total (₹)</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th class="text-end" style="width: 100px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customerOrders as $co): ?>
                            <tr>
                                <td>
                                    <a href="../orders/view.php?id=<?= (int)$co['id'] ?>" class="font-monospace fw-bold text-primary text-decoration-none">
                                        <?= htmlspecialchars($co['order_number']) ?>
                                    </a>
                                </td>
                                <td class="text-secondary small">
                                    <i class="fa-regular fa-calendar me-1"></i>
                                    <?= date('d M Y', strtotime($co['order_date'])) ?>
                                </td>
                                <td class="text-secondary small">
                                    <?= !empty($co['delivery_date']) ? date('d M Y', strtotime($co['delivery_date'])) : '—' ?>
                                </td>
                                <td>
                                    <span class="status-pill status-pill-washing" style="font-size: 0.72rem;">
                                        <span class="status-dot"></span>
                                        <?= (int)$co['total_pieces'] ?> pcs
                                    </span>
                                </td>
                                <td>
                                    <span class="fw-bold font-monospace text-main">
                                        ₹<?= number_format((float)$co['total_amount'], 2) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($co['payment_status'] === 'Paid'): ?>
                                        <span class="status-pill status-pill-paid">
                                            <span class="status-dot"></span> Paid
                                        </span>
                                    <?php else: ?>
                                        <span class="status-pill status-pill-unpaid">
                                            <span class="status-dot"></span> Pending
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $pillClass = match($co['order_status']) {
                                        'Delivered'          => 'status-pill-delivered',
                                        'Ready for Delivery' => 'status-pill-ready',
                                        'In Progress'        => 'status-pill-washing',
                                        'Cancelled'          => 'status-pill-cancelled',
                                        default              => 'status-pill-received',
                                    };
                                    ?>
                                    <span class="status-pill <?= $pillClass ?>">
                                        <span class="status-dot"></span> <?= htmlspecialchars($co['order_status']) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="../orders/view.php?id=<?= (int)$co['id'] ?>" class="btn btn-secondary btn-sm" title="View Order">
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
                <i class="fa-solid fa-basket-shopping fs-2 mb-2 text-muted"></i>
                <div class="fw-semibold text-main">No orders recorded yet</div>
                <p class="small text-muted mb-3">Create the first laundry order for <?= htmlspecialchars($customer['name']) ?>.</p>
                <a href="../orders/add.php?customer_id=<?= (int)$customer['id'] ?>" class="btn btn-primary btn-sm">
                    + Create Order for Customer
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
