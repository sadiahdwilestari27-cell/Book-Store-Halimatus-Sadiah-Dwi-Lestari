<?php
session_set_cookie_params(0);
session_start();
include '../koneksi.php';

// Cek login
if (!isset($_SESSION['admin_login'])) {
    header("Location: ../auth/login_admin.php");
    exit();
}

$admin_username = $_SESSION['username'];
$query = mysqli_query($koneksi, "SELECT * FROM admin WHERE username='$admin_username'");
$data_admin = mysqli_fetch_assoc($query);

// ================= STATISTIK =================
$total_member = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM user"))['total'];
$total_buku = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM buku"))['total'];
$total_pesanan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM orders"))['total'];
$pesanan_pending = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM orders WHERE status_order = 'pending'"))['total'];

// Data Member Terbaru
$member_terbaru = mysqli_query($koneksi, "SELECT * FROM user ORDER BY created_at DESC LIMIT 5");

// Data Pesanan Terbaru
$pesanan_terbaru = mysqli_query($koneksi, "SELECT o.*, u.nama FROM orders o LEFT JOIN user u ON o.id_user = u.id_user ORDER BY o.tanggal_order DESC LIMIT 5");

date_default_timezone_set('Asia/Jakarta');
$last_update = date('d/m/Y H:i:s');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - BookStore Empire</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
            content: '📊';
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #121212;
            border-radius: 20px;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,107,107,0.15);
            animation: fadeInScale 0.5s ease-out backwards;
            animation-delay: calc(var(--i, 0) * 0.08s);
        }
        
        @keyframes fadeInScale {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.4);
            border-color: rgba(255,107,107,0.3);
        }

        .stat-info h6 {
            font-size: 12px;
            color: #888;
            margin-bottom: 5px;
        }

        .stat-info h3 {
            font-size: 28px;
            font-weight: 800;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: rgba(255,107,107,0.1);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-icon i {
            font-size: 24px;
            color: #ff8e53;
        }

        .two-columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }

        .card-custom {
            background: #121212;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,107,107,0.15);
            animation: fadeInUp 0.5s ease-out;
        }

        .card-header-custom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid rgba(255,107,107,0.2);
        }

        .card-header-custom h5 {
            font-size: 16px;
            font-weight: 700;
            color: #ff8e53;
            margin: 0;
        }

        .card-header-custom a {
            color: #ff8e53 !important;
            font-size: 12px;
            transition: 0.3s;
        }
        .card-header-custom a:hover {
            color: #ff6b6b !important;
        }

        .table-custom {
            width: 100%;
            font-size: 13px;
        }

        .table-custom th {
            color: #888;
            font-weight: 600;
            padding-bottom: 10px;
            text-align: left;
        }

        .table-custom td {
            padding: 12px 0;
            border-bottom: 1px solid rgba(255,107,107,0.1);
            color: #e0e0e0;
        }

        .badge-status {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-success { background: rgba(34,197,94,0.12); color: #22c55e; border: 1px solid rgba(34,197,94,0.3); }
        .badge-warning { background: rgba(245,158,11,0.12); color: #f59e0b; border: 1px solid rgba(245,158,11,0.3); }
        .badge-info { background: rgba(59,130,246,0.12); color: #3b82f6; border: 1px solid rgba(59,130,246,0.3); }
        .badge-primary { background: rgba(99,102,241,0.12); color: #6366f1; border: 1px solid rgba(99,102,241,0.3); }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .action-btn {
            background: #121212;
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            text-decoration: none;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            display: block;
            border: 1px solid rgba(255,107,107,0.15);
            animation: fadeInScale 0.5s ease-out backwards;
            animation-delay: calc(var(--j, 0) * 0.08s);
        }

        .action-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.4);
            border-color: rgba(255,107,107,0.3);
        }

        .action-btn i {
            font-size: 32px;
            color: #ff8e53;
            margin-bottom: 10px;
        }

        .action-btn h6 {
            font-size: 14px;
            font-weight: 600;
            color: white;
            margin: 0;
        }

        .action-btn p {
            font-size: 11px;
            color: #888;
            margin: 5px 0 0;
        }

        .info-system {
            background: #121212;
            border-radius: 16px;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            border: 1px solid rgba(255,107,107,0.15);
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12px;
            color: #888;
        }

        .info-item i {
            font-size: 14px;
            color: #ff8e53;
        }

        .info-item strong {
            color: #22c55e;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 70px;
            }
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            .two-columns {
                grid-template-columns: 1fr;
            }
            .quick-actions {
                grid-template-columns: 1fr;
            }
            .top-navbar {
                padding: 12px 20px;
            }
            .content-wrapper {
                padding: 20px;
            }
            .floating-books-left {
                left: 90px;
            }
        }
        
        @media (max-width: 576px) {
            .floating-books, .floating-books-left {
                display: none;
            }
            .page-header {
                flex-direction: column;
                align-items: flex-start;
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
            <h4>📚 Welcome back, <?= htmlspecialchars($data_admin['nama'] ?? 'Admin') ?>!</h4>
            <p>Kelola toko buku Anda dengan mudah di sini</p>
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
        
        <div class="page-header">
            <div class="header-title">
                <h2><i class="bi bi-speedometer2 me-2"></i> Dashboard Admin</h2>
                <p>Selamat datang di panel administrasi BookStore Empire</p>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card" style="--i: 1">
                <div class="stat-info">
                    <h6>Total Member</h6>
                    <h3><?= number_format($total_member) ?></h3>
                </div>
                <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
            </div>
            <div class="stat-card" style="--i: 2">
                <div class="stat-info">
                    <h6>Total Buku</h6>
                    <h3><?= number_format($total_buku) ?></h3>
                </div>
                <div class="stat-icon"><i class="bi bi-journal-bookmark-fill"></i></div>
            </div>
            <div class="stat-card" style="--i: 3">
                <div class="stat-info">
                    <h6>Total Pesanan</h6>
                    <h3><?= number_format($total_pesanan) ?></h3>
                </div>
                <div class="stat-icon"><i class="bi bi-cart-fill"></i></div>
            </div>
            <div class="stat-card" style="--i: 4">
                <div class="stat-info">
                    <h6>Pending</h6>
                    <h3><?= number_format($pesanan_pending) ?></h3>
                </div>
                <div class="stat-icon"><i class="bi bi-clock-fill"></i></div>
            </div>
        </div>

        <div class="two-columns">
            <div class="card-custom">
                <div class="card-header-custom">
                    <h5><i class="bi bi-person-plus-fill me-2"></i> Member Terbaru</h5>
                    <a href="member_admin.php" class="text-decoration-none">Lihat Semua →</a>
                </div>
                <table class="table-custom">
                    <thead>
                        <tr><th>Nama</th><th>Email</th><th>Tanggal</th></tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($member_terbaru)): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nama']) ?></td>
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if(mysqli_num_rows($member_terbaru) == 0): ?>
                        <tr><td colspan="3" class="text-center py-3">Belum ada member</td><\/tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="card-custom">
                <div class="card-header-custom">
                    <h5><i class="bi bi-cart-fill me-2"></i> Pesanan Terbaru</h5>
                    <a href="pesanan_admin.php" class="text-decoration-none">Lihat Semua →</a>
                </div>
                <table class="table-custom">
                    <thead>
                        <tr><th>Member</th><th>Total</th><th>Status</th><th>Tanggal</th></tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($pesanan_terbaru)): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nama'] ?? 'Guest') ?></td>
                            <td>Rp <?= number_format($row['total_harga'] ?? 0, 0, ',', '.') ?></td>
                            <td>
                                <span class="badge-status 
                                    <?= $row['status_order'] == 'selesai' ? 'badge-success' : 
                                       ($row['status_order'] == 'pending' ? 'badge-warning' : 
                                       ($row['status_order'] == 'diproses' ? 'badge-info' : 'badge-primary')) ?>">
                                    <?= strtoupper($row['status_order'] ?? 'PENDING') ?>
                                </span>
                             </td>
                            <td><?= date('d/m/Y', strtotime($row['tanggal_order'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if(mysqli_num_rows($pesanan_terbaru) == 0): ?>
                        <tr><td colspan="4" class="text-center py-3">Belum ada pesanan</td><\/tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="quick-actions">
            <a href="tambah_buku.php" class="action-btn" style="--j: 1">
                <i class="bi bi-plus-circle-fill"></i>
                <h6>Tambah Buku</h6>
                <p>Menambahkan buku baru</p>
            </a>
            <a href="pesanan_admin.php" class="action-btn" style="--j: 2">
                <i class="bi bi-cart-fill"></i>
                <h6>Lihat Pesanan</h6>
                <p>Kelola pesanan masuk</p>
            </a>
            <a href="member_admin.php" class="action-btn" style="--j: 3">
                <i class="bi bi-people-fill"></i>
                <h6>Kelola Member</h6>
                <p>Lihat data member</p>
            </a>
        </div>

        <div class="info-system">
            <div class="info-item"><i class="bi bi-shield-check"></i> Status: <strong style="color:#22c55e;">Berjalan Normal</strong></div>
            <div class="info-item"><i class="bi bi-database"></i> Database: <strong style="color:#22c55e;">Terkoneksi</strong></div>
            <div class="info-item"><i class="bi bi-clock-history"></i> Last Update: <?= $last_update ?></div>
            <div class="info-item"><i class="bi bi-person-badge"></i> Admin: <?= htmlspecialchars($data_admin['username'] ?? 'Admin') ?></div>
        </div>

    </div>
</div>

<script>
function updateNavClock() {
    const now = new Date();
    document.getElementById('navTime').innerText = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    document.getElementById('navDate').innerText = now.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
}
setInterval(updateNavClock, 1000);
updateNavClock();
</script>

</body>
</html>