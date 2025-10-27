<?php

// Test script to check if races API is working
$baseUrl = 'http://localhost:8000/api';

// Test data for creating a race
$raceData = [
    'name' => 'سباق تجريبي',
    'description' => 'سباق تجريبي لاختبار النظام',
    'organizer_id' => 1,
    'type' => 'club',
    'race_date' => date('Y-m-d H:i:s', strtotime('+7 days')),
    'registration_deadline' => date('Y-m-d H:i:s', strtotime('+5 days')),
    'release_point_name' => 'الرياض',
    'release_point_latitude' => 24.7136,
    'release_point_longitude' => 46.6753,
    'destination_name' => 'جدة',
    'destination_latitude' => 21.4858,
    'destination_longitude' => 39.1925,
    'distance' => 500000, // 500km in meters
    'entry_fee' => 100,
    'max_participants' => 50,
    'weather_condition' => 'sunny',
    'temperature' => 25,
    'humidity' => 60,
    'wind_speed' => 10,
    'wind_direction' => 'north',
    'visibility' => 10000,
    'weather_description' => 'طقس مشمس',
];

echo "🧪 Testing Races API Integration\n";
echo "================================\n\n";

// Test 1: Check if races table exists and has data
echo "1. Checking races table...\n";
$pdo = new PDO('mysql:host=localhost;dbname=wings_db', 'root', '');
$stmt = $pdo->query("SELECT COUNT(*) as count FROM races");
$count = $stmt->fetch()['count'];
echo "   Races in database: $count\n";

if ($count == 0) {
    echo "   ⚠️  No races found. Creating sample race...\n";
    
    // Create a sample race
    $stmt = $pdo->prepare("
        INSERT INTO races (
            name, description, organizer_id, type, status, race_date, 
            registration_deadline, release_point_name, release_point_latitude, 
            release_point_longitude, destination_name, destination_latitude, 
            destination_longitude, distance, entry_fee, max_participants,
            weather_condition, temperature, humidity, wind_speed, 
            wind_direction, visibility, weather_description, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
    ");
    
    $result = $stmt->execute([
        $raceData['name'],
        $raceData['description'],
        $raceData['organizer_id'],
        $raceData['type'],
        'upcoming',
        $raceData['race_date'],
        $raceData['registration_deadline'],
        $raceData['release_point_name'],
        $raceData['release_point_latitude'],
        $raceData['release_point_longitude'],
        $raceData['destination_name'],
        $raceData['destination_latitude'],
        $raceData['destination_longitude'],
        $raceData['distance'],
        $raceData['entry_fee'],
        $raceData['max_participants'],
        $raceData['weather_condition'],
        $raceData['temperature'],
        $raceData['humidity'],
        $raceData['wind_speed'],
        $raceData['wind_direction'],
        $raceData['visibility'],
        $raceData['weather_description']
    ]);
    
    if ($result) {
        echo "   ✅ Sample race created successfully\n";
    } else {
        echo "   ❌ Failed to create sample race\n";
    }
}

echo "\n";

// Test 2: Test GET /api/races endpoint
echo "2. Testing GET /api/races endpoint...\n";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "$baseUrl/races");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Accept: application/json',
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "   HTTP Status: $httpCode\n";
if ($httpCode == 200) {
    $data = json_decode($response, true);
    if (isset($data['success']) && $data['success']) {
        $races = $data['data']['data'] ?? [];
        echo "   ✅ API working! Found " . count($races) . " races\n";
        
        if (count($races) > 0) {
            echo "   Sample race data:\n";
            $race = $races[0];
            echo "   - Name: " . ($race['name'] ?? 'N/A') . "\n";
            echo "   - Status: " . ($race['status'] ?? 'N/A') . "\n";
            echo "   - Date: " . ($race['race_date'] ?? 'N/A') . "\n";
            echo "   - Distance: " . ($race['distance'] ?? 'N/A') . " meters\n";
        }
    } else {
        echo "   ❌ API returned error: " . ($data['message'] ?? 'Unknown error') . "\n";
    }
} else {
    echo "   ❌ API request failed with status $httpCode\n";
    echo "   Response: $response\n";
}

echo "\n";

// Test 3: Test with authentication (if we have a user)
echo "3. Testing authenticated request...\n";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "$baseUrl/races");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Accept: application/json',
    'Content-Type: application/json',
    'Authorization: Bearer test_token' // This will fail, but we'll see the response
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "   HTTP Status: $httpCode\n";
if ($httpCode == 401) {
    echo "   ✅ Authentication is working (401 Unauthorized as expected)\n";
} else {
    echo "   Response: $response\n";
}

echo "\n";
echo "🎯 Test completed!\n";
echo "If you see races in the database and the API returns 200, the backend is working.\n";
echo "If the Flutter app still shows static data, the issue is in the Flutter integration.\n";


