<?php
/**
 * Admin Login Redirect
 * Redirects to main login page and then back to admin panel
 */

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Check if user is already logged in as admin
if (isLoggedIn() && hasRole('admin')) {
    header('Location: index.php');
    exit;
}

// If user is logged in but not admin
if (isLoggedIn() && !hasRole('admin')) {
    session_destroy();
    header('Location: ../login.php?error=admin_required&redirect=admin');
    exit;
}

// Redirect to main login with admin redirect parameter
header('Location: ../login.php?redirect=admin');
exit;
?>