<?php
// System configuration settings

// Loan settings
define('LOAN_AMOUNT', 900.00);
define('REPAYMENT_AMOUNT', 1150.00);
define('LOAN_DURATION_DAYS', 7);

// File upload settings
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_FILE_TYPES', ['pdf', 'jpg', 'jpeg', 'png']);
define('UPLOAD_PATH', __DIR__ . '/../uploads/documents/');

// Security settings
define('SESSION_TIMEOUT', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 900); // 15 minutes

// Application settings
define('SITE_NAME', 'Gamified Loan System');
define('ADMIN_EMAIL', 'admin@example.com');
define('TIMEZONE', 'Asia/Kolkata');

// Set timezone
date_default_timezone_set(TIMEZONE);

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>