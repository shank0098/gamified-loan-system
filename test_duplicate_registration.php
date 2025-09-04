<?php
// Test duplicate registration data to see specific error messages
require_once 'includes/MultiStepRegistration.php';

// Simulate POST data with duplicate email and mobile
$_POST['step'] = 1;
$_POST['full_name'] = 'Test User Duplicate';
$_POST['email'] = 'test1755700468@example.com'; // Duplicate email
$_POST['mobile_number'] = '9755700468'; // Duplicate mobile
$_POST['username'] = 'testuserduplicate';
$_POST['password'] = 'TestPass123';
$_POST['confirm_password'] = 'TestPass123';

echo "Testing duplicate registration data...\n";
echo "Email: test1755700468@example.com\n";
echo "Mobile: 9755700468\n\n";

$registration = new MultiStepRegistration();
$response = $registration->processStep(1, $_POST);

echo "Server Response:\n";
echo json_encode($response, JSON_PRETTY_PRINT);
echo "\n\n";

// Check if we have specific errors
if (isset($response['errors'])) {
    echo "Specific Errors Found:\n";
    foreach ($response['errors'] as $field => $error) {
        echo "- {$field}: {$error}\n";
    }
} else {
    echo "No specific errors returned\n";
}
?>