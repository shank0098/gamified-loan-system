<?php
require_once 'config/database.php';

echo "Checking user registration with mobile number 9999999999\n\n";

try {
    $db = getDB();
    
    // Check table structure first
    echo "Users table structure:\n";
    $stmt = $db->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columns as $col) {
        echo "- {$col['Field']} ({$col['Type']})\n";
    }
    
    echo "\n";
    
    // Try to find mobile number in various possible columns
    $possibleColumns = ['mobile', 'phone', 'mobile_number', 'phone_number', 'contact'];
    
    foreach ($possibleColumns as $column) {
        try {
            $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE $column = ?");
            $stmt->execute(['9999999999']);
            $count = $stmt->fetchColumn();
            
            if ($count > 0) {
                echo "Found mobile number 9999999999 in column '$column'\n";
                
                $stmt = $db->prepare("SELECT id, full_name, email, $column FROM users WHERE $column = ?");
                $stmt->execute(['9999999999']);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo "User Details:\n";
                echo "- ID: {$user['id']}\n";
                echo "- Name: {$user['full_name']}\n";
                echo "- Email: {$user['email']}\n";
                echo "- Mobile: {$user[$column]}\n";
                
                // Check documents
                $stmt = $db->prepare("SELECT * FROM documents WHERE user_id = ? ORDER BY document_type");
                $stmt->execute([$user['id']]);
                $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo "\nDocuments: " . count($documents) . "\n";
                
                if ($documents) {
                    foreach ($documents as $doc) {
                        $filePath = 'uploads/documents/' . $doc['file_name'];
                        $fileExists = file_exists($filePath);
                        echo "- {$doc['document_type']}: {$doc['file_name']} ({$doc['verification_status']}) - " . ($fileExists ? "File exists" : "File missing") . "\n";
                    }
                    echo "\nAdmin panel: http://localhost:8001/admin/user_details.php?id={$user['id']}\n";
                } else {
                    echo "❌ No documents found for this user.\n";
                }
                
                exit();
            }
        } catch (Exception $e) {
            // Column doesn't exist, skip
        }
    }
    
    // If no exact match, search in all columns for the number
    echo "No exact match found for 9999999999. Searching all columns...\n\n";
    
    $stmt = $db->query("SELECT * FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "All users with mobile-like data:\n";
    foreach ($users as $user) {
        foreach ($user as $key => $value) {
            if (is_string($value) && strpos($value, '999') !== false) {
                echo "Found in {$key}: {$value}\n";
                echo "User: {$user['full_name']} (ID: {$user['id']})\n\n";
            }
        }
    }
    
    echo "Available users:\n";
    foreach ($users as $u) {
        echo "ID: {$u['id']} - {$u['full_name']} - {$u['email']}\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}