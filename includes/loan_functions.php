<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/settings.php';

/**
 * Loan processing and management functions
 */

/**
 * Create a new loan application
 */
function createLoan($userId) {
    $db = getDB();
    
    try {
        $db->beginTransaction();
        
        // Check if user already has an active loan
        if (hasActiveLoan($userId)) {
            $db->rollback();
            return [
                'success' => false, 
                'message' => 'You have an active loan. Please clear your previous loan before applying again.'
            ];
        }
        
        // Create loan record
        $loanDate = date('Y-m-d');
        $dueDate = date('Y-m-d', strtotime('+' . LOAN_DURATION_DAYS . ' days'));
        
        $stmt = $db->prepare("
            INSERT INTO loans (user_id, loan_amount, repayment_amount, loan_date, due_date, status) 
            VALUES (?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([$userId, LOAN_AMOUNT, REPAYMENT_AMOUNT, $loanDate, $dueDate]);
        
        $loanId = $db->lastInsertId();
        
        $db->commit();
        
        return [
            'success' => true, 
            'message' => 'Loan application created successfully',
            'loan_id' => $loanId
        ];
        
    } catch (PDOException $e) {
        $db->rollback();
        return ['success' => false, 'message' => 'Failed to create loan: ' . $e->getMessage()];
    }
}

/**
 * Get user's loan history
 */
function getUserLoans($userId) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT l.*, u.full_name as approved_by_name 
        FROM loans l 
        LEFT JOIN users u ON l.approved_by = u.id 
        WHERE l.user_id = ? 
        ORDER BY l.created_at DESC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/**
 * Get user's active loan
 */
function getActiveLoan($userId) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT * FROM loans 
        WHERE user_id = ? AND status IN ('pending', 'approved') 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

/**
 * Process spin wheel result
 */
function processSpinResult($userId, $result) {
    $db = getDB();
    
    try {
        $db->beginTransaction();
        
        // Record spin history
        $stmt = $db->prepare("
            INSERT INTO spin_history (user_id, spin_result, ip_address) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$userId, $result, $_SERVER['REMOTE_ADDR'] ?? '']);
        
        $response = ['success' => true, 'result' => $result];
        
        // Process based on result
        switch ($result) {
            case 'loan_approved':
                $loanResult = createLoan($userId);
                if ($loanResult['success']) {
                    // Update spin history with loan ID
                    $stmt = $db->prepare("
                        UPDATE spin_history 
                        SET loan_id = ? 
                        WHERE user_id = ? AND spin_result = 'loan_approved' 
                        ORDER BY spin_timestamp DESC 
                        LIMIT 1
                    ");
                    $stmt->execute([$loanResult['loan_id'], $userId]);
                    
                    $response['message'] = 'Congratulations! You\'ve received ₹900';
                    $response['loan_id'] = $loanResult['loan_id'];
                } else {
                    $response = $loanResult;
                }
                break;
                
            case 'deposit_accepted':
                // For helper users - award points
                $stmt = $db->prepare("UPDATE users SET reward_points = reward_points + 10 WHERE id = ?");
                $stmt->execute([$userId]);
                $response['message'] = 'Deposit accepted! You earned 10 reward points.';
                break;
                
            case 'try_again':
                $response['message'] = 'Better luck next time! Try spinning again.';
                break;
        }
        
        $db->commit();
        return $response;
        
    } catch (PDOException $e) {
        $db->rollback();
        return ['success' => false, 'message' => 'Spin processing failed: ' . $e->getMessage()];
    }
}

/**
 * Calculate days remaining for loan repayment
 */
function getDaysRemaining($dueDate) {
    $today = new DateTime();
    $due = new DateTime($dueDate);
    $diff = $today->diff($due);
    
    if ($today > $due) {
        return -$diff->days; // Negative for overdue
    }
    
    return $diff->days;
}

/**
 * Get loan statistics for admin
 */
function getLoanStatistics() {
    $db = getDB();
    
    $stats = [];
    
    // Total loans
    $stmt = $db->query("SELECT COUNT(*) as total FROM loans");
    $stats['total_loans'] = $stmt->fetch()['total'];
    
    // Pending loans
    $stmt = $db->query("SELECT COUNT(*) as pending FROM loans WHERE status = 'pending'");
    $stats['pending_loans'] = $stmt->fetch()['pending'];
    
    // Approved loans
    $stmt = $db->query("SELECT COUNT(*) as approved FROM loans WHERE status = 'approved'");
    $stats['approved_loans'] = $stmt->fetch()['approved'];
    
    // Total amount disbursed
    $stmt = $db->query("SELECT SUM(loan_amount) as total FROM loans WHERE status = 'approved'");
    $stats['total_disbursed'] = $stmt->fetch()['total'] ?? 0;
    
    return $stats;
}
?>