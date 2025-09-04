<?php
/**
 * Test Registration Live
 * Test the actual registration flow with proper error display
 */

session_start();
require_once 'config/database.php';
require_once 'includes/MultiStepRegistration.php';

// Clear any existing session
destroy_session();

$registration = new MultiStepRegistration();

// Test with fresh data
$testData = [
    'full_name' => 'Test User ' . time(),
    'email' => 'test' . time() . '@example.com',
    'mobile_number' => '9' . str_pad(time() % 1000000000, 9, '0', STR_PAD_LEFT),
    'username' => 'testuser' . time(),
    'password' => 'TestPass123',
    'confirm_password' => 'TestPass123'
];

$response = $registration->processStep(1, $testData);

header('Content-Type: application/json');
echo json_encode([
    'test_data' => $testData,
    'response' => $response,
    'session_id' => session_id()
], JSON_PRETTY_PRINT);

function destroy_session() {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}
?>