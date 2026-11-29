<?php
/**
 * Main Administration Dashboard
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

// Route Guard: Ensures only authenticated users can access the dashboard
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$pageTitle = 'Dashboard - Laundry Management System';
$topbarTitle = 'Dashboard';
$activePage = 'dashboard';

// Fetch current authenticated user
$currentUser = getCurrentUser();

// Time-based greeting
$currentHour = (int)date('G');
if ($currentHour < 12) {
    $timeGreeting = 'Good morning';
} elseif ($currentHour < 17) {
    $timeGreeting = 'Good afternoon';
} else {
    $timeGreeting = 'Good evening';
}

$adminDisplayName = $currentUser['name'] ?? 'Administrator';

// Operational metrics
$stats = [
    'total_orders'    => 0,
    'total_customers' => 0,
    'ready_pickup'    => 0,
    'revenue'         => 0.00,
];

$statusCounts = [
    'Received'      => 0,
    'Washing'       => 0,
    'Ironing'       => 0,
    'Quality Check' => 0,
    'Ready'         => 0,
    'Delivered'     => 0,
];

$recentOrders = [];
$monthlyLabels = [];
$monthlyRevenue = [];

try {
    $pdo = getDBConnection();

    // 1. Total Orders
    $stats['total_orders'] = (int)$pdo->query("SELECT COUNT(*) FROM `orders`")->fetchColumn();

    // 2. Total Customers
    $stats['total_customers'] = (int)$pdo->query("SELECT COUNT(*) FROM `customers`")->fetchColumn();

    // 3. Ready for Pickup
    $stats['ready_pickup'] = (int)$pdo->query("SELECT COUNT(*) FROM `orders` WHERE `order_status` = 'Ready for Delivery'")->fetchColumn();

    // 4. Live Revenue in Indian Rupees (₹)
    $stats['revenue'] = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM `orders` WHERE `payment_status` = 'Paid'")->fetchColumn();

    // 5. Order Status Distribution breakdown
    $statusQuery = $pdo->query("SELECT `order_status`, COUNT(*) as cnt FROM `orders` GROUP BY `order_status`");
    $rawStatuses = $statusQuery->fetchAll(PDO::FETCH_KEY_PAIR);

    $statusCounts['Received']      = (int)($rawStatuses['Pending'] ?? 0);
    $statusCounts['Washing']       = (int)($rawStatuses['In Progress'] ?? 0);
    $statusCounts['Ironing']       = 0; // Available for workflow sub-stages
    $statusCounts['Quality Check'] = 0; // Available for workflow sub-stages
    $statusCounts['Ready']         = (int)($rawStatuses['Ready for Delivery'] ?? 0);
    $statusCounts['Delivered']     = (int)($rawStatuses['Delivered'] ?? 0);

    // 6. Revenue Overview: Past 6 Months chart points
    for ($i = 5; $i >= 0; $i--) {
        $key = date('Y-m', strtotime("-$i months"));
        $monthlyLabels[] = date('M Y', strtotime("-$i months"));
        $monthlyRevenue[$key] = 0.00;
    }

    $revHistoryStmt = $pdo->query("SELECT DATE_FORMAT(order_date, '%Y-%m') AS ym, COALESCE(SUM(total_amount), 0) AS total 
                                   FROM `orders` 
                                   WHERE `payment_status` = 'Paid' 
                                   GROUP BY ym");
    while ($row = $revHistoryStmt->fetch()) {
        if (isset($monthlyRevenue[$row['ym']])) {
            $monthlyRevenue[$row['ym']] = (float)$row['total'];
        }
    }

    // 7. Recent Orders with aggregated clothing line items summary
    $recentOrdersStmt = $pdo->query("SELECT 
                                        o.id,
                                        o.order_number,
                                        o.order_date,
                                        o.total_amount,
                                        o.order_status,
                                        o.payment_status,
                                        c.name AS customer_name,
                                        COUNT(oi.id) AS items_count,
                                        COALESCE(SUM(oi.quantity), 0) AS total_pieces,
                                        GROUP_CONCAT(CONCAT(oi.quantity, ' ', oi.item_name) SEPARATOR ', ') AS item_summary
                                     FROM `orders` o
                                     INNER JOIN `customers` c ON o.customer_id = c.id
                                     LEFT JOIN `order_items` oi ON o.id = oi.order_id
                                     GROUP BY o.id
                                     ORDER BY o.id DESC
                                     LIMIT 6");
    $recentOrders = $recentOrdersStmt->fetchAll();

} catch (Exception $e) {
    error_log("Dashboard query error: " . $e->getMessage());
}

$chartDataValues = array_values($monthlyRevenue);

require_once __DIR__ . '/includes/header.php';
?>

<!-- Top Greeting Header -->
<div class="dashboard-hero d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h1 class="dashboard-hero-title mb-0">
                <?= htmlspecialchars($timeGreeting) ?>, <?= htmlspecialchars($adminDisplayName) ?>
            </h1>
            <span class="badge" style="background-color: #EAF7F1; color: #22A06B; border: 1px solid #BAE8D3; font-size: 0.72rem; font-weight: 600;">
                <span class="status-dot" style="background-color: #22A06B; width: 6px; height: 6px; display: inline-block;"></span> Store Active
            </span>
        </div>
        <p class="dashboard-hero-subtitle text-secondary">
            <i class="fa-regular fa-calendar me-1"></i> <?= date('l, d F Y') ?> &bull; <i class="fa-solid fa-soap ms-1 me-1 text-primary"></i> Laundry Operations Hub
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="<?= $appRoot ?>orders/add.php" class="btn btn-primary d-inline-flex align-items-center gap-2 shadow-sm">
            <i class="fa-solid fa-cart-plus"></i>
            <span>+ New Order (POS)</span>
        </a>
    </div>
</div>

<!-- 4 Statistic Cards: Mostly white with refined color accents -->
<div class="row g-3 mb-4">
    <!-- Stat 1: Total Orders (Teal) -->
    <div class="col-sm-6 col-xl-3">
        <a href="<?= $appRoot ?>orders/index.php" class="text-decoration-none d-block h-100 text-reset">
            <div class="stat-card">
                <div class="stat-card-header">
                    <span class="stat-card-label">Total Orders</span>
                    <div class="stat-card-icon" style="background-color: #EBF7F7; color: #16A6A0; border-color: #D0F0EE;">
                        <i class="fa-solid fa-clipboard-list"></i>
                    </div>
                </div>
                <div class="stat-card-number"><?= number_format($stats['total_orders']) ?></div>
                <div class="stat-card-footer">
                    <span class="text-muted">Total intake</span>
                    <span class="stat-trend" style="color: #16A6A0;">
                        <span>View queue</span>
                        <i class="fa-solid fa-arrow-right small"></i>
                    </span>
                </div>
            </div>
        </a>
    </div>

    <!-- Stat 2: Total Customers (Indigo) -->
    <div class="col-sm-6 col-xl-3">
        <a href="<?= $appRoot ?>customers/index.php" class="text-decoration-none d-block h-100 text-reset">
            <div class="stat-card">
                <div class="stat-card-header">
                    <span class="stat-card-label">Total Customers</span>
                    <div class="stat-card-icon" style="background-color: #EEF2FF; color: #4F46E5; border-color: #C7D2FE;">
                        <i class="fa-solid fa-users"></i>
                    </div>
                </div>
                <div class="stat-card-number"><?= number_format($stats['total_customers']) ?></div>
                <div class="stat-card-footer">
                    <span class="text-muted">Client roster</span>
                    <span class="stat-trend" style="color: #4F46E5;">
                        <span>Directory</span>
                        <i class="fa-solid fa-arrow-right small"></i>
                    </span>
                </div>
            </div>
        </a>
    </div>

    <!-- Stat 3: Ready for Pickup (Emerald) -->
    <div class="col-sm-6 col-xl-3">
        <a href="<?= $appRoot ?>orders/index.php?status=Ready+for+Delivery" class="text-decoration-none d-block h-100 text-reset">
            <div class="stat-card">
                <div class="stat-card-header">
                    <span class="stat-card-label">Ready for Pickup</span>
                    <div class="stat-card-icon" style="background-color: #EAF7F1; color: #22A06B; border-color: #BAE8D3;">
                        <i class="fa-solid fa-box-archive"></i>
                    </div>
                </div>
                <div class="stat-card-number"><?= number_format($stats['ready_pickup']) ?></div>
                <div class="stat-card-footer">
                    <span class="text-muted">Cleaned & packed</span>
                    <span class="stat-trend" style="color: #22A06B;">
                        <span>Dispatches</span>
                        <i class="fa-solid fa-arrow-right small"></i>
                    </span>
                </div>
            </div>
        </a>
    </div>

    <!-- Stat 4: Revenue in Indian Rupees (₹) (Amber) -->
    <div class="col-sm-6 col-xl-3">
        <a href="<?= $appRoot ?>orders/index.php?payment=Paid" class="text-decoration-none d-block h-100 text-reset">
            <div class="stat-card">
                <div class="stat-card-header">
                    <span class="stat-card-label">Total Revenue</span>
                    <div class="stat-card-icon" style="background-color: #FDF6EC; color: #D97706; border-color: #F7DAB0;">
                        <i class="fa-solid fa-indian-rupee-sign"></i>
                    </div>
                </div>
                <div class="stat-card-number">₹<?= number_format($stats['revenue'], 2) ?></div>
                <div class="stat-card-footer">
                    <span class="text-muted">Settled receipts</span>
                    <span class="stat-trend" style="color: #D97706;">
                        <span>Ledger</span>
                        <i class="fa-solid fa-arrow-right small"></i>
                    </span>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Dashboard Analytics: Two-Column Section -->
<div class="row g-4 mb-4">
    <!-- Left Column: Revenue Overview (Clean Line/Area Chart) -->
    <div class="col-lg-7">
        <div class="content-card h-100 mb-0">
            <div class="content-card-header">
                <div>
                    <h2 class="header-title">Revenue Overview</h2>
                    <p class="header-subtitle">Monthly financial turnover (₹)</p>
                </div>
                <span class="status-pill status-pill-washing" style="font-size: 0.72rem;">
                    <span class="status-dot"></span> INR (₹)
                </span>
            </div>
            <div class="content-card-body">
                <div style="height: 250px; width: 100%; position: relative;">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Order Status Distribution -->
    <div class="col-lg-5">
        <div class="content-card h-100 mb-0">
            <div class="content-card-header">
                <div>
                    <h2 class="header-title">Order Status</h2>
                    <p class="header-subtitle">Active order distribution across stages</p>
                </div>
                <span class="text-muted small"><?= $stats['total_orders'] ?> Total</span>
            </div>
            <div class="content-card-body">
                <?php
                $totalForCalc = max(1, $stats['total_orders']);
                $stages = [
                    'Received'      => ['label' => 'Received',      'count' => $statusCounts['Received'],      'dot' => '#6B7785', 'bar' => '#94A3B8'],
                    'Washing'       => ['label' => 'Washing',       'count' => $statusCounts['Washing'],       'dot' => '#16A6A0', 'bar' => '#16A6A0'],
                    'Ironing'       => ['label' => 'Ironing',       'count' => $statusCounts['Ironing'],       'dot' => '#3B82F6', 'bar' => '#3B82F6'],
                    'Quality Check' => ['label' => 'Quality Check', 'count' => $statusCounts['Quality Check'], 'dot' => '#8B5CF6', 'bar' => '#8B5CF6'],
                    'Ready'         => ['label' => 'Ready',         'count' => $statusCounts['Ready'],         'dot' => '#E9A23B', 'bar' => '#E9A23B'],
                    'Delivered'     => ['label' => 'Delivered',     'count' => $statusCounts['Delivered'],     'dot' => '#22A06B', 'bar' => '#22A06B'],
                ];
                ?>
                <div class="distribution-list">
                    <?php foreach ($stages as $key => $stage): 
                        $pct = round(($stage['count'] / $totalForCalc) * 100);
                        if ($stage['count'] > 0 && $pct < 5) $pct = 5;
                    ?>
                        <div class="distribution-item">
                            <div class="distribution-label-row">
                                <span class="distribution-name">
                                    <span class="status-dot" style="background-color: <?= $stage['dot'] ?>;"></span>
                                    <span><?= htmlspecialchars($stage['label']) ?></span>
                                </span>
                                <span class="distribution-value">
                                    <strong><?= $stage['count'] ?></strong> <span class="text-muted small">(<?= $pct ?>%)</span>
                                </span>
                            </div>
                            <div class="distribution-bar-bg">
                                <div class="distribution-bar-fill" style="width: <?= $pct ?>%; background-color: <?= $stage['bar'] ?>;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Orders Section -->
<div class="content-card">
    <div class="content-card-header">
        <div>
            <h2 class="header-title">Recent Orders</h2>
            <p class="header-subtitle">Latest customer laundry intake and processing</p>
        </div>
        <a href="<?= $appRoot ?>orders/index.php" class="btn btn-secondary btn-sm">
            View All Orders
        </a>
    </div>
    <div class="content-card-body p-0">
        <div class="table-responsive">
            <table class="table custom-table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 130px;">Order</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="text-end" style="width: 80px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recentOrders)): ?>
                        <?php foreach ($recentOrders as $ro): ?>
                            <tr>
                                <!-- Order -->
                                <td>
                                    <a href="<?= $appRoot ?>orders/view.php?id=<?= (int)$ro['id'] ?>" class="fw-bold font-monospace text-primary text-decoration-none">
                                        <?= htmlspecialchars($ro['order_number']) ?>
                                    </a>
                                </td>

                                <!-- Customer -->
                                <td>
                                    <span class="fw-semibold text-main">
                                        <?= htmlspecialchars($ro['customer_name']) ?>
                                    </span>
                                </td>

                                <!-- Items -->
                                <td>
                                    <span class="text-secondary small text-truncate d-inline-block" style="max-width: 250px;" title="<?= htmlspecialchars($ro['item_summary'] ?? 'Items') ?>">
                                        <?= htmlspecialchars(!empty($ro['item_summary']) ? $ro['item_summary'] : ($ro['total_pieces'] . ' items')) ?>
                                    </span>
                                </td>

                                <!-- Amount -->
                                <td>
                                    <span class="fw-bold font-monospace text-main">
                                        ₹<?= number_format((float)$ro['total_amount'], 2) ?>
                                    </span>
                                </td>

                                <!-- Status: Subtle status indicators -->
                                <td>
                                    <?php
                                    $statusPillClass = match($ro['order_status']) {
                                        'Delivered'          => 'status-pill-delivered',
                                        'Ready for Delivery' => 'status-pill-ready',
                                        'In Progress'        => 'status-pill-washing',
                                        'Cancelled'          => 'status-pill-cancelled',
                                        default              => 'status-pill-received',
                                    };
                                    ?>
                                    <span class="status-pill <?= $statusPillClass ?>">
                                        <span class="status-dot"></span>
                                        <span><?= htmlspecialchars($ro['order_status']) ?></span>
                                    </span>
                                </td>

                                <!-- Date -->
                                <td class="text-secondary small">
                                    <?= date('d M Y', strtotime($ro['order_date'])) ?>
                                </td>

                                <!-- Action -->
                                <td class="text-end">
                                    <a href="<?= $appRoot ?>orders/view.php?id=<?= (int)$ro['id'] ?>" class="btn btn-secondary btn-sm" title="View Order">
                                        View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="text-secondary">
                                    <i class="fa-solid fa-receipt fs-2 mb-2 text-muted"></i>
                                    <div class="fw-semibold text-main">No orders placed yet</div>
                                    <p class="small text-muted mb-3">Create your first order to start tracking workflows.</p>
                                    <a href="<?= $appRoot ?>orders/add.php" class="btn btn-primary btn-sm">
                                        + Create First Order
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Chart.js Revenue Initialization -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('revenueChart');
    if (ctx && typeof Chart !== 'undefined') {
        const labels = <?= json_encode($monthlyLabels) ?>;
        const dataValues = <?= json_encode($chartDataValues) ?>;

        const chartCtx = ctx.getContext('2d');
        const gradient = chartCtx.createLinearGradient(0, 0, 0, 240);
        gradient.addColorStop(0, 'rgba(22, 166, 160, 0.22)');
        gradient.addColorStop(1, 'rgba(22, 166, 160, 0.00)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Revenue (₹)',
                    data: dataValues,
                    borderColor: '#16A6A0',
                    backgroundColor: gradient,
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#FFFFFF',
                    pointBorderColor: '#16A6A0',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#16232E',
                        titleColor: '#FFFFFF',
                        bodyColor: '#E5E9EF',
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: false,
                        callbacks: {
                            label: function (context) {
                                return 'Revenue: ₹' + Number(context.parsed.y).toLocaleString('en-IN', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                });
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false,
                            drawBorder: false
                        },
                        ticks: {
                            color: '#8E9CA8',
                            font: {
                                family: 'Inter',
                                size: 11
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#F0F3F7',
                            drawBorder: false
                        },
                        ticks: {
                            color: '#8E9CA8',
                            font: {
                                family: 'Inter',
                                size: 11
                            },
                            callback: function (value) {
                                return '₹' + value;
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
