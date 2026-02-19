<?php
/**
 * Create User API Endpoint
 * FlowDesk - Task Delegation and Tracking System
 * Allows super admin to create admins/super admins
 * Allows admin to create employees
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

requireLogin();
$currentUserRole = getCurrentUserRole();

$data = json_decode(file_get_contents('php://input'), true);
$username = trim($data['username'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$fullName = trim($data['full_name'] ?? '');
$role = $data['role'] ?? '';

// Validation
if (empty($username) || empty($email) || empty($password) || empty($fullName) || empty($role)) {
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

// Role-based permissions
$validRoles = ['super_admin', 'admin', 'employee'];
if (!in_array($role, $validRoles)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid role']);
    exit;
}

// Super admin can create admin, super_admin, and employee
// Admin can create employee
if ($currentUserRole === 'super_admin') {
    if (!in_array($role, ['super_admin', 'admin', 'employee'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Super admin can only create admin, super admin, and employee users']);
        exit;
    }
} elseif ($currentUserRole === 'admin') {
    if ($role !== 'employee') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Admin can only create employee users']);
        exit;
    }
} else {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Insufficient permissions']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(500);
    $errorMsg = $database->getLastError() ?: 'Database connection failed';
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
    
    // Log activity
    logActivity($db, 'create_user', 'user', $userId, 'New ' . $role . ' user created: ' . $username);
    
    echo json_encode([
        'success' => true,
        'message' => 'User created successfully',
        'user_id' => $userId
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to create user: ' . $e->getMessage()]);
}
?>




