<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
$cartCount = cartCount();
$user = isLoggedIn() ? currentUser() : null;
$currentCategory = $_GET['category'] ?? '';
?>
<nav class="navbar">
    <div class="container nav-container">
        
        <a href="<?= BASE_URL ?>index.php" class="logo">
            <div class="logo-icon">
                <img src="assets/images/logo.png" alt="TechMarket" />
            </div>
            <span class="logo-text">TechMarket</span>
        </a>

        
        <div class="nav-links desktop">
            <a href="<?= BASE_URL ?>index.php?category=phones" class="<?= $currentCategory === 'phones' ? 'active' : '' ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12" y2="18.01"/></svg>
                Téléphones
            </a>
            <a href="<?= BASE_URL ?>index.php?category=computers" class="<?= $currentCategory === 'computers' ? 'active' : '' ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                Ordinateurs
            </a>
            <a href="<?= BASE_URL ?>index.php?category=tablets" class="<?= $currentCategory === 'tablets' ? 'active' : '' ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="12" y1="18" x2="12" y2="18.01"/></svg>
                Tablettes
            </a>
            <a href="<?= BASE_URL ?>index.php?category=accessories" class="<?= $currentCategory === 'accessories' ? 'active' : '' ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 5h12l-4 8-4-8z"/><circle cx="18" cy="17" r="3"/><path d="M3 12h18"/></svg>
                Accessoires
            </a>
        </div>

        
        <div class="nav-actions">
            
            <a href="<?= BASE_URL ?>cart.php" class="cart-btn" aria-label="Panier">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                <?php if ($cartCount > 0): ?>
                    <span class="cart-count"><?= $cartCount ?></span>
                <?php endif; ?>
            </a>

            <?php if (isLoggedIn()): ?>
                <div class="user-menu">
                    <button class="user-btn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span><?= htmlspecialchars($user['full_name'] ?? 'Compte') ?></span>
                    </button>
                    <div class="dropdown">
                        <?php if (isAdmin()): ?>
                            <a href="<?= BASE_URL ?>admin.php">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                                Admin
                            </a>
                        <?php endif; ?>
                        <?php if (hasRole('seller')): ?>
                            <a href="<?= BASE_URL ?>seller.php">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                Vendeur
                            </a>
                        <?php endif; ?>
                        <?php if (hasRole('delivery')): ?>
                            <a href="<?= BASE_URL ?>delivery.php">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                                Livraison
                            </a>
                        <?php endif; ?>
                        <a href="<?= BASE_URL ?>request-access.php">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                            Demander accès
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="<?= BASE_URL ?>logout.php" class="logout-link">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            Déconnexion
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= BASE_URL ?>auth.php" class="login-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
                    Connexion
                </a>
            <?php endif; ?>

            <!-- Bouton menu mobile -->
            <button class="mobile-menu-btn" aria-label="Menu">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
        </div>
    </div>

    <div class="mobile-menu hidden">
        <a href="<?= BASE_URL ?>index.php?category=phones">Téléphones</a>
        <a href="<?= BASE_URL ?>index.php?category=computers">Ordinateurs</a>
        <a href="<?= BASE_URL ?>index.php?category=tablets">Tablettes</a>
        <a href="<?= BASE_URL ?>index.php?category=accessories">Accessoires</a>
    </div>
</nav>