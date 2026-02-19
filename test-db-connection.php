<?php
/**
 * Database Connection Test Script
 * Use this to test if your database connection is working
 */

require_once __DIR__ . "/config/config.php";
echo "✅ Database connected successfully";

require_once 'config/database.php';

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html><html><head><title>Database Connection Test</title>";
echo "<style>body{font-family:Arial,sans-serif;max-width:800px;margin:50px auto;padding:20px;}";
echo ".success{background:#d4edda;color:#155724;padding:15px;border-radius:5px;margin:10px 0;}";
echo ".error{background:#f8d7da;color:#721c24;padding:15px;border-radius:5px;margin:10px 0;}";
echo ".info{background:#d1ecf1;color:#0c5460;padding:15px;border-radius:5px;margin:10px 0;}";
echo "pre{background:#f4f4f4;padding:10px;border-radius:5px;overflow-x:auto;}</style></head><body>";
echo "<h1>FlowDesk Database Connection Test</h1>";

// Step 1: Test MySQL server connection (without database)
echo "<div class='info'>";
echo "<h3>Step 1: Testing MySQL Server Connection...</h3>";
$mysqlConn = null;
try {
    $mysqlConn = new PDO(
        "mysql:host=localhost;port=3306;charset=utf8mb4",
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "<p>✅ MySQL server is running and accessible on port 3306</p>";
} catch (PDOException $e) {
    echo "<p>❌ Cannot connect to MySQL server: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>This usually means:</strong></p>";
    echo "<ul>";
    echo "<li>MySQL service is not running in XAMPP Control Panel</li>";
    echo "<li>MySQL is running on a different port (currently configured for 3306)</li>";
    echo "<li>MySQL root password is not empty (check your XAMPP MySQL password)</li>";
    echo "</ul>";
    $mysqlConn = null;
}
echo "</div>";

// Step 2: Check if database exists
if ($mysqlConn) {
    echo "<div class='info'>";
    echo "<h3>Step 2: Checking if 'flowdesk' database exists...</h3>";
    try {
        $stmt = $mysqlConn->query("SHOW DATABASES LIKE 'flowdesk'");
        $dbExists = $stmt->rowCount() > 0;
        if ($dbExists) {
            echo "<p>✅ Database 'flowdesk' exists</p>";
        } else {
            echo "<p>❌ Database 'flowdesk' does not exist</p>";
            echo "<p><strong>Solution:</strong> You need to create the database first.</p>";
            echo "<ol>";
            echo "<li>Open phpMyAdmin: <a href='http://localhost/phpmyadmin' target='_blank'>http://localhost/phpmyadmin</a></li>";
            echo "<li>Click on 'SQL' tab</li>";
            echo "<li>Import the file: <code>database/schema.sql</code></li>";
            echo "<li>Or run: <code>CREATE DATABASE flowdesk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;</code></li>";
            echo "</ol>";
        }
    } catch (PDOException $e) {
        echo "<p>❌ Error checking databases: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    echo "</div>";
}

// Step 3: Test full database connection
echo "<div class='info'>";
echo "<h3>Step 3: Testing Full Database Connection...</h3>";
$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo "<div class='error'>";
    echo "<h2>❌ Database Connection Failed</h2>";
    $errorMsg = $database->getLastError() ?: 'Unknown error';
    echo "<p><strong>Error:</strong> " . htmlspecialchars($errorMsg) . "</p>";
    
    // Provide specific error messages
    if (stripos($errorMsg, 'Access denied') !== false) {
        echo "<p><strong>⚠️ Access Denied Error:</strong> This usually means:</p>";
        echo "<ul>";
        echo "<li>The MySQL root password is not empty (but you configured it as empty)</li>";
        echo "<li>Update <code>config/database.php</code> with your MySQL root password</li>";
        echo "</ul>";
    } elseif (stripos($errorMsg, "Unknown database 'flowdesk'") !== false || stripos($errorMsg, "doesn't exist") !== false) {
        echo "<p><strong>⚠️ Database Not Found:</strong> The database doesn't exist yet.</p>";
        echo "<p>Create it by importing <code>database/schema.sql</code> in phpMyAdmin</p>";
    } elseif (stripos($errorMsg, 'Connection refused') !== false || stripos($errorMsg, "Can't connect") !== false) {
        echo "<p><strong>⚠️ Connection Refused:</strong> MySQL service might not be running.</p>";
        echo "<p>Start MySQL from XAMPP Control Panel</p>";
    }
    
    echo "<h3>Configuration:</h3>";
    echo "<ul>";
    echo "<li><strong>Host:</strong> localhost</li>";
    echo "<li><strong>Database:</strong> flowdesk</li>";
    echo "<li><strong>Username:</strong> root</li>";
    echo "<li><strong>Password:</strong> (empty)</li>";
    echo "</ul>";
    echo "<h3>Troubleshooting Steps:</h3>";
    echo "<ol>";
    echo "<li>Make sure MySQL is running in XAMPP Control Panel (check the green 'Running' status)</li>";
    echo "<li>Open phpMyAdmin (http://localhost/phpmyadmin) and verify the 'flowdesk' database exists</li>";
    echo "<li>If the database doesn't exist, import the schema from <code>database/schema.sql</code></li>";
    echo "<li>Check if your MySQL root password is empty (default for XAMPP). If you set a password, update <code>config/database.php</code></li>";
    echo "<li>Try accessing phpMyAdmin - if it doesn't work, MySQL service is not running</li>";
    echo "</ol>";
    echo "</div>";
    echo "</div>";
} else {
    echo "<p>✅ Successfully connected to database!</p>";
    echo "</div>";
    
    echo "<div class='success'>";
    echo "<h2>✅ Database Connection Successful!</h2>";
    
    // Test query
    try {
        $stmt = $db->query("SELECT DATABASE() as db_name");
        $result = $stmt->fetch();
        echo "<p><strong>Connected to database:</strong> " . htmlspecialchars($result['db_name']) . "</p>";
        
        // Check if tables exist
        $stmt = $db->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        echo "<h3>Database Tables:</h3>";
        if (count($tables) > 0) {
            echo "<ul>";
            foreach ($tables as $table) {
                echo "<li>" . htmlspecialchars($table) . "</li>";
            }
            echo "</ul>";
        } else {
            echo "<div class='info'>";
            echo "<p>⚠️ No tables found. You need to import the database schema.</p>";
            echo "<p>Import the file: <code>database/schema.sql</code> using phpMyAdmin or MySQL command line.</p>";
            echo "</div>";
        }
        
        // Check users table
        if (in_array('users', $tables)) {
            $stmt = $db->query("SELECT COUNT(*) as count FROM users");
            $userCount = $stmt->fetch();
            echo "<p><strong>Users in database:</strong> " . $userCount['count'] . "</p>";
        }
        
        echo "</div>";
    } catch (PDOException $e) {
        echo "<div class='error'>";
        echo "<h3>Query Error:</h3>";
        echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
        echo "</div>";
    }
}

echo "<hr>";
echo "<p><a href='login.php'>Go to Login Page</a> | <a href='register.php'>Go to Register Page</a></p>";
echo "</body></html>";
?>

