<?php
/**
 * Dashboard Statistics API Endpoint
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

$stats = [];

if (in_array($userRole, [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER])) {
    // Admin/Manager Dashboard Stats
    
    // Total projects
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM projects WHERE status = 'active'");
    $stmt->execute();
    $stats['total_projects'] = $stmt->fetch()['count'];
    
    // Total tasks by status
    $stmt = $db->prepare("
        SELECT status, COUNT(*) as count
        FROM tasks
        GROUP BY status
    ");
    $stmt->execute();
    $taskStatuses = [];
    while ($row = $stmt->fetch()) {
        $taskStatuses[$row['status']] = (int)$row['count'];
    }
    $stats['tasks_by_status'] = $taskStatuses;
    
    // Total users
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM users");
    $stmt->execute();
    $stats['total_users'] = $stmt->fetch()['count'];
    
    // Top performers
    $stmt = $db->prepare("
        SELECT id, username, full_name, performance_score, badge
        FROM users
        ORDER BY performance_score DESC
        LIMIT 5
    ");
    $stmt->execute();
    $stats['top_performers'] = $stmt->fetchAll();
    
} else {
    // Employee Dashboard Stats
    
    // Assigned tasks by status
    $stmt = $db->prepare("
        SELECT status, COUNT(*) as count
        FROM tasks
        WHERE assigned_to = ?
        GROUP BY status
    ");
    $stmt->execute([$userId]);
    $taskStatuses = [];
    while ($row = $stmt->fetch()) {
        $taskStatuses[$row['status']] = (int)$row['count'];
    }
    $stats['tasks_by_status'] = $taskStatuses;
    
    // Total assigned tasks
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM tasks WHERE assigned_to = ?");
    $stmt->execute([$userId]);
    $stats['total_tasks'] = $stmt->fetch()['count'];
    
    // Overdue tasks
    $stmt = $db->prepare("
        SELECT COUNT(*) as count
        FROM tasks
        WHERE assigned_to = ? 
        AND due_date < CURDATE()
        AND status != 'done'
    ");
    $stmt->execute([$userId]);
    $stats['overdue_tasks'] = $stmt->fetch()['count'];
    
    // User performance
    $stmt = $db->prepare("
        SELECT performance_score, warning_count, badge
        FROM users
        WHERE id = ?
    ");
    $stmt->execute([$userId]);
    $stats['performance'] = $stmt->fetch();
}

echo json_encode([
    'success' => true,
    'stats' => $stats
]);
?>

