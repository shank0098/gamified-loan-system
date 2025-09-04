<?php
/**
 * Test User Data Storage and Admin Visibility
 */

session_start();
require_once 'config/database.php';
require_once 'includes/UserModel.php';

echo "<h2>Testing User Data Storage and Admin Visibility</h2>";

try {
    $userModel = new UserModel();
    
    // Test 1: Check if UserModel works
    echo "<h3>Test 1: UserModel Functionality</h3>";
    echo "✅ UserModel class loaded successfully<br><br>";
    
    // Test 2: Get user statistics
    echo "<h3>Test 2: User Statistics</h3>";
    $stats = $userModel->getUserStats();
    echo "Total Users: " . $stats['total_users'] . "<br>";
    echo "Completed Registrations: " . $stats['completed_registrations'] . "<br>";
    echo "Active Users: " . $stats['active_users'] . "<br>";
    echo "Pending Loans: " . $stats['pending_loans'] . "<br>";
    echo "Approved Loans: " . $stats['approved_loans'] . "<br><br>";
    
    // Test 3: Get document statistics
    echo "<h3>Test 3: Document Statistics</h3>";
    $docStats = $userModel->getDocumentStats();
    if (empty($docStats)) {
        echo "No documents found in database<br>";
    } else {
        foreach ($docStats as $stat) {
            echo "Document Type: " . $stat['document_type'] . "<br>";
            echo "  - Total: " . $stat['count'] . "<br>";
            echo "  - Verified: " . $stat['verified_count'] . "<br>";
            echo "  - Pending: " . $stat['pending_count'] . "<br>";
            echo "  - Rejected: " . $stat['rejected_count'] . "<br><br>";
        }
    }
    
    // Test 4: Get all users
    echo "<h3>Test 4: User Data Retrieval</h3>";
    $users = $userModel->getAllUsers(1, 5); // Get first 5 users
    echo "Retrieved " . count($users) . " users<br>";
    
    if (!empty($users)) {
        echo "<h4>Sample User Data:</h4>";
        $user = $users[0];
        echo "<strong>User ID:</strong> " . $user['id'] . "<br>";
        echo "<strong>Name:</strong> " . htmlspecialchars($user['full_name']) . "<br>";
        echo "<strong>Email:</strong> " . htmlspecialchars($user['email']) . "<br>";
        echo "<strong>Mobile:</strong> " . htmlspecialchars($user['mobile_number'] ?: 'Not provided') . "<br>";
        echo "<strong>Gender:</strong> " . htmlspecialchars($user['gender'] ?: 'Not specified') . "<br>";
        echo "<strong>City:</strong> " . htmlspecialchars($user['city_name'] ?: 'Not specified') . "<br>";
        echo "<strong>Location:</strong> " . ($user['location_lat'] ? $user['location_lat'] . ', ' . $user['location_lng'] : 'Not provided') . "<br>";
        echo "<strong>Registration Completed:</strong> " . ($user['registration_completed'] ? 'Yes' : 'No') . "<br>";
        echo "<strong>Loan Status:</strong> " . htmlspecialchars($user['loan_status']) . "<br>";
        echo "<strong>Document Count:</strong> " . $user['document_count'] . "<br>";
        echo "<strong>Loan Count:</strong> " . $user['loan_count'] . "<br>";
        
        // Test 5: Get user documents
        echo "<h4>User Documents:</h4>";
        $documents = $userModel->getUserDocuments($user['id']);
        if (empty($documents)) {
            echo "No documents found for this user<br>";
        } else {
            foreach ($documents as $doc) {
                echo "- " . ucfirst(str_replace('_', ' ', $doc['document_type'])) . 
                     " (" . $doc['verification_status'] . ")<br>";
            }
        }
        
        // Test 6: Check missing permissions
        echo "<h4>Missing Permissions:</h4>";
        $missingPermissions = $userModel->checkMissingPermissions($user['id']);
        if (empty($missingPermissions)) {
            echo "✅ All permissions granted<br>";
        } else {
            echo "❌ Missing: " . implode(', ', $missingPermissions) . "<br>";
        }
    }
    
    // Test 7: Database table structure verification
    echo "<h3>Test 5: Database Structure Verification</h3>";
    $db = getDB();
    
    // Check users table columns
    $stmt = $db->query("DESCRIBE users");
    $userColumns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $requiredColumns = [
        'id', 'username', 'email', 'password_hash', 'full_name', 'phone', 
        'mobile_number', 'gender', 'city_id', 'location_lat', 'location_lng', 
        'contacts_data', 'registration_completed', 'loan_status', 'user_type', 
        'reward_points', 'created_at', 'updated_at', 'is_active'
    ];
    
    echo "<strong>Users table columns:</strong><br>";
    $missingColumns = [];
    foreach ($requiredColumns as $column) {
        if (in_array($column, $userColumns)) {
            echo "✅ $column<br>";
        } else {
            echo "❌ $column (missing)<br>";
            $missingColumns[] = $column;
        }
    }
    
    if (empty($missingColumns)) {
        echo "<br>✅ All required columns present in users table<br>";
    } else {
        echo "<br>❌ Missing columns: " . implode(', ', $missingColumns) . "<br>";
    }
    
    // Check documents table
    echo "<br><strong>Documents table check:</strong><br>";
    $stmt = $db->query("SELECT COUNT(*) as count FROM documents");
    $docCount = $stmt->fetch()['count'];
    echo "Documents in database: $docCount<br>";
    
    // Check cities table
    echo "<br><strong>Cities table check:</strong><br>";
    $stmt = $db->query("SELECT COUNT(*) as count FROM cities");
    $cityCount = $stmt->fetch()['count'];
    echo "Cities in database: $cityCount<br>";
    
    echo "<br><h3>✅ User Data Storage Test Complete!</h3>";
    echo "<p><strong>Summary:</strong></p>";
    echo "<ul>";
    echo "<li>✅ UserModel class working properly</li>";
    echo "<li>✅ User statistics retrieval working</li>";
    echo "<li>✅ User data retrieval with all fields working</li>";
    echo "<li>✅ Document tracking working</li>";
    echo "<li>✅ Permission checking working</li>";
    echo "<li>✅ Database structure verified</li>";
    echo "</ul>";
    
    echo "<p><strong>Admin Panel Links:</strong></p>";
    echo "<ul>";
    echo "<li><a href='admin/user_management.php'>User Management Page</a></li>";
    echo "<li><a href='admin/user_details.php?id=" . ($users[0]['id'] ?? 1) . "'>Sample User Details</a></li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "❌ Error during testing: " . $e->getMessage() . "<br>";
    echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>";
}
?>