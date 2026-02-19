<?php
/**
 * List Users API Endpoint
 * FlowDesk - Task Delegation and Tracking System
 * Returns list of users with their performance data
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

requireLogin();
requireRole([ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER]);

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

$role = $_GET['role'] ?? null;

$sql = "
    SELECT id, username, email, full_name, role, performance_score, warning_count, badge, created_at
    FROM users
    WHERE 1=1
";

$params = [];

if ($role) {
    $sql .= " AND role = ?";
    $params[] = $role;
}

$sql .= " ORDER BY performance_score DESC, created_at ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

echo json_encode([
    'success' => true,
    'users' => $users
]);
?>

