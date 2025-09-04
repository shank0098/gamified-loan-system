<?php
session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/DocumentUploader.php';

// Require login
requireLogin();

$userId = $_SESSION['user_id'];
$user = getCurrentUser();

// Check if user has completed registration
$db = getDB();
$stmt = $db->prepare("SELECT registration_completed FROM users WHERE id = ?");
$stmt->execute([$userId]);
$userStatus = $stmt->fetch();

// If already completed, redirect to apply loan
if ($userStatus['registration_completed']) {
    header('Location: apply_loan.php');
    exit;
}

// Initialize document uploader
$uploader = new DocumentUploader($userId);
$currentStep = isset($_GET['step']) ? intval($_GET['step']) : $uploader->getCurrentStep();

// Ensure step is valid
if ($currentStep < 1 || $currentStep > 3) {
    $currentStep = $uploader->getCurrentStep();
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES)) {
    $step = intval($_POST['step']);
    
    $response = $uploader->processStep($step, $_FILES);
    
    if ($response['success']) {
        if (isset($response['completed']) && $response['completed']) {
            $success = $response['message'];
            // Redirect to loan application after 2 seconds
            header("refresh:2;url=apply_loan.php");
        } elseif (isset($response['next_step'])) {
            // Redirect to next step
            header("Location: complete_profile.php?step=" . $response['next_step']);
            exit;
        }
    } else {
        if (isset($response['errors'])) {
            $error = implode('<br>', $response['errors']);
        } else {
            $error = $response['message'];
        }
    }
}

