<?php require_once __DIR__ . '/config/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel — <?= htmlspecialchars(STORE_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
    <header class="navbar">
        <div class="container nav-inner">
            <a href="index.php" class="brand">⚡ <?= htmlspecialchars(STORE_NAME) ?></a>
            <nav class="nav-links">
                <a href="index.php">Shop</a>
                <a href="admin.php" class="active">Admin Panel</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <!-- Simple Passcode Gate -->
        <section id="adminLoginBox" class="card admin-login">
            <h2>Owner / Admin Login</h2>
            <p class="muted">Enter the admin passcode from <code>config/config.php</code> (default: <code>admin123</code>).</p>
            <form id="adminLoginForm" class="inline-form">
                <input type="password" id="adminPasscodeInput" placeholder="Enter passcode" required>
                <button type="submit" class="btn btn-primary">Unlock Dashboard</button>
            </form>
            <div id="loginError" class="alert alert-error hidden"></div>
        </section>

        <!-- Admin Dashboard Content -->
        <div id="adminDashboard" class="hidden">
            <div class="admin-grid">
                <!-- Add Product Form -->
                <section class="card">
                    <h2>Add New Product</h2>
                    <form id="addProductForm">
                        <div class="form-group">
                            <label for="prodName">Product Name</label>
                            <input type="text" id="prodName" required placeholder="USB-C Fast Charger 65W">
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="prodCategory">Category</label>
                                <input type="text" id="prodCategory" required placeholder="Accessories">
                            </div>
                            <div class="form-group">
                                <label for="prodPrice">Price ($)</label>
                                <input type="number" id="prodPrice" step="0.01" min="0" required placeholder="29.99">
                            </div>
                            <div class="form-group">
                                <label for="prodStock">Stock Qty</label>
                                <input type="number" id="prodStock" min="0" required placeholder="20">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="prodImage">Image Path or URL (optional)</label>
                            <input type="text" id="prodImage" placeholder="assets/images/usbc-hub.svg">
                        </div>
                        <div class="form-group">
                            <label for="prodDesc">Description</label>
                            <textarea id="prodDesc" rows="2" required placeholder="Compact GaN charger with dual USB-C ports."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-full">Add Product to Catalog</button>
                    </form>
                </section>

                <!-- Recent Orders -->
                <section class="card">
                    <h2>Recent Orders</h2>
                    <div id="ordersList" class="orders-list">
                        <p class="muted">Loading orders...</p>
                    </div>
                </section>
            </div>

            <!-- Inventory Management Table -->
            <section class="card mt-24">
                <h2>Manage Inventory (Edit Price/Stock or Remove)</h2>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Price ($)</th>
                                <th>Stock</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="adminProductsBody"></tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>

    <div id="toast" class="toast hidden"></div>
    <script src="assets/js/admin.js"></script>
</body>
</html>
