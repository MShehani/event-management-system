<?php
session_start();
require_once 'controllers/UserController.php';
require_once 'controllers/EventController.php';
require_once 'classes/EventRegistration.php';
require_once 'classes/Database.php';

$userController = new UserController();
$eventController = new EventController();

// Redirect if not logged in
if (!$userController->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$userId = $userController->getCurrentUserId();
$db = new Database();

// Get user's events
$userEventsResult = $eventController->getUserEvents($userId);
$userEvents = $userEventsResult['success'] ? $userEventsResult['events'] : [];

// Get user's registrations
$userRegistrations = EventRegistration::getByUser($userId, $db);

// Get customer registrations for user's events with revenue data
$customerRegistrations = [];
$totalRevenue = 0;
$totalCustomers = 0;

foreach ($userEvents as $event) {
    $eventRegistrations = EventRegistration::getByEvent($event['id'], $db, 'confirmed');
    foreach ($eventRegistrations as $registration) {
        $customerRegistrations[] = [
            'event_title' => $event['title'],
            'event_id' => $event['id'],
            'customer_name' => $registration->userFirstName . ' ' . $registration->userLastName,
            'customer_email' => $registration->userEmail,
            'registration_date' => $registration->getRegistrationDate(),
            'payment_status' => $registration->getPaymentStatus(),
            'ticket_price' => $event['ticket_price'],
            'event_date' => $event['event_date'],
            'event_time' => $event['event_time']
        ];
        
        if ($registration->getPaymentStatus() === 'paid') {
            $totalRevenue += $event['ticket_price'];
        }
    }
    $totalCustomers += count($eventRegistrations);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Event Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background: 
                linear-gradient(135deg, rgba(30, 60, 114, 0.9) 0%, rgba(42, 82, 152, 0.8) 50%, rgba(74, 144, 226, 0.7) 100%),
                url('https://images.unsplash.com/photo-1557804506-669a67965ba0?ixlib=rb-4.0.3&auto=format&fit=crop&w=2000&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }

        /* Animated Background Elements */
        .bg-animations {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }

        .floating-shape {
            position: absolute;
            opacity: 0.1;
            animation: float 20s infinite linear;
        }

        .floating-shape:nth-child(1) {
            top: 20%;
            left: 10%;
            width: 80px;
            height: 80px;
            background: linear-gradient(45deg, #667eea, #764ba2);
            border-radius: 50%;
            animation-delay: 0s;
        }

        .floating-shape:nth-child(2) {
            top: 70%;
            left: 80%;
            width: 60px;
            height: 60px;
            background: linear-gradient(45deg, #f093fb, #f5576c);
            clip-path: polygon(50% 0%, 0% 100%, 100% 100%);
            animation-delay: -5s;
        }

        .floating-shape:nth-child(3) {
            top: 40%;
            left: 85%;
            width: 100px;
            height: 100px;
            background: linear-gradient(45deg, #4facfe, #00f2fe);
            border-radius: 20px;
            animation-delay: -10s;
        }

        .floating-shape:nth-child(4) {
            top: 80%;
            left: 20%;
            width: 70px;
            height: 70px;
            background: linear-gradient(45deg, #43e97b, #38f9d7);
            border-radius: 50%;
            animation-delay: -15s;
        }

        .floating-shape:nth-child(5) {
            top: 10%;
            left: 70%;
            width: 90px;
            height: 90px;
            background: linear-gradient(45deg, #fa709a, #fee140);
            clip-path: polygon(25% 0%, 100% 0%, 75% 100%, 0% 100%);
            animation-delay: -8s;
        }

        @keyframes float {
            0% {
                transform: translateY(0px) rotate(0deg);
            }
            33% {
                transform: translateY(-30px) rotate(120deg);
            }
            66% {
                transform: translateY(30px) rotate(240deg);
            }
            100% {
                transform: translateY(0px) rotate(360deg);
            }
        }
        
        /* Modern Glassmorphism Sidebar */
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, rgba(30, 60, 114, 0.95) 0%, rgba(42, 82, 152, 0.95) 100%);
            backdrop-filter: blur(20px);
            box-shadow: 4px 0 30px rgba(0, 0, 0, 0.2);
            position: fixed;
            top: 0;
            left: 0;
            width: 280px;
            z-index: 1000;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-brand {
            padding: 2rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .sidebar-brand::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transform: rotate(45deg);
            animation: shine 3s infinite;
        }

        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            50% { transform: translateX(100%) translateY(100%) rotate(45deg); }
            100% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
        }
        
        .sidebar-brand h4 {
            color: white;
            margin: 0;
            font-weight: 700;
            font-size: 1.5rem;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
            position: relative;
            z-index: 2;
        }
        
        .sidebar-nav {
            padding: 1rem 0;
        }
        
        .sidebar-nav .nav-item {
            margin: 0.5rem 1rem;
        }
        
        .sidebar-nav .nav-link {
            color: white !important;
            padding: 1rem 1.5rem;
            border-radius: 15px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border-left: 3px solid transparent;
            position: relative;
            overflow: hidden;
            font-weight: 500;
            text-decoration: none;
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
            color: white !important;
            background: rgba(255, 255, 255, 0.2);
            border-left-color: #4facfe;
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .sidebar-nav .nav-link i {
            width: 20px;
            margin-right: 1rem;
            font-size: 1.1rem;
            color: white !important;
        }
        
        /* Modern Main Content */
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        /* Creative Top Bar */
        .top-bar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 2rem 2.5rem;
            margin: -2rem -2rem 2rem -2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .top-bar::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2, #4facfe, #00f2fe);
            background-size: 400% 400%;
            animation: gradient 3s ease infinite;
        }

        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        /* Enhanced Dashboard Cards */
        .stat-icon {
            width: 4rem;
            height: 4rem;
            font-size: 1.5rem;
            border-radius: 16px;
            position: relative;
            overflow: hidden;
        }

        .stat-icon::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            background: linear-gradient(45deg, #ff6b6b, #4ecdc4, #45b7d1, #96ceb4, #ffeaa7);
            border-radius: 16px;
            z-index: -1;
            animation: rotate 3s linear infinite;
        }

        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .dashboard-card {
            border-radius: 20px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
        }

        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .dashboard-card:hover::before {
            opacity: 1;
        }
        
        .dashboard-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }

        /* Creative Card Backgrounds */
        .dashboard-card:nth-child(1) { background: linear-gradient(135deg, rgba(255, 255, 255, 0.9), rgba(240, 248, 255, 0.9)); }
        .dashboard-card:nth-child(2) { background: linear-gradient(135deg, rgba(255, 255, 255, 0.9), rgba(240, 255, 240, 0.9)); }
        .dashboard-card:nth-child(3) { background: linear-gradient(135deg, rgba(255, 255, 255, 0.9), rgba(255, 250, 240, 0.9)); }
        .dashboard-card:nth-child(4) { background: linear-gradient(135deg, rgba(255, 255, 255, 0.9), rgba(255, 240, 245, 0.9)); }
        
        /* Enhanced Tables */
        .table {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            overflow: hidden;
        }

        .table th {
            font-weight: 600;
            border-bottom: 2px solid #e9ecef;
            color: #2c3e50;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
        }
        
        .table td {
            vertical-align: middle;
            border-color: rgba(0, 0, 0, 0.05);
            padding: 1rem 0.75rem;
        }
        
        .table-hover tbody tr:hover {
            background: linear-gradient(135deg, rgba(79, 172, 254, 0.1), rgba(0, 242, 254, 0.05));
            transform: scale(1.01);
            transition: all 0.2s ease;
        }
        
        /* Enhanced Revenue Cards */
        .revenue-event-card {
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }

        .revenue-event-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(79, 172, 254, 0.1), transparent);
            transition: left 0.5s ease;
        }

        .revenue-event-card:hover::before {
            left: 100%;
        }
        
        .revenue-event-card:hover {
            border-color: #4facfe;
            box-shadow: 0 10px 30px rgba(79, 172, 254, 0.2);
            transform: translateY(-5px);
        }
        
        /* Enhanced Badges */
        .badge {
            font-size: 0.75rem;
            padding: 0.5em 0.8em;
            border-radius: 8px;
            font-weight: 600;
            position: relative;
            overflow: hidden;
        }

        .badge::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s ease;
        }

        .badge:hover::before {
            left: 100%;
        }

        /* Card Enhancements */
        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 45px rgba(0, 0, 0, 0.15);
        }

        .card-header {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.8), rgba(248, 250, 252, 0.8));
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            border-radius: 20px 20px 0 0 !important;
            padding: 1.5rem 2rem;
        }
        
        /* Mobile Responsiveness */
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
            
            .dashboard-card:hover {
                transform: none;
            }
            
            .top-bar {
                padding: 1.5rem 1rem;
                margin: -2rem -1rem 2rem -1rem;
            }
        }
        
        /* Sidebar toggle button for mobile */
        .sidebar-toggle {
            display: none;
            position: fixed;
            top: 1rem;
            left: 1rem;
            z-index: 1001;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            border-radius: 12px;
            padding: 0.75rem;
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            transition: all 0.3s ease;
        }

        .sidebar-toggle:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }
        
        @media (max-width: 768px) {
            .sidebar-toggle {
                display: block;
            }
        }

        /* Enhanced Button Styles */
        .btn {
            border-radius: 12px;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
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
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }

        .btn-outline-primary {
            border: 2px solid #667eea;
            color: #667eea;
            background: rgba(255, 255, 255, 0.9);
        }

        .btn-outline-primary:hover {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-color: #667eea;
            color: white;
            transform: translateY(-2px);
        }

        /* Animated Entrance */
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

        /* Pulse Animation for Stats */
        .stat-number {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        /* Ripple Effect */
        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.6);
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

        /* Enhanced Timeline */
        .timeline-item {
            position: relative;
            transition: all 0.3s ease;
        }

        .timeline-item:hover {
            transform: translateX(10px);
        }

        /* Gradient Text */
        .gradient-text {
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Footer Styles */
        .footer {
            background: rgba(0, 0, 0, 0.2);
            color: white;
            padding: 40px 0 20px;
            backdrop-filter: blur(10px);
            margin-top: 50px;
        }

        .footer h5, .footer h6 {
            color: white;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .footer .social-links a {
            display: inline-block;
            width: 35px;
            height: 35px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            text-align: center;
            line-height: 35px;
            transition: all 0.3s ease;
        }

        .footer .social-links a:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white !important;
            transform: translateY(-2px);
        }

        .footer ul li a {
            transition: all 0.3s ease;
            padding: 2px 0;
            display: inline-block;
        }

        .footer ul li a:hover {
            color: white !important;
            padding-left: 5px;
        }

        .footer hr {
            border-color: rgba(255, 255, 255, 0.2);
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-animations">
        <div class="floating-shape"></div>
        <div class="floating-shape"></div>
        <div class="floating-shape"></div>
        <div class="floating-shape"></div>
        <div class="floating-shape"></div>
    </div>

    <!-- Mobile Sidebar Toggle -->
    <button class="sidebar-toggle btn" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar Navigation -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <h4><i class="fas fa-calendar-alt me-2"></i>EventHub</h4>
        </div>
        <nav class="sidebar-nav">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link active" href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="events.php">
                        <i class="fas fa-calendar-check"></i>All Events
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#my-events" onclick="showSection('my-events')">
                        <i class="fas fa-calendar-plus"></i>My Events
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="profile.php">
                        <i class="fas fa-user-cog"></i>Profile Settings
                    </a>
                </li>
                <?php if ($_SESSION['user_type'] === 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link" href="admin/index.php">
                        <i class="fas fa-shield-alt"></i>Admin Panel
                    </a>
                </li>
                <?php endif; ?>
                <li class="nav-item mt-3">
                    <a class="nav-link" href="index.php">
                        <i class="fas fa-home"></i>Back to Website
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="logout.php">
                        <i class="fas fa-sign-out-alt"></i>Logout
                    </a>
                </li>
            </ul>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="top-bar">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="mb-0">Welcome back, <?php echo $_SESSION['first_name'] ?? $_SESSION['username']; ?>!</h3>
                    <p class="text-muted mb-0">Here's what's happening with your events today.</p>
                </div>
                <div class="text-end">
                    <small class="text-muted">Last login: <?php echo date('M d, Y H:i'); ?></small>
                </div>
            </div>
        </div>

        <!-- Dashboard Overview Section -->
        <div id="dashboard-overview" class="dashboard-section">
            <!-- Creative Welcome Section -->
            <div class="row g-4 mb-4">
                <div class="col-lg-6">
                    <div class="card dashboard-card border-0 shadow-lg h-100 fade-in">
                        <div class="card-body p-4 d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="stat-icon bg-gradient text-white d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                                    <i class="fas fa-ticket-alt"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-4">
                                <div class="h2 mb-0 fw-bold text-success stat-number"><?php echo count($userRegistrations); ?></div>
                                <div class="text-muted fw-medium">My Event Registrations</div>
                                <div class="small text-primary">
                                    <i class="fas fa-arrow-up me-1"></i>Stay engaged with events!
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="card dashboard-card border-0 shadow-lg h-100 fade-in" style="animation-delay: 0.2s;">
                        <div class="card-body p-4 d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="stat-icon bg-gradient text-white d-flex align-items-center justify-content-center" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-4">
                                <?php 
                                $pendingPayments = 0;
                                foreach ($customerRegistrations as $reg) {
                                    if ($reg['payment_status'] === 'pending') $pendingPayments++;
                                }
                                ?>
                                <div class="h2 mb-0 fw-bold text-warning stat-number"><?php echo $pendingPayments; ?></div>
                                <div class="text-muted fw-medium">Pending Payments</div>
                                <div class="small text-info">
                                    <i class="fas fa-clock me-1"></i>Awaiting completion
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions and Recent Activity -->
            <div class="row g-4">
                <div class="col-lg-4">
                    <!-- Enhanced Quick Actions -->
                    <div class="card shadow-lg mb-4 fade-in" style="animation-delay: 0.4s;">
                        <div class="card-header border-0" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
                            <h5 class="mb-0 text-white">
                                <i class="fas fa-bolt me-2"></i>Quick Actions
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="d-grid gap-3">
                                <a href="events.php" class="btn btn-outline-primary position-relative overflow-hidden">
                                    <i class="fas fa-search me-2"></i>Browse Events
                                </a>
                                <a href="profile.php" class="btn btn-outline-secondary position-relative overflow-hidden">
                                    <i class="fas fa-user me-2"></i>Edit Profile
                                </a>
                                <?php if ($_SESSION['user_type'] === 'admin'): ?>
                                <a href="admin/index.php" class="btn btn-outline-dark position-relative overflow-hidden">
                                    <i class="fas fa-shield-alt me-2"></i>Admin Panel
                                </a>
                                <?php endif; ?>
                                <a href="register-event.php" class="btn btn-primary position-relative overflow-hidden">
                                    <i class="fas fa-plus me-2"></i>Register for Events
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-8">
                    <!-- Enhanced Recent Activity -->
                    <div class="card shadow-lg fade-in" style="animation-delay: 0.6s;">
                        <div class="card-header border-0" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                            <h5 class="mb-0 text-white">
                                <i class="fas fa-bell me-2"></i>Recent Activity
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="timeline">
                                <?php if (!empty($userEvents)): ?>
                                    <?php foreach (array_slice($userEvents, 0, 5) as $index => $event): ?>
                                        <div class="timeline-item mb-3 fade-in" style="animation-delay: <?php echo 0.8 + ($index * 0.1); ?>s;">
                                            <div class="d-flex align-items-center p-3 rounded-3" style="background: linear-gradient(135deg, rgba(79, 172, 254, 0.1), rgba(0, 242, 254, 0.05));">
                                                <div class="flex-shrink-0">
                                                    <div class="text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" 
                                                         style="width: 40px; height: 40px; background: linear-gradient(135deg, #4facfe, #00f2fe);">
                                                        <i class="fas fa-calendar-plus"></i>
                                                    </div>
                                                </div>
                                                <div class="flex-grow-1 ms-3">
                                                    <div class="fw-semibold text-primary">Event Created</div>
                                                    <div class="text-dark fw-medium"><?php echo htmlspecialchars($event['title']); ?></div>
                                                    <div class="small text-muted">
                                                        <i class="fas fa-calendar me-1"></i>
                                                        <?php echo date('M d, Y', strtotime($event['created_at'])); ?>
                                                    </div>
                                                </div>
                                                <div class="flex-shrink-0">
                                                    <span class="badge" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">New</span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <div class="mb-3">
                                            <i class="fas fa-clock fa-3x" style="color: #ddd;"></i>
                                        </div>
                                        <h6 class="text-muted">No recent activity</h6>
                                        <p class="small text-muted">Your recent activities will appear here</p>
                                        <a href="events.php" class="btn btn-primary btn-sm">
                                            <i class="fas fa-plus me-1"></i>Create Your First Event
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- My Events Section -->
        <div id="my-events" class="dashboard-section" style="display: none;">
            <div class="row g-4 mb-4">
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-calendar-plus me-2 text-primary"></i>My Created Events
                            </h5>
                            <span class="badge bg-primary"><?php echo count($userEvents); ?> events</span>
                        </div>
                        <div class="card-body p-0">
                            <?php if (!empty($userEvents)): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Event Title</th>
                                                <th>Date & Time</th>
                                                <th>Ticket Price</th>
                                                <th>Status</th>
                                                <th>Registrations</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($userEvents as $event): 
                                                $eventRegistrations = EventRegistration::getByEvent($event['id'], $db);
                                                $registrationCount = count($eventRegistrations);
                                            ?>
                                                <tr>
                                                    <td>
                                                        <div class="fw-semibold"><?php echo htmlspecialchars($event['title']); ?></div>
                                                        <div class="small text-muted"><?php echo htmlspecialchars($event['location']); ?></div>
                                                    </td>
                                                    <td>
                                                        <div><?php echo date('M d, Y', strtotime($event['event_date'])); ?></div>
                                                        <div class="small text-muted"><?php echo $event['event_time']; ?></div>
                                                    </td>
                                                    <td>
                                                        <span class="fw-bold text-success">$<?php echo number_format($event['ticket_price'], 2); ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $event['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                            <?php echo ucfirst($event['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-info"><?php echo $registrationCount; ?> registered</span>
                                                    </td>
                                                    <td>
                                                        <a href="event-details.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-eye"></i> View
                                                        </a>
                                                        <a href="edit-event.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                                            <i class="fas fa-edit"></i> Edit
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-calendar-plus fa-3x text-muted mb-3"></i>
                                    <h6 class="text-muted">No events created yet</h6>
                                    <p class="small text-muted">Create your first event to get started!</p>
                                    <a href="events.php" class="btn btn-primary">
                                        <i class="fas fa-plus me-2"></i>Create Event
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- My Registrations Section -->
        <div id="registrations" class="dashboard-section" style="display: none;">
            <div class="row g-4 mb-4">
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-ticket-alt me-2 text-success"></i>My Event Registrations
                            </h5>
                            <span class="badge bg-success"><?php echo count($userRegistrations); ?> registrations</span>
                        </div>
                        <div class="card-body p-0">
                            <?php if (!empty($userRegistrations)): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Event</th>
                                                <th>Registration Date</th>
                                                <th>Event Date</th>
                                                <th>Payment Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($userRegistrations as $registration): ?>
                                                <tr>
                                                    <td>
                                                        <div class="fw-semibold"><?php echo htmlspecialchars($registration->eventTitle); ?></div>
                                                        <div class="small text-muted"><?php echo htmlspecialchars($registration->eventLocation); ?></div>
                                                    </td>
                                                    <td>
                                                        <span class="small"><?php echo date('M d, Y', strtotime($registration->getRegistrationDate())); ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="small"><?php echo date('M d, Y', strtotime($registration->eventDate)); ?></span>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        $badgeClass = '';
                                                        switch($registration->getPaymentStatus()) {
                                                            case 'paid': $badgeClass = 'bg-success'; break;
                                                            case 'pending': $badgeClass = 'bg-warning'; break;
                                                            case 'failed': $badgeClass = 'bg-danger'; break;
                                                            default: $badgeClass = 'bg-secondary';
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $badgeClass; ?>"><?php echo ucfirst($registration->getPaymentStatus()); ?></span>
                                                    </td>
                                                    <td>
                                                        <a href="event-details.php?id=<?php echo $registration->eventId; ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-eye"></i> View Event
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-ticket-alt fa-3x text-muted mb-3"></i>
                                    <h6 class="text-muted">No registrations yet</h6>
                                    <p class="small text-muted">Browse events and register for ones you're interested in!</p>
                                    <a href="events.php" class="btn btn-primary">
                                        <i class="fas fa-search me-2"></i>Browse Events
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Customer Registrations Section -->
        <div id="customer-registrations" class="dashboard-section" style="display: none;">
            <div class="row g-4 mb-4">
                <div class="col-12">
                    <!-- Customer Registrations Table -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-users me-2 text-primary"></i>Customer Event Registrations
                            </h5>
                            <span class="badge bg-primary"><?php echo count($customerRegistrations); ?> customers</span>
                        </div>
                        <div class="card-body p-0">
                            <?php if (!empty($customerRegistrations)): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Customer</th>
                                                <th>Event</th>
                                                <th>Registration Date</th>
                                                <th>Ticket Price</th>
                                                <th>Payment Status</th>
                                                <th>Event Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($customerRegistrations as $registration): ?>
                                                <tr>
                                                    <td>
                                                        <div>
                                                            <div class="fw-semibold"><?php echo htmlspecialchars($registration['customer_name']); ?></div>
                                                            <div class="small text-muted"><?php echo htmlspecialchars($registration['customer_email']); ?></div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="fw-semibold"><?php echo htmlspecialchars($registration['event_title']); ?></div>
                                                    </td>
                                                    <td>
                                                        <span class="small"><?php echo date('M d, Y', strtotime($registration['registration_date'])); ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="fw-bold text-success">$<?php echo number_format($registration['ticket_price'], 2); ?></span>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        $badgeClass = '';
                                                        switch($registration['payment_status']) {
                                                            case 'paid': $badgeClass = 'bg-success'; break;
                                                            case 'pending': $badgeClass = 'bg-warning'; break;
                                                            case 'failed': $badgeClass = 'bg-danger'; break;
                                                            default: $badgeClass = 'bg-secondary';
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $badgeClass; ?>"><?php echo ucfirst($registration['payment_status']); ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="small"><?php echo date('M d, Y', strtotime($registration['event_date'])); ?></span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                    <h6 class="text-muted">No customer registrations yet</h6>
                                    <p class="small text-muted">Customer registrations will appear here when users register for your events.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Revenue Report Section -->
        <div id="revenue" class="dashboard-section" style="display: none;">
            <div class="row g-4 mb-4">
                <!-- Revenue Statistics -->
                <div class="col-lg-3 col-md-6">
                    <div class="card dashboard-card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="stat-icon bg-success text-white rounded-3 d-flex align-items-center justify-content-center">
                                        <i class="fas fa-dollar-sign"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <div class="h3 mb-0 fw-bold text-success">$<?php echo number_format($totalRevenue, 2); ?></div>
                                    <div class="text-muted small fw-medium">Total Revenue</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="card dashboard-card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="stat-icon bg-info text-white rounded-3 d-flex align-items-center justify-content-center">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <?php 
                                    $avgTicketPrice = count($userEvents) > 0 ? array_sum(array_column($userEvents, 'ticket_price')) / count($userEvents) : 0;
                                    ?>
                                    <div class="h3 mb-0 fw-bold text-info">$<?php echo number_format($avgTicketPrice, 2); ?></div>
                                    <div class="text-muted small fw-medium">Avg. Ticket Price</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="card dashboard-card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="stat-icon bg-warning text-white rounded-3 d-flex align-items-center justify-content-center">
                                        <i class="fas fa-credit-card"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <?php 
                                    $paidCustomers = 0;
                                    foreach ($customerRegistrations as $reg) {
                                        if ($reg['payment_status'] === 'paid') $paidCustomers++;
                                    }
                                    ?>
                                    <div class="h3 mb-0 fw-bold text-warning"><?php echo $paidCustomers; ?></div>
                                    <div class="text-muted small fw-medium">Paid Customers</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <div class="card dashboard-card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="stat-icon bg-danger text-white rounded-3 d-flex align-items-center justify-content-center">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <?php 
                                    $pendingPayments = 0;
                                    foreach ($customerRegistrations as $reg) {
                                        if ($reg['payment_status'] === 'pending') $pendingPayments++;
                                    }
                                    ?>
                                    <div class="h3 mb-0 fw-bold text-danger"><?php echo $pendingPayments; ?></div>
                                    <div class="text-muted small fw-medium">Pending Payments</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Revenue by Event Chart -->
            <div class="row g-4">
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-header bg-white border-0">
                            <h5 class="mb-0">
                                <i class="fas fa-chart-bar me-2 text-success"></i>Revenue by Event
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($userEvents)): ?>
                                <div class="row">
                                    <?php foreach ($userEvents as $event): 
                                        $eventRevenue = 0;
                                        $eventCustomers = 0;
                                        foreach ($customerRegistrations as $reg) {
                                            if ($reg['event_id'] == $event['id'] && $reg['payment_status'] === 'paid') {
                                                $eventRevenue += $reg['ticket_price'];
                                                $eventCustomers++;
                                            }
                                        }
                                    ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="revenue-event-card border rounded p-3">
                                                <h6 class="mb-2"><?php echo htmlspecialchars($event['title']); ?></h6>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <small class="text-muted">Revenue:</small>
                                                        <div class="fw-bold text-success">$<?php echo number_format($eventRevenue, 2); ?></div>
                                                    </div>
                                                    <div>
                                                        <small class="text-muted">Customers:</small>
                                                        <div class="fw-bold text-primary"><?php echo $eventCustomers; ?></div>
                                                    </div>
                                                    <div>
                                                        <small class="text-muted">Ticket Price:</small>
                                                        <div class="fw-bold">$<?php echo number_format($event['ticket_price'], 2); ?></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                                    <h6 class="text-muted">No events to show revenue for</h6>
                                    <p class="small text-muted">Create some events to see revenue analytics here.</p>
                                </div>
                            <?php endif; ?>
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
        // Enhanced Dashboard Interactions
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize entrance animations
            initializeAnimations();
            
            // Add hover effects to cards
            enhanceCardInteractions();
            
            // Initialize dashboard
            showSection('dashboard-overview');
        });

        // Initialize fade-in animations
        function initializeAnimations() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('fade-in');
                    }
                });
            });

            document.querySelectorAll('.card, .dashboard-card').forEach(el => {
                observer.observe(el);
            });
        }

        // Enhance card interactions
        function enhanceCardInteractions() {
            // Add ripple effect to buttons
            document.querySelectorAll('.btn').forEach(button => {
                button.addEventListener('click', function(e) {
                    const ripple = document.createElement('span');
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height);
                    const x = e.clientX - rect.left - size / 2;
                    const y = e.clientY - rect.top - size / 2;
                    
                    ripple.style.width = ripple.style.height = size + 'px';
                    ripple.style.left = x + 'px';
                    ripple.style.top = y + 'px';
                    ripple.classList.add('ripple');
                    
                    this.appendChild(ripple);
                    
                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                });
            });

            // Add pulse animation to stat numbers
            document.querySelectorAll('.stat-number').forEach(stat => {
                setInterval(() => {
                    stat.style.transform = 'scale(1.05)';
                    setTimeout(() => {
                        stat.style.transform = 'scale(1)';
                    }, 200);
                }, 3000);
            });

            // Enhanced card hover effects
            document.querySelectorAll('.dashboard-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px) scale(1.02)';
                    this.style.boxShadow = '0 20px 60px rgba(0, 0, 0, 0.15)';
                });

                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                    this.style.boxShadow = '0 8px 32px rgba(0, 0, 0, 0.1)';
                });
            });
        }
        
        // Function to show specific dashboard section with enhanced transitions
        function showSection(sectionId) {
            // Hide all sections with fade out
            const sections = document.querySelectorAll('.dashboard-section');
            sections.forEach(section => {
                section.style.opacity = '0';
                section.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    section.style.display = 'none';
                }, 300);
            });
            
            // Show selected section with fade in
            setTimeout(() => {
                const targetSection = document.getElementById(sectionId);
                if (targetSection) {
                    targetSection.style.display = 'block';
                    setTimeout(() => {
                        targetSection.style.opacity = '1';
                        targetSection.style.transform = 'translateY(0)';
                    }, 50);
                }
            }, 350);
            
            // Update active nav link with enhanced styling
            const navLinks = document.querySelectorAll('.sidebar-nav .nav-link');
            navLinks.forEach(link => {
                link.classList.remove('active');
                link.style.transform = 'translateX(0)';
            });
            
            // Set active link with slide effect
            const activeLink = document.querySelector(`[href="#${sectionId}"], [onclick="showSection('${sectionId}')"]`);
            if (activeLink) {
                activeLink.classList.add('active');
                activeLink.style.transform = 'translateX(5px)';
            }
        }
        
        // Enhanced sidebar toggle with animations
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const isVisible = sidebar.classList.contains('show');
            
            if (isVisible) {
                sidebar.style.transform = 'translateX(-100%)';
                sidebar.classList.remove('show');
            } else {
                sidebar.style.transform = 'translateX(0)';
                sidebar.classList.add('show');
            }
        }
        
        // Enhanced click outside to close sidebar
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const toggleButton = document.querySelector('.sidebar-toggle');
            
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && !toggleButton.contains(e.target)) {
                    sidebar.style.transform = 'translateX(-100%)';
                    sidebar.classList.remove('show');
                }
            }
        });

        // Add parallax effect to background
        window.addEventListener('scroll', function() {
            const scrolled = window.pageYOffset;
            const parallax = document.querySelector('.bg-animations');
            if (parallax) {
                parallax.style.transform = `translateY(${scrolled * 0.5}px)`;
            }
        });

        // Smooth transitions for section changes
        document.querySelectorAll('.dashboard-section').forEach(section => {
            section.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
        });

        // Add loading animation
        window.addEventListener('load', function() {
            document.body.style.opacity = '0';
            document.body.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                document.body.style.transition = 'all 0.6s ease';
                document.body.style.opacity = '1';
                document.body.style.transform = 'translateY(0)';
            }, 100);
        });
    </script>
</body>
</html>