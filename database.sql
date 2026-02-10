-- Database: smart_tech_store
CREATE DATABASE IF NOT EXISTS smart_tech_store;
USE smart_tech_store;

-- 1. USERS TABLE
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(50),
    country VARCHAR(50),
    role ENUM('customer', 'admin') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
);

-- 2. PRODUCT_CATEGORIES TABLE
CREATE TABLE product_categories (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(50) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_category_name (category_name)
);

-- 3. PRODUCTS TABLE
CREATE TABLE products (
    product_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    brand VARCHAR(50),
    price DECIMAL(10, 2) NOT NULL,
    category_id INT,
    gender ENUM('male', 'female', 'unisex') DEFAULT 'unisex',
    stock_quantity INT DEFAULT 0,
    rating DECIMAL(3, 2) DEFAULT 0.00,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES product_categories(category_id),
    INDEX idx_category (category_id),
    INDEX idx_gender (gender),
    INDEX idx_brand (brand),
    INDEX idx_price (price)
);

-- 4. PRODUCT_IMAGES TABLE
CREATE TABLE product_images (
    image_id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    is_primary BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    INDEX idx_product_id (product_id),
    INDEX idx_primary (is_primary)
);

-- 5. CART TABLE
CREATE TABLE cart (
    cart_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_product (user_id, product_id),
    INDEX idx_user_id (user_id),
    INDEX idx_product_id (product_id)
);

-- 6. ORDERS TABLE
CREATE TABLE orders (
    order_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    order_number VARCHAR(20) UNIQUE NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    shipping_address TEXT NOT NULL,
    shipping_city VARCHAR(50) NOT NULL,
    shipping_country VARCHAR(50) NOT NULL,
    shipping_cost DECIMAL(10, 2) DEFAULT 10.00,
    tax_amount DECIMAL(10, 2) DEFAULT 0.00,
    payment_method ENUM('cash', 'mobile', 'card') DEFAULT 'cash',
    payment_status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    order_status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    INDEX idx_user_id (user_id),
    INDEX idx_order_number (order_number),
    INDEX idx_order_status (order_status),
    INDEX idx_created_at (created_at)
);

-- 7. ORDER_ITEMS TABLE
CREATE TABLE order_items (
    order_item_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    product_price DECIMAL(10, 2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id),
    INDEX idx_order_id (order_id),
    INDEX idx_product_id (product_id)
);

-- 8. REVIEWS TABLE
CREATE TABLE reviews (
    review_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    is_approved BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    INDEX idx_product_id (product_id),
    INDEX idx_user_id (user_id),
    INDEX idx_rating (rating)
);

-- DEMO DATA
INSERT INTO product_categories (category_name, description) VALUES 
('Phones', 'Smartphones and mobile devices'),
('Watches', 'Smartwatches and fitness trackers');

INSERT INTO products (name, description, brand, price, category_id, gender, stock_quantity) VALUES 
('iPhone 15 Pro', 'Latest Apple smartphone with A17 Pro chip', 'Apple', 999.99, 1, 'unisex', 50),
('Samsung Galaxy S24', 'Android flagship with AI features', 'Samsung', 899.99, 1, 'unisex', 30),
('Apple Watch Series 9', 'Premium smartwatch with health tracking', 'Apple', 399.99, 2, 'unisex', 40),
('Samsung Galaxy Watch 6', 'Advanced fitness tracking watch', 'Samsung', 299.99, 2, 'male', 25),
('Fossil Gen 6', 'Elegant smartwatch for women', 'Fossil', 249.99, 2, 'female', 20),
('Google Pixel 8 Pro', 'Best camera smartphone', 'Google', 799.99, 1, 'unisex', 35);

INSERT INTO product_images (product_id, image_url, is_primary) VALUES
(1, 'https://example.com/iphone15.jpg', 1),
(2, 'https://example.com/galaxys24.jpg', 1),
(3, 'https://example.com/applewatch9.jpg', 1),
(4, 'https://example.com/galaxywatch6.jpg', 1),
(5, 'https://example.com/fossilgen6.jpg', 1),
(6, 'https://example.com/pixel8pro.jpg', 1);

-- Demo users (password: admin123 for admin, customer123 for customer)
INSERT INTO users (name, email, password_hash, phone, city, country, role) VALUES
('Admin User', 'admin@store.com', SHA2('admin123', 256), '+255 123 456 789', 'Dar es Salaam', 'Tanzania', 'admin'),
('John Customer', 'customer@store.com', SHA2('customer123', 256), '+255 987 654 321', 'Nairobi', 'Kenya', 'customer');