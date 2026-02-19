<?php
/**
 * Logout API Endpoint
 * FlowDesk - Task Delegation and Tracking System
 */

require_once '../../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

requireLogin();

$userId = getCurrentUserId();

// Destroy session
session_unset();
session_destroy();

echo json_encode([
    'success' => true,
    'message' => 'Logout successful'
]);
?>

