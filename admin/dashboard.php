<?php
// Admin Dashboard
require_once '../config/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

// Check if user has admin role
$userRole = getCurrentUserRole();
if ($userRole !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Redirect to main dashboard
header('Location: ../dashboard-admin.php');
exit;
?>




