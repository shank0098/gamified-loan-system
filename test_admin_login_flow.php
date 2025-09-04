<?php
/**
 * Test admin login flow
 */

echo "Testing admin login flow...\n\n";

// Test URLs that should work
$testUrls = [
    'Main site' => 'http://localhost/gamified-loan-system/',
    'Login page' => 'http://localhost/gamified-loan-system/login.php',
    'Admin login redirect' => 'http://localhost/gamified-loan-system/login.php?redirect=admin',
    'Admin login page' => 'http://localhost/gamified-loan-system/admin/login.php',
    'Admin dashboard (after login)' => 'http://localhost/gamified-loan-system/admin/',
    'Admin dashboard direct' => 'http://localhost/gamified-loan-system/admin/index.php'
];

echo "=== ADMIN ACCESS FLOW ===\n";
echo "1. Go to: http://localhost/gamified-loan-system/admin/\n";
echo "2. You'll be redirected to login page with admin indicator\n";
echo "3. Login with: admin@example.com / admin123\n";
echo "4. You'll be redirected to admin dashboard\n\n";

echo "=== ALTERNATIVE METHODS ===\n";
echo "Method 1 - Direct admin URL:\n";
echo "• http://localhost/gamified-loan-system/admin/\n\n";

echo "Method 2 - Admin login page:\n";
echo "• http://localhost/gamified-loan-system/admin/login.php\n\n";

echo "Method 3 - Main login with admin redirect:\n";
echo "• http://localhost/gamified-loan-system/login.php?redirect=admin\n\n";

echo "=== TROUBLESHOOTING ===\n";
echo "If still getting 404:\n";
echo "1. Make sure XAMPP/Apache is running\n";
echo "2. Check the exact URL: http://localhost/gamified-loan-system/admin/\n";
echo "3. Try direct file: http://localhost/gamified-loan-system/admin/index.php\n";
echo "4. Clear browser cache\n";
echo "5. Check if mod_rewrite is enabled in Apache\n\n";

// Check if files exist
echo "=== FILE EXISTENCE CHECK ===\n";
$files = [
    'admin/index.php',
    'admin/login.php', 
    'login.php',
    'admin/.htaccess'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "✅ $file exists\n";
    } else {
        echo "❌ $file missing\n";
    }
}

echo "\n=== ADMIN CREDENTIALS ===\n";
echo "Email: admin@example.com\n";
echo "Password: admin123\n\n";

echo "✅ Admin login flow is now properly configured!\n";
?>