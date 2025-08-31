<?php
session_start();
require 'db.php'; // Your DB connection file

// Redirect to login if not logged in
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

class EventManager {
    private $conn;
    private $user_id;

    public function __construct($conn, $user_id) {
        $this->conn = $conn;
        $this->user_id = $user_id;
    }

    // Get all events for the logged-in user
    public function getEvents() {
        $sql = "SELECT * FROM events WHERE user_id = ? ORDER BY date ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $this->user_id);
        $stmt->execute();
        return $stmt->get_result();
    }

    // Add new event, returns success/error message
    public function addEvent($data) {
        $sql = "INSERT INTO events (name, date, time, venue, description, organizer, capacity, category, user_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssssssisi",
            $data['name'], $data['date'], $data['time'], $data['venue'],
            $data['description'], $data['organizer'], $data['capacity'],
            $data['category'], $this->user_id
        );
        if ($stmt->execute()) {
            $stmt->close();
            return ["success" => "Event added successfully!"];
        } else {
            $error = $stmt->error;
            $stmt->close();
            return ["error" => "Error adding event: $error"];
        }
    }

    // Delete event by ID (only if belongs to user)
    public function deleteEvent($id) {
        $sql = "DELETE FROM events WHERE id = ? AND user_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $id, $this->user_id);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        return $affected > 0;
    }

    // Get event by ID
    public function getEventById($id) {
        $sql = "SELECT * FROM events WHERE id = ? AND user_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $id, $this->user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $event = $result->fetch_assoc();
        $stmt->close();
        return $event;
    }

    // Update event by ID
    public function updateEvent($id, $data) {
        $sql = "UPDATE events SET name=?, date=?, time=?, venue=?, description=?, organizer=?, capacity=?, category=? WHERE id=? AND user_id=?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sssssssiii",
            $data['name'], $data['date'], $data['time'], $data['venue'],
            $data['description'], $data['organizer'], $data['capacity'],
            $data['category'], $id, $this->user_id
        );
        if ($stmt->execute()) {
            $affected = $stmt->affected_rows;
            $stmt->close();
            return $affected > 0;
        }
        $stmt->close();
        return false;
    }
}

$eventManager = new EventManager($conn, $_SESSION["id"]);

// Variables for form
$name = $date = $time = $venue = $description = $organizer = $capacity = $category = "";
$name_err = $date_err = $time_err = $venue_err = "";
$success_msg = $error_msg = "";
$edit_mode = false;
$edit_id = null;

// Handle Delete (GET parameter)
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    if ($eventManager->deleteEvent($del_id)) {
        $success_msg = "Event deleted successfully.";
    } else {
        $error_msg = "Failed to delete event or event not found.";
    }
}

// Handle Edit (GET parameter)
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $event = $eventManager->getEventById($edit_id);
    if ($event) {
        $edit_mode = true;
        $name = $event['name'];
        $date = $event['date'];
        $time = $event['time'];
        $venue = $event['venue'];
        $description = $event['description'];
        $organizer = $event['organizer'];
        $capacity = $event['capacity'];
        $category = $event['category'];
    } else {
        $error_msg = "Event not found.";
    }
}

// Handle form submission (Add or Update)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get data from POST safely
    $name = trim($_POST["name"]);
    $date = trim($_POST["date"]);
    $time = trim($_POST["time"]);
    $venue = trim($_POST["venue"]);
    $description = trim($_POST["description"]);
    $organizer = trim($_POST["organizer"]);
    $capacity = trim($_POST["capacity"]);
    $category = trim($_POST["category"]);
    $edit_id_post = isset($_POST['edit_id']) ? (int)$_POST['edit_id'] : null;

    // Validate required fields
    if (empty($name)) $name_err = "Please enter event name.";
    if (empty($date)) $date_err = "Please enter event date.";
    if (empty($time)) $time_err = "Please enter event time.";
    if (empty($venue)) $venue_err = "Please enter event venue.";

    if (empty($name_err) && empty($date_err) && empty($time_err) && empty($venue_err)) {
        $data = compact('name','date','time','venue','description','organizer','capacity','category');

        if ($edit_id_post) {
            // Update existing event
            if ($eventManager->updateEvent($edit_id_post, $data)) {
                $success_msg = "Event updated successfully!";
                $edit_mode = false;
                $edit_id = null;
                // Clear form fields
                $name = $date = $time = $venue = $description = $organizer = $capacity = $category = "";
            } else {
                $error_msg = "Failed to update event.";
            }
        } else {
            // Add new event
            $res = $eventManager->addEvent($data);
            if (isset($res['success'])) {
                $success_msg = $res['success'];
                // Clear form fields
                $name = $date = $time = $venue = $description = $organizer = $capacity = $category = "";
            } else {
                $error_msg = $res['error'];
            }
        }
    }
}

