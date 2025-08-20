/**
 * Manager Dashboard Application
 * 
 * Handles product management functionality for manager role
 */

class ManagerApp {
    constructor() {
        this.currentView = 'dashboard';
        this.products = [];
        this.currentPage = 1;
        this.pageSize = 10;
        this.totalProducts = 0;
        this.currentSort = { column: 'id', order: 'asc' };
        this.currentFilters = { search: '', type: '' };
        this.stats = {
            totalProducts: 0,
            fixedWeightProducts: 0,
            weightedProducts: 0,
            recentProducts: 0
        };
        this.init();
    }

    async init() {
        debugLog('Initializing ManagerApp');
        this.bindEvents();
        await this.loadDashboardStats();
        this.showView('dashboard');
    }

    bindEvents() {
        // Load products button
        const loadProductsBtn = document.getElementById('loadProductsBtn');
        if (loadProductsBtn) {
            loadProductsBtn.addEventListener('click', () => this.loadProducts());
        }

        // Refresh stats button
        const refreshStatsBtn = document.getElementById('refreshStatsBtn');
        if (refreshStatsBtn) {
            refreshStatsBtn.addEventListener('click', () => this.loadDashboardStats());
        }

        // Add product form
        const addProductForm = document.getElementById('addProductForm');
        if (addProductForm) {
            addProductForm.addEventListener('submit', (e) => this.handleAddProduct(e));
        }

        // Search functionality
        const searchInput = document.getElementById('searchProducts');
        if (searchInput) {
            searchInput.addEventListener('input', this.debounce(() => this.handleSearch(), 500));
        }

        // Filter controls
        const typeFilter = document.getElementById('productTypeFilter');
        if (typeFilter) {
            typeFilter.addEventListener('change', () => this.handleFilter());
        }

        const sortBy = document.getElementById('sortBy');
        if (sortBy) {
            sortBy.addEventListener('change', () => this.handleSort());
        }

        const sortOrder = document.getElementById('sortOrder');
        if (sortOrder) {
            sortOrder.addEventListener('change', () => this.handleSort());
        }

        // Export button
        const exportBtn = document.getElementById('exportProductsBtn');
        if (exportBtn) {
            exportBtn.addEventListener('click', () => this.exportProducts());
        }

        // Pagination
        const prevPage = document.getElementById('prevPage');
        const nextPage = document.getElementById('nextPage');
        if (prevPage) prevPage.addEventListener('click', () => this.goToPage(this.currentPage - 1));
        if (nextPage) nextPage.addEventListener('click', () => this.goToPage(this.currentPage + 1));

        // Table header sorting
        const sortableHeaders = document.querySelectorAll('.sortable');
        sortableHeaders.forEach(header => {
            header.addEventListener('click', () => {
                const column = header.dataset.column;
                this.toggleSort(column);
            });
        });

        // Navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', (e) => {
                e.preventDefault();
                const targetId = anchor.getAttribute('href').substring(1);
                this.showView(targetId);
            });
        });
    }

    async loadDashboardStats() {
        try {
            // Call real backend API for product statistics
            const response = await apiService.getProductStats();
            
            if (response.success) {
                this.stats = {
                    totalProducts: response.data.total_products,
                    fixedWeightProducts: response.data.fixed_weight_products,
                    weightedProducts: response.data.weighted_products,
                    recentProducts: response.data.recent_products
                };
                this.updateStatsDisplay();
                debugLog('Dashboard stats loaded', this.stats);
            } else {
                throw new Error(response.message || 'Failed to load statistics');
            }
        } catch (error) {
            debugLog('Error loading dashboard stats:', error);
            this.showNotification('Error loading dashboard statistics', 'error');
            
            // Fallback to zero stats
            this.stats = {
                totalProducts: 0,
                fixedWeightProducts: 0,
                weightedProducts: 0,
                recentProducts: 0
            };
            this.updateStatsDisplay();
        }
    }


    updateStatsDisplay() {
        const elements = {
            totalProducts: document.getElementById('totalProducts'),
            fixedWeightProducts: document.getElementById('fixedWeightProducts'),
            weightedProducts: document.getElementById('weightedProducts'),
            recentProducts: document.getElementById('recentProducts'),
            summaryTotal: document.getElementById('summaryTotal'),
            summaryFixed: document.getElementById('summaryFixed'),
            summaryWeighted: document.getElementById('summaryWeighted')
        };

        Object.keys(elements).forEach(key => {
            if (elements[key] && this.stats[key] !== undefined) {
                elements[key].textContent = this.stats[key];
            }
        });
    }

    async loadProducts() {
        try {
            this.showTableLoading();
            
            // Prepare API parameters
            const params = {
                page: this.currentPage,
                page_size: this.pageSize,
                sort_by: this.currentSort.column,
                sort_order: this.currentSort.order
            };
            
            // Add filters if they exist
            if (this.currentFilters.search) {
                params.search = this.currentFilters.search;
            }
            if (this.currentFilters.type) {
                params.product_type = this.currentFilters.type;
            }
            
            // Call real backend API
            const response = await apiService.getProducts(params);
            
            if (response.success) {
                this.products = response.data.products || [];
                this.totalProducts = response.data.pagination.total_count || 0;
                
                this.displayProducts();
                this.updatePagination();
                
                debugLog('Products loaded', { count: this.products.length, total: this.totalProducts });
            } else {
                throw new Error(response.message || 'Failed to load products');
            }
        } catch (error) {
            debugLog('Error loading products:', error);
            this.showNotification('Error loading products', 'error');
            this.showTableError();
        }
    }


    displayProducts() {
        const tbody = document.getElementById('productsTableBody');
        if (!tbody) return;

        if (!this.products || this.products.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="loading-row">
                        <div class="loading">No products found</div>
                    </td>
                </tr>
            `;
            return;
        }

        const html = this.products.map(product => `
            <tr data-product-id="${product.id}">
                <td><strong>#${product.id}</strong></td>
                <td>${this.escapeHtml(product.name)}</td>
                <td>${this.escapeHtml(product.description)}</td>
                <td>
                    <span class="product-type-badge ${product.product_type.replace('_', '-')}">
                        ${product.product_type.replace('_', ' ')}
                    </span>
                </td>
                <td>${this.formatDate(product.created_at)}</td>
                <td>
                    <div class="table-actions">
                        <button class="btn btn-sm btn-primary" onclick="managerApp.editProduct(${product.id})">
                            Edit
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="managerApp.deleteProduct(${product.id})">
                            Delete
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');

        tbody.innerHTML = html;
    }

    showTableLoading() {
        const tbody = document.getElementById('productsTableBody');
        if (tbody) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="loading-row">
                        <div class="manager-loading">Loading products...</div>
                    </td>
                </tr>
            `;
        }
    }

    showTableError() {
        const tbody = document.getElementById('productsTableBody');
        if (tbody) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="loading-row">
                        <div class="error">Failed to load products. Please try again.</div>
                    </td>
                </tr>
            `;
        }
    }

    updatePagination() {
        const totalPages = Math.ceil(this.totalProducts / this.pageSize);
        
        // Update pagination info
        const paginationInfo = document.getElementById('paginationInfo');
        if (paginationInfo) {
            const start = (this.currentPage - 1) * this.pageSize + 1;
            const end = Math.min(this.currentPage * this.pageSize, this.totalProducts);
            paginationInfo.textContent = `Showing ${start}-${end} of ${this.totalProducts} products`;
        }
        
        // Update pagination buttons
        const prevBtn = document.getElementById('prevPage');
        const nextBtn = document.getElementById('nextPage');
        
        if (prevBtn) prevBtn.disabled = this.currentPage <= 1;
        if (nextBtn) nextBtn.disabled = this.currentPage >= totalPages;
        
        // Update page numbers
        this.updatePageNumbers(totalPages);
    }

    updatePageNumbers(totalPages) {
        const pageNumbers = document.getElementById('pageNumbers');
        if (!pageNumbers) return;
        
        let html = '';
        const maxVisible = 5;
        let startPage = Math.max(1, this.currentPage - Math.floor(maxVisible / 2));
        let endPage = Math.min(totalPages, startPage + maxVisible - 1);
        
        if (endPage - startPage + 1 < maxVisible) {
            startPage = Math.max(1, endPage - maxVisible + 1);
        }
        
        for (let i = startPage; i <= endPage; i++) {
            const isActive = i === this.currentPage ? 'active' : '';
            html += `<span class="page-number ${isActive}" onclick="managerApp.goToPage(${i})">${i}</span>`;
        }
        
        pageNumbers.innerHTML = html;
    }

    goToPage(page) {
        const totalPages = Math.ceil(this.totalProducts / this.pageSize);
        if (page < 1 || page > totalPages) return;
        
        this.currentPage = page;
        this.loadProducts();
    }

    handleSearch() {
        const searchInput = document.getElementById('searchProducts');
        this.currentFilters.search = searchInput ? searchInput.value.trim() : '';
        this.currentPage = 1; // Reset to first page
        this.loadProducts();
    }

    handleFilter() {
        const typeFilter = document.getElementById('productTypeFilter');
        this.currentFilters.type = typeFilter ? typeFilter.value : '';
        this.currentPage = 1; // Reset to first page
        this.loadProducts();
    }

    handleSort() {
        const sortBy = document.getElementById('sortBy');
        const sortOrder = document.getElementById('sortOrder');
        
        this.currentSort.column = sortBy ? sortBy.value : 'id';
        this.currentSort.order = sortOrder ? sortOrder.value : 'asc';
        
        this.updateSortIndicators();
        this.loadProducts();
    }

    toggleSort(column) {
        if (this.currentSort.column === column) {
            this.currentSort.order = this.currentSort.order === 'asc' ? 'desc' : 'asc';
        } else {
            this.currentSort.column = column;
            this.currentSort.order = 'asc';
        }
        
        // Update the select elements
        const sortBy = document.getElementById('sortBy');
        const sortOrder = document.getElementById('sortOrder');
        if (sortBy) sortBy.value = this.currentSort.column;
        if (sortOrder) sortOrder.value = this.currentSort.order;
        
        this.updateSortIndicators();
        this.loadProducts();
    }

    updateSortIndicators() {
        // Remove all sort classes
        document.querySelectorAll('.sortable').forEach(header => {
            header.classList.remove('sort-asc', 'sort-desc');
        });
        
        // Add sort class to current column
        const currentHeader = document.querySelector(`[data-column="${this.currentSort.column}"]`);
        if (currentHeader) {
            currentHeader.classList.add(`sort-${this.currentSort.order}`);
        }
    }

    async handleAddProduct(event) {
        event.preventDefault();
        
        const form = event.target;
        const formData = new FormData(form);
        
        const productData = {
            name: formData.get('name'),
            description: formData.get('description'),
            product_type: formData.get('product_type')
        };

        try {
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            submitBtn.textContent = 'Adding...';
            submitBtn.disabled = true;

            // Call real backend API
            const response = await apiService.createProduct(productData);
            
            if (response.success) {
                form.reset();
                this.showNotification('Product added successfully!', 'success');
                
                // Refresh data
                await this.loadDashboardStats();
                await this.loadProducts();
            } else {
                throw new Error(response.message || 'Failed to add product');
            }

        } catch (error) {
            debugLog('Error adding product:', error);
            this.showNotification(`Error adding product: ${error.message}`, 'error');
        } finally {
            const submitBtn = form.querySelector('button[type="submit"]');
            submitBtn.textContent = 'Add Product';
            submitBtn.disabled = false;
        }
    }


    editProduct(productId) {
        const product = this.products.find(p => p.id === productId);
        if (product) {
            const newName = prompt('Edit product name:', product.name);
            if (newName && newName !== product.name) {
                this.updateProduct(productId, { name: newName });
            }
        }
    }

    async updateProduct(productId, productData) {
        try {
            // Call real backend API
            const response = await apiService.updateProduct(productId, productData);
            
            if (response.success) {
                this.showNotification('Product updated successfully!', 'success');
                await this.loadProducts();
            } else {
                throw new Error(response.message || 'Failed to update product');
            }
            
        } catch (error) {
            debugLog('Error updating product:', error);
            this.showNotification(`Error updating product: ${error.message}`, 'error');
        }
    }

    async deleteProduct(productId) {
        if (!confirm('Are you sure you want to delete this product?')) {
            return;
        }

        try {
            // Call real backend API
            const response = await apiService.deleteProduct(productId);
            
            if (response.success) {
                this.showNotification('Product deleted successfully!', 'success');
                
                // Refresh data
                await this.loadDashboardStats();
                await this.loadProducts();
            } else {
                throw new Error(response.message || 'Failed to delete product');
            }

        } catch (error) {
            debugLog('Error deleting product:', error);
            this.showNotification(`Error deleting product: ${error.message}`, 'error');
        }
    }

    exportProducts() {
        if (!this.products || this.products.length === 0) {
            this.showNotification('No products to export. Please load products first.', 'warning');
            return;
        }

        const csvContent = this.convertToCSV(this.products);
        this.downloadCSV(csvContent, 'products_export.csv');
        this.showNotification('Products exported successfully!', 'success');
    }

    convertToCSV(data) {
        const headers = ['Product ID', 'Name', 'Description', 'Product Type', 'Created At'];
        const csvRows = [headers.join(',')];

        data.forEach(product => {
            const row = [
                product.id,
                `"${(product.name || '').replace(/"/g, '""')}"`,
                `"${(product.description || '').replace(/"/g, '""')}"`,
                product.product_type.replace('_', ' '),
                product.created_at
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

    showView(viewId) {
        // Hide all sections
        document.querySelectorAll('main section').forEach(section => {
            section.style.display = 'none';
        });

        // Show target section
        const targetSection = document.getElementById(viewId);
        if (targetSection) {
            targetSection.style.display = 'block';
            this.currentView = viewId;
        }

        // Update navigation
        document.querySelectorAll('.nav-link').forEach(link => {
            link.classList.remove('active');
        });
        
        const activeLink = document.querySelector(`a[href="#${viewId}"]`);
        if (activeLink) {
            activeLink.classList.add('active');
        }

        // Load data for specific views
        if (viewId === 'products') {
            this.loadProducts();
        } else if (viewId === 'reports') {
            this.loadReports();
        }

        // Smooth scroll to top
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    loadReports() {
        // Load recent activity
        const recentActivity = document.getElementById('recentActivityList');
        if (recentActivity) {
            const activities = [
                { action: 'Product "Widget A" created', time: '2 minutes ago' },
                { action: 'Product "Tool B" updated', time: '15 minutes ago' },
                { action: 'Product "Device C" deleted', time: '1 hour ago' },
                { action: 'Product "Component D" created', time: '3 hours ago' }
            ];
            
            const html = activities.map(activity => `
                <div class="activity-item">
                    <div>${activity.action}</div>
                    <div class="activity-time">${activity.time}</div>
                </div>
            `).join('');
            
            recentActivity.innerHTML = html;
        }
    }

    showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.textContent = message;

        // Add to page
        document.body.appendChild(notification);

        // Auto remove after 3 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 3000);
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    formatDate(dateString) {
        if (!dateString) return 'Unknown';
        const date = new Date(dateString);
        return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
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
}

// Initialize the manager app when DOM is loaded
let managerApp;
document.addEventListener('DOMContentLoaded', () => {
    managerApp = new ManagerApp();
});