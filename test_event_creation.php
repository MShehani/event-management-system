<?php
// Test database connection and event creation
require_once 'controllers/EventController.php';

// Start session for testing
session_start();
$_SESSION['user_id'] = 1; // Assuming admin user ID is 1
$_SESSION['user_type'] = 'admin';

echo "<h2>Testing Event Management System</h2>";

try {
    // Test database connection
    echo "<h3>1. Testing Database Connection</h3>";
    $db = new Database();
    $connection = $db->getConnection();
    echo "✅ Database connection successful!<br>";
    
    // Test event controller
    echo "<h3>2. Testing Event Controller</h3>";
    $eventController = new EventController();
    echo "✅ Event controller initialized!<br>";
    
    // Test event creation
    echo "<h3>3. Testing Event Creation</h3>";
    $testEventData = [
        'title' => 'Test Event - ' . date('Y-m-d H:i:s'),
        'description' => 'This is a test event to verify the system is working properly.',
        'event_date' => date('Y-m-d', strtotime('+7 days')),
        'event_time' => '14:00',
        'location' => 'Test Location, Room 101',
        'max_participants' => 50,
        'ticket_price' => 25.00,
        'category' => 'workshop',
        'status' => 'active',
        'created_by' => 1
    ];
    
    $result = $eventController->createEvent($testEventData);
    
    if ($result['success']) {
        echo "✅ Event created successfully! Event ID: " . $result['event_id'] . "<br>";
        
        // Test fetching the created event
        echo "<h3>4. Testing Event Retrieval</h3>";
        $eventResult = $eventController->getEvent($result['event_id']);
        if ($eventResult['success']) {
            echo "✅ Event retrieved successfully!<br>";
            echo "<strong>Event Details:</strong><br>";
            echo "Title: " . $eventResult['event']['title'] . "<br>";
            echo "Date: " . $eventResult['event']['event_date'] . "<br>";
            echo "Time: " . $eventResult['event']['event_time'] . "<br>";
            echo "Location: " . $eventResult['event']['location'] . "<br>";
        } else {
            echo "❌ Failed to retrieve event: " . $eventResult['message'] . "<br>";
        }
        
    } else {
        echo "❌ Failed to create event: " . $result['message'] . "<br>";
    }
    
    // Test getting all events
    echo "<h3>5. Testing Get All Events</h3>";
    $allEventsResult = $eventController->getAllEvents('active');
    if ($allEventsResult['success']) {
        echo "✅ Retrieved " . count($allEventsResult['events']) . " active events<br>";
    } else {
        echo "❌ Failed to get events: " . $allEventsResult['message'] . "<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    echo "Stack trace: " . $e->getTraceAsString() . "<br>";
}

echo "<br><a href='admin/add-event.php'>Go to Add Event Page</a><br>";
echo "<a href='admin/events.php'>Go to Admin Events Page</a><br>";
echo "<a href='events.php'>Go to Public Events Page</a>";
?>
