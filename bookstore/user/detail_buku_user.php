<?php
session_start();
include "../koneksi.php";

// Cek login user
if (!isset($_SESSION['user_login'])) {
    header("Location: ../auth/login_user.php");
    exit();
}

$nama = $_SESSION['nama'];
$email = $_SESSION['email'];
$id_user = $_SESSION['id_user'];

// Ambil ID buku dari URL
$id_buku = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_buku == 0) {
    header("Location: dashboard_user.php");
    exit();
}

// Ambil detail buku
$buku_query = mysqli_query($koneksi, "SELECT b.*, k.nama_kategori 
                                       FROM buku b 
                                       LEFT JOIN kategori k ON b.id_kategori = k.id_kategori 
                                       WHERE b.id_buku = $id_buku");

if (mysqli_num_rows($buku_query) == 0) {
    header("Location: dashboard_user.php");
    exit();
}

$buku = mysqli_fetch_assoc($buku_query);

// Format harga ke Rupiah
function format_rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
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
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 250px;
            min-height: 100vh;
        }

        .top-navbar {
            background: #1a1a1a;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
            position: sticky;
            top: 0;
            z-index: 99;
            border-bottom: 1px solid rgba(255,107,107,0.2);
        }

        .nav-greeting h4 {
            font-size: 18px;
            font-weight: 600;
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
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
            cursor: pointer;
            position: relative;
            box-shadow: 0 4px 15px rgba(255,107,107,0.3);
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
            width: 250px;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            z-index: 1000;
            border: 1px solid rgba(255,107,107,0.2);
        }
        
        .profile-dropdown.active .dropdown-menu-profile {
            opacity: 1;
            visibility: visible;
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

        .content-wrapper {
            padding: 25px 30px;
        }

        /* PAGE HEADER */
        .page-header {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            border-radius: 20px;
            padding: 20px 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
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

        .btn-back {
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.3);
            padding: 10px 24px;
            border-radius: 40px;
            color: white;
            font-weight: 500;
            font-size: 13px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-back:hover {
            background: rgba(255,255,255,0.3);
            color: white;
            transform: translateX(-3px);
        }

        /* DETAIL BODY */
        .detail-body {
            background: #1a1a1a;
            border-radius: 24px;
            padding: 35px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,107,107,0.1);
        }

        .book-detail-grid {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 40px;
        }

        .book-cover-large {
            background: #0f0f0f;
            border-radius: 20px;
            overflow: hidden;
            text-align: center;
            padding: 25px;
            border: 1px solid rgba(255,107,107,0.2);
            transition: all 0.3s;
        }

        .book-cover-large:hover {
            border-color: rgba(255,107,107,0.4);
            transform: translateY(-3px);
        }

        .book-cover-large img {
            width: 100%;
            max-height: 350px;
            object-fit: contain;
            border-radius: 12px;
        }

        .book-cover-large .no-image {
            padding: 60px 20px;
            text-align: center;
        }

        .book-cover-large .no-image i {
            font-size: 80px;
            margin-bottom: 15px;
            color: #ff8e53;
        }

        .book-cover-large .no-image p {
            color: #a0aec0;
        }

        .book-info-section {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .book-title-large {
            font-size: 28px;
            font-weight: 800;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0 0 8px;
        }

        .book-author-large {
            font-size: 16px;
            color: #a0aec0;
            margin-bottom: 10px;
        }

        .book-price-large {
            font-size: 32px;
            font-weight: 800;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-top: 5px;
        }

        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin: 10px 0;
        }

        .info-card {
            background: #0f0f0f;
            border-radius: 16px;
            padding: 14px 18px;
            border: 1px solid rgba(255,107,107,0.15);
            transition: all 0.3s;
        }

        .info-card:hover {
            border-color: rgba(255,107,107,0.35);
            background: #141414;
        }

        .info-card .label {
            font-size: 11px;
            color: #a0aec0;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-card .label i {
            color: #ff8e53;
            margin-right: 4px;
        }

        .info-card .value {
            font-size: 15px;
            font-weight: 600;
            color: white;
        }

        /* Deskripsi Box */
        .deskripsi-box {
            background: #0f0f0f;
            border-radius: 16px;
            padding: 18px 22px;
            border: 1px solid rgba(255,107,107,0.15);
            transition: all 0.3s;
        }

        .deskripsi-box:hover {
            border-color: rgba(255,107,107,0.35);
        }

        .deskripsi-box p {
            font-size: 14px;
            color: #e0e0e0;
            line-height: 1.7;
            margin: 0;
        }

        .info-label {
            font-size: 13px;
            font-weight: 700;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-label i {
            font-size: 14px;
            color: #ff8e53;
        }

        .text-muted {
            color: #a0aec0 !important;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .book-detail-grid {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            .book-cover-large {
                max-width: 280px;
                margin: 0 auto;
            }
            .info-grid {
                grid-template-columns: 1fr;
            }
            .detail-body {
                padding: 25px;
            }
        }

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
            .book-title-large {
                font-size: 22px;
            }
            .book-price-large {
                font-size: 24px;
            }
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 576px) {
            .nav-greeting p {
                display: none;
            }
            .detail-body {
                padding: 15px;
            }
            .info-card {
                padding: 10px 14px;
            }
        }
    </style>
