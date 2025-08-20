<?php
require_once 'BaseBusinessObject.php';
require_once __DIR__ . '/../models/Scanner.php';
require_once __DIR__ . '/../models/ProductScannerConfig.php';

/**
 * Scanner Business Object
 * 
 * Handles all business logic related to global scanner management.
 * This includes CRUD operations, validation, and business rules enforcement.
 */
class ScannerBusinessObject extends BaseBusinessObject {
    private $scannerModel;
    private $productScannerConfigModel;
    
    public function __construct() {
        parent::__construct();
        $this->scannerModel = new Scanner();
        $this->productScannerConfigModel = new ProductScannerConfig();
    }
    
    /**
     * Get all active scanners with usage statistics
     */
    public function getAllScanners() {
        try {
            $this->logOperation('getAllScanners', 'Retrieving all active scanners');
            
            $scanners = $this->scannerModel->getScannersWithUsageCount();
            
            // Decode JSON configurations for easier frontend handling
            foreach ($scanners as &$scanner) {
                $scanner['default_config'] = json_decode($scanner['default_config'], true);
                $scanner['can_delete'] = $scanner['product_config_count'] == 0;
            }
            
            return $scanners;
            
        } catch (Exception $e) {
            $this->logOperation('getAllScanners', 'Failed: ' . $e->getMessage());
            throw new BusinessException('Failed to retrieve scanners: ' . $e->getMessage());
        }
    }
    
    /**
     * Get scanner by ID
     */
    public function getScannerById($id) {
        try {
            $this->validateRequiredFields(['id' => $id], ['id']);
            
            if (!is_numeric($id) || $id <= 0) {
                throw new ValidationException('Invalid scanner ID');
            }
            
            $this->logOperation('getScannerById', "Retrieving scanner ID: {$id}");
            
            $scanner = $this->scannerModel->getActiveById($id);
            
            if (!$scanner) {
                throw new EntityNotFoundException('Scanner not found');
            }
            
            // Decode JSON configuration
            $scanner['default_config'] = json_decode($scanner['default_config'], true);
            
            return $scanner;
            
        } catch (BusinessException $e) {
            throw $e;
        } catch (Exception $e) {
            $this->logOperation('getScannerById', 'Failed: ' . $e->getMessage());
            throw new BusinessException('Failed to retrieve scanner: ' . $e->getMessage());
        }
    }
    
    /**
     * Create a new scanner
     */
    public function createScanner($data) {
        return $this->executeWithTransaction(function() use ($data) {
            try {
                $data = $this->sanitizeInput($data);
                $this->logOperation('createScanner', 'Creating new scanner: ' . ($data['name'] ?? 'unnamed'));
                
                // Validate required fields
                $this->validateRequiredFields($data, ['name', 'scanner_type', 'default_config']);
                
                // Business rule: Check scanner limit
                if (!$this->scannerModel->canAddScanner()) {
                    throw new BusinessRuleException(
                        'Cannot create scanner. Maximum limit of ' . Scanner::MAX_SCANNERS . ' scanners reached.'
                    );
                }
                
                // Validate scanner data
                $this->validateScannerData($data);
                
                // Create the scanner
                $scannerId = $this->scannerModel->create($data);
                
                if (!$scannerId) {
                    throw new BusinessException('Failed to create scanner');
                }
                
                // Create default configurations for all existing products
                $configsCreated = $this->productScannerConfigModel->createDefaultConfigsForScanner($scannerId);
                
                $this->logOperation('createScanner', "Scanner created successfully. ID: {$scannerId}, Configs created: {$configsCreated}");
                
                // Return the created scanner
                return $this->getScannerById($scannerId);
                
            } catch (BusinessException $e) {
                throw $e;
            } catch (Exception $e) {
                $this->logOperation('createScanner', 'Failed: ' . $e->getMessage());
                throw new BusinessException('Failed to create scanner: ' . $e->getMessage());
            }
        });
    }
    
    /**
     * Update an existing scanner
     */
    public function updateScanner($id, $data) {
        return $this->executeWithTransaction(function() use ($id, $data) {
            try {
                $data = $this->sanitizeInput($data);
                $this->logOperation('updateScanner', "Updating scanner ID: {$id}");
                
                // Validate ID
                if (!is_numeric($id) || $id <= 0) {
                    throw new ValidationException('Invalid scanner ID');
                }
                
                // Check if scanner exists
                $existingScanner = $this->scannerModel->getActiveById($id);
                if (!$existingScanner) {
                    throw new EntityNotFoundException('Scanner not found');
                }
                
                // Validate update data
                if (!empty($data)) {
                    $this->validateScannerData($data, true, $id);
                }
                
                // Update the scanner
                $success = $this->scannerModel->update($id, $data);
                
                if (!$success) {
                    throw new BusinessException('Failed to update scanner');
                }
                
                $this->logOperation('updateScanner', "Scanner updated successfully. ID: {$id}");
                
                // Return the updated scanner
                return $this->getScannerById($id);
                
            } catch (BusinessException $e) {
                throw $e;
            } catch (Exception $e) {
                $this->logOperation('updateScanner', 'Failed: ' . $e->getMessage());
                throw new BusinessException('Failed to update scanner: ' . $e->getMessage());
            }
        });
    }
    
