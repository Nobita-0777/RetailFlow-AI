// Auth check
if (!localStorage.getItem('isLoggedIn')) {
    window.location.href = 'login.html';
}

// Check if staff
const userRole = localStorage.getItem('userRole');
if (userRole !== 'staff') {
    alert('Access denied! Staff only.');
    window.location.href = 'dashboard.html';
}

const username = localStorage.getItem('username') || 'staff';

// Update sidebar
document.addEventListener('DOMContentLoaded', function() {
    const userDisplay = document.getElementById('userDisplay');
    const roleDisplay = document.getElementById('roleDisplay');
    if (userDisplay) userDisplay.textContent = username;
    if (roleDisplay) roleDisplay.textContent = 'STAFF';
});

let products = JSON.parse(localStorage.getItem('products')) || [];

function renderProducts() {
    const tbody = document.getElementById('staffProductsTable');
    
    if (products.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; color: #888;">No products available</td></tr>';
        return;
    }

    tbody.innerHTML = products.map(function(product) {
        let status = 'In Stock';
        let statusColor = '#4caf50';
        if (product.stock === 0) {
            status = 'Out of Stock';
            statusColor = '#e53935';
        } else if (product.stock < 10) {
            status = 'Low Stock';
            statusColor = '#ff9800';
        }

        return '<tr>' +
            '<td>' + product.id + '</td>' +
            '<td>' + product.name + '</td>' +
            '<td>' + product.category + '</td>' +
            '<td>Rs ' + product.price.toLocaleString() + '</td>' +
            '<td>' + product.stock + '</td>' +
            '<td style="color: ' + statusColor + '; font-weight: bold;">' + status + '</td>' +
        '</tr>';
    }).join('');
}

function logout() {
    localStorage.removeItem('isLoggedIn');
    localStorage.removeItem('userRole');
    localStorage.removeItem('username');
    window.location.href = 'login.html';
}

renderProducts();