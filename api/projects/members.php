<?php
/**
 * Project Members Management API Endpoint
 * FlowDesk - Task Delegation and Tracking System
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'DELETE') {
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

$data = json_decode(file_get_contents('php://input'), true);
$projectId = $data['project_id'] ?? null;
$memberId = $data['member_id'] ?? null;

if (!$projectId || !$memberId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Project ID and Member ID are required']);
    exit;
}

// Check if user has permission to manage project members
$stmt = $db->prepare("
    SELECT pm.role, p.created_by
    FROM projects p
    LEFT JOIN project_members pm ON p.id = pm.project_id AND pm.user_id = ?
    WHERE p.id = ?
");
$stmt->execute([$userId, $projectId]);
$result = $stmt->fetch();

if (!$result) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Project not found']);
    exit;
}

$isOwner = $result['role'] === 'owner';
$isCreator = $result['created_by'] == $userId;
$canManage = in_array($userRole, [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER]) || $isOwner || $isCreator;

if (!$canManage) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Insufficient permissions']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add member
    try {
        $stmt = $db->prepare("
            INSERT INTO project_members (project_id, user_id, role)
            VALUES (?, ?, 'member')
            ON DUPLICATE KEY UPDATE role = 'member'
        ");
        $stmt->execute([$projectId, $memberId]);
        
        logActivity($db, 'add_member', 'project', $projectId, "Member added to project");
        
        echo json_encode([
            'success' => true,
            'message' => 'Member added successfully'
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to add member']);
    }
} else {
    // Remove member (cannot remove owner)
    $stmt = $db->prepare("SELECT role FROM project_members WHERE project_id = ? AND user_id = ?");
    $stmt->execute([$projectId, $memberId]);
    $member = $stmt->fetch();
    
    if ($member && $member['role'] === 'owner') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Cannot remove project owner']);
        exit;
    }
    
    try {
        $stmt = $db->prepare("DELETE FROM project_members WHERE project_id = ? AND user_id = ?");
        $stmt->execute([$projectId, $memberId]);
        
        logActivity($db, 'remove_member', 'project', $projectId, "Member removed from project");
        
        echo json_encode([
            'success' => true,
            'message' => 'Member removed successfully'
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to remove member']);
    }
}
?>

