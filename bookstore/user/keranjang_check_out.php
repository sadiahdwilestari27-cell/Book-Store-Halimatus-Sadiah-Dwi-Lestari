<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['user_login'])) {
    header("Location: ../auth/login_user.php");
    exit();
}

$id_user = $_SESSION['id_user'];
$nama = $_SESSION['nama'];
$email = $_SESSION['email'];

// PENCARIAN
$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';

// UPDATE JUMLAH VIA AJAX
if (isset($_POST['update_quantity_ajax'])) {
    $id_cart = (int)$_POST['id_cart'];
    $jumlah = (int)$_POST['jumlah'];
    
    $cek = mysqli_query($koneksi, "SELECT c.id_buku, b.stok FROM cart c JOIN buku b ON c.id_buku = b.id_buku WHERE c.id_cart = $id_cart AND c.id_user = $id_user");
    $data = mysqli_fetch_assoc($cek);
    
    if ($jumlah > $data['stok']) {
        echo json_encode(['success' => false, 'message' => 'Jumlah melebihi stok! Maksimal ' . $data['stok']]);
        exit();
    }
    
    if ($jumlah < 1) {
        echo json_encode(['success' => false, 'message' => 'Jumlah minimal 1']);
        exit();
    }
    
    mysqli_query($koneksi, "UPDATE cart SET jumlah = $jumlah WHERE id_cart = $id_cart AND id_user = $id_user");
    
    $query = mysqli_query($koneksi, "SELECT c.jumlah, b.harga FROM cart c JOIN buku b ON c.id_buku = b.id_buku WHERE c.id_cart = $id_cart");
    $cart = mysqli_fetch_assoc($query);
    $total_item = $cart['jumlah'] * $cart['harga'];
    
    echo json_encode(['success' => true, 'total_item' => $total_item]);
    exit();
}

// HAPUS ITEM SATUAN
if (isset($_GET['hapus'])) {
    $id_cart = (int)$_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM cart WHERE id_cart = $id_cart AND id_user = $id_user");
    header("Location: keranjang_check_out.php" . (!empty($search) ? "?search=" . urlencode($search) : ""));
    exit();
}

// HAPUS BATCH
if (isset($_GET['hapus_batch'])) {
    $ids_batch = explode(',', $_GET['hapus_batch']);
    $ids_batch_clean = array_map('intval', $ids_batch);
    $ids_string = implode(',', $ids_batch_clean);
    mysqli_query($koneksi, "DELETE FROM cart WHERE id_cart IN ($ids_string) AND id_user = $id_user");
    header("Location: keranjang_check_out.php" . (!empty($search) ? "?search=" . urlencode($search) : ""));
    exit();
}

