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

// Query member dengan pencarian
if (!empty($search)) {
    $user_query = mysqli_query($koneksi, "SELECT * FROM user 
                                          WHERE nama LIKE '%$search%' 
                                          OR email LIKE '%$search%'
                                          OR no_hp LIKE '%$search%'
                                          ORDER BY id_user DESC 
                                          LIMIT $offset, $limit");
    
    $total_query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM user 
                                           WHERE nama LIKE '%$search%' 
                                           OR email LIKE '%$search%'
                                           OR no_hp LIKE '%$search%'");
} else {
    $user_query = mysqli_query($koneksi, "SELECT * FROM user ORDER BY id_user DESC LIMIT $offset, $limit");
    $total_query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM user");
}

$total_data = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total_data / $limit);

// Proses Hapus member
if (isset($_POST['delete_id'])) {
    $id_user = (int)$_POST['delete_id'];
    
    if (mysqli_query($koneksi, "DELETE FROM user WHERE id_user = $id_user")) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Member - Admin BookStore</title>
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
            content: '👥';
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
        
        @keyframes fadeInScale {
            from { opacity: 0; transform: scale(0.98); }
            to { opacity: 1; transform: scale(1); }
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
            padding: 12px 12px;
            border-bottom: 1px solid rgba(255,107,107,0.08);
            color: #e0e0e0;
            vertical-align: middle;
            text-align: left;
        }

        /* KOLOM NO dan AKSI di tengah */
        .table-custom td:first-child {
            text-align: center;
        }

        .table-custom td:last-child {
            text-align: center;
        }

        .btn-delete {
            background: rgba(239,68,68,0.15);
            border: 1px solid #ff6b6b;
            color: #ff6b6b;
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 500;
            transition: all 0.3s;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-delete:hover {
            background: #ff6b6b;
            color: white;
            transform: translateY(-2px);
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

        .swal2-confirm:hover {
            background: linear-gradient(135deg, #ff8e53, #ff6b6b) !important;
            transform: scale(1.02);
        }

        .swal2-cancel:hover {
            background: #3a3a3a !important;
            transform: scale(1.02);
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
                padding: 10px 8px;
            }
            .top-navbar {
                padding: 12px 20px;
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
            <h4>📚 Member Management</h4>
            <p>Kelola data member yang terdaftar</p>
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
                <h2><i class="bi bi-people-fill me-2"></i> Data Member</h2>
                <p>Kelola semua member yang terdaftar di toko Anda</p>
            </div>
            <div class="header-actions">
                <form method="GET" action="" class="search-box">
                    <input type="text" name="search" placeholder="Cari member..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit"><i class="bi bi-search me-1"></i> Cari</button>
                    <?php if (!empty($search)): ?>
                        <a href="member_admin.php" class="btn-reset"><i class="bi bi-x-lg me-1"></i> Reset</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <?php if (mysqli_num_rows($user_query) > 0): ?>
            <div class="table-container">
                <table class="table-custom">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>No. HP</th>
                            <th>Alamat</th>
                            <th>Tgl Daftar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = $offset + 1;
                        while($user = mysqli_fetch_assoc($user_query)): 
                        ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($user['nama']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><?= htmlspecialchars($user['no_hp'] ?? '-') ?></td>
                            <td><?= htmlspecialchars(substr($user['alamat'] ?? '-', 0, 40)) . (strlen($user['alamat'] ?? '') > 40 ? '...' : '') ?></td>
                            <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                            <td>
                                <button type="button" class="btn-delete" onclick="confirmDelete(<?= $user['id_user'] ?>, '<?= addslashes($user['nama']) ?>')">
                                    <i class="bi bi-trash-fill"></i> Hapus
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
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
                <h5>Belum Ada Member</h5>
                <p>Belum ada member yang terdaftar</p>
            </div>
        <?php endif; ?>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function updateNavClock() {
    const now = new Date();
    document.getElementById('navTime').innerText = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    document.getElementById('navDate').innerText = now.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
}
setInterval(updateNavClock, 1000);
updateNavClock();

// FUNGSI HAPUS - TETAP JALAN
function confirmDelete(id, nama) {
    Swal.fire({
        title: 'Hapus Member?',
        html: `Apakah anda yakin ingin menghapus member <b>"${nama}"</b>?`,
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
                        text: 'Member berhasil dihapus',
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
                        text: 'Member gagal dihapus',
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