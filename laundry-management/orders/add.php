<?php
/**
 * Create New Laundry Order - Real Laundry POS Interface
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Create Order - Laundry Management System';
$topbarTitle = 'Orders';
$activePage = 'orders';

$pdo = getDBConnection();

/**
 * Automatically generates a unique, sequential order number: ORD-YYYY-XXXX
 */
function generateOrderNumber(PDO $pdo): string {
    $year = date('Y');
    $prefix = "ORD-{$year}-";
    $stmt = $pdo->prepare("SELECT `order_number` FROM `orders` WHERE `order_number` LIKE :prefix ORDER BY `id` DESC LIMIT 1");
    $stmt->execute([':prefix' => $prefix . '%']);
    $latest = $stmt->fetchColumn();

    if ($latest && preg_match('/ORD-\d{4}-(\d+)/', $latest, $matches)) {
        $nextSeq = (int)$matches[1] + 1;
    } else {
        $nextSeq = 1;
    }

    return sprintf("ORD-%s-%04d", $year, $nextSeq);
}

// Fetch all customers for dropdown
$customersStmt = $pdo->query("SELECT id, name, phone, city, status FROM `customers` ORDER BY `name` ASC");
$customers = $customersStmt->fetchAll();

// Fetch active services for price catalog
$servicesStmt = $pdo->query("SELECT id, name, category, price, unit FROM `services` WHERE `status` = 'Active' ORDER BY `category` ASC, `name` ASC");
$services = $servicesStmt->fetchAll();

$suggestedOrderNumber = generateOrderNumber($pdo);

// Pre-selected customer if passed via GET
$selectedCustomerId = filter_input(INPUT_GET, 'customer_id', FILTER_VALIDATE_INT) ?? 0;

