<?php
/**
 * Fix User Passwords Script
 * This script will update all default user passwords to 'admin123'
 * Run this once after setting up the database
 */

require_once 'config/config.php';
require_once 'config/database.php';

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html><html><head><title>Fix User Passwords</title>";
echo "<style>body{font-family:Arial,sans-serif;max-width:800px;margin:50px auto;padding:20px;}";
echo ".success{background:#d4edda;color:#155724;padding:15px;border-radius:5px;margin:10px 0;}";
echo ".error{background:#f8d7da;color:#721c24;padding:15px;border-radius:5px;margin:10px 0;}";
echo ".info{background:#d1ecf1;color:#0c5460;padding:15px;border-radius:5px;margin:10px 0;}";
echo "pre{background:#f4f4f4;padding:10px;border-radius:5px;overflow-x:auto;}</style></head><body>";
echo "<h1>Fix User Passwords - FlowDesk</h1>";

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo "<div class='error'>";
    echo "<h2>❌ Database Connection Failed</h2>";
    $errorMsg = $database->getLastError() ?: 'Unknown error';
    echo "<p><strong>Error:</strong> " . htmlspecialchars($errorMsg) . "</p>";
    echo "<p>Please check your database configuration in <code>config/database.php</code></p>";
    echo "</div>";
    echo "</body></html>";
    exit;
}

echo "<div class='info'>";
echo "<h3>Step 1: Generating password hash for 'admin123'...</h3>";

// Generate the correct password hash for 'admin123'
$password = 'admin123';
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

echo "<p>✅ Password hash generated successfully</p>";
echo "<p><strong>Password:</strong> admin123</p>";
echo "<p><strong>Hash:</strong> <code>" . htmlspecialchars($passwordHash) . "</code></p>";
echo "</div>";

// Verify the hash works
echo "<div class='info'>";
echo "<h3>Step 2: Verifying password hash...</h3>";
if (password_verify($password, $passwordHash)) {
    echo "<p>✅ Password hash verification successful</p>";
} else {
    echo "<p>❌ Password hash verification failed</p>";
    echo "</div></body></html>";
    exit;
}
echo "</div>";

// Update users
echo "<div class='info'>";
echo "<h3>Step 3: Updating user passwords in database...</h3>";

$users = [
    ['username' => 'superadmin', 'email' => 'superadmin@flowdesk.com', 'full_name' => 'Super Administrator', 'role' => 'super_admin'],
    ['username' => 'admin', 'email' => 'admin@flowdesk.com', 'full_name' => 'Project Administrator', 'role' => 'admin'],
    ['username' => 'employee', 'email' => 'employee@flowdesk.com', 'full_name' => 'Employee User', 'role' => 'employee']
];

$successCount = 0;
$errorCount = 0;

foreach ($users as $userData) {
    try {
        // Check if user exists
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$userData['username']]);
        $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existingUser) {
            // Update existing user password
            $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE username = ?");
            $stmt->execute([$passwordHash, $userData['username']]);
            echo "<p>✅ Updated password for user: <strong>" . htmlspecialchars($userData['username']) . "</strong></p>";
            $successCount++;
        } else {
            // Insert new user if doesn't exist
            $stmt = $db->prepare("
                INSERT INTO users (username, email, password_hash, full_name, role)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $userData['username'],
                $userData['email'],
                $passwordHash,
                $userData['full_name'],
                $userData['role']
            ]);
            echo "<p>✅ Created user: <strong>" . htmlspecialchars($userData['username']) . "</strong></p>";
            $successCount++;
        }
    } catch (PDOException $e) {
        echo "<p>❌ Error updating user " . htmlspecialchars($userData['username']) . ": " . htmlspecialchars($e->getMessage()) . "</p>";
        $errorCount++;
    }
}

echo "</div>";

// Verify the passwords work
echo "<div class='info'>";
echo "<h3>Step 4: Verifying updated passwords...</h3>";

$verifySuccess = true;
foreach ($users as $userData) {
    try {
        $stmt = $db->prepare("SELECT password_hash FROM users WHERE username = ?");
        $stmt->execute([$userData['username']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify('admin123', $user['password_hash'])) {
            echo "<p>✅ Password verified for: <strong>" . htmlspecialchars($userData['username']) . "</strong></p>";
        } else {
            echo "<p>❌ Password verification failed for: <strong>" . htmlspecialchars($userData['username']) . "</strong></p>";
            $verifySuccess = false;
        }
    } catch (PDOException $e) {
        echo "<p>❌ Error verifying user " . htmlspecialchars($userData['username']) . ": " . htmlspecialchars($e->getMessage()) . "</p>";
        $verifySuccess = false;
    }
}
echo "</div>";

if ($successCount > 0 && $verifySuccess) {
    echo "<div class='success'>";
    echo "<h2>✅ Password Fix Completed Successfully!</h2>";
    echo "<p><strong>Updated users:</strong> $successCount</p>";
    echo "<p><strong>Errors:</strong> $errorCount</p>";
    echo "<h3>Default Login Credentials:</h3>";
    echo "<ul>";
    echo "<li><strong>Super Admin:</strong> username: <code>superadmin</code>, password: <code>admin123</code></li>";
    echo "<li><strong>Admin:</strong> username: <code>admin</code>, password: <code>admin123</code></li>";
    echo "<li><strong>Employee:</strong> username: <code>employee</code>, password: <code>admin123</code></li>";
    echo "</ul>";
    echo "<p><a href='index.php'>← Go to Login Page</a></p>";
    echo "</div>";
} else {
    echo "<div class='error'>";
    echo "<h2>⚠️ Some errors occurred</h2>";
    echo "<p>Please check the errors above and try again.</p>";
    echo "</div>";
}

echo "</body></html>";
?>




