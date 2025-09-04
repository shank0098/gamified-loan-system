<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/UserModel.php';

// Require admin access
requireAdmin();

$userModel = new UserModel();

// Handle search and pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$limit = 20;

// Get users and total count
$users = $userModel->getAllUsers($page, $limit, $search);
$totalUsers = $userModel->getTotalUserCount($search);
$totalPages = ceil($totalUsers / $limit);

// Get statistics
$stats = $userModel->getUserStats();
$documentStats = $userModel->getDocumentStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Admin Panel</title>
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
        
        .search-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .search-form {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .search-form input {
            flex: 1;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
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
        
        .users-table {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: bold;
            color: #333;
            border-bottom: 1px solid #ddd;
        }
        
        .table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }
        
        .table tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.8em;
            font-weight: bold;
        }
        
        .status-active { background: #4ecdc4; color: white; }
        .status-inactive { background: #ff6b6b; color: white; }
        .status-pending { background: #ffa726; color: white; }
        .status-approved { background: #66bb6a; color: white; }
        .status-rejected { background: #ef5350; color: white; }
        .status-none { background: #9e9e9e; color: white; }
        .status-completed { background: #4caf50; color: white; }
        .status-incomplete { background: #ff9800; color: white; }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(45deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2em;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-details {
            display: flex;
            flex-direction: column;
        }
        
        .user-name {
            font-weight: bold;
            color: #333;
            margin-bottom: 2px;
        }
        
        .user-email {
            color: #666;
            font-size: 0.9em;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }
        
        .pagination a {
            padding: 8px 16px;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
        }
        
        .pagination a:hover, .pagination a.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .quick-actions {
            display: flex;
            gap: 5px;
        }
        
        .quick-actions .btn {
            padding: 6px 12px;
            font-size: 0.8em;
        }
        
        .document-count {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .document-count span {
            background: #e3f2fd;
            color: #1976d2;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 0.8em;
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
                <h1>👥 User Management</h1>
            </div>
            <p>Manage all registered users and their information</p>
        </div>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stats['total_users']); ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stats['completed_registrations']); ?></div>
                <div class="stat-label">Completed Registrations</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stats['active_users']); ?></div>
                <div class="stat-label">Active Users</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stats['pending_loans']); ?></div>
                <div class="stat-label">Pending Loans</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo number_format($stats['approved_loans']); ?></div>
                <div class="stat-label">Approved Loans</div>
            </div>
        </div>
        
        <!-- Search Section -->
        <div class="search-section">
            <form method="GET" class="search-form">
                <input type="text" name="search" placeholder="Search by name, email, or mobile number..." 
                       value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-primary">🔍 Search</button>
                <?php if ($search): ?>
                    <a href="user_management.php" class="btn btn-secondary">Clear</a>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- Users Table -->
        <div class="users-table">
            <table class="table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Contact</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Registration</th>
                        <th>Loan Status</th>
                        <th>Documents</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 40px; color: #666;">
                                <?php echo $search ? 'No users found matching your search.' : 'No users found.'; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar">
                                            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                        </div>
                                        <div class="user-details">
                                            <div class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                            <div class="user-email"><?php echo htmlspecialchars($user['username']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div><?php echo htmlspecialchars($user['email']); ?></div>
                                    <div style="color: #666; font-size: 0.9em;">
                                        <?php echo htmlspecialchars($user['mobile_number'] ?: $user['phone']); ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($user['city_name']): ?>
                                        <div><?php echo htmlspecialchars($user['city_name']); ?></div>
                                        <div style="color: #666; font-size: 0.9em;">
                                            <?php echo htmlspecialchars($user['city_state']); ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: #999;">City not specified</span>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($user['location_lat']) && !empty($user['location_lng'])): ?>
                                        <div style="margin-top: 5px; font-size: 0.8em;">
                                            <a href="https://www.google.com/maps?q=<?php echo $user['location_lat']; ?>,<?php echo $user['location_lng']; ?>" 
                                               target="_blank" style="color: #667eea;">
                                                📍 View Location
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $user['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $user['registration_completed'] ? 'status-completed' : 'status-incomplete'; ?>">
                                        <?php echo $user['registration_completed'] ? 'Complete' : 'Incomplete'; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $user['loan_status']; ?>">
                                        <?php echo ucfirst($user['loan_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="document-count">
                                        📄 <span><?php echo $user['document_count']; ?></span>
                                        💰 <span><?php echo $user['loan_count']; ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div><?php echo date('M d, Y', strtotime($user['created_at'])); ?></div>
                                    <div style="color: #666; font-size: 0.8em;">
                                        <?php echo date('H:i', strtotime($user['created_at'])); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="quick-actions">
                                        <a href="user_details.php?id=<?php echo $user['id']; ?>" 
                                           class="btn btn-primary">View</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">← Previous</a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                       class="<?php echo $i == $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">Next →</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <!-- Quick Links -->
        <div style="text-align: center; margin-top: 30px;">
            <a href="../admin/index.php" class="btn btn-secondary">← Back to Admin Dashboard</a>
            <a href="../index.php" class="btn btn-primary">Go to Main Site</a>
        </div>
    </div>
</body>
</html>