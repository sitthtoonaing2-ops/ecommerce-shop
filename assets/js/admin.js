let adminPasscode = sessionStorage.getItem('techvault_admin_pass') || '';

const adminLoginBox = document.getElementById('adminLoginBox');
const adminDashboard = document.getElementById('adminDashboard');
const adminLoginForm = document.getElementById('adminLoginForm');
const loginError = document.getElementById('loginError');
const addProductForm = document.getElementById('addProductForm');
const adminProductsBody = document.getElementById('adminProductsBody');
const ordersList = document.getElementById('ordersList');

function showToast(msg) {
    const toast = document.getElementById('toast');
    toast.textContent = msg;
    toast.classList.remove('hidden');
    setTimeout(() => toast.classList.add('hidden'), 2400);
}

function escapeHtml(str) {
    return String(str).replace(/[&<>"']/g, m => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
}

async function verifyAndLoadDashboard(passcode) {
    try {
        const res = await fetch('api/orders.php', {
            headers: { 'X-Admin-Passcode': passcode }
        });
        const data = await res.json();
        if (!data.success) throw new Error(data.error || 'Invalid passcode');

        adminPasscode = passcode;
        sessionStorage.setItem('techvault_admin_pass', passcode);
        adminLoginBox.classList.add('hidden');
        adminDashboard.classList.remove('hidden');
        renderOrders(data.orders);
        loadAdminProducts();
    } catch (err) {
        sessionStorage.removeItem('techvault_admin_pass');
        loginError.textContent = err.message;
        loginError.classList.remove('hidden');
    }
}

adminLoginForm.addEventListener('submit', (e) => {
    e.preventDefault();
    loginError.classList.add('hidden');
    const code = document.getElementById('adminPasscodeInput').value.trim();
    verifyAndLoadDashboard(code);
});

async function loadAdminProducts() {
    const res = await fetch('api/products.php?sort=newest');
    const data = await res.json();
    if (!data.success) return;

    adminProductsBody.innerHTML = data.products.map(p => `
        <tr>
            <td>#${p.id}</td>
            <td><strong>${escapeHtml(p.name)}</strong></td>
            <td>${escapeHtml(p.category)}</td>
            <td><input type="number" step="0.01" min="0" id="price-${p.id}" value="${Number(p.price).toFixed(2)}"></td>
            <td><input type="number" min="0" id="stock-${p.id}" value="${p.stock}"></td>
            <td>
                <button class="btn btn-primary btn-sm" onclick="updateProduct(${p.id})">Save</button>
                <button class="btn btn-danger btn-sm" onclick="deleteProduct(${p.id})">Delete</button>
            </td>
        </tr>
    `).join('');
}

function renderOrders(orders) {
    if (!orders || orders.length === 0) {
        ordersList.innerHTML = '<p class="muted">No orders placed yet.</p>';
        return;
    }
    ordersList.innerHTML = orders.map(o => `
        <div class="order-card">
            <div style="display:flex; justify-content:space-between;">
                <strong>Order #${o.id} — ${escapeHtml(o.customer_name)}</strong>
                <strong>$${Number(o.total).toFixed(2)}</strong>
            </div>
            <div class="muted">${escapeHtml(o.customer_email)} | ${escapeHtml(o.created_at)}</div>
            <ul style="margin:6px 0 0 18px;">
                ${o.items.map(i => `<li>${escapeHtml(i.product_name)} &times; ${i.quantity} ($${Number(i.line_total).toFixed(2)})</li>`).join('')}
            </ul>
        </div>
    `).join('');
}

addProductForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
        name: document.getElementById('prodName').value.trim(),
        category: document.getElementById('prodCategory').value.trim(),
        price: parseFloat(document.getElementById('prodPrice').value),
        stock: parseInt(document.getElementById('prodStock').value, 10),
        image_url: document.getElementById('prodImage').value.trim(),
        description: document.getElementById('prodDesc').value.trim()
    };

    const res = await fetch('api/admin_products.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Admin-Passcode': adminPasscode
        },
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (data.success) {
        addProductForm.reset();
        showToast('Product added to catalog!');
        loadAdminProducts();
    } else {
        showToast(data.error || 'Failed to add product.');
    }
});

window.updateProduct = async function(id) {
    const price = parseFloat(document.getElementById(`price-${id}`).value);
    const stock = parseInt(document.getElementById(`stock-${id}`).value, 10);

    const res = await fetch('api/admin_products.php', {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-Admin-Passcode': adminPasscode
        },
        body: JSON.stringify({ id, price, stock })
    });
    const data = await res.json();
    showToast(data.success ? 'Inventory updated!' : (data.error || 'Update failed'));
};

window.deleteProduct = async function(id) {
    if (!confirm('Remove this product from the store?')) return;
    const res = await fetch(`api/admin_products.php?id=${id}`, {
        method: 'DELETE',
        headers: { 'X-Admin-Passcode': adminPasscode }
    });
    const data = await res.json();
    if (data.success) {
        showToast('Product removed.');
        loadAdminProducts();
    } else {
        showToast(data.error || 'Delete failed.');
    }
};

// Auto-login if passcode is in sessionStorage
if (adminPasscode) {
    verifyAndLoadDashboard(adminPasscode);
}
