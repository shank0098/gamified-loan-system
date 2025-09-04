<?php
/**
 * Registration Help Page
 * Provides detailed guidance for registration issues
 */

session_start();
require_once 'config/database.php';

// Clear session for testing
if (isset($_GET['clear'])) {
    session_destroy();
    header('Location: registration_help.php');
    exit;
}

$show_debug = isset($_GET['debug']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Help - Gamified Loan System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .help-container { max-width: 800px; margin: 30px auto; padding: 20px; }
        .error-card { background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; margin: 10px 0; border-radius: 8px; }
        .solution-card { background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; margin: 10px 0; border-radius: 8px; }
        .debug-section { background: #f8f9fa; border: 1px solid #dee2e6; padding: 15px; margin: 10px 0; border-radius: 8px; }
        .btn-group { margin: 15px 0; }
        .btn { padding: 10px 20px; margin: 5px; border: none; border-radius: 5px; cursor: pointer; }
        .btn-primary { background: #007bff; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-warning { background: #ffc107; color: black; }
    </style>
</head>
<body>
    <div class="help-container">
        <h1>🆘 Registration Help Center</h1>
        
        <div class="error-card">
            <h3>Problem: "An error occurred. Please try again."</h3>
            <p><strong>Common Causes:</strong></p>
            <ul>
                <li><strong>Email already registered</strong> - Try a different email</li>
                <li><strong>Mobile number already registered</strong> - Use a different number</li>
                <li><strong>Validation errors</strong> - Check all fields are filled correctly</li>
                <li><strong>Session issues</strong> - Clear browser cache/cookies</li>
            </ul>
        </div>

        <div class="solution-card">
            <h3>🔧 Quick Solutions</h3>
            
            <h4>1. Try Unique Test Data</h4>
            <form method="post" action="register_multistep.php">
                <input type="hidden" name="step" value="1">
                <input type="hidden" name="ajax" value="1">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <label>Email:</label>
                        <input type="email" name="email" value="test<?php echo time(); ?>@example.com" required>
                    </div>
                    <div>
                        <label>Mobile:</label>
                        <input type="tel" name="mobile_number" value="9<?php echo str_pad(time() % 1000000000, 9, '0', STR_PAD_LEFT); ?>" required>
                    </div>
                    <div>
                        <label>Username:</label>
                        <input type="text" name="username" value="user<?php echo time(); ?>" required>
                    </div>
                    <div>
                        <label>Full Name:</label>
                        <input type="text" name="full_name" value="Test User <?php echo time(); ?>" required>
                    </div>
                </div>
                <div>
                    <label>Password:</label>
                    <input type="password" name="password" value="TestPass123" required>
                </div>
                <div>
                    <label>Confirm Password:</label>
                    <input type="password" name="confirm_password" value="TestPass123" required>
                </div>
                <button type="submit" class="btn btn-success">Test with Unique Data</button>
            </form>
            
            <h4>2. Clear Registration Session</h4>
            <div class="btn-group">
                <a href="registration_help.php?clear=1" class="btn btn-warning">Clear Session</a>
                <a href="register_multistep.php" class="btn btn-primary">Start Fresh Registration</a>
            </div>
        </div>

        <?php if ($show_debug): ?>
        <div class="debug-section">
            <h3>🔍 Debug Information</h3>
            <?php
            try {
                $db = getDB();
                
                // Check existing users
                $stmt = $db->query("SELECT COUNT(*) as count FROM users");
                $userCount = $stmt->fetch()['count'];
                
                $stmt = $db->query("SELECT email, mobile_number FROM users ORDER BY id DESC LIMIT 3");
                $recentUsers = $stmt->fetchAll();
                
                echo "<p><strong>Total Users:</strong> $userCount</p>";
                echo "<p><strong>Recent Registrations:</strong></p>";
                echo "<ul>";
                foreach ($recentUsers as $user) {
                    echo "<li>{$user['email']} - {$user['mobile_number']}</li>";
                }
                echo "</ul>";
                
                // Check session table
                $stmt = $db->query("SELECT COUNT(*) as count FROM registration_sessions");
                $sessionCount = $stmt->fetch()['count'];
                echo "<p><strong>Active Registration Sessions:</strong> $sessionCount</p>";
                
            } catch (Exception $e) {
                echo "<p class='text-danger'>Error: " . $e->getMessage() . "</p>";
            }
            ?>
        </div>
        <?php endif; ?>

        <div class="solution-card">
            <h3>📋 Step-by-Step Registration Guide</h3>
            <ol>
                <li><strong>Step 1:</strong> Use unique email and mobile number</li>
                <li><strong>Step 2:</strong> Fill personal details completely</li>
                <li><strong>Step 3:</strong> Grant location permission</li>
                <li><strong>Step 4:</strong> Grant contacts permission</li>
                <li><strong>Steps 5-7:</strong> Upload required documents</li>
            </ol>
        </div>

        <div class="btn-group">
            <a href="registration_help.php?debug=1" class="btn btn-primary">Show Debug Info</a>
            <a href="register_multistep.php" class="btn btn-success">Start Registration</a>
            <a href="index.php" class="btn btn-secondary">Back to Home</a>
        </div>
    </div>
</body>
</html>