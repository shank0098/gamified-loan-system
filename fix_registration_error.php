<?php
/**
 * Fix Registration Error Display
 * This script helps diagnose and fix the registration error display issues
 */

session_start();
require_once 'config/database.php';
require_once 'includes/MultiStepRegistration.php';

header('Content-Type: text/html');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Error Fix</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .error-box { background: #ffebee; border: 1px solid #f44336; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .success-box { background: #e8f5e8; border: 1px solid #4caf50; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .info-box { background: #e3f2fd; border: 1px solid #2196f3; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="email"], input[type="tel"], input[type="password"] {
            width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box;
        }
        button { padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0056b3; }
    </style>
</head>
<body>
    <h1>Registration Error Fix</h1>
    
    <div class="info-box">
        <h3>Current Issue Analysis</h3>
        <p>The "An error occurred. Please try again" message appears when:</p>
        <ul>
            <li>Email address already exists</li>
            <li>Mobile number already exists</li>
            <li>Validation errors occur</li>
        </ul>
    </div>

    <h2>Test Registration with Error Display</h2>
    
    <form method="post" id="testForm">
        <div class="form-group">
            <label>Full Name:</label>
            <input type="text" name="full_name" value="Test User" required>
        </div>
        
        <div class="form-group">
            <label>Email:</label>
            <input type="email" name="email" value="test@example.com" required>
        </div>
        
        <div class="form-group">
            <label>Mobile Number:</label>
            <input type="tel" name="mobile_number" value="9876543210" required>
        </div>
        
        <div class="form-group">
            <label>Username:</label>
            <input type="text" name="username" value="testuser" required>
        </div>
        
        <div class="form-group">
            <label>Password:</label>
            <input type="password" name="password" value="TestPass123" required>
        </div>
        
        <div class="form-group">
            <label>Confirm Password:</label>
            <input type="password" name="confirm_password" value="TestPass123" required>
        </div>
        
        <button type="submit">Test Registration</button>
    </form>

    <div id="result"></div>

    <script>
    document.getElementById('testForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('step', '1');
        formData.append('ajax', '1');
        
        try {
            const response = await fetch('register_multistep.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            const resultDiv = document.getElementById('result');
            
            if (result.success) {
                resultDiv.innerHTML = '<div class="success-box">✅ Success! Next step: ' + result.next_step + '</div>';
            } else {
                let errorHtml = '<div class="error-box">❌ Validation Errors:<br>';
                for (const [field, message] of Object.entries(result.errors)) {
                    errorHtml += '<strong>' + field + ':</strong> ' + message + '<br>';
                }
                errorHtml += '</div>';
                resultDiv.innerHTML = errorHtml;
            }
        } catch (error) {
            document.getElementById('result').innerHTML = 
                '<div class="error-box">❌ Network Error: ' + error.message + '</div>';
        }
    });
    </script>

    <h2>Quick Fixes</h2>
    <div class="info-box">
        <h3>Immediate Solutions:</h3>
        <ol>
            <li><strong>Use unique test data:</strong> Try different email/mobile combinations</li>
            <li><strong>Check existing users:</strong> Clear test data from database</li>
            <li><strong>Improve error display:</strong> Update JavaScript to show specific errors</li>
        </ol>
    </div>

    <h2>Database Check</h2>
    <?php
    try {
        $db = getDB();
        
        // Check existing users
        $stmt = $db->query("SELECT COUNT(*) as total_users FROM users");
        $totalUsers = $stmt->fetch()['total_users'];
        
        $stmt = $db->query("SELECT email, mobile_number FROM users ORDER BY id DESC LIMIT 5");
        $recentUsers = $stmt->fetchAll();
        
        echo "<div class='info-box'>";
        echo "<h3>Database Status</h3>";
        echo "<p><strong>Total Users:</strong> $totalUsers</p>";
        echo "<p><strong>Recent Users:</strong></p>";
        echo "<ul>";
        foreach ($recentUsers as $user) {
            echo "<li>Email: {$user['email']} | Mobile: {$user['mobile_number']}</li>";
        }
        echo "</ul>";
        echo "</div>";
        
    } catch (Exception $e) {
        echo "<div class='error-box'>Database Error: " . $e->getMessage() . "</div>";
    }
    ?>

</body>
</html>