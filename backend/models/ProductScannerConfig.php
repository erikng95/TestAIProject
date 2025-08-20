<?php
require_once 'BaseModel.php';

/**
 * ProductScannerConfig Model
 * 
 * Handles product-specific scanner configurations.
 * Manages the relationship between products and scanners with custom configurations.
 */
class ProductScannerConfig extends BaseModel {
    protected $table = 'product_scanner_configs';
    protected $primaryKey = 'id';
    
    // Fillable fields for mass assignment protection
    protected $fillable = [
        'product_id',
        'scanner_id',
        'use_custom_config',
        'custom_config',
        'is_active'
    ];
    
    /**
     * Get all scanner configurations for a specific product
     */
    public function getByProductId($productId) {
        $sql = "
            SELECT 
                psc.*,
                s.name as scanner_name,
                s.description as scanner_description,
                s.scanner_type,
                s.default_config
            FROM {$this->table} psc
            INNER JOIN scanners s ON psc.scanner_id = s.id
            WHERE psc.product_id = :product_id 
            AND psc.is_active = 1 
            AND s.is_active = 1
            ORDER BY s.created_at ASC
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get specific product-scanner configuration
     */
    public function getByProductAndScanner($productId, $scannerId) {
        $sql = "
            SELECT 
                psc.*,
                s.name as scanner_name,
                s.description as scanner_description,
                s.scanner_type,
                s.default_config
            FROM {$this->table} psc
            INNER JOIN scanners s ON psc.scanner_id = s.id
            WHERE psc.product_id = :product_id 
            AND psc.scanner_id = :scanner_id
            AND psc.is_active = 1 
            AND s.is_active = 1
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->bindParam(':scanner_id', $scannerId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get effective configuration for a product-scanner combination
     * Merges default config with custom config if enabled
     */
    public function getEffectiveConfig($productId, $scannerId) {
        $config = $this->getByProductAndScanner($productId, $scannerId);
        
        if (!$config) {
            return null;
        }
        
        // Parse default configuration
        $defaultConfig = json_decode($config['default_config'], true);
        
        // If not using custom config, return default
        if (!$config['use_custom_config'] || empty($config['custom_config'])) {
            return [
                'config' => $defaultConfig,
                'is_custom' => false,
                'scanner_info' => [
                    'id' => $config['scanner_id'],
                    'name' => $config['scanner_name'],
                    'type' => $config['scanner_type'],
                    'description' => $config['scanner_description']
                ]
            ];
        }
        
        // Merge custom configuration with default
        $customConfig = json_decode($config['custom_config'], true);
        $effectiveConfig = array_merge($defaultConfig, $customConfig);
        
        return [
            'config' => $effectiveConfig,
            'is_custom' => true,
            'default_config' => $defaultConfig,
            'custom_config' => $customConfig,
            'scanner_info' => [
                'id' => $config['scanner_id'],
                'name' => $config['scanner_name'],
                'type' => $config['scanner_type'],
                'description' => $config['scanner_description']
            ]
        ];
    }
    
    /**
     * Check if product-scanner configuration exists
     */
    public function configExists($productId, $scannerId) {
        $sql = "SELECT COUNT(*) FROM {$this->table} 
                WHERE product_id = :product_id 
                AND scanner_id = :scanner_id 
                AND is_active = 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->bindParam(':scanner_id', $scannerId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }
    
    /**
     * Create or update product scanner configuration
     */
    public function createOrUpdate($productId, $scannerId, $data) {
        // Check if configuration already exists
        if ($this->configExists($productId, $scannerId)) {
            // Update existing configuration
            $sql = "UPDATE {$this->table} 
                    SET use_custom_config = :use_custom_config,
                        custom_config = :custom_config,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE product_id = :product_id 
                    AND scanner_id = :scanner_id 
                    AND is_active = 1";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
            $stmt->bindParam(':scanner_id', $scannerId, PDO::PARAM_INT);
            $stmt->bindParam(':use_custom_config', $data['use_custom_config'], PDO::PARAM_BOOL);
            $stmt->bindParam(':custom_config', $data['custom_config']);
            
            return $stmt->execute();
        } else {
            // Create new configuration
            $createData = [
                'product_id' => $productId,
                'scanner_id' => $scannerId,
                'use_custom_config' => $data['use_custom_config'] ?? false,
                'custom_config' => $data['custom_config'] ?? null,
                'is_active' => true
            ];
            
            return $this->create($createData);
        }
    }
    
    /**
     * Toggle custom configuration usage
     */
    public function toggleCustomConfig($productId, $scannerId, $useCustom) {
        $sql = "UPDATE {$this->table} 
                SET use_custom_config = :use_custom,
                    updated_at = CURRENT_TIMESTAMP
                WHERE product_id = :product_id 
                AND scanner_id = :scanner_id 
                AND is_active = 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->bindParam(':scanner_id', $scannerId, PDO::PARAM_INT);
        $stmt->bindParam(':use_custom', $useCustom, PDO::PARAM_BOOL);
        
        return $stmt->execute();
    }
    
    /**
     * Update custom configuration for a product-scanner
     */
    public function updateCustomConfig($productId, $scannerId, $customConfig) {
        // Validate that custom config is valid JSON
        if (is_array($customConfig)) {
            $customConfig = json_encode($customConfig);
        } elseif (is_string($customConfig)) {
            $decoded = json_decode($customConfig, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Custom configuration must be valid JSON');
            }
        }
        
        $sql = "UPDATE {$this->table} 
                SET custom_config = :custom_config,
                    updated_at = CURRENT_TIMESTAMP
                WHERE product_id = :product_id 
                AND scanner_id = :scanner_id 
                AND is_active = 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->bindParam(':scanner_id', $scannerId, PDO::PARAM_INT);
        $stmt->bindParam(':custom_config', $customConfig);
        
        return $stmt->execute();
    }
    
    /**
     * Get all products using a specific scanner
     */
    public function getProductsByScanner($scannerId) {
        $sql = "
            SELECT 
                psc.*,
                p.name as product_name,
                p.description as product_description
            FROM {$this->table} psc
            INNER JOIN products p ON psc.product_id = p.id
            WHERE psc.scanner_id = :scanner_id 
            AND psc.is_active = 1
            ORDER BY p.name ASC
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':scanner_id', $scannerId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Soft delete all configurations for a scanner (when scanner is deleted)
     */
    public function deactivateByScanner($scannerId) {
        $sql = "UPDATE {$this->table} 
                SET is_active = 0,
                    updated_at = CURRENT_TIMESTAMP
                WHERE scanner_id = :scanner_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':scanner_id', $scannerId, PDO::PARAM_INT);
        return $stmt->execute();
    }
    
    /**
     * Soft delete all configurations for a product (when product is deleted)
     */
    public function deactivateByProduct($productId) {
        $sql = "UPDATE {$this->table} 
                SET is_active = 0,
                    updated_at = CURRENT_TIMESTAMP
                WHERE product_id = :product_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        return $stmt->execute();
    }
    
    /**
     * Create default configurations for a product with all available scanners
     */
    public function createDefaultConfigsForProduct($productId) {
        // Get all active scanners
        $sql = "SELECT id FROM scanners WHERE is_active = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $scanners = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $created = 0;
        foreach ($scanners as $scanner) {
            if (!$this->configExists($productId, $scanner['id'])) {
                $this->create([
                    'product_id' => $productId,
                    'scanner_id' => $scanner['id'],
                    'use_custom_config' => false,
                    'custom_config' => null,
                    'is_active' => true
                ]);
                $created++;
            }
        }
        
        return $created;
    }
    
    /**
     * Create default configurations for a scanner with all existing products
     */
    public function createDefaultConfigsForScanner($scannerId) {
        // Get all products
        $sql = "SELECT id FROM products";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $created = 0;
        foreach ($products as $product) {
            if (!$this->configExists($product['id'], $scannerId)) {
                $this->create([
                    'product_id' => $product['id'],
                    'scanner_id' => $scannerId,
                    'use_custom_config' => false,
                    'custom_config' => null,
                    'is_active' => true
                ]);
                $created++;
            }
        }
        
        return $created;
    }
    
    /**
     * Validate custom configuration against scanner type requirements
     */
    public function validateCustomConfig($scannerId, $customConfig) {
        // Get scanner type
        $sql = "SELECT scanner_type, default_config FROM scanners WHERE id = :scanner_id AND is_active = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':scanner_id', $scannerId, PDO::PARAM_INT);
        $stmt->execute();
        $scanner = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$scanner) {
            return ['Scanner not found or inactive'];
        }
        
        // Parse configurations
        if (is_string($customConfig)) {
            $customConfig = json_decode($customConfig, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return ['Custom configuration must be valid JSON'];
            }
        }
        
        $defaultConfig = json_decode($scanner['default_config'], true);
        $errors = [];
        
        // Validate that custom config only overrides existing keys
        foreach ($customConfig as $key => $value) {
            if (!array_key_exists($key, $defaultConfig)) {
                $errors[] = "Invalid configuration key: {$key}";
            }
        }
        
        // Type-specific validation could be added here
        // For now, we just check that keys exist in default config
        
        return $errors;
    }
}
?>