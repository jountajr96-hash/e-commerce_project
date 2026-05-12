<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();

$cartItems = getCartItems();
if (empty($cartItems)) {
    redirect('cart.php');
}

$total = cartTotal();
$deliveryFee = $total >= 500 ? 0 : 15;
$grandTotal = $total + $deliveryFee;

// Traitement du formulaire classique
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout_mode']) && $_POST['checkout_mode'] === 'form') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postalCode = trim($_POST['postal_code'] ?? '');

    $errors = [];
    if ($fullName === '') $errors[] = 'Nom complet requis';
    if (!preg_match('/^\d{8}$/', str_replace(' ', '', $phone))) $errors[] = 'Téléphone invalide (8 chiffres)';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email invalide';
    if ($address === '') $errors[] = 'Adresse requise';
    if ($city === '') $errors[] = 'Ville requise';
    if (!preg_match('/^\d{4}$/', $postalCode)) $errors[] = 'Code postal invalide (4 chiffres)';

    if (empty($errors)) {
        $fullAddress = "$address, $city $postalCode";
        $itemsJson = json_encode(array_map(function($item) {
            return [
                'product_id' => $item['product']['id'],
                'name' => $item['product']['name'],
                'price' => $item['product']['price'],
                'image' => $item['product']['image_url'],
                'quantity' => $item['quantity']
            ];
        }, $cartItems));

        $stmt = $pdo->prepare("INSERT INTO orders (customer_id, customer_name, customer_email, customer_phone, customer_address, items, total, status, payment_method)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', 'd17')");
        $stmt->execute([
            $_SESSION['user_id'],
            $fullName,
            $email,
            str_replace(' ', '', $phone),
            $fullAddress,
            $itemsJson,
            $grandTotal
        ]);

        $_SESSION['cart'] = [];
        $orderId = $pdo->lastInsertId();
        redirect("checkout.php?success=1&order_id=$orderId");
        exit;
    }
}

