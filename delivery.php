<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
requireRole('delivery');

$deliveryId = $_SESSION['user_id'];

// ---------- AJAX handler ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $resp = ['success' => false, 'error' => ''];

    $orderId = (int)($_POST['order_id'] ?? 0);
    $moneyCollected = (float)($_POST['money_collected'] ?? 0);
    $imageData = $_FILES['slip_image'] ?? null;

    if ($orderId <= 0 || $moneyCollected <= 0 || !$imageData || $imageData['error'] !== UPLOAD_ERR_OK) {
        $resp['error'] = 'Veuillez remplir tous les champs correctement.';
        echo json_encode($resp);
        exit;
    }

    $orderCheck = $pdo->prepare("SELECT total FROM orders WHERE id = ? AND assigned_delivery_id = ?");
    $orderCheck->execute([$orderId, $deliveryId]);
    $orderData = $orderCheck->fetch();

    if (!$orderData) {
        $resp['error'] = 'Commande introuvable.';
        echo json_encode($resp);
        exit;
    }

    $orderTotal = (float)$orderData['total'];

    if ($moneyCollected < $orderTotal) {
        $resp['error'] = 'Le montant collecté doit être au moins égal au total de la commande (' . formatPrice($orderTotal) . ').';
        echo json_encode($resp);
        exit;
    }

    $uploadDir = __DIR__ . '/uploads/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $ext = pathinfo($imageData['name'], PATHINFO_EXTENSION);
    $filename = uniqid('slip_') . '.' . $ext;
    $destination = $uploadDir . $filename;

    if (!move_uploaded_file($imageData['tmp_name'], $destination)) {
        $resp['error'] = 'Erreur lors du téléchargement de l\'image.';
        echo json_encode($resp);
        exit;
    }
    $slipImageUrl = 'uploads/' . $filename;

    try {
        $stmt = $pdo->prepare("INSERT INTO delivery_slips (order_id, delivery_id, slip_image_url, money_collected, status, completed_at) 
                               VALUES (?, ?, ?, ?, 'completed', NOW())");
        $stmt->execute([$orderId, $deliveryId, $slipImageUrl, $moneyCollected]);

        $pdo->prepare("UPDATE orders SET status = 'delivered' WHERE id = ? AND assigned_delivery_id = ?")
            ->execute([$orderId, $deliveryId]);

        $resp['success'] = true;
    } catch (Exception $e) {
        $resp['error'] = 'Erreur base de données : ' . $e->getMessage();
        unlink($destination);
    }
    echo json_encode($resp);
    exit;
}

// ---------- Data fetching ----------
$activeOrdersStmt = $pdo->prepare("SELECT * FROM orders WHERE assigned_delivery_id = ? AND status IN ('approved_for_delivery','out_for_delivery') ORDER BY created_at DESC");
$activeOrdersStmt->execute([$deliveryId]);
$activeOrders = $activeOrdersStmt->fetchAll();

