<?php
/**
 * Document Uploader for Existing Users
 * Handles document uploads for users who have already registered
 */

require_once __DIR__ . '/../config/database.php';

class DocumentUploader {
    private $db;
    private $userId;
    
    public function __construct($userId) {
        $this->db = getDB();
        $this->userId = $userId;
    }
    
    /**
     * Check which documents are missing
     */
    public function getMissingDocuments() {
        $stmt = $this->db->prepare("
            SELECT document_type 
            FROM documents 
            WHERE user_id = ?
        ");
        $stmt->execute([$this->userId]);
        $existingDocs = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $requiredDocs = ['aadhaar', 'pan', 'salary_slip', 'selfie_with_aadhaar'];
        $missingDocs = array_diff($requiredDocs, $existingDocs);
        
        return $missingDocs;
    }
    
    /**
     * Get current step based on missing documents
     */
    public function getCurrentStep() {
        $missing = $this->getMissingDocuments();
        
        if (in_array('aadhaar', $missing)) {
            return 1; // Aadhaar step
        } elseif (in_array('pan', $missing) || in_array('salary_slip', $missing)) {
            return 2; // PAN & Salary step
        } elseif (in_array('selfie_with_aadhaar', $missing)) {
            return 3; // Selfie step
        } else {
            return 4; // All complete
        }
    }
    
    /**
     * Validate document upload
     */
    public function validateDocument($step, $files) {
        $errors = [];
        
        switch ($step) {
            case 1: // Aadhaar
                if (empty($files['aadhaar_document']['name'])) {
                    $errors['aadhaar_document'] = 'Aadhaar document is required';
                } else {
                    $errors = array_merge($errors, $this->validateFile($files['aadhaar_document'], 'aadhaar_document'));
                }
                break;
                
            case 2: // PAN & Salary
                if (empty($files['pan_document']['name'])) {
                    $errors['pan_document'] = 'PAN card document is required';
                } else {
                    $errors = array_merge($errors, $this->validateFile($files['pan_document'], 'pan_document'));
                }
                
                if (empty($files['salary_slip_document']['name'])) {
                    $errors['salary_slip_document'] = 'Salary slip document is required';
                } else {
                    $errors = array_merge($errors, $this->validateFile($files['salary_slip_document'], 'salary_slip_document'));
                }
                break;
                
            case 3: // Selfie
                if (empty($files['selfie_document']['name'])) {
                    $errors['selfie_document'] = 'Selfie with Aadhaar is required';
                } else {
                    $errors = array_merge($errors, $this->validateImageFile($files['selfie_document'], 'selfie_document'));
                }
                break;
        }
        
        return $errors;
    }
    
    /**
     * Process document upload
     */
    public function processStep($step, $files) {
        $errors = $this->validateDocument($step, $files);
        
        if (!empty($errors)) {
            return [
                'success' => false,
                'errors' => $errors
            ];
        }
        
        try {
            $this->db->beginTransaction();
            
            switch ($step) {
                case 1: // Aadhaar
                    $result = $this->uploadDocument($files['aadhaar_document'], 'aadhaar');
                    break;
                    
                case 2: // PAN & Salary
                    $result1 = $this->uploadDocument($files['pan_document'], 'pan');
                    $result2 = $this->uploadDocument($files['salary_slip_document'], 'salary_slip');
                    $result = $result1 && $result2;
                    break;
                    
                case 3: // Selfie
                    $result = $this->uploadDocument($files['selfie_document'], 'selfie_with_aadhaar');
                    break;
            }
            
            if ($result) {
                // Check if all documents are now uploaded
                $missing = $this->getMissingDocuments();
                if (empty($missing)) {
                    // Mark user as registration completed
                    $stmt = $this->db->prepare("UPDATE users SET registration_completed = TRUE WHERE id = ?");
                    $stmt->execute([$this->userId]);
                    
                    $this->db->commit();
                    return [
                        'success' => true,
                        'completed' => true,
                        'message' => 'All documents uploaded successfully! You can now apply for loans.'
                    ];
                } else {
                    $this->db->commit();
                    return [
                        'success' => true,
                        'next_step' => $this->getCurrentStep(),
                        'message' => 'Document uploaded successfully!'
                    ];
                }
            } else {
                throw new Exception('Failed to upload document');
            }
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return [
                'success' => false,
                'message' => 'Upload failed: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Upload document file
     */
    private function uploadDocument($file, $documentType) {
        try {
            // Create upload directory if it doesn't exist
            $uploadDir = 'uploads/documents/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = $documentType . '_' . $this->userId . '_' . time() . '.' . $extension;
            $filepath = $uploadDir . $filename;
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Save document info to database
                $stmt = $this->db->prepare("
                    INSERT INTO documents (user_id, document_type, file_name, file_path, file_size, mime_type)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                
                return $stmt->execute([
                    $this->userId,
                    $documentType,
                    $filename,
                    $filepath,
                    $file['size'],
                    $file['type']
                ]);
            }
            
            return false;
            
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Validate document file
     */
    private function validateFile($file, $fieldName) {
        $errors = [];
        
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[$fieldName] = 'File upload failed. Please try again.';
            return $errors;
        }
        
        // Check file size (5MB max)
        $maxSize = 5 * 1024 * 1024; // 5MB
        if ($file['size'] > $maxSize) {
            $errors[$fieldName] = 'File size must be less than 5MB';
        }
        
        // Check file type
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];
        if (!in_array($file['type'], $allowedTypes)) {
            $errors[$fieldName] = 'Only JPG, PNG, and PDF files are allowed';
        }
        
        return $errors;
    }
    
    /**
     * Validate image file
     */
    private function validateImageFile($file, $fieldName) {
        $errors = [];
        
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[$fieldName] = 'File upload failed. Please try again.';
            return $errors;
        }
        
        // Check file size (3MB max for images)
        $maxSize = 3 * 1024 * 1024; // 3MB
        if ($file['size'] > $maxSize) {
            $errors[$fieldName] = 'Image size must be less than 3MB';
        }
        
        // Check file type (only images)
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        if (!in_array($file['type'], $allowedTypes)) {
            $errors[$fieldName] = 'Only JPG and PNG images are allowed';
        }
        
        return $errors;
    }
    
    /**
     * Get progress percentage
     */
    public function getProgressPercentage() {
        $missing = $this->getMissingDocuments();
        $completed = 4 - count($missing);
        return ($completed / 4) * 100;
    }
}
?>