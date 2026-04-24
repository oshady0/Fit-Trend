<?php
session_start();
header('Content-Type: application/json');

// Enable error logging, disable display to prevent HTML output
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', 'C:\xampp\htdocs\Archive\Backend\php_errors.log');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'User not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$conn = new mysqli('localhost', 'root', '', 'fit_trend');
if ($conn->connect_error) {
    error_log('Connection failed: ' . $conn->connect_error);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

// Generate unique order ID
$order_id = uniqid('ORD_');
$order_date = date('Y-m-d H:i:s');
$total = 0;

// Fetch cart items from all three product tables
try {
    $stmt = $conn->prepare("
        SELECT 
            ci.cart_id, 
            ci.product_id, 
            ci.quantity, 
            COALESCE(p.price, pm.price, pw.price) AS price, 
            COALESCE(p.name, pm.name, pw.name) AS name
        FROM cart_items ci
        LEFT JOIN products p ON ci.product_id = p.product_id AND ci.product_id BETWEEN 1 AND 5
        LEFT JOIN products_men pm ON ci.product_id = pm.product_id AND ci.product_id BETWEEN 6 AND 18
        LEFT JOIN products_women pw ON ci.product_id = pw.product_id AND ci.product_id BETWEEN 19 AND 30
        WHERE ci.user_id = ?
    ");
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    $stmt->bind_param("i", $user_id);
    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }
    $result = $stmt->get_result();
    $items = [];
    while ($row = $result->fetch_assoc()) {
        if ($row['price'] === null || $row['name'] === null) {
            throw new Exception('Invalid product data for product_id: ' . $row['product_id']);
        }
        $items[] = $row;
        $total += $row['price'] * $row['quantity'];
    }
    $stmt->close();

    if (empty($items)) {
        echo json_encode(['status' => 'error', 'message' => 'Cart is empty']);
        $conn->close();
        exit;
    }

    // Start transaction
    $conn->begin_transaction();

    // Insert into order_history
    $stmt = $conn->prepare("
        INSERT INTO order_history (order_id, user_id, order_date, total)
        VALUES (?, ?, ?, ?)
    ");
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    $stmt->bind_param("sisd", $order_id, $user_id, $order_date, $total);
    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }
    $stmt->close();

    // Insert order items
    $stmt = $conn->prepare("
        INSERT INTO order_items (order_id, product_id, quantity, price, product_name)
        VALUES (?, ?, ?, ?, ?)
    ");
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    foreach ($items as $item) {
        $stmt->bind_param("siids", $order_id, $item['product_id'], $item['quantity'], $item['price'], $item['name']);
        if (!$stmt->execute()) {
            throw new Exception('Execute failed: ' . $stmt->error);
        }
    }
    $stmt->close();

    // Clear cart
    $stmt = $conn->prepare("DELETE FROM cart_items WHERE user_id = ?");
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    $stmt->bind_param("i", $user_id);
    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }
    $stmt->close();

    // Commit transaction
    $conn->commit();
    echo json_encode(['status' => 'success', 'order_id' => $order_id]);
} catch (Exception $e) {
    error_log('Checkout error: ' . $e->getMessage());
    $conn->rollback();
    echo json_encode(['status' => 'error', 'message' => 'Checkout failed: ' . $e->getMessage()]);
}

$conn->close();
?>