-- PostgreSQL Database Schema for TechVault E-Commerce Web Application
-- Run this file in pgAdmin or via psql: psql -U postgres -d ecommerce_db -f database.sql

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;

CREATE TABLE products (
    id SERIAL PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    category VARCHAR(80) NOT NULL,
    description TEXT NOT NULL,
    price NUMERIC(10, 2) NOT NULL CHECK (price >= 0),
    stock INT NOT NULL DEFAULT 0 CHECK (stock >= 0),
    image_url VARCHAR(255) NOT NULL DEFAULT 'assets/images/keyboard.svg',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE orders (
    id SERIAL PRIMARY KEY,
    customer_name VARCHAR(120) NOT NULL,
    customer_email VARCHAR(150) NOT NULL,
    shipping_address TEXT NOT NULL,
    subtotal NUMERIC(10, 2) NOT NULL,
    tax NUMERIC(10, 2) NOT NULL,
    total NUMERIC(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE order_items (
    id SERIAL PRIMARY KEY,
    order_id INT NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    product_id INT NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
    product_name VARCHAR(150) NOT NULL,
    quantity INT NOT NULL CHECK (quantity > 0),
    unit_price NUMERIC(10, 2) NOT NULL,
    line_total NUMERIC(10, 2) NOT NULL
);

-- Seed Sample Products
INSERT INTO products (name, category, description, price, stock, image_url) VALUES
('Keychron K2 Mechanical Keyboard', 'Peripherals', 'Compact 75% wireless mechanical keyboard with tactile brown switches and RGB backlight.', 89.99, 15, 'assets/images/keyboard.svg'),
('MX Precision Wireless Mouse', 'Peripherals', 'Ergonomic wireless mouse with ultra-fast MagSpeed scroll wheel and 4000 DPI sensor.', 69.50, 22, 'assets/images/mouse.svg'),
('Studio ANC Over-Ear Headphones', 'Audio', 'Active noise-canceling headphones with 40-hour battery life and spatial audio.', 199.00, 8, 'assets/images/headphones.svg'),
('7-in-1 Aluminum USB-C Hub', 'Accessories', '4K HDMI output, 100W Power Delivery pass-through, SD/TF card reader, and 3x USB 3.0.', 44.99, 30, 'assets/images/usbc-hub.svg'),
('ProStream 4K Autofocus Webcam', 'Video', 'Ultra-HD 4K webcam with dual noise-reducing microphones and built-in privacy shutter.', 119.00, 5, 'assets/images/webcam.svg'),
('AeroLift Aluminum Laptop Stand', 'Desk Setup', 'CNC-machined ergonomic riser compatible with 13-inch to 17-inch laptops.', 39.99, 18, 'assets/images/laptop-stand.svg'),
('Merino Felt Extended Desk Mat', 'Desk Setup', 'Soft, water-resistant wool felt desk pad (900x400mm) with anti-slip backing.', 34.00, 12, 'assets/images/desk-mat.svg'),
('HaloBeam Monitor Light Bar', 'Lighting', 'Asymmetric optical LED bar that illuminates your desk with zero screen glare.', 54.99, 0, 'assets/images/lightbar.svg');
