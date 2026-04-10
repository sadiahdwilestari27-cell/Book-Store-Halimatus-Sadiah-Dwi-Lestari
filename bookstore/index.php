<?php
session_start();
require_once 'koneksi.php';

// Ambil parameter kategori dari URL
$kategori_terpilih = isset($_GET['kategori']) ? (int)$_GET['kategori'] : 0;

// Pagination untuk kategori
$limit_kategori = 10;
$page_kategori = isset($_GET['page_kategori']) ? (int)$_GET['page_kategori'] : 1;
$offset_kategori = ($page_kategori - 1) * $limit_kategori;

// Ambil data buku rekomendasi (LIMIT 15 untuk tampil 3 baris x 5 kolom)
$query2 = "SELECT b.*, k.nama_kategori FROM buku b 
           LEFT JOIN kategori k ON b.id_kategori = k.id_kategori 
           WHERE b.is_rekomendasi = 1 LIMIT 15";
$result2 = mysqli_query($koneksi, $query2);
$buku_rekomendasi = [];
while($row = mysqli_fetch_assoc($result2)) {
    $buku_rekomendasi[] = $row;
}

// Ambil semua kategori untuk ditampilkan
$query3 = "SELECT * FROM kategori";
$result3 = mysqli_query($koneksi, $query3);
$kategori = [];
while($row = mysqli_fetch_assoc($result3)) {
    $kategori[] = $row;
}

// Ambil nama kategori yang dipilih
$nama_kategori_terpilih = '';
foreach($kategori as $kat) {
    if($kat['id_kategori'] == $kategori_terpilih) {
        $nama_kategori_terpilih = $kat['nama_kategori'];
        break;
    }
}

// Ambil buku berdasarkan kategori yang dipilih (DENGAN PAGINATION)
$buku_per_kategori = [];
$total_buku_kategori = 0;
$total_pages_kategori = 0;

if($kategori_terpilih > 0) {
    $query_total = "SELECT COUNT(*) as total FROM buku WHERE id_kategori = $kategori_terpilih";
    $result_total = mysqli_query($koneksi, $query_total);
    $total_buku_kategori = mysqli_fetch_assoc($result_total)['total'];
    $total_pages_kategori = ceil($total_buku_kategori / $limit_kategori);
    
    $query_buku_kategori = "SELECT b.*, k.nama_kategori FROM buku b 
                            LEFT JOIN kategori k ON b.id_kategori = k.id_kategori 
                            WHERE b.id_kategori = $kategori_terpilih 
                            ORDER BY b.id_buku DESC
                            LIMIT $offset_kategori, $limit_kategori";
    $result_buku_kategori = mysqli_query($koneksi, $query_buku_kategori);
    while($row = mysqli_fetch_assoc($result_buku_kategori)) {
        $buku_per_kategori[] = $row;
    }
}

// Ambil jumlah cart (jika user login)
$cartTotal = 0;
if(isset($_SESSION['user_id'])) {
    $query4 = "SELECT SUM(jumlah) as total FROM cart WHERE id_user = '" . $_SESSION['user_id'] . "' AND status = 'aktif'";
    $result4 = mysqli_query($koneksi, $query4);
    $cartData = mysqli_fetch_assoc($result4);
    $cartTotal = $cartData['total'] ?? 0;
}

