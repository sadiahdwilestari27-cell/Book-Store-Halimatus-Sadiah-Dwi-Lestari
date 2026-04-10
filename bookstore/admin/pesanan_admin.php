<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['admin_login'])) {
    header("Location: ../auth/login_admin.php");
    exit();
}

// Ambil data admin untuk avatar
$admin_username = $_SESSION['username'];
$query_admin = mysqli_query($koneksi, "SELECT * FROM admin WHERE username='$admin_username'");
$data_admin = mysqli_fetch_assoc($query_admin);

// Proses update status via tombol
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $action = $_GET['action'];
    
    if ($action == 'verifikasi') {
        mysqli_query($koneksi, "UPDATE orders SET status_order = 'diproses' WHERE id_order = '$id'");
    } elseif ($action == 'kirim') {
        mysqli_query($koneksi, "UPDATE orders SET status_order = 'dikirim' WHERE id_order = '$id'");
    } elseif ($action == 'selesai') {
        mysqli_query($koneksi, "UPDATE orders SET status_order = 'selesai' WHERE id_order = '$id'");
    }
    header("Location: pesanan_admin.php");
    exit();
}

// ========== PENCARIAN ==========
$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';

// Hitung statistik
$total_semua = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM orders WHERE status_pembayaran = 'sudah_bayar'"));
$total_pending = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM orders WHERE status_pembayaran = 'sudah_bayar' AND status_order = 'pending'"));
$total_diproses = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM orders WHERE status_pembayaran = 'sudah_bayar' AND status_order = 'diproses'"));
$total_dikirim = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM orders WHERE status_pembayaran = 'sudah_bayar' AND status_order = 'dikirim'"));
$total_selesai = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM orders WHERE status_pembayaran = 'sudah_bayar' AND status_order = 'selesai'"));

// ========== QUERY DENGAN PENCARIAN ==========
if (!empty($search)) {
    $query = "SELECT o.*, u.nama as nama_user, u.email as email_user, p.bukti 
              FROM orders o 
              JOIN user u ON o.id_user = u.id_user 
              LEFT JOIN payment p ON o.id_order = p.id_order
              WHERE o.status_pembayaran = 'sudah_bayar'
              AND (u.nama LIKE '%$search%' 
                   OR u.email LIKE '%$search%'
                   OR o.id_order LIKE '%$search%')
              ORDER BY FIELD(o.status_order, 'pending', 'diproses', 'dikirim', 'selesai'), o.tanggal_order DESC";
} else {
    $query = "SELECT o.*, u.nama as nama_user, u.email as email_user, p.bukti 
              FROM orders o 
              JOIN user u ON o.id_user = u.id_user 
              LEFT JOIN payment p ON o.id_order = p.id_order
              WHERE o.status_pembayaran = 'sudah_bayar'
              ORDER BY FIELD(o.status_order, 'pending', 'diproses', 'dikirim', 'selesai'), o.tanggal_order DESC";
}
$result = mysqli_query($koneksi, $query);

