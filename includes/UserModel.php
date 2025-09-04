<?php
/**
 * Enhanced User Model for Multi-Step Registration System
 * Handles user data, documents, and permissions management
 */

require_once __DIR__ . '/../config/database.php';

class UserModel {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Get user by ID with all related data
     */
    public function getUserById($userId) {
        $stmt = $this->db->prepare("
            SELECT u.*, c.name as city_name, c.state as city_state
            FROM users u
            LEFT JOIN cities c ON u.city_id = c.id
            WHERE u.id = ?
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }
    
    /**
     * Get all users with pagination
     */
    public function getAllUsers($page = 1, $limit = 20, $search = '') {
        $offset = ($page - 1) * $limit;
        
        $searchCondition = '';
        $params = [];
        
        if (!empty($search)) {
            $searchCondition = "WHERE u.full_name LIKE ? OR u.email LIKE ? OR u.mobile_number LIKE ?";
            $searchTerm = "%$search%";
            $params = [$searchTerm, $searchTerm, $searchTerm];
        }
        
        $stmt = $this->db->prepare("
            SELECT u.*, c.name as city_name, c.state as city_state,
                   COUNT(d.id) as document_count,
                   COUNT(l.id) as loan_count
            FROM users u
            LEFT JOIN cities c ON u.city_id = c.id
            LEFT JOIN documents d ON u.id = d.user_id
            LEFT JOIN loans l ON u.id = l.user_id
            $searchCondition
            GROUP BY u.id
            ORDER BY u.created_at DESC
            LIMIT ? OFFSET ?
        ");
        
        $params[] = $limit;
        $params[] = $offset;
        $stmt->execute($params);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get total user count for pagination
     */
    public function getTotalUserCount($search = '') {
        $searchCondition = '';
        $params = [];
        
        if (!empty($search)) {
            $searchCondition = "WHERE full_name LIKE ? OR email LIKE ? OR mobile_number LIKE ?";
            $searchTerm = "%$search%";
            $params = [$searchTerm, $searchTerm, $searchTerm];
        }
        
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM users $searchCondition");
        $stmt->execute($params);
        $result = $stmt->fetch();
        
        return $result['total'];
    }
    
    /**
     * Get user documents
     */
    public function getUserDocuments($userId) {
        $stmt = $this->db->prepare("
            SELECT * FROM documents 
            WHERE user_id = ? 
            ORDER BY document_type, uploaded_at DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get user loans
     */
    public function getUserLoans($userId) {
        $stmt = $this->db->prepare("
            SELECT l.*, 
                   approver.full_name as approved_by_name,
                   clearer.full_name as cleared_by_name
            FROM loans l
            LEFT JOIN users approver ON l.approved_by = approver.id
            LEFT JOIN users clearer ON l.cleared_by = clearer.id
            WHERE l.user_id = ?
            ORDER BY l.created_at DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Check if user has missing permissions
     */
    public function checkMissingPermissions($userId) {
        $user = $this->getUserById($userId);
        $missing = [];
        
        if (empty($user['location_lat']) || empty($user['location_lng'])) {
            $missing[] = 'location';
        }
        
        if (empty($user['contacts_data'])) {
            $missing[] = 'contacts';
        }
        
        return $missing;
    }
    
    /**
     * Update user permissions data
     */
    public function updateUserPermissions($userId, $permissionData) {
        $updates = [];
        $params = [];
        
        if (isset($permissionData['location_lat']) && isset($permissionData['location_lng'])) {
            $updates[] = "location_lat = ?, location_lng = ?";
            $params[] = $permissionData['location_lat'];
            $params[] = $permissionData['location_lng'];
        }
        
        if (isset($permissionData['contacts_data'])) {
            $updates[] = "contacts_data = ?";
            $contactsJson = is_array($permissionData['contacts_data']) ? 
                json_encode($permissionData['contacts_data']) : $permissionData['contacts_data'];
            $params[] = $contactsJson;
        }
        
        if (!empty($updates)) {
            $params[] = $userId;
            $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute($params);
        }
        
        return false;
    }
    
    /**
     * Update user status
     */
    public function updateUserStatus($userId, $status) {
        $stmt = $this->db->prepare("UPDATE users SET is_active = ? WHERE id = ?");
        return $stmt->execute([$status, $userId]);
    }
    
    /**
     * Update user loan status
     */
    public function updateUserLoanStatus($userId, $loanStatus) {
        $stmt = $this->db->prepare("UPDATE users SET loan_status = ? WHERE id = ?");
        return $stmt->execute([$loanStatus, $userId]);
    }
    
    /**
     * Get user statistics
     */
    public function getUserStats() {
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as total_users,
                COUNT(CASE WHEN registration_completed = 1 THEN 1 END) as completed_registrations,
                COUNT(CASE WHEN is_active = 1 THEN 1 END) as active_users,
                COUNT(CASE WHEN loan_status = 'pending' THEN 1 END) as pending_loans,
                COUNT(CASE WHEN loan_status = 'approved' THEN 1 END) as approved_loans
            FROM users
        ");
        
        return $stmt->fetch();
    }
    
    /**
     * Get document statistics
     */
    public function getDocumentStats() {
        $stmt = $this->db->query("
            SELECT 
                document_type,
                COUNT(*) as count,
                COUNT(CASE WHEN verification_status = 'verified' THEN 1 END) as verified_count,
                COUNT(CASE WHEN verification_status = 'pending' THEN 1 END) as pending_count,
                COUNT(CASE WHEN verification_status = 'rejected' THEN 1 END) as rejected_count
            FROM documents
            GROUP BY document_type
        ");
        
        return $stmt->fetchAll();
    }
    
    /**
     * Verify document
     */
    public function verifyDocument($documentId, $adminId, $status, $notes = '') {
        try {
            $this->db->beginTransaction();
            
            // Get document info to get user_id
            $stmt = $this->db->prepare("SELECT user_id, document_type FROM documents WHERE id = ?");
            $stmt->execute([$documentId]);
            $document = $stmt->fetch();
            
            if (!$document) {
                throw new Exception('Document not found');
            }
            
            $userId = $document['user_id'];
            
            // Update document verification status
            $stmt = $this->db->prepare("
                UPDATE documents 
                SET verification_status = ?, verified_by = ?, verified_at = NOW()
                WHERE id = ?
            ");
            
            $result = $stmt->execute([$status, $adminId, $documentId]);
            
            // Log admin action
            if ($result) {
                $this->logAdminAction($adminId, 'document_verification', $documentId, 'document', [
                    'status' => $status,
                    'notes' => $notes
                ]);
                
                // If document is verified, check if all required documents are verified
                if ($status === 'verified') {
                    // Check if all required documents are uploaded and verified
                    $stmt = $this->db->prepare("
                        SELECT 
                            COUNT(*) as total_docs,
                            COUNT(CASE WHEN document_type = 'aadhaar' AND verification_status = 'verified' THEN 1 END) as aadhaar_verified,
                            COUNT(CASE WHEN document_type = 'pan' AND verification_status = 'verified' THEN 1 END) as pan_verified,
                            COUNT(CASE WHEN document_type = 'salary_slip' AND verification_status = 'verified' THEN 1 END) as salary_verified,
                            COUNT(CASE WHEN document_type = 'selfie_with_aadhaar' AND verification_status = 'verified' THEN 1 END) as selfie_verified
                        FROM documents 
                        WHERE user_id = ?
                    ");
                    $stmt->execute([$userId]);
                    $docStatus = $stmt->fetch();
                    
                    // If all document types are verified, update registration_completed to TRUE
                    if ($docStatus['aadhaar_verified'] > 0 && $docStatus['pan_verified'] > 0 && 
                        $docStatus['salary_verified'] > 0 && $docStatus['selfie_verified'] > 0) {
                        $stmt = $this->db->prepare("UPDATE users SET registration_completed = TRUE WHERE id = ?");
                        $stmt->execute([$userId]);
                    }
                } elseif ($status === 'rejected') {
                    // If any document is rejected, set registration_completed to FALSE
                    $stmt = $this->db->prepare("UPDATE users SET registration_completed = FALSE WHERE id = ?");
                    $stmt->execute([$userId]);
                }
            }
            
            $this->db->commit();
            return $result;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }
    
    /**
     * Log admin action
     */
    public function logAdminAction($adminId, $actionType, $targetId, $targetType, $details = []) {
        $stmt = $this->db->prepare("
            INSERT INTO admin_actions (admin_id, action_type, target_id, target_type, action_details)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        return $stmt->execute([
            $adminId,
            $actionType,
            $targetId,
            $targetType,
            json_encode($details)
        ]);
    }
    
    /**
     * Delete a document
     */
    public function deleteDocument($documentId) {
        try {
            $this->db->beginTransaction();
            
            // Get document info before deletion
            $stmt = $this->db->prepare("SELECT * FROM documents WHERE id = ?");
            $stmt->execute([$documentId]);
            $document = $stmt->fetch();
            
            if (!$document) {
                return false;
            }
            
            // Delete the physical file if it exists
            if (file_exists($document['file_path'])) {
                unlink($document['file_path']);
            }
            
            // Delete from database
            $stmt = $this->db->prepare("DELETE FROM documents WHERE id = ?");
            $stmt->execute([$documentId]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }
    
    /**
     * Get admin actions for a user
     */
    public function getUserAdminActions($userId) {
        $stmt = $this->db->prepare("
            SELECT aa.*, admin.full_name as admin_name
            FROM admin_actions aa
            LEFT JOIN users admin ON aa.admin_id = admin.id
            WHERE (aa.target_type = 'user' AND aa.target_id = ?) 
               OR (aa.target_type = 'document' AND aa.target_id IN (
                   SELECT id FROM documents WHERE user_id = ?
               ))
               OR (aa.target_type = 'loan' AND aa.target_id IN (
                   SELECT id FROM loans WHERE user_id = ?
               ))
            ORDER BY aa.created_at DESC
        ");
        
        $stmt->execute([$userId, $userId, $userId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Delete user and all related data
     */
    public function deleteUser($userId, $adminId) {
        try {
            $this->db->beginTransaction();
            
            // Get user info for logging
            $user = $this->getUserById($userId);
            
            // Delete user documents (files and database records)
            $documents = $this->getUserDocuments($userId);
            foreach ($documents as $doc) {
                if (file_exists($doc['file_path'])) {
                    unlink($doc['file_path']);
                }
            }
            
            // Delete user (cascade will handle related records)
            $stmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            
            // Log admin action
            $this->logAdminAction($adminId, 'user_management', $userId, 'user', [
                'action' => 'delete',
                'user_email' => $user['email'],
                'user_name' => $user['full_name']
            ]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }
    
    /**
     * Get users with incomplete registrations
     */
    public function getIncompleteRegistrations() {
        $stmt = $this->db->query("
            SELECT u.*, c.name as city_name
            FROM users u
            LEFT JOIN cities c ON u.city_id = c.id
            WHERE u.registration_completed = 0
            ORDER BY u.created_at DESC
        ");
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get users by city
     */
    public function getUsersByCity($cityId) {
        $stmt = $this->db->prepare("
            SELECT u.*, c.name as city_name, c.state as city_state
            FROM users u
            LEFT JOIN cities c ON u.city_id = c.id
            WHERE u.city_id = ?
            ORDER BY u.created_at DESC
        ");
        
        $stmt->execute([$cityId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Search users by various criteria
     */
    public function searchUsers($criteria) {
        $conditions = [];
        $params = [];
        
        if (!empty($criteria['name'])) {
            $conditions[] = "u.full_name LIKE ?";
            $params[] = "%{$criteria['name']}%";
        }
        
        if (!empty($criteria['email'])) {
            $conditions[] = "u.email LIKE ?";
            $params[] = "%{$criteria['email']}%";
        }
        
        if (!empty($criteria['mobile'])) {
            $conditions[] = "u.mobile_number LIKE ?";
            $params[] = "%{$criteria['mobile']}%";
        }
        
        if (!empty($criteria['city_id'])) {
            $conditions[] = "u.city_id = ?";
            $params[] = $criteria['city_id'];
        }
        
        if (!empty($criteria['loan_status'])) {
            $conditions[] = "u.loan_status = ?";
            $params[] = $criteria['loan_status'];
        }
        
        if (!empty($criteria['registration_status'])) {
            $conditions[] = "u.registration_completed = ?";
            $params[] = $criteria['registration_status'] == 'completed' ? 1 : 0;
        }
        
        $whereClause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";
        
        $stmt = $this->db->prepare("
            SELECT u.*, c.name as city_name, c.state as city_state
            FROM users u
            LEFT JOIN cities c ON u.city_id = c.id
            $whereClause
            ORDER BY u.created_at DESC
        ");
        
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
?>