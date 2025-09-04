<?php
/**
 * Test Multi-Step Registration System
 */

session_start();
require_once 'config/database.php';
require_once 'includes/MultiStepRegistration.php';

echo "<h2>Testing Multi-Step Registration System</h2>";

try {
    // Test 1: Create registration instance
    echo "<h3>Test 1: Creating Registration Instance</h3>";
    $registration = new MultiStepRegistration();
    echo "✅ MultiStepRegistration instance created successfully<br>";
    echo "Current step: " . $registration->getCurrentStep() . "<br>";
    echo "Progress: " . $registration->getProgressPercentage() . "%<br><br>";
    
    // Test 2: Get cities
    echo "<h3>Test 2: Getting Cities</h3>";
    $cities = $registration->getCities();
    echo "✅ Found " . count($cities) . " cities<br>";
    echo "Sample cities: ";
    for ($i = 0; $i < min(3, count($cities)); $i++) {
        echo $cities[$i]['name'] . " (" . $cities[$i]['state'] . "), ";
    }
    echo "<br><br>";
    
    // Test 3: Validate Step 1 data
    echo "<h3>Test 3: Validating Step 1 Data</h3>";
    $step1Data = [
        'mobile_number' => '9876543210',
        'email' => 'test' . time() . '@example.com'
    ];
    
    $validation = $registration->validateStep(1, $step1Data);
    if ($validation['valid']) {
        echo "✅ Step 1 validation passed<br>";
    } else {
        echo "❌ Step 1 validation failed: " . implode(', ', $validation['errors']) . "<br>";
    }
    
    // Test 4: Process Step 1
    echo "<h3>Test 4: Processing Step 1</h3>";
    $result = $registration->processStep(1, $step1Data);
    if ($result['success']) {
        echo "✅ Step 1 processed successfully<br>";
        echo "Next step: " . $result['next_step'] . "<br>";
    } else {
        echo "❌ Step 1 processing failed: " . implode(', ', $result['errors']) . "<br>";
    }
    
    // Test 5: Check session data
    echo "<h3>Test 5: Checking Session Data</h3>";
    $savedData = $registration->getStepData(1);
    if (!empty($savedData)) {
        echo "✅ Step 1 data saved successfully<br>";
        echo "Saved mobile: " . $savedData['mobile_number'] . "<br>";
        echo "Saved email: " . $savedData['email'] . "<br>";
    } else {
        echo "❌ Step 1 data not saved<br>";
    }
    
    echo "<br><h3>✅ All tests completed!</h3>";
    echo "<p><a href='register_multistep.php'>Try the Multi-Step Registration</a></p>";
    
} catch (Exception $e) {
    echo "❌ Error during testing: " . $e->getMessage() . "<br>";
    echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>";
}
?>