<?php
// Prevent warnings from being output
ob_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

$host = 'localhost'; 
$user = 'root';
$password = ''; 
$dbname = 'fit_trend';


try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    ob_end_clean(); // Clear any warning output
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

// Create uploads directory if it doesn't exist
$uploadDir = 'uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Handle requests
$method = $_SERVER['REQUEST_METHOD'];
$request = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/'));

// Fetch order history
if ($method === 'GET' && $request[0] === 'orders') {
    try {
        $stmt = $pdo->query("
            SELECT o.id, o.order_id, u.name AS user_name, o.order_date, o.total
            FROM order_history o
            JOIN users u ON o.user_id = u.id
        ");
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ob_end_clean();
        echo json_encode(['status' => 'success', 'data' => $orders]);
    } catch (PDOException $e) {
        ob_end_clean();
        echo json_encode(['status' => 'error', 'message' => 'Failed to fetch orders: ' . $e->getMessage()]);
    }
}

// Fetch users
elseif ($method === 'GET' && $request[0] === 'users') {
    try {
        $stmt = $pdo->query("SELECT id, name, email FROM users");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ob_end_clean();
        echo json_encode(['status' => 'success', 'data' => $users]);
    } catch (PDOException $e) {
        ob_end_clean();
        echo json_encode(['status' => 'error', 'message' => 'Failed to fetch users: ' . $e->getMessage()]);
    }
}

// Fetch all products
elseif ($method === 'GET' && $request[0] === 'products') {
    try {
        $men = $pdo->query('SELECT product_id AS id, "Men" AS category, name, price, image FROM products_men')->fetchAll(PDO::FETCH_ASSOC);
        $women = $pdo->query('SELECT product_id AS id, "Women" AS category, name, price, image FROM products_women')->fetchAll(PDO::FETCH_ASSOC);
        $products = array_merge($men, $women);
        ob_end_clean();
        echo json_encode(['status' => 'success', 'data' => $products]);
    } catch (PDOException $e) {
        ob_end_clean();
        echo json_encode(['status' => 'error', 'message' => 'Failed to fetch products: ' . $e->getMessage()]);
    }
}

// Add product
elseif ($method === 'POST' && $request[0] === 'products') {
    $category = $_POST['category'] ?? '';
    $name = $_POST['name'] ?? '';
    $price = $_POST['price'] ?? '';

    if (empty($name) || empty($price) || empty($_FILES['image'])) {
        ob_end_clean();
        echo json_encode(['status' => 'error', 'message' => 'All fields are required']);
        exit;
    }

    // Handle image upload
    $image = $_FILES['image'];
    $imageName = time() . '.' . pathinfo($image['name'], PATHINFO_EXTENSION);
    $imagePath = $uploadDir . $imageName;

    if (!move_uploaded_file($image['tmp_name'], $imagePath)) {
        ob_end_clean();
        echo json_encode(['status' => 'error', 'message' => 'Failed to upload image']);
        exit;
    }

    try {
        $table = $category === 'Men' ? 'products_men' : 'products_women';
        $stmt = $pdo->prepare("INSERT INTO $table (name, price, image, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$name, $price, '/uploads/' . $imageName]);
        $id = $pdo->lastInsertId();
        ob_end_clean();
        echo json_encode([
            'status' => 'success',
            'data' => [
                'id' => $id,
                'category' => $category,
                'name' => $name,
                'price' => $price,
                'image' => '/uploads/' . $imageName
            ]
        ]);
    } catch (PDOException $e) {
        ob_end_clean();
        echo json_encode(['status' => 'error', 'message' => 'Failed to add product: ' . $e->getMessage()]);
    }
}

// Delete product
elseif ($method === 'DELETE' && $request[0] === 'products' && isset($request[1], $request[2])) {
    $category = $request[1];
    $id = $request[2];
    $table = $category === 'Men' ? 'products_men' : 'products_women';

    try {
        $stmt = $pdo->prepare("DELETE FROM $table WHERE product_id = ?");
        $stmt->execute([$id]);
        if ($stmt->rowCount() > 0) {
            ob_end_clean();
            echo json_encode(['status' => 'success', 'data' => 'Product deleted']);
        } else {
            ob_end_clean();
            echo json_encode(['status' => 'error', 'message' => 'Product not found']);
        }
    } catch (PDOException $e) {
        ob_end_clean();
        echo json_encode(['status' => 'error', 'message' => 'Failed to delete product: ' . $e->getMessage()]);
    }
} else {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}
?>