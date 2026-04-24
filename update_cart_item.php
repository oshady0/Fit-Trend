<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

session_start();

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "fit_trend";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $user_id = $_SESSION['user_id'] ?? 0;
    if ($user_id === 0) {
        echo json_encode(['status' => 'error', 'message' => 'User not logged in']);
        exit;
    }

    $data = json_decode(file_get_contents("php://input"), true);
    $cart_id = $data['cart_id'] ?? 0;
    $quantity = $data['quantity'] ?? 0;

    if ($cart_id <= 0 || $quantity < 1) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid cart ID or quantity']);
        exit;
    }

    $stmt = $conn->prepare("UPDATE cart_items SET quantity = :quantity WHERE cart_id = :cart_id AND user_id = :user_id");
    $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
    $stmt->bindParam(':cart_id', $cart_id, PDO::PARAM_INT);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        echo json_encode(['status' => 'success', 'message' => 'Quantity updated']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'No item found or no update needed']);
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
}
$conn = null;
?>