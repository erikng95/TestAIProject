<?php
require_once 'BaseBusinessObject.php';
require_once __DIR__ . '/../models/Scanner.php';
require_once __DIR__ . '/../models/ProductScannerConfig.php';
require_once __DIR__ . '/../models/Product.php';

/**
 * Product Scanner Business Object
 * 
 * Handles all business logic related to product-specific scanner configurations.
 * This includes managing custom configurations, merging configs, and validation.
 */
class ProductScannerBusinessObject extends BaseBusinessObject {
    private $scannerModel;
    private $productScannerConfigModel;
    private $productModel;
    
    public function __construct() {
        parent::__construct();
        $this->scannerModel = new Scanner();
        $this->productScannerConfigModel = new ProductScannerConfig();
        $this->productModel = new Product();
    }
    
    /**
     * Get all scanner configurations for a specific product
     */
    public function getProductScannerConfigs($productId) {
        try {
            $this->validateRequiredFields(['product_id' => $productId], ['product_id']);
            
            if (!is_numeric($productId) || $productId <= 0) {
                throw new ValidationException('Invalid product ID');
            }
            
            $this->logOperation('getProductScannerConfigs', "Retrieving scanner configs for product ID: {$productId}");
            
            // Verify product exists
            $product = $this->productModel->getById($productId);
            if (!$product) {
                throw new EntityNotFoundException('Product not found');
            }
            
            // Get configurations
            $configs = $this->productScannerConfigModel->getByProductId($productId);
            
            // Process configurations to include effective config
            foreach ($configs as &$config) {
                $effectiveConfig = $this->getEffectiveConfig($productId, $config['scanner_id']);
                $config['effective_config'] = $effectiveConfig['config'];
                $config['is_using_custom'] = $effectiveConfig['is_custom'];
                
                if ($effectiveConfig['is_custom']) {
                    $config['default_config_decoded'] = $effectiveConfig['default_config'];
                    $config['custom_config_decoded'] = $effectiveConfig['custom_config'];
                } else {
                    $config['default_config_decoded'] = json_decode($config['default_config'], true);
                }
            }
            
            return $configs;
            
        } catch (BusinessException $e) {
            throw $e;
        } catch (Exception $e) {
            $this->logOperation('getProductScannerConfigs', 'Failed: ' . $e->getMessage());
            throw new BusinessException('Failed to retrieve product scanner configurations: ' . $e->getMessage());
        }
    }
    
    /**
     * Get effective configuration for a specific product-scanner combination
     */
    public function getEffectiveConfig($productId, $scannerId) {
        try {
            $this->validateRequiredFields([
                'product_id' => $productId,
                'scanner_id' => $scannerId
            ], ['product_id', 'scanner_id']);
            
            if (!is_numeric($productId) || $productId <= 0) {
                throw new ValidationException('Invalid product ID');
            }
            
            if (!is_numeric($scannerId) || $scannerId <= 0) {
                throw new ValidationException('Invalid scanner ID');
            }
            
            $this->logOperation('getEffectiveConfig', "Getting effective config for product {$productId}, scanner {$scannerId}");
            
            $effectiveConfig = $this->productScannerConfigModel->getEffectiveConfig($productId, $scannerId);
            
            if (!$effectiveConfig) {
                throw new EntityNotFoundException('Product-scanner configuration not found');
            }
            
            return $effectiveConfig;
            
        } catch (BusinessException $e) {
            throw $e;
        } catch (Exception $e) {
            $this->logOperation('getEffectiveConfig', 'Failed: ' . $e->getMessage());
            throw new BusinessException('Failed to get effective configuration: ' . $e->getMessage());
        }
    }
    
    /**
     * Toggle custom configuration usage for a product-scanner
     */
    public function toggleCustomConfig($productId, $scannerId, $useCustom) {
        return $this->executeWithTransaction(function() use ($productId, $scannerId, $useCustom) {
            try {
                $this->validateRequiredFields([
                    'product_id' => $productId,
                    'scanner_id' => $scannerId,
                    'use_custom' => $useCustom
                ], ['product_id', 'scanner_id', 'use_custom']);
                
                if (!is_numeric($productId) || $productId <= 0) {
                    throw new ValidationException('Invalid product ID');
                }
                
                if (!is_numeric($scannerId) || $scannerId <= 0) {
                    throw new ValidationException('Invalid scanner ID');
                }
                
                $this->logOperation('toggleCustomConfig', "Toggling custom config for product {$productId}, scanner {$scannerId} to " . ($useCustom ? 'enabled' : 'disabled'));
                
                // Verify the configuration exists
                if (!$this->productScannerConfigModel->configExists($productId, $scannerId)) {
                    throw new EntityNotFoundException('Product-scanner configuration not found');
                }
                
                // Verify scanner is still active
                $scanner = $this->scannerModel->getActiveById($scannerId);
                if (!$scanner) {
                    throw new BusinessRuleException('Cannot configure inactive or deleted scanner');
                }
                
                // Toggle the setting
                $success = $this->productScannerConfigModel->toggleCustomConfig($productId, $scannerId, $useCustom);
                
                if (!$success) {
                    throw new BusinessException('Failed to toggle custom configuration');
                }
                
                $this->logOperation('toggleCustomConfig', "Custom config toggled successfully");
                
                // Return updated effective configuration
                return $this->getEffectiveConfig($productId, $scannerId);
                
            } catch (BusinessException $e) {
                throw $e;
            } catch (Exception $e) {
                $this->logOperation('toggleCustomConfig', 'Failed: ' . $e->getMessage());
                throw new BusinessException('Failed to toggle custom configuration: ' . $e->getMessage());
            }
        });
    }
    
