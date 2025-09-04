<?php
/**
 * Add Multi-Step Registration Features to Existing Database
 */

require_once 'config/database.php';

try {
    echo "Adding multi-step registration features to existing database...\n\n";
    
    $db = getDB();
    
    // 1. Add new columns to users table
    echo "=== ADDING COLUMNS TO USERS TABLE ===\n";
    
    $newColumns = [
        "ADD COLUMN mobile_number VARCHAR(15) NULL AFTER phone",
        "ADD COLUMN gender ENUM('Male', 'Female', 'Other') NULL",
        "ADD COLUMN city_id INT NULL",
        "ADD COLUMN location_lat DECIMAL(10, 8) NULL",
        "ADD COLUMN location_lng DECIMAL(11, 8) NULL",
        "ADD COLUMN contacts_data JSON NULL",
        "ADD COLUMN registration_completed BOOLEAN DEFAULT FALSE",
        "ADD COLUMN loan_status ENUM('none', 'pending', 'approved', 'rejected') DEFAULT 'none'"
    ];
    
    foreach ($newColumns as $column) {
        try {
            $db->exec("ALTER TABLE users $column");
            echo "✓ Added: " . explode(' ', $column)[2] . "\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
                echo "⚠ Already exists: " . explode(' ', $column)[2] . "\n";
            } else {
                echo "✗ Error adding " . explode(' ', $column)[2] . ": " . $e->getMessage() . "\n";
            }
        }
    }
    
    // 2. Create cities table
    echo "\n=== CREATING CITIES TABLE ===\n";
    try {
        $db->exec("
            CREATE TABLE cities (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(100) NOT NULL,
                state VARCHAR(100),
                country VARCHAR(100) DEFAULT 'India',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        echo "✓ Cities table created\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'already exists') !== false) {
            echo "⚠ Cities table already exists\n";
        } else {
            echo "✗ Error creating cities table: " . $e->getMessage() . "\n";
        }
    }
    
    // 3. Create registration_sessions table
    echo "\n=== CREATING REGISTRATION SESSIONS TABLE ===\n";
    try {
        $db->exec("
            CREATE TABLE registration_sessions (
                id INT PRIMARY KEY AUTO_INCREMENT,
                session_id VARCHAR(255) NOT NULL,
                step_data JSON,
                current_step INT DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                expires_at TIMESTAMP,
                INDEX(session_id)
            )
        ");
        echo "✓ Registration sessions table created\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'already exists') !== false) {
            echo "⚠ Registration sessions table already exists\n";
        } else {
            echo "✗ Error creating registration sessions table: " . $e->getMessage() . "\n";
        }
    }
    
    // 4. Add foreign key constraint
    echo "\n=== ADDING FOREIGN KEY CONSTRAINTS ===\n";
    try {
        $db->exec("ALTER TABLE users ADD CONSTRAINT fk_users_city FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE SET NULL");
        echo "✓ Foreign key constraint added\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'already exists') !== false || strpos($e->getMessage(), 'Duplicate') !== false) {
            echo "⚠ Foreign key constraint already exists\n";
        } else {
            echo "✗ Error adding foreign key: " . $e->getMessage() . "\n";
        }
    }
    
    // 5. Insert cities data
    echo "\n=== ADDING CITIES DATA ===\n";
    $cities = [
        ['Mumbai', 'Maharashtra'], ['Delhi', 'Delhi'], ['Bangalore', 'Karnataka'],
        ['Hyderabad', 'Telangana'], ['Chennai', 'Tamil Nadu'], ['Kolkata', 'West Bengal'],
        ['Pune', 'Maharashtra'], ['Ahmedabad', 'Gujarat'], ['Jaipur', 'Rajasthan'],
        ['Surat', 'Gujarat'], ['Lucknow', 'Uttar Pradesh'], ['Kanpur', 'Uttar Pradesh'],
        ['Nagpur', 'Maharashtra'], ['Indore', 'Madhya Pradesh'], ['Thane', 'Maharashtra'],
        ['Bhopal', 'Madhya Pradesh'], ['Visakhapatnam', 'Andhra Pradesh'], ['Patna', 'Bihar'],
        ['Vadodara', 'Gujarat'], ['Ghaziabad', 'Uttar Pradesh'], ['Ludhiana', 'Punjab'],
        ['Agra', 'Uttar Pradesh'], ['Nashik', 'Maharashtra'], ['Faridabad', 'Haryana'],
        ['Meerut', 'Uttar Pradesh'], ['Rajkot', 'Gujarat'], ['Varanasi', 'Uttar Pradesh']
    ];
    
    $stmt = $db->prepare("INSERT IGNORE INTO cities (name, state, country) VALUES (?, ?, 'India')");
    $addedCount = 0;
    
    foreach ($cities as $city) {
        try {
            $stmt->execute([$city[0], $city[1]]);
            if ($stmt->rowCount() > 0) {
                $addedCount++;
            }
        } catch (PDOException $e) {
            echo "⚠ Error adding city {$city[0]}: " . $e->getMessage() . "\n";
        }
    }
    
    echo "✓ Added $addedCount cities to database\n";
    
    // 6. Update existing users to have registration_completed = TRUE
    echo "\n=== UPDATING EXISTING USERS ===\n";
    try {
        $result = $db->exec("UPDATE users SET registration_completed = TRUE WHERE registration_completed IS NULL OR registration_completed = FALSE");
        echo "✓ Updated $result existing users to mark registration as completed\n";
    } catch (PDOException $e) {
        echo "✗ Error updating existing users: " . $e->getMessage() . "\n";
    }
    
    // 7. Create indexes
    echo "\n=== CREATING INDEXES ===\n";
    $indexes = [
        "CREATE INDEX idx_users_mobile ON users(mobile_number)",
        "CREATE INDEX idx_users_registration_completed ON users(registration_completed)",
        "CREATE INDEX idx_users_loan_status ON users(loan_status)",
        "CREATE INDEX idx_cities_name ON cities(name)"
    ];
    
    foreach ($indexes as $index) {
        try {
            $db->exec($index);
            echo "✓ Created index\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
                echo "⚠ Index already exists\n";
            } else {
                echo "✗ Error creating index: " . $e->getMessage() . "\n";
            }
        }
    }
    
    echo "\n" . str_repeat("=", 60) . "\n";
    echo "🎉 Multi-step registration features added successfully!\n";
    echo "Your database is now ready for the multi-step registration system.\n";
    echo str_repeat("=", 60) . "\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>