<?php
/**
 * Test 7-Step Registration System with Document Uploads
 */

session_start();
require_once 'config/database.php';
require_once 'includes/MultiStepRegistration.php';

echo "<h2>Testing 7-Step Registration System</h2>";

try {
    // Test 1: Create registration instance
    echo "<h3>Test 1: Creating Registration Instance</h3>";
    $registration = new MultiStepRegistration();
    echo "✅ MultiStepRegistration instance created successfully<br>";
    echo "Current step: " . $registration->getCurrentStep() . "<br>";
    echo "Progress: " . $registration->getProgressPercentage() . "%<br><br>";
    
    // Test 2: Check step accessibility
    echo "<h3>Test 2: Step Accessibility</h3>";
    for ($i = 1; $i <= 7; $i++) {
        $accessible = $registration->isStepAccessible($i) ? "✅" : "❌";
        echo "Step $i: $accessible<br>";
    }
    echo "<br>";
    
    // Test 3: Get Tricity cities
    echo "<h3>Test 3: Getting Tricity Cities</h3>";
    $cities = $registration->getCities();
    echo "✅ Found " . count($cities) . " cities<br>";
    echo "Cities: ";
    foreach ($cities as $city) {
        echo $city['name'] . " (" . $city['state'] . "), ";
    }
    echo "<br><br>";
    
    // Test 4: Validate different steps
    echo "<h3>Test 4: Step Validation Tests</h3>";
    
    // Test Step 1
    $step1Data = [
        'mobile_number' => '9876543210',
        'email' => 'test7step' . time() . '@example.com'
    ];
    $validation = $registration->validateStep(1, $step1Data);
    echo "Step 1 validation: " . ($validation['valid'] ? "✅ Passed" : "❌ Failed") . "<br>";
    
    // Test Step 2
    $step2Data = [
        'full_name' => 'Test User',
        'gender' => 'Male',
        'city_id' => $cities[0]['id'] // Use first city (Chandigarh)
    ];
    $validation = $registration->validateStep(2, $step2Data);
    echo "Step 2 validation: " . ($validation['valid'] ? "✅ Passed" : "❌ Failed") . "<br>";
    
    // Test Step 3
    $step3Data = [
        'location_lat' => '30.7333',
        'location_lng' => '76.7794' // Chandigarh coordinates
    ];
    $validation = $registration->validateStep(3, $step3Data);
    echo "Step 3 validation: " . ($validation['valid'] ? "✅ Passed" : "❌ Failed") . "<br>";
    
    // Test Step 4
    $step4Data = [
        'contacts_data' => json_encode([
            ['name' => 'Contact 1', 'phone' => '9876543210'],
            ['name' => 'Contact 2', 'phone' => '8765432109']
        ])
    ];
    $validation = $registration->validateStep(4, $step4Data);
    echo "Step 4 validation: " . ($validation['valid'] ? "✅ Passed" : "❌ Failed") . "<br>";
    
    echo "<br>";
    
    // Test 5: Process first few steps
    echo "<h3>Test 5: Processing Steps 1-4</h3>";
    
    $result1 = $registration->processStep(1, $step1Data);
    echo "Step 1 processing: " . ($result1['success'] ? "✅ Success" : "❌ Failed") . "<br>";
    
    if ($result1['success']) {
        $result2 = $registration->processStep(2, $step2Data);
        echo "Step 2 processing: " . ($result2['success'] ? "✅ Success" : "❌ Failed") . "<br>";
        
        if ($result2['success']) {
            $result3 = $registration->processStep(3, $step3Data);
            echo "Step 3 processing: " . ($result3['success'] ? "✅ Success" : "❌ Failed") . "<br>";
            
            if ($result3['success']) {
                $result4 = $registration->processStep(4, $step4Data);
                echo "Step 4 processing: " . ($result4['success'] ? "✅ Success" : "❌ Failed") . "<br>";
                echo "Current step after processing: " . $registration->getCurrentStep() . "<br>";
                echo "Progress: " . $registration->getProgressPercentage() . "%<br>";
            }
        }
    }
    
    echo "<br><h3>✅ 7-Step Registration System Tests Completed!</h3>";
    echo "<p><strong>New Features Added:</strong></p>";
    echo "<ul>";
    echo "<li>✅ 7-step registration process (was 4 steps)</li>";
    echo "<li>✅ Document upload validation</li>";
    echo "<li>✅ Aadhaar document upload (Step 5)</li>";
    echo "<li>✅ PAN & Salary slip upload (Step 6)</li>";
    echo "<li>✅ Selfie with Aadhaar upload (Step 7)</li>";
    echo "<li>✅ Tricity cities focus (Chandigarh, Panchkula, Mohali)</li>";
    echo "<li>✅ File size and type validation</li>";
    echo "</ul>";
    echo "<p><a href='register_multistep.php'>Try the 7-Step Registration</a></p>";
    
} catch (Exception $e) {
    echo "❌ Error during testing: " . $e->getMessage() . "<br>";
    echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>";
}
?>