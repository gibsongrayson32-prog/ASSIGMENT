CREATE DATABASE phones_store;


CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    email VARCHAR(100) UNIQUE,
    password VARCHAR(255),
    role VARCHAR(20) DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200),
    category VARCHAR(50), -- 'phone' au 'watch'
    gender VARCHAR(20), -- 'male', 'female', 'unisex'
    brand VARCHAR(50),
    price DECIMAL(10,2),
    quantity INT,
    description TEXT,
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    total_price DECIMAL(10,2),
    status VARCHAR(50) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    quantity INT,
    price DECIMAL(10,2),
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);


INSERT INTO users (name, email, password, role) VALUES 
('Admin', 'admin@store.com', MD5('admin123'), 'admin'),
('Customer', 'customer@store.com', MD5('customer123'), 'customer');

INSERT INTO products (name, category, gender, brand, price, quantity) VALUES
('iPhone 14', 'phone', 'unisex', 'Apple', 1000.00, 50),
('Samsung Galaxy', 'phone', 'male', 'Samsung', 800.00, 30),
('Smart Watch', 'watch', 'female', 'Fossil', 200.00, 100);
