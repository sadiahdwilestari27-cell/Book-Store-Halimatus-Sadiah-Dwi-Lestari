<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['user_login'])) {
    header("Location: ../auth/login_user.php");
    exit();
}

$id_user = $_SESSION['id_user'];
$nama_user = $_SESSION['nama'];
$email = $_SESSION['email'];

// 1. Hitung Statistik
$stats_query = mysqli_query($koneksi, "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status_order = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status_order = 'diproses' THEN 1 ELSE 0 END) as proses,
    SUM(CASE WHEN status_order = 'dikirim' THEN 1 ELSE 0 END) as kirim,
    SUM(CASE WHEN status_order = 'selesai' THEN 1 ELSE 0 END) as selesai
    FROM orders WHERE id_user = $id_user AND status_pembayaran = 'sudah_bayar'");
$stats = mysqli_fetch_assoc($stats_query);

// 2. Ambil List Pesanan
$query = "SELECT o.*, p.bukti 
          FROM orders o 
          LEFT JOIN payment p ON o.id_order = p.id_order
          WHERE o.id_user = $id_user AND o.status_pembayaran = 'sudah_bayar'
          ORDER BY o.tanggal_order DESC";
$result = mysqli_query($koneksi, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pesanan Saya - Bookstore Empire</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: #0a0a0a; 
            color: #e0e0e0; 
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
        
        /* TOP NAVBAR */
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
        
        /* PAGE HEADER - DIPERBAGUS */
        .page-header { 
            background: linear-gradient(135deg, #ff6b6b, #ff8e53, #ffb347); 
            border-radius: 24px; 
            padding: 28px 32px; 
            margin-bottom: 30px; 
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.4); 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            flex-wrap: wrap; 
            gap: 20px;
            animation: fadeInUp 0.6s ease-out;
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: '📦';
            position: absolute;
            font-size: 120px;
            opacity: 0.08;
            right: -20px;
            bottom: -30px;
            pointer-events: none;
        }
        
        .page-header::after {
            content: '🛒';
            position: absolute;
            font-size: 80px;
            opacity: 0.08;
            left: -20px;
            top: -20px;
            pointer-events: none;
            transform: rotate(-15deg);
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .header-title h2 { 
            font-size: 24px; 
            font-weight: 800; 
            color: white; 
            margin: 0;
            letter-spacing: -0.5px;
        }
        
        .header-title p { 
            font-size: 13px; 
            color: rgba(255,255,255,0.85); 
            margin: 8px 0 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .header-title p i {
            font-size: 14px;
        }
        
        /* STATS CARDS - DIPERBAGUS */
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(5, 1fr); 
            gap: 18px; 
            margin-bottom: 30px; 
        }
        
        .stat-card { 
            background: linear-gradient(145deg, #121212, #0e0e0e);
            padding: 20px 15px; 
            border-radius: 20px; 
            text-align: center;
            border: 1px solid rgba(255,107,107,0.15); 
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            transition: all 0.3s ease; 
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,107,107,0.1), transparent);
            transition: left 0.5s;
        }
        
        .stat-card:hover::before {
            left: 100%;
        }
        
        .stat-card:hover { 
            transform: translateY(-5px); 
            border-color: rgba(255,107,107,0.4); 
            box-shadow: 0 15px 30px rgba(0,0,0,0.3);
        }
        
        .stat-card.active { 
            background: linear-gradient(145deg, #1a1a1a, #141414);
            border-color: #ff8e53; 
            box-shadow: 0 0 20px rgba(255,107,107,0.2);
        }
        
        .stat-card h3 { 
            font-size: 32px; 
            font-weight: 800; 
            margin: 0; 
            background: linear-gradient(135deg, #ff6b6b, #ff8e53); 
            -webkit-background-clip: text; 
            -webkit-text-fill-color: transparent;
            letter-spacing: -1px;
        }
        
        .stat-card p { 
            font-size: 11px; 
            font-weight: 600; 
            color: #888; 
            margin-top: 8px; 
            text-transform: uppercase; 
            letter-spacing: 1px;
        }
        
        /* TABEL - DIPERBAGUS */
        .table-wrapper {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
            scrollbar-color: #ff8e53 #2a2a2a;
        }
        
        .table-wrapper::-webkit-scrollbar {
            height: 6px;
        }
        
        .table-wrapper::-webkit-scrollbar-track {
            background: #2a2a2a;
            border-radius: 10px;
        }
        
        .table-wrapper::-webkit-scrollbar-thumb {
            background: #ff8e53;
            border-radius: 10px;
        }
        
        .content-card { 
            background: #121212; 
            border-radius: 24px; 
            padding: 5px; 
            border: 1px solid rgba(255,107,107,0.1);
            animation: fadeInUp 0.5s ease-out;
        }
        
        .order-table { 
            width: 100%; 
            border-collapse: collapse;
            min-width: 700px;
        }
        
        .order-table thead th {
            background: #0e0e0e; 
            padding: 18px 20px; 
            font-size: 12px;
            font-weight: 700;
            color: #ff8e53; 
            text-transform: uppercase; 
            letter-spacing: 0.8px;
            border-bottom: 2px solid rgba(255,107,107,0.2);
        }
        
        .order-table tbody tr { 
            transition: all 0.3s ease;
            animation: fadeInRow 0.4s ease-out backwards;
            animation-delay: calc(var(--row, 0) * 0.05s);
        }
        
        @keyframes fadeInRow {
            from { opacity: 0; transform: translateX(-10px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        .order-table tbody tr:hover { 
            background: rgba(255,107,107,0.05); 
        }
        
        .order-table tbody td { 
            padding: 18px 20px; 
            vertical-align: middle; 
            color: #e0e0e0; 
            border-bottom: 1px solid rgba(255,107,107,0.06);
        }
        
        .order-id { 
            font-weight: 800; 
            color: #ff8e53; 
            font-family: monospace;
            font-size: 14px;
        }
        
        .status-pill { 
            padding: 6px 14px; 
            border-radius: 30px; 
            font-size: 11px; 
            font-weight: 700; 
            display: inline-flex; 
            align-items: center; 
            gap: 6px;
        }
        
        .pill-pending { background: rgba(245,158,11,0.12); color: #f59e0b; border: 1px solid rgba(245,158,11,0.3); }
        .pill-proses { background: rgba(59,130,246,0.12); color: #3b82f6; border: 1px solid rgba(59,130,246,0.3); }
        .pill-kirim { background: rgba(2,132,199,0.12); color: #0284c7; border: 1px solid rgba(2,132,199,0.3); }
        .pill-selesai { background: rgba(34,197,94,0.12); color: #22c55e; border: 1px solid rgba(34,197,94,0.3); }

        .btn-detail-premium { 
            background: linear-gradient(135deg, #ff6b6b, #ff8e53); 
            color: white; 
            border: none; 
            padding: 8px 20px; 
            border-radius: 30px; 
            font-size: 12px; 
            font-weight: 600;
            transition: all 0.3s ease; 
            box-shadow: 0 4px 15px rgba(255,107,107,0.3);
            white-space: nowrap;
        }
        
        .btn-detail-premium:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 8px 20px rgba(255,107,107,0.4); 
        }

        /* MODAL */
        .modal-content { 
            border-radius: 24px; 
            background: #121212; 
            border: 1px solid rgba(255,107,107,0.25);
            animation: modalFadeIn 0.3s ease-out;
        }
        
        @keyframes modalFadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        
        .text-muted { color: #888 !important; }
        
        /* EMPTY STATE */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: #0e0e0e;
            border-radius: 20px;
        }
        
        .empty-state i {
            font-size: 64px;
            color: #ff8e53;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        .empty-state h5 {
            font-size: 18px;
            color: white;
            margin-bottom: 8px;
        }
        
        .empty-state p {
            color: #888;
        }

        @media (max-width: 1200px) {
            .stats-grid { gap: 15px; }
        }
        
        @media (max-width: 992px) { 
            .main-content { margin-left: 70px; } 
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 15px; }
            .floating-books-left { left: 90px; }
        }
        
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .floating-books, .floating-books-left { display: none; }
            .page-header { flex-direction: column; align-items: flex-start; }
            .page-header { padding: 20px 25px; }
            .header-title h2 { font-size: 20px; }
            .stat-card h3 { font-size: 26px; }
            .content-wrapper { padding: 15px; }
        }
    </style>
</head>
<body>

<!-- FLOATING DECORATION -->
<div class="floating-books">📚</div>
<div class="floating-books-left">📖</div>

<?php include 'sidebar_user.php'; ?>

<div class="main-content">
    <div class="top-navbar">
        <div class="nav-greeting">
            <h4>📚 Bookstore, User Panel</h4>
            <p>Kelola pesanan Anda di sini</p>
        </div>
        <div class="nav-profile">
            <div class="date-time">
                <div class="time" id="navTime">--:--</div>
                <div class="date" id="navDate">--</div>
            </div>
            <div class="profile-dropdown" id="profileDropdown">
                <div class="avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                <div class="dropdown-menu-profile">
                    <div class="dropdown-header">
                        <div class="user-name"><?= htmlspecialchars($nama_user) ?></div>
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
                <h2><i class="bi bi-cart-check-fill me-2"></i> Pesanan Saya</h2>
                <p>
                    <i class="bi bi-clock-history"></i> Lihat status pesanan dan riwayat belanja Anda
                </p>
            </div>
            <div class="header-stats">
                <div class="d-flex gap-2">
                    <span class="badge bg-dark px-3 py-2 rounded-pill">
                        <i class="bi bi-box-seam me-1"></i> <?= $stats['total'] ?? 0 ?> Total
                    </span>
                </div>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card active" onclick="filterStatus('all', this)" style="--i: 1">
                <h3><?= $stats['total'] ?? 0 ?></h3>
                <p>Semua Pesanan</p>
            </div>
            <div class="stat-card" onclick="filterStatus('pending', this)" style="--i: 2">
                <h3><?= $stats['pending'] ?? 0 ?></h3>
                <p>Menunggu Verifikasi</p>
            </div>
            <div class="stat-card" onclick="filterStatus('diproses', this)" style="--i: 3">
                <h3><?= $stats['proses'] ?? 0 ?></h3>
                <p>Sedang Diproses</p>
            </div>
            <div class="stat-card" onclick="filterStatus('dikirim', this)" style="--i: 4">
                <h3><?= $stats['kirim'] ?? 0 ?></h3>
                <p>Dikirim</p>
            </div>
            <div class="stat-card" onclick="filterStatus('selesai', this)" style="--i: 5">
                <h3><?= $stats['selesai'] ?? 0 ?></h3>
                <p>Selesai</p>
            </div>
        </div>

        <div class="content-card">
            <div class="table-wrapper">
                <table class="order-table">
                    <thead>
                        <tr>
                            <th>ID Order</th>
                            <th>Tanggal</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="orderTableBody">
                        <?php if(mysqli_num_rows($result) == 0): ?>
                            <tr><td colspan="5" class="text-center py-5">
                                <div class="empty-state">
                                    <i class="bi bi-inbox-fill"></i>
                                    <h5>Belum Ada Pesanan</h5>
                                    <p>Anda belum memiliki riwayat pesanan</p>
                                </div>
                             </td>
                            </tr>
                        <?php else: 
                            $rowIndex = 0;
                            while($row = mysqli_fetch_assoc($result)): 
                                $rowIndex++;
                                $st = $row['status_order'];
                                $pill = "pill-pending"; $txt = "Menunggu Verifikasi"; $icon = "bi-clock";
                                if($st == 'diproses') { $pill = "pill-proses"; $txt = "Sedang Diproses"; $icon = "bi-box-seam"; }
                                elseif($st == 'dikirim') { $pill = "pill-kirim"; $txt = "Dikirim"; $icon = "bi-truck"; }
                                elseif($st == 'selesai') { $pill = "pill-selesai"; $txt = "Selesai"; $icon = "bi-check-circle"; }
                        ?>
                                <tr class="order-row" data-status="<?= $st ?>" style="--row: <?= $rowIndex ?>">
                                    <td><span class="order-id">#<?= str_pad($row['id_order'], 5, '0', STR_PAD_LEFT) ?></span></td>
                                    <td>
                                        <div class="fw-bold" style="font-size: 13px;"><?= date('d/m/Y', strtotime($row['tanggal_order'])) ?></div>
                                        <small class="text-muted" style="font-size: 11px;"><?= date('H:i', strtotime($row['tanggal_order'])) ?> WIB</small>
                                    </td>
                                    <td><span class="fw-bold" style="color: #22c55e;">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></span></td>
                                    <td><span class="status-pill <?= $pill ?>"><i class="bi <?= $icon ?>"></i> <?= $txt ?></span></td>
                                    <td class="text-center">
                                        <button class="btn-detail-premium" onclick="detailOrder(<?= $row['id_order'] ?>)">
                                            <i class="bi bi-eye-fill me-1"></i> Detail
                                        </button>
                                    </td>
                                </tr>
                        <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<div class="modal fade" id="modalDetail" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="border-bottom: 1px solid rgba(255,107,107,0.1); padding: 18px 25px;">
                <h5 class="modal-title fw-bold" style="background: linear-gradient(135deg, #ff6b6b, #ff8e53); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                    <i class="bi bi-receipt me-2"></i> Detail Pesanan
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="modalDetailBody">
                <div class="text-center py-5">
                    <div class="spinner-border" style="color: #ff8e53;"></div>
                    <p class="mt-3 text-muted">Memuat data...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Jam & Tanggal
function updateNavClock() {
    const now = new Date();
    document.getElementById('navTime').innerText = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    document.getElementById('navDate').innerText = now.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
}
setInterval(updateNavClock, 1000); updateNavClock();

// Toggle Dropdown Profile
const profileDropdown = document.getElementById('profileDropdown');
if (profileDropdown) {
    profileDropdown.addEventListener('click', (e) => {
        e.stopPropagation();
        profileDropdown.classList.toggle('active');
    });
    document.addEventListener('click', () => profileDropdown.classList.remove('active'));
}

// FUNGSI FILTER STATUS
function filterStatus(status, element) {
    document.querySelectorAll('.stat-card').forEach(card => card.classList.remove('active'));
    element.classList.add('active');

    const rows = document.querySelectorAll('.order-row');
    rows.forEach(row => {
        if (status === 'all' || row.getAttribute('data-status') === status) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Modal Detail
function detailOrder(id) {
    $('#modalDetailBody').html('<div class="text-center py-5"><div class="spinner-border" style="color: #ff8e53;"></div><p class="mt-3 text-muted">Memuat data...</p></div>');
    $('#modalDetail').modal('show');
    $.ajax({
        url: 'get_order_detail_user.php',
        type: 'GET',
        data: { id: id },
        success: function(res) { $('#modalDetailBody').html(res); },
        error: function() { $('#modalDetailBody').html('<div class="alert alert-danger m-3">Gagal memuat data. Silakan coba lagi.</div>'); }
    });
}
</script>
</body>
</html>