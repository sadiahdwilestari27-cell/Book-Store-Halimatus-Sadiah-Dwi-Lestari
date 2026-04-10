<?php
session_start();
include "../koneksi.php";

// Cek apakah user BELUM login
if (!isset($_SESSION['user_login'])) {
    header("Location: ../auth/login_user.php");
    exit();
}

$nama = $_SESSION['nama'];
$email = $_SESSION['email'];
$id_user = $_SESSION['id_user'];

// Pagination
$limit = 8;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search
$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';

// Query buku dengan pencarian
if (!empty($search)) {
    $buku_query = mysqli_query($koneksi, "SELECT b.*, k.nama_kategori, b.is_rekomendasi 
                                          FROM buku b 
                                          LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
                                          WHERE b.judul LIKE '%$search%' 
                                          OR b.penulis LIKE '%$search%'
                                          OR k.nama_kategori LIKE '%$search%'
                                          ORDER BY b.id_buku DESC 
                                          LIMIT $offset, $limit");
    
    $total_query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM buku b 
                                           LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
                                           WHERE b.judul LIKE '%$search%' 
                                           OR b.penulis LIKE '%$search%'
                                           OR k.nama_kategori LIKE '%$search%'");
} else {
    $buku_query = mysqli_query($koneksi, "SELECT b.*, k.nama_kategori, b.is_rekomendasi 
                                          FROM buku b 
                                          LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
                                          ORDER BY b.id_buku DESC 
                                          LIMIT $offset, $limit");
    $total_query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM buku");
}

$total_data = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total_data / $limit);

// Proses tambah ke keranjang via AJAX (langsung jumlah 1)
if (isset($_POST['add_to_cart_ajax'])) {
    $id_buku = (int)$_POST['id_buku'];
    $jumlah = 1; // Langsung jumlah 1
    
    $cek_stok = mysqli_query($koneksi, "SELECT stok, judul FROM buku WHERE id_buku = $id_buku");
    $stok_data = mysqli_fetch_assoc($cek_stok);
    
    if (!$stok_data || $stok_data['stok'] <= 0) {
        echo json_encode(['success' => false, 'message' => 'Maaf, stok buku sedang kosong!']);
        exit();
    }
    
    $check_cart = mysqli_query($koneksi, "SELECT * FROM cart WHERE id_user = $id_user AND id_buku = $id_buku AND status = 'aktif'");
    
    if (mysqli_num_rows($check_cart) > 0) {
        $cart = mysqli_fetch_assoc($check_cart);
        $new_jumlah = $cart['jumlah'] + 1;
        
        if ($new_jumlah > $stok_data['stok']) {
            echo json_encode(['success' => false, 'message' => 'Jumlah melebihi stok yang tersedia (Stok: ' . $stok_data['stok'] . ')']);
            exit();
        }
        
        mysqli_query($koneksi, "UPDATE cart SET jumlah = $new_jumlah WHERE id_user = $id_user AND id_buku = $id_buku AND status = 'aktif'");
        echo json_encode(['success' => true, 'message' => 'Jumlah buku berhasil diperbarui di keranjang!', 'judul' => $stok_data['judul']]);
    } else {
        mysqli_query($koneksi, "INSERT INTO cart (id_user, id_buku, jumlah, status) VALUES ($id_user, $id_buku, 1, 'aktif')");
        echo json_encode(['success' => true, 'message' => 'Buku berhasil ditambahkan ke keranjang!', 'judul' => $stok_data['judul']]);
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard User - BookStore Empire</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
            position: relative;
        }

        /* BACKGROUND IMAGE */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('../assets/background.png') center/cover no-repeat;
            opacity: 0.12;
            pointer-events: none;
            z-index: 0;
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 250px;
            min-height: 100vh;
            position: relative;
            z-index: 1;
        }

        /* TOP NAVBAR */
        .top-navbar {
            background: rgba(26, 26, 26, 0.95);
            backdrop-filter: blur(12px);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
            position: sticky;
            top: 0;
            z-index: 99;
            border-bottom: 1px solid rgba(255,107,107,0.2);
            animation: slideDown 0.5s ease-out;
        }

        @keyframes slideDown {
            from { transform: translateY(-100%); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .nav-greeting h4 {
            font-size: 18px;
            font-weight: 700;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0;
        }

        .nav-greeting p {
            font-size: 12px;
            color: #a0aec0;
            margin: 0;
        }

        .nav-profile {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .nav-profile .date-time {
            text-align: right;
        }

        .nav-profile .date-time .time {
            font-size: 14px;
            font-weight: 600;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .nav-profile .date-time .date {
            font-size: 11px;
            color: #a0aec0;
        }

        .nav-profile .avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
            cursor: pointer;
            position: relative;
            box-shadow: 0 4px 15px rgba(255,107,107,0.3);
            transition: all 0.3s ease;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { box-shadow: 0 4px 15px rgba(255,107,107,0.3); }
            50% { box-shadow: 0 4px 25px rgba(255,107,107,0.6); }
        }

        .nav-profile .avatar:hover {
            transform: scale(1.05);
        }

        /* Dropdown Menu Profile */
        .profile-dropdown {
            position: relative;
        }
        
        .dropdown-menu-profile {
            position: absolute;
            top: 55px;
            right: 0;
            background: #1a1a1a;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            width: 260px;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            z-index: 1000;
            border: 1px solid rgba(255,107,107,0.2);
        }
        
        .profile-dropdown.active .dropdown-menu-profile {
            opacity: 1;
            visibility: visible;
            transform: translateY(10px);
        }
        
        .dropdown-header {
            padding: 16px;
            border-bottom: 1px solid rgba(255,107,107,0.2);
        }
        
        .dropdown-header .user-name {
            font-weight: 700;
            color: white;
            font-size: 14px;
        }
        
        .dropdown-header .user-email {
            font-size: 12px;
            color: #a0aec0;
            word-break: break-all;
        }
        
        .dropdown-item-custom {
            padding: 12px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #e0e0e0;
            text-decoration: none;
            transition: 0.3s;
            font-size: 14px;
        }
        
        .dropdown-item-custom:hover {
            background: rgba(255,107,107,0.1);
            color: #ff8e53;
        }
        
        .dropdown-item-custom i {
            width: 20px;
            color: #ff8e53;
        }
        
        .dropdown-divider {
            height: 1px;
            background: rgba(255,107,107,0.2);
            margin: 5px 0;
        }
        
        .logout-item {
            color: #ff6b6b;
        }
        
        .logout-item i {
            color: #ff6b6b;
        }

        .content-wrapper {
            padding: 25px 30px;
        }

        /* PAGE HEADER */
        .page-header {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            border-radius: 24px;
            padding: 20px 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.6s ease-out;
        }

        .page-header::before {
            content: '📚';
            position: absolute;
            font-size: 100px;
            opacity: 0.08;
            right: -20px;
            bottom: -30px;
            pointer-events: none;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .header-title h2 {
            font-size: 20px;
            font-weight: 700;
            color: white;
            margin: 0;
        }

        .header-title p {
            font-size: 12px;
            color: rgba(255,255,255,0.8);
            margin: 5px 0 0;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .search-box {
            display: flex;
            gap: 10px;
        }

        .search-box input {
            padding: 10px 15px;
            border: none;
            border-radius: 50px;
            font-size: 13px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            outline: none;
            width: 250px;
            background: rgba(255,255,255,0.95);
            transition: all 0.3s;
        }

        .search-box input:focus {
            background: white;
            box-shadow: 0 0 0 3px rgba(255,255,255,0.3);
            transform: scale(1.02);
        }

        .search-box button {
            background: white;
            border: none;
            padding: 0 18px;
            border-radius: 50px;
            color: #ff6b6b;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s;
        }

        .search-box button:hover {
            background: #f0f0f0;
            transform: translateY(-2px);
        }

        .btn-cart {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
            padding: 10px 22px;
            border-radius: 50px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            white-space: nowrap;
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(34,197,94,0.3);
        }

        .btn-cart:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(34,197,94,0.4);
            color: white;
        }

        .btn-reset {
            background: rgba(255,255,255,0.2);
            border: 1px solid rgba(255,255,255,0.3);
            padding: 0 18px;
            border-radius: 50px;
            color: white;
            font-weight: 500;
            font-size: 13px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            transition: all 0.3s;
            height: 42px;
        }

        .btn-reset:hover {
            background: rgba(255,255,255,0.3);
            color: white;
            transform: translateY(-2px);
        }

        /* Buku Grid */
        .buku-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .buku-card {
            background: rgba(26, 26, 26, 0.95);
            backdrop-filter: blur(5px);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            border: 1px solid rgba(255,107,107,0.1);
            animation: fadeInScale 0.5s ease-out backwards;
            animation-delay: calc(var(--i, 0) * 0.05s);
        }

        @keyframes fadeInScale {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }

        .buku-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 20px 35px rgba(255,107,107,0.25);
            border-color: rgba(255,107,107,0.4);
        }

        .badge-rekomendasi {
            position: absolute;
            top: 10px;
            left: 10px;
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 700;
            z-index: 10;
            display: flex;
            align-items: center;
            gap: 4px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            animation: shimmer 2s infinite;
        }

        @keyframes shimmer {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.8; }
        }

        .buku-image {
            height: 180px;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 42px;
            overflow: hidden;
            position: relative;
        }

        .buku-image::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .buku-card:hover .buku-image::after {
            left: 100%;
        }

        .buku-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s;
        }

        .buku-card:hover .buku-image img {
            transform: scale(1.08);
        }

        .buku-info {
            padding: 15px;
        }

        .buku-judul {
            font-size: 14px;
            font-weight: 700;
            color: white;
            margin-bottom: 5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .buku-penulis {
            font-size: 11px;
            color: #a0aec0;
            margin-bottom: 6px;
        }

        .buku-kategori {
            font-size: 10px;
            background: rgba(255,107,107,0.1);
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            color: #ff8e53;
            margin-bottom: 8px;
        }

        .buku-harga {
            font-size: 15px;
            font-weight: 700;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }

        .buku-stok {
            font-size: 11px;
            color: #a0aec0;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .stok-tersedia {
            color: #22c55e;
            font-weight: 600;
        }

        .stok-habis {
            color: #ff6b6b;
            font-weight: 600;
        }

        .btn-detail {
            width: 100%;
            background: rgba(255,107,107,0.1);
            color: #ff8e53;
            border: 1px solid rgba(255,107,107,0.3);
            padding: 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 10px;
            transition: 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-detail:hover {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            border-color: transparent;
        }

        .btn-add-cart {
            width: 100%;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            border: none;
            padding: 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s;
            cursor: pointer;
        }

        .btn-add-cart:hover {
            background: linear-gradient(135deg, #ff8e53, #ff6b6b);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255,107,107,0.4);
        }

        .btn-add-cart:disabled {
            background: #2a2a2a;
            cursor: not-allowed;
            transform: none;
            color: #666;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 20px;
            margin-bottom: 20px;
        }

        .pagination a, .pagination span {
            padding: 8px 14px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .pagination a {
            background: #1a1a1a;
            color: #e0e0e0;
            border: 1px solid rgba(255,107,107,0.2);
        }

        .pagination a:hover {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            border-color: transparent;
            transform: translateY(-2px);
        }

        .pagination .active {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            border: none;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: #1a1a1a;
            border-radius: 20px;
            border: 1px solid rgba(255,107,107,0.1);
            animation: fadeInUp 0.5s ease-out;
        }

        .empty-state i {
            font-size: 64px;
            color: #ff8e53;
            margin-bottom: 15px;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .empty-state h5 {
            font-size: 18px;
            color: white;
            margin-bottom: 8px;
        }

        .empty-state p {
            color: #a0aec0;
        }

        /* FLOATING ANIMATION FOR DECORATION */
        .floating-books {
            position: fixed;
            bottom: 20px;
            right: 20px;
            font-size: 50px;
            opacity: 0.06;
            pointer-events: none;
            z-index: 0;
            animation: float 6s ease-in-out infinite;
        }

        .floating-books-left {
            position: fixed;
            bottom: 20px;
            left: 270px;
            font-size: 40px;
            opacity: 0.06;
            pointer-events: none;
            z-index: 0;
            animation: float 5s ease-in-out infinite reverse;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        @media (max-width: 1200px) {
            .buku-grid { grid-template-columns: repeat(3, 1fr); }
        }

        @media (max-width: 992px) {
            .buku-grid { grid-template-columns: repeat(2, 1fr); }
            .main-content { margin-left: 70px; }
            .page-header { flex-direction: column; align-items: flex-start; }
            .header-actions { width: 100%; flex-direction: column; }
            .search-box { width: 100%; }
            .search-box input { flex: 1; width: auto; }
            .btn-cart { width: 100%; justify-content: center; }
            .floating-books-left { left: 90px; }
        }

        @media (max-width: 576px) {
            .buku-grid { grid-template-columns: 1fr; }
            .content-wrapper { padding: 15px; }
            .nav-greeting p { display: none; }
            .floating-books, .floating-books-left { display: none; }
        }
    </style>
</head>
<body>

<!-- FLOATING DECORATION -->
<div class="floating-books">📚</div>
<div class="floating-books-left">📖</div>

<!-- INCLUDE SIDEBAR USER -->
<?php include 'sidebar_user.php'; ?>

<!-- MAIN CONTENT -->
<div class="main-content">
    <div class="top-navbar">
        <div class="nav-greeting">
            <h4>📚 Bookstore, User Panel</h4>
            <p>Jelajahi koleksi buku favorit Anda di sini</p>
        </div>
        <div class="nav-profile">
            <div class="date-time">
                <div class="time" id="navTime">--:--</div>
                <div class="date" id="navDate">--</div>
            </div>
            <div class="profile-dropdown" id="profileDropdown">
                <div class="avatar">
                    <?= strtoupper(substr($nama, 0, 1)) ?>
                </div>
                <div class="dropdown-menu-profile">
                    <div class="dropdown-header">
                        <div class="user-name"><?= htmlspecialchars($nama) ?></div>
                        <div class="user-email"><?= htmlspecialchars($email) ?></div>
                    </div>
                    <div class="dropdown-divider"></div>
                    <a href="profile_user.php" class="dropdown-item-custom">
                        <i class="bi bi-person-circle"></i> Profil Saya
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="content-wrapper">
        
        <div class="page-header">
            <div class="header-title">
                <h2><i class="bi bi-journal-bookmark-fill me-2"></i> Koleksi Buku</h2>
                <p>Lihat semua koleksi buku yang tersedia di toko kami</p>
            </div>
            <div class="header-actions">
                <form method="GET" action="" class="search-box">
                    <input type="text" name="search" placeholder="Cari buku..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit"><i class="bi bi-search me-1"></i> Cari</button>
                    <?php if (!empty($search)): ?>
                        <a href="dashboard_user.php" class="btn-reset"><i class="bi bi-x-lg me-1"></i> Reset</a>
                    <?php endif; ?>
                </form>
                <a href="keranjang_check_out.php" class="btn-cart">
                    <i class="bi bi-cart-fill"></i> Keranjang Saya
                </a>
            </div>
        </div>

        <?php if (mysqli_num_rows($buku_query) > 0): ?>
            <div class="buku-grid">
                <?php $index = 0; while($buku = mysqli_fetch_assoc($buku_query)): $index++; ?>
                    <div class="buku-card" style="--i: <?= $index ?>">
                        <?php if (isset($buku['is_rekomendasi']) && $buku['is_rekomendasi'] == 1): ?>
                        <div class="badge-rekomendasi">
                            <i class="bi bi-star-fill"></i> Rekomendasi
                        </div>
                        <?php endif; ?>
                        
                        <div class="buku-image">
                            <?php if (!empty($buku['gambar']) && file_exists("../uploads/" . $buku['gambar'])): ?>
                                <img src="../uploads/<?= $buku['gambar'] ?>" alt="<?= htmlspecialchars($buku['judul']) ?>">
                            <?php elseif (!empty($buku['gambar']) && file_exists("../auth/uploads/" . $buku['gambar'])): ?>
                                <img src="../auth/uploads/<?= $buku['gambar'] ?>" alt="<?= htmlspecialchars($buku['judul']) ?>">
                            <?php else: ?>
                                <i class="bi bi-journal-bookmark-fill"></i>
                            <?php endif; ?>
                        </div>
                        <div class="buku-info">
                            <div class="buku-judul" title="<?= htmlspecialchars($buku['judul']) ?>">
                                <?= htmlspecialchars(substr($buku['judul'], 0, 25)) . (strlen($buku['judul']) > 25 ? '...' : '') ?>
                            </div>
                            <div class="buku-penulis">
                                <i class="bi bi-person-fill"></i> <?= htmlspecialchars($buku['penulis'] ?? 'Unknown') ?>
                            </div>
                            <div class="buku-kategori">
                                <i class="bi bi-tag-fill"></i> <?= htmlspecialchars($buku['nama_kategori'] ?? 'Umum') ?>
                            </div>
                            <div class="buku-harga">
                                Rp <?= number_format($buku['harga'], 0, ',', '.') ?>
                            </div>
                            <div class="buku-stok">
                                <i class="bi bi-box-seam"></i> Stok: <?= $buku['stok'] ?>
                                <?php if ($buku['stok'] > 0): ?>
                                    <span class="stok-tersedia"><i class="bi bi-check-circle-fill"></i> Tersedia</span>
                                <?php else: ?>
                                    <span class="stok-habis"><i class="bi bi-x-circle-fill"></i> Habis</span>
                                <?php endif; ?>
                            </div>
                            
                            <a href="detail_buku_user.php?id=<?= $buku['id_buku'] ?>" class="btn-detail">
                                <i class="bi bi-eye-fill me-1"></i> Lihat Selengkapnya
                            </a>
                            
                            <?php if ($buku['stok'] > 0): ?>
                                <button type="button" class="btn-add-cart add-to-cart-btn" data-id="<?= $buku['id_buku'] ?>" data-judul="<?= htmlspecialchars($buku['judul']) ?>">
                                    <i class="bi bi-cart-plus-fill me-1"></i> Masuk Keranjang
                                </button>
                            <?php else: ?>
                                <button class="btn-add-cart" disabled>
                                    <i class="bi bi-cart-x-fill me-1"></i> Stok Habis
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>">&laquo; Sebelumnya</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>">Selanjutnya &raquo;</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-inbox-fill"></i>
                <h5>Belum Ada Buku</h5>
                <p class="text-muted">Maaf, buku yang Anda cari tidak tersedia</p>
            </div>
        <?php endif; ?>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Jam dan Tanggal Real-time
function updateNavClock() {
    const now = new Date();
    document.getElementById('navTime').innerText = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    document.getElementById('navDate').innerText = now.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
}
setInterval(updateNavClock, 1000);
updateNavClock();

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

// Fungsi confirm logout
function confirmLogout() {
    Swal.fire({
        title: 'Konfirmasi Logout',
        text: 'Apakah Anda yakin ingin keluar dari akun BookStore Anda?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#ff6b6b',
        cancelButtonColor: '#64748b',
        confirmButtonText: '<i class="bi bi-box-arrow-right me-1"></i> Ya, Logout',
        cancelButtonText: '<i class="bi bi-x-lg me-1"></i> Batal',
        background: '#1a1a1a',
        color: '#e0e0e0'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '../auth/logout_user.php?confirm=yes';
        }
    });
}

// ADD TO CART
document.querySelectorAll('.add-to-cart-btn').forEach(button => {
    button.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const id_buku = this.getAttribute('data-id');
        const judul = this.getAttribute('data-judul');
        
        Swal.fire({
            title: 'Tambah ke Keranjang',
            html: `Apakah Anda yakin ingin menambahkan buku <strong>"${judul}"</strong> ke keranjang?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#ff6b6b',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="bi bi-check-lg me-1"></i> Ya, Tambahkan',
            cancelButtonText: '<i class="bi bi-x-lg me-1"></i> Batal',
            background: '#1a1a1a',
            color: '#e0e0e0'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Memproses...',
                    text: 'Sedang menambahkan ke keranjang',
                    allowOutsideClick: false,
                    background: '#1a1a1a',
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'add_to_cart_ajax=1&id_buku=' + id_buku
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: data.message,
                            confirmButtonColor: '#ff6b6b',
                            confirmButtonText: '<i class="bi bi-check-lg me-1"></i> OK',
                            timer: 2000,
                            timerProgressBar: true,
                            background: '#1a1a1a',
                            color: '#e0e0e0'
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: data.message,
                            confirmButtonColor: '#ff6b6b',
                            confirmButtonText: 'OK',
                            background: '#1a1a1a',
                            color: '#e0e0e0'
                        });
                    }
                })
                .catch(error => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Terjadi kesalahan, silakan coba lagi',
                        confirmButtonColor: '#ff6b6b',
                        confirmButtonText: 'OK',
                        background: '#1a1a1a',
                        color: '#e0e0e0'
                    });
                });
            }
        });
    });
});
</script>

</body>
</html>