<?php
/**
 * Shared Header Component
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

// Ensure auth helpers are loaded
if (!function_exists('getCurrentUser')) {
    require_once __DIR__ . '/auth.php';
}

$appRoot = getAppRootPath();
$currentUser = getCurrentUser();
$pageTitle = $pageTitle ?? 'Dashboard - Laundry Management System';

// Determine clean page heading for the top navbar left
if (!isset($topbarTitle)) {
    $topbarTitle = str_replace(' - Laundry Management System', '', $pageTitle);
    if (empty($topbarTitle) || $topbarTitle === 'Laundry Management System') {
        $topbarTitle = 'Dashboard';
    }
}

// User display initials
$userName = $currentUser['name'] ?? 'System Administrator';
$userRole = $currentUser['role'] ?? 'Admin';
$nameParts = explode(' ', trim($userName));
$userInitials = '';
if (count($nameParts) >= 2) {
    $userInitials = strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[1], 0, 1));
} else {
    $userInitials = strtoupper(substr($userName, 0, 2));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Professional Laundry Business Operations & Order Management">
    <title><?= htmlspecialchars($pageTitle) ?></title>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🧺</text></svg>">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3.3 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome 6.5.1 CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Chart.js 4.4.2 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

    <!-- Custom Fresh Laundry Design System CSS (Cache-busted) -->
    <link rel="stylesheet" href="<?= $appRoot ?>assets/css/style.css?v=<?= file_exists(__DIR__ . '/../assets/css/style.css') ? filemtime(__DIR__ . '/../assets/css/style.css') : time() ?>">
</head>
<body>

<div class="app-container" id="appContainer">
    <!-- Mobile Sidebar Backdrop Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <!-- Main Application Wrapper -->
    <div class="app-main">
        <!-- Top Navigation Bar -->
        <header class="app-topbar">
            <!-- Left: Mobile Menu Toggle, Current Page Title & Store Location -->
            <div class="topbar-left">
                <button type="button" class="sidebar-toggle-btn" id="sidebarToggle" aria-label="Toggle Navigation Menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div>
                    <h1 class="topbar-page-title"><?= htmlspecialchars($topbarTitle) ?></h1>
                </div>
                <div class="topbar-branch-pill d-none d-lg-flex align-items-center gap-2">
                    <span class="status-dot" style="background-color: #22A06B; width: 6px; height: 6px;"></span>
                    <span class="text-main fw-semibold" style="font-size: 0.76rem;">Main Street Hub</span>
                    <span class="text-muted" style="font-size: 0.7rem;">&bull;</span>
                    <span class="text-secondary" style="font-size: 0.72rem;">Counter Open</span>
                </div>
            </div>

            <!-- Right: Quick POS Action, Notifications & Profile -->
            <div class="topbar-right">
                <!-- Direct POS Shortcut Button -->
                <a href="<?= $appRoot ?>orders/add.php" class="btn btn-sm btn-primary d-none d-sm-inline-flex align-items-center gap-1 shadow-sm px-2 py-1" style="font-size: 0.8rem;">
                    <i class="fa-solid fa-plus small"></i>
                    <span>New Order</span>
                    <span class="badge bg-white text-primary border ms-1 d-none d-md-inline" style="font-size: 0.65rem; padding: 2px 4px;">POS</span>
                </a>

                <!-- Notification Icon Button -->
                <div class="dropdown">
                    <button type="button" class="topbar-icon-btn" id="notifDropdown" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
                        <i class="fa-regular fa-bell"></i>
                        <span class="topbar-icon-badge"></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border mt-2 py-0" aria-labelledby="notifDropdown" style="width: 290px; font-size: 0.85rem;">
                        <li class="px-3 py-2 border-bottom bg-light d-flex justify-content-between align-items-center">
                            <span class="fw-semibold text-main">Operations Feed</span>
                            <span class="badge bg-white text-secondary border small">Live</span>
                        </li>
                        <li class="px-3 py-2 border-bottom">
                            <div class="text-main fw-semibold small d-flex align-items-center gap-1">
                                <span class="status-dot" style="background-color: #22A06B;"></span>
                                <span>Counter & Washers Active</span>
                            </div>
                            <div class="text-secondary small mt-1">Wash cycles and dispatch schedules operating normally.</div>
                        </li>
                        <li class="p-2 text-center bg-light">
                            <a href="<?= $appRoot ?>orders/index.php" class="text-decoration-none small fw-semibold" style="color: #16A6A0;">View Orders Queue &rarr;</a>
                        </li>
                    </ul>
                </div>

                <!-- Admin Profile Menu -->
                <div class="dropdown">
                    <button class="topbar-profile-btn" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="avatar-circle">
                            <?= htmlspecialchars($userInitials) ?>
                        </div>
                        <div class="d-none d-sm-block pe-1">
                            <div class="profile-meta-title"><?= htmlspecialchars($userName) ?></div>
                            <div class="profile-meta-role"><?= htmlspecialchars($userRole) ?></div>
                        </div>
                        <i class="fa-solid fa-chevron-down text-muted small ms-1" style="font-size: 0.65rem;"></i>
                    </button>
                    
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border mt-2 py-1" aria-labelledby="userDropdown" style="min-width: 200px;">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-bold small text-main"><?= htmlspecialchars($userName) ?></div>
                            <div class="text-secondary small"><?= htmlspecialchars($currentUser['email'] ?? 'admin@laundry.com') ?></div>
                        </li>
                        <li>
                            <a class="dropdown-item py-2 small d-flex align-items-center gap-2" href="<?= $appRoot ?>dashboard.php">
                                <i class="fa-solid fa-gauge-high text-muted"></i>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2 small d-flex align-items-center gap-2" href="<?= $appRoot ?>settings/index.php">
                                <i class="fa-solid fa-gear text-muted"></i>
                                <span>Settings</span>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <a class="dropdown-item py-2 small text-danger d-flex align-items-center gap-2" href="<?= $appRoot ?>logout.php">
                                <i class="fa-solid fa-right-from-bracket"></i>
                                <span>Sign Out</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Main Page Content Starts -->
        <main class="page-content">
