<?php
session_start();
require_once 'controllers/EventController.php';
require_once 'controllers/UserController.php';

$eventController = new EventController();
$userController = new UserController();

// Check if user is logged in
if (!$userController->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];
$eventId = $_GET['id'] ?? 0;
$error = '';
$success = '';

// Validate event ID
if (!$eventId) {
    header('Location: dashboard.php');
    exit();
}

// Get event details and verify ownership
$eventResult = $eventController->getEvent($eventId);
if (!$eventResult['success']) {
    header('Location: dashboard.php');
    exit();
}

$event = $eventResult['event'];

// Check if user owns this event (non-admin users can only edit their own events)
if ($_SESSION['user_type'] !== 'admin' && $event['created_by'] != $userId) {
    header('Location: dashboard.php?error=unauthorized');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $eventDate = $_POST['event_date'] ?? '';
    $eventTime = $_POST['event_time'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $category = trim(strtolower($_POST['category'] ?? ''));
    $maxAttendees = intval($_POST['max_attendees'] ?? 0);
    $ticketPrice = floatval($_POST['ticket_price'] ?? 0);
    $status = $_POST['status'] ?? 'active';
    
    // Validation
    $allowedCategories = ['conference', 'workshop', 'seminar', 'party', 'meeting', 'other'];
    
    if (empty($title) || empty($description) || empty($eventDate) || empty($eventTime) || empty($location)) {
        $error = 'Please fill in all required fields.';
    } elseif (empty($category) || !in_array($category, $allowedCategories)) {
        $error = 'Invalid category. Allowed: ' . implode(', ', $allowedCategories);
    } elseif ($maxAttendees < 1) {
        $error = 'Maximum attendees must be at least 1.';
    } elseif ($maxAttendees < $event['current_attendees']) {
        $error = 'Maximum attendees cannot be less than current attendees (' . $event['current_attendees'] . ').';
    } elseif (strtotime($eventDate . ' ' . $eventTime) < time()) {
        $error = 'Event date and time must be in the future.';
    } else {
        $updateData = [
            'title' => $title,
            'description' => $description,
            'event_date' => $eventDate,
            'event_time' => $eventTime,
            'location' => $location,
            'category' => $category,
            'max_attendees' => $maxAttendees,
            'ticket_price' => $ticketPrice,
            'status' => $status
        ];
        
        $result = $eventController->updateEvent($eventId, $updateData, $userId);
        
        if ($result['success']) {
            $success = 'Event updated successfully!';
            // Refresh event data
            $eventResult = $eventController->getEvent($eventId);
            $event = $eventResult['event'];
        } else {
            $error = $result['message'] ?? 'Failed to update event.';
        }
    }
}

$categories = ['conference', 'workshop', 'seminar', 'party', 'meeting', 'other'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Event - <?php echo htmlspecialchars($event['title']); ?></title>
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
                linear-gradient(135deg, rgba(16, 42, 66, 0.9) 0%, rgba(25, 55, 109, 0.9) 50%, rgba(30, 60, 114, 0.9) 100%),
                url('https://images.unsplash.com/photo-1492684223066-81342ee5ff30?ixlib=rb-4.0.3&auto=format&fit=crop&w=2000&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated Background Elements */
        .bg-animations {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1;
        }

        .floating-shape {
            position: absolute;
            opacity: 0.1;
            animation: float 15s infinite ease-in-out;
        }

        .floating-shape:nth-child(1) {
            top: 10%;
            left: 10%;
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            animation-delay: 0s;
            animation-duration: 20s;
        }

        .floating-shape:nth-child(2) {
            top: 20%;
            right: 15%;
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #f093fb, #f5576c);
            border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
            animation-delay: 2s;
            animation-duration: 25s;
        }

        .floating-shape:nth-child(3) {
            bottom: 15%;
            left: 20%;
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            clip-path: polygon(50% 0%, 0% 100%, 100% 100%);
            animation-delay: 4s;
            animation-duration: 18s;
        }

        .floating-shape:nth-child(4) {
            bottom: 25%;
            right: 10%;
            width: 90px;
            height: 90px;
            background: linear-gradient(135deg, #43e97b, #38f9d7);
            border-radius: 20px;
            transform: rotate(45deg);
            animation-delay: 6s;
            animation-duration: 22s;
        }

        .floating-shape:nth-child(5) {
            top: 50%;
            left: 5%;
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #fa709a, #fee140);
            border-radius: 50%;
            animation-delay: 8s;
            animation-duration: 16s;
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0px) rotate(0deg);
            }
            25% {
                transform: translateY(-20px) rotate(90deg);
            }
            50% {
                transform: translateY(-40px) rotate(180deg);
            }
            75% {
                transform: translateY(-20px) rotate(270deg);
            }
        }

        /* Left Sidebar Navigation */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 280px;
            background: linear-gradient(180deg, rgba(16, 42, 66, 0.98) 0%, rgba(25, 55, 109, 0.98) 100%);
            backdrop-filter: blur(20px);
            z-index: 1000;
            transition: transform 0.3s ease;
            overflow-y: auto;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.2);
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

        /* Mobile Toggle */
        .mobile-toggle {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1001;
            background: rgba(16, 42, 66, 0.9);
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
            background: rgba(25, 55, 109, 0.9);
            transform: scale(1.1);
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            transition: margin-left 0.3s ease;
            min-height: 100vh;
            position: relative;
            z-index: 10;
        }

        .main-content.sidebar-collapsed {
            margin-left: 0;
        }

        /* Creative Header */
        .page-header {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1), rgba(255, 255, 255, 0.05));
            backdrop-filter: blur(10px);
            border-radius: 20px;
            margin: 2rem;
            padding: 2.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.03), transparent);
            animation: shine 3s infinite;
        }

        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        .page-header h1 {
            color: white;
            font-weight: 800;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 20px rgba(0, 0, 0, 0.3);
        }

        .page-header p {
            color: rgba(255, 255, 255, 0.9);
            font-size: 1.1rem;
            margin-bottom: 0;
        }

        .header-decoration {
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 4rem;
            opacity: 0.1;
            color: white;
        }

        /* Modern Form Container */
        .form-container {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border-radius: 25px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            margin: 2rem;
            overflow: hidden;
            position: relative;
        }

        .form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #667eea, #764ba2, #f093fb, #f5576c);
        }

        .form-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            position: relative;
            overflow: hidden;
        }

        .form-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 20px;
            background: url("data:image/svg+xml,%3Csvg width='100' height='20' viewBox='0 0 100 20' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='m0 20c20 0 20-20 40-20s20 20 40 20 20-20 40-20 20 20 40 20v-20h-160z' fill='%23ffffff'/%3E%3C/svg%3E") repeat-x;
        }

        .form-body {
            padding: 3rem;
        }

        /* Modern Form Elements */
        .form-group {
            margin-bottom: 2rem;
            position: relative;
        }

        .form-label {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            font-size: 0.95rem;
        }

        .form-label i {
            margin-right: 0.5rem;
            color: #667eea;
        }

        .form-control {
            background: rgba(248, 249, 250, 0.8);
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 0.875rem 1.25rem;
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
        }

        .form-control:focus {
            background: white;
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.15);
            transform: translateY(-2px);
        }

        .form-select {
            background: rgba(248, 249, 250, 0.8);
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 0.875rem 1.25rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .form-select:focus {
            background: white;
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.15);
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        /* Creative Buttons */
        .btn {
            border-radius: 15px;
            font-weight: 600;
            padding: 0.875rem 2rem;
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
        }

        .btn-outline-secondary {
            border: 2px solid rgba(108, 117, 125, 0.3);
            color: #6c757d;
            background: rgba(255, 255, 255, 0.9);
        }

        .btn-outline-secondary:hover {
            background: #6c757d;
            border-color: #6c757d;
            color: white;
            transform: translateY(-3px);
        }

        .btn-danger {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
            box-shadow: 0 8px 25px rgba(255, 107, 107, 0.3);
        }

        .btn-danger:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(255, 107, 107, 0.4);
        }

        /* Alert Messages */
        .alert {
            border: none;
            border-radius: 15px;
            padding: 1.25rem 1.75rem;
            margin-bottom: 2rem;
            font-weight: 500;
            position: relative;
            overflow: hidden;
        }

        .alert::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 4px;
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.1), rgba(25, 135, 84, 0.1));
            color: #155724;
        }

        .alert-success::before {
            background: linear-gradient(180deg, #28a745, #198754);
        }

        .alert-danger {
            background: linear-gradient(135deg, rgba(220, 53, 69, 0.1), rgba(214, 51, 132, 0.1));
            color: #721c24;
        }

        .alert-danger::before {
            background: linear-gradient(180deg, #dc3545, #d63384);
        }

        /* Input Groups */
        .input-group {
            position: relative;
        }

        .input-group .form-control {
            border-radius: 15px 0 0 15px;
        }

        .input-group-text {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 0 15px 15px 0;
            font-weight: 600;
        }

        /* Status Badge */
        .status-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .status-active {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }

        .status-inactive {
            background: linear-gradient(135deg, #6c757d, #495057);
            color: white;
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
            
            .page-header {
                margin: 1rem;
                padding: 2rem;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .form-container {
                margin: 1rem;
            }
            
            .form-body {
                padding: 2rem;
            }
        }

        /* Loading Animation */
        .loading {
            opacity: 0.7;
            pointer-events: none;
        }

        .loading .btn {
            position: relative;
        }

        .loading .btn::after {
            content: '';
            position: absolute;
            width: 20px;
            height: 20px;
            margin: auto;
            border: 2px solid transparent;
            border-top-color: currentColor;
            border-radius: 50%;
            animation: spin 1s ease infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Creative Enhancements */
        .floating-icon {
            position: absolute;
            color: rgba(255, 255, 255, 0.1);
            font-size: 8rem;
            top: 50%;
            right: 2rem;
            transform: translateY(-50%);
            z-index: 1;
            animation: pulse 4s infinite ease-in-out;
        }

        @keyframes pulse {
            0%, 100% { opacity: 0.1; transform: translateY(-50%) scale(1); }
            50% { opacity: 0.2; transform: translateY(-50%) scale(1.05); }
        }

        .form-section {
            background: rgba(248, 249, 250, 0.3);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .section-title {
            color: #2c3e50;
            font-weight: 700;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            font-size: 1.25rem;
        }

        .section-title i {
            margin-right: 0.75rem;
            color: #667eea;
            font-size: 1.5rem;
        }
    </style>
</head>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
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
    </style>
</head>
<body class="<?php echo ($_SESSION['user_type'] === 'admin') ? 'admin-theme' : 'user-theme'; ?>">
    <!-- Animated Background Elements -->
    <div class="bg-animations">
        <div class="floating-shape"></div>
        <div class="floating-shape"></div>
        <div class="floating-shape"></div>
        <div class="floating-shape"></div>
        <div class="floating-shape"></div>
    </div>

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
                <a class="nav-link active" href="edit-event.php">
                    <i class="fas fa-edit"></i>
                    <span>Edit Event</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="profile.php">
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
        <!-- Creative Page Header -->
        <div class="page-header">
            <div class="floating-icon">
                <i class="fas fa-edit"></i>
            </div>
            <div class="header-decoration">
                <i class="fas fa-palette"></i>
            </div>
            <h1>✨ Edit Your Event</h1>
            <p>Transform your event with our powerful editing tools. Make it extraordinary!</p>
        </div>

        <!-- Main Form Container -->
        <div class="form-container">
            <div class="form-header">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h3 class="mb-1">🎯 <?php echo htmlspecialchars($event['title']); ?></h3>
                        <p class="mb-0 opacity-90">Currently editing your amazing event</p>
                    </div>
                    <div class="text-end">
                        <div class="status-badge status-<?php echo $event['status']; ?>">
                            <i class="fas fa-circle me-1"></i><?php echo ucfirst($event['status']); ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-body">
                <!-- Alert Messages -->
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>

                <!-- Event Form -->
                <form method="POST" action="edit-event.php?id=<?php echo $eventId; ?>" id="eventForm">
                    <!-- Basic Information Section -->
                    <div class="form-section">
                        <h4 class="section-title">
                            <i class="fas fa-info-circle"></i>
                            Basic Information
                        </h4>
                        
                        <div class="row g-4">
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label for="title" class="form-label">
                                        <i class="fas fa-heading"></i>Event Title *
                                    </label>
                                    <input type="text" class="form-control" id="title" name="title" 
                                           value="<?php echo htmlspecialchars($event['title']); ?>" 
                                           placeholder="Enter an amazing event title..." required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="category" class="form-label">
                                        <i class="fas fa-tags"></i>Category *
                                    </label>
                                    <select class="form-select" id="category" name="category" required>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo $cat; ?>" 
                                                    <?php echo ($event['category'] === $cat) ? 'selected' : ''; ?>>
                                                <?php echo ucfirst($cat); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="description" class="form-label">
                                <i class="fas fa-align-left"></i>Event Description *
                            </label>
                            <textarea class="form-control" id="description" name="description" 
                                      placeholder="Describe your amazing event in detail..." required><?php echo htmlspecialchars($event['description']); ?></textarea>
                        </div>
                    </div>

                    <!-- Date & Time Section -->
                    <div class="form-section">
                        <h4 class="section-title">
                            <i class="fas fa-calendar-alt"></i>
                            Date & Time
                        </h4>
                        
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="event_date" class="form-label">
                                        <i class="fas fa-calendar-day"></i>Event Date *
                                    </label>
                                    <input type="date" class="form-control" id="event_date" name="event_date" 
                                           value="<?php echo $event['event_date']; ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="event_time" class="form-label">
                                        <i class="fas fa-clock"></i>Event Time *
                                    </label>
                                    <input type="time" class="form-control" id="event_time" name="event_time" 
                                           value="<?php echo $event['event_time']; ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="location" class="form-label">
                                <i class="fas fa-map-marker-alt"></i>Event Location *
                            </label>
                            <input type="text" class="form-control" id="location" name="location" 
                                   value="<?php echo htmlspecialchars($event['location']); ?>" 
                                   placeholder="Where will this amazing event take place?" required>
                        </div>
                    </div>

                    <!-- Capacity & Pricing Section -->
                    <div class="form-section">
                        <h4 class="section-title">
                            <i class="fas fa-users"></i>
                            Capacity & Pricing
                        </h4>
                        
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="max_attendees" class="form-label">
                                        <i class="fas fa-user-friends"></i>Maximum Attendees *
                                    </label>
                                    <input type="number" class="form-control" id="max_attendees" name="max_attendees" 
                                           value="<?php echo $event['max_attendees']; ?>" 
                                           min="<?php echo $event['current_attendees']; ?>" required>
                                    <small class="text-muted">
                                        <i class="fas fa-info-circle"></i>
                                        Currently <?php echo $event['current_attendees']; ?> people registered
                                    </small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="ticket_price" class="form-label">
                                        <i class="fas fa-dollar-sign"></i>Ticket Price
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="ticket_price" name="ticket_price" 
                                               value="<?php echo $event['ticket_price']; ?>" 
                                               step="0.01" min="0" placeholder="0.00">
                                    </div>
                                    <small class="text-muted">
                                        <i class="fas fa-gift"></i>
                                        Set to 0 for free events
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Event Status Section -->
                    <div class="form-section">
                        <h4 class="section-title">
                            <i class="fas fa-toggle-on"></i>
                            Event Status
                        </h4>
                        
                        <div class="form-group">
                            <label for="status" class="form-label">
                                <i class="fas fa-signal"></i>Event Status
                            </label>
                            <select class="form-select" id="status" name="status">
                                <option value="active" <?php echo ($event['status'] === 'active') ? 'selected' : ''; ?>>
                                    🟢 Active - Open for registrations
                                </option>
                                <option value="inactive" <?php echo ($event['status'] === 'inactive') ? 'selected' : ''; ?>>
                                    🔴 Inactive - Closed for registrations
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex gap-3 justify-content-end flex-wrap">
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                        <a href="event-details.php?id=<?php echo $eventId; ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-eye me-2"></i>Preview Event
                        </a>
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-save me-2"></i>Update Event
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>>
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
                <li class="nav-item">
                    <a class="nav-link active" href="dashboard.php">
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
            </ul>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">

    <!-- Page Header -->
    <section class="dashboard-header py-3">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center">
                        <div class="header-icon-wrapper me-3">
                            <i class="fas fa-edit"></i>
                        </div>
                        <div>
                            <h1 class="h4 mb-0 text-white fw-bold">Edit Event</h1>
                            <p class="mb-0 text-white-75 small"><?php echo htmlspecialchars($event['title']); ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="dashboard.php" class="btn btn-light btn-sm">
                        <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- Event Info Card -->
                <div class="card shadow border-0 rounded-4 mb-4">
                    <div class="card-body p-4">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="text-primary mb-1">Event Information</h5>
                                <p class="text-muted mb-0">
                                    <i class="fas fa-users me-1"></i>
                                    Current Attendees: <strong><?php echo $event['current_attendees']; ?></strong> / 
                                    <?php echo $event['max_attendees']; ?>
                                </p>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <span class="badge bg-<?php echo $event['status'] === 'active' ? 'success' : ($event['status'] === 'cancelled' ? 'danger' : 'warning'); ?> fs-6">
                                    <?php echo ucfirst($event['status']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Edit Form -->
                <div class="card shadow-lg border-0 rounded-4">
                    <div class="card-header bg-white border-0 p-4">
                        <h4 class="mb-0 text-primary">
                            <i class="fas fa-edit me-2"></i>Update Event Details
                        </h4>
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

                        <!-- Event Form -->
                        <form method="POST" action="">
                            <div class="row g-3 mb-4">
                                <div class="col-md-8">
                                    <label for="title" class="form-label fw-semibold">
                                        <i class="fas fa-heading me-1 text-primary"></i>Event Title *
                                    </label>
                                    <input type="text" class="form-control form-control-lg" id="title" name="title" 
                                           value="<?php echo htmlspecialchars($event['title']); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="category" class="form-label fw-semibold">
                                        <i class="fas fa-tag me-1 text-primary"></i>Category *
                                    </label>
                                    <select class="form-select form-select-lg" id="category" name="category" required>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo $cat; ?>" <?php echo $event['category'] === $cat ? 'selected' : ''; ?>>
                                                <?php echo ucfirst($cat); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="description" class="form-label fw-semibold">
                                    <i class="fas fa-align-left me-1 text-primary"></i>Description *
                                </label>
                                <textarea class="form-control" id="description" name="description" rows="4" required 
                                          placeholder="Describe your event..."><?php echo htmlspecialchars($event['description']); ?></textarea>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label for="event_date" class="form-label fw-semibold">
                                        <i class="fas fa-calendar me-1 text-primary"></i>Event Date *
                                    </label>
                                    <input type="date" class="form-control form-control-lg" id="event_date" name="event_date" 
                                           value="<?php echo $event['event_date']; ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="event_time" class="form-label fw-semibold">
                                        <i class="fas fa-clock me-1 text-primary"></i>Event Time *
                                    </label>
                                    <input type="time" class="form-control form-control-lg" id="event_time" name="event_time" 
                                           value="<?php echo date('H:i', strtotime($event['event_time'])); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="status" class="form-label fw-semibold">
                                        <i class="fas fa-info-circle me-1 text-primary"></i>Status
                                    </label>
                                    <select class="form-select form-select-lg" id="status" name="status">
                                        <option value="active" <?php echo $event['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="postponed" <?php echo $event['status'] === 'postponed' ? 'selected' : ''; ?>>Postponed</option>
                                        <option value="cancelled" <?php echo $event['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="location" class="form-label fw-semibold">
                                    <i class="fas fa-map-marker-alt me-1 text-primary"></i>Location *
                                </label>
                                <input type="text" class="form-control form-control-lg" id="location" name="location" 
                                       value="<?php echo htmlspecialchars($event['location']); ?>" 
                                       placeholder="Enter event location" required>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label for="max_attendees" class="form-label fw-semibold">
                                        <i class="fas fa-users me-1 text-primary"></i>Maximum Attendees *
                                    </label>
                                    <input type="number" class="form-control form-control-lg" id="max_attendees" name="max_attendees" 
                                           value="<?php echo $event['max_attendees']; ?>" min="<?php echo $event['current_attendees']; ?>" required>
                                    <small class="text-muted">
                                        Minimum: <?php echo $event['current_attendees']; ?> (current attendees)
                                    </small>
                                </div>
                                <div class="col-md-6">
                                    <label for="ticket_price" class="form-label fw-semibold">
                                        <i class="fas fa-dollar-sign me-1 text-primary"></i>Ticket Price
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control form-control-lg" id="ticket_price" name="ticket_price" 
                                               value="<?php echo $event['ticket_price']; ?>" min="0" step="0.01">
                                    </div>
                                    <small class="text-muted">Set to 0 for free events</small>
                                </div>
                            </div>

                            <hr class="my-4">

                            <!-- Action Buttons -->
                            <div class="d-flex gap-3">
                                <button type="submit" class="btn btn-primary btn-lg flex-fill">
                                    <i class="fas fa-save me-2"></i>Update Event
                                </button>
                                <a href="dashboard.php" class="btn btn-outline-secondary btn-lg">
                                    <i class="fas fa-times me-2"></i>Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Danger Zone (for canceling event) -->
                <?php if ($event['status'] !== 'cancelled' && $event['current_attendees'] > 0): ?>
                <div class="card border-danger mt-4">
                    <div class="card-header bg-danger text-white">
                        <h6 class="mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>Danger Zone
                        </h6>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-3">
                            <strong>Warning:</strong> This event has <?php echo $event['current_attendees']; ?> registered attendees. 
                            Canceling will affect all registered users.
                        </p>
                        <form method="POST" action="" onsubmit="return confirm('Are you sure you want to cancel this event? This action will notify all registered attendees.');">
                            <input type="hidden" name="status" value="cancelled">
                            <input type="hidden" name="title" value="<?php echo htmlspecialchars($event['title']); ?>">
                            <input type="hidden" name="description" value="<?php echo htmlspecialchars($event['description']); ?>">
                            <input type="hidden" name="event_date" value="<?php echo $event['event_date']; ?>">
                            <input type="hidden" name="event_time" value="<?php echo date('H:i', strtotime($event['event_time'])); ?>">
                            <input type="hidden" name="location" value="<?php echo htmlspecialchars($event['location']); ?>">
                            <input type="hidden" name="category" value="<?php echo $event['category']; ?>">
                            <input type="hidden" name="max_attendees" value="<?php echo $event['max_attendees']; ?>">
                            <input type="hidden" name="ticket_price" value="<?php echo $event['ticket_price']; ?>">
                            
                            <button type="submit" class="btn btn-danger">
                                <i class="fas fa-times-circle me-2"></i>Cancel Event
                            </button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container text-center">
            <p class="mb-0">&copy; 2025 Event Management System. All rights reserved.</p>
        </div>
    </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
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
        
        // Set minimum date to today
        document.getElementById('event_date').min = new Date().toISOString().split('T')[0];
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const eventDate = document.getElementById('event_date').value;
            const eventTime = document.getElementById('event_time').value;
            const maxAttendees = parseInt(document.getElementById('max_attendees').value);
            const currentAttendees = <?php echo $event['current_attendees']; ?>;
            
            if (maxAttendees < currentAttendees) {
                e.preventDefault();
                alert(`Maximum attendees cannot be less than current attendees (${currentAttendees}).`);
                return;
            }
            
            const eventDateTime = new Date(eventDate + 'T' + eventTime);
            const now = new Date();
            
            if (eventDateTime <= now) {
                e.preventDefault();
                alert('Event date and time must be in the future.');
                return;
            }
        });
    </script>
</body>
</html>
