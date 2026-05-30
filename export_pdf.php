<?php
require 'reports_connect.php';

$totalSales = $_POST['total_sales'] ?? 0;
$totalItems = $_POST['total_items'] ?? 0;
$totalTransactions = $_POST['total_transactions'] ?? 0;
$reportData = json_decode($_POST['report_data'] ?? '[]', true);

$date = date("F d, Y h:i A");
?>

<!DOCTYPE html>
<html>
<head>
<title>Sales Analytics Report - POSHub</title>
<style>
body { font-family: Arial, sans-serif; padding: 20px; }
.header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #28a745; padding-bottom: 10px; }
.header h2 { color: #2e7d32; margin: 0; }
.header p { color: #666; margin: 5px 0 0 0; }
.summary { display: flex; justify-content: space-between; margin-bottom: 20px; background: #f5f5f5; padding: 15px; border-radius: 8px; }
.summary-box { text-align: center; flex: 1; }
.summary-box h6 { margin: 0; color: #666; font-size: 12px; }
.summary-box h3 { margin: 5px 0 0 0; color: #2e7d32; font-size: 18px; }
table { width: 100%; border-collapse: collapse; margin-top: 15px; }
th, td { border: 1px solid #ddd; padding: 6px; text-align: left; font-size: 11px; }
th { background-color: #28a745; color: white; }
tr:nth-child(even) { background-color: #f9f9f9; }
</style>
</head>
<body>
<div class="header">
    <h2>POSHub - Sales Analytics Report</h2>
    <p>Generated: <?= $date ?></p>
</div>

<!-- Summary Header -->
<div class="summary">
    <div class="summary-box">
        <h6>Total Sales Amount</h6>
        <h3>₱<?= number_format($totalSales, 2) ?></h3>
    </div>
    <div class="summary-box">
        <h6>Total Items Sold</h6>
        <h3><?= $totalItems ?></h3>
    </div>
    <div class="summary-box">
        <h6>Total Transactions</h6>
        <h3><?= $totalTransactions ?></h3>
    </div>
</div>

<!-- Data Table -->
<table>
<thead>
<tr>
    <th>Date & Time</th>
    <th>Receipt #</th>
    <th>Item Name</th>
    <th>Category</th>
    <th>Qty</th>
    <th>Unit Price</th>
    <th>Subtotal</th>
    <th>Payment</th>
</tr>
</thead>
<tbody>
<?php foreach($reportData as $row): ?>
<tr>
    <td><?= date('M d, Y h:i A', strtotime($row['transaction_date'])) ?></td>
    <td><?= $row['receipt_number'] ?></td>
    <td><?= $row['product_name'] ?></td>
    <td><?= $row['category_name'] ?></td>
    <td><?= $row['quantity'] ?></td>
    <td>₱<?= number_format($row['price'], 2) ?></td>
    <td>₱<?= number_format($row['subtotal'], 2) ?></td>
    <td><?= $row['method_name'] ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<script>window.print();</script>
</body>
</html>