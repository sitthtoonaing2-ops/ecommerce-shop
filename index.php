<?php require_once __DIR__ . '/config/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(STORE_NAME) ?> — Online Shop</title>
    <link rel="stylesheet" href="assets/css/styles.css">
    <!-- EmailJS SDK for automated order confirmation emails -->
    <script src="https://cdn.jsdelivr.net/npm/@emailjs/browser@4/dist/email.min.js"></script>
</head>
<body>
    <header class="navbar">
        <div class="container nav-inner">
            <a href="index.php" class="brand">⚡ <?= htmlspecialchars(STORE_NAME) ?></a>
            <nav class="nav-links">
                <a href="index.php" class="active">Shop</a>
                <a href="admin.php">Admin Panel</a>
                <button id="cartToggleBtn" class="cart-btn" type="button">
                    🛒 Cart <span id="cartCountBadge" class="badge">0</span>
                </button>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="hero">
            <h1>Modern Desk &amp; Tech Essentials</h1>
            <p>Browse real-time inventory, filter by category, and check out with instant order confirmation.</p>
        </section>

        <!-- Filter & Sort Bar -->
        <section class="controls-bar">
            <input type="text" id="searchInput" placeholder="Search products..." aria-label="Search products">

            <select id="categoryFilter" aria-label="Filter by category">
                <option value="All">All Categories</option>
            </select>

            <select id="sortSelect" aria-label="Sort products">
                <option value="newest">Sort: Featured</option>
                <option value="price_asc">Price: Low to High</option>
                <option value="price_desc">Price: High to Low</option>
                <option value="name_asc">Name: A to Z</option>
                <option value="stock_desc">Stock: High to Low</option>
            </select>

            <label class="checkbox-label">
                <input type="checkbox" id="inStockOnly"> In Stock Only
            </label>
        </section>

        <!-- Product Catalog Grid -->
        <section id="productGrid" class="product-grid" aria-live="polite">
            <p class="loading-text">Loading catalog...</p>
        </section>
    </main>

    <!-- Slide-Over Shopping Cart -->
    <div id="cartOverlay" class="overlay hidden"></div>
    <aside id="cartDrawer" class="cart-drawer" aria-label="Shopping Cart">
        <div class="cart-header">
            <h2>Your Cart</h2>
            <button id="closeCartBtn" class="icon-btn" type="button" aria-label="Close cart">&times;</button>
        </div>

        <div id="cartItemsContainer" class="cart-items">
            <p class="empty-cart">Your cart is empty.</p>
        </div>

        <div class="cart-summary">
            <div class="summary-row">
                <span>Subtotal</span>
                <span id="cartSubtotal">$0.00</span>
            </div>
            <div class="summary-row">
                <span>Estimated Tax (<span id="taxRateLabel">8.875%</span>)</span>
                <span id="cartTax">$0.00</span>
            </div>
            <div class="summary-row total-row">
                <span>Total</span>
                <span id="cartTotal">$0.00</span>
            </div>
            <button id="openCheckoutBtn" class="btn btn-primary btn-full" type="button" disabled>
                Proceed to Checkout
            </button>
        </div>
    </aside>

    <!-- Checkout Modal -->
    <div id="checkoutModal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="checkoutTitle">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="checkoutTitle">Complete Your Order</h2>
                <button id="closeCheckoutBtn" class="icon-btn" type="button">&times;</button>
            </div>
            <form id="checkoutForm">
                <div class="form-group">
                    <label for="customerName">Full Name</label>
                    <input type="text" id="customerName" required placeholder="Alex Rivera">
                </div>
                <div class="form-group">
                    <label for="customerEmail">Email Address</label>
                    <input type="email" id="customerEmail" required placeholder="alex@example.com">
                </div>
                <div class="form-group">
                    <label for="shippingAddress">Shipping Address</label>
                    <textarea id="shippingAddress" rows="3" required placeholder="123 Grand Ave, Queens, NY 11378"></textarea>
                </div>
                <div class="checkout-totals-preview">
                    <span>Order Total:</span>
                    <strong id="modalOrderTotal">$0.00</strong>
                </div>
                <div id="checkoutError" class="alert alert-error hidden"></div>
                <button type="submit" id="placeOrderBtn" class="btn btn-primary btn-full">Place Order</button>
            </form>
        </div>
    </div>

    <!-- Order Confirmation Modal -->
    <div id="confirmationModal" class="modal hidden" role="dialog" aria-modal="true">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Order Confirmed!</h2>
                <button id="closeConfirmationBtn" class="icon-btn" type="button">&times;</button>
            </div>
            <div id="confirmationDetails"></div>
            <button id="continueShoppingBtn" class="btn btn-primary btn-full" type="button">Continue Shopping</button>
        </div>
    </div>

    <div id="toast" class="toast hidden"></div>

    <script src="assets/js/app.js"></script>
</body>
</html>
