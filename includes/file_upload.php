<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/settings.php';

/**
 * File upload and document management functions
 */

/**
 * Upload document file
 */
function uploadDocument($userId, $loanId, $documentType, $file) {
    // Validate file
    $validation = validateFile($file);
    if (!$validation['valid']) {
        return ['success' => false, 'message' => $validation['message']];
    }
    
    // Create user directory if it doesn't exist
    $userDir = UPLOAD_PATH . $userId . '/';
    if (!is_dir($userDir)) {
        if (!mkdir($userDir, 0755, true)) {
            return ['success' => false, 'message' => 'Failed to create upload directory'];
        }
    }
    
    // Generate unique filename
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fileName = $documentType . '_' . time() . '_' . uniqid() . '.' . $extension;
    $filePath = $userDir . $fileName;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        return ['success' => false, 'message' => 'Failed to upload file'];
    }
    
    // Save to database
    $db = getDB();
    try {
        $stmt = $db->prepare("
            INSERT INTO documents (user_id, loan_id, document_type, file_name, file_path, file_size, mime_type) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $userId,
            $loanId,
            $documentType,
            $file['name'],
            $filePath,
            $file['size'],
            $file['type']
        ]);
        
        return [
            'success' => true, 
            'message' => 'Document uploaded successfully',
            'document_id' => $db->lastInsertId()
        ];
        
    } catch (PDOException $e) {
        // Delete uploaded file if database insert fails
        unlink($filePath);
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

/**
 * Validate uploaded file
 */
function validateFile($file) {
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['valid' => false, 'message' => 'File upload error: ' . getUploadErrorMessage($file['error'])];
    }
    
    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['valid' => false, 'message' => 'File size exceeds maximum limit of ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB'];
    }
    
    // Check file extension
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ALLOWED_FILE_TYPES)) {
        return ['valid' => false, 'message' => 'Invalid file type. Allowed types: ' . implode(', ', ALLOWED_FILE_TYPES)];
    }
    
    // Check MIME type
    $allowedMimeTypes = [
        'application/pdf',
        'image/jpeg',
        'image/jpg',
        'image/png'
    ];
    
    if (!in_array($file['type'], $allowedMimeTypes)) {
        return ['valid' => false, 'message' => 'Invalid file format'];
    }
    
    return ['valid' => true, 'message' => 'File is valid'];
}

/**
 * Get upload error message
 */
function getUploadErrorMessage($errorCode) {
    switch ($errorCode) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'File is too large';
        case UPLOAD_ERR_PARTIAL:
            return 'File was only partially uploaded';
        case UPLOAD_ERR_NO_FILE:
            return 'No file was uploaded';
        case UPLOAD_ERR_NO_TMP_DIR:
            return 'Missing temporary folder';
        case UPLOAD_ERR_CANT_WRITE:
            return 'Failed to write file to disk';
        case UPLOAD_ERR_EXTENSION:
            return 'File upload stopped by extension';
        default:
            return 'Unknown upload error';
    }
}

/**
 * Get user documents
 */
function getUserDocuments($userId, $loanId = null) {
    $db = getDB();
    
    $sql = "SELECT * FROM documents WHERE user_id = ?";
    $params = [$userId];
    
    if ($loanId) {
        $sql .= " AND loan_id = ?";
        $params[] = $loanId;
    }
    
    $sql .= " ORDER BY uploaded_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Get document by ID (for admin viewing)
 */
function getDocument($documentId) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT d.*, u.full_name as user_name 
        FROM documents d 
        JOIN users u ON d.user_id = u.id 
        WHERE d.id = ?
    ");
    $stmt->execute([$documentId]);
    return $stmt->fetch();
}

/**
 * Verify document (admin function)
 */
function verifyDocument($documentId, $adminId, $status, $notes = '') {
    $db = getDB();
    
    try {
        $db->beginTransaction();
        
        // Update document verification status
        $stmt = $db->prepare("
            UPDATE documents 
            SET verification_status = ?, verified_by = ?, verified_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$status, $adminId, $documentId]);
        
        // Log admin action
        $stmt = $db->prepare("
            INSERT INTO admin_actions (admin_id, action_type, target_id, target_type, action_details) 
            VALUES (?, 'document_verification', ?, 'document', ?)
        ");
        $stmt->execute([$adminId, $documentId, json_encode(['status' => $status, 'notes' => $notes])]);
        
        $db->commit();
        return ['success' => true, 'message' => 'Document verification updated'];
        
    } catch (PDOException $e) {
        $db->rollback();
        return ['success' => false, 'message' => 'Verification failed: ' . $e->getMessage()];
    }
}

/**
 * Check if all required documents are uploaded for a loan
 */
function hasAllRequiredDocuments($userId, $loanId) {
    $requiredDocs = ['aadhaar', 'pan', 'salary_slip', 'selfie_with_aadhaar'];
    $uploadedDocs = getUserDocuments($userId, $loanId);
    
    $uploadedTypes = array_column($uploadedDocs, 'document_type');
    
    foreach ($requiredDocs as $docType) {
        if (!in_array($docType, $uploadedTypes)) {
            return false;
        }
    }
    
    return true;
}
?>