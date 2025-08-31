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

// Get current page for active state
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!-- Left Sidebar Navigation -->
<div class="sidebar" id="sidebar">
    <!-- Sidebar Header -->
    <div class="sidebar-header">
        <div class="d-flex align-items-center">
            <div class="admin-logo">
                <i class="fas fa-crown"></i>
            </div>
            <div class="admin-info">
                <h6 class="mb-0">EMS Admin Panel</h6>
                <small class="text-muted">Control Center</small>
            </div>
        </div>
        <button class="btn btn-sm sidebar-toggle d-lg-none" onclick="toggleSidebar()">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- User Profile Section -->
    <div class="sidebar-profile">
        <div class="profile-avatar">
            <?php echo $userInitials; ?>
        </div>
        <div class="profile-info">
            <h6 class="mb-0"><?php echo $_SESSION['first_name'] ?? $_SESSION['username']; ?></h6>
            <small class="text-muted">Administrator</small>
        </div>
        <div class="profile-status">
            <span class="status-dot"></span>
        </div>
    </div>

    <!-- Navigation Menu -->
    <nav class="sidebar-nav">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage == 'index.php' ? 'active' : ''; ?>" href="index.php">
                    <div class="nav-icon">
                        <i class="fas fa-tachometer-alt"></i>
                    </div>
                    <span class="nav-text">Dashboard</span>
                    <div class="nav-indicator"></div>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage == 'users.php' ? 'active' : ''; ?>" href="users.php">
                    <div class="nav-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <span class="nav-text">Users</span>
                    <span class="nav-badge">Manage</span>
                    <div class="nav-indicator"></div>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage == 'events.php' ? 'active' : ''; ?>" href="events.php">
                    <div class="nav-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <span class="nav-text">Events</span>
                    <div class="nav-indicator"></div>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage == 'add-event.php' ? 'active' : ''; ?>" href="add-event.php">
                    <div class="nav-icon">
                        <i class="fas fa-calendar-plus"></i>
                    </div>
                    <span class="nav-text">Add Event</span>
                    <div class="nav-indicator"></div>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage == 'add-user.php' ? 'active' : ''; ?>" href="add-user.php">
                    <div class="nav-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <span class="nav-text">Add User</span>
                    <div class="nav-indicator"></div>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage == 'reports.php' ? 'active' : ''; ?>" href="reports.php">
                    <div class="nav-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <span class="nav-text">Reports</span>
                    <div class="nav-indicator"></div>
                </a>
            </li>

            <!-- Divider -->
            <li class="nav-divider">
                <hr class="my-3">
            </li>

            <li class="nav-item">
                <a class="nav-link" href="../dashboard.php">
                    <div class="nav-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <span class="nav-text">User Dashboard</span>
                    <div class="nav-indicator"></div>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link text-danger" href="../logout.php">
                    <div class="nav-icon">
                        <i class="fas fa-sign-out-alt"></i>
                    </div>
                    <span class="nav-text">Logout</span>
                    <div class="nav-indicator"></div>
                </a>
            </li>
        </ul>
    </nav>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <div class="system-status">
            <i class="fas fa-circle text-success me-2"></i>
            <small>System Online</small>
        </div>
        <div class="version-info">
            <small class="text-muted">v2.1.0</small>
        </div>
    </div>
</div>

<!-- Mobile Sidebar Overlay -->
<div class="sidebar-overlay d-lg-none" onclick="toggleSidebar()"></div>

<!-- Mobile Top Bar -->
<div class="mobile-topbar d-lg-none">
    <button class="btn btn-sm" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    <h5 class="mb-0">EMS Admin Panel</h5>
    <div class="mobile-user">
        <div class="mobile-avatar">
            <?php echo $userInitials; ?>
        </div>
    </div>
</div>

<style>
/* Sidebar Styles */
.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    height: 100vh;
    width: 280px;
    background: linear-gradient(180deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
    box-shadow: 4px 0 15px rgba(0, 0, 0, 0.1);
    z-index: 1000;
    overflow-y: auto;
    transition: all 0.3s ease;
    transform: translateX(0);
}

.sidebar.collapsed {
    transform: translateX(-100%);
}

