/* RETAILFLOW AI — AI FORECAST MODULE JS (v2 — NO AUTH CHECKS) */
console.log("ai-forecast.js v2 loaded — no redirects enabled");

let products = JSON.parse(localStorage.getItem('products')) || [];
let bills = JSON.parse(localStorage.getItem('bills')) || [];

class AIForecaster {
    constructor() {
        this.historicalData = this.prepareHistoricalData();
    }

    prepareHistoricalData() {
        const history = {};
        products.forEach(function(product) {
            history[product.id] = {
                name: product.name,
                sales: [],
                totalSold: 0,
                avgDaily: 0,
                trend: 'stable'
            };
        });

        bills.forEach(function(bill) {
            bill.items.forEach(function(item) {
                if (history[item.id]) {
                    history[item.id].totalSold += item.quantity;
                    history[item.id].sales.push({
                        date: bill.date,
                        quantity: item.quantity
                    });
                }
            });
        });

        Object.keys(history).forEach(function(id) {
            const product = history[id];
            const days = Math.max(product.sales.length, 1);
            product.avgDaily = (product.totalSold / days).toFixed(2);
            
            if (product.sales.length >= 2) {
                const recent = product.sales.slice(-3).reduce(function(a, b) { return a + b.quantity; }, 0);
                const older = product.sales.slice(0, Math.min(3, product.sales.length)).reduce(function(a, b) { return a + b.quantity; }, 0);
                
                if (recent > older * 1.2) product.trend = 'up';
                else if (recent < older * 0.8) product.trend = 'down';
                else product.trend = 'stable';
            }
        });

        return history;
    }

    predictDemand(productId, days) {
        days = days || 30;
        const product = this.historicalData[productId];
        if (!product) return 0;

        const baseDemand = parseFloat(product.avgDaily) * days;
        let trendMultiplier = 1;
        if (product.trend === 'up') trendMultiplier = 1.3;
        else if (product.trend === 'down') trendMultiplier = 0.7;

        const seasonality = 0.8 + (Math.random() * 0.4);
        return Math.round(baseDemand * trendMultiplier * seasonality);
    }

    calculateStockRequirement(product) {
        const prediction = this.predictDemand(product.id, 30);
        const currentStock = product.stock;
        const required = Math.max(0, prediction - currentStock);
        
        let status = 'good';
        if (currentStock < prediction * 0.3) status = 'critical';
        else if (currentStock < prediction * 0.7) status = 'warning';
        
        return {
            prediction: prediction,
            required: required,
            status: status,
            trend: this.historicalData[product.id] ? this.historicalData[product.id].trend : 'stable'
        };
    }
}

const ai = new AIForecaster();

function renderForecastCards() {
    const container = document.getElementById('forecastGrid');
    
    if (products.length === 0) {
        container.innerHTML = '<p style="color: #888; text-align: center;">No products available for analysis</p>';
        return;
    }

    let html = '';
    
    for (let i = 0; i < products.length; i++) {
        const product = products[i];
        const forecast = ai.calculateStockRequirement(product);
        
        let badgeClass = 'badge-medium';
        let badgeText = 'STABLE';
        if (forecast.trend === 'up') {
            badgeClass = 'badge-high';
            badgeText = 'HIGH DEMAND';
        } else if (forecast.trend === 'down') {
            badgeClass = 'badge-low';
            badgeText = 'LOW DEMAND';
        }
        
        let trendIcon = '&#10145;';
        let trendText = 'Demand stable';
        if (forecast.trend === 'up') {
            trendIcon = '&#128200;';
            trendText = 'Demand increasing by 30%';
        } else if (forecast.trend === 'down') {
            trendIcon = '&#128201;';
            trendText = 'Demand decreasing by 30%';
        }
        
        let stockColor = '#4caf50';
        if (forecast.required > 0) {
            stockColor = '#e53935';
        }
        
        html += '<div class="forecast-card">';
        html += '<div class="forecast-card-header">';
        html += '<span class="forecast-product-name">' + product.name + '</span>';
        html += '<span class="forecast-badge ' + badgeClass + '">' + badgeText + '</span>';
        html += '</div>';
        html += '<div class="forecast-stats">';
        html += '<div class="forecast-stat">';
        html += '<div class="forecast-stat-value">' + forecast.prediction + '</div>';
        html += '<div class="forecast-stat-label">Predicted Demand (30 days)</div>';
        html += '</div>';
        html += '<div class="forecast-stat">';
        html += '<div class="forecast-stat-value" style="color: ' + stockColor + '">' + forecast.required + '</div>';
        html += '<div class="forecast-stat-label">Stock Needed</div>';
        html += '</div>';
        html += '</div>';
        html += '<div class="forecast-trend">';
        
        let trendClass = '';
        if (forecast.trend === 'up') trendClass = 'trend-up';
        else if (forecast.trend === 'down') trendClass = 'trend-down';
        
        html += '<span class="trend-icon ' + trendClass + '">' + trendIcon + '</span>';
        html += '<span class="trend-text">' + trendText + '</span>';
        html += '</div>';
        html += '</div>';
    }
    
    container.innerHTML = html;
}

