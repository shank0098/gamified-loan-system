<?php
/**
 * Loan Management System
 * Handles loan applications, approvals, rejections, and repayments
 */

require_once __DIR__ . '/../config/database.php';

class LoanManager {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Check if user can apply for a loan
     */
    public function canUserApplyForLoan($userId) {
        // Check if user has completed registration
        $stmt = $this->db->prepare("SELECT registration_completed FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user || !$user['registration_completed']) {
            return [
                'can_apply' => false,
                'reason' => 'Please upload all required documents first'
            ];
        }
        
        // Check if user has any active loans
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as active_loans 
            FROM loans 
            WHERE user_id = ? AND status IN ('pending', 'approved')
        ");
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        
        if ($result['active_loans'] > 0) {
            return [
                'can_apply' => false,
                'reason' => 'You have an active loan. Please repay your current loan before applying for a new one.'
            ];
        }
        
        // Check if all required documents are uploaded
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(*) as total_docs,
                COUNT(CASE WHEN document_type = 'aadhaar' THEN 1 END) as aadhaar_docs,
                COUNT(CASE WHEN document_type = 'pan' THEN 1 END) as pan_docs,
                COUNT(CASE WHEN document_type = 'salary_slip' THEN 1 END) as salary_docs,
                COUNT(CASE WHEN document_type = 'selfie_with_aadhaar' THEN 1 END) as selfie_docs
            FROM documents 
            WHERE user_id = ?
        ");
        $stmt->execute([$userId]);
        $docStatus = $stmt->fetch();
        
        // Check if all 4 document types are uploaded
        if ($docStatus['aadhaar_docs'] == 0 || $docStatus['pan_docs'] == 0 || 
            $docStatus['salary_docs'] == 0 || $docStatus['selfie_docs'] == 0) {
            return [
                'can_apply' => false,
                'reason' => 'Please upload all required documents first'
            ];
        }
        
        return [
            'can_apply' => true,
            'reason' => 'You are eligible to apply for a loan'
        ];
    }
    
