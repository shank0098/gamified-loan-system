<?php
/**
 * Test Admin Document Display
 */

session_start();
require_once 'config/database.php';
require_once 'includes/UserModel.php';

echo "<h2>Testing Admin Document Display</h2>";

try {
    $userModel = new UserModel();
    
    // Get a user who has documents
    $db = getDB();
    $stmt = $db->query("SELECT u.id, u.full_name, u.email, COUNT(d.id) as doc_count 
                       FROM users u 
                       JOIN documents d ON u.id = d.user_id 
                       GROUP BY u.id 
                       HAVING doc_count > 0 
                       LIMIT 1");
    $testUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($testUser) {
        echo "<h3>Testing with User: {$testUser['full_name']} (ID: {$testUser['id']})</h3>";
        
        // Get user documents
        $documents = $userModel->getUserDocuments($testUser['id']);
        echo "Found " . count($documents) . " documents:<br><br>";
        
        foreach ($documents as $doc) {
            echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 10px 0;'>";
            echo "<strong>Document ID: {$doc['id']}</strong><br>";
            echo "• Type: {$doc['document_type']}<br>";
            echo "• File: {$doc['file_name']}<br>";
            echo "• Path: {$doc['file_path']}<br>";
            echo "• Status: {$doc['verification_status']}<br>";
            echo "• File exists: " . (file_exists($doc['file_path']) ? 'Yes' : 'No') . "<br>";
            
            // Test admin panel view
            $adminPath = '../' . $doc['file_path'];
            echo "• Admin panel path: $adminPath<br>";
            echo "• Admin path exists: " . (file_exists($adminPath) ? 'Yes' : 'No') . "<br>";
            
            // Test direct access
            $webPath = '/' . $doc['file_path'];
            echo "• Web path: $webPath<br>";
            echo "</div>";
        }
        
        // Test admin URL
        echo "<h3>Admin Panel URL</h3>";
        echo "Admin URL: <a href='http://localhost:8001/admin/user_details.php?id={$testUser['id']}' target='_blank'>http://localhost:8001/admin/user_details.php?id={$testUser['id']}</a><br>";
        
    } else {
        echo "No users with documents found.<br>";
        
        // Show all users with registration completed
        $stmt = $db->query("SELECT id, full_name, email, registration_completed FROM users WHERE registration_completed = 1");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "Users with completed registration:<br>";
        foreach ($users as $user) {
            echo "• {$user['full_name']} (ID: {$user['id']}) - <a href='http://localhost:8001/admin/user_details.php?id={$user['id']}' target='_blank'>View in Admin</a><br>";
        }
    }
    
    echo "<br><h3>✅ Document display test completed!</h3>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}