<?php
function formatPrice($price) {
    return number_format($price, 0, ',', ' ') . ' DT';
}

function getApprovedProducts($pdo, $category = null) {
    $sql = "SELECT * FROM products WHERE status = 'approved'";
    $params = [];
    if ($category && $category !== 'all') {
        $sql .= " AND category = ?";
        $params[] = $category;
    }
    $sql .= " ORDER BY is_pinned DESC, created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getCartItems() {
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    global $pdo;
    $items = [];
    foreach ($_SESSION['cart'] as $productId => $quantity) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        if ($product) {
            $items[] = ['product' => $product, 'quantity' => $quantity];
        }
    }
    return $items;
}

function cartTotal() {
    $items = getCartItems();
    $total = 0;
    foreach ($items as $item) {
        $total += $item['product']['price'] * $item['quantity'];
    }
    return $total;
}

function cartCount() {
    return array_sum($_SESSION['cart'] ?? []);
}
?>