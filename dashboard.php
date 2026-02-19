<?php
// Dashboard Router - Redirects to appropriate dashboard based on user role
require_once 'config/config.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$userRole = getCurrentUserRole();

// Redirect based on role
switch ($userRole) {
    case 'super_admin':
        header('Location: dashboard-superadmin.php');
        break;
    case 'admin':
        header('Location: dashboard-admin.php');
        break;
    case 'employee':
    default:
        header('Location: dashboard-employee.php');
        break;
}
exit;
?>
