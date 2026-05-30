<?php
require 'reports_connect.php';

$products = $pdo->query("SELECT * FROM products ORDER BY product_name ASC")->fetchAll(PDO::FETCH_ASSOC);
$categories = $pdo->query("SELECT * FROM categories ORDER BY category_name ASC")->fetchAll(PDO::FETCH_ASSOC);
$payments = $pdo->query("SELECT * FROM payment_methods ORDER BY method_name ASC")->fetchAll(PDO::FETCH_ASSOC);

$where = [];
$params = [];

if(!empty($_GET['receipt'])){
    $where[] = "t.receipt_number LIKE :receipt";
    $params[':receipt'] = "%" . $_GET['receipt'] . "%";
}
if(!empty($_GET['product_id'])){
    $where[] = "ti.product_id = :product_id";
    $params[':product_id'] = $_GET['product_id'];
}
if(!empty($_GET['payment_methods'])){
    $where[] = "t.payment_method_id = :payment_methods";
    $params[':payment_methods'] = $_GET['payment_methods'];
}
if(!empty($_GET['category_id'])){
    $where[] = "p.category_id = :category_id";
    $params[':category_id'] = $_GET['category_id'];
}
if(!empty($_GET['date_from'])){
    $where[] = "DATE(created_at) <= :date_to";
    $params[':date_from'] = $_GET['date_from'];
}
if(!empty($_GET['date_to'])){
   $where[] = "DATE(created_at) <= :date_to";
    $params[':date_to'] = $_GET['date_to'];
}