// AMBIL DATA KERANJANG dengan pencarian
if (!empty($search)) {
    $cart_query = mysqli_query($koneksi, "SELECT c.*, b.judul, b.harga, b.stok, b.gambar, b.penulis 
                                           FROM cart c 
                                           JOIN buku b ON c.id_buku = b.id_buku 
                                           WHERE c.id_user = $id_user AND c.status = 'aktif'
                                           AND (b.judul LIKE '%$search%' OR b.penulis LIKE '%$search%')");
} else {
    $cart_query = mysqli_query($koneksi, "SELECT c.*, b.judul, b.harga, b.stok, b.gambar, b.penulis 
                                           FROM cart c 
                                           JOIN buku b ON c.id_buku = b.id_buku 
                                           WHERE c.id_user = $id_user AND c.status = 'aktif'");
}
$cart_items = [];
while ($row = mysqli_fetch_assoc($cart_query)) {
    $row['total'] = $row['harga'] * $row['jumlah'];
    $cart_items[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Keranjang Belanja - BookStore Empire</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: linear-gradient(135deg, #0a0a0a, #141414); 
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
            animation: slowZoom 20s ease-in-out infinite alternate;
        }
        
        @keyframes slowZoom {
            0% { transform: scale(1); }
            100% { transform: scale(1.05); }
        }
        
        /* FLOATING ANIMATION FOR DECORATION */
        .floating-books {
            position: fixed;
            bottom: 20px;
            right: 20px;
            font-size: 60px;
            opacity: 0.08;
            pointer-events: none;
            z-index: 0;
            animation: float 6s ease-in-out infinite;
        }
        
        .floating-books-left {
            position: fixed;
            bottom: 20px;
            left: 270px;
            font-size: 50px;
            opacity: 0.08;
            pointer-events: none;
            z-index: 0;
            animation: float 5s ease-in-out infinite reverse;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-25px) rotate(5deg); }
        }
        
        .main-content { 
            margin-left: 250px; 
            min-height: 100vh; 
            position: relative;
            z-index: 1;
        }
        
        /* TOP NAVBAR PREMIUM */
        .top-navbar { 
            background: rgba(18,18,18,0.95); 
            backdrop-filter: blur(12px); 
            padding: 15px 30px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.4); 
            position: sticky; 
            top: 0; 
            z-index: 99; 
            border-bottom: 1px solid rgba(255,107,107,0.25);
            animation: slideDown 0.6s ease-out;
        }
        
        @keyframes slideDown {
            from { transform: translateY(-100%); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .nav-greeting h4 { 
            font-size: 18px; 
            font-weight: 700; 
            background: linear-gradient(135deg, #ff6b6b, #ff8e53, #ffb347); 
            -webkit-background-clip: text; 
            -webkit-text-fill-color: transparent; 
            margin: 0; 
        }
        .nav-greeting p { font-size: 12px; color: #888; margin: 0; }
        .nav-profile { display: flex; align-items: center; gap: 20px; }
        .nav-profile .date-time { text-align: right; }
        .nav-profile .date-time .time { font-size: 14px; font-weight: 600; background: linear-gradient(135deg, #ff6b6b, #ff8e53); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .nav-profile .date-time .date { font-size: 11px; color: #888; }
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
            box-shadow: 0 4px 15px rgba(255,107,107,0.4); 
            transition: all 0.3s;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { box-shadow: 0 4px 15px rgba(255,107,107,0.4); }
            50% { box-shadow: 0 4px 25px rgba(255,107,107,0.7); }
        }
        
        .nav-profile .avatar:hover { transform: scale(1.05); }
        
        /* DROPDOWN PROFILE */
        .profile-dropdown { position: relative; }
        .dropdown-menu-profile { 
            position: absolute; 
            top: 55px; 
            right: 0; 
            background: #121212; 
            border-radius: 16px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.5); 
            width: 260px; 
            opacity: 0; 
            visibility: hidden; 
            transition: all 0.3s ease; 
            z-index: 1000; 
            border: 1px solid rgba(255,107,107,0.25);
        }
        .profile-dropdown.active .dropdown-menu-profile { opacity: 1; visibility: visible; transform: translateY(10px); }
        .dropdown-header { padding: 16px; border-bottom: 1px solid rgba(255,107,107,0.2); }
        .dropdown-header .user-name { font-weight: 700; color: white; font-size: 14px; }
        .dropdown-header .user-email { font-size: 12px; color: #888; word-break: break-all; }
        .dropdown-item-custom { 
            padding: 12px 16px; 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            color: #ccc; 
            text-decoration: none; 
            transition: 0.3s; 
            font-size: 14px; 
        }
        .dropdown-item-custom:hover { background: rgba(255,107,107,0.1); color: #ff8e53; }
        .dropdown-item-custom i { width: 20px; color: #ff8e53; }
        .dropdown-divider { height: 1px; background: rgba(255,107,107,0.2); margin: 5px 0; }
        
        .content-wrapper { padding: 25px 30px 100px 30px; }
        
        /* PAGE HEADER PREMIUM */
        .page-header { 
            background: linear-gradient(135deg, #ff6b6b, #ff8e53, #ffb347); 
            border-radius: 24px; 
            padding: 22px 28px; 
            margin-bottom: 25px; 
            box-shadow: 0 8px 20px rgba(0,0,0,0.3); 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            flex-wrap: wrap; 
            gap: 15px;
            animation: fadeInUp 0.6s ease-out;
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: '📚';
            position: absolute;
            font-size: 100px;
            opacity: 0.1;
            right: -20px;
            bottom: -30px;
            pointer-events: none;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .header-title h2 { font-size: 22px; font-weight: 800; color: white; margin: 0; }
        .header-title p { font-size: 13px; color: rgba(255,255,255,0.85); margin: 5px 0 0; }
        .header-actions { display: flex; align-items: center; gap: 15px; }
        
        /* SEARCH BOX */
        .search-box { display: flex; gap: 10px; }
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
        .search-box input:focus { background: white; box-shadow: 0 0 0 3px rgba(255,107,107,0.3); transform: scale(1.02); }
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
        .search-box button:hover { background: #f8f8f8; transform: translateY(-2px); }
        .btn-reset { 
            background: rgba(255,255,255,0.15); 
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
        .btn-reset:hover { background: rgba(255,255,255,0.25); color: white; transform: translateY(-2px); }
        
        /* CART TABLE PREMIUM */
        .cart-table { 
            background: #121212; 
            border-radius: 24px; 
            overflow: hidden; 
            box-shadow: 0 8px 25px rgba(0,0,0,0.3); 
            border: 1px solid rgba(255,107,107,0.15);
            animation: fadeInScale 0.5s ease-out;
        }
        
        @keyframes fadeInScale {
            from { opacity: 0; transform: scale(0.98); }
            to { opacity: 1; transform: scale(1); }
        }
        
        .cart-header-row { 
            display: grid; 
            grid-template-columns: 50px 3fr 1fr 1.5fr 1fr 80px; 
            background: #0a0a0a; 
            padding: 18px 24px; 
            font-weight: 700; 
            color: #ff8e53; 
            border-bottom: 1px solid rgba(255,107,107,0.25); 
            font-size: 13px; 
            text-transform: uppercase; 
            letter-spacing: 0.5px; 
        }
        .cart-item-row { 
            display: grid; 
            grid-template-columns: 50px 3fr 1fr 1.5fr 1fr 80px; 
            align-items: center; 
            padding: 20px 24px; 
            border-bottom: 1px solid rgba(255,107,107,0.08); 
            transition: all 0.3s ease; 
            background: #121212;
            animation: fadeInRow 0.4s ease-out backwards;
            animation-delay: calc(var(--i, 0) * 0.05s);
        }
        
        @keyframes fadeInRow {
            from { opacity: 0; transform: translateX(-10px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        .cart-item-row:hover { background: rgba(255,107,107,0.05); transform: translateX(5px); }
        
        /* PRODUCT INFO */
        .product-info { display: flex; gap: 16px; align-items: center; }
        .product-img { 
            width: 75px; 
            height: 75px; 
            background: linear-gradient(145deg, #1a1a1a, #0f0f0f); 
            border-radius: 16px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            overflow: hidden; 
            border: 1px solid rgba(255,107,107,0.2);
            transition: all 0.3s;
        }
        .cart-item-row:hover .product-img { transform: scale(1.05); border-color: rgba(255,107,107,0.5); }
        .product-img img { width: 100%; height: 100%; object-fit: cover; }
        .product-img i { font-size: 34px; color: #ff8e53; }
        .product-title { font-weight: 700; color: white; font-size: 14px; margin-bottom: 6px; }
        .product-author { font-size: 11px; color: #888; display: flex; align-items: center; gap: 5px; }
        
        /* PRICE & QUANTITY */
        .price { font-weight: 700; background: linear-gradient(135deg, #ff6b6b, #ff8e53); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-size: 16px; }
        .quantity-control { 
            display: inline-flex; 
            align-items: center; 
            border: 1px solid rgba(255,107,107,0.3); 
            border-radius: 12px; 
            background: #0a0a0a; 
            overflow: hidden; 
        }
        .quantity-control button { 
            width: 34px; 
            height: 38px; 
            border: none; 
            background: #0a0a0a; 
            font-weight: 700; 
            cursor: pointer; 
            font-size: 16px; 
            color: #ff8e53; 
            transition: all 0.2s; 
        }
        .quantity-control button:hover { background: rgba(255,107,107,0.15); color: #ff6b6b; transform: scale(1.05); }
        .quantity-control button:disabled { opacity: 0.5; cursor: not-allowed; }
        .quantity-control .qty-minus { border-right: 1px solid rgba(255,107,107,0.3); }
        .quantity-control .qty-plus { border-left: 1px solid rgba(255,107,107,0.3); }
        .quantity-control .qty-input { 
            width: 52px; 
            height: 38px; 
            border: none; 
            text-align: center; 
            font-size: 14px; 
            font-weight: 600; 
            outline: none; 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            color: white; 
            background: #0a0a0a; 
        }
        .item-total { font-weight: 700; background: linear-gradient(135deg, #ff6b6b, #ff8e53); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-size: 17px; }
        
        /* DELETE BUTTON */
        .btn-delete { 
            background: rgba(239,68,68,0.15); 
            border: 1px solid #ff6b6b; 
            color: #ff6b6b; 
            font-size: 16px; 
            cursor: pointer; 
            width: 36px; 
            height: 36px; 
            border-radius: 10px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            transition: all 0.2s; 
        }
        .btn-delete:hover { background: #ff6b6b; color: white; transform: scale(1.1) rotate(5deg); }
        
        /* CART BOTTOM PREMIUM */
        .cart-bottom { 
            position: fixed; 
            bottom: 0; 
            right: 0; 
            left: 250px; 
            background: rgba(18,18,18,0.98); 
            backdrop-filter: blur(12px); 
            border-top: 1px solid rgba(255,107,107,0.25); 
            padding: 18px 30px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            flex-wrap: wrap; 
            gap: 15px; 
            box-shadow: 0 -8px 30px rgba(0,0,0,0.3); 
            z-index: 100;
            animation: slideUp 0.5s ease-out;
        }
        
        @keyframes slideUp {
            from { transform: translateY(100%); }
            to { transform: translateY(0); }
        }
        
        .select-all-wrapper { display: flex; align-items: center; gap: 12px; }
        .select-all-wrapper input { width: 18px; height: 18px; accent-color: #ff6b6b; cursor: pointer; }
        .select-all-wrapper label { margin: 0; cursor: pointer; font-weight: 500; color: #e0e0e0; font-size: 14px; }
        .btn-delete-selected { 
            background: rgba(239,68,68,0.15); 
            border: 1px solid #ff6b6b; 
            color: #ff6b6b; 
            font-size: 13px; 
            margin-left: 15px; 
            padding: 8px 16px; 
            border-radius: 40px; 
            transition: all 0.2s; 
            font-weight: 500; 
            cursor: pointer; 
        }
        .btn-delete-selected:hover { background: #ff6b6b; color: white; transform: scale(1.02); }
        .summary-wrapper { display: flex; align-items: center; gap: 28px; flex-wrap: wrap; }
        .total-text { font-size: 14px; color: #888; font-weight: 500; }
        .total-amount { font-size: 32px; font-weight: 800; background: linear-gradient(135deg, #ff6b6b, #ff8e53); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .btn-checkout { 
            background: linear-gradient(135deg, #22c55e, #16a34a); 
            color: white; 
            border: none; 
            padding: 14px 44px; 
            border-radius: 60px; 
            font-weight: 700; 
            font-size: 15px; 
            transition: all 0.35s ease; 
            cursor: pointer; 
            box-shadow: 0 6px 18px rgba(34,197,94,0.35); 
            display: flex; 
            align-items: center; 
            gap: 12px; 
        }
        .btn-checkout:hover:not(:disabled) { background: linear-gradient(135deg, #16a34a, #15803d); transform: translateY(-3px); box-shadow: 0 12px 28px rgba(34,197,94,0.45); }
        .btn-checkout:disabled { background: #2a2a2a; cursor: not-allowed; opacity: 0.7; }
        
        /* EMPTY CART PREMIUM */
        .empty-cart { 
            text-align: center; 
            padding: 70px 20px; 
            background: #121212; 
            border-radius: 24px; 
            border: 1px solid rgba(255,107,107,0.15);
            animation: fadeInUp 0.6s ease-out;
        }
        .empty-cart i { 
            font-size: 80px; 
            color: #ff8e53; 
            margin-bottom: 20px; 
            opacity: 0.7;
            animation: bounce 2s infinite;
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-15px); }
        }
        
        .empty-cart h5 { font-size: 22px; color: white; margin-bottom: 12px; font-weight: 700; }
        .empty-cart .text-muted { color: #888 !important; font-size: 14px; }
        .empty-cart .btn-shop { 
            background: linear-gradient(135deg, #ff6b6b, #ff8e53); 
            color: white; 
            border-radius: 8px; 
            padding: 8px 20px; 
            margin-top: 20px; 
            transition: all 0.3s; 
            border: none; 
            font-weight: 600; 
            font-size: 13px; 
            text-decoration: none; 
            display: inline-block; 
            box-shadow: 0 4px 15px rgba(255,107,107,0.3); 
        }
        .empty-cart .btn-shop:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(255,107,107,0.4); color: white; }
        
        .item-checkbox, #selectAllCheckbox, #selectAllBottom { width: 18px; height: 18px; cursor: pointer; accent-color: #ff6b6b; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .loading-spinner { display: inline-block; width: 16px; height: 16px; border: 2px solid rgba(255,107,107,0.3); border-top-color: #ff6b6b; border-radius: 50%; animation: spin 0.8s linear infinite; margin-right: 6px; vertical-align: middle; }
        
        @media (max-width: 1200px) { .cart-header-row, .cart-item-row { grid-template-columns: 45px 2.5fr 1fr 1.3fr 1fr 70px; gap: 10px; } }
        @media (max-width: 992px) { .main-content { margin-left: 70px; } .cart-bottom { left: 70px; } .page-header { flex-direction: column; align-items: flex-start; } .header-actions { width: 100%; flex-direction: column; } .search-box { width: 100%; } .search-box input { flex: 1; width: auto; } .floating-books-left { left: 90px; } }
        @media (max-width: 768px) { .main-content { margin-left: 0; } .cart-bottom { left: 0; flex-direction: column; } .cart-header-row { display: none; } .cart-item-row { grid-template-columns: 1fr; gap: 14px; padding: 18px; } .summary-wrapper { width: 100%; justify-content: space-between; } .btn-checkout { width: 100%; justify-content: center; } .total-amount { font-size: 24px; } .floating-books, .floating-books-left { display: none; } }
    </style>
</head>
<body>

<!-- FLOATING DECORATION -->
<div class="floating-books">📚</div>
<div class="floating-books-left">📖</div>

<?php include 'sidebar_user.php'; ?>

<div class="main-content">
    <div class="top-navbar">
        <div class="nav-greeting"><h4>📚 Bookstore, User Panel</h4><p>Kelola keranjang belanja Anda di sini</p></div>
        <div class="nav-profile">
            <div class="date-time"><div class="time" id="navTime">--:--</div><div class="date" id="navDate">--</div></div>
            <div class="profile-dropdown" id="profileDropdown"><div class="avatar"><?= strtoupper(substr($nama, 0, 1)) ?></div>
                <div class="dropdown-menu-profile"><div class="dropdown-header"><div class="user-name"><?= htmlspecialchars($nama) ?></div><div class="user-email"><?= htmlspecialchars($email) ?></div></div>
                <div class="dropdown-divider"></div><a href="profile_user.php" class="dropdown-item-custom"><i class="bi bi-person-circle"></i> Profil Saya</a>
                <div class="dropdown-divider"></div><a href="javascript:void(0)" onclick="confirmLogout()" class="dropdown-item-custom logout-item"><i class="bi bi-box-arrow-right"></i> Logout</a></div>
            </div>
        </div>
    </div>

    <div class="content-wrapper">
        <div class="page-header">
            <div class="header-title"><h2><i class="bi bi-cart-fill me-2"></i> Keranjang Belanja</h2><p>Pilih item yang ingin Anda checkout</p></div>
            <div class="header-actions">
                <form method="GET" action="" class="search-box"><input type="text" name="search" placeholder="Cari buku di keranjang..." value="<?= htmlspecialchars($search) ?>"><button type="submit"><i class="bi bi-search me-1"></i> Cari</button><?php if (!empty($search)): ?><a href="keranjang_check_out.php" class="btn-reset"><i class="bi bi-x-lg me-1"></i> Reset</a><?php endif; ?></form>
            </div>
        </div>
        
        <?php if (count($cart_items) > 0): ?>
            <div class="cart-table">
                <div class="cart-header-row"><div><input type="checkbox" id="selectAllCheckbox"></div><div>Produk</div><div>Harga</div><div>Jumlah</div><div>Total</div><div>Aksi</div></div>
                <div id="cartItemsContainer">
                    <?php $index = 0; foreach ($cart_items as $item): $index++; ?>
                        <div class="cart-item-row" data-cart-id="<?= $item['id_cart'] ?>" data-harga="<?= $item['harga'] ?>" style="--i: <?= $index ?>">
                            <div><input type="checkbox" class="item-checkbox" value="<?= $item['id_cart'] ?>"></div>
                            <div class="product-info"><div class="product-img"><?php if (!empty($item['gambar']) && file_exists("../uploads/" . $item['gambar'])): ?><img src="../uploads/<?= $item['gambar'] ?>" alt="<?= htmlspecialchars($item['judul']) ?>"><?php else: ?><i class="bi bi-journal-bookmark-fill"></i><?php endif; ?></div><div><div class="product-title"><?= htmlspecialchars($item['judul']) ?></div><div class="product-author"><i class="bi bi-pencil-fill"></i> <?= htmlspecialchars($item['penulis'] ?? 'Penulis') ?></div></div></div>
                            <div class="price">Rp <?= number_format($item['harga'], 0, ',', '.') ?></div>
                            <div><div class="quantity-control"><button class="qty-minus" data-id="<?= $item['id_cart'] ?>">-</button><input type="text" class="qty-input" id="qty-<?= $item['id_cart'] ?>" value="<?= $item['jumlah'] ?>" data-id="<?= $item['id_cart'] ?>" data-max="<?= $item['stok'] ?>"><button class="qty-plus" data-id="<?= $item['id_cart'] ?>" data-max="<?= $item['stok'] ?>">+</button></div></div>
                            <div class="item-total" id="total-<?= $item['id_cart'] ?>">Rp <?= number_format($item['total'], 0, ',', '.') ?></div>
                            <div><button class="btn-delete" onclick="hapusItem(<?= $item['id_cart'] ?>)"><i class="bi bi-trash3"></i></button></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="cart-bottom">
                <div class="select-all-wrapper"><input type="checkbox" id="selectAllBottom"><label for="selectAllBottom">Pilih Semua (<span id="totalItemsCount"><?= count($cart_items) ?></span>)</label>
                <button class="btn-delete-selected" id="deleteSelectedBtn"><i class="bi bi-trash3 me-1"></i> Hapus Terpilih</button></div>
                <div class="summary-wrapper"><div class="total-text">Total (<span id="selectedCount">0</span> produk):</div><div class="total-amount" id="grandTotal">Rp 0</div>
                <form method="GET" action="checkout_user.php" id="checkoutForm"><input type="hidden" name="ids" id="selectedIds"><button type="submit" class="btn-checkout" id="checkoutBtn" disabled><i class="bi bi-arrow-right-circle-fill"></i> Checkout</button></form></div>
            </div>
            
        <?php else: ?>
            <div class="empty-cart">
                <i class="bi bi-cart-x"></i>
                <h5>Keranjang Belanja Kosong</h5>
                <p class="text-muted"><?= !empty($search) ? 'Buku "' . htmlspecialchars($search) . '" tidak ditemukan di keranjang' : 'Belum ada buku yang ditambahkan ke keranjang' ?></p>
                <a href="dashboard_user.php" class="btn-shop">Belanja Sekarang</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function updateNavClock() { const now = new Date(); document.getElementById('navTime').innerText = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }); document.getElementById('navDate').innerText = now.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }); }
setInterval(updateNavClock, 1000); updateNavClock();

const profileDropdown = document.getElementById('profileDropdown'); 
if (profileDropdown) { 
    profileDropdown.addEventListener('click', function(e) { e.stopPropagation(); this.classList.toggle('active'); }); 
}
document.addEventListener('click', function() { if (profileDropdown) profileDropdown.classList.remove('active'); });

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
        background: '#121212',
        color: '#e0e0e0'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '../auth/logout_user.php?confirm=yes';
        }
    });
}

let updatingCartId = null;
function updateQuantity(id_cart, newQty, maxStok) {
    if (updatingCartId === id_cart) return;
    let inputElem = document.getElementById('qty-' + id_cart);
    let totalElem = document.getElementById('total-' + id_cart);
    let oldValue = parseInt(inputElem.value);
    let oldTotalHtml = totalElem.innerHTML;
    if (newQty > maxStok) { Swal.fire('Info', 'Stok tersedia ' + maxStok + ' pcs', 'info'); inputElem.value = maxStok; return; }
    if (newQty < 1) { inputElem.value = 1; return; }
    inputElem.value = newQty;
    updatingCartId = id_cart;
    totalElem.innerHTML = '<span class="loading-text"><span class="loading-spinner"></span> Loading...</span>';
    let minusBtn = document.querySelector('.qty-minus[data-id="' + id_cart + '"]');
    let plusBtn = document.querySelector('.qty-plus[data-id="' + id_cart + '"]');
    if (minusBtn) minusBtn.disabled = true;
    if (plusBtn) plusBtn.disabled = true;
    fetch(window.location.href, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'update_quantity_ajax=1&id_cart=' + id_cart + '&jumlah=' + newQty })
    .then(response => response.json()).then(data => {
        if (data.success) { totalElem.innerHTML = 'Rp ' + data.total_item.toLocaleString('id-ID'); updateSummary(); }
        else { inputElem.value = oldValue; totalElem.innerHTML = oldTotalHtml; Swal.fire('Gagal', data.message, 'error'); }
    }).catch(error => { inputElem.value = oldValue; totalElem.innerHTML = oldTotalHtml; console.error('Error:', error); Swal.fire('Error', 'Gagal terhubung ke server', 'error'); })
    .finally(() => { if (minusBtn) minusBtn.disabled = false; if (plusBtn) plusBtn.disabled = false; updatingCartId = null; });
}

document.querySelector('.cart-table').addEventListener('click', function(e) {
    let targetBtn = e.target.closest('.qty-plus');
    if (targetBtn) { e.preventDefault(); e.stopPropagation(); let id = targetBtn.getAttribute('data-id'); let max = parseInt(targetBtn.getAttribute('data-max')); let input = document.getElementById('qty-' + id); if (input) { let current = parseInt(input.value); if (!isNaN(current) && current < max) updateQuantity(id, current + 1, max); else if (current >= max) Swal.fire('Info', 'Stok tersedia ' + max + ' pcs', 'info'); } return; }
    let targetMinus = e.target.closest('.qty-minus');
    if (targetMinus) { e.preventDefault(); e.stopPropagation(); let id = targetMinus.getAttribute('data-id'); let plusBtn = document.querySelector('.qty-plus[data-id="' + id + '"]'); let max = plusBtn ? parseInt(plusBtn.getAttribute('data-max')) : 999; let input = document.getElementById('qty-' + id); if (input) { let current = parseInt(input.value); if (!isNaN(current) && current > 1) updateQuantity(id, current - 1, max); } return; }
});

document.querySelector('.cart-table').addEventListener('change', function(e) {
    if (e.target.classList.contains('qty-input')) { let id = e.target.getAttribute('data-id'); let max = parseInt(e.target.getAttribute('data-max')); let newVal = parseInt(e.target.value); if (isNaN(newVal)) newVal = 1; if (newVal > max) { Swal.fire('Info', 'Stok tersedia ' + max + ' pcs', 'info'); e.target.value = max; newVal = max; } if (newVal < 1) { e.target.value = 1; newVal = 1; } updateQuantity(id, newVal, max); }
});

function hapusItem(id_cart) { Swal.fire({ title: 'Hapus item?', text: 'Item akan dihapus dari keranjang', icon: 'warning', showCancelButton: true, confirmButtonColor: '#ff6b6b', confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal', background: '#121212', color: '#e0e0e0' }).then((result) => { if (result.isConfirmed) { let currentUrl = window.location.href.split('?')[0]; let searchParam = new URLSearchParams(window.location.search).get('search'); window.location.href = currentUrl + '?hapus=' + id_cart + (searchParam ? '&search=' + encodeURIComponent(searchParam) : ''); } }); }

document.getElementById('deleteSelectedBtn')?.addEventListener('click', function() { let selectedIds = []; document.querySelectorAll('.item-checkbox:checked').forEach(cb => selectedIds.push(cb.value)); if (selectedIds.length === 0) { Swal.fire('Peringatan', 'Pilih item yang ingin dihapus', 'warning'); return; } Swal.fire({ title: 'Hapus item terpilih?', text: selectedIds.length + ' item akan dihapus', icon: 'warning', showCancelButton: true, confirmButtonColor: '#ff6b6b', confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal', background: '#121212', color: '#e0e0e0' }).then((result) => { if (result.isConfirmed) { let currentUrl = window.location.href.split('?')[0]; let searchParam = new URLSearchParams(window.location.search).get('search'); window.location.href = currentUrl + '?hapus_batch=' + selectedIds.join(',') + (searchParam ? '&search=' + encodeURIComponent(searchParam) : ''); } }); });

function updateSummary() { let total = 0, count = 0; document.querySelectorAll('.item-checkbox').forEach(cb => { if (cb.checked) { let cartItem = cb.closest('.cart-item-row'); let harga = parseInt(cartItem.dataset.harga); let qtyInput = cartItem.querySelector('.qty-input'); let qty = qtyInput ? parseInt(qtyInput.value) : 1; total += harga * qty; count++; } }); document.getElementById('grandTotal').innerHTML = 'Rp ' + total.toLocaleString('id-ID'); document.getElementById('selectedCount').innerText = count; document.getElementById('selectedIds').value = Array.from(document.querySelectorAll('.item-checkbox:checked')).map(cb => cb.value).join(','); document.getElementById('checkoutBtn').disabled = count === 0; }

const selectAllHeader = document.getElementById('selectAllCheckbox');
const selectAllBottom = document.getElementById('selectAllBottom');
function setSelectAll(checked) { document.querySelectorAll('.item-checkbox').forEach(cb => cb.checked = checked); updateSummary(); }
function syncSelectAll() { let allCheckboxes = document.querySelectorAll('.item-checkbox'); let allChecked = allCheckboxes.length > 0 && [...allCheckboxes].every(cb => cb.checked); if (selectAllHeader) selectAllHeader.checked = allChecked; if (selectAllBottom) selectAllBottom.checked = allChecked; }
if (selectAllHeader) selectAllHeader.addEventListener('change', function() { setSelectAll(this.checked); if (selectAllBottom) selectAllBottom.checked = this.checked; });
if (selectAllBottom) selectAllBottom.addEventListener('change', function() { setSelectAll(this.checked); if (selectAllHeader) selectAllHeader.checked = this.checked; });
document.querySelectorAll('.item-checkbox').forEach(cb => cb.addEventListener('change', function() { updateSummary(); syncSelectAll(); }));
updateSummary(); syncSelectAll();
document.getElementById('checkoutForm')?.addEventListener('submit', function(e) { if (!document.getElementById('selectedIds').value) { e.preventDefault(); Swal.fire('Peringatan', 'Pilih minimal 1 item untuk checkout', 'warning'); } });
</script>
</body>
</html>