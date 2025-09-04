<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/LoanManager.php';

// Require admin access
requireAdmin();

$loanManager = new LoanManager();
$adminId = $_SESSION['user_id'];

$message = '';
$error = '';

// Handle loan actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $loanId = intval($_POST['loan_id'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');
    
    switch ($action) {
        case 'approve':
            $result = $loanManager->approveLoan($loanId, $adminId, $notes);
            if ($result['success']) {
                $message = $result['message'];
            } else {
                $error = $result['message'];
            }
            break;
            
        case 'reject':
            $result = $loanManager->rejectLoan($loanId, $adminId, $notes);
            if ($result['success']) {
                $message = $result['message'];
            } else {
                $error = $result['message'];
            }
            break;
            
        case 'mark_repaid':
            $result = $loanManager->markLoanAsRepaid($loanId, $adminId, $notes);
            if ($result['success']) {
                $message = $result['message'];
            } else {
                $error = $result['message'];
            }
            break;
    }
}

// Update overdue loans
$loanManager->updateOverdueLoans();

// Get pending loan requests
$pendingLoans = $loanManager->getPendingLoanRequests();

// Get loan statistics
$stats = $loanManager->getLoanStatistics();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Management - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-container {
            max-width: 1400px;
            margin: 20px auto;
            padding: 20px;
        }
        
        .admin-header {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9em;
        }
        
        .pending-loans {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .section-header {
            background: #f8f9fa;
            padding: 20px;
            border-bottom: 1px solid #ddd;
        }
        
        .section-header h2 {
            margin: 0;
            color: #333;
        }
        
        .loan-request {
            border-bottom: 1px solid #eee;
            padding: 25px;
        }
        
        .loan-request:last-child {
            border-bottom: none;
        }
        
        .loan-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(45deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.5em;
        }
        
        .user-details h3 {
            margin: 0 0 5px 0;
            color: #333;
        }
        
        .user-details p {
            margin: 0;
            color: #666;
            font-size: 0.9em;
        }
        
        .loan-amount {
            font-size: 2em;
            font-weight: bold;
            color: #4caf50;
        }
        
        .loan-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .detail-item {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .detail-value {
            font-weight: bold;
            font-size: 1.2em;
            display: block;
            margin-bottom: 5px;
            color: #333;
        }
        
        .detail-label {
            color: #666;
            font-size: 0.9em;
        }
        
        .loan-actions {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .action-form {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
            font-weight: bold;
            transition: all 0.3s;
        }
        
        .btn-success { background: #4caf50; color: white; }
        .btn-danger { background: #f44336; color: white; }
        .btn-primary { background: #667eea; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .notes-input {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
            width: 200px;
            font-size: 14px;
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
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .empty-state-icon {
            font-size: 4em;
            margin-bottom: 20px;
        }
        
        .tabs {
            display: flex;
            border-bottom: 1px solid #ddd;
            margin-bottom: 20px;
            background: white;
            border-radius: 10px 10px 0 0;
        }
        
        .tab {
            padding: 15px 25px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
            font-weight: bold;
        }
        
        .tab.active {
            border-bottom-color: #667eea;
            color: #667eea;
            background: #f8f9fa;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .quick-stats {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .quick-stat {
            background: #e3f2fd;
            color: #1976d2;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Header -->
        <div class="admin-header">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <a href="index.php" class="btn btn-secondary" style="text-decoration: none; padding: 8px 16px; background: #6c757d; color: white; border-radius: 5px;">
                        ← Back to Dashboard
                    </a>
                </div>
                <h1>💰 Loan Management</h1>
            </div>
            <p>Review and manage loan applications</p>
        </div>
        
        <!-- Messages -->
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stats['total_loans']); ?></div>
                <div class="stat-label">Total Loans</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stats['pending_loans']); ?></div>
                <div class="stat-label">Pending Review</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stats['approved_loans']); ?></div>
                <div class="stat-label">Active Loans</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stats['repaid_loans']); ?></div>
                <div class="stat-label">Repaid Loans</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">₹<?php echo number_format($stats['total_approved_amount']); ?></div>
                <div class="stat-label">Total Approved</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">₹<?php echo number_format($stats['total_repaid_amount']); ?></div>
                <div class="stat-label">Total Repaid</div>
            </div>
        </div>
        
        <!-- Pending Loan Requests -->
        <div class="pending-loans">
            <div class="section-header">
                <h2>🔍 Pending Loan Requests</h2>
                <div class="quick-stats">
                    <span class="quick-stat"><?php echo count($pendingLoans); ?> Pending</span>
                    <?php if ($stats['overdue_loans'] > 0): ?>
                        <span class="quick-stat" style="background: #ffebee; color: #c62828;">
                            <?php echo $stats['overdue_loans']; ?> Overdue
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (empty($pendingLoans)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">🎉</div>
                    <h3>No Pending Loan Requests</h3>
                    <p>All loan applications have been reviewed. Great job!</p>
                </div>
            <?php else: ?>
                <?php foreach ($pendingLoans as $loan): ?>
                    <div class="loan-request">
                        <div class="loan-header">
                            <div class="user-info">
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($loan['full_name'], 0, 1)); ?>
                                </div>
                                <div class="user-details">
                                    <h3><?php echo htmlspecialchars($loan['full_name']); ?></h3>
                                    <p><?php echo htmlspecialchars($loan['email']); ?></p>
                                    <p><?php echo htmlspecialchars($loan['mobile_number']); ?></p>
                                    <?php if ($loan['city_name']): ?>
                                        <p>📍 <?php echo htmlspecialchars($loan['city_name']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="loan-amount">
                                ₹<?php echo number_format($loan['loan_amount']); ?>
                            </div>
                        </div>
                        
                        <div class="loan-details">
                            <div class="detail-item">
                                <span class="detail-value">₹<?php echo number_format($loan['loan_amount']); ?></span>
                                <span class="detail-label">Loan Amount</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-value">₹<?php echo number_format($loan['repayment_amount']); ?></span>
                                <span class="detail-label">Repayment Amount</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-value">📱 <?php echo htmlspecialchars($loan['google_pay_number'] ?? 'N/A'); ?></span>
                                <span class="detail-label">Google Pay Number</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-value"><?php echo date('M d, Y', strtotime($loan['loan_date'])); ?></span>
                                <span class="detail-label">Application Date</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-value"><?php echo date('M d, Y', strtotime($loan['due_date'])); ?></span>
                                <span class="detail-label">Due Date</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-value">Loan #<?php echo $loan['id']; ?></span>
                                <span class="detail-label">Loan ID</span>
                            </div>
                        </div>
                        
                        <div class="loan-actions">
                            <!-- View User Details -->
                            <a href="user_details.php?id=<?php echo $loan['user_id']; ?>" 
                               class="btn btn-primary" target="_blank">
                                👤 View User Details
                            </a>
                            
                            <!-- Approve Loan -->
                            <form method="POST" class="action-form">
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="loan_id" value="<?php echo $loan['id']; ?>">
                                <input type="text" name="notes" placeholder="Approval notes (optional)" class="notes-input">
                                <button type="submit" class="btn btn-success" 
                                        onclick="return confirm('Are you sure you want to approve this loan?')">
                                    ✅ Approve Loan
                                </button>
                            </form>
                            
                            <!-- Reject Loan -->
                            <form method="POST" class="action-form">
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="loan_id" value="<?php echo $loan['id']; ?>">
                                <input type="text" name="notes" placeholder="Rejection reason" class="notes-input" required>
                                <button type="submit" class="btn btn-danger" 
                                        onclick="return confirm('Are you sure you want to reject this loan?')">
                                    ❌ Reject Loan
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Navigation -->
        <div style="text-align: center; margin-top: 30px;">
            <a href="index.php" class="btn btn-secondary">← Back to Admin Dashboard</a>
            <a href="user_management.php" class="btn btn-primary">👥 User Management</a>
        </div>
    </div>
</body>
</html>