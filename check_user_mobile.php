<?php
require_once 'config/database.php';

echo "Checking user with mobile: 9999999999\n\n";

try {
    $db = getDB();
    
    // Find user by mobile number
    $stmt = $db->prepare("SELECT * FROM users WHERE mobile = ?");
    $stmt->execute(['9999999999']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "✅ User Found\n";
        echo "User ID: " . $user['id'] . "\n";
        echo "Name: " . $user['full_name'] . "\n";
        echo "Email: " . $user['email'] . "\n";
        echo "Registration: " . ($user['registration_completed'] ? 'Completed' : 'Incomplete') . "\n\n";
        
        // Check documents
        $stmt = $db->prepare("SELECT * FROM documents WHERE user_id = ? ORDER BY document_type");
        $stmt->execute([$user['id']]);
        $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "Documents: " . count($documents) . "\n";
        
        if ($documents) {
            foreach ($documents as $doc) {
                $filePath = 'uploads/documents/' . $doc['file_name'];
                $fileExists = file_exists($filePath);
                echo "- " . $doc['document_type'] . ": " . $doc['file_name'] . " (" . $doc['verification_status'] . ") - " . ($fileExists ? "File exists" : "File missing") . "\n";
            }
            echo "\nAdmin panel: http://localhost:8001/admin/user_details.php?id=" . $user['id'] . "\n";
        } else {
            echo "❌ No documents found for this user.\n";
        }
        
    } else {
        echo "❌ User not found with mobile 9999999999\n\n";
        
        // List all users with mobile numbers
        echo "Available users:\n";
        $stmt = $db->query("SELECT id, full_name, email, mobile FROM users ORDER BY id");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($users as $u) {
            echo "ID: {$u['id']} - {$u['full_name']} - {$u['mobile']}\n";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}