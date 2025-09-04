<?php
/**
 * Test admin access and debug any issues
 */

echo "Testing admin access...\n\n";

try {
    // Test 1: Check if admin files exist
    echo "=== CHECKING ADMIN FILES ===\n";
    $adminFiles = [
        'admin/index.php',
        'admin/user_management.php', 
        'admin/loan_management.php',
        'admin/spin_wheel_management.php'
    ];
    
    foreach ($adminFiles as $file) {
        if (file_exists($file)) {
            echo "✅ $file exists\n";
        } else {
            echo "❌ $file missing\n";
        }
    }
    
    // Test 2: Check required includes
    echo "\n=== CHECKING REQUIRED INCLUDES ===\n";
    $requiredFiles = [
        'config/database.php',
        'includes/auth.php',
        'includes/LoanManager.php',
        'includes/UserModel.php'
    ];
    
    foreach ($requiredFiles as $file) {
        if (file_exists($file)) {
            echo "✅ $file exists\n";
        } else {
            echo "❌ $file missing\n";
        }
    }
    
    // Test 3: Try to load admin page
    echo "\n=== TESTING ADMIN PAGE LOAD ===\n";
    
    // Start session and set admin user
    session_start();
    $_SESSION['user_id'] = 1; // Assume admin user ID is 1
    $_SESSION['user_type'] = 'admin';
    
    ob_start();
    $error = '';
    
    try {
        include 'admin/index.php';
        $output = ob_get_contents();
        echo "✅ Admin page loads successfully\n";
        
        if (strpos($output, 'SKSupport Admin Dashboard') !== false) {
            echo "✅ Admin dashboard title found\n";
        }
        
        if (strpos($output, 'Total Users') !== false) {
            echo "✅ User statistics found\n";
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    } catch (Error $e) {
        $error = $e->getMessage();
    }
    
    ob_end_clean();
    
    if ($error) {
        echo "❌ Error loading admin page: $error\n";
        
        // Try to identify the specific issue
        if (strpos($error, 'UserModel') !== false) {
            echo "💡 Issue seems to be with UserModel class\n";
        }
        if (strpos($error, 'LoanManager') !== false) {
            echo "💡 Issue seems to be with LoanManager class\n";
        }
        if (strpos($error, 'requireAdmin') !== false) {
            echo "💡 Issue seems to be with admin authentication\n";
        }
    }
    
    // Test 4: Check database connection from admin context
    echo "\n=== TESTING DATABASE FROM ADMIN CONTEXT ===\n";
    require_once 'config/database.php';
    $db = getDB();
    
    $stmt = $db->query("SELECT COUNT(*) as user_count FROM users");
    $userCount = $stmt->fetch()['user_count'];
    echo "✅ Database connection works, found $userCount users\n";
    
    // Test 5: Check admin user exists
    echo "\n=== CHECKING ADMIN USER ===\n";
    $stmt = $db->query("SELECT id, email, user_type FROM users WHERE user_type = 'admin'");
    $adminUsers = $stmt->fetchAll();
    
    if (empty($adminUsers)) {
        echo "❌ No admin users found in database\n";
        echo "💡 You need to create an admin user first\n";
    } else {
        foreach ($adminUsers as $admin) {
            echo "✅ Admin user found: {$admin['email']} (ID: {$admin['id']})\n";
        }
    }
    
    echo "\n=== SOLUTION ===\n";
    echo "If admin page shows 404, try these URLs:\n";
    echo "• http://localhost/gamified-loan-system/admin/index.php\n";
    echo "• http://localhost/gamified-loan-system/admin/\n";
    echo "\nMake sure to login as admin first:\n";
    echo "• Email: admin@example.com\n";
    echo "• Password: admin123\n";
    
} catch (Exception $e) {
    echo "❌ Test failed: " . $e->getMessage() . "\n";
}
?>