// Get all events to display
$events = $eventManager->getEvents();

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Home - Event Management</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>

<header class="navbar">
  <div class="navbar-container" style="display:flex; justify-content: space-between; align-items: center;">
    <div class="logo">🎉 EventSys</div>
    <ul class="nav-links">
      <li><a href="home.php">Home</a></li>
      <li><a href="about.php">About</a></li>
      <li><a href="contact.php">Contact Us</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </div>
</header>

<div class="container">
  <h2><?= $edit_mode ? "Update Event" : "Add New Event" ?></h2>

  <?php if ($success_msg): ?>
    <p class="success"><?= $success_msg ?></p>
  <?php endif; ?>

  <?php if ($error_msg): ?>
    <p class="error-msg"><?= $error_msg ?></p>
  <?php endif; ?>

  <form method="post" action="">
    <input type="hidden" name="edit_id" value="<?= $edit_mode ? $edit_id : '' ?>">

    <label>Event Name:</label>
    <input type="text" name="name" value="<?= htmlspecialchars($name) ?>">
    <span class="error"><?= $name_err ?></span>

    <label>Date:</label>
    <input type="date" name="date" value="<?= htmlspecialchars($date) ?>">
    <span class="error"><?= $date_err ?></span>

    <label>Time:</label>
    <input type="time" name="time" value="<?= htmlspecialchars($time) ?>">
    <span class="error"><?= $time_err ?></span>

    <label>Venue:</label>
    <input type="text" name="venue" value="<?= htmlspecialchars($venue) ?>">
    <span class="error"><?= $venue_err ?></span>

    <label>Description:</label>
    <textarea name="description"><?= htmlspecialchars($description) ?></textarea>

    <label>Organizer:</label>
    <input type="text" name="organizer" value="<?= htmlspecialchars($organizer) ?>">

    <label>Capacity:</label>
    <input type="number" name="capacity" value="<?= htmlspecialchars($capacity) ?>">

    <label>Category:</label>
    <input type="text" name="category" value="<?= htmlspecialchars($category) ?>">

    <input type="submit" value="<?= $edit_mode ? "Update Event" : "Add Event" ?>">
    <?php if ($edit_mode): ?>
      <a href="home.php" style="margin-left:10px; color:#571548; font-weight:bold;">Cancel Edit</a>
    <?php endif; ?>
  </form>

  <hr style="margin: 40px 0;">

  <h2>All Your Events</h2>
  <?php if ($events->num_rows > 0): ?>
    <table>
      <thead>
        <tr>
          <th>Name</th><th>Date</th><th>Time</th><th>Venue</th><th>Category</th><th>Capacity</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $events->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['date']) ?></td>
            <td><?= htmlspecialchars($row['time']) ?></td>
            <td><?= htmlspecialchars($row['venue']) ?></td>
            <td><?= htmlspecialchars($row['category']) ?></td>
            <td><?= htmlspecialchars($row['capacity']) ?></td>
            <td class="actions">
              <a href="?edit=<?= $row['id'] ?>">Edit</a> | 
              <a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Are you sure to delete this event?');">Delete</a>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p>You have no events. Add one above!</p>
  <?php endif; ?>
</div>

</body>
</html>
