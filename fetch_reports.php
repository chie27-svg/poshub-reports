<?php 
require 'reports_connect.php';

$where = [];
$params = [];

if (!empty($_GET['receipt'])) {
    $where[] = "(t.receipt_number LIKE :receipt)";
    $params[':receipt'] = "%" . $_GET['receipt'] . "%";
}

if (!empty($_GET['product_id'])) {
    $where[] = "ti.product_id = :product_id";
    $params[':product_id'] = $_GET['product_id'];
}

if (!empty($_GET['payment_method'])) {
    $where[] = "t.payment_method_id = :payment_method";
    $params[':payment_method'] = $_GET['payment_method'];
}

if (!empty($_GET['category_id'])) {
    $where[] = "p.category_id = :category_id";
    $params[':category_id'] = $_GET['category_id'];
}

if (!empty($_GET['date_from']) && !empty($_GET['date_to'])) {
    $where[] = "DATE(t.transaction_date) BETWEEN :date_from AND :date_to";
    $params[':date_from'] = $_GET['date_from'];
    $params[':date_to'] = $_GET['date_to'];
}

$whereSQL = "";

if (!empty($where)) {
    $whereSQL = "WHERE " . implode(" AND ", $where);
}

$sql = "
SELECT 
    t.id,
    t.receipt_number,
    t.transaction_date,
    pm.method_name,
    SUM(ti.quantity * ti.price) AS total_amount
FROM transactions t
INNER JOIN transaction_items ti ON t.id = ti.transaction_id
INNER JOIN products p ON ti.product_id = p.id
INNER JOIN payment_methods pm ON t.payment_method_id = pm.id
$whereSQL
GROUP BY t.id
ORDER BY t.transaction_date DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($transactions);
?>