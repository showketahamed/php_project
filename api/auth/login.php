<?php
/**
 * Login API Endpoint
 * FlowDesk - Task Delegation and Tracking System
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$username = $data['username'] ?? '';
$password = $data['password'] ?? '';

if (empty($username) || empty($password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Username and password are required']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(500);
    $errorMsg = $database->getLastError() ?: 'Database connection failed. Please check your database configuration.';
    echo json_encode([
        'success' => false, 
        'message' => 'Database connection failed',
        'error' => $errorMsg
    ]);
    exit;
}

// Find user by username or email
$stmt = $db->prepare("
    SELECT id, username, email, password_hash, full_name, role, performance_score, warning_count, badge
    FROM users
    WHERE username = ? OR email = ?
    LIMIT 1
");

$stmt->execute([$username, $username]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
    exit;
}

// Set session variables
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_username'] = $user['username'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_full_name'] = $user['full_name'];
$_SESSION['user_role'] = $user['role'];

// Log login activity
logActivity($db, 'login', 'user', $user['id'], 'User logged in');

// Return user data (without password)
unset($user['password_hash']);
echo json_encode([
    'success' => true,
    'message' => 'Login successful',
    'user' => $user
]);
?>

