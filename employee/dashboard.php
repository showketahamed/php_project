<?php
// Employee Dashboard
require_once '../config/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

// Check if user has employee role
$userRole = getCurrentUserRole();
if ($userRole !== 'employee') {
    header('Location: ../login.php');
    exit;
}

// Redirect to main dashboard
header('Location: ../dashboard-employee.php');
exit;
?>




