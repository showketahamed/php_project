<?php
/**
 * Add Task Comment API Endpoint
 * FlowDesk - Task Delegation and Tracking System
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

requireLogin();

$data = json_decode(file_get_contents('php://input'), true);
$taskId = $data['task_id'] ?? null;
$comment = trim($data['comment'] ?? '');

if (!$taskId || empty($comment)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Task ID and comment are required']);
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

// Verify task exists and user has access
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

// Check if user has access: assigned user, project member, project creator, or admin/manager
$hasAccess = false;
$userRole = getCurrentUserRole();

if ($task['assigned_to'] == $userId) {
    $hasAccess = true;
} elseif (in_array($userRole, [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER])) {
    $hasAccess = true;
} elseif ($task['created_by'] == $userId) {
    $hasAccess = true;
} else {
    // Check if user is project member
    $stmt = $db->prepare("SELECT user_id FROM project_members WHERE project_id = ? AND user_id = ?");
    $stmt->execute([$task['project_id'], $userId]);
    if ($stmt->fetch()) {
        $hasAccess = true;
    }
}

if (!$hasAccess) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$stmt = $db->prepare("
    INSERT INTO task_comments (task_id, user_id, comment)
    VALUES (?, ?, ?)
");

try {
    $stmt->execute([$taskId, $userId, $comment]);
    $commentId = $db->lastInsertId();
    
    logActivity($db, 'comment', 'task', $taskId, 'Comment added to task');
    
    echo json_encode([
        'success' => true,
        'message' => 'Comment added successfully',
        'comment_id' => $commentId
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to add comment']);
}
?>

