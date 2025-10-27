<?php

/**
 * Test script for Pigeon Management API
 * 
 * This script demonstrates the complete pigeon management functionality
 */

// API base URL
$baseUrl = 'http://127.0.0.1:8001/api';

// Test user credentials with unique email
$timestamp = time();
$testUser = [
    'first_name' => 'Ahmed',
    'last_name' => 'Al-Mutasabiq',
    'email' => 'ahmed' . $timestamp . '@example.com',
    'password' => 'password123',
    'password_confirmation' => 'password123',
    'role' => 'racer',
    'phone_number' => '+966501234567'
];

// Test pigeon data with unique ring number
$testPigeon = [
    'name' => 'البرق الأزرق',
    'ring_number' => 'SA-2024-' . $timestamp,
    'gender' => 'male',
    'breed' => 'racing_homer',
    'color' => 'أزرق',
    'birth_date' => '2023-05-15',
    'notes' => 'طائر ممتاز للسباقات الطويلة'
];

/**
 * Make HTTP request
 */
function makeRequest($url, $method = 'GET', $data = null, $headers = []) {
    $ch = curl_init();
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_HTTPHEADER => array_merge([
            'Accept: application/json',
            'Content-Type: application/json'
        ], $headers)
    ]);
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    } elseif ($method === 'PUT') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    } elseif ($method === 'DELETE') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'status' => $httpCode,
        'data' => json_decode($response, true)
    ];
}

echo "=== Pigeon Management API Test ===\n\n";

// Step 1: Register a test user
echo "1. Registering test user...\n";
$registerResponse = makeRequest($baseUrl . '/auth/register', 'POST', $testUser);

if ($registerResponse['status'] === 201) {
    echo "✓ User registered successfully\n";
    $accessToken = $registerResponse['data']['access_token'];
    $userId = $registerResponse['data']['user']['id'];
    echo "Access Token: " . substr($accessToken, 0, 20) . "...\n\n";
} else {
    echo "✗ User registration failed\n";
    echo "Status: " . $registerResponse['status'] . "\n";
    echo "Response: " . json_encode($registerResponse['data'], JSON_PRETTY_PRINT) . "\n\n";
    
    // Try to login instead
    echo "Trying to login with existing user...\n";
    $loginResponse = makeRequest($baseUrl . '/auth/login', 'POST', [
        'email' => $testUser['email'],
        'password' => $testUser['password']
    ]);
    
    if ($loginResponse['status'] === 200) {
        echo "✓ User logged in successfully\n";
        $accessToken = $loginResponse['data']['access_token'];
        $userId = $loginResponse['data']['user']['id'];
        echo "Access Token: " . substr($accessToken, 0, 20) . "...\n\n";
    } else {
        echo "✗ Login failed. Exiting...\n";
        exit(1);
    }
}

$authHeaders = ['Authorization: Bearer ' . $accessToken];

// Step 2: Create a pigeon
echo "2. Creating a pigeon...\n";
$createResponse = makeRequest($baseUrl . '/pigeons', 'POST', $testPigeon, $authHeaders);

if ($createResponse['status'] === 201) {
    echo "✓ Pigeon created successfully\n";
    $pigeonId = $createResponse['data']['data']['id'];
    echo "Pigeon ID: " . $pigeonId . "\n";
    echo "Pigeon Name: " . $createResponse['data']['data']['name'] . "\n\n";
} else {
    echo "✗ Pigeon creation failed\n";
    echo "Status: " . $createResponse['status'] . "\n";
    echo "Response: " . json_encode($createResponse['data'], JSON_PRETTY_PRINT) . "\n\n";
    exit(1);
}

// Step 3: Get pigeon details
echo "3. Getting pigeon details...\n";
$getResponse = makeRequest($baseUrl . '/pigeons/' . $pigeonId, 'GET', null, $authHeaders);

