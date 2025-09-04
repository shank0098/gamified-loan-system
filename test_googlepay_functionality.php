<?php
/**
 * Test Google Pay Number Functionality
 * This script tests the complete Google Pay number integration
 */

require_once 'includes/LoanManager.php';
require_once 'config/database.php';

echo "=== Google Pay Number Integration Test ===\n\n";

// Test 1: Check if google_pay_number column exists in loans table
try {
    $db = getDB();
    $stmt = $db->query("DESCRIBE loans google_pay_number");
    $result = $stmt->fetch();
    
    if ($result) {
        echo "✅ google_pay_number column exists in loans table\n";
        echo "   Type: " . $result['Type'] . "\n";
        echo "   Null: " . $result['Null'] . "\n";
        echo "   Default: " . ($result['Default'] ?? 'NULL') . "\n\n";
    } else {
        echo "❌ google_pay_number column not found in loans table\n\n";
    }
} catch (Exception $e) {
    echo "❌ Error checking google_pay_number column: " . $e->getMessage() . "\n\n";
}

// Test 2: Check if LoanManager::applyForLoan accepts googlePayNumber parameter
try {
    $loanManager = new LoanManager();
    $reflection = new ReflectionMethod($loanManager, 'applyForLoan');
    $params = $reflection->getParameters();
    
    $hasGooglePayParam = false;
    foreach ($params as $param) {
        if ($param->getName() === 'googlePayNumber') {
            $hasGooglePayParam = true;
            break;
        }
    }
    
    if ($hasGooglePayParam) {
        echo "✅ LoanManager::applyForLoan accepts googlePayNumber parameter\n\n";
    } else {
        echo "❌ LoanManager::applyForLoan does not accept googlePayNumber parameter\n\n";
    }
} catch (Exception $e) {
    echo "❌ Error checking LoanManager method: " . $e->getMessage() . "\n\n";
}

// Test 3: Check if apply_loan.php includes Google Pay number input
try {
    $content = file_get_contents('apply_loan.php');
    if (strpos($content, 'google_pay_number') !== false) {
        echo "✅ apply_loan.php contains Google Pay number input field\n\n";
    } else {
        echo "❌ apply_loan.php does not contain Google Pay number input field\n\n";
    }
} catch (Exception $e) {
    echo "❌ Error checking apply_loan.php: " . $e->getMessage() . "\n\n";
}

// Test 4: Check if admin panel displays Google Pay number
try {
    $content = file_get_contents('admin/loan_management.php');
    if (strpos($content, 'google_pay_number') !== false) {
        echo "✅ admin/loan_management.php displays Google Pay number\n\n";
    } else {
        echo "❌ admin/loan_management.php does not display Google Pay number\n\n";
    }
} catch (Exception $e) {
    echo "❌ Error checking admin/loan_management.php: " . $e->getMessage() . "\n\n";
}

// Test 5: Manual testing instructions
echo "=== Manual Testing Instructions ===\n\n";
echo "1. Complete a 7-step registration at: http://localhost:8000/register_multistep.php\n";
echo "2. Upload all required documents\n";
echo "3. Go to loan application: http://localhost:8000/apply_loan.php\n";
echo "4. Enter Google Pay number (10 digits) in the new input field\n";
echo "5. Submit loan application\n";
echo "6. Login as admin at: http://localhost:8000/admin/\n";
echo "7. Go to Loan Management and verify Google Pay number is displayed\n";
echo "8. Check database: SELECT id, google_pay_number FROM loans ORDER BY id DESC LIMIT 1\n\n";

echo "=== Test Complete ===\n";
?>