<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "bookstore_db"; // ganti ke database kamu
$port = 3306; // kalau XAMPP kamu pakai port ini, kalau tidak bisa dihapus

// koneksi database
$koneksi = mysqli_connect($host, $user, $pass, $db, $port);

// cek koneksi
if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// timezone biar sesuai Indonesia
date_default_timezone_set("Asia/Jakarta");
?>