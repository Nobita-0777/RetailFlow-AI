// Check authentication
if (!localStorage.getItem('isLoggedIn')) {
    window.location.href = 'login.html';
}

// Get user info
const currentUser = localStorage.getItem('username') || 'admin';
const currentRole = localStorage.getItem('userRole') || 'admin';

// Update sidebar user display on ALL pages
document.addEventListener('DOMContentLoaded', function() {
    const userDisplay = document.getElementById('userDisplay');
    const roleDisplay = document.getElementById('roleDisplay');
    
    if (userDisplay) {
        userDisplay.textContent = currentUser;
    }
    if (roleDisplay) {
        roleDisplay.textContent = currentRole.toUpperCase();
    }
    
    // Hide admin-only links for staff
    if (currentRole === 'staff') {
        const aiLink = document.querySelector('a[href="ai-forecast.html"]');
        const reportsLink = document.querySelector('a[href="reports.html"]');
        const customersLink = document.querySelector('a[href="customers.html"]');
        
        if (aiLink) aiLink.style.display = 'none';
        if (reportsLink) reports.display = 'none';
        if (customersLink) customersLink.style.display = 'none';
    }
});

// Logout function
function logout() {
    localStorage.removeItem('isLoggedIn');
    localStorage.removeItem('userRole');
    localStorage.removeItem('username');
    window.location.href = 'login.html';
}