// Auth check
if (!localStorage.getItem('isLoggedIn')) {
    window.location.href = 'login.html';
}

// Get user info
const userRole = localStorage.getItem('userRole') || 'admin';
const username = localStorage.getItem('username') || 'admin';

// Update sidebar user display
document.addEventListener('DOMContentLoaded', function() {
    const userDisplay = document.getElementById('userDisplay');
    const roleDisplay = document.getElementById('roleDisplay');
    if (userDisplay) userDisplay.textContent = username;
    if (roleDisplay) roleDisplay.textContent = userRole.toUpperCase();
    
    // Staff restrictions
    if (userRole === 'staff') {
        const aiLink = document.querySelector('a[href="ai-forecast.html"]');
        const reportsLink = document.querySelector('a[href="reports.html"]');
        const customersLink = document.querySelector('a[href="customers.html"]');
        const addBtn = document.querySelector('.add-btn');
        
        if (aiLink) aiLink.style.display = 'none';
        if (reportsLink) reportsLink.style.display = 'none';
        if (customersLink) customersLink.style.display = 'none';
        if (addBtn) addBtn.style.display = 'none';
    }
});

// Redirect staff away from customers page
if (userRole === 'staff' && window.location.href.includes('customers.html')) {
    alert('Staff cannot access Customer Management!');
    window.location.href = 'dashboard.html';
}

let customers = JSON.parse(localStorage.getItem('customers')) || [
    { id: '1774810940897', name: 'Faisal Sayyed', phone: '8446042585', email: 'mr.faisalsayyed07@gmail.com', purchases: 0 },
    { id: '1774810988071', name: 'Tanmay Bhise', phone: '9356935493', email: 'tanmaybhise13@gmail.com', purchases: 0 },
    { id: '1774811026974', name: 'Sameer Sayyed', phone: '9850338921', email: 'sameersayyed7841@gmail.com', purchases: 0 }
];

function renderCustomers() {
    const tbody = document.getElementById('customersTable');
    tbody.innerHTML = customers.map(function(customer) {
        let actions = '';
        if (userRole === 'admin') {
            actions = '<button class="action-btn edit-btn" onclick="viewHistory(\'' + customer.id + '\')">HISTORY</button>' +
                     '<button class="action-btn delete-btn" onclick="deleteCustomer(\'' + customer.id + '\')">DELETE</button>';
        } else {
            actions = '<span style="color: #888;">View Only</span>';
        }
        
        return '<tr>' +
            '<td>' + customer.id + '</td>' +
            '<td>' + customer.name + '</td>' +
            '<td>' + customer.phone + '</td>' +
            '<td>' + customer.email + '</td>' +
            '<td>' + customer.purchases + '</td>' +
            '<td>' + actions + '</td>' +
        '</tr>';
    }).join('');
}

function openModal() {
    document.getElementById('customerModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('customerModal').style.display = 'none';
}

function viewHistory(id) {
    alert('View purchase history for customer: ' + id);
}

function deleteCustomer(id) {
    if (confirm('Delete this customer?')) {
        customers = customers.filter(function(c) { return c.id !== id; });
        localStorage.setItem('customers', JSON.stringify(customers));
        renderCustomers();
    }
}

document.getElementById('customerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const newCustomer = {
        id: Date.now().toString(),
        name: document.getElementById('customerName').value,
        phone: document.getElementById('customerPhone').value,
        email: document.getElementById('customerEmail').value,
        purchases: 0
    };
    customers.push(newCustomer);
    localStorage.setItem('customers', JSON.stringify(customers));
    closeModal();
    renderCustomers();
});

function logout() {
    localStorage.removeItem('isLoggedIn');
    localStorage.removeItem('userRole');
    localStorage.removeItem('username');
    window.location.href = 'login.html';
}

window.onclick = function(event) {
    const modal = document.getElementById('customerModal');
    if (event.target === modal) closeModal();
}

renderCustomers();