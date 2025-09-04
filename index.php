<?php
session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';

// Initialize database connection
$db = getDB();

// Check if user is logged in
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SKSupport - Instant Personal Loans</title>
    <link rel="stylesheet" href="assets/css/style.css?v=2.0">
    <style>
        .loan-status-display {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin: 20px 0;
        }
        
        .loan-status-card {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 20px;
            margin-top: 15px;
        }
        
        .loan-status-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .loan-id {
            font-weight: bold;
            font-size: 1.1em;
            color: #333;
        }
        
        .status-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-pending { 
            background: #ffa726; 
            color: white; 
        }
        
        .status-approved { 
            background: #66bb6a; 
            color: white; 
        }
        
        .status-rejected { 
            background: #ef5350; 
            color: white; 
        }
        
        .loan-details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 15px 0;
        }
        
        .loan-detail {
            text-align: center;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .detail-label {
            display: block;
            font-size: 0.9em;
            color: #666;
            margin-bottom: 5px;
        }
        
        .detail-value {
            display: block;
            font-weight: bold;
            font-size: 1.1em;
            color: #333;
        }
        
        .status-message {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
            color: #1976d2;
            text-align: center;
        }
        
        .admin-notes {
            background: #fff3e0;
            padding: 15px;
            border-radius: 5px;
            margin-top: 15px;
            border-left: 4px solid #ff9800;
        }
        
        .apply-loan-btn, .complete-registration-btn {
            display: inline-block;
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            transition: all 0.3s;
            margin-top: 10px;
        }
        
        .apply-loan-btn:hover, .complete-registration-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        /* Spin wheel disabled styles */
        .spin-wheel.disabled {
            opacity: 0.5;
            filter: grayscale(50%);
        }
        
        .spin-button.disabled {
            opacity: 0.6;
            cursor: not-allowed;
            background: #ccc !important;
            transform: none !important;
        }
        
        .spin-button.disabled:hover {
            transform: none !important;
            box-shadow: none !important;
        }
        
        .spin-info {
            text-align: center;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <!-- Header Navigation -->
    <header class="main-header">
        <div class="header-container">
            <div class="logo">
                <h1>SKSupport</h1>
            </div>
            <nav class="header-nav">
                <?php if ($user): ?>
                    <span class="user-welcome">Welcome, <?php echo htmlspecialchars($user['full_name']); ?>!</span>
                    <a href="logout.php" class="nav-link">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="nav-link">Login</a>
                    <a href="register.php" class="nav-link">Register</a>
                    <a href="#calculator" class="nav-link">EMI Calculator</a>
                    <a href="#features" class="nav-link">Features</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-content">
            <h1 class="hero-title">Instant Personal Loans</h1>
            <p class="hero-subtitle">Get quick loans up to ₹3,00,000 with minimal documentation</p>

            <!-- Smart Spin Wheel Section -->
            <?php 
            $showSpinWheel = true;
            $spinMessage = "Spin to Win ₹1000!";
            $spinDisabled = false;
            $customOffer = null;
            
            if ($user) {
                // Get user's custom spin wheel settings from admin
                $stmt = $db->prepare("
                    SELECT spin_enabled, custom_message, offer_type, offer_value, daily_spin_limit
                    FROM user_spin_settings 
                    WHERE user_id = ?
                ");
                $stmt->execute([$user['id']]);
                $spinSettings = $stmt->fetch();
                
                // Check if admin has disabled spin wheel for this user
                if ($spinSettings && $spinSettings['spin_enabled'] == 0) {
                    $spinMessage = $spinSettings['custom_message'] ?: "Spin wheel is currently disabled";
                    $spinDisabled = true;
                } else {
                    // Check user's loan status for spin wheel eligibility
                    $stmt = $db->prepare("SELECT COUNT(*) as active_loans FROM loans WHERE user_id = ? AND status IN ('pending', 'approved')");
                    $stmt->execute([$user['id']]);
                    $loanCheck = $stmt->fetch();
                    
                    if ($loanCheck['active_loans'] > 0) {
                        $spinMessage = "Complete your current loan to spin again";
                        $spinDisabled = true;
                    } elseif (!$user['registration_completed']) {
                        $spinMessage = "Complete registration to unlock spin";
                        $spinDisabled = true;
                    } else {
                        // Check daily spin limit (use custom limit if set by admin)
                        $dailyLimit = $spinSettings['daily_spin_limit'] ?? 3;
                        $stmt = $db->prepare("SELECT COUNT(*) as recent_spins FROM spin_history WHERE user_id = ? AND spin_timestamp > DATE_SUB(NOW(), INTERVAL 24 HOUR)");
                        $stmt->execute([$user['id']]);
                        $recentSpins = $stmt->fetch();
                        
                        if ($recentSpins['recent_spins'] >= $dailyLimit) {
                            $spinMessage = "Come back tomorrow for more spins!";
                            $spinDisabled = true;
                        } else {
                            // Use custom message and offer if set by admin
                            if ($spinSettings && $spinSettings['custom_message']) {
                                $spinMessage = $spinSettings['custom_message'];
                            }
                            
                            if ($spinSettings && $spinSettings['offer_type']) {
                                $customOffer = [
                                    'type' => $spinSettings['offer_type'],
                                    'value' => $spinSettings['offer_value']
                                ];
                            }
                        }
                    }
                }
            }
            ?>
            
            <div class="spin-wheel-container">
                <div id="spin-wheel" class="spin-wheel <?php echo $spinDisabled ? 'disabled' : ''; ?>">
                    <!-- Wheel will be created by JavaScript -->
                </div>
                <button id="spin-btn" class="spin-button <?php echo $spinDisabled ? 'disabled' : ''; ?>" 
                        <?php echo $spinDisabled ? 'disabled' : ''; ?>>
                    <?php echo $spinMessage; ?>
                </button>
                
                <!-- Hidden Get Money button - shows after winning -->
                <button id="get-money-btn" class="get-money-button" style="display: none;">Get Money Now!</button>
                
                <?php if ($spinDisabled && $user): ?>
                    <div class="spin-info">
                        <p style="color: #666; font-size: 14px; margin-top: 10px;">
                            <?php if (isset($loanCheck) && $loanCheck['active_loans'] > 0): ?>
                                💡 Repay your current loan to unlock the spin wheel
                            <?php elseif (!$user['registration_completed']): ?>
                                💡 Upload your documents to start spinning
                            <?php elseif (isset($spinSettings) && $spinSettings['spin_enabled'] == 0): ?>
                                � Spiin wheel disabled by admin
                            <?php else: ?>
                                💡 Daily spin limit reached. Try again tomorrow!
                            <?php endif; ?>
                        </p>
                    </div>
                <?php elseif ($customOffer && $user): ?>
                    <div class="custom-offer-badge">
                        <p style="background: linear-gradient(45deg, #ff6b6b, #feca57); color: white; padding: 8px 15px; border-radius: 20px; font-size: 12px; margin: 10px 0; display: inline-block;">
                            🎁 SPECIAL OFFER: 
                            <?php if ($customOffer['type'] === 'amount'): ?>
                                Win up to ₹<?php echo $customOffer['value']; ?>!
                            <?php elseif ($customOffer['type'] === 'percentage'): ?>
                                <?php echo $customOffer['value']; ?>% Bonus!
                            <?php else: ?>
                                <?php echo $customOffer['value']; ?>
                            <?php endif; ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!$user): ?>
                <button class="apply-now-btn">Apply Now</button>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($user): ?>
        <!-- User Dashboard Section -->
        <section class="user-dashboard">
            <div class="container">
                <div class="dashboard">
                    <div class="loan-info">
                        <h3>Your Account</h3>
                        <p>Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>!</p>
                        
                        <?php 
                        // Check loan eligibility
                        require_once 'includes/LoanManager.php';
                        $loanManager = new LoanManager();
                        $eligibility = $loanManager->canUserApplyForLoan($user['id']);
                        ?>
                        
                        <?php 
                        // Check if user has any active loans first
                        $db = getDB();
                        
                        // First check user's loan_status from the users table
                        $userLoanStatus = $user['loan_status'] ?? 'none';
                        
                        // If user has an active loan status, get the loan details
                        $activeLoan = null;
                        if ($userLoanStatus == 'pending' || $userLoanStatus == 'approved' || $userLoanStatus == 'rejected') {
                            $stmt = $db->prepare("
                                SELECT l.*, c.name as city_name 
                                FROM loans l
                                LEFT JOIN users u ON l.user_id = u.id
                                LEFT JOIN cities c ON u.city_id = c.id
                                WHERE l.user_id = ? 
                                ORDER BY l.created_at DESC 
                                LIMIT 1
                            ");
                            $stmt->execute([$user['id']]);
                            $activeLoan = $stmt->fetch();
                            
                            // If loan exists but status doesn't match user's loan_status, update the loan status
                            if ($activeLoan && $activeLoan['status'] != $userLoanStatus) {
                                $activeLoan['status'] = $userLoanStatus;
                            }
                        }
                        ?>
                        
                        <div class="loan-application-section">
                            <?php if ($userLoanStatus != 'none' && $activeLoan): ?>
                                <!-- Show current loan status -->
                                <div class="loan-status-display">
                                    <h4>📋 Your Loan Status</h4>
                                    <div class="loan-status-card">
                                        <div class="loan-status-header">
                                            <span class="loan-id">Loan #<?php echo $activeLoan['id']; ?></span>
                                            <span class="status-badge status-<?php echo $userLoanStatus; ?>">
                                                <?php echo ucfirst($userLoanStatus); ?>
                                            </span>
                                        </div>
                                        <div class="loan-details-grid">
                                            <div class="loan-detail">
                                                <span class="detail-label">Amount:</span>
                                                <span class="detail-value">₹<?php echo number_format($activeLoan['loan_amount'], 2); ?></span>
                                            </div>
                                            <div class="loan-detail">
                                                <span class="detail-label">Repayment:</span>
                                                <span class="detail-value">₹<?php echo number_format($activeLoan['repayment_amount'], 2); ?></span>
                                            </div>
                                            <div class="loan-detail">
                                                <span class="detail-label">Due Date:</span>
                                                <span class="detail-value"><?php echo date('M d, Y', strtotime($activeLoan['due_date'])); ?></span>
                                            </div>
                                        </div>
                                        <?php if ($userLoanStatus == 'pending'): ?>
                                            <p class="status-message">⏳ Your loan application is under review. You will be notified once it's processed.</p>
                                        <?php elseif ($userLoanStatus == 'approved'): ?>
                                            <p class="status-message">✅ Your loan has been approved! Please repay by the due date.</p>
                                        <?php elseif ($userLoanStatus == 'rejected'): ?>
                                            <p class="status-message">❌ Your loan application has been rejected.</p>
                                        <?php endif; ?>
                                        
                                        <?php if ($activeLoan['admin_notes']): ?>
                                            <div class="admin-notes">
                                                <strong>Admin Notes:</strong> <?php echo htmlspecialchars($activeLoan['admin_notes']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php elseif ($eligibility['can_apply']): ?>
                                <!-- Show apply for loan option -->
                                <div class="loan-eligible">
                                    <h4>🎉 You're eligible for a loan!</h4>
                                    <p>Apply for instant loan of ₹900</p>
                                    <a href="apply_loan.php" class="apply-loan-btn">Apply for Loan</a>
                                </div>
                            <?php else: ?>
                                <!-- Show profile completion or other reasons -->
                                <div class="loan-not-eligible">
                                    <h4>📋 Complete your profile</h4>
                                    <p><?php echo htmlspecialchars($eligibility['reason']); ?></p>
                                    <?php if (!$user['registration_completed']): ?>
                                        <a href="complete_profile.php" class="complete-registration-btn">Complete Registration</a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php 
                        // Check if user has spin wheel enabled (admin controlled)
                        $db = getDB();
                        $stmt = $db->prepare("SELECT setting_value FROM system_settings WHERE setting_key = CONCAT('spin_enabled_', ?)");
                        $stmt->execute([$user['id']]);
                        $spinEnabled = $stmt->fetch();
                        $canSpin = $spinEnabled && $spinEnabled['setting_value'] === 'true';
                        ?>
                        
                        <?php if ($canSpin): ?>
                            <div class="user-spin-section">
                                <h4>Special Spin Available!</h4>
                                <button id="user-spin-btn" class="spin-button">Spin for Loan</button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    <?php else: ?>
        <!-- Features Section -->
        <section id="features" class="features-section">
            <div class="container">
                <h2 class="section-title">Why Choose SKSupport</h2>
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon">⚡</div>
                        <h3>Quick Approval</h3>
                        <p>Get your loan approved within minutes with our streamlined process.</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">📅</div>
                        <h3>Flexible Tenure</h3>
                        <p>Choose repayment period from 7 days to 60 months.</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">📄</div>
                        <h3>Minimal Documents</h3>
                        <p>Only PAN and Aadhaar required for loan application.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- EMI Calculator Section -->
        <section id="calculator" class="calculator-section">
            <div class="container">
                <h2 class="section-title">EMI Calculator</h2>
                <div class="calculator-card">
                    <div class="calculator-inputs">
                        <div class="input-group">
                            <label for="loan-amount">Loan Amount (₹)</label>
                            <input type="number" id="loan-amount" placeholder="Enter loan amount" value="100000">
                        </div>
                        <div class="input-group">
                            <label for="tenure">Tenure (days)</label>
                            <input type="number" id="tenure" placeholder="Enter tenure" value="30">
                        </div>
                        <button id="calculate-emi" class="calculate-btn">Calculate EMI</button>
                    </div>
                    <div class="calculator-result">
                        <div id="emi-result" class="emi-display">
                            <h3>Monthly EMI: ₹0</h3>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Footer -->
    <footer class="main-footer">
        <div class="container">
            <div class="footer-content">
                <p>&copy; 2025 SKSupport. All rights reserved.</p>
                <div class="footer-links">
                    <a href="#about">About</a>
                    <a href="#contact">Contact</a>
                    <a href="#terms">Terms and Conditions</a>
                    <a href="#privacy">Privacy Policy</a>
                </div>
            </div>
            <div class="footer-bottom">
                <p>Made with ❤️ in India</p>
            </div>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
</body>
</html>