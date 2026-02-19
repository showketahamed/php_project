<?php
/**
 * Get Rewards and Penalties for Tasks API Endpoint
 * FlowDesk - Task Delegation and Tracking System
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

requireLogin();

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

$userId = getCurrentUserId();
$userRole = getCurrentUserRole();

$taskId = $_GET['task_id'] ?? null;

if (!$taskId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Task ID is required']);
    exit;
}

// Check if user has permission to view rewards/punishments for this task
$stmt = $db->prepare("
    SELECT t.id, t.assigned_to, t.project_id, p.created_by
    FROM tasks t
    LEFT JOIN projects p ON t.project_id = p.id
    WHERE t.id = ?
");
$stmt->execute([$taskId]);
$task = $stmt->fetch();

if (!$task) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Task not found']);
    exit;
}

// Check permissions: assigned user, project member, project creator, or admin/manager
$canView = false;
if ($task['assigned_to'] == $userId) {
    $canView = true;
} elseif (in_array($userRole, [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER])) {
    $canView = true;
} elseif ($task['created_by'] == $userId) {
    $canView = true;
} else {
    $stmt = $db->prepare("SELECT user_id FROM project_members WHERE project_id = ? AND user_id = ?");
    $stmt->execute([$task['project_id'], $userId]);
    if ($stmt->fetch()) {
        $canView = true;
    }
}

if (!$canView) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Insufficient permissions']);
    exit;
}

// Build query based on role - admins can see all, employees see only their own
if (in_array($userRole, [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER])) {
    // Get all rewards for this task
    $stmt = $db->prepare("
        SELECT r.id, r.user_id, r.points, r.reason, r.created_at, u.full_name as user_name
        FROM rewards r
        LEFT JOIN users u ON r.user_id = u.id
        WHERE r.task_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$taskId]);
    $rewards = $stmt->fetchAll();
    
    // Get all punishments for this task
    $stmt = $db->prepare("
        SELECT p.id, p.user_id, p.points, p.reason, p.warning_type, p.created_at, u.full_name as user_name
        FROM punishments p
        LEFT JOIN users u ON p.user_id = u.id
        WHERE p.task_id = ?
        ORDER BY p.created_at DESC
    ");
    $stmt->execute([$taskId]);
    $punishments = $stmt->fetchAll();
} else {
    // Get rewards for this task and user
    $stmt = $db->prepare("
        SELECT id, points, reason, created_at
        FROM rewards
        WHERE task_id = ? AND user_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$taskId, $userId]);
    $rewards = $stmt->fetchAll();
    
    // Get punishments for this task and user
    $stmt = $db->prepare("
        SELECT id, points, reason, warning_type, created_at
        FROM punishments
        WHERE task_id = ? AND user_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$taskId, $userId]);
    $punishments = $stmt->fetchAll();
}

echo json_encode([
    'success' => true,
    'rewards' => $rewards,
    'punishments' => $punishments
]);
?>

