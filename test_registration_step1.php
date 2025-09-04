<?php
/**
 * Test Registration Step 1
 * Simple test to see if step 1 validation works
 */

session_start();
require_once 'config/database.php';
require_once 'includes/MultiStepRegistration.php';

header('Content-Type: application/json');

// Test step 1 with sample data
$registration = new MultiStepRegistration();

// Simulate step 1 data
$testData = [
    'full_name' => 'Test User',
    'email' => 'test@example.com',
    'mobile_number' => '9876543210',
    'username' => 'testuser123',
    'password' => 'TestPass123',
    'confirm_password' => 'TestPass123'
];

$response = $registration->processStep(1, $testData);
echo json_encode($response, JSON_PRETTY_PRINT);
?>