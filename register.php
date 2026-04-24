<?php
ob_start();

ini_set('display_errors', 0); // Don't show errors in response
ini_set('log_errors', 1);     // Log errors to file
ini_set('error_log', __DIR__ . '/php_errors.log'); // Error log file location
error_reporting(E_ALL);

header('Content-Type: application/json');

// Enable MySQLi exceptions for better error handling
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!function_exists('mysqli_connect')) {
    error_log("MySQLi extension not enabled");
    echo json_encode(['status' => 'error', 'message' => 'Server configuration error']);
    exit();
}

$servername = "localhost";
$username = "root"; // Update as needed
$password = "";     // Update as needed
$dbname = "fit_trend";

try {
    // Create connection
    $conn = new mysqli($servername, $username, $password, $dbname);
    $conn->set_charset("utf8mb4"); // Set charset

    // Check if 'users' table exists
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result->num_rows === 0) {
        error_log("Table 'users' does not exist");
        echo json_encode(['status' => 'error', 'message' => 'Database table not found']);
        exit();
    }

    // Only accept POST requests
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
        exit();
    }

    // Get and sanitize inputs
    $name = trim(filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING));
    $email = trim(filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL));
    $password = $_POST['password'] ?? '';

    // Validate presence of inputs
    if (!$name || !$email || empty($password)) {
        error_log("Registration failed: Missing or invalid fields");
        echo json_encode(['status' => 'error', 'message' => 'All fields are required and must be valid']);
        exit();
    }

    // Validate max length
    if (mb_strlen($name) > 255 || mb_strlen($email) > 255) {
        error_log("Registration failed: Input fields too long");
        echo json_encode(['status' => 'error', 'message' => 'Name and email must not exceed 255 characters']);
        exit();
    }

    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Email already registered']);
        $stmt->close();
        exit();
    }
    $stmt->close();

    // Hash password securely
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user
    $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $email, $hashed_password);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Registration successful']);
    } else {
        error_log("Execute failed (insert user): " . $stmt->error);
        echo json_encode(['status' => 'error', 'message' => 'Registration failed']);
    }

    $stmt->close();
    $conn->close();

} catch (mysqli_sql_exception $e) {
    // Log MySQLi errors
    error_log("MySQLi Exception: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database error occurred']);
} catch (Exception $e) {
    // Log unexpected errors
    error_log("Unexpected error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Unexpected error']);
}

exit();


