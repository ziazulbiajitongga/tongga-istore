<?php
require 'config.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || empty($data['items'])) {
    echo json_encode(['status' => 'error', 'message' => 'Data pesanan kosong']);
    exit;
}

$invoice = mysqli_real_escape_string($conn, $data['invoice']);
$buyer   = mysqli_real_escape_string($conn, $data['buyer']);
$method  = mysqli_real_escape_string($conn, $data['method']);
$total   = (int)$data['total'];

$summary_lines = [];
foreach ($data['items'] as $item) {
    $name    = $item['name'];
    $storage = $item['storage'];
    $qty     = (int)$item['qty'];
    $sub     = (int)$item['price'] * $qty;
    $summary_lines[] = "$name ($storage) x$qty = Rp " . number_format($sub, 0, ',', '.');
}
$items_summary = mysqli_real_escape_string($conn, implode("\n", $summary_lines));

$sql = "INSERT INTO orders (invoice_no, buyer_name, items_summary, total_price, order_method)
        VALUES ('$invoice', '$buyer', '$items_summary', $total, '$method')";

if (mysqli_query($conn, $sql)) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => mysqli_error($conn)]);
}
?>