function renderStockTable() {
    const tbody = document.getElementById('stockRequirementTable');
    
    if (products.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; color: #888;">No data available</td></tr>';
        return;
    }

    let html = '';
    
    for (let i = 0; i < products.length; i++) {
        const product = products[i];
        const forecast = ai.calculateStockRequirement(product);
        
        let statusClass = 'status-good';
        let statusText = 'GOOD';
        if (forecast.status === 'critical') {
            statusClass = 'status-critical';
            statusText = 'CRITICAL';
        } else if (forecast.status === 'warning') {
            statusClass = 'status-warning';
            statusText = 'WARNING';
        }
        
        let requiredColor = '#4caf50';
        let requiredText = '0';
        if (forecast.required > 0) {
            requiredColor = '#e53935';
            requiredText = '+' + forecast.required;
        }
        
        html += '<tr>';
        html += '<td><strong>' + product.name + '</strong></td>';
        html += '<td>' + product.stock + '</td>';
        html += '<td>' + forecast.prediction + ' units</td>';
        html += '<td style="color: ' + requiredColor + '; font-weight: bold;">' + requiredText + '</td>';
        html += '<td><span class="stock-status ' + statusClass + '">' + statusText + '</span></td>';
        html += '<td>';
        
        if (forecast.required > 0) {
            html += '<button class="restock-btn" onclick="restockProduct(' + product.id + ', ' + forecast.required + ')">RESTOCK NOW</button>';
        } else {
            html += '<span style="color: #4caf50;">OK</span>';
        }
        
        html += '</td>';
        html += '</tr>';
    }
    
    tbody.innerHTML = html;
}

function restockProduct(productId, amount) {
    const product = products.find(function(p) { return p.id === productId; });
    if (product) {
        product.stock += parseInt(amount);
        localStorage.setItem('products', JSON.stringify(products));
        alert('Restocked ' + product.name + ' with ' + amount + ' units!\n\nNew Stock: ' + product.stock);
        renderForecastCards();
        renderStockTable();
        updateStats();
    }
}

function runAIForecast() {
    const btn = document.querySelector('.run-ai-btn');
    btn.innerHTML = 'ANALYZING...';
    btn.disabled = true;

    setTimeout(function() {
        renderForecastCards();
        renderStockTable();
        renderDemandChart();
        
        btn.innerHTML = 'ANALYSIS COMPLETE';
        btn.style.backgroundColor = '#4caf50';
        
        setTimeout(function() {
            btn.innerHTML = 'RUN AI ANALYSIS';
            btn.style.backgroundColor = '#9c27b0';
            btn.disabled = false;
        }, 2000);
    }, 1500);
}

function renderDemandChart() {
    const ctx = document.getElementById('demandChart').getContext('2d');
    
    const labels = [];
    for (let i = 1; i <= 30; i++) {
        labels.push('Day ' + i);
    }
    
    const colors = ['#e53935', '#2196f3', '#4caf50', '#ff9800', '#9c27b0'];
    const datasets = [];
    
    for (let i = 0; i < products.length; i++) {
        const product = products[i];
        const forecast = ai.calculateStockRequirement(product);
        const color = colors[i % colors.length];
        
        const data = [];
        let current = product.stock;
        const dailyDemand = Math.round(forecast.prediction / 30);
        
        for (let j = 0; j < 30; j++) {
            current -= dailyDemand;
            if (current < 0) current = 0;
            data.push(current);
        }
        
        datasets.push({
            label: product.name,
            data: data,
            borderColor: color,
            backgroundColor: color + '20',
            tension: 0.4,
            fill: false
        });
    }

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: datasets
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
                    ticks: { color: '#888888' },
                    title: {
                        display: true,
                        text: 'Projected Stock Level',
                        color: '#888888'
                    }
                }
            }
        }
    });
}

function updateStats() {
    document.getElementById('productsAnalyzed').textContent = products.length;
    
    let alerts = 0;
    for (let i = 0; i < products.length; i++) {
        const forecast = ai.calculateStockRequirement(products[i]);
        if (forecast.status === 'critical' || forecast.status === 'warning') {
            alerts++;
        }
    }
    
    document.getElementById('aiStockAlerts').textContent = alerts;
}

function logout() {
    window.location.href = '../backend/logout.php';
}

function init() {
    renderForecastCards();
    renderStockTable();
    renderDemandChart();
    updateStats();
}

init();