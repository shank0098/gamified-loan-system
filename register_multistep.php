<?php
session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/MultiStepRegistration.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$registration = new MultiStepRegistration();
$error = '';
$success = '';
$response = [];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    $step = intval($_POST['step']);
    $data = $_POST;
    unset($data['ajax'], $data['step']);
    
    $response = $registration->processStep($step, $data);
    echo json_encode($response);
    exit;
}

// Handle regular form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['ajax'])) {
    $step = intval($_POST['step']);
    $data = $_POST;
    unset($data['step']);
    
    $response = $registration->processStep($step, $data);
    
    if ($response['success']) {
        if (isset($response['next_step'])) {
            // Redirect to next step
            header("Location: register_multistep.php?step=" . $response['next_step']);
            exit;
        } else {
            // Registration completed - redirect to success page
            $redirect_url = 'registration_success.php?user_id=' . $response['user_id'] . 
                          '&username=' . urlencode($response['username']) . 
                          '&temp_password=' . urlencode($response['temp_password']);
            header("Location: " . $redirect_url);
            exit;
        }
    } else {
        $error = implode('<br>', $response['errors']);
    }
}



// Get current step from URL or registration object
$currentStep = isset($_GET['step']) ? intval($_GET['step']) : $registration->getCurrentStep();

// Ensure step is valid and accessible
if ($currentStep < 1 || $currentStep > 7 || !$registration->isStepAccessible($currentStep)) {
    $currentStep = $registration->getCurrentStep();
}

