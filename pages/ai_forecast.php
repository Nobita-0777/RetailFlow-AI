<?php
include '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

// Pre-load stats
$total_products = $conn->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
$total_bills = $conn->query("SELECT COUNT(*) as c FROM bills")->fetch_assoc()['c'];
$total_revenue = $conn->query("SELECT COALESCE(SUM(grand_total),0) as t FROM bills")->fetch_assoc()['t'];
$days_of_data = $conn->query("SELECT DATEDIFF(MAX(bill_date), MIN(bill_date)) as days FROM bills")->fetch_assoc()['days'] ?? 0;
$has_data = $total_bills > 0 && $total_products > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>AI Forecast - RetailFlow AI</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap');

*{margin:0;padding:0;box-sizing:border-box;font-family:'Inter',sans-serif;}

:root{
  --primary:#ff3333;
  --primary-dim: rgba(255,51,51,.12);
  --secondary:#2b8fff;
  --success:#22c55e;
  --warning:#f59e0b;
  --danger:#ef4444;
  --bg:#0a0a0a;
  --card:#111214;
  --card-alt:#151618;
  --border:#1e2023;
  --text:#f5f5f5;
  --text-muted:#9a9a9a;
  --text-dim:#606060;
}

body{background:var(--bg);color:var(--text);min-height:100vh;}

