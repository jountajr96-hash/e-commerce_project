<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
$showLoader = true;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechMarket Tunisia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php if ($showLoader): ?>

<div id="loader" class="loader">
    <div class="spinner-container">
        <div class="ring ring-outer"></div>
        <div class="ring ring-middle"></div>
        <div class="ring ring-inner"></div>
        <img src="assets/images/logo.png" alt="Logo" class="loader-logo" onerror="this.style.display='none'" />
        <div class="progress-bar" style="position:absolute; bottom:-3rem; left:50%; transform:translateX(-50%);">
            <div class="progress-fill" id="progress-fill"></div>
        </div>
        <p class="progress-text" id="progress-text" style="position:absolute; bottom:-5rem; left:50%; transform:translateX(-50%);">0%</p>
    </div>
</div>

<script>
(function() {
    const loader = document.getElementById('loader');
    const fill = document.getElementById('progress-fill');
    const text = document.getElementById('progress-text');
    let progress = 0;
    const interval = setInterval(() => {
        progress += 2;
        if (progress >= 100) {
            progress = 100;
            clearInterval(interval);
            setTimeout(() => {
                loader.style.transition = 'opacity 0.4s ease';
                loader.style.opacity = '0';
                setTimeout(() => loader.remove(), 400);
            }, 350);
        }
        fill.style.width = progress + '%';
        text.textContent = progress + '%';
    }, 25);
})();
</script>
<?php endif; ?>

<!-- NAVBAR -->
<?php include 'includes/navbar.php'; ?>

<!-- HERO SECTION -->
<section class="hero">
    <div class="hero-bg"></div>
    <div class="container hero-content">
        <div class="hero-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            Livraison offerte dès 500 DT
        </div>
        <h1 class="hero-title">
            La technologie de <span class="gradient-text">demain, aujourd'hui</span>
        </h1>
        <p class="hero-desc">
            Découvrez les derniers smartphones, ordinateurs et accessoires au meilleur prix en Tunisie.
        </p>
        <div class="hero-features">
            <div class="feature-item">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                Garantie officielle
            </div>
            <div class="feature-item">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                Livraison rapide
            </div>
            <div class="feature-item">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                Paiement D17
            </div>
        </div>
    </div>
</section>

<!-- MAIN CONTENT -->
<main class="container">
    <!-- Filtres (avec animations) -->
    <div class="filters">
        <a href="<?= BASE_URL ?>index.php" class="filter-btn <?= !isset($_GET['category']) ? 'active' : '' ?>">
            <span class="filter-label">Tous</span>
            <span class="filter-indicator"></span>
        </a>
        <a href="<?= BASE_URL ?>index.php?category=phones" class="filter-btn <?= (isset($_GET['category']) && $_GET['category'] === 'phones') ? 'active' : '' ?>">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12" y2="18.01"/></svg>
            <span class="filter-label">Téléphones</span>
            <span class="filter-indicator"></span>
        </a>
        <a href="<?= BASE_URL ?>index.php?category=computers" class="filter-btn <?= (isset($_GET['category']) && $_GET['category'] === 'computers') ? 'active' : '' ?>">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
            <span class="filter-label">Ordinateurs</span>
            <span class="filter-indicator"></span>
        </a>
        <a href="<?= BASE_URL ?>index.php?category=tablets" class="filter-btn <?= (isset($_GET['category']) && $_GET['category'] === 'tablets') ? 'active' : '' ?>">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="12" y1="18" x2="12" y2="18.01"/></svg>
            <span class="filter-label">Tablettes</span>
            <span class="filter-indicator"></span>
        </a>
        <a href="<?= BASE_URL ?>index.php?category=accessories" class="filter-btn <?= (isset($_GET['category']) && $_GET['category'] === 'accessories') ? 'active' : '' ?>">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 5h12l-4 8-4-8z"/><circle cx="18" cy="17" r="3"/><path d="M3 12h18"/></svg>
            <span class="filter-label">Accessoires</span>
            <span class="filter-indicator"></span>
        </a>
    </div>

    <!-- Products Grid -->
    <div class="product-grid">
        <?php
        $category = isset($_GET['category']) ? $_GET['category'] : null;
        $products = getApprovedProducts($pdo, $category);
        ?>
        <?php if (!empty($products)): ?>
            <?php foreach ($products as $p): ?>
                <div class="product-card animate-fade-in">
                    <?php if ($p['is_pinned']): ?>
                        <span class="pinned">📌 Épinglé</span>
                    <?php endif; ?>
                    <img src="<?= htmlspecialchars($p['image_url'] ?? 'https://via.placeholder.com/300') ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                    <h3><?= htmlspecialchars($p['name']) ?></h3>
                    <p class="desc"><?= htmlspecialchars(mb_substr($p['description'] ?? '', 0, 60)) ?>...</p>
                    <div class="price-row">
                        <span class="price"><?= formatPrice($p['price']) ?></span>
                        <button class="btn primary add-to-cart" data-product-id="<?= $p['id'] ?>">🛒 Ajouter</button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="grid-column:1/-1; text-align:center; color: var(--muted-foreground);">Aucun produit trouvé.</p>
        <?php endif; ?>
    </div>
</main>

<footer>
    <p>© 2026 TechMarket Tunisia. Paiement D17 • Livraison rapide.</p>
</footer>

<script src="assets/js/app.js"></script>
</body>
</html>