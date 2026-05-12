<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireRole('admin');

// Handle all admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // Approve user role
    if ($action === 'approve_role' && isset($_POST['role_id'])) {
        $stmt = $pdo->prepare("UPDATE user_roles SET is_approved = 1, approved_by = ?, approved_at = NOW() WHERE id = ?");
        $stmt->execute([$_SESSION['user_id'], (int)$_POST['role_id']]);
    }
    // Reject / delete user role
    elseif ($action === 'reject_role' && isset($_POST['role_id'])) {
        $stmt = $pdo->prepare("DELETE FROM user_roles WHERE id = ?");
        $stmt->execute([(int)$_POST['role_id']]);
    }
    // Update user grade
    elseif ($action === 'update_grade' && isset($_POST['role_id'], $_POST['grade'])) {
        $stmt = $pdo->prepare("UPDATE user_roles SET grade = ? WHERE id = ?");
        $stmt->execute([$_POST['grade'], (int)$_POST['role_id']]);
    }
    // Add role to user
    elseif ($action === 'add_role' && isset($_POST['user_id'], $_POST['new_role'])) {
        $exists = $pdo->prepare("SELECT id FROM user_roles WHERE user_id = ? AND role = ?");
        $exists->execute([(int)$_POST['user_id'], $_POST['new_role']]);
        if (!$exists->fetch()) {
            $pdo->prepare("INSERT INTO user_roles (user_id, role, is_approved, approved_by, approved_at) VALUES (?, ?, 1, ?, NOW())")
                ->execute([(int)$_POST['user_id'], $_POST['new_role'], $_SESSION['user_id']]);
        }
    }
    // Approve product
    elseif ($action === 'approve_product' && isset($_POST['product_id'])) {
        $pdo->prepare("UPDATE products SET status = 'approved' WHERE id = ?")->execute([(int)$_POST['product_id']]);
    }
    // Reject product
    elseif ($action === 'reject_product' && isset($_POST['product_id'])) {
        $pdo->prepare("UPDATE products SET status = 'rejected' WHERE id = ?")->execute([(int)$_POST['product_id']]);
    }
    // Toggle pin
    elseif ($action === 'toggle_pin' && isset($_POST['product_id'])) {
        $pdo->prepare("UPDATE products SET is_pinned = NOT is_pinned WHERE id = ?")->execute([(int)$_POST['product_id']]);
    }
    // Confirm order
    elseif ($action === 'confirm_order' && isset($_POST['order_id'])) {
        $pdo->prepare("UPDATE orders SET status = 'confirmed' WHERE id = ?")->execute([(int)$_POST['order_id']]);
    }
    // ★ Delete product
    elseif ($action === 'delete_product' && isset($_POST['product_id'])) {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([(int)$_POST['product_id']]);
    }
    // Assign delivery
    elseif ($action === 'assign_delivery' && isset($_POST['order_id'], $_POST['delivery_id'])) {
        $pdo->prepare("UPDATE orders SET assigned_delivery_id = ?, status = 'approved_for_delivery' WHERE id = ?")
            ->execute([(int)$_POST['delivery_id'], (int)$_POST['order_id']]);
    }
    // Update order status
    elseif ($action === 'update_order_status' && isset($_POST['order_id'], $_POST['status'])) {
        $allowed = ['pending','confirmed','approved_for_delivery','out_for_delivery','delivered','cancelled'];
        if (in_array($_POST['status'], $allowed)) {
            $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$_POST['status'], (int)$_POST['order_id']]);
        }
    }
    // Cancel order
    elseif ($action === 'cancel_order' && isset($_POST['order_id'])) {
        $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?")->execute([(int)$_POST['order_id']]);
    }

    // Redirect to avoid form resubmission
    $tab = $_GET['tab'] ?? 'dashboard';
    redirect("admin.php?tab=$tab");
    exit;
}

// Fetch all data for display
$totalOrders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pendingOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$totalRevenue = $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status = 'delivered'")->fetchColumn();
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

$orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC")->fetchAll();
$products = $pdo->query("SELECT p.*, u.full_name AS seller_name FROM products p JOIN users u ON p.seller_id = u.id ORDER BY p.created_at DESC")->fetchAll();
$allUsers = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
$allRoles = $pdo->query("SELECT ur.*, u.full_name, u.email FROM user_roles ur JOIN users u ON ur.user_id = u.id ORDER BY ur.created_at DESC")->fetchAll();
$deliverySlips = $pdo->query("SELECT ds.*, o.customer_name FROM delivery_slips ds JOIN orders o ON ds.order_id = o.id ORDER BY ds.created_at DESC")->fetchAll();
$deliveryUsers = $pdo->query("SELECT u.id, u.full_name FROM users u JOIN user_roles ur ON u.id = ur.user_id WHERE ur.role = 'delivery' AND ur.is_approved = 1")->fetchAll();

$activeTab = $_GET['tab'] ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - TechMarket</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="admin-body">
    <header class="admin-header">
        <h1><a href="admin.php">🛡️ Admin</a></h1>
        <nav class="admin-nav">
            <a href="?tab=dashboard" class="<?= $activeTab=='dashboard'?'active':'' ?>">Tableau de bord</a>
            <a href="?tab=orders" class="<?= $activeTab=='orders'?'active':'' ?>">Commandes</a>
            <a href="?tab=products" class="<?= $activeTab=='products'?'active':'' ?>">Articles</a>
            <a href="?tab=users" class="<?= $activeTab=='users'?'active':'' ?>">Utilisateurs</a>
            <a href="?tab=deliveries" class="<?= $activeTab=='deliveries'?'active':'' ?>">Livraisons</a>
            <a href="?tab=money" class="<?= $activeTab=='money'?'active':'' ?>">Argent</a>
            <a href="index.php">← Site</a>
        </nav>
    </header>
    <main class="admin-content">
        <?php switch ($activeTab):
            case 'dashboard': ?>
                <h2>Tableau de bord</h2>
                <div class="stats-grid">
                    <div class="stat-card">📦 Commandes<br><strong><?= $totalOrders ?></strong></div>
                    <div class="stat-card">⏳ En attente<br><strong><?= $pendingOrders ?></strong></div>
                    <div class="stat-card">💰 Revenus<br><strong><?= formatPrice($totalRevenue) ?></strong></div>
                    <div class="stat-card">👥 Utilisateurs<br><strong><?= $totalUsers ?></strong></div>
                </div>
                <h3>Dernières commandes</h3>
                <table>
                    <tr><th>ID</th><th>Client</th><th>Total</th><th>Statut</th><th>Date</th></tr>
                    <?php foreach (array_slice($orders, 0, 10) as $o): ?>
                    <tr>
                        <td>#<?= $o['id'] ?></td>
                        <td><?= htmlspecialchars($o['customer_name']) ?></td>
                        <td><?= formatPrice($o['total']) ?></td>
                        <td><span class="badge badge-<?= $o['status'] ?>"><?= $o['status'] ?></span></td>
                        <td><?= date('d/m/Y', strtotime($o['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            <?php break;

            case 'orders': ?>
                <h2>Gestion des commandes</h2>
                <table>
                    <tr><th>ID</th><th>Client</th><th>Téléphone</th><th>Adresse</th><th>Total</th><th>Statut</th><th>Actions</th></tr>
                    <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>#<?= $o['id'] ?></td>
                        <td><?= htmlspecialchars($o['customer_name']) ?><br><small><?= htmlspecialchars($o['customer_email']) ?></small></td>
                        <td><?= htmlspecialchars($o['customer_phone']) ?></td>
                        <td><small><?= htmlspecialchars(substr($o['customer_address'], 0, 30)) ?>...</small></td>
                        <td><?= formatPrice($o['total']) ?></td>
                        <td><span class="badge badge-<?= $o['status'] ?>"><?= $o['status'] ?></span></td>
                        <td class="action-buttons">
                            <?php if ($o['status'] === 'pending'): ?>
                                <form method="post" style="display:inline">
                                    <input type="hidden" name="action" value="confirm_order">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <button class="btn primary">Confirmer</button>
                                </form>
                            <?php endif; ?>
                            <?php if (in_array($o['status'], ['confirmed'])): ?>
                                <form method="post" style="display:inline">
                                    <input type="hidden" name="action" value="assign_delivery">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <select name="delivery_id" onchange="this.form.submit()">
                                        <option value="">Assigner livreur...</option>
                                        <?php foreach ($deliveryUsers as $du): ?>
                                            <option value="<?= $du['id'] ?>"><?= htmlspecialchars($du['full_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            <?php endif; ?>
                            <?php if (!in_array($o['status'], ['delivered','cancelled'])): ?>
                                <form method="post" style="display:inline">
                                    <input type="hidden" name="action" value="cancel_order">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <button class="btn destructive">Annuler</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            <?php break;

            case 'products': ?>
                <h2>Gestion des articles</h2>
                <?php $pendingProducts = array_filter($products, fn($p) => $p['status'] === 'pending'); ?>
                <?php if (count($pendingProducts) > 0): ?>
                    <h3>⏳ En attente d'approbation (<?= count($pendingProducts) ?>)</h3>
                    <div class="product-list">
                    <?php foreach ($pendingProducts as $p): ?>
                        <div class="product-row">
                            <img src="<?= htmlspecialchars($p['image_url'] ?? 'https://via.placeholder.com/80') ?>" alt="" width="60">
                            <div class="product-info">
                                <strong><?= htmlspecialchars($p['name']) ?></strong>
                                <small><?= formatPrice($p['price']) ?> — Vendeur: <?= htmlspecialchars($p['seller_name']) ?></small>
                            </div>
                            <div class="product-actions">
                                <form method="post" style="display:inline">
                                    <input type="hidden" name="action" value="approve_product">
                                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                    <button class="btn primary">✅ Approuver</button>
                                </form>
                                <form method="post" style="display:inline">
                                    <input type="hidden" name="action" value="reject_product">
                                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                    <button class="btn destructive">❌ Rejeter</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <h3>📋 Tous les articles</h3>
                <table>
                    <tr><th>Image</th><th>Nom</th><th>Prix</th><th>Catégorie</th><th>Stock</th><th>Statut</th><th>Épinglé</th><th>Actions</th></tr>
                    <?php foreach ($products as $p): ?>
                    <tr>
                        <td><img src="<?= htmlspecialchars($p['image_url'] ?? 'https://via.placeholder.com/40') ?>" width="40" height="40" style="object-fit:cover;border-radius:4px"></td>
                        <td><?= htmlspecialchars($p['name']) ?></td>
                        <td><?= formatPrice($p['price']) ?></td>
                        <td><?= $p['category'] ?></td>
                        <td><?= $p['stock'] ?></td>
                        <td><span class="badge badge-<?= $p['status'] ?>"><?= $p['status'] ?></span></td>
                        <td><?= $p['is_pinned'] ? '⭐' : '—' ?></td>
                        <td>
                            <form method="post" style="display:inline">
                                <input type="hidden" name="action" value="toggle_pin">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <button class="btn outline"><?= $p['is_pinned'] ? 'Désépingler' : 'Épingler' ?></button>
                            </form>
                            <!-- ★ Bouton Supprimer ★ -->
                            <form method="post" style="display:inline" onsubmit="return confirm('Supprimer définitivement cet article ?');">
                                <input type="hidden" name="action" value="delete_product">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <button class="btn destructive">🗑 Supprimer</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            <?php break;

            case 'users': ?>
                <h2>Gestion des utilisateurs</h2>
                <div class="user-list">
                    <?php foreach ($allUsers as $u):
                        $userRoles = array_filter($allRoles, fn($r) => $r['user_id'] === $u['id']);
                    ?>
                        <div class="user-card">
                            <div class="user-info">
                                <strong><?= htmlspecialchars($u['full_name'] ?? 'Sans nom') ?></strong>
                                <small><?= htmlspecialchars($u['email']) ?> | <?= htmlspecialchars($u['phone'] ?? 'N/A') ?></small>
                                <div class="role-badges">
                                    <?php foreach ($userRoles as $ur): ?>
                                        <span class="badge badge-role <?= $ur['is_approved'] ? 'badge-approved' : 'badge-pending' ?>">
                                            <?= $ur['role'] ?> (<?= $ur['grade'] ?>)
                                            <?php if (!$ur['is_approved']): ?>
                                                <form method="post" style="display:inline">
                                                    <input type="hidden" name="action" value="approve_role">
                                                    <input type="hidden" name="role_id" value="<?= $ur['id'] ?>">
                                                    <button class="btn primary">✅</button>
                                                </form>
                                                <form method="post" style="display:inline">
                                                    <input type="hidden" name="action" value="reject_role">
                                                    <input type="hidden" name="role_id" value="<?= $ur['id'] ?>">
                                                    <button class="btn destructive">❌</button>
                                                </form>
                                            <?php endif; ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="add-role-form">
                                <form method="post">
                                    <input type="hidden" name="action" value="add_role">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <select name="new_role">
                                        <option value="">+ Ajouter rôle</option>
                                        <option value="seller">Vendeur</option>
                                        <option value="delivery">Livreur</option>
                                        <option value="moderator">Modérateur</option>
                                        <option value="admin">Admin</option>
                                    </select>
                                    <button class="btn primary">Ajouter</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php break;

            case 'deliveries': ?>
                <h2>Suivi des livraisons</h2>
                <table>
                    <tr><th>Commande</th><th>Client</th><th>Livreur</th><th>Statut</th><th>Montant collecté</th><th>Date</th></tr>
                    <?php foreach ($deliverySlips as $ds): ?>
                    <tr>
                        <td>#<?= $ds['order_id'] ?></td>
                        <td><?= htmlspecialchars($ds['customer_name'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($ds['delivery_id']) ?></td>
                        <td><?= $ds['status'] ?></td>
                        <td><?= $ds['money_collected'] ? formatPrice($ds['money_collected']) : '—' ?></td>
                        <td><?= date('d/m/Y', strtotime($ds['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            <?php break;

            case 'money': ?>
                <h2>Zone Argent</h2>
                <div class="stats-grid" style="margin-bottom:2rem">
                    <div class="stat-card" style="background:rgba(34,197,94,0.15);border-color:var(--success)">
                        💰 Revenus totaux<br><strong style="color:var(--success);font-size:1.5rem"><?= formatPrice($totalRevenue) ?></strong>
                    </div>
                    <div class="stat-card">
                        🚚 Collecté (livraisons)<br><strong><?= formatPrice(array_sum(array_column($deliverySlips, 'money_collected'))) ?></strong>
                    </div>
                </div>
                <h3>Historique des transactions</h3>
                <table>
                    <tr><th>Commande</th><th>Client</th><th>Montant</th><th>Date</th></tr>
                    <?php foreach ($deliverySlips as $ds): ?>
                    <tr>
                        <td>#<?= $ds['order_id'] ?></td>
                        <td><?= htmlspecialchars($ds['customer_name'] ?? 'N/A') ?></td>
                        <td style="color:var(--success)">+<?= formatPrice($ds['money_collected']) ?></td>
                        <td><?= date('d/m/Y', strtotime($ds['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($deliverySlips)): ?>
                        <tr><td colspan="4" style="text-align:center">Aucune transaction</td></tr>
                    <?php endif; ?>
                </table>
            <?php break;
        endswitch; ?>
    </main>
    <script src="assets/js/app.js"></script>
</body>
</html>