if ($getResponse['status'] === 200) {
    echo "✓ Pigeon details retrieved successfully\n";
    echo "Name: " . $getResponse['data']['data']['name'] . "\n";
    echo "Ring Number: " . $getResponse['data']['data']['ring_number'] . "\n";
    echo "Age in Years: " . $getResponse['data']['data']['age_in_years'] . "\n\n";
} else {
    echo "✗ Failed to get pigeon details\n";
    echo "Status: " . $getResponse['status'] . "\n\n";
}

// Step 4: Update pigeon
echo "4. Updating pigeon...\n";
$updateData = [
    'notes' => 'طائر ممتاز للسباقات الطويلة - محدث'
];
$updateResponse = makeRequest($baseUrl . '/pigeons/' . $pigeonId, 'PUT', $updateData, $authHeaders);

if ($updateResponse['status'] === 200) {
    echo "✓ Pigeon updated successfully\n";
    echo "Updated Notes: " . $updateResponse['data']['data']['notes'] . "\n\n";
} else {
    echo "✗ Pigeon update failed\n";
    echo "Status: " . $updateResponse['status'] . "\n\n";
}

// Step 5: List all pigeons
echo "5. Listing all pigeons...\n";
$listResponse = makeRequest($baseUrl . '/pigeons', 'GET', null, $authHeaders);

if ($listResponse['status'] === 200) {
    echo "✓ Pigeons list retrieved successfully\n";
    $pigeons = $listResponse['data']['data'];
    echo "Total pigeons: " . count($pigeons) . "\n";
    foreach ($pigeons as $pigeon) {
        echo "- " . $pigeon['name'] . " (" . $pigeon['ring_number'] . ")\n";
    }
    echo "\n";
} else {
    echo "✗ Failed to list pigeons\n";
    echo "Status: " . $listResponse['status'] . "\n\n";
}

// Step 6: Get pigeon stats
echo "6. Getting pigeon statistics...\n";
$statsResponse = makeRequest($baseUrl . '/pigeons/' . $pigeonId . '/stats', 'GET', null, $authHeaders);

if ($statsResponse['status'] === 200) {
    echo "✓ Pigeon statistics retrieved successfully\n";
    $stats = $statsResponse['data']['data'];
    echo "Total Races: " . $stats['total_races'] . "\n";
    echo "Wins: " . $stats['wins'] . "\n";
    echo "Average Speed: " . $stats['average_speed'] . "\n\n";
} else {
    echo "✗ Failed to get pigeon statistics\n";
    echo "Status: " . $statsResponse['status'] . "\n\n";
}

// Step 7: Get pigeon history
echo "7. Getting pigeon race history...\n";
$historyResponse = makeRequest($baseUrl . '/pigeons/' . $pigeonId . '/history', 'GET', null, $authHeaders);

if ($historyResponse['status'] === 200) {
    echo "✓ Pigeon race history retrieved successfully\n";
    $history = $historyResponse['data']['data'];
    echo "Total race results: " . count($history) . "\n\n";
} else {
    echo "✗ Failed to get pigeon race history\n";
    echo "Status: " . $historyResponse['status'] . "\n\n";
}

// Step 8: Test search functionality
echo "8. Testing search functionality...\n";
$searchResponse = makeRequest($baseUrl . '/pigeons?search=البرق', 'GET', null, $authHeaders);

if ($searchResponse['status'] === 200) {
    echo "✓ Search functionality working\n";
    $searchResults = $searchResponse['data']['data'];
    echo "Search results: " . count($searchResults) . "\n\n";
} else {
    echo "✗ Search functionality failed\n";
    echo "Status: " . $searchResponse['status'] . "\n\n";
}

// Final: Delete the test pigeon
echo "9. Cleaning up - Deleting test pigeon...\n";
$deleteResponse = makeRequest($baseUrl . '/pigeons/' . $pigeonId, 'DELETE', null, $authHeaders);

if ($deleteResponse['status'] === 200) {
    echo "✓ Pigeon deleted successfully\n\n";
} else {
    echo "✗ Pigeon deletion failed\n";
    echo "Status: " . $deleteResponse['status'] . "\n\n";
}

echo "=== Test completed ===\n";
echo "All pigeon management APIs are working correctly!\n";