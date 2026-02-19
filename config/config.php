<?php
/**
 * Application Configuration
 * FlowDesk - Task Delegation and Tracking System
 */

/*
|--------------------------------------------------------------------------
| Prevent Direct Access
|--------------------------------------------------------------------------
*/
if (php_sapi_name() !== 'cli' && basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    http_response_code(403);
    exit('Direct access not allowed');
}

/*
|--------------------------------------------------------------------------
| Session Configuration
|--------------------------------------------------------------------------
*/
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS
session_start();

/*
|--------------------------------------------------------------------------
| Error Reporting (Disable in Production)
|--------------------------------------------------------------------------
*/
error_reporting(E_ALL);
ini_set('display_errors', 1);

/*
|--------------------------------------------------------------------------
| Timezone
|--------------------------------------------------------------------------
*/
date_default_timezone_set('UTC');

/*

 Database Configuration (PDO)
*/
define('DB_HOST', 'localhost');
define('DB_NAME', 'flowdesk');
define('DB_USER', 'root');
define('DB_PASS', ''); // XAMPP default password is empty

try {
    $db = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

/*

Application Role Constants

*/
define('ROLE_SUPER_ADMIN', 'super_admin');
define('ROLE_ADMIN', 'admin');
define('ROLE_MANAGER', 'manager');
define('ROLE_EMPLOYEE', 'employee');

/*
| Task Status Constants
*/
define('STATUS_TO_DO', 'to_do');
define('STATUS_IN_PROGRESS', 'in_progress');
define('STATUS_REVIEW', 'review');
define('STATUS_DONE', 'done');

/*
| Task Priority Constants

*/
define('PRIORITY_LOW', 'low');
define('PRIORITY_MEDIUM', 'medium');
define('PRIORITY_HIGH', 'high');
define('PRIORITY_CRITICAL', 'critical');

/*

| Reward / Punishment Constants

*/
define('REWARD_POINTS_EARLY', 10);
define('PUNISHMENT_POINTS_LATE', -5);
define('PERFORMANCE_INCREASE_EARLY', 2);
define('PERFORMANCE_DECREASE_LATE', -1);

/*

| Helper Functions

*/
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getCurrentUserRole() {
    return $_SESSION['user_role'] ?? null;
}

function requireLogin() {
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Authentication required'
        ]);
        exit;
    }
}

function requireRole(array $allowedRoles) {
    requireLogin();
    if (!in_array(getCurrentUserRole(), $allowedRoles)) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Insufficient permissions'
        ]);
        exit;
    }
}

function requireSuperAdmin() {
    requireRole([ROLE_SUPER_ADMIN]);
}

function canManageRole($targetRole) {
    $currentRole = getCurrentUserRole();

    $roleHierarchy = [
        ROLE_SUPER_ADMIN => 4,
        ROLE_ADMIN       => 3,
        ROLE_MANAGER     => 2,
        ROLE_EMPLOYEE    => 1
    ];

    if ($currentRole === ROLE_SUPER_ADMIN) {
        return true;
    }

    return ($roleHierarchy[$currentRole] ?? 0) > ($roleHierarchy[$targetRole] ?? 0);
}

/*

| Activity Logger

*/
function logActivity($db, $actionType, $entityType, $entityId, $description) {
    if (!$db) {
        error_log("logActivity: Database connection missing");
        return;
    }

    $userId = getCurrentUserId();
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    try {
        $stmt = $db->prepare("
            INSERT INTO activity_logs 
            (user_id, action_type, entity_type, entity_id, description, ip_address)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $userId,
            $actionType,
            $entityType,
            $entityId,
            $description,
            $ipAddress
        ]);
    } catch (PDOException $e) {
        error_log("logActivity error: " . $e->getMessage());
    }
}

/*

| CORS Headers (Only for API Requests)

*/
$scriptPath = $_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? '';
$isApiRequest = strpos($scriptPath, '/api/') !== false;

if ($isApiRequest) {

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Max-Age: 86400');
        http_response_code(200);
        exit;
    }

    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
}
