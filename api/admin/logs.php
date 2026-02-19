<?php
/**
 * Activity Logs API Endpoint
 * FlowDesk - Task Delegation and Tracking System
 * Returns system activity logs (Super Admin only)
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

requireSuperAdmin();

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

$actionType = $_GET['action_type'] ?? null;
$entityType = $_GET['entity_type'] ?? null;
$userId = $_GET['user_id'] ?? null;
$limit = (int)($_GET['limit'] ?? 100);

$sql = "
    SELECT al.*, u.full_name as user_name, u.username
    FROM activity_logs al
    LEFT JOIN users u ON al.user_id = u.id
    WHERE 1=1
";

$params = [];

if ($actionType) {
    $sql .= " AND al.action_type = ?";
    $params[] = $actionType;
}

if ($entityType) {
    $sql .= " AND al.entity_type = ?";
    $params[] = $entityType;
}

if ($userId) {
    $sql .= " AND al.user_id = ?";
    $params[] = $userId;
}

$sql .= " ORDER BY al.created_at DESC LIMIT ?";
$params[] = $limit;

$stmt = $db->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

echo json_encode([
    'success' => true,
    'logs' => $logs
]);
?>

