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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $category = $_POST['category'] ?? '';
    $eventDate = $_POST['event_date'] ?? '';
    $eventTime = $_POST['event_time'] ?? '';
    $location = $_POST['location'] ?? '';
    $maxParticipants = $_POST['max_participants'] ?? '';
    $registrationDeadline = $_POST['registration_deadline'] ?? '';
    $status = $_POST['status'] ?? 'upcoming';
    
    // Validation
    if (empty($title) || empty($description) || empty($category) || empty($eventDate) || 
        empty($eventTime) || empty($location) || empty($maxParticipants)) {
        $error = 'Please fill in all required fields';
    } elseif (!is_numeric($maxParticipants) || $maxParticipants <= 0) {
        $error = 'Maximum participants must be a positive number';
    } elseif (strtotime($eventDate) < strtotime(date('Y-m-d'))) {
        $error = 'Event date cannot be in the past';
    } else {
        $data = [
            'title' => $title,
            'description' => $description,
            'category' => $category,
            'event_date' => $eventDate,
            'event_time' => $eventTime,
            'location' => $location,
            'max_participants' => (int)$maxParticipants,
            'registration_deadline' => $registrationDeadline ?: $eventDate,
            'status' => $status,
            'created_by' => $_SESSION['user_id']
        ];
        
        $result = $eventController->createEvent($data);
        
        if ($result['success']) {
            $success = 'Event created successfully!';
            // Clear form data
            $_POST = [];
        } else {
            $error = $result['message'];
        }
    }
}

