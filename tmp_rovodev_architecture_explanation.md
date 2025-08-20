# Frontend Architecture Explanation

## Current Structure Overview

```
frontend/assets/js/
├── config.js          # Configuration constants
├── api.js             # API service layer (class-based)
├── app.js             # Base application logic
├── tech-app.js        # Tech dashboard specific logic
├── scanners-app.js    # Scanner management (class-based)
├── manager-app.js     # Manager dashboard logic
└── auth.js            # Authentication utilities
```

## Architecture Patterns Used

### 1. **Service Layer Pattern** (api.js)
```javascript
class ApiService {
    async getScanners() { /* centralized API calls */ }
    async createScanner(data) { /* consistent error handling */ }
}

// Global instance
const apiService = new ApiService();
```

**Benefits:**
- ✅ Centralized API communication
- ✅ Consistent error handling
- ✅ Easy to mock for testing
- ✅ Reusable across components

### 2. **Module Pattern** (scanners-app.js)
```javascript
class ScannerManager {
    constructor() {
        this.scanners = [];
        this.initializeEventListeners();
    }
    
    async loadScanners() { /* business logic */ }
    renderScanners() { /* UI logic */ }
}

// Global instance
let scannerManager;
document.addEventListener('DOMContentLoaded', () => {
    scannerManager = new ScannerManager();
});
```

**Benefits:**
- ✅ Encapsulation of related functionality
- ✅ State management within class
- ✅ Clear separation of concerns
- ✅ Easy to extend and maintain

### 3. **Configuration Pattern** (config.js)
```javascript
const CONFIG = {
    API_BASE_URL: '/TestAIProject/backend',
    ENDPOINTS: {
        SCANNERS: '/api/scanners'
    }
};
```

**Benefits:**
- ✅ Single source of truth for settings
- ✅ Easy environment switching
- ✅ No magic strings scattered in code