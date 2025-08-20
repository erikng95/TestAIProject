/**
 * Tech Dashboard Application
 * 
 * Extended functionality for technical users with advanced features
 */

class TechApp {
    constructor() {
        this.categoryModel = null;
        this.items = [];
        this.categories = [];
        this.stats = {
            totalItems: 0,
            totalCategories: 0,
            recentItems: 0
        };
    }

    async initializeScannerIntegration() {
        try {
            // Load scanners when the scanner section is accessed
            const scannersNavLink = document.querySelector('a[href="#scanners"]');
            if (scannersNavLink) {
                scannersNavLink.addEventListener('click', async () => {
                    if (window.scannerManager && typeof window.scannerManager.loadScanners === 'function') {
                        await window.scannerManager.loadScanners();
                    }
                });
            }
            
            debugLog('Scanner integration initialized');
        } catch (error) {
            debugLog('Error initializing scanner integration:', error);
        }
    }

    async init() {
        debugLog('Initializing TechApp');
        this.bindTechEvents();
        await this.loadInitialData();
        await this.loadDashboardStats();
        
        // Initialize scanner manager if available
        if (window.scannerManager) {
            await this.initializeScannerIntegration();
        }
        
        this.showView('home');
    }

    bindTechEvents() {
        // Bind navigation events
        this.bindNavigationEvents();

        // Category form
        const addCategoryForm = document.getElementById('addCategoryForm');
        if (addCategoryForm) {
            addCategoryForm.addEventListener('submit', (e) => this.handleAddCategory(e));
        }

        // Search functionality
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('input', this.debounce(() => this.handleSearch(), 500));
        }

        // Category filter
        const categoryFilter = document.getElementById('categoryFilter');
        if (categoryFilter) {
            categoryFilter.addEventListener('change', () => this.handleCategoryFilter());
        }

        // Export button
        const exportBtn = document.getElementById('exportBtn');
        if (exportBtn) {
            exportBtn.addEventListener('click', () => this.exportData());
        }

        // Logs controls
        const refreshLogs = document.getElementById('refreshLogs');
        if (refreshLogs) {
            refreshLogs.addEventListener('click', () => this.loadLogs());
        }

