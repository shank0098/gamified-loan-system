<?php
/**
 * Create user_spin_settings table for dynamic spin wheel management
 */

require_once 'config/database.php';

try {
    echo "Creating user_spin_settings table...\n\n";
    
    $db = getDB();
    
    // Create user_spin_settings table
    $db->exec("
        CREATE TABLE IF NOT EXISTS user_spin_settings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            spin_enabled BOOLEAN DEFAULT TRUE,
            custom_message TEXT NULL,
            offer_type ENUM('amount', 'percentage', 'special') NULL,
            offer_value VARCHAR(50) NULL,
            daily_spin_limit INT DEFAULT 3,
            updated_by INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_user (user_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
    
    echo "✅ user_spin_settings table created successfully!\n\n";
    
    // Create indexes for better performance
    $db->exec("CREATE INDEX idx_spin_enabled ON user_spin_settings(spin_enabled)");
    $db->exec("CREATE INDEX idx_offer_type ON user_spin_settings(offer_type)");
    
    echo "✅ Indexes created successfully!\n\n";
    
    // Insert some sample settings for testing
    $stmt = $db->query("SELECT id FROM users WHERE user_type != 'admin' LIMIT 2");
    $users = $stmt->fetchAll();
    
    if (!empty($users)) {
        // Enable spin for first user with custom offer
        $stmt = $db->prepare("
            INSERT IGNORE INTO user_spin_settings (user_id, spin_enabled, custom_message, offer_type, offer_value, updated_by)
            VALUES (?, TRUE, 'Special offer just for you! Spin to win ₹2000!', 'amount', '2000', 1)
        ");
        $stmt->execute([$users[0]['id']]);
        
        if (isset($users[1])) {
            // Disable spin for second user
            $stmt = $db->prepare("
                INSERT IGNORE INTO user_spin_settings (user_id, spin_enabled, custom_message, updated_by)
                VALUES (?, FALSE, 'Spin wheel temporarily disabled for maintenance', 1)
            ");
            $stmt->execute([$users[1]['id']]);
        }
        
        echo "✅ Sample spin settings created for testing!\n\n";
    }
    
    echo "=== TABLE STRUCTURE ===\n";
    $stmt = $db->query("DESCRIBE user_spin_settings");
    $columns = $stmt->fetchAll();
    
    foreach ($columns as $column) {
        echo "• {$column['Field']} ({$column['Type']}) - {$column['Null']} {$column['Key']}\n";
    }
    
    echo "\n🎯 Admin can now control spin wheel for individual users!\n";
    echo "Access: http://localhost/gamified-loan-system/admin/spin_wheel_management.php\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>