$completedOrdersStmt = $pdo->prepare("SELECT o.*, ds.money_collected, ds.slip_image_url, ds.completed_at 
                                      FROM orders o 
                                      JOIN delivery_slips ds ON o.id = ds.order_id 
                                      WHERE ds.delivery_id = ? AND o.status = 'delivered' 
                                      ORDER BY ds.completed_at DESC");
$completedOrdersStmt->execute([$deliveryId]);
$doneOrders = $completedOrdersStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portail Livraison – TechMarket</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .order-card.selected { border-color: hsl(var(--primary)) !important; box-shadow: 0 0 0 2px hsla(var(--primary),0.2); }
        .hidden { display: none !important; }
        .upload-placeholder { width:100%; height:12rem; border:2px dashed hsl(var(--border)); border-radius:0.75rem; display:flex; flex-direction:column; align-items:center; justify-content:center; cursor:pointer; transition:border-color 0.2s; background:transparent; }
        .image-preview-container { display:none; position:relative; }
        .image-preview-container img { width:100%; height:12rem; object-fit:cover; border-radius:0.5rem; }
    </style>
</head>
<body>
    <header style="position:sticky;top:0;z-index:50;background:hsl(var(--card)/0.8);backdrop-filter:blur(24px);border-bottom:1px solid hsl(var(--border)/0.5);">
        <div style="max-width:1400px;margin:0 auto;padding:0 1.5rem;height:4rem;display:flex;align-items:center;justify-content:space-between;">
            <div style="display:flex;align-items:center;gap:1rem;">
                <a href="index.php" style="padding:0.5rem;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                </a>
                <div style="display:flex;align-items:center;gap:0.5rem;">
                    <div style="width:2rem;height:2rem;border-radius:0.5rem;background:linear-gradient(135deg,hsl(var(--accent)),hsl(var(--primary)));display:flex;align-items:center;justify-content:center;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    </div>
                    <span style="font-family:'Space Grotesk',sans-serif;font-weight:700;">Portail Livraison</span>
                </div>
            </div>
            <a href="index.php">← Retour au site</a>
        </div>
    </header>

    <main style="max-width:1400px;margin:0 auto;padding:1.5rem;">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem;">
            <div>
                <h2 style="font-family:'Space Grotesk',sans-serif;font-size:1.25rem;font-weight:700;margin-bottom:1rem;">Commandes à livrer</h2>
                <?php if (empty($activeOrders)): ?>
                    <div style="background:hsl(var(--card));border:1px solid hsl(var(--border)/0.5);border-radius:0.75rem;padding:2rem;text-align:center;">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:hsl(var(--muted-foreground));margin:0 auto 1rem;"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                        <p style="color:hsl(var(--muted-foreground));">Aucune commande à livrer</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($activeOrders as $order):
                            $escName = addslashes(htmlspecialchars($order['customer_name']));
                            $escPhone = addslashes(htmlspecialchars($order['customer_phone']));
                            $escAddr = addslashes(htmlspecialchars($order['customer_address']));
                        ?>
                            <div class="order-card" data-order-id="<?= $order['id'] ?>"
                                 onclick="selectOrder(this, '<?= $order['id'] ?>', '<?= $escName ?>', '<?= $escPhone ?>', '<?= $escAddr ?>', <?= $order['total'] ?>)"
                                 style="background:hsl(var(--card));border:1px solid hsl(var(--border)/0.5);border-radius:0.75rem;padding:1rem;cursor:pointer;transition:all 0.2s;margin-bottom:1rem;">
                                <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:0.5rem;">
                                    <div>
                                        <strong>#<?= substr($order['id'], 0, 8) ?>...</strong>
                                        <span class="badge badge-<?= $order['status'] ?>" style="margin-left:0.5rem;"><?= $order['status'] ?></span>
                                    </div>
                                    <span style="background: linear-gradient(135deg, hsl(var(--primary)), hsl(var(--accent)));-webkit-background-clip:text;background-clip:text;color:transparent;font-weight:700;"><?= formatPrice($order['total']) ?></span>
                                </div>
                                <p style="color:hsl(var(--muted-foreground));"><strong>Client:</strong> <?= htmlspecialchars($order['customer_name']) ?></p>
                                <p style="color:hsl(var(--muted-foreground));"><strong>Tél:</strong> <?= htmlspecialchars($order['customer_phone']) ?></p>
                                <p style="color:hsl(var(--muted-foreground));"><strong>Adresse:</strong> <?= htmlspecialchars($order['customer_address']) ?></p>
                                <?php $items = json_decode($order['items'], true); if (is_array($items)): ?>
                                    <div style="border-top:1px solid hsl(var(--border)/0.5);padding-top:0.5rem;margin-top:0.5rem;">
                                        <p style="font-size:0.75rem;color:hsl(var(--muted-foreground));margin-bottom:0.25rem;">Articles:</p>
                                        <?php foreach ($items as $item): ?>
                                            <p style="font-size:0.875rem;"><?= htmlspecialchars($item['name']) ?> x<?= $item['quantity'] ?></p>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div>
                <h2 style="font-family:'Space Grotesk',sans-serif;font-size:1.25rem;font-weight:700;margin-bottom:1rem;">Compléter la livraison</h2>
                <div style="background:hsl(var(--card));border:1px solid hsl(var(--border)/0.5);border-radius:0.75rem;padding:1.5rem;" id="completionPanel">
                    <div id="noOrderSelected" style="text-align:center;padding:2rem;">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:hsl(var(--muted-foreground));margin:0 auto 1rem;"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                        <p style="color:hsl(var(--muted-foreground));">Sélectionnez une commande pour uploader le bon signé</p>
                    </div>

                    <div id="deliveryForm" class="hidden">
                        <div style="background:hsla(var(--primary),0.1);border:1px solid hsla(var(--primary),0.2);border-radius:0.75rem;padding:1rem;margin-bottom:1rem;">
                            <p style="font-size:0.875rem;color:hsl(var(--muted-foreground));margin-bottom:0.25rem;">Commande sélectionnée</p>
                            <p id="selectedOrderIdDisplay" style="font-family:'Space Grotesk',sans-serif;font-weight:600;font-size:0.875rem;"></p>
                            <p style="font-size:0.8rem; color:hsl(var(--muted-foreground)); margin-top:0.5rem;">
                                Montant à encaisser : <strong id="orderTotalHint" style="color:hsl(var(--primary));"></strong>
                            </p>
                        </div>

                        <form id="slipForm" enctype="multipart/form-data">
                            <input type="hidden" name="ajax" value="1">
                            <input type="hidden" name="order_id" id="formOrderId">

                            <div style="margin-bottom:1rem;">
                                <label style="display:block;margin-bottom:0.5rem;font-weight:500;">Photo du bon signé *</label>
                                <input type="file" id="slipImageInput" name="slip_image" accept="image/*" capture="environment" style="display:none;" onchange="previewImage(event)">
                                <div id="imagePreviewContainer" class="image-preview-container">
                                    <img id="imagePreview" src="#" alt="Bon">
                                    <button type="button" onclick="document.getElementById('slipImageInput').click()" style="position:absolute;bottom:0.5rem;right:0.5rem;background:white;color:black;border:none;padding:0.25rem 0.75rem;border-radius:0.5rem;cursor:pointer;">Changer</button>
                                </div>
                                <button type="button" id="uploadPlaceholder" class="upload-placeholder" onclick="document.getElementById('slipImageInput').click()">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:hsl(var(--muted-foreground));margin-bottom:0.5rem;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                    <span style="color:hsl(var(--muted-foreground));font-size:0.875rem;">Cliquez pour uploader</span>
                                </button>
                            </div>

                            <div style="margin-bottom:1rem;">
                                <label style="display:block;margin-bottom:0.5rem;font-weight:500;">Montant collecté (DT) *</label>
                                <div style="position:relative;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="position:absolute;left:0.75rem;top:50%;transform:translateY(-50%);color:hsl(var(--muted-foreground));"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                                    <input type="number" id="moneyInput" name="money_collected" step="0.001" min="0" placeholder="0" style="width:100%;padding:0.5rem 0.5rem 0.5rem 2.5rem;background:hsl(var(--background));border:1px solid hsl(var(--input));border-radius:0.5rem;color:hsl(var(--foreground));" required>
                                </div>
                                <small style="color:hsl(var(--muted-foreground));">Le montant ne peut pas être inférieur au total de la commande.</small>
                            </div>

                            <button type="submit" id="submitBtn" class="btn primary full" disabled>Confirmer la livraison</button>
                            <div id="submitLoader" style="text-align:center;margin-top:0.5rem;display:none;">
                                <div style="display:inline-block;width:1rem;height:1rem;border:2px solid transparent;border-top-color:hsl(var(--primary));border-radius:50%;animation:spin 1s linear infinite;"></div> Envoi...
                            </div>
                        </form>
                    </div>
                </div>

                <?php if (!empty($doneOrders)): ?>
                    <div style="margin-top:2rem;">
                        <h3 style="font-family:'Space Grotesk',sans-serif;font-size:1.1rem;font-weight:600;margin-bottom:1rem;">Livraisons complétées</h3>
                        <div class="space-y-3">
                            <?php foreach ($doneOrders as $order): ?>
                                <div style="background:hsl(var(--card));border:1px solid hsl(var(--border)/0.5);border-radius:0.75rem;padding:1rem;display:flex;align-items:center;gap:1rem;">
                                    <?php if (!empty($order['slip_image_url'])): ?>
                                        <img src="<?= htmlspecialchars($order['slip_image_url']) ?>" alt="Bon" style="width:4rem;height:4rem;object-fit:cover;border-radius:0.5rem;">
                                    <?php endif; ?>
                                    <div style="flex:1;">
                                        <p style="font-weight:500;font-size:0.875rem;">#<?= substr($order['id'], 0, 8) ?>...</p>
                                        <p style="font-size:0.875rem;color:hsl(var(--muted-foreground));"><?= htmlspecialchars($order['customer_name']) ?></p>
                                    </div>
                                    <div style="text-align:right;">
                                        <span class="badge badge-delivered">Livrée</span>
                                        <?php if ($order['money_collected']): ?>
                                            <p style="font-size:0.875rem;color:hsl(var(--success));margin-top:0.25rem;">+<?= formatPrice($order['money_collected']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        let selectedOrderId = null;
        let selectedTotal = 0;

        function selectOrder(el, id, name, phone, address, total) {
            document.querySelectorAll('.order-card').forEach(c => c.classList.remove('selected'));
            el.classList.add('selected');
            selectedOrderId = id;
            selectedTotal = total;
            document.getElementById('noOrderSelected').style.display = 'none';
            document.getElementById('deliveryForm').classList.remove('hidden');
            document.getElementById('selectedOrderIdDisplay').textContent = '#' + id.slice(0,8) + '...';
            document.getElementById('formOrderId').value = id;
            document.getElementById('moneyInput').value = total;
            document.getElementById('submitBtn').disabled = false;
            document.getElementById('orderTotalHint').textContent = formatPrice(total);
        }

        function formatPrice(price) {
            return new Intl.NumberFormat('fr-TN', { minimumFractionDigits: 3, maximumFractionDigits: 3 }).format(price) + ' DT';
        }

        function previewImage(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('imagePreview').src = e.target.result;
                    document.getElementById('imagePreviewContainer').style.display = 'block';
                    document.getElementById('uploadPlaceholder').style.display = 'none';
                };
                reader.readAsDataURL(file);
            } else {
                document.getElementById('imagePreviewContainer').style.display = 'none';
                document.getElementById('uploadPlaceholder').style.display = 'flex';
            }
        }

        document.getElementById('slipForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const moneyInput = document.getElementById('moneyInput');
            const collected = parseFloat(moneyInput.value);

            if (!selectedOrderId || !document.getElementById('slipImageInput').files[0] || isNaN(collected)) {
                showToast('Veuillez remplir tous les champs', 'error');
                return;
            }

            if (collected < selectedTotal) {
                showToast('Le montant collecté doit être au moins égal au total de la commande (' + formatPrice(selectedTotal) + ').', 'error');
                return;
            }

            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            document.getElementById('submitLoader').style.display = 'block';
            try {
                const formData = new FormData(this);
                const res = await fetch('delivery.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    showToast('Bon de livraison enregistré!', 'success');
                    location.reload();
                } else {
                    showToast(data.error || 'Erreur', 'error');
                }
            } catch (err) {
                showToast('Erreur réseau', 'error');
            } finally {
                btn.disabled = false;
                document.getElementById('submitLoader').style.display = 'none';
            }
        });

        function showToast(msg, type) {
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            toast.textContent = msg;
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        }
    </script>
</body>
</html>