<?php
session_start();
require_once 'controllers/UserController.php';

$userController = new UserController();
$error = '';
$success = '';

// Redirect if already logged in
if ($userController->isLoggedIn()) {
    if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') {
        header('Location: admin/index.php');
        exit();
    } else {
        // If user is logged in but not admin, logout first
        $userController->logout();
        header('Location: admin-login.php?error=admin_only');
        exit();
    }
}

// Check for admin_only error
if (isset($_GET['error']) && $_GET['error'] === 'admin_only') {
    $error = 'This area is restricted to administrators only.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        $result = $userController->login($username, $password);
        
        if ($result['success']) {
            // Check if user is admin
            if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') {
                header('Location: admin/index.php');
                exit();
            } else {
                // User is not admin, logout and show error
                $userController->logout();
                $error = 'Access denied. Administrator credentials required.';
            }
        } else {
            $error = $result['message'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Event Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="admin-theme">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-shield-alt me-2"></i>
                <span class="text-white">Admin Portal</span>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="login.php">
                    <i class="fas fa-user me-1"></i>User Login
                </a>
                <a class="nav-link" href="index.php">
                    <i class="fas fa-home me-1"></i>Home
                </a>
            </div>
        </div>
    </nav>

    <!-- Login Section -->
    <section class="min-vh-100 d-flex align-items-center">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-5 col-md-7">
                    <div class="card shadow-xl border-0 rounded-4">
                        <div class="card-body p-5">
                            <!-- Header -->
                            <div class="text-center mb-4">
                                <div class="admin-login-icon mx-auto mb-3">
                                    <i class="fas fa-shield-alt"></i>
                                </div>
                                <h2 class="h3 fw-bold text-primary mb-2">Administrator Login</h2>
                                <p class="text-muted">Access the admin control panel</p>
                            </div>

                            <!-- Error Alert -->
                            <?php if (!empty($error)): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <?php echo htmlspecialchars($error); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <!-- Success Alert -->
                            <?php if (!empty($success)): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="fas fa-check-circle me-2"></i>
                                    <?php echo htmlspecialchars($success); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <!-- Login Form -->
                            <form method="POST" action="admin-login.php">
                                <div class="mb-3">
                                    <label for="username" class="form-label fw-semibold">
                                        <i class="fas fa-user me-1 text-primary"></i>Username
                                    </label>
                                    <input type="text" class="form-control form-control-lg" id="username" name="username" 
                                           placeholder="Enter admin username" required>
                                </div>

                                <div class="mb-4">
                                    <label for="password" class="form-label fw-semibold">
                                        <i class="fas fa-lock me-1 text-primary"></i>Password
                                    </label>
                                    <div class="input-group">
                                        <input type="password" class="form-control form-control-lg" id="password" name="password" 
                                               placeholder="Enter admin password" required>
                                        <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-sign-in-alt me-2"></i>Login as Administrator
                                    </button>
                                </div>
                            </form>

                            <!-- Footer Links -->
                            <div class="text-center mt-4 pt-3 border-top">
                                <p class="text-muted small mb-2">Not an administrator?</p>
                                <a href="login.php" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-user me-1"></i>User Login
                                </a>
                                <a href="index.php" class="btn btn-outline-secondary btn-sm ms-2">
                                    <i class="fas fa-home me-1"></i>Back to Home
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-3">
        <div class="container text-center">
            <p class="mb-0 small">&copy; 2025 Event Management System - Admin Portal</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const password = document.getElementById('password');
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            
            const icon = this.querySelector('i');
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>
