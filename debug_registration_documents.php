<?php
/**
 * Debug why documents weren't saved during registration for mobile 9999999999
 */

session_start();
require_once 'config/database.php';

echo "<h2>🔍 Debugging Document Upload Issue</h2>";
echo "Investigating why documents uploaded during signup for mobile 9999999999 weren't saved<br><br>";

try {
    $db = getDB();
    
    // Get the user details
    $stmt = $db->prepare("SELECT * FROM users WHERE phone = ? OR mobile_number = ?");
    $stmt->execute(['9999999999', '9999999999']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "<h3>📱 User Details</h3>";
        echo "<strong>User ID:</strong> {$user['id']}<br>";
        echo "<strong>Name:</strong> {$user['full_name']}<br>";
        echo "<strong>Email:</strong> {$user['email']}<br>";
        echo "<strong>Phone:</strong> {$user['phone']}<br>";
        echo "<strong>Mobile:</strong> {$user['mobile_number']}<br>";
        echo "<strong>Registration:</strong> " . ($user['registration_completed'] ? 'Completed' : 'Incomplete') . "<br>";
        echo "<strong>Created:</strong> {$user['created_at']}<br><br>";
        
        // Check for any registration session data
        echo "<h3>📝 Registration Session Data</h3>";
        $stmt = $db->prepare("SELECT * FROM registration_sessions WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$user['id']]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($session) {
            echo "<strong>Session Found:</strong><br>";
            echo "<strong>Status:</strong> {$session['status']}<br>";
            echo "<strong>Current Step:</strong> {$session['current_step']}<br>";
            echo "<strong>Created:</strong> {$session['created_at']}<br>";
            echo "<strong>Updated:</strong> {$session['updated_at']}<br>";
            
            // Decode session data
            $sessionData = json_decode($session['session_data'], true);
            if ($sessionData) {
                echo "<strong>Session Data:</strong><br>";
                echo "<pre>" . htmlspecialchars(json_encode($sessionData, JSON_PRETTY_PRINT)) . "</pre>";
                
                // Check for document data in session
                if (isset($sessionData['documents'])) {
                    echo "<strong>📁 Documents in Session:</strong><br>";
                    foreach ($sessionData['documents'] as $type => $file) {
                        echo "- $type: $file<br>";
                    }
                } else {
                    echo "<strong>❌ No documents found in session data</strong><br>";
                }
            }
        } else {
            echo "<strong>❌ No registration session data found</strong><br>";
        }
        
        // Check actual documents
        echo "<h3>📄 Actual Documents</h3>";
        $stmt = $db->prepare("SELECT * FROM documents WHERE user_id = ? ORDER BY document_type");
        $stmt->execute([$user['id']]);
        $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<strong>Documents in Database:</strong> " . count($documents) . "<br>";
        if ($documents) {
            foreach ($documents as $doc) {
                echo "- {$doc['document_type']}: {$doc['file_name']} ({$doc['verification_status']})<br>";
            }
        }
        
        // Check upload directory for any files matching this user
        echo "<h3>📁 Upload Directory Check</h3>";
        $uploadDir = 'uploads/documents/';
        $userFiles = [];
        if (is_dir($uploadDir)) {
            $files = scandir($uploadDir);
            foreach ($files as $file) {
                if ($file !== '.' && $file !== '..' && $file !== '.gitkeep') {
                    // Check if file might belong to this user (based on timestamp or pattern)
                    $fileTime = filemtime($uploadDir . $file);
                    $fileDate = date('Y-m-d H:i:s', $fileTime);
                    
                    // Check if file was uploaded around user creation time
                    $userTime = strtotime($user['created_at']);
                    $fileTime = strtotime($fileDate);
                    $timeDiff = abs($fileTime - $userTime);
                    
                    if ($timeDiff < 3600) { // Within 1 hour of registration
                        $userFiles[] = ['file' => $file, 'date' => $fileDate, 'diff' => $timeDiff];
                    }
                }
            }
        }
        
        echo "<strong>Possible user files (uploaded near registration time):</strong><br>";
        foreach ($userFiles as $uf) {
            echo "- {$uf['file']} (uploaded: {$uf['date']}, diff: {$uf['diff']}s)<br>";
        }
        
        // Check for any error logs
        echo "<h3>⚠️ Error Analysis</h3>";
        
        // Check if registration was completed but documents missing
        if ($user['registration_completed']) {
            echo "<strong>Registration Status:</strong> Completed<br>";
            if (empty($documents)) {
                echo "<strong>🚨 Issue:</strong> Registration completed but no documents saved<br>";
                echo "<strong>Possible causes:</strong><br>";
                echo "1. Document upload step was skipped<br>";
                echo "2. File upload failed silently<br>";
                echo "3. Document validation failed<br>";
                echo "4. Database insert failed<br>";
            }
        }
        
        echo "<br><strong>Admin Panel Link:</strong> <a href='http://localhost:8001/admin/user_details.php?id={$user['id']}' target='_blank'>View User in Admin Panel</a>";
        
    } else {
        echo "<h3>❌ User Not Found</h3>";
        echo "No user found with mobile number 9999999999";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}