// =========================================================================
// EmailJS Configuration (Automated Order Confirmation Email to Store Owner)
// Create a free account at https://www.emailjs.com/ and paste your IDs below.
// If left as placeholders, the app still completes checkout and shows the
// formatted email payload in the confirmation modal for class demo purposes.
// =========================================================================
const EMAILJS_CONFIG = {
    PUBLIC_KEY: 'YOUR_EMAILJS_PUBLIC_KEY',
    SERVICE_ID: 'YOUR_EMAILJS_SERVICE_ID',
    TEMPLATE_ID: 'YOUR_EMAILJS_TEMPLATE_ID'
};

let allProducts = [];
let taxRate = 0.08875;
let cart = JSON.parse(localStorage.getItem('techvault_cart') || '[]');

// DOM Elements
const productGrid = document.getElementById('productGrid');
const searchInput = document.getElementById('searchInput');
const categoryFilter = document.getElementById('categoryFilter');
const sortSelect = document.getElementById('sortSelect');
const inStockOnly = document.getElementById('inStockOnly');

const cartDrawer = document.getElementById('cartDrawer');
const cartOverlay = document.getElementById('cartOverlay');
const cartItemsContainer = document.getElementById('cartItemsContainer');
const cartCountBadge = document.getElementById('cartCountBadge');
const cartSubtotalEl = document.getElementById('cartSubtotal');
const cartTaxEl = document.getElementById('cartTax');
const cartTotalEl = document.getElementById('cartTotal');
const taxRateLabel = document.getElementById('taxRateLabel');
const openCheckoutBtn = document.getElementById('openCheckoutBtn');

const checkoutModal = document.getElementById('checkoutModal');
const checkoutForm = document.getElementById('checkoutForm');
const modalOrderTotal = document.getElementById('modalOrderTotal');
const checkoutError = document.getElementById('checkoutError');
const placeOrderBtn = document.getElementById('placeOrderBtn');

const confirmationModal = document.getElementById('confirmationModal');
const confirmationDetails = document.getElementById('confirmationDetails');

// Initialize EmailJS if configured
if (window.emailjs && !EMAILJS_CONFIG.PUBLIC_KEY.startsWith('YOUR_')) {
    emailjs.init({ publicKey: EMAILJS_CONFIG.PUBLIC_KEY });
}

function formatMoney(num) {
    return '$' + Number(num).toFixed(2);
}

function showToast(msg) {
    const toast = document.getElementById('toast');
    toast.textContent = msg;
    toast.classList.remove('hidden');
    setTimeout(() => toast.classList.add('hidden'), 2400);
}

function saveCart() {
    localStorage.setItem('techvault_cart', JSON.stringify(cart));
    renderCart();
}

// Fetch products from PHP + PostgreSQL backend
async function loadProducts() {
    const params = new URLSearchParams({
        search: searchInput.value.trim(),
        category: categoryFilter.value,
        sort: sortSelect.value,
        in_stock: inStockOnly.checked ? '1' : '0'
    });

    try {
        const res = await fetch(`api/products.php?${params.toString()}`);
        const data = await res.json();
        if (!data.success) throw new Error(data.error || 'Failed to load products');

        allProducts = data.products;
        taxRate = Number(data.tax_rate || 0.08875);
        taxRateLabel.textContent = (taxRate * 100).toFixed(3) + '%';

        // Populate categories once
        if (categoryFilter.options.length <= 1 && Array.isArray(data.categories)) {
            data.categories.forEach(cat => {
                const opt = document.createElement('option');
                opt.value = cat;
                opt.textContent = cat;
                categoryFilter.appendChild(opt);
            });
        }

        renderProducts();
        renderCart();
    } catch (err) {
        productGrid.innerHTML = `<div class="alert alert-error">${err.message}</div>`;
    }
}

