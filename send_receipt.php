<?php
// Enable full error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0); // Disabled for production
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// Load Composer autoloader
require 'C:\\xampp\\htdocs\\Archive\\Backend\\vendor\\autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    file_put_contents(__DIR__ . '/debug.log', "User not logged in\n", FILE_APPEND);
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'User not logged in']);
    exit;
}

// Get and validate input
$input = file_get_contents('php://input');
if (empty($input)) {
    file_put_contents(__DIR__ . '/debug.log', "No input data\n", FILE_APPEND);
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'No input data']);
    exit;
}

$data = json_decode($input, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    file_put_contents(__DIR__ . '/debug.log', "Invalid JSON: " . json_last_error_msg() . "\n", FILE_APPEND);
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON: ' . json_last_error_msg()]);
    exit;
}

// Validate required fields
if (empty($data['order_id']) || empty($data['email'])) {
    file_put_contents(__DIR__ . '/debug.log', "Missing required fields\n", FILE_APPEND);
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Order ID and email are required']);
    exit;
}

// Validate email format
if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || !preg_match('/@gmail\.com$/', $data['email'])) {
    file_put_contents(__DIR__ . '/debug.log', "Invalid Gmail address\n", FILE_APPEND);
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid Gmail address']);
    exit;
}

try {
    // Database connection
    $conn = new mysqli('localhost', 'root', '', 'fit_trend');
    if ($conn->connect_error) {
        file_put_contents(__DIR__ . '/debug.log', "DB connection failed: " . $conn->connect_error . "\n", FILE_APPEND);
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }

    // Verify order belongs to user
    $stmt = $conn->prepare("SELECT order_id, order_date, total FROM order_history WHERE order_id = ? AND user_id = ?");
    if (!$stmt) {
        file_put_contents(__DIR__ . '/debug.log', "Prepare failed: " . $conn->error . "\n", FILE_APPEND);
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("si", $data['order_id'], $_SESSION['user_id']);
    if (!$stmt->execute()) {
        file_put_contents(__DIR__ . '/debug.log', "Execute failed: " . $stmt->error . "\n", FILE_APPEND);
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        file_put_contents(__DIR__ . '/debug.log', "Order not found\n", FILE_APPEND);
        throw new Exception("Order not found or unauthorized");
    }
    
    $order = $result->fetch_assoc();
    $stmt->close();

    // Get order items
    $stmt = $conn->prepare("SELECT product_name, quantity, price FROM order_items WHERE order_id = ?");
    if (!$stmt) {
        file_put_contents(__DIR__ . '/debug.log', "Items prepare failed: " . $conn->error . "\n", FILE_APPEND);
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("s", $data['order_id']);
    if (!$stmt->execute()) {
        file_put_contents(__DIR__ . '/debug.log', "Items execute failed: " . $stmt->error . "\n", FILE_APPEND);
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $conn->close();

    // Create email content
    $email_body = '
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; color: #1D1616; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #1D1616; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; }
            table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            th { background: #D84040; color: white; padding: 10px; text-align: left; }
            td { padding: 10px; border-bottom: 1px solid #ddd; }
            .total { font-weight: bold; font-size: 1.2em; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Fit Trend - Order Receipt</h1>
            </div>
            <div class="content">
                <h2>Thank you for your order!</h2>
                <p>Order ID: ' . htmlspecialchars($order['order_id']) . '</p>
                <p>Order Date: ' . htmlspecialchars($order['order_date']) . '</p>
                
                <table>
                    <tr>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Total</th>
                    </tr>';
    
    foreach ($items as $item) {
        $email_body .= '
                    <tr>
                        <td>' . htmlspecialchars($item['product_name']) . '</td>
                        <td>' . htmlspecialchars($item['quantity']) . '</td>
                        <td>$' . number_format($item['price'], 2) . '</td>
                        <td>$' . number_format($item['price'] * $item['quantity'], 2) . '</td>
                    </tr>';
    }
    
    $email_body .= '
                    <tr class="total">
                        <td colspan="3">Total</td>
                        <td>$' . number_format($order['total'], 2) . '</td>
                    </tr>
                </table>
                
                <p>If you have any questions, please contact our support team.</p>
                <p>Thank you for shopping with Fit Trend!</p>
            </div>
        </div>
    </body>
    </html>';

    // Send email
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'malanharith@gmail.com';
    $mail->Password = 'loes ngqv crxq vfds';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->setFrom('no-reply@fittrend.com', 'Fit Trend');
    $mail->addAddress($data['email']);
    $mail->isHTML(true);
    $mail->Subject = 'Fit Trend - Order Receipt #' . $order['order_id'];
    $mail->Body = $email_body;
    
    file_put_contents(__DIR__ . '/debug.log', "Sending email\n", FILE_APPEND);
    $mail->send();
    file_put_contents(__DIR__ . '/debug.log', "Email sent\n", FILE_APPEND);

    // Success response
    echo json_encode([
        'status' => 'success',
        'message' => 'Receipt sent successfully'
    ]);

} catch (Exception $e) {
    file_put_contents(__DIR__ . '/debug.log', "Error: " . $e->getMessage() . "\n", FILE_APPEND);
    error_log("Error in send_receipt.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to process receipt: ' . $e->getMessage()
    ]);
}
?>