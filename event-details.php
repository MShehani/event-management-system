<?php
session_start();
require_once 'controllers/EventController.php';
require_once 'includes/theme_helpers.php';
require_once 'classes/Database.php';

$eventController = new EventController();
$db = new Database();

// Get event ID from URL
$eventId = $_GET['id'] ?? null;

if (!$eventId) {
    header('Location: events.php');
    exit();
}

// Get event details
$result = $eventController->getEvent($eventId);
if (!$result['success']) {
    header('Location: events.php?error=Event not found');
    exit();
}

$event = $result['event'];

// Check if user is already registered
$isRegistered = false;
if (isset($_SESSION['user_id'])) {
    $checkQuery = "SELECT id FROM event_registrations WHERE user_id = ? AND event_id = ?";
    $stmt = $db->query($checkQuery, [$_SESSION['user_id'], $eventId]);
    $isRegistered = $stmt->fetch() ? true : false;
}

// Calculate event status
$eventDateTime = new DateTime($event['event_date'] . ' ' . $event['event_time']);
$now = new DateTime();
$isPastEvent = $eventDateTime < $now;
$isEventFull = $event['available_spots'] <= 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($event['title']); ?> - Event Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        
        /* Sidebar Styles */
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        
        .sidebar-brand {
            padding: 1.5rem 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        
        .sidebar-brand h4 {
            color: white;
            margin: 0;
            font-weight: 600;
        }
        
        .sidebar-nav {
            padding: 1rem 0;
        }
        
        .sidebar-nav .nav-item {
            margin-bottom: 0.5rem;
        }
        
        .sidebar-nav .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 0.75rem 1.5rem;
            border-radius: 0;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .sidebar-nav .nav-link:hover,
        .sidebar-nav .nav-link.active {
            color: white;
            background-color: rgba(255,255,255,0.1);
            border-left-color: white;
        }
        
        .sidebar-nav .nav-link i {
            width: 20px;
            margin-right: 0.5rem;
        }
        
        /* Main content area */
        .main-content {
            margin-left: 250px;
            min-height: 100vh;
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
        }
        
        /* Sidebar toggle button for mobile */
        .sidebar-toggle {
            display: none;
        }
        
        @media (max-width: 768px) {
            .sidebar-toggle {
                display: block;
                position: fixed;
                top: 1rem;
                left: 1rem;
                z-index: 1001;
                background: #667eea;
                border: none;
                border-radius: 5px;
                padding: 0.5rem;
                color: white;
            }
        }

        .event-hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 80px 0;
            position: relative;
            overflow: hidden;
        }

        .event-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="25" cy="75" r="1" fill="rgba(255,255,255,0.05)"/><circle cx="75" cy="25" r="1" fill="rgba(255,255,255,0.05)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.5;
        }

        .event-details-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            margin-top: -50px;
            position: relative;
            z-index: 10;
        }

        .event-image-banner {
            height: 300px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .event-meta {
            background: rgba(102, 126, 234, 0.1);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            font-size: 1.1rem;
        }

        .meta-item:last-child {
            margin-bottom: 0;
        }

        .meta-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            margin-right: 15px;
            font-size: 1.2rem;
        }

        .register-card {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            border-radius: 20px;
            padding: 30px;
            position: sticky;
            top: 20px;
        }

        .price-tag {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .register-btn {
            background: white;
            color: #11998e;
            border: none;
            border-radius: 50px;
            padding: 15px 30px;
            font-weight: 600;
            font-size: 1.1rem;
            width: 100%;
            transition: all 0.3s ease;
        }

        .register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            color: #11998e;
        }

        .register-btn:disabled {
            background: #e9ecef;
            color: #6c757d;
            cursor: not-allowed;
        }

        .spots-indicator {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            padding: 10px 15px;
            margin-bottom: 20px;
            text-align: center;
        }

        .category-badge {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border-radius: 50px;
            padding: 8px 20px;
            display: inline-block;
            margin-bottom: 15px;
            font-weight: 500;
        }

        .status-indicator {
            padding: 8px 15px;
            border-radius: 50px;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 15px;
        }

        .status-active {
            background: rgba(40, 167, 69, 0.2);
            color: #28a745;
        }

        .status-completed {
            background: rgba(108, 117, 125, 0.2);
            color: #6c757d;
        }

        .status-cancelled {
            background: rgba(220, 53, 69, 0.2);
            color: #dc3545;
        }

        .success-message {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            display: none;
        }

        .error-message {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            display: none;
        }

        .back-btn {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            border-radius: 50px;
            padding: 10px 20px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            color: white;
            text-decoration: none;
        }

        @media (max-width: 768px) {
            .event-hero {
                padding: 40px 0;
            }
            
            .register-card {
                position: static;
                margin-top: 30px;
            }
        }
    </style>
