document.addEventListener('DOMContentLoaded', () => {
    // Toast
    window.showToast = (msg, type = 'success') => {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = msg;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    };

    // Mobile menu
    const menuBtn = document.querySelector('.mobile-menu-btn');
    const mobileMenu = document.querySelector('.mobile-menu');
    if (menuBtn && mobileMenu) {
        menuBtn.addEventListener('click', () => mobileMenu.classList.toggle('hidden'));
    }

    // Cart AJAX (for add-to-cart buttons on product cards)
    async function updateCart(productId, quantity) {
        const res = await fetch('api/cart.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ action: 'update', product_id: productId, quantity })
        });
        return res.json();
    }

    document.querySelectorAll('.add-to-cart').forEach(btn => {
        btn.addEventListener('click', async () => {
            const pid = parseInt(btn.dataset.productId);
            const res = await fetch('api/cart.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ action: 'add', product_id: pid })
            });
            const data = await res.json();
            if (data.success) {
                showToast('Ajouté au panier');
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) cartCount.textContent = data.cartCount;
            }
        });
    });

    // Quantity buttons on cart page
    document.querySelectorAll('.qty-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            const pid = parseInt(btn.dataset.id);
            const action = btn.dataset.action;
            const span = btn.parentElement.querySelector('span');
            let qty = parseInt(span.textContent);
            if (action === 'increase') qty++;
            else if (action === 'decrease') qty = Math.max(0, qty - 1);
            const res = await updateCart(pid, qty);
            if (res.success) {
                if (qty === 0) btn.closest('.cart-item').remove();
                else span.textContent = qty;
                location.reload(); // hack to refresh totals; can be improved
            }
        });
    });

    // Admin actions (approve, reject) – handled via form, no extra JS needed.
});