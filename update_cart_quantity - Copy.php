<?php
session_start();
header('Content-Type: application/json');

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'C:\xampp\htdocs\Archive\Backend\php_errors.log');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'User not logged in']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$cart_id = $data['cart_id'];
$quantity = $data['quantity'];

if ($quantity < 1) {
    echo json_encode(['status' => 'error', 'message' => 'Quantity must be at least 1']);
    exit;
}

$conn = new mysqli('localhost', 'root', '', 'fit_trend');
if ($conn->connect_error) {
    error_log('Connection failed: ' . $conn->connect_error);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

try {
    $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND user_id = ?");
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    $stmt->bind_param("iii", $quantity, $cart_id, $_SESSION['user_id']);
    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }
    $stmt->close();
    $conn->close();
    echo json_encode(['status' => 'success']);
} catch (Exception $e) {
    error_log('Update quantity error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Failed to update quantity: ' . $e->getMessage()]);
}
?>