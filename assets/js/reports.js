/* RETAILFLOW AI — REPORTS MODULE JS (v3 — COMPLETE FIX) */
console.log("reports.js v3 loaded");

// Parse date from bill object (handles both old and new formats)
function parseBillDate(bill) {
    // NEW BILLS: use reliable ISO format if available
    if (bill.dateISO) {
        return new Date(bill.dateISO);
    }
    
    // OLD BILLS: parse en-IN format like "17/5/2026, 1:25:00 pm"
    var d = new Date(bill.date);
    if (!isNaN(d.getTime())) return d;
    
    var datePart = bill.date.split(',')[0];
    var parts = datePart.split('/');
    if (parts.length === 3) {
        var day = parseInt(parts[0], 10);
        var month = parseInt(parts[1], 10) - 1;
        var year = parseInt(parts[2], 10);
        d = new Date(year, month, day);
        if (!isNaN(d.getTime())) return d;
    }
    return new Date();
}

const bills = JSON.parse(localStorage.getItem('bills')) || [];
const today = new Date().toDateString();

const dailySales = bills
    .filter(function(b) { return parseBillDate(b).toDateString() === today; })
    .reduce(function(sum, b) { return sum + b.total; }, 0);

const monthlySales = bills.reduce(function(sum, b) { return sum + b.total; }, 0);

document.getElementById('dailySales').textContent = 'Rs ' + dailySales.toLocaleString('en-IN');
document.getElementById('monthlySales').textContent = 'Rs ' + monthlySales.toLocaleString('en-IN');
document.getElementById('totalRevenue').textContent = 'Rs ' + monthlySales.toLocaleString('en-IN');

const ctx = document.getElementById('dailySalesChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: Array.from({length: 30}, function(_, i) { return i + 1; }),
        datasets: [{
            label: 'Daily Sales (Rs)',
            data: generateDailyData(),
            backgroundColor: '#b71c1c',
            borderColor: '#e53935',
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

function generateDailyData() {
    const data = new Array(30).fill(0);
    bills.forEach(function(bill) {
        const d = parseBillDate(bill);
        const day = d.getDate();
        if (day >= 1 && day <= 30) {
            data[day - 1] += bill.total;
        }
    });
    return data;
}

function logout() {
    window.location.href = '../backend/logout.php';
}