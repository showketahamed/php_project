<?php
/**
 * Manual Reward/Punishment Override API Endpoint
 * FlowDesk - Task Delegation and Tracking System
 * Super Admin can manually add rewards or punishments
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
$taskId = $data['task_id'] ?? null;
$points = (int)($data['points'] ?? 0);
$reason = trim($data['reason'] ?? '');
$type = $data['type'] ?? 'reward'; // 'reward' or 'punishment'

if (!$userId || empty($reason)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'User ID and reason are required']);
    exit;
}

if ($points == 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Points cannot be zero']);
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

$createdBy = getCurrentUserId();

// Verify user exists
$stmt = $db->prepare("SELECT id, username FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

// Verify task exists if provided
if ($taskId) {
    $stmt = $db->prepare("SELECT id, title FROM tasks WHERE id = ?");
    $stmt->execute([$taskId]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Task not found']);
        exit;
    }
}

$db->beginTransaction();

try {
    if ($type === 'reward') {
        // Insert reward
        $stmt = $db->prepare("
            INSERT INTO rewards (user_id, task_id, points, reason, created_by)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $taskId, abs($points), $reason, $createdBy]);
        
        // Update performance score
        $stmt = $db->prepare("
            UPDATE users
            SET performance_score = performance_score + ?
            WHERE id = ?
        ");
        $stmt->execute([abs($points), $userId]);
        
        logActivity($db, 'manual_reward', 'user', $userId, "Manual reward: $reason");
        
    } else {
        // Insert punishment
        $stmt = $db->prepare("
            INSERT INTO punishments (user_id, task_id, points, reason, warning_type, created_by)
            VALUES (?, ?, ?, ?, 'other', ?)
        ");
        $stmt->execute([$userId, $taskId, -abs($points), $reason, $createdBy]);
        
        // Update performance score and warning count
        $stmt = $db->prepare("
            UPDATE users
            SET performance_score = GREATEST(0, performance_score + ?),
                warning_count = warning_count + 1
            WHERE id = ?
        ");
        $stmt->execute([-abs($points), $userId]);
        
        logActivity($db, 'manual_punishment', 'user', $userId, "Manual punishment: $reason");
    }
    
    $db->commit();
    
    echo json_encode([
        'success' => true,
        'message' => ucfirst($type) . ' applied successfully'
    ]);
    
} catch (Exception $e) {
    $db->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to apply ' . $type . ': ' . $e->getMessage()]);
}
?>

