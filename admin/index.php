<?php
require_once '../classes/Database.php';
require_once '../classes/Admin.php';
require_once '../controllers/UserController.php';
require_once '../controllers/EventController.php';

// Check admin authentication
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$db = new Database();
$userController = new UserController();
$eventController = new EventController();

// Get statistics
$totalUsersResult = $userController->getAllUsers();
$totalUsers = $totalUsersResult['success'] ? count($totalUsersResult['users']) : 0;

$totalEventsResult = $eventController->getAllEvents();
$totalEvents = $totalEventsResult['success'] ? count($totalEventsResult['events']) : 0;

// Get active users count
$query = "SELECT COUNT(*) as count FROM users WHERE is_active = 1";
$stmt = $db->query($query);
$activeUsers = $stmt->fetch()['count'];

// Get upcoming events count
$query = "SELECT COUNT(*) as count FROM events WHERE event_date >= CURDATE() AND status = 'active'";
$stmt = $db->query($query);
$upcomingEvents = $stmt->fetch()['count'];

// Get total registrations count
$query = "SELECT COUNT(*) as count FROM event_registrations WHERE status = 'confirmed'";
$stmt = $db->query($query);
$totalRegistrations = $stmt->fetch()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Event Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #06d6a0 0%, #118ab2 100%);
            --success-gradient: linear-gradient(135deg, #06ffa5 0%, #38ef7d 100%);
            --warning-gradient: linear-gradient(135deg, #4cc9f0 0%, #7209b7 100%);
            --info-gradient: linear-gradient(135deg, #74b9ff 0%, #0984e3 100%);
            --dark-gradient: linear-gradient(135deg, #023047 0%, #219ebc 100%);
            --glass-bg: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.2);
            --cool-light: linear-gradient(135deg, #a8dadc 0%, #457b9d 50%, #1d3557 100%);
            --neon-glow: 0 0 20px rgba(6, 214, 160, 0.4);
        }

        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background: linear-gradient(rgba(6, 214, 160, 0.7), rgba(17, 138, 178, 0.7)), 
                        url('https://images.unsplash.com/photo-1557804506-669a67965ba0?ixlib=rb-4.0.3&auto=format&fit=crop&w=2074&q=80') center/cover no-repeat fixed;
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 25px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }

        .glass-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.7s ease;
        }

        .glass-card:hover::before {
            left: 100%;
        }

        .glass-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(6, 214, 160, 0.2);
            border-color: rgba(17, 138, 178, 0.4);
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 25px;
            padding: 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
            transition: all 0.4s ease;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: var(--cool-light);
            transition: height 0.4s ease;
            border-radius: 25px 25px 0 0;
        }

        .stat-card:hover::before {
            height: 100%;
            opacity: 0.05;
            border-radius: 25px;
        }

        .stat-card:hover {
            transform: translateY(-15px) scale(1.03);
            box-shadow: 0 25px 60px rgba(6, 214, 160, 0.2);
            border-color: rgba(17, 138, 178, 0.4);
        }

        .stat-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2rem;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .stat-icon::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.3), transparent);
            transform: rotate(-45deg);
            transition: all 0.6s ease;
            opacity: 0;
        }

        .stat-card:hover .stat-icon::before {
            animation: shine 0.6s ease;
        }

        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(-45deg); opacity: 0; }
            50% { opacity: 1; }
            100% { transform: translateX(100%) translateY(100%) rotate(-45deg); opacity: 0; }
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .quick-action-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 25px;
            text-align: center;
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            height: 100%;
        }

        .quick-action-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
            text-decoration: none;
            color: inherit;
        }

        .action-icon {
            width: 70px;
            height: 70px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 1.8rem;
            color: white;
            position: relative;
        }

        .welcome-header {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.2), rgba(255, 255, 255, 0.1));
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 30px;
            padding: 50px;
            margin-bottom: 40px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            position: relative;
            overflow: hidden;
        }

        .welcome-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: conic-gradient(from 0deg, transparent, rgba(6, 214, 160, 0.1), transparent);
            animation: rotate 20s linear infinite;
        }

        .welcome-header h1 {
            position: relative;
            z-index: 2;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .welcome-header p {
            position: relative;
            z-index: 2;
        }

        .welcome-header .badge {
            position: relative;
            z-index: 2;
            background: var(--cool-light) !important;
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: var(--neon-glow);
        }

        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .activity-feed {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 25px;
            max-height: 400px;
            overflow-y: auto;
        }

        .activity-item {
            padding: 15px;
            border-left: 4px solid transparent;
            margin-bottom: 15px;
            border-radius: 10px;
            background: rgba(102, 126, 234, 0.05);
            transition: all 0.3s ease;
        }

        .activity-item:hover {
            transform: translateX(10px);
            background: rgba(102, 126, 234, 0.1);
        }

        .floating-action {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--primary-gradient);
            border: none;
            color: white;
            font-size: 1.5rem;
            box-shadow: 0 10px 30px rgba(6, 214, 160, 0.4);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .floating-action:hover {
            transform: scale(1.1);
            box-shadow: 0 15px 40px rgba(6, 214, 160, 0.6);
        }

        .gradient-text {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 600;
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .navbar {
            background: rgba(255, 255, 255, 0.1) !important;
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .progress-ring {
            width: 120px;
            height: 120px;
            margin: 0 auto 20px;
        }

        .progress-ring circle {
            fill: transparent;
            stroke-width: 8;
            r: 40;
            cx: 60;
            cy: 60;
            stroke-dasharray: 251.2;
            stroke-dashoffset: 251.2;
            animation: progress 2s ease-in-out forwards;
        }

        @keyframes progress {
            to {
                stroke-dashoffset: 125.6;
            }
        }

        .scrollbar::-webkit-scrollbar {
            width: 6px;
        }

        .scrollbar::-webkit-scrollbar-track {
            background: rgba(0,0,0,0.1);
            border-radius: 10px;
        }

        .scrollbar::-webkit-scrollbar-thumb {
            background: var(--primary-gradient);
            border-radius: 10px;
        }

        /* Enhanced Cool Color Effects */
        .cool-glow {
            box-shadow: 0 0 30px rgba(6, 214, 160, 0.3);
        }

        .cool-border {
            border: 2px solid rgba(6, 214, 160, 0.5);
        }

        .cool-text {
            color: #06d6a0;
            text-shadow: 0 0 10px rgba(6, 214, 160, 0.3);
        }
    </style>
</head>
<body>
    <!-- Include Sidebar Navigation -->
    <?php include 'components/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="main-content">
        <div class="container-fluid p-4">
        <!-- Welcome Header -->
                <!-- Modern Welcome Header -->
        <div class="hero-section text-center text-white mb-5 py-5" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%); border-radius: 25px; position: relative; overflow: hidden;">
            <div class="position-absolute w-100 h-100" style="background: url('data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 1000 300%22%3E%3Ccircle cx=%22100%22 cy=%22100%22 r=%223%22 fill=%22rgba(255,255,255,0.1)%22/%3E%3Ccircle cx=%22300%22 cy=%22150%22 r=%222%22 fill=%22rgba(255,255,255,0.1)%22/%3E%3Ccircle cx=%22500%22 cy=%2280%22 r=%223%22 fill=%22rgba(255,255,255,0.1)%22/%3E%3Ccircle cx=%22700%22 cy=%22120%22 r=%222%22 fill=%22rgba(255,255,255,0.1)%22/%3E%3Ccircle cx=%22900%22 cy=%2290%22 r=%223%22 fill=%22rgba(255,255,255,0.1)%22/%3E%3C/svg%3E') repeat;"></div>
            <div class="position-relative">
                <div class="d-flex justify-content-center mb-4">
                    <div class="admin-avatar" style="width: 80px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(10px); border: 3px solid rgba(255,255,255,0.3);">
                        <i class="fas fa-user-shield fa-2x"></i>
                    </div>
                </div>
                <h1 class="display-4 fw-bold mb-3">
                    Welcome back, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?>! 👋
                </h1>
                <p class="fs-5 mb-4 text-white-75">
                    Ready to manage your events and users with style?
                </p>
                <div class="d-flex gap-3 justify-content-center">
                    <span class="badge bg-white text-primary px-4 py-2 fs-6" style="border-radius: 15px;">
                        <i class="fas fa-rocket me-2"></i>Admin Dashboard
                    </span>
                    <span class="badge bg-white text-success px-4 py-2 fs-6" style="border-radius: 15px;">
                        <i class="fas fa-clock me-2"></i><?php echo date('M d, Y'); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-3 mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="stat-card" style="padding: 20px;">
                    <div class="stat-icon" style="background: var(--primary-gradient); width: 60px; height: 60px; font-size: 1.5rem;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number" style="font-size: 2rem;"><?php echo $totalUsers; ?></div>
                    <h6 class="mb-2">Total Users</h6>
                    <p class="text-muted mb-2 small">
                        <i class="fas fa-check-circle text-success me-1"></i>
                        <?php echo $activeUsers; ?> Active
                    </p>
                    <a href="users.php" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-arrow-right me-1"></i>Manage
                    </a>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card" style="padding: 20px;">
                    <div class="stat-icon" style="background: var(--success-gradient); width: 60px; height: 60px; font-size: 1.5rem;">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-number" style="font-size: 2rem;"><?php echo $totalEvents; ?></div>
                    <h6 class="mb-2">Total Events</h6>
                    <p class="text-muted mb-2 small">
                        <i class="fas fa-arrow-up text-info me-1"></i>
                        <?php echo $upcomingEvents; ?> Upcoming
                    </p>
                    <a href="events.php" class="btn btn-outline-success btn-sm">
                        <i class="fas fa-arrow-right me-1"></i>Manage
                    </a>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card" style="padding: 20px;">
                    <div class="stat-icon" style="background: var(--info-gradient); width: 60px; height: 60px; font-size: 1.5rem;">
                        <i class="fas fa-ticket-alt"></i>
                    </div>
                    <div class="stat-number" style="font-size: 2rem;"><?php echo $totalRegistrations; ?></div>
                    <h6 class="mb-2">Registrations</h6>
                    <p class="text-muted mb-2 small">
                        <i class="fas fa-chart-line text-success me-1"></i>
                        Total Confirmed
                    </p>
                    <a href="#" class="btn btn-outline-info btn-sm">
                        <i class="fas fa-eye me-1"></i>View
                    </a>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card" style="padding: 20px;">
                    <div class="stat-icon" style="background: var(--warning-gradient); width: 60px; height: 60px; font-size: 1.5rem;">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <div class="stat-number" style="font-size: 2rem;">98%</div>
                    <h6 class="mb-2">System Health</h6>
                    <p class="text-muted mb-2 small">
                        <i class="fas fa-server text-success me-1"></i>
                        All Systems Online
                    </p>
                    <a href="#" class="btn btn-outline-warning btn-sm">
                        <i class="fas fa-cog me-1"></i>Monitor
                    </a>
                </div>
            </div>
        </div>

        <!-- System Overview Section -->
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="glass-card p-4 text-center text-white">
                    <h5 class="mb-4">
                        <i class="fas fa-chart-line me-2"></i>Performance Metrics
                    </h5>
                    
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.15);">
                                <i class="fas fa-tachometer-alt text-warning mb-2 fs-4"></i>
                                <h6 class="mb-1">Response Time</h6>
                                <span class="badge bg-success fs-6">Fast</span>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.15);">
                                <i class="fas fa-users-cog text-info mb-2 fs-4"></i>
                                <h6 class="mb-1">User Satisfaction</h6>
                                <span class="badge bg-info fs-6">98%</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.15);">
                                <i class="fas fa-rocket text-success mb-2 fs-4"></i>
                                <h6 class="mb-1">Uptime</h6>
                                <span class="badge bg-success fs-6">99.9%</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.15);">
                                <i class="fas fa-heart text-danger mb-2 fs-4"></i>
                                <h6 class="mb-1">Health Score</h6>
                                <span class="badge bg-danger fs-6">Excellent</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="glass-card p-4 text-center text-white">
                    <h5 class="mb-4">
                        <i class="fas fa-cogs me-2"></i>System Status
                    </h5>
                    
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.15);">
                                <i class="fas fa-server text-success mb-2 fs-4"></i>
                                <h6 class="mb-1">Server</h6>
                                <span class="badge bg-success fs-6">Online</span>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.15);">
                                <i class="fas fa-database text-success mb-2 fs-4"></i>
                                <h6 class="mb-1">Database</h6>
                                <span class="badge bg-success fs-6">Connected</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.15);">
                                <i class="fas fa-shield-alt text-info mb-2 fs-4"></i>
                                <h6 class="mb-1">Security</h6>
                                <span class="badge bg-info fs-6">Active</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.15);">
                                <i class="fas fa-chart-line text-warning mb-2 fs-4"></i>
                                <h6 class="mb-1">Analytics</h6>
                                <span class="badge bg-warning fs-6">Running</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Creative Quick Access Panel -->
        <div class="row g-4 mt-3">
            <div class="col-12">
                <div class="glass-card p-4 text-white">
                    <h5 class="mb-4 text-center">
                        <i class="fas fa-bolt me-2"></i>Quick Command Center
                    </h5>
                    
                    <div class="row g-3">
                        <div class="col-lg-3 col-md-6">
                            <a href="add-event.php" class="quick-action-card d-block text-decoration-none">
                                <div class="action-icon" style="background: var(--success-gradient);">
                                    <i class="fas fa-calendar-plus"></i>
                                </div>
                                <h6 class="fw-bold">Create Event</h6>
                                <small class="text-muted">Add new events quickly</small>
                            </a>
                        </div>
                        
                        <div class="col-lg-3 col-md-6">
                            <a href="add-user.php" class="quick-action-card d-block text-decoration-none">
                                <div class="action-icon" style="background: var(--primary-gradient);">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                                <h6 class="fw-bold">Add User</h6>
                                <small class="text-muted">Register new users</small>
                            </a>
                        </div>
                        
                        <div class="col-lg-3 col-md-6">
                            <a href="events.php" class="quick-action-card d-block text-decoration-none">
                                <div class="action-icon" style="background: var(--info-gradient);">
                                    <i class="fas fa-list-alt"></i>
                                </div>
                                <h6 class="fw-bold">View Events</h6>
                                <small class="text-muted">Manage all events</small>
                            </a>
                        </div>
                        
                        <div class="col-lg-3 col-md-6">
                            <a href="users.php" class="quick-action-card d-block text-decoration-none">
                                <div class="action-icon" style="background: var(--warning-gradient);">
                                    <i class="fas fa-users-cog"></i>
                                </div>
                                <h6 class="fw-bold">Manage Users</h6>
                                <small class="text-muted">User administration</small>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div> <!-- End main-content -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhanced Animation System
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Initialize animations
        document.querySelectorAll('.stat-card, .glass-card, .quick-action-card').forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            card.style.transition = `all 0.6s ease ${index * 0.1}s`;
            observer.observe(card);
        });

        // Page load animation
        window.addEventListener('load', () => {
            document.body.style.opacity = '1';
            document.body.style.transform = 'translateY(0)';
            
            // Add pulse animation to badges
            document.querySelectorAll('.badge').forEach(badge => {
                badge.classList.add('pulse');
            });
        });

        // Initialize page with fade-in effect
        document.body.style.opacity = '0';
        document.body.style.transform = 'translateY(20px)';
        document.body.style.transition = 'all 0.8s ease';

        // Real-time clock update
        function updateClock() {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            };
            
            const clockElement = document.querySelector('.badge');
            if (clockElement) {
                clockElement.innerHTML = `<i class="fas fa-clock me-2"></i>${now.toLocaleDateString('en-US', options)}`;
            }
        }

        // Update clock every minute
        setInterval(updateClock, 60000);

        // Creative hover effects
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px) scale(1.02)';
                this.querySelector('.stat-icon').style.transform = 'rotate(5deg)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
                this.querySelector('.stat-icon').style.transform = 'rotate(0deg)';
            });
        });

        // Add sparkle effect to glass cards
        document.querySelectorAll('.glass-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                const sparkle = document.createElement('div');
                sparkle.style.cssText = `
                    position: absolute;
                    width: 4px;
                    height: 4px;
                    background: white;
                    border-radius: 50%;
                    pointer-events: none;
                    animation: sparkle 1s ease-out forwards;
                `;
                
                const rect = this.getBoundingClientRect();
                sparkle.style.left = Math.random() * rect.width + 'px';
                sparkle.style.top = Math.random() * rect.height + 'px';
                
                this.style.position = 'relative';
                this.appendChild(sparkle);
                
                setTimeout(() => sparkle.remove(), 1000);
            });
        });

        // Add sparkle animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes sparkle {
                0% { opacity: 0; transform: scale(0); }
                50% { opacity: 1; transform: scale(1); }
                100% { opacity: 0; transform: scale(0); }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>
