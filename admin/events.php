<?php
require_once '../classes/Database.php';
require_once '../controllers/EventController.php';

// Check admin authentication
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$eventController = new EventController();
$db = new Database();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $eventId = $_POST['event_id'] ?? '';
    
    switch ($action) {
        case 'delete':
            $result = $eventController->deleteEvent($eventId, $_SESSION['user_id']);
            if ($result['success']) {
                $successMessage = 'Event deleted successfully';
            } else {
                $errorMessage = $result['message'];
            }
            break;
            
        case 'update_status':
            $status = $_POST['status'] ?? '';
            $query = "UPDATE events SET status = ?, updated_at = NOW() WHERE id = ?";
            $stmt = $db->query($query, [$status, $eventId]);
            if ($stmt->rowCount() > 0) {
                $successMessage = 'Event status updated successfully';
            } else {
                $errorMessage = 'Failed to update event status';
            }
            break;
    }
}

// Get all events
$result = $eventController->getAllEvents();
$events = $result['success'] ? $result['events'] : [];

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$status = $_GET['status'] ?? '';

// Apply filters
if (!empty($search) || !empty($category) || !empty($status)) {
    $events = array_filter($events, function($event) use ($search, $category, $status) {
        $matchSearch = empty($search) || 
                      stripos($event['title'], $search) !== false || 
                      stripos($event['description'], $search) !== false;
        
        $matchCategory = empty($category) || $event['category'] === $category;
        $matchStatus = empty($status) || $event['status'] === $status;
        
        return $matchSearch && $matchCategory && $matchStatus;
    });
}

