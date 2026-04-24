<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', 'path/to/php_errors.log'); // Adjust path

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

    error_log("Session ID: " . session_id());
    error_log("Session user_id: " . ($_SESSION['user_id'] ?? 'Not set'));

    $user_id = $_SESSION['user_id'] ?? 0;
    $data = json_decode(file_get_contents("php://input"), true);
    $product_id = $data['product_id'] ?? 0;
    $quantity = $data['quantity'] ?? 1;
    $product_type = $data['product_type'] ?? 'products';

    if ($user_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'User not logged in']);
        exit;
    }
    if ($product_id <= 0 || $quantity <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid product ID or quantity']);
        exit;
    }

    // Validate product_id
    $table = 'products';
    if ($product_type === 'products_men') {
        $table = 'products_men';
    } elseif ($product_type === 'products_women') {
        $table = 'products_women';
    }
    $stmt = $conn->prepare("SELECT product_id FROM $table WHERE product_id = :product_id");
    $stmt->bindParam(':product_id', $product_id);
    $stmt->execute();
    if (!$stmt->fetch()) {
        echo json_encode(['status' => 'error', 'message' => "Product ID $product_id not found in $table"]);
        exit;
    }

    // Check if the product is already in the cart
    $stmt = $conn->prepare("SELECT cart_id, quantity FROM cart_items WHERE user_id = :user_id AND product_id = :product_id");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':product_id', $product_id);
    $stmt->execute();
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        $new_quantity = $existing['quantity'] + $quantity;
        $stmt = $conn->prepare("UPDATE cart_items SET quantity = :quantity WHERE cart_id = :cart_id");
        $stmt->bindParam(':quantity', $new_quantity);
        $stmt->bindParam(':cart_id', $existing['cart_id']);
        $stmt->execute();
    } else {
        $stmt = $conn->prepare("INSERT INTO cart_items (user_id, product_id, quantity) VALUES (:user_id, :product_id, :quantity)");
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->bindParam(':quantity', $quantity);
        $stmt->execute();
    }

    echo json_encode(['status' => 'success', 'message' => 'Item added to cart']);
} catch (PDOException $e) {
    error_log("PDO Error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    error_log("General Error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
}
$conn = null;
?>