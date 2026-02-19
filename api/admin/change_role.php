<?php
/**
 * Change User Role API Endpoint
 * FlowDesk - Task Delegation and Tracking System
 * Only Super Admin can change roles, including promoting/demoting Super Admins
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

requireSuperAdmin();

$data = json_decode(file_get_contents('php://input'), true);
$userId = $data['user_id'] ?? null;
$newRole = $data['role'] ?? null;
$reason = trim($data['reason'] ?? '');

if (!$userId || !$newRole) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'User ID and role are required']);
    exit;
}

// Validate role
$validRoles = [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER, ROLE_EMPLOYEE];
if (!in_array($newRole, $validRoles)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid role']);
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

$changedBy = getCurrentUserId();

// Get current user data
$stmt = $db->prepare("SELECT id, username, role FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

// Prevent self-demotion check (optional)
if ($userId == $changedBy && $newRole !== ROLE_SUPER_ADMIN) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Cannot change your own role from Super Admin']);
    exit;
}

$oldRole = $user['role'];

// Start transaction
$db->beginTransaction();

try {
    // Update user role
    $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->execute([$newRole, $userId]);
    
    // Record role change in history
    $stmt = $db->prepare("
        INSERT INTO role_changes (user_id, old_role, new_role, changed_by, reason)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$userId, $oldRole, $newRole, $changedBy, $reason]);
    
    // Log activity
    logActivity($db, 'change_role', 'user', $userId, 
        "Role changed from {$oldRole} to {$newRole} by Super Admin");
    
    $db->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'User role updated successfully'
    ]);
    
} catch (Exception $e) {
    $db->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to change role: ' . $e->getMessage()]);
}
?>

