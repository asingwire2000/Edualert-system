<?php
// Main entry point for EduAlert System
try {
    require_once 'config/config.php';
    
    // Redirect based on login status and role
    if (isLoggedIn()) {
        switch ($_SESSION['role']) {
            case 'admin':
                redirect('admin/dashboard.php');
                break;
            case 'lecturer':
                redirect('lecturer/dashboard.php');
                break;
            case 'student':
                redirect('student/dashboard.php');
                break;
            default:
                redirect('login.php');
        }
    } else {
        redirect('login.php');
    }
} catch (Exception $e) {
    // Log error and redirect to login
    error_log("Index error: " . $e->getMessage());
    header("Location: login.php");
    exit();
}
?>
