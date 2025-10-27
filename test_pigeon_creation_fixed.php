<?php
// Test pigeon creation API with correct data
$baseUrl = 'http://10.0.2.2:8000/api';

// Test data with correct breed format
$pigeonData = [
    'name' => 'Test Pigeon',
    'ring_number' => 'TEST123',
    'gender' => 'female',
    'breed' => 'homing_pigeon', // Correct format
    'color' => 'أحمر',
    'birth_date' => '2025-09-25', // Today's date should work now
];

// First, try to login to get a token
$loginData = [
    'email' => 'test@example.com',
    'password' => 'password123',
];

echo "🔍 Testing Pigeon Creation API (Fixed)\n";
echo "=====================================\n\n";

// Login
echo "1. Attempting login...\n";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $baseUrl . '/auth/login');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($loginData));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Accept: application/json',
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "   Status: $httpCode\n";

if ($httpCode === 200) {
    $loginResult = json_decode($response, true);
    if (isset($loginResult['access_token'])) {
        $token = $loginResult['access_token'];
        echo "   ✅ Login successful! Token: " . substr($token, 0, 20) . "...\n\n";
        
        // Test pigeon creation
        echo "2. Testing pigeon creation...\n";
        echo "   Data: " . json_encode($pigeonData, JSON_PRETTY_PRINT) . "\n";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $baseUrl . '/pigeons');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($pigeonData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $token,
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        echo "   Status: $httpCode\n";
        echo "   Response: $response\n";
        
        if ($httpCode === 201 || $httpCode === 200) {
            echo "   ✅ Pigeon creation successful!\n";
        } else {
            echo "   ❌ Pigeon creation failed!\n";
        }
    } else {
        echo "   ❌ No access token in response\n";
        echo "   Response: $response\n";
    }
} else {
    echo "   ❌ Login failed!\n";
    echo "   Response: $response\n";
}

echo "\n=====================================\n";
echo "Test completed.\n";
?>


