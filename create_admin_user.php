<?php
require_once 'config/database.php';

// Create admin user for testing
try {
    $db = getDB();
    
    // Check if admin already exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute(['admin@example.com']);
    $existing = $stmt->fetch();
    
    if (!$existing) {
        // Create admin user
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (name, email, password, mobile_number, user_type, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            'Admin User',
            'admin@example.com',
            $password,
            '9999999999',
            'admin',
            1
        ]);
        
        echo "Admin user created successfully!<br>";
        echo "Email: admin@example.com<br>";
        echo "Password: admin123<br>";
    } else {
        echo "Admin user already exists.<br>";
    }
    
    echo '<a href="login.php?redirect=admin">Go to Admin Login</a>';
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>