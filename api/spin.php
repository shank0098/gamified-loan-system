<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/loan_functions.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login to spin']);
    exit;
}

// Only handle POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get request data
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['action']) || !in_array($input['action'], ['spin', 'user_spin'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

// Handle homepage spin (no login required)
if ($input['action'] === 'spin') {
    echo json_encode([
        'success' => true,
        'result' => 'homepage_win',
        'message' => 'Congratulations! You have won ₹1000 help!'
    ]);
    exit;
}

// Handle user spin (login required)
$user = getCurrentUser();
$userId = $user['id'];

try {
    // Check if spin is enabled for this user
    $db = getDB();
    $stmt = $db->prepare("SELECT setting_value FROM system_settings WHERE setting_key = CONCAT('spin_enabled_', ?)");
    $stmt->execute([$userId]);
    $spinEnabled = $stmt->fetch();
    
    if (!$spinEnabled || $spinEnabled['setting_value'] !== 'true') {
        echo json_encode([
            'success' => false, 
            'message' => 'Spin wheel is disabled for your account. Contact admin.'
        ]);
        exit;
    }
    
    // Check if user already has an active loan
    if (hasActiveLoan($userId)) {
        echo json_encode([
            'success' => false, 
            'message' => 'You have an active loan. Please clear your previous loan before applying again.'
        ]);
        exit;
    }
    
    // Determine spin result based on user type and random chance
    $spinResult = determineSpinResult($user['user_type']);
    
    // Process the spin result
    $result = processSpinResult($userId, $spinResult);
    
    echo json_encode($result);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}

/**
 * Determine spin result based on user type and probability
 */
function determineSpinResult($userType) {
    $random = rand(1, 100);
    
    if ($userType === 'help_taker') {
        // Help takers have different probabilities
        if ($random <= 30) {
            return 'loan_approved';
        } elseif ($random <= 60) {
            return 'try_again';
        } else {
            return 'try_again';
        }
    } elseif ($userType === 'helper') {
        // Helpers get deposit acceptance more often
        if ($random <= 50) {
            return 'deposit_accepted';
        } else {
            return 'try_again';
        }
    } else {
        // Default case
        return 'try_again';
    }
}
?>