<?php
/**
 * List Tasks API Endpoint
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

$projectId = $_GET['project_id'] ?? null;
$status = $_GET['status'] ?? null;
$assignedTo = $_GET['assigned_to'] ?? null;

// Build query based on user role
if (in_array($userRole, [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER])) {
    // Admins can see all tasks
    $sql = "
        SELECT t.*, 
               p.name as project_name,
               u1.full_name as assigned_to_name,
               u2.full_name as created_by_name
        FROM tasks t
        LEFT JOIN projects p ON t.project_id = p.id
        LEFT JOIN users u1 ON t.assigned_to = u1.id
        LEFT JOIN users u2 ON t.created_by = u2.id
        WHERE 1=1
    ";
    $params = [];
    
    if ($projectId) {
        $sql .= " AND t.project_id = ?";
        $params[] = $projectId;
    }
    if ($status) {
        $sql .= " AND t.status = ?";
        $params[] = $status;
    }
    if ($assignedTo) {
        $sql .= " AND t.assigned_to = ?";
        $params[] = $assignedTo;
    }
    
    $sql .= " ORDER BY t.created_at DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
} else {
    // Employees can only see tasks assigned to them
    $sql = "
        SELECT t.*, 
               p.name as project_name,
               u1.full_name as assigned_to_name,
               u2.full_name as created_by_name
        FROM tasks t
        LEFT JOIN projects p ON t.project_id = p.id
        LEFT JOIN users u1 ON t.assigned_to = u1.id
        LEFT JOIN users u2 ON t.created_by = u2.id
        WHERE t.assigned_to = ?
    ";
    $params = [$userId];
    
    if ($projectId) {
        $sql .= " AND t.project_id = ?";
        $params[] = $projectId;
    }
    if ($status) {
        $sql .= " AND t.status = ?";
        $params[] = $status;
    }
    
    $sql .= " ORDER BY t.created_at DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
}

$tasks = $stmt->fetchAll();

echo json_encode([
    'success' => true,
    'tasks' => $tasks
]);
?>

