<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/UserModel.php';

// Debug: Log request details
error_log("Request Method: " . $_SERVER['REQUEST_METHOD']);
error_log("HTTP_X_REQUESTED_WITH: " . ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? 'NOT SET'));
error_log("POST ajax: " . ($_POST['ajax'] ?? 'NOT SET'));
error_log("HTTP_ACCEPT: " . ($_SERVER['HTTP_ACCEPT'] ?? 'NOT SET'));

// Require admin access
requireAdmin();

$userModel = new UserModel();
$message = '';
$error = '';

// Handle document verification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $adminId = $_SESSION['user_id'];
    
    switch ($action) {
        case 'verify_document':
            $documentId = intval($_POST['document_id']);
            $verificationStatus = $_POST['verification_status'];
            $notes = $_POST['notes'] ?? '';
            
            if ($userModel->verifyDocument($documentId, $adminId, $verificationStatus, $notes)) {
                $message = 'Document verification updated successfully';
            } else {
                $error = 'Failed to update document verification';
            }
            
            // If this is an AJAX request, return JSON response
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => empty($error),
                    'message' => $message ?: $error,
                    'messageType' => $message ? 'success' : 'error'
                ]);
                exit;
            }
            
            // Fallback AJAX detection for some servers
            if (isset($_POST['ajax']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => empty($error),
                    'message' => $message ?: $error,
                    'messageType' => $message ? 'success' : 'error'
                ]);
                exit;
            }
            break;
            
        case 'delete_document':
            $documentId = intval($_POST['document_id']);
            if ($userModel->deleteDocument($documentId)) {
                $message = 'Document deleted successfully';
            } else {
                $error = 'Failed to delete document';
            }
            break;
    }
}

