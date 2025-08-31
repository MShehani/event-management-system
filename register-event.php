<?php
session_start();
require_once 'classes/Database.php';
require_once 'classes/EventRegistration.php';
require_once 'controllers/EventController.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Please login to register for events']);
        exit();
    } else {
        header('Location: login.php?redirect=register-event&event_id=' . ($_GET['event_id'] ?? ''));
        exit();
    }
}

$db = new Database();
$eventRegistration = new EventRegistration($db);
$eventController = new EventController();

// Handle AJAX registration request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    header('Content-Type: application/json');
    
    $eventId = $_POST['event_id'] ?? null;
    $userId = $_SESSION['user_id'];
    
    if (!$eventId) {
        echo json_encode(['success' => false, 'message' => 'Event ID is required']);
        exit();
    }
    
    // Check if event exists and is available
    $eventResult = $eventController->getEvent($eventId);
    if (!$eventResult['success']) {
        echo json_encode(['success' => false, 'message' => 'Event not found']);
        exit();
    }
    
    $event = $eventResult['event'];
    
    // Check if event is still active and has spots
    if ($event['status'] !== 'active') {
        echo json_encode(['success' => false, 'message' => 'Event registration is closed']);
        exit();
    }
    
    if ($event['available_spots'] <= 0) {
        echo json_encode(['success' => false, 'message' => 'Event is full']);
        exit();
    }
    
    // Check if user is already registered
    $checkQuery = "SELECT id FROM event_registrations WHERE user_id = ? AND event_id = ?";
    $stmt = $db->query($checkQuery, [$userId, $eventId]);
    $existingRegistration = $stmt->fetch();
    
    if ($existingRegistration) {
        echo json_encode(['success' => false, 'message' => 'You are already registered for this event']);
        exit();
    }
    
    // Register the user
    try {
        $insertQuery = "INSERT INTO event_registrations (user_id, event_id, registration_date, status, notes) VALUES (?, ?, NOW(), 'confirmed', '')";
        $stmt = $db->query($insertQuery, [$userId, $eventId]);
        
        if ($stmt) {
            // Update event current_attendees count
            $updateQuery = "UPDATE events SET current_attendees = current_attendees + 1 WHERE id = ?";
            $db->query($updateQuery, [$eventId]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Successfully registered for the event!'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Registration failed. Please try again.']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit();
}

$eventId = $_GET['event_id'] ?? 0;
$userId = $_SESSION['user_id'];
$message = '';
$messageType = '';

// Validate event ID
if (!$eventId) {
    header('Location: events.php');
    exit();
}

// Get event details
$eventResult = $eventController->getEvent($eventId);
if (!$eventResult['success']) {
    header('Location: events.php');
    exit();
}

$event = $eventResult['event'];

// Check if user is already registered
$checkQuery = "SELECT id FROM event_registrations WHERE user_id = ? AND event_id = ?";
$stmt = $db->query($checkQuery, [$userId, $eventId]);
$existingRegistration = $stmt->fetch();
$isRegistered = (bool)$existingRegistration;

// Handle non-AJAX registration (for fallback)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['ajax'])) {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'register' && !$isRegistered) {
            $notes = $_POST['notes'] ?? '';
            
            // Check if event is still available
            if ($event['current_attendees'] >= $event['max_attendees']) {
                $message = 'Event is full. Registration closed.';
                $messageType = 'danger';
            } else {
                try {
                    // Insert registration
                    $insertQuery = "INSERT INTO event_registrations (user_id, event_id, registration_date, status, notes) VALUES (?, ?, NOW(), 'confirmed', ?)";
                    $stmt = $db->query($insertQuery, [$userId, $eventId, $notes]);
                    
                    if ($stmt) {
                        // Update event current_attendees count
                        $updateQuery = "UPDATE events SET current_attendees = current_attendees + 1 WHERE id = ?";
                        $db->query($updateQuery, [$eventId]);
                        
                        $message = 'Successfully registered for the event!';
                        $messageType = 'success';
                        $isRegistered = true;
                        
                        // Refresh event data to show updated attendee count
                        $eventResult = $eventController->getEvent($eventId);
                        $event = $eventResult['event'];
                    } else {
                        $message = 'Registration failed. Please try again.';
                        $messageType = 'danger';
                    }
                } catch (Exception $e) {
                    $message = 'Database error: ' . $e->getMessage();
                    $messageType = 'danger';
                }
            }
        } elseif ($_POST['action'] === 'cancel' && $isRegistered) {
            // Implement cancellation
            try {
                $deleteQuery = "DELETE FROM event_registrations WHERE user_id = ? AND event_id = ?";
                $stmt = $db->query($deleteQuery, [$userId, $eventId]);
                
                if ($stmt) {
                    // Update event current_attendees count
                    $updateQuery = "UPDATE events SET current_attendees = current_attendees - 1 WHERE id = ?";
                    $db->query($updateQuery, [$eventId]);
                    
                    $message = 'Registration cancelled successfully.';
                    $messageType = 'info';
                    $isRegistered = false;
                    
                    // Refresh event data
                    $eventResult = $eventController->getEvent($eventId);
                    $event = $eventResult['event'];
                } else {
                    $message = 'Failed to cancel registration. Please try again.';
                    $messageType = 'danger';
                }
            } catch (Exception $e) {
                $message = 'Database error: ' . $e->getMessage();
                $messageType = 'danger';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Registration - <?php echo htmlspecialchars($event['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        /* Left Sidebar Navigation */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 280px;
            background: linear-gradient(180deg, rgba(30, 60, 114, 0.98) 0%, rgba(42, 82, 152, 0.98) 100%);
            backdrop-filter: blur(20px);
            z-index: 1000;
            transition: transform 0.3s ease;
            overflow-y: auto;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.1);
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
            background: rgba(255, 255, 255, 0.2);
            color: white !important;
            transform: translateX(10px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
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
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.5rem;
            color: white;
            font-weight: bold;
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
            margin-left: 280px;
            transition: margin-left 0.3s ease;
            min-height: 100vh;
        }

        .main-content.sidebar-collapsed {
            margin-left: 0;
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
        }

        body {
            background: 
                linear-gradient(135deg, rgba(30, 60, 114, 0.85) 0%, rgba(42, 82, 152, 0.85) 100%),
                url('https://images.unsplash.com/photo-1492684223066-81342ee5ff30?ixlib=rb-4.0.3&auto=format&fit=crop&w=2000&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
        }

        /* Modern Navbar */
        .navbar {
            background: rgba(30, 60, 114, 0.95) !important;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.2);
            padding: 1rem 0;
        }

        .navbar-brand {
            color: white !important;
            font-weight: 700;
            font-size: 1.5rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
            transition: all 0.3s ease;
            border-radius: 15px;
            padding: 8px 16px !important;
            margin: 0 5px;
        }

        .nav-link:hover {
            color: white !important;
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-1px);
        }

        .navbar-text {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
        }

        /* Modern Cards */
        .card {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        .card-header {
            background: linear-gradient(135deg, #2A5298 0%, #1E3C72 100%);
            color: white;
            border: none;
            border-radius: 20px 20px 0 0 !important;
            padding: 2rem;
        }

        .card-body {
            padding: 2rem;
        }

        /* Event Details */
        .event-detail-item {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
            padding: 1rem;
            background: rgba(42, 82, 152, 0.05);
            border-radius: 15px;
            border-left: 4px solid #2A5298;
        }

        .event-detail-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #2A5298, #1E3C72);
            color: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-size: 1rem;
        }

        .event-price {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(135deg, #28a745, #20c997);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .event-price.paid {
            background: linear-gradient(135deg, #2A5298, #1E3C72);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Modern Buttons */
        .btn {
            border-radius: 12px;
            font-weight: 600;
            padding: 12px 24px;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2A5298 0%, #1E3C72 100%);
            box-shadow: 0 4px 15px rgba(42, 82, 152, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(42, 82, 152, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #1fbb94ff 0%, #20c997 100%);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.4);
        }

        .btn-outline-secondary {
            border: 2px solid rgba(42, 82, 152, 0.3);
            color: #2A5298;
            background: rgba(255, 255, 255, 0.9);
        }

        .btn-outline-secondary:hover {
            background: #2A5298;
            border-color: #2A5298;
            color: white;
            transform: translateY(-2px);
        }

        .btn-outline-danger {
            border: 2px solid rgba(220, 53, 69, 0.3);
            color: #dc3545;
            background: rgba(255, 255, 255, 0.9);
        }

        .btn-outline-danger:hover {
            background: #dc3545;
            border-color: #dc3545;
            color: white;
            transform: translateY(-2px);
        }

        /* Form Elements */
        .form-control {
            background: rgba(255, 255, 255, 0.9);
            border: 2px solid rgba(42, 82, 152, 0.1);
            border-radius: 12px;
            padding: 12px 16px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .form-control:focus {
            background: white;
            border-color: #2A5298;
            box-shadow: 0 0 0 0.2rem rgba(42, 82, 152, 0.25);
        }

        .form-label {
            font-weight: 600;
            color: #2A5298;
            margin-bottom: 0.75rem;
        }

        /* Status Indicators */
        .status-success {
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.1), rgba(32, 201, 151, 0.1));
            border: 2px solid rgba(40, 167, 69, 0.2);
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
        }

        .status-full {
            background: linear-gradient(135deg, rgba(108, 117, 125, 0.1), rgba(73, 80, 87, 0.1));
            border: 2px solid rgba(108, 117, 125, 0.2);
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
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

        /* Footer */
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

        /* Custom Progress Bar */
        .custom-progress-bar {
            background: linear-gradient(45deg, #553ebe, #5520c9) !important;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .card-body {
                padding: 1.5rem;
            }
            
            .event-detail-item {
                flex-direction: column;
                text-align: center;
            }
            
            .event-detail-icon {
                margin-bottom: 0.5rem;
                margin-right: 0;
            }
        }
    </style>
</head>
<body class="user-theme">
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
                <a class="nav-link active" href="register-event.php">
                    <i class="fas fa-user-plus"></i>
                    <span>Event Registration</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="profile.php">
                    <i class="fas fa-user-circle"></i>
                    <span>Profile</span>
                </a>
            </li>
        </ul>

        <div class="user-info">
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['first_name'] ?? $_SESSION['username'], 0, 1)); ?>
            </div>
            <div class="user-name"><?php echo $_SESSION['first_name'] ?? $_SESSION['username']; ?></div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt me-1"></i>Logout
            </a>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                <!-- Back Button -->
                <div class="mb-4 fade-in">
                    <a href="events.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Events
                    </a>
                </div>

                <!-- Alert Messages -->
                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo $messageType; ?> fade-in">
                        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : ($messageType === 'danger' ? 'exclamation-triangle' : 'info-circle'); ?> me-2"></i>
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- Event Details Card -->
                <div class="card shadow-lg border-0 mb-4 fade-in overflow-hidden">
                    <!-- Creative Header with Gradient -->
                    <div class="position-relative" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 2rem;">
                        <!-- Floating Decorative Elements -->
                        <div class="position-absolute" style="top: 1rem; right: 1rem; opacity: 0.2;">
                            <i class="fas fa-star" style="font-size: 2rem; color: white;"></i>
                        </div>
                        <div class="position-absolute" style="bottom: 1rem; left: 1rem; opacity: 0.2;">
                            <i class="fas fa-heart" style="font-size: 1.5rem; color: white;"></i>
                        </div>
                        
                        <div class="row align-items-center text-white">
                            <div class="col-md-8">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="bg-white bg-opacity-90 rounded-pill px-3 py-1 me-3">
                                        <small class="fw-bold text-dark"><?php echo ucfirst($event['category']); ?></small>
                                    </div>
                                    <div class="bg-white bg-opacity-90 rounded-pill px-3 py-1">
                                        <small class="text-dark"><i class="fas fa-users me-1"></i><?php echo $event['current_attendees']; ?>/<?php echo $event['max_attendees']; ?></small>
                                    </div>
                                </div>
                                <h1 class="h3 mb-1 fw-bold text-white"><?php echo htmlspecialchars($event['title']); ?></h1>
                                <p class="mb-0 text-white opacity-90">"<?php echo htmlspecialchars(substr($event['description'], 0, 80)) . (strlen($event['description']) > 80 ? '...' : ''); ?>"</p>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <div class="d-inline-block bg-white bg-opacity-90 rounded-3 px-4 py-3 text-dark">
                                    <div class="text-center">
                                        <?php if ($event['ticket_price'] > 0): ?>
                                            <div class="h2 mb-0 fw-bold text-primary">$<?php echo number_format($event['ticket_price'], 2); ?></div>
                                            <small class="text-muted">per ticket</small>
                                        <?php else: ?>
                                            <div class="h2 mb-0 fw-bold text-success">FREE</div>
                                            <small class="text-muted">admission</small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cute Event Info Section -->
                    <div class="card-body p-4">
                        <div class="row g-4">
                            <!-- Date & Time Cute Card -->
                            <div class="col-md-6">
                                <div class="position-relative bg-gradient rounded-4 p-4 h-100" style="background: linear-gradient(135deg, #ffeaa7, #fab1a0);">
                                    <div class="position-absolute top-0 end-0 p-2">
                                        <i class="fas fa-calendar-heart" style="font-size: 2rem; opacity: 0.2; color: white;"></i>
                                    </div>
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="bg-white rounded-circle p-3 me-3 shadow-sm">
                                            <i class="fas fa-calendar-day text-warning" style="font-size: 1.2rem;"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-0 text-dark fw-bold">When is it?</h6>
                                            <small class="text-muted">Mark your calendar! 📅</small>
                                        </div>
                                    </div>
                                    <div class="text-dark">
                                        <div class="h5 fw-bold mb-1"><?php echo date('l, M j', strtotime($event['event_date'])); ?></div>
                                        <div class="h6 mb-0"><?php echo date('g:i A', strtotime($event['event_time'])); ?></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Location Cute Card -->
                            <div class="col-md-6">
                                <div class="position-relative bg-gradient rounded-4 p-4 h-100" style="background: linear-gradient(135deg, #74b9ff, #0984e3);">
                                    <div class="position-absolute top-0 end-0 p-2">
                                        <i class="fas fa-map-marked-alt" style="font-size: 2rem; opacity: 0.2; color: white;"></i>
                                    </div>
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="bg-white rounded-circle p-3 me-3 shadow-sm">
                                            <i class="fas fa-map-marker-alt text-primary" style="font-size: 1.2rem;"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-0 text-dark fw-bold">Where to go?</h6>
                                            <small class="text-muted">Find us here! 📍</small>
                                        </div>
                                    </div>
                                    <div class="text-dark">
                                        <div class="h5 fw-bold mb-0"><?php echo htmlspecialchars($event['location']); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Attendance Progress Bar -->
                        <div class="mt-4 p-3 bg-white rounded-3 border">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-dark">
                                    <i class="fas fa-users text-primary me-2"></i>Event Popularity
                                </span>
                                <span class="badge bg-primary rounded-pill">
                                    <?php echo round(($event['current_attendees'] / $event['max_attendees']) * 100); ?>% Full
                                </span>
                            </div>
                            <div class="progress" style="height: 12px; border-radius: 10px;">
                                <div class="progress-bar bg-gradient progress-bar-striped progress-bar-animated custom-progress-bar" 
                                     style="width: <?php echo ($event['current_attendees'] / $event['max_attendees']) * 100; ?>%;">
                                </div>
                            </div>
                            <div class="d-flex justify-content-between mt-2">
                                <small class="text-dark">
                                    <i class="fas fa-user-check me-1"></i><?php echo $event['current_attendees']; ?> registered
                                </small>
                                <small class="text-dark">
                                    <?php echo $event['max_attendees'] - $event['current_attendees']; ?> spots left
                                </small>
                            </div>
                        </div>

                        <!-- Fun Full Description -->
                        <div class="mt-4">
                            <button class="btn btn-outline-primary btn-sm w-100" type="button" data-bs-toggle="collapse" data-bs-target="#fullDescription">
                                <i class="fas fa-book-open me-2"></i>Tell me more about this event!
                                <i class="fas fa-chevron-down ms-2"></i>
                            </button>
                            <div class="collapse mt-3" id="fullDescription">
                                <div class="card border-0 bg-white border">
                                    <div class="card-body">
                                        <h6 class="text-primary mb-3">
                                            <i class="fas fa-info-circle me-2"></i>What to expect:
                                        </h6>
                                        <p class="text-dark mb-0"><?php echo htmlspecialchars($event['description']); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Registration Form -->
                <div class="card shadow-lg border-0 fade-in">
                    <div class="card-body">
                        <?php if (!$isRegistered): ?>
                            <?php if ($event['current_attendees'] < $event['max_attendees']): ?>
                                <div class="row align-items-center">
                                    <div class="col-md-2 text-center">
                                        <div class="bg-success bg-gradient rounded-circle mb-2 mx-auto" style="width: 60px; height: 60px; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-ticket-alt text-white"></i>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <h5 class="mb-1 text-dark">Register for Event</h5>
                                        <p class="text-dark mb-0 small">Join <?php echo $event['current_attendees']; ?> other attendees</p>
                                    </div>
                                    <div class="col-md-4">
                                        <form method="POST" action="" class="needs-validation" novalidate>
                                            <input type="hidden" name="action" value="register">
                                            <input type="hidden" name="event_id" value="<?php echo htmlspecialchars($eventId); ?>">
                                            <button type="submit" class="btn btn-success w-100">
                                                <i class="fas fa-user-check me-2"></i>Register Now
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                
                                <!-- Optional Notes Section (Collapsible) -->
                                <div class="mt-3">
                                    <button class="btn btn-link btn-sm text-decoration-none p-0" type="button" data-bs-toggle="collapse" data-bs-target="#notesSection">
                                        <i class="fas fa-comment-alt me-1"></i>Add Notes (Optional)
                                        <i class="fas fa-chevron-down ms-1"></i>
                                    </button>
                                    <div class="collapse mt-2" id="notesSection">
                                        <form method="POST" action="" class="needs-validation" novalidate>
                                            <input type="hidden" name="action" value="register">
                                            <input type="hidden" name="event_id" value="<?php echo htmlspecialchars($eventId); ?>">
                                            <div class="mb-2">
                                                <textarea class="form-control form-control-sm" name="notes" rows="2" 
                                                          placeholder="Special requirements, dietary restrictions, questions..."></textarea>
                                            </div>
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="fas fa-user-check me-1"></i>Register Now
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="row align-items-center text-center">
                                    <div class="col-md-2">
                                        <i class="fas fa-users fa-2x text-muted"></i>
                                    </div>
                                    <div class="col-md-6">
                                        <h5 class="mb-1 text-dark">Event Full</h5>
                                        <p class="text-dark mb-0 small">Maximum capacity reached</p>
                                    </div>
                                    <div class="col-md-4">
                                        <a href="events.php" class="btn btn-outline-secondary btn-sm w-100">
                                            <i class="fas fa-search me-1"></i>Find Other Events
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="row align-items-center">
                                <div class="col-md-2 text-center">
                                    <i class="fas fa-check-circle fa-2x text-success"></i>
                                </div>
                                <div class="col-md-6">
                                    <h5 class="mb-1 text-success">You're Registered!</h5>
                                    <p class="text-dark mb-0 small">Registration confirmed for this event</p>
                                </div>
                                <div class="col-md-4">
                                    <div class="d-flex gap-1">
                                        <a href="dashboard.php" class="btn btn-primary btn-sm flex-fill">
                                            <i class="fas fa-tachometer-alt"></i>
                                        </a>
                                        <form method="POST" action="" class="d-inline flex-fill">
                                            <input type="hidden" name="action" value="cancel">
                                            <input type="hidden" name="event_id" value="<?php echo htmlspecialchars($eventId); ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm w-100" 
                                                    onclick="return confirm('Cancel registration?')">
                                                <i class="fas fa-user-times"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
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

        // Add smooth scrolling and animation
        document.addEventListener('DOMContentLoaded', function() {
            // Add fade-in animation to cards
            const cards = document.querySelectorAll('.card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.classList.add('fade-in');
                }, index * 200);
            });

            // Form validation
            const forms = document.querySelectorAll('.needs-validation');
            forms.forEach(form => {
                form.addEventListener('submit', function(event) {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                });
            });

            // Add loading state to registration buttons
            const registerBtns = document.querySelectorAll('button[type="submit"]');
            registerBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const form = this.closest('form');
                    if (form && form.checkValidity()) {
                        this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
                        this.disabled = true;
                    }
                });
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
    </script>
</body>
</html>
