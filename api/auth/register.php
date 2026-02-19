<?php
/**
 * Register API Endpoint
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
$username = trim($data['username'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$fullName = trim($data['full_name'] ?? '');
$role = $data['role'] ?? ROLE_EMPLOYEE;

// Validation
if (empty($username) || empty($email) || empty($password) || empty($fullName)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

// Validate password strength
if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
    exit;
}

// Validate role (only allow employee role for registration, others must be assigned by admin)
$allowedRoles = [ROLE_EMPLOYEE];
if (!in_array($role, $allowedRoles)) {
    $role = ROLE_EMPLOYEE;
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

// Check if username or email already exists
$stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
$stmt->execute([$username, $email]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'Username or email already exists']);
    exit;
}

// Hash password
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

// Insert new user
$stmt = $db->prepare("
    INSERT INTO users (username, email, password_hash, full_name, role)
    VALUES (?, ?, ?, ?, ?)
");

try {
    $stmt->execute([$username, $email, $passwordHash, $fullName, $role]);
    $userId = $db->lastInsertId();
    
    // Log registration activity
    logActivity($db, 'register', 'user', $userId, 'New user registered: ' . $username);
    
    echo json_encode([
        'success' => true,
        'message' => 'Registration successful',
        'user_id' => $userId
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()]);
}
?>