// Handle AJAX refresh request
if (isset($_GET['ajax']) && $_GET['ajax'] === 'refresh' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    // Return only the table content and stats for AJAX refresh
    $db = getDB();
    
    // Get updated documents
    $stmt = $db->prepare("
        SELECT 
            d.*,
            u.full_name,
            u.email,
            u.phone,
            u.user_type
        FROM documents d
        JOIN users u ON d.user_id = u.id
        ORDER BY d.uploaded_at DESC
    ");
    $stmt->execute();
    $allDocuments = $stmt->fetchAll();
    
    // Get updated statistics
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_documents,
            SUM(CASE WHEN verification_status = 'pending' THEN 1 ELSE 0 END) as pending_documents,
            SUM(CASE WHEN verification_status = 'verified' THEN 1 ELSE 0 END) as verified_documents,
            SUM(CASE WHEN verification_status = 'rejected' THEN 1 ELSE 0 END) as rejected_documents
        FROM documents
    ");
    $stmt->execute();
    $docStats = $stmt->fetch();
    
    // Generate the table content HTML
    ob_start();
    ?>
    <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #28a745;">
        <strong>✅ Document Verification Enabled:</strong> Admins can view documents for verification purposes. This is necessary to properly verify user documents and maintain system integrity.
    </div>
    <h2>All User Documents</h2>
    
    <div class="document-filters">
        <label for="status-filter">Status:</label>
        <select id="status-filter" class="filter-select">
            <option value="">All Statuses</option>
            <option value="pending">Pending</option>
            <option value="verified">Verified</option>
            <option value="rejected">Rejected</option>
        </select>
        
        <label for="type-filter">Document Type:</label>
        <select id="type-filter" class="filter-select">
            <option value="">All Types</option>
            <option value="aadhaar">Aadhaar</option>
            <option value="pan">PAN</option>
            <option value="salary_slip">Salary Slip</option>
            <option value="selfie_with_aadhaar">Selfie with Aadhaar</option>
        </select>
        
        <label for="user-filter">User Type:</label>
        <select id="user-filter" class="filter-select">
            <option value="">All Users</option>
            <option value="help_taker">Help Taker</option>
            <option value="helper">Helper</option>
            <option value="admin">Admin</option>
        </select>
    </div>
    
    <table class="documents-table">
        <thead>
            <tr>
                <th>Preview</th>
                <th>User Info</th>
                <th>Document Type</th>
                <th>Status</th>
                <th>Uploaded</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($allDocuments as $doc): ?>
                <tr data-status="<?php echo $doc['verification_status']; ?>" 
                    data-type="<?php echo $doc['document_type']; ?>"
                    data-user-type="<?php echo $doc['user_type']; ?>">
                    <td>
                        <?php if (in_array(strtolower(pathinfo($doc['file_name'], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif'])): ?>
                            <img src="../<?php echo htmlspecialchars($doc['file_path']); ?>" 
                                 alt="<?php echo htmlspecialchars($doc['document_type']); ?>"
                                 class="document-preview"
                                 onclick="openImageModal('../<?php echo htmlspecialchars($doc['file_path']); ?>', '<?php echo htmlspecialchars($doc['document_type']); ?>')">
                        <?php else: ?>
                            <div style="width: 200px; height: 150px; background: #f8f9fa; display: flex; align-items: center; justify-content: center; border-radius: 5px;">
                                📄 <?php echo strtoupper(pathinfo($doc['file_name'], PATHINFO_EXTENSION)); ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?php echo htmlspecialchars($doc['full_name']); ?></strong><br>
                        <small><?php echo htmlspecialchars($doc['email']); ?></small><br>
                        <small><?php echo htmlspecialchars($doc['phone']); ?></small><br>
                        <span class="status-badge status-<?php echo $doc['user_type']; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $doc['user_type'])); ?>
                        </span>
                    </td>
                    <td>
                        <strong><?php echo ucfirst(str_replace('_', ' ', $doc['document_type'])); ?></strong><br>
                        <small><?php echo htmlspecialchars($doc['file_name']); ?></small><br>
                        <small><?php echo number_format($doc['file_size'] / 1024, 2); ?> KB</small>
                    </td>
                    <td>
                        <span class="status-badge status-<?php echo $doc['verification_status']; ?>">
                            <?php echo ucfirst($doc['verification_status']); ?>
                        </span>
                        <?php if ($doc['verified_by']): ?>
                            <br><small>By: <?php echo $doc['verified_by']; ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php echo date('M j, Y g:i A', strtotime($doc['uploaded_at'])); ?>
                    </td>
                    <td>
                        <div class="document-actions">
                            <?php if ($doc['verification_status'] === 'pending'): ?>
                                <button class="btn btn-primary" onclick="openVerificationModal(<?php echo $doc['id']; ?>, '<?php echo $doc['verification_status']; ?>')">
                                    Verify
                                </button>
                            <?php else: ?>
                                <span class="btn btn-secondary" style="cursor: default; opacity: 0.7;" title="Status already set to <?php echo ucfirst($doc['verification_status']); ?>">
                                    <?php echo ucfirst($doc['verification_status']); ?>
                                </span>
                            <?php endif; ?>
                            
                            <a href="../<?php echo htmlspecialchars($doc['file_path']); ?>" 
                               target="_blank" 
                               class="btn btn-success">
                                View
                            </a>
                            
                            <a href="user_details.php?id=<?php echo $doc['user_id']; ?>" 
                               class="btn btn-warning">
                                User Details
                            </a>
                            
                            <button class="btn btn-danger" onclick="deleteDocument(<?php echo $doc['id']; ?>)">
                                Delete
                            </button>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php
    $tableContent = ob_get_clean();
    
    header('Content-Type: application/json');
    echo json_encode([
        'tableContent' => $tableContent,
        'stats' => $docStats
    ]);
    exit;
}

// Get all documents with user information
$db = getDB();
$stmt = $db->prepare("
    SELECT 
        d.*,
        u.full_name,
        u.email,
        u.phone,
        u.user_type
    FROM documents d
    JOIN users u ON d.user_id = u.id
    ORDER BY d.uploaded_at DESC
");
$stmt->execute();
$allDocuments = $stmt->fetchAll();

// Get document statistics
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_documents,
        SUM(CASE WHEN verification_status = 'pending' THEN 1 ELSE 0 END) as pending_documents,
        SUM(CASE WHEN verification_status = 'verified' THEN 1 ELSE 0 END) as verified_documents,
        SUM(CASE WHEN verification_status = 'rejected' THEN 1 ELSE 0 END) as rejected_documents
    FROM documents
");
$stmt->execute();
$docStats = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Management - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .admin-header {
            background: rgba(255, 255, 255, 0.9);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .admin-nav {
            display: flex;
            gap: 20px;
        }
        
        .admin-nav a {
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .admin-nav a:hover {
            background: #764ba2;
            transform: translateY(-2px);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.9);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .documents-container {
            background: rgba(255, 255, 255, 0.9);
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .document-filters {
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .filter-select {
            padding: 8px 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .filter-select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .documents-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .documents-table th,
        .documents-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .documents-table th {
            background: #f8f9fa;
            font-weight: bold;
            color: #333;
        }
        
        .documents-table tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-verified {
            background: #d4edda;
            color: #155724;
        }
        
        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }
        
        .document-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-warning {
            background: #ffc107;
            color: #212529;
        }
        
        .btn:hover {
            opacity: 0.8;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 20px;
            border-radius: 10px;
            width: 80%;
            max-width: 600px;
        }
        
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: #000;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 8px;
            border: 2px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .form-group textarea {
            height: 100px;
            resize: vertical;
        }
        
        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .document-preview {
            max-width: 200px;
            max-height: 150px;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .document-preview:hover {
            transform: scale(1.05);
            transition: transform 0.2s;
        }
        

    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <a href="index.php" class="btn btn-secondary" style="text-decoration: none; padding: 8px 16px; background: #6c757d; color: white; border-radius: 5px;">
                        ← Back to Dashboard
                    </a>
                </div>
                <h1>📄 Document Management</h1>
            </div>
            <div class="admin-nav">
                <a href="index.php">🏠 Dashboard</a>
                <a href="user_management.php">👥 Users</a>
                <a href="loan_management.php">💰 Loans</a>
                <a href="documents.php">📄 Documents</a>
                <a href="spin_wheel_management.php">🎯 Spin Wheel</a>
                <a href="../logout.php">🚪 Logout</a>
            </div>
        </div>
        
        <?php if ($message): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $docStats['total_documents']; ?></div>
                <div class="stat-label">Total Documents</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $docStats['pending_documents']; ?></div>
                <div class="stat-label">Pending Review</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $docStats['verified_documents']; ?></div>
                <div class="stat-label">Verified</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $docStats['rejected_documents']; ?></div>
                <div class="stat-label">Rejected</div>
            </div>
        </div>
        
        <div class="documents-container">
            <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #28a745;">
                <strong>✅ Document Verification Enabled:</strong> Admins can view documents for verification purposes. This is necessary to properly verify user documents and maintain system integrity.
            </div>
            <h2>All User Documents</h2>
            
            <div class="document-filters">
                <label for="status-filter">Status:</label>
                <select id="status-filter" class="filter-select">
                    <option value="">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="verified">Verified</option>
                    <option value="rejected">Rejected</option>
                </select>
                
                <label for="type-filter">Document Type:</label>
                <select id="type-filter" class="filter-select">
                    <option value="">All Types</option>
                    <option value="aadhaar">Aadhaar</option>
                    <option value="pan">PAN</option>
                    <option value="salary_slip">Salary Slip</option>
                    <option value="selfie_with_aadhaar">Selfie with Aadhaar</option>
                </select>
                
                <label for="user-filter">User Type:</label>
                <select id="user-filter" class="filter-select">
                    <option value="">All Users</option>
                    <option value="help_taker">Help Taker</option>
                    <option value="helper">Helper</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            
            <table class="documents-table">
                <thead>
                    <tr>
                        <th>Preview</th>
                        <th>User Info</th>
                        <th>Document Type</th>
                        <th>Status</th>
                        <th>Uploaded</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allDocuments as $doc): ?>
                        <tr data-status="<?php echo $doc['verification_status']; ?>" 
                            data-type="<?php echo $doc['document_type']; ?>"
                            data-user-type="<?php echo $doc['user_type']; ?>">
                            <td>
                                <?php if (in_array(strtolower(pathinfo($doc['file_name'], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif'])): ?>
                                    <img src="../<?php echo htmlspecialchars($doc['file_path']); ?>" 
                                         alt="<?php echo htmlspecialchars($doc['document_type']); ?>"
                                         class="document-preview"
                                         onclick="openImageModal('../<?php echo htmlspecialchars($doc['file_path']); ?>', '<?php echo htmlspecialchars($doc['document_type']); ?>')">
                                <?php else: ?>
                                    <div style="width: 200px; height: 150px; background: #f8f9fa; display: flex; align-items: center; justify-content: center; border-radius: 5px;">
                                        📄 <?php echo strtoupper(pathinfo($doc['file_name'], PATHINFO_EXTENSION)); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($doc['full_name']); ?></strong><br>
                                <small><?php echo htmlspecialchars($doc['email']); ?></small><br>
                                <small><?php echo htmlspecialchars($doc['phone']); ?></small><br>
                                <span class="status-badge status-<?php echo $doc['user_type']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $doc['user_type'])); ?>
                                </span>
                            </td>
                            <td>
                                <strong><?php echo ucfirst(str_replace('_', ' ', $doc['document_type'])); ?></strong><br>
                                <small><?php echo htmlspecialchars($doc['file_name']); ?></small><br>
                                <small><?php echo number_format($doc['file_size'] / 1024, 2); ?> KB</small>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $doc['verification_status']; ?>">
                                    <?php echo ucfirst($doc['verification_status']); ?>
                                </span>
                                <?php if ($doc['verified_by']): ?>
                                    <br><small>By: <?php echo $doc['verified_by']; ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo date('M j, Y g:i A', strtotime($doc['uploaded_at'])); ?>
                            </td>
                            <td>
                                <div class="document-actions">
                                    <?php if ($doc['verification_status'] === 'pending'): ?>
                                        <button class="btn btn-primary" onclick="openVerificationModal(<?php echo $doc['id']; ?>, '<?php echo $doc['verification_status']; ?>')">
                                            Verify
                                        </button>
                                    <?php else: ?>
                                        <span class="btn btn-secondary" style="cursor: default; opacity: 0.7;" title="Status already set to <?php echo ucfirst($doc['verification_status']); ?>">
                                            <?php echo ucfirst($doc['verification_status']); ?>
                                        </span>
                                    <?php endif; ?>
                                    
                                    <a href="../<?php echo htmlspecialchars($doc['file_path']); ?>" 
                                       target="_blank" 
                                       class="btn btn-success">
                                        View
                                    </a>
                                    
                                    <a href="user_details.php?id=<?php echo $doc['user_id']; ?>" 
                                       class="btn btn-warning">
                                        User Details
                                    </a>
                                    
                                    <button class="btn btn-danger" onclick="deleteDocument(<?php echo $doc['id']; ?>)">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
         <!-- Image Preview Modal -->
     <div id="imageModal" class="modal">
         <div class="modal-content">
             <span class="close" onclick="closeImageModal()">&times;</span>
             <h2 id="imageModalTitle">Document Preview</h2>
             <div style="text-align: center;">
                 <img id="imageModalImg" src="" alt="Document Preview" style="max-width: 100%; max-height: 70vh;">
             </div>
         </div>
     </div>
     
     <!-- Verification Modal -->
     <div id="verificationModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeVerificationModal()">&times;</span>
            <h2>Document Verification</h2>
            <form id="verificationForm" onsubmit="submitVerification(event)">
                <input type="hidden" name="action" value="verify_document">
                <input type="hidden" name="document_id" id="modal_document_id">
                
                <div class="form-group">
                    <label for="verification_status">Verification Status:</label>
                    <select name="verification_status" id="verification_status" required>
                        <option value="pending">Pending</option>
                        <option value="verified">Verified</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="notes">Admin Notes:</label>
                    <textarea name="notes" id="notes" placeholder="Enter verification notes or reason for rejection..."></textarea>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Update Verification</button>
                    <button type="button" class="btn btn-warning" onclick="closeVerificationModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    

    
    <script>
        // Filter functionality
        document.getElementById('status-filter').addEventListener('change', filterDocuments);
        document.getElementById('type-filter').addEventListener('change', filterDocuments);
        document.getElementById('user-filter').addEventListener('change', filterDocuments);
        
        function filterDocuments() {
            const statusFilter = document.getElementById('status-filter').value;
            const typeFilter = document.getElementById('type-filter').value;
            const userFilter = document.getElementById('user-filter').value;
            
            const rows = document.querySelectorAll('.documents-table tbody tr');
            
            rows.forEach(row => {
                const status = row.getAttribute('data-status');
                const type = row.getAttribute('data-type');
                const userType = row.getAttribute('data-user-type');
                
                const statusMatch = !statusFilter || status === statusFilter;
                const typeMatch = !typeFilter || type === typeFilter;
                const userMatch = !userFilter || userType === userFilter;
                
                if (statusMatch && typeMatch && userMatch) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }
        
        // Image modal
        function openImageModal(imageSrc, documentType) {
            document.getElementById('imageModalImg').src = imageSrc;
            document.getElementById('imageModalTitle').textContent = documentType + ' Preview';
            document.getElementById('imageModal').style.display = 'block';
        }
        
        function closeImageModal() {
            document.getElementById('imageModal').style.display = 'none';
        }
        
        // Verification modal
        function openVerificationModal(documentId, currentStatus) {
            document.getElementById('modal_document_id').value = documentId;
            document.getElementById('verification_status').value = currentStatus;
            document.getElementById('verificationModal').style.display = 'block';
        }
        
        function closeVerificationModal() {
            document.getElementById('verificationModal').style.display = 'none';
        }
        
        // AJAX form submission for verification
        function submitVerification(event) {
            event.preventDefault();
            
            const form = event.target;
            const formData = new FormData(form);
            
            // Add ajax parameter to help with server-side detection
            formData.append('ajax', '1');
            
            // Show loading state
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            submitBtn.textContent = 'Updating...';
            submitBtn.disabled = true;
            
            fetch('', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                // Check if response is JSON
                const contentType = response.headers.get('content-type');
                if (contentType && contentType.includes('application/json')) {
                    return response.json();
                } else {
                    // If not JSON, throw an error
                    throw new Error('Server returned HTML instead of JSON. This usually means there was a PHP error.');
                }
            })
            .then(data => {
                // Show success/error message
                const messageClass = data.messageType === 'success' ? 'success' : 'error';
                showMessage(`<div class="message ${messageClass}">${data.message}</div>`);
                
                if (data.success) {
                    // Update the document status in the table without page reload
                    updateDocumentStatusInTable();
                    
                    // Close the modal
                    closeVerificationModal();
                    
                    // Reset form
                    form.reset();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                let errorMessage = 'An error occurred while updating the document status.';
                
                if (error.message.includes('HTML instead of JSON')) {
                    errorMessage = 'Server error: The page encountered an issue. Please check the browser console for details.';
                }
                
                showMessage(`<div class="message error">${errorMessage}</div>`);
            })
            .finally(() => {
                // Restore button state
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            });
        }
        
        // Function to show messages
        function showMessage(messageHtml) {
            // Remove existing messages
            const existingMessages = document.querySelectorAll('.message');
            existingMessages.forEach(msg => msg.remove());
            
            // Add new message at the top of the documents container
            const documentsContainer = document.querySelector('.documents-container');
            const messageDiv = document.createElement('div');
            messageDiv.innerHTML = messageHtml;
            documentsContainer.insertBefore(messageDiv.firstChild, documentsContainer.firstChild);
            
            // Auto-hide message after 5 seconds
            setTimeout(() => {
                const message = document.querySelector('.message');
                if (message) {
                    message.style.transition = 'opacity 0.5s';
                    message.style.opacity = '0';
                    setTimeout(() => message.remove(), 500);
                }
            }, 5000);
        }
        
        // Function to update document status in the table without page reload
        function updateDocumentStatusInTable() {
            // Refresh the page data by making an AJAX request
            fetch('?ajax=refresh', {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                // Update the documents table
                const newTable = data.tableContent;
                const currentContainer = document.querySelector('.documents-container');
                if (newTable && currentContainer) {
                    currentContainer.innerHTML = newTable;
                }
                
                // Update statistics
                if (data.stats) {
                    const statNumbers = document.querySelectorAll('.stat-number');
                    if (statNumbers.length >= 4) {
                        statNumbers[0].textContent = data.stats.total_documents;
                        statNumbers[1].textContent = data.stats.pending_documents;
                        statNumbers[2].textContent = data.stats.verified_documents;
                        statNumbers[3].textContent = data.stats.rejected_documents;
                    }
                }
                
                // Reattach event listeners for filters
                document.getElementById('status-filter').addEventListener('change', filterDocuments);
                document.getElementById('type-filter').addEventListener('change', filterDocuments);
                document.getElementById('user-filter').addEventListener('change', filterDocuments);
            })
            .catch(error => {
                console.error('Error refreshing data:', error);
            });
        }
        

        
        // Delete document
        function deleteDocument(documentId) {
            if (confirm('Are you sure you want to delete this document? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_document">
                    <input type="hidden" name="document_id" value="${documentId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>
