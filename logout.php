<?php
ob_start();

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');
error_reporting(E_ALL);

header('Content-Type: application/json');

session_start();
session_unset();
session_destroy();

echo json_encode(['status' => 'success', 'message' => 'Logged out successfully']);
exit();
?>