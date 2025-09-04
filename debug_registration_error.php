<?php
/**
 * Debug Registration Error
 * This script helps identify what's causing the "An error occurred" message
 */

session_start();
require_once 'config/database.php';
require_once 'includes/MultiStepRegistration.php';

header('Content-Type: text/plain');

echo "=== Registration Debug Information ===\n\n";

// Check PHP errors
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "1. Session Information:\n";
echo "Session ID: " . session_id() . "\n";
echo "Session Data: " . print_r($_SESSION, true) . "\n\n";

// Check database connection
try {
    $db = getDB();
    echo "2. Database Connection: ✅ Connected successfully\n\n";
    
    // Check registration_sessions table
    $stmt = $db->query("SELECT COUNT(*) as count FROM registration_sessions");
    $result = $stmt->fetch();
    echo "3. Registration Sessions Count: " . $result['count'] . "\n\n";
    
    // Check if table exists
    $stmt = $db->query("SHOW TABLES LIKE 'registration_sessions'");
    $tableExists = $stmt->fetch();
    echo "4. Registration Sessions Table: " . ($tableExists ? "✅ Exists" : "❌ Missing") . "\n\n";
    
} catch (Exception $e) {
    echo "2. Database Error: " . $e->getMessage() . "\n\n";
}

// Test MultiStepRegistration class
try {
    $registration = new MultiStepRegistration();
    echo "5. MultiStepRegistration Class: ✅ Initialized successfully\n";
    echo "Current Step: " . $registration->getCurrentStep() . "\n\n";
} catch (Exception $e) {
    echo "5. MultiStepRegistration Error: " . $e->getMessage() . "\n\n";
}

// Check for common issues
echo "6. Common Issues Check:\n";

// Check if uploads directory is writable
$uploadsDir = __DIR__ . '/uploads/documents';
if (is_dir($uploadsDir)) {
    echo "Uploads Directory: ✅ Exists\n";
    echo "Writable: " . (is_writable($uploadsDir) ? "✅ Yes" : "❌ No") . "\n";
} else {
    echo "Uploads Directory: ❌ Missing\n";
}

// Check PHP version
$phpVersion = phpversion();
echo "PHP Version: $phpVersion\n";

// Check required extensions
$requiredExtensions = ['pdo', 'pdo_mysql', 'json', 'session'];
foreach ($requiredExtensions as $ext) {
    echo "Extension $ext: " . (extension_loaded($ext) ? "✅" : "❌") . "\n";
}

echo "\n7. Test POST Request:\n";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "POST Data: " . print_r($_POST, true) . "\n";
    echo "Files: " . print_r($_FILES, true) . "\n";
} else {
    echo "No POST data received\n";
}

echo "\n8. Test Registration Session:\n";
try {
    $stmt = $db->prepare("SELECT * FROM registration_sessions WHERE session_id = ?");
    $stmt->execute([session_id()]);
    $session = $stmt->fetch();
    
    if ($session) {
        echo "Session Found: ✅\n";
        echo "Current Step: " . $session['current_step'] . "\n";
        echo "Expires At: " . $session['expires_at'] . "\n";
        echo "Step Data: " . $session['step_data'] . "\n";
    } else {
        echo "Session Not Found: ❌ (This is normal for new sessions)\n";
    }
} catch (Exception $e) {
    echo "Session Check Error: " . $e->getMessage() . "\n";
}

echo "\n=== Debug Complete ===\n";
?>