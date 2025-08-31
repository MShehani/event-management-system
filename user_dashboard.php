<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}
?>

<h1>Welcome User <?php echo htmlspecialchars($_SESSION['username']); ?></h1>
<p>This is the user dashboard.</p>
<a href="logout.php">Logout</a>
