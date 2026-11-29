<?php
/**
 * Shared Sidebar Navigation Component
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

// Ensure auth helpers are loaded
if (!function_exists('getAppRootPath')) {
    require_once __DIR__ . '/auth.php';
}

$appRoot = getAppRootPath();
$activePage = $activePage ?? 'dashboard';
?>
<!-- Sidebar Navigation (#16232E, 240px width) -->
<aside class="app-sidebar" id="appSidebar">
    <!-- Brand Header -->
    <div class="sidebar-header">
        <a href="<?= $appRoot ?>dashboard.php" class="brand-link">
            <div class="brand-icon">
                <i class="fa-solid fa-shirt"></i>
            </div>
            <div class="brand-title-wrap">
                <div class="d-flex align-items-center gap-1">
                    <span class="brand-title-main">AURA</span>
                    <span class="sidebar-pro-badge">PRO</span>
                </div>
                <span class="brand-title-sub">LAUNDRY OS</span>
            </div>
        </a>
    </div>

    <!-- Navigation Menu Items -->
    <div class="sidebar-body">
        <div class="sidebar-nav-label">Main Menu</div>
        <ul class="sidebar-menu">
            <!-- 1. Dashboard -->
            <li>
                <a href="<?= $appRoot ?>dashboard.php" class="<?= ($activePage === 'dashboard') ? 'active' : '' ?>">
                    <i class="fa-solid fa-table-columns"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <!-- 2. Customers -->
            <li>
                <a href="<?= $appRoot ?>customers/index.php" class="<?= ($activePage === 'customers') ? 'active' : '' ?>">
                    <i class="fa-solid fa-users"></i>
                    <span>Customers</span>
                </a>
            </li>

            <!-- 3. Orders -->
            <li>
                <a href="<?= $appRoot ?>orders/index.php" class="<?= ($activePage === 'orders') ? 'active' : '' ?>">
                    <i class="fa-solid fa-clipboard-list"></i>
                    <span>Orders</span>
                </a>
            </li>

            <!-- 4. Services -->
            <li>
                <a href="<?= $appRoot ?>services/index.php" class="<?= ($activePage === 'services') ? 'active' : '' ?>">
                    <i class="fa-solid fa-tags"></i>
                    <span>Services & Pricing</span>
                </a>
            </li>
        </ul>

        <!-- Operations Section -->
        <div class="sidebar-divider"></div>
        <div class="sidebar-nav-label">Operations</div>

        <ul class="sidebar-menu">
            <!-- 5. Pickup -->
            <li>
                <a href="<?= $appRoot ?>pickup/index.php" class="<?= ($activePage === 'pickup') ? 'active' : '' ?>">
                    <i class="fa-solid fa-box-archive"></i>
                    <span>Pickup & Drop-off</span>
                </a>
            </li>

            <!-- 6. Delivery -->
            <li>
                <a href="<?= $appRoot ?>delivery/index.php" class="<?= ($activePage === 'delivery') ? 'active' : '' ?>">
                    <i class="fa-solid fa-truck-fast"></i>
                    <span>Dispatch & Delivery</span>
                </a>
            </li>

            <!-- 7. Staff -->
            <li>
                <a href="<?= $appRoot ?>staff/index.php" class="<?= ($activePage === 'staff') ? 'active' : '' ?>">
                    <i class="fa-solid fa-id-badge"></i>
                    <span>Staff Personnel</span>
                </a>
            </li>
        </ul>

        <!-- Administration Section -->
        <div class="sidebar-divider"></div>
        <div class="sidebar-nav-label">Administration</div>

        <ul class="sidebar-menu">
            <!-- 8. Reports -->
            <li>
                <a href="<?= $appRoot ?>reports/index.php" class="<?= ($activePage === 'reports') ? 'active' : '' ?>">
                    <i class="fa-solid fa-chart-pie"></i>
                    <span>Reports & Analytics</span>
                </a>
            </li>

            <!-- 9. Settings -->
            <li>
                <a href="<?= $appRoot ?>settings/index.php" class="<?= ($activePage === 'settings') ? 'active' : '' ?>">
                    <i class="fa-solid fa-gear"></i>
                    <span>Store Settings</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Sidebar Bottom: System Info & Logout -->
    <div class="sidebar-footer">
        <div class="sidebar-shift-status">
            <span class="status-dot" style="background-color: #22A06B; width: 7px; height: 7px;"></span>
            <span class="small text-truncate" style="color: #8E9CA8; font-size: 0.72rem; font-weight: 500;">Store #01 &bull; Active Shift</span>
        </div>
        <ul class="sidebar-menu mt-2">
            <li>
                <a href="<?= $appRoot ?>logout.php" class="nav-link-logout py-1">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </div>
</aside>
