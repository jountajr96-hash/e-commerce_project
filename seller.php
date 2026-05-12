<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireRole('seller');

$sellerId = $_SESSION['user_id'];
$message = '';

// Traitement de l'ajout d'article
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $category = $_POST['category'] ?? '';
    $stock = (int)($_POST['stock'] ?? 0);
    $image_url = null;

    // Upload image
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $filename = uniqid('prod_') . '_' . basename($_FILES['image']['name']);
        $destination = $uploadDir . $filename;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
            $image_url = 'uploads/' . $filename;
        }
    }

    if ($name && $price > 0 && in_array($category, ['phones','computers','tablets','accessories']) && $stock >= 0) {
        $stmt = $pdo->prepare("INSERT INTO products (name, description, price, category, image_url, seller_id, stock, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->execute([$name, $description, $price, $category, $image_url, $sellerId, $stock]);
        $message = '<div class="alert alert-success">Article soumis pour approbation !</div>';
    } else {
        $message = '<div class="alert alert-error">Veuillez remplir tous les champs correctement.</div>';
    }
}

// Récupération des articles du vendeur
$stmt = $pdo->prepare("SELECT * FROM products WHERE seller_id = ? ORDER BY created_at DESC");
$stmt->execute([$sellerId]);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Vendeur – TechMarket</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <main class="container seller-page">
        <div class="seller-header">
            <h1>Mes Articles</h1>
            <button class="btn primary" id="toggle-form-btn">+ Ajouter un article</button>
        </div>

        <?= $message ?>

        <!-- Formulaire d'ajout (caché par défaut) -->
        <div id="add-product-form" class="hidden seller-form-card" style="margin-bottom:2rem;">
            <h3 style="margin-bottom:1.5rem;">Nouvel article</h3>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="add_product" value="1">
                <div class="seller-form-group">
                    <label>Nom de l'article *</label>
                    <input type="text" name="name" required>
                </div>
                <div class="seller-form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3"></textarea>
                </div>
                <div class="seller-form-row">
                    <div class="seller-form-group">
                        <label>Prix (DT) *</label>
                        <input type="number" name="price" step="0.001" min="0" required>
                    </div>
                    <div class="seller-form-group">
                        <label>Stock *</label>
                        <input type="number" name="stock" min="0" required>
                    </div>
                </div>
                <div class="seller-form-row">
                    <div class="seller-form-group">
                        <label>Catégorie *</label>
                        <select name="category" required>
                            <option value="">Sélectionner...</option>
                            <option value="phones">Téléphones</option>
                            <option value="computers">Ordinateurs</option>
                            <option value="tablets">Tablettes</option>
                            <option value="accessories">Accessoires</option>
                        </select>
                    </div>
                    <div class="seller-form-group">
                        <label>Image</label>
                        <input type="file" name="image" accept="image/*" id="product-image-input" style="display:none;">
                        <label for="product-image-input" class="seller-file-label">Choisir un fichier</label>
                        <span id="file-name" class="seller-file-name">Aucun fichier sélectionné</span>
                    </div>
                </div>
                <button type="submit" class="btn primary full">Soumettre pour approbation</button>
            </form>
        </div>

        <!-- Liste des articles -->
        <?php if (empty($products)): ?>
            <p>Aucun article pour le moment.</p>
        <?php else: ?>
            <div class="seller-products">
                <?php foreach ($products as $p): ?>
                    <div class="seller-product-card">
                        <div class="seller-product-image">
                            <img src="<?= htmlspecialchars($p['image_url'] ?? 'https://via.placeholder.com/80') ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                        </div>
                        <div class="seller-product-info">
                            <h3><?= htmlspecialchars($p['name']) ?></h3>
                            <div class="seller-product-meta">
                                <span class="seller-price"><?= formatPrice($p['price']) ?></span>
                                <span class="seller-stock">Stock: <?= $p['stock'] ?></span>
                                <span class="badge badge-<?= $p['status'] ?>">
                                    <?php if ($p['status'] === 'approved'): ?>
                                        ✔ Approuvé
                                    <?php elseif ($p['status'] === 'pending'): ?>
                                        ⏳ En attente
                                    <?php else: ?>
                                        ❌ Rejeté
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <script>
        document.getElementById('toggle-form-btn').addEventListener('click', function() {
            document.getElementById('add-product-form').classList.toggle('hidden');
        });

        // Mise à jour du nom de fichier
        document.getElementById('product-image-input').addEventListener('change', function(e) {
            const fileName = e.target.files[0]?.name || 'Aucun fichier sélectionné';
            document.getElementById('file-name').textContent = fileName;
        });
    </script>
</body>
</html>