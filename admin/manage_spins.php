<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

// Require admin access
requireAdmin();

$message = '';

// Handle enable/disable spin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int)$_POST['user_id'];
    $action = $_POST['action'];
    
    $db = getDB();
    
    if ($action === 'enable') {
        // Enable spin for user
        $stmt = $db->prepare("
            INSERT INTO system_settings (setting_key, setting_value, description) 
            VALUES (CONCAT('spin_enabled_', ?), 'true', 'Spin wheel enabled for user') 
            ON DUPLICATE KEY UPDATE setting_value = 'true'
        ");
        $stmt->execute([$userId]);
        $message = "Spin wheel enabled for user ID: $userId";
        
    } elseif ($action === 'disable') {
        // Disable spin for user
        $stmt = $db->prepare("
            INSERT INTO system_settings (setting_key, setting_value, description) 
            VALUES (CONCAT('spin_enabled_', ?), 'false', 'Spin wheel disabled for user') 
            ON DUPLICATE KEY UPDATE setting_value = 'false'
        ");
        $stmt->execute([$userId]);
        $message = "Spin wheel disabled for user ID: $userId";
    }
}

// Get all users with their spin status
$db = getDB();
$stmt = $db->query("
    SELECT u.id, u.username, u.full_name, u.email, u.user_type,
           COALESCE(s.setting_value, 'false') as spin_enabled
    FROM users u 
    LEFT JOIN system_settings s ON s.setting_key = CONCAT('spin_enabled_', u.id)
    WHERE u.user_type != 'admin'
    ORDER BY u.full_name
");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage User Spins - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .users-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background: #667eea;
            color: white;
            font-weight: bold;
        }
        
        .status-enabled {
            color: #4ecdc4;
            font-weight: bold;
        }
        
        .status-disabled {
            color: #ff6b6b;
            font-weight: bold;
        }
        
        .action-btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            margin: 2px;
        }
        
        .enable-btn {
            background: #4ecdc4;
            color: white;
        }
        
        .disable-btn {
            background: #ff6b6b;
            color: white;
        }
        
        .message {
            background: #4ecdc4;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <h1>Manage User Spin Wheels</h1>
            <div class="admin-nav">
                <a href="index.php">Dashboard</a>
                <a href="users.php">Users</a>
                <a href="loans.php">Loans</a>
                <a href="../index.php">Back to Site</a>
            </div>
        </div>
        
        <?php if ($message): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="users-table">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>User Type</th>
                        <th>Spin Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo ucfirst(str_replace('_', ' ', $user['user_type'])); ?></td>
                            <td>
                                <span class="<?php echo $user['spin_enabled'] === 'true' ? 'status-enabled' : 'status-disabled'; ?>">
                                    <?php echo $user['spin_enabled'] === 'true' ? 'ENABLED' : 'DISABLED'; ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <?php if ($user['spin_enabled'] === 'true'): ?>
                                        <button type="submit" name="action" value="disable" class="action-btn disable-btn">Disable</button>
                                    <?php else: ?>
                                        <button type="submit" name="action" value="enable" class="action-btn enable-btn">Enable</button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>