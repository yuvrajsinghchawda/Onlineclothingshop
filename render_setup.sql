-- Render / managed MySQL-compatible database setup.
-- Select the database created by your provider before importing this file.
-- This file does not DROP existing tables. Import only once to seed demo rows.

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    address TEXT,
    role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    image VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    shipping_address TEXT NOT NULL,
    phone VARCHAR(20) NOT NULL,
    payment_method VARCHAR(30) NOT NULL,
    status ENUM('Pending','Shipped','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(120) NOT NULL,
    qty INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- Default admin account: admin@shop.com / admin123
INSERT INTO users (name, email, password, role) VALUES
('Administrator', 'admin@shop.com', '$2y$10$z1bXIybj/Iu7gBJxcby21OxSQfIKPumcWwJ5ixdQw0e0ApmCZR3QK', 'admin');

INSERT INTO categories (name) VALUES
('Electronics'), ('Fashion'), ('Home & Kitchen'), ('Books'), ('Sports');

INSERT INTO products (category_id, name, description, price, stock) VALUES
(1, 'Wireless Earbuds', 'Bluetooth 5.3 earbuds with charging case and 24h battery.', 1999.00, 35),
(1, 'Smart Watch', 'Fitness tracker with heart-rate monitor and AMOLED display.', 3499.00, 20),
(1, 'Power Bank 20000mAh', 'Fast-charging power bank with dual USB output.', 1599.00, 50),
(2, 'Cotton Casual Shirt', 'Breathable cotton shirt for everyday wear.', 899.00, 40),
(2, 'Running Shoes', 'Lightweight cushioned shoes for daily runs.', 2299.00, 25),
(3, 'Non-stick Cookware Set', '3-piece non-stick cookware set with glass lids.', 2599.00, 15),
(3, 'Electric Kettle 1.5L', 'Stainless steel kettle with auto shut-off.', 1099.00, 30),
(3, 'LED Table Lamp', 'Rechargeable desk lamp with 3 brightness levels.', 799.00, 0),
(4, 'Learn PHP & MySQL', 'Beginner-friendly guide to building dynamic websites.', 599.00, 60),
(4, 'Database Management Systems', 'Concepts of DBMS, SQL and normalization explained.', 749.00, 45),
(5, 'Yoga Mat', 'Anti-slip 6mm yoga mat with carry strap.', 699.00, 38),
(5, 'Badminton Racket Pair', 'Graphite racket pair with 3 shuttlecocks.', 1299.00, 22);
