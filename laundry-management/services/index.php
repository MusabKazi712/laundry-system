<?php
/**
 * Services & Pricing Catalog
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Services & Pricing - Laundry Management System';
$topbarTitle = 'Services';
$activePage = 'services';

$pdo = getDBConnection();

$services = [];
try {
    $stmt = $pdo->query("SELECT * FROM `services` ORDER BY `category` ASC, `price` ASC");
    $services = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Services load error: " . $e->getMessage());
    $services = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header Row -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h1 class="h3 fw-bold mb-0 text-main">Services & Pricing Catalog</h1>
            <span class="status-pill status-pill-washing" style="font-size: 0.74rem;">
                <span class="status-dot"></span> <?= count($services) ?> Services
            </span>
        </div>
        <p class="text-secondary small mb-0">Garment cleaning service categories and unit rate configurations.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="../orders/add.php" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus me-1"></i> + Create Order
        </a>
    </div>
</div>

<!-- Services Catalog Table Card -->
<div class="content-card">
    <div class="content-card-header">
        <div>
            <h2 class="header-title">Service Rates</h2>
            <p class="header-subtitle">Official laundry business price list</p>
        </div>
        <span class="text-secondary small">Currency: INR (₹)</span>
    </div>
    <div class="content-card-body p-0">
        <?php if (!empty($services)): ?>
            <div class="table-responsive">
                <table class="table custom-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th>Service Name</th>
                            <th>Category</th>
                            <th>Unit Rate (₹)</th>
                            <th>Billing Unit</th>
                            <th>Description</th>
                            <th class="text-end">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $s): ?>
                            <tr>
                                <td class="text-muted small">#<?= htmlspecialchars($s['id']) ?></td>
                                <td>
                                    <span class="fw-semibold text-main"><?= htmlspecialchars($s['name']) ?></span>
                                </td>
                                <td>
                                    <span class="status-pill status-pill-washing" style="font-size: 0.72rem;">
                                        <span class="status-dot"></span> <?= htmlspecialchars($s['category']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="fw-bold font-monospace text-main">₹<?= number_format((float)$s['price'], 2) ?></span>
                                </td>
                                <td>
                                    <span class="text-secondary small">per <?= htmlspecialchars($s['unit']) ?></span>
                                </td>
                                <td>
                                    <span class="text-secondary small"><?= htmlspecialchars($s['description'] ?? '—') ?></span>
                                </td>
                                <td class="text-end">
                                    <span class="status-pill status-pill-active">
                                        <span class="status-dot"></span> Active
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fa-solid fa-tags fs-2 mb-2 text-muted"></i>
                <div class="fw-semibold text-main">No services found in database</div>
                <p class="small text-muted mb-0">Default services can be seeded via <code>database/laundry.sql</code>.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