// Ambil nama user jika login
$userName = $_SESSION['nama'] ?? '';
$userEmail = $_SESSION['email'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>BookStore Empire | Toko Buku Online Premium</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #0f0f0f;
            overflow-x: hidden;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 10px;
        }

        ::-webkit-scrollbar-track {
            background: #1a1a1a;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #ff8e53, #ff6b6b);
        }

        /* NAVBAR LUXURY */
        .navbar {
            background: rgba(15, 15, 15, 0.95);
            backdrop-filter: blur(20px);
            position: sticky;
            top: 0;
            z-index: 1000;
            padding: 1rem 0;
            border-bottom: 1px solid rgba(255, 107, 107, 0.2);
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .nav-left {
            display: flex;
            align-items: center;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 800;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-decoration: none;
            transition: all 0.3s;
            letter-spacing: -0.5px;
        }

        .logo:hover {
            transform: scale(1.05);
            background: linear-gradient(135deg, #ff8e53, #ff6b6b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .nav-center {
            display: flex;
            gap: 2.5rem;
            align-items: center;
            margin-left: 4rem;
        }

        .nav-center a {
            text-decoration: none;
            color: #e0e0e0;
            font-weight: 600;
            transition: all 0.3s;
            font-size: 0.95rem;
            position: relative;
            cursor: pointer;
        }

        .nav-center a:after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            transition: width 0.3s;
            border-radius: 2px;
        }

        .nav-center a:hover:after {
            width: 100%;
        }

        .nav-center a:hover {
            color: #ff8e53;
        }

        .nav-right {
            display: flex;
            gap: 1.5rem;
            align-items: center;
            margin-left: auto;
            padding-left: 2rem;
        }

        .search-form {
            display: flex;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50px;
            overflow: hidden;
            transition: all 0.3s;
            border: 1px solid rgba(255, 107, 107, 0.3);
        }

        .search-form:focus-within {
            border-color: #ff6b6b;
            box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.1);
        }

        .search-form input {
            padding: 0.6rem 1rem;
            border: none;
            background: transparent;
            outline: none;
            font-size: 0.85rem;
            width: 180px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #e0e0e0;
        }

        .search-form input::placeholder {
            color: #666;
        }

        .search-form button {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            border: none;
            padding: 0 1rem;
            color: white;
            cursor: pointer;
            transition: all 0.3s;
        }

        .search-form button:hover {
            opacity: 0.9;
            transform: scale(1.05);
        }

        .btn-register {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white !important;
            padding: 0.5rem 1.2rem;
            border-radius: 25px;
            text-decoration: none;
            transition: all 0.3s;
            font-weight: 600;
            font-size: 0.9rem;
            display: inline-block;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 107, 107, 0.4);
        }

        .dropdown-login {
            position: relative;
            display: inline-block;
        }

        .btn-login-dropdown {
            background: transparent;
            color: #ff8e53 !important;
            padding: 0.5rem 1.2rem;
            border-radius: 25px;
            cursor: pointer;
            display: inline-block;
            transition: all 0.3s;
            border: 2px solid #ff8e53;
            font-weight: 600;
        }

        .btn-login-dropdown:hover {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white !important;
            transform: translateY(-2px);
            border-color: transparent;
        }

        .dropdown-login-content {
            position: absolute;
            top: 45px;
            right: 0;
            background: #1a1a1a;
            min-width: 180px;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s;
            z-index: 100;
            border: 1px solid rgba(255, 107, 107, 0.2);
        }

        .dropdown-login:hover .dropdown-login-content {
            opacity: 1;
            visibility: visible;
            transform: translateY(5px);
        }

        .dropdown-login-content a {
            display: block;
            padding: 12px 20px;
            color: #e0e0e0;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s;
        }

        .dropdown-login-content a:hover {
            background: rgba(255, 107, 107, 0.1);
            color: #ff8e53;
            padding-left: 25px;
        }

        .profile-dropdown {
            position: relative;
        }
        
        .avatar {
            width: 42px;
            height: 42px;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }

        .avatar:hover {
            transform: scale(1.05) rotate(5deg);
            box-shadow: 0 6px 20px rgba(255, 107, 107, 0.4);
        }
        
        .dropdown-menu-profile {
            position: absolute;
            top: 55px;
            right: 0;
            background: #1a1a1a;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
            width: 280px;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            z-index: 1000;
            border: 1px solid rgba(255, 107, 107, 0.2);
        }
        
        .profile-dropdown.active .dropdown-menu-profile {
            opacity: 1;
            visibility: visible;
            transform: translateY(10px);
        }
        
        .dropdown-header {
            padding: 18px;
            border-bottom: 1px solid rgba(255, 107, 107, 0.2);
            background: rgba(255, 107, 107, 0.05);
            border-radius: 16px 16px 0 0;
        }
        
        .dropdown-header .user-name {
            font-weight: 700;
            color: white;
            font-size: 14px;
        }
        
        .dropdown-header .user-email {
            font-size: 12px;
            color: #888;
            margin-top: 4px;
        }
        
        .dropdown-item-custom {
            padding: 12px 18px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #e0e0e0;
            text-decoration: none;
            transition: 0.3s;
            font-size: 14px;
            font-weight: 500;
        }
        
        .dropdown-item-custom:hover {
            background: rgba(255, 107, 107, 0.1);
            color: #ff8e53;
            padding-left: 24px;
        }
        
        .dropdown-item-custom i {
            width: 20px;
            color: #ff8e53;
        }
        
        .dropdown-divider {
            height: 1px;
            background: rgba(255, 107, 107, 0.2);
            margin: 5px 0;
        }
        
        .logout-item {
            color: #ff6b6b;
        }
        
        .logout-item i {
            color: #ff6b6b;
        }

        /* HERO CAROUSEL PREMIUM - ROUNDED CORNERS */
        .hero-carousel {
            width: 90%;
            max-width: 1400px;
            margin: 30px auto 60px;
            position: relative;
            border-radius: 40px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        .swiper {
            width: 100%;
            height: 550px;
            border-radius: 40px;
        }

        .swiper-slide {
            position: relative;
            background-size: cover;
            background-position: center;
        }

        .slide-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.4) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
        }

        .slide-content h1 {
            font-size: 64px;
            font-weight: 800;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            animation: fadeInUp 0.8s ease;
            letter-spacing: -1px;
        }

        .slide-content p {
            font-size: 20px;
            max-width: 600px;
            margin: 0 auto;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
            animation: fadeInUp 1s ease;
            opacity: 0.95;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* CUSTOM NAVIGATION BUTTONS - MODERN */
        .swiper-button-next, .swiper-button-prev {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border-radius: 50%;
            transition: all 0.3s;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .swiper-button-next:after, .swiper-button-prev:after {
            font-size: 24px;
            color: white;
            font-weight: bold;
        }

        .swiper-button-next:hover, .swiper-button-prev:hover {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            transform: scale(1.1);
            border-color: transparent;
        }

        .swiper-pagination-bullet {
            background: white;
            opacity: 0.5;
            width: 12px;
            height: 12px;
            transition: all 0.3s;
        }

        .swiper-pagination-bullet-active {
            background: #ff8e53;
            opacity: 1;
            width: 30px;
            border-radius: 6px;
        }

        /* CONTAINER */
        .container-custom {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 5%;
        }

        /* REKOMENDASI SECTION PREMIUM */
        .rekomendasi-section {
            text-align: center;
            margin-bottom: 70px;
            scroll-margin-top: 80px;
        }

        .rekomendasi-section h2 {
            font-size: 48px;
            font-weight: 800;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 20px;
            position: relative;
            display: inline-block;
            letter-spacing: -1px;
        }

        .rekomendasi-desc {
            color: #888;
            margin-bottom: 40px;
            font-size: 16px;
        }

        /* Buku Grid Premium */
        .buku-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 25px;
            margin-bottom: 40px;
        }

        .buku-card {
            background: #1a1a1a;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            cursor: pointer;
            position: relative;
            border: 1px solid rgba(255, 107, 107, 0.1);
        }

        .buku-card:before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            opacity: 0;
            transition: opacity 0.4s;
            z-index: 1;
            border-radius: 20px;
        }

        .buku-card:hover:before {
            opacity: 0.1;
        }

        .buku-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 40px rgba(255, 107, 107, 0.2);
            border-color: rgba(255, 107, 107, 0.3);
        }

        .buku-image {
            height: 220px;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
            overflow: hidden;
            position: relative;
        }

        .buku-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s;
        }

        .buku-card:hover .buku-image img {
            transform: scale(1.1);
        }

        .buku-info {
            padding: 16px;
            background: #1a1a1a;
            position: relative;
            z-index: 2;
        }

        .buku-judul {
            font-size: 14px;
            font-weight: 700;
            color: white;
            margin-bottom: 6px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .buku-penulis {
            font-size: 12px;
            color: #888;
            margin-bottom: 8px;
        }

        .buku-harga {
            font-size: 16px;
            font-weight: 800;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .btn-lihat-semua {
            text-align: center;
            margin-top: 20px;
        }

        .btn-lihat-semua a {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            padding: 14px 40px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            transition: all 0.3s;
            display: inline-block;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
            letter-spacing: 0.5px;
        }

        .btn-lihat-semua a:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(255, 107, 107, 0.4);
        }

        /* Kategori Section Premium */
        .kategori-section {
            text-align: center;
            margin-bottom: 70px;
            scroll-margin-top: 80px;
        }

        .kategori-section h2 {
            font-size: 48px;
            font-weight: 800;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 20px;
            position: relative;
            display: inline-block;
            letter-spacing: -1px;
        }

        .kategori-desc {
            color: #888;
            margin-bottom: 40px;
            font-size: 16px;
        }

        .kategori-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            max-width: 900px;
            margin: 0 auto;
        }

        .kategori-item {
            background: #1a1a1a;
            padding: 35px 20px;
            text-align: center;
            border-radius: 20px;
            transition: all 0.4s;
            cursor: pointer;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            text-decoration: none;
            display: block;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 107, 107, 0.1);
        }

        .kategori-item:before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            transition: left 0.4s;
            z-index: 0;
        }

        .kategori-item:hover:before {
            left: 0;
        }

        .kategori-item i, .kategori-item span {
            position: relative;
            z-index: 1;
            transition: all 0.3s;
        }

        .kategori-item i {
            font-size: 52px;
            margin-bottom: 15px;
            display: block;
            color: #ff8e53;
        }

        .kategori-item:hover i {
            color: white;
            transform: scale(1.1);
        }

        .kategori-item span {
            font-size: 18px;
            font-weight: 700;
            color: white;
        }

        .kategori-item:hover span {
            color: white;
        }

        /* HASIL KATEGORI PREMIUM */
        .hasil-kategori {
            margin: 40px 0 60px 0;
            padding: 30px;
            background: #1a1a1a;
            border-radius: 30px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            scroll-margin-top: 80px;
            border: 1px solid rgba(255, 107, 107, 0.1);
        }

        .hasil-kategori-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid rgba(255, 107, 107, 0.2);
            flex-wrap: wrap;
            gap: 15px;
        }

        .hasil-kategori-title {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .hasil-kategori-title i {
            font-size: 36px;
            color: white;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            padding: 15px;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }

        .hasil-kategori-title h3 {
            font-size: 28px;
            font-weight: 800;
            color: white;
            margin: 0;
        }

        .hasil-kategori-title .total-buku {
            font-size: 14px;
            color: #ff8e53;
            background: rgba(255, 107, 107, 0.1);
            padding: 6px 15px;
            border-radius: 20px;
            margin-left: 12px;
            font-weight: 600;
        }

        .back-home-btn {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            padding: 12px 28px;
            border-radius: 50px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }

        .back-home-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 107, 107, 0.4);
            color: white;
        }

        .empty-kategori {
            text-align: center;
            padding: 80px 20px;
        }

        .empty-kategori i {
            font-size: 80px;
            color: #333;
            margin-bottom: 25px;
        }

        .empty-kategori h4 {
            font-size: 24px;
            color: white;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .empty-kategori p {
            color: #888;
            margin-bottom: 25px;
        }

        .empty-kategori a {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            padding: 12px 32px;
            border-radius: 50px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-block;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }

        .empty-kategori a:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 107, 107, 0.4);
        }

        /* Pagination Premium */
        .pagination-kategori {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-top: 40px;
            margin-bottom: 20px;
        }

        .pagination-kategori a, .pagination-kategori span {
            padding: 10px 18px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .pagination-kategori a {
            background: #1a1a1a;
            color: #e0e0e0;
            border: 1px solid rgba(255, 107, 107, 0.2);
        }

        .pagination-kategori a:hover {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            border-color: transparent;
            transform: translateY(-2px);
        }

        .pagination-kategori .active {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }

        .pagination-kategori .disabled {
            background: #2a2a2a;
            color: #666;
            cursor: not-allowed;
        }

        /* FOOTER PREMIUM */
        .footer {
            background: #0a0a0a;
            color: #888;
            padding: 60px 5% 30px;
            margin-top: 60px;
            scroll-margin-top: 20px;
            position: relative;
            border-top: 1px solid rgba(255, 107, 107, 0.2);
        }

        .footer:before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
        }

        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 60px;
            margin-bottom: 40px;
        }

        .footer-section h4 {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 20px;
            margin-bottom: 20px;
            font-weight: 700;
            position: relative;
            display: inline-block;
        }

        .footer-section h4:after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 50px;
            height: 3px;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            border-radius: 2px;
        }

        .footer-section p {
            font-size: 14px;
            line-height: 1.8;
            color: #888;
            margin-bottom: 12px;
        }

        .contact-info p {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }

        .contact-info i {
            font-size: 18px;
            width: 24px;
            color: #ff8e53;
        }

        .copyright {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 13px;
            max-width: 1200px;
            margin: 0 auto;
            color: #666;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        @media (max-width: 1100px) {
            .buku-grid { grid-template-columns: repeat(4, 1fr); }
            .nav-center { gap: 1.5rem; margin-left: 2rem; }
            .nav-right { gap: 1rem; padding-left: 1rem; }
            .hero-carousel { width: 95%; }
            .swiper { height: 450px; }
        }

        @media (max-width: 900px) {
            .nav-container { 
                flex-direction: column; 
                gap: 15px;
            }
            .nav-center { 
                margin-left: 0;
                justify-content: center;
            }
            .nav-right { 
                margin-left: 0;
                justify-content: center;
                padding-left: 0;
            }
            .buku-grid { grid-template-columns: repeat(3, 1fr); }
            .kategori-grid { 
                grid-template-columns: repeat(2, 1fr);
                max-width: 600px;
            }
            .hero-carousel { margin: 20px auto 40px; }
            .swiper { height: 380px; }
            .slide-content h1 { font-size: 36px; }
            .hasil-kategori-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .footer-container {
                grid-template-columns: 1fr;
                gap: 40px;
                text-align: center;
            }
            .footer-section h4:after {
                left: 50%;
                transform: translateX(-50%);
            }
            .contact-info p {
                justify-content: center;
            }
        }

        @media (max-width: 600px) {
            .buku-grid { grid-template-columns: repeat(2, 1fr); }
            .kategori-grid { 
                grid-template-columns: 1fr;
                max-width: 300px;
            }
            .hero-carousel { margin: 15px auto 30px; }
            .swiper { height: 280px; }
            .slide-content h1 { font-size: 28px; }
            .slide-content p { font-size: 14px; }
            .nav-center { flex-wrap: wrap; gap: 1rem; }
            .nav-right { flex-wrap: wrap; gap: 0.8rem; }
            .search-form input { width: 140px; }
            .pagination-kategori a, .pagination-kategori span {
                padding: 6px 12px;
                font-size: 12px;
            }
            .hasil-kategori {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="nav-container">
        <div class="nav-left">
            <a href="index.php" class="logo">BookStore</a>
        </div>
        
        <div class="nav-center">
            <a href="index.php" class="nav-link-home">Beranda</a>
            <a href="#rekomendasi" class="nav-link-scroll">Rekomendasi</a>
            <a href="#kategori" class="nav-link-scroll">Kategori</a>
            <a href="#footer" class="nav-link-scroll">Kontak</a>
        </div>
        
        <div class="nav-right">
            
            <?php if(isset($_SESSION['user_id'])): ?>
                <div class="profile-dropdown" id="profileDropdown">
                    <div class="avatar">
                        <?= strtoupper(substr($userName, 0, 1)) ?>
                    </div>
                    <div class="dropdown-menu-profile">
                        <div class="dropdown-header">
                            <div class="user-name"><?= htmlspecialchars($userName) ?></div>
                            <div class="user-email"><?= htmlspecialchars($userEmail) ?></div>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a href="user/profile_user.php" class="dropdown-item-custom">
                            <i class="bi bi-person-circle"></i> Profil Saya
                        </a>
                        <a href="user/keranjang_check_out.php" class="dropdown-item-custom">
                            <i class="bi bi-cart-fill"></i> Keranjang 
                            <?php if($cartTotal > 0): ?>
                                <span style="background:linear-gradient(135deg, #ff6b6b, #ff8e53); color:white; padding:2px 8px; border-radius:20px; margin-left:auto;"><?= $cartTotal ?></span>
                            <?php endif; ?>
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="auth/logout_user.php" class="dropdown-item-custom logout-item">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <a href="auth/register_user.php" class="btn-register">Registrasi</a>
                <div class="dropdown-login">
                    <span class="btn-login-dropdown">Login <i class="bi bi-chevron-down"></i></span>
                    <div class="dropdown-login-content">
                        <a href="auth/login_user.php"><i class="bi bi-person me-2"></i> Login User</a>
                        <a href="auth/login_admin.php"><i class="bi bi-shield-lock-fill me-2"></i> Login Admin</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- HERO CAROUSEL SLIDER - ROUNDED CORNERS WITH NAVIGATION -->
<div class="hero-carousel">
    <div class="swiper heroSwiper">
        <div class="swiper-wrapper">
            <div class="swiper-slide" style="background-image: url('https://images.unsplash.com/photo-1495446815901-a7297e633e8d?w=1600'); background-size: cover; background-position: center;">
                <div class="slide-overlay">
                    <div class="slide-content">
                        <h1 data-aos="fade-up">Selamat Datang di BookStore</h1>
                        <p data-aos="fade-up" data-aos-delay="100">Temukan ribuan koleksi buku terbaik dari berbagai genre</p>
                    </div>
                </div>
            </div>
            <div class="swiper-slide" style="background-image: url('https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?w=1600'); background-size: cover; background-position: center;">
                <div class="slide-overlay">
                    <div class="slide-content">
                        <h1 data-aos="fade-up">Baca, Belajar, Tumbuh</h1>
                        <p data-aos="fade-up" data-aos-delay="100">Dapatkan inspirasi baru dari setiap halaman buku</p>
                    </div>
                </div>
            </div>
            <div class="swiper-slide" style="background-image: url('https://images.unsplash.com/photo-1507842217343-583bb7270b66?w=1600'); background-size: cover; background-position: center;">
                <div class="slide-overlay">
                    <div class="slide-content">
                        <h1 data-aos="fade-up">Diskon Spesial!</h1>
                        <p data-aos="fade-up" data-aos-delay="100">Dapatkan promo menarik untuk pembelian pertama</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
        <div class="swiper-pagination"></div>
    </div>
</div>

<div class="container-custom">
    
    <!-- REKOMENDASI SECTION -->
    <div id="rekomendasi" class="rekomendasi-section" data-aos="fade-up">
        <h2>Rekomendasi</h2>
        <p class="rekomendasi-desc">Buku pilihan terbaik untuk Anda</p>
        
        <?php if(count($buku_rekomendasi) > 0): ?>
        <div class="buku-grid">
            <?php foreach($buku_rekomendasi as $buku): ?>
            <div class="buku-card" onclick="window.location.href='user/detail_buku_user.php?id=<?= $buku['id_buku'] ?>'" data-aos="zoom-in" data-aos-delay="100">
                <div class="buku-image">
                    <?php if(!empty($buku['gambar']) && file_exists('uploads/' . $buku['gambar'])): ?>
                        <img src="uploads/<?= $buku['gambar'] ?>" alt="<?= htmlspecialchars($buku['judul']) ?>">
                    <?php else: ?>
                        <i class="bi bi-journal-bookmark-fill"></i>
                    <?php endif; ?>
                </div>
                <div class="buku-info">
                    <div class="buku-judul"><?= htmlspecialchars(substr($buku['judul'], 0, 25)) ?></div>
                    <div class="buku-penulis"><?= htmlspecialchars($buku['penulis'] ?? 'Unknown') ?></div>
                    <div class="buku-harga">Rp <?= number_format($buku['harga'], 0, ',', '.') ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="btn-lihat-semua">
            <a href="user/dashboard_user.php?rekomendasi=1">Lihat Selengkapnya →</a>
        </div>
        <?php else: ?>
            <p style="text-align:center; color:#888;">Belum ada buku rekomendasi.</p>
        <?php endif; ?>
    </div>

    <!-- KATEGORI SECTION (hanya tampil jika tidak ada kategori yang dipilih) -->
    <?php if($kategori_terpilih == 0): ?>
    <div id="kategori" class="kategori-section" data-aos="fade-up">
        <h2>Kategori Buku</h2>
        <p class="kategori-desc">Temukan buku berdasarkan kategori</p>
        <div class="kategori-grid">
            <?php foreach($kategori as $kat): ?>
            <a href="?kategori=<?= $kat['id_kategori'] ?>" class="kategori-item" id="kategori-<?= $kat['id_kategori'] ?>" data-aos="flip-left" data-aos-delay="100">
                <i class="bi bi-book-half"></i>
                <span><?= htmlspecialchars($kat['nama_kategori']) ?></span>
            </a>
            <?php endforeach; ?>
            
            <?php if(count($kategori) < 3): ?>
                <?php for($i = count($kategori); $i < 3; $i++): ?>
                <div class="kategori-item" onclick="window.location.href='user/dashboard_user.php'" data-aos="flip-left" data-aos-delay="100">
                    <i class="bi bi-journal-bookmark-fill"></i>
                    <span>Lihat Semua</span>
                </div>
                <?php endfor; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- HASIL BUKU BERDASARKAN KATEGORI -->
    <?php if($kategori_terpilih > 0): ?>
    <div id="hasil-kategori" class="hasil-kategori" data-aos="fade-up">
        <div class="hasil-kategori-header">
            <div class="hasil-kategori-title">
                <i class="bi bi-book-half"></i>
                <div>
                    <h3>Kategori: <?= htmlspecialchars($nama_kategori_terpilih) ?></h3>
                </div>
                <span class="total-buku"><?= $total_buku_kategori ?> buku</span>
            </div>
            <a href="index.php" class="back-home-btn">
                <i class="bi bi-arrow-left"></i> Kembali ke Beranda
            </a>
        </div>
        
        <?php if(count($buku_per_kategori) > 0): ?>
            <div class="buku-grid">
                <?php foreach($buku_per_kategori as $buku): ?>
                <div class="buku-card" onclick="window.location.href='user/detail_buku_user.php?id=<?= $buku['id_buku'] ?>'" data-aos="zoom-in">
                    <div class="buku-image">
                        <?php if(!empty($buku['gambar']) && file_exists('uploads/' . $buku['gambar'])): ?>
                            <img src="uploads/<?= $buku['gambar'] ?>" alt="<?= htmlspecialchars($buku['judul']) ?>">
                        <?php else: ?>
                            <i class="bi bi-journal-bookmark-fill"></i>
                        <?php endif; ?>
                    </div>
                    <div class="buku-info">
                        <div class="buku-judul"><?= htmlspecialchars(substr($buku['judul'], 0, 25)) ?></div>
                        <div class="buku-penulis"><?= htmlspecialchars($buku['penulis'] ?? 'Unknown') ?></div>
                        <div class="buku-harga">Rp <?= number_format($buku['harga'], 0, ',', '.') ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <?php if($total_pages_kategori > 1): ?>
            <div class="pagination-kategori">
                <?php if($page_kategori > 1): ?>
                    <a href="?kategori=<?= $kategori_terpilih ?>&page_kategori=<?= $page_kategori - 1 ?>#hasil-kategori">&laquo; Sebelumnya</a>
                <?php else: ?>
                    <span class="disabled">&laquo; Sebelumnya</span>
                <?php endif; ?>
                
                <?php for($i = 1; $i <= $total_pages_kategori; $i++): ?>
                    <?php if($i == $page_kategori): ?>
                        <span class="active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?kategori=<?= $kategori_terpilih ?>&page_kategori=<?= $i ?>#hasil-kategori"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if($page_kategori < $total_pages_kategori): ?>
                    <a href="?kategori=<?= $kategori_terpilih ?>&page_kategori=<?= $page_kategori + 1 ?>#hasil-kategori">Selanjutnya &raquo;</a>
                <?php else: ?>
                    <span class="disabled">Selanjutnya &raquo;</span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="empty-kategori">
                <i class="bi bi-emoji-frown"></i>
                <h4>Belum Ada Buku</h4>
                <p>Maaf, untuk kategori <strong><?= htmlspecialchars($nama_kategori_terpilih) ?></strong> belum tersedia buku.</p>
                <a href="index.php">Kembali ke Beranda</a>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</div>

<!-- FOOTER -->
<footer class="footer" id="footer">
    <div class="footer-container">
        <div class="footer-section" data-aos="fade-up">
            <h4>📚 BookStore Empire</h4>
            <p>BookStore Empire adalah toko buku online unggulan yang berfokus pada penyediaan buku berkualitas, inovasi digital, dan pengembangan minat baca masyarakat. Terpercaya sejak 2024.</p>
        </div>
        
        <div class="footer-section" data-aos="fade-up" data-aos-delay="100">
            <h4>Kontak Kami</h4>
            <div class="contact-info">
                <p><i class="bi bi-geo-alt-fill"></i> Jl. Nusantara Raya No.9, Jakarta Pusat</p>
                <p><i class="bi bi-telephone-fill"></i> +62 812 3456 7890</p>
                <p><i class="bi bi-envelope-fill"></i> cs@bookstore.com</p>
                <p><i class="bi bi-clock-fill"></i> Senin - Jumat, 08.00 - 17.00</p>
            </div>
        </div>
    </div>
    
    <div class="copyright">
        &copy; 2024 BookStore Empire. All rights reserved.
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
// Initialize AOS
AOS.init({
    duration: 1000,
    once: true,
    offset: 100
});

// Initialize Swiper Carousel with rounded corners
const swiper = new Swiper('.heroSwiper', {
    loop: true,
    autoplay: {
        delay: 4000,
        disableOnInteraction: false,
    },
    navigation: {
        nextEl: '.swiper-button-next',
        prevEl: '.swiper-button-prev',
    },
    pagination: {
        el: '.swiper-pagination',
        clickable: true,
    },
    effect: 'fade',
    fadeEffect: {
        crossFade: true
    }
});

// Smooth scroll untuk semua anchor link
document.querySelectorAll('.nav-link-scroll, a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        const href = this.getAttribute('href');
        
        if (!href || href === '#' || href === 'index.php') {
            return;
        }
        
        if (href.startsWith('#')) {
            e.preventDefault();
            const targetId = href.substring(1);
            const targetElement = document.getElementById(targetId);
            
            if (targetElement) {
                const offset = 80;
                const elementPosition = targetElement.getBoundingClientRect().top;
                const offsetPosition = elementPosition + window.pageYOffset - offset;
                
                window.scrollTo({
                    top: offsetPosition,
                    behavior: 'smooth'
                });
            }
        }
    });
});

