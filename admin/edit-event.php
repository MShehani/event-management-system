<?php
require_once '../controllers/EventController.php';

// Check admin authentication
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$eventController = new EventController();
$error = '';
$success = '';
$eventId = $_GET['id'] ?? '';

if (empty($eventId)) {
    header('Location: events.php');
    exit();
}

// Get event data
$eventResult = $eventController->getEvent($eventId);
if (!$eventResult['success']) {
    $_SESSION['error'] = 'Event not found';
    header('Location: events.php');
    exit();
}

$event = $eventResult['event'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $category = trim(strtolower($_POST['category'] ?? ''));
    $eventDate = $_POST['event_date'] ?? '';
    $eventTime = $_POST['event_time'] ?? '';
    $location = $_POST['location'] ?? '';
    $maxParticipants = $_POST['max_attendees'] ?? '';
    $status = $_POST['status'] ?? 'upcoming';
    
    // Validation
    $allowedCategories = ['conference', 'workshop', 'seminar', 'party', 'meeting', 'other'];
    
    if (empty($title) || empty($description) || empty($category) || empty($eventDate) || 
        empty($eventTime) || empty($location) || empty($maxParticipants)) {
        $error = 'Please fill in all required fields';
    } elseif (!in_array($category, $allowedCategories)) {
        $error = 'Invalid category. Allowed: ' . implode(', ', $allowedCategories);
    } elseif (!is_numeric($maxParticipants) || $maxParticipants <= 0) {
        $error = 'Maximum attendees must be a positive number';
    } else {
        $updateData = [
            'title' => $title,
            'description' => $description,
            'category' => $category,
            'event_date' => $eventDate,
            'event_time' => $eventTime,
            'location' => $location,
            'max_attendees' => (int)$maxParticipants,
            'status' => $status
        ];
        
        $result = $eventController->updateEvent($eventId, $updateData, $_SESSION['user_id']);
        
        if ($result['success']) {
            $success = 'Event updated successfully!';
            // Refresh event data
            $eventResult = $eventController->getEvent($eventId);
            $event = $eventResult['event'];
        } else {
            $error = $result['message'];
        }
    }
}

