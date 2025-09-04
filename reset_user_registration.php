<?php
/**
 * Reset existing users to require document completion
 */

require_once 'config/database.php';

try {
    echo "Resetting user registration status...\n\n";
    
    $db = getDB();
    
    // Mark all non-admin users as needing to complete registration
    $stmt = $db->prepare("UPDATE users SET registration_completed = FALSE WHERE user_type != 'admin'");
    $result = $stmt->execute();
    $affectedRows = $stmt->rowCount();
    
    echo "✅ Updated $affectedRows users to require document completion\n";
    echo "Users will now see 'Complete Registration' button on dashboard\n";
    echo "They can complete their profile at: complete_profile.php\n\n";
    
    // Show current status
    $stmt = $db->query("
        SELECT 
            full_name, 
            email, 
            registration_completed,
            user_type
        FROM users 
        WHERE user_type != 'admin'
        ORDER BY full_name
    ");
    $users = $stmt->fetchAll();
    
    echo "=== CURRENT USER STATUS ===\n";
    foreach ($users as $user) {
        $status = $user['registration_completed'] ? "✅ Complete" : "❌ Needs Documents";
        echo "• {$user['full_name']} ({$user['email']}) - $status\n";
    }
    
    echo "\n🎉 Ready for testing!\n";
    echo "Login as any user and you'll see the 'Complete Registration' button.\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>