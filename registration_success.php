<?php
session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

// Get registration details from session or URL parameters
$username = $_GET['username'] ?? 'User';
$temp_password = $_GET['temp_password'] ?? '';
$user_id = $_GET['user_id'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Successful - Gamified Loan System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .success-container {
            max-width: 600px;
            margin: 50px auto;
            background: rgba(255, 255, 255, 0.95);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        
        .success-icon {
            font-size: 80px;
            color: #4ecdc4;
            margin-bottom: 20px;
        }
        
        .success-title {
            color: #333;
            margin-bottom: 20px;
            font-size: 28px;
        }
        
        .success-message {
            color: #666;
            margin-bottom: 30px;
            font-size: 16px;
            line-height: 1.6;
        }
        
        .credentials-box {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            text-align: left;
        }
        
        .credential-item {
            margin: 10px 0;
            font-weight: bold;
        }
        
        .credential-value {
            color: #007bff;
            font-family: monospace;
            font-size: 14px;
        }
        
        .warning-box {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 15px;
            margin: 20px 0;
            color: #856404;
        }
        
        .action-buttons {
            margin-top: 30px;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 30px;
            margin: 0 10px;
            border: none;
            border-radius: 25px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }
        
        .countdown {
            margin-top: 20px;
            color: #666;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon">✅</div>
        <h1 class="success-title">Registration Completed Successfully!</h1>
        
        <div class="success-message">
            <p>Welcome to our Gamified Loan System! Your account has been created successfully.</p>
            <p>Please save your login credentials below and login to access your account.</p>
        </div>
        
        <div class="credentials-box">
            <h3>Your Login Credentials</h3>
            <div class="credential-item">
                Username: <span class="credential-value"><?php echo htmlspecialchars($username); ?></span>
            </div>
            <div class="credential-item">
                Temporary Password: <span class="credential-value"><?php echo htmlspecialchars($temp_password); ?></span>
            </div>
            <div class="credential-item">
                User ID: <span class="credential-value"><?php echo htmlspecialchars($user_id); ?></span>
            </div>
        </div>
        
        <div class="warning-box">
            <strong>⚠️ Important:</strong> Please change your password after your first login for security purposes.
        </div>
        
        <div class="action-buttons">
            <a href="login.php" class="btn btn-primary">Login Now</a>
            <a href="index.php" class="btn btn-secondary">Go to Home</a>
        </div>
        
        <div class="countdown">
            Redirecting to login page in <span id="countdown">10</span> seconds...
        </div>
    </div>

    <script>
        // Countdown timer for automatic redirect
        let countdown = 10;
        const countdownElement = document.getElementById('countdown');
        
        const timer = setInterval(() => {
            countdown--;
            countdownElement.textContent = countdown;
            
            if (countdown <= 0) {
                clearInterval(timer);
                window.location.href = 'login.php';
            }
        }, 1000);
        
        // Allow user to cancel redirect
        document.addEventListener('click', (e) => {
            if (e.target.tagName === 'A' && e.target.classList.contains('btn')) {
                clearInterval(timer);
            }
        });
    </script>
</body>
</html>