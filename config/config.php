<?php
// Database Configuration (PostgreSQL)
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '5432');
define('DB_NAME', getenv('DB_NAME') ?: 'ecommerce_db');
define('DB_USER', getenv('DB_USER') ?: 'postgres');
define('DB_PASS', getenv('DB_PASS') ?: 'Softwareps5!');

// Store Configuration
define('STORE_NAME', getenv('STORE_NAME') ?: 'TechVault Store');
define('TAX_RATE', (float)(getenv('TAX_RATE') ?: 0.08875)); // 8.875% NYC Sales Tax
define('ADMIN_EMAIL', getenv('ADMIN_EMAIL') ?: 'sitthtoonaing2@gmail.com');

// Optional Backend Email Service: SendGrid API
// Set SENDGRID_API_KEY in environment or Render dashboard; leave empty locally if not needed.
define('SENDGRID_API_KEY', getenv('SENDGRID_API_KEY') ?: '');
define('SENDGRID_FROM_EMAIL', getenv('SENDGRID_FROM_EMAIL') ?: 'sitthtoonaing2@gmail.com');

// Simple Admin Passcode for demo protection on admin.php
define('ADMIN_PASSCODE', getenv('ADMIN_PASSCODE') ?: 'admin123');