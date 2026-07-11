/* RETAILFLOW AI — STAFF DASHBOARD JS (v2 — FIXED) */
console.log("staff-dashboard.js v2 loaded");

document.addEventListener('DOMContentLoaded', function() {
    
    // Load stats
    loadStats();
    
    // Render chart
    renderStaffChart();
});

function loadStats() {
    const products = JSON.parse(localStorage.getItem('products')) || [];
    const bills = JSON.parse(localStorage.getItem('bills')) || [];
    
    var tp = document.getElementById('totalProducts');
    var st = document.getElementById('salesToday');
    var bc = document.getElementById('billsCreated');
    
    if (tp) tp.textContent = products.length;
    
    // Today's sales
    var today = new Date().toDateString();
    var todayBills = bills.filter(function(b) {
        var d = new Date(b.date);
        if (isNaN(d.getTime()) && b.date) {
            var parts = b.date.split(',')[0].split('/');
            if (parts.length === 3) {
                d = new Date(parseInt(parts[2]), parseInt(parts[1]) - 1, parseInt(parts[0]));
            }
        }
        return d.toDateString() === today;
    });
    
    var todaySales = todayBills.reduce(function(sum, b) {
        return sum + (b.total || 0);
    }, 0);
    
    if (st) st.textContent = 'Rs ' + todaySales.toLocaleString('en-IN');
    if (bc) bc.textContent = todayBills.length;
}

function renderStaffChart() {
    var canvas = document.getElementById('staffChart');
    if (!canvas || typeof Chart === 'undefined') {
        console.warn('staffChart canvas or Chart.js not found');
        return;
    }
    
    new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: ['9AM', '11AM', '1PM', '3PM', '5PM', '7PM', '9PM'],
            datasets: [{
                label: 'Bills Created',
                data: [2, 5, 8, 4, 6, 3, 1],
                backgroundColor: '#2196f3',
                borderColor: '#1976d2',
                borderWidth: 1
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
}

function logout() {
    window.location.href = '../backend/logout.php';
}