<?php
require_once 'config.php';
require_once 'classes.php';

requireLogin();

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    User::logout();
}

// Route to appropriate dashboard based on role
switch ($_SESSION['role']) {
    case 'admin':
        require_once 'admin_dashboard.php';
        break;
    case 'secretary':
        require_once 'secretary_dashboard.php';
        break;
    case 'captain':
        require_once 'captain_dashboard.php';
        break;
    case 'staff':
        require_once 'staff_dashboard.php';
        break;
    case 'resident':
        require_once 'resident_dashboard.php';
        break;
    default:
        redirect('unauthorized.php');
}
?>