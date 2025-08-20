<?php
require_once 'BaseModel.php';

/**
 * Scanner Model
 * 
 * Handles global scanner definitions and operations.
 * Manages the main scanners table with validation and business rules.
 */
class Scanner extends BaseModel {
    protected $table = 'scanners';
    protected $primaryKey = 'id';
    
    // Fillable fields for mass assignment protection
    protected $fillable = [
        'name',
        'description', 
        'scanner_type',
        'default_config',
        'is_active'
    ];
    
    // Valid scanner types
    const VALID_SCANNER_TYPES = ['barcode', 'qr', 'rfid', 'nfc'];
    
    // Maximum number of scanners allowed
    const MAX_SCANNERS = 2;
    
    /**
     * Get all active scanners
     */
    public function getAllActive() {
        $sql = "SELECT * FROM {$this->table} WHERE is_active = 1 ORDER BY created_at ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get scanner by ID with active check
     */
    public function getActiveById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id AND is_active = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Check if scanner name is unique (excluding current ID for updates)
     */
    public function isNameUnique($name, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE name = :name";
        $params = [':name' => $name];
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() == 0;
    }
    
    /**
     * Get current count of active scanners
     */
    public function getActiveCount() {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE is_active = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }
    
    /**
     * Check if we can add more scanners (respects limit)
     */
    public function canAddScanner() {
        return $this->getActiveCount() < self::MAX_SCANNERS;
    }
    
    /**
     * Validate scanner data
     */
    public function validate($data, $isUpdate = false, $currentId = null) {
        $errors = [];
        
        // Required fields validation
        if (!$isUpdate || isset($data['name'])) {
            if (empty($data['name'])) {
                $errors[] = 'Scanner name is required';
            } elseif (strlen($data['name']) > 100) {
                $errors[] = 'Scanner name cannot exceed 100 characters';
            } elseif (!$this->isNameUnique($data['name'], $currentId)) {
                $errors[] = 'Scanner name must be unique';
            }
        }
        
        if (!$isUpdate || isset($data['scanner_type'])) {
            if (empty($data['scanner_type'])) {
                $errors[] = 'Scanner type is required';
            } elseif (!in_array($data['scanner_type'], self::VALID_SCANNER_TYPES)) {
                $errors[] = 'Invalid scanner type. Must be one of: ' . implode(', ', self::VALID_SCANNER_TYPES);
            }
        }
        
        if (!$isUpdate || isset($data['default_config'])) {
            if (empty($data['default_config'])) {
                $errors[] = 'Default configuration is required';
            } else {
                // Validate JSON format
                if (is_string($data['default_config'])) {
                    $decoded = json_decode($data['default_config'], true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $errors[] = 'Default configuration must be valid JSON';
                    } else {
                        // Validate configuration structure based on scanner type
                        $configErrors = $this->validateConfigStructure($data['scanner_type'], $decoded);
                        $errors = array_merge($errors, $configErrors);
                    }
                }
            }
        }
        
        // Check scanner limit for new scanners
        if (!$isUpdate && !$this->canAddScanner()) {
            $errors[] = 'Maximum number of scanners (' . self::MAX_SCANNERS . ') already reached';
        }
        
        return $errors;
    }
    
    /**
     * Validate configuration structure based on scanner type
     */
    private function validateConfigStructure($scannerType, $config) {
        $errors = [];
        
        if (!is_array($config)) {
            return ['Configuration must be a valid JSON object'];
        }
        
        switch ($scannerType) {
            case 'barcode':
                $requiredFields = ['scan_timeout', 'beep_enabled', 'scan_mode', 'supported_formats', 'sensitivity'];
                break;
            case 'qr':
                $requiredFields = ['scan_timeout', 'beep_enabled', 'scan_mode', 'max_data_length', 'error_correction'];
                break;
            case 'rfid':
                $requiredFields = ['read_range', 'frequency', 'power_level', 'read_timeout'];
                break;
            case 'nfc':
                $requiredFields = ['touch_timeout', 'auto_connect', 'data_format'];
                break;
            default:
                return ['Unknown scanner type for validation'];
        }
        
        foreach ($requiredFields as $field) {
            if (!array_key_exists($field, $config)) {
                $errors[] = "Missing required configuration field: {$field}";
            }
        }
        
        return $errors;
    }
    
    /**
     * Create scanner with validation
     */
    public function create($data) {
        // Validate data
        $errors = $this->validate($data);
        if (!empty($errors)) {
            throw new Exception('Validation failed: ' . implode(', ', $errors));
        }
        
        // Ensure JSON encoding for config
        if (is_array($data['default_config'])) {
            $data['default_config'] = json_encode($data['default_config']);
        }
        
        return parent::create($data);
    }
    
    /**
     * Update scanner with validation
     */
    public function update($id, $data) {
        // Validate data
        $errors = $this->validate($data, true, $id);
        if (!empty($errors)) {
            throw new Exception('Validation failed: ' . implode(', ', $errors));
        }
        
        // Ensure JSON encoding for config if provided
        if (isset($data['default_config']) && is_array($data['default_config'])) {
            $data['default_config'] = json_encode($data['default_config']);
        }
        
        return parent::update($id, $data);
    }
    
    /**
     * Soft delete scanner (set is_active = 0)
     */
    public function softDelete($id) {
        return $this->update($id, ['is_active' => 0]);
    }
    
    /**
     * Get scanners with product configuration counts
     */
    public function getScannersWithUsageCount() {
        $sql = "
            SELECT 
                s.*,
                COUNT(psc.id) as product_config_count
            FROM {$this->table} s
            LEFT JOIN product_scanner_configs psc ON s.id = psc.scanner_id AND psc.is_active = 1
            WHERE s.is_active = 1
            GROUP BY s.id
            ORDER BY s.created_at ASC
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get default configuration template for scanner type
     */
    public static function getDefaultConfigTemplate($scannerType) {
        $templates = [
            'barcode' => [
                'scan_timeout' => 5000,
                'beep_enabled' => true,
                'scan_mode' => 'continuous',
                'supported_formats' => ['CODE128', 'EAN13', 'UPC'],
                'sensitivity' => 'medium'
            ],
            'qr' => [
                'scan_timeout' => 3000,
                'beep_enabled' => false,
                'scan_mode' => 'single',
                'max_data_length' => 2048,
                'error_correction' => 'medium'
            ],
            'rfid' => [
                'read_range' => 10,
                'frequency' => '13.56MHz',
                'power_level' => 'medium',
                'read_timeout' => 2000
            ],
            'nfc' => [
                'touch_timeout' => 1000,
                'auto_connect' => true,
                'data_format' => 'NDEF'
            ]
        ];
        
        return $templates[$scannerType] ?? [];
    }
}
?>