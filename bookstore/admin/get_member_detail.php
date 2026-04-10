<?php
session_start();
include 'koneksi.php';

header('Content-Type: application/json');

// Cek login admin
if (!isset($_SESSION['admin_login'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$id_user = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_user <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID member tidak valid']);
    exit();
}

// Query ambil data member
$query = mysqli_query($koneksi, "SELECT id_user, nama, email, no_hp, alamat, created_at FROM user WHERE id_user = $id_user");

if (mysqli_num_rows($query) > 0) {
    $user = mysqli_fetch_assoc($query);
    $user['created_at'] = date('d/m/Y H:i:s', strtotime($user['created_at']));
    $user['success'] = true;
    echo json_encode($user);
} else {
    echo json_encode(['success' => false, 'message' => 'Member tidak ditemukan']);
}
?>