<?php
require_once '../classes/Database.php';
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

// Get statistics for reports
$totalUsersResult = $userController->getAllUsers();
$totalUsers = $totalUsersResult['success'] ? count($totalUsersResult['users']) : 0;

$totalEventsResult = $eventController->getAllEvents();
$totalEvents = $totalEventsResult['success'] ? count($totalEventsResult['events']) : 0;

// Get active users count
$query = "SELECT COUNT(*) as count FROM users WHERE is_active = 1";
$stmt = $db->query($query);
$activeUsers = $stmt->fetch()['count'];

// Get events by category
$query = "SELECT category, COUNT(*) as count FROM events GROUP BY category";
$stmt = $db->query($query);
$eventsByCategory = $stmt->fetchAll();

// Get events by status
$query = "SELECT status, COUNT(*) as count FROM events GROUP BY status";
$stmt = $db->query($query);
$eventsByStatus = $stmt->fetchAll();

// Get recent registrations
$query = "SELECT COUNT(*) as count FROM event_registrations WHERE status = 'confirmed'";
$stmt = $db->query($query);
$totalRegistrations = $stmt->fetch()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Include Sidebar Navigation -->
    <?php include 'components/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="main-content">
        <!-- Page Header -->
        <section class="bg-gradient-primary text-white py-4">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-lg-8">
                        <h1 class="h3 mb-0">
                            <i class="fas fa-chart-bar me-2"></i>Reports & Analytics
                        </h1>
                        <p class="mb-0 text-white-50">System insights and performance metrics</p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <button class="btn btn-light" onclick="window.print()">
                            <i class="fas fa-print me-2"></i>Print Report
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Content -->
        <div class="container-fluid py-4">
            <!-- Summary Cards -->
            <div class="row g-4 mb-4">
                <div class="col-lg-3 col-md-6">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-users fa-2x"></i>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <div class="h3 mb-0"><?php echo $totalUsers; ?></div>
                                    <div>Total Users</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-calendar-check fa-2x"></i>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <div class="h3 mb-0"><?php echo $totalEvents; ?></div>
                                    <div>Total Events</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-user-check fa-2x"></i>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <div class="h3 mb-0"><?php echo $activeUsers; ?></div>
                                    <div>Active Users</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-ticket-alt fa-2x"></i>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <div class="h3 mb-0"><?php echo $totalRegistrations; ?></div>
                                    <div>Registrations</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row g-4 mb-4">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-chart-pie me-2"></i>Events by Category
                            </h5>
                        </div>
                        <div class="card-body">
                            <canvas id="categoryChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-chart-bar me-2"></i>Events by Status
                            </h5>
                        </div>
                        <div class="card-body">
                            <canvas id="statusChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Data Tables -->
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-table me-2"></i>Category Breakdown
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Category</th>
                                            <th>Count</th>
                                            <th>Percentage</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($eventsByCategory as $category): ?>
                                            <tr>
                                                <td><?php echo ucfirst($category['category']); ?></td>
                                                <td><?php echo $category['count']; ?></td>
                                                <td>
                                                    <?php 
                                                    $percentage = $totalEvents > 0 ? round(($category['count'] / $totalEvents) * 100, 1) : 0;
                                                    echo $percentage . '%';
                                                    ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-table me-2"></i>Status Breakdown
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Status</th>
                                            <th>Count</th>
                                            <th>Percentage</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($eventsByStatus as $status): ?>
                                            <tr>
                                                <td>
                                                    <?php
                                                    $badgeClass = 'secondary';
                                                    switch ($status['status']) {
                                                        case 'active': $badgeClass = 'success'; break;
                                                        case 'cancelled': $badgeClass = 'danger'; break;
                                                        case 'completed': $badgeClass = 'primary'; break;
                                                        case 'postponed': $badgeClass = 'warning'; break;
                                                    }
                                                    ?>
                                                    <span class="badge bg-<?php echo $badgeClass; ?>">
                                                        <?php echo ucfirst($status['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $status['count']; ?></td>
                                                <td>
                                                    <?php 
                                                    $percentage = $totalEvents > 0 ? round(($status['count'] / $totalEvents) * 100, 1) : 0;
                                                    echo $percentage . '%';
                                                    ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div> <!-- End main-content -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Category Chart
        const categoryData = <?php echo json_encode($eventsByCategory); ?>;
        const categoryLabels = categoryData.map(item => item.category.charAt(0).toUpperCase() + item.category.slice(1));
        const categoryCounts = categoryData.map(item => item.count);

        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        new Chart(categoryCtx, {
            type: 'pie',
            data: {
                labels: categoryLabels,
                datasets: [{
                    data: categoryCounts,
                    backgroundColor: [
                        '#FF6384',
                        '#36A2EB',
                        '#FFCE56',
                        '#4BC0C0',
                        '#9966FF',
                        '#FF9F40'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Status Chart
        const statusData = <?php echo json_encode($eventsByStatus); ?>;
        const statusLabels = statusData.map(item => item.status.charAt(0).toUpperCase() + item.status.slice(1));
        const statusCounts = statusData.map(item => item.count);

        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'bar',
            data: {
                labels: statusLabels,
                datasets: [{
                    label: 'Events',
                    data: statusCounts,
                    backgroundColor: [
                        '#28a745',
                        '#dc3545',
                        '#007bff',
                        '#ffc107'
                    ]
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    </script>
</body>
</html>
