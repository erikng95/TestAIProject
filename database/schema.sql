-- Database Schema for Web App
-- Run this SQL script to create the necessary database and tables

-- Create database (uncomment if you need to create the database)
-- CREATE DATABASE IF NOT EXISTS webapp_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE webapp_db;

-- Create items table
CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample data
INSERT INTO items (title, description) VALUES
('Welcome Item', 'This is a sample item to demonstrate the web app functionality.'),
('Second Item', 'Another example item with some description text.'),
('Third Item', 'Yet another item to show how the data is displayed.'),
('JavaScript Integration', 'This item shows how JavaScript fetches data from PHP API.'),
('MySQL Database', 'Data is stored and retrieved from MySQL database.');

-- Create users table (for future authentication features)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create categories table (for organizing items)
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add category_id to items table
ALTER TABLE items ADD COLUMN category_id INT DEFAULT NULL;
ALTER TABLE items ADD FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL;

-- Insert sample categories
INSERT INTO categories (name, description) VALUES
('General', 'General items and content'),
('Technology', 'Technology-related items'),
('Business', 'Business and professional items');

-- Create products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    product_type ENUM('fixed_weight', 'weighted') NOT NULL,
    category_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_product_type (product_type),
    INDEX idx_created_at (created_at),
    INDEX idx_name (name),
    INDEX idx_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create product_categories table
CREATE TABLE IF NOT EXISTS product_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add foreign key constraint for products
ALTER TABLE products ADD FOREIGN KEY (category_id) REFERENCES product_categories(id) ON DELETE SET NULL;

-- Insert sample product categories
INSERT INTO product_categories (name, description) VALUES
('Electronics', 'Electronic devices and components'),
('Tools', 'Hand tools and power tools'),
('Components', 'Individual parts and components'),
('Systems', 'Complete systems and assemblies'),
('Accessories', 'Additional accessories and add-ons');

-- Insert sample products
INSERT INTO products (name, description, product_type, category_id) VALUES
('Premium Widget A', 'High-quality widget with advanced features for professional use.', 'fixed_weight', 1),
('Standard Tool B', 'Reliable tool for everyday tasks and general applications.', 'weighted', 2),
('Deluxe Component C', 'Premium component with enhanced durability and performance.', 'fixed_weight', 3),
('Basic Device D', 'Entry-level device suitable for basic operations.', 'weighted', 1),
('Professional Kit E', 'Complete professional kit with all necessary components.', 'fixed_weight', 2),
('Economy Pack F', 'Cost-effective solution for budget-conscious customers.', 'weighted', 5),
('Advanced System G', 'State-of-the-art system with cutting-edge technology.', 'fixed_weight', 4),
('Standard Module H', 'Versatile module compatible with various configurations.', 'weighted', 3),
('Premium Assembly I', 'High-end assembly with superior build quality.', 'fixed_weight', 4),
('Basic Unit J', 'Simple and reliable unit for standard applications.', 'weighted', 1),
('Professional Grade K', 'Industrial-grade product designed for heavy-duty use.', 'fixed_weight', 2),
('Consumer Model L', 'User-friendly model perfect for home and office use.', 'weighted', 1),
('Enterprise Solution M', 'Comprehensive solution for large-scale operations.', 'fixed_weight', 4),
('Compact Version N', 'Space-saving design without compromising functionality.', 'weighted', 3),
('Luxury Edition O', 'Premium luxury edition with exclusive features.', 'fixed_weight', 5);