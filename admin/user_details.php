<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/UserModel.php';

// Require admin access
requireAdmin();

$userModel = new UserModel();
$userId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$userId) {
    header('Location: user_management.php');
    exit;
}

// Get user data
$user = $userModel->getUserById($userId);
if (!$user) {
    header('Location: user_management.php?error=User not found');
    exit;
}

// Get related data
$documents = $userModel->getUserDocuments($userId);
$loans = $userModel->getUserLoans($userId);
$adminActions = $userModel->getUserAdminActions($userId);
$missingPermissions = $userModel->checkMissingPermissions($userId);

// Handle form submissions
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $adminId = $_SESSION['user_id'];
    
    switch ($action) {
        case 'update_status':
            $newStatus = $_POST['status'] == '1' ? 1 : 0;
            if ($userModel->updateUserStatus($userId, $newStatus)) {
                $message = 'User status updated successfully';
                $user['is_active'] = $newStatus;
            } else {
                $error = 'Failed to update user status';
            }
            break;
            
        case 'update_loan_status':
            $loanStatus = $_POST['loan_status'];
            if ($userModel->updateUserLoanStatus($userId, $loanStatus)) {
                $message = 'Loan status updated successfully';
                $user['loan_status'] = $loanStatus;
            } else {
                $error = 'Failed to update loan status';
            }
            break;
            
        case 'verify_document':
            $documentId = intval($_POST['document_id']);
            $verificationStatus = $_POST['verification_status'];
            $notes = $_POST['notes'] ?? '';
            
            if ($userModel->verifyDocument($documentId, $adminId, $verificationStatus, $notes)) {
                $message = 'Document verification updated successfully';
                // Refresh documents
                $documents = $userModel->getUserDocuments($userId);
            } else {
                $error = 'Failed to update document verification';
            }
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Details - <?php echo htmlspecialchars($user['full_name']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .user-details-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
        }
        
        .user-header {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        
        .user-header h1 {
            margin: 0 0 10px 0;
            font-size: 2.5em;
        }
        
        .user-meta {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }
        
        .user-meta div {
            display: flex;
            flex-direction: column;
        }
        
        .user-meta label {
            font-size: 0.9em;
            opacity: 0.8;
            margin-bottom: 5px;
        }
        
        .user-meta span {
            font-size: 1.1em;
            font-weight: bold;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: bold;
        }
        
        .status-active { background: #4ecdc4; color: white; }
        .status-inactive { background: #ff6b6b; color: white; }
        .status-pending { background: #ffa726; color: white; }
        .status-approved { background: #66bb6a; color: white; }
        .status-rejected { background: #ef5350; color: white; }
        .status-verified { background: #4caf50; color: white; }
        
        .section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .section h2 {
            margin: 0 0 20px 0;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
        }
        
        .info-item label {
            font-weight: bold;
            color: #666;
            margin-bottom: 5px;
            font-size: 0.9em;
        }
        
        .info-item span {
            color: #333;
            font-size: 1.1em;
        }
        
        .document-item {
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .document-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .document-type {
            font-weight: bold;
            text-transform: capitalize;
            color: #333;
        }
        
        .document-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 0.9em;
            transition: all 0.3s;
        }
        
        .btn-primary { background: #667eea; color: white; }
        .btn-success { background: #4caf50; color: white; }
        .btn-warning { background: #ff9800; color: white; }
        .btn-danger { background: #f44336; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .form-group select, .form-group textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        
        .missing-permissions {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .admin-action {
            border-left: 4px solid #667eea;
            padding: 10px 15px;
            margin-bottom: 10px;
            background: #f8f9fa;
        }
        
        .admin-action-date {
            font-size: 0.8em;
            color: #666;
        }
        
        .tabs {
            display: flex;
            border-bottom: 1px solid #ddd;
            margin-bottom: 20px;
        }
        
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            transition: all 0.3s;
        }
        
        .tab.active {
            border-bottom-color: #667eea;
            color: #667eea;
            font-weight: bold;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
    </style>
</head>
<body>
    <div class="user-details-container">
        <!-- User Header -->
        <div class="user-header">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <a href="user_management.php" class="btn btn-secondary" style="text-decoration: none; padding: 8px 16px;">
                    ← Back to User List
                </a>
            </div>
            <h1><?php echo htmlspecialchars($user['full_name']); ?></h1>
            <div class="user-meta">
                <div>
                    <label>Email</label>
                    <span><?php echo htmlspecialchars($user['email']); ?></span>
                </div>
                <div>
                    <label>Mobile</label>
                    <span><?php echo htmlspecialchars($user['mobile_number'] ?: $user['phone']); ?></span>
                </div>
                <div>
                    <label>User Status</label>
                    <span class="status-badge <?php echo $user['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                        <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                    </span>
                </div>
                <div>
                    <label>User Type</label>
                    <span class="status-badge status-<?php echo $user['user_type']; ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $user['user_type'])); ?>
                    </span>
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
        
        <!-- Missing Permissions Alert -->
        <?php if (!empty($missingPermissions)): ?>
            <div class="missing-permissions">
                <strong>⚠️ Missing Permissions:</strong>
                This user is missing the following permissions: <?php echo implode(', ', $missingPermissions); ?>
            </div>
        <?php endif; ?>
        
        <!-- Tabs -->
        <div class="tabs">
            <div class="tab active" onclick="showTab('personal')">Personal Info</div>
            <div class="tab" onclick="showTab('documents')">Documents (<?php echo count($documents); ?>)</div>
            <div class="tab" onclick="showTab('loans')">Loans (<?php echo count($loans); ?>)</div>
            <div class="tab" onclick="showTab('actions')">Admin Actions</div>
            <div class="tab" onclick="showTab('manage')">Manage User</div>
        </div>
        
        <!-- Personal Information Tab -->
        <div id="personal" class="tab-content active">
            <div class="section">
                <h2>📋 Personal Information</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <label>Full Name</label>
                        <span><?php echo htmlspecialchars($user['full_name']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Username</label>
                        <span><?php echo htmlspecialchars($user['username']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Email</label>
                        <span><?php echo htmlspecialchars($user['email']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Mobile Number</label>
                        <span><?php echo htmlspecialchars($user['mobile_number'] ?: 'Not provided'); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Phone</label>
                        <span><?php echo htmlspecialchars($user['phone']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Gender</label>
                        <span><?php echo htmlspecialchars($user['gender'] ?: 'Not specified'); ?></span>
                    </div>
                    <div class="info-item">
                        <label>City</label>
                        <span><?php echo htmlspecialchars(($user['city_name'] ? $user['city_name'] . ', ' . $user['city_state'] : 'Not specified')); ?></span>
                    </div>
                    <div class="info-item">
                        <label>User Type</label>
                        <span><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $user['user_type']))); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Reward Points</label>
                        <span><?php echo number_format($user['reward_points']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Registration Date</label>
                        <span><?php echo date('M d, Y H:i', strtotime($user['created_at'])); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Last Updated</label>
                        <span><?php echo date('M d, Y H:i', strtotime($user['updated_at'])); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Location Information -->
            <?php if ($user['location_lat'] && $user['location_lng']): ?>
            <div class="section">
                <h2>📍 Location Information</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <label>Latitude</label>
                        <span><?php echo htmlspecialchars($user['location_lat']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Longitude</label>
                        <span><?php echo htmlspecialchars($user['location_lng']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Map Link</label>
                        <span>
                            <a href="https://www.google.com/maps?q=<?php echo $user['location_lat']; ?>,<?php echo $user['location_lng']; ?>" 
                               target="_blank" class="btn btn-primary">View on Map</a>
                        </span>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Contacts Information -->
            <?php if ($user['contacts_data']): ?>
            <div class="section">
                <h2>📱 Contacts Information</h2>
                <?php 
                $contacts = json_decode($user['contacts_data'], true);
                if ($contacts && is_array($contacts)):
                ?>
                    <div class="info-grid">
                        <?php foreach (array_slice($contacts, 0, 6) as $index => $contact): ?>
                            <div class="info-item">
                                <label>Contact <?php echo $index + 1; ?></label>
                                <span><?php echo htmlspecialchars($contact['name'] ?? 'Unknown'); ?> 
                                      <?php if (!empty($contact['phone'])): ?>
                                          - <?php echo htmlspecialchars($contact['phone']); ?>
                                      <?php endif; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (count($contacts) > 6): ?>
                        <p><em>... and <?php echo count($contacts) - 6; ?> more contacts</em></p>
                    <?php endif; ?>
                <?php else: ?>
                    <p>Contacts data format not recognized</p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Documents Tab -->
        <div id="documents" class="tab-content">
            <div class="section">
                <h2>📄 Uploaded Documents</h2>
                <?php if (empty($documents)): ?>
                    <p>No documents uploaded yet.</p>
                <?php else: ?>
                    <?php foreach ($documents as $doc): ?>
                        <div class="document-item">
                            <div class="document-header">
                                <div class="document-type">
                                    <?php echo htmlspecialchars(str_replace('_', ' ', ucfirst($doc['document_type']))); ?>
                                </div>
                                <div class="status-badge status-<?php echo $doc['verification_status']; ?>">
                                    <?php echo ucfirst($doc['verification_status']); ?>
                                </div>
                            </div>
                            
                            <div class="info-grid">
                                <div class="info-item">
                                    <label>File Name</label>
                                    <span><?php echo htmlspecialchars($doc['file_name']); ?></span>
                                </div>
                                <div class="info-item">
                                    <label>File Size</label>
                                    <span><?php echo number_format($doc['file_size'] / 1024, 2); ?> KB</span>
                                </div>
                                <div class="info-item">
                                    <label>Upload Date</label>
                                    <span><?php echo date('M d, Y H:i', strtotime($doc['uploaded_at'])); ?></span>
                                </div>
                                <?php if ($doc['verified_at']): ?>
                                <div class="info-item">
                                    <label>Verified Date</label>
                                    <span><?php echo date('M d, Y H:i', strtotime($doc['verified_at'])); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="document-actions">
                                <?php if (file_exists('../' . $doc['file_path'])): ?>
                                    <a href="../<?php echo htmlspecialchars($doc['file_path']); ?>" 
                                       target="_blank" class="btn btn-primary">View Document</a>
                                <?php endif; ?>
                                
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="verify_document">
                                    <input type="hidden" name="document_id" value="<?php echo $doc['id']; ?>">
                                    <select name="verification_status" onchange="this.form.submit()">
                                        <option value="pending" <?php echo $doc['verification_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="verified" <?php echo $doc['verification_status'] == 'verified' ? 'selected' : ''; ?>>Verified</option>
                                        <option value="rejected" <?php echo $doc['verification_status'] == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                    </select>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Loans Tab -->
        <div id="loans" class="tab-content">
            <div class="section">
                <h2>💰 Loan History</h2>
                <?php if (empty($loans)): ?>
                    <p>No loans found for this user.</p>
                <?php else: ?>
                    <?php foreach ($loans as $loan): ?>
                        <div class="document-item">
                            <div class="document-header">
                                <div class="document-type">
                                    Loan #<?php echo $loan['id']; ?>
                                </div>
                                <div class="status-badge status-<?php echo $loan['status']; ?>">
                                    <?php echo ucfirst($loan['status']); ?>
                                </div>
                            </div>
                            
                            <div class="info-grid">
                                <div class="info-item">
                                    <label>Loan Amount</label>
                                    <span>₹<?php echo number_format($loan['loan_amount'], 2); ?></span>
                                </div>
                                <div class="info-item">
                                    <label>Repayment Amount</label>
                                    <span>₹<?php echo number_format($loan['repayment_amount'], 2); ?></span>
                                </div>
                                <div class="info-item">
                                    <label>Loan Date</label>
                                    <span><?php echo date('M d, Y', strtotime($loan['loan_date'])); ?></span>
                                </div>
                                <div class="info-item">
                                    <label>Due Date</label>
                                    <span><?php echo date('M d, Y', strtotime($loan['due_date'])); ?></span>
                                </div>
                                <?php if ($loan['approved_by_name']): ?>
                                <div class="info-item">
                                    <label>Approved By</label>
                                    <span><?php echo htmlspecialchars($loan['approved_by_name']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($loan['admin_notes']): ?>
                                <div class="info-item">
                                    <label>Admin Notes</label>
                                    <span><?php echo htmlspecialchars($loan['admin_notes']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Admin Actions Tab -->
        <div id="actions" class="tab-content">
            <div class="section">
                <h2>👨‍💼 Admin Actions History</h2>
                <?php if (empty($adminActions)): ?>
                    <p>No admin actions recorded for this user.</p>
                <?php else: ?>
                    <?php foreach ($adminActions as $action): ?>
                        <div class="admin-action">
                            <strong><?php echo htmlspecialchars($action['admin_name']); ?></strong>
                            performed <strong><?php echo str_replace('_', ' ', $action['action_type']); ?></strong>
                            <div class="admin-action-date">
                                <?php echo date('M d, Y H:i', strtotime($action['created_at'])); ?>
                            </div>
                            <?php if ($action['action_details']): ?>
                                <div style="margin-top: 5px; font-size: 0.9em; color: #666;">
                                    <?php 
                                    $details = json_decode($action['action_details'], true);
                                    if ($details) {
                                        foreach ($details as $key => $value) {
                                            echo htmlspecialchars(ucfirst($key)) . ': ' . htmlspecialchars($value) . '<br>';
                                        }
                                    }
                                    ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Manage User Tab -->
        <div id="manage" class="tab-content">
            <div class="section">
                <h2>⚙️ Manage User</h2>
                
                <!-- Update User Status -->
                <form method="POST" style="margin-bottom: 20px;">
                    <input type="hidden" name="action" value="update_status">
                    <div class="form-group">
                        <label>User Status</label>
                        <select name="status" onchange="this.form.submit()">
                            <option value="1" <?php echo $user['is_active'] ? 'selected' : ''; ?>>Active</option>
                            <option value="0" <?php echo !$user['is_active'] ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </form>
                
                <!-- Update Loan Status -->
                <form method="POST" style="margin-bottom: 20px;">
                    <input type="hidden" name="action" value="update_loan_status">
                    <div class="form-group">
                        <label>Loan Status</label>
                        <select name="loan_status" onchange="this.form.submit()">
                            <option value="none" <?php echo $user['loan_status'] == 'none' ? 'selected' : ''; ?>>None</option>
                            <option value="pending" <?php echo $user['loan_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $user['loan_status'] == 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="rejected" <?php echo $user['loan_status'] == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                </form>
                
                <!-- Quick Actions -->
                <div style="margin-top: 30px;">
                    <a href="user_management.php" class="btn btn-secondary">← Back to User List</a>
                    <a href="index.php" class="btn btn-primary">Go to Admin Dashboard</a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function showTab(tabName) {
            // Hide all tab contents
            const tabContents = document.querySelectorAll('.tab-content');
            tabContents.forEach(content => content.classList.remove('active'));
            
            // Remove active class from all tabs
            const tabs = document.querySelectorAll('.tab');
            tabs.forEach(tab => tab.classList.remove('active'));
            
            // Show selected tab content
            document.getElementById(tabName).classList.add('active');
            
            // Add active class to clicked tab
            event.target.classList.add('active');
        }
    </script>
</body>
</html>