    /**
     * Update custom configuration for a product-scanner
     */
    public function updateProductScannerConfig($productId, $scannerId, $customConfig) {
        return $this->executeWithTransaction(function() use ($productId, $scannerId, $customConfig) {
            try {
                $this->validateRequiredFields([
                    'product_id' => $productId,
                    'scanner_id' => $scannerId,
                    'custom_config' => $customConfig
                ], ['product_id', 'scanner_id', 'custom_config']);
                
                if (!is_numeric($productId) || $productId <= 0) {
                    throw new ValidationException('Invalid product ID');
                }
                
                if (!is_numeric($scannerId) || $scannerId <= 0) {
                    throw new ValidationException('Invalid scanner ID');
                }
                
                $this->logOperation('updateProductScannerConfig', "Updating custom config for product {$productId}, scanner {$scannerId}");
                
                // Verify the configuration exists
                if (!$this->productScannerConfigModel->configExists($productId, $scannerId)) {
                    throw new EntityNotFoundException('Product-scanner configuration not found');
                }
                
                // Verify scanner is still active
                $scanner = $this->scannerModel->getActiveById($scannerId);
                if (!$scanner) {
                    throw new BusinessRuleException('Cannot configure inactive or deleted scanner');
                }
                
                // Validate custom configuration
                $this->validateCustomConfiguration($scannerId, $customConfig);
                
                // Update the custom configuration
                $success = $this->productScannerConfigModel->updateCustomConfig($productId, $scannerId, $customConfig);
                
                if (!$success) {
                    throw new BusinessException('Failed to update custom configuration');
                }
                
                // Ensure custom config is enabled
                $this->productScannerConfigModel->toggleCustomConfig($productId, $scannerId, true);
                
                $this->logOperation('updateProductScannerConfig', "Custom config updated successfully");
                
                // Return updated effective configuration
                return $this->getEffectiveConfig($productId, $scannerId);
                
            } catch (BusinessException $e) {
                throw $e;
            } catch (Exception $e) {
                $this->logOperation('updateProductScannerConfig', 'Failed: ' . $e->getMessage());
                throw new BusinessException('Failed to update product scanner configuration: ' . $e->getMessage());
            }
        });
    }
    
    /**
     * Create or update product scanner configuration
     */
    public function createOrUpdateProductScannerConfig($productId, $scannerId, $data) {
        return $this->executeWithTransaction(function() use ($productId, $scannerId, $data) {
            try {
                $this->validateRequiredFields([
                    'product_id' => $productId,
                    'scanner_id' => $scannerId
                ], ['product_id', 'scanner_id']);
                
                if (!is_numeric($productId) || $productId <= 0) {
                    throw new ValidationException('Invalid product ID');
                }
                
                if (!is_numeric($scannerId) || $scannerId <= 0) {
                    throw new ValidationException('Invalid scanner ID');
                }
                
                $this->logOperation('createOrUpdateProductScannerConfig', "Creating/updating config for product {$productId}, scanner {$scannerId}");
                
                // Verify product and scanner exist
                $product = $this->productModel->getById($productId);
                if (!$product) {
                    throw new EntityNotFoundException('Product not found');
                }
                
                $scanner = $this->scannerModel->getActiveById($scannerId);
                if (!$scanner) {
                    throw new EntityNotFoundException('Scanner not found or inactive');
                }
                
                // Validate custom configuration if provided
                if (isset($data['custom_config']) && !empty($data['custom_config'])) {
                    $this->validateCustomConfiguration($scannerId, $data['custom_config']);
                }
                
                // Prepare data
                $configData = [
                    'use_custom_config' => $data['use_custom_config'] ?? false,
                    'custom_config' => isset($data['custom_config']) ? 
                        (is_array($data['custom_config']) ? json_encode($data['custom_config']) : $data['custom_config']) : 
                        null
                ];
                
                // Create or update
                $success = $this->productScannerConfigModel->createOrUpdate($productId, $scannerId, $configData);
                
                if (!$success) {
                    throw new BusinessException('Failed to create or update configuration');
                }
                
                $this->logOperation('createOrUpdateProductScannerConfig', "Configuration created/updated successfully");
                
                // Return effective configuration
                return $this->getEffectiveConfig($productId, $scannerId);
                
            } catch (BusinessException $e) {
                throw $e;
            } catch (Exception $e) {
                $this->logOperation('createOrUpdateProductScannerConfig', 'Failed: ' . $e->getMessage());
                throw new BusinessException('Failed to create or update product scanner configuration: ' . $e->getMessage());
            }
        });
    }
    
