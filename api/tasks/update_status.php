<?php
/**
 * Update Task Status API Endpoint
 * FlowDesk - Task Delegation and Tracking System
 * Includes reward/punishment logic
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

// Helper function to calculate days difference
function daysDifference($date1, $date2) {
    $d1 = new DateTime($date1);
    $d2 = new DateTime($date2);
    $diff = $d1->diff($d2);
    return $diff->days;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

requireLogin();

$data = json_decode(file_get_contents('php://input'), true);
$taskId = $data['task_id'] ?? null;
$newStatus = $data['status'] ?? null;

if (!$taskId || !$newStatus) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Task ID and status are required']);
    exit;
}

// Validate status
$validStatuses = [STATUS_TO_DO, STATUS_IN_PROGRESS, STATUS_REVIEW, STATUS_DONE];
if (!in_array($newStatus, $validStatuses)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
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

// Get current task data
$stmt = $db->prepare("
    SELECT t.*, p.name as project_name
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

// Check permissions (assigned user, project member, or admin/manager)
$canUpdate = false;
if ($task['assigned_to'] == $userId) {
    $canUpdate = true;
} else {
    $userRole = getCurrentUserRole();
    if (in_array($userRole, [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER])) {
        $canUpdate = true;
    } else {
        // Check if user is project member
        $stmt = $db->prepare("SELECT user_id FROM project_members WHERE project_id = ? AND user_id = ?");
        $stmt->execute([$task['project_id'], $userId]);
        if ($stmt->fetch()) {
            $canUpdate = true;
        }
    }
}

if (!$canUpdate) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Insufficient permissions']);
    exit;
}

// Start transaction for reward/punishment logic
$db->beginTransaction();

try {
    $completedDate = null;
    if ($newStatus === STATUS_DONE) {
        $completedDate = date('Y-m-d');
    }
    
    // Update task status
    $stmt = $db->prepare("
        UPDATE tasks
        SET status = ?, completed_date = ?, updated_at = CURRENT_TIMESTAMP
        WHERE id = ?
    ");
    $stmt->execute([$newStatus, $completedDate, $taskId]);
    
    // Reward/Punishment Logic (only when task is marked as DONE)
    if ($newStatus === STATUS_DONE && $task['assigned_to'] && $task['due_date']) {
        $assignedUserId = $task['assigned_to'];
        $dueDate = $task['due_date'];
        
        // Get system settings
        $stmt = $db->prepare("SELECT setting_key, setting_value FROM system_settings");
        $stmt->execute();
        $settings = [];
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        
        $rewardPoints = (int)($settings['reward_points_early_completion'] ?? REWARD_POINTS_EARLY);
        $punishmentPoints = (int)($settings['punishment_points_late_completion'] ?? PUNISHMENT_POINTS_LATE);
        $perfIncrease = (int)($settings['performance_increase_early'] ?? PERFORMANCE_INCREASE_EARLY);
        $perfDecrease = (int)($settings['performance_decrease_late'] ?? PERFORMANCE_DECREASE_LATE);
        
        // Compare dates (use completedDate which is set above)
        if ($completedDate && $completedDate < $dueDate) {
            // REWARD: Task completed before due date
            $daysEarly = daysDifference($dueDate, $completedDate);
            $reason = "Task '{$task['title']}' completed {$daysEarly} day(s) early";
            
            // Insert reward record
            $stmt = $db->prepare("
                INSERT INTO rewards (user_id, task_id, points, reason, created_by)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$assignedUserId, $taskId, $rewardPoints, $reason, $userId]);
            
            // Update user performance score
            $stmt = $db->prepare("
                UPDATE users
                SET performance_score = performance_score + ?,
                    badge = CASE
                        WHEN performance_score + ? >= 150 THEN ?
                        WHEN badge IS NULL AND performance_score + ? >= 120 THEN ?
                        ELSE badge
                    END
                WHERE id = ?
            ");
            $badgeFast = $settings['badge_fast_performer'] ?? 'Fast Performer';
            $badgeStar = $settings['badge_star_employee'] ?? 'Star Employee';
            $stmt->execute([
                $perfIncrease,
                $perfIncrease,
                $badgeStar,
                $perfIncrease,
                $badgeFast,
                $assignedUserId
            ]);
            
            logActivity($db, 'reward', 'task', $taskId, $reason);
            
        } elseif ($completedDate > $dueDate) {
            // PUNISHMENT: Task completed after due date
            $daysLate = daysDifference($completedDate, $dueDate);
            $reason = "Task '{$task['title']}' completed {$daysLate} day(s) late";
            
            // Insert punishment record
            $stmt = $db->prepare("
                INSERT INTO punishments (user_id, task_id, points, reason, warning_type, created_by)
                VALUES (?, ?, ?, ?, 'delay', ?)
            ");
            $stmt->execute([$assignedUserId, $taskId, $punishmentPoints, $reason, $userId]);
            
            // Update user performance score and warning count
            $stmt = $db->prepare("
                UPDATE users
                SET performance_score = GREATEST(0, performance_score + ?),
                    warning_count = warning_count + 1
                WHERE id = ?
            ");
            $stmt->execute([$perfDecrease, $assignedUserId]);
            
            logActivity($db, 'punishment', 'task', $taskId, $reason);
        }
        // If completed exactly on due date, no reward or punishment
    }
    
    $db->commit();
    
    logActivity($db, 'update_status', 'task', $taskId, "Task status changed to: $newStatus");
    
    echo json_encode([
        'success' => true,
        'message' => 'Task status updated successfully'
    ]);
    
} catch (Exception $e) {
    $db->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to update task: ' . $e->getMessage()]);
}
?>

