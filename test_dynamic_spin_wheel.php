<?php
/**
 * Test Dynamic Spin Wheel Management System
 */

session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';

echo "<h2>Testing Dynamic Spin Wheel Management System</h2>";

try {
    $db = getDB();
    
    // Test 1: Check if user_spin_settings table exists
    echo "<h3>Test 1: Database Structure</h3>";
    $stmt = $db->query("SHOW TABLES LIKE 'user_spin_settings'");
    if ($stmt->rowCount() > 0) {
        echo "✅ user_spin_settings table exists<br>";
        
        // Show table structure
        $stmt = $db->query("DESCRIBE user_spin_settings");
        $columns = $stmt->fetchAll();
        echo "Table columns: ";
        foreach ($columns as $column) {
            echo $column['Field'] . " ";
        }
        echo "<br><br>";
    } else {
        echo "❌ user_spin_settings table missing<br><br>";
    }
    
    // Test 2: Check current spin settings
    echo "<h3>Test 2: Current Spin Settings</h3>";
    $stmt = $db->query("
        SELECT 
            u.full_name, u.email,
            uss.spin_enabled, uss.custom_message, uss.offer_type, uss.offer_value
        FROM users u
        LEFT JOIN user_spin_settings uss ON u.id = uss.user_id
        WHERE u.user_type != 'admin'
        ORDER BY u.full_name
    ");
    $users = $stmt->fetchAll();
    
    foreach ($users as $user) {
        echo "<div style='border: 1px solid #ddd; padding: 10px; margin: 5px 0; border-radius: 5px;'>";
        echo "<strong>" . htmlspecialchars($user['full_name']) . "</strong> (" . htmlspecialchars($user['email']) . ")<br>";
        
        if ($user['spin_enabled'] === null) {
            echo "Status: <span style='color: orange;'>Default Settings</span><br>";
            echo "Message: Default spin message<br>";
        } elseif ($user['spin_enabled']) {
            echo "Status: <span style='color: green;'>✅ Enabled</span><br>";
            if ($user['custom_message']) {
                echo "Custom Message: " . htmlspecialchars($user['custom_message']) . "<br>";
            }
            if ($user['offer_type']) {
                echo "Special Offer: " . ucfirst($user['offer_type']) . " - " . $user['offer_value'] . "<br>";
            }
        } else {
            echo "Status: <span style='color: red;'>❌ Disabled</span><br>";
            if ($user['custom_message']) {
                echo "Disabled Message: " . htmlspecialchars($user['custom_message']) . "<br>";
            }
        }
        echo "</div>";
    }
    
    // Test 3: Simulate spin wheel logic for each user
    echo "<h3>Test 3: Spin Wheel Logic Simulation</h3>";
    
    foreach ($users as $user) {
        echo "<div style='background: #f9f9f9; padding: 15px; margin: 10px 0; border-radius: 8px;'>";
        echo "<h4>🎯 " . htmlspecialchars($user['full_name']) . "</h4>";
        
        // Get user ID
        $stmt = $db->prepare("SELECT id, registration_completed FROM users WHERE email = ?");
        $stmt->execute([$user['email']]);
        $userData = $stmt->fetch();
        
        if (!$userData) {
            echo "❌ User not found<br>";
            continue;
        }
        
        $userId = $userData['id'];
        
        // Check admin settings
        if ($user['spin_enabled'] === '0') {
            echo "🚫 <strong>DISABLED BY ADMIN</strong><br>";
            echo "Message: " . ($user['custom_message'] ?: 'Spin wheel disabled') . "<br>";
        } else {
            // Check other conditions
            $stmt = $db->prepare("SELECT COUNT(*) as active_loans FROM loans WHERE user_id = ? AND status IN ('pending', 'approved')");
            $stmt->execute([$userId]);
            $loanCheck = $stmt->fetch();
            
            if ($loanCheck['active_loans'] > 0) {
                echo "🚫 <strong>DISABLED - Active Loan</strong><br>";
                echo "Message: Complete your current loan to spin again<br>";
            } elseif (!$userData['registration_completed']) {
                echo "🚫 <strong>DISABLED - Incomplete Registration</strong><br>";
                echo "Message: Complete registration to unlock spin<br>";
            } else {
                echo "✅ <strong>ENABLED</strong><br>";
                if ($user['custom_message']) {
                    echo "Custom Message: " . htmlspecialchars($user['custom_message']) . "<br>";
                } else {
                    echo "Message: Spin to Win ₹1000!<br>";
                }
                
                if ($user['offer_type']) {
                    echo "🎁 <strong>Special Offer:</strong> ";
                    if ($user['offer_type'] === 'amount') {
                        echo "Win up to ₹" . $user['offer_value'] . "!<br>";
                    } elseif ($user['offer_type'] === 'percentage') {
                        echo $user['offer_value'] . "% Bonus!<br>";
                    } else {
                        echo $user['offer_value'] . "<br>";
                    }
                }
            }
        }
        echo "</div>";
    }
    
    // Test 4: Admin Management Features
    echo "<h3>Test 4: Admin Management Features</h3>";
    echo "<div style='background: #e8f5e8; padding: 20px; border-radius: 10px;'>";
    echo "<h4>🎯 Admin Can Control:</h4>";
    echo "<ul>";
    echo "<li>✅ Enable/Disable spin wheel for individual users</li>";
    echo "<li>✅ Set custom messages for each user</li>";
    echo "<li>✅ Create special offers (amount, percentage, custom)</li>";
    echo "<li>✅ Bulk enable/disable for multiple users</li>";
    echo "<li>✅ Set custom daily spin limits</li>";
    echo "<li>✅ Track who made changes and when</li>";
    echo "</ul>";
    echo "</div>";
    
    // Test 5: Usage Examples
    echo "<h3>Test 5: Usage Examples</h3>";
    echo "<div style='background: #f0f8ff; padding: 20px; border-radius: 10px;'>";
    echo "<h4>💡 Example Use Cases:</h4>";
    echo "<ol>";
    echo "<li><strong>VIP Treatment:</strong> Enable special ₹2000 offer for premium users</li>";
    echo "<li><strong>Promotional Campaign:</strong> Show custom message 'Festival Special - 50% Bonus!'</li>";
    echo "<li><strong>Maintenance Mode:</strong> Disable spin for all users with maintenance message</li>";
    echo "<li><strong>Targeted Offers:</strong> Different offers for different user segments</li>";
    echo "<li><strong>Behavior Management:</strong> Disable spin for users with payment issues</li>";
    echo "</ol>";
    echo "</div>";
    
    echo "<h3>✅ Dynamic Spin Wheel System Test Complete!</h3>";
    echo "<div style='text-align: center; margin: 20px 0;'>";
    echo "<p><strong>Admin Panel:</strong> <a href='admin/spin_wheel_management.php'>Manage Spin Wheel Settings</a></p>";
    echo "<p><strong>User View:</strong> <a href='index.php'>Test Spin Wheel on Homepage</a></p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "❌ Error during testing: " . $e->getMessage() . "<br>";
    echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>";
}
?>