.sidebar-header {
    padding: 20px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.admin-logo {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, #06d6a0 0%, #118ab2 100%);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.2rem;
    margin-right: 12px;
}

.admin-info h6 {
    color: white;
    font-weight: 600;
}

.admin-info small {
    color: rgba(255, 255, 255, 0.7);
}

.sidebar-toggle {
    background: transparent;
    border: none;
    color: white;
    font-size: 1.1rem;
    padding: 8px;
}

.sidebar-profile {
    padding: 20px;
    background: rgba(255, 255, 255, 0.05);
    display: flex;
    align-items: center;
    position: relative;
}

.profile-avatar {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #06d6a0 0%, #118ab2 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 600;
    font-size: 1.1rem;
    margin-right: 12px;
    box-shadow: 0 4px 12px rgba(6, 214, 160, 0.3);
}

.profile-info h6 {
    color: white;
    font-weight: 600;
    margin-bottom: 2px;
}

.profile-info small {
    color: rgba(255, 255, 255, 0.7);
}

.profile-status {
    margin-left: auto;
}

.status-dot {
    width: 10px;
    height: 10px;
    background: #06d6a0;
    border-radius: 50%;
    display: block;
    box-shadow: 0 0 10px rgba(6, 214, 160, 0.5);
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

.sidebar-nav {
    padding: 20px 0;
    flex: 1;
}

.nav-item {
    margin-bottom: 5px;
}

.nav-link {
    display: flex;
    align-items: center;
    padding: 12px 20px;
    color: white !important;
    text-decoration: none;
    transition: all 0.3s ease;
    position: relative;
    border-radius: 0;
}

.nav-link:hover {
    background: rgba(255, 255, 255, 0.1);
    color: white !important;
    transform: translateX(5px);
}

.nav-link.active {
    background: linear-gradient(135deg, rgba(6, 214, 160, 0.2) 0%, rgba(17, 138, 178, 0.2) 100%);
    color: white !important;
    border-right: 3px solid #06d6a0;
}

.nav-link.active .nav-indicator {
    background: #06d6a0;
    box-shadow: 0 0 15px rgba(6, 214, 160, 0.5);
}

.nav-icon {
    width: 20px;
    margin-right: 12px;
    text-align: center;
    font-size: 1.1rem;
}

.nav-text {
    flex: 1;
    font-weight: 500;
}

.nav-badge {
    background: rgba(255, 255, 255, 0.2);
    color: white;
    font-size: 0.7rem;
    padding: 2px 8px;
    border-radius: 10px;
    margin-left: 8px;
}

.nav-indicator {
    width: 6px;
    height: 6px;
    background: transparent;
    border-radius: 50%;
    margin-left: 10px;
    transition: all 0.3s ease;
}

.nav-divider hr {
    border-color: rgba(255, 255, 255, 0.1);
    margin: 15px 20px;
}

.sidebar-footer {
    padding: 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    background: rgba(0, 0, 0, 0.2);
}

.system-status {
    display: flex;
    align-items: center;
    color: rgba(255, 255, 255, 0.8);
    margin-bottom: 8px;
}

.version-info {
    text-align: center;
    color: rgba(255, 255, 255, 0.5);
}

/* Mobile Styles */
.sidebar-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 999;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
}

.sidebar-overlay.show {
    opacity: 1;
    visibility: visible;
}

.mobile-topbar {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 60px;
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
    color: white;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 20px;
    z-index: 998;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.mobile-avatar {
    width: 35px;
    height: 35px;
    background: linear-gradient(135deg, #06d6a0 0%, #118ab2 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 600;
    font-size: 0.9rem;
}

/* Main Content Offset */
.main-content {
    margin-left: 280px;
    transition: all 0.3s ease;
}

/* Responsive */
@media (max-width: 991.98px) {
    .sidebar {
        transform: translateX(-100%);
    }
    
    .sidebar.show {
        transform: translateX(0);
    }
    
    .main-content {
        margin-left: 0;
        padding-top: 60px;
    }
}

/* Scrollbar Styling */
.sidebar::-webkit-scrollbar {
    width: 6px;
}

.sidebar::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.1);
}

.sidebar::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.3);
    border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.5);
}
</style>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    
    sidebar.classList.toggle('show');
    overlay.classList.toggle('show');
}

// Auto-close sidebar on mobile when clicking nav links
document.querySelectorAll('.sidebar .nav-link').forEach(link => {
    link.addEventListener('click', () => {
        if (window.innerWidth < 992) {
            toggleSidebar();
        }
    });
});

// Close sidebar when window is resized to desktop
window.addEventListener('resize', () => {
    if (window.innerWidth >= 992) {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.querySelector('.sidebar-overlay');
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
    }
});
</script>
