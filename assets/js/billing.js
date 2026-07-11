/* RETAILFLOW AI — BILLING MODULE JS (v2 — NO AUTH CHECKS) */
console.log("billing.js v2 loaded — no redirects enabled");

// DEFAULT PRODUCTS
let products = JSON.parse(localStorage.getItem('products'));
if (!products || products.length === 0) {
    products = [
        { id: 1, name: 'Laptop Dell XPS', category: 'Electronics', price: 75000, stock: 13 },
        { id: 2, name: 'Wireless Mouse', category: 'Accessories', price: 1200, stock: 15 },
        { id: 3, name: 'Keyboard Mechanical', category: 'Accessories', price: 3500, stock: 5 },
        { id: 4, name: 'Monitor 24 inch', category: 'Electronics', price: 18000, stock: 12 },
        { id: 5, name: 'USB Cable', category: 'Accessories', price: 300, stock: 49 }
    ];
    localStorage.setItem('products', JSON.stringify(products));
}

// DEFAULT CUSTOMERS
let customers = JSON.parse(localStorage.getItem('customers'));
if (!customers || customers.length === 0) {
    customers = [
        { id: '1774810940897', name: 'Faisal Sayyed', phone: '8446042585', email: 'mr.faisalsayyed07@gmail.com', purchases: 0 },
        { id: '1774810988071', name: 'Tanmay Bhise', phone: '9356935493', email: 'tanmaybhise13@gmail.com', purchases: 0 },
        { id: '1774811026974', name: 'Sameer Sayyed', phone: '9850338921', email: 'sameersayyed7841@gmail.com', purchases: 0 }
    ];
    localStorage.setItem('customers', JSON.stringify(customers));
}

let cart = [];

function loadCustomers() {
    const select = document.getElementById('customerSelect');
    if (!select) return;
    while (select.options.length > 1) select.remove(1);
    customers.forEach(function(customer) {
        const option = document.createElement('option');
        option.value = customer.id;
        option.textContent = customer.name;
        select.appendChild(option);
    });
}

function renderProducts() {
    const container = document.getElementById('productsList');
    if (!container) return;
    if (products.length === 0) {
        container.innerHTML = '<p style="color:#888;text-align:center;padding:20px;">No products available</p>';
        return;
    }
    container.innerHTML = products.map(function(product) {
        return '<div class="product-item">' +
            '<div class="product-info">' +
                '<h4>' + product.name + '</h4>' +
                '<p>Rs ' + product.price.toLocaleString() + ' | Stock: ' + product.stock + '</p>' +
            '</div>' +
            '<button class="add-product-btn" onclick="addToCart(' + product.id + ')">ADD</button>' +
        '</div>';
    }).join('');
}

function addToCart(productId) {
    const product = products.find(function(p) { return p.id === productId; });
    if (!product) { alert('Product not found!'); return; }
    if (product.stock <= 0) { alert('Product out of stock!'); return; }
    const existingItem = cart.find(function(item) { return item.id === productId; });
    if (existingItem) {
        if (existingItem.quantity >= product.stock) { alert('Not enough stock!'); return; }
        existingItem.quantity++;
    } else {
        cart.push({ id: product.id, name: product.name, price: product.price, stock: product.stock, quantity: 1 });
    }
    updateCart();
}

function updateCart() {
    const container = document.getElementById('billItems');
    if (!container) return;
    if (cart.length === 0) {
        container.innerHTML = '<p class="empty-cart">Cart is empty</p>';
    } else {
        container.innerHTML = cart.map(function(item) {
            return '<div class="bill-item">' +
                '<span>' + item.quantity + 'x ' + item.name + '</span>' +
                '<span>Rs ' + (item.price * item.quantity).toLocaleString() + '</span>' +
            '</div>';
        }).join('');
    }
    const subtotal = cart.reduce(function(sum, item) { return sum + (item.price * item.quantity); }, 0);
    const gst = subtotal * 0.18;
    const total = subtotal + gst;
    document.getElementById('subtotal').textContent = 'Rs ' + subtotal.toLocaleString() + '.00';
    document.getElementById('gst').textContent = 'Rs ' + gst.toLocaleString() + '.00';
    document.getElementById('total').textContent = 'Rs ' + total.toLocaleString() + '.00';
}

