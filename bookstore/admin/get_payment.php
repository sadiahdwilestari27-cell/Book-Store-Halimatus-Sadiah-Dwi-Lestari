<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['admin_login'])) {
    echo json_encode(['success' => false]);
    exit();
}

$order_id = (int)$_GET['order_id'];

$query = mysqli_query($koneksi, "SELECT * FROM payment WHERE id_order = $order_id ORDER BY id_payment DESC LIMIT 1");

if (mysqli_num_rows($query) > 0) {
    $payment = mysqli_fetch_assoc($query);
    echo json_encode([
        'success' => true,
        'metode' => $payment['metode'],
        'jumlah' => $payment['jumlah'],
        'bukti' => $payment['bukti'],
        'status' => $payment['status'],
        'tanggal_bayar' => date('d/m/Y H:i', strtotime($payment['tanggal_bayar']))
    ]);
} else {
    echo json_encode(['success' => false]);
}
?>