// Traitement AJAX pour le chatbot
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['chatbot_data'])) {
    header('Content-Type: application/json');
    $data = json_decode($_POST['chatbot_data'], true);
    $conversation = $data['conversation'] ?? '';
    $customer = $data['customer'] ?? null;

    if (!$customer) {
        echo json_encode(['success' => false, 'error' => 'Données manquantes']);
        exit;
    }

    $fullAddress = "{$customer['address']}, {$customer['city']} {$customer['postalCode']}";
    // Correction : construction correcte des items à partir du panier
    $itemsJson = json_encode(array_map(function($item) {
        return [
            'product_id' => $item['product']['id'],
            'name' => $item['product']['name'],
            'price' => $item['product']['price'],
            'image' => $item['product']['image_url'],
            'quantity' => $item['quantity']
        ];
    }, $cartItems));

    try {
        $stmt = $pdo->prepare("INSERT INTO orders (customer_id, customer_name, customer_email, customer_phone, customer_address, items, total, status, payment_method, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', 'd17', ?)");
        $stmt->execute([
            $_SESSION['user_id'],
            $customer['fullName'],
            $customer['email'] ?? currentUser()['email'] ?? '',
            $customer['phone'],
            $fullAddress,
            $itemsJson,
            $grandTotal,
            $conversation
        ]);

        $_SESSION['cart'] = [];
        $orderId = $pdo->lastInsertId();
        echo json_encode(['success' => true, 'order_id' => $orderId]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finaliser la commande – TechMarket</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <main class="container checkout-page">
        <?php if (isset($_GET['success'])): ?>
            <div class="checkout-success animate-fade-in">
                <div class="success-icon">✅</div>
                <h2>Commande envoyée !</h2>
                <p>Numéro de commande : <strong><?= htmlspecialchars($_GET['order_id']) ?></strong></p>
                <p>L'administrateur va vérifier votre commande et vous contacter pour le paiement D17.</p>
                <a href="<?= BASE_URL ?>index.php" class="btn primary" style="margin-top:1.5rem">Retour à l'accueil</a>
            </div>
        <?php else: ?>
            <div class="checkout-header">
                <h1>Finaliser la commande</h1>
                <div class="checkout-mode-switcher">
                    <button class="mode-btn active" data-mode="chat">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a7 7 0 0 1 7 7c0 2.4-1.2 4.5-3 5.7V17l-3-1.5H12A7 7 0 1 1 12 2z"/><path d="M8 9h.01M12 9h.01M16 9h.01"/></svg>
                        Assistant
                    </button>
                    <button class="mode-btn" data-mode="form">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        Formulaire
                    </button>
                </div>
            </div>

            <div class="checkout-layout">
                <div class="checkout-main">
                    <!-- Chatbot -->
                    <div id="chatbot-container" class="chatbot-card">
                        <div class="chatbot-header">
                            <div class="chatbot-avatar">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a7 7 0 0 1 7 7c0 2.4-1.2 4.5-3 5.7V17l-3-1.5H12A7 7 0 1 1 12 2z"/><path d="M8 9h.01M12 9h.01M16 9h.01"/></svg>
                            </div>
                            <div>
                                <p class="font-display font-semibold">Assistant TechMarket</p>
                                <p class="text-xs text-muted-foreground">En ligne • Validation par admin</p>
                            </div>
                        </div>
                        <div class="chatbot-messages" id="chatbot-messages"></div>
                        <div class="chatbot-input-area">
                            <div class="input-icon-wrapper" style="flex:1">
                                <input type="text" id="chatbot-input" placeholder="Votre réponse..." disabled>
                            </div>
                            <button class="btn primary" id="chatbot-send" disabled>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                            </button>
                        </div>
                    </div>

                    <!-- Formulaire classique -->
                    <div id="form-container" class="hidden form-card">
                        <h2>Informations de livraison</h2>
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-error"><ul><?php foreach ($errors as $e) echo "<li>$e</li>"; ?></ul></div>
                        <?php endif; ?>
                        <form method="post" id="checkout-form">
                            <input type="hidden" name="checkout_mode" value="form">
                            <div class="form-group">
                                <label>Nom complet</label>
                                <input type="text" name="full_name" required>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Téléphone (8 chiffres)</label>
                                    <input type="text" name="phone" required>
                                </div>
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" name="email" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Adresse</label>
                                <input type="text" name="address" required>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Ville</label>
                                    <input type="text" name="city" required>
                                </div>
                                <div class="form-group">
                                    <label>Code postal</label>
                                    <input type="text" name="postal_code" required>
                                </div>
                            </div>
                            <button type="submit" class="btn primary full">Envoyer la commande</button>
                        </form>
                        <p class="note">Paiement D17 organisé après validation par l'admin.</p>
                    </div>
                </div>

                <!-- Résumé de la commande -->
                <div class="checkout-summary">
                    <h3>Votre commande</h3>
                    <div class="cart-items-summary">
                        <?php foreach ($cartItems as $item): ?>
                            <div class="summary-item">
                                <img src="<?= htmlspecialchars($item['product']['image_url'] ?? 'https://via.placeholder.com/40') ?>" alt="">
                                <div>
                                    <strong><?= htmlspecialchars($item['product']['name']) ?></strong>
                                    <small>Qté: <?= $item['quantity'] ?></small>
                                </div>
                                <span><?= formatPrice($item['product']['price'] * $item['quantity']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="summary-total">
                        <div>Sous-total: <?= formatPrice($total) ?></div>
                        <div>Livraison: <?= $deliveryFee == 0 ? 'Gratuite' : formatPrice($deliveryFee) ?></div>
                        <div class="grand-total">Total: <?= formatPrice($grandTotal) ?></div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <script>
        // --- Chatbot class (définie en premier) ---
        class Chatbot {
            constructor(total, itemsCount, defaultEmail, defaultName) {
                this.total = total;
                this.itemsCount = itemsCount;
                this.defaultEmail = defaultEmail;
                this.defaultName = defaultName;
                this.stepIdx = 0;
                this.messages = [];
                this.info = { email: this.defaultEmail, fullName: this.defaultName };
                this.submitting = false;
                this.done = false;
                this.steps = [
                    { field: 'fullName', question: () => 'Bonjour 👋 Je suis l\'assistant TechMarket. Pour finaliser votre commande, quel est votre nom complet ?', validate: (v) => v.trim().length < 2 ? 'Merci d\'entrer un nom valide.' : null },
                    { field: 'phone', question: (c) => `Enchanté ${c.fullName?.split(' ')[0]} ! Quel est votre numéro de téléphone (8 chiffres) ?`, validate: (v) => !/^\d{8}$/.test(v.replace(/\s/g, '')) ? 'Numéro invalide, 8 chiffres requis.' : null },
                    { field: 'address', question: () => 'Parfait. Quelle est votre adresse de livraison (rue, numéro, immeuble) ?', validate: (v) => v.trim().length < 5 ? 'Adresse trop courte.' : null },
                    { field: 'city', question: () => 'Dans quelle ville ?', validate: (v) => v.trim().length < 2 ? 'Ville requise.' : null },
                    { field: 'postalCode', question: () => 'Et votre code postal ?', validate: (v) => !/^\d{4}$/.test(v.trim()) ? 'Code postal invalide (4 chiffres).' : null },
                    { field: 'confirm', question: (c) => `Merci ! Récapitulatif :\n• Nom : ${c.fullName}\n• Tél : ${c.phone}\n• Adresse : ${c.address}, ${c.city} ${c.postalCode}\n\nTapez "oui" pour envoyer votre commande à l'admin pour validation, ou "non" pour annuler.` }
                ];
                this.messagesContainer = document.getElementById('chatbot-messages');
                this.input = document.getElementById('chatbot-input');
                this.sendBtn = document.getElementById('chatbot-send');
            }

            init() {
                this.addMessage('bot', `Vous êtes sur le point de commander ${this.itemsCount} article(s) pour un total de ${this.total} DT (paiement D17). Je vais collecter vos informations.`);
                this.addMessage('bot', this.steps[0].question(this.info));
                this.input.disabled = false;
                this.sendBtn.disabled = false;
                this.input.addEventListener('keydown', (e) => { if (e.key === 'Enter') this.handleSend(); });
                this.sendBtn.addEventListener('click', () => this.handleSend());
            }

            addMessage(role, text) {
                this.messages.push({ role, text });
                const div = document.createElement('div');
                div.className = `chat-message ${role}`;
                div.innerHTML = `<div class="chat-bubble">${text.replace(/\n/g, '<br>')}</div>`;
                this.messagesContainer.appendChild(div);
                this.messagesContainer.scrollTop = this.messagesContainer.scrollHeight;
            }

            async handleSend() {
                const value = this.input.value.trim();
                if (!value || this.submitting || this.done) return;
                const current = this.steps[this.stepIdx];

                this.addMessage('user', value);
                this.input.value = '';

                if (current.field === 'confirm') {
                    if (/^(oui|o|yes|y)$/i.test(value)) {
                        this.submitting = true;
                        this.addMessage('bot', 'Envoi de votre commande à l\'administrateur...');
                        this.input.disabled = true;
                        this.sendBtn.disabled = true;

                        const conversation = this.messages.map(m => `${m.role === 'bot' ? 'Bot' : 'Client'}: ${m.text}`).join('\n');
                        this.info.email = this.info.email || this.defaultEmail;

                        try {
                            const formData = new FormData();
                            formData.append('chatbot_data', JSON.stringify({ customer: this.info, conversation }));
                            const res = await fetch('checkout.php', { method: 'POST', body: formData });
                            const data = await res.json();
                            if (data.success) {
                                this.addMessage('bot', '✅ Commande envoyée ! L\'administrateur va l\'examiner et vous recontacter pour le paiement D17 et la livraison.');
                                this.done = true;
                                setTimeout(() => { window.location.href = 'checkout.php?success=1&order_id=' + data.order_id; }, 1500);
                            } else {
                                this.addMessage('bot', '❌ Erreur : ' + (data.error || 'Impossible d\'envoyer la commande.'));
                            }
                        } catch (e) {
                            this.addMessage('bot', '❌ Erreur réseau.');
                        } finally {
                            this.submitting = false;
                        }
                    } else {
                        this.addMessage('bot', 'Commande annulée. Vous pouvez recommencer quand vous voulez.');
                        this.done = true;
                        this.input.disabled = true;
                        this.sendBtn.disabled = true;
                    }
                    return;
                }

                const err = current.validate?.(value);
                if (err) {
                    this.addMessage('bot', err);
                    return;
                }

                this.info[current.field] = value.trim();
                this.stepIdx++;
                this.addMessage('bot', this.steps[this.stepIdx].question(this.info));
            }
        }

        // --- Initialisation ---
        (function() {
            // Démarre le chatbot
            if (document.getElementById('chatbot-messages')) {
                const total = <?= $grandTotal ?>;
                const itemsCount = <?= array_sum(array_map(fn($i) => $i['quantity'], $cartItems)) ?>;
                const defaultEmail = "<?= currentUser()['email'] ?? '' ?>";
                const defaultName = "<?= currentUser()['full_name'] ?? '' ?>";
                const chatbot = new Chatbot(total, itemsCount, defaultEmail, defaultName);
                chatbot.init();
            }

            // Mode switcher
            document.querySelectorAll('.mode-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.mode-btn').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    const mode = btn.dataset.mode;
                    document.getElementById('chatbot-container').classList.toggle('hidden', mode !== 'chat');
                    document.getElementById('form-container').classList.toggle('hidden', mode !== 'form');
                });
            });
        })();
    </script>
</body>
</html>