        const clearLogs = document.getElementById('clearLogs');
        if (clearLogs) {
            clearLogs.addEventListener('click', () => this.clearLogs());
        }
    }

    async loadInitialData() {
        try {
            await this.loadCategoriesForManagement();
        } catch (error) {
            debugLog('Error loading tech initial data:', error);
        }
    }

    async loadDashboardStats() {
        try {
            // Load items to get stats
            const itemsResponse = await apiService.getItems({ page_size: 1 });
            if (itemsResponse.success && itemsResponse.data.pagination) {
                this.stats.totalItems = itemsResponse.data.pagination.total_count;
            }

            // Load categories
            const categoriesResponse = await apiService.getCategories();
            if (categoriesResponse.success) {
                this.stats.totalCategories = categoriesResponse.data.length;
            }

            // Get recent items (last 7 days)
            const recentResponse = await apiService.getItems({ page_size: 100 });
            if (recentResponse.success) {
                const weekAgo = new Date();
                weekAgo.setDate(weekAgo.getDate() - 7);
                
                this.stats.recentItems = recentResponse.data.items.filter(item => {
                    return new Date(item.created_at) > weekAgo;
                }).length;
            }

            // Load scanner stats if scanner manager is available
            if (window.scannerManager) {
                try {
                    const scannerStatsResponse = await apiService.getScannerStatistics();
                    if (scannerStatsResponse.success) {
                        this.stats.totalScanners = scannerStatsResponse.data.total_scanners;
                    }
                } catch (scannerError) {
                    debugLog('Error loading scanner stats:', scannerError);
                    this.stats.totalScanners = 0;
                }
            }

            this.updateStatsDisplay();

        } catch (error) {
            debugLog('Error loading dashboard stats:', error);
        }
    }

    updateStatsDisplay() {
        const totalItemsEl = document.getElementById('totalItems');
        const totalCategoriesEl = document.getElementById('totalCategories');
        const recentItemsEl = document.getElementById('recentItems');

        if (totalItemsEl) totalItemsEl.textContent = this.stats.totalItems;
        if (totalCategoriesEl) totalCategoriesEl.textContent = this.stats.totalCategories;
        if (recentItemsEl) recentItemsEl.textContent = this.stats.recentItems;
    }

    async loadCategoriesForManagement() {
        try {
            const response = await apiService.getCategories();
            
            if (response.success) {
                this.categories = response.data || [];
                this.populateCategorySelect();
                this.displayCategoriesForManagement();
                this.populateCategoryFilter();
            }
        } catch (error) {
            debugLog('Error loading categories for management:', error);
        }
    }

    populateCategoryFilter() {
        const categoryFilter = document.getElementById('categoryFilter');
        if (!categoryFilter) return;

        // Clear existing options except the first one
        categoryFilter.innerHTML = '<option value="">All Categories</option>';

        this.categories.forEach(category => {
            const option = document.createElement('option');
            option.value = category.id;
            option.textContent = category.name;
            categoryFilter.appendChild(option);
        });
    }

    displayCategoriesForManagement() {
        const container = document.getElementById('categoriesContainer');
        if (!container) return;

        if (!this.categories || this.categories.length === 0) {
            container.innerHTML = '<div class="loading">No categories available</div>';
            return;
        }

        const html = this.categories.map(category => `
            <div class="category-item" data-category-id="${category.id}">
                <div class="category-info">
                    <h5>${this.escapeHtml(category.name)}</h5>
                    <p>${this.escapeHtml(category.description || 'No description')}</p>
                </div>
                <div class="category-actions">
                    <button class="btn btn-sm btn-primary" onclick="techApp.editCategory(${category.id})">Edit</button>
                    <button class="btn btn-sm btn-danger" onclick="techApp.deleteCategory(${category.id})">Delete</button>
                </div>
            </div>
        `).join('');

        container.innerHTML = html;
    }

    async handleAddCategory(event) {
        event.preventDefault();
        
        const form = event.target;
        const formData = new FormData(form);
        
        const categoryData = {
            name: formData.get('name'),
            description: formData.get('description') || ''
        };

        try {
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            submitBtn.textContent = 'Adding...';
            submitBtn.disabled = true;

            const response = await apiService.createCategory(categoryData);

            if (response.success) {
                form.reset();
                this.showNotification('Category added successfully!', 'success');
                await this.loadCategoriesForManagement();
                await this.loadDashboardStats();
            } else {
                throw new Error(response.message || 'Failed to add category');
            }

        } catch (error) {
            debugLog('Error adding category:', error);
            this.showNotification(`Error adding category: ${error.message}`, 'error');
        } finally {
            const submitBtn = form.querySelector('button[type="submit"]');
            submitBtn.textContent = 'Add Category';
            submitBtn.disabled = false;
        }
    }

    async deleteCategory(categoryId) {
        if (!confirm('Are you sure you want to delete this category? Items in this category will be uncategorized.')) {
            return;
        }

        try {
            const response = await apiService.deleteCategory(categoryId);

            if (response.success) {
                this.showNotification('Category deleted successfully!', 'success');
                await this.loadCategoriesForManagement();
                await this.loadDashboardStats();
                
                // Reload items if they're currently displayed
                if (this.items.length > 0) {
                    await this.loadItems();
                }
            } else {
                throw new Error(response.message || 'Failed to delete category');
            }

        } catch (error) {
            debugLog('Error deleting category:', error);
            this.showNotification(`Error deleting category: ${error.message}`, 'error');
        }
    }

    editCategory(categoryId) {
        // For now, just show an alert. In a full implementation, this would open an edit modal
        const category = this.categories.find(c => c.id === categoryId);
        if (category) {
            const newName = prompt('Edit category name:', category.name);
            if (newName && newName !== category.name) {
                this.updateCategory(categoryId, { name: newName, description: category.description });
            }
        }
    }

    async updateCategory(categoryId, categoryData) {
        try {
            const response = await apiService.updateCategory(categoryId, categoryData);

            if (response.success) {
                this.showNotification('Category updated successfully!', 'success');
                await this.loadCategoriesForManagement();
            } else {
                throw new Error(response.message || 'Failed to update category');
            }

        } catch (error) {
            debugLog('Error updating category:', error);
            this.showNotification(`Error updating category: ${error.message}`, 'error');
        }
    }

    handleSearch() {
        const searchTerm = document.getElementById('searchInput').value.trim();
        this.searchItems(searchTerm);
    }

    async searchItems(searchTerm) {
        if (!searchTerm) {
            await this.loadItems();
            return;
        }

        try {
            const response = await apiService.getItems({ search: searchTerm });
            
            if (response.success) {
                this.items = response.data.items || [];
                this.displayItems(this.items);
            }
        } catch (error) {
            debugLog('Error searching items:', error);
            this.showNotification(`Error searching items: ${error.message}`, 'error');
        }
    }

    async handleCategoryFilter() {
        const categoryId = document.getElementById('categoryFilter').value;
        
        try {
            const params = categoryId ? { category_id: categoryId } : {};
            const response = await apiService.getItems(params);
            
            if (response.success) {
                this.items = response.data.items || [];
                this.displayItems(this.items);
            }
        } catch (error) {
            debugLog('Error filtering items:', error);
            this.showNotification(`Error filtering items: ${error.message}`, 'error');
        }
    }

    exportData() {
        if (!this.items || this.items.length === 0) {
            this.showNotification('No data to export. Please load items first.', 'warning');
            return;
        }

        const csvContent = this.convertToCSV(this.items);
        this.downloadCSV(csvContent, 'items_export.csv');
        this.showNotification('Data exported successfully!', 'success');
    }

    convertToCSV(data) {
        const headers = ['ID', 'Title', 'Description', 'Category', 'Created At'];
        const csvRows = [headers.join(',')];

        data.forEach(item => {
            const row = [
                item.id,
                `"${(item.title || '').replace(/"/g, '""')}"`,
                `"${(item.description || '').replace(/"/g, '""')}"`,
                `"${(item.category_name || '').replace(/"/g, '""')}"`,
                item.created_at
            ];
            csvRows.push(row.join(','));
        });

        return csvRows.join('\n');
    }

    downloadCSV(csvContent, filename) {
        const blob = new Blob([csvContent], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
    }

    loadLogs() {
        const container = document.getElementById('logsContainer');
        if (container) {
            container.innerHTML = '<div class="tech-loading">Loading logs...</div>';
            
            // Simulate log loading (in real app, this would call an API)
            setTimeout(() => {
                const sampleLogs = [
                    { level: 'INFO', message: 'User logged in successfully', timestamp: new Date().toISOString() },
                    { level: 'INFO', message: 'Item created: "Sample Item"', timestamp: new Date(Date.now() - 60000).toISOString() },
                    { level: 'WARNING', message: 'High memory usage detected', timestamp: new Date(Date.now() - 120000).toISOString() },
                    { level: 'ERROR', message: 'Database connection timeout', timestamp: new Date(Date.now() - 180000).toISOString() }
                ];
                
                this.displayLogs(sampleLogs);
            }, 1000);
        }
    }

    displayLogs(logs) {
        const container = document.getElementById('logsContainer');
        if (!container) return;

        const html = logs.map(log => `
            <div class="log-entry ${log.level.toLowerCase()}">
                [${new Date(log.timestamp).toLocaleString()}] ${log.level}: ${log.message}
            </div>
        `).join('');

        container.innerHTML = html || '<div class="loading">No logs available</div>';
    }

    clearLogs() {
        if (confirm('Are you sure you want to clear all logs?')) {
            const container = document.getElementById('logsContainer');
            if (container) {
                container.innerHTML = '<div class="loading">Logs cleared</div>';
            }
            this.showNotification('Logs cleared successfully!', 'success');
        }
    }

    // Override displayItems to add tech-specific styling
    displayItems(items) {
        const container = document.getElementById('dataContainer');
        if (!container) return;

        if (!items || items.length === 0) {
            container.innerHTML = '<div class="loading">No items available</div>';
            return;
        }

        const html = items.map(item => `
            <div class="data-item tech-item" data-item-id="${item.id}">
                <div class="item-header">
                    <div>
                        <h4>${this.escapeHtml(item.title || 'No Title')}</h4>
                        <span class="item-id">ID: ${item.id}</span>
                    </div>
                    <div class="item-actions">
                        <button class="btn btn-sm btn-primary" onclick="techApp.editItem(${item.id})">Edit</button>
                        <button class="btn btn-sm btn-danger" onclick="techApp.deleteItem(${item.id})">Delete</button>
                    </div>
                </div>
                <p>${this.escapeHtml(item.description || 'No Description')}</p>
                ${item.category_name ? `<span class="category-tag">${this.escapeHtml(item.category_name)}</span>` : ''}
                <div class="item-timestamps">
                    <small>Created: ${this.formatDate(item.created_at)}</small>
                    <small>Updated: ${this.formatDate(item.updated_at)}</small>
                </div>
            </div>
        `).join('');

        container.innerHTML = html;
    }

    editItem(itemId) {
        // For now, just show an alert. In a full implementation, this would open an edit modal
        const item = this.items.find(i => i.id === itemId);
        if (item) {
            const newTitle = prompt('Edit item title:', item.title);
            if (newTitle && newTitle !== item.title) {
                this.updateItem(itemId, { title: newTitle, description: item.description });
            }
        }
    }

    async updateItem(itemId, itemData) {
        try {
            const response = await apiService.updateItem(itemId, itemData);

            if (response.success) {
                this.showNotification('Item updated successfully!', 'success');
                await this.loadItems();
            } else {
                throw new Error(response.message || 'Failed to update item');
            }

        } catch (error) {
            debugLog('Error updating item:', error);
            this.showNotification(`Error updating item: ${error.message}`, 'error');
        }
    }

    // Utility function for debouncing
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Add missing methods from base app
    bindNavigationEvents() {
        const navLinks = document.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const target = link.getAttribute('href').substring(1);
                this.showView(target);
            });
        });
    }

    showView(viewName) {
        // Hide all sections
        const sections = document.querySelectorAll('main section');
        sections.forEach(section => {
            section.style.display = 'none';
        });

        // Show target section
        const targetSection = document.getElementById(viewName);
        if (targetSection) {
            targetSection.style.display = 'block';
        }

        // Update active nav link
        const navLinks = document.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            link.classList.remove('active');
            if (link.getAttribute('href') === `#${viewName}`) {
                link.classList.add('active');
            }
        });
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    formatDate(dateString) {
        return new Date(dateString).toLocaleDateString();
    }

    showNotification(message, type = 'info') {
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

    populateCategorySelect() {
        const categorySelect = document.getElementById('itemCategory');
        if (!categorySelect) return;

        categorySelect.innerHTML = '<option value="">Select Category</option>';
        this.categories.forEach(category => {
            const option = document.createElement('option');
            option.value = category.id;
            option.textContent = category.name;
            categorySelect.appendChild(option);
        });
    }

    async loadItems() {
        try {
            const response = await apiService.getItems();
            if (response.success) {
                this.items = response.data.items || [];
                this.displayItems(this.items);
            }
        } catch (error) {
            debugLog('Error loading items:', error);
        }
    }

    async deleteItem(itemId) {
        if (!confirm('Are you sure you want to delete this item?')) {
            return;
        }

        try {
            const response = await apiService.deleteItem(itemId);
            if (response.success) {
                this.showNotification('Item deleted successfully!', 'success');
                await this.loadItems();
                await this.loadDashboardStats();
            } else {
                throw new Error(response.message || 'Failed to delete item');
            }
        } catch (error) {
            debugLog('Error deleting item:', error);
            this.showNotification(`Error deleting item: ${error.message}`, 'error');
        }
    }
}

// Helper function for debug logging
function debugLog(...args) {
    if (window.CONFIG && CONFIG.DEBUG) {
        console.log('[Tech Debug]:', ...args);
    } else {
        console.log('[Tech Debug]:', ...args); // Always log for now
    }
}

// Initialize the tech app when DOM is loaded
let techApp;
document.addEventListener('DOMContentLoaded', () => {
    techApp = new TechApp();
    techApp.init();
});