function clearCart() {
    cart = [];
    updateCart();
}

function generateBill() {
    if (cart.length === 0) { alert('Please add products to cart'); return; }
    const customerSelect = document.getElementById('customerSelect');
    const customerName = customerSelect.options[customerSelect.selectedIndex].text;   const invoiceNumber = 'INV-' + Date.now();
    const date = new Date().toLocaleString('en-IN');
const dateISO = new Date().toISOString(); // reliable format for parsing

    document.getElementById('invoiceNumber').textContent = invoiceNumber;
    document.getElementById('invoiceDate').textContent = date;
    document.getElementById('invoiceCustomer').textContent = customerName;

    document.getElementById('invoiceItems').innerHTML = cart.map(function(item) {
        return '<tr>' +
            '<td>' + item.quantity + '</td>' +
            '<td>' + item.name + '</td>' +
            '<td>Rs ' + item.price.toLocaleString() + '</td>' +
            '<td>Rs ' + (item.price * item.quantity).toLocaleString() + '.00</td>' +
        '</tr>';
    }).join('');

    const subtotal = cart.reduce(function(sum, item) { return sum + (item.price * item.quantity); }, 0);
    const gst = subtotal * 0.18;
    const total = subtotal + gst;

    document.getElementById('invSubtotal').textContent = 'Rs ' + subtotal.toLocaleString() + '.00';
    document.getElementById('invGst').textContent = 'Rs ' + gst.toLocaleString() + '.00';
    document.getElementById('invTotal').textContent = 'Rs ' + total.toLocaleString() + '.00';

const bill = {
    invoiceNumber: invoiceNumber,
    date: date,        // pretty text for display
    dateISO: dateISO,  // computer format for chart
         customer: customerName,
        items: cart.map(function(item) { return { id: item.id, name: item.name, price: item.price, quantity: item.quantity }; }),
        subtotal: subtotal,
        gst: gst,
        total: total
    };
    let bills = JSON.parse(localStorage.getItem('bills')) || [];
    bills.push(bill);
    localStorage.setItem('bills', JSON.stringify(bills));

    cart.forEach(function(cartItem) {
        const product = products.find(function(p) { return p.id === cartItem.id; });
        if (product) product.stock -= cartItem.quantity;
    });
    localStorage.setItem('products', JSON.stringify(products));

    const customerId = customerSelect.value;
    if (customerId !== 'walkin') {
        const customer = customers.find(function(c) { return c.id === customerId; });
        if (customer) {
            customer.purchases = (customer.purchases || 0) + total;
            localStorage.setItem('customers', JSON.stringify(customers));
        }
    }

    document.getElementById('invoiceModal').style.display = 'block';
}

function closeInvoice() {
    document.getElementById('invoiceModal').style.display = 'none';
    clearCart();
    renderProducts();
}

function printInvoice() {
    window.print();
}

window.onclick = function(event) {
    const modal = document.getElementById('invoiceModal');
    if (event.target === modal) closeInvoice();
}

document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchProduct');
    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            const search = e.target.value.toLowerCase();
            const filtered = products.filter(function(p) { return p.name.toLowerCase().includes(search); });
            const container = document.getElementById('productsList');
            container.innerHTML = filtered.map(function(product) {
                return '<div class="product-item">' +
                    '<div class="product-info">' +
                        '<h4>' + product.name + '</h4>' +
                        '<p>Rs ' + product.price.toLocaleString() + ' | Stock: ' + product.stock + '</p>' +
                    '</div>' +
                    '<button class="add-product-btn" onclick="addToCart(' + product.id + ')">ADD</button>' +
                '</div>';
            }).join('');
        });
    }
    loadCustomers();
    renderProducts();
});