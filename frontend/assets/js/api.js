/**
 * API Service Layer
 * 
 * Handles all communication with the backend API
 */

class ApiService {
    constructor() {
        this.baseUrl = CONFIG.API_BASE_URL;
        this.timeout = CONFIG.HTTP.TIMEOUT;
    }

    /**
     * Generic HTTP request method
     */
    async request(endpoint, options = {}) {
        const url = this.baseUrl + endpoint;
        
        const defaultOptions = {
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            timeout: this.timeout
        };

        const mergedOptions = { ...defaultOptions, ...options };

        try {
            debugLog(`API Request: ${options.method || 'GET'} ${url}`);
            
            const response = await fetch(url, mergedOptions);
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const data = await response.json();
            debugLog(`API Response:`, data);
            
            return data;

        } catch (error) {
            debugLog(`API Error:`, error);
            throw new Error(`API request failed: ${error.message}`);
        }
    }

    /**
     * GET request
     */
    async get(endpoint, params = {}) {
        const url = new URL(this.baseUrl + endpoint);
        Object.keys(params).forEach(key => {
            if (params[key] !== null && params[key] !== undefined) {
                url.searchParams.append(key, params[key]);
            }
        });

        return this.request(endpoint + '?' + url.searchParams.toString(), {
            method: 'GET'
        });
    }

    /**
     * POST request
     */
    async post(endpoint, data = {}) {
        return this.request(endpoint, {
            method: 'POST',
            body: JSON.stringify(data)
        });
    }

    /**
     * PUT request
     */
    async put(endpoint, data = {}) {
        return this.request(endpoint, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    }

    /**
     * DELETE request
     */
    async delete(endpoint) {
        return this.request(endpoint, {
            method: 'DELETE'
        });
    }

    // Specific API methods for different resources

    /**
     * Items API methods
     */
    async getItems(params = {}) {
        return this.get(CONFIG.ENDPOINTS.ITEMS, params);
    }

    async getItem(id) {
        return this.get(`${CONFIG.ENDPOINTS.ITEMS}/${id}`);
    }

    async createItem(itemData) {
        return this.post(CONFIG.ENDPOINTS.ITEMS, itemData);
    }

    async updateItem(id, itemData) {
        return this.put(`${CONFIG.ENDPOINTS.ITEMS}/${id}`, itemData);
    }

    async deleteItem(id) {
        return this.delete(`${CONFIG.ENDPOINTS.ITEMS}/${id}`);
    }

    /**
     * Categories API methods
     */
    async getCategories() {
        return this.get(CONFIG.ENDPOINTS.CATEGORIES);
    }

    async getCategory(id) {
        return this.get(`${CONFIG.ENDPOINTS.CATEGORIES}/${id}`);
    }

    async createCategory(categoryData) {
        return this.post(CONFIG.ENDPOINTS.CATEGORIES, categoryData);
    }

    async updateCategory(id, categoryData) {
        return this.put(`${CONFIG.ENDPOINTS.CATEGORIES}/${id}`, categoryData);
    }

    async deleteCategory(id) {
        return this.delete(`${CONFIG.ENDPOINTS.CATEGORIES}/${id}`);
    }

    /**
     * Products API methods
     */
    async getProducts(params = {}) {
        return this.get(CONFIG.ENDPOINTS.PRODUCTS, params);
    }

    async getProduct(id) {
        return this.get(`${CONFIG.ENDPOINTS.PRODUCTS}/${id}`);
    }

    async createProduct(productData) {
        return this.post(CONFIG.ENDPOINTS.PRODUCTS, productData);
    }

    async updateProduct(id, productData) {
        return this.put(`${CONFIG.ENDPOINTS.PRODUCTS}/${id}`, productData);
    }

    async deleteProduct(id) {
        return this.delete(`${CONFIG.ENDPOINTS.PRODUCTS}/${id}`);
    }

    async getProductStats() {
        return this.get(`${CONFIG.ENDPOINTS.PRODUCTS}/stats`);
    }

    /**
     * Scanners API methods (Tech role)
     */
    async getScanners() {
        return this.get('/api/scanners');
    }

    async getScanner(id) {
        return this.get(`/api/scanners/${id}`);
    }

    async createScanner(scannerData) {
        return this.post('/api/scanners', scannerData);
    }

    async updateScanner(id, scannerData) {
        return this.put(`/api/scanners/${id}`, scannerData);
    }

    async deleteScanner(id) {
        return this.delete(`/api/scanners/${id}`);
    }

    async getScannerTypes() {
        return this.get('/api/scanners/types');
    }

    async getScannerLimit() {
        return this.get('/api/scanners/limit');
    }

    async getScannerStatistics() {
        return this.get('/api/scanners/statistics');
    }

    /**
     * Product Scanner Configuration API methods (Manager role)
     */
    async getProductScanners(productId) {
        return this.get(`/api/products/${productId}/scanners`);
    }

    async getProductScanner(productId, scannerId) {
        return this.get(`/api/products/${productId}/scanners/${scannerId}`);
    }

    async updateProductScanner(productId, scannerId, customConfig) {
        return this.put(`/api/products/${productId}/scanners/${scannerId}`, { custom_config: customConfig });
    }

    async toggleProductScannerCustomConfig(productId, scannerId, useCustom) {
        return this.post(`/api/products/${productId}/scanners/${scannerId}/toggle`, { use_custom_config: useCustom });
    }

    async getAvailableScannersForProduct(productId) {
        return this.get(`/api/products/${productId}/scanners/available`);
    }

    async initializeProductScanners(productId) {
        return this.post(`/api/products/${productId}/scanners/initialize`);
    }

    async getEffectiveConfig(productId, scannerId) {
        return this.get(`/api/products/${productId}/scanners/${scannerId}/effective-config`);
    }
}

// Create global API service instance
const apiService = new ApiService();