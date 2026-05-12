<?php require_once 'includes/config.php'; require_once 'includes/functions.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title>Panier - TechMarket</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body>
<?php include 'includes/navbar.php'; ?>
<main class="container">
    <h1>Mon Panier</h1>
    <?php $items = getCartItems(); if (empty($items)): ?>
        <p>Votre panier est vide.</p>
    <?php else: ?>
        <div class="cart-items">
            <?php foreach ($items as $item): ?>
                <div class="cart-item">
                    <img src="<?= $item['product']['image_url'] ?>" alt="">
                    <div>
                        <h3><?= $item['product']['name'] ?></h3>
                        <p><?= formatPrice($item['product']['price']) ?></p>
                        <div class="qty-controls">
                            <button class="qty-btn" data-action="decrease" data-id="<?= $item['product']['id'] ?>">-</button>
                            <span><?= $item['quantity'] ?></span>
                            <button class="qty-btn" data-action="increase" data-id="<?= $item['product']['id'] ?>">+</button>
                        </div>
                    </div>
                    <p><?= formatPrice($item['product']['price'] * $item['quantity']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="cart-summary">
            <p>Total: <?= formatPrice(cartTotal()) ?></p>
            <a href="checkout.php" class="btn primary">Passer commande</a>
        </div>
    <?php endif; ?>
</main>
<script src="assets/js/app.js"></script>
</body>
</html>