// Initial state
$orderDate     = date('Y-m-d');
$deliveryDate  = date('Y-m-d', strtotime('+2 days'));
$discount      = 0.00;
$paymentStatus = 'Pending';
$orderStatus   = 'Pending';
$notes         = '';
$errors        = [];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid or expired security token. Please submit again.';
    } else {
        $customerId    = filter_input(INPUT_POST, 'customer_id', FILTER_VALIDATE_INT);
        $orderDate     = trim($_POST['order_date'] ?? date('Y-m-d'));
        $deliveryDate  = trim($_POST['delivery_date'] ?? '');
        $discount      = (float)($_POST['discount'] ?? 0);
        $paymentStatus = trim($_POST['payment_status'] ?? 'Pending');
        $orderStatus   = trim($_POST['order_status'] ?? 'Pending');
        $notes         = trim($_POST['notes'] ?? '');

        $itemServices   = $_POST['item_service_id'] ?? [];
        $itemNames      = $_POST['item_name'] ?? [];
        $itemQuantities = $_POST['item_qty'] ?? [];
        $itemPrices     = $_POST['item_price'] ?? [];

        if (!$customerId || $customerId <= 0) {
            $errors['customer_id'] = 'Please select a registered customer.';
        }

        if (empty($orderDate)) {
            $errors['order_date'] = 'Order date is required.';
        }

        if ($discount < 0) {
            $discount = 0.00;
        }

        // Validate line items
        $validItems = [];
        $subtotal = 0.00;

        for ($i = 0; $i < count($itemNames); $i++) {
            $name  = trim($itemNames[$i] ?? '');
            $qty   = (int)($itemQuantities[$i] ?? 0);
            $price = (float)($itemPrices[$i] ?? 0);
            $srvId = filter_var($itemServices[$i] ?? null, FILTER_VALIDATE_INT);
            if ($srvId === false) {
                $srvId = null;
            }

            if ($name !== '' && $qty > 0 && $price >= 0) {
                $lineSubtotal = round($qty * $price, 2);
                $subtotal += $lineSubtotal;
                $validItems[] = [
                    'service_id' => $srvId,
                    'item_name'  => $name,
                    'quantity'   => $qty,
                    'unit_price' => $price,
                    'subtotal'   => $lineSubtotal,
                ];
            }
        }

        if (empty($validItems)) {
            $errors['items'] = 'Please add at least one garment/item with quantity and price.';
        }

        if ($discount > $subtotal) {
            $errors['discount'] = 'Discount cannot exceed the order subtotal.';
        }

        $totalAmount = max(0.00, round($subtotal - $discount, 2));

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                $finalOrderNumber = generateOrderNumber($pdo);

                $orderSql = "INSERT INTO `orders` (
                                `order_number`, `customer_id`, `order_date`, `delivery_date`, 
                                `subtotal`, `discount`, `total_amount`, 
                                `payment_status`, `order_status`, `notes`, `created_at`, `updated_at`
                             ) VALUES (
                                :order_number, :customer_id, :order_date, :delivery_date,
                                :subtotal, :discount, :total_amount,
                                :payment_status, :order_status, :notes, NOW(), NOW()
                             )";
                $orderStmt = $pdo->prepare($orderSql);
                $orderStmt->execute([
                    ':order_number'   => $finalOrderNumber,
                    ':customer_id'    => $customerId,
                    ':order_date'     => $orderDate,
                    ':delivery_date'  => !empty($deliveryDate) ? $deliveryDate : null,
                    ':subtotal'       => $subtotal,
                    ':discount'       => $discount,
                    ':total_amount'   => $totalAmount,
                    ':payment_status' => $paymentStatus,
                    ':order_status'   => $orderStatus,
                    ':notes'          => !empty($notes) ? $notes : null,
                ]);

                $orderId = (int)$pdo->lastInsertId();

                $itemSql = "INSERT INTO `order_items` (`order_id`, `service_id`, `item_name`, `quantity`, `unit_price`, `subtotal`, `created_at`)
                            VALUES (:order_id, :service_id, :item_name, :quantity, :unit_price, :subtotal, NOW())";
                $itemStmt = $pdo->prepare($itemSql);

                foreach ($validItems as $item) {
                    $itemStmt->execute([
                        ':order_id'   => $orderId,
                        ':service_id' => $item['service_id'],
                        ':item_name'  => $item['item_name'],
                        ':quantity'   => $item['quantity'],
                        ':unit_price' => $item['unit_price'],
                        ':subtotal'   => $item['subtotal'],
                    ]);
                }

                $pdo->commit();

                setFlash('success', "Order #{$finalOrderNumber} has been created successfully!");
                header("Location: view.php?id={$orderId}");
                exit;

            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log("Order creation failed: " . $e->getMessage());
                $errors['general'] = 'Failed to create order due to a database error. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header Row -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h1 class="h3 fw-bold mb-0 text-main">Create Laundry Order</h1>
            <span class="status-pill status-pill-washing" style="font-size: 0.74rem;">
                <span class="status-dot"></span> Ref: <?= htmlspecialchars($suggestedOrderNumber) ?>
            </span>
        </div>
        <p class="text-secondary small mb-0">Order entry & POS intake workflow.</p>
    </div>
    <a href="index.php" class="btn btn-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1"></i> Orders Directory
    </a>
</div>

