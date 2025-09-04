<?php
session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';

// Check for redirect parameter
$redirect = $_GET['redirect'] ?? '';
$adminRequired = $redirect === 'admin';

// Redirect if already logged in
if (isLoggedIn()) {
    if ($adminRequired && hasRole('admin')) {
        header('Location: admin/index.php');
        exit;
    } elseif ($adminRequired && !hasRole('admin')) {
        $error = 'Admin access required. Please login with admin credentials.';
        session_destroy();
    } else {
        header('Location: index.php');
        exit;
    }
}

// Handle error messages
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'admin_required') {
        $error = 'Admin access required. Please login with admin credentials.';
    }
}

// Initialize variables
$error = isset($error) ? $error : '';
$success = '';
$showOtpForm = false;
$mobile = '';
$generatedOtp = '';
$email = '';

// Handle admin email/password login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $adminRequired && isset($_POST['email']) && isset($_POST['password'])) {
    $email = validateInput($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password';
    } else {
        // Check if user exists and is admin
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1 AND user_type = 'admin'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && !empty($user['password_hash']) && password_verify($password, $user['password_hash'])) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = $user['user_type'];
            
            header('Location: admin/index.php');
            exit;
        } else {
            $error = 'Invalid admin credentials. Please try again.';
        }
    }
}

// Handle mobile number submission for regular users
if (!$adminRequired && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mobile_number']) && !isset($_POST['otp'])) {
    $mobile = validateInput($_POST['mobile_number']);
    
    if (empty($mobile)) {
        $error = 'Please enter your mobile number';
    } else {
        // Check if mobile number exists in database
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE mobile_number = ? AND is_active = 1");
        $stmt->execute([$mobile]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Generate a 6-digit OTP
            $generatedOtp = sprintf("%06d", mt_rand(100000, 999999));
            
            // Store OTP in session for verification
            $_SESSION['login_otp'] = $generatedOtp;
            $_SESSION['login_mobile'] = $mobile;
            $_SESSION['otp_time'] = time();
            
            // In a real implementation, you would send this OTP via SMS
            // For now, we'll just display it on the page
            $success = "OTP sent to your mobile number. For testing, your OTP is: $generatedOtp";
            $showOtpForm = true;
        } else {
            $error = 'Mobile number not found. Please register first.';
        }
    }
}

// Handle OTP verification for regular users
if (!$adminRequired && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['otp'])) {
    $enteredOtp = validateInput($_POST['otp']);
    
    if (empty($enteredOtp)) {
        $error = 'Please enter the OTP';
        $showOtpForm = true;
    } elseif (!isset($_SESSION['login_otp']) || !isset($_SESSION['login_mobile'])) {
        $error = 'OTP session expired. Please try again.';
    } elseif (time() - $_SESSION['otp_time'] > 300) { // OTP valid for 5 minutes
        $error = 'OTP has expired. Please request a new one.';
        unset($_SESSION['login_otp']);
        unset($_SESSION['login_mobile']);
        unset($_SESSION['otp_time']);
    } elseif ($enteredOtp !== $_SESSION['login_otp']) {
        $error = 'Invalid OTP. Please try again.';
        $showOtpForm = true;
    } else {
        // OTP is valid, login the user
        $mobile = $_SESSION['login_mobile'];
        
        // Get user by mobile number
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE mobile_number = ? AND is_active = 1");
        $stmt->execute([$mobile]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = $user['user_type'];
            
            // Clear OTP session variables
            unset($_SESSION['login_otp']);
            unset($_SESSION['login_mobile']);
            unset($_SESSION['otp_time']);
            
            // Redirect to user dashboard
            header('Location: index.php');
            exit;
        } else {
            $error = 'User not found. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Gamified Loan System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .login-container {
            max-width: 400px;
            margin: 100px auto;
            background: rgba(255, 255, 255, 0.9);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .error {
            background: #ff6b6b;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .success {
            background: #28a745;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .otp-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            color: #666;
        }
        
        .links {
            text-align: center;
            margin-top: 20px;
        }
        
        .links a {
            color: #667eea;
            text-decoration: none;
        }
        
        .links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <h2 style="text-align: center; margin-bottom: 30px; color: #333;">
                <?php echo $adminRequired ? '🔐 Admin Login' : 'Login'; ?>
            </h2>
            
            <?php if ($adminRequired): ?>
                <div style="background: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center;">
                    <strong>Admin Access Required</strong><br>
                    Please login with admin credentials to access the admin panel.
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <?php if ($adminRequired): ?>
                <!-- Admin Email/Password Form -->
                <form method="POST">
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" placeholder="Enter your email" required
                               value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password:</label>
                        <input type="password" id="password" name="password" placeholder="Enter your password" required>
                    </div>
                    
                    <button type="submit" class="btn">Login</button>
                </form>
            <?php else: ?>
                <?php if (!$showOtpForm): ?>
                    <!-- Mobile Number Form -->
                    <div class="otp-info">
                        <p>We use OTP verification for secure login. Enter your registered mobile number to receive an OTP.</p>
                    </div>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label for="mobile_number">Mobile Number:</label>
                            <input type="text" id="mobile_number" name="mobile_number" placeholder="Enter your 10-digit mobile number" required
                                   value="<?php echo isset($mobile) ? htmlspecialchars($mobile) : ''; ?>">
                        </div>
                        
                        <button type="submit" class="btn">Send OTP</button>
                    </form>
                <?php else: ?>
                    <!-- OTP Verification Form -->
                    <div class="otp-info">
                        <p>Enter the 6-digit OTP sent to your mobile number.</p>
                    </div>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label for="otp">Enter OTP:</label>
                            <input type="text" id="otp" name="otp" placeholder="Enter 6-digit OTP" maxlength="6" required>
                        </div>
                        
                        <button type="submit" class="btn">Verify OTP</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php if ($adminRequired): ?>
                <div style="background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 8px; margin-top: 20px; font-size: 14px;">
                    <strong>Admin Credentials:</strong><br>
                    Email: admin@example.com<br>
                    Password: admin123
                </div>
            <?php endif; ?>
            
            <div class="links">
                <?php if (!$adminRequired): ?>
                    <p>Don't have an account? <a href="register.php">Register here</a></p>
                <?php endif; ?>
                <p><a href="index.php">Back to Home</a></p>
            </div>
        </div>
    </div>
</body>
</html>