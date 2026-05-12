-- TechMarket Database Schema (MySQL)
CREATE DATABASE IF NOT EXISTS techmarket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE techmarket;

-- Users table (replaces Supabase auth)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(255),
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Roles (Enum alternative)
CREATE TABLE user_roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    role ENUM('admin','moderator','seller','delivery','client') NOT NULL DEFAULT 'client',
    grade ENUM('junior','senior','expert','manager') DEFAULT 'junior',
    is_approved BOOLEAN DEFAULT FALSE,
    approved_by INT,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_role (user_id, role),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Products
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,3) NOT NULL,
    category ENUM('phones','computers','tablets','accessories') NOT NULL,
    image_url VARCHAR(500),
    seller_id INT NOT NULL,
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    is_pinned BOOLEAN DEFAULT FALSE,
    stock INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Orders
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT,
    customer_name VARCHAR(255) NOT NULL,
    customer_email VARCHAR(255) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    customer_address TEXT NOT NULL,
    items JSON NOT NULL,
    total DECIMAL(10,3) NOT NULL,
    status ENUM('pending','confirmed','approved_for_delivery','out_for_delivery','delivered','cancelled') DEFAULT 'pending',
    payment_method VARCHAR(50) DEFAULT 'd17',
    payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
    assigned_delivery_id INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_delivery_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Delivery Slips
CREATE TABLE delivery_slips (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    delivery_id INT NOT NULL,
    slip_image_url VARCHAR(500),
    money_collected DECIMAL(10,3) DEFAULT 0,
    notes TEXT,
    status ENUM('pending','signed','completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (delivery_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert default admin (password: admin123) - hash is bcrypt
INSERT INTO users (email, password_hash, full_name) VALUES 
('admin@techmarket.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin TechMarket');

INSERT INTO user_roles (user_id, role, is_approved, approved_by, approved_at) VALUES 
(1, 'admin', TRUE, 1, NOW());