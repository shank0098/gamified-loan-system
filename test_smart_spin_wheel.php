<?php
/**
 * Test Smart Spin Wheel Logic
 */

session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/LoanManager.php';

echo "<h2>Testing Smart Spin Wheel Logic</h2>";

try {
    $db = getDB();
    $loanManager = new LoanManager();
    
    // Test different user scenarios
    $stmt = $db->query("SELECT id, full_name, email, registration_completed FROM users WHERE user_type != 'admin'");
    $users = $stmt->fetchAll();
    
    echo "<h3>Spin Wheel Status for Each User:</h3>";
    
    foreach ($users as $user) {
        echo "<div style='border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 8px;'>";
        echo "<h4>👤 " . htmlspecialchars($user['full_name']) . " (" . htmlspecialchars($user['email']) . ")</h4>";
        
        // Check registration status
        $regStatus = $user['registration_completed'] ? "✅ Complete" : "❌ Incomplete";
        echo "<p><strong>Registration:</strong> $regStatus</p>";
        
        // Check active loans
        $stmt = $db->prepare("SELECT COUNT(*) as active_loans FROM loans WHERE user_id = ? AND status IN ('pending', 'approved')");
        $stmt->execute([$user['id']]);
        $loanCheck = $stmt->fetch();
        
        $loanStatus = $loanCheck['active_loans'] > 0 ? "❌ Has Active Loan" : "✅ No Active Loan";
        echo "<p><strong>Loan Status:</strong> $loanStatus</p>";
        
        // Check recent spins
        $stmt = $db->prepare("SELECT COUNT(*) as recent_spins FROM spin_history WHERE user_id = ? AND spin_timestamp > DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        $stmt->execute([$user['id']]);
        $recentSpins = $stmt->fetch();
        
        $spinCount = $recentSpins['recent_spins'];
        $spinStatus = $spinCount >= 3 ? "❌ Daily Limit Reached ($spinCount/3)" : "✅ Can Spin ($spinCount/3)";
        echo "<p><strong>Daily Spins:</strong> $spinStatus</p>";
        
        // Determine spin wheel status
        $canSpin = true;
        $reason = "Ready to spin!";
        
        if ($loanCheck['active_loans'] > 0) {
            $canSpin = false;
            $reason = "Complete your current loan to spin again";
        } elseif (!$user['registration_completed']) {
            $canSpin = false;
            $reason = "Complete registration to unlock spin";
        } elseif ($spinCount >= 3) {
            $canSpin = false;
            $reason = "Come back tomorrow for more spins!";
        }
        
        $spinWheelStatus = $canSpin ? "🎯 <span style='color: green;'>ENABLED</span>" : "🚫 <span style='color: red;'>DISABLED</span>";
        echo "<p><strong>Spin Wheel:</strong> $spinWheelStatus</p>";
        echo "<p><strong>Message:</strong> <em>$reason</em></p>";
        
        echo "</div>";
    }
    
    // Test scenarios summary
    echo "<h3>🎯 Smart Spin Wheel Rules:</h3>";
    echo "<div style='background: #f0f8ff; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
    echo "<ol>";
    echo "<li><strong>Active Loan Check:</strong> Users with pending/approved loans cannot spin</li>";
    echo "<li><strong>Registration Check:</strong> Users must complete document upload to spin</li>";
    echo "<li><strong>Daily Limit:</strong> Maximum 3 spins per user per day</li>";
    echo "<li><strong>Visual Feedback:</strong> Disabled wheel shows grayed out with helpful message</li>";
    echo "<li><strong>Smart Messaging:</strong> Different messages based on why spinning is disabled</li>";
    echo "</ol>";
    echo "</div>";
    
    // Create test scenarios
    echo "<h3>🧪 Test Scenarios:</h3>";
    echo "<div style='background: #f9f9f9; padding: 15px; border-radius: 8px;'>";
    echo "<h4>To Test Different States:</h4>";
    echo "<ol>";
    echo "<li><strong>New User:</strong> Register → See 'Complete registration to unlock spin'</li>";
    echo "<li><strong>Incomplete Profile:</strong> Login → See 'Complete registration to unlock spin'</li>";
    echo "<li><strong>Complete Profile:</strong> Upload docs → See 'Spin to Win ₹1000!'</li>";
    echo "<li><strong>Active Loan:</strong> Apply for loan → See 'Complete your current loan to spin again'</li>";
    echo "<li><strong>Daily Limit:</strong> Spin 3 times → See 'Come back tomorrow for more spins!'</li>";
    echo "</ol>";
    echo "</div>";
    
    echo "<h3>✅ Smart Spin Wheel Test Complete!</h3>";
    echo "<p><a href='index.php'>Test the Spin Wheel on Homepage</a></p>";
    
} catch (Exception $e) {
    echo "❌ Error during testing: " . $e->getMessage() . "<br>";
    echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>";
}
?>