    /**
     * Initialize scanner configurations for a new product
     */
    public function initializeProductScannerConfigs($productId) {
        return $this->executeWithTransaction(function() use ($productId) {
            try {
                $this->validateRequiredFields(['product_id' => $productId], ['product_id']);
                
                if (!is_numeric($productId) || $productId <= 0) {
                    throw new ValidationException('Invalid product ID');
                }
                
                $this->logOperation('initializeProductScannerConfigs', "Initializing scanner configs for product {$productId}");
                
                // Verify product exists
                $product = $this->productModel->getById($productId);
                if (!$product) {
                    throw new EntityNotFoundException('Product not found');
                }
                
                // Create default configurations for all active scanners
                $configsCreated = $this->productScannerConfigModel->createDefaultConfigsForProduct($productId);
                
                $this->logOperation('initializeProductScannerConfigs', "Initialized {$configsCreated} scanner configurations");
                
                return [
                    'configs_created' => $configsCreated,
                    'configurations' => $this->getProductScannerConfigs($productId)
                ];
                
            } catch (BusinessException $e) {
                throw $e;
            } catch (Exception $e) {
                $this->logOperation('initializeProductScannerConfigs', 'Failed: ' . $e->getMessage());
                throw new BusinessException('Failed to initialize product scanner configurations: ' . $e->getMessage());
            }
        });
    }
    
    /**
     * Get available scanners for a product (all active scanners)
     */
    public function getAvailableScannersForProduct($productId) {
        try {
            $this->validateRequiredFields(['product_id' => $productId], ['product_id']);
            
            if (!is_numeric($productId) || $productId <= 0) {
                throw new ValidationException('Invalid product ID');
            }
            
            $this->logOperation('getAvailableScannersForProduct', "Getting available scanners for product {$productId}");
            
            // Get all active scanners
            $scanners = $this->scannerModel->getAllActive();
            
            // Decode configurations and check if product has config for each
            foreach ($scanners as &$scanner) {
                $scanner['default_config'] = json_decode($scanner['default_config'], true);
                $scanner['has_product_config'] = $this->productScannerConfigModel->configExists($productId, $scanner['id']);
                
                if ($scanner['has_product_config']) {
                    $effectiveConfig = $this->getEffectiveConfig($productId, $scanner['id']);
                    $scanner['product_config'] = $effectiveConfig;
                }
            }
            
            return $scanners;
            
        } catch (BusinessException $e) {
            throw $e;
        } catch (Exception $e) {
            $this->logOperation('getAvailableScannersForProduct', 'Failed: ' . $e->getMessage());
            throw new BusinessException('Failed to get available scanners: ' . $e->getMessage());
        }
    }
    
    /**
     * Validate custom configuration against scanner requirements
     */
    private function validateCustomConfiguration($scannerId, $customConfig) {
        $errors = $this->productScannerConfigModel->validateCustomConfig($scannerId, $customConfig);
        
        if (!empty($errors)) {
            throw new ValidationException('Custom configuration validation failed: ' . implode(', ', $errors));
        }
    }
    
    /**
     * Handle orphaned configurations when a scanner is deleted
     */
    public function handleOrphanedConfigurations($scannerId) {
        try {
            $this->logOperation('handleOrphanedConfigurations', "Handling orphaned configs for scanner {$scannerId}");
            
            // Get affected products before deactivation
            $affectedProducts = $this->productScannerConfigModel->getProductsByScanner($scannerId);
            
            // Deactivate configurations
            $this->productScannerConfigModel->deactivateByScanner($scannerId);
            
            $this->logOperation('handleOrphanedConfigurations', "Handled " . count($affectedProducts) . " orphaned configurations");
            
            return $affectedProducts;
            
        } catch (Exception $e) {
            $this->logOperation('handleOrphanedConfigurations', 'Failed: ' . $e->getMessage());
            throw new BusinessException('Failed to handle orphaned configurations: ' . $e->getMessage());
        }
    }
}
?>