/* NatureMart — Main JavaScript */

'use strict';

/* ---- Toast ---- */
function showToast(msg, type = 'success') {
    const colors = { success: '#10b981', error: '#ef4444', warning: '#f59e0b', info: '#1a56db' };
    const icons  = { success: 'fa-check-circle', error: 'fa-times-circle', warning: 'fa-exclamation-triangle', info: 'fa-info-circle' };
    const id     = 'toast-' + Date.now();
    const html = `
    <div id="${id}" class="toast align-items-center toast-nova show" role="alert">
      <div class="toast-header" style="background:${colors[type]};color:#fff">
        <i class="fas ${icons[type]} me-2"></i>
        <strong class="me-auto">${type.charAt(0).toUpperCase() + type.slice(1)}</strong>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
      </div>
      <div class="toast-body">${msg}</div>
    </div>`;
    document.getElementById('toastContainer').insertAdjacentHTML('beforeend', html);
    setTimeout(() => document.getElementById(id)?.remove(), 4000);
}

/* ---- Update cart badge ---- */
function updateCartBadge(count) {
    const badge = document.getElementById('cart-badge');
    if (!badge) return;
    badge.textContent = count;
    badge.style.display = count > 0 ? 'flex' : 'none';
}

/* ---- Add to Cart ---- */
document.addEventListener('click', function(e) {
    const btn = e.target.closest('[data-add-cart]');
    if (!btn) return;
    e.preventDefault();
    const pid = btn.dataset.addCart;
    const qty = document.getElementById('detail-qty') ? document.getElementById('detail-qty').value : 1;

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Adding...';

    fetch(BASE_URL + '/api/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'add', product_id: parseInt(pid), quantity: parseInt(qty) })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            updateCartBadge(data.cart_count);
            showToast(data.message || 'Added to cart!', 'success');
        } else {
            showToast(data.message || 'Error adding to cart', 'error');
        }
    })
    .catch(() => showToast('Network error. Try again.', 'error'))
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = btn.dataset.originalText || '<i class="fas fa-shopping-cart me-1"></i>Add to Cart';
    });
});

/* Store original button text */
document.querySelectorAll('[data-add-cart]').forEach(btn => {
    btn.dataset.originalText = btn.innerHTML;
});

/* ---- Wishlist Toggle ---- */
document.addEventListener('click', function(e) {
    const btn = e.target.closest('[data-wishlist]');
    if (!btn) return;
    e.preventDefault();
    const pid = btn.dataset.wishlist;

    fetch(BASE_URL + '/api/wishlist.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ product_id: parseInt(pid) })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const icon = btn.querySelector('i');
            if (data.action === 'added') {
                btn.classList.add('wishlist-active');
                if (icon) { icon.classList.remove('far'); icon.classList.add('fas'); }
                showToast('Added to wishlist!', 'success');
            } else {
                btn.classList.remove('wishlist-active');
                if (icon) { icon.classList.remove('fas'); icon.classList.add('far'); }
                showToast('Removed from wishlist', 'info');
            }
        } else {
            showToast(data.message || 'Login to use wishlist', 'warning');
        }
    })
    .catch(() => showToast('Network error', 'error'));
});

/* ---- Quantity controls ---- */
document.addEventListener('click', function(e) {
    const btn = e.target.closest('.qty-btn');
    if (!btn) return;
    const wrap  = btn.closest('.qty-control, .cart-qty');
    const input = wrap?.querySelector('input[type="number"], .qty-input');
    if (!input) return;
    const min = parseInt(input.min || 1);
    const max = parseInt(input.max || 999);
    let val = parseInt(input.value) || 1;

    if (btn.dataset.action === 'plus' || btn.classList.contains('qty-plus'))  val = Math.min(val + 1, max);
    if (btn.dataset.action === 'minus' || btn.classList.contains('qty-minus')) val = Math.max(val - 1, min);
    input.value = val;

    // If it's a cart row, trigger update
    const cartId = wrap?.dataset.cartId;
    if (cartId) updateCartItem(cartId, val);
});

/* ---- Cart item update ---- */
function updateCartItem(cartId, qty) {
    fetch(BASE_URL + '/api/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'update', cart_id: parseInt(cartId), quantity: parseInt(qty) })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            updateCartBadge(data.cart_count);
            refreshCartTotals(data);
        }
    });
}

/* ---- Cart item remove ---- */
document.addEventListener('click', function(e) {
    const btn = e.target.closest('[data-remove-cart]');
    if (!btn) return;
    const cartId = btn.dataset.removeCart;
    const row = btn.closest('tr');
    if (row) row.style.opacity = '0.4';

    fetch(BASE_URL + '/api/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'remove', cart_id: parseInt(cartId) })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            if (row) row.remove();
            updateCartBadge(data.cart_count);
            refreshCartTotals(data);
            if (data.cart_count === 0) location.reload();
            showToast('Item removed', 'info');
        }
    });
});

