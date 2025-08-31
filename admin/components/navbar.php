<?php
// Check if user is logged in and is admin
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Get user info for avatar
$userInitials = '';
if (isset($_SESSION['first_name']) && isset($_SESSION['last_name'])) {
    $userInitials = strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1));
} else {
    $userInitials = strtoupper(substr($_SESSION['username'], 0, 2));
}
?>

<!-- Admin Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #8b5cf6 100%) !important; box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3); backdrop-filter: blur(10px); position: relative; overflow: hidden;">
    <!-- Animated Background Elements -->
    <div class="navbar-bg-animation"></div>
    
    <div class="container-fluid px-3">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="../index.php" style="z-index: 2; position: relative;">
            <div class="brand-icon-wrapper me-2">
                <i class="fas fa-crown text-white"></i>
            </div>
            <span class="brand-text">EventHub</span>
            <span class="admin-label">Admin</span>
        </a>
        
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link nav-link-modern <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" href="index.php">
                        <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-modern <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>" href="users.php">
                        <i class="fas fa-users me-1"></i>Users
                        <span class="nav-badge">Manage</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-modern <?php echo basename($_SERVER['PHP_SELF']) == 'events.php' ? 'active' : ''; ?>" href="events.php">
                        <i class="fas fa-calendar-check me-1"></i>Events
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-modern <?php echo basename($_SERVER['PHP_SELF']) == 'add-event.php' ? 'active' : ''; ?>" href="add-event.php">
                        <i class="fas fa-plus me-1"></i>Add Event
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-modern <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>" href="reports.php">
                        <i class="fas fa-chart-bar me-1"></i>Reports
                    </a>
                </li>
            </ul>
            
            <ul class="navbar-nav align-items-center">
                <li class="nav-item me-2">
                    <span class="admin-status-badge">
                        <i class="fas fa-shield-alt me-1"></i>Admin
                    </span>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle user-dropdown" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                        <div class="user-avatar">
                            <?php echo $userInitials; ?>
                        </div>
                        <span class="user-name"><?php echo $_SESSION['first_name'] ?? $_SESSION['username']; ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end modern-dropdown">
                        <li class="dropdown-header">
                            <i class="fas fa-crown me-1"></i>Admin Panel
                        </li>
                        <li><a class="dropdown-item" href="../dashboard.php">
                            <i class="fas fa-user me-2"></i>User Dashboard
                        </a></li>
                        <li><a class="dropdown-item" href="../profile.php">
                            <i class="fas fa-edit me-2"></i>Edit Profile
                        </a></li>
                        <li><a class="dropdown-item" href="settings.php">
                            <i class="fas fa-cog me-2"></i>Settings
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<style>
/* Animated Background */
.navbar-bg-animation {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(45deg, transparent 30%, rgba(255, 255, 255, 0.1) 50%, transparent 70%);
    animation: shimmer 3s infinite;
    z-index: 1;
}

@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

/* Brand Styling */
.brand-icon-wrapper {
    width: 35px;
    height: 35px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 15px rgba(255, 255, 255, 0.1);
}

.brand-text {
    color: white;
    font-size: 1.3rem;
    font-weight: 700;
    margin-right: 8px;
}

.admin-label {
    background: rgba(255, 255, 255, 0.2);
    color: white;
    font-size: 0.7rem;
    padding: 2px 8px;
    border-radius: 12px;
    font-weight: 600;
    backdrop-filter: blur(10px);
}

/* Navigation Links */
.nav-link-modern {
    color: rgba(255, 255, 255, 0.9) !important;
    border-radius: 10px;
    margin: 0 3px;
    padding: 8px 12px !important;
    transition: all 0.3s ease;
    font-size: 0.9rem;
    font-weight: 500;
    position: relative;
    overflow: hidden;
}

.nav-link-modern::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s ease;
}

.nav-link-modern:hover::before {
    left: 100%;
}

.nav-link-modern:hover {
    background: rgba(255, 255, 255, 0.15) !important;
    color: white !important;
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(255, 255, 255, 0.2);
}

.nav-link-modern.active {
    background: rgba(255, 255, 255, 0.25) !important;
    color: white !important;
    box-shadow: 0 4px 15px rgba(255, 255, 255, 0.3);
}

/* Navigation Badge */
.nav-badge {
    background: rgba(255, 255, 255, 0.3);
    color: white;
    font-size: 0.65rem;
    padding: 1px 6px;
    border-radius: 8px;
    margin-left: 5px;
    font-weight: 600;
}

/* Admin Status Badge */
.admin-status-badge {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.25), rgba(255, 255, 255, 0.15));
    color: white;
    font-size: 0.75rem;
    padding: 5px 12px;
    border-radius: 15px;
    font-weight: 600;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

/* User Dropdown */
.user-dropdown {
    background: rgba(255, 255, 255, 0.1) !important;
    border-radius: 25px !important;
    padding: 5px 15px 5px 5px !important;
    color: white !important;
    transition: all 0.3s ease;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.user-dropdown:hover {
    background: rgba(255, 255, 255, 0.2) !important;
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(255, 255, 255, 0.2);
}

.user-avatar {
    width: 32px;
    height: 32px;
    background: linear-gradient(135deg, #ffecd2, #fcb69f);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #8b5cf6;
    font-weight: 700;
    font-size: 0.8rem;
    margin-right: 8px;
    box-shadow: 0 3px 10px rgba(255, 255, 255, 0.3);
}

.user-name {
    font-size: 0.9rem;
    font-weight: 600;
}

/* Modern Dropdown */
.modern-dropdown {
    background: rgba(255, 255, 255, 0.95) !important;
    backdrop-filter: blur(15px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    margin-top: 10px;
}

.modern-dropdown .dropdown-item {
    border-radius: 8px;
    margin: 2px 8px;
    transition: all 0.3s ease;
    font-size: 0.9rem;
}

.modern-dropdown .dropdown-item:hover {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    transform: translateX(5px);
}

.modern-dropdown .dropdown-header {
    font-weight: 600;
    color: #8b5cf6;
    font-size: 0.8rem;
}

/* Responsive Adjustments */
@media (max-width: 991.98px) {
    .brand-text {
        font-size: 1.1rem;
    }
    
    .admin-label {
        display: none;
    }
    
    .admin-status-badge {
        font-size: 0.7rem;
        padding: 3px 8px;
    }
}
</style>
</nav>
