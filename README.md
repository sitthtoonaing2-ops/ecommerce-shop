# TechVault — Custom E-Commerce Web Application

A full-stack online store built with **HTML5, CSS3, JavaScript, PHP, PostgreSQL, and EmailJS / SendGrid**.

## Features Implemented
- **Product Catalog (`index.php` + `api/products.php`)**: Displays products with images, descriptions, prices, and real-time stock counts. Supports keyword search, category filtering, "In Stock Only" filtering, and sorting (price, name, stock).
- **Interactive Shopping Cart (`assets/js/app.js`)**: Slide-over cart that dynamically updates quantities (capped by live stock), calculates subtotal, sales tax (8.875%), and grand total automatically.
- **Admin / Owner Product Management (`admin.php` + `api/admin_products.php`)**: Allows the owner/admin to dynamically add new products, edit prices/stock, delete products, and view placed orders.
- **Transactional Checkout & Automated Email (`api/checkout.php`)**: Uses a PostgreSQL transaction (`FOR UPDATE`) to prevent overselling, saves the order to `orders` and `order_items`, deducts stock in real time, and sends an automated confirmation email to the store owner via **EmailJS** (frontend) or **SendGrid** (PHP backend).

---

## Setup Instructions (Windows / Mac)

### 1. Create the PostgreSQL Database
1. Install **PostgreSQL** (includes pgAdmin 4).
2. Open pgAdmin 4 (or terminal) and create a database named `ecommerce_db`.
3. Run `database.sql` against `ecommerce_db` to create the tables (`products`, `orders`, `order_items`) and insert 8 sample products:
   ```bash
   psql -U postgres -d ecommerce_db -f database.sql
   ```

### 2. Configure PHP & Database Credentials
1. Open `config/config.php` and update:
   - `DB_PASS` (your PostgreSQL password)
   - `ADMIN_EMAIL` (the email address that should receive order alerts)
2. Ensure the PostgreSQL PDO driver (`pdo_pgsql`) is enabled in your `php.ini` file:
   - Open `php.ini` (in XAMPP: `C:\xampp\php\php.ini`), find `;extension=pdo_pgsql`, and remove the leading semicolon `;`.

### 3. Run the Application Locally
From inside the `ecommerce-shop` folder, run PHP's built-in server:
```bash
php -S localhost:8000
```
Then open your browser to:
- **Storefront:** `http://localhost:8000/index.php`
- **Admin Panel:** `http://localhost:8000/admin.php` (default passcode: `admin123`)

### 4. Enable Live Order Confirmation Emails (2-Minute EmailJS Setup)
1. Sign up free at [emailjs.com](https://www.emailjs.com/) and connect your Gmail/Outlook under **Email Services**.
2. Create an **Email Template** using these variables:
   - `{{order_id}}`, `{{customer_name}}`, `{{customer_email}}`, `{{shipping_address}}`, `{{order_items}}`, `{{subtotal}}`, `{{tax}}`, `{{total}}`
3. Paste your `PUBLIC_KEY`, `SERVICE_ID`, and `TEMPLATE_ID` at the top of `assets/js/app.js`.
*(Alternatively, paste a SendGrid API key in `config/config.php` to send emails directly from PHP.)*
