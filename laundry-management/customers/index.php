<?php
/**
 * Customer Management - Index / Directory View
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Customer Directory - Laundry Management System';
$topbarTitle = 'Customers';
$activePage = 'customers';

$pdo = getDBConnection();

// Handle search query
$searchQuery = trim($_GET['search'] ?? '');
$customers = [];
$totalCount = 0;

try {
    $sql = "SELECT 
                c.id, c.name, c.phone, c.email, c.address, c.city, c.status, c.created_at,
                COUNT(o.id) AS total_orders,
                MAX(o.order_date) AS last_order_date
            FROM `customers` c
            LEFT JOIN `orders` o ON c.id = o.customer_id
            WHERE 1=1";

    $params = [];
    if ($searchQuery !== '') {
        $sql .= " AND (c.name LIKE :searchName OR c.phone LIKE :searchPhone OR c.email LIKE :searchEmail)";
        $searchTerm = '%' . $searchQuery . '%';
        $params[':searchName']  = $searchTerm;
        $params[':searchPhone'] = $searchTerm;
        $params[':searchEmail'] = $searchTerm;
    }

    $sql .= " GROUP BY c.id ORDER BY c.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $customers = $stmt->fetchAll();
    $totalCount = count($customers);

} catch (PDOException $e) {
    error_log("Customers index query error: " . $e->getMessage());
    $customers = [];
    $totalCount = 0;
}

// Calculate operational summary metrics
$totalRegistered = count($customers);
$activeAccounts = 0;
$repeatClients = 0;
$totalOrdersHandled = 0;

foreach ($customers as $item) {
    if (strcasecmp($item['status'], 'Active') === 0) {
        $activeAccounts++;
    }
    if ((int)$item['total_orders'] > 1) {
        $repeatClients++;
    }
    $totalOrdersHandled += (int)$item['total_orders'];
}

$avatarThemes = [
    ['bg' => '#EBF7F7', 'text' => '#16A6A0', 'border' => '#97DDD9'],
    ['bg' => '#EEF2FF', 'text' => '#4F46E5', 'border' => '#C7D2FE'],
    ['bg' => '#FDF6EC', 'text' => '#D97706', 'border' => '#F7DAB0'],
    ['bg' => '#EAF7F1', 'text' => '#22A06B', 'border' => '#BAE8D3'],
    ['bg' => '#FAF5FF', 'text' => '#7C3AED', 'border' => '#E9D5FF'],
    ['bg' => '#EFF6FF', 'text' => '#2563EB', 'border' => '#BFDBFE'],
];

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header & Add Customer Button Row -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h1 class="h3 fw-bold mb-0 text-main">Customer Directory</h1>
            <span class="status-pill status-pill-washing" style="font-size: 0.74rem;">
                <span class="status-dot"></span> <?= $totalCount ?> <?= ($totalCount === 1) ? 'Account' : 'Accounts' ?>
            </span>
        </div>
        <p class="text-secondary small mb-0">
            Maintain customer contact directory, verify orders history, and manage accounts.
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="add.php" class="btn btn-primary d-inline-flex align-items-center gap-2 shadow-sm">
            <i class="fa-solid fa-user-plus"></i>
            <span>+ Add Customer</span>
        </a>
    </div>
</div>

<!-- Operational Metric Strip -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-card-label" style="font-size: 0.72rem;">Total Registered</div>
                    <div class="h4 fw-bold mb-0 text-main"><?= $totalRegistered ?></div>
                </div>
                <div class="stat-card-icon" style="background-color: #EBF7F7; color: #16A6A0; border-color: #D0F0EE;">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-card-label" style="font-size: 0.72rem;">Active Accounts</div>
                    <div class="h4 fw-bold mb-0 text-main"><?= $activeAccounts ?></div>
                </div>
                <div class="stat-card-icon" style="background-color: #EAF7F1; color: #22A06B; border-color: #BAE8D3;">
                    <i class="fa-solid fa-user-check"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-card-label" style="font-size: 0.72rem;">Repeat Clients</div>
                    <div class="h4 fw-bold mb-0 text-main"><?= $repeatClients ?></div>
                </div>
                <div class="stat-card-icon" style="background-color: #FDF6EC; color: #E9A23B; border-color: #F7DAB0;">
                    <i class="fa-solid fa-repeat"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-card-label" style="font-size: 0.72rem;">Orders Processed</div>
                    <div class="h4 fw-bold mb-0 text-main"><?= $totalOrdersHandled ?></div>
                </div>
                <div class="stat-card-icon" style="background-color: #EEF2FF; color: #4F46E5; border-color: #C7D2FE;">
                    <i class="fa-solid fa-receipt"></i>
                </div>
            </div>
        </div>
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

<!-- Search Toolbar -->
<div class="content-card mb-4">
    <div class="content-card-body py-3">
        <form method="GET" action="index.php" class="row g-2 align-items-center">
            <div class="col-12 col-md-7 col-lg-6">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input type="text" 
                           name="search" 
                           id="customerSearchInput"
                           class="form-control border-start-0 ps-0" 
                           placeholder="Search customer name, phone, or email..." 
                           value="<?= htmlspecialchars($searchQuery) ?>"
                           autocomplete="off">
                    <?php if ($searchQuery !== ''): ?>
                        <a href="index.php" class="btn btn-secondary border" title="Clear Search">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary px-3">
                        Search
                    </button>
                </div>
            </div>
            <div class="col-12 col-md-5 col-lg-6 text-md-end text-secondary small">
                <?php if ($searchQuery !== ''): ?>
                    Showing <strong><?= $totalCount ?></strong> matches for "<strong><?= htmlspecialchars($searchQuery) ?></strong>" &bull; <a href="index.php" class="text-decoration-none fw-semibold">Show all</a>
                <?php else: ?>
                    <span><i class="fa-solid fa-circle-dot text-success me-1 small"></i> Live Database Directory</span>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Customer Table Card -->
<div class="content-card">
    <div class="content-card-header">
        <div>
            <h2 class="header-title">Customer List</h2>
            <p class="header-subtitle">Registered client profiles and contact points</p>
        </div>
        <span class="text-secondary small fw-semibold"><?= $totalCount ?> Accounts</span>
    </div>
    <div class="content-card-body p-0">
        <?php if (!empty($customers)): ?>
            <div class="table-responsive">
                <table class="table custom-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Phone & WhatsApp</th>
                            <th>Orders</th>
                            <th>Last Order</th>
                            <th>Status</th>
                            <th class="text-end" style="width: 150px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customers as $c): 
                            $nameParts = explode(' ', trim($c['name']));
                            $initials = (count($nameParts) >= 2) 
                                ? strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[1], 0, 1))
                                : strtoupper(substr($c['name'], 0, 2));

                            $theme = $avatarThemes[$c['id'] % count($avatarThemes)];
                            $cleanPhone = preg_replace('/\D/', '', $c['phone']);
                        ?>
                            <tr>
                                <!-- Customer: Name, Avatar, Email -->
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="customer-avatar" style="background-color: <?= $theme['bg'] ?>; color: <?= $theme['text'] ?>; border-color: <?= $theme['border'] ?>; font-weight: 700;">
                                            <?= htmlspecialchars($initials) ?>
                                        </div>
                                        <div>
                                            <a href="view.php?id=<?= (int)$c['id'] ?>" class="fw-semibold text-main text-decoration-none hover-primary">
                                                <?= htmlspecialchars($c['name']) ?>
                                            </a>
                                            <?php if (!empty($c['email'])): ?>
                                                <div class="text-secondary small">
                                                    <?= htmlspecialchars($c['email']) ?>
                                                </div>
                                            <?php elseif (!empty($c['city'])): ?>
                                                <div class="text-secondary small">
                                                    <i class="fa-solid fa-location-dot me-1 text-muted" style="font-size: 0.7rem;"></i><?= htmlspecialchars($c['city']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>

                                <!-- Phone & WhatsApp -->
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <a href="tel:<?= htmlspecialchars($c['phone']) ?>" class="text-secondary text-decoration-none">
                                            <i class="fa-solid fa-phone text-muted me-1 small"></i>
                                            <span class="text-main fw-medium"><?= htmlspecialchars($c['phone']) ?></span>
                                        </a>
                                        <?php if (!empty($cleanPhone)): ?>
                                            <a href="https://wa.me/<?= htmlspecialchars($cleanPhone) ?>" 
                                               target="_blank" 
                                               rel="noopener noreferrer" 
                                               class="btn-action-icon text-success" 
                                               style="width: 24px; height: 24px; font-size: 0.78rem;" 
                                               title="Chat on WhatsApp">
                                                <i class="fa-brands fa-whatsapp"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- Orders Count -->
                                <td>
                                    <span class="status-pill status-pill-washing" style="font-size: 0.74rem;">
                                        <i class="fa-solid fa-shirt me-1 small" style="font-size: 0.65rem;"></i>
                                        <span><?= (int)$c['total_orders'] ?> <?= ((int)$c['total_orders'] === 1) ? 'Order' : 'Orders' ?></span>
                                    </span>
                                </td>

                                <!-- Last Order -->
                                <td class="text-secondary small">
                                    <?php if (!empty($c['last_order_date'])): ?>
                                        <i class="fa-regular fa-calendar me-1 text-muted"></i>
                                        <?= date('d M Y', strtotime($c['last_order_date'])) ?>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">No orders yet</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Status -->
                                <td>
                                    <?php if (strcasecmp($c['status'], 'Active') === 0): ?>
                                        <span class="status-pill status-pill-active">
                                            <span class="status-dot"></span> Active
                                        </span>
                                    <?php else: ?>
                                        <span class="status-pill status-pill-inactive">
                                            <span class="status-dot"></span> Inactive
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Actions -->
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="../orders/add.php?customer_id=<?= (int)$c['id'] ?>" class="btn-action-icon text-primary" title="New Order (POS)">
                                            <i class="fa-solid fa-cart-plus"></i>
                                        </a>
                                        <a href="view.php?id=<?= (int)$c['id'] ?>" class="btn-action-icon" title="View Profile">
                                            <i class="fa-solid fa-eye text-primary"></i>
                                        </a>
                                        <a href="edit.php?id=<?= (int)$c['id'] ?>" class="btn-action-icon" title="Edit Customer">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <button type="button" 
                                                class="btn-action-icon danger delete-btn" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#deleteModal" 
                                                data-customer-id="<?= (int)$c['id'] ?>" 
                                                data-customer-name="<?= htmlspecialchars($c['name'], ENT_QUOTES) ?>"
                                                title="Delete Customer">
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
                <i class="fa-solid fa-users-slash fs-2 mb-2 text-muted"></i>
                <div class="fw-semibold text-main">No customers found</div>
                <p class="small text-muted mb-3">
                    <?php if ($searchQuery !== ''): ?>
                        No matches found for "<strong><?= htmlspecialchars($searchQuery) ?></strong>".
                    <?php else: ?>
                        Your customer directory is currently empty.
                    <?php endif; ?>
                </p>
                <a href="add.php" class="btn btn-primary btn-sm">
                    + Add New Customer
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Safe Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-card);">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fs-6 fw-bold text-main" id="deleteModalLabel">
                    <i class="fa-solid fa-triangle-exclamation text-danger me-2"></i> Confirm Customer Deletion
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-3">
                <p class="text-secondary small mb-2">
                    Are you sure you want to delete customer <strong class="text-main" id="modalCustomerName"></strong>?
                </p>
                <div class="p-2 bg-light rounded text-muted" style="font-size: 0.78rem;">
                    <i class="fa-solid fa-circle-info me-1"></i> Customers associated with active or past orders cannot be removed to maintain accounting integrity.
                </div>
            </div>
            <div class="modal-footer border-top py-2">
                <form method="POST" action="delete.php" id="deleteForm">
                    <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
                    <input type="hidden" name="customer_id" id="modalCustomerId" value="">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm">Delete Customer</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const deleteModal = document.getElementById('deleteModal');
    if (deleteModal) {
        deleteModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const customerId = button.getAttribute('data-customer-id');
            const customerName = button.getAttribute('data-customer-name');

            document.getElementById('modalCustomerId').value = customerId;
            document.getElementById('modalCustomerName').textContent = customerName;
        });
    }
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
