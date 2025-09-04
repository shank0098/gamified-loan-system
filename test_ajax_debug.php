<?php
/**
 * Test AJAX debugging
 */
echo "Testing AJAX request simulation...\n\n";

// Simulate what the browser would send
$url = 'http://localhost/gamified-loan-system/admin/documents.php';
$postData = [
    'action' => 'verify_document',
    'document_id' => '1',
    'verification_status' => 'verified',
    'notes' => 'Test verification',
    'ajax' => '1'
];

echo "Sending POST request to: $url\n";
echo "POST data: " . json_encode($postData) . "\n\n";

// Use cURL to simulate the request
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-Requested-With: XMLHttpRequest',
    'Accept: application/json',
    'Content-Type: application/x-www-form-urlencoded'
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);

echo "HTTP Response Code: $httpCode\n";
echo "Content-Type: $contentType\n";
echo "Response Length: " . strlen($response) . " bytes\n\n";

if (strlen($response) < 500) {
    echo "Full Response:\n$response\n";
} else {
    echo "Response Preview (first 500 chars):\n" . substr($response, 0, 500) . "...\n";
}

curl_close($ch);

echo "\n=== TEST COMPLETE ===\n";
?>
