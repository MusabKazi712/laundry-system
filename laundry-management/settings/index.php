<?php
/**
 * System & Business Settings
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Settings - Laundry Management System';
$topbarTitle = 'Settings';
$activePage = 'settings';

$currentUser = getCurrentUser();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header Row -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h1 class="h3 fw-bold mb-0 text-main">System & Store Settings</h1>
            <span class="status-pill status-pill-active" style="font-size: 0.74rem;">
                <span class="status-dot"></span> Operations Portal
            </span>
        </div>
        <p class="text-secondary small mb-0">Configure store identity, regional currencies, and operational workflow parameters.</p>
    </div>
</div>

<div class="row g-4">
    <!-- Store & Business Profile -->
    <div class="col-lg-6">
        <div class="content-card h-100 mb-0">
            <div class="content-card-header">
                <div>
                    <h2 class="header-title">Store Identity</h2>
                    <p class="header-subtitle">Laundry shop public and print details</p>
                </div>
            </div>
            <div class="content-card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Business / Shop Name</label>
                        <input type="text" class="form-control" value="Fresh Laundry Services & Dry Cleaners" readonly>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Support Email</label>
                        <input type="email" class="form-control" value="contact@freshlaundry.com" readonly>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Customer Hotline</label>
                        <input type="text" class="form-control" value="+91 98765 43210" readonly>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Storefront & Pickup Address</label>
                        <textarea class="form-control" rows="2" readonly>Main Market, Station Road, Ahmedabad, Gujarat, India</textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Currency & Regional Configurations -->
    <div class="col-lg-6">
        <div class="content-card h-100 mb-0">
            <div class="content-card-header">
                <div>
                    <h2 class="header-title">Currency & Regional Formats</h2>
                    <p class="header-subtitle">Localization and billing rules</p>
                </div>
            </div>
            <div class="content-card-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label">Default Currency</label>
                        <input type="text" class="form-control" value="INR (₹) - Indian Rupee" readonly>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Standard Turnaround</label>
                        <input type="text" class="form-control" value="48 Hours (2 Days)" readonly>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Order Number Format</label>
                        <input type="text" class="form-control font-monospace" value="ORD-YYYY-XXXX" readonly>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Tax Calculation</label>
                        <input type="text" class="form-control" value="Included in item rates" readonly>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top">
                    <div class="fw-semibold text-main small mb-1">System Health:</div>
                    <div class="text-secondary small">
                        PHP <?= PHP_VERSION ?> &bull; MySQL (PDO) &bull; Database: <span class="font-monospace text-main"><?= htmlspecialchars(DB_NAME) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
