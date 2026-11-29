<?php
/**
 * Add New Customer
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Add Customer - Laundry Management System';
$topbarTitle = 'Customers';
$activePage = 'customers';

$pdo = getDBConnection();

$name = '';
$phone = '';
$email = '';
$address = '';
$city = '';
$status = 'Active';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid or expired security token. Please try again.';
    } else {
        $name    = trim($_POST['name'] ?? '');
        $phone   = trim($_POST['phone'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $city    = trim($_POST['city'] ?? '');
        $status  = trim($_POST['status'] ?? 'Active');

        if ($name === '') {
            $errors['name'] = 'Customer name is required.';
        } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors['name'] = 'Customer name must be between 2 and 100 characters.';
        }

        if ($phone === '') {
            $errors['phone'] = 'Contact phone number is required.';
        } elseif (strlen($phone) < 7 || strlen($phone) > 20) {
            $errors['phone'] = 'Please enter a valid phone number (7-20 digits).';
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        }

        if (!in_array($status, ['Active', 'Inactive'], true)) {
            $status = 'Active';
        }

        if (empty($errors)) {
            try {
                $sql = "INSERT INTO `customers` (`name`, `phone`, `email`, `address`, `city`, `status`, `created_at`, `updated_at`)
                        VALUES (:name, :phone, :email, :address, :city, :status, NOW(), NOW())";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':name'    => $name,
                    ':phone'   => $phone,
                    ':email'   => ($email !== '') ? $email : null,
                    ':address' => ($address !== '') ? $address : null,
                    ':city'    => ($city !== '') ? $city : null,
                    ':status'  => $status,
                ]);

                setFlash('success', "Customer \"{$name}\" was registered successfully!");
                header('Location: index.php');
                exit;
            } catch (PDOException $e) {
                error_log("Add customer PDO exception: " . $e->getMessage());
                $errors['general'] = 'Database error while saving customer. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header Row -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1 text-main">Add New Customer</h1>
        <p class="text-secondary small mb-0">Register a new client profile for laundry orders and contact tracking.</p>
    </div>
    <a href="index.php" class="btn btn-secondary btn-sm">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Directory
    </a>
</div>

<?php if (!empty($errors['general'])): ?>
    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="fa-solid fa-circle-exclamation fs-6"></i>
        <div><?= htmlspecialchars($errors['general']) ?></div>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- 2-Column Desktop Form Card -->
<div class="row justify-content-center">
    <div class="col-lg-10 col-xl-8">
        <div class="content-card">
            <div class="content-card-header">
                <div>
                    <h2 class="header-title">Customer Information</h2>
                    <p class="header-subtitle">Fill in the contact details and account status</p>
                </div>
                <span class="status-pill status-pill-washing" style="font-size: 0.72rem;">
                    <span class="status-dot"></span> New Profile
                </span>
            </div>
            <div class="content-card-body">
                <form method="POST" action="add.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">

                    <div class="row g-3">
                        <!-- Full Name -->
                        <div class="col-md-6">
                            <label for="name" class="form-label">Customer Name <span class="text-danger">*</span></label>
                            <input type="text" 
                                   name="name" 
                                   id="name" 
                                   class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" 
                                   value="<?= htmlspecialchars($name) ?>" 
                                   placeholder="e.g. Musab Kazi" 
                                   required 
                                   autofocus>
                            <?php if (isset($errors['name'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['name']) ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Phone Number -->
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" 
                                   name="phone" 
                                   id="phone" 
                                   class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" 
                                   value="<?= htmlspecialchars($phone) ?>" 
                                   placeholder="e.g. +91 98765 43210" 
                                   required>
                            <?php if (isset($errors['phone'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['phone']) ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Email Address -->
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address <span class="text-muted fw-normal">(Optional)</span></label>
                            <input type="email" 
                                   name="email" 
                                   id="email" 
                                   class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" 
                                   value="<?= htmlspecialchars($email) ?>" 
                                   placeholder="e.g. customer@example.com">
                            <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['email']) ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Account Status -->
                        <div class="col-md-6">
                            <label for="status" class="form-label">Account Status</label>
                            <select name="status" id="status" class="form-select">
                                <option value="Active" <?= ($status === 'Active') ? 'selected' : '' ?>>Active</option>
                                <option value="Inactive" <?= ($status === 'Inactive') ? 'selected' : '' ?>>Inactive</option>
                            </select>
                            <div class="form-text">Active accounts can place and receive laundry orders.</div>
                        </div>

                        <!-- City -->
                        <div class="col-md-6">
                            <label for="city" class="form-label">City / Locality</label>
                            <input type="text" 
                                   name="city" 
                                   id="city" 
                                   class="form-control" 
                                   value="<?= htmlspecialchars($city) ?>" 
                                   placeholder="e.g. Ahmedabad">
                        </div>

                        <!-- Full Street Address -->
                        <div class="col-md-12">
                            <label for="address" class="form-label">Street Address & Delivery Details</label>
                            <textarea name="address" 
                                      id="address" 
                                      rows="3" 
                                      class="form-control" 
                                      placeholder="Apartment, building, landmark, pickup notes..."><?= htmlspecialchars($address) ?></textarea>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex align-items-center justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
