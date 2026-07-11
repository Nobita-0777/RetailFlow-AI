<?php
include '../includes/db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?logout=1");
    exit();
}

$id = intval($_GET['id'] ?? 0);
$bill = $conn->query("SELECT * FROM bills WHERE id = $id")->fetch_assoc();
if (!$bill) { 
    $redirect = ($_SESSION['role'] ?? '') == 'staff' ? 'staff_billing.php' : 'billing.php';
    header("Location: " . $redirect); 
    exit(); 
}

$items = $conn->query("SELECT * FROM bill_items WHERE bill_id = $id");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Invoice #<?php echo $id; ?> - RetailFlow AI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background: #0a0a0a; color: #ffffff; min-height: 100vh; padding: 40px; }
        .invoice-box { max-width: 700px; margin: 0 auto; background: #111; border: 1px solid #1a1a1a; border-radius: 20px; padding: 40px; box-shadow: 0 0 40px rgba(255, 68, 68, 0.08); }
        .invoice-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px; padding-bottom: 25px; border-bottom: 2px solid rgba(255,68,68,0.2); }
        .invoice-brand { display: flex; align-items: center; gap: 12px; }
        .invoice-logo { width: 45px; height: 45px; background: linear-gradient(135deg, #ff4444, #cc0000); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; color: white; }
        .invoice-brand h2 { font-size: 22px; }
        .invoice-brand span { color: #ff4444; font-size: 11px; letter-spacing: 2px; text-transform: uppercase; }
        .invoice-meta { text-align: right; color: #888; font-size: 13px; line-height: 1.8; }
        .invoice-meta strong { color: #fff; }
        .customer-info { background: #0a0a0a; border-radius: 12px; padding: 20px; margin-bottom: 25px; }
        .customer-info h4 { color: #ff4444; margin-bottom: 10px; font-size: 14px; text-transform: uppercase; }
        .customer-info p { color: #ccc; font-size: 14px; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
        .items-table th { background: rgba(255, 68, 68, 0.1); color: #ff4444; padding: 12px; text-align: left; font-size: 12px; text-transform: uppercase; border-bottom: 2px solid rgba(255,68,68,0.2); }
        .items-table td { padding: 12px; border-bottom: 1px solid #1a1a1a; color: #ccc; font-size: 14px; }
        .items-table td:last-child, .items-table th:last-child { text-align: right; }
        .totals { border-top: 2px solid rgba(255,68,68,0.2); padding-top: 20px; }
        .total-row { display: flex; justify-content: space-between; padding: 6px 0; color: #888; font-size: 14px; }
        .total-row.grand { font-size: 20px; font-weight: 700; color: #ff4444; margin-top: 10px; padding-top: 10px; border-top: 1px solid #1a1a1a; }
        .print-btn { display: inline-flex; align-items: center; gap: 8px; padding: 12px 28px; background: linear-gradient(135deg, #ff4444, #cc0000); color: white; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; margin-top: 25px; box-shadow: 0 0 20px rgba(255,68,68,0.3); }
        .print-btn:hover { box-shadow: 0 0 30px rgba(255,68,68,0.5); }
        .back-link { display: inline-flex; align-items: center; gap: 6px; color: #888; text-decoration: none; margin-top: 15px; font-size: 13px; }
        .back-link:hover { color: #ff4444; }
        @media print {
            body { background: #fff; color: #000; }
            .invoice-box { box-shadow: none; border: 1px solid #ddd; }
            .print-btn, .back-link { display: none; }
        }
    </style>
</head>
<body>
    <div class="invoice-box">
        <div class="invoice-header">
            <div class="invoice-brand">
                <div class="invoice-logo">RF</div>
                <div>
                    <h2>RETAILFLOW AI</h2>
                    <span>Professional Retail System</span>
                </div>
            </div>
            <div class="invoice-meta">
                <div><strong>Invoice #:</strong> <?php echo str_pad($id, 6, '0', STR_PAD_LEFT); ?></div>
                <div><strong>Date:</strong> <?php echo date('d M Y, h:i A', strtotime($bill['bill_date'])); ?></div>
            </div>
        </div>
        <div class="customer-info">
            <h4><i class="fas fa-user"></i> Bill To</h4>
            <p><strong><?php echo htmlspecialchars($bill['customer_name'] ?? 'Walk-in'); ?></strong></p>
            <p><?php echo htmlspecialchars($bill['customer_phone'] ?? ''); ?></p>
        </div>
        <table class="items-table">
            <thead>
                <tr><th>Item</th><th>Qty</th><th>Unit Price</th><th>Total</th></tr>
            </thead>
            <tbody>
                <?php while ($it = $items->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($it['product_name']); ?></td>
                    <td><?php echo $it['quantity']; ?></td>
                    <td>Rs <?php echo number_format($it['unit_price'],2); ?></td>
                    <td>Rs <?php echo number_format($it['total'],2); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <div class="totals">
            <div class="total-row"><span>Subtotal</span><span>Rs <?php echo number_format($bill['subtotal'] ?? 0,2); ?></span></div>
            <div class="total-row"><span>GST (18%)</span><span>Rs <?php echo number_format($bill['gst_amount'] ?? 0,2); ?></span></div>
            <div class="total-row grand"><span>Grand Total</span><span>Rs <?php echo number_format($bill['grand_total'] ?? 0,2); ?></span></div>
        </div>
        <center>
            <button class="print-btn" onclick="window.print()"><i class="fas fa-print"></i> Print Invoice</button>
            <br>
            <?php 
            $back = ($_SESSION['role'] ?? '') == 'staff' ? 'staff_billing.php' : 'billing.php';
            ?>
            <a href="<?php echo $back; ?>" class="back-link"><i class="fas fa-arrow-left"></i> Back to Billing</a>
        </center>
    </div>
</body>
</html>