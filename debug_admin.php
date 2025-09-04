<?php
require_once 'config/database.php';

try {
    $db = getDB();
    
    // Check users table structure
    $stmt = $db->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<h3>Users Table Structure:</h3>";
    foreach ($columns as $column) {
        echo $column['Field'] . " - " . $column['Type'] . "<br>";
    }
    
    echo "<br>";
    
    // Check admin user
    $stmt = $db->prepare("SELECT id, full_name, email, password_hash, user_type, is_active FROM users WHERE email = ?");
    $stmt->execute(['admin@example.com']);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "<h3>Admin User Found:</h3>";
        echo "ID: " . $admin['id'] . "<br>";
        echo "Full Name: " . $admin['full_name'] . "<br>";
        echo "Email: " . $admin['email'] . "<br>";
        echo "User Type: " . $admin['user_type'] . "<br>";
        echo "Active: " . $admin['is_active'] . "<br>";
        echo "Password field: " . (empty($admin['password_hash']) ? 'EMPTY' : 'SET') . "<br>";
        if (!empty($admin['password_hash'])) {
            echo "Password hash length: " . strlen($admin['password_hash']) . "<br>";
        }
    } else {
        echo "<h3>Admin user not found. Creating new admin...</h3>";
        
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (full_name, email, password_hash, mobile_number, user_type, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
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
    }
    
    echo '<br><a href="login.php?redirect=admin">Go to Admin Login</a>';
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>