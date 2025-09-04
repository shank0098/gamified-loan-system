<?php
/**
 * Check current database structure
 */

require_once 'config/database.php';

try {
    echo "Checking current database structure...\n\n";
    
    $db = getDB();
    
    // Check existing tables
    echo "=== EXISTING TABLES ===\n";
    $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        echo "✓ $table\n";
    }
    
    // Check users table structure
    echo "\n=== USERS TABLE STRUCTURE ===\n";
    $columns = $db->query("DESCRIBE users")->fetchAll();
    foreach ($columns as $column) {
        echo "- {$column['Field']} ({$column['Type']}) {$column['Null']} {$column['Key']}\n";
    }
    
    // Check if we need to add new columns
    $existingColumns = array_column($columns, 'Field');
    $neededColumns = ['mobile_number', 'gender', 'city_id', 'location_lat', 'location_lng', 'contacts_data', 'registration_completed', 'loan_status'];
    
    echo "\n=== COLUMNS NEEDED FOR MULTI-STEP REGISTRATION ===\n";
    foreach ($neededColumns as $column) {
        if (in_array($column, $existingColumns)) {
            echo "✓ $column (already exists)\n";
        } else {
            echo "✗ $column (needs to be added)\n";
        }
    }
    
    // Check if cities table exists
    echo "\n=== ADDITIONAL TABLES NEEDED ===\n";
    if (in_array('cities', $tables)) {
        echo "✓ cities table (already exists)\n";
        $cityCount = $db->query("SELECT COUNT(*) as count FROM cities")->fetch()['count'];
        echo "  - Contains $cityCount cities\n";
    } else {
        echo "✗ cities table (needs to be created)\n";
    }
    
    if (in_array('registration_sessions', $tables)) {
        echo "✓ registration_sessions table (already exists)\n";
    } else {
        echo "✗ registration_sessions table (needs to be created)\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error checking database: " . $e->getMessage() . "\n";
}
?>