date_default_timezone_set('Asia/Jakarta');
$last_update = date('d/m/Y H:i:s');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Pesanan - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #0a0a0a;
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
            opacity: 0.1;
            pointer-events: none;
            z-index: 0;
            animation: slowZoom 20s ease-in-out infinite alternate;
        }
        
        @keyframes slowZoom {
            0% { transform: scale(1); }
            100% { transform: scale(1.05); }
        }
        
        /* FLOATING DECORATION */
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
            50% { transform: translateY(-20px) rotate(3deg); }
        }

        .main-content {
            margin-left: 250px;
            min-height: 100vh;
            position: relative;
            z-index: 1;
        }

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

        .nav-greeting p {
            font-size: 12px;
            color: #888;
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
            color: #888;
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
            box-shadow: 0 4px 15px rgba(255,107,107,0.4);
            transition: all 0.3s;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { box-shadow: 0 4px 15px rgba(255,107,107,0.4); }
            50% { box-shadow: 0 4px 25px rgba(255,107,107,0.7); }
        }

        .nav-profile .avatar:hover {
            transform: scale(1.05);
        }

        .content-wrapper {
            padding: 25px 30px;
        }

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
            content: '📦';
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

        .header-title h2 {
            font-size: 22px;
            font-weight: 800;
            color: white;
            margin: 0;
        }

        .header-title p {
            font-size: 13px;
            color: rgba(255,255,255,0.85);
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
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 50px;
            font-size: 13px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            outline: none;
            width: 250px;
            background: rgba(255,255,255,0.95);
            color: #1a1a1a;
        }

        .search-box input:focus {
            border-color: white;
            background: white;
            box-shadow: 0 0 0 3px rgba(255,255,255,0.3);
        }

        .search-box button {
            background: white;
            border: none;
            padding: 0 20px;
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

        .btn-reset {
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.3);
            padding: 0 20px;
            border-radius: 50px;
            color: white;
            font-weight: 500;
            font-size: 13px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 42px;
        }

        .btn-reset:hover {
            background: rgba(255,255,255,0.25);
            color: white;
            transform: translateY(-2px);
        }

        /* STATS GRID */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: #121212;
            border-radius: 20px;
            padding: 18px 15px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            cursor: pointer;
            transition: all 0.3s ease;
            border: 1px solid rgba(255,107,107,0.15);
            animation: fadeInScale 0.5s ease-out backwards;
            animation-delay: calc(var(--i, 0) * 0.05s);
        }
        
        @keyframes fadeInScale {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.4);
            border-color: rgba(255,107,107,0.3);
        }
        
        .stat-card.active {
            border: 2px solid #ff8e53;
            background: rgba(255,107,107,0.05);
        }
        
        .stat-card h3 {
            font-size: 28px;
            font-weight: 700;
            margin: 0;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .stat-card p {
            margin: 8px 0 0;
            font-size: 13px;
            color: #888;
            font-weight: 500;
        }

        /* TABLE CONTAINER */
        .table-container {
            background: #121212;
            border-radius: 24px;
            padding: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
            overflow-x: auto;
            margin-bottom: 20px;
            border: 1px solid rgba(255,107,107,0.15);
            animation: fadeInScale 0.5s ease-out;
        }

        .table-custom {
            width: 100%;
            font-size: 13px;
            border-collapse: separate;
            border-spacing: 0;
        }

        /* HEADER GRADASI CORAL */
        .table-custom th {
            text-align: center;
            padding: 14px 12px;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53, #ffb347);
            color: white;
            font-weight: 700;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* SUDUT LENGKUNG HEADER */
        .table-custom tr th:first-child {
            border-top-left-radius: 12px;
        }
        .table-custom tr th:last-child {
            border-top-right-radius: 12px;
        }

        .table-custom td {
            padding: 14px 12px;
            border-bottom: 1px solid rgba(255,107,107,0.08);
            color: #e0e0e0;
            vertical-align: middle;
            text-align: center;
        }

        /* KOLOM KIRI text-align left */
        .table-custom td:nth-child(2),
        .table-custom td:nth-child(3) {
            text-align: left;
        }

        /* BADGE STATUS */
        .badge-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        .badge-pending { background: rgba(245,158,11,0.12); color: #f59e0b; border: 1px solid rgba(245,158,11,0.3); }
        .badge-diproses { background: rgba(59,130,246,0.12); color: #3b82f6; border: 1px solid rgba(59,130,246,0.3); }
        .badge-dikirim { background: rgba(2,132,199,0.12); color: #0284c7; border: 1px solid rgba(2,132,199,0.3); }
        .badge-selesai { background: rgba(34,197,94,0.12); color: #22c55e; border: 1px solid rgba(34,197,94,0.3); }

        /* ORDER ID */
        .order-id {
            font-weight: 700;
            color: #ff8e53;
            background: rgba(255,107,107,0.1);
            padding: 4px 10px;
            border-radius: 20px;
            display: inline-block;
            font-size: 12px;
        }

        /* TOMBOL AKSI */
        .btn-aksi {
            border: none;
            padding: 8px 20px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
            min-width: 100px;
            text-align: center;
            justify-content: center;
        }
        .btn-aksi:hover {
            transform: translateY(-2px);
            filter: brightness(1.05);
        }
        .btn-verifikasi {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }
        .btn-kirim {
            background: linear-gradient(135deg, #0284c7, #0369a1);
            color: white;
        }
        .btn-selesai {
            background: linear-gradient(135deg, #059669, #047857);
            color: white;
        }
        .status-selesai-text {
            background: rgba(34,197,94,0.12);
            color: #22c55e;
            padding: 8px 20px;
            border-radius: 30px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 600;
            font-size: 12px;
            border: 1px solid rgba(34,197,94,0.3);
        }

        /* TOMBOL DETAIL & BUKTI */
        .btn-detail, .btn-bukti {
            border: none;
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-detail {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
        }
        .btn-detail:hover {
            transform: translateY(-1px);
            filter: brightness(1.05);
        }
        .btn-bukti {
            background: #2a2a2a;
            color: #e0e0e0;
            border: 1px solid rgba(255,107,107,0.2);
        }
        .btn-bukti:hover {
            background: #3a3a3a;
            transform: translateY(-1px);
        }

        .customer-name {
            font-weight: 600;
            color: white;
        }
        .customer-email {
            font-size: 11px;
            color: #888;
        }

        /* EMPTY STATE */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: #121212;
            border-radius: 20px;
            border: 1px solid rgba(255,107,107,0.15);
        }
        .empty-state i {
            font-size: 64px;
            color: #ff8e53;
            margin-bottom: 15px;
            opacity: 0.7;
        }
        .empty-state h5 {
            font-size: 18px;
            color: white;
            margin-bottom: 8px;
        }
        .empty-state p {
            font-size: 13px;
            color: #888;
        }

        /* PAGINATION */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 20px;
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
            background: #121212;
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

        .modal-content {
            border-radius: 20px;
            background: #121212;
            border: 1px solid rgba(255,107,107,0.25);
        }
        
        .modal-header {
            border-bottom-color: rgba(255,107,107,0.1);
        }
        
        .modal-title {
            color: #ff8e53;
        }
        
        .modal-footer {
            border-top-color: rgba(255,107,107,0.1);
        }

        /* SWEETALERT POPUP */
        .swal2-popup {
            border-radius: 24px !important;
            background: #121212 !important;
            padding: 20px !important;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3) !important;
        }
        .swal2-title {
            color: #ff8e53 !important;
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            font-weight: 700 !important;
            font-size: 22px !important;
        }
        .swal2-html-container {
            color: #e0e0e0 !important;
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            font-size: 14px !important;
        }
        .swal2-confirm {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53) !important;
            border-radius: 30px !important;
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            font-weight: 600 !important;
            padding: 10px 28px !important;
            border: none !important;
        }
        .swal2-cancel {
            background: #2a2a2a !important;
            color: #e0e0e0 !important;
            border-radius: 30px !important;
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            font-weight: 600 !important;
            padding: 10px 28px !important;
            border: none !important;
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 70px;
            }
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .header-actions {
                width: 100%;
                flex-direction: column;
            }
            .search-box {
                width: 100%;
            }
            .search-box input {
                flex: 1;
                width: auto;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .floating-books-left {
                left: 90px;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
            .content-wrapper {
                padding: 15px;
            }
            .table-container {
                padding: 10px;
            }
            .table-custom {
                font-size: 11px;
            }
            .table-custom th, .table-custom td {
                padding: 8px 6px;
            }
            .top-navbar {
                padding: 12px 20px;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
            .btn-aksi {
                padding: 5px 10px;
                min-width: 70px;
                font-size: 9px;
            }
            .btn-aksi i {
                font-size: 9px;
            }
            .floating-books, .floating-books-left {
                display: none;
            }
        }
    </style>
</head>
<body>

<!-- FLOATING DECORATION -->
<div class="floating-books">📚</div>
<div class="floating-books-left">📖</div>

<?php include 'sidebar_admin.php'; ?>

<div class="main-content">
    <div class="top-navbar">
        <div class="nav-greeting">
            <h4>📚 Kelola Pesanan</h4>
            <p>Lihat dan kelola pesanan yang sudah dibayar customer</p>
        </div>
        <div class="nav-profile">
            <div class="date-time">
                <div class="time" id="navTime">--:--</div>
                <div class="date" id="navDate">--</div>
            </div>
            <div class="avatar">
                <?= strtoupper(substr($data_admin['nama'] ?? 'A', 0, 1)) ?>
            </div>
        </div>
    </div>

    <div class="content-wrapper">
        
        <!-- PAGE HEADER -->
        <div class="page-header">
            <div class="header-title">
                <h2><i class="bi bi-box-seam me-2"></i> Kelola Pesanan</h2>
                <p>Lihat dan kelola pesanan yang sudah dibayar customer</p>
            </div>
            <div class="header-actions">
                <form method="GET" action="" class="search-box">
                    <input type="text" name="search" placeholder="Cari pesanan..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit"><i class="bi bi-search me-1"></i> Cari</button>
                    <?php if (!empty($search)): ?>
                        <a href="pesanan_admin.php" class="btn-reset"><i class="bi bi-x-lg me-1"></i> Reset</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- STATS GRID -->
        <div class="stats-grid">
            <div class="stat-card" data-status="semua" style="--i: 1">
                <h3><?= $total_semua ?></h3>
                <p><i class="bi bi-grid"></i> Semua</p>
            </div>
            <div class="stat-card" data-status="pending" style="--i: 2">
                <h3><?= $total_pending ?></h3>
                <p><i class="bi bi-clock-history"></i> Menunggu</p>
            </div>
            <div class="stat-card" data-status="diproses" style="--i: 3">
                <h3><?= $total_diproses ?></h3>
                <p><i class="bi bi-gear"></i> Diproses</p>
            </div>
            <div class="stat-card" data-status="dikirim" style="--i: 4">
                <h3><?= $total_dikirim ?></h3>
                <p><i class="bi bi-truck"></i> Dikirim</p>
            </div>
            <div class="stat-card" data-status="selesai" style="--i: 5">
                <h3><?= $total_selesai ?></h3>
                <p><i class="bi bi-check2-circle"></i> Selesai</p>
            </div>
        </div>

        <!-- TABLE CONTAINER -->
        <div class="table-container">
            <?php if (mysqli_num_rows($result) > 0): ?>
            <table class="table-custom" id="tabelPesanan">
                <thead>
                    <tr>
                        <th>ID Order</th>
                        <th>Customer</th>
                        <th>Tanggal</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                        <th>Bukti</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = mysqli_fetch_assoc($result)): ?>
                    <tr data-status="<?= $row['status_order'] ?>">
                        <td><span class="order-id">#<?= str_pad($row['id_order'], 5, '0', STR_PAD_LEFT) ?></span></td>
                        <td>
                            <div class="customer-name"><?= htmlspecialchars($row['nama_user']) ?></div>
                            <div class="customer-email"><?= htmlspecialchars($row['email_user']) ?></div>
                        </td>
                        <td><?= date('d/m/Y H:i', strtotime($row['tanggal_order'])) ?></td>
                        <td><span style="color: #22c55e; font-weight: 700;">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></span></td>
                        
                        <!-- STATUS BADGE -->
                        <td>
                            <?php if($row['status_order'] == 'pending'): ?>
                                <span class="badge-status badge-pending"><i class="bi bi-clock"></i> Menunggu</span>
                            <?php elseif($row['status_order'] == 'diproses'): ?>
                                <span class="badge-status badge-diproses"><i class="bi bi-gear"></i> Diproses</span>
                            <?php elseif($row['status_order'] == 'dikirim'): ?>
                                <span class="badge-status badge-dikirim"><i class="bi bi-truck"></i> Dikirim</span>
                            <?php else: ?>
                                <span class="badge-status badge-selesai"><i class="bi bi-check2-all"></i> Selesai</span>
                            <?php endif; ?>
                        </td>
                        
                        <!-- AKSI TOMBOL -->
                        <td>
                            <?php if($row['status_order'] == 'pending'): ?>
                                <a href="?action=verifikasi&id=<?= $row['id_order'] ?><?= !empty($search) ? '&search='.urlencode($search) : '' ?>" class="btn-aksi btn-verifikasi" onclick="return confirmVerifikasi(<?= $row['id_order'] ?>)">
                                    <i class="bi bi-check-lg"></i> Verifikasi
                                </a>
                            <?php elseif($row['status_order'] == 'diproses'): ?>
                                <a href="?action=kirim&id=<?= $row['id_order'] ?><?= !empty($search) ? '&search='.urlencode($search) : '' ?>" class="btn-aksi btn-kirim" onclick="return confirmKirim(<?= $row['id_order'] ?>)">
                                    <i class="bi bi-truck"></i> Kirim
                                </a>
                            <?php elseif($row['status_order'] == 'dikirim'): ?>
                                <a href="?action=selesai&id=<?= $row['id_order'] ?><?= !empty($search) ? '&search='.urlencode($search) : '' ?>" class="btn-aksi btn-selesai" onclick="return confirmSelesai(<?= $row['id_order'] ?>)">
                                    <i class="bi bi-check2-circle"></i> Selesai
                                </a>
                            <?php else: ?>
                                <span class="status-selesai-text">
                                    <i class="bi bi-check2-all"></i> Selesai
                                </span>
                            <?php endif; ?>
                        </td>
                        
                        <td>
                            <?php if($row['bukti']): ?>
                                <button class="btn-bukti" onclick="lihatBukti('<?= $row['bukti'] ?>')">
                                    <i class="bi bi-image"></i> Lihat
                                </button>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn-detail" onclick="detailOrder(<?= $row['id_order'] ?>)">
                                <i class="bi bi-eye"></i> Detail
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-inbox-fill"></i>
                <h5>Pesanan Tidak Ditemukan</h5>
                <p>Pesanan dengan kata kunci "<strong><?= htmlspecialchars($search) ?></strong>" tidak ditemukan</p>
                <a href="pesanan_admin.php" class="btn-reset" style="background: linear-gradient(135deg, #ff6b6b, #ff8e53); color: white; border: none; padding: 10px 24px; border-radius: 30px; text-decoration: none; display: inline-block; margin-top: 10px;">Reset Pencarian</a>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- MODAL DETAIL -->
<div class="modal fade" id="modalDetail" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header border-0 pt-4 px-4" style="border-bottom: 1px solid rgba(255,107,107,0.1);">
                <h5 class="modal-title" style="background: linear-gradient(135deg, #ff6b6b, #ff8e53); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"><i class="bi bi-receipt me-2"></i> Detail Pesanan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 pb-4" id="modalDetailBody">
                <div class="text-center py-4">Memuat...</div>
            </div>
            <div class="modal-footer border-0 pb-4 px-4" style="border-top: 1px solid rgba(255,107,107,0.1);">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal" style="background: #2a2a2a; border: none;">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL BUKTI -->
<div class="modal fade" id="modalBukti" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pt-4 px-4" style="border-bottom: 1px solid rgba(255,107,107,0.1);">
                <h5 class="modal-title" style="background: linear-gradient(135deg, #ff6b6b, #ff8e53); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"><i class="bi bi-image me-2"></i> Bukti Pembayaran</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center px-4 pb-4">
                <img id="imgBukti" src="" style="max-width: 100%; border-radius: 16px;">
            </div>
            <div class="modal-footer border-0 pb-4 px-4" style="border-top: 1px solid rgba(255,107,107,0.1);">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal" style="background: #2a2a2a; border: none;">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Jam dan Tanggal Real-time
function updateNavClock() {
    const now = new Date();
    const timeElement = document.getElementById('navTime');
    const dateElement = document.getElementById('navDate');
    
    if (timeElement) {
        timeElement.innerText = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    }
    if (dateElement) {
        dateElement.innerText = now.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
    }
}
setInterval(updateNavClock, 1000);
updateNavClock();

// Filter statistik
$('.stat-card').click(function() {
    $('.stat-card').removeClass('active');
    $(this).addClass('active');
    var status = $(this).data('status');
    $('#tabelPesanan tbody tr').show();
    if(status != 'semua') {
        $('#tabelPesanan tbody tr').each(function() {
            if($(this).data('status') != status) {
                $(this).hide();
            }
        });
    }
});

// Confirm dengan SweetAlert
function confirmVerifikasi(id) {
    Swal.fire({
        title: 'Verifikasi Pesanan?',
        text: 'Pesanan akan diproses setelah diverifikasi',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#ff6b6b',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Verifikasi',
        cancelButtonText: 'Batal',
        background: '#121212',
        color: '#e0e0e0'
    }).then((result) => {
        if (result.isConfirmed) {
            let url = window.location.href.split('?')[0] + '?action=verifikasi&id=' + id;
            <?php if (!empty($search)): ?>
            url += '&search=<?= urlencode($search) ?>';
            <?php endif; ?>
            window.location.href = url;
        }
    });
    return false;
}

function confirmKirim(id) {
    Swal.fire({
        title: 'Kirim Pesanan?',
        text: 'Pesanan akan dikirim ke customer',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#ff6b6b',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Kirim',
        cancelButtonText: 'Batal',
        background: '#121212',
        color: '#e0e0e0'
    }).then((result) => {
        if (result.isConfirmed) {
            let url = window.location.href.split('?')[0] + '?action=kirim&id=' + id;
            <?php if (!empty($search)): ?>
            url += '&search=<?= urlencode($search) ?>';
            <?php endif; ?>
            window.location.href = url;
        }
    });
    return false;
}

function confirmSelesai(id) {
    Swal.fire({
        title: 'Selesaikan Pesanan?',
        text: 'Pesanan akan ditandai selesai',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#ff6b6b',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Selesaikan',
        cancelButtonText: 'Batal',
        background: '#121212',
        color: '#e0e0e0'
    }).then((result) => {
        if (result.isConfirmed) {
            let url = window.location.href.split('?')[0] + '?action=selesai&id=' + id;
            <?php if (!empty($search)): ?>
            url += '&search=<?= urlencode($search) ?>';
            <?php endif; ?>
            window.location.href = url;
        }
    });
    return false;
}

// Detail Order
function detailOrder(id) {
    $('#modalDetailBody').html('<div class="text-center py-4">Loading...</div>');
    $('#modalDetail').modal('show');
    
    fetch('get_order_detail.php?id=' + id)
        .then(response => response.text())
        .then(html => {
            $('#modalDetailBody').html(html);
        })
        .catch(error => {
            $('#modalDetailBody').html('<div class="alert alert-danger">Gagal memuat data</div>');
        });
}

function lihatBukti(bukti) {
    $('#imgBukti').attr('src', '../uploads/bukti_pembayaran/' + bukti);
    $('#modalBukti').modal('show');
}
</script>
</body>
</html>