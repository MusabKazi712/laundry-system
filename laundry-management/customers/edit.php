<?php
/**
 * Edit Customer Details
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Edit Customer - Laundry Management System';
$topbarTitle = 'Customers';
$activePage = 'customers';

$pdo = getDBConnection();

$customerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$customerId || $customerId <= 0) {
    setFlash('danger', 'Invalid customer ID provided.');
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM `customers` WHERE `id` = :id LIMIT 1");
    $stmt->execute([':id' => $customerId]);
    $customer = $stmt->fetch();

    if (!$customer) {
        setFlash('danger', 'Customer not found or has been removed.');
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    error_log("Fetch customer error in edit.php: " . $e->getMessage());
    setFlash('danger', 'Unable to retrieve customer details.');
    header('Location: index.php');
    exit;
}

$name    = $customer['name'];
$phone   = $customer['phone'];
$email   = $customer['email'] ?? '';
$address = $customer['address'] ?? '';
$city    = $customer['city'] ?? '';
$status  = $customer['status'];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid or expired security token. Please try submitting again.';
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
            $errors['email'] = 'Please enter a valid email address, or leave it blank.';
        }

        if (!in_array($status, ['Active', 'Inactive'], true)) {
            $status = 'Active';
        }

        if (empty($errors)) {
            try {
                $updateSql = "UPDATE `customers` 
                              SET `name` = :name,
                                  `phone` = :phone,
                                  `email` = :email,
                                  `address` = :address,
                                  `city` = :city,
                                  `status` = :status,
                                  `updated_at` = NOW()
                              WHERE `id` = :id";
                $updateStmt = $pdo->prepare($updateSql);
                $updateStmt->execute([
                    ':name'    => $name,
                    ':phone'   => $phone,
                    ':email'   => ($email !== '') ? $email : null,
                    ':address' => ($address !== '') ? $address : null,
                    ':city'    => ($city !== '') ? $city : null,
                    ':status'  => $status,
                    ':id'      => $customerId,
                ]);

                setFlash('success', "Customer \"{$name}\" details updated successfully.");
                header("Location: view.php?id={$customerId}");
                exit;

            } catch (PDOException $e) {
                error_log("Update customer error: " . $e->getMessage());
                $errors['general'] = 'Failed to update customer details. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header Row -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1 text-main">Edit Customer Profile</h1>
        <p class="text-secondary small mb-0">Modify contact points and account preferences for <strong class="text-main"><?= htmlspecialchars($customer['name']) ?></strong>.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="view.php?id=<?= (int)$customerId ?>" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-eye me-1"></i> View Profile
        </a>
        <a href="index.php" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Directory
        </a>
    </div>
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
                    <h2 class="header-title">Edit Details</h2>
                    <p class="header-subtitle">Account ID: #<?= htmlspecialchars($customerId) ?></p>
                </div>
                <span class="status-pill <?= strcasecmp($status, 'Active') === 0 ? 'status-pill-active' : 'status-pill-inactive' ?>">
                    <span class="status-dot"></span> <?= htmlspecialchars($status) ?>
                </span>
            </div>
            <div class="content-card-body">
                <form method="POST" action="edit.php?id=<?= (int)$customerId ?>" novalidate>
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
                                   required>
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
                                   value="<?= htmlspecialchars($email) ?>">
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
                        </div>

                        <!-- City -->
                        <div class="col-md-6">
                            <label for="city" class="form-label">City / Locality</label>
                            <input type="text" 
                                   name="city" 
                                   id="city" 
                                   class="form-control" 
                                   value="<?= htmlspecialchars($city) ?>">
                        </div>

                        <!-- Full Street Address -->
                        <div class="col-md-12">
                            <label for="address" class="form-label">Street Address & Delivery Details</label>
                            <textarea name="address" 
                                      id="address" 
                                      rows="3" 
                                      class="form-control"><?= htmlspecialchars($address) ?></textarea>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex align-items-center justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="view.php?id=<?= (int)$customerId ?>" class="btn btn-secondary">Cancel</a>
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
