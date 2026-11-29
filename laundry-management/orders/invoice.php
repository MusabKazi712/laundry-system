<?php
/**
 * Printable Order Invoice & Customer Receipt
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$orderId || $orderId <= 0) {
    die("Invalid order ID provided.");
}

try {
    $stmt = $pdo->prepare("SELECT 
                                o.*,
                                c.name AS customer_name,
                                c.phone AS customer_phone,
                                c.email AS customer_email,
                                c.address AS customer_address,
                                c.city AS customer_city
                            FROM `orders` o
                            INNER JOIN `customers` c ON o.customer_id = c.id
                            WHERE o.id = :id
                            LIMIT 1");
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        die("Order not found.");
    }

    $itemsStmt = $pdo->prepare("SELECT oi.*, s.name AS catalog_name, s.unit 
                                FROM `order_items` oi
                                LEFT JOIN `services` s ON oi.service_id = s.id
                                WHERE oi.order_id = :order_id
                                ORDER BY oi.id ASC");
    $itemsStmt->execute([':order_id' => $orderId]);
    $items = $itemsStmt->fetchAll();

} catch (PDOException $e) {
    die("Error loading invoice: " . htmlspecialchars($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?= htmlspecialchars($order['order_number']) ?> - Laundry Management</title>
    
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        :root {
            --primary: #16A6A0;
            --text-main: #17212B;
            --text-secondary: #6B7785;
            --border: #E5E9EF;
            --bg: #F5F7FA;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            color: var(--text-main);
            font-size: 14px;
            padding: 2.5rem 1rem;
            margin: 0;
        }

        .invoice-sheet {
            max-width: 760px;
            margin: 0 auto;
            background: #FFFFFF;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(23, 33, 43, 0.05), 0 4px 16px rgba(23, 33, 43, 0.03);
            border: 1px solid var(--border);
            padding: 2.5rem;
        }

        .invoice-brand-bar {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--border);
            margin-bottom: 1.75rem;
        }

        .brand-logo-area {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .brand-icon-box {
            width: 42px;
            height: 42px;
            border-radius: 8px;
            background-color: var(--primary);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }

        .brand-name-wrap {
            line-height: 1.2;
        }

        .brand-name-main {
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            color: var(--text-main);
            text-transform: uppercase;
        }

        .brand-name-sub {
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            color: var(--primary);
            text-transform: uppercase;
        }

        .table-invoice th {
            background-color: #F8FAFC;
            color: #5A6A79;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 0.65rem 0.85rem;
            border-bottom: 1px solid var(--border);
        }

        .table-invoice td {
            padding: 0.75rem 0.85rem;
            border-bottom: 1px solid var(--border);
            font-size: 0.88rem;
        }

        .invoice-summary-box {
            background-color: #F8FAFC;
            border-radius: 8px;
            border: 1px solid var(--border);
            padding: 1.25rem;
        }

        .status-tag {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 600;
        }

        .status-paid {
            background-color: #EAF7F1;
            color: #167A50;
            border: 1px solid #BAE8D3;
        }

        .status-unpaid {
            background-color: #FDF2F2;
            color: #A33330;
            border: 1px solid #F5B8B6;
        }

        .status-partial {
            background-color: #FDF6EC;
            color: #9A6216;
            border: 1px solid #F7DAB0;
        }

        .no-print {
            max-width: 760px;
            margin: 0 auto 1.5rem auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        @media print {
            body {
                background: #FFFFFF;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .invoice-sheet {
                box-shadow: none;
                border: none;
                padding: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>

<div class="no-print">
    <a href="view.php?id=<?= (int)$orderId ?>" class="btn btn-sm btn-outline-secondary">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Order
    </a>
    <button onclick="window.print()" class="btn btn-sm btn-primary" style="background-color: #16A6A0; border-color: #16A6A0;">
        <i class="fa-solid fa-print me-1"></i> Print Tax Invoice
    </button>
</div>

<div class="invoice-sheet">
    <!-- Brand Header -->
    <div class="invoice-brand-bar">
        <div class="brand-logo-area">
            <div class="brand-icon-box">
                <i class="fa-solid fa-shirt"></i>
            </div>
            <div class="brand-name-wrap">
                <div class="brand-name-main">LAUNDRY</div>
                <div class="brand-name-sub">MANAGEMENT</div>
            </div>
        </div>
        <div class="text-end">
            <h1 class="h5 fw-bold mb-0 text-main" style="letter-spacing: -0.01em;">TAX INVOICE</h1>
            <div class="font-monospace fw-bold" style="color: #16A6A0; font-size: 0.95rem;"><?= htmlspecialchars($order['order_number']) ?></div>
            <div class="text-secondary small">Date: <?= date('d M Y', strtotime($order['order_date'])) ?></div>
        </div>
    </div>

    <!-- Customer & Dates Info Row -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6">
            <div class="text-secondary text-uppercase fw-bold" style="font-size: 0.68rem; letter-spacing: 0.05em; margin-bottom: 4px;">Billed To:</div>
            <div class="fw-bold text-main fs-6"><?= htmlspecialchars($order['customer_name']) ?></div>
            <div class="text-secondary small">Phone: <?= htmlspecialchars($order['customer_phone']) ?></div>
            <?php if (!empty($order['customer_email'])): ?>
                <div class="text-secondary small">Email: <?= htmlspecialchars($order['customer_email']) ?></div>
            <?php endif; ?>
            <?php if (!empty($order['customer_address'])): ?>
                <div class="text-secondary small"><?= htmlspecialchars($order['customer_address']) ?><?= !empty($order['customer_city']) ? ', ' . htmlspecialchars($order['customer_city']) : '' ?></div>
            <?php endif; ?>
        </div>
        <div class="col-sm-6 text-sm-end">
            <div class="text-secondary text-uppercase fw-bold" style="font-size: 0.68rem; letter-spacing: 0.05em; margin-bottom: 4px;">Service Schedule:</div>
            <div class="text-secondary small">Drop-off: <strong class="text-main"><?= date('d M Y', strtotime($order['order_date'])) ?></strong></div>
            <div class="text-secondary small">Target Delivery: <strong class="text-main"><?= !empty($order['delivery_date']) ? date('d M Y', strtotime($order['delivery_date'])) : 'Standard 48-hr' ?></strong></div>
            <div class="mt-2">
                <span class="text-secondary small me-1">Payment:</span>
                <?php if ($order['payment_status'] === 'Paid'): ?>
                    <span class="status-tag status-paid">● Paid in Full</span>
                <?php elseif ($order['payment_status'] === 'Partially Paid'): ?>
                    <span class="status-tag status-partial">● Partially Paid</span>
                <?php else: ?>
                    <span class="status-tag status-unpaid">● Pending Payment</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Line Items Table -->
    <div class="table-responsive mb-4">
        <table class="table table-invoice mb-0">
            <thead>
                <tr>
                    <th style="width: 40px;">#</th>
                    <th>Clothing Item</th>
                    <th>Service Category</th>
                    <th class="text-center" style="width: 80px;">Qty</th>
                    <th class="text-end" style="width: 120px;">Rate (₹)</th>
                    <th class="text-end" style="width: 120px;">Total (₹)</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $seq = 1;
                $totalPieces = 0;
                foreach ($items as $item): 
                    $totalPieces += (int)$item['quantity'];
                ?>
                    <tr>
                        <td class="text-muted small"><?= $seq++ ?></td>
                        <td class="fw-semibold text-main"><?= htmlspecialchars($item['item_name']) ?></td>
                        <td><?= htmlspecialchars(!empty($item['catalog_name']) ? $item['catalog_name'] : 'Standard') ?></td>
                        <td class="text-center font-monospace"><?= (int)$item['quantity'] ?></td>
                        <td class="text-end font-monospace text-secondary">₹<?= number_format((float)$item['unit_price'], 2) ?></td>
                        <td class="text-end font-monospace fw-bold text-main">₹<?= number_format((float)$item['subtotal'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Summary & Totals -->
    <div class="row justify-content-between align-items-start">
        <div class="col-md-6 mb-3 mb-md-0">
            <?php if (!empty($order['notes'])): ?>
                <div class="p-3 bg-light rounded small text-secondary">
                    <strong class="text-main">Handling Notes:</strong><br>
                    <?= nl2br(htmlspecialchars($order['notes'])) ?>
                </div>
            <?php else: ?>
                <div class="text-secondary small">
                    Thank you for choosing our professional laundry services. For queries, contact store reception with order reference <strong><?= htmlspecialchars($order['order_number']) ?></strong>.
                </div>
            <?php endif; ?>
        </div>
        <div class="col-md-5">
            <div class="invoice-summary-box">
                <div class="d-flex justify-content-between py-1 text-secondary small">
                    <span>Total Pieces:</span>
                    <span class="font-monospace fw-semibold text-main"><?= $totalPieces ?> pcs</span>
                </div>
                <div class="d-flex justify-content-between py-1 text-secondary small">
                    <span>Gross Subtotal:</span>
                    <span class="font-monospace text-main">₹<?= number_format((float)$order['subtotal'], 2) ?></span>
                </div>
                <?php if ((float)$order['discount'] > 0): ?>
                    <div class="d-flex justify-content-between py-1 text-secondary small">
                        <span>Discount:</span>
                        <span class="font-monospace text-success">-₹<?= number_format((float)$order['discount'], 2) ?></span>
                    </div>
                <?php endif; ?>
                <div class="d-flex justify-content-between pt-2 mt-2 border-top">
                    <span class="fw-bold text-main">Net Payable:</span>
                    <span class="h5 fw-bold font-monospace mb-0" style="color: #16A6A0;">₹<?= number_format((float)$order['total_amount'], 2) ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
