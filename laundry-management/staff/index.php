<?php
/**
 * Staff & Operator Directory
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Staff Management - Laundry Management System';
$topbarTitle = 'Staff';
$activePage = 'staff';

$pdo = getDBConnection();

$staffMembers = [];
try {
    $stmt = $pdo->query("SELECT id, name, email, role, status, created_at FROM `users` ORDER BY `id` ASC");
    $staffMembers = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Staff load error: " . $e->getMessage());
    $staffMembers = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header Row -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h1 class="h3 fw-bold mb-0 text-main">Staff & Operators</h1>
            <span class="status-pill status-pill-washing" style="font-size: 0.74rem;">
                <span class="status-dot"></span> <?= count($staffMembers) ?> <?= count($staffMembers) === 1 ? 'Operator' : 'Operators' ?>
            </span>
        </div>
        <p class="text-secondary small mb-0">System administrative users, counter operators, and laundry technicians.</p>
    </div>
</div>

<!-- Staff Table Card -->
<div class="content-card">
    <div class="content-card-header">
        <div>
            <h2 class="header-title">Authorized Personnel</h2>
            <p class="header-subtitle">Users with operational access to the LaundryMS portal</p>
        </div>
        <span class="text-secondary small">Role-Based Access Control</span>
    </div>
    <div class="content-card-body p-0">
        <?php if (!empty($staffMembers)): ?>
            <div class="table-responsive">
                <table class="table custom-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 60px;">ID</th>
                            <th>Staff Member</th>
                            <th>Email Address</th>
                            <th>Access Role</th>
                            <th>Status</th>
                            <th>Joined Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staffMembers as $s): 
                            $nameParts = explode(' ', trim($s['name']));
                            $initials = (count($nameParts) >= 2) 
                                ? strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[1], 0, 1))
                                : strtoupper(substr($s['name'], 0, 2));
                        ?>
                            <tr>
                                <td class="text-muted small">#<?= htmlspecialchars($s['id']) ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="customer-avatar">
                                            <?= htmlspecialchars($initials) ?>
                                        </div>
                                        <div>
                                            <div class="fw-semibold text-main"><?= htmlspecialchars($s['name']) ?></div>
                                            <div class="text-secondary small"><?= htmlspecialchars($s['role']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <a href="mailto:<?= htmlspecialchars($s['email']) ?>" class="text-secondary text-decoration-none">
                                        <i class="fa-regular fa-envelope me-1 text-muted small"></i>
                                        <?= htmlspecialchars($s['email']) ?>
                                    </a>
                                </td>
                                <td>
                                    <span class="status-pill status-pill-washing" style="font-size: 0.72rem;">
                                        <span class="status-dot"></span> <?= htmlspecialchars($s['role']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (strcasecmp($s['status'], 'Active') === 0): ?>
                                        <span class="status-pill status-pill-active">
                                            <span class="status-dot"></span> Active
                                        </span>
                                    <?php else: ?>
                                        <span class="status-pill status-pill-inactive">
                                            <span class="status-dot"></span> Inactive
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-secondary small">
                                    <i class="fa-regular fa-calendar me-1 text-muted"></i>
                                    <?= date('d M Y', strtotime($s['created_at'])) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fa-solid fa-user-shield fs-2 mb-2 text-muted"></i>
                <div class="fw-semibold text-main">No staff accounts found</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
