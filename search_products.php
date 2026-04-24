<?php
header('Content-Type: application/json');

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "fit_trend";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get the search query from the request
    $searchQuery = isset($_GET['query']) ? trim($_GET['query']) : '';

    if (empty($searchQuery)) {
        echo json_encode(['status' => 'success', 'data' => []]);
        exit;
    }

    // Prepare the search query (using LIKE for partial matches)
    $searchTerm = '%' . $searchQuery . '%';
    $sql = "
        SELECT product_id, name, price, image, created_at FROM products WHERE name LIKE :searchTerm
        UNION
        SELECT product_id, name, price, image, created_at FROM products_men WHERE name LIKE :searchTerm
        UNION
        SELECT product_id, name, price, image, created_at FROM products_women WHERE name LIKE :searchTerm
        ORDER BY created_at DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':searchTerm', $searchTerm, PDO::PARAM_STR);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Return the results
    echo json_encode(['status' => 'success', 'data' => $products]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}

$conn = null;
?>