<?php
session_start();
require_once 'controllers/EventController.php';
require_once 'includes/theme_helpers.php';

$eventController = new EventController();

// Get search parameters
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$status = $_GET['status'] ?? '';

// Get events based on search/filter
if (!empty($search)) {
    $result = $eventController->searchEvents($search);
} else {
    $result = $eventController->getAllEvents($status);
}

$events = $result['success'] ? $result['events'] : [];

// Get unique categories for filter
$categories = ['conference', 'workshop', 'seminar', 'party', 'meeting', 'other'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events - Event Management System</title>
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
                linear-gradient(135deg, rgba(30, 60, 114, 0.85) 0%, rgba(42, 82, 152, 0.85) 100%),
                url('https://images.unsplash.com/photo-1492684223066-81342ee5ff30?ixlib=rb-4.0.3&auto=format&fit=crop&w=2000&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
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

        /* Updated Navbar */
        .navbar {
            background: rgba(30, 60, 114, 0.95) !important;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.2);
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

        .nav-link:hover, .nav-link.active {
            color: white !important;
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-1px);
        }

        .dropdown-menu {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(30, 60, 114, 0.2);
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .dropdown-item:hover {
            background: rgba(30, 60, 114, 0.1);
            border-radius: 10px;
        }

        /* Clean Event Cards */
        .event-card {
            transition: all 0.3s ease;
            border: none;
            border-radius: 20px;
            overflow: hidden;
            background: white;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .event-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }

        .event-image {
            height: 220px;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            overflow: hidden;
        }

        .event-image::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="50" height="50" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }

        .event-image.conference {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .event-image.workshop {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        }

        .event-image.seminar {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .event-image.party {
            background: linear-gradient(135deg, #fce38a 0%, #f38181 100%);
        }

        .event-image.meeting {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .event-image.other {
            background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
        }

        .event-image-content {
            position: absolute;
            top: 15px;
            left: 15px;
            right: 15px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            z-index: 2;
        }

        .event-category-badge {
            background: rgba(255, 255, 255, 0.95);
            color: #333;
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 0.8rem;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
        }

        .event-spots-indicator {
            background: rgba(255, 255, 255, 0.95);
            color: #333;
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
        }

        .event-spots-indicator.danger {
            background: rgba(220, 53, 69, 0.95);
            color: white;
        }

        .event-spots-indicator.warning {
            background: rgba(255, 193, 7, 0.95);
            color: #333;
        }

        .event-details-row {
            display: flex;
            align-items: center;
            margin-bottom: 12px;
            color: #6c757d;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .event-price {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #28a745, #20c997);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .event-price.paid {
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-top: 10px;
        }

        .status-badge.completed {
            background: rgba(108, 117, 125, 0.2);
            color: #6c757d;
        }

        .status-badge.cancelled {
            background: rgba(220, 53, 69, 0.2);
            color: #dc3545;
        }

        .status-badge.postponed {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
        }

        /* Updated Page Header */
        .page-header {
            background: linear-gradient(135deg, rgba(30, 60, 114, 0.95) 0%, rgba(42, 82, 152, 0.95) 100%);
            position: relative;
            overflow: hidden;
            padding: 80px 0 60px;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="dots" width="20" height="20" patternUnits="userSpaceOnUse"><circle cx="10" cy="10" r="1" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23dots)"/></svg>');
            opacity: 0.5;
        }

        /* Clean Search Section */
        .search-section {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .form-control, .form-select {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .form-control:focus, .form-select:focus {
            background: white;
            border-color: #2A5298;
            box-shadow: 0 0 0 0.2rem rgba(42, 82, 152, 0.25);
        }

        .input-group-text {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 12px 0 0 12px;
            color: #2A5298;
        }

        /* Green Buttons */
        .btn {
            border-radius: 12px;
            font-weight: 600;
            padding: 10px 20px;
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
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.4);
        }

        /* Clean No Results */
        .no-results {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
            background: white;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            margin: 20px 0;
        }

        /* Simple Animations */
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

        /* Updated footer */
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

        .footer h5, .footer p {
            color: white !important;
        }

        @media (max-width: 768px) {
            .event-card:hover {
                transform: translateY(-3px);
            }
            
            .event-image {
                height: 180px;
            }
            
            .page-header {
                padding: 60px 0 40px;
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
                    <a class="nav-link active" href="events.php">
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

    <!-- Page Header -->
        <!-- Page Header -->
    <section class="page-header text-white py-5">
        <div class="page-header-content">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-12 text-center">
                        <h1 class="h2 mb-2">
                            <i class="fas fa-calendar-check me-3"></i>Discover Events
                        </h1>
                        <p class="mb-3 text-white-50 lead">Find and join events that match your interests</p>
                        <div class="text-white-50 small">
                            <i class="fas fa-star me-1"></i>
                            <?php echo count($events); ?> amazing events available
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Search and Filters -->
    <section class="search-section py-4">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <form method="GET" action="" class="row g-3" id="searchForm">
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text" class="form-control" id="searchInput" name="search" 
                                       placeholder="Search events..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" name="category">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat; ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                                        <?php echo ucfirst($cat); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="status">
                                <option value="">All Status</option>
                                <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Events Grid -->
    <section class="py-5">
        <div class="container">
            <?php if (!empty($search) || !empty($category)): ?>
                <div class="row mb-4">
                    <div class="col-lg-12">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                Search Results: <?php echo count($events); ?> events found
                                <?php if (!empty($search)): ?>
                                    for "<?php echo htmlspecialchars($search); ?>"
                                <?php endif; ?>
                                <?php if (!empty($category)): ?>
                                    in <?php echo ucfirst($category); ?>
                                <?php endif; ?>
                            </h5>
                            <a href="events.php" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-times me-1"></i>Clear Filters
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($events)): ?>
                <div class="row g-4" id="eventsGrid">
                    <?php foreach ($events as $event): ?>
                        <div class="col-lg-4 col-md-6">
                            <div class="card h-100 shadow-sm event-card">
                                <!-- Event Image with Overlay -->
                                <div class="event-image <?php echo strtolower($event['category']); ?>">
                                    <div class="event-image-overlay"></div>
                                    <div class="event-image-content">
                                        <span class="event-category-badge">
                                            <?php echo ucfirst($event['category']); ?>
                                        </span>
                                        <div class="event-spots-indicator <?php 
                                            if ($event['available_spots'] <= 0) echo 'danger';
                                            elseif ($event['available_spots'] <= 5) echo 'warning';
                                        ?>">
                                            <i class="fas fa-users me-1"></i>
                                            <?php echo $event['current_attendees'] . '/' . $event['max_attendees']; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($event['title']); ?></h5>
                                    <p class="card-text"><?php echo htmlspecialchars($event['description']); ?></p>
                                    
                                    <div class="event-details-row">
                                        <i class="fas fa-calendar me-2"></i>
                                        <span><?php echo date('M d, Y', strtotime($event['event_date'])); ?></span>
                                        <i class="fas fa-clock ms-3 me-2"></i>
                                        <span><?php echo date('g:i A', strtotime($event['event_time'])); ?></span>
                                    </div>
                                    
                                    <div class="event-details-row" data-location="<?php echo htmlspecialchars($event['location']); ?>">
                                        <i class="fas fa-map-marker-alt me-2"></i>
                                        <span><?php echo htmlspecialchars($event['location']); ?></span>
                                    </div>
                                    
                                    <div class="mt-3 mb-2">
                                        <?php if ($event['ticket_price'] > 0): ?>
                                            <span class="event-price paid">$<?php echo number_format($event['ticket_price'], 2); ?></span>
                                        <?php else: ?>
                                            <span class="event-price">Free</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php
                                    $eventDateTime = new DateTime($event['event_date'] . ' ' . $event['event_time']);
                                    $now = new DateTime();
                                    $isPastEvent = $eventDateTime < $now;
                                    ?>
                                    
                                    <?php if ($isPastEvent): ?>
                                        <span class="status-badge completed">Event Completed</span>
                                    <?php elseif ($event['status'] !== 'active'): ?>
                                        <span class="status-badge <?php echo $event['status']; ?>"><?php echo ucfirst($event['status']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-footer bg-white border-0">
                                    <div class="d-grid gap-2">
                                        <a href="event-details.php?id=<?php echo $event['id']; ?>" 
                                           class="btn btn-primary">
                                            <i class="fas fa-eye me-2"></i>View Details
                                        </a>
                                        
                                        <?php if (isset($_SESSION['user_id'])): ?>
                                            <?php if ((isset($event['created_by']) && $event['created_by'] == $_SESSION['user_id']) || $_SESSION['user_type'] === 'admin'): ?>
                                                <!-- Event Owner/Admin Actions -->
                                                <div class="btn-group">
                                                    <a href="edit-event.php?id=<?php echo $event['id']; ?>" 
                                                       class="btn btn-outline-secondary btn-sm">
                                                        <i class="fas fa-edit me-1"></i>Edit Event
                                                    </a>
                                                    <?php if (!$isPastEvent && $event['status'] === 'active' && $event['available_spots'] > 0): ?>
                                                        <a href="register-event.php?event_id=<?php echo $event['id']; ?>" 
                                                           class="btn btn-success btn-sm">
                                                            <i class="fas fa-ticket-alt me-1"></i>Register
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            <?php elseif (!$isPastEvent && $event['status'] === 'active'): ?>
                                                <!-- Regular User Registration -->
                                                <?php if ($event['available_spots'] > 0): ?>
                                                    <a href="register-event.php?event_id=<?php echo $event['id']; ?>" 
                                                       class="btn btn-success btn-sm">
                                                        <i class="fas fa-ticket-alt me-2"></i>Register Now
                                                    </a>
                                                <?php else: ?>
                                                    <button class="btn btn-outline-secondary btn-sm" disabled>
                                                        <i class="fas fa-times me-2"></i>Event Full
                                                    </button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php elseif (!isset($_SESSION['user_id'])): ?>
                                            <a href="login.php" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-sign-in-alt me-2"></i>Login to Register
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-results" id="noResults">
                    <div class="mb-4">
                        <i class="fas fa-search fa-4x"></i>
                    </div>
                    <h4>No events found</h4>
                    <p>
                        <?php if (!empty($search) || !empty($category)): ?>
                            Try adjusting your search criteria or <a href="events.php" class="text-primary">view all events</a>.
                        <?php else: ?>
                            No events are currently available. Check back soon!
                        <?php endif; ?>
                    </p>
                </div>
            <?php endif; ?>

            <!-- Load More Button (for future pagination) -->
            <?php if (count($events) >= 12): ?>
                <div class="text-center mt-5">
                    <button class="btn btn-outline-primary" id="loadMoreBtn">
                        <i class="fas fa-arrow-down me-2"></i>Load More Events
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </section>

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
        
        // Auto-submit form on filter change
        document.querySelectorAll('select[name="category"], select[name="status"]').forEach(select => {
            select.addEventListener('change', function() {
                document.getElementById('searchForm').submit();
            });
        });
        
        // Add animation to event cards
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in');
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        });
        
        document.querySelectorAll('.event-card').forEach(card => {
            observer.observe(card);
        });
        
        // Enhanced search with debouncing
        let searchTimeout;
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    if (this.value.length > 2 || this.value.length === 0) {
                        document.getElementById('searchForm').submit();
                    }
                }, 800);
            });
        }

        // Add loading state for registration buttons
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effects to cards
            document.querySelectorAll('.event-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Add click tracking for analytics (optional)
            document.querySelectorAll('a[href*="event-details"]').forEach(link => {
                link.addEventListener('click', function() {
                    console.log('Event viewed:', this.href);
                });
            });
        });

        // Load more functionality (for future pagination)
        const loadMoreBtn = document.getElementById('loadMoreBtn');
        if (loadMoreBtn) {
            loadMoreBtn.addEventListener('click', function() {
                this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Loading...';
                this.disabled = true;
                
                // Simulate loading (replace with actual AJAX call)
                setTimeout(() => {
                    this.innerHTML = '<i class="fas fa-arrow-down me-2"></i>Load More Events';
                    this.disabled = false;
                }, 2000);
            });
        }
    </script>
</body>
</html>
