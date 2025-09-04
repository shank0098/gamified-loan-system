<?php
/**
 * Fix Document Path Issues in Database
 */

session_start();
require_once 'config/database.php';

echo "<h2>Fixing Document Path Issues</h2>";

try {
    $db = getDB();
    
    // Get all documents from database
    $stmt = $db->query("SELECT id, file_name, file_path, document_type FROM documents");
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>1. Analyzing Document Paths</h3>";
    
    $fixedCount = 0;
    $missingCount = 0;
    
    foreach ($documents as $doc) {
        $dbPath = $doc['file_path'];
        $filename = $doc['file_name'];
        $documentId = $doc['id'];
        
        // Check if the file exists at the database path
        $correctPath = 'uploads/documents/' . $filename;
        
        echo "Document ID: $documentId<br>";
        echo "• Database path: $dbPath<br>";
        echo "• Correct path: $correctPath<br>";
        echo "• File exists at database path: " . (file_exists($dbPath) ? 'Yes' : 'No') . "<br>";
        echo "• File exists at correct path: " . (file_exists($correctPath) ? 'Yes' : 'No') . "<br>";
        
        if ($dbPath !== $correctPath && file_exists($correctPath)) {
            // Update the path in database
            $updateStmt = $db->prepare("UPDATE documents SET file_path = ? WHERE id = ?");
            $updateStmt->execute([$correctPath, $documentId]);
            echo "✅ Fixed path for document $documentId<br>";
            $fixedCount++;
        } elseif (!file_exists($correctPath) && !file_exists($dbPath)) {
            echo "❌ File missing for document $documentId<br>";
            $missingCount++;
        } else {
            echo "✅ Path is correct for document $documentId<br>";
        }
        echo "<br>";
    }
    
    echo "<h3>2. Summary</h3>";
    echo "• Fixed paths: $fixedCount<br>";
    echo "• Missing files: $missingCount<br>";
    echo "• Total documents: " . count($documents) . "<br>";
    
    // Check upload directory permissions
    echo "<h3>3. Upload Directory Check</h3>";
    $uploadDir = 'uploads/documents/';
    if (is_dir($uploadDir)) {
        echo "✅ Upload directory exists<br>";
        echo "• Directory permissions: " . substr(sprintf('%o', fileperms($uploadDir)), -4) . "<br>";
        echo "• Directory is writable: " . (is_writable($uploadDir) ? 'Yes' : 'No') . "<br>";
    } else {
        echo "❌ Upload directory does not exist<br>";
    }
    
    // Test document retrieval for a specific user
    echo "<h3>4. Testing Document Retrieval</h3>";
    $stmt = $db->query("SELECT id, full_name FROM users WHERE registration_completed = 1 LIMIT 1");
    $testUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($testUser) {
        echo "Testing with user: {$testUser['full_name']} (ID: {$testUser['id']})<br>";
        
        $stmt = $db->prepare("SELECT * FROM documents WHERE user_id = ?");
        $stmt->execute([$testUser['id']]);
        $userDocs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "Found " . count($userDocs) . " documents for this user:<br>";
        foreach ($userDocs as $doc) {
            echo "• {$doc['document_type']}: {$doc['file_name']} - ";
            echo (file_exists($doc['file_path']) ? 'File exists' : 'File missing') . "<br>";
        }
    }
    
    echo "<br><h3>✅ Document path analysis completed!</h3>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}