<?php if (!empty($errors['general'])): ?>
    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="fa-solid fa-circle-exclamation fs-6"></i>
        <div><?= htmlspecialchars($errors['general']) ?></div>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<form method="POST" action="add.php" id="orderForm" novalidate>
    <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">

    <!-- 1. Customer Information & Order Information Section -->
    <div class="row g-4 mb-4">
        <!-- Customer Information -->
        <div class="col-lg-6">
            <div class="content-card h-100 mb-0">
                <div class="content-card-header">
                    <div>
                        <h2 class="header-title">Customer Information</h2>
                        <p class="header-subtitle">Select registered customer profile</p>
                    </div>
                    <a href="../customers/add.php" target="_blank" class="btn btn-secondary btn-sm">
                        <i class="fa-solid fa-user-plus me-1"></i> + New Customer
                    </a>
                </div>
                <div class="content-card-body">
                    <div class="mb-3">
                        <label for="customer_id" class="form-label">Customer <span class="text-danger">*</span></label>
                        <select name="customer_id" id="customer_id" class="form-select <?= isset($errors['customer_id']) ? 'is-invalid' : '' ?>" required>
                            <option value="">-- Choose Customer --</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" <?= ($selectedCustomerId == $c['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['name']) ?> &bull; <?= htmlspecialchars($c['phone']) ?><?= !empty($c['city']) ? ' (' . htmlspecialchars($c['city']) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['customer_id'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['customer_id']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-0">
                        <label for="notes" class="form-label">Garment Notes & Special Instructions</label>
                        <textarea name="notes" id="notes" rows="3" class="form-control" placeholder="e.g. Separate white clothes, remove stain on shirt collar, extra starch..."><?= htmlspecialchars($notes) ?></textarea>
                        <div class="form-text">Will appear on worker tags and customer tax invoice.</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Order Information -->
        <div class="col-lg-6">
            <div class="content-card h-100 mb-0">
                <div class="content-card-header">
                    <div>
                        <h2 class="header-title">Order Information</h2>
                        <p class="header-subtitle">Intake schedule and initial workflow states</p>
                    </div>
                    <span class="status-pill status-pill-ready" style="font-size: 0.72rem;">
                        <span class="status-dot"></span> Queue
                    </span>
                </div>
                <div class="content-card-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="order_date" class="form-label">Order Intake Date <span class="text-danger">*</span></label>
                            <input type="date" name="order_date" id="order_date" class="form-control <?= isset($errors['order_date']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($orderDate) ?>" required>
                            <?php if (isset($errors['order_date'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['order_date']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-sm-6">
                            <label for="delivery_date" class="form-label">Target Delivery Date</label>
                            <input type="date" name="delivery_date" id="delivery_date" class="form-control" value="<?= htmlspecialchars($deliveryDate) ?>">
                        </div>

                        <div class="col-sm-6">
                            <label for="order_status" class="form-label">Processing Status</label>
                            <select name="order_status" id="order_status" class="form-select">
                                <option value="Pending" selected>Pending (Received)</option>
                                <option value="In Progress">In Progress (Washing / Press)</option>
                                <option value="Ready for Delivery">Ready for Pickup</option>
                                <option value="Delivered">Delivered</option>
                            </select>
                        </div>

                        <div class="col-sm-6">
                            <label for="payment_status" class="form-label">Payment Status</label>
                            <select name="payment_status" id="payment_status" class="form-select">
                                <option value="Pending" selected>Pending (Unpaid)</option>
                                <option value="Partially Paid">Partially Paid</option>
                                <option value="Paid">Paid in Full</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Laundry Items Section -->
    <div class="content-card mb-4">
        <div class="content-card-header">
            <div>
                <h2 class="header-title">Laundry Items</h2>
                <p class="header-subtitle">Itemized garments and service packages</p>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" id="addItemRowBtn">
                <i class="fa-solid fa-plus me-1"></i> Add Item
            </button>
        </div>
        <div class="content-card-body p-0">
            <!-- Quick POS Garment Intake Chips -->
            <div class="p-3 border-bottom bg-light d-flex align-items-center gap-2 flex-wrap">
                <span class="text-secondary small fw-semibold d-flex align-items-center gap-1 me-1">
                    <i class="fa-solid fa-bolt text-warning"></i> Quick Intake:
                </span>
                <button type="button" class="btn btn-sm btn-outline-secondary quick-garment-btn" data-name="Formal Shirt" data-price="40">
                    + 👔 Shirt (₹40)
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary quick-garment-btn" data-name="Trousers / Jeans" data-price="50">
                    + 👖 Trousers (₹50)
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary quick-garment-btn" data-name="Full Suit / Blazer" data-price="180">
                    + 🧥 Suit / Blazer (₹180)
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary quick-garment-btn" data-name="Silk / Designer Saree" data-price="150">
                    + 🥻 Saree (₹150)
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary quick-garment-btn" data-name="Bedsheet & Linens" data-price="90">
                    + 🛏️ Bedsheet (₹90)
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary quick-garment-btn" data-name="Heavy Winter Blanket" data-price="220">
                    + 🧶 Blanket (₹220)
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary quick-garment-btn" data-name="Sneakers / Shoe Care" data-price="250">
                    + 👟 Shoes (₹250)
                </button>
            </div>

            <?php if (isset($errors['items'])): ?>
                <div class="p-3 bg-danger-subtle text-danger border-bottom small">
                    <i class="fa-solid fa-circle-exclamation me-1"></i> <?= htmlspecialchars($errors['items']) ?>
                </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table custom-table pos-table align-middle mb-0" id="itemsTable">
                    <thead>
                        <tr>
                            <th style="min-width: 200px;">Clothing Item</th>
                            <th style="min-width: 200px;">Service</th>
                            <th style="width: 100px;">Quantity</th>
                            <th style="width: 130px;">Price (₹)</th>
                            <th style="width: 130px;">Total (₹)</th>
                            <th style="width: 50px;" class="text-center">Remove</th>
                        </tr>
                    </thead>
                    <tbody id="itemsTableBody">
                        <!-- Populated dynamically via JS -->
                    </tbody>
                </table>
            </div>

            <div class="p-3 bg-light border-top d-flex justify-content-between align-items-center">
                <button type="button" class="btn btn-secondary btn-sm" id="addItemRowBtn2">
                    <i class="fa-solid fa-plus me-1"></i> + Add Another Garment
                </button>
                <span class="text-secondary small" id="itemsCountSummary">0 item rows</span>
            </div>
        </div>
    </div>

    <!-- 3. Pricing Summary & Final Submission -->
    <div class="row justify-content-end mb-4">
        <div class="col-md-7 col-lg-5 col-xl-4">
            <div class="content-card mb-0">
                <div class="content-card-header py-2">
                    <h2 class="header-title fs-6">Pricing Summary</h2>
                    <span class="text-muted small">INR (₹)</span>
                </div>
                <div class="content-card-body p-3">
                    <div class="pricing-summary-row">
                        <span>Subtotal:</span>
                        <span class="fw-semibold font-monospace text-main" id="displaySubtotal">₹0.00</span>
                    </div>
                    <div class="pricing-summary-row">
                        <span>Discount:</span>
                        <div style="width: 130px;">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">₹</span>
                                <input type="number" 
                                       step="0.50" 
                                       min="0" 
                                       name="discount" 
                                       id="discountInput" 
                                       class="form-control text-end font-monospace" 
                                       value="<?= htmlspecialchars((string)$discount) ?>">
                            </div>
                        </div>
                    </div>
                    <?php if (isset($errors['discount'])): ?>
                        <div class="text-danger small mt-1"><?= htmlspecialchars($errors['discount']) ?></div>
                    <?php endif; ?>
                    <div class="pricing-summary-row total-row">
                        <div>
                            <div class="text-main fw-bold">Grand Total</div>
                            <div class="text-secondary" style="font-size: 0.72rem; font-weight: normal;">Payable amount</div>
                        </div>
                        <div class="pricing-grand-total" id="displayGrandTotal">₹0.00</div>
                    </div>

                    <div class="d-flex align-items-center justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4">
                            + Create Order
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Pre-encoded services catalog for JavaScript auto-fill -->
<script>
const servicesCatalog = <?= json_encode($services) ?>;

document.addEventListener('DOMContentLoaded', function () {
    const tableBody = document.getElementById('itemsTableBody');
    const addRowBtn = document.getElementById('addItemRowBtn');
    const addRowBtn2 = document.getElementById('addItemRowBtn2');
    const discountInput = document.getElementById('discountInput');
    const displaySubtotal = document.getElementById('displaySubtotal');
    const displayGrandTotal = document.getElementById('displayGrandTotal');
    const itemsCountSummary = document.getElementById('itemsCountSummary');

    let rowCount = 0;

    function createItemRow(defaultServiceId = null, defaultName = '', defaultPrice = 0, defaultQty = 1) {
        rowCount++;
        const tr = document.createElement('tr');
        tr.id = `itemRow_${rowCount}`;

        let serviceOptions = `<option value="">-- Custom / Direct --</option>`;
        servicesCatalog.forEach(s => {
            const isSelected = (defaultServiceId && s.id == defaultServiceId) ? 'selected' : '';
            serviceOptions += `<option value="${s.id}" data-name="${s.name}" data-price="${s.price}" ${isSelected}>
                ${s.name} (₹${parseFloat(s.price).toFixed(2)}/${s.unit})
            </option>`;
        });

        tr.innerHTML = `
            <td>
                <input type="text" name="item_name[]" class="form-control form-control-sm item-name-input" placeholder="e.g. Shirts, Pants, Silk Saree" value="${defaultName}" required>
            </td>
            <td>
                <select name="item_service_id[]" class="form-select form-select-sm service-select">
                    ${serviceOptions}
                </select>
            </td>
            <td>
                <input type="number" name="item_qty[]" class="form-control form-control-sm text-center item-qty-input" min="1" value="${defaultQty}" required>
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">₹</span>
                    <input type="number" step="0.50" min="0" name="item_price[]" class="form-control form-control-sm text-end item-price-input" value="${parseFloat(defaultPrice).toFixed(2)}" required>
                </div>
            </td>
            <td class="text-end fw-bold font-monospace item-line-subtotal text-main">
                ₹0.00
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-action-icon danger remove-row-btn" title="Remove Item">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            </td>
        `;

        tableBody.appendChild(tr);

        // Attach event listeners
        const srvSelect = tr.querySelector('.service-select');
        const nameInput = tr.querySelector('.item-name-input');
        const priceInput = tr.querySelector('.item-price-input');
        const qtyInput = tr.querySelector('.item-qty-input');
        const removeBtn = tr.querySelector('.remove-row-btn');

        srvSelect.addEventListener('change', function () {
            const selectedOpt = srvSelect.options[srvSelect.selectedIndex];
            if (srvSelect.value) {
                const srvName = selectedOpt.getAttribute('data-name');
                const srvPrice = parseFloat(selectedOpt.getAttribute('data-price') || 0);

                if (!nameInput.value || nameInput.value.trim() === '') {
                    nameInput.value = srvName;
                }
                priceInput.value = srvPrice.toFixed(2);
            }
            recalculateTotals();
        });

        qtyInput.addEventListener('input', recalculateTotals);
        priceInput.addEventListener('input', recalculateTotals);

        removeBtn.addEventListener('click', function () {
            if (tableBody.querySelectorAll('tr').length > 1) {
                tr.remove();
                recalculateTotals();
            } else {
                alert('An order requires at least one item row.');
            }
        });

        recalculateTotals();
    }

    function recalculateTotals() {
        let subtotal = 0.0;
        const rows = tableBody.querySelectorAll('tr');

        rows.forEach(tr => {
            const qty = parseFloat(tr.querySelector('.item-qty-input')?.value || 0);
            const price = parseFloat(tr.querySelector('.item-price-input')?.value || 0);
            const lineSubtotal = Math.max(0, qty * price);

            const displayLine = tr.querySelector('.item-line-subtotal');
            if (displayLine) {
                displayLine.textContent = '₹' + lineSubtotal.toFixed(2);
            }

            subtotal += lineSubtotal;
        });

        const discount = Math.max(0, parseFloat(discountInput.value || 0));
        const grandTotal = Math.max(0, subtotal - discount);

        if (displaySubtotal) displaySubtotal.textContent = '₹' + subtotal.toFixed(2);
        if (displayGrandTotal) displayGrandTotal.textContent = '₹' + grandTotal.toFixed(2);
        if (itemsCountSummary) itemsCountSummary.textContent = `${rows.length} ${rows.length === 1 ? 'item row' : 'item rows'}`;
    }

    if (addRowBtn) addRowBtn.addEventListener('click', () => createItemRow());
    if (addRowBtn2) addRowBtn2.addEventListener('click', () => createItemRow());
    if (discountInput) discountInput.addEventListener('input', recalculateTotals);

    // Quick Garment intake chip clicks
    document.querySelectorAll('.quick-garment-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const name = this.getAttribute('data-name');
            const price = parseFloat(this.getAttribute('data-price') || 0);
            createItemRow(null, name, price, 1);
        });
    });

    // Initial starter rows: Wash & Fold or custom items
    createItemRow(2, 'Cotton Shirts', 70.00, 2);
    createItemRow(1, 'Trousers / Jeans', 50.00, 2);
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
