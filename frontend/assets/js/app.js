/**
 * Main Frontend Application
 * 
 * Handles UI interactions and coordinates with API service
 */

class WebApp {
    constructor() {
        this.currentView = 'home';
        this.categories = [];
        this.items = [];
        this.products = [];
        this.currentProductPage = 1;
        this.productPageSize = 12;
        this.totalProducts = 0;
        this.selectedProduct = null;
        this.init();
    }

    async init() {
        debugLog('Initializing WebApp');
        this.bindEvents();
        await this.loadInitialData();
        this.showView('home');
    }

    bindEvents() {
        // Load data button
        const loadDataBtn = document.getElementById('loadDataBtn');
        if (loadDataBtn) {
            loadDataBtn.addEventListener('click', () => this.loadItems());
        }

        // Add item form
        const addItemForm = document.getElementById('addItemForm');
        if (addItemForm) {
            addItemForm.addEventListener('submit', (e) => this.handleAddItem(e));
        }

        // Product search functionality
        const searchProductsBtn = document.getElementById('searchProductsBtn');
        if (searchProductsBtn) {
            searchProductsBtn.addEventListener('click', () => this.searchProducts());
        }

        const productSearchInput = document.getElementById('productSearchInput');
        if (productSearchInput) {
            productSearchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    this.searchProducts();
                }
            });
        }

        const productTypeFilter = document.getElementById('productTypeFilterUser');
        if (productTypeFilter) {
            productTypeFilter.addEventListener('change', () => this.searchProducts());
        }

        const clearFiltersBtn = document.getElementById('clearFiltersBtn');
        if (clearFiltersBtn) {
            clearFiltersBtn.addEventListener('click', () => this.clearProductFilters());
        }

        // Product pagination
        const prevProductsPage = document.getElementById('prevProductsPage');
        const nextProductsPage = document.getElementById('nextProductsPage');
        if (prevProductsPage) {
            prevProductsPage.addEventListener('click', () => this.goToProductPage(this.currentProductPage - 1));
        }
        if (nextProductsPage) {
            nextProductsPage.addEventListener('click', () => this.goToProductPage(this.currentProductPage + 1));
        }

        // Navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', (e) => {
                e.preventDefault();
                const targetId = anchor.getAttribute('href').substring(1);
                this.showView(targetId);
            });
        });
    }

    async loadInitialData() {
        try {
            // Load categories for the form
            await this.loadCategories();
        } catch (error) {
            debugLog('Error loading initial data:', error);
        }
    }

    async loadCategories() {
        try {
            const response = await apiService.getCategories();
            
            if (response.success) {
                this.categories = response.data || [];
                this.populateCategorySelect();
            }
        } catch (error) {
            debugLog('Error loading categories:', error);
            // Continue without categories if they fail to load
        }
    }

    populateCategorySelect() {
        const categorySelect = document.getElementById('itemCategory');
        if (!categorySelect) return;

        // Clear existing options except the first one
        categorySelect.innerHTML = '<option value="">Select Category</option>';

        this.categories.forEach(category => {
            const option = document.createElement('option');
            option.value = category.id;
            option.textContent = category.name;
            categorySelect.appendChild(option);
        });
    }

    async loadItems() {
        const container = document.getElementById('dataContainer');
        if (!container) return;

        try {
            // Show loading state
            container.innerHTML = '<div class="loading">Loading items...</div>';

            const response = await apiService.getItems();

            if (response.success) {
                this.items = response.data || [];
                this.displayItems(this.items);
            } else {
                throw new Error(response.message || 'Failed to load items');
            }

        } catch (error) {
            debugLog('Error loading items:', error);
            container.innerHTML = `<div class="error">Error loading items: ${error.message}</div>`;
        }
    }

    displayItems(items) {
        const container = document.getElementById('dataContainer');
        if (!container) return;

        if (!items || items.length === 0) {
            container.innerHTML = '<div class="loading">No items available</div>';
            return;
        }

        const html = items.map(item => `
            <div class="data-item" data-item-id="${item.id}">
                <div class="item-header">
                    <h4>${this.escapeHtml(item.title || 'No Title')}</h4>
                    <div class="item-actions">
                        <button class="btn btn-sm btn-danger" onclick="app.deleteItem(${item.id})">Delete</button>
                    </div>
                </div>
                <p>${this.escapeHtml(item.description || 'No Description')}</p>
                ${item.category_name ? `<span class="category-tag">${this.escapeHtml(item.category_name)}</span>` : ''}
                <small class="item-meta">Created: ${this.formatDate(item.created_at)}</small>
            </div>
        `).join('');

        container.innerHTML = html;
    }

    async handleAddItem(event) {
        event.preventDefault();
        
        const form = event.target;
        const formData = new FormData(form);
        
        const itemData = {
            title: formData.get('title'),
            description: formData.get('description'),
            category_id: formData.get('category_id') || null
        };

        try {
            // Show loading state
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            submitBtn.textContent = 'Adding...';
            submitBtn.disabled = true;

            const response = await apiService.createItem(itemData);

            if (response.success) {
                // Reset form
                form.reset();
                
                // Show success message
                this.showNotification('Item added successfully!', 'success');
                
                // Reload items if they're currently displayed
                if (this.items.length > 0) {
                    await this.loadItems();
                }
            } else {
                throw new Error(response.message || 'Failed to add item');
            }

        } catch (error) {
            debugLog('Error adding item:', error);
            this.showNotification(`Error adding item: ${error.message}`, 'error');
        } finally {
            // Restore button state
            const submitBtn = form.querySelector('button[type="submit"]');
            submitBtn.textContent = 'Add Item';
            submitBtn.disabled = false;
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
                
                // Remove item from local array
                this.items = this.items.filter(item => item.id !== itemId);
                
                // Update display
                this.displayItems(this.items);
            } else {
                throw new Error(response.message || 'Failed to delete item');
            }

        } catch (error) {
            debugLog('Error deleting item:', error);
            this.showNotification(`Error deleting item: ${error.message}`, 'error');
        }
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
            // Products view - show search prompt initially
            this.showProductSearchPrompt();
        }

        // Smooth scroll to top
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Product Search Methods
    async searchProducts() {
        try {
            this.showProductsLoading();
            
            const searchTerm = document.getElementById('productSearchInput').value.trim();
            const productType = document.getElementById('productTypeFilterUser').value;
            
            const params = {
                page: this.currentProductPage,
                page_size: this.productPageSize
            };
            
            if (searchTerm) {
                params.search = searchTerm;
            }
            
            if (productType) {
                params.product_type = productType;
            }
            
            const response = await apiService.getProducts(params);
            
            if (response.success) {
                this.products = response.data.products || [];
                this.totalProducts = response.data.pagination.total_count || 0;
                
                this.displayProducts();
                this.updateProductsPagination();
                
                debugLog('Products loaded for user', { count: this.products.length, total: this.totalProducts });
            } else {
                throw new Error(response.message || 'Failed to load products');
            }
            
        } catch (error) {
            debugLog('Error searching products:', error);
            this.showProductsError('Failed to load products. Please try again.');
        }
    }

    async loadAllProducts() {
        // Clear search filters and load all products
        document.getElementById('productSearchInput').value = '';
        document.getElementById('productTypeFilterUser').value = '';
        this.currentProductPage = 1;
        await this.searchProducts();
    }

    clearProductFilters() {
        document.getElementById('productSearchInput').value = '';
        document.getElementById('productTypeFilterUser').value = '';
        this.currentProductPage = 1;
        this.showProductSearchPrompt();
    }

    displayProducts() {
        const grid = document.getElementById('productsGrid');
        if (!grid) return;

        if (!this.products || this.products.length === 0) {
            grid.innerHTML = `
                <div class="search-prompt">
                    <div class="search-icon">😔</div>
                    <h4>No Products Found</h4>
                    <p>Try adjusting your search terms or filters</p>
                    <button class="btn btn-outline" onclick="userApp.clearProductFilters()">
                        Clear Filters
                    </button>
                </div>
            `;
            return;
        }

        const html = this.products.map(product => `
            <div class="product-card" onclick="userApp.showProductDetails(${product.id})">
                <div class="product-card-header">
                    <div class="product-card-id">#${product.id}</div>
                    <h4 class="product-card-name">${this.escapeHtml(product.name)}</h4>
                    <span class="product-card-type">${product.product_type.replace('_', ' ')}</span>
                </div>
                <div class="product-card-body">
                    <p class="product-card-description">${this.escapeHtml(product.description)}</p>
                    <div class="product-card-footer">
                        <span class="product-card-price">${this.formatPrice(product.price)}</span>
                        ${product.category_name ? 
                            `<span class="product-card-category">${this.escapeHtml(product.category_name)}</span>` : 
                            '<span class="product-card-category">Uncategorized</span>'
                        }
                    </div>
                </div>
            </div>
        `).join('');

        grid.innerHTML = html;
    }

    showProductsLoading() {
        const grid = document.getElementById('productsGrid');
        if (grid) {
            grid.innerHTML = `
                <div class="products-loading">
                    Loading products...
                </div>
            `;
        }
    }

    showProductsError(message) {
        const grid = document.getElementById('productsGrid');
        if (grid) {
            grid.innerHTML = `
                <div class="search-prompt">
                    <div class="search-icon">⚠️</div>
                    <h4>Error Loading Products</h4>
                    <p>${message}</p>
                    <button class="btn btn-outline" onclick="userApp.searchProducts()">
                        Try Again
                    </button>
                </div>
            `;
        }
    }

    showProductSearchPrompt() {
        const grid = document.getElementById('productsGrid');
        const pagination = document.getElementById('productsPagination');
        
        if (grid) {
            grid.innerHTML = `
                <div class="search-prompt">
                    <div class="search-icon">🔍</div>
                    <h4>Search for Products</h4>
                    <p>Use the search bar above to find products by name or description</p>
                    <button class="btn btn-outline" onclick="userApp.loadAllProducts()">
                        Browse All Products
                    </button>
                </div>
            `;
        }
        
        if (pagination) {
            pagination.style.display = 'none';
        }
    }

    updateProductsPagination() {
        const pagination = document.getElementById('productsPagination');
        const info = document.getElementById('productsInfo');
        const prevBtn = document.getElementById('prevProductsPage');
        const nextBtn = document.getElementById('nextProductsPage');
        
        if (!pagination) return;

        const totalPages = Math.ceil(this.totalProducts / this.productPageSize);
        
        if (this.totalProducts > 0) {
            pagination.style.display = 'flex';
            
            // Update info
            const start = (this.currentProductPage - 1) * this.productPageSize + 1;
            const end = Math.min(this.currentProductPage * this.productPageSize, this.totalProducts);
            if (info) {
                info.textContent = `Showing ${start}-${end} of ${this.totalProducts} products`;
            }
            
            // Update buttons
            if (prevBtn) prevBtn.disabled = this.currentProductPage <= 1;
            if (nextBtn) nextBtn.disabled = this.currentProductPage >= totalPages;
            
            // Update page numbers
            this.updateProductPageNumbers(totalPages);
        } else {
            pagination.style.display = 'none';
        }
    }

    updateProductPageNumbers(totalPages) {
        const pageNumbers = document.getElementById('productsPageNumbers');
        if (!pageNumbers) return;
        
        let html = '';
        const maxVisible = 5;
        let startPage = Math.max(1, this.currentProductPage - Math.floor(maxVisible / 2));
        let endPage = Math.min(totalPages, startPage + maxVisible - 1);
        
        if (endPage - startPage + 1 < maxVisible) {
            startPage = Math.max(1, endPage - maxVisible + 1);
        }
        
        for (let i = startPage; i <= endPage; i++) {
            const isActive = i === this.currentProductPage ? 'active' : '';
            html += `<span class="page-number ${isActive}" onclick="userApp.goToProductPage(${i})">${i}</span>`;
        }
        
        pageNumbers.innerHTML = html;
    }

    goToProductPage(page) {
        const totalPages = Math.ceil(this.totalProducts / this.productPageSize);
        if (page < 1 || page > totalPages) return;
        
        this.currentProductPage = page;
        this.searchProducts();
    }

    async showProductDetails(productId) {
        // Navigate to product detail screen
        this.selectedProduct = { id: productId };
        this.showView('product-detail');
        await this.loadProductDetail(productId);
    }

    async loadProductDetail(productId) {
        try {
            // Show loading state
            this.showProductDetailLoading();
            
            // Get detailed product information
            const response = await apiService.getProduct(productId);
            
            if (response.success) {
                const product = response.data;
                this.selectedProduct = product;
                
                // Populate product detail screen
                document.getElementById('detailProductName').textContent = product.name;
                document.getElementById('detailProductId').textContent = `#${product.id}`;
                document.getElementById('detailProductType').textContent = product.product_type.replace('_', ' ');
                document.getElementById('detailProductPrice').textContent = this.formatPrice(product.price);
                document.getElementById('detailProductDescription').textContent = product.description;
                document.getElementById('detailProductCategory').textContent = product.category_name || 'Uncategorized';
                document.getElementById('detailProductTypeText').textContent = product.product_type.replace('_', ' ');
                document.getElementById('detailProductCreated').textContent = this.formatDate(product.created_at);
                document.getElementById('detailProductUpdated').textContent = this.formatDate(product.updated_at);
                
                // Show product detail content
                this.showProductDetailContent();
                
            } else {
                throw new Error(response.message || 'Failed to load product details');
            }
            
        } catch (error) {
            debugLog('Error loading product details:', error);
            this.showProductDetailError('Failed to load product details. Please try again.');
        }
    }

    showProductDetailLoading() {
        document.getElementById('productDetailLoading').style.display = 'block';
        document.getElementById('productDetailError').style.display = 'none';
        document.querySelector('.product-detail-container').style.display = 'none';
    }

    showProductDetailContent() {
        document.getElementById('productDetailLoading').style.display = 'none';
        document.getElementById('productDetailError').style.display = 'none';
        document.querySelector('.product-detail-container').style.display = 'block';
    }

    showProductDetailError(message) {
        document.getElementById('productDetailLoading').style.display = 'none';
        document.getElementById('productDetailError').style.display = 'block';
        document.querySelector('.product-detail-container').style.display = 'none';
        document.getElementById('productDetailErrorMessage').textContent = message;
    }

    goBackToProducts() {
        this.showView('products');
        this.selectedProduct = null;
    }

    retryLoadProduct() {
        if (this.selectedProduct && this.selectedProduct.id) {
            this.loadProductDetail(this.selectedProduct.id);
        }
    }

    selectCurrentProduct() {
        if (this.selectedProduct) {
            // This is where you could add the product to a cart, wishlist, etc.
            this.showNotification(`Selected: ${this.selectedProduct.name}`, 'success');
            
            // Optional: You could redirect to add item form with product pre-selected
            // or add to a shopping cart, etc.
        }
    }

    addToFavorites() {
        if (this.selectedProduct) {
            // This is where you could add the product to favorites
            this.showNotification(`Added ${this.selectedProduct.name} to favorites!`, 'success');
            
            // In a real app, you would save this to localStorage or send to backend
        }
    }

    formatPrice(price) {
        if (price === null || price === undefined || price === '') {
            return 'Price not available';
        }
        
        const numPrice = parseFloat(price);
        if (isNaN(numPrice)) {
            return 'Price not available';
        }
        
        return '$' + numPrice.toFixed(2);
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
}

// Initialize the app when DOM is loaded
let app;
let userApp; // Alias for user dashboard
document.addEventListener('DOMContentLoaded', () => {
    app = new WebApp();
    userApp = app; // Create alias for HTML onclick handlers
});