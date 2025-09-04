<?php
require_once 'config/database.php';

try {
    $db = getDB();
    $db->exec('ALTER TABLE loans ADD COLUMN google_pay_number VARCHAR(20) NULL AFTER repayment_amount');
    echo "✅ Successfully added google_pay_number column to loans table\n";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "ℹ️ google_pay_number column already exists\n";
    } else {
        echo "❌ Error: " . $e->getMessage() . "\n";
    }
}
?>