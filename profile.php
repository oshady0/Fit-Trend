<?php
ob_start();

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');
error_reporting(E_ALL);

header('Content-Type: application/json');

// Enable MySQLi exceptions
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!function_exists('mysqli_connect')) {
    error_log("MySQLi extension not enabled");
    echo json_encode(['status' => 'error', 'message' => 'Server configuration error']);
    exit();
}

$servername = "localhost";
$username = "root"; // Update with your MySQL username
$password = "";     // Update with your MySQL password
$dbname = "fit_trend";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    $conn->set_charset("utf8mb4");

    // Check if table exists
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result->num_rows === 0) {
        error_log("Table 'users' does not exist");
        echo json_encode(['status' => 'error', 'message' => 'Database table not found']);
        exit();
    }

    // Start session
    session_start();

    // Only accept POST requests
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
        exit();
    }

    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
        exit();
    }

    $user_id = $_SESSION['user_id'];
    $action = $_POST['action'] ?? '';

    if ($action === 'fetch') {
        // Fetch user details
        $stmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            echo json_encode(['status' => 'success', 'data' => $user]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'User not found']);
        }
        $stmt->close();
    } elseif ($action === 'update') {
        // Update user details
        $name = trim(filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING));
        $email = trim(filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL));

        if (!$name || !$email) {
            error_log("Update failed: Missing or invalid fields");
            echo json_encode(['status' => 'error', 'message' => 'All fields are required and must be valid']);
            exit();
        }

        // Validate input lengths
        if (mb_strlen($name) > 255 || mb_strlen($email) > 255) {
            error_log("Update failed: Input fields too long");
            echo json_encode(['status' => 'error', 'message' => 'Name and email must not exceed 255 characters']);
            exit();
        }

        // Check if email is already taken by another user
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->bind_param("si", $email, $user_id);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            echo json_encode(['status' => 'error', 'message' => 'Email already in use']);
            $stmt->close();
            exit();
        }
        $stmt->close();

        // Update user
        $stmt = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
        $stmt->bind_param("ssi", $name, $email, $user_id);
        if ($stmt->execute()) {
            $_SESSION['user_name'] = $name;
            echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully']);
        } else {
            error_log("Execute failed (update user): " . $stmt->error);
            echo json_encode(['status' => 'error', 'message' => 'Update failed']);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
    }

    $conn->close();
} catch (mysqli_sql_exception $e) {
    error_log("MySQLi Exception: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database error occurred']);
} catch (Exception $e) {
    error_log("Unexpected error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Unexpected error']);
}

exit();
?>