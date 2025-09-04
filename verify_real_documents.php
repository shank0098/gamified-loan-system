<?php
/**
 * Verify Real Working Documents
 */

session_start();
require_once 'config/database.php';

echo "<h2>Verifying Real Working Documents</h2>";

try {
    $db = getDB();
    
    // List all actual files in uploads/documents/
    $uploadDir = 'uploads/documents/';
    $actualFiles = [];
    if (is_dir($uploadDir)) {
        $files = scandir($uploadDir);
        foreach ($files as $file) {
            if ($file !== '.' && $file !== '..' && $file !== '.gitkeep' && is_file($uploadDir . $file)) {
                $actualFiles[] = $file;
            }
        }
    }
    
    echo "<h3>1. Actual Files in Upload Directory</h3>";
    echo "Found " . count($actualFiles) . " actual files:<br>";
    foreach ($actualFiles as $file) {
        echo "• $file<br>";
    }
    
    // Check which actual files are in the database
    echo "<h3>2. Database vs Actual Files</h3>";
    $stmt = $db->query("SELECT d.*, u.full_name, u.email 
                       FROM documents d 
                       JOIN users u ON d.user_id = u.id");
    $dbDocuments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $matchedFiles = [];
    $unmatchedDbFiles = [];
    
    foreach ($dbDocuments as $doc) {
        if (in_array($doc['file_name'], $actualFiles)) {
            $matchedFiles[] = $doc;
        } else {
            $unmatchedDbFiles[] = $doc;
        }
    }
    
    echo "<strong>Matched files (exist in both DB and filesystem):</strong><br>";
    foreach ($matchedFiles as $doc) {
        echo "• {$doc['file_name']} - User: {$doc['full_name']} (ID: {$doc['user_id']})<br>";
    }
    
    echo "<br><strong>Unmatched DB files (missing from filesystem):</strong><br>";
    foreach ($unmatchedDbFiles as $doc) {
        echo "• {$doc['file_name']} - User: {$doc['full_name']} (ID: {$doc['user_id']})<br>";
    }
    
    // Check users with actual documents
    echo "<h3>3. Users with Actual Documents</h3>";
    $stmt = $db->query("SELECT DISTINCT u.id, u.full_name, u.email, u.registration_completed
                       FROM users u 
                       JOIN documents d ON u.id = d.user_id
                       WHERE d.file_name IN ('" . implode("','", array_map(function($f) use ($db) {
                           return $db->quote($f);
                       }, $actualFiles)) . "')");
    $usersWithDocs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($usersWithDocs)) {
        echo "Users with actual documents:<br>";
        foreach ($usersWithDocs as $user) {
            echo "• {$user['full_name']} ({$user['email']}) - ID: {$user['id']} - ";
            echo "Registration: " . ($user['registration_completed'] ? 'Completed' : 'Incomplete') . "<br>";
            
            // Show their documents
            $stmt = $db->prepare("SELECT d.* FROM documents d 
                               WHERE d.user_id = ? AND d.file_name IN ('" . implode("','", array_map(function($f) use ($db) {
                                   return $db->quote($f);
                               }, $actualFiles)) . "')");
            $stmt->execute([$user['id']]);
            $userDocs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($userDocs as $doc) {
                echo "  - {$doc['document_type']}: {$doc['file_name']} (Status: {$doc['verification_status']})<br>";
            }
        }
    }
    
    // Test admin panel access for these users
    echo "<h3>4. Admin Panel Access URLs</h3>";
    foreach ($usersWithDocs as $user) {
        echo "<a href='http://localhost:8001/admin/user_details.php?id={$user['id']}' target='_blank'>";
        echo "View {$user['full_name']} in Admin Panel</a><br>";
    }
    
    echo "<br><h3>✅ Real document verification completed!</h3>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}