function renderProducts() {
    if (allProducts.length === 0) {
        productGrid.innerHTML = '<p class="muted">No products match your filter criteria.</p>';
        return;
    }

    productGrid.innerHTML = allProducts.map(p => {
        const stock = Number(p.stock);
        let stockClass = 'stock-ok';
        let stockLabel = `In Stock (${stock})`;
        if (stock === 0) {
            stockClass = 'stock-out';
            stockLabel = 'Out of Stock';
        } else if (stock <= 5) {
            stockClass = 'stock-low';
            stockLabel = `Low Stock (${stock} left)`;
        }

        return `
            <article class="product-card">
                <img class="product-img" src="${escapeHtml(p.image_url)}" alt="${escapeHtml(p.name)}">
                <div class="product-body">
                    <div class="product-meta">
                        <span class="category-pill">${escapeHtml(p.category)}</span>
                        <span class="stock-tag ${stockClass}">${stockLabel}</span>
                    </div>
                    <h3 class="product-title">${escapeHtml(p.name)}</h3>
                    <p class="product-desc">${escapeHtml(p.description)}</p>
                    <div class="product-footer">
                        <span class="price">${formatMoney(p.price)}</span>
                        <button class="btn btn-primary" ${stock === 0 ? 'disabled' : ''} onclick="addToCart(${p.id})">
                            ${stock === 0 ? 'Sold Out' : 'Add to Cart'}
                        </button>
                    </div>
                </div>
            </article>
        `;
    }).join('');
}

window.addToCart = function(productId) {
    const product = allProducts.find(p => Number(p.id) === Number(productId));
    if (!product || Number(product.stock) <= 0) return;

    const existing = cart.find(i => Number(i.id) === Number(productId));
    if (existing) {
        if (existing.quantity >= Number(product.stock)) {
            showToast(`Only ${product.stock} available in stock.`);
            return;
        }
        existing.quantity += 1;
    } else {
        cart.push({
            id: Number(product.id),
            name: product.name,
            price: Number(product.price),
            maxStock: Number(product.stock),
            quantity: 1
        });
    }
    saveCart();
    showToast(`Added "${product.name}" to cart`);
};

window.updateCartQty = function(productId, delta) {
    const item = cart.find(i => i.id === productId);
    if (!item) return;

    const liveProduct = allProducts.find(p => Number(p.id) === productId);
    const maxStock = liveProduct ? Number(liveProduct.stock) : item.maxStock;
    const nextQty = item.quantity + delta;

    if (nextQty <= 0) {
        cart = cart.filter(i => i.id !== productId);
    } else if (nextQty > maxStock) {
        showToast(`Maximum available stock is ${maxStock}.`);
        return;
    } else {
        item.quantity = nextQty;
    }
    saveCart();
};

function calculateTotals() {
    const subtotal = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
    const tax = subtotal * taxRate;
    const total = subtotal + tax;
    return { subtotal, tax, total };
}

function renderCart() {
    const totalCount = cart.reduce((sum, item) => sum + item.quantity, 0);
    cartCountBadge.textContent = totalCount;

    if (cart.length === 0) {
        cartItemsContainer.innerHTML = '<p class="empty-cart">Your cart is empty.</p>';
        openCheckoutBtn.disabled = true;
    } else {
        openCheckoutBtn.disabled = false;
        cartItemsContainer.innerHTML = cart.map(item => `
            <div class="cart-item">
                <div class="cart-item-info">
                    <h4>${escapeHtml(item.name)}</h4>
                    <small>${formatMoney(item.price)} each</small>
                </div>
                <div class="qty-controls">
                    <button class="qty-btn" onclick="updateCartQty(${item.id}, -1)">-</button>
                    <span>${item.quantity}</span>
                    <button class="qty-btn" onclick="updateCartQty(${item.id}, 1)">+</button>
                </div>
            </div>
        `).join('');
    }

    const { subtotal, tax, total } = calculateTotals();
    cartSubtotalEl.textContent = formatMoney(subtotal);
    cartTaxEl.textContent = formatMoney(tax);
    cartTotalEl.textContent = formatMoney(total);
    modalOrderTotal.textContent = formatMoney(total);
}

