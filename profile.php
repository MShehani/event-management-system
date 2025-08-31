<?php
session_start();
require_once 'controllers/UserController.php';

$userController = new UserController();
$error = '';
$success = '';

// Check if user is logged in
if (!$userController->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];

// Get current user data
$currentUser = $userController->getUserById($userId);
if (!isset($currentUser['success']) || !$currentUser['success']) {
    $error = 'Unable to load user data.';
    $user = [];
} else {
    $user = $currentUser['user'] ?? [];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($firstName) || empty($lastName) || empty($email)) {
        $error = 'First name, last name, and email are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!empty($newPassword)) {
        // If changing password
        if (empty($currentPassword)) {
            $error = 'Current password is required to change password.';
        } elseif (strlen($newPassword) < 6) {
            $error = 'New password must be at least 6 characters long.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'New passwords do not match.';
        } else {
            // Verify current password
            $loginResult = $userController->login($_SESSION['username'], $currentPassword);
            if (!$loginResult['success']) {
                $error = 'Current password is incorrect.';
            }
        }
    }
    
    if (empty($error)) {
        $updateData = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone
        ];
        
        // Add password to update data if changing
        if (!empty($newPassword)) {
            $updateData['password'] = $newPassword;
        }
        
        $result = $userController->updateProfile($userId, $updateData);
        
        if ($result['success']) {
            $success = 'Profile updated successfully!';
            // Update session data
            $_SESSION['first_name'] = $firstName;
            $_SESSION['last_name'] = $lastName;
            $_SESSION['full_name'] = $firstName . ' ' . $lastName;
            
            // Refresh user data
            $currentUser = $userController->getUserById($userId);
            $user = $currentUser['user'] ?? [];
        } else {
            $error = $result['message'] ?? 'Failed to update profile.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - Event Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background: 
                linear-gradient(135deg, rgba(16, 42, 67, 0.9) 0%, rgba(30, 67, 159, 0.85) 25%, rgba(45, 156, 219, 0.8) 75%, rgba(79, 172, 254, 0.75) 100%),
                radial-gradient(circle at 20% 50%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, rgba(120, 219, 226, 0.4) 0%, transparent 50%),
                url('https://images.unsplash.com/photo-1451187580459-43490279c0fa?ixlib=rb-4.0.3&auto=format&fit=crop&w=2000&q=80');
            background-size: cover, 100% 100%, 100% 100%, 100% 100%, cover;
            background-position: center, 0 0, 0 0, 0 0, center;
            background-attachment: fixed;
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
        }

        /* Floating Background Elements */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 25% 25%, rgba(99, 179, 237, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 75% 75%, rgba(168, 85, 247, 0.1) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(1deg); }
        }

        /* Left Sidebar Navigation */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 260px;
            background: linear-gradient(180deg, 
                rgba(16, 42, 67, 0.95) 0%, 
                rgba(30, 67, 159, 0.93) 50%, 
                rgba(45, 156, 219, 0.91) 100%);
            backdrop-filter: blur(25px);
            z-index: 1000;
            transition: transform 0.3s ease;
            overflow-y: auto;
            box-shadow: 4px 0 30px rgba(30, 67, 159, 0.2);
            border-right: 1px solid rgba(99, 179, 237, 0.2);
        }

        .sidebar.collapsed {
            transform: translateX(-100%);
        }

        .sidebar-header {
            padding: 2rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }

        .sidebar-brand {
            color: white !important;
            font-weight: 700;
            font-size: 1.5rem;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .sidebar-nav {
            list-style: none;
            padding: 1rem 0;
            margin: 0;
        }

        .sidebar-nav .nav-item {
            margin: 0.5rem 1rem;
        }

        .sidebar-nav .nav-link {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            color: rgba(255, 255, 255, 0.9) !important;
            text-decoration: none;
            border-radius: 15px;
            transition: all 0.3s ease;
            font-weight: 500;
            position: relative;
            overflow: hidden;
        }

        .sidebar-nav .nav-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transition: left 0.5s ease;
        }

        .sidebar-nav .nav-link:hover::before {
            left: 100%;
        }

        .sidebar-nav .nav-link:hover,
        .sidebar-nav .nav-link.active {
            background: linear-gradient(135deg, rgba(99, 179, 237, 0.3), rgba(168, 85, 247, 0.2));
            color: white !important;
            transform: translateX(8px);
            box-shadow: 0 8px 25px rgba(99, 179, 237, 0.3);
            border-left: 3px solid #63B3ED;
        }

        .sidebar-nav .nav-link i {
            width: 20px;
            margin-right: 1rem;
            text-align: center;
        }

        .user-info {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.1);
        }

        .user-info .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #63B3ED, #A855F7);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.5rem;
            color: white;
            font-weight: bold;
            box-shadow: 0 4px 15px rgba(99, 179, 237, 0.4);
        }

        .user-info .user-name {
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        .user-info .logout-btn {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            transition: color 0.3s ease;
        }

        .user-info .logout-btn:hover {
            color: #ff6b6b;
        }

        /* Ripple Effect */
        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: scale(0);
            animation: ripple-animation 0.6s linear;
            pointer-events: none;
        }

        @keyframes ripple-animation {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }

        /* Mobile Toggle */
        .mobile-toggle {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1001;
            background: rgba(30, 60, 114, 0.9);
            color: white;
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: none;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }

        .mobile-toggle:hover {
            background: rgba(42, 82, 152, 0.9);
            transform: scale(1.1);
        }

        /* Main Content */
        .main-content {
            margin-left: 260px;
            transition: margin-left 0.3s ease;
            min-height: 100vh;
        }

        .main-content.sidebar-collapsed {
            margin-left: 0;
        }

        /* Modern Cards */
        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(99, 179, 237, 0.2);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(30, 67, 159, 0.1), 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .card:hover {
            transform: translateY(-8px);
            box-shadow: 0 25px 50px rgba(30, 67, 159, 0.15), 0 10px 25px rgba(0, 0, 0, 0.1);
            border-color: rgba(99, 179, 237, 0.4);
        }

        .card-header {
            background: linear-gradient(135deg, #1E439F 0%, #2D9CDB 50%, #4FACFE 100%);
            color: white;
            border: none;
            border-radius: 20px 20px 0 0 !important;
            padding: 1.5rem 2rem;
            position: relative;
        }

        .card-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, transparent 30%, rgba(255, 255, 255, 0.1) 50%, transparent 70%);
            animation: shine 3s infinite;
        }

        @keyframes shine {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        /* Modern Buttons */
        .btn {
            border-radius: 15px;
            font-weight: 600;
            padding: 10px 20px;
            transition: all 0.3s ease;
            border: none;
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-primary {
            background: linear-gradient(135deg, #1E439F 0%, #2D9CDB 50%, #4FACFE 100%);
            box-shadow: 0 6px 20px rgba(30, 67, 159, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(30, 67, 159, 0.4);
        }

        .btn-outline-secondary {
            border: 2px solid rgba(99, 179, 237, 0.4);
            color: #1E439F;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
        }

        .btn-outline-secondary:hover {
            background: linear-gradient(135deg, #63B3ED, #4FACFE);
            border-color: #63B3ED;
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(99, 179, 237, 0.3);
        }

        /* Form Elements */
        .form-control {
            background: rgba(255, 255, 255, 0.9);
            border: 2px solid rgba(99, 179, 237, 0.2);
            border-radius: 12px;
            padding: 10px 15px;
            transition: all 0.3s ease;
            font-weight: 500;
            color: black !important;
            backdrop-filter: blur(10px);
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.95);
            border-color: #2D9CDB;
            box-shadow: 0 0 0 0.2rem rgba(45, 156, 219, 0.25);
            color: black !important;
            transform: translateY(-2px);
        }

        .form-control::placeholder {
            color: #6c757d !important;
        }

        .form-label {
            font-weight: 600;
            color: #1E439F;
            margin-bottom: 0.75rem;
            font-size: 0.9rem;
        }

        /* Footer Styles */
        .footer {
            background: linear-gradient(135deg, 
                rgba(13, 110, 253, 0.95) 0%, 
                rgba(108, 117, 125, 0.95) 50%, 
                rgba(33, 37, 41, 0.95) 100%);
            backdrop-filter: blur(20px);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
            padding: 3rem 0 1rem;
            margin-top: auto;
        }

        .footer h5 {
            color: #fff;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .footer h6 {
            color: #e9ecef;
            font-weight: 600;
            margin-bottom: 1rem;
            font-size: 1rem;
        }

        .footer .social-links a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .footer .social-links a:hover {
            background: rgba(13, 110, 253, 0.8);
            transform: translateY(-3px);
            color: white !important;
        }

        .footer .list-unstyled a {
            transition: all 0.3s ease;
            padding: 2px 0;
            display: inline-block;
        }

        .footer .list-unstyled a:hover {
            color: #fff !important;
            transform: translateX(5px);
        }

        .footer hr {
            border-color: rgba(255, 255, 255, 0.2);
        }

        /* Alert Messages */
        .alert {
            border: none;
            border-radius: 15px;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            font-weight: 500;
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.1), rgba(32, 201, 151, 0.1));
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-danger {
            background: linear-gradient(135deg, rgba(220, 53, 69, 0.1), rgba(201, 48, 44, 0.1));
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        /* Avatar */
        .avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
            background: linear-gradient(135deg, #63B3ED, #A855F7);
            box-shadow: 0 6px 20px rgba(99, 179, 237, 0.3);
            font-size: 1.1rem;
        }

        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.1) 0%, 
                rgba(99, 179, 237, 0.1) 50%, 
                rgba(168, 85, 247, 0.1) 100%);
            backdrop-filter: blur(20px);
            padding: 1.5rem 0;
            margin-bottom: 1.5rem;
            border-radius: 20px;
            border: 1px solid rgba(99, 179, 237, 0.2);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .mobile-toggle {
                display: flex;
            }
            
            .card-body {
                padding: 1.5rem;
            }
        }

        /* Animations */
        .fade-in {
            animation: fadeInUp 0.6s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body class="<?php echo ($_SESSION['user_type'] === 'admin') ? 'admin-theme' : 'user-theme'; ?>">
    <!-- Mobile Toggle Button -->
    <button class="mobile-toggle" id="sidebarToggle">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Left Sidebar Navigation -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="index.php" class="sidebar-brand">
                <i class="fas fa-calendar-alt me-2"></i>EventHub
            </a>
        </div>
        
        <ul class="sidebar-nav">
            <li class="nav-item">
                <a class="nav-link" href="index.php">
                    <i class="fas fa-home"></i>
                    <span>Home</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="events.php">
                    <i class="fas fa-calendar-check"></i>
                    <span>Browse Events</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="profile.php">
                    <i class="fas fa-user-circle"></i>
                    <span>Profile</span>
                </a>
            </li>
            <?php if ($_SESSION['user_type'] === 'admin'): ?>
            <li class="nav-item">
                <a class="nav-link" href="admin/index.php">
                    <i class="fas fa-shield-alt"></i>
                    <span>Admin Panel</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>

        <div class="user-info">
            <div class="user-avatar">
                <?php 
                if (isset($_SESSION['first_name']) && isset($_SESSION['last_name'])) {
                    echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1));
                } else {
                    echo strtoupper(substr($_SESSION['username'], 0, 2));
                }
                ?>
            </div>
            <div class="user-name"><?php echo $_SESSION['full_name'] ?? $_SESSION['username']; ?></div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt me-1"></i>Logout
            </a>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Page Header -->
        <div class="page-header fade-in">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-8">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <i class="fas fa-user-edit fa-3x text-white"></i>
                            </div>
                            <div>
                                <h1 class="h2 mb-0 text-white fw-bold">Edit Profile</h1>
                                <p class="mb-0 text-white opacity-75">Update your personal information</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="container py-4">
            <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-8">
                <!-- Profile Card -->
                <div class="card shadow-lg border-0 rounded-4 fade-in">
                    <div class="card-header border-0 p-3">
                        <div class="d-flex align-items-center">
                            <div class="avatar me-3">
                                <?php 
                                if (isset($_SESSION['first_name']) && isset($_SESSION['last_name'])) {
                                    echo strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1));
                                } else {
                                    echo strtoupper(substr($_SESSION['username'], 0, 2));
                                }
                                ?>
                            </div>
                            <div>
                                <h5 class="mb-0 text-white"><?php echo $_SESSION['full_name'] ?? $_SESSION['username']; ?></h5>
                                <p class="text-white opacity-75 mb-0">
                                    <i class="fas fa-<?php echo $_SESSION['user_type'] === 'admin' ? 'crown' : 'user'; ?> me-1"></i>
                                    <?php echo ucfirst($_SESSION['user_type']); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-body p-4">
                        <!-- Alerts -->
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?php echo htmlspecialchars($error); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle me-2"></i>
                                <?php echo htmlspecialchars($success); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <!-- Profile Form -->
                        <form method="POST" action="profile.php">
                            <h6 class="text-primary mb-3 fw-bold">Personal Information</h6>
                            
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="first_name" class="form-label">
                                        <i class="fas fa-user me-1 text-primary"></i>First Name *
                                    </label>
                                    <input type="text" class="form-control" id="first_name" name="first_name" 
                                           value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="last_name" class="form-label">
                                        <i class="fas fa-user me-1 text-primary"></i>Last Name *
                                    </label>
                                    <input type="text" class="form-control" id="last_name" name="last_name" 
                                           value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="email" class="form-label">
                                        <i class="fas fa-envelope me-1 text-primary"></i>Email Address *
                                    </label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">
                                        <i class="fas fa-phone me-1 text-primary"></i>Phone Number
                                    </label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="username" class="form-label">
                                    <i class="fas fa-at me-1 text-muted"></i>Username
                                </label>
                                <input type="text" class="form-control" id="username" 
                                       value="<?php echo htmlspecialchars($user['username'] ?? $_SESSION['username']); ?>" 
                                       disabled>
                                <small class="text-muted">Username cannot be changed</small>
                            </div>

                            <hr class="my-3">

                            <h6 class="text-primary mb-3 fw-bold">Change Password (Optional)</h6>
                            
                            <div class="row g-3 mb-3">
                                <div class="col-md-12">
                                    <label for="current_password" class="form-label">
                                        <i class="fas fa-lock me-1 text-primary"></i>Current Password
                                    </label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="current_password" name="current_password">
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('current_password')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <small class="text-muted">Only required if changing password</small>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="new_password" class="form-label">
                                        <i class="fas fa-key me-1 text-primary"></i>New Password
                                    </label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="new_password" name="new_password">
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('new_password')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <small class="text-muted">Minimum 6 characters</small>
                                </div>
                                <div class="col-md-6">
                                    <label for="confirm_password" class="form-label">
                                        <i class="fas fa-key me-1 text-primary"></i>Confirm New Password
                                    </label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirm_password')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-3">

                            <!-- Action Buttons -->
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary flex-fill">
                                    <i class="fas fa-save me-2"></i>Update Profile
                                </button>
                                <a href="dashboard.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-2"></i>Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Account Information -->
                <div class="card shadow border-0 rounded-4 mt-3 fade-in">
                    <div class="card-body p-3">
                        <h6 class="text-primary mb-3 fw-bold">Account Information</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <small class="text-muted d-block">Member Since</small>
                                <span class="fw-semibold"><?php echo isset($user['created_at']) ? date('F j, Y', strtotime($user['created_at'])) : 'N/A'; ?></span>
                            </div>
                            <div class="col-md-6">
                                <small class="text-muted d-block">Account Status</small>
                                <span class="badge bg-success">Active</span>
                            </div>
                            <div class="col-md-6">
                                <small class="text-muted d-block">User Type</small>
                                <span class="badge bg-<?php echo $_SESSION['user_type'] === 'admin' ? 'warning' : 'primary'; ?>">
                                    <?php echo ucfirst($_SESSION['user_type']); ?>
                                </span>
                            </div>
                            <div class="col-md-6">
                                <small class="text-muted d-block">Last Updated</small>
                                <span class="fw-semibold"><?php echo isset($user['updated_at']) ? date('M j, Y g:i A', strtotime($user['updated_at'])) : 'N/A'; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <h5><i class="fas fa-calendar-alt me-2"></i>EventHub</h5>
                    <p class="mb-3 opacity-75">Making event discovery simple and fun. Connect with amazing events and create unforgettable memories.</p>
                    <div class="social-links">
                        <a href="#" class="me-3 text-white-50"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="me-3 text-white-50"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="me-3 text-white-50"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="me-3 text-white-50"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6">
                    <h6 class="mb-3">Quick Links</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="index.php" class="text-white-50 text-decoration-none">Home</a></li>
                        <li class="mb-2"><a href="events.php" class="text-white-50 text-decoration-none">All Events</a></li>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <li class="mb-2"><a href="dashboard.php" class="text-white-50 text-decoration-none">Dashboard</a></li>
                            <li class="mb-2"><a href="profile.php" class="text-white-50 text-decoration-none">Profile</a></li>
                        <?php else: ?>
                            <li class="mb-2"><a href="login.php" class="text-white-50 text-decoration-none">Login</a></li>
                            <li class="mb-2"><a href="register.php" class="text-white-50 text-decoration-none">Register</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6">
                    <h6 class="mb-3">Events Type</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="events.php?type=workshop" class="text-white-50 text-decoration-none"><i class="fas fa-chalkboard-teacher me-2"></i>WorksHop</a></li>
                        <li class="mb-2"><a href="events.php?type=seminar" class="text-white-50 text-decoration-none"><i class="fas fa-users me-2"></i>Seminar</a></li>
                        <li class="mb-2"><a href="events.php?type=sports" class="text-white-50 text-decoration-none"><i class="fas fa-futbol me-2"></i>Sport Event</a></li>
                        <li class="mb-2"><a href="events.php?type=meeting" class="text-white-50 text-decoration-none"><i class="fas fa-handshake me-2"></i>Meeting</a></li>
                        <li class="mb-2"><a href="events.php?type=conference" class="text-white-50 text-decoration-none"><i class="fas fa-microphone-alt me-2"></i>Conference</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6">
                    <h6 class="mb-3">Support & Help</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none"><i class="fas fa-question-circle me-2"></i>Help Center</a></li>
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none"><i class="fas fa-envelope me-2"></i>Contact Us</a></li>
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none"><i class="fas fa-shield-alt me-2"></i>Privacy Policy</a></li>
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none"><i class="fas fa-file-contract me-2"></i>Terms of Service</a></li>
                        <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none"><i class="fas fa-bug me-2"></i>Report Issue</a></li>
                    </ul>
                </div>
            </div>
            <hr class="my-4 opacity-25">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="mb-0 opacity-75">&copy; 2025 EventHub. Made with ❤️ for event enthusiasts.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <small class="opacity-75">
                        <i class="fas fa-code me-1"></i>Built with PHP & Bootstrap
                        <span class="ms-3"><i class="fas fa-heart text-danger me-1"></i>Version 1.0</span>
                    </small>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar toggle functionality
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const sidebarToggle = document.getElementById('sidebarToggle');

        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('show');
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(event.target) && !sidebarToggle.contains(event.target)) {
                    sidebar.classList.remove('show');
                }
            }
        });

        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                sidebar.classList.remove('show');
            }
        });

        // Password toggle functionality
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const button = field.nextElementSibling.querySelector('i');
            
            if (field.type === 'password') {
                field.type = 'text';
                button.classList.remove('fa-eye');
                button.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                button.classList.remove('fa-eye-slash');
                button.classList.add('fa-eye');
            }
        }

        // Add animations and effects
        document.addEventListener('DOMContentLoaded', function() {
            // Add fade-in animation to cards
            const cards = document.querySelectorAll('.card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.classList.add('fade-in');
                }, index * 200);
            });

            // Add ripple effect to sidebar links
            const sidebarLinks = document.querySelectorAll('.sidebar-nav .nav-link');
            sidebarLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    let ripple = document.createElement('span');
                    ripple.classList.add('ripple');
                    this.appendChild(ripple);

                    let x = e.clientX - e.target.offsetLeft;
                    let y = e.clientY - e.target.offsetTop;

                    ripple.style.left = `${x}px`;
                    ripple.style.top = `${y}px`;

                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                });
            });
        });

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const currentPassword = document.getElementById('current_password').value;
            
            if (newPassword && !currentPassword) {
                e.preventDefault();
                alert('Current password is required to change password.');
                return;
            }
            
            if (newPassword && newPassword !== confirmPassword) {
                e.preventDefault();
                alert('New passwords do not match.');
                return;
            }
            
            if (newPassword && newPassword.length < 6) {
                e.preventDefault();
                alert('New password must be at least 6 characters long.');
                return;
            }

            // Add loading state to submit button
            const submitBtn = e.target.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Updating...';
                submitBtn.disabled = true;
            }
        });
    </script>
</body>
</html>
