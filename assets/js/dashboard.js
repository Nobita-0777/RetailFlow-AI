/* RETAILFLOW AI — DASHBOARD MODULE JS (v2 — FIXED) */
console.log("dashboard.js v2 loaded");

document.addEventListener('DOMContentLoaded', function() {
    
    // ===== LOAD DATA =====
    const products = JSON.parse(localStorage.getItem('products')) || [];
    const bills = JSON.parse(localStorage.getItem('bills')) || [];
    const today = new Date().toDateString();

    // ===== CALCULATE STATS =====
    const totalProducts = products.length || 0;
    
    // Sales Today
    const dailySales = bills
        .filter(function(b) { return new Date(b.date).toDateString() === today; })
        .reduce(function(sum, b) { return sum + b.total; }, 0);
    
    // Monthly Sales (all bills for now)
    const monthlySales = bills.reduce(function(sum, b) { return sum + b.total; }, 0);
    
    // Low Stock
    const lowStock = products.filter(function(p) { return p.stock < 10; }).length;

    // ===== UPDATE DASHBOARD CARDS (without .00) =====
    function formatMoney(value) {
        return 'Rs ' + value.toLocaleString('en-IN', {maximumFractionDigits: 0});
    }

    const tp = document.getElementById('totalProducts');
    const st = document.getElementById('salesToday');
    const mr = document.getElementById('monthlyRevenue');
    const ls = document.getElementById('lowStock');

    if (tp) tp.textContent = totalProducts;
    if (st) st.textContent = formatMoney(dailySales);
    if (mr) mr.textContent = formatMoney(monthlySales);
    if (ls) ls.textContent = lowStock;

    // ===== SALES CHART =====
    const canvas = document.getElementById('salesChart');
    if (canvas && typeof Chart !== 'undefined') {
        const ctx = canvas.getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['1', '5', '10', '15', '20', '25', '30'],
                datasets: [{
                    label: 'Sales (Rs)',
                    data: [0, 0, 30000, 90000, 95000, 20000, 0],
                    borderColor: '#e53935',
                    backgroundColor: 'rgba(229, 57, 53, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#e53935',
                    pointBorderColor: '#e53935'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: { color: '#ffffff' }
                    }
                },
                scales: {
                    x: {
                        grid: { color: '#333333' },
                        ticks: { color: '#888888' }
                    },
                    y: {
                        grid: { color: '#333333' },
                        ticks: { color: '#888888' }
                    }
                }
            }
        });
    } else {
        console.warn("Chart.js not loaded or canvas #salesChart not found");
    }
});

function logout() {
    window.location.href = '../backend/logout.php';
}