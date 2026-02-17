-- Cafeteria Ordering System Database Setup

CREATE DATABASE IF NOT EXISTS cafeteria_ordering;
USE cafeteria_ordering;

-- Users Table
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'cashier', 'kitchen') NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Menu Items Table
CREATE TABLE menu_items (
    item_id INT PRIMARY KEY AUTO_INCREMENT,
    item_name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    image_path VARCHAR(255),
    availability ENUM('available', 'unavailable') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_availability (availability)
);

-- Inventory Table
CREATE TABLE inventory (
    inventory_id INT PRIMARY KEY AUTO_INCREMENT,
    item_id INT NOT NULL,
    quantity_available INT NOT NULL DEFAULT 0,
    quantity_sold INT NOT NULL DEFAULT 0,
    reorder_level INT DEFAULT 10,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES menu_items(item_id) ON DELETE CASCADE,
    UNIQUE KEY unique_item (item_id)
);

-- Orders Table
CREATE TABLE orders (
    order_id INT PRIMARY KEY AUTO_INCREMENT,
    cashier_id INT NOT NULL,
    order_total DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('cash', 'card') NOT NULL DEFAULT 'cash',
    order_status ENUM('pending', 'preparing', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (cashier_id) REFERENCES users(user_id),
    INDEX idx_status (order_status),
    INDEX idx_created_at (created_at)
);

-- Order Items Table (Line Items)
CREATE TABLE order_items (
    order_item_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    item_total DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES menu_items(item_id),
    INDEX idx_order_id (order_id)
);

-- Sales Report Table
CREATE TABLE sales_reports (
    report_id INT PRIMARY KEY AUTO_INCREMENT,
    report_date DATE NOT NULL,
    total_orders INT DEFAULT 0,
    total_revenue DECIMAL(10, 2) DEFAULT 0.00,
    total_items_sold INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_date (report_date)
);

-- Activity Log Table
CREATE TABLE activity_logs (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    INDEX idx_created_at (created_at)
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, email, full_name, role, password) 
VALUES ('admin', 'admin@cafeteria.com', 'Administrator', 'admin', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36DRcT3e');

-- Insert sample menu items
INSERT INTO menu_items (item_name, category, description, price) VALUES
('Fried Chicken', 'Main Course', 'Crispy fried chicken breast with skin', 150.00),
('Spaghetti', 'Main Course', 'Creamy pasta with meat sauce', 120.00),
('Fried Rice', 'Main Course', 'Savory fried rice with vegetables', 100.00),
('Adobo', 'Main Course', 'Traditional Filipino pork adobo', 130.00),
('Lumpiang Shanghai', 'Appetizer', 'Fried spring rolls', 80.00),
('Chicken Barbecue', 'Appetizer', 'Grilled chicken skewers', 90.00),
('Mango Juice', 'Beverage', 'Fresh mango juice', 50.00),
('Iced Tea', 'Beverage', 'Fresh iced tea', 40.00),
('Dessert Cake', 'Dessert', 'Chocolate cake', 60.00),
('Ice Cream', 'Dessert', 'Vanilla ice cream', 45.00);

-- Create inventory for menu items
INSERT INTO inventory (item_id, quantity_available, reorder_level) 
SELECT item_id, 50, 10 FROM menu_items;