</head>
<body>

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
                <h2><i class="bi bi-info-circle-fill me-2"></i> Detail Buku</h2>
                <p>Informasi lengkap tentang koleksi buku pilihan Anda</p>
            </div>
            <a href="dashboard_user.php" class="btn-back">
                <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
            </a>
        </div>

        <div class="detail-body">
            <div class="book-detail-grid">
                <!-- Cover Buku -->
                <div class="book-cover-large">
                    <?php 
                    $gambar_path = "";
                    if (!empty($buku['gambar'])) {
                        if (file_exists("../uploads/" . $buku['gambar'])) {
                            $gambar_path = "../uploads/" . $buku['gambar'];
                        } elseif (file_exists("../auth/uploads/" . $buku['gambar'])) {
                            $gambar_path = "../auth/uploads/" . $buku['gambar'];
                        }
                    }
                    
                    if (!empty($gambar_path)): ?>
                        <img src="<?= $gambar_path ?>" alt="<?= htmlspecialchars($buku['judul']) ?>">
                    <?php else: ?>
                        <div class="no-image">
                            <i class="bi bi-journal-bookmark-fill"></i>
                            <p>Tidak ada cover</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Informasi Buku -->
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

                    <!-- Info Grid -->
                    <div class="info-grid">
                        <div class="info-card">
                            <div class="label"><i class="bi bi-tag-fill"></i> Kategori</div>
                            <div class="value"><?= htmlspecialchars($buku['nama_kategori'] ?? 'Tidak Berkategori') ?></div>
                        </div>
                        <div class="info-card">
                            <div class="label"><i class="bi bi-box-seam"></i> Status Stok</div>
                            <div class="value">
                                <?php 
                                if ($buku['stok'] > 10) {
                                    echo '<span style="color: #22c55e;">✓ Tersedia</span>';
                                } elseif ($buku['stok'] > 0) {
                                    echo '<span style="color: #f59e0b;">⚠ Stok Terbatas</span>';
                                } else {
                                    echo '<span style="color: #ff6b6b;">✗ Habis</span>';
                                }
                                ?>
                                <span style="font-size: 12px; color: #a0aec0; margin-left: 5px;">(<?= $buku['stok'] ?> pcs)</span>
                            </div>
                        </div>
                        <div class="info-card">
                            <div class="label"><i class="bi bi-upc-scan"></i> ID Buku</div>
                            <div class="value">#<?= str_pad($buku['id_buku'], 4, '0', STR_PAD_LEFT) ?></div>
                        </div>
                        <div class="info-card">
                            <div class="label"><i class="bi bi-calendar3"></i> Ditambahkan</div>
                            <div class="value">
                                <?php 
                                if (!empty($buku['created_at'])) {
                                    echo date('d/m/Y', strtotime($buku['created_at']));
                                } else {
                                    echo '-';
                                }
                                ?>
                            </div>
                        </div>
                    </div>

                    <!-- Deskripsi -->
                    <div>
                        <div class="info-label">
                            <i class="bi bi-file-text-fill"></i> Deskripsi Buku
                        </div>
                        <div class="deskripsi-box">
                            <?php if (!empty($buku['deskripsi'])): ?>
                                <p><?= nl2br(htmlspecialchars($buku['deskripsi'])) ?></p>
                            <?php else: ?>
                                <p class="text-muted"><i class="bi bi-info-circle"></i> Belum ada deskripsi untuk buku ini.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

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
</script>

</body>
</html>