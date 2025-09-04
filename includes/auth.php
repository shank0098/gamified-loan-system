<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/settings.php';

/**
 * Authentication and user management functions
 */

/**
 * Get current logged-in user
 */
function getCurrentUser() {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && getCurrentUser() !== null;
}

/**
 * Check if user has specific role
 */
function hasRole($role) {
    $user = getCurrentUser();
    return $user && $user['user_type'] === $role;
}

/**
 * Require login - redirect to login page if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Require admin role
 */
function requireAdmin() {
    requireLogin();
    if (!hasRole('admin')) {
        header('Location: index.php');
        exit;
    }
}

/**
 * Login user
 */
function loginUser($email, $password) {
    $db = getDB();
    
    // Get user by email
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_type'] = $user['user_type'];
        return true;
    }
    
    return false;
}

/**
 * Register new user (legacy function - use MultiStepRegistration for new registrations)
 */
function registerUser($username, $email, $password, $fullName, $phone, $userType = 'help_taker') {
    $db = getDB();
    
    try {
        // Check if username or email already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Username or email already exists'];
        }
        
        // Hash password
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert new user with registration_completed = TRUE for legacy registrations
        $stmt = $db->prepare("
            INSERT INTO users (username, email, password_hash, full_name, phone, user_type, registration_completed) 
            VALUES (?, ?, ?, ?, ?, ?, TRUE)
        ");
        $stmt->execute([$username, $email, $passwordHash, $fullName, $phone, $userType]);
        
        return ['success' => true, 'message' => 'User registered successfully'];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
    }
}

/**
 * Logout user
 */
function logoutUser() {
    session_destroy();
    header('Location: index.php');
    exit;
}

/**
 * Validate input data
 */
function validateInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

/**
 * Check if user has active loan
 */
function hasActiveLoan($userId) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT id FROM loans 
        WHERE user_id = ? AND status IN ('pending', 'approved') 
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    return $stmt->fetch() !== false;
}

/**
 * Check if user has missing permissions (location or contacts)
 */
function hasMissingPermissions($userId) {
    require_once __DIR__ . '/UserModel.php';
    $userModel = new UserModel();
    $missing = $userModel->getMissingPermissions($userId);
    return !empty($missing) && !isset($missing['error']);
}

/**
 * Get missing permissions for user
 */
function getMissingPermissions($userId) {
    require_once __DIR__ . '/UserModel.php';
    $userModel = new UserModel();
    return $userModel->getMissingPermissions($userId);
}

/**
 * Check if user registration is completed
 */
function isRegistrationCompleted($userId) {
    $user = getCurrentUser();
    return $user && $user['registration_completed'];
}
?>