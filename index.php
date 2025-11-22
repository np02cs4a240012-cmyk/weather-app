<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

// Database connection details
$serverName = "localhost";
$userName = "root";
$password = "";
$databaseName = "2weatherrapp"; 
$apiKey = "e823acb3279f2063030999143a3a4089"; // OpenWeatherMap API key
$cacheExpiry = 10 * 60; // 10 minutes cache expiry

// Connect to MySQL database
$conn = mysqli_connect($serverName, $userName, $password, $databaseName);

if (!$conn) {
    die(json_encode(["error" => "Database connection failed: " . mysqli_connect_error()])); 
}

// Get city name from request, default to Kathmandu
$cityName = isset($_GET['q']) && !empty($_GET['q']) ? trim($_GET['q']) : "Kathmandu"; // Corrected line 26

// Check for cached weather data in the database
$sql = "SELECT * FROM 2weatherrapp WHERE city = ? ORDER BY created_at DESC LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die(json_encode(["error" => "Error preparing query: " . mysqli_error($conn)]));
}

mysqli_stmt_bind_param($stmt, "s", $cityName);
$execResult = mysqli_stmt_execute($stmt);

if (!$execResult) {
    die(json_encode(["error" => "Query execution failed: " . mysqli_error($conn)]));
}

$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

// Debugging the database response
if ($row) {
    echo "Cache Found:<br>";
    echo "City: " . $row['city'] . "<br>";
    echo "Temperature: " . $row['temperature'] . "<br>";
    echo "Created At: " . $row['created_at'] . "<br>";
} else {
    echo "No cache found for city: $cityName<br>";
}

// If cached data is valid, return it
if ($row && (time() - strtotime($row['created_at']) < $cacheExpiry)) {
    echo json_encode([
        'temp' => $row['temperature'],
        'description' => $row['description'],
        'humidity' => $row['humidity'],
        'wind_speed' => $row['wind_speed'],
        'city' => $cityName,
        'timestamp' => $row['created_at'],
        'source' => 'cache' // Indicate that data is from cache
    ]);
} else {
    // Fetch new data from OpenWeatherMap API
    $apiUrl = "https://api.openweathermap.org/data/2.5/weather?q=" . urlencode($cityName) . "&appid=" . $apiKey . "&units=metric";
    $weatherResponse = file_get_contents($apiUrl);

    if ($weatherResponse === false) {
        die(json_encode(["error" => "Failed to fetch data from API."]));
    }

    $weatherData = json_decode($weatherResponse, true);

    // Debugging the API response
    echo "<pre>";
    print_r($weatherData); // This will display the full API response
    echo "</pre>";

    if (!$weatherData || !isset($weatherData['main'])) {
        die(json_encode(["error" => "Invalid response from API."]));
    }

    // Extract necessary data
    $temperature = $weatherData['main']['temp'];
    $description = $weatherData['weather'][0]['description'];
    $humidity = $weatherData['main']['humidity'];
    $windSpeed = $weatherData['wind']['speed'];
    $timestamp = date("Y-m-d H:i:s");

    // Store new data in the database
    $insertSql = "INSERT INTO 2weatherrapp (city, temperature, description, humidity, wind_speed, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?)";
    $insertStmt = mysqli_prepare($conn, $insertSql);

    if ($insertStmt) {
        mysqli_stmt_bind_param($insertStmt, "sdsids", $cityName, $temperature, $description, $humidity, $windSpeed, $timestamp);

        if (!mysqli_stmt_execute($insertStmt)) {
            die(json_encode(["error" => "Insert failed: " . mysqli_error($conn)]));
        } else {
            echo "Data inserted successfully.<br>";  // Debugging statement
        }
        mysqli_stmt_close($insertStmt);
    } else {
        die(json_encode(["error" => "Query preparation failed: " . mysqli_error($conn)]));
    }

    // Return the new data
    echo json_encode([
        'temp' => $temperature,
        'description' => $description,
        'humidity' => $humidity,
        'wind_speed' => $windSpeed,
        'city' => $cityName,
        'timestamp' => $timestamp,
        'source' => 'api' // Indicate that data is from API
    ]);
}

// Close database connections
mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
