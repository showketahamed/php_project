<?php
/**
 * Performance History API Endpoint
 * FlowDesk - Task Delegation and Tracking System
 * Returns reward and punishment history for a user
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

$currentUserId = getCurrentUserId();
$userRole = getCurrentUserRole();

$targetUserId = $_GET['user_id'] ?? $currentUserId;

// Check permissions: users can view their own history, admins can view anyone's
if ($targetUserId != $currentUserId) {
    if (!in_array($userRole, [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Insufficient permissions']);
        exit;
    }
}

// Get rewards
$stmt = $db->prepare("
    SELECT r.*, 
           t.title as task_title,
           u.full_name as created_by_name
    FROM rewards r
    LEFT JOIN tasks t ON r.task_id = t.id
    LEFT JOIN users u ON r.created_by = u.id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$targetUserId]);
$rewards = $stmt->fetchAll();

// Get punishments
$stmt = $db->prepare("
    SELECT p.*, 
           t.title as task_title,
           u.full_name as created_by_name
    FROM punishments p
    LEFT JOIN tasks t ON p.task_id = t.id
    LEFT JOIN users u ON p.created_by = u.id
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$targetUserId]);
$punishments = $stmt->fetchAll();

// Get user stats
$stmt = $db->prepare("
    SELECT performance_score, warning_count, badge
    FROM users
    WHERE id = ?
");
$stmt->execute([$targetUserId]);
$userStats = $stmt->fetch();

echo json_encode([
    'success' => true,
    'rewards' => $rewards,
    'punishments' => $punishments,
    'stats' => $userStats
]);
?>

