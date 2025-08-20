/**
 * Authentication Service
 * 
 * Handles user authentication, session management, and role-based access
 */

class AuthService {
    constructor() {
        this.currentUser = null;
        this.sessionKey = 'webapp_session';
        this.init();
    }

    init() {
        // Check for existing session on page load
        this.loadSession();
    }

    /**
     * Authenticate user with username and password
     */
    async login(username, password) {
        try {
            // Demo authentication - in production, this would call the backend API
            const user = this.validateCredentials(username, password);
            
            if (user) {
                this.currentUser = user;
                this.saveSession();
                debugLog('User logged in successfully', user);
                return { success: true, user: user };
            } else {
                return { success: false, message: 'Invalid username or password' };
            }
            
        } catch (error) {
            debugLog('Login error:', error);
            return { success: false, message: 'Login failed. Please try again.' };
        }
    }

    /**
     * Validate user credentials (demo implementation)
     * In production, this would be handled by the backend
     */
    validateCredentials(username, password) {
        const users = {
            'user': {
                username: 'user',
                password: 'user',
                role: 'user',
                displayName: 'User Account',
                permissions: ['view_items', 'create_items', 'edit_items', 'delete_items']
            },
            'tech': {
                username: 'tech',
                password: 'tech',
                role: 'tech',
                displayName: 'Technical Account',
                permissions: ['view_items', 'create_items', 'edit_items', 'delete_items', 'manage_categories', 'view_logs']
            },
            'manager': {
                username: 'manager',
                password: 'manager',
                role: 'manager',
                displayName: 'Manager Account',
                permissions: ['view_products', 'create_products', 'edit_products', 'delete_products', 'manage_product_types', 'view_reports']
            }
        };

        const user = users[username.toLowerCase()];
        if (user && user.password === password) {
            // Don't store password in session
            const { password: _, ...userWithoutPassword } = user;
            return userWithoutPassword;
        }

        return null;
    }

    /**
     * Logout current user
     */
    logout() {
        this.currentUser = null;
        this.clearSession();
        debugLog('User logged out');
        
        // Redirect to login page
        window.location.href = 'login.html';
    }

    /**
     * Check if user is authenticated
     */
    isAuthenticated() {
        return this.currentUser !== null;
    }

    /**
     * Get current user
     */
    getCurrentUser() {
        return this.currentUser;
    }

    /**
     * Check if user has specific permission
     */
    hasPermission(permission) {
        if (!this.currentUser || !this.currentUser.permissions) {
            return false;
        }
        return this.currentUser.permissions.includes(permission);
    }

    /**
     * Check if user has specific role
     */
    hasRole(role) {
        return this.currentUser && this.currentUser.role === role;
    }

    /**
     * Get user's role
     */
    getUserRole() {
        return this.currentUser ? this.currentUser.role : null;
    }

    /**
     * Save session to localStorage
     */
    saveSession() {
        if (this.currentUser) {
            const sessionData = {
                user: this.currentUser,
                timestamp: Date.now(),
                expires: Date.now() + (24 * 60 * 60 * 1000) // 24 hours
            };
            localStorage.setItem(this.sessionKey, JSON.stringify(sessionData));
        }
    }

    /**
     * Load session from localStorage
     */
    loadSession() {
        try {
            const sessionData = localStorage.getItem(this.sessionKey);
            if (sessionData) {
                const parsed = JSON.parse(sessionData);
                
                // Check if session is expired
                if (parsed.expires && Date.now() > parsed.expires) {
                    this.clearSession();
                    return false;
                }
                
                this.currentUser = parsed.user;
                debugLog('Session loaded', this.currentUser);
                return true;
            }
        } catch (error) {
            debugLog('Error loading session:', error);
            this.clearSession();
        }
        return false;
    }

    /**
     * Clear session from localStorage
     */
    clearSession() {
        localStorage.removeItem(this.sessionKey);
        this.currentUser = null;
    }

    /**
     * Require authentication - redirect to login if not authenticated
     */
    requireAuth() {
        if (!this.isAuthenticated()) {
            window.location.href = 'login.html';
            return false;
        }
        return true;
    }

    /**
     * Require specific role - redirect to login if not authorized
     */
    requireRole(role) {
        if (!this.requireAuth()) {
            return false;
        }
        
        if (!this.hasRole(role)) {
            this.showUnauthorizedMessage();
            return false;
        }
        
        return true;
    }

    /**
     * Show unauthorized message
     */
    showUnauthorizedMessage() {
        alert('You do not have permission to access this area.');
        // Could redirect to a different page or show a proper error page
    }

    /**
     * Get appropriate dashboard URL based on user role
     */
    getDashboardUrl() {
        if (!this.currentUser) {
            return 'login.html';
        }
        
        switch (this.currentUser.role) {
            case 'user':
                return 'user-dashboard.html';
            case 'tech':
                return 'tech-dashboard.html';
            case 'manager':
                return 'manager-dashboard.html';
            default:
                return 'login.html';
        }
    }

    /**
     * Check if current page matches user role
     */
    isOnCorrectDashboard() {
        if (!this.currentUser) return false;
        
        const currentPage = window.location.pathname.split('/').pop();
        const expectedPage = this.getDashboardUrl().split('/').pop();
        
        return currentPage === expectedPage;
    }

    /**
     * Redirect to appropriate dashboard
     */
    redirectToDashboard() {
        window.location.href = this.getDashboardUrl();
    }
}

// Create global auth service instance
const authService = new AuthService();

// Global function to check authentication on page load
function checkAuth() {
    return authService.requireAuth();
}

// Global function to logout
function logout() {
    authService.logout();
}

// Global function to change user (logout and redirect to login)
function changeUser() {
    if (confirm('Are you sure you want to switch users? You will be logged out.')) {
        authService.logout();
    }
}