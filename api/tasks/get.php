<?php
/**
 * Get Task Details API Endpoint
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

$taskId = $_GET['task_id'] ?? null;

if (!$taskId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Task ID is required']);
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

$userId = getCurrentUserId();
$userRole = getCurrentUserRole();

// Get task details
$stmt = $db->prepare("
    SELECT t.*, 
           p.name as project_name,
           p.created_by as project_created_by,
           u1.full_name as assigned_to_name,
           u1.email as assigned_to_email,
           u2.full_name as created_by_name
    FROM tasks t
    LEFT JOIN projects p ON t.project_id = p.id
    LEFT JOIN users u1 ON t.assigned_to = u1.id
    LEFT JOIN users u2 ON t.created_by = u2.id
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
} elseif ($task['created_by'] == $userId || $task['project_created_by'] == $userId) {
    $canView = true;
} else {
    // Check if user is project member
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

// Get task comments
$stmt = $db->prepare("
    SELECT tc.*, u.full_name as user_name, u.username
    FROM task_comments tc
    LEFT JOIN users u ON tc.user_id = u.id
    WHERE tc.task_id = ?
    ORDER BY tc.created_at ASC
");
$stmt->execute([$taskId]);
$comments = $stmt->fetchAll();

// Get activity logs for this task
$stmt = $db->prepare("
    SELECT al.*, u.full_name as user_name
    FROM activity_logs al
    LEFT JOIN users u ON al.user_id = u.id
    WHERE al.entity_type = 'task' AND al.entity_id = ?
    ORDER BY al.created_at DESC
    LIMIT 20
");
$stmt->execute([$taskId]);
$activities = $stmt->fetchAll();

$task['comments'] = $comments;
$task['activities'] = $activities;

echo json_encode([
    'success' => true,
    'task' => $task
]);
?>

