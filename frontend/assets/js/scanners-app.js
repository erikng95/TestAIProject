/**
 * Scanner Management Application
 * 
 * Handles all scanner-related functionality for the Tech Dashboard
 */

class ScannerManager {
    constructor() {
        this.scanners = [];
        this.scannerTypes = {};
        this.currentEditingScanner = null;
        this.currentDeletingScanner = null;
        
        this.initializeEventListeners();
        this.loadScannerTypes();
    }

    /**
     * Initialize event listeners
     */
    initializeEventListeners() {
        // Main buttons
        document.getElementById('addScannerBtn')?.addEventListener('click', () => this.showAddScannerModal());
        document.getElementById('refreshScannersBtn')?.addEventListener('click', () => this.loadScanners());
        
        // Modal controls
        document.getElementById('closeScannerModal')?.addEventListener('click', () => this.closeScannerModal());
        document.getElementById('cancelScannerBtn')?.addEventListener('click', () => this.closeScannerModal());
        document.getElementById('scannerForm')?.addEventListener('submit', (e) => this.handleScannerSubmit(e));
        
        // Scanner type change
        document.getElementById('scannerType')?.addEventListener('change', (e) => this.handleScannerTypeChange(e));
        
        // Delete modal controls
        document.getElementById('closeDeleteModal')?.addEventListener('click', () => this.closeDeleteModal());
        document.getElementById('cancelDeleteBtn')?.addEventListener('click', () => this.closeDeleteModal());
        document.getElementById('confirmDeleteBtn')?.addEventListener('click', () => this.confirmDeleteScanner());
        
        // Close modals when clicking outside
        window.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                this.closeScannerModal();
                this.closeDeleteModal();
            }
        });
    }

    /**
     * Load scanner types from API
     */
    async loadScannerTypes() {
        try {
            const response = await apiService.getScannerTypes();
            if (response.success) {
                this.scannerTypes = response.data;
                debugLog('Scanner types loaded:', this.scannerTypes);
            }
        } catch (error) {
            console.error('Failed to load scanner types:', error);
            showNotification('Failed to load scanner types', 'error');
        }
    }

    /**
     * Load scanners from API
     */
    async loadScanners() {
        try {
            showLoading('scannersContainer');
            
            const [scannersResponse, limitResponse, statsResponse] = await Promise.all([
                apiService.getScanners(),
                apiService.getScannerLimit(),
                apiService.getScannerStatistics()
            ]);

            if (scannersResponse.success) {
                this.scanners = scannersResponse.data;
                this.renderScanners();
            }

            if (limitResponse.success) {
                this.updateLimitInfo(limitResponse.data);
            }

            if (statsResponse.success) {
                this.updateScannerStats(statsResponse.data);
            }

        } catch (error) {
            console.error('Failed to load scanners:', error);
            showError('scannersContainer', 'Failed to load scanners: ' + error.message);
            showNotification('Failed to load scanners', 'error');
        }
    }

    /**
     * Render scanners list
     */
    renderScanners() {
        const container = document.getElementById('scannersContainer');
        
        if (this.scanners.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <h4>No Scanners Found</h4>
                    <p>Add your first scanner to get started.</p>
                    <button class="btn btn-primary" onclick="scannerManager.showAddScannerModal()">Add Scanner</button>
                </div>
            `;
            return;
        }

        const scannersHtml = this.scanners.map(scanner => this.renderScannerCard(scanner)).join('');
        container.innerHTML = `<div class="scanners-grid">${scannersHtml}</div>`;
    }

    /**
     * Render individual scanner card
     */
    renderScannerCard(scanner) {
        const typeLabel = scanner.scanner_type.charAt(0).toUpperCase() + scanner.scanner_type.slice(1);
        const canDelete = scanner.can_delete;
        const usageCount = scanner.product_config_count || 0;

        return `
            <div class="scanner-card" data-scanner-id="${scanner.id}">
                <div class="scanner-header">
                    <h4 class="scanner-name">${escapeHtml(scanner.name)}</h4>
                    <span class="scanner-type-badge ${scanner.scanner_type}">${typeLabel}</span>
                </div>
                
                <div class="scanner-body">
                    <p class="scanner-description">${escapeHtml(scanner.description || 'No description')}</p>
                    
                    <div class="scanner-info">
                        <div class="info-item">
                            <span class="label">Type:</span>
                            <span class="value">${typeLabel}</span>
                        </div>
                        <div class="info-item">
                            <span class="label">Products Using:</span>
                            <span class="value">${usageCount}</span>
                        </div>
                        <div class="info-item">
                            <span class="label">Created:</span>
                            <span class="value">${formatDate(scanner.created_at)}</span>
                        </div>
                    </div>
                    
                    <div class="scanner-config-preview">
                        <strong>Configuration:</strong>
                        <div class="config-preview">
                            ${this.renderConfigPreview(scanner.default_config)}
                        </div>
                    </div>
                </div>
                
                <div class="scanner-actions">
                    <button class="btn btn-sm btn-secondary" onclick="scannerManager.showEditScannerModal(${scanner.id})">
                        Edit
                    </button>
                    <button class="btn btn-sm btn-info" onclick="scannerManager.viewScannerConfig(${scanner.id})">
                        View Config
                    </button>
                    <button class="btn btn-sm btn-danger" 
                            onclick="scannerManager.showDeleteScannerModal(${scanner.id})"
                            ${!canDelete ? 'disabled title="Cannot delete: Scanner is in use by products"' : ''}>
                        Delete
                    </button>
                </div>
            </div>
        `;
    }

    /**
     * Render configuration preview
     */
    renderConfigPreview(config) {
        const keys = Object.keys(config).slice(0, 3); // Show first 3 config items
        const preview = keys.map(key => `${key}: ${JSON.stringify(config[key])}`).join(', ');
        const remaining = Object.keys(config).length - keys.length;
        
        return `
            <code>${preview}${remaining > 0 ? `, +${remaining} more...` : ''}</code>
        `;
    }

    /**
     * Update scanner limit information
     */
    updateLimitInfo(limitData) {
        const limitText = document.getElementById('scannerLimitText');
        const addBtn = document.getElementById('addScannerBtn');
        
        if (limitText) {
            limitText.textContent = `${limitData.current_count}/${limitData.max_allowed} scanners`;
            limitText.className = limitData.can_add ? 'limit-ok' : 'limit-reached';
        }
        
        if (addBtn) {
            addBtn.disabled = !limitData.can_add;
            if (!limitData.can_add) {
                addBtn.title = 'Maximum scanner limit reached';
            }
        }
    }

    /**
     * Update scanner statistics
     */
    updateScannerStats(stats) {
        document.getElementById('scannerCount').textContent = stats.total_scanners;
        document.getElementById('totalScanners').textContent = stats.total_scanners; // Dashboard stat
        
        // Update type counts
        document.getElementById('barcodeCount').textContent = stats.scanner_types.barcode || 0;
        document.getElementById('qrCount').textContent = stats.scanner_types.qr || 0;
        document.getElementById('rfidCount').textContent = stats.scanner_types.rfid || 0;
        document.getElementById('nfcCount').textContent = stats.scanner_types.nfc || 0;
    }

    /**
     * Show add scanner modal
     */
    showAddScannerModal() {
        this.currentEditingScanner = null;
        document.getElementById('scannerModalTitle').textContent = 'Add New Scanner';
        document.getElementById('saveScannerBtn').textContent = 'Add Scanner';
        this.resetScannerForm();
        this.showScannerModal();
    }

    /**
     * Show edit scanner modal
     */
    async showEditScannerModal(scannerId) {
        try {
            const scanner = this.scanners.find(s => s.id == scannerId);
            if (!scanner) {
                showNotification('Scanner not found', 'error');
                return;
            }

            this.currentEditingScanner = scanner;
            document.getElementById('scannerModalTitle').textContent = 'Edit Scanner';
            document.getElementById('saveScannerBtn').textContent = 'Update Scanner';
            
            // Populate form
            document.getElementById('scannerName').value = scanner.name;
            document.getElementById('scannerDescription').value = scanner.description || '';
            document.getElementById('scannerType').value = scanner.scanner_type;
            
            // Trigger config rendering
            this.handleScannerTypeChange({ target: { value: scanner.scanner_type } });
            
            // Populate config values
            setTimeout(() => {
                this.populateConfigValues(scanner.default_config);
            }, 100);
            
            this.showScannerModal();

        } catch (error) {
            console.error('Failed to load scanner for editing:', error);
            showNotification('Failed to load scanner details', 'error');
        }
    }

    /**
     * Show scanner modal
     */
    showScannerModal() {
        document.getElementById('scannerModal').style.display = 'block';
        document.body.style.overflow = 'hidden';
    }

    /**
     * Close scanner modal
     */
    closeScannerModal() {
        document.getElementById('scannerModal').style.display = 'none';
        document.body.style.overflow = 'auto';
        this.resetScannerForm();
    }

    /**
     * Reset scanner form
     */
    resetScannerForm() {
        document.getElementById('scannerForm').reset();
        document.getElementById('configContainer').innerHTML = '<div class="config-help">Select a scanner type to see configuration options</div>';
    }

    /**
     * Handle scanner type change
     */
    handleScannerTypeChange(event) {
        const scannerType = event.target.value;
        const configContainer = document.getElementById('configContainer');
        
        if (!scannerType || !this.scannerTypes[scannerType]) {
            configContainer.innerHTML = '<div class="config-help">Select a scanner type to see configuration options</div>';
            return;
        }

        const defaultConfig = this.scannerTypes[scannerType].default_config;
        configContainer.innerHTML = this.renderConfigForm(defaultConfig, scannerType);
    }

    /**
     * Render configuration form
     */
    renderConfigForm(config, scannerType) {
        const configFields = Object.entries(config).map(([key, value]) => {
            return this.renderConfigField(key, value, scannerType);
        }).join('');

        return `
            <div class="config-form">
                <div class="config-header">
                    <strong>${scannerType.toUpperCase()} Configuration</strong>
                </div>
                ${configFields}
            </div>
        `;
    }

    /**
     * Render individual config field
     */
    renderConfigField(key, value, scannerType) {
        const fieldId = `config_${key}`;
        let inputHtml = '';

        if (typeof value === 'boolean') {
            inputHtml = `
                <select id="${fieldId}" name="${key}" class="config-input">
                    <option value="true" ${value ? 'selected' : ''}>True</option>
                    <option value="false" ${!value ? 'selected' : ''}>False</option>
                </select>
            `;
        } else if (Array.isArray(value)) {
            inputHtml = `
                <input type="text" id="${fieldId}" name="${key}" 
                       value="${value.join(', ')}" 
                       class="config-input"
                       placeholder="Comma-separated values">
            `;
        } else if (typeof value === 'number') {
            inputHtml = `
                <input type="number" id="${fieldId}" name="${key}" 
                       value="${value}" 
                       class="config-input">
            `;
        } else {
            inputHtml = `
                <input type="text" id="${fieldId}" name="${key}" 
                       value="${value}" 
                       class="config-input">
            `;
        }

        return `
            <div class="config-field">
                <label for="${fieldId}" class="config-label">
                    ${key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}:
                </label>
                ${inputHtml}
                <small class="config-help">${this.getConfigFieldHelp(key, scannerType)}</small>
            </div>
        `;
    }

    /**
     * Get help text for config fields
     */
    getConfigFieldHelp(key, scannerType) {
        const helpTexts = {
            scan_timeout: 'Timeout in milliseconds for scan operations',
            beep_enabled: 'Enable/disable beep sound on successful scan',
            scan_mode: 'Scanning mode: continuous or single',
            supported_formats: 'Comma-separated list of supported barcode formats',
            sensitivity: 'Scanner sensitivity level: low, medium, high',
            max_data_length: 'Maximum data length for QR codes',
            error_correction: 'Error correction level: low, medium, high',
            read_range: 'RFID read range in centimeters',
            frequency: 'Operating frequency for RFID',
            power_level: 'Power level: low, medium, high',
            read_timeout: 'Read timeout in milliseconds',
            touch_timeout: 'NFC touch timeout in milliseconds',
            auto_connect: 'Automatically connect when device is detected',
            data_format: 'Data format for NFC communication'
        };

        return helpTexts[key] || 'Configuration parameter';
    }

    /**
     * Populate config values for editing
     */
    populateConfigValues(config) {
        Object.entries(config).forEach(([key, value]) => {
            const field = document.getElementById(`config_${key}`);
            if (field) {
                if (Array.isArray(value)) {
                    field.value = value.join(', ');
                } else {
                    field.value = value;
                }
            }
        });
    }

    /**
     * Handle scanner form submission
     */
    async handleScannerSubmit(event) {
        event.preventDefault();
        
        try {
            const formData = new FormData(event.target);
            const scannerData = {
                name: formData.get('name'),
                description: formData.get('description'),
                scanner_type: formData.get('scanner_type'),
                default_config: this.collectConfigData(formData)
            };

            // Validate required fields
            if (!scannerData.name || !scannerData.scanner_type) {
                showNotification('Please fill in all required fields', 'error');
                return;
            }

            const saveBtn = document.getElementById('saveScannerBtn');
            saveBtn.disabled = true;
            saveBtn.textContent = 'Saving...';

            let response;
            if (this.currentEditingScanner) {
                response = await apiService.updateScanner(this.currentEditingScanner.id, scannerData);
            } else {
                response = await apiService.createScanner(scannerData);
            }

            if (response.success) {
                showNotification(
                    this.currentEditingScanner ? 'Scanner updated successfully' : 'Scanner created successfully',
                    'success'
                );
                this.closeScannerModal();
                this.loadScanners();
            } else {
                throw new Error(response.message || 'Failed to save scanner');
            }

        } catch (error) {
            console.error('Failed to save scanner:', error);
            showNotification('Failed to save scanner: ' + error.message, 'error');
        } finally {
            const saveBtn = document.getElementById('saveScannerBtn');
            saveBtn.disabled = false;
            saveBtn.textContent = this.currentEditingScanner ? 'Update Scanner' : 'Add Scanner';
        }
    }

    /**
     * Collect configuration data from form
     */
    collectConfigData(formData) {
        const config = {};
        const configInputs = document.querySelectorAll('.config-input');
        
        configInputs.forEach(input => {
            const key = input.name;
            let value = input.value;
            
            // Parse value based on original type
            if (input.type === 'number') {
                value = parseInt(value) || 0;
            } else if (input.tagName === 'SELECT' && (value === 'true' || value === 'false')) {
                value = value === 'true';
            } else if (key === 'supported_formats' || key.includes('formats')) {
                // Handle arrays
                value = value.split(',').map(v => v.trim()).filter(v => v);
            }
            
            config[key] = value;
        });
        
        return config;
    }

    /**
     * Show delete scanner modal
     */
    showDeleteScannerModal(scannerId) {
        const scanner = this.scanners.find(s => s.id == scannerId);
        if (!scanner) {
            showNotification('Scanner not found', 'error');
            return;
        }

        this.currentDeletingScanner = scanner;
        
        const warningDiv = document.getElementById('deleteWarning');
        if (scanner.product_config_count > 0) {
            warningDiv.innerHTML = `
                <strong>Warning:</strong> This scanner is currently used by ${scanner.product_config_count} product(s). 
                Deleting it will remove all product-specific configurations.
            `;
            warningDiv.style.display = 'block';
        } else {
            warningDiv.style.display = 'none';
        }

        document.getElementById('deleteScannerModal').style.display = 'block';
        document.body.style.overflow = 'hidden';
    }

    /**
     * Close delete modal
     */
    closeDeleteModal() {
        document.getElementById('deleteScannerModal').style.display = 'none';
        document.body.style.overflow = 'auto';
        this.currentDeletingScanner = null;
    }

    /**
     * Confirm scanner deletion
     */
    async confirmDeleteScanner() {
        if (!this.currentDeletingScanner) return;

        try {
            const deleteBtn = document.getElementById('confirmDeleteBtn');
            deleteBtn.disabled = true;
            deleteBtn.textContent = 'Deleting...';

            const response = await apiService.deleteScanner(this.currentDeletingScanner.id);

            if (response.success) {
                showNotification('Scanner deleted successfully', 'success');
                
                if (response.data.affected_products && response.data.affected_products.length > 0) {
                    showNotification(
                        `${response.data.affected_products.length} product configurations were also removed`,
                        'info'
                    );
                }
                
                this.closeDeleteModal();
                this.loadScanners();
            } else {
                throw new Error(response.message || 'Failed to delete scanner');
            }

        } catch (error) {
            console.error('Failed to delete scanner:', error);
            showNotification('Failed to delete scanner: ' + error.message, 'error');
        } finally {
            const deleteBtn = document.getElementById('confirmDeleteBtn');
            deleteBtn.disabled = false;
            deleteBtn.textContent = 'Delete Scanner';
        }
    }

    /**
     * View scanner configuration details
     */
    viewScannerConfig(scannerId) {
        const scanner = this.scanners.find(s => s.id == scannerId);
        if (!scanner) {
            showNotification('Scanner not found', 'error');
            return;
        }

        const configJson = JSON.stringify(scanner.default_config, null, 2);
        
        // Create a simple modal to show the config
        const modal = document.createElement('div');
        modal.className = 'modal';
        modal.style.display = 'block';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h4>Scanner Configuration: ${escapeHtml(scanner.name)}</h4>
                    <span class="close" onclick="this.closest('.modal').remove(); document.body.style.overflow='auto'">&times;</span>
                </div>
                <div class="modal-body">
                    <pre class="config-display"><code>${escapeHtml(configJson)}</code></pre>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        document.body.style.overflow = 'hidden';
        
        // Close when clicking outside
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.remove();
                document.body.style.overflow = 'auto';
            }
        });
    }
}

// Initialize scanner manager when DOM is loaded
let scannerManager;
document.addEventListener('DOMContentLoaded', () => {
    scannerManager = new ScannerManager();
});

// Helper functions
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateString) {
    return new Date(dateString).toLocaleDateString();
}

function showLoading(containerId) {
    const container = document.getElementById(containerId);
    if (container) {
        container.innerHTML = '<div class="loading">Loading...</div>';
    }
}

function showError(containerId, message) {
    const container = document.getElementById(containerId);
    if (container) {
        container.innerHTML = `<div class="error-message">${escapeHtml(message)}</div>`;
    }
}

function showNotification(message, type = 'info') {
    // This should integrate with your existing notification system
    console.log(`${type.toUpperCase()}: ${message}`);
    
    // Simple notification implementation
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 12px 20px;
        border-radius: 4px;
        color: white;
        z-index: 10000;
        max-width: 300px;
    `;
    
    switch (type) {
        case 'success':
            notification.style.backgroundColor = '#28a745';
            break;
        case 'error':
            notification.style.backgroundColor = '#dc3545';
            break;
        case 'warning':
            notification.style.backgroundColor = '#ffc107';
            notification.style.color = '#212529';
            break;
        default:
            notification.style.backgroundColor = '#17a2b8';
    }
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 5000);
}

function debugLog(...args) {
    if (window.CONFIG && CONFIG.DEBUG) {
        console.log('[Scanner Debug]:', ...args);
    }
}