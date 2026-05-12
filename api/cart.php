<?php
require_once '../includes/config.php';  
require_once '../includes/functions.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

switch ($action) {
    case 'add':
        $pid = (int)$data['product_id'];
        $_SESSION['cart'][$pid] = ($_SESSION['cart'][$pid] ?? 0) + 1;
        echo json_encode(['success' => true, 'cartCount' => cartCount()]);
        break;
    case 'remove':
        $pid = (int)$data['product_id'];
        unset($_SESSION['cart'][$pid]);
        echo json_encode(['success' => true, 'cartCount' => cartCount()]);
        break;
    case 'update':
        $pid = (int)$data['product_id'];
        $qty = (int)$data['quantity'];
        if ($qty <= 0) unset($_SESSION['cart'][$pid]);
        else $_SESSION['cart'][$pid] = $qty;
        echo json_encode(['success' => true, 'cartCount' => cartCount()]);
        break;
    default:
        echo json_encode(['success' => false, 'error' => 'Unknown action']);
}