<?php
/**
 * Check Users in Database
 * This script will show all users and verify their passwords
 */

require_once 'config/config.php';
require_once 'config/database.php';

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html><html><head><title>Check Users</title>";
echo "<style>body{font-family:Arial,sans-serif;max-width:1000px;margin:50px auto;padding:20px;}";
echo ".success{background:#d4edda;color:#155724;padding:15px;border-radius:5px;margin:10px 0;}";
echo ".error{background:#f8d7da;color:#721c24;padding:15px;border-radius:5px;margin:10px 0;}";
echo ".info{background:#d1ecf1;color:#0c5460;padding:15px;border-radius:5px;margin:10px 0;}";
echo "table{border-collapse:collapse;width:100%;margin:20px 0;}";
echo "th,td{border:1px solid #ddd;padding:12px;text-align:left;}";
echo "th{background-color:#4CAF50;color:white;}";
echo "tr:nth-child(even){background-color:#f2f2f2;}";
echo "code{background:#f4f4f4;padding:2px 6px;border-radius:3px;}</style></head><body>";
echo "<h1>Check Users in Database - FlowDesk</h1>";

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo "<div class='error'>";
    echo "<h2>❌ Database Connection Failed</h2>";
    $errorMsg = $database->getLastError() ?: 'Unknown error';
    echo "<p><strong>Error:</strong> " . htmlspecialchars($errorMsg) . "</p>";
    echo "</div>";
    echo "</body></html>";
    exit;
}

echo "<div class='info'>";
echo "<h3>Checking users in database...</h3>";

try {
    $stmt = $db->query("SELECT id, username, email, full_name, role, password_hash FROM users ORDER BY role, username");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($users) === 0) {
        echo "<div class='error'>";
        echo "<h3>❌ No users found in database!</h3>";
        echo "<p>The users table is empty. You need to:</p>";
        echo "<ol>";
        echo "<li>Run the <a href='fix-passwords.php'>fix-passwords.php</a> script to create users</li>";
        echo "<li>Or import the database schema from <code>database/schema.sql</code></li>";
        echo "</ol>";
        echo "</div>";
    } else {
        echo "<p>✅ Found " . count($users) . " user(s) in database</p>";
        echo "</div>";
        
        echo "<table>";
        echo "<thead>";
        echo "<tr>";
        echo "<th>ID</th>";
        echo "<th>Username</th>";
        echo "<th>Email</th>";
        echo "<th>Full Name</th>";
        echo "<th>Role</th>";
        echo "<th>Password Hash</th>";
        echo "<th>Password Test</th>";
        echo "</tr>";
        echo "</thead>";
        echo "<tbody>";
        
        foreach ($users as $user) {
            $passwordTest = password_verify('admin123', $user['password_hash']) ? '✅ Valid' : '❌ Invalid';
            $passwordTestClass = password_verify('admin123', $user['password_hash']) ? 'success' : 'error';
            
            echo "<tr>";
            echo "<td>" . htmlspecialchars($user['id']) . "</td>";
            echo "<td><strong>" . htmlspecialchars($user['username']) . "</strong></td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td>" . htmlspecialchars($user['full_name']) . "</td>";
            echo "<td><code>" . htmlspecialchars($user['role']) . "</code></td>";
            echo "<td><code style='font-size:10px;'>" . htmlspecialchars(substr($user['password_hash'], 0, 30)) . "...</code></td>";
            echo "<td class='$passwordTestClass'>$passwordTest</td>";
            echo "</tr>";
        }
        
        echo "</tbody>";
        echo "</table>";
        
        // Summary
        $validPasswords = 0;
        $invalidPasswords = 0;
        foreach ($users as $user) {
            if (password_verify('admin123', $user['password_hash'])) {
                $validPasswords++;
            } else {
                $invalidPasswords++;
            }
        }
        
        if ($invalidPasswords > 0) {
            echo "<div class='error'>";
            echo "<h3>⚠️ Password Issues Detected</h3>";
            echo "<p><strong>Valid passwords:</strong> $validPasswords</p>";
            echo "<p><strong>Invalid passwords:</strong> $invalidPasswords</p>";
            echo "<p><strong>Solution:</strong> Run <a href='fix-passwords.php'>fix-passwords.php</a> to fix all passwords</p>";
            echo "</div>";
        } else {
            echo "<div class='success'>";
            echo "<h3>✅ All Passwords Are Valid</h3>";
            echo "<p>All users can login with password: <code>admin123</code></p>";
            echo "</div>";
        }
    }
} catch (PDOException $e) {
    echo "<div class='error'>";
    echo "<h3>❌ Database Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "<hr>";
echo "<p><a href='fix-passwords.php'>Fix Passwords</a> | <a href='index.php'>Go to Login</a> | <a href='test-db-connection.php'>Test DB Connection</a></p>";
echo "</body></html>";
?>