// Send automated confirmation email to admin via EmailJS
async function sendAdminEmailNotification(order) {
    const itemsSummary = order.items
        .map(i => `${i.product_name} (x${i.quantity}) - ${formatMoney(i.line_total)}`)
        .join('\n');

    const templateParams = {
        to_email: order.admin_email,
        order_id: `#${order.order_id}`,
        customer_name: order.customer_name,
        customer_email: order.customer_email,
        shipping_address: order.shipping_address,
        order_items: itemsSummary,
        subtotal: formatMoney(order.subtotal),
        tax: formatMoney(order.tax),
        total: formatMoney(order.total)
    };

    if (!window.emailjs || EMAILJS_CONFIG.PUBLIC_KEY.startsWith('YOUR_')) {
        return { sent: false, mode: 'demo_preview', params: templateParams };
    }

    try {
        await emailjs.send(EMAILJS_CONFIG.SERVICE_ID, EMAILJS_CONFIG.TEMPLATE_ID, templateParams);
        return { sent: true, mode: 'emailjs', params: templateParams };
    } catch (err) {
        console.error('EmailJS error:', err);
        return { sent: false, mode: 'emailjs_failed', error: err.text || err.message };
    }
}

// Checkout submission
checkoutForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    checkoutError.classList.add('hidden');
    placeOrderBtn.disabled = true;
    placeOrderBtn.textContent = 'Processing...';

    const payload = {
        customer_name: document.getElementById('customerName').value.trim(),
        customer_email: document.getElementById('customerEmail').value.trim(),
        shipping_address: document.getElementById('shippingAddress').value.trim(),
        items: cart.map(i => ({ id: i.id, quantity: i.quantity }))
    };

    try {
        const res = await fetch('api/checkout.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!data.success) throw new Error(data.error || 'Checkout failed.');

        // Trigger automated admin email
        const emailResult = await sendAdminEmailNotification(data.order);

        // Clear cart & refresh real-time inventory
        cart = [];
        saveCart();
        checkoutForm.reset();
        checkoutModal.classList.add('hidden');
        closeCart();
        loadProducts();

        // Show confirmation receipt
        const emailBadge = emailResult.sent || data.backend_email_status === 'sent_via_sendgrid'
            ? `<div class="alert alert-info">Automated confirmation email sent to store owner (${escapeHtml(data.order.admin_email)}).</div>`
            : `<div class="alert alert-info">Order saved to PostgreSQL! Add your EmailJS keys in <code>assets/js/app.js</code> (or SendGrid key in <code>config/config.php</code>) to send live emails to <strong>${escapeHtml(data.order.admin_email)}</strong>.</div>`;

        confirmationDetails.innerHTML = `
            <p><strong>Order ID:</strong> #${data.order.order_id}</p>
            <p><strong>Customer:</strong> ${escapeHtml(data.order.customer_name)} (${escapeHtml(data.order.customer_email)})</p>
            <p style="margin: 10px 0;"><strong>Total Paid:</strong> ${formatMoney(data.order.total)} (includes ${formatMoney(data.order.tax)} tax)</p>
            ${emailBadge}
        `;
        confirmationModal.classList.remove('hidden');
    } catch (err) {
        checkoutError.textContent = err.message;
        checkoutError.classList.remove('hidden');
    } finally {
        placeOrderBtn.disabled = false;
        placeOrderBtn.textContent = 'Place Order';
    }
});

function escapeHtml(str) {
    return String(str).replace(/[&<>"']/g, m => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
}

// Drawer & Modal Controls
function openCart() {
    cartDrawer.classList.add('open');
    cartOverlay.classList.remove('hidden');
}
function closeCart() {
    cartDrawer.classList.remove('open');
    cartOverlay.classList.add('hidden');
}

document.getElementById('cartToggleBtn').addEventListener('click', openCart);
document.getElementById('closeCartBtn').addEventListener('click', closeCart);
cartOverlay.addEventListener('click', closeCart);

openCheckoutBtn.addEventListener('click', () => checkoutModal.classList.remove('hidden'));
document.getElementById('closeCheckoutBtn').addEventListener('click', () => checkoutModal.classList.add('hidden'));
document.getElementById('closeConfirmationBtn').addEventListener('click', () => confirmationModal.classList.add('hidden'));
document.getElementById('continueShoppingBtn').addEventListener('click', () => confirmationModal.classList.add('hidden'));

// Filter & Sort Listeners
let searchTimer;
searchInput.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadProducts, 250);
});
categoryFilter.addEventListener('change', loadProducts);
sortSelect.addEventListener('change', loadProducts);
inStockOnly.addEventListener('change', loadProducts);

// Initial Load
loadProducts();
