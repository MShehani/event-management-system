<?php
require_once '../controllers/UserController.php';

// Check admin authentication
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$userController = new UserController();
$error = '';
$success = '';
$userId = $_GET['id'] ?? '';

if (empty($userId)) {
    header('Location: users.php');
    exit();
}

// Get user data
$user = $userController->getUserById($userId);
if (!$user) {
    $_SESSION['error'] = 'User not found';
    header('Location: users.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $firstName = $_POST['first_name'] ?? '';
    $lastName = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $userType = $_POST['user_type'] ?? 'user';
    $status = $_POST['status'] ?? 'active';
    $password = $_POST['password'] ?? '';
    
    // Validation
    if (empty($username) || empty($firstName) || empty($lastName) || empty($email)) {
        $error = 'Please fill in all required fields';
    } elseif (!empty($password) && strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } else {
        $data = [
            'id' => $userId,
            'username' => $username,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'user_type' => $userType,
            'status' => $status
        ];
        
        // Only update password if provided
        if (!empty($password)) {
            $data['password'] = $password;
        }
        
        $result = $userController->updateUser($data);
        
        if ($result['success']) {
            $success = 'User updated successfully!';
            // Refresh user data
            $user = $userController->getUserById($userId);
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
    <title>Edit User - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Include Sidebar Navigation -->
    <?php include 'components/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="main-content">
        <!-- Page Header -->
        <section class="bg-gradient-primary text-white py-4">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-lg-8">
                        <h1 class="h3 mb-0">
                            <i class="fas fa-user-edit me-2"></i>Edit User
                        </h1>
                        <p class="mb-0 text-white-50">Update user information and settings</p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="users.php" class="btn btn-light">
                            <i class="fas fa-arrow-left me-2"></i>Back to Users
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Content -->
    <div class="container-fluid py-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-white border-0">
                        <div class="row align-items-center">
                            <div class="col">
                                <h5 class="mb-0">
                                    <i class="fas fa-user-circle me-2"></i>User Information
                                </h5>
                            </div>
                            <div class="col-auto">
                                <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                    <?php echo ucfirst($user['status']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" class="needs-validation" novalidate>
                            <div class="row">
                                <!-- Personal Information -->
                                <div class="col-md-6">
                                    <h6 class="text-muted mb-3">Personal Information</h6>
                                    
                                    <div class="mb-3">
                                        <label for="first_name" class="form-label">
                                            <i class="fas fa-user me-1"></i>First Name *
                                        </label>
                                        <input type="text" class="form-control" id="first_name" name="first_name" 
                                               value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                                        <div class="invalid-feedback">Please provide a valid first name.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="last_name" class="form-label">
                                            <i class="fas fa-user me-1"></i>Last Name *
                                        </label>
                                        <input type="text" class="form-control" id="last_name" name="last_name" 
                                               value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                                        <div class="invalid-feedback">Please provide a valid last name.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="email" class="form-label">
                                            <i class="fas fa-envelope me-1"></i>Email Address *
                                        </label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                        <div class="invalid-feedback">Please provide a valid email address.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="phone" class="form-label">
                                            <i class="fas fa-phone me-1"></i>Phone Number
                                        </label>
                                        <input type="tel" class="form-control" id="phone" name="phone" 
                                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                        <div class="form-text">Optional field</div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-calendar me-1"></i>Registration Date
                                        </label>
                                        <input type="text" class="form-control" 
                                               value="<?php echo date('F j, Y g:i A', strtotime($user['created_at'])); ?>" 
                                               readonly>
                                    </div>
                                </div>

                                <!-- Account Information -->
                                <div class="col-md-6">
                                    <h6 class="text-muted mb-3">Account Information</h6>
                                    
                                    <div class="mb-3">
                                        <label for="username" class="form-label">
                                            <i class="fas fa-at me-1"></i>Username *
                                        </label>
                                        <input type="text" class="form-control" id="username" name="username" 
                                               value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                        <div class="form-text">Must be at least 3 characters long</div>
                                        <div class="invalid-feedback">Please provide a valid username.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="user_type" class="form-label">
                                            <i class="fas fa-user-shield me-1"></i>User Type *
                                        </label>
                                        <select class="form-select" id="user_type" name="user_type" required>
                                            <option value="user" <?php echo $user['user_type'] === 'user' ? 'selected' : ''; ?>>
                                                Regular User
                                            </option>
                                            <option value="admin" <?php echo $user['user_type'] === 'admin' ? 'selected' : ''; ?>>
                                                Administrator
                                            </option>
                                        </select>
                                        <div class="invalid-feedback">Please select a user type.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="status" class="form-label">
                                            <i class="fas fa-toggle-on me-1"></i>Account Status *
                                        </label>
                                        <select class="form-select" id="status" name="status" required>
                                            <option value="active" <?php echo $user['status'] === 'active' ? 'selected' : ''; ?>>
                                                Active
                                            </option>
                                            <option value="inactive" <?php echo $user['status'] === 'inactive' ? 'selected' : ''; ?>>
                                                Inactive
                                            </option>
                                        </select>
                                        <div class="invalid-feedback">Please select a status.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="password" class="form-label">
                                            <i class="fas fa-lock me-1"></i>New Password
                                        </label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="password" name="password">
                                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <div class="form-text text-warning">
                                            <i class="fas fa-info-circle me-1"></i>Leave empty to keep current password
                                        </div>
                                    </div>

                                    <?php if (!empty($user['last_login'])): ?>
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-clock me-1"></i>Last Login
                                        </label>
                                        <input type="text" class="form-control" 
                                               value="<?php echo date('F j, Y g:i A', strtotime($user['last_login'])); ?>" 
                                               readonly>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <hr>

                            <div class="row">
                                <div class="col-12">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <a href="users.php" class="btn btn-outline-secondary">
                                                <i class="fas fa-times me-2"></i>Cancel
                                            </a>
                                            <a href="view-user.php?id=<?php echo $user['id']; ?>" class="btn btn-outline-info ms-2">
                                                <i class="fas fa-eye me-2"></i>View Details
                                            </a>
                                        </div>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Update User
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- User Statistics Card -->
                <div class="card shadow-sm mt-4">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-bar me-2"></i>User Activity Summary
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-4">
                                <div class="border-end">
                                    <h4 class="text-primary mb-1">
                                        <?php 
                                        $eventCount = $userController->getUserEventCount($userId);
                                        echo $eventCount; 
                                        ?>
                                    </h4>
                                    <p class="text-muted mb-0">Events Registered</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border-end">
                                    <h4 class="text-success mb-1">
                                        <?php echo ucfirst($user['status']); ?>
                                    </h4>
                                    <p class="text-muted mb-0">Account Status</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <h4 class="text-info mb-1">
                                    <?php echo ucfirst($user['user_type']); ?>
                                </h4>
                                <p class="text-muted mb-0">User Role</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const password = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (password.type === 'password') {
                password.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                password.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });

        // Bootstrap form validation
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();
    </script>
    </div> <!-- End main-content -->
</body>
</html>
</html>