$whereSQL = count($where) > 0 ? "WHERE " . implode(" AND ", $where) : "";

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// TOTAL SALES
$stmt = $pdo->prepare("
    SELECT SUM(total_price) 
    FROM sales
");
$stmt->execute();
$totalSales = $stmt->fetchColumn();


$stmt = $pdo->prepare("
    SELECT COUNT(id)
    FROM sales
");

$stmt->execute();
$totalTransactions = $stmt->fetchColumn();

$stmt = $pdo->prepare("
SELECT SUM(quantity)
FROM sales
");
$stmt->execute();
$totalItemsSold = $stmt->fetchColumn();

// MONTHLY GROWTH
$currentMonth = date('m');
$lastMonth = $currentMonth - 1;


// CURRENT MONTH SALES
$currentStmt = $pdo->prepare("
    SELECT SUM(total_price)
    FROM sales
  WHERE MONTH(created_at) = ?
    AND YEAR(created_at) = YEAR(CURDATE())
");

$currentStmt->execute([$currentMonth]);
$currentMonthSales = $currentStmt->fetchColumn() ?? 0;


// PREVIOUS MONTH SALES
$previousStmt = $pdo->prepare("
    SELECT SUM(total_price)
    FROM sales
    WHERE MONTH(created_at) = ?
    AND YEAR(created_at) = YEAR(CURDATE())
");

$previousStmt->execute([$lastMonth]);
$previousMonthSales = $previousStmt->fetchColumn() ?? 0;


// MONTHLY GROWTH
$monthlyGrowth = 0;

if($previousMonthSales > 0){
    $monthlyGrowth =
        (($currentMonthSales - $previousMonthSales)
        / $previousMonthSales) * 100;
}


// REPORT DATA
$stmt = $pdo->prepare("
    SELECT
        receipt_number,
        created_at,
        total_price
    FROM sales
    ORDER BY created_at DESC
    LIMIT $limit OFFSET $offset
");

$stmt->execute();
$reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);


// RECENT TRANSACTIONS
$stmt = $pdo->prepare("
    SELECT
        receipt_number,
        created_at,
        total_price
    FROM sales
    ORDER BY created_at DESC
    LIMIT 10
");

$stmt->execute();
$recentTransactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reports</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link rel="stylesheet" href="sidebar.css">
<style>
body{ background:#f5f7fa; }
.main-content{ margin-left:280px; padding:20px; }
.analytics-card{ background:white; border-radius:15px; padding:20px; box-shadow:0 4px 15px rgba(0,0,0,0.08); }
.analytics-icon{ width:55px; height:55px; background:#e8f5e9; border-radius:12px; display:flex; align-items:center; justify-content:center; color:#2e7d32; font-size:24px; }
.table-container{ background:white; border-radius:15px; padding:20px; box-shadow:0 4px 15px rgba(0,0,0,0.08); }
.chart-card{ background:white; border-radius:15px; padding:20px; box-shadow:0 4px 15px rgba(0,0,0,0.08); height:400px; }
</style>
</head>
<body>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="store-logo-container">
            <img src="POSHub_icon.png" alt="Store Icon" class="store-logo-img">
            <h1 class="store-logo">POSHub</h1>
        </div>
        <p class="store-tagline">Sari-Sari Store Manager</p>
    </div>
    <nav class="sidebar-menu">
        <div class="menu-label">Main Menu</div>
        <a class="nav-link" href="dashboard.php"><i class="bi bi-house-door-fill"></i> DASHBOARD</a>
        <a class="nav-link" href="pos_admin.php"><i class="bi bi-cash-stack"></i> POINT OF SALE (POS)</a>
        <a class="nav-link" href="inventory.php"><i class="bi bi-box-seam-fill"></i> INVENTORY MANAGEMENT</a>
        <a class="nav-link" href="supplier.php"><i class="bi bi-truck"></i> SUPPLIER</a>
        <a class="nav-link" href="reports.php"><i class="bi bi-bar-chart-fill"></i> REPORTING</a>
    </nav>
    <div class="sidebar-footer">
        <a class="nav-link" href="login.php"><i class="bi bi-box-arrow-right"></i> LOGOUT</a>
    </div>
</div>

<div class="main-content">
    <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <div class="datetime-section">
            <div class="datetime-box">
                <i class="bi bi-calendar3"></i> <span id="current-date"></span>
                <span class="datetime-separator"></span>
                <i class="bi bi-clock"></i> <span id="current-time"></span>
            </div>
        </div>
        <div class="account-section">
            <div class="account-info">
                <span class="account-name">Admin</span>
                <div class="account-avatar"><i class="bi bi-person-fill"></i></div>
            </div>
        </div>
    </div>

    <div class="mb-0" style="font-size: 28px;">
        <h5 class="mb-0"><i class="bi bi-funnel-fill"></i> Sales Analytics – Essential Filters</h5>
    </div>
    <div class="p-4">
        <form method="GET">
            <input type="hidden" name="search" value="1">
            <div class="row g-3">
                <div class="col-md-2">
                    <input type="text" name="receipt" class="form-control" placeholder="Receipt #" value="<?= $_GET['receipt'] ?? '' ?>">
                </div>
                <div class="col-md-2">
                    <select name="product_id" class="form-select">
                        <option value="">Products</option>
                        <?php foreach($products as $product): ?>
                            <option value="<?= $product['product_id'] ?>" <?= (isset($_GET['product_id']) && $_GET['product_id'] == $product['product_id']) ? 'selected' : '' ?>><?= $product['product_name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="payment_methods" class="form-select">
                        <option value="">Payment</option>
                        <?php foreach($payments as $payment): ?>
                            <option value="<?= $payment['id'] ?>" <?= (isset($_GET['payment_methods']) && $_GET['payment_methods'] == $payment['id']) ? 'selected' : '' ?>><?= $payment['method_name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="category_id" class="form-select">
                        <option value="">Category</option>
                        <?php foreach($categories as $category): ?>
                            <option value="<?= $category['id'] ?>" <?= (isset($_GET['category_id']) && $_GET['category_id'] == $category['id']) ? 'selected' : '' ?>><?= $category['category_name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_from" class="form-control" value="<?= $_GET['date_from'] ?? '' ?>">
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_to" class="form-control" value="<?= $_GET['date_to'] ?? '' ?>">
                </div>
            </div>
            <div class="mt-4 d-flex justify-content-end gap-3">
                <a href="reports.php" class="btn btn-secondary px-4 py-2"><i class="bi bi-x-lg"></i> Clear Filters</a>
                <button type="submit" class="btn btn-success px-4 py-2"><i class="bi bi-check-lg"></i> Apply Filters</button>
                <button type="button" class="btn btn-primary px-4 py-2" data-bs-toggle="modal" data-bs-target="#exportModal"><i class="bi bi-download"></i> Export</button>
            </div>
        </form>
    </div>
<div class="row g-4 mb-4">

    <!-- TOTAL SALES -->
    <div class="col-md-4">
        <div class="analytics-card">
            <div class="d-flex justify-content-between align-items-center">
                
                <div>
                    <h6>Total Sales</h6>
                    <h2>₱<?= number_format($totalSales ?? 0, 2) ?></h2>
                </div>

                <div class="analytics-icon">
                    <i class="bi bi-cash-stack"></i>
                </div>

            </div>
        </div>
    </div>

    <!-- TOTAL TRANSACTIONS -->
    <div class="col-md-4">
        <div class="analytics-card">
            <div class="d-flex justify-content-between align-items-center">

                <div>
                    <h6>Total sales</h6>
                    <h2><?= $totalsale ?? 0 ?></h2>
                </div>

                <div class="analytics-icon">
                    <i class="bi bi-receipt"></i>
                </div>

            </div>
        </div>
    </div>

    <!-- MONTHLY GROWTH -->
    <div class="col-md-4">
        <div class="analytics-card">
            <div class="d-flex justify-content-between align-items-center">

                <div>
                    <h6>Monthly Growth</h6>

                    <h2>
                        <?= number_format($monthlyGrowth, 1) ?>%
                    </h2>

                </div>

                <div class="analytics-icon">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>

            </div>
        </div>
    </div>

</div>
    <div class="chart-card mb-4">
        <h5 class="mb-4">Monthly Sales Breakdown</h5>
        <canvas id="salesChart" height="120"></canvas>
    </div>

    <?php if(isset($_GET['search'])): ?>
    <div class="table-container mb-4">
        <h4 class="mb-4">Sales Analytics Results</h4>
        <div class="row mb-4">
            <div class="col-md-4"><div class="analytics-card"><h6>Total Sales Amount</h6><h3>₱<?= number_format($totalSales ?? 0, 2) ?></h3></div></div>
            <div class="col-md-4"><div class="analytics-card"><h6>Total Items Sold</h6><h3><?= $totalItemsSold ?? 0 ?></h3></div></div>
            <div class="col-md-4"><div class="analytics-card"><h6>Total Transactions</h6><h3><?= $totalTransactions ?? 0 ?></h3></div></div>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-success">
                    <tr>
                        <th>Date & Time</th><th>Receipt #</th><th>Item Name</th><th>Category</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th><th>Payment Method</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($reportData) > 0): ?>
                        <?php foreach($reportData as $row): ?>
                            <tr>
                                <td><?= date('M d, Y h:i A', strtotime($row[''])) ?></td>
                                <td><?= $row['receipt_number'] ?></td>
                                <td><?= $row['product_name'] ?></td>
                                <td><?= $row['category_name'] ?></td>
                                <td><?= $row['quantity'] ?></td>
                                <td>₱<?= number_format($row['price'], 2) ?></td>
                                <td>₱<?= number_format($row['subtotal'], 2) ?></td>
                                <td><?= $row['method_name'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if($totalPages > 1): ?>
                        <tr>
                            <td colspan="8" class="text-center py-3">
                                <nav aria-label="Page navigation">
                                    <ul class="pagination justify-content-center mb-0">
                                        <?php if($page > 1): ?><li class="page-item"><a class="page-link" href="<?= buildQueryString(['page' => $page - 1]) ?>">Previous</a></li><?php endif; ?>
                                        <?php for($i = 1; $i <= $totalPages; $i++): ?>
                                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>"><a class="page-link" href="<?= buildQueryString(['page' => $i]) ?>"><?= $i ?></a></li>
                                        <?php endfor; ?>
                                        <?php if($page < $totalPages): ?><li class="page-item"><a class="page-link" href="<?= buildQueryString(['page' => $page + 1]) ?>">Next</a></li><?php endif; ?>
                                    </ul>
                                    <small class="text-muted">Page <?= $page ?> of <?= $totalPages ?> (<?= $totalTransactions ?> total records)</small>
                                </nav>
                            </td>
                        </tr>
                        <?php endif; ?>
                    <?php else: ?>
                        <tr><td colspan="8" class="text-center text-danger">No records found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <div class="table-container">
        <div class="d-flex justify-content-between mb-3">
            <h5>Recent Transactions</h5>
        </div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-success">
                    <tr>
                        <th>Receipt #</th><th>Payment</th><th>Date</th><th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($recentTransactions as $transaction): ?>
                        <tr>
                            <td><?= $transaction['receipt_number'] ?></td>
                            <td><?= $transaction['method_name'] ?></td>
                            <td><?= date('M d, Y h:i A', strtotime($transaction['created_at'])) ?></td>
                            <td>₱<?= number_format($transaction['total_amount'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<!-- EXPORT MODAL -->
<div class="modal fade" id="exportModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="bi bi-download"></i> Export Options
                </h5>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal">
                </button>
            </div>

            <div class="modal-body">

                <p class="text-center">
                    Pumili ng export option:
                </p>

                <div class="d-flex justify-content-center gap-3">

                    <!-- PRINT -->
                    <button onclick="printFilteredResults()"
                            class="btn btn-info text-white px-4">
                        <i class="bi bi-printer-fill"></i> Print
                    </button>

                    <!-- PDF -->
                    <form action="export_pdf.php" method="POST">

                        <input type="hidden"
                               name="total_sales"
                               value="<?= $totalSales ?? 0 ?>">

                        <input type="hidden"
                               name="total_items"
                               value="<?= $totalItemsSold ?? 0 ?>">

                        <input type="hidden"
                               name="created_at"
                               value="<?= $totalTransactions ?? 0 ?>">

                        <input type="hidden"
                               name="report_data"
                               value='<?= htmlspecialchars(json_encode($reportData), ENT_QUOTES, "UTF-8") ?>'>

                        <button type="submit"
                                class="btn btn-danger px-4">
                            <i class="bi bi-file-earmark-pdf-fill"></i>
                            Save as PDF
                        </button>

                    </form>

                </div>

            </div>

            <div class="modal-footer">
                <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">
                    Cancel
                </button>
            </div>

        </div>
    </div>
</div>

<!-- FOOTER -->
<footer class="footer">
    <div class="footer-content">
        <i class="bi bi-shop footer-icon"></i>

        <span>POSHub 2026</span>

        <span class="footer-divider">|</span>

        <span>All Rights Reserved</span>

        <span class="footer-divider">|</span>

        <span class="footer-version">v1.0.0</span>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
function updateDateTime() {

    const now = new Date();

    document.getElementById('current-date').textContent =
        now.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });

    document.getElementById('current-time').textContent =
        now.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
}

updateDateTime();
setInterval(updateDateTime, 1000);


// SALES CHART
const ctx = document.getElementById('salesChart');

new Chart(ctx, {

    type: 'bar',

    data: {

        labels: [
            'Jan','Feb','Mar','Apr',
            'May','Jun','Jul','Aug',
            'Sep','Oct','Nov','Dec'
        ],

        datasets: [{

            label: 'Monthly Sales',

            data: <?= json_encode($monthlySales) ?>,

            backgroundColor: '#4caf50',

            borderRadius: 10,

            borderSkipped: false

        }]
    },

    options: {

        responsive: true,

        maintainAspectRatio: false,

        plugins: {

            legend: {
                display: true
            }

        },

        scales: {

            y: {

                beginAtZero: true,

                ticks: {

                    callback: function(value) {
                        return '₱' + value.toLocaleString();
                    }

                }

            }

        }

    }

});


// PRINT FUNCTION
function printFilteredResults() {

    let printWindow = window.open('', '_blank');

    let printContent = `
    <!DOCTYPE html>

    <html>
    <head>

        <title>Sales Analytics Report - POSHub</title>

        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

        <style>

            body{
                font-family:Arial,sans-serif;
                padding:20px;
            }

            .header{
                text-align:center;
                margin-bottom:20px;
                border-bottom:2px solid #28a745;
                padding-bottom:10px;
            }

            .header h2{
                color:#2e7d32;
                margin:0;
            }

            .summary{
                display:flex;
                justify-content:space-between;
                gap:15px;
                margin-bottom:20px;
            }

            .summary-box{
                flex:1;
                background:#f5f5f5;
                padding:15px;
                border-radius:8px;
                text-align:center;
            }

            .summary-box h6{
                color:#666;
                font-size:12px;
                margin:0;
            }

            .summary-box h3{
                color:#2e7d32;
                font-size:18px;
                margin-top:5px;
            }

            table{
                width:100%;
                border-collapse:collapse;
                margin-top:15px;
            }

            th, td{
                border:1px solid #ddd;
                padding:8px;
                text-align:left;
                font-size:11px;
            }

            th{
                background:#28a745;
                color:white;
            }

        </style>

    </head>

    <body>

        <div class="header">

            <h2>POSHub - Sales Analytics Report</h2>

            <p>
                Generated:
                ${new Date().toLocaleString()}
            </p>

        </div>

        <div class="summary">

            <div class="summary-box">
                <h6>Total Sales Amount</h6>
                <h3>₱<?= number_format($totalSales ?? 0, 2) ?></h3>
            </div>

            <div class="summary-box">
                <h6>Total Items Sold</h6>
                <h3><?= $totalItemsSold ?? 0 ?></h3>
            </div>

            <div class="summary-box">
                <h6>Total Transactions</h6>
                <h3><?= $totalTransactions ?? 0 ?></h3>
            </div>

        </div>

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
    `;

    <?php foreach($reportData as $row): ?>

    printContent += `
        <tr>
            <td><?= date('M d, Y h:i A', strtotime($row['cretaed_at'])) ?></td>
            <td><?= $row['receipt_number'] ?></td>
            <td><?= $row['product_name'] ?></td>
            <td><?= $row['category_name'] ?></td>
            <td><?= $row['quantity'] ?></td>
            <td>₱<?= number_format($row['price'], 2) ?></td>
            <td>₱<?= number_format($row['subtotal'], 2) ?></td>
            <td><?= $row['method_name'] ?></td>
        </tr>
    `;

    <?php endforeach; ?>

    printContent += `

            </tbody>

        </table>

        <script>
            window.onload = function() {
                window.print();
            }
        <\/script>

    </body>
    </html>
    `;

    printWindow.document.write(printContent);
    printWindow.document.close();
}
</script>
</body>
</html>