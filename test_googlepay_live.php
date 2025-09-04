<?php
/**
 * Live Google Pay Functionality Test
 * Tests Google Pay integration with proper database connection
 */

require_once 'config/database.php';

echo "=== Google Pay Number Integration Test ===\n\n";

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    // Test 1: Check if google_pay_number column exists
    echo "Test 1: Checking google_pay_number column...\n";
    $stmt = $conn->query("SHOW COLUMNS FROM loans LIKE 'google_pay_number'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "✅ google_pay_number column exists in loans table\n";
        echo "   Type: " . $result['Type'] . "\n";
        echo "   Null: " . $result['Null'] . "\n";
        echo "   Default: " . ($result['Default'] ?? 'NULL') . "\n\n";
    } else {
        echo "❌ google_pay_number column not found in loans table\n\n";
    }
    
    // Test 2: Check if any loans have Google Pay numbers
    echo "Test 2: Checking for existing Google Pay numbers...\n";
    $stmt = $conn->query("SELECT id, google_pay_number FROM loans WHERE google_pay_number IS NOT NULL ORDER BY id DESC LIMIT 3");
    $loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($loans)) {
        echo "✅ Found loans with Google Pay numbers:\n";
        foreach ($loans as $loan) {
            echo "   Loan ID: " . $loan['id'] . ", Google Pay: " . $loan['google_pay_number'] . "\n";
        }
    } else {
        echo "ℹ️ No loans with Google Pay numbers found yet\n";
    }
    
    echo "\n";
    
    // Test 3: Check apply_loan.php for Google Pay field
    echo "Test 3: Checking apply_loan.php for Google Pay input...\n";
    if (file_exists('apply_loan.php')) {
        $content = file_get_contents('apply_loan.php');
        if (strpos($content, 'google_pay_number') !== false) {
            echo "✅ apply_loan.php contains Google Pay number input field\n";
        } else {
            echo "❌ apply_loan.php does not contain Google Pay number input field\n";
        }
    } else {
        echo "❌ apply_loan.php not found\n";
    }
    
    echo "\n";
    
    // Test 4: Check admin panel for Google Pay display
    echo "Test 4: Checking admin panel for Google Pay display...\n";
    if (file_exists('admin/loan_management.php')) {
        $content = file_get_contents('admin/loan_management.php');
        if (strpos($content, 'google_pay_number') !== false) {
            echo "✅ admin/loan_management.php displays Google Pay number\n";
        } else {
            echo "❌ admin/loan_management.php does not display Google Pay number\n";
        }
    } else {
        echo "❌ admin/loan_management.php not found\n";
    }
    
    echo "\n=== Test Complete ===\n";
    
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}

// Test 5: Manual testing instructions
echo "\n=== Manual Testing Instructions ===\n";
echo "1. Complete a 7-step registration at: http://localhost:8002/register_multistep.php\n";
echo "2. Upload all required documents\n";
echo "3. Go to loan application: http://localhost:8002/apply_loan.php\n";
echo "4. Enter Google Pay number (10 digits) in the new input field\n";
echo "5. Submit loan application\n";
echo "6. Login as admin at: http://localhost:8002/admin/\n";
echo "7. Go to Loan Management and verify Google Pay number is displayed\n";
echo "8. Check database: SELECT id, google_pay_number FROM loans ORDER BY id DESC LIMIT 1\n\n";
?>