<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/LoanManager.php';
require_once __DIR__ . '/../includes/UserModel.php';

// Require admin access
requireAdmin();

$loanManager = new LoanManager();
$loanManager->updateOverdueLoans(); // Update overdue loans
$loanStats = $loanManager->getLoanStatistics();
$userModel = new UserModel();
$userStats = $userModel->getUserStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SKSupport</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .admin-header {
            background: rgba(255, 255, 255, 0.9);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .admin-nav {
            display: flex;
            gap: 20px;
        }
        
        .admin-nav a {
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .admin-nav a:hover {
            background: #764ba2;
            transform: translateY(-2px);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.9);
            padding: 30px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #666;
            font-size: 1.1rem;
        }
        
        .quick-actions {
            background: rgba(255, 255, 255, 0.9);
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .action-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .action-btn {
            padding: 15px 25px;
            background: linear-gradient(45deg, #4ecdc4, #44a08d);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            text-align: center;
            transition: all 0.3s;
            font-weight: bold;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .action-btn.danger {
            background: linear-gradient(45deg, #ff6b6b, #ee5a24);
        }
        
        .action-btn.warning {
            background: linear-gradient(45deg, #feca57, #ff9ff3);
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <h1>SKSupport Admin Dashboard</h1>
            <div class="admin-nav">
                <a href="user_management.php">👥 Users</a>
                <a href="loan_management.php">💰 Loans</a>
                <a href="documents.php">📄 Documents</a>
                <a href="spin_wheel_management.php">🎯 Spin Wheel</a>
                <a href="../index.php" style="background: #ff9800;" title="Go to User Site (Separate from Admin)">🏠 User Site</a>
                <a href="../logout.php">🚪 Logout</a>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $userStats['total_users']; ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $userStats['active_users']; ?></div>
                <div class="stat-label">Active Users</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $loanStats['pending_loans']; ?></div>
                <div class="stat-label">Pending Loans</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $loanStats['approved_loans']; ?></div>
                <div class="stat-label">Active Loans</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number">₹<?php echo number_format($loanStats['total_approved_amount'], 2); ?></div>
                <div class="stat-label">Total Approved</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $loanStats['repaid_loans']; ?></div>
                <div class="stat-label">Repaid Loans</div>
            </div>
        </div>
        
        <div style="background: #e3f2fd; color: #1565c0; padding: 20px; border-radius: 10px; margin-bottom: 30px; border-left: 4px solid #2196f3;">
            <h3 style="margin-top: 0; color: #1565c0;">🔐 Admin Section</h3>
            <p style="margin-bottom: 0;">This is the <strong>Admin Panel</strong> - completely separate from user sections. Users have their own login and dashboard with spin wheel functionality.</p>
        </div>
        
        <div class="quick-actions">
            <h3>Quick Actions</h3>
            <div class="action-buttons">
                <a href="loan_management.php" class="action-btn warning">
                    💰 Review Pending Loans
                </a>
                <a href="user_management.php" class="action-btn">
                    👥 Manage Users
                </a>
                <a href="user_details.php" class="action-btn">
                    📄 Verify Documents
                </a>
                <a href="spin_wheel_management.php" class="action-btn warning">
                    🎯 Spin Wheel Control
                </a>
                <a href="loan_management.php" class="action-btn danger">
                    ⚠️ Check Overdue Loans
                </a>
            </div>
        </div>
    </div>
</body>
</html>