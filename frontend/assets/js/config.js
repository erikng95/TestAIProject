/**
 * Frontend Configuration
 * 
 * Configuration settings for the frontend application
 */

const CONFIG = {
    // Backend API base URL - update this to match your backend server
    API_BASE_URL: 'http://localhost/testAI/backend',
    
    // API endpoints
    ENDPOINTS: {
        ITEMS: '/items',
        CATEGORIES: '/categories',
        PRODUCTS: '/products',
        USERS: '/users'
    },
    
    // Application settings
    APP: {
        NAME: 'My Web App',
        VERSION: '1.0.0',
        DEBUG: true
    },
    
    // UI settings
    UI: {
        ITEMS_PER_PAGE: 10,
        ANIMATION_DURATION: 300,
        DEBOUNCE_DELAY: 500
    },
    
    // HTTP settings
    HTTP: {
        TIMEOUT: 10000, // 10 seconds
        RETRY_ATTEMPTS: 3
    }
};

// Utility function to get full API URL
function getApiUrl(endpoint) {
    return CONFIG.API_BASE_URL + endpoint;
}

// Debug logging function
function debugLog(message, data = null) {
    if (CONFIG.APP.DEBUG) {
        console.log(`[${CONFIG.APP.NAME}] ${message}`, data || '');
    }
}