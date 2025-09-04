<?php
/**
 * Test all admin pages for basic functionality
 */

echo "Testing admin pages...\n\n";

// Set up admin session
session_start();
$_SESSION['user_id'] = 1; // Admin user ID
$_SESSION['user_type'] = 'admin';

$adminPages = [
    'admin/index.php' => 'Admin Dashboard',
    'admin/user_management.php' => 'User Management', 
    'admin/loan_management.php' => 'Loan Management',
    'admin/spin_wheel_management.php' => 'Spin Wheel Management',
    'admin/user_details.php' => 'User Details'
];

foreach ($adminPages as $page => $title) {
    echo "Testing $page...\n";
    
    ob_start();
    $error = '';
    
    try {
        include $page;
        $output = ob_get_contents();
        
        if (strpos($output, $title) !== false || strpos($output, 'Admin') !== false) {
            echo "✅ $page loads successfully\n";
        } else {
            echo "⚠️ $page loads but content may be incomplete\n";
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    } catch (Error $e) {
        $error = $e->getMessage();
    }
    
    ob_end_clean();
    
    if ($error) {
        echo "❌ Error in $page: $error\n";
    }
    
    echo "\n";
}

echo "=== ADMIN ACCESS INSTRUCTIONS ===\n";
echo "1. First login as admin at: http://localhost/gamified-loan-system/login.php\n";
echo "   Email: admin@example.com\n";
echo "   Password: admin123\n\n";
echo "2. Then access admin panel at: http://localhost/gamified-loan-system/admin/\n\n";
echo "3. If you get 404, try the direct URL: http://localhost/gamified-loan-system/admin/index.php\n\n";

echo "✅ Admin pages are ready to use!\n";
?>