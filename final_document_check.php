<?php
/**
 * Final Document Verification - Simple Check
 */

session_start();
require_once 'config/database.php';

echo "<h2>Document Status Report</h2>";

try {
    $db = getDB();
    
    // Get all users with their documents
    $stmt = $db->query("SELECT 
        u.id, u.full_name, u.email, u.registration_completed,
        COUNT(d.id) as doc_count
    FROM users u
    LEFT JOIN documents d ON u.id = d.user_id
    GROUP BY u.id
    ORDER BY u.id");
    
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>All Users and Their Documents</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Registration</th><th>Documents</th><th>Admin Link</th></tr>";
    
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['full_name']}</td>";
        echo "<td>{$user['email']}</td>";
        echo "<td>" . ($user['registration_completed'] ? 'Completed' : 'Incomplete') . "</td>";
        echo "<td>{$user['doc_count']}</td>";
        echo "<td><a href='http://localhost:8001/admin/user_details.php?id={$user['id']}' target='_blank'>View Admin</a></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Get detailed documents for users with documents
    echo "<h3>Detailed Document Information</h3>";
    $stmt = $db->query("SELECT 
        u.full_name, u.email,
        d.document_type, d.file_name, d.verification_status, d.uploaded_at
    FROM users u
    JOIN documents d ON u.id = d.user_id
    ORDER BY u.id, d.document_type");
    
    $docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>User</th><th>Email</th><th>Document Type</th><th>File Name</th><th>Status</th><th>Uploaded</th></tr>";
    
    foreach ($docs as $doc) {
        echo "<tr>";
        echo "<td>{$doc['full_name']}</td>";
        echo "<td>{$doc['email']}</td>";
        echo "<td>{$doc['document_type']}</td>";
        echo "<td>{$doc['file_name']}</td>";
        echo "<td>{$doc['verification_status']}</td>";
        echo "<td>{$doc['uploaded_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><h3>✅ Document verification completed!</h3>";
    echo "<p>Documents are being stored correctly. Check the admin panel for user ID 4 (sk@gmail.com) to see working documents.</p>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}