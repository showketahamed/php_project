<?php
/**
 * Create Task API Endpoint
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

// Check if user is employee - employees cannot create tasks
$userRole = getCurrentUserRole();
if ($userRole === ROLE_EMPLOYEE) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Employees cannot create tasks']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$projectId = $data['project_id'] ?? null;
$title = trim($data['title'] ?? '');
$description = trim($data['description'] ?? '');
$priority = $data['priority'] ?? PRIORITY_MEDIUM;
$dueDate = $data['due_date'] ?? null;
$assignedTo = $data['assigned_to'] ?? null;

if (!$projectId || empty($title)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Project ID and title are required']);
    exit;
}

// Validate priority
if (!in_array($priority, [PRIORITY_LOW, PRIORITY_MEDIUM, PRIORITY_HIGH, PRIORITY_CRITICAL])) {
    $priority = PRIORITY_MEDIUM;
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

// Check if user has access to the project
$stmt = $db->prepare("
    SELECT pm.user_id
    FROM project_members pm
    WHERE pm.project_id = ? AND pm.user_id = ?
    UNION
    SELECT p.created_by as user_id
    FROM projects p
    WHERE p.id = ? AND p.created_by = ?
");
$stmt->execute([$projectId, $userId, $projectId, $userId]);
if (!$stmt->fetch()) {
    // Check if user is admin/manager
    $userRole = getCurrentUserRole();
    if (!in_array($userRole, [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied to this project']);
        exit;
    }
}

$stmt = $db->prepare("
    INSERT INTO tasks (project_id, title, description, priority, status, assigned_to, created_by, due_date)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");

try {
    $stmt->execute([
        $projectId,
        $title,
        $description,
        $priority,
        STATUS_TO_DO,
        $assignedTo,
        $userId,
        $dueDate
    ]);
    $taskId = $db->lastInsertId();
    
    logActivity($db, 'create', 'task', $taskId, "Task created: $title");
    
    echo json_encode([
        'success' => true,
        'message' => 'Task created successfully',
        'task_id' => $taskId
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to create task: ' . $e->getMessage()]);
}
?>

