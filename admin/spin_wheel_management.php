<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Require admin access
requireAdmin();

$db = getDB();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_user_spin'])) {
        $userId = intval($_POST['user_id']);
        $spinEnabled = isset($_POST['spin_enabled']) ? 1 : 0;
        $customMessage = trim($_POST['custom_message']);
        $offerType = $_POST['offer_type'];
        $offerValue = $_POST['offer_value'];
        
        try {
            // Update or insert spin wheel settings for user
            $stmt = $db->prepare("
                INSERT INTO user_spin_settings (user_id, spin_enabled, custom_message, offer_type, offer_value, updated_by, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE
                spin_enabled = VALUES(spin_enabled),
                custom_message = VALUES(custom_message),
                offer_type = VALUES(offer_type),
                offer_value = VALUES(offer_value),
                updated_by = VALUES(updated_by),
                updated_at = VALUES(updated_at)
            ");
            
            $stmt->execute([$userId, $spinEnabled, $customMessage, $offerType, $offerValue, $_SESSION['user_id']]);
            $message = "Spin wheel settings updated successfully!";
            
        } catch (Exception $e) {
            $error = "Error updating settings: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['bulk_enable'])) {
        $userIds = $_POST['selected_users'] ?? [];
        if (!empty($userIds)) {
            try {
                $placeholders = str_repeat('?,', count($userIds) - 1) . '?';
                $stmt = $db->prepare("
                    INSERT INTO user_spin_settings (user_id, spin_enabled, updated_by, updated_at)
                    VALUES " . str_repeat("(?, 1, ?, NOW()),", count($userIds) - 1) . "(?, 1, ?, NOW())
                    ON DUPLICATE KEY UPDATE spin_enabled = 1, updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)
                ");
                
                $params = [];
                foreach ($userIds as $userId) {
                    $params[] = $userId;
                    $params[] = $_SESSION['user_id'];
                }
                
                $stmt->execute($params);
                $message = "Spin wheel enabled for " . count($userIds) . " users!";
                
            } catch (Exception $e) {
                $error = "Error in bulk update: " . $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['bulk_disable'])) {
        $userIds = $_POST['selected_users'] ?? [];
        if (!empty($userIds)) {
            try {
                $placeholders = str_repeat('?,', count($userIds) - 1) . '?';
                $stmt = $db->prepare("
                    INSERT INTO user_spin_settings (user_id, spin_enabled, updated_by, updated_at)
                    VALUES " . str_repeat("(?, 0, ?, NOW()),", count($userIds) - 1) . "(?, 0, ?, NOW())
                    ON DUPLICATE KEY UPDATE spin_enabled = 0, updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)
                ");
                
                $params = [];
                foreach ($userIds as $userId) {
                    $params[] = $userId;
                    $params[] = $_SESSION['user_id'];
                }
                
                $stmt->execute($params);
                $message = "Spin wheel disabled for " . count($userIds) . " users!";
                
            } catch (Exception $e) {
                $error = "Error in bulk update: " . $e->getMessage();
            }
        }
    }
}

// Get all users with their spin wheel settings
$stmt = $db->query("
    SELECT 
        u.id, u.full_name, u.email, u.mobile_number, u.registration_completed,
        u.loan_status, c.name as city_name,
        uss.spin_enabled, uss.custom_message, uss.offer_type, uss.offer_value,
        uss.updated_at, admin.full_name as updated_by_name,
        (SELECT COUNT(*) FROM loans WHERE user_id = u.id AND status IN ('pending', 'approved')) as active_loans
    FROM users u
    LEFT JOIN cities c ON u.city_id = c.id
    LEFT JOIN user_spin_settings uss ON u.id = uss.user_id
    LEFT JOIN users admin ON uss.updated_by = admin.id
    WHERE u.user_type != 'admin'
    ORDER BY u.full_name
");
$users = $stmt->fetchAll();

// Get spin wheel statistics
$stmt = $db->query("
    SELECT 
        COUNT(*) as total_users,
        COUNT(CASE WHEN uss.spin_enabled = 1 THEN 1 END) as enabled_users,
        COUNT(CASE WHEN uss.spin_enabled = 0 THEN 1 END) as disabled_users,
        COUNT(CASE WHEN uss.spin_enabled IS NULL THEN 1 END) as default_users
    FROM users u
    LEFT JOIN user_spin_settings uss ON u.id = uss.user_id
    WHERE u.user_type != 'admin'
");
$stats = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spin Wheel Management - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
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
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-label {
            color: #666;
            margin-top: 5px;
        }
        
        .users-table {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .table-header {
            background: #667eea;
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .bulk-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .btn-primary { background: #667eea; color: white; }
        .btn-success { background: #4caf50; color: white; }
        .btn-danger { background: #f44336; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        
        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background: #f8f9fa;
            font-weight: bold;
        }
        
        .user-info {
            display: flex;
            flex-direction: column;
        }
        
        .user-name {
            font-weight: bold;
            margin-bottom: 2px;
        }
        
        .user-email {
            font-size: 0.9em;
            color: #666;
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: bold;
        }
        
        .status-enabled { background: #4caf50; color: white; }
        .status-disabled { background: #f44336; color: white; }
        .status-default { background: #ffa726; color: white; }
        
        .offer-badge {
            padding: 2px 6px;
            border-radius: 8px;
            font-size: 0.8em;
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .quick-edit {
            display: none;
            background: #f8f9fa;
            padding: 15px;
            border-top: 1px solid #ddd;
        }
        
        .quick-edit.active {
            display: block;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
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
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <a href="index.php" class="btn btn-secondary" style="text-decoration: none; padding: 8px 16px; background: #6c757d; color: white; border-radius: 5px;">
                        ← Back to Dashboard
                    </a>
                </div>
                <h1>🎯 Spin Wheel Management</h1>
            </div>
            <p>Control spin wheel visibility and offers for individual users</p>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['enabled_users']; ?></div>
                <div class="stat-label">Spin Enabled</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['disabled_users']; ?></div>
                <div class="stat-label">Spin Disabled</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['default_users']; ?></div>
                <div class="stat-label">Default Settings</div>
            </div>
        </div>
        
        <!-- Users Table -->
        <div class="users-table">
            <div class="table-header">
                <h3>User Spin Wheel Settings</h3>
                <div class="bulk-actions">
                    <button type="button" onclick="selectAll()" class="btn btn-secondary">Select All</button>
                    <button type="button" onclick="bulkEnable()" class="btn btn-success">Enable Selected</button>
                    <button type="button" onclick="bulkDisable()" class="btn btn-danger">Disable Selected</button>
                </div>
            </div>
            
            <form method="POST" id="bulkForm">
                <table>
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="selectAllCheckbox"></th>
                            <th>User</th>
                            <th>Status</th>
                            <th>Spin Wheel</th>
                            <th>Custom Offer</th>
                            <th>Last Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" name="selected_users[]" value="<?php echo $user['id']; ?>" class="user-checkbox">
                                </td>
                                <td>
                                    <div class="user-info">
                                        <div class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                        <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                                        <small><?php echo htmlspecialchars($user['mobile_number']); ?> • <?php echo htmlspecialchars($user['city_name'] ?? 'No City'); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($user['active_loans'] > 0): ?>
                                        <span class="status-badge" style="background: #ff9800; color: white;">Active Loan</span>
                                    <?php elseif (!$user['registration_completed']): ?>
                                        <span class="status-badge" style="background: #f44336; color: white;">Incomplete</span>
                                    <?php else: ?>
                                        <span class="status-badge" style="background: #4caf50; color: white;">Eligible</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['spin_enabled'] === null): ?>
                                        <span class="status-badge status-default">Default</span>
                                    <?php elseif ($user['spin_enabled']): ?>
                                        <span class="status-badge status-enabled">Enabled</span>
                                    <?php else: ?>
                                        <span class="status-badge status-disabled">Disabled</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['offer_type']): ?>
                                        <span class="offer-badge">
                                            <?php echo ucfirst($user['offer_type']); ?>: 
                                            <?php echo $user['offer_type'] === 'amount' ? '₹' . $user['offer_value'] : $user['offer_value'] . '%'; ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #999;">Default</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['updated_at']): ?>
                                        <small>
                                            <?php echo date('M d, Y', strtotime($user['updated_at'])); ?><br>
                                            by <?php echo htmlspecialchars($user['updated_by_name']); ?>
                                        </small>
                                    <?php else: ?>
                                        <span style="color: #999;">Never</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button" onclick="toggleEdit(<?php echo $user['id']; ?>)" class="btn btn-primary">Edit</button>
                                </td>
                            </tr>
                            <tr id="edit-<?php echo $user['id']; ?>" class="quick-edit">
                                <td colspan="7">
                                    <form method="POST">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <div class="form-row">
                                            <div class="form-group">
                                                <label>
                                                    <input type="checkbox" name="spin_enabled" <?php echo $user['spin_enabled'] ? 'checked' : ''; ?>>
                                                    Enable Spin Wheel for this user
                                                </label>
                                            </div>
                                            <div class="form-group">
                                                <label for="offer_type_<?php echo $user['id']; ?>">Offer Type:</label>
                                                <select name="offer_type" id="offer_type_<?php echo $user['id']; ?>">
                                                    <option value="">Default Offer</option>
                                                    <option value="amount" <?php echo $user['offer_type'] === 'amount' ? 'selected' : ''; ?>>Fixed Amount</option>
                                                    <option value="percentage" <?php echo $user['offer_type'] === 'percentage' ? 'selected' : ''; ?>>Percentage Bonus</option>
                                                    <option value="special" <?php echo $user['offer_type'] === 'special' ? 'selected' : ''; ?>>Special Offer</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="form-row">
                                            <div class="form-group">
                                                <label for="offer_value_<?php echo $user['id']; ?>">Offer Value:</label>
                                                <input type="text" name="offer_value" id="offer_value_<?php echo $user['id']; ?>" 
                                                       value="<?php echo htmlspecialchars($user['offer_value'] ?? ''); ?>"
                                                       placeholder="e.g., 1000 or 50">
                                            </div>
                                            <div class="form-group">
                                                <label>&nbsp;</label>
                                                <button type="submit" name="update_user_spin" class="btn btn-success">Update Settings</button>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label for="custom_message_<?php echo $user['id']; ?>">Custom Spin Message:</label>
                                            <textarea name="custom_message" id="custom_message_<?php echo $user['id']; ?>" rows="2" 
                                                      placeholder="e.g., Special offer just for you! Spin to win ₹2000!"><?php echo htmlspecialchars($user['custom_message'] ?? ''); ?></textarea>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </form>
        </div>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="index.php" class="btn btn-secondary">← Back to Admin Dashboard</a>
        </div>
    </div>
    
    <script>
        function selectAll() {
            const selectAllCheckbox = document.getElementById('selectAllCheckbox');
            const userCheckboxes = document.querySelectorAll('.user-checkbox');
            
            selectAllCheckbox.checked = !selectAllCheckbox.checked;
            userCheckboxes.forEach(checkbox => {
                checkbox.checked = selectAllCheckbox.checked;
            });
        }
        
        function bulkEnable() {
            const form = document.getElementById('bulkForm');
            const formData = new FormData(form);
            formData.append('bulk_enable', '1');
            
            if (confirm('Enable spin wheel for selected users?')) {
                submitBulkForm(formData);
            }
        }
        
        function bulkDisable() {
            const form = document.getElementById('bulkForm');
            const formData = new FormData(form);
            formData.append('bulk_disable', '1');
            
            if (confirm('Disable spin wheel for selected users?')) {
                submitBulkForm(formData);
            }
        }
        
        function submitBulkForm(formData) {
            fetch('', {
                method: 'POST',
                body: formData
            }).then(() => {
                location.reload();
            });
        }
        
        function toggleEdit(userId) {
            const editRow = document.getElementById('edit-' + userId);
            editRow.classList.toggle('active');
        }
    </script>
</body>
</html>