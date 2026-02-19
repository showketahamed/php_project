<?php
/**
 * Create Project API Endpoint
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
requireRole([ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER]);

$data = json_decode(file_get_contents('php://input'), true);
$name = trim($data['name'] ?? '');
$description = trim($data['description'] ?? '');

if (empty($name)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Project name is required']);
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

$stmt = $db->prepare("
    INSERT INTO projects (name, description, created_by, status)
    VALUES (?, ?, ?, 'active')
");

try {
    $stmt->execute([$name, $description, $userId]);
    $projectId = $db->lastInsertId();
    
    // Add creator as project owner
    $stmt2 = $db->prepare("
        INSERT INTO project_members (project_id, user_id, role)
        VALUES (?, ?, 'owner')
    ");
    $stmt2->execute([$projectId, $userId]);
    
    // Log activity
    logActivity($db, 'create', 'project', $projectId, "Project created: $name");
    
    echo json_encode([
        'success' => true,
        'message' => 'Project created successfully',
        'project_id' => $projectId
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to create project: ' . $e->getMessage()]);
}
?>

