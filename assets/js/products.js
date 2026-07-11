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
    
    // Staff restrictions - hide admin features
    if (userRole === 'staff') {
        const aiLink = document.querySelector('a[href="ai-forecast.html"]');
        const reportsLink = document.querySelector('a[href="reports.html"]');
        const customersLink = document.querySelector('a[href="customers.html"]');
        const addBtn = document.querySelector('.add-btn');
        
        if (aiLink) aiLink.style.display = 'none';
        if (reportsLink) reportsLink.style.display = 'none';
        if (customersLink) customersLink.style.display = 'none';
        if (addBtn) addBtn.style.display = 'none';
        
        // Hide edit/delete buttons for staff
        setTimeout(function() {
            const actionBtns = document.querySelectorAll('.edit-btn, .delete-btn');
            actionBtns.forEach(function(btn) {
                btn.style.display = 'none';
            });
        }, 100);
    }
});

let products = JSON.parse(localStorage.getItem('products')) || [
    { id: 1, name: 'Laptop Dell XPS', category: 'Electronics', price: 75000, stock: 13 },
    { id: 2, name: 'Wireless Mouse', category: 'Accessories', price: 1200, stock: 15 },
    { id: 3, name: 'Keyboard Mechanical', category: 'Accessories', price: 3500, stock: 5 },
    { id: 4, name: 'Monitor 24 inch', category: 'Electronics', price: 18000, stock: 12 },
    { id: 5, name: 'USB Cable', category: 'Accessories', price: 300, stock: 49 }
];

function renderProducts() {
    const tbody = document.getElementById('productsTable');
    tbody.innerHTML = products.map(function(product) {
        let actions = '';
        if (userRole === 'admin') {
            actions = '<button class="action-btn edit-btn" onclick="editProduct(' + product.id + ')">EDIT</button>' +
                     '<button class="action-btn delete-btn" onclick="deleteProduct(' + product.id + ')">DELETE</button>';
        } else {
            actions = '<span style="color: #888;">View Only</span>';
        }
        
        return '<tr>' +
            '<td>' + product.id + '</td>' +
            '<td>' + product.name + '</td>' +
            '<td>' + product.category + '</td>' +
            '<td>Rs ' + product.price.toLocaleString() + '</td>' +
            '<td>' + product.stock + '</td>' +
            '<td>' + actions + '</td>' +
        '</tr>';
    }).join('');
}

function openModal() {
    document.getElementById('productModal').style.display = 'block';
    document.getElementById('modalTitle').textContent = 'Add Product';
    document.getElementById('productForm').reset();
    document.getElementById('productId').value = '';
}

function closeModal() {
    document.getElementById('productModal').style.display = 'none';
}

function editProduct(id) {
    const product = products.find(function(p) { return p.id === id; });
    if (product) {
        document.getElementById('productId').value = product.id;
        document.getElementById('productName').value = product.name;
        document.getElementById('productCategory').value = product.category;
        document.getElementById('productPrice').value = product.price;
        document.getElementById('productStock').value = product.stock;
        document.getElementById('modalTitle').textContent = 'Edit Product';
        document.getElementById('productModal').style.display = 'block';
    }
}

function deleteProduct(id) {
    if (confirm('Are you sure you want to delete this product?')) {
        products = products.filter(function(p) { return p.id !== id; });
        localStorage.setItem('products', JSON.stringify(products));
        renderProducts();
    }
}

document.getElementById('productForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const id = document.getElementById('productId').value;
    const productData = {
        id: id ? parseInt(id) : Date.now(),
        name: document.getElementById('productName').value,
        category: document.getElementById('productCategory').value,
        price: parseFloat(document.getElementById('productPrice').value),
        stock: parseInt(document.getElementById('productStock').value)
    };

    if (id) {
        const index = products.findIndex(function(p) { return p.id === parseInt(id); });
        products[index] = productData;
    } else {
        products.push(productData);
    }

    localStorage.setItem('products', JSON.stringify(products));
    closeModal();
    renderProducts();
});

function logout() {
    localStorage.removeItem('isLoggedIn');
    localStorage.removeItem('userRole');
    localStorage.removeItem('username');
    window.location.href = 'login.html';
}

window.onclick = function(event) {
    const modal = document.getElementById('productModal');
    if (event.target === modal) {
        closeModal();
    }
}

renderProducts();