// Handle untuk link Beranda
const homeLink = document.querySelector('.nav-link-home');
if (homeLink) {
    homeLink.addEventListener('click', function(e) {
        if (window.location.search.includes('kategori')) {
            e.preventDefault();
            window.location.href = 'index.php';
        }
    });
}

// Dropdown profile toggle
const profileDropdown = document.getElementById('profileDropdown');
if (profileDropdown) {
    profileDropdown.addEventListener('click', function(e) {
        e.stopPropagation();
        this.classList.toggle('active');
    });
}

document.addEventListener('click', function() {
    if (profileDropdown) {
        profileDropdown.classList.remove('active');
    }
});

// Scroll ke hasil kategori jika ada parameter kategori di URL
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const kategoriParam = urlParams.get('kategori');
    
    if (kategoriParam && kategoriParam !== '0') {
        const hasilKategori = document.getElementById('hasil-kategori');
        if (hasilKategori) {
            setTimeout(() => {
                const offset = 80;
                const elementPosition = hasilKategori.getBoundingClientRect().top;
                const offsetPosition = elementPosition + window.pageYOffset - offset;
                window.scrollTo({
                    top: offsetPosition,
                    behavior: 'smooth'
                });
            }, 300);
        }
    }
});

// Add hover effect for buku cards
document.querySelectorAll('.buku-card').forEach(card => {
    card.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-10px) scale(1.02)';
    });
    card.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0) scale(1)';
    });
});
</script>

</body>
</html>