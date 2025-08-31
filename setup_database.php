<?php
/**
 * Database initialization script
 * Run this to set up the database tables and insert default data
 */

try {
    // Connect to MySQL server (without selecting a database first)
    $pdo = new PDO("mysql:host=localhost;port=3306", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Database Setup for Event Management System</h2>";
    
    // Create database
    echo "<h3>1. Creating Database</h3>";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS ems");
    echo "✅ Database 'ems' created or already exists<br>";
    
    // Select the database
    $pdo->exec("USE ems");
    echo "✅ Using database 'ems'<br>";
    
    // Create users table
    echo "<h3>2. Creating Users Table</h3>";
    $createUsersTable = "
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        email VARCHAR(150) UNIQUE NOT NULL,
        phone VARCHAR(20),
        user_type ENUM('user', 'admin') DEFAULT 'user',
        admin_level INT DEFAULT 1,
        is_active BOOLEAN DEFAULT TRUE,
        last_login DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_username (username),
        INDEX idx_email (email),
        INDEX idx_user_type (user_type)
    )";
    $pdo->exec($createUsersTable);
    echo "✅ Users table created<br>";
    
    // Create events table
    echo "<h3>3. Creating Events Table</h3>";
    $createEventsTable = "
    CREATE TABLE IF NOT EXISTS events (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL,
        description TEXT NOT NULL,
        event_date DATE NOT NULL,
        event_time TIME NOT NULL,
        location VARCHAR(300) NOT NULL,
        max_attendees INT NOT NULL,
        ticket_price DECIMAL(10,2) DEFAULT 0.00,
        category ENUM('conference', 'workshop', 'seminar', 'party', 'meeting', 'other') DEFAULT 'other',
        status ENUM('active', 'cancelled', 'completed', 'postponed') DEFAULT 'active',
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_event_date (event_date),
        INDEX idx_category (category),
        INDEX idx_status (status),
        INDEX idx_created_by (created_by)
    )";
    $pdo->exec($createEventsTable);
    echo "✅ Events table created<br>";
    
    // Create event registrations table
    echo "<h3>4. Creating Event Registrations Table</h3>";
    $createRegistrationsTable = "
    CREATE TABLE IF NOT EXISTS event_registrations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_id INT NOT NULL,
        user_id INT NOT NULL,
        registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status ENUM('confirmed', 'cancelled', 'waitlist', 'attended') DEFAULT 'confirmed',
        payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_user_event (user_id, event_id),
        INDEX idx_event_id (event_id),
        INDEX idx_user_id (user_id),
        INDEX idx_status (status)
    )";
    $pdo->exec($createRegistrationsTable);
    echo "✅ Event registrations table created<br>";
    
    // Insert default admin user
    echo "<h3>5. Creating Default Admin User</h3>";
    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $insertAdmin = "
    INSERT IGNORE INTO users (username, password, first_name, last_name, email, phone, user_type, admin_level) 
    VALUES ('admin', ?, 'System', 'Administrator', 'admin@eventms.com', '1234567890', 'admin', 5)";
    $stmt = $pdo->prepare($insertAdmin);
    $stmt->execute([$adminPassword]);
    echo "✅ Default admin user created (username: admin, password: admin123)<br>";
    
    // Insert sample events
    echo "<h3>6. Creating Sample Events</h3>";
    $sampleEvents = [
        [
            'title' => 'Web Development Workshop',
            'description' => 'Learn modern web development techniques with HTML5, CSS3, and JavaScript. Perfect for beginners and intermediate developers.',
            'event_date' => date('Y-m-d', strtotime('+7 days')),
            'event_time' => '09:00:00',
            'location' => 'Tech Center, Room 101',
            'max_attendees' => 30,
            'ticket_price' => 25.00,
            'category' => 'workshop'
        ],
        [
            'title' => 'Business Networking Conference',
            'description' => 'Connect with local business professionals and entrepreneurs. Great opportunity to expand your network and learn from industry leaders.',
            'event_date' => date('Y-m-d', strtotime('+14 days')),
            'event_time' => '18:00:00',
            'location' => 'Downtown Conference Center',
            'max_attendees' => 100,
            'ticket_price' => 15.00,
            'category' => 'conference'
        ],
        [
            'title' => 'Photography Masterclass',
            'description' => 'Master the art of digital photography with professional tips and hands-on practice. Bring your camera!',
            'event_date' => date('Y-m-d', strtotime('+21 days')),
            'event_time' => '14:00:00',
            'location' => 'Arts Building, Studio A',
            'max_attendees' => 20,
            'ticket_price' => 35.00,
            'category' => 'workshop'
        ]
    ];
    
    $insertEvent = "
    INSERT IGNORE INTO events (title, description, event_date, event_time, location, max_attendees, ticket_price, category, created_by) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)";
    $stmt = $pdo->prepare($insertEvent);
    
    foreach ($sampleEvents as $event) {
        $stmt->execute([
            $event['title'],
            $event['description'],
            $event['event_date'],
            $event['event_time'],
            $event['location'],
            $event['max_attendees'],
            $event['ticket_price'],
            $event['category']
        ]);
    }
    echo "✅ Sample events created<br>";
    
    echo "<h3>🎉 Database Setup Complete!</h3>";
    echo "<p>You can now:</p>";
    echo "<ul>";
    echo "<li><a href='login.php'>Login as admin</a> (username: admin, password: admin123)</li>";
    echo "<li><a href='admin/add-event.php'>Add new events</a></li>";
    echo "<li><a href='events.php'>View all events</a></li>";
    echo "<li><a href='test_event_creation.php'>Test event creation</a></li>";
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "<h3>❌ Database Error</h3>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<p>Please make sure:</p>";
    echo "<ul>";
    echo "<li>MySQL server is running</li>";
    echo "<li>MySQL is accessible on localhost:3306</li>";
    echo "<li>Root user has proper permissions</li>";
    echo "</ul>";
} catch (Exception $e) {
    echo "<h3>❌ General Error</h3>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>
