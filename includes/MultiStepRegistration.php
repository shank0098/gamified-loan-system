<?php
/**
 * Multi-Step Registration Controller
 * Handles the 4-step registration process with session management
 */

require_once __DIR__ . '/../config/database.php';

class MultiStepRegistration {
    private $db;
    private $sessionId;
    private $currentStep;
    private $sessionData;
    
    public function __construct() {
        $this->db = getDB();
        $this->sessionId = session_id();
        $this->loadSessionData();
    }
    
    /**
     * Load session data from database
     */
    private function loadSessionData() {
        $stmt = $this->db->prepare("
            SELECT step_data, current_step 
            FROM registration_sessions 
            WHERE session_id = ? AND expires_at > NOW()
        ");
        $stmt->execute([$this->sessionId]);
        $session = $stmt->fetch();
        
        if ($session) {
            $this->sessionData = json_decode($session['step_data'], true) ?: [];
            $this->currentStep = $session['current_step'];
        } else {
            $this->sessionData = [];
            $this->currentStep = 1;
            $this->createNewSession();
        }
    }
    
    /**
     * Create new registration session
     */
    private function createNewSession() {
        $expiresAt = date('Y-m-d H:i:s', strtotime('+2 hours'));
        
        $stmt = $this->db->prepare("
            INSERT INTO registration_sessions (session_id, step_data, current_step, expires_at)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            step_data = VALUES(step_data),
            current_step = VALUES(current_step),
            expires_at = VALUES(expires_at)
        ");
        
        $stmt->execute([
            $this->sessionId,
            json_encode($this->sessionData),
            $this->currentStep,
            $expiresAt
        ]);
    }
    
    /**
     * Save step data to session
     */
    public function saveStepData($step, $data) {
        $this->sessionData["step_$step"] = $data;
        $this->updateSession();
    }
    
    /**
     * Update session in database
     */
    private function updateSession() {
        $expiresAt = date('Y-m-d H:i:s', strtotime('+2 hours'));
        
        $stmt = $this->db->prepare("
            UPDATE registration_sessions 
            SET step_data = ?, current_step = ?, expires_at = ?
            WHERE session_id = ?
        ");
        
        $stmt->execute([
            json_encode($this->sessionData),
            $this->currentStep,
            $expiresAt,
            $this->sessionId
        ]);
    }
    
    /**
     * Get current step number
     */
    public function getCurrentStep() {
        return $this->currentStep;
    }
    
    /**
     * Set current step
     */
    public function setCurrentStep($step) {
        $this->currentStep = max(1, min(7, $step));
        $this->updateSession();
    }
    
    /**
     * Get step data
     */
    public function getStepData($step) {
        return $this->sessionData["step_$step"] ?? [];
    }
    
    /**
     * Get all session data
     */
    public function getAllStepData() {
        return $this->sessionData;
    }
    
    /**
     * Process step submission
     */
    public function processStep($step, $data) {
        // Handle file uploads for document steps
        if ($step >= 5 && $step <= 7) {
            $fileUploadResult = $this->handleStepFileUploads($step, $data);
            if (!$fileUploadResult['success']) {
                return [
                    'success' => false,
                    'errors' => ['file_upload' => $fileUploadResult['error']],
                    'step' => $step
                ];
            }
            // Merge uploaded file paths with step data
            $data = array_merge($data, $fileUploadResult['files']);
        }

        $validation = $this->validateStep($step, $data);
        
        if (!$validation['valid']) {
            return [
                'success' => false,
                'errors' => $validation['errors'],
                'step' => $step
            ];
        }
        
        // Save step data
        $this->saveStepData($step, $data);
        
        // Move to next step if not the last step
        if ($step < 7) {
            $this->setCurrentStep($step + 1);
            return [
                'success' => true,
                'next_step' => $step + 1,
                'message' => 'Step completed successfully'
            ];
        } else {
            // Final step - complete registration
            return $this->completeRegistration();
        }
    }
    
    /**
     * Validate step data
     */
    public function validateStep($step, $data) {
        $errors = [];
        
        switch ($step) {
            case 1:
                $errors = $this->validateStep1($data);
                break;
            case 2:
                $errors = $this->validateStep2($data);
                break;
            case 3:
                $errors = $this->validateStep3($data);
                break;
            case 4:
                $errors = $this->validateStep4($data);
                break;
            case 5:
                $errors = $this->validateStep5($data);
                break;
            case 6:
                $errors = $this->validateStep6($data);
                break;
            case 7:
                $errors = $this->validateStep7($data);
                break;
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * Validate Step 1: Mobile and Email
     */
    private function validateStep1($data) {
        $errors = [];
        
        // Validate mobile number
        if (empty($data['mobile_number'])) {
            $errors['mobile_number'] = 'Mobile number is required';
        } elseif (!preg_match('/^[6-9]\d{9}$/', $data['mobile_number'])) {
            $errors['mobile_number'] = 'Please enter a valid 10-digit mobile number';
        } else {
            // Check if mobile number already exists
            $stmt = $this->db->prepare("SELECT id FROM users WHERE mobile_number = ?");
            $stmt->execute([$data['mobile_number']]);
            if ($stmt->fetch()) {
                $errors['mobile_number'] = 'This mobile number is already registered';
            }
        }
        
        // Validate email
        if (empty($data['email'])) {
            $errors['email'] = 'Email is required';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address';
        } else {
            // Check if email already exists
            $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$data['email']]);
            if ($stmt->fetch()) {
                $errors['email'] = 'This email is already registered';
            }
        }
        
        return $errors;
    }
    
    /**
     * Validate Step 2: Personal Details
     */
    private function validateStep2($data) {
        $errors = [];
        
        // Validate full name
        if (empty($data['full_name'])) {
            $errors['full_name'] = 'Full name is required';
        } elseif (strlen($data['full_name']) < 2) {
            $errors['full_name'] = 'Full name must be at least 2 characters';
        }
        
        // Validate gender
        if (empty($data['gender'])) {
            $errors['gender'] = 'Gender is required';
        } elseif (!in_array($data['gender'], ['Male', 'Female', 'Other'])) {
            $errors['gender'] = 'Please select a valid gender';
        }
        
        // Validate city
        if (empty($data['city_id'])) {
            $errors['city_id'] = 'City is required';
        } else {
            // Check if city exists
            $stmt = $this->db->prepare("SELECT id FROM cities WHERE id = ?");
            $stmt->execute([$data['city_id']]);
            if (!$stmt->fetch()) {
                $errors['city_id'] = 'Please select a valid city';
            }
        }
        
        return $errors;
    }
    
    /**
     * Validate Step 3: Location Permission
     */
    private function validateStep3($data) {
        $errors = [];
        
        // Validate location coordinates
        if (empty($data['location_lat']) || empty($data['location_lng'])) {
            $errors['location'] = 'Location permission is required to continue';
        } elseif (!is_numeric($data['location_lat']) || !is_numeric($data['location_lng'])) {
            $errors['location'] = 'Invalid location coordinates';
        } elseif (abs($data['location_lat']) > 90 || abs($data['location_lng']) > 180) {
            $errors['location'] = 'Invalid location coordinates';
        }
        
        return $errors;
    }
    
    /**
     * Validate Step 4: Contacts Permission
     */
    private function validateStep4($data) {
        $errors = [];
        
        // Validate contacts data
        if (empty($data['contacts_data'])) {
            $errors['contacts'] = 'Contacts permission is required to complete registration';
        } elseif (!is_array($data['contacts_data']) && !is_string($data['contacts_data'])) {
            $errors['contacts'] = 'Invalid contacts data format';
        }
        
        return $errors;
    }
    
    /**
     * Validate Step 5: Aadhaar Document Upload
     */
    private function validateStep5($data) {
        $errors = [];
        
        // Check if file was uploaded
        if (empty($_FILES['aadhaar_document']['name'])) {
            $errors['aadhaar_document'] = 'Aadhaar document is required';
        } else {
            $file = $_FILES['aadhaar_document'];
            $errors = array_merge($errors, $this->validateDocumentFile($file, 'aadhaar_document'));
        }
        
        return $errors;
    }
    
    /**
     * Validate Step 6: PAN and Salary Slip Upload
     */
    private function validateStep6($data) {
        $errors = [];
        
        // Validate PAN document
        if (empty($_FILES['pan_document']['name'])) {
            $errors['pan_document'] = 'PAN card document is required';
        } else {
            $file = $_FILES['pan_document'];
            $errors = array_merge($errors, $this->validateDocumentFile($file, 'pan_document'));
        }
        
        // Validate Salary Slip document
        if (empty($_FILES['salary_slip_document']['name'])) {
            $errors['salary_slip_document'] = 'Salary slip document is required';
        } else {
            $file = $_FILES['salary_slip_document'];
            $errors = array_merge($errors, $this->validateDocumentFile($file, 'salary_slip_document'));
        }
        
        return $errors;
    }
    
    /**
     * Validate Step 7: Selfie with Aadhaar Upload
     */
    private function validateStep7($data) {
        $errors = [];
        
        // Check if file was uploaded
        if (empty($_FILES['selfie_document']['name'])) {
            $errors['selfie_document'] = 'Selfie with Aadhaar is required';
        } else {
            $file = $_FILES['selfie_document'];
            $errors = array_merge($errors, $this->validateImageFile($file, 'selfie_document'));
        }
        
        return $errors;
    }
    
    /**
     * Validate document file upload
     */
    private function validateDocumentFile($file, $fieldName) {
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
     * Validate image file upload (for selfie)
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
     * Complete registration process
     */
    private function completeRegistration() {
        try {
            $this->db->beginTransaction();
            
            // Get all step data
            $step1 = $this->getStepData(1);
            $step2 = $this->getStepData(2);
            $step3 = $this->getStepData(3);
            $step4 = $this->getStepData(4);
            $step5 = $this->getStepData(5);
            $step6 = $this->getStepData(6);
            $step7 = $this->getStepData(7);
            
            // Generate username from email
            $username = explode('@', $step1['email'])[0] . '_' . substr($step1['mobile_number'], -4);
            
            // Generate temporary password (user will need to set this later)
            $tempPassword = 'temp_' . bin2hex(random_bytes(4));
            $passwordHash = password_hash($tempPassword, PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $this->db->prepare("
                INSERT INTO users (
                    username, email, password_hash, full_name, phone, mobile_number,
                    gender, city_id, location_lat, location_lng, contacts_data,
                    registration_completed, user_type
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, TRUE, 'help_taker')
            ");
            
            $contactsJson = is_array($step4['contacts_data']) ? 
                json_encode($step4['contacts_data']) : $step4['contacts_data'];
            
            $stmt->execute([
                $username,
                $step1['email'],
                $passwordHash,
                $step2['full_name'],
                $step1['mobile_number'], // Use mobile as phone for now
                $step1['mobile_number'],
                $step2['gender'],
                $step2['city_id'],
                $step3['location_lat'],
                $step3['location_lng'],
                $contactsJson
            ]);
            
            $userId = $this->db->lastInsertId();
            
            // Save uploaded documents to database
            $this->saveUserDocuments($userId, $step5, $step6, $step7);
            
            // Clean up registration session
            $this->cleanupSession();
            
            $this->db->commit();
            
            return [
                'success' => true,
                'user_id' => $userId,
                'username' => $username,
                'temp_password' => $tempPassword,
                'message' => 'Registration completed successfully!',
                'redirect_url' => 'registration_success.php?user_id=' . $userId . '&username=' . urlencode($username) . '&temp_password=' . urlencode($tempPassword)
            ];
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return [
                'success' => false,
                'message' => 'Registration failed: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Clean up registration session
     */
    private function cleanupSession() {
        $stmt = $this->db->prepare("DELETE FROM registration_sessions WHERE session_id = ?");
        $stmt->execute([$this->sessionId]);
    }
    
    /**
     * Get cities for dropdown
     */
    public function getCities() {
        $stmt = $this->db->prepare("SELECT id, name, state FROM cities ORDER BY name");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Go to previous step
     */
    public function goToPreviousStep() {
        if ($this->currentStep > 1) {
            $this->setCurrentStep($this->currentStep - 1);
            return true;
        }
        return false;
    }
    
    /**
     * Check if step is accessible
     */
    public function isStepAccessible($step) {
        // Step 1 is always accessible
        if ($step == 1) return true;
        
        // Other steps are accessible only if previous steps are completed
        for ($i = 1; $i < $step; $i++) {
            if (empty($this->getStepData($i))) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Get progress percentage
     */
    public function getProgressPercentage() {
        $completedSteps = 0;
        for ($i = 1; $i <= 7; $i++) {
            if (!empty($this->getStepData($i))) {
                $completedSteps++;
            }
        }
        return ($completedSteps / 7) * 100;
    }
    
    /**
     * Handle file upload for documents
     */
    public function handleFileUpload($file, $documentType, $userId = null) {
        try {
            // Create upload directory if it doesn't exist
            $uploadDir = 'uploads/documents/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = $documentType . '_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
            $filepath = $uploadDir . $filename;
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Save document info to database if userId is provided
                if ($userId) {
                    $this->saveDocumentToDatabase($userId, $documentType, $filename, $filepath, $file);
                }
                
                return [
                    'success' => true,
                    'filename' => $filename,
                    'filepath' => $filepath
                ];
            } else {
                return [
                    'success' => false,
                    'error' => 'Failed to save uploaded file'
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => 'Upload error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Save document information to database
     */
    private function saveDocumentToDatabase($userId, $documentType, $filename, $filepath, $fileInfo) {
        $stmt = $this->db->prepare("
            INSERT INTO documents (user_id, document_type, file_name, file_path, file_size, mime_type)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $userId,
            $documentType,
            $filename,
            $filepath,
            $fileInfo['size'],
            $fileInfo['type']
        ]);
    }
    
    /**
     * Handle file uploads for specific steps
     */
    private function handleStepFileUploads($step, $data) {
        $files = [];
        
        switch ($step) {
            case 5:
                if (isset($_FILES['aadhaar_document']) && $_FILES['aadhaar_document']['error'] === UPLOAD_ERR_OK) {
                    $result = $this->handleFileUpload($_FILES['aadhaar_document'], 'aadhaar');
                    if ($result['success']) {
                        $files['aadhaar_file'] = $result['filepath'];
                    } else {
                        return ['success' => false, 'error' => $result['error']];
                    }
                }
                break;
                
            case 6:
                if (isset($_FILES['pan_document']) && $_FILES['pan_document']['error'] === UPLOAD_ERR_OK) {
                    $result = $this->handleFileUpload($_FILES['pan_document'], 'pan');
                    if ($result['success']) {
                        $files['pan_file'] = $result['filepath'];
                    } else {
                        return ['success' => false, 'error' => $result['error']];
                    }
                }
                if (isset($_FILES['salary_slip_document']) && $_FILES['salary_slip_document']['error'] === UPLOAD_ERR_OK) {
                    $result = $this->handleFileUpload($_FILES['salary_slip_document'], 'salary_slip');
                    if ($result['success']) {
                        $files['salary_slip_file'] = $result['filepath'];
                    } else {
                        return ['success' => false, 'error' => $result['error']];
                    }
                }
                break;
                
            case 7:
                if (isset($_FILES['selfie_document']) && $_FILES['selfie_document']['error'] === UPLOAD_ERR_OK) {
                    $result = $this->handleFileUpload($_FILES['selfie_document'], 'selfie_with_aadhaar');
                    if ($result['success']) {
                        $files['selfie_file'] = $result['filepath'];
                    } else {
                        return ['success' => false, 'error' => $result['error']];
                    }
                }
                break;
        }
        
        return ['success' => true, 'files' => $files];
    }
    
    /**
     * Save all user documents from registration steps
     */
    private function saveUserDocuments($userId, $step5, $step6, $step7) {
        // Save Aadhaar document (Step 5)
        if (!empty($step5['aadhaar_file']) && file_exists($step5['aadhaar_file'])) {
            $this->saveDocumentRecord($userId, 'aadhaar', $step5['aadhaar_file']);
        }
        
        // Save PAN document (Step 6)
        if (!empty($step6['pan_file']) && file_exists($step6['pan_file'])) {
            $this->saveDocumentRecord($userId, 'pan', $step6['pan_file']);
        }
        
        // Save Salary slip document (Step 6)
        if (!empty($step6['salary_slip_file']) && file_exists($step6['salary_slip_file'])) {
            $this->saveDocumentRecord($userId, 'salary_slip', $step6['salary_slip_file']);
        }
        
        // Save Selfie document (Step 7)
        if (!empty($step7['selfie_file']) && file_exists($step7['selfie_file'])) {
            $this->saveDocumentRecord($userId, 'selfie_with_aadhaar', $step7['selfie_file']);
        }
    }
    
    /**
     * Save individual document record
     */
    private function saveDocumentRecord($userId, $documentType, $filepath) {
        if (file_exists($filepath)) {
            $filename = basename($filepath);
            $fileSize = filesize($filepath);
            $mimeType = mime_content_type($filepath);
            
            $stmt = $this->db->prepare("
                INSERT INTO documents (user_id, document_type, file_name, file_path, file_size, mime_type)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $userId,
                $documentType,
                $filename,
                $filepath,
                $fileSize,
                $mimeType
            ]);
        }
    }
}
?>