    /**
     * Apply for a loan
     */
    public function applyForLoan($userId, $loanAmount = 900, $repaymentAmount = 1150, $googlePayNumber = null) {
        try {
            // Check eligibility first
            $eligibility = $this->canUserApplyForLoan($userId);
            if (!$eligibility['can_apply']) {
                return [
                    'success' => false,
                    'message' => $eligibility['reason']
                ];
            }
            
            $this->db->beginTransaction();
            
            // Calculate due date (7 days from now)
            $loanDate = date('Y-m-d');
            $dueDate = date('Y-m-d', strtotime('+7 days'));
            
            // Create loan application
            $stmt = $this->db->prepare("
                INSERT INTO loans (user_id, loan_amount, repayment_amount, google_pay_number, loan_date, due_date, status)
                VALUES (?, ?, ?, ?, ?, ?, 'pending')
            ");
            $stmt->execute([$userId, $loanAmount, $repaymentAmount, $googlePayNumber, $loanDate, $dueDate]);
            
            $loanId = $this->db->lastInsertId();
            
            // Update user loan status
            $stmt = $this->db->prepare("UPDATE users SET loan_status = 'pending' WHERE id = ?");
            $stmt->execute([$userId]);
            
            $this->db->commit();
            
            return [
                'success' => true,
                'loan_id' => $loanId,
                'message' => 'Loan application submitted successfully! You will be notified once it is reviewed.'
            ];
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return [
                'success' => false,
                'message' => 'Failed to submit loan application: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Get pending loan requests for admin
     */
    public function getPendingLoanRequests() {
        $stmt = $this->db->prepare("
            SELECT l.*, u.full_name, u.email, u.mobile_number, c.name as city_name
            FROM loans l
            JOIN users u ON l.user_id = u.id
            LEFT JOIN cities c ON u.city_id = c.id
            WHERE l.status = 'pending'
            ORDER BY l.created_at ASC
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Approve loan request
     */
    public function approveLoan($loanId, $adminId, $notes = '') {
        try {
            $this->db->beginTransaction();
            
            // Get loan details
            $stmt = $this->db->prepare("SELECT user_id FROM loans WHERE id = ? AND status = 'pending'");
            $stmt->execute([$loanId]);
            $loan = $stmt->fetch();
            
            if (!$loan) {
                throw new Exception('Loan not found or already processed');
            }
            
            // Update loan status
            $stmt = $this->db->prepare("
                UPDATE loans 
                SET status = 'approved', approved_by = ?, approved_at = NOW(), admin_notes = ?
                WHERE id = ?
            ");
            $stmt->execute([$adminId, $notes, $loanId]);
            
            // Update user loan status
            $stmt = $this->db->prepare("UPDATE users SET loan_status = 'approved' WHERE id = ?");
            $stmt->execute([$loan['user_id']]);
            
            // Log admin action
            $this->logAdminAction($adminId, 'loan_approval', $loanId, 'loan', [
                'action' => 'approved',
                'notes' => $notes
            ]);
            
            $this->db->commit();
            
            return [
                'success' => true,
                'message' => 'Loan approved successfully'
            ];
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return [
                'success' => false,
                'message' => 'Failed to approve loan: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Reject loan request
     */
    public function rejectLoan($loanId, $adminId, $notes = '') {
        try {
            $this->db->beginTransaction();
            
            // Get loan details
            $stmt = $this->db->prepare("SELECT user_id FROM loans WHERE id = ? AND status = 'pending'");
            $stmt->execute([$loanId]);
            $loan = $stmt->fetch();
            
            if (!$loan) {
                throw new Exception('Loan not found or already processed');
            }
            
            // Update loan status
            $stmt = $this->db->prepare("
                UPDATE loans 
                SET status = 'rejected', approved_by = ?, approved_at = NOW(), admin_notes = ?
                WHERE id = ?
            ");
            $stmt->execute([$adminId, $notes, $loanId]);
            
            // Update user loan status
            $stmt = $this->db->prepare("UPDATE users SET loan_status = 'rejected' WHERE id = ?");
            $stmt->execute([$loan['user_id']]);
            
            // Log admin action
            $this->logAdminAction($adminId, 'loan_rejection', $loanId, 'loan', [
                'action' => 'rejected',
                'notes' => $notes
            ]);
            
            $this->db->commit();
            
            return [
                'success' => true,
                'message' => 'Loan rejected successfully'
            ];
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return [
                'success' => false,
                'message' => 'Failed to reject loan: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Mark loan as repaid
     */
    public function markLoanAsRepaid($loanId, $adminId, $notes = '') {
        try {
            $this->db->beginTransaction();
            
            // Get loan details
            $stmt = $this->db->prepare("SELECT user_id FROM loans WHERE id = ? AND status = 'approved'");
            $stmt->execute([$loanId]);
            $loan = $stmt->fetch();
            
            if (!$loan) {
                throw new Exception('Loan not found or not in approved status');
            }
            
            // Update loan status
            $stmt = $this->db->prepare("
                UPDATE loans 
                SET status = 'repaid', cleared_by = ?, cleared_at = NOW(), admin_notes = CONCAT(COALESCE(admin_notes, ''), '\n', ?)
                WHERE id = ?
            ");
            $stmt->execute([$adminId, $notes, $loanId]);
            
            // Update user loan status to none (can apply for new loan)
            $stmt = $this->db->prepare("UPDATE users SET loan_status = 'none' WHERE id = ?");
            $stmt->execute([$loan['user_id']]);
            
            // Log admin action
            $this->logAdminAction($adminId, 'loan_repayment', $loanId, 'loan', [
                'action' => 'marked_as_repaid',
                'notes' => $notes
            ]);
            
            $this->db->commit();
            
            return [
                'success' => true,
                'message' => 'Loan marked as repaid successfully'
            ];
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return [
                'success' => false,
                'message' => 'Failed to mark loan as repaid: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Get user's loan history
     */
    public function getUserLoanHistory($userId) {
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
     * Get loan statistics
     */
    public function getLoanStatistics() {
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as total_loans,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_loans,
                COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_loans,
                COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_loans,
                COUNT(CASE WHEN status = 'repaid' THEN 1 END) as repaid_loans,
                COUNT(CASE WHEN status = 'overdue' THEN 1 END) as overdue_loans,
                SUM(CASE WHEN status = 'approved' THEN loan_amount ELSE 0 END) as total_approved_amount,
                SUM(CASE WHEN status = 'repaid' THEN repayment_amount ELSE 0 END) as total_repaid_amount
            FROM loans
        ");
        
        return $stmt->fetch();
    }
    
    /**
     * Check for overdue loans and update status
     */
    public function updateOverdueLoans() {
        $stmt = $this->db->prepare("
            UPDATE loans 
            SET status = 'overdue' 
            WHERE status = 'approved' AND due_date < CURDATE()
        ");
        $stmt->execute();
        
        return $stmt->rowCount();
    }
    
    /**
     * Log admin action
     */
    private function logAdminAction($adminId, $actionType, $targetId, $targetType, $details = []) {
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
}
?>