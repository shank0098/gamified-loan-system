<?php
/**
 * Database Migration Runner for Multi-Step Registration
 * This script applies the database changes needed for multi-step registration
 */

require_once 'config/database.php';

try {
    echo "Starting multi-step registration database migration...\n";
    
    // Get database connection
    $db = getDB();
    
    // Read the migration SQL file
    $migrationSQL = file_get_contents('database_migration_multistep.sql');
    
    if ($migrationSQL === false) {
        throw new Exception("Could not read migration file");
    }
    
    // Split the SQL into individual statements
    $statements = array_filter(
        array_map('trim', explode(';', $migrationSQL)),
        function($stmt) {
            return !empty($stmt) && 
                   !preg_match('/^--/', $stmt) && 
                   !preg_match('/^\/\*/', $stmt) &&
                   !preg_match('/^SELECT.*as Status/', $stmt) &&
                   !preg_match('/^SELECT.*as.*Credentials/', $stmt);
        }
    );
    
    $successCount = 0;
    $errorCount = 0;
    
    // Execute each statement
    foreach ($statements as $statement) {
        try {
            // Skip empty statements and comments
            if (empty(trim($statement))) continue;
            
            $db->exec($statement);
            $successCount++;
            echo "✓ Executed statement successfully\n";
            
        } catch (PDOException $e) {
            // Check if it's a "column already exists" or "table already exists" error
            if (strpos($e->getMessage(), 'Duplicate column name') !== false ||
                strpos($e->getMessage(), 'Table') !== false && strpos($e->getMessage(), 'already exists') !== false) {
                echo "⚠ Skipped (already exists): " . substr($statement, 0, 50) . "...\n";
            } else {
                echo "✗ Error executing statement: " . $e->getMessage() . "\n";
                echo "Statement: " . substr($statement, 0, 100) . "...\n";
                $errorCount++;
            }
        }
    }
    
    // Verify the migration by checking if new tables exist
    echo "\nVerifying migration...\n";
    
    // Check if cities table exists
    $result = $db->query("SHOW TABLES LIKE 'cities'");
    if ($result->rowCount() > 0) {
        echo "✓ Cities table created successfully\n";
        
        // Check cities count
        $cityCount = $db->query("SELECT COUNT(*) as count FROM cities")->fetch()['count'];
        echo "✓ $cityCount cities added to database\n";
    }
    
    // Check if registration_sessions table exists
    $result = $db->query("SHOW TABLES LIKE 'registration_sessions'");
    if ($result->rowCount() > 0) {
        echo "✓ Registration sessions table created successfully\n";
    }
    
    // Check if new columns were added to users table
    $result = $db->query("SHOW COLUMNS FROM users LIKE 'mobile_number'");
    if ($result->rowCount() > 0) {
        echo "✓ New columns added to users table successfully\n";
    }
    
    echo "\n" . str_repeat("=", 50) . "\n";
    echo "Migration completed!\n";
    echo "Successful operations: $successCount\n";
    echo "Errors/Skipped: $errorCount\n";
    echo str_repeat("=", 50) . "\n";
    
    if ($errorCount == 0) {
        echo "🎉 Database is ready for multi-step registration!\n";
    } else {
        echo "⚠ Some operations had issues. Please check the output above.\n";
    }
    
} catch (Exception $e) {
    echo "❌ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
?>