    /**
     * Delete a scanner (soft delete)
     */
    public function deleteScanner($id) {
        return $this->executeWithTransaction(function() use ($id) {
            try {
                $this->logOperation('deleteScanner', "Deleting scanner ID: {$id}");
                
                // Validate ID
                if (!is_numeric($id) || $id <= 0) {
                    throw new ValidationException('Invalid scanner ID');
                }
                
                // Check if scanner exists
                $existingScanner = $this->scannerModel->getActiveById($id);
                if (!$existingScanner) {
                    throw new EntityNotFoundException('Scanner not found');
                }
                
                // Get products using this scanner for notification
                $affectedProducts = $this->productScannerConfigModel->getProductsByScanner($id);
                
                // Soft delete the scanner
                $success = $this->scannerModel->softDelete($id);
                
                if (!$success) {
                    throw new BusinessException('Failed to delete scanner');
                }
                
                // Deactivate all product configurations for this scanner
                $this->productScannerConfigModel->deactivateByScanner($id);
                
                $this->logOperation('deleteScanner', "Scanner deleted successfully. ID: {$id}, Affected products: " . count($affectedProducts));
                
                return [
                    'success' => true,
                    'affected_products' => $affectedProducts,
                    'message' => 'Scanner deleted successfully'
                ];
                
            } catch (BusinessException $e) {
                throw $e;
            } catch (Exception $e) {
                $this->logOperation('deleteScanner', 'Failed: ' . $e->getMessage());
                throw new BusinessException('Failed to delete scanner: ' . $e->getMessage());
            }
        });
    }
    
    /**
     * Get scanner types and their default configuration templates
     */
    public function getScannerTypes() {
        try {
            $types = [];
            
            foreach (Scanner::VALID_SCANNER_TYPES as $type) {
                $types[$type] = [
                    'name' => ucfirst($type),
                    'default_config' => Scanner::getDefaultConfigTemplate($type)
                ];
            }
            
            return $types;
            
        } catch (Exception $e) {
            throw new BusinessException('Failed to retrieve scanner types: ' . $e->getMessage());
        }
    }
    
    /**
     * Check if more scanners can be added
     */
    public function canAddScanner() {
        try {
            return [
                'can_add' => $this->scannerModel->canAddScanner(),
                'current_count' => $this->scannerModel->getActiveCount(),
                'max_allowed' => Scanner::MAX_SCANNERS
            ];
            
        } catch (Exception $e) {
            throw new BusinessException('Failed to check scanner limit: ' . $e->getMessage());
        }
    }
    
    /**
     * Validate scanner data with business rules
     */
    private function validateScannerData($data, $isUpdate = false, $currentId = null) {
        // Use model validation
        $errors = $this->scannerModel->validate($data, $isUpdate, $currentId);
        
        if (!empty($errors)) {
            throw new ValidationException(implode(', ', $errors));
        }
        
        // Additional business rule validations can be added here
        
        // Validate configuration completeness
        if (isset($data['scanner_type']) && isset($data['default_config'])) {
            $this->validateConfigurationCompleteness($data['scanner_type'], $data['default_config']);
        }
    }
    
    /**
     * Validate that configuration is complete for the scanner type
     */
    private function validateConfigurationCompleteness($scannerType, $config) {
        if (is_string($config)) {
            $config = json_decode($config, true);
        }
        
        $template = Scanner::getDefaultConfigTemplate($scannerType);
        $missingFields = [];
        
        foreach (array_keys($template) as $requiredField) {
            if (!array_key_exists($requiredField, $config)) {
                $missingFields[] = $requiredField;
            }
        }
        
        if (!empty($missingFields)) {
            throw new ValidationException(
                'Configuration missing required fields for ' . $scannerType . ' scanner: ' . 
                implode(', ', $missingFields)
            );
        }
    }
    
    /**
     * Get scanner statistics
     */
    public function getScannerStatistics() {
        try {
            $stats = [
                'total_scanners' => $this->scannerModel->getActiveCount(),
                'max_allowed' => Scanner::MAX_SCANNERS,
                'can_add_more' => $this->scannerModel->canAddScanner(),
                'scanner_types' => []
            ];
            
            // Get type distribution
            $sql = "SELECT scanner_type, COUNT(*) as count FROM scanners WHERE is_active = 1 GROUP BY scanner_type";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $typeStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($typeStats as $typeStat) {
                $stats['scanner_types'][$typeStat['scanner_type']] = (int)$typeStat['count'];
            }
            
            return $stats;
            
        } catch (Exception $e) {
            throw new BusinessException('Failed to retrieve scanner statistics: ' . $e->getMessage());
        }
    }
}
?>