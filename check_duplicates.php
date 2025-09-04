<?php
require_once 'config/database.php';
require_once 'includes/MultiStepRegistration.php';

echo "=== DUPLICATE DETECTION TEST ===\n\n";

// Check database connection
try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    echo "✅ Database connected\n";
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
    exit;
}

// Check existing users
$stmt = $conn->query("SELECT email, mobile_number, full_name FROM users ORDER BY created_at DESC LIMIT 3");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Recent users:\n";
foreach ($users as $user) {
    echo "- Email: {$user['email']}, Mobile: {$user['mobile_number']}\n";
}

// Test specific duplicate checks using actual existing data
$existingEmail = $users[0]['email'];
$existingMobile = $users[0]['mobile_number'];

$testCases = [
    'email' => $existingEmail,
    'mobile' => $existingMobile
];

foreach ($testCases as $type => $value) {
    $column = $type === 'email' ? 'email' : 'mobile_number';
    $stmt = $conn->prepare("SELECT id FROM users WHERE {$column} = ?");
    $stmt->execute([$value]);
    $exists = $stmt->fetch();
    
    echo "\n{$type} check for '{$value}': " . ($exists ? "FOUND" : "NOT FOUND") . "\n";
}

// Test MultiStepRegistration validation with actual duplicates
echo "\n=== Testing MultiStepRegistration ===\n";

$testData = [
    'full_name' => 'Test User Duplicate',
    'email' => $existingEmail,
    'mobile_number' => '9876543210', // Different mobile
    'username' => 'testduplicate',
    'password' => 'TestPass123',
    'confirm_password' => 'TestPass123'
];

$registration = new MultiStepRegistration();
$response = $registration->processStep(1, $testData);

if (!$response['success'] && isset($response['errors']['email'])) {
    echo "✅ Duplicate email detection: WORKING\n";
    echo "   Error: {$response['errors']['email']}\n";
} else {
    echo "❌ Duplicate email detection issue\n";
}

// Test duplicate mobile
$testData2 = [
    'full_name' => 'Test User Duplicate',
    'email' => 'unique' . time() . '@example.com',
    'mobile_number' => $existingMobile,
    'username' => 'testduplicate2',
    'password' => 'TestPass123',
    'confirm_password' => 'TestPass123'
];

$response2 = $registration->processStep(1, $testData2);

if (!$response2['success'] && isset($response2['errors']['mobile_number'])) {
    echo "✅ Duplicate mobile detection: WORKING\n";
    echo "   Error: {$response2['errors']['mobile_number']}\n";
} else {
    echo "❌ Duplicate mobile detection issue\n";
}

if (empty($errors)) {
    echo "❌ No errors found - this indicates an issue with duplicate detection\n";
} else {
    echo "✅ Duplicate detection working:\n";
    foreach ($errors as $field => $error) {
        echo "  {$field}: {$error}\n";
    }
}

echo "\n=== TEST COMPLETE ===\n";
?>