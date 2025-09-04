<?php
/**
 * Create a sample user with no loans for testing spin wheel
 */

require_once 'config/database.php';
require_once 'includes/auth.php';

try {
    echo "Creating sample user for spin wheel testing...\n\n";
    
    $db = getDB();
    
    // Create a user with completed registration but no loans
    $username = 'spintest';
    $email = 'spintest@example.com';
    $password = 'test123';
    $fullName = 'Spin Test User';
    $phone = '9999999999';
    
    // Check if user already exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo "✅ User already exists: $email\n";
    } else {
        // Create new user
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $db->prepare("
            INSERT INTO users (username, email, password_hash, full_name, phone, mobile_number, 
                              registration_completed, user_type, city_id) 
            VALUES (?, ?, ?, ?, ?, ?, TRUE, 'help_taker', 1)
        ");
        $stmt->execute([$username, $email, $passwordHash, $fullName, $phone, $phone]);
        
        echo "✅ Created new user: $email\n";
    }
    
    // Make sure this user has no active loans
    $stmt = $db->prepare("UPDATE loans SET status = 'repaid' WHERE user_id = (SELECT id FROM users WHERE email = ?) AND status IN ('pending', 'approved')");
    $stmt->execute([$email]);
    
    echo "✅ Cleared any active loans for test user\n";
    
    // Clear recent spins
    $stmt = $db->prepare("DELETE FROM spin_history WHERE user_id = (SELECT id FROM users WHERE email = ?)");
    $stmt->execute([$email]);
    
    echo "✅ Cleared spin history for test user\n\n";
    
    echo "=== TEST USER CREDENTIALS ===\n";
    echo "Email: $email\n";
    echo "Password: $password\n";
    echo "Status: Registration Complete, No Active Loans\n";
    echo "Expected: Spin wheel should be ENABLED\n\n";
    
    echo "🎯 Login with this user to test the enabled spin wheel!\n";
    echo "URL: http://localhost/gamified-loan-system/login.php\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>