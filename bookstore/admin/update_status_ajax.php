<?php
session_start();
include "../koneksi.php";

header('Content-Type: application/json');

if (!isset($_SESSION['admin_login'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$id_order = $_POST['id_order'];
$status = $_POST['status'];

$allowed = ['pending', 'diproses', 'dikirim', 'selesai'];
if (!in_array($status, $allowed)) {
    echo json_encode(['success' => false, 'message' => 'Status tidak valid']);
    exit();
}

$query = "UPDATE orders SET status_order = '$status' WHERE id_order = '$id_order'";
if (mysqli_query($koneksi, $query)) {
    echo json_encode(['success' => true, 'message' => 'Status berhasil diupdate']);
} else {
    echo json_encode(['success' => false, 'message' => mysqli_error($koneksi)]);
}
?>