<?php
require_once 'config/database.php';

try {
    $db = getDB();
    $db->exec("
        CREATE TABLE registration_sessions (
            id INT PRIMARY KEY AUTO_INCREMENT,
            session_id VARCHAR(255) NOT NULL,
            step_data JSON,
            current_step INT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            expires_at TIMESTAMP NULL,
            INDEX(session_id)
        )
    ");
    echo "✓ Registration sessions table created successfully!\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'already exists') !== false) {
        echo "⚠ Registration sessions table already exists\n";
    } else {
        echo "✗ Error: " . $e->getMessage() . "\n";
    }
}
?>