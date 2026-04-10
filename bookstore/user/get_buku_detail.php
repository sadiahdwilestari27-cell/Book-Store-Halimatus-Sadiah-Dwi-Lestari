<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['user_login'])) {
    echo json_encode(['success' => false]);
    exit();
}

$id_buku = (int)$_GET['id'];

$query = mysqli_query($koneksi, "SELECT b.*, k.nama_kategori 
                                  FROM buku b 
                                  LEFT JOIN kategori k ON b.id_kategori = k.id_kategori 
                                  WHERE b.id_buku = $id_buku");

if (mysqli_num_rows($query) == 1) {
    $buku = mysqli_fetch_assoc($query);
    echo json_encode([
        'success' => true,
        'judul' => $buku['judul'],
        'penulis' => $buku['penulis'],
        'penerbit' => $buku['penerbit'],
        'tahun' => $buku['tahun'],
        'kategori' => $buku['nama_kategori'],
        'harga' => $buku['harga'],
        'stok' => $buku['stok'],
        'deskripsi' => $buku['deskripsi']
    ]);
} else {
    echo json_encode(['success' => false]);
}
?>