// Get categories for dropdown
$categories = ['conference', 'workshop', 'seminar', 'meeting', 'other'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Event - Admin Panel</title>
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
                            <i class="fas fa-calendar-plus me-2"></i>Add New Event
                        </h1>
                        <p class="mb-0 text-white-50">Create a new event for registration</p>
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
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-alt me-2"></i>Event Information
                        </h5>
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
                                               value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required>
                                        <div class="invalid-feedback">Please provide a valid event title.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="description" class="form-label">
                                            <i class="fas fa-align-left me-1"></i>Description *
                                        </label>
                                        <textarea class="form-control" id="description" name="description" 
                                                  rows="4" required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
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
                                                                <?php echo ($_POST['category'] ?? '') === $cat ? 'selected' : ''; ?>>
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
                                                    <option value="active" <?php echo ($_POST['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>
                                                        Active (Open for Registration)
                                                    </option>
                                                    <option value="postponed" <?php echo ($_POST['status'] ?? '') === 'postponed' ? 'selected' : ''; ?>>
                                                        Postponed
                                                    </option>
                                                    <option value="cancelled" <?php echo ($_POST['status'] ?? '') === 'cancelled' ? 'selected' : ''; ?>>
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
                                               value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>" required>
                                        <div class="form-text">Venue or online platform details</div>
                                        <div class="invalid-feedback">Please provide the event location.</div>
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
                                               value="<?php echo htmlspecialchars($_POST['event_date'] ?? ''); ?>" 
                                               min="<?php echo date('Y-m-d'); ?>" required>
                                        <div class="invalid-feedback">Please select a valid event date.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="event_time" class="form-label">
                                            <i class="fas fa-clock me-1"></i>Event Time *
                                        </label>
                                        <input type="time" class="form-control" id="event_time" name="event_time" 
                                               value="<?php echo htmlspecialchars($_POST['event_time'] ?? ''); ?>" required>
                                        <div class="invalid-feedback">Please select the event time.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="registration_deadline" class="form-label">
                                            <i class="fas fa-calendar-times me-1"></i>Registration Deadline
                                        </label>
                                        <input type="date" class="form-control" id="registration_deadline" name="registration_deadline" 
                                               value="<?php echo htmlspecialchars($_POST['registration_deadline'] ?? ''); ?>" 
                                               min="<?php echo date('Y-m-d'); ?>">
                                        <div class="form-text">Leave empty to use event date</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="max_participants" class="form-label">
                                            <i class="fas fa-users me-1"></i>Max Participants *
                                        </label>
                                        <input type="number" class="form-control" id="max_participants" name="max_participants" 
                                               value="<?php echo htmlspecialchars($_POST['max_participants'] ?? ''); ?>" 
                                               min="1" required>
                                        <div class="form-text">Maximum number of registrations</div>
                                        <div class="invalid-feedback">Please provide a valid number of participants.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="ticket_price" class="form-label">
                                            <i class="fas fa-dollar-sign me-1"></i>Ticket Price
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rs.</span>
                                            <input type="number" class="form-control" id="ticket_price" name="ticket_price" 
                                                   value="<?php echo htmlspecialchars($_POST['ticket_price'] ?? '0'); ?>" 
                                                   min="0" step="0.01">
                                        </div>
                                        <div class="form-text">Enter 0 for free events</div>
                                    </div>

                                    <!-- Event Preview Card -->
                                    <div class="card bg-light border-0 mt-4">
                                        <div class="card-header bg-transparent border-0">
                                            <h6 class="mb-0 text-muted">
                                                <i class="fas fa-eye me-1"></i>Preview
                                            </h6>
                                        </div>
                                        <div class="card-body p-3">
                                            <div class="text-center">
                                                <i class="fas fa-calendar-alt fa-2x text-primary mb-2"></i>
                                                <p class="small mb-1">Your event will appear in the events listing once created</p>
                                                <span class="badge bg-primary">New Event</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr>

                            <div class="row">
                                <div class="col-12">
                                    <div class="d-flex justify-content-between">
                                        <a href="events.php" class="btn btn-outline-secondary">
                                            <i class="fas fa-times me-2"></i>Cancel
                                        </a>
                                        <div>
                                            <button type="button" class="btn btn-outline-info me-2" data-bs-toggle="modal" data-bs-target="#previewModal">
                                                <i class="fas fa-eye me-2"></i>Preview Event
                                            </button>
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-calendar-plus me-2"></i>Create Event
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

    <!-- Preview Modal -->
    <div class="modal fade" id="previewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-eye me-2"></i>Event Preview
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="card border-0">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-8">
                                    <h4 id="preview-title" class="card-title">Event Title</h4>
                                    <p id="preview-description" class="card-text">Event description will appear here...</p>
                                    <div class="mt-3">
                                        <span class="badge bg-secondary me-2" id="preview-category">Category</span>
                                        <span class="badge bg-primary" id="preview-status">Status</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="border-start ps-3">
                                        <h6 class="text-muted">Event Details</h6>
                                        <p class="mb-2">
                                            <i class="fas fa-calendar text-primary me-2"></i>
                                            <span id="preview-date">Date</span>
                                        </p>
                                        <p class="mb-2">
                                            <i class="fas fa-clock text-primary me-2"></i>
                                            <span id="preview-time">Time</span>
                                        </p>
                                        <p class="mb-2">
                                            <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                            <span id="preview-location">Location</span>
                                        </p>
                                        <p class="mb-0">
                                            <i class="fas fa-users text-primary me-2"></i>
                                            <span id="preview-participants">Max Participants</span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        // Live preview update
        function updatePreview() {
            document.getElementById('preview-title').textContent = 
                document.getElementById('title').value || 'Event Title';
            document.getElementById('preview-description').textContent = 
                document.getElementById('description').value || 'Event description will appear here...';
            document.getElementById('preview-category').textContent = 
                document.getElementById('category').value || 'Category';
            document.getElementById('preview-status').textContent = 
                document.getElementById('status').value || 'Status';
            
            const eventDate = document.getElementById('event_date').value;
            document.getElementById('preview-date').textContent = 
                eventDate ? new Date(eventDate).toLocaleDateString() : 'Date';
            
            document.getElementById('preview-time').textContent = 
                document.getElementById('event_time').value || 'Time';
            document.getElementById('preview-location').textContent = 
                document.getElementById('location').value || 'Location';
            document.getElementById('preview-participants').textContent = 
                document.getElementById('max_participants').value || 'Max Participants';
        }

        // Add event listeners for live preview
        ['title', 'description', 'category', 'status', 'event_date', 'event_time', 'location', 'max_participants'].forEach(field => {
            document.getElementById(field).addEventListener('input', updatePreview);
        });

        // Auto-set registration deadline
        document.getElementById('event_date').addEventListener('change', function() {
            const registrationDeadline = document.getElementById('registration_deadline');
            if (!registrationDeadline.value) {
                registrationDeadline.value = this.value;
            }
        });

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

        // Initialize preview
        updatePreview();
    </script>
    </div> <!-- End main-content -->
</body>
</html>
</html>
