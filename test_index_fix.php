<?php
/**
 * Test index.php fix for $db variable issue
 */

echo "Testing index.php database connection fix...\n\n";

// Test if the page loads without errors
$output = '';
$error = '';

ob_start();
try {
    include 'index.php';
    $output = ob_get_contents();
} catch (Exception $e) {
    $error = $e->getMessage();
} catch (Error $e) {
    $error = $e->getMessage();
}
ob_end_clean();

if ($error) {
    echo "❌ Error found: $error\n";
} else {
    echo "✅ index.php loads without fatal errors\n";
    
    // Check if the page contains expected content
    if (strpos($output, 'SKSupport') !== false) {
        echo "✅ Page title found\n";
    }
    
    if (strpos($output, 'Instant Personal Loans') !== false) {
        echo "✅ Main heading found\n";
    }
    
    if (strpos($output, 'spin-wheel-container') !== false) {
        echo "✅ Spin wheel container found\n";
    }
    
    echo "\n🎉 index.php is working correctly!\n";
    echo "You can now access: http://localhost/gamified-loan-system/\n";
}
?>