// Get categories for dropdown
$categories = ['Conference', 'Workshop', 'Seminar', 'Networking', 'Training', 'Social', 'Other'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Event - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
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
                            <i class="fas fa-calendar-edit me-2"></i>Edit Event
                    </h1>
                    <p class="mb-0 text-white-50">Update event information and settings</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="events.php" class="btn btn-light">
                        <i class="fas fa-arrow-left me-2"></i>Back to Events
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Content -->
    <div class="container-fluid py-4">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card shadow-sm">
                    <div class="card-header bg-white border-0">
                        <div class="row align-items-center">
                            <div class="col">
                                <h5 class="mb-0">
                                    <i class="fas fa-calendar-alt me-2"></i>Event Information
                                </h5>
                            </div>
                            <div class="col-auto">
                                <span class="badge bg-<?php 
                                    echo $event['status'] === 'upcoming' ? 'primary' : 
                                        ($event['status'] === 'open' ? 'success' : 
                                        ($event['status'] === 'closed' ? 'warning' : 'secondary')); 
                                ?>">
                                    <?php echo ucfirst($event['status']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" class="needs-validation" novalidate>
                            <div class="row">
                                <!-- Basic Information -->
                                <div class="col-md-8">
                                    <h6 class="text-muted mb-3">Basic Information</h6>
                                    
                                    <div class="mb-3">
                                        <label for="title" class="form-label">
                                            <i class="fas fa-heading me-1"></i>Event Title *
                                        </label>
                                        <input type="text" class="form-control" id="title" name="title" 
                                               value="<?php echo htmlspecialchars($event['title']); ?>" required>
                                        <div class="invalid-feedback">Please provide a valid event title.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="description" class="form-label">
                                            <i class="fas fa-align-left me-1"></i>Description *
                                        </label>
                                        <textarea class="form-control" id="description" name="description" 
                                                  rows="4" required><?php echo htmlspecialchars($event['description']); ?></textarea>
                                        <div class="form-text">Provide a detailed description of the event</div>
                                        <div class="invalid-feedback">Please provide an event description.</div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="category" class="form-label">
                                                    <i class="fas fa-tags me-1"></i>Category *
                                                </label>
                                                <select class="form-select" id="category" name="category" required>
                                                    <option value="">Select Category</option>
                                                    <?php foreach ($categories as $cat): ?>
                                                        <option value="<?php echo $cat; ?>" 
                                                                <?php echo $event['category'] === $cat ? 'selected' : ''; ?>>
                                                            <?php echo $cat; ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <div class="invalid-feedback">Please select a category.</div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="status" class="form-label">
                                                    <i class="fas fa-flag me-1"></i>Status *
                                                </label>
                                                <select class="form-select" id="status" name="status" required>
                                                    <option value="upcoming" <?php echo $event['status'] === 'upcoming' ? 'selected' : ''; ?>>
                                                        Upcoming
                                                    </option>
                                                    <option value="open" <?php echo $event['status'] === 'open' ? 'selected' : ''; ?>>
                                                        Open for Registration
                                                    </option>
                                                    <option value="closed" <?php echo $event['status'] === 'closed' ? 'selected' : ''; ?>>
                                                        Registration Closed
                                                    </option>
                                                    <option value="completed" <?php echo $event['status'] === 'completed' ? 'selected' : ''; ?>>
                                                        Completed
                                                    </option>
                                                    <option value="cancelled" <?php echo $event['status'] === 'cancelled' ? 'selected' : ''; ?>>
                                                        Cancelled
                                                    </option>
                                                </select>
                                                <div class="invalid-feedback">Please select a status.</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="location" class="form-label">
                                            <i class="fas fa-map-marker-alt me-1"></i>Location *
                                        </label>
                                        <input type="text" class="form-control" id="location" name="location" 
                                               value="<?php echo htmlspecialchars($event['location']); ?>" required>
                                        <div class="form-text">Venue or online platform details</div>
                                        <div class="invalid-feedback">Please provide the event location.</div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">
                                                    <i class="fas fa-calendar me-1"></i>Created Date
                                                </label>
                                                <input type="text" class="form-control" 
                                                       value="<?php echo date('F j, Y g:i A', strtotime($event['created_at'])); ?>" 
                                                       readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">
                                                    <i class="fas fa-user me-1"></i>Created By
                                                </label>
                                                <input type="text" class="form-control" 
                                                       value="Admin User" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Date & Time Information -->
                                <div class="col-md-4">
                                    <h6 class="text-muted mb-3">Date & Time Details</h6>
                                    
                                    <div class="mb-3">
                                        <label for="event_date" class="form-label">
                                            <i class="fas fa-calendar me-1"></i>Event Date *
                                        </label>
                                        <input type="date" class="form-control" id="event_date" name="event_date" 
                                               value="<?php echo $event['event_date']; ?>" required>
                                        <div class="invalid-feedback">Please select a valid event date.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="event_time" class="form-label">
                                            <i class="fas fa-clock me-1"></i>Event Time *
                                        </label>
                                        <input type="time" class="form-control" id="event_time" name="event_time" 
                                               value="<?php echo date('H:i', strtotime($event['event_time'])); ?>" required>
                                        <div class="invalid-feedback">Please select the event time.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="max_attendees" class="form-label">
                                            <i class="fas fa-users me-1"></i>Max Attendees *
                                        </label>
                                        <input type="number" class="form-control" id="max_attendees" name="max_attendees" 
                                               value="<?php echo $event['max_attendees'] ?? $event['max_participants'] ?? ''; ?>" min="1" required>
                                        <div class="form-text">Maximum number of registrations</div>
                                        <div class="invalid-feedback">Please provide a valid number of attendees.</div>
                                    </div>

                                    <!-- Registration Status Card -->
                                    <div class="card bg-light border-0 mt-4">
                                        <div class="card-header bg-transparent border-0">
                                            <h6 class="mb-0 text-muted">
                                                <i class="fas fa-chart-pie me-1"></i>Registration Status
                                            </h6>
                                        </div>
                                        <div class="card-body p-3">
                                            <?php 
                                            $registrationCount = $event['current_attendees'] ?? 0;
                                            $maxAttendees = $event['max_attendees'] ?? $event['max_participants'] ?? 0;
                                            $percentage = $maxAttendees > 0 ? 
                                                round(($registrationCount / $maxAttendees) * 100, 1) : 0;
                                            ?>
                                            <div class="d-flex justify-content-between mb-2">
                                                <span class="small">Registered:</span>
                                                <span class="small fw-bold"><?php echo $registrationCount; ?>/<?php echo $maxAttendees; ?></span>
                                            </div>
                                            <div class="progress mb-2" style="height: 8px;">
                                                <div class="progress-bar" style="width: <?php echo $percentage; ?>%"></div>
                                            </div>
                                            <div class="text-center">
                                                <small class="text-muted"><?php echo $percentage; ?>% Full</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr>

                            <div class="row">
                                <div class="col-12">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <a href="events.php" class="btn btn-outline-secondary">
                                                <i class="fas fa-times me-2"></i>Cancel
                                            </a>
                                            <a href="view-event.php?id=<?php echo $event['id']; ?>" class="btn btn-outline-info ms-2">
                                                <i class="fas fa-eye me-2"></i>View Details
                                            </a>
                                        </div>
                                        <div>
                                            <button type="button" class="btn btn-outline-warning me-2" data-bs-toggle="modal" data-bs-target="#registrationsModal">
                                                <i class="fas fa-users me-2"></i>View Registrations
                                            </button>
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i>Update Event
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Registrations Modal -->
    <div class="modal fade" id="registrationsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-users me-2"></i>Event Registrations
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php 
                    $registrations = $eventController->getEventRegistrations($eventId);
                    if (!empty($registrations)): 
                    ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Registration Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($registrations as $registration): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($registration['user_name']); ?></td>
                                            <td><?php echo htmlspecialchars($registration['user_email']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($registration['registered_at'])); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $registration['status'] === 'confirmed' ? 'success' : 'secondary'; ?>">
                                                    <?php echo ucfirst($registration['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Registrations Yet</h5>
                            <p class="text-muted">No one has registered for this event yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <?php if (!empty($registrations)): ?>
                        <button type="button" class="btn btn-primary" onclick="exportRegistrations()">
                            <i class="fas fa-download me-2"></i>Export List
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        // Export registrations function
        function exportRegistrations() {
            // Simple CSV export functionality
            const table = document.querySelector('#registrationsModal table');
            if (!table) return;
            
            let csv = [];
            const rows = table.querySelectorAll('tr');
            
            for (let i = 0; i < rows.length; i++) {
                const cols = rows[i].querySelectorAll('td, th');
                const csvRow = [];
                for (let j = 0; j < cols.length - 1; j++) { // Exclude last column (status)
                    csvRow.push('"' + cols[j].textContent.trim() + '"');
                }
                csv.push(csvRow.join(','));
            }
            
            const csvContent = csv.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'event_registrations.csv';
            a.click();
            window.URL.revokeObjectURL(url);
        }

        // Bootstrap form validation
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();
    </script>
    </div> <!-- End main-content -->
</body>
</html>
</html>