$progressPercentage = $uploader->getProgressPercentage();
$missingDocs = $uploader->getMissingDocuments();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Your Profile - Gamified Loan System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .profile-container {
            max-width: 600px;
            margin: 30px auto;
            background: rgba(255, 255, 255, 0.95);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .welcome-section {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            border-radius: 10px;
        }
        
        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(45deg, #667eea, #764ba2);
            border-radius: 4px;
            transition: width 0.3s ease;
            width: <?php echo $documentProgress; ?>%;
        }
        
        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            padding: 0 20px;
        }
        
        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-bottom: 8px;
            transition: all 0.3s;
        }
        
        .step.active .step-number {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
        }
        
        .step.completed .step-number {
            background: #4ecdc4;
            color: white;
        }
        
        .step.inactive .step-number {
            background: #e0e0e0;
            color: #999;
        }
        
        .step-title {
            font-size: 12px;
            text-align: center;
            color: #666;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        
        .form-group input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 2px dashed #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
            box-sizing: border-box;
            background: #f9f9f9;
        }
        
        .form-group input[type="file"]:focus {
            outline: none;
            border-color: #667eea;
            background: white;
        }
        
        .form-group.error input {
            border-color: #ff6b6b;
        }
        
        .error-message {
            color: #ff6b6b;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            margin-right: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .button-group {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
        }
        
        .error {
            background: #ff6b6b;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .success {
            background: #4ecdc4;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .permission-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #667eea;
        }
        
        .permission-info h4 {
            margin: 0 0 10px 0;
            color: #333;
        }
        
        .permission-info p {
            margin: 0;
            color: #666;
            font-size: 14px;
        }
        
        .file-info {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        .loading {
            display: none;
            text-align: center;
            padding: 20px;
        }
        
        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 10px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="profile-container">
            <div class="welcome-section">
                <h2>Complete Your Profile</h2>
                <p>Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>!</p>
                <p>Upload your documents to complete your profile and apply for loans</p>
            </div>
            
            <!-- Progress Bar -->
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo $progressPercentage; ?>%;"></div>
            </div>
            
            <!-- Step Indicator -->
            <div class="step-indicator">
                <div class="step <?php echo $currentStep == 1 ? 'active' : ($currentStep > 1 ? 'completed' : 'inactive'); ?>">
                    <div class="step-number">1</div>
                    <div class="step-title">Aadhaar</div>
                </div>
                <div class="step <?php echo $currentStep == 2 ? 'active' : ($currentStep > 2 ? 'completed' : 'inactive'); ?>">
                    <div class="step-number">2</div>
                    <div class="step-title">PAN & Salary</div>
                </div>
                <div class="step <?php echo $currentStep == 3 ? 'active' : ($currentStep > 3 ? 'completed' : 'inactive'); ?>">
                    <div class="step-number">3</div>
                    <div class="step-title">Selfie</div>
                </div>
            </div>
            
            <?php if ($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <!-- Loading indicator -->
            <div class="loading" id="loading">
                <div class="spinner"></div>
                <p>Processing...</p>
            </div>
            
            <!-- Document Upload Forms -->
            <form method="POST" id="profileForm" enctype="multipart/form-data">
                <input type="hidden" name="step" value="<?php echo $currentStep; ?>">
                
                <?php if ($currentStep == 1): ?>
                    <!-- Step 1: Aadhaar Document Upload -->
                    <div class="permission-info">
                        <h4>📄 Aadhaar Document Upload</h4>
                        <p>Please upload a clear photo or scan of your Aadhaar card. This is required for identity verification and loan processing.</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="aadhaar_document">Aadhaar Card Document:</label>
                        <input type="file" id="aadhaar_document" name="aadhaar_document" 
                               accept="image/*,.pdf" required>
                        <div class="error-message" id="aadhaar_document_error"></div>
                        <div class="file-info">Accepted formats: JPG, PNG, PDF (Max 5MB)</div>
                    </div>
                    
                <?php elseif ($currentStep == 2): ?>
                    <!-- Step 2: PAN and Salary Slip Upload -->
                    <div class="permission-info">
                        <h4>📋 Income Documents Upload</h4>
                        <p>Please upload your PAN card and latest salary slip. These documents are required for income verification and loan eligibility assessment.</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="pan_document">PAN Card Document:</label>
                        <input type="file" id="pan_document" name="pan_document" 
                               accept="image/*,.pdf" required>
                        <div class="error-message" id="pan_document_error"></div>
                        <div class="file-info">Accepted formats: JPG, PNG, PDF (Max 5MB)</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="salary_slip_document">Salary Slip Document:</label>
                        <input type="file" id="salary_slip_document" name="salary_slip_document" 
                               accept="image/*,.pdf" required>
                        <div class="error-message" id="salary_slip_document_error"></div>
                        <div class="file-info">Accepted formats: JPG, PNG, PDF (Max 5MB)</div>
                    </div>
                    
                <?php elseif ($currentStep == 3): ?>
                    <!-- Step 3: Selfie with Aadhaar Upload -->
                    <div class="permission-info">
                        <h4>🤳 Selfie with Aadhaar</h4>
                        <p>Please take a selfie while holding your Aadhaar card. Make sure both your face and the Aadhaar card are clearly visible. This is the final step for identity verification.</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="selfie_document">Selfie with Aadhaar:</label>
                        <input type="file" id="selfie_document" name="selfie_document" 
                               accept="image/*" capture="user" required>
                        <div class="error-message" id="selfie_document_error"></div>
                        <div class="file-info">Accepted formats: JPG, PNG (Max 3MB)</div>
                    </div>
                    
                <?php endif; ?>
                
                <!-- Navigation Buttons -->
                <div class="button-group">
                    <div>
                        <?php if ($currentStep > 1): ?>
                            <a href="complete_profile.php?step=<?php echo $currentStep - 1; ?>" class="btn btn-secondary">
                                ← Previous
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <button type="submit" class="btn btn-primary" id="nextBtn">
                            <?php echo $currentStep == 3 ? 'Complete Profile & Apply for Loan' : 'Next →'; ?>
                        </button>
                    </div>
                </div>
            </form>
            
            <div style="text-align: center; margin-top: 30px;">
                <p><a href="index.php">Back to Dashboard</a></p>
            </div>
        </div>
    </div>
    
    <script>
        // Simple form validation and submission
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            const step = parseInt(document.querySelector('input[name="step"]').value);
            
            // Show loading
            document.getElementById('loading').style.display = 'block';
            document.getElementById('nextBtn').disabled = true;
            document.getElementById('nextBtn').textContent = 'Processing...';
        });
        
        // File validation
        document.querySelectorAll('input[type="file"]').forEach(function(input) {
            input.addEventListener('change', function() {
                const file = this.files[0];
                const errorDiv = document.getElementById(this.id + '_error');
                
                if (file) {
                    // Check file size
                    const maxSize = this.id === 'selfie_document' ? 3 * 1024 * 1024 : 5 * 1024 * 1024;
                    if (file.size > maxSize) {
                        errorDiv.textContent = 'File size too large. Maximum ' + (maxSize / 1024 / 1024) + 'MB allowed.';
                        this.value = '';
                        return;
                    }
                    
                    // Check file type
                    const allowedTypes = this.id === 'selfie_document' 
                        ? ['image/jpeg', 'image/jpg', 'image/png']
                        : ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];
                    
                    if (!allowedTypes.includes(file.type)) {
                        errorDiv.textContent = 'Invalid file type. Please select a valid file.';
                        this.value = '';
                        return;
                    }
                    
                    errorDiv.textContent = '';
                }
            });
        });
    </script>
</body>
</html>