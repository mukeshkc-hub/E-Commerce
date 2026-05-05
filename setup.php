<?php
// setup.php - Run this first to create database and tables
// Access: http://localhost/E-Commerce/setup.php

$host = 'localhost';
$username = 'root';
$password = '';

try {
    // Connect without database
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS ecommerce_db");
    echo "✅ Database 'ecommerce_db' created successfully.<br>";
    
    // Use the database
    $pdo->exec("USE ecommerce_db");
    
    // Create tables
    $sql = "
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        phone VARCHAR(15),
        address TEXT,
        role ENUM('user', 'admin') DEFAULT 'user',
        is_blocked BOOLEAN DEFAULT FALSE,
        reset_token VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
    
    CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        parent_id INT DEFAULT NULL
    );
    
    CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(200) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        stock INT DEFAULT 0,
        rating DECIMAL(3,2) DEFAULT 0,
        image VARCHAR(255),
        category_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
    );
    
    CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        total_amount DECIMAL(10,2) NOT NULL,
        status ENUM('pending', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
        shipping_address TEXT,
        payment_method VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    );
    
    CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT,
        product_id INT,
        quantity INT NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
    );
    
    CREATE TABLE IF NOT EXISTS reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        product_id INT,
        rating INT CHECK (rating >= 1 AND rating <= 5),
        comment TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    );
    
    CREATE TABLE IF NOT EXISTS wishlist (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        product_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        UNIQUE KEY unique_wishlist (user_id, product_id)
    );
    
    CREATE TABLE IF NOT EXISTS newsletter (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(100) UNIQUE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
    ";
    
    $pdo->exec($sql);
    echo "✅ All tables created successfully.<br>";
    
    // Insert categories
    $pdo->exec("INSERT IGNORE INTO categories (id, name) VALUES 
        (1, 'Electronics'), (2, 'Clothing'), (3, 'Books'), (4, 'Home & Garden'),
        (5, 'Sports'), (6, 'Toys'), (7, 'Beauty'), (8, 'Automotive')");
    echo "✅ Categories inserted.<br>";
    
    // Insert products
    $pdo->exec("INSERT IGNORE INTO products (id, name, description, price, stock, rating, image, category_id) VALUES 
        (1, 'Smartphone X', 'Latest smartphone with 5G support', 599.99, 50, 4.5, 'https://picsum.photos/id/0/300/300', 1),
        (2, 'Laptop Pro', 'High performance laptop', 1299.99, 30, 4.8, 'https://picsum.photos/id/1/300/300', 1),
        (3, 'Cotton T-Shirt', 'Comfortable cotton t-shirt', 19.99, 100, 4.2, 'https://picsum.photos/id/2/300/300', 2),
        (4, 'Wireless Headphones', 'Noise cancelling headphones', 89.99, 75, 4.6, 'https://picsum.photos/id/3/300/300', 1),
        (5, 'Running Shoes', 'Lightweight sports shoes', 59.99, 45, 4.4, 'https://picsum.photos/id/4/300/300', 5),
        (6, 'Coffee Maker', 'Automatic coffee machine', 149.99, 25, 4.7, 'https://picsum.photos/id/5/300/300', 4),
        (7, 'Bestseller Novel', 'Award winning fiction novel', 14.99, 200, 4.3, 'https://picsum.photos/id/6/300/300', 3),
        (8, 'Smart Watch', 'Fitness tracker with GPS', 199.99, 60, 4.5, 'https://picsum.photos/id/7/300/300', 1),
        (9, 'Leather Jacket', 'Premium genuine leather jacket', 149.99, 35, 4.7, 'https://picsum.photos/id/8/300/300', 2),
        (10, 'Gaming Mouse', 'RGB gaming mouse', 39.99, 80, 4.4, 'https://picsum.photos/id/9/300/300', 1),
        (11, 'Yoga Mat', 'Non-slip eco-friendly yoga mat', 24.99, 120, 4.3, 'https://picsum.photos/id/10/300/300', 5),
        (12, 'Desk Lamp', 'LED desk lamp', 34.99, 55, 4.2, 'https://picsum.photos/id/11/300/300', 4)");
    echo "✅ Products inserted.<br>";
    
    // Create admin user
    $hashed = password_hash('admin123', PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (name, email, password, role) VALUES ('Admin User', 'admin@example.com', ?, 'admin')");
    $stmt->execute([$hashed]);
    echo "✅ Admin user created: admin@example.com / admin123<br>";
    
    echo "<hr><h3>Setup Complete!</h3>";
    echo "<a href='index.php' class='btn btn-success'>Go to Homepage</a> | ";
    echo "<a href='admin/dashboard.php' class='btn btn-primary'>Go to Admin Panel</a>";
    
} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>