$registration->setCurrentStep($currentStep);
$cities = $registration->getCities();
$stepData = $registration->getStepData($currentStep);
$progressPercentage = $registration->getProgressPercentage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Multi-Step Registration - Gamified Loan System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .registration-container {
            max-width: 600px;
            margin: 30px auto;
            background: rgba(255, 255, 255, 0.95);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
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
            width: <?php echo $progressPercentage; ?>%;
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
        
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
            box-sizing: border-box;
        }
        
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-group.error input, .form-group.error select {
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
        <div class="registration-container">
            <h2 style="text-align: center; margin-bottom: 30px; color: #333;">
                Multi-Step Registration
            </h2>
            
            <!-- Progress Bar -->
            <div class="progress-bar">
                <div class="progress-fill"></div>
            </div>
            
            <!-- Step Indicator -->
            <div class="step-indicator">
                <div class="step <?php echo $currentStep == 1 ? 'active' : ($currentStep > 1 ? 'completed' : 'inactive'); ?>">
                    <div class="step-number">1</div>
                    <div class="step-title">Contact</div>
                </div>
                <div class="step <?php echo $currentStep == 2 ? 'active' : ($currentStep > 2 ? 'completed' : 'inactive'); ?>">
                    <div class="step-number">2</div>
                    <div class="step-title">Personal</div>
                </div>
                <div class="step <?php echo $currentStep == 3 ? 'active' : ($currentStep > 3 ? 'completed' : 'inactive'); ?>">
                    <div class="step-number">3</div>
                    <div class="step-title">Location</div>
                </div>
                <div class="step <?php echo $currentStep == 4 ? 'active' : ($currentStep > 4 ? 'completed' : 'inactive'); ?>">
                    <div class="step-number">4</div>
                    <div class="step-title">Contacts</div>
                </div>
                <div class="step <?php echo $currentStep == 5 ? 'active' : ($currentStep > 5 ? 'completed' : 'inactive'); ?>">
                    <div class="step-number">5</div>
                    <div class="step-title">Aadhaar</div>
                </div>
                <div class="step <?php echo $currentStep == 6 ? 'active' : ($currentStep > 6 ? 'completed' : 'inactive'); ?>">
                    <div class="step-number">6</div>
                    <div class="step-title">PAN & Salary</div>
                </div>
                <div class="step <?php echo $currentStep == 7 ? 'active' : ($currentStep > 7 ? 'completed' : 'inactive'); ?>">
                    <div class="step-number">7</div>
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
            
            <!-- Step Forms -->
            <form method="POST" id="registrationForm" enctype="multipart/form-data">
                <input type="hidden" name="step" value="<?php echo $currentStep; ?>">
                
                <?php if ($currentStep == 1): ?>
                    <!-- Step 1: Contact Information -->
                    <div class="form-group">
                        <label for="mobile_number">Mobile Number:</label>
                        <input type="tel" id="mobile_number" name="mobile_number" 
                               placeholder="Enter 10-digit mobile number"
                               value="<?php echo htmlspecialchars($stepData['mobile_number'] ?? ''); ?>" required>
                        <div class="error-message" id="mobile_number_error"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address:</label>
                        <input type="email" id="email" name="email" 
                               placeholder="Enter your email address"
                               value="<?php echo htmlspecialchars($stepData['email'] ?? ''); ?>" required>
                        <div class="error-message" id="email_error"></div>
                    </div>
                    
                <?php elseif ($currentStep == 2): ?>
                    <!-- Step 2: Personal Details -->
                    <div class="form-group">
                        <label for="full_name">Full Name:</label>
                        <input type="text" id="full_name" name="full_name" 
                               placeholder="Enter your full name"
                               value="<?php echo htmlspecialchars($stepData['full_name'] ?? ''); ?>" required>
                        <div class="error-message" id="full_name_error"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="gender">Gender:</label>
                        <select id="gender" name="gender" required>
                            <option value="">Select Gender</option>
                            <option value="Male" <?php echo ($stepData['gender'] ?? '') == 'Male' ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo ($stepData['gender'] ?? '') == 'Female' ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo ($stepData['gender'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                        <div class="error-message" id="gender_error"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="city_id">City:</label>
                        <select id="city_id" name="city_id" required>
                            <option value="">Select City</option>
                            <?php foreach ($cities as $city): ?>
                                <option value="<?php echo $city['id']; ?>" 
                                        <?php echo ($stepData['city_id'] ?? '') == $city['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($city['name'] . ', ' . $city['state']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="error-message" id="city_id_error"></div>
                    </div>
                    
                <?php elseif ($currentStep == 3): ?>
                    <!-- Step 3: Location Permission -->
                    <div class="permission-info">
                        <h4>📍 Location Permission Required</h4>
                        <p>We need access to your location for security purposes and to verify your identity. This helps us prevent fraud and ensure the safety of all users.</p>
                    </div>
                    
                    <div class="form-group">
                        <button type="button" class="btn btn-primary" id="requestLocation">
                            Grant Location Permission
                        </button>
                        <div class="error-message" id="location_error"></div>
                    </div>
                    
                    <input type="hidden" id="location_lat" name="location_lat" 
                           value="<?php echo htmlspecialchars($stepData['location_lat'] ?? ''); ?>">
                    <input type="hidden" id="location_lng" name="location_lng" 
                           value="<?php echo htmlspecialchars($stepData['location_lng'] ?? ''); ?>">
                    
                    <div id="locationStatus" style="margin-top: 15px;"></div>
                    
                <?php elseif ($currentStep == 4): ?>
                    <!-- Step 4: Contacts Permission -->
                    <div class="permission-info">
                        <h4>📱 Contacts Permission Required</h4>
                        <p>We need access to your contacts for verification purposes. This helps us verify your identity and prevent fraudulent applications. Your contact information will be kept secure and private.</p>
                    </div>
                    
                    <div class="form-group">
                        <button type="button" class="btn btn-primary" id="requestContacts">
                            Grant Contacts Permission
                        </button>
                        <div class="error-message" id="contacts_error"></div>
                    </div>
                    
                    <input type="hidden" id="contacts_data" name="contacts_data" 
                           value="<?php echo htmlspecialchars(is_array($stepData['contacts_data'] ?? '') ? json_encode($stepData['contacts_data']) : ($stepData['contacts_data'] ?? '')); ?>">
                    
                    <div id="contactsStatus" style="margin-top: 15px;"></div>
                    
                <?php elseif ($currentStep == 5): ?>
                    <!-- Step 5: Aadhaar Document Upload -->
                    <div class="permission-info">
                        <h4>📄 Aadhaar Document Upload</h4>
                        <p>Please upload a clear photo or scan of your Aadhaar card. This is required for identity verification and loan processing.</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="aadhaar_document">Aadhaar Card Document:</label>
                        <input type="file" id="aadhaar_document" name="aadhaar_document" 
                               accept="image/*,.pdf" required>
                        <div class="error-message" id="aadhaar_document_error"></div>
                        <small style="color: #666;">Accepted formats: JPG, PNG, PDF (Max 5MB)</small>
                    </div>
                    
                <?php elseif ($currentStep == 6): ?>
                    <!-- Step 6: PAN and Salary Slip Upload -->
                    <div class="permission-info">
                        <h4>📋 Income Documents Upload</h4>
                        <p>Please upload your PAN card and latest salary slip. These documents are required for income verification and loan eligibility assessment.</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="pan_document">PAN Card Document:</label>
                        <input type="file" id="pan_document" name="pan_document" 
                               accept="image/*,.pdf" required>
                        <div class="error-message" id="pan_document_error"></div>
                        <small style="color: #666;">Accepted formats: JPG, PNG, PDF (Max 5MB)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="salary_slip_document">Salary Slip Document:</label>
                        <input type="file" id="salary_slip_document" name="salary_slip_document" 
                               accept="image/*,.pdf" required>
                        <div class="error-message" id="salary_slip_document_error"></div>
                        <small style="color: #666;">Accepted formats: JPG, PNG, PDF (Max 5MB)</small>
                    </div>
                    
                <?php elseif ($currentStep == 7): ?>
                    <!-- Step 7: Selfie with Aadhaar Upload -->
                    <div class="permission-info">
                        <h4>🤳 Selfie with Aadhaar</h4>
                        <p>Please take a selfie while holding your Aadhaar card. Make sure both your face and the Aadhaar card are clearly visible. This is the final step for identity verification.</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="selfie_document">Selfie with Aadhaar:</label>
                        <input type="file" id="selfie_document" name="selfie_document" 
                               accept="image/*" capture="user" required>
                        <div class="error-message" id="selfie_document_error"></div>
                        <small style="color: #666;">Accepted formats: JPG, PNG (Max 3MB)</small>
                    </div>
                    
                <?php endif; ?>
                
                <!-- Navigation Buttons -->
                <div class="button-group">
                    <div>
                        <?php if ($currentStep > 1): ?>
                            <a href="register_multistep.php?step=<?php echo $currentStep - 1; ?>" class="btn btn-secondary">
                                ← Previous
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <button type="submit" class="btn btn-primary" id="nextBtn">
                            <?php echo $currentStep == 7 ? 'Complete Registration' : 'Next →'; ?>
                        </button>
                    </div>
                </div>
            </form>
            
            <div style="text-align: center; margin-top: 30px;">
                <p>Already have an account? <a href="login.php">Login here</a></p>
                <p><a href="index.php">Back to Home</a></p>
            </div>
        </div>
    </div>
    
    <script src="assets/js/multistep-registration.js"></script>
</body>
</html>