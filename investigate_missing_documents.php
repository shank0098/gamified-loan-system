<?php
/**
 * Comprehensive investigation of missing documents for mobile 9999999999
 */

session_start();
require_once 'config/database.php';

echo "<h2>🔍 Comprehensive Document Investigation</h2>";
echo "User: ram singh (9999999999)<br><br>";

try {
    $db = getDB();
    
    // Get user details
    $stmt = $db->prepare("SELECT * FROM users WHERE phone = ? OR mobile_number = ?");
    $stmt->execute(['9999999999', '9999999999']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "<h3>📱 User Information</h3>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        foreach ($user as $key => $value) {
            echo "<tr><td><strong>$key</strong></td><td>$value</td></tr>";
        }
        echo "</table><br>";
        
        // Check all tables related to registration
        echo "<h3>📊 Database Analysis</h3>";
        
        // 1. Check documents table
        $stmt = $db->prepare("SELECT * FROM documents WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<strong>Documents in database:</strong> " . count($documents) . "<br>";
        if ($documents) {
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>ID</th><th>Type</th><th>File Name</th><th>Status</th><th>Uploaded</th></tr>";
            foreach ($documents as $doc) {
                echo "<tr>";
                echo "<td>{$doc['id']}</td>";
                echo "<td>{$doc['document_type']}</td>";
                echo "<td>{$doc['file_name']}</td>";
                echo "<td>{$doc['verification_status']}</td>";
                echo "<td>{$doc['uploaded_at']}</td>";
                echo "</tr>";
            }
            echo "</table><br>";
        }
        
        // 2. Check registration_sessions table structure
        echo "<strong>Registration Sessions Table:</strong><br>";
        try {
            $stmt = $db->query("DESCRIBE registration_sessions");
            $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo "Columns: ";
            foreach ($columns as $col) {
                echo $col['Field'] . " ";
            }
            echo "<br>";
            
            // Try to find session data by email or other identifier
            $stmt = $db->prepare("SELECT * FROM registration_sessions WHERE email = ? OR session_data LIKE ? ORDER BY created_at DESC");
            $emailLike = '%' . $user['email'] . '%';
            $stmt->execute([$user['email'], $emailLike]);
            $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "Registration sessions: " . count($sessions) . "<br>";
            
            if ($sessions) {
                foreach ($sessions as $index => $session) {
                    echo "<h4>Session " . ($index + 1) . "</h4>";
                    echo "<strong>Status:</strong> {$session['status']}<br>";
                    echo "<strong>Current Step:</strong> {$session['current_step']}<br>";
                    echo "<strong>Created:</strong> {$session['created_at']}<br>";
                    echo "<strong>Updated:</strong> {$session['updated_at']}<br>";
                    
                    // Decode session data
                    $sessionData = json_decode($session['session_data'], true);
                    if ($sessionData) {
                        echo "<strong>Session Data:</strong><br>";
                        echo "<pre>" . htmlspecialchars(json_encode($sessionData, JSON_PRETTY_PRINT)) . "</pre>";
                        
                        // Look for document data
                        if (isset($sessionData['documents'])) {
                            echo "<strong>📁 Documents Found in Session:</strong><br>";
                            foreach ($sessionData['documents'] as $type => $file) {
                                echo "- $type: $file<br>";
                            }
                        }
                        
                        // Look for file uploads
                        if (isset($sessionData['aadhaar_file'])) {
                            echo "<strong>Aadhaar File:</strong> {$sessionData['aadhaar_file']}<br>";
                        }
                        if (isset($sessionData['pan_file'])) {
                            echo "<strong>PAN File:</strong> {$sessionData['pan_file']}<br>";
                        }
                        if (isset($sessionData['salary_slip_file'])) {
                            echo "<strong>Salary Slip:</strong> {$sessionData['salary_slip_file']}<br>";
                        }
                        if (isset($sessionData['selfie_file'])) {
                            echo "<strong>Selfie:</strong> {$sessionData['selfie_file']}<br>";
                        }
                    }
                }
            }
        } catch (Exception $e) {
            echo "Error accessing registration_sessions: " . $e->getMessage() . "<br>";
        }
        
        // 3. Check upload directory for files around registration time
        echo "<h3>📁 Upload Directory Analysis</h3>";
        $uploadDir = 'uploads/documents/';
        $userCreationTime = strtotime($user['created_at']);
        
        if (is_dir($uploadDir)) {
            $files = scandir($uploadDir);
            $potentialFiles = [];
            
            foreach ($files as $file) {
                if ($file !== '.' && $file !== '..' && $file !== '.gitkeep') {
                    $filePath = $uploadDir . $file;
                    if (is_file($filePath)) {
                        $fileTime = filemtime($filePath);
                        $timeDiff = abs($fileTime - $userCreationTime);
                        
                        // Check files within 2 hours of registration
                        if ($timeDiff < 7200) {
                            $potentialFiles[] = [
                                'file' => $file,
                                'size' => filesize($filePath),
                                'upload_time' => date('Y-m-d H:i:s', $fileTime),
                                'time_diff' => $timeDiff,
                                'exists_in_db' => false
                            ];
                        }
                    }
                }
            }
            
            // Check if these files exist in documents table
            foreach ($potentialFiles as &$pFile) {
                $stmt = $db->prepare("SELECT COUNT(*) FROM documents WHERE file_name = ?");
                $stmt->execute([$pFile['file']]);
                $pFile['exists_in_db'] = $stmt->fetchColumn() > 0;
            }
            
            echo "<strong>Files uploaded around registration time:</strong><br>";
            if ($potentialFiles) {
                echo "<table border='1' style='border-collapse: collapse;'>";
                echo "<tr><th>File</th><th>Size</th><th>Upload Time</th><th>In Database</th></tr>";
                foreach ($potentialFiles as $pf) {
                    echo "<tr>";
                    echo "<td>{$pf['file']}</td>";
                    echo "<td>" . number_format($pf['size']) . " bytes</td>";
                    echo "<td>{$pf['upload_time']}</td>";
                    echo "<td>" . ($pf['exists_in_db'] ? "✅ Yes" : "❌ No") . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
            } else {
                echo "No files found around registration time<br>";
            }
        }
        
        // 4. Check for any error logs or failed uploads
        echo "<h3>⚠️ Error Investigation</h3>";
        echo "<strong>Possible issues:</strong><br>";
        
        if ($user['registration_completed'] && empty($documents)) {
            echo "1. <strong>Registration completed but documents missing</strong><br>";
            echo "2. Document upload step may have been skipped<br>";
            echo "3. File upload validation failed<br>";
            echo "4. Database transaction failed<br>";
            echo "5. Session data lost during registration<br>";
        }
        
        echo "<br><strong>Recommendations:</strong><br>";
        echo "- Re-register the user with documents<br>";
        echo "- Check browser console for upload errors<br>";
        echo "- Verify file upload permissions<br>";
        echo "- Test document upload step-by-step<br>";
        
        echo "<br><strong>Admin Panel:</strong> <a href='http://localhost:8001/admin/user_details.php?id={$user['id']}' target='_blank'>View User Details</a>";
        
    } else {
        echo "<h3>❌ User Not Found</h3>";
        echo "No user found with mobile number 9999999999";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}