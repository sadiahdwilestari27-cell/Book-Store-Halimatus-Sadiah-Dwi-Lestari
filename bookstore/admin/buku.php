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

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search
$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';

// Query buku dengan pencarian
if (!empty($search)) {
    $buku_query = mysqli_query($koneksi, "SELECT b.*, k.nama_kategori 
                                          FROM buku b 
                                          LEFT JOIN kategori k ON b.id_kategori = k.id_kategori 
                                          WHERE b.judul LIKE '%$search%' 
                                          OR b.penulis LIKE '%$search%'
                                          OR k.nama_kategori LIKE '%$search%'
                                          ORDER BY b.id_buku DESC 
                                          LIMIT $offset, $limit");
    
    $total_query = mysqli_query($koneksi, "SELECT COUNT(*) as total 
                                           FROM buku b 
                                           LEFT JOIN kategori k ON b.id_kategori = k.id_kategori 
                                           WHERE b.judul LIKE '%$search%' 
                                           OR b.penulis LIKE '%$search%'
                                           OR k.nama_kategori LIKE '%$search%'");
} else {
    $buku_query = mysqli_query($koneksi, "SELECT b.*, k.nama_kategori 
                                          FROM buku b 
                                          LEFT JOIN kategori k ON b.id_kategori = k.id_kategori 
                                          ORDER BY b.id_buku DESC 
                                          LIMIT $offset, $limit");
    
    $total_query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM buku");
}

$total_data = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total_data / $limit);

// Proses Hapus buku
if (isset($_POST['delete_id'])) {
    $id_buku = (int)$_POST['delete_id'];
    
    // Ambil nama file gambar sebelum hapus
    $gambar_query = mysqli_query($koneksi, "SELECT gambar FROM buku WHERE id_buku = $id_buku");
    $gambar_data = mysqli_fetch_assoc($gambar_query);
    
    if ($gambar_data && $gambar_data['gambar']) {
        $paths_to_check = [
            "../uploads/" . $gambar_data['gambar'],
            "../assets/" . $gambar_data['gambar'],
            "../auth/uploads/" . $gambar_data['gambar'],
            "uploads/" . $gambar_data['gambar'],
            "assets/" . $gambar_data['gambar']
        ];
        
        foreach ($paths_to_check as $path) {
            if (file_exists($path)) {
                unlink($path);
                break;
            }
        }
    }
    
    if (mysqli_query($koneksi, "DELETE FROM buku WHERE id_buku = $id_buku")) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit();
}

// Fungsi untuk mendapatkan URL gambar yang benar
function getImageUrl($gambar) {
    if (empty($gambar)) {
        return '';
    }
    
    $paths = [
        '../uploads/' . $gambar,
        '../assets/' . $gambar,
        '../assets/uploads/' . $gambar,
        '../auth/uploads/' . $gambar,
        'uploads/' . $gambar,
        'assets/' . $gambar
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path)) {
            return $path;
        }
    }
    
    return '';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Buku - Admin BookStore</title>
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
            content: '📖';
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
            transition: all 0.3s;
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

        .btn-add {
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
            box-shadow: 0 4px 15px rgba(34,197,94,0.3);
        }

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(34,197,94,0.4);
            color: white;
        }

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

        .btn-reset:hover {
            background: rgba(255,255,255,0.25);
            color: white;
        }

        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .book-card {
            background: #121212;
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,107,107,0.15);
            animation: fadeInScale 0.5s ease-out backwards;
            animation-delay: calc(var(--i, 0) * 0.05s);
        }
        
        @keyframes fadeInScale {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }

        .book-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.4);
            border-color: rgba(255,107,107,0.3);
        }

        .book-cover {
            height: 220px;
            background: linear-gradient(135deg, #1a1a1a, #0f0f0f);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        .book-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s;
        }

        .book-card:hover .book-cover img {
            transform: scale(1.05);
        }

        .book-cover .no-image {
            text-align: center;
            color: #ff8e53;
        }

        .book-cover .no-image i {
            font-size: 48px;
            margin-bottom: 10px;
            color: #ff8e53;
            opacity: 0.7;
        }

        .book-cover .no-image p {
            font-size: 11px;
            margin: 0;
            color: #888;
        }

        .book-info {
            padding: 15px;
        }

        .book-title {
            font-size: 14px;
            font-weight: 700;
            color: white;
            margin-bottom: 5px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            line-clamp: 2;
            overflow: hidden;
        }

        .book-author {
            font-size: 11px;
            color: #888;
            margin-bottom: 8px;
        }

        .book-price {
            font-size: 15px;
            font-weight: 700;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }

        .book-stock {
            font-size: 10px;
            color: #888;
            margin-bottom: 12px;
        }

        .book-stock span {
            font-weight: 600;
            color: #22c55e;
        }

        .book-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 5px;
        }

        .btn-detail {
            background: rgba(255,107,107,0.1);
            border: 1px solid rgba(255,107,107,0.2);
            padding: 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            color: #ff8e53;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .btn-detail:hover {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            border-color: transparent;
        }

        .btn-action-group {
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .btn-edit {
            background: #3b82f6;
            color: white;
            padding: 8px 0;
            border-radius: 10px;
            font-size: 12px;
            text-decoration: none;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            flex: 1;
        }

        .btn-edit:hover {
            background: #2563eb;
            color: white;
            transform: translateY(-2px);
        }

        .btn-delete {
            background: rgba(239,68,68,0.15);
            border: 1px solid #ff6b6b;
            color: #ff6b6b;
            padding: 8px 0;
            border-radius: 10px;
            font-size: 12px;
            text-decoration: none;
            transition: all 0.3s;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            flex: 1;
        }

        .btn-delete:hover {
            background: #ff6b6b;
            color: white;
            transform: translateY(-2px);
            border-color: transparent;
        }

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

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: #121212;
            border-radius: 20px;
            border: 1px solid rgba(255,107,107,0.15);
            animation: fadeInUp 0.5s ease-out;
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
            .btn-add {
                width: 100%;
                justify-content: center;
            }
            .floating-books-left {
                left: 90px;
            }
        }

        @media (max-width: 768px) {
            .content-wrapper {
                padding: 15px;
            }
            .books-grid {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
                gap: 15px;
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
            <h4>📚 Bookstore, Admin Panel</h4>
            <p>Kelola data buku dengan mudah di sini</p>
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
                <h2><i class="bi bi-journal-bookmark-fill me-2"></i> Data Buku</h2>
                <p>Kelola semua koleksi buku yang tersedia di toko Anda</p>
            </div>
            <div class="header-actions">
                <form method="GET" action="" class="search-box">
                    <input type="text" name="search" placeholder="Cari buku..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit"><i class="bi bi-search me-1"></i> Cari</button>
                    <?php if (!empty($search)): ?>
                        <a href="buku.php" class="btn-reset"><i class="bi bi-x-lg me-1"></i> Reset</a>
                    <?php endif; ?>
                </form>
                <a href="tambah_buku.php" class="btn-add">
                    <i class="bi bi-plus-circle-fill"></i> Tambah Buku
                </a>
            </div>
        </div>

        <?php if (mysqli_num_rows($buku_query) > 0): ?>
            <div class="books-grid">
                <?php $index = 0; while($buku = mysqli_fetch_assoc($buku_query)): $index++;
                    $gambar_url = getImageUrl($buku['gambar']);
                ?>
                    <div class="book-card" id="book-<?= $buku['id_buku'] ?>" style="--i: <?= $index ?>">
                        <div class="book-cover">
                            <?php if (!empty($gambar_url)): ?>
                                <img src="<?= $gambar_url ?>" alt="<?= htmlspecialchars($buku['judul']) ?>">
                            <?php else: ?>
                                <div class="no-image">
                                    <i class="bi bi-journal-bookmark-fill"></i>
                                    <p>No Cover</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="book-info">
                            <div class="book-title"><?= htmlspecialchars($buku['judul']) ?></div>
                            <div class="book-author">
                                <i class="bi bi-person-fill me-1"></i> <?= htmlspecialchars($buku['penulis'] ?? 'Unknown') ?>
                            </div>
                            <div class="book-price">
                                Rp <?= number_format($buku['harga'], 0, ',', '.') ?>
                            </div>
                            <div class="book-stock">
                                Stok: <span><?= $buku['stok'] ?></span> tersisa
                            </div>
                            <div class="book-actions">
                                <a href="detail_buku.php?id=<?= $buku['id_buku'] ?>" class="btn-detail">
                                    <i class="bi bi-eye-fill me-1"></i> Lihat Selengkapnya
                                </a>
                                <div class="btn-action-group">
                                    <a href="edit_buku.php?id=<?= $buku['id_buku'] ?>" class="btn-edit">
                                        <i class="bi bi-pencil-fill"></i> Edit
                                    </a>
                                    <button type="button" class="btn-delete" onclick="confirmDelete(<?= $buku['id_buku'] ?>, '<?= addslashes($buku['judul']) ?>')">
                                        <i class="bi bi-trash-fill"></i> Hapus
                                    </button>
                                </div>
                            </div>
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
                <p>Silakan tambah buku baru dengan mengklik tombol "Tambah Buku"</p>
            </div>
        <?php endif; ?>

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

function confirmDelete(id, judul) {
    Swal.fire({
        title: 'Hapus Buku?',
        html: `Apakah anda yakin ingin menghapus buku <b>"${judul}"</b>?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ff6b6b',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        background: '#121212',
        color: '#e0e0e0'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Menghapus...',
                text: 'Sedang memproses',
                allowOutsideClick: false,
                background: '#121212',
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'delete_id=' + id
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Terhapus!',
                        text: 'Buku berhasil dihapus',
                        icon: 'success',
                        confirmButtonColor: '#ff6b6b',
                        background: '#121212',
                        color: '#e0e0e0',
                        timer: 1500,
                        showConfirmButton: true
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        title: 'Gagal!',
                        text: 'Buku gagal dihapus',
                        icon: 'error',
                        confirmButtonColor: '#ff6b6b',
                        background: '#121212',
                        color: '#e0e0e0'
                    });
                }
            })
            .catch(error => {
                Swal.fire({
                    title: 'Error!',
                    text: 'Terjadi kesalahan',
                    icon: 'error',
                    confirmButtonColor: '#ff6b6b',
                    background: '#121212',
                    color: '#e0e0e0'
                });
            });
        }
    });
}
</script>

</body>
</html>