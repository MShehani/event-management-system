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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $firstName = $_POST['first_name'] ?? '';
    $lastName = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $userType = $_POST['user_type'] ?? 'user';
    
    // Validation
    if (empty($username) || empty($password) || empty($firstName) || empty($lastName) || empty($email)) {
        $error = 'Please fill in all required fields';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } else {
        $data = [
            'username' => $username,
            'password' => $password,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'user_type' => $userType
        ];
        
        $result = $userController->register($data);
        
        if ($result['success']) {
            $success = 'User created successfully!';
            // Clear form data
            $_POST = [];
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
    <title>Add User - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        :root {
            --cool-blue: #3b82f6;
            --cool-cyan: #06b6d4;
            --cool-teal: #0d9488;
            --cool-indigo: #6366f1;
            --cool-purple: #8b5cf6;
            --cool-slate: #475569;
            --cool-gray: #6b7280;
            --cool-white: #f8fafc;
            --cool-light: #e2e8f0;
            --cool-dark: #1e293b;
            --gradient-cool: linear-gradient(135deg, #06b6d4 0%, #3b82f6 50%, #6366f1 100%);
            --gradient-teal: linear-gradient(135deg, #0d9488 0%, #06b6d4 100%);
            --gradient-purple: linear-gradient(135deg, #8b5cf6 0%, #6366f1 100%);
        }

        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background: linear-gradient(135deg, var(--cool-cyan) 0%, var(--cool-blue) 50%, var(--cool-indigo) 100%);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 20%, rgba(6, 182, 212, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(99, 102, 241, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(59, 130, 246, 0.1) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(1deg); }
        }

        /* Header Section */
        .hero-section {
            background: var(--gradient-cool) !important;
            border-radius: 0 0 30px 30px;
            box-shadow: 0 10px 30px rgba(6, 182, 212, 0.3);
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 1000 300%22%3E%3Cpath d=%22M0,150 Q250,50 500,150 T1000,150 V300 H0 Z%22 fill=%22rgba(255,255,255,0.1)%22/%3E%3C/svg%3E') no-repeat bottom;
            background-size: cover;
            animation: wave 8s ease-in-out infinite;
        }

        @keyframes wave {
            0%, 100% { transform: translateX(0px); }
            50% { transform: translateX(10px); }
        }

        .hero-icon {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(15px);
            border-radius: 20px;
            padding: 1rem;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            animation: pulse 3s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        /* Card Styling */
        .glass-card {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 25px;
            box-shadow: 0 20px 40px rgba(6, 182, 212, 0.15);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .glass-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 3px;
            background: var(--gradient-cool);
            transition: left 0.5s ease;
        }

        .glass-card:hover::before {
            left: 100%;
        }

        /* Form Section Headers */
        .section-header {
            background: linear-gradient(135deg, rgba(6, 182, 212, 0.1), rgba(59, 130, 246, 0.1));
            border-radius: 15px;
            padding: 1rem;
            border-left: 4px solid var(--cool-cyan);
        }

        .section-title {
            color: var(--cool-dark) !important;
            font-weight: 600;
        }

        .section-icon {
            background: var(--gradient-teal);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 15px rgba(13, 148, 136, 0.3);
        }

        /* Form Controls */
        .form-control,
        .form-control-modern,
        .form-select {
            color: var(--cool-dark) !important;
            background: rgba(248, 250, 252, 0.9);
            border: 2px solid var(--cool-light);
            border-radius: 15px;
            padding: 0.75rem 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }
        
        .form-control:focus,
        .form-control-modern:focus,
        .form-select:focus {
            color: var(--cool-dark) !important;
            background: white;
            border-color: var(--cool-cyan);
            box-shadow: 0 0 0 0.2rem rgba(6, 182, 212, 0.25);
            transform: translateY(-2px);
        }
        
        .form-control::placeholder,
        .form-control-modern::placeholder {
            color: var(--cool-gray) !important;
            opacity: 0.8;
        }
        
        /* Form Labels */
        .form-label {
            color: var(--cool-dark) !important;
            font-weight: 600;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }
        
        /* Input Groups */
        .input-group-text {
            background: var(--gradient-teal);
            color: white !important;
            border: none;
            border-radius: 0 15px 15px 0;
            box-shadow: 0 2px 10px rgba(13, 148, 136, 0.2);
        }

        .input-group .form-control {
            border-radius: 15px 0 0 15px;
            border-right: none;
        }

        .input-group .form-control:focus {
            border-right: none;
        }
        
        /* Buttons */
        .btn-glass-light {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(15px);
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            border-radius: 15px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-glass-light:hover {
            background: rgba(255, 255, 255, 0.3);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 255, 255, 0.2);
        }

        .btn-primary-gradient {
            background: var(--gradient-cool);
            border: none;
            border-radius: 15px;
            color: white;
            font-weight: 600;
            padding: 0.75rem 2rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-primary-gradient::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn-primary-gradient:hover::before {
            left: 100%;
        }

        .btn-primary-gradient:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(6, 182, 212, 0.4);
            color: white;
        }

        .btn-outline-secondary {
            border: 2px solid var(--cool-slate);
            color: var(--cool-slate);
            border-radius: 15px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-outline-secondary:hover {
            background: var(--cool-slate);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(71, 85, 105, 0.3);
        }

        /* Password Toggle */
        .password-toggle {
            background: var(--gradient-purple);
            border: none;
            color: white;
            border-radius: 0 15px 15px 0;
            transition: all 0.3s ease;
        }

        .password-toggle:hover {
            background: var(--gradient-purple);
            transform: scale(1.05);
            color: white;
        }

        /* Alert Styling */
        .alert-danger-custom {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            border: none;
            border-left: 4px solid #ef4444;
            border-radius: 15px;
            color: #991b1b;
        }

        .alert-success-custom {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            border: none;
            border-left: 4px solid #22c55e;
            border-radius: 15px;
            color: #166534;
        }

        .alert-icon {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        /* Form Footer */
        .form-footer {
            background: linear-gradient(135deg, rgba(248, 250, 252, 0.8), rgba(241, 245, 249, 0.8));
            border-radius: 20px;
            padding: 2rem;
            border: 1px solid var(--cool-light);
        }

        .divider {
            display: flex;
            align-items: center;
            text-align: center;
        }

        .divider-line {
            height: 2px;
            background: var(--gradient-cool);
            flex: 1;
            border-radius: 2px;
        }

        .divider-text {
            margin: 0 1rem;
            color: var(--cool-slate);
            font-weight: 600;
            background: white;
            padding: 0 1rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(6, 182, 212, 0.1);
        }

        /* Form Text and Validation */
        .form-text {
            color: var(--cool-gray) !important;
            font-size: 0.85rem;
        }

        .invalid-feedback {
            color: #ef4444 !important;
            font-weight: 500;
        }

        .valid-feedback {
            color: #22c55e !important;
            font-weight: 500;
        }

        /* Animations */
        .form-group {
            transition: all 0.3s ease;
        }

        .form-group.focused {
            transform: translateY(-2px);
        }

        .form-group.has-value .form-label {
            color: var(--cool-cyan) !important;
        }

        /* Cross-browser placeholder support */
        .form-control::-webkit-input-placeholder,
        .form-control-modern::-webkit-input-placeholder {
            color: var(--cool-gray) !important;
            opacity: 0.8;
        }
        
        .form-control::-moz-placeholder,
        .form-control-modern::-moz-placeholder {
            color: var(--cool-gray) !important;
            opacity: 0.8;
        }
        
        .form-control:-ms-input-placeholder,
        .form-control-modern:-ms-input-placeholder {
            color: var(--cool-gray) !important;
            opacity: 0.8;
        }
        
        /* Select options */
        .form-select option {
            color: var(--cool-dark) !important;
            background: white;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .hero-section {
                border-radius: 0 0 20px 20px;
                padding: 2rem 0;
            }
            
            .glass-card {
                border-radius: 20px;
                margin: 1rem;
            }
            
            .form-footer {
                padding: 1.5rem;
            }
        }

        /* Loading and Interactive States */
        .btn-disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--cool-light);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--gradient-cool);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--gradient-teal);
        }
    </style>
</head>
<body>
    <!-- Include Sidebar Navigation -->
    <?php include 'components/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="main-content">
        <!-- Modern Page Header with Cool Colors -->
        <section class="hero-section position-relative py-4">
            <div class="hero-overlay"></div>
            <div class="container-fluid position-relative">
                <div class="row align-items-center h-100">
                    <div class="col-lg-8">
                        <div class="hero-content text-white">
                            <div class="d-flex align-items-center mb-3">
                                <div class="hero-icon me-3">
                                    <i class="fas fa-user-plus" style="font-size: 2.5rem; color: white;"></i>
                                </div>
                                <div>
                                    <h1 class="display-6 fw-bold mb-1">Add New User</h1>
                                    <p class="fs-5 mb-0 text-white-75">Create a new user account for the system with style</p>
                                </div>
                            </div>
                            <div class="hero-stats d-flex gap-4 flex-wrap">
                                <div class="stat-item d-flex align-items-center">
                                    <div class="stat-icon me-2" style="background: rgba(255,255,255,0.2); padding: 0.5rem; border-radius: 10px;">
                                        <i class="fas fa-shield-alt" style="color: white;"></i>
                                    </div>
                                    <span class="ms-2">Secure Registration</span>
                                </div>
                                <div class="stat-item d-flex align-items-center">
                                    <div class="stat-icon me-2" style="background: rgba(255,255,255,0.2); padding: 0.5rem; border-radius: 10px;">
                                        <i class="fas fa-users" style="color: white;"></i>
                                    </div>
                                    <span class="ms-2">User Management</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="users.php" class="btn btn-glass-light btn-lg">
                            <i class="fas fa-arrow-left me-2"></i>Back to Users
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Modern Form Container -->
        <div class="container-fluid py-5">
            <div class="row justify-content-center">
                <div class="col-xl-10 col-lg-11">
                    <div class="card glass-card border-0 shadow-lg">
                        <div class="card-header bg-transparent border-0 p-4">
                            <div class="d-flex align-items-center">
                                <div class="header-icon me-3" style="background: var(--gradient-teal); color: white; width: 50px; height: 50px; border-radius: 15px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 15px rgba(13, 148, 136, 0.3);">
                                    <i class="fas fa-user-circle" style="font-size: 1.5rem;"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1 fw-bold" style="color: var(--cool-dark);">User Registration Form</h5>
                                    <p class="text-muted mb-0">Fill in the details to create a new user account</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <!-- Alert Messages with Cool Styling -->
                            <?php if ($error): ?>
                                <div class="alert alert-danger-custom alert-dismissible fade show mb-4" role="alert">
                                    <div class="d-flex align-items-center">
                                        <div class="alert-icon me-3">
                                            <i class="fas fa-exclamation-triangle"></i>
                                        </div>
                                        <div class="alert-content">
                                            <div class="alert-title fw-semibold">Error</div>
                                            <div class="alert-message"><?php echo htmlspecialchars($error); ?></div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <?php if ($success): ?>
                                <div class="alert alert-success-custom alert-dismissible fade show mb-4" role="alert">
                                    <div class="d-flex align-items-center">
                                        <div class="alert-icon me-3">
                                            <i class="fas fa-check-circle"></i>
                                        </div>
                                        <div class="alert-content">
                                            <div class="alert-title fw-semibold">Success</div>
                                            <div class="alert-message"><?php echo htmlspecialchars($success); ?></div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="" class="needs-validation modern-form" novalidate>
                                <div class="row g-4">
                                    <!-- Personal Information Section -->
                                    <div class="col-lg-6">
                                        <div class="form-section">
                                            <div class="section-header mb-4">
                                                <div class="d-flex align-items-center">
                                                    <div class="section-icon me-3">
                                                        <i class="fas fa-user"></i>
                                                    </div>
                                                    <h6 class="section-title mb-0">Personal Information</h6>
                                                </div>
                                            </div>
                                            
                                            <div class="form-group mb-4">
                                                <label for="first_name" class="form-label fw-semibold">
                                                    <i class="fas fa-user me-2" style="color: var(--cool-cyan);"></i>First Name *
                                                </label>
                                                <div class="input-group">
                                                    <input type="text" class="form-control form-control-modern" id="first_name" name="first_name" 
                                                           value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" required
                                                           placeholder="Enter first name">
                                                    <div class="input-group-text bg-transparent border-start-0">
                                                        <i class="fas fa-user text-muted"></i>
                                                    </div>
                                                </div>
                                                <div class="invalid-feedback">Please provide a valid first name.</div>
                                            </div>

                                            <div class="form-group mb-4">
                                                <label for="last_name" class="form-label fw-semibold">
                                                    <i class="fas fa-user me-2" style="color: var(--cool-cyan);"></i>Last Name *
                                                </label>
                                                <div class="input-group">
                                                    <input type="text" class="form-control form-control-modern" id="last_name" name="last_name" 
                                                           value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" required
                                                           placeholder="Enter last name">
                                                    <div class="input-group-text bg-transparent border-start-0">
                                                        <i class="fas fa-user text-muted"></i>
                                                    </div>
                                                </div>
                                                <div class="invalid-feedback">Please provide a valid last name.</div>
                                            </div>

                                            <div class="form-group mb-4">
                                                <label for="email" class="form-label fw-semibold">
                                                    <i class="fas fa-envelope me-2" style="color: var(--cool-cyan);"></i>Email Address *
                                                </label>
                                                <div class="input-group">
                                                    <input type="email" class="form-control form-control-modern" id="email" name="email" 
                                                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required
                                                           placeholder="Enter email address">
                                                    <div class="input-group-text bg-transparent border-start-0">
                                                        <i class="fas fa-envelope text-muted"></i>
                                                    </div>
                                                </div>
                                                <div class="invalid-feedback">Please provide a valid email address.</div>
                                            </div>

                                            <div class="form-group mb-4">
                                                <label for="phone" class="form-label fw-semibold">
                                                    <i class="fas fa-phone me-2" style="color: var(--cool-cyan);"></i>Phone Number
                                                </label>
                                                <div class="input-group">
                                                    <input type="tel" class="form-control form-control-modern" id="phone" name="phone" 
                                                           value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                                                           placeholder="Enter phone number (optional)">
                                                    <div class="input-group-text bg-transparent border-start-0">
                                                        <i class="fas fa-phone text-muted"></i>
                                                    </div>
                                                </div>
                                                <div class="form-text text-muted">
                                                    <i class="fas fa-info-circle me-1"></i>Optional field
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Account Information Section -->
                                    <div class="col-lg-6">
                                        <div class="form-section">
                                            <div class="section-header mb-4">
                                                <div class="d-flex align-items-center">
                                                    <div class="section-icon me-3">
                                                        <i class="fas fa-key"></i>
                                                    </div>
                                                    <h6 class="section-title mb-0">Account Information</h6>
                                                </div>
                                            </div>
                                            
                                            <div class="form-group mb-4">
                                                <label for="username" class="form-label fw-semibold">
                                                    <i class="fas fa-at me-2" style="color: var(--cool-blue);"></i>Username *
                                                </label>
                                                <div class="input-group">
                                                    <input type="text" class="form-control form-control-modern" id="username" name="username" 
                                                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required
                                                           placeholder="Enter username">
                                                    <div class="input-group-text bg-transparent border-start-0">
                                                        <i class="fas fa-at text-muted"></i>
                                                    </div>
                                                </div>
                                                <div class="form-text text-muted">
                                                    <i class="fas fa-info-circle me-1"></i>Must be at least 3 characters long
                                                </div>
                                                <div class="invalid-feedback">Please provide a valid username.</div>
                                            </div>

                                            <div class="form-group mb-4">
                                                <label for="user_type" class="form-label fw-semibold">
                                                    <i class="fas fa-user-shield me-2" style="color: var(--cool-blue);"></i>User Type *
                                                </label>
                                                <select class="form-select form-control-modern" id="user_type" name="user_type" required>
                                                    <option value="" disabled selected>Select user type</option>
                                                    <option value="user" <?php echo ($_POST['user_type'] ?? '') === 'user' ? 'selected' : ''; ?>>
                                                        <i class="fas fa-user"></i> Regular User
                                                    </option>
                                                    <option value="admin" <?php echo ($_POST['user_type'] ?? '') === 'admin' ? 'selected' : ''; ?>>
                                                        <i class="fas fa-crown"></i> Administrator
                                                    </option>
                                                </select>
                                                <div class="invalid-feedback">Please select a user type.</div>
                                            </div>

                                            <div class="form-group mb-4">
                                                <label for="password" class="form-label fw-semibold">
                                                    <i class="fas fa-lock me-2" style="color: var(--cool-blue);"></i>Password *
                                                </label>
                                                <div class="input-group">
                                                    <input type="password" class="form-control form-control-modern" id="password" name="password" required
                                                           placeholder="Enter password">
                                                    <button class="btn btn-outline-secondary password-toggle" type="button" id="togglePassword">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </div>
                                                <div class="form-text text-muted">
                                                    <i class="fas fa-info-circle me-1"></i>Must be at least 6 characters long
                                                </div>
                                                <div class="invalid-feedback">Password must be at least 6 characters long.</div>
                                            </div>

                                            <div class="form-group mb-4">
                                                <label for="confirm_password" class="form-label fw-semibold">
                                                    <i class="fas fa-lock me-2" style="color: var(--cool-blue);"></i>Confirm Password *
                                                </label>
                                                <div class="input-group">
                                                    <input type="password" class="form-control form-control-modern" id="confirm_password" name="confirm_password" required
                                                           placeholder="Confirm password">
                                                    <div class="input-group-text bg-transparent border-start-0">
                                                        <i class="fas fa-shield-check text-muted"></i>
                                                    </div>
                                                </div>
                                                <div id="passwordMatch" class="form-text"></div>
                                                <div class="invalid-feedback">Passwords must match.</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Modern Form Footer -->
                                <div class="form-footer mt-5">
                                    <div class="divider mb-4">
                                        <div class="divider-line"></div>
                                        <div class="divider-text">Ready to create user?</div>
                                        <div class="divider-line"></div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center">
                                        <a href="users.php" class="btn btn-outline-secondary btn-lg">
                                            <i class="fas fa-times me-2"></i>Cancel
                                        </a>
                                        <button type="submit" class="btn btn-primary-gradient btn-lg" id="submitBtn">
                                            <i class="fas fa-user-plus me-2"></i>Create User Account
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modern Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    
    <!-- Enhanced Form Interactions -->
    <script>
        // Modern password toggle with animation
        document.getElementById('togglePassword').addEventListener('click', function() {
            const password = document.getElementById('password');
            const icon = this.querySelector('i');
            
            // Add smooth transition
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 100);
            
            if (password.type === 'password') {
                password.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
                this.classList.add('active');
            } else {
                password.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
                this.classList.remove('active');
            }
        });

        // Enhanced password confirmation validation
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchDiv = document.getElementById('passwordMatch');
            const submitBtn = document.getElementById('submitBtn');
            
            if (confirmPassword.length > 0) {
                if (password === confirmPassword) {
                    matchDiv.innerHTML = '<i class="fas fa-check-circle text-success me-2"></i><strong>Passwords match</strong>';
                    matchDiv.className = 'form-text text-success d-flex align-items-center';
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('btn-disabled');
                } else {
                    matchDiv.innerHTML = '<i class="fas fa-exclamation-circle text-danger me-2"></i><strong>Passwords do not match</strong>';
                    matchDiv.className = 'form-text text-danger d-flex align-items-center';
                    submitBtn.disabled = true;
                    submitBtn.classList.add('btn-disabled');
                }
            } else {
                matchDiv.innerHTML = '';
                submitBtn.disabled = false;
                submitBtn.classList.remove('btn-disabled');
            }
        }

        // Real-time validation
        document.getElementById('password').addEventListener('input', checkPasswordMatch);
        document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);

        // Form enhancement
        const form = document.querySelector('.modern-form');
        const inputs = form.querySelectorAll('.form-control-modern');
        
        inputs.forEach(input => {
            // Focus effects
            input.addEventListener('focus', function() {
                this.closest('.form-group').classList.add('focused');
            });
            
            input.addEventListener('blur', function() {
                this.closest('.form-group').classList.remove('focused');
                if (this.value.trim() !== '') {
                    this.closest('.form-group').classList.add('has-value');
                } else {
                    this.closest('.form-group').classList.remove('has-value');
                }
            });
            
            // Initial check for pre-filled values
            if (input.value.trim() !== '') {
                input.closest('.form-group').classList.add('has-value');
            }
        });

        // Bootstrap validation enhancement
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                            
                            // Focus first invalid field
                            const firstInvalid = form.querySelector(':invalid');
                            if (firstInvalid) {
                                firstInvalid.focus();
                            }
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();

        // Submit button loading state
        document.getElementById('submitBtn').addEventListener('click', function() {
            if (this.form.checkValidity()) {
                this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Creating User...';
                this.disabled = true;
            }
        });
    </script>
</div> <!-- End main-content -->
</body>
</html>
