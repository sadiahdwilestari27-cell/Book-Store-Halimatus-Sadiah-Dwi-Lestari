<?php
session_start();
include '../koneksi.php';

// Cek login
if (!isset($_SESSION['admin_login'])) {
    header("Location: login_admin.php");
    exit();
}

$admin_username = $_SESSION['username'];
$query = mysqli_query($koneksi, "SELECT * FROM admin WHERE username='$admin_username'");
$data_admin = mysqli_fetch_assoc($query);

// Ambil ID buku dari URL
$id_buku = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_buku == 0) {
    header("Location: buku.php");
    exit();
}

// Ambil detail buku
$buku_query = mysqli_query($koneksi, "SELECT b.*, k.nama_kategori 
                                       FROM buku b 
                                       LEFT JOIN kategori k ON b.id_kategori = k.id_kategori 
                                       WHERE b.id_buku = $id_buku");

if (mysqli_num_rows($buku_query) == 0) {
    header("Location: buku.php");
    exit();
}

$buku = mysqli_fetch_assoc($buku_query);

// Format harga ke Rupiah
function format_rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

// Fungsi untuk mendapatkan badge kategori
function get_kategori_badge($kategori) {
    if ($kategori == 'Fiksi') {
        return '<span class="kategori-badge kategori-fiksi"><i class="bi bi-book-fill me-1"></i> ' . $kategori . '</span>';
    } elseif ($kategori == 'Nonfiksi') {
        return '<span class="kategori-badge kategori-nonfiksi"><i class="bi bi-journal-bookmark-fill me-1"></i> ' . $kategori . '</span>';
    } elseif ($kategori == 'Jurnal') {
        return '<span class="kategori-badge kategori-jurnal"><i class="bi bi-newspaper me-1"></i> ' . $kategori . '</span>';
    } else {
        return '<span class="kategori-badge kategori-default"><i class="bi bi-tag-fill me-1"></i> ' . ($kategori ?? 'Tidak Berkategori') . '</span>';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Buku - <?= htmlspecialchars($buku['judul']) ?></title>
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

        /* MAIN CONTENT */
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

        /* DETAIL CONTAINER */
        .detail-container {
            background: #121212;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,107,107,0.15);
            animation: fadeInUp 0.5s ease-out;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .detail-header {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53, #ffb347);
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            position: relative;
            overflow: hidden;
        }
        
        .detail-header::before {
            content: '📖';
            position: absolute;
            font-size: 80px;
            opacity: 0.1;
            right: -20px;
            bottom: -20px;
            pointer-events: none;
        }

        .detail-header h3 {
            font-size: 20px;
            font-weight: 800;
            color: white;
            margin: 0;
        }

        .detail-header p {
            font-size: 12px;
            color: rgba(255,255,255,0.85);
            margin: 5px 0 0;
        }

        .btn-back {
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            padding: 8px 20px;
            border-radius: 30px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-back:hover {
            background: rgba(255,255,255,0.25);
            color: white;
            transform: translateX(-3px);
        }

        .detail-body {
            padding: 30px;
        }

        /* BOOK DETAIL GRID */
        .book-detail-grid {
            display: grid;
            grid-template-columns: 260px 1fr;
            gap: 30px;
        }

        /* BOOK COVER */
        .book-cover-large {
            background: #0a0a0a;
            border-radius: 20px;
            overflow: hidden;
            text-align: center;
            padding: 20px;
            border: 1px solid rgba(255,107,107,0.2);
            transition: all 0.3s;
        }
        
        .book-cover-large:hover {
            transform: translateY(-3px);
            border-color: rgba(255,107,107,0.4);
        }

        .book-cover-large img {
            width: 100%;
            max-height: 300px;
            object-fit: contain;
            border-radius: 10px;
        }

        .book-cover-large .no-image {
            padding: 50px 20px;
            text-align: center;
            color: #ff8e53;
        }

        .book-cover-large .no-image i {
            font-size: 70px;
            margin-bottom: 10px;
            color: #ff8e53;
        }

        .book-cover-large .no-image p {
            font-size: 12px;
            margin: 0;
            color: #888;
        }

        /* BOOK INFO */
        .book-info-section {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .info-group {
            border-bottom: 1px solid rgba(255,107,107,0.1);
            padding-bottom: 12px;
        }

        .info-label {
            font-size: 11px;
            font-weight: 600;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 14px;
            font-weight: 500;
            color: #e0e0e0;
        }

        .book-title-large {
            font-size: 24px;
            font-weight: 800;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0 0 5px;
        }

        .book-author-large {
            font-size: 14px;
            color: #888;
            margin-bottom: 10px;
        }

        .book-price-large {
            font-size: 26px;
            font-weight: 800;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .book-stock-large {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 18px;
            font-size: 12px;
            font-weight: 600;
        }

        .stock-available {
            background: rgba(34,197,94,0.12);
            color: #22c55e;
            border: 1px solid rgba(34,197,94,0.3);
        }

        .stock-low {
            background: rgba(245,158,11,0.12);
            color: #f59e0b;
            border: 1px solid rgba(245,158,11,0.3);
        }

        .stock-out {
            background: rgba(239,68,68,0.12);
            color: #ff6b6b;
            border: 1px solid rgba(239,68,68,0.3);
        }

        .deskripsi-box {
            background: #0a0a0a;
            border-radius: 12px;
            padding: 12px 15px;
            margin-top: 5px;
            border: 1px solid rgba(255,107,107,0.1);
        }

        .deskripsi-box p {
            font-size: 13px;
            color: #e0e0e0;
            line-height: 1.6;
            margin: 0;
        }

        /* Kategori Badge */
        .kategori-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 18px;
            font-size: 12px;
            font-weight: 600;
        }

        .kategori-fiksi {
            background: rgba(59,130,246,0.12);
            color: #3b82f6;
            border: 1px solid rgba(59,130,246,0.3);
        }

        .kategori-nonfiksi {
            background: rgba(34,197,94,0.12);
            color: #22c55e;
            border: 1px solid rgba(34,197,94,0.3);
        }

        .kategori-jurnal {
            background: rgba(245,158,11,0.12);
            color: #f59e0b;
            border: 1px solid rgba(245,158,11,0.3);
        }

        .kategori-default {
            background: rgba(100,116,139,0.12);
            color: #a0aec0;
            border: 1px solid rgba(100,116,139,0.3);
        }

        /* META INFO */
        .meta-info {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 10px;
            padding: 10px 12px;
            background: #0a0a0a;
            border-radius: 10px;
            border: 1px solid rgba(255,107,107,0.1);
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            color: #888;
        }

        .meta-item i {
            font-size: 12px;
            color: #ff8e53;
        }
        
        .text-muted {
            color: #888 !important;
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 70px;
            }
            .content-wrapper {
                padding: 15px;
            }
            .detail-body {
                padding: 20px;
            }
            .book-detail-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            .book-cover-large {
                max-width: 220px;
                margin: 0 auto;
            }
            .detail-header {
                padding: 15px 20px;
            }
            .floating-books-left {
                left: 90px;
            }
        }
        
        @media (max-width: 576px) {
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

<!-- INCLUDE SIDEBAR -->
<?php include 'sidebar_admin.php'; ?>

<!-- MAIN CONTENT -->
<div class="main-content">
    <div class="top-navbar">
        <div class="nav-greeting">
            <h4>📚 Bookstore, Admin Panel</h4>
            <p>Detail informasi buku</p>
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
        <div class="detail-container">
            <!-- HEADER -->
            <div class="detail-header">
                <div>
                    <h3><i class="bi bi-info-circle-fill me-2"></i> Detail Buku</h3>
                    <p>Informasi lengkap tentang buku yang dipilih</p>
                </div>
                <a href="buku.php" class="btn-back">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>

            <!-- BODY -->
            <div class="detail-body">
                <div class="book-detail-grid">
                    <!-- Bagian Cover Buku -->
                    <div class="book-cover-large">
                        <?php if (!empty($buku['gambar']) && file_exists("../uploads/" . $buku['gambar'])): ?>
                            <img src="../uploads/<?= $buku['gambar'] ?>" alt="<?= htmlspecialchars($buku['judul']) ?>">
                        <?php else: ?>
                            <div class="no-image">
                                <i class="bi bi-journal-bookmark-fill"></i>
                                <p>Tidak ada cover</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Bagian Informasi Buku -->
                    <div class="book-info-section">
                        <div>
                            <h1 class="book-title-large"><?= htmlspecialchars($buku['judul']) ?></h1>
                            <div class="book-author-large">
                                <i class="bi bi-person-fill me-1"></i> 
                                <?= htmlspecialchars($buku['penulis'] ?? 'Penulis tidak diketahui') ?>
                            </div>
                            <div class="book-price-large">
                                <?= format_rupiah($buku['harga']) ?>
                            </div>
                        </div>

                        <div class="info-group">
                            <div class="info-label">Kategori</div>
                            <div class="info-value">
                                <?= get_kategori_badge($buku['nama_kategori']) ?>
                            </div>
                        </div>

                        <div class="info-group">
                            <div class="info-label">Status Stok</div>
                            <div class="info-value">
                                <?php 
                                if ($buku['stok'] > 10) {
                                    $stock_class = 'stock-available';
                                    $stock_text = 'Tersedia';
                                } elseif ($buku['stok'] > 0) {
                                    $stock_class = 'stock-low';
                                    $stock_text = 'Stok Terbatas';
                                } else {
                                    $stock_class = 'stock-out';
                                    $stock_text = 'Habis';
                                }
                                ?>
                                <span class="book-stock-large <?= $stock_class ?>">
                                    <i class="bi bi-box-seam-fill me-1"></i>
                                    <?= $stock_text ?> (<?= $buku['stok'] ?> pcs)
                                </span>
                            </div>
                        </div>

                        <div class="info-group">
                            <div class="info-label">Deskripsi</div>
                            <div class="deskripsi-box">
                                <?php if (!empty($buku['deskripsi'])): ?>
                                    <p><?= nl2br(htmlspecialchars($buku['deskripsi'])) ?></p>
                                <?php else: ?>
                                    <p class="text-muted"><i class="bi bi-file-text"></i> Belum ada deskripsi untuk buku ini.</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Meta Informasi -->
                        <div class="meta-info">
                            <div class="meta-item">
                                <i class="bi bi-calendar3"></i>
                                <span>Ditambahkan: <?= date('d/m/Y', strtotime($buku['created_at'])) ?></span>
                            </div>
                            <div class="meta-item">
                                <i class="bi bi-hash"></i>
                                <span>ID Buku: #<?= $buku['id_buku'] ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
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