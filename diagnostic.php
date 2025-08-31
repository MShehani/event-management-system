<?php
// Diagnostic page to check server configuration and file paths
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EMS - Server Diagnostic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .diagnostic-card { margin-bottom: 1rem; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .warning { color: #ffc107; }
    </style>
</head>
<body>
    <div class="container py-4">
        <h1 class="mb-4">🔧 EMS Server Diagnostic</h1>
        
        <div class="row">
            <div class="col-md-8">
                <!-- Server Information -->
                <div class="card diagnostic-card">
                    <div class="card-header">
                        <h5>📊 Server Information</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <tr>
                                <td><strong>PHP Version:</strong></td>
                                <td class="<?php echo version_compare(PHP_VERSION, '7.4.0', '>=') ? 'success' : 'error'; ?>">
                                    <?php echo PHP_VERSION; ?>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Server Software:</strong></td>
                                <td><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Document Root:</strong></td>
                                <td><?php echo $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown'; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Current Script:</strong></td>
                                <td><?php echo $_SERVER['SCRIPT_FILENAME'] ?? 'Unknown'; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Request URI:</strong></td>
                                <td><?php echo $_SERVER['REQUEST_URI'] ?? 'Unknown'; ?></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- File System Check -->
                <div class="card diagnostic-card">
                    <div class="card-header">
                        <h5>📁 File System Check</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $files_to_check = [
                            'index.php',
                            'login.php',
                            'register.php',
                            'events.php',
                            'dashboard.php',
                            'setup_database.php',
                            'test_event_creation.php',
                            'admin/index.php',
                            'admin/add-event.php',
                            'admin/events.php',
                            'classes/Database.php',
                            'classes/Event.php',
                            'controllers/EventController.php',
                            'assets/css/style.css'
                        ];
                        
                        echo "<table class='table table-sm'>";
                        foreach ($files_to_check as $file) {
                            $exists = file_exists($file);
                            $class = $exists ? 'success' : 'error';
                            $icon = $exists ? '✅' : '❌';
                            echo "<tr>";
                            echo "<td class='$class'>$icon $file</td>";
                            echo "<td class='$class'>" . ($exists ? 'EXISTS' : 'MISSING') . "</td>";
                            if ($exists) {
                                echo "<td class='text-muted'>" . date('Y-m-d H:i:s', filemtime($file)) . "</td>";
                            } else {
                                echo "<td></td>";
                            }
                            echo "</tr>";
                        }
                        echo "</table>";
                        ?>
                    </div>
                </div>

                <!-- Database Connection Test -->
                <div class="card diagnostic-card">
                    <div class="card-header">
                        <h5>🗄️ Database Connection Test</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        try {
                            require_once 'classes/Database.php';
                            $db = new Database();
                            $connection = $db->getConnection();
                            echo "<div class='alert alert-success'>";
                            echo "✅ Database connection successful!<br>";
                            echo "Connected to MySQL server";
                            echo "</div>";
                            
                            // Test if EMS database exists
                            $query = "SHOW DATABASES LIKE 'ems'";
                            $stmt = $connection->query($query);
                            if ($stmt->rowCount() > 0) {
                                echo "<div class='alert alert-info'>";
                                echo "✅ EMS database exists";
                                echo "</div>";
                            } else {
                                echo "<div class='alert alert-warning'>";
                                echo "⚠️ EMS database not found. <a href='setup_database.php'>Click here to setup</a>";
                                echo "</div>";
                            }
                            
                        } catch (Exception $e) {
                            echo "<div class='alert alert-danger'>";
                            echo "❌ Database connection failed: " . $e->getMessage();
                            echo "</div>";
                        }
                        ?>
                    </div>
                </div>

                <!-- URL Testing -->
                <div class="card diagnostic-card">
                    <div class="card-header">
                        <h5>🔗 URL Access Test</h5>
                    </div>
                    <div class="card-body">
                        <p>Test these URLs in your browser:</p>
                        <?php
                        $base_url = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']);
                        $urls_to_test = [
                            'Main Page' => $base_url . '/index.php',
                            'Events Page' => $base_url . '/events.php',
                            'Login Page' => $base_url . '/login.php',
                            'Register Page' => $base_url . '/register.php',
                            'Setup Database' => $base_url . '/setup_database.php',
                            'Admin Panel' => $base_url . '/admin/',
                            'Add Event' => $base_url . '/admin/add-event.php'
                        ];
                        
                        echo "<ul class='list-group'>";
                        foreach ($urls_to_test as $name => $url) {
                            echo "<li class='list-group-item d-flex justify-content-between align-items-center'>";
                            echo "<span>$name</span>";
                            echo "<a href='$url' target='_blank' class='btn btn-sm btn-outline-primary'>Test</a>";
                            echo "</li>";
                        }
                        echo "</ul>";
                        ?>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h5>🚀 Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="setup_database.php" class="btn btn-primary">
                                Setup Database
                            </a>
                            <a href="index.php" class="btn btn-success">
                                Go to Main Page
                            </a>
                            <a href="login.php" class="btn btn-info">
                                Login Page
                            </a>
                            <a href="admin/" class="btn btn-warning">
                                Admin Panel
                            </a>
                            <a href="test_event_creation.php" class="btn btn-secondary">
                                Test Event Creation
                            </a>
                        </div>
                    </div>
                </div>

                <!-- System Requirements -->
                <div class="card mt-3">
                    <div class="card-header">
                        <h5>📋 System Requirements</h5>
                    </div>
                    <div class="card-body">
                        <small>
                            <ul class="mb-0">
                                <li>XAMPP with Apache running</li>
                                <li>MySQL service started</li>
                                <li>PHP 7.4+ (Current: <?php echo PHP_VERSION; ?>)</li>
                                <li>Files in htdocs/EMS/ folder</li>
                                <li>Proper file permissions</li>
                            </ul>
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-info mt-4">
            <h6>🔍 Troubleshooting Tips:</h6>
            <ol class="mb-0">
                <li><strong>Check XAMPP:</strong> Ensure Apache and MySQL are running in XAMPP Control Panel</li>
                <li><strong>Verify URL:</strong> Use <code>http://localhost/EMS/index.php</code> (not just localhost)</li>
                <li><strong>Clear Cache:</strong> Clear browser cache and try again</li>
                <li><strong>Check Permissions:</strong> Ensure files have proper read permissions</li>
                <li><strong>Setup Database:</strong> Run the database setup if not done already</li>
            </ol>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
