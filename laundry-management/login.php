<?php
/**
 * Login Page
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

// Allow guest access so unauthenticated users can view this page
$allowGuest = true;

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

// If user is already logged in, redirect straight to dashboard
requireGuest();

$errorMessage = '';
$successMessage = '';
$emailInput = '';

// Check if user just logged out
if (isset($_GET['logout']) && $_GET['logout'] == '1') {
    $successMessage = 'You have been successfully logged out.';
}

// Process login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $emailInput = $email;

    if (empty($email) || empty($password)) {
        $errorMessage = 'Please provide both your email address and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Please enter a valid email address.';
    } else {
        try {
            $pdo = getDBConnection();
            
            $stmt = $pdo->prepare('SELECT id, name, email, password, role, status FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if (strcasecmp($user['status'], 'Active') !== 0) {
                    $errorMessage = 'Your account is currently inactive. Please contact system administrator.';
                } else {
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['logged_in_time'] = time();

                    header('Location: dashboard.php');
                    exit;
                }
            } else {
                $errorMessage = 'Invalid email address or password. Please try again.';
            }
        } catch (PDOException $e) {
            error_log('Login Error: ' . $e->getMessage());
            $errorMessage = 'A temporary system error occurred. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - Laundry Management System</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🧺</text></svg>">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Custom Application CSS (Cache-busted) -->
    <link rel="stylesheet" href="assets/css/style.css?v=<?= file_exists(__DIR__ . '/assets/css/style.css') ? filemtime(__DIR__ . '/assets/css/style.css') : time() ?>">
</head>
<body class="auth-page">
    <div class="auth-box">
        <!-- Brand Header -->
        <div class="auth-header">
            <div class="auth-logo-badge">
                <i class="fa-solid fa-shirt"></i>
            </div>
            <h1 class="h4 fw-bold text-main mb-1" style="letter-spacing: -0.01em;">LAUNDRY MANAGEMENT</h1>
            <p class="text-secondary small mb-0">Operations Portal &bull; Sign In</p>
        </div>

        <!-- Login Card -->
        <div class="auth-card">
            <!-- Alert Messages -->
            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-danger d-flex align-items-center py-2 px-3 small mb-3" role="alert">
                    <i class="fa-solid fa-circle-exclamation me-2 fs-6"></i>
                    <div><?= htmlspecialchars($errorMessage) ?></div>
                </div>
            <?php endif; ?>

            <?php if (!empty($successMessage)): ?>
                <div class="alert alert-success d-flex align-items-center py-2 px-3 small mb-3" role="alert">
                    <i class="fa-solid fa-circle-check me-2 fs-6"></i>
                    <div><?= htmlspecialchars($successMessage) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" autocomplete="on">
                <!-- Email Address -->
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted">
                            <i class="fa-regular fa-envelope"></i>
                        </span>
                        <input type="email" 
                               class="form-control border-start-0 ps-0" 
                               id="email" 
                               name="email" 
                               placeholder="name@laundry.com" 
                               value="<?= htmlspecialchars($emailInput) ?>" 
                               required 
                               autofocus>
                    </div>
                </div>

                <!-- Password -->
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <label for="password" class="form-label mb-0">Password</label>
                    </div>
                    <div class="input-group mt-1">
                        <span class="input-group-text bg-white border-end-0 text-muted">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                        <input type="password" 
                               class="form-control border-start-0 border-end-0 ps-0" 
                               id="password" 
                               name="password" 
                               placeholder="Enter your password" 
                               required>
                        <button class="btn btn-outline-secondary border-start-0 bg-white" 
                                type="button" 
                                id="togglePassword" 
                                aria-label="Toggle password visibility">
                            <i class="fa-solid fa-eye text-muted" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="fa-solid fa-right-to-bracket me-1"></i> Sign In to Operations
                </button>
            </form>

            <!-- Quick Demo Helper -->
            <div class="mt-4 pt-3 border-top text-center">
                <div class="text-secondary small mb-2">Default Administrator Credentials:</div>
                <button type="button" class="btn btn-secondary btn-sm w-100" id="fillDemoCredentials">
                    <i class="fa-solid fa-wand-magic-sparkles text-primary me-1"></i> Fill Demo Credentials (admin@laundry.com)
                </button>
            </div>
        </div>

        <div class="text-center mt-3 text-secondary" style="font-size: 0.78rem;">
            &copy; <?= date('Y') ?> Laundry Management System. All rights reserved.
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/script.js"></script>
</body>
</html>
