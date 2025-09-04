<?php
session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/LoanManager.php';

// Require login
requireLogin();

$loanManager = new LoanManager();
$userId = $_SESSION['user_id'];

// Check if user already has an active loan
$db = getDB();
$stmt = $db->prepare("
    SELECT COUNT(*) as active_loans 
    FROM loans 
    WHERE user_id = ? AND status IN ('pending', 'approved')
");
$stmt->execute([$userId]);
$hasActiveLoan = $stmt->fetch()['active_loans'] > 0;

// If user has active loan, redirect to dashboard
if ($hasActiveLoan) {
    header('Location: index.php');
    exit;
}

// Check eligibility
$eligibility = $loanManager->canUserApplyForLoan($userId);

$message = '';
$error = '';

// Handle loan application
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_loan'])) {
    if ($eligibility['can_apply']) {
        $googlePayNumber = $_POST['google_pay_number'] ?? '';
        
        // Validate Google Pay number
        if (empty($googlePayNumber) || !preg_match('/^[0-9]{10}$/', $googlePayNumber)) {
            $error = 'Please enter a valid 10-digit Google Pay number';
        } else {
            $result = $loanManager->applyForLoan($userId, 900, 1150, $googlePayNumber);
            if ($result['success']) {
                $message = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
    } else {
        $error = $eligibility['reason'];
    }
}

// Get user's loan history
$loanHistory = $loanManager->getUserLoanHistory($userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Loan - Gamified Loan System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .loan-container {
            max-width: 800px;
            margin: 30px auto;
            padding: 20px;
        }
        
        .loan-header {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            padding: 40px;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .loan-header h1 {
            margin: 0 0 10px 0;
            font-size: 2.5em;
        }
        
        .loan-amount {
            font-size: 3em;
            font-weight: bold;
            margin: 20px 0;
        }
        
        .loan-terms {
            background: rgba(255,255,255,0.1);
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        
        .loan-terms h3 {
            margin: 0 0 15px 0;
        }
        
        .terms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }
        
        .term-item {
            text-align: center;
        }
        
        .term-value {
            font-size: 1.5em;
            font-weight: bold;
            display: block;
        }
        
        .term-label {
            font-size: 0.9em;
            opacity: 0.8;
        }
        
        .eligibility-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .eligibility-check {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .status-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5em;
            font-weight: bold;
        }
        
        .status-eligible {
            background: #4caf50;
            color: white;
        }
        
        .status-not-eligible {
            background: #f44336;
            color: white;
        }
        
        .eligibility-message {
            flex: 1;
        }
        
        .eligibility-title {
            font-size: 1.2em;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .eligibility-reason {
            color: #666;
            font-size: 0.9em;
        }
        
        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .loan-history {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .loan-item {
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
        }
        
        .loan-item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .loan-id {
            font-weight: bold;
            font-size: 1.1em;
        }
        
        .status-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: bold;
        }
        
        .status-pending { background: #ffa726; color: white; }
        .status-approved { background: #66bb6a; color: white; }
        .status-rejected { background: #ef5350; color: white; }
        .status-repaid { background: #4caf50; color: white; }
        .status-overdue { background: #d32f2f; color: white; }
        
        .loan-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }
        
        .loan-detail {
            text-align: center;
        }
        
        .loan-detail-value {
            font-weight: bold;
            font-size: 1.1em;
            display: block;
            margin-bottom: 5px;
        }
        
        .loan-detail-label {
            color: #666;
            font-size: 0.9em;
        }
        
        .application-form {
            text-align: center;
            padding: 20px;
        }
        
        .confirmation-text {
            margin: 20px 0;
            color: #666;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="loan-container">
        <!-- Loan Header -->
        <div class="loan-header">
            <h1>💰 Quick Loan Application</h1>
            <p>Get instant financial assistance</p>
            
            <div class="loan-amount">₹900</div>
            
            <div class="loan-terms">
                <h3>Loan Terms</h3>
                <div class="terms-grid">
                    <div class="term-item">
                        <span class="term-value">₹900</span>
                        <span class="term-label">Loan Amount</span>
                    </div>
                    <div class="term-item">
                        <span class="term-value">₹1,150</span>
                        <span class="term-label">Repayment Amount</span>
                    </div>
                    <div class="term-item">
                        <span class="term-value">7 Days</span>
                        <span class="term-label">Repayment Period</span>
                    </div>
                    <div class="term-item">
                        <span class="term-value">27.8%</span>
                        <span class="term-label">Interest Rate</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Messages -->
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <!-- Eligibility Check -->
        <div class="eligibility-section">
            <h2>📋 Eligibility Check</h2>
            
            <div class="eligibility-check">
                <div class="status-icon <?php echo $eligibility['can_apply'] ? 'status-eligible' : 'status-not-eligible'; ?>">
                    <?php echo $eligibility['can_apply'] ? '✓' : '✗'; ?>
                </div>
                <div class="eligibility-message">
                    <div class="eligibility-title">
                        <?php echo $eligibility['can_apply'] ? 'You are eligible to apply!' : 'Not eligible at this time'; ?>
                    </div>
                    <div class="eligibility-reason">
                        <?php echo htmlspecialchars($eligibility['reason']); ?>
                    </div>
                </div>
            </div>
            
            <?php if ($eligibility['can_apply']): ?>
                <div class="application-form">
                    <form method="POST">
                        <div style="margin-bottom: 20px;">
                            <label for="google_pay_number" style="display: block; margin-bottom: 5px; font-weight: bold;">
                                📱 Google Pay Number *
                            </label>
                            <input type="tel" 
                                   id="google_pay_number" 
                                   name="google_pay_number" 
                                   required 
                                   pattern="[0-9]{10}" 
                                   maxlength="10"
                                   placeholder="Enter 10-digit Google Pay number"
                                   style="width: 100%; max-width: 300px; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px;">
                            <small style="display: block; margin-top: 5px; color: #666;">
                                This is where we'll send your loan amount
                            </small>
                        </div>
                        
                        <div class="confirmation-text">
                            By applying for this loan, you agree to repay ₹1,150 within 7 days. 
                            Late payments may result in additional charges and affect your credit score.
                        </div>
                        
                        <button type="submit" name="apply_loan" class="btn btn-primary">
                            🚀 Apply for Loan Now
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="application-form">
                    <a href="complete_profile.php" class="btn btn-secondary">
                        Complete Registration
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Loan History -->
        <?php if (!empty($loanHistory)): ?>
            <div class="loan-history">
                <h2>📊 Your Loan History</h2>
                
                <?php foreach ($loanHistory as $loan): ?>
                    <div class="loan-item">
                        <div class="loan-item-header">
                            <div class="loan-id">Loan #<?php echo $loan['id']; ?></div>
                            <div class="status-badge status-<?php echo $loan['status']; ?>">
                                <?php echo ucfirst($loan['status']); ?>
                            </div>
                        </div>
                        
                        <div class="loan-details">
                            <div class="loan-detail">
                                <span class="loan-detail-value">₹<?php echo number_format($loan['loan_amount'], 2); ?></span>
                                <span class="loan-detail-label">Loan Amount</span>
                            </div>
                            <div class="loan-detail">
                                <span class="loan-detail-value">₹<?php echo number_format($loan['repayment_amount'], 2); ?></span>
                                <span class="loan-detail-label">Repayment Amount</span>
                            </div>
                            <div class="loan-detail">
                                <span class="loan-detail-value"><?php echo date('M d, Y', strtotime($loan['loan_date'])); ?></span>
                                <span class="loan-detail-label">Loan Date</span>
                            </div>
                            <div class="loan-detail">
                                <span class="loan-detail-value"><?php echo date('M d, Y', strtotime($loan['due_date'])); ?></span>
                                <span class="loan-detail-label">Due Date</span>
                            </div>
                        </div>
                        
                        <?php if ($loan['admin_notes']): ?>
                            <div style="margin-top: 15px; padding: 10px; background: #f8f9fa; border-radius: 5px;">
                                <strong>Admin Notes:</strong> <?php echo htmlspecialchars($loan['admin_notes']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <!-- Navigation -->
        <div style="text-align: center; margin-top: 30px;">
            <a href="index.php" class="btn btn-secondary">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>