</head>
<body class="<?php echo getUserThemeClass(); ?>">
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
                    <a class="nav-link" href="index.php">
                        <i class="fas fa-home"></i>Home
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="events.php">
                        <i class="fas fa-calendar-check"></i>All Events
                    </a>
                </li>
                <?php if (isset($_SESSION['user_id'])): ?>
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>Dashboard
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
                    <a class="nav-link" href="logout.php">
                        <i class="fas fa-sign-out-alt"></i>Logout
                    </a>
                </li>
                <?php else: ?>
                <li class="nav-item mt-3">
                    <a class="nav-link" href="login.php">
                        <i class="fas fa-sign-in-alt"></i>Login
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="register.php">
                        <i class="fas fa-user-plus"></i>Register
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">

    <!-- Event Hero Section -->
    <section class="event-hero">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <a href="events.php" class="back-btn">
                        <i class="fas fa-arrow-left me-2"></i>Back to Events
                    </a>
                    <div class="mt-4">
                        <div class="category-badge">
                            <i class="fas fa-tag me-2"></i><?php echo ucfirst($event['category']); ?>
                        </div>
                        
                        <?php if ($isPastEvent): ?>
                            <div class="status-indicator status-completed">
                                <i class="fas fa-check-circle me-2"></i>Event Completed
                            </div>
                        <?php elseif ($event['status'] !== 'active'): ?>
                            <div class="status-indicator status-<?php echo $event['status']; ?>">
                                <i class="fas fa-info-circle me-2"></i><?php echo ucfirst($event['status']); ?>
                            </div>
                        <?php else: ?>
                            <div class="status-indicator status-active">
                                <i class="fas fa-play-circle me-2"></i>Active Event
                            </div>
                        <?php endif; ?>
                        
                        <h1 class="display-5 fw-bold mb-3"><?php echo htmlspecialchars($event['title']); ?></h1>
                        <p class="lead"><?php echo htmlspecialchars($event['description']); ?></p>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="text-center">
                        <div class="event-image-banner">
                            <i class="fas fa-calendar-alt fa-5x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Event Details Section -->
    <section class="py-5">
        <div class="container">
            <div id="messageArea"></div>
            
            <div class="row">
                <div class="col-lg-8">
                    <div class="event-details-card">
                        <div class="p-4">
                            <h3 class="mb-4">
                                <i class="fas fa-info-circle me-3" style="color: #667eea;"></i>Event Details
                            </h3>
                            
                            <div class="event-meta">
                                <div class="meta-item">
                                    <div class="meta-icon">
                                        <i class="fas fa-calendar"></i>
                                    </div>
                                    <div>
                                        <strong>Date</strong><br>
                                        <span class="text-muted"><?php echo date('l, F j, Y', strtotime($event['event_date'])); ?></span>
                                    </div>
                                </div>
                                
                                <div class="meta-item">
                                    <div class="meta-icon">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <div>
                                        <strong>Time</strong><br>
                                        <span class="text-muted"><?php echo date('g:i A', strtotime($event['event_time'])); ?></span>
                                    </div>
                                </div>
                                
                                <div class="meta-item">
                                    <div class="meta-icon">
                                        <i class="fas fa-map-marker-alt"></i>
                                    </div>
                                    <div>
                                        <strong>Location</strong><br>
                                        <span class="text-muted"><?php echo htmlspecialchars($event['location']); ?></span>
                                    </div>
                                </div>
                                
                                <div class="meta-item">
                                    <div class="meta-icon">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <div>
                                        <strong>Capacity</strong><br>
                                        <span class="text-muted"><?php echo $event['current_attendees']; ?> / <?php echo $event['max_attendees']; ?> attendees</span>
                                    </div>
                                </div>
                            </div>
                            
                            <h4 class="mb-3">
                                <i class="fas fa-align-left me-3" style="color: #667eea;"></i>About This Event
                            </h4>
                            <p class="lead"><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="register-card">
                        <div class="text-center mb-4">
                            <div class="price-tag">
                                <?php if ($event['ticket_price'] > 0): ?>
                                    $<?php echo number_format($event['ticket_price'], 2); ?>
                                <?php else: ?>
                                    FREE
                                <?php endif; ?>
                            </div>
                            <small>Per ticket</small>
                        </div>
                        
                        <div class="spots-indicator">
                            <strong><?php echo $event['available_spots']; ?> spots remaining</strong>
                        </div>
                        
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <?php if ($isRegistered): ?>
                                <div class="text-center">
                                    <i class="fas fa-check-circle fa-3x mb-3"></i>
                                    <h5>You're Registered!</h5>
                                    <p>We'll see you at the event.</p>
                                </div>
                            <?php elseif ($isPastEvent): ?>
                                <button class="register-btn" disabled>
                                    <i class="fas fa-clock me-2"></i>Event Has Ended
                                </button>
                            <?php elseif ($isEventFull): ?>
                                <button class="register-btn" disabled>
                                    <i class="fas fa-times me-2"></i>Event is Full
                                </button>
                            <?php elseif ($event['status'] !== 'active'): ?>
                                <button class="register-btn" disabled>
                                    <i class="fas fa-pause me-2"></i>Registration Closed
                                </button>
                            <?php else: ?>
                                <button class="register-btn" onclick="registerForEvent(<?php echo $event['id']; ?>)">
                                    <i class="fas fa-ticket-alt me-2"></i>Register Now
                                </button>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="register-btn text-center d-block">
                                <i class="fas fa-sign-in-alt me-2"></i>Login to Register
                            </a>
                        <?php endif; ?>
                        
                        <hr style="border-color: rgba(255,255,255,0.3);">
                        
                        <div class="text-center">
                            <small>
                                <i class="fas fa-shield-alt me-2"></i>
                                Secure registration powered by EventHub
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-lg-6">
                    <h5><i class="fas fa-calendar-alt me-2"></i>Event Management System</h5>
                    <p class="text-muted">Making event management simple and efficient.</p>
                </div>
                <div class="col-lg-6 text-lg-end">
                    <p class="text-muted">&copy; 2025 Event Management System. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Function to toggle sidebar on mobile
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('show');
        }
        
        // Close sidebar on mobile when clicking outside
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const toggleButton = document.querySelector('.sidebar-toggle');
            
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && !toggleButton.contains(e.target)) {
                    sidebar.classList.remove('show');
                }
            }
        });
        
        function registerForEvent(eventId) {
            const btn = document.querySelector('.register-btn');
            const originalText = btn.innerHTML;
            
            // Show loading state
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
            btn.disabled = true;
            
            // Send registration request
            fetch('register-event.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `event_id=${eventId}&action=register`
            })
            .then(response => response.json())
            .then(data => {
                const messageArea = document.getElementById('messageArea');
                
                if (data.success) {
                    messageArea.innerHTML = `
                        <div class="success-message" style="display: block;">
                            <i class="fas fa-check-circle me-2"></i>
                            Registration successful! You're now registered for this event.
                        </div>
                    `;
                    
                    // Update button to show registered state
                    btn.outerHTML = `
                        <div class="text-center">
                            <i class="fas fa-check-circle fa-3x mb-3"></i>
                            <h5>You're Registered!</h5>
                            <p>We'll see you at the event.</p>
                        </div>
                    `;
                    
                    // Scroll to message
                    messageArea.scrollIntoView({ behavior: 'smooth' });
                } else {
                    messageArea.innerHTML = `
                        <div class="error-message" style="display: block;">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            ${data.message || 'Registration failed. Please try again.'}
                        </div>
                    `;
                    
                    // Reset button
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                    
                    // Scroll to message
                    messageArea.scrollIntoView({ behavior: 'smooth' });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                const messageArea = document.getElementById('messageArea');
                messageArea.innerHTML = `
                    <div class="error-message" style="display: block;">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        An error occurred. Please try again.
                    </div>
                `;
                
                // Reset button
                btn.innerHTML = originalText;
                btn.disabled = false;
                
                // Scroll to message
                messageArea.scrollIntoView({ behavior: 'smooth' });
            });
        }

        // Auto-hide messages after 5 seconds
        setTimeout(() => {
            const messages = document.querySelectorAll('.success-message, .error-message');
            messages.forEach(msg => {
                if (msg.style.display === 'block') {
                    msg.style.opacity = '0';
                    setTimeout(() => msg.style.display = 'none', 300);
                }
            });
        }, 5000);
    </script>
</body>
</html>
