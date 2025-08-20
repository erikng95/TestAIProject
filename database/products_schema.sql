-- Products Schema Extension
-- Add this to your existing database schema

-- Create products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    product_type ENUM('fixed_weight', 'weighted') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_product_type (product_type),
    INDEX idx_created_at (created_at),
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample products
INSERT INTO products (name, description, product_type) VALUES
('Premium Widget A', 'High-quality widget with advanced features for professional use.', 'fixed_weight'),
('Standard Tool B', 'Reliable tool for everyday tasks and general applications.', 'weighted'),
('Deluxe Component C', 'Premium component with enhanced durability and performance.', 'fixed_weight'),
('Basic Device D', 'Entry-level device suitable for basic operations.', 'weighted'),
('Professional Kit E', 'Complete professional kit with all necessary components.', 'fixed_weight'),
('Economy Pack F', 'Cost-effective solution for budget-conscious customers.', 'weighted'),
('Advanced System G', 'State-of-the-art system with cutting-edge technology.', 'fixed_weight'),
('Standard Module H', 'Versatile module compatible with various configurations.', 'weighted'),
('Premium Assembly I', 'High-end assembly with superior build quality.', 'fixed_weight'),
('Basic Unit J', 'Simple and reliable unit for standard applications.', 'weighted'),
('Professional Grade K', 'Industrial-grade product designed for heavy-duty use.', 'fixed_weight'),
('Consumer Model L', 'User-friendly model perfect for home and office use.', 'weighted'),
('Enterprise Solution M', 'Comprehensive solution for large-scale operations.', 'fixed_weight'),
('Compact Version N', 'Space-saving design without compromising functionality.', 'weighted'),
('Luxury Edition O', 'Premium luxury edition with exclusive features.', 'fixed_weight');

-- Create product_categories table (if you want to link products to categories)
CREATE TABLE IF NOT EXISTS product_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample product categories
INSERT INTO product_categories (name, description) VALUES
('Electronics', 'Electronic devices and components'),
('Tools', 'Hand tools and power tools'),
('Components', 'Individual parts and components'),
('Systems', 'Complete systems and assemblies'),
('Accessories', 'Additional accessories and add-ons');

-- Add category relationship to products (optional)
ALTER TABLE products ADD COLUMN category_id INT DEFAULT NULL;
ALTER TABLE products ADD FOREIGN KEY (category_id) REFERENCES product_categories(id) ON DELETE SET NULL;

-- Update some products with categories
UPDATE products SET category_id = 1 WHERE name LIKE '%Device%' OR name LIKE '%System%';
UPDATE products SET category_id = 2 WHERE name LIKE '%Tool%' OR name LIKE '%Kit%';
UPDATE products SET category_id = 3 WHERE name LIKE '%Component%' OR name LIKE '%Module%';
UPDATE products SET category_id = 4 WHERE name LIKE '%Assembly%' OR name LIKE '%Solution%';
UPDATE products SET category_id = 5 WHERE name LIKE '%Pack%' OR name LIKE '%Edition%';

-- Create indexes for better performance
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_type_category ON products(product_type, category_id);

-- Create view for products with category information
CREATE OR REPLACE VIEW products_with_categories AS
SELECT 
    p.id,
    p.name,
    p.description,
    p.product_type,
    p.created_at,
    p.updated_at,
    pc.name as category_name,
    pc.id as category_id
FROM products p
LEFT JOIN product_categories pc ON p.category_id = pc.id;