$categories = ['conference', 'workshop', 'seminar', 'party', 'meeting', 'other'];
$statuses = ['active', 'cancelled', 'completed', 'postponed'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Management - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Include Sidebar Navigation -->
    <?php include 'components/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="main-content">
        <!-- Compact Page Header -->
        <section class="hero-section text-white py-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #11998e 100%); border-radius: 0 0 15px 15px;">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-lg-8">
                        <div class="d-flex align-items-center">
                            <div class="icon-wrapper me-3" style="width: 45px; height: 45px; background: rgba(255,255,255,0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-calendar-check fa-lg"></i>
                            </div>
                            <div>
                                <h4 class="mb-1 fw-bold">Event Management</h4>
                                <p class="mb-0 text-white-75" style="font-size: 0.9rem;">Manage events with quick delete access</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="add-event.php" class="btn btn-light shadow-sm" style="border-radius: 10px; padding: 8px 16px; font-size: 0.9rem;">
                            <i class="fas fa-calendar-plus me-2"></i>Add Event
                        </a>
                    </div>
                </div>
            </div>
        </section>

    <!-- Content -->
    <div class="container-fluid py-4">
        <!-- Alerts -->
        <?php if (isset($successMessage)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($successMessage); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($errorMessage)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($errorMessage); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Compact Search and Filter -->
        <div class="card border-0 shadow-sm mb-3" style="border-radius: 15px; background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);">
            <div class="card-body p-3">
                <div class="row align-items-center mb-2">
                    <div class="col">
                        <h6 class="mb-0 text-primary fw-bold" style="font-size: 0.95rem;">
                            <i class="fas fa-filter me-2"></i>Search & Filter
                        </h6>
                    </div>
                    <div class="col-auto">
                        <span class="badge bg-primary text-white px-2 py-1" style="border-radius: 8px; font-size: 0.7rem;">
                            <i class="fas fa-chart-bar me-1"></i><?php echo count($events); ?>
                        </span>
                    </div>
                </div>
                <form method="GET" action="">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <input type="text" class="form-control form-control-sm" name="search" 
                                   placeholder="Search events..." 
                                   value="<?php echo htmlspecialchars($search); ?>"
                                   style="border-radius: 8px; font-size: 0.85rem;">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select form-select-sm" name="category" style="border-radius: 8px; font-size: 0.85rem;">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat; ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                                        <?php echo ucfirst($cat); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select form-select-sm" name="status" style="border-radius: 8px; font-size: 0.85rem;">
                                <option value="">All Status</option>
                                <?php foreach ($statuses as $stat): ?>
                                    <option value="<?php echo $stat; ?>" <?php echo $status === $stat ? 'selected' : ''; ?>>
                                        <?php echo ucfirst($stat); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100" style="border-radius: 8px; font-size: 0.85rem;">
                                <i class="fas fa-search me-1"></i>Filter
                            </button>
                        </div>
                        <div class="col-md-2">
                            <?php if (!empty($search) || !empty($category) || !empty($status)): ?>
                                <a href="events.php" class="btn btn-outline-secondary btn-sm w-100" style="border-radius: 8px; font-size: 0.85rem;">
                                    <i class="fas fa-times me-1"></i>Clear
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Compact Events Grid -->
        <div class="row g-3">
            <?php if (!empty($events)): ?>
                <?php foreach ($events as $event): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <div class="card h-100 border-0 shadow-sm event-card" style="border-radius: 15px; transition: all 0.3s ease; background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);">
                            <!-- Compact Card Header -->
                            <div class="card-header border-0 bg-transparent p-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <?php
                                    $categoryColors = [
                                        'conference' => 'linear-gradient(135deg, #3b82f6 0%, #1e40af 100%)',
                                        'workshop' => 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)',
                                        'seminar' => 'linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%)',
                                        'party' => 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)',
                                        'meeting' => 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                                        'other' => 'linear-gradient(135deg, #6b7280 0%, #4b5563 100%)'
                                    ];
                                    $categoryGradient = $categoryColors[$event['category']] ?? $categoryColors['other'];
                                    ?>
                                    <span class="badge text-white px-2 py-1 fw-semibold" style="background: <?php echo $categoryGradient; ?>; border-radius: 8px; font-size: 0.7rem;">
                                        <i class="fas fa-tag me-1"></i><?php echo ucfirst($event['category']); ?>
                                    </span>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-danger rounded-pill" 
                                                onclick="deleteEvent(<?php echo $event['id']; ?>, '<?php echo htmlspecialchars($event['title']); ?>')"
                                                title="Delete Event"
                                                style="width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); border: none; box-shadow: 0 3px 6px rgba(239, 68, 68, 0.3);">
                                            <i class="fas fa-trash text-white" style="font-size: 0.8rem;"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>                            
                            <!-- Compact Card Body -->
                            <div class="card-body p-3">
                                <h6 class="card-title fw-bold text-dark mb-2" style="font-size: 1rem; line-height: 1.3;">
                                    <?php echo htmlspecialchars($event['title']); ?>
                                </h6>
                                <p class="card-text text-muted mb-2" style="font-size: 0.85rem; line-height: 1.4;">
                                    <?php echo htmlspecialchars(substr($event['description'] ?? '', 0, 60)) . '...'; ?>
                                </p>
                                
                                <!-- Compact Event Info -->
                                <div class="event-info mb-2">
                                    <div class="d-flex align-items-center mb-1">
                                        <i class="fas fa-calendar text-primary me-2" style="font-size: 0.75rem; width: 12px;"></i>
                                        <small class="text-dark fw-medium" style="font-size: 0.8rem;">
                                            <?php echo date('M d, Y', strtotime($event['event_date'])); ?>
                                        </small>
                                    </div>
                                    <div class="d-flex align-items-center mb-1">
                                        <i class="fas fa-clock text-success me-2" style="font-size: 0.75rem; width: 12px;"></i>
                                        <small class="text-dark fw-medium" style="font-size: 0.8rem;">
                                            <?php echo date('g:i A', strtotime($event['event_time'])); ?>
                                        </small>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-map-marker-alt text-warning me-2" style="font-size: 0.75rem; width: 12px;"></i>
                                        <small class="text-dark fw-medium" style="font-size: 0.8rem;">
                                            <?php echo htmlspecialchars(substr($event['location'] ?? '', 0, 25)) . (strlen($event['location'] ?? '') > 25 ? '...' : ''); ?>
                                        </small>
                                    </div>
                                </div>
                                
                                <!-- Compact Stats -->
                                <div class="row g-1 mb-2">
                                    <div class="col-6">
                                        <div class="text-center p-2" style="background: linear-gradient(135deg, #f0f4ff 0%, #e0e7ff 100%); border-radius: 8px; border: 1px solid #c7d2fe;">
                                            <div class="fw-bold text-primary" style="font-size: 0.85rem;">
                                                <?php echo $event['current_attendees'] . '/' . $event['max_attendees']; ?>
                                            </div>
                                            <div class="text-muted" style="font-size: 0.7rem;">Attendees</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-center p-2" style="background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); border-radius: 8px; border: 1px solid #a7f3d0;">
                                            <div class="fw-bold text-success" style="font-size: 0.85rem;">
                                                <?php echo $event['ticket_price'] > 0 ? '$' . number_format($event['ticket_price'], 2) : 'Free'; ?>
                                            </div>
                                            <div class="text-muted" style="font-size: 0.7rem;">Price</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Compact Status Badge -->
                                <?php
                                $statusStyles = [
                                    'active' => 'background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%); color: white;',
                                    'cancelled' => 'background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: white;',
                                    'completed' => 'background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white;',
                                    'postponed' => 'background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white;'
                                ];
                                $statusStyle = $statusStyles[$event['status']] ?? $statusStyles['active'];
                                ?>
                                <div class="text-center">
                                    <span class="badge px-2 py-1 fw-semibold" style="<?php echo $statusStyle; ?> border-radius: 8px; font-size: 0.75rem;">
                                        <i class="fas fa-circle me-1" style="font-size: 0.5rem;"></i>
                                        <?php echo ucfirst($event['status']); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <!-- Compact Card Footer -->
                            <div class="card-footer border-0 bg-transparent pt-0 pb-2">
                                <div class="d-flex justify-content-center p-2" style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border-radius: 8px;">
                                    <form method="POST" action="" class="d-inline">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                        <select name="status" class="form-select form-select-sm border-0 fw-medium text-center" 
                                                onchange="this.form.submit()" 
                                                title="Quick Status Change"
                                                style="width: 100px; font-size: 0.75rem; background: white; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                                            <?php foreach ($statuses as $stat): ?>
                                                <option value="<?php echo $stat; ?>" <?php echo $event['status'] === $stat ? 'selected' : ''; ?>>
                                                    <?php echo ucfirst($stat); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="text-center py-5">
                        <div class="empty-state-container" style="max-width: 400px; margin: 0 auto;">
                            <div class="empty-state-icon mb-4" style="width: 120px; height: 120px; background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); border-radius: 50%; margin: 0 auto; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-calendar-times fa-3x text-muted"></i>
                            </div>
                            <h4 class="text-dark fw-bold mb-3">No Events Found</h4>
                            <p class="text-muted mb-4" style="line-height: 1.6;">
                                <?php if (!empty($search) || !empty($category) || !empty($status)): ?>
                                    No events match your current search criteria. Try adjusting your filters or search terms.
                                <?php else: ?>
                                    No events have been created yet. Start by creating your first event to get things rolling!
                                <?php endif; ?>
                            </p>
                            <div class="d-flex gap-2 justify-content-center">
                                <a href="add-event.php" class="btn btn-primary btn-lg shadow-lg" style="border-radius: 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; padding: 12px 24px;">
                                    <i class="fas fa-calendar-plus me-2"></i>Create First Event
                                </a>
                                <?php if (!empty($search) || !empty($category) || !empty($status)): ?>
                                    <a href="events.php" class="btn btn-outline-secondary btn-lg" style="border-radius: 12px; padding: 12px 24px;">
                                        <i class="fas fa-times me-2"></i>Clear Filters
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modern Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header border-0 pb-0">
                    <div class="d-flex align-items-center">
                        <div class="icon-wrapper me-3" style="width: 50px; height: 50px; background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%); border-radius: 15px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-exclamation-triangle text-danger fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="modal-title mb-0 fw-bold text-dark">Confirm Deletion</h5>
                            <small class="text-muted">This action cannot be undone</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" style="background-size: 1.2em;"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <p class="text-dark mb-3" style="line-height: 1.6;">
                        Are you sure you want to delete the event <strong id="deleteEventTitle" class="text-primary"></strong>?
                    </p>
                    <div class="alert alert-warning border-0" style="background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border-radius: 12px;">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-shield-alt text-warning me-2"></i>
                            <small class="text-warning-dark mb-0">
                                This action will permanently delete all event data and registrations.
                            </small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light btn-lg" data-bs-dismiss="modal" style="border-radius: 12px; padding: 8px 20px;">
                        <i class="fas fa-times me-2"></i>Cancel
                    </button>
                    <form method="POST" action="" id="deleteForm" class="d-inline">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="event_id" id="deleteEventId">
                        <button type="submit" class="btn btn-danger btn-lg shadow-lg" style="border-radius: 12px; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); border: none; padding: 8px 20px;">
                            <i class="fas fa-trash me-2"></i>Delete Event
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    </div> <!-- End main-content -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        function deleteEvent(eventId, eventTitle) {
            document.getElementById('deleteEventId').value = eventId;
            document.getElementById('deleteEventTitle').textContent = eventTitle;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }

        // Modern Animation and Interaction Effects
        document.addEventListener('DOMContentLoaded', function() {
            // Card hover animations
            const eventCards = document.querySelectorAll('.event-card');
            eventCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px) scale(1.02)';
                    this.style.boxShadow = '0 20px 40px rgba(0,0,0,0.15)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                    this.style.boxShadow = '0 10px 25px rgba(0,0,0,0.1)';
                });
            });

            // Action button hover effects
            const actionButtons = document.querySelectorAll('.action-buttons .btn');
            actionButtons.forEach(btn => {
                btn.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.1)';
                });
                
                btn.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                });
            });

            // Smooth scroll for page navigation
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });

            // Add loading animation for status changes
            const statusSelects = document.querySelectorAll('select[name="status"]');
            statusSelects.forEach(select => {
                select.addEventListener('change', function() {
                    const spinner = document.createElement('div');
                    spinner.innerHTML = '<i class="fas fa-spinner fa-spin text-primary"></i>';
                    spinner.style.cssText = 'position: absolute; right: 10px; top: 50%; transform: translateY(-50%);';
                    this.parentElement.style.position = 'relative';
                    this.parentElement.appendChild(spinner);
                });
            });

            // Enhanced search input animation
            const searchInput = document.getElementById('searchInput');
            if (searchInput) {
                searchInput.addEventListener('focus', function() {
                    this.parentElement.style.transform = 'scale(1.02)';
                    this.style.borderColor = '#667eea';
                    this.style.boxShadow = '0 0 0 3px rgba(102, 126, 234, 0.1)';
                });
                
                searchInput.addEventListener('blur', function() {
                    this.parentElement.style.transform = 'scale(1)';
                    this.style.borderColor = '#e2e8f0';
                    this.style.boxShadow = 'none';
                });
            }

            // Page load animation
            const elements = document.querySelectorAll('.event-card, .card');
            elements.forEach((element, index) => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(30px)';
                setTimeout(() => {
                    element.style.transition = 'all 0.6s ease';
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });

        // Real-time event count update
        function updateEventCount() {
            const eventCards = document.querySelectorAll('.event-card');
            const countElement = document.querySelector('.text-primary.fw-bold');
            if (countElement) {
                countElement.textContent = eventCards.length;
            }
        }

        // Modern notification system
        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
            notification.style.cssText = `
                top: 20px; 
                right: 20px; 
                z-index: 9999; 
                border-radius: 12px; 
                box-shadow: 0 10px 25px rgba(0,0,0,0.15);
                border: none;
                backdrop-filter: blur(10px);
            `;
            notification.innerHTML = `
                <i class="fas fa-check-circle me-2"></i>${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 5000);
        }
    </script>
</body>
</html>
</body>
</html>
