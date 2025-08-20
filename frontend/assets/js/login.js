/**
 * Login Page JavaScript
 * 
 * Handles login form submission and user authentication
 */

class LoginPage {
    constructor() {
        this.form = document.getElementById('loginForm');
        this.usernameInput = document.getElementById('username');
        this.passwordInput = document.getElementById('password');
        this.errorMessage = document.getElementById('errorMessage');
        this.loginBtn = this.form.querySelector('.login-btn');
        
        this.init();
    }

    init() {
        // Check if user is already logged in
        if (authService.isAuthenticated()) {
            authService.redirectToDashboard();
            return;
        }

        this.bindEvents();
        this.focusFirstInput();
    }

    bindEvents() {
        // Form submission
        this.form.addEventListener('submit', (e) => this.handleLogin(e));
        
        // Clear error message when user starts typing
        this.usernameInput.addEventListener('input', () => this.clearError());
        this.passwordInput.addEventListener('input', () => this.clearError());
        
        // Demo account quick login
        this.addDemoAccountClickHandlers();
        
        // Enter key handling
        this.usernameInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                this.passwordInput.focus();
            }
        });
    }

    addDemoAccountClickHandlers() {
        const demoAccounts = document.querySelectorAll('.demo-account');
        demoAccounts.forEach(account => {
            account.style.cursor = 'pointer';
            account.addEventListener('click', () => {
                const text = account.textContent;
                if (text.includes('user / user')) {
                    this.fillCredentials('user', 'user');
                } else if (text.includes('tech / tech')) {
                    this.fillCredentials('tech', 'tech');
                } else if (text.includes('manager / manager')) {
                    this.fillCredentials('manager', 'manager');
                }
            });
        });
    }

    fillCredentials(username, password) {
        this.usernameInput.value = username;
        this.passwordInput.value = password;
        this.clearError();
        
        // Add visual feedback
        this.usernameInput.classList.add('success');
        this.passwordInput.classList.add('success');
        
        setTimeout(() => {
            this.usernameInput.classList.remove('success');
            this.passwordInput.classList.remove('success');
        }, 1000);
    }

    async handleLogin(event) {
        event.preventDefault();
        
        const username = this.usernameInput.value.trim();
        const password = this.passwordInput.value.trim();
        
        // Basic validation
        if (!username || !password) {
            this.showError('Please enter both username and password');
            return;
        }
        
        // Show loading state
        this.setLoading(true);
        this.clearError();
        
        try {
            // Attempt login
            const result = await authService.login(username, password);
            
            if (result.success) {
                this.showSuccess('Login successful! Redirecting...');
                
                // Small delay for user feedback, then redirect
                setTimeout(() => {
                    authService.redirectToDashboard();
                }, 1000);
                
            } else {
                this.showError(result.message || 'Login failed');
                this.setLoading(false);
                this.focusFirstInput();
            }
            
        } catch (error) {
            debugLog('Login error:', error);
            this.showError('An unexpected error occurred. Please try again.');
            this.setLoading(false);
            this.focusFirstInput();
        }
    }

    setLoading(loading) {
        this.loginBtn.disabled = loading;
        
        if (loading) {
            this.loginBtn.classList.add('loading');
        } else {
            this.loginBtn.classList.remove('loading');
        }
    }

    showError(message) {
        this.errorMessage.textContent = message;
        this.errorMessage.style.display = 'block';
        this.errorMessage.className = 'error-message';
        
        // Add error styling to inputs
        this.usernameInput.classList.add('error');
        this.passwordInput.classList.add('error');
        
        // Shake animation
        this.errorMessage.style.animation = 'shake 0.5s ease-in-out';
        setTimeout(() => {
            this.errorMessage.style.animation = '';
        }, 500);
    }

    showSuccess(message) {
        this.errorMessage.textContent = message;
        this.errorMessage.style.display = 'block';
        this.errorMessage.className = 'success-message';
        
        // Add success styling to inputs
        this.usernameInput.classList.add('success');
        this.passwordInput.classList.add('success');
    }

    clearError() {
        this.errorMessage.style.display = 'none';
        this.usernameInput.classList.remove('error', 'success');
        this.passwordInput.classList.remove('error', 'success');
    }

    focusFirstInput() {
        setTimeout(() => {
            this.usernameInput.focus();
        }, 100);
    }
}

// Add shake animation CSS
const style = document.createElement('style');
style.textContent = `
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-5px); }
        75% { transform: translateX(5px); }
    }
`;
document.head.appendChild(style);

// Initialize login page when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new LoginPage();
});