<?php
/**
 * Check Documents Storage and Admin Visibility
 */

session_start();
require_once 'config/database.php';

echo "<h2>Documents Storage Check</h2>";

try {
    $db = getDB();
    
    // Check if documents table exists
    echo "<h3>1. Database Structure Check</h3>";
    $stmt = $db->query("DESCRIBE documents");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Documents table structure:<br>";
    foreach ($columns as $column) {
        echo "• {$column['Field']} ({$column['Type']})<br>";
    }
    
    // Check total documents count
    echo "<h3>2. Document Counts</h3>";
    $stmt = $db->query("SELECT COUNT(*) as total FROM documents");
    $totalDocs = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Total documents in database: " . $totalDocs['total'] . "<br>";
    
    // Check documents by type
    $stmt = $db->query("SELECT document_type, COUNT(*) as count FROM documents GROUP BY document_type");
    $docTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Documents by type:<br>";
    foreach ($docTypes as $type) {
        echo "• {$type['document_type']}: {$type['count']}<br>";
    }
    
    // Check upload directory
    echo "<h3>3. Upload Directory Check</h3>";
    $uploadDir = 'uploads/documents/';
    if (is_dir($uploadDir)) {
        echo "✅ Upload directory exists: $uploadDir<br>";
        $files = scandir($uploadDir);
        $fileCount = count(array_filter($files, function($file) use ($uploadDir) {
            return is_file($uploadDir . $file);
        }));
        echo "Files in upload directory: $fileCount<br>";
        
        if ($fileCount > 0) {
            echo "Sample files:<br>";
            foreach (array_slice($files, 0, 5) as $file) {
                if (is_file($uploadDir . $file)) {
                    echo "• $file<br>";
                }
            }
        }
    } else {
        echo "❌ Upload directory does not exist: $uploadDir<br>";
    }
    
    // Check specific documents with user info
    echo "<h3>4. Recent Documents with User Info</h3>";
    $stmt = $db->query("SELECT 
        d.*, 
        u.full_name, 
        u.email,
        u.registration_completed
    FROM documents d 
    JOIN users u ON d.user_id = u.id 
    ORDER BY d.uploaded_at DESC 
    LIMIT 5");
    $recentDocs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($recentDocs)) {
        foreach ($recentDocs as $doc) {
            echo "<strong>Document ID: {$doc['id']}</strong><br>";
            echo "• User: {$doc['full_name']} ({$doc['email']})<br>";
            echo "• Type: {$doc['document_type']}<br>";
            echo "• File: {$doc['file_name']}<br>";
            echo "• Path: {$doc['file_path']}<br>";
            echo "• Size: " . number_format($doc['file_size']/1024, 2) . " KB<br>";
            echo "• Status: {$doc['verification_status']}<br>";
            echo "• Registration: " . ($doc['registration_completed'] ? 'Completed' : 'Incomplete') . "<br>";
            echo "• File exists: " . (file_exists($doc['file_path']) ? 'Yes' : 'No') . "<br><br>";
        }
    } else {
        echo "No documents found in database.<br>";
    }
    
    // Check users with missing documents
    echo "<h3>5. Users with Missing Documents</h3>";
    $stmt = $db->query("SELECT 
        u.id,
        u.full_name,
        u.email,
        u.registration_completed,
        COUNT(d.id) as doc_count
    FROM users u
    LEFT JOIN documents d ON u.id = d.user_id
    GROUP BY u.id
    HAVING doc_count = 0 AND u.registration_completed = 1
    LIMIT 5");
    $missingDocs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($missingDocs)) {
        echo "Users with registration completed but no documents:<br>";
        foreach ($missingDocs as $user) {
            echo "• {$user['full_name']} ({$user['email']}) - ID: {$user['id']}<br>";
        }
    } else {
        echo "All users with completed registration have documents.<br>";
    }
    
    echo "<br><h3>✅ Document check completed!</h3>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}