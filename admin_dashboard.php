<?php
session_start();
require 'db.php';

// Check admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Total normal users (role = 'user')
$sql_users = "SELECT COUNT(*) as total_users FROM users WHERE role='user'";
$result_users = $conn->query($sql_users);
$total_users = 0;
if ($result_users) {
    $row = $result_users->fetch_assoc();
    $total_users = $row['total_users'];
}

// Total admins (role = 'admin')
$sql_admins = "SELECT COUNT(*) as total_admins FROM users WHERE role='admin'";
$result_admins = $conn->query($sql_admins);
$total_admins = 0;
if ($result_admins) {
    $row = $result_admins->fetch_assoc();
    $total_admins = $row['total_admins'];
}

// Total events
$sql_events_count = "SELECT COUNT(*) as total_events FROM events";
$result_events_count = $conn->query($sql_events_count);
$total_events = 0;
if ($result_events_count) {
    $row = $result_events_count->fetch_assoc();
    $total_events = $row['total_events'];
}

// Fetch events with usernames for calendar display
$sql_events = "
    SELECT e.name, e.date, u.username 
    FROM events e
    LEFT JOIN users u ON e.user_id = u.id
    ORDER BY e.date ASC
";
$events = [];
$result_events = $conn->query($sql_events);
if ($result_events) {
    while ($row = $result_events->fetch_assoc()) {
        // Prepare each event in FullCalendar's format
        $events[] = [
            'title' => $row['name'] . " (by " . $row['username'] . ")",
            'start' => $row['date'] // Assuming 'date' is in 'YYYY-MM-DD' format
        ];
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Admin Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet" />
<link rel="stylesheet" href="style.css" />
</head>
<body>
    
<header class="navbar">
  <div class="navbar-container">
    <ul class="nav-links">
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </div>
</header>
    <br><br><br><br><br>

<h1>Welcome Admin <?php echo htmlspecialchars($_SESSION['username']); ?></h1>
<p>This is the admin dashboard.</p>

<div class="stats">
  <div class="stat-box">
    <h2><?php echo $total_users; ?></h2>
    <p>Total Registered Users</p>
  </div>
  <div class="stat-box">
    <h2><?php echo $total_admins; ?></h2>
    <p>Total Registered Admins</p>
  </div>
  <div class="stat-box">
    <h2><?php echo $total_events; ?></h2>
    <p>Total Events</p>
  </div>
</div>

<div id="calendar"></div>


<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    // Pass PHP events array as JSON to JS
    var events = <?php echo json_encode($events); ?>;

    var calendar = new FullCalendar.Calendar(calendarEl, {
      initialView: 'dayGridMonth',
      height: 'auto',
      events: events
    });
    calendar.render();
  });
</script>

</body>
</html>