/* ---- Refresh cart totals ---- */
function refreshCartTotals(data) {
    if (data.subtotal !== undefined) {
        const fmt = n => CURRENCY + parseInt(n).toLocaleString();
        document.querySelectorAll('[data-cart-subtotal]').forEach(el => el.textContent = fmt(data.subtotal));
        document.querySelectorAll('[data-cart-shipping]').forEach(el => el.textContent = data.shipping == 0 ? 'Free' : fmt(data.shipping));
        document.querySelectorAll('[data-cart-total]').forEach(el   => el.textContent = fmt(data.total));
        document.querySelectorAll('[data-cart-discount]').forEach(el => el.textContent = data.discount > 0 ? '-' + fmt(data.discount) : 'RWF 0');
    }
}

/* ---- Coupon apply ---- */
const couponForm = document.getElementById('couponForm');
if (couponForm) {
    couponForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const code = this.querySelector('input[name="coupon"]').value.trim();
        if (!code) return;
        fetch(BASE_URL + '/api/cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'apply_coupon', code })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                refreshCartTotals(data);
                document.getElementById('coupon-discount-row')?.classList.remove('d-none');
            } else {
                showToast(data.message || 'Invalid coupon', 'error');
            }
        });
    });
}

/* ---- Payment method selection ---- */
document.querySelectorAll('.payment-method-card').forEach(card => {
    card.addEventListener('click', function() {
        document.querySelectorAll('.payment-method-card').forEach(c => c.classList.remove('selected'));
        this.classList.add('selected');
        const radio = this.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;
        // Show/hide phone field
        const method = this.dataset.method;
        document.querySelectorAll('.payment-phone-field').forEach(f => f.style.display = 'none');
        const phoneField = document.getElementById('phone-field-' + method);
        if (phoneField) phoneField.style.display = 'block';
    });
});

/* ---- Product image gallery ---- */
document.querySelectorAll('.thumb-item').forEach(thumb => {
    thumb.addEventListener('click', function() {
        document.querySelectorAll('.thumb-item').forEach(t => t.classList.remove('active'));
        this.classList.add('active');
        const main = document.getElementById('mainProductImg');
        if (main) main.src = this.dataset.img;
    });
});

/* ---- Newsletter form ---- */
const newsletterForm = document.getElementById('newsletterForm');
if (newsletterForm) {
    newsletterForm.addEventListener('submit', function(e) {
        e.preventDefault();
        showToast('Thank you for subscribing!', 'success');
        this.reset();
    });
}

/* ---- Admin sidebar toggle ---- */
const sidebarToggle = document.getElementById('sidebarToggle');
const adminSidebar  = document.querySelector('.admin-sidebar');
if (sidebarToggle && adminSidebar) {
    sidebarToggle.addEventListener('click', () => adminSidebar.classList.toggle('open'));
}

/* ---- Deal countdown timer ---- */
function startCountdown(targetDate) {
    const timer = document.getElementById('dealTimer');
    if (!timer) return;
    function tick() {
        const diff = new Date(targetDate) - new Date();
        if (diff <= 0) { timer.innerHTML = '<span>Deal ended</span>'; return; }
        const d  = Math.floor(diff / 86400000);
        const h  = Math.floor((diff % 86400000) / 3600000);
        const m  = Math.floor((diff % 3600000) / 60000);
        const s  = Math.floor((diff % 60000) / 1000);
        const pad = n => String(n).padStart(2, '0');
        timer.innerHTML = `
            <div class="timer-box"><div class="timer-num">${pad(d)}</div><div class="timer-label">Days</div></div>
            <div class="timer-box"><div class="timer-num">${pad(h)}</div><div class="timer-label">Hrs</div></div>
            <div class="timer-box"><div class="timer-num">${pad(m)}</div><div class="timer-label">Min</div></div>
            <div class="timer-box"><div class="timer-num">${pad(s)}</div><div class="timer-label">Sec</div></div>`;
    }
    tick();
    setInterval(tick, 1000);
}
const timerEl = document.getElementById('dealTimer');
if (timerEl) startCountdown(timerEl.dataset.target || '2026-12-31');

/* ---- Image preview on upload ---- */
document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
    input.addEventListener('change', function() {
        const preview = document.getElementById(this.dataset.preview);
        if (!preview || !this.files[0]) return;
        const reader = new FileReader();
        reader.onload = e => { preview.src = e.target.result; preview.style.display = 'block'; };
        reader.readAsDataURL(this.files[0]);
    });
});

/* ---- Admin confirm delete ---- */
document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', function(e) {
        if (!confirm(this.dataset.confirm || 'Are you sure?')) e.preventDefault();
    });
});

/* ---- Smooth scroll ---- */
document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', function(e) {
        const target = document.querySelector(this.getAttribute('href'));
        if (target) { e.preventDefault(); target.scrollIntoView({ behavior: 'smooth' }); }
    });
});
