<?php
// Simple status check
echo "✅ EMS System is working!<br>";
echo "PHP Version: " . PHP_VERSION . "<br>";
echo "Server: " . $_SERVER['SERVER_SOFTWARE'] . "<br>";
echo "Current Time: " . date('Y-m-d H:i:s') . "<br>";
echo "<br>";
echo "<a href='index.php'>Go to Main Page</a><br>";
echo "<a href='diagnostic.php'>Run Full Diagnostic</a><br>";
echo "<a href='setup_database.php'>Setup Database</a><br>";
?>
