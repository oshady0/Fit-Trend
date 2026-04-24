<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "fit_trend";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    session_start();
    $user_id = $_SESSION['user_id'] ?? 0;
    if ($user_id === 0) {
        echo json_encode(['status' => 'error', 'message' => 'User not logged in']);
        exit;
    }

    $stmt = $conn->prepare("
        SELECT 
            c.cart_id,
            c.product_id,
            c.quantity,
            COALESCE(p.name, pm.name, pw.name) AS name,
            COALESCE(p.price, pm.price, pw.price) AS price,
            COALESCE(p.image, pm.image, pw.image) AS image,
            CASE 
                WHEN p.product_id IS NOT NULL THEN 'products'
                WHEN pm.product_id IS NOT NULL THEN 'products_men'
                WHEN pw.product_id IS NOT NULL THEN 'products_women'
                ELSE 'unknown'
            END AS product_type
        FROM cart_items c
        LEFT JOIN products p ON c.product_id = p.product_id
        LEFT JOIN products_men pm ON c.product_id = pm.product_id
        LEFT JOIN products_women pw ON c.product_id = pw.product_id
        WHERE c.user_id = :user_id
    ");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($cart_items as &$item) {
        $item['price'] = (float)$item['price'];
    }

    echo json_encode(['status' => 'success', 'data' => $cart_items]);
} catch (PDOException $e) {
    error_log("PDO Error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
$conn = null;
?>