/* ===== SIDEBAR (unchanged structurally) ===== */
.sidebar{width:270px;height:100vh;background:#0c0c0c;border-right:1px solid var(--border);position:fixed;left:0;top:0;padding:28px 18px;overflow-y:auto;z-index:100;}
.brand{display:flex;align-items:center;gap:12px;margin-bottom:32px;padding-bottom:22px;border-bottom:1px solid var(--border);}
.brand-logo{width:42px;height:42px;background:linear-gradient(135deg,#e60000,#a30000);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;color:#fff;font-size:15px;box-shadow:0 0 16px rgba(230,0,0,.35);}
.brand-text h3{font-size:17px;font-weight:700;}
.brand-text span{font-size:10px;color:#e63333;letter-spacing:2px;text-transform:uppercase;font-weight:600;}
.nav-item{display:flex;align-items:center;gap:13px;padding:12px 16px;margin-bottom:4px;border-radius:10px;color:#888;text-decoration:none;font-size:14px;font-weight:500;transition:.2s;}
.nav-item:hover{background:rgba(255,51,51,.06);color:#e83c3c;}
.nav-item.active{background:rgba(255,51,51,.1);color:#ff4444;border:1px solid rgba(255,51,51,.18);}
.nav-item i{font-size:16px;width:22px;text-align:center;}
.logout-btn{margin-top:24px;padding-top:16px;border-top:1px solid var(--border);}
.logout-btn .nav-item{color:#e63333;}

/* ===== MAIN ===== */
.main-content{margin-left:270px;padding:32px 36px 60px;min-height:100vh;}

.topbar{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:28px;padding-bottom:20px;border-bottom:1px solid var(--border);}
.topbar h1{font-size:26px;font-weight:800;display:flex;align-items:center;gap:12px;letter-spacing:-.3px;}
.topbar h1 i{color:var(--primary);font-size:22px;}
.topbar .meta{font-size:12.5px;color:var(--text-dim);margin-top:6px;}
.topbar-actions{display:flex;gap:10px;align-items:center;}
.user-badge{background:rgba(255,51,51,.07);color:#f05050;padding:9px 18px;border-radius:20px;font-size:12.5px;font-weight:600;border:1px solid rgba(255,51,51,.18);display:flex;align-items:center;gap:7px;}
.icon-btn{background:var(--card);border:1px solid var(--border);color:var(--text-muted);padding:9px 14px;border-radius:10px;font-size:12.5px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:7px;transition:.2s;}
.icon-btn:hover{border-color:rgba(255,51,51,.3);color:#fff;}
.icon-btn:disabled{opacity:.35;cursor:not-allowed;}

/* ===== HERO (calmer, report-style) ===== */
.hero-section{background:linear-gradient(160deg,#131315 0%,#0f0f10 100%);border:1px solid var(--border);border-radius:18px;padding:52px 44px;text-align:center;position:relative;overflow:hidden;margin-bottom:28px;}
.hero-section::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent,var(--primary),transparent);}
.hero-badge{display:inline-flex;align-items:center;gap:8px;padding:7px 18px;background:var(--primary-dim);border:1px solid rgba(255,51,51,.2);border-radius:30px;font-size:11.5px;font-weight:700;color:#ff5555;text-transform:uppercase;letter-spacing:1.3px;margin-bottom:22px;}
.hero-badge .dot{width:7px;height:7px;background:var(--primary);border-radius:50%;}
.hero-icon{width:76px;height:76px;background:var(--primary-dim);border:1px solid rgba(255,51,51,.2);border-radius:22px;display:inline-flex;align-items:center;justify-content:center;font-size:32px;color:#ff4444;margin-bottom:22px;}
.hero-title{font-size:32px;font-weight:800;margin-bottom:12px;letter-spacing:-.5px;}
.hero-subtitle{font-size:14.5px;color:var(--text-muted);margin-bottom:32px;max-width:560px;margin-left:auto;margin-right:auto;line-height:1.7;}
.hero-stats{display:flex;justify-content:center;gap:56px;margin-bottom:34px;}
.hero-stat-value{font-size:28px;font-weight:800;color:#fff;margin-bottom:4px;}
.hero-stat-label{font-size:10.5px;color:var(--text-dim);text-transform:uppercase;letter-spacing:1.8px;font-weight:600;}
.hero-divider{width:1px;height:42px;background:linear-gradient(180deg,transparent,#2a2a2a,transparent);}

.run-btn{background:linear-gradient(135deg,#ff2b2b,#c40000);color:#fff;border:none;border-radius:12px;padding:16px 40px;font-size:14.5px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:10px;box-shadow:0 8px 24px rgba(255,40,40,.25);transition:.25s;text-transform:uppercase;letter-spacing:1px;}
.run-btn:hover{box-shadow:0 10px 30px rgba(255,40,40,.35);transform:translateY(-2px);}
.run-btn:active{transform:translateY(0);}
.run-btn.loading{background:#222;cursor:not-allowed;box-shadow:none;}
.run-btn.loading i{animation:spin 1s linear infinite;}

.readiness-badge{display:inline-flex;align-items:center;gap:8px;padding:10px 20px;border-radius:24px;font-size:12.5px;font-weight:600;margin-top:20px;}
.readiness-ready{background:rgba(34,197,94,.07);color:#22c55e;border:1px solid rgba(34,197,94,.18);}
.readiness-pending{background:rgba(245,158,11,.07);color:#f59e0b;border:1px solid rgba(245,158,11,.18);}

.features-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px;}
@media (max-width:1300px){.features-grid{grid-template-columns:repeat(2,1fr);}}
.feature-card{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:22px 20px;display:flex;gap:14px;align-items:flex-start;}
.feature-icon{width:42px;height:42px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:17px;flex-shrink:0;}
.feature-icon.red{background:var(--primary-dim);color:#ff4444;}
.feature-icon.blue{background:rgba(43,143,255,.1);color:#2b8fff;}
.feature-icon.green{background:rgba(34,197,94,.1);color:#22c55e;}
.feature-icon.orange{background:rgba(245,158,11,.1);color:#f59e0b;}
.feature-title{font-size:14px;font-weight:700;margin-bottom:5px;}
.feature-desc{font-size:12px;color:var(--text-dim);line-height:1.55;}

/* ===== LOADING ===== */
.analysis-loading{display:none;text-align:center;padding:70px 40px;}
.ai-brain{width:100px;height:100px;margin:0 auto 32px;position:relative;}
.ai-brain i{font-size:48px;color:var(--primary);position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);}
.ai-ring{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);border:2px solid rgba(255,51,51,.18);border-radius:50%;animation:aiRing 2s ease-out infinite;}
.ai-ring:nth-child(1){width:70px;height:70px;}
.ai-ring:nth-child(2){width:88px;height:88px;animation-delay:.3s;}
.ai-ring:nth-child(3){width:106px;height:106px;animation-delay:.6s;}
@keyframes aiRing{0%{transform:translate(-50%,-50%) scale(.8);opacity:1;}100%{transform:translate(-50%,-50%) scale(1.5);opacity:0;}}
.analysis-loading h2{font-size:22px;font-weight:800;margin-bottom:10px;}
.analysis-loading p{color:var(--text-muted);font-size:14px;margin-bottom:26px;}
.loading-steps{max-width:380px;margin:0 auto;text-align:left;}
.loading-step{display:flex;align-items:center;gap:13px;padding:12px 18px;margin-bottom:8px;background:var(--card);border:1px solid var(--border);border-radius:10px;font-size:13px;color:var(--text-muted);transition:.3s;}
.loading-step.active{border-color:rgba(255,51,51,.28);color:#fff;background:rgba(255,51,51,.04);}
.loading-step.done{color:#22c55e;border-color:rgba(34,197,94,.18);}
.loading-step i{font-size:14px;width:20px;text-align:center;}

/* ===== RESULTS ===== */
.analysis-results{display:none;}
.report-header{display:flex;justify-content:space-between;align-items:center;background:var(--card);border:1px solid var(--border);border-radius:14px;padding:18px 24px;margin-bottom:22px;}
.report-header .rh-left{display:flex;align-items:center;gap:14px;}
.report-header .rh-left i{color:var(--success);font-size:20px;}
.report-header h3{font-size:15px;font-weight:700;}
.report-header p{font-size:12px;color:var(--text-dim);margin-top:2px;}

/* KPI grid */
.kpi-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:14px;margin-bottom:22px;}
@media (max-width:1500px){.kpi-grid{grid-template-columns:repeat(3,1fr);}}
@media (max-width:768px){.kpi-grid{grid-template-columns:repeat(2,1fr);}}
.kpi-card{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:20px;position:relative;overflow:hidden;}
.kpi-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2.5px;}
.kpi-card.c1::before{background:linear-gradient(90deg,#ff3333,#c40000);}
.kpi-card.c2::before{background:linear-gradient(90deg,#2b8fff,#0058d6);}
.kpi-card.c3::before{background:linear-gradient(90deg,#22c55e,#0f9d47);}
.kpi-card.c4::before{background:linear-gradient(90deg,#8b5cf6,#5b21b6);}
.kpi-card.c5::before{background:linear-gradient(90deg,#f59e0b,#c2760a);}
.kpi-card.c6::before{background:linear-gradient(90deg,#ef4444,#a30000);}
.kpi-label{font-size:10.5px;color:var(--text-dim);text-transform:uppercase;letter-spacing:1.3px;font-weight:700;margin-bottom:10px;}
.kpi-value{font-size:24px;font-weight:800;color:#fff;}
.kpi-sub{font-size:11.5px;color:var(--text-dim);margin-top:6px;}

/* Insights panel */
.insights-panel{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:22px 26px;margin-bottom:22px;}
.insights-title{font-size:13px;font-weight:700;color:#ff5555;text-transform:uppercase;letter-spacing:1.3px;margin-bottom:16px;display:flex;align-items:center;gap:9px;}
.insight-item{display:flex;gap:12px;padding:11px 0;border-bottom:1px solid var(--border);font-size:13.5px;color:#dcdcdc;line-height:1.6;}
.insight-item:last-child{border-bottom:none;}
.insight-item i{color:var(--text-dim);font-size:13px;margin-top:3px;flex-shrink:0;width:16px;}
.insight-item b{color:#fff;}
.insight-item.crit i{color:#ff4444;}
.insight-item.warn i{color:#f59e0b;}
.insight-item.good i{color:#22c55e;}

/* Tabs */
.tabs{display:flex;gap:6px;margin-bottom:20px;border-bottom:1px solid var(--border);}
.tab-btn{background:none;border:none;color:var(--text-dim);font-size:13.5px;font-weight:600;padding:12px 18px;cursor:pointer;border-bottom:2px solid transparent;transition:.2s;}
.tab-btn:hover{color:#ddd;}
.tab-btn.active{color:#ff4444;border-bottom-color:#ff4444;}
.tab-panel{display:none;}
.tab-panel.active{display:block;}

.content-grid{display:grid;grid-template-columns:1.1fr 1fr;gap:20px;margin-bottom:22px;}
@media (max-width:1200px){.content-grid{grid-template-columns:1fr;}}
.panel{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:24px;}
.panel-title{color:#ff5555;font-size:12.5px;font-weight:700;margin-bottom:18px;text-transform:uppercase;letter-spacing:1.3px;display:flex;align-items:center;gap:9px;justify-content:space-between;}
.panel-title span.left{display:flex;align-items:center;gap:9px;}

/* Demand cards */
.demand-list{display:flex;flex-direction:column;gap:10px;max-height:460px;overflow-y:auto;padding-right:4px;}
.demand-card{background:var(--card-alt);border:1px solid #202225;border-radius:12px;padding:16px 18px;display:flex;align-items:center;gap:14px;transition:.2s;}
.demand-card:hover{border-color:rgba(255,51,51,.2);}
.demand-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0;}
.demand-icon.critical{background:rgba(255,51,51,.1);color:#ff4444;}
.demand-icon.decreasing{background:rgba(34,197,94,.1);color:#22c55e;}
.demand-icon.stable{background:rgba(245,158,11,.1);color:#f59e0b;}
.demand-info{flex:1;min-width:0;}
.demand-info h4{font-size:14px;margin-bottom:3px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.demand-info p{color:#666;font-size:11.5px;}
.demand-stats{display:flex;gap:20px;text-align:center;flex-shrink:0;}
.demand-stat .val{font-size:17px;font-weight:700;color:#fff;}
.demand-stat .lbl{font-size:9.5px;color:#555;text-transform:uppercase;letter-spacing:.4px;}
.status-pill{padding:5px 12px;border-radius:18px;font-size:9.5px;font-weight:700;text-transform:uppercase;flex-shrink:0;}
.pill-critical{background:rgba(255,51,51,.1);color:#ff4444;border:1px solid rgba(255,51,51,.2);}
.pill-decreasing{background:rgba(34,197,94,.1);color:#22c55e;border:1px solid rgba(34,197,94,.2);}
.pill-stable{background:rgba(245,158,11,.1);color:#f59e0b;border:1px solid rgba(245,158,11,.2);}

.chart-container{position:relative;height:400px;}
.chart-toggles{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;}
.chart-toggle{font-size:11px;padding:5px 11px;border-radius:16px;border:1px solid var(--border);background:var(--card-alt);color:var(--text-muted);cursor:pointer;transition:.2s;user-select:none;}
.chart-toggle.active{color:#fff;border-color:currentColor;}

/* Table toolbar */
.table-toolbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;gap:12px;flex-wrap:wrap;}
.search-box{position:relative;flex:1;min-width:200px;max-width:320px;}
.search-box i{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--text-dim);font-size:12px;}
.search-box input{width:100%;background:var(--card-alt);border:1px solid var(--border);border-radius:10px;padding:10px 14px 10px 34px;font-size:13px;color:#fff;outline:none;}
.search-box input:focus{border-color:rgba(255,51,51,.3);}
.filter-chips{display:flex;gap:8px;}
.filter-chip{font-size:11.5px;padding:8px 14px;border-radius:18px;border:1px solid var(--border);background:var(--card-alt);color:var(--text-muted);cursor:pointer;transition:.2s;font-weight:600;}
.filter-chip.active{color:#fff;border-color:rgba(255,51,51,.35);background:var(--primary-dim);}

.forecast-table{width:100%;border-collapse:collapse;}
.forecast-table th{background:#161719;color:#ddd;padding:13px 16px;text-align:left;font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:1.1px;border-bottom:1px solid var(--border);cursor:pointer;user-select:none;white-space:nowrap;}
.forecast-table th i{margin-left:5px;font-size:9px;color:var(--text-dim);}
.forecast-table td{padding:14px 16px;border-bottom:1px solid var(--border);font-size:13px;}
.forecast-table tr:hover td{background:rgba(255,255,255,.015);}
.table-status{padding:5px 12px;border-radius:18px;font-size:9.5px;font-weight:700;text-transform:uppercase;display:inline-block;}
.status-good{background:rgba(34,197,94,.1);color:#22c55e;border:1px solid rgba(34,197,94,.2);}
.status-warning{background:rgba(245,158,11,.1);color:#f59e0b;border:1px solid rgba(245,158,11,.2);}
.status-critical{background:rgba(239,68,68,.1);color:#ff4444;border:1px solid rgba(239,68,68,.2);}
.btn-action{padding:7px 16px;border-radius:8px;font-size:10.5px;font-weight:700;text-transform:uppercase;border:none;cursor:pointer;transition:.2s;}
.btn-restock{background:linear-gradient(135deg,#2b8fff,#0058d6);color:#fff;}
.btn-restock:hover{box-shadow:0 0 16px rgba(43,143,255,.35);}
.btn-ok{background:transparent;color:#22c55e;border:1px solid rgba(34,197,94,.3);}

.empty-state{text-align:center;padding:40px;color:var(--text-dim);font-size:13px;}

footer.disclaimer{margin-top:6px;font-size:11.5px;color:var(--text-dim);text-align:center;padding:14px;}

@keyframes spin{from{transform:rotate(0deg);}to{transform:rotate(360deg);}}
@keyframes fadeInUp{from{opacity:0;transform:translateY(14px);}to{opacity:1;transform:translateY(0);}}
.fade{animation:fadeInUp .4s ease-out both;}

::-webkit-scrollbar{width:7px;height:7px;}
::-webkit-scrollbar-track{background:var(--bg);}
::-webkit-scrollbar-thumb{background:#2a2a2a;border-radius:4px;}
::-webkit-scrollbar-thumb:hover{background:var(--primary);}

@media print{
  .sidebar,.run-btn,.icon-btn,.tabs,.hero-section,.features-grid,.table-toolbar,.chart-toggles,.btn-action{display:none !important;}
  .main-content{margin-left:0;}
  .tab-panel{display:block !important;}
  body{background:#fff;color:#000;}
}
</style>
</head>
<body>

<?php include '../includes/admin_sidebar.php'; ?>

<div class="main-content">
    <div class="topbar">
        <div>
            <h1><i class="fas fa-brain"></i> AI Forecasting</h1>
            <p class="meta" id="lastRunMeta">No analysis run yet this session</p>
        </div>
        <div class="topbar-actions">
            <button class="icon-btn" id="exportBtn" disabled onclick="exportCSV()"><i class="fas fa-file-csv"></i> Export CSV</button>
            <button class="icon-btn" id="printBtn" disabled onclick="window.print()"><i class="fas fa-print"></i> Print Report</button>
            <div class="user-badge"><i class="fas fa-user-shield"></i> Admin</div>
        </div>
    </div>

    <!-- ===== INITIAL STATE ===== -->
    <div class="initial-state" id="initialState">
        <div class="hero-section">
            <div class="hero-badge"><span class="dot"></span> Powered by Machine Learning</div>
            <div class="hero-icon"><i class="fas fa-robot"></i></div>
            <h2 class="hero-title">AI-Powered Demand Forecasting</h2>
            <p class="hero-subtitle">Analyze historical sales velocity to forecast demand, flag at-risk stock, and generate a prioritized restocking plan — before a stockout costs you a sale.</p>

            <div class="hero-stats">
                <div class="hero-stat"><div class="hero-stat-value"><?php echo number_format($total_products); ?></div><div class="hero-stat-label">Products</div></div>
                <div class="hero-divider"></div>
                <div class="hero-stat"><div class="hero-stat-value"><?php echo number_format($total_bills); ?></div><div class="hero-stat-label">Transactions</div></div>
                <div class="hero-divider"></div>
                <div class="hero-stat"><div class="hero-stat-value"><?php echo $days_of_data; ?>+</div><div class="hero-stat-label">Days of Data</div></div>
            </div>

            <button class="run-btn" id="runBtn" onclick="startAnalysis()"><i class="fas fa-play"></i> Run AI Analysis</button>

            <div class="readiness-badge <?php echo $has_data ? 'readiness-ready' : 'readiness-pending'; ?>">
                <i class="fas <?php echo $has_data ? 'fa-check-circle' : 'fa-clock'; ?>"></i>
                <?php echo $has_data ? 'Data Ready for Analysis' : 'Insufficient Data - Add More Transactions'; ?>
            </div>
        </div>

        <div class="features-grid">
            <div class="feature-card"><div class="feature-icon red"><i class="fas fa-chart-line"></i></div><div><div class="feature-title">Demand Prediction</div><div class="feature-desc">Forecasts 7 & 30-day demand from historical velocity and trend.</div></div></div>
            <div class="feature-card"><div class="feature-icon blue"><i class="fas fa-boxes"></i></div><div><div class="feature-title">Stock Optimization</div><div class="feature-desc">Exact restock quantities to avoid stockouts and overstock.</div></div></div>
            <div class="feature-card"><div class="feature-icon green"><i class="fas fa-bell"></i></div><div><div class="feature-title">Priority Alerts</div><div class="feature-desc">Ranked list of what needs action first, and by when.</div></div></div>
            <div class="feature-card"><div class="feature-icon orange"><i class="fas fa-file-export"></i></div><div><div class="feature-title">Exportable Reports</div><div class="feature-desc">One-click CSV export and print-ready report view.</div></div></div>
        </div>
    </div>

    <!-- ===== LOADING ===== -->
    <div class="analysis-loading" id="analysisLoading">
        <div class="ai-brain"><div class="ai-ring"></div><div class="ai-ring"></div><div class="ai-ring"></div><i class="fas fa-brain"></i></div>
        <h2>AI Analysis in Progress</h2>
        <p>Processing your transaction history...</p>
        <div class="loading-steps">
            <div class="loading-step" id="step1"><i class="fas fa-database"></i><span>Loading historical transaction data...</span></div>
            <div class="loading-step" id="step2"><i class="fas fa-cogs"></i><span>Running demand forecasting algorithms...</span></div>
            <div class="loading-step" id="step3"><i class="fas fa-chart-bar"></i><span>Generating predictive insights...</span></div>
            <div class="loading-step" id="step4"><i class="fas fa-check-circle"></i><span>Preparing report...</span></div>
        </div>
    </div>

    <!-- ===== RESULTS ===== -->
    <div class="analysis-results" id="analysisResults">

        <div class="report-header">
            <div class="rh-left">
                <i class="fas fa-circle-check"></i>
                <div>
                    <h3>Analysis Complete</h3>
                    <p id="reportSubMeta">Model accuracy and full report ready below</p>
                </div>
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card c1"><div class="kpi-label">Avg Daily Sales</div><div class="kpi-value" id="avgDailyVal">Rs 0.00</div><div class="kpi-sub">Last 30 days</div></div>
            <div class="kpi-card c2"><div class="kpi-label">Next 7 Days</div><div class="kpi-value" id="weekVal">Rs 0.00</div><div class="kpi-sub">Forecasted revenue</div></div>
            <div class="kpi-card c3"><div class="kpi-label">Next 30 Days</div><div class="kpi-value" id="monthVal">Rs 0.00</div><div class="kpi-sub">Forecasted revenue</div></div>
            <div class="kpi-card c4"><div class="kpi-label">AI Accuracy</div><div class="kpi-value" id="accuracyVal">--</div><div class="kpi-sub">Model confidence</div></div>
            <div class="kpi-card c5"><div class="kpi-label">Products Analyzed</div><div class="kpi-value" id="productsVal">--</div><div class="kpi-sub">In this run</div></div>
            <div class="kpi-card c6"><div class="kpi-label">Stock Alerts</div><div class="kpi-value" id="alertsVal">--</div><div class="kpi-sub">Need restock soon</div></div>
        </div>

        <div class="insights-panel">
            <div class="insights-title"><i class="fas fa-lightbulb"></i> AI Insights & Recommendations</div>
            <div id="insightsList"></div>
        </div>

        <div class="tabs">
            <button class="tab-btn active" data-tab="overview">Overview</button>
            <button class="tab-btn" data-tab="priority">Restock Priority</button>
            <button class="tab-btn" data-tab="trend">Forecast Trend</button>
            <button class="tab-btn" data-tab="full">Full Report</button>
        </div>

        <!-- OVERVIEW -->
        <div class="tab-panel active" id="tab-overview">
            <div class="content-grid">
                <div>
                    <div class="panel-title"><span class="left"><i class="fas fa-chart-line"></i> Future Demand Prediction</span></div>
                    <div class="demand-list" id="demandList"></div>
                </div>
                <div class="panel">
                    <div class="panel-title"><span class="left"><i class="fas fa-chart-area"></i> Demand Forecast Trend</span></div>
                    <div class="chart-toggles" id="chartToggles"></div>
                    <div class="chart-container"><canvas id="forecastChart"></canvas></div>
                </div>
            </div>
        </div>

        <!-- PRIORITY QUEUE -->
        <div class="tab-panel" id="tab-priority">
            <div class="panel">
                <div class="panel-title"><span class="left"><i class="fas fa-triangle-exclamation"></i> Restock Priority Queue</span><span id="priorityCount" style="color:var(--text-dim);font-size:11px;text-transform:none;letter-spacing:0;"></span></div>
                <div style="overflow-x:auto;">
                    <table class="forecast-table" id="priorityTable">
                        <thead><tr><th>Priority</th><th>Product</th><th>Current Stock</th><th>Predicted Demand</th><th>Stock Needed</th><th>Status</th><th>Action</th></tr></thead>
                        <tbody id="priorityBody"></tbody>
                    </table>
                </div>
                <div class="empty-state" id="priorityEmpty" style="display:none;">All products are adequately stocked. No urgent action required.</div>
            </div>
        </div>

        <!-- TREND (full chart) -->
        <div class="tab-panel" id="tab-trend">
            <div class="panel">
                <div class="panel-title"><span class="left"><i class="fas fa-chart-area"></i> Demand Forecast Trend (Next 30 Days)</span></div>
                <div class="chart-toggles" id="chartTogglesFull"></div>
                <div class="chart-container" style="height:480px;"><canvas id="forecastChartFull"></canvas></div>
            </div>
        </div>

        <!-- FULL REPORT TABLE -->
        <div class="tab-panel" id="tab-full">
            <div class="panel">
                <div class="table-toolbar">
                    <div class="search-box"><i class="fas fa-search"></i><input type="text" id="tableSearch" placeholder="Search products..."></div>
                    <div class="filter-chips">
                        <button class="filter-chip active" data-status="all">All</button>
                        <button class="filter-chip" data-status="critical">Critical</button>
                        <button class="filter-chip" data-status="warning">Warning</button>
                        <button class="filter-chip" data-status="normal">Good</button>
                    </div>
                </div>
                <div style="overflow-x:auto;">
                    <table class="forecast-table" id="fullTable">
                        <thead>
                            <tr>
                                <th data-key="product_name">Product <i class="fas fa-sort"></i></th>
                                <th data-key="current_stock">Current Stock <i class="fas fa-sort"></i></th>
                                <th data-key="predicted_demand_30d">Predicted Demand <i class="fas fa-sort"></i></th>
                                <th data-key="required_stock">Required Stock <i class="fas fa-sort"></i></th>
                                <th data-key="status">Status <i class="fas fa-sort"></i></th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody"></tbody>
                    </table>
                </div>
                <div class="empty-state" id="tableEmpty" style="display:none;">No products match your search or filter.</div>
            </div>
        </div>

        <footer class="disclaimer">Forecasts are statistical estimates based on historical sales velocity and may vary with seasonality, promotions, or supply changes.</footer>
    </div>
</div>

<script>
let forecastChart = null, forecastChartFull = null;
let rawPredictions = [], rawTrending = [];
let activeStatusFilter = 'all';
let sortState = { key: null, dir: 1 };
let hiddenProducts = new Set();

function startAnalysis(){
    document.getElementById('initialState').style.display = 'none';
    document.getElementById('analysisLoading').style.display = 'block';

    const steps = ['step1','step2','step3','step4'];
    let cur = 0;
    (function activate(){
        if(cur > 0){
            const prev = document.getElementById(steps[cur-1]);
            prev.classList.remove('active'); prev.classList.add('done');
        }
        if(cur < steps.length){
            document.getElementById(steps[cur]).classList.add('active');
            cur++; setTimeout(activate, 650);
        } else {
            setTimeout(fetchForecastData, 400);
        }
    })();
}

function fetchForecastData(){
    fetch('../backend/ai_forecast.php')
        .then(res => { if(!res.ok) throw new Error('API returned ' + res.status); return res.json(); })
        .then(data => {
            if(data.error) throw new Error(data.error);
            document.getElementById('analysisLoading').style.display = 'none';
            document.getElementById('analysisResults').style.display = 'block';
            document.getElementById('exportBtn').disabled = false;
            document.getElementById('printBtn').disabled = false;
            const now = new Date();
            document.getElementById('lastRunMeta').textContent = 'Last analyzed: ' + now.toLocaleString('en-IN');
            renderAll(data);
        })
        .catch(err => {
            document.getElementById('analysisLoading').innerHTML =
                '<div style="color:#ff4444;padding:20px;"><i class="fas fa-exclamation-triangle"></i> Error: ' + err.message + '</div>';
            console.error(err);
        });
}

function renderAll(data){
    rawPredictions = data.predictions || [];
    rawTrending = data.trending || [];

    setText('avgDailyVal', 'Rs ' + fmt(data.avg_daily_sales, 2));
    setText('weekVal', 'Rs ' + fmt(data.predicted_week, 2));
    setText('monthVal', 'Rs ' + fmt(data.predicted_month, 2));
    setText('accuracyVal', fmt(data.ai_accuracy, 0) + '%');
    setText('productsVal', fmt(data.products_analyzed, 0));
    setText('alertsVal', fmt(data.needs_attention, 0));

    document.getElementById('reportSubMeta').textContent =
        data.products_analyzed + ' products analyzed \u2022 ' + data.needs_attention + ' require attention \u2022 ' + fmt(data.ai_accuracy,0) + '% model confidence';

    renderInsights(data);
    renderDemandCards(rawTrending);
    buildChartToggles(rawTrending);
    renderChart('forecastChart', rawTrending);
    renderChart('forecastChartFull', rawTrending, true);
    renderPriorityQueue(rawPredictions);
    renderFullTable();
}

function setText(id, val){ document.getElementById(id).textContent = val; }
function fmt(n, decimals){
    n = Number(n) || 0;
    return n.toLocaleString('en-IN', {minimumFractionDigits:decimals, maximumFractionDigits:decimals});
}

/* ---------- INSIGHTS ---------- */
function renderInsights(data){
    const container = document.getElementById('insightsList');
    container.innerHTML = '';
    const items = [];

    const totalRestockUnits = rawPredictions.reduce((s,p) => s + Math.max(0, p.required_stock || 0), 0);
    const criticalCount = rawPredictions.filter(p => p.status === 'critical').length;
    const warningCount = rawPredictions.filter(p => p.status === 'warning').length;

    let mostUrgent = null, minDays = Infinity;
    rawTrending.forEach(p => {
        const days = p.avg_daily > 0 ? Math.floor(p.current_stock / p.avg_daily) : 999;
        if(days < minDays){ minDays = days; mostUrgent = p; }
    });

    if(mostUrgent && minDays < 999){
        items.push({type:'crit', icon:'fa-triangle-exclamation',
            html: `<b>${escapeHtml(mostUrgent.product_name)}</b> is the most urgent item — projected to run out in <b>${minDays} day${minDays===1?'':'s'}</b> at current sales velocity. Restock immediately.`});
    }
    if(criticalCount > 0){
        items.push({type:'crit', icon:'fa-fire',
            html: `<b>${criticalCount}</b> product${criticalCount===1?'':'s'} ${criticalCount===1?'is':'are'} in a <b>critical</b> stock position and need action this week.`});
    }
    if(warningCount > 0){
        items.push({type:'warn', icon:'fa-clock',
            html: `<b>${warningCount}</b> product${warningCount===1?'':'s'} ${warningCount===1?'is':'are'} trending toward low stock and should be scheduled for reorder.`});
    }
    if(totalRestockUnits > 0){
        items.push({type:'warn', icon:'fa-boxes-stacked',
            html: `A total of <b>${totalRestockUnits}</b> additional units are recommended across all flagged products to meet next 30-day demand.`});
    }
    items.push({type:'good', icon:'fa-shield-halved',
        html: `Model was trained on <b>${data.products_analyzed}</b> products with <b>${fmt(data.ai_accuracy,0)}%</b> estimated prediction accuracy based on available transaction history.`});
    if(criticalCount === 0 && warningCount === 0){
        items.push({type:'good', icon:'fa-circle-check', html: `No products are currently at risk of stocking out — inventory levels look healthy.`});
    }

    items.forEach(it => {
        container.innerHTML += `<div class="insight-item ${it.type}"><i class="fas ${it.icon}"></i><div>${it.html}</div></div>`;
    });
}

/* ---------- DEMAND CARDS (overview) ---------- */
function renderDemandCards(trending){
    const container = document.getElementById('demandList');
    container.innerHTML = '';
    if(!trending.length){ container.innerHTML = '<div class="empty-state">No trending product data available.</div>'; return; }

    trending.forEach((p, index) => {
        const stockDays = p.avg_daily > 0 ? Math.floor(p.current_stock / p.avg_daily) : 999;
        let iconClass, pillClass, pillText, statusText;
        if(stockDays < 7){ iconClass='critical'; pillClass='pill-critical'; pillText='CRITICAL'; statusText=`Stock runs out in ${stockDays} days`; }
        else if(stockDays < 14){ iconClass='decreasing'; pillClass='pill-decreasing'; pillText='HIGH DEMAND'; statusText=`High velocity — ${stockDays} days remaining`; }
        else { iconClass='stable'; pillClass='pill-stable'; pillText='STABLE'; statusText=`Demand stable — ${stockDays} days stock`; }
        const icon = iconClass==='critical' ? 'fa-exclamation-triangle' : iconClass==='decreasing' ? 'fa-arrow-trend-up' : 'fa-check';

        container.innerHTML += `
        <div class="demand-card fade" style="animation-delay:${index*0.05}s">
            <div class="demand-icon ${iconClass}"><i class="fas ${icon}"></i></div>
            <div class="demand-info"><h4>${escapeHtml(p.product_name)}</h4><p>${statusText}</p></div>
            <div class="demand-stats">
                <div class="demand-stat"><div class="val">${p.predicted_demand_30d}</div><div class="lbl">Predicted<br>Demand</div></div>
                <div class="demand-stat"><div class="val" style="color:${p.required_stock>0?'#ff4444':'#22c55e'}">${p.required_stock>0?'+'+p.required_stock:'OK'}</div><div class="lbl">Stock<br>Needed</div></div>
            </div>
            <div class="status-pill ${pillClass}">${pillText}</div>
        </div>`;
    });
}

/* ---------- CHART TOGGLES ---------- */
const CHART_COLORS = ['#ff4444','#2b8fff','#22c55e','#f59e0b','#a855f7','#14b8a6','#ec4899'];

function buildChartToggles(trending){
    const html = trending.slice(0,7).map((p,i) => {
        const color = CHART_COLORS[i % CHART_COLORS.length];
        return `<span class="chart-toggle active" style="color:${color};border-color:${color}55" data-product="${escapeHtml(p.product_name)}" onclick="toggleProduct(this)">${escapeHtml(p.product_name)}</span>`;
    }).join('');
    document.getElementById('chartToggles').innerHTML = html;
    document.getElementById('chartTogglesFull').innerHTML = html.replace(/onclick="toggleProduct\(this\)"/g, 'onclick="toggleProduct(this, true)"');
}

function toggleProduct(el, syncBoth){
    const name = el.getAttribute('data-product');
    if(hiddenProducts.has(name)) hiddenProducts.delete(name); else hiddenProducts.add(name);
    el.classList.toggle('active');
    // sync visual state across both toggle rows
    document.querySelectorAll(`[data-product="${CSS.escape(name)}"]`).forEach(node => {
        node.classList.toggle('active', !hiddenProducts.has(name));
    });
    renderChart('forecastChart', rawTrending);
    renderChart('forecastChartFull', rawTrending, true);
}

function renderChart(canvasId, trending, isFull){
    const el = document.getElementById(canvasId);
    if(!el) return;
    const chartCtx = el.getContext('2d');
    const existing = canvasId === 'forecastChart' ? forecastChart : forecastChartFull;
    if(existing) existing.destroy();

    const visible = trending.filter(p => !hiddenProducts.has(p.product_name));
    const datasets = visible.slice(0,7).map((p,i) => {
        const color = CHART_COLORS[trending.indexOf(p) % CHART_COLORS.length];
        return {
            label: p.product_name, data: p.projection, borderColor: color,
            backgroundColor: color + '12', borderWidth: 2.25, tension: .4,
            pointRadius: 0, pointHoverRadius: 5, pointHoverBackgroundColor: color,
            pointHoverBorderColor: '#fff', pointHoverBorderWidth: 2, fill: isFull ? false : false
        };
    });

    const chart = new Chart(chartCtx, {
        type: 'line',
        data: { labels: Array.from({length:30}, (_,i) => 'D'+(i+1)), datasets },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode:'index', intersect:false },
            plugins: {
                legend: { display:false },
                tooltip: { backgroundColor:'rgba(17,17,17,.96)', titleColor:'#ff5555', bodyColor:'#fff',
                    borderColor:'rgba(255,51,51,.3)', borderWidth:1, padding:12, cornerRadius:8 }
            },
            scales: {
                x: { grid:{color:'rgba(30,30,30,.6)'}, ticks:{color:'#666', font:{size:10}, maxTicksLimit:10} },
                y: { grid:{color:'rgba(30,30,30,.6)'}, ticks:{color:'#666', font:{size:10}} }
            },
            animation: { duration: 900 }
        }
    });

    if(canvasId === 'forecastChart') forecastChart = chart; else forecastChartFull = chart;
}

/* ---------- RESTOCK PRIORITY QUEUE ---------- */
function renderPriorityQueue(predictions){
    const flagged = predictions
        .filter(p => p.status !== 'normal')
        .slice()
        .sort((a,b) => {
            const rank = {critical:0, warning:1};
            const ra = rank[a.status] ?? 2, rb = rank[b.status] ?? 2;
            if(ra !== rb) return ra - rb;
            return (b.required_stock||0) - (a.required_stock||0);
        });

    const tbody = document.getElementById('priorityBody');
    tbody.innerHTML = '';
    document.getElementById('priorityCount').textContent = flagged.length + ' item' + (flagged.length===1?'':'s') + ' need attention';

    if(!flagged.length){
        document.getElementById('priorityEmpty').style.display = 'block';
        return;
    }
    document.getElementById('priorityEmpty').style.display = 'none';

    flagged.forEach((p, i) => {
        const statusClass = p.status === 'warning' ? 'status-warning' : 'status-critical';
        const btnClass = p.action === 'OK' ? 'btn-ok' : 'btn-restock';
        tbody.innerHTML += `
        <tr class="fade" style="animation-delay:${i*0.04}s">
            <td><strong>#${i+1}</strong></td>
            <td><strong>${escapeHtml(p.product_name)}</strong></td>
            <td>${p.current_stock}</td>
            <td>${p.predicted_demand_30d} units</td>
            <td style="color:${p.required_stock>0?'#ff4444':'#22c55e'};font-weight:700;">${p.required_stock>0?'+'+p.required_stock:'0'}</td>
            <td><span class="table-status ${statusClass}">${p.status_label}</span></td>
            <td><button class="btn-action ${btnClass}">${p.action}</button></td>
        </tr>`;
    });
}

/* ---------- FULL REPORT TABLE ---------- */
function renderFullTable(){
    const search = (document.getElementById('tableSearch').value || '').toLowerCase();
    let rows = rawPredictions.filter(p => {
        const matchesSearch = p.product_name.toLowerCase().includes(search);
        const matchesFilter = activeStatusFilter === 'all' || p.status === activeStatusFilter;
        return matchesSearch && matchesFilter;
    });

    if(sortState.key){
        rows = rows.slice().sort((a,b) => {
            let av = a[sortState.key], bv = b[sortState.key];
            if(typeof av === 'string'){ av = av.toLowerCase(); bv = bv.toLowerCase(); }
            if(av < bv) return -1 * sortState.dir;
            if(av > bv) return 1 * sortState.dir;
            return 0;
        });
    }

    const tbody = document.getElementById('tableBody');
    tbody.innerHTML = '';
    document.getElementById('tableEmpty').style.display = rows.length ? 'none' : 'block';

    rows.forEach((p, index) => {
        const statusClass = p.status === 'normal' ? 'status-good' : p.status === 'warning' ? 'status-warning' : 'status-critical';
        const btnClass = p.action === 'OK' ? 'btn-ok' : 'btn-restock';
        tbody.innerHTML += `
        <tr class="fade" style="animation-delay:${index*0.03}s">
            <td><strong>${escapeHtml(p.product_name)}</strong></td>
            <td>${p.current_stock}</td>
            <td>${p.predicted_demand_30d} units</td>
            <td style="color:${p.required_stock>0?'#ff4444':'#22c55e'};font-weight:700;">${p.required_stock>0?'+'+p.required_stock:'0'}</td>
            <td><span class="table-status ${statusClass}">${p.status_label}</span></td>
            <td><button class="btn-action ${btnClass}">${p.action}</button></td>
        </tr>`;
    });
}

document.getElementById('tableSearch').addEventListener('input', renderFullTable);
document.querySelectorAll('.filter-chip').forEach(chip => {
    chip.addEventListener('click', function(){
        document.querySelectorAll('.filter-chip').forEach(c => c.classList.remove('active'));
        this.classList.add('active');
        activeStatusFilter = this.getAttribute('data-status');
        renderFullTable();
    });
});
document.querySelectorAll('#fullTable th[data-key]').forEach(th => {
    th.addEventListener('click', function(){
        const key = this.getAttribute('data-key');
        if(sortState.key === key) sortState.dir *= -1; else { sortState.key = key; sortState.dir = 1; }
        renderFullTable();
    });
});

/* ---------- TABS ---------- */
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', function(){
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
        this.classList.add('active');
        document.getElementById('tab-' + this.getAttribute('data-tab')).classList.add('active');
    });
});

/* ---------- CSV EXPORT ---------- */
function exportCSV(){
    if(!rawPredictions.length) return;
    const headers = ['Product','Current Stock','Predicted Demand (30d)','Required Stock','Status'];
    const rows = rawPredictions.map(p => [p.product_name, p.current_stock, p.predicted_demand_30d, p.required_stock, p.status_label]);
    let csv = headers.join(',') + '\n' + rows.map(r => r.map(v => `"${String(v).replace(/"/g,'""')}"`).join(',')).join('\n');
    const blob = new Blob([csv], {type:'text/csv'});
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url; a.download = 'retailflow-ai-forecast-' + new Date().toISOString().slice(0,10) + '.csv';
    document.body.appendChild(a); a.click(); document.body.removeChild(a);
    URL.revokeObjectURL(url);
}

function escapeHtml(text){
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>
</body>
</html>