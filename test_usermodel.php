<?php
/**
 * Test UserModel functionality
 */

session_start();
require_once 'config/database.php';
require_once 'includes/UserModel.php';

echo "<h2>Testing UserModel</h2>";

try {
    $userModel = new UserModel();
    
    // Test 1: Get user statistics
    echo "<h3>Test 1: User Statistics</h3>";
    $stats = $userModel->getUserStats();
    echo "✅ Total users: " . $stats['total_users'] . "<br>";
    echo "✅ Completed registration: " . $stats['completed_registration'] . "<br>";
    echo "✅ Incomplete registration: " . $stats['incomplete_registration'] . "<br>";
    
    if (!empty($stats['users_by_city'])) {
        echo "✅ Users by city:<br>";
        foreach ($stats['users_by_city'] as $cityData) {
            echo "&nbsp;&nbsp;• " . ($cityData['name'] ?: 'No city') . ": " . $cityData['count'] . "<br>";
        }
    }
    echo "<br>";
    
    // Test 2: Validation
    echo "<h3>Test 2: Data Validation</h3>";
    $testData = [
        'mobile_number' => '9876543210',
        'email' => 'test@example.com',
        'full_name' => 'Test User',
        'gender' => 'Male',
        'city_id' => 1
    ];
    
    $errors = $userModel->validateUserData($testData);
    if (empty($errors)) {
        echo "✅ Validation passed for valid data<br>";
    } else {
        echo "❌ Validation failed: " . implode(', ', $errors) . "<br>";
    }
    
    // Test invalid data
    $invalidData = [
        'mobile_number' => '123', // Invalid mobile
        'email' => 'invalid-email', // Invalid email
        'full_name' => 'A', // Too short
        'gender' => 'Invalid', // Invalid gender
        'city_id' => 999 // Non-existent city
    ];
    
    $errors = $userModel->validateUserData($invalidData);
    if (!empty($errors)) {
        echo "✅ Validation correctly caught " . count($errors) . " errors<br>";
    } else {
        echo "❌ Validation should have caught errors<br>";
    }
    echo "<br>";
    
    // Test 3: Check existing data
    echo "<h3>Test 3: Checking Existing Data</h3>";
    
    // Check if admin email exists
    $adminExists = $userModel->emailExists('admin@example.com');
    echo ($adminExists ? "✅" : "❌") . " Admin email exists: " . ($adminExists ? "Yes" : "No") . "<br>";
    
    // Check non-existent email
    $fakeExists = $userModel->emailExists('nonexistent@example.com');
    echo (!$fakeExists ? "✅" : "❌") . " Non-existent email check: " . ($fakeExists ? "Found (wrong)" : "Not found (correct)") . "<br>";
    echo "<br>";
    
    // Test 4: Get all users
    echo "<h3>Test 4: Get All Users</h3>";
    $result = $userModel->getAllUsers(1, 5); // Get first 5 users
    echo "✅ Found " . count($result['users']) . " users (page 1, limit 5)<br>";
    echo "✅ Total users in database: " . $result['total'] . "<br>";
    echo "✅ Total pages: " . $result['total_pages'] . "<br>";
    
    if (!empty($result['users'])) {
        echo "Sample user data:<br>";
        $user = $result['users'][0];
        echo "&nbsp;&nbsp;• ID: " . $user['id'] . "<br>";
        echo "&nbsp;&nbsp;• Name: " . $user['full_name'] . "<br>";
        echo "&nbsp;&nbsp;• Email: " . $user['email'] . "<br>";
        echo "&nbsp;&nbsp;• Registration completed: " . ($user['registration_completed'] ? 'Yes' : 'No') . "<br>";
        echo "&nbsp;&nbsp;• City: " . ($user['city_name'] ?: 'Not set') . "<br>";
    }
    echo "<br>";
    
    // Test 5: Missing permissions check
    echo "<h3>Test 5: Missing Permissions Check</h3>";
    if (!empty($result['users'])) {
        $testUser = $result['users'][0];
        $missing = $userModel->getMissingPermissions($testUser['id']);
        
        if (empty($missing)) {
            echo "✅ User " . $testUser['full_name'] . " has all permissions<br>";
        } else {
            echo "⚠ User " . $testUser['full_name'] . " is missing: " . implode(', ', $missing) . "<br>";
        }
    }
    
    echo "<br><h3>✅ All UserModel tests completed!</h3>";
    
} catch (Exception $e) {
    echo "❌ Error during testing: " . $e->getMessage() . "<br>";
    echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>";
}
?>