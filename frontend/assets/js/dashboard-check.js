/**
 * Dashboard Authentication Check
 * 
 * This script should be included on all dashboard pages to ensure
 * users are on the correct dashboard for their role
 */

function initializeDashboard() {
    // Check if user is authenticated
    if (!authService.requireAuth()) {
        return; // Will redirect to login
    }
    
    // Check if user is on the correct dashboard
    if (!authService.isOnCorrectDashboard()) {
        // Redirect to correct dashboard
        authService.redirectToDashboard();
        return;
    }
    
    // Update user display
    const currentUser = authService.getCurrentUser();
    if (currentUser) {
        const userElement = document.getElementById('currentUser');
        if (userElement) {
            userElement.textContent = currentUser.displayName;
        }
        
        // Add role-specific styling
        document.body.classList.add(`role-${currentUser.role}`);
    }
    
    return true;
}

// Auto-initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    initializeDashboard();
});