<?php
session_start();
header('Content-Type: application/json');
require_once '../includes/db.php';

$type = $_GET['type'] ?? '';

if ($type === 'revenue') {
    $result = $conn->query("SELECT COALESCE(SUM(grand_total), 0) as total_revenue FROM bills");
    echo json_encode($result->fetch_assoc());
}

elseif ($type === 'sales') {
    $result = $conn->query("SELECT DATE(bill_date) as date, SUM(grand_total) as total FROM bills GROUP BY DATE(bill_date)");
    $sales = [];
    while ($row = $result->fetch_assoc()) {
        $sales[] = $row;
    }
    echo json_encode($sales);
}

elseif ($type === 'daily') {
    $today = date('Y-m-d');
    $result = $conn->query("SELECT DAY(bill_date) as day, SUM(grand_total) as total FROM bills WHERE MONTH(bill_date) = MONTH(CURDATE()) AND YEAR(bill_date) = YEAR(CURDATE()) GROUP BY DAY(bill_date)");
    $data = array_fill(0, 30, 0);
    while ($row = $result->fetch_assoc()) {
        $day = (int)$row['day'] - 1;
        if ($day >= 0 && $day < 30) $data[$day] = (float)$row['total'];
    }
    echo json_encode($data);
}

else {
    // All reports data
    $today = date('Y-m-d');
    $daily = $conn->query("SELECT COALESCE(SUM(grand_total), 0) as total FROM bills WHERE DATE(bill_date) = '$today'")->fetch_assoc()['total'];
    $monthly = $conn->query("SELECT COALESCE(SUM(grand_total), 0) as total FROM bills WHERE MONTH(bill_date) = MONTH(CURDATE())")->fetch_assoc()['total'];
    $total_rev = $conn->query("SELECT COALESCE(SUM(grand_total), 0) as total FROM bills")->fetch_assoc()['total'];
    
    echo json_encode([
        'daily_sales' => $daily,
        'monthly_sales' => $monthly,
        'total_revenue' => $total_rev
    ]);
}
?>