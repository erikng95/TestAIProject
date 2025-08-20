-- Scanners Entity Database Schema
-- This script creates the tables needed for the scanners functionality

-- Main scanners table (global scanner definitions)
CREATE TABLE IF NOT EXISTS scanners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    scanner_type ENUM('barcode', 'qr', 'rfid', 'nfc') NOT NULL,
    default_config JSON NOT NULL, -- Default parameters stored as JSON
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name),
    INDEX idx_type (scanner_type),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Product-specific scanner configurations
CREATE TABLE IF NOT EXISTS product_scanner_configs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    scanner_id INT NOT NULL,
    use_custom_config BOOLEAN DEFAULT FALSE,
    custom_config JSON NULL, -- Product-specific parameters override
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_product_scanner (product_id, scanner_id),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (scanner_id) REFERENCES scanners(id) ON DELETE CASCADE,
    INDEX idx_product (product_id),
    INDEX idx_scanner (scanner_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample scanners (for testing)
INSERT INTO scanners (name, description, scanner_type, default_config) VALUES
(
    'Primary Barcode Scanner',
    'Main barcode scanner for product identification',
    'barcode',
    JSON_OBJECT(
        'scan_timeout', 5000,
        'beep_enabled', true,
        'scan_mode', 'continuous',
        'supported_formats', JSON_ARRAY('CODE128', 'EAN13', 'UPC'),
        'sensitivity', 'medium'
    )
),
(
    'QR Code Reader',
    'Secondary scanner for QR codes and 2D barcodes',
    'qr',
    JSON_OBJECT(
        'scan_timeout', 3000,
        'beep_enabled', false,
        'scan_mode', 'single',
        'max_data_length', 2048,
        'error_correction', 'medium'
    )
);

-- Insert sample product scanner configurations
INSERT INTO product_scanner_configs (product_id, scanner_id, use_custom_config, custom_config) VALUES
-- Product 1 uses default config for both scanners
(1, 1, FALSE, NULL),
(1, 2, FALSE, NULL),
-- Product 2 has custom config for barcode scanner
(2, 1, TRUE, JSON_OBJECT(
    'scan_timeout', 8000,
    'beep_enabled', false,
    'scan_mode', 'single',
    'supported_formats', JSON_ARRAY('CODE128'),
    'sensitivity', 'high'
)),
(2, 2, FALSE, NULL),
-- Product 3 has custom config for QR scanner
(3, 1, FALSE, NULL),
(3, 2, TRUE, JSON_OBJECT(
    'scan_timeout', 2000,
    'beep_enabled', true,
    'scan_mode', 'continuous',
    'max_data_length', 1024,
    'error_correction', 'high'
));