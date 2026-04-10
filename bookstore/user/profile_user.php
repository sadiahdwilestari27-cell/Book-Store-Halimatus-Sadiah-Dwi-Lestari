<?php
session_start();
include "../koneksi.php";

// Cek apakah user sudah login
if (!isset($_SESSION['user_login'])) {
    header("Location: ../auth/login_user.php");
    exit();
}

$id_user = $_SESSION['id_user'];
$nama = $_SESSION['nama'];
$email = $_SESSION['email'];

// Ambil data lengkap user dari database
$query_user = mysqli_query($koneksi, "SELECT * FROM user WHERE id_user = '$id_user'");
$user = mysqli_fetch_assoc($query_user);

// Proses update profile
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $nama_baru = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $alamat_baru = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $no_hp_baru = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    
    if (!empty($no_hp_baru)) {
        $no_hp_clean = preg_replace('/[^0-9]/', '', $no_hp_baru);
        if (strlen($no_hp_clean) > 13) {
            $_SESSION['error'] = "Nomor Handphone maksimal 13 digit!";
            header("Location: profile_user.php");
            exit();
        }
    }
    
    $update_query = "UPDATE user SET nama = '$nama_baru', alamat = '$alamat_baru', no_hp = '$no_hp_baru' WHERE id_user = '$id_user'";
    
    if (mysqli_query($koneksi, $update_query)) {
        $_SESSION['nama'] = $nama_baru;
        $_SESSION['success'] = "Profil berhasil diperbarui!";
        header("Location: profile_user.php");
        exit();
    } else {
        $_SESSION['error'] = "Gagal memperbarui profil!";
        header("Location: profile_user.php");
        exit();
    }
}

// Proses ganti password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $password_lama = $_POST['password_lama'];
    $password_baru = $_POST['password_baru'];
    $konfirmasi_password = $_POST['konfirmasi_password'];
    
    if (password_verify($password_lama, $user['password'])) {
        if (strlen($password_baru) < 6) {
            $_SESSION['error'] = "Password baru minimal 6 karakter!";
        } elseif ($password_baru != $konfirmasi_password) {
            $_SESSION['error'] = "Konfirmasi password tidak cocok!";
        } else {
            $hashed_password = password_hash($password_baru, PASSWORD_DEFAULT);
            $update_pass = mysqli_query($koneksi, "UPDATE user SET password = '$hashed_password' WHERE id_user = '$id_user'");
            
            if ($update_pass) {
                $_SESSION['success'] = "Password berhasil diubah!";
            } else {
                $_SESSION['error'] = "Gagal mengubah password!";
            }
        }
    } else {
        $_SESSION['error'] = "Password lama salah!";
    }
    
    header("Location: profile_user.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Profil Saya - BookStore Empire</title>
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

        .nav-greeting p {
            font-size: 13px;
            color: #888;
            margin: 5px 0 0;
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
            font-size: 15px;
            font-weight: 600;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .nav-profile .date-time .date {
            font-size: 12px;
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

        .nav-profile .avatar:hover {
            transform: scale(1.05);
        }

        /* DROPDOWN PROFILE - TANPA LOGOUT */
        .profile-dropdown {
            position: relative;
        }
        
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
            font-size: 15px;
        }
        
        .dropdown-header .user-email {
            font-size: 12px;
            color: #888;
            word-break: break-all;
        }
        
        .dropdown-divider {
            height: 1px;
            background: rgba(255,107,107,0.2);
            margin: 5px 0;
        }
        
        /* TIDAK ADA LINK PROFIL SENDIRI KARENA SUDAH DI HALAMAN PROFIL */

        .content-wrapper {
            padding: 30px;
        }

        /* HERO SECTION */
        .hero-profile {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53, #ffb347);
            border-radius: 24px;
            padding: 30px 35px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.4);
            animation: fadeInUp 0.6s ease-out;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .hero-profile::before {
            content: '👤';
            position: absolute;
            font-size: 140px;
            opacity: 0.1;
            right: -20px;
            bottom: -40px;
            pointer-events: none;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .hero-title h2 {
            font-size: 24px;
            font-weight: 800;
            color: white;
            margin: 0;
            letter-spacing: -0.5px;
        }

        .hero-title p {
            font-size: 13px;
            color: rgba(255,255,255,0.85);
            margin: 8px 0 0;
        }

        .member-since {
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(5px);
            padding: 10px 25px;
            border-radius: 40px;
            text-align: center;
        }

        .member-since .label {
            font-size: 12px;
            color: rgba(255,255,255,0.8);
        }

        .member-since .date {
            font-size: 15px;
            font-weight: 700;
            color: white;
        }

        /* PROFILE CARD */
        .profile-card {
            background: #121212;
            border-radius: 24px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
            overflow: hidden;
            border: 1px solid rgba(255,107,107,0.15);
            animation: fadeInUp 0.5s ease-out;
        }

        .card-tab {
            display: flex;
            border-bottom: 1px solid rgba(255,107,107,0.2);
            background: #0a0a0a;
        }

        .tab-btn {
            flex: 1;
            padding: 16px 20px;
            background: none;
            border: none;
            font-size: 15px;
            font-weight: 600;
            color: #888;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .tab-btn.active {
            background: #121212;
            color: #ff8e53;
            border-bottom: 3px solid #ff6b6b;
        }

        .tab-btn:hover:not(.active) {
            background: rgba(255,107,107,0.05);
            color: #ff8e53;
        }

        .tab-content {
            padding: 30px;
            display: none;
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* INFO GRID */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }

        .info-card {
            background: #0a0a0a;
            border-radius: 16px;
            padding: 20px;
            transition: all 0.3s;
            border: 1px solid rgba(255,107,107,0.15);
        }

        .info-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            border-color: rgba(255,107,107,0.3);
        }

        .info-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }

        .info-icon i {
            font-size: 20px;
            color: white;
        }

        .info-card .label {
            font-size: 12px;
            color: #ff8e53;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .info-card .value {
            font-size: 15px;
            font-weight: 600;
            color: white;
            word-break: break-word;
        }

        .text-muted {
            color: #888 !important;
        }

        /* FORM STYLE */
        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            font-weight: 600;
            color: #ff8e53;
            margin-bottom: 10px;
            display: block;
            font-size: 14px;
        }

        .form-group .form-control {
            border-radius: 12px;
            padding: 12px 16px;
            border: 2px solid #2a2a2a;
            background: #0a0a0a;
            font-family: 'Plus Jakarta Sans', sans-serif;
            transition: all 0.3s;
            font-size: 14px;
            color: #e0e0e0;
        }

        .form-group .form-control:focus {
            border-color: #ff6b6b;
            box-shadow: 0 0 0 3px rgba(255,107,107,0.15);
            background: #121212;
            color: white;
        }

        .form-group .form-control:disabled {
            background: #050505;
            color: #666;
        }

        textarea.form-control {
            resize: vertical;
        }

        .btn-save {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            border: none;
            padding: 12px 28px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(255,107,107,0.3);
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255,107,107,0.4);
        }

        .btn-cancel {
            background: #2a2a2a;
            color: #e0e0e0;
            border: none;
            padding: 12px 28px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-cancel:hover {
            background: #3a3a3a;
            transform: translateY(-2px);
        }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper .form-control {
            padding-right: 50px;
        }

        .toggle-password {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #ff8e53;
            cursor: pointer;
            font-size: 18px;
        }

        .toggle-password:hover {
            color: #ff6b6b;
        }

        .alert-custom {
            border-radius: 14px;
            padding: 14px 22px;
            margin-bottom: 25px;
            font-size: 14px;
            border: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        small.text-muted {
            font-size: 12px;
            color: #888 !important;
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 70px;
            }
            .content-wrapper {
                padding: 20px;
            }
            .info-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            .hero-profile {
                padding: 25px;
            }
            .hero-title h2 {
                font-size: 20px;
            }
            .tab-btn {
                font-size: 13px;
                padding: 14px;
            }
            .tab-content {
                padding: 25px;
            }
            .floating-books-left {
                left: 90px;
            }
        }

        @media (max-width: 576px) {
            .hero-content {
                flex-direction: column;
                text-align: center;
            }
            .member-since {
                width: 100%;
            }
            .tab-btn {
                font-size: 11px;
                padding: 12px 10px;
            }
            .tab-content {
                padding: 20px;
            }
            .btn-save, .btn-cancel {
                padding: 10px 20px;
                font-size: 13px;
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

<!-- INCLUDE SIDEBAR USER -->
<?php include 'sidebar_user.php'; ?>

<!-- MAIN CONTENT -->
<div class="main-content">
    <!-- TOP NAVBAR -->
    <div class="top-navbar">
        <div class="nav-greeting">
            <h4>📚 Bookstore, User Panel</h4>
            <p>Kelola profil akun Anda di sini</p>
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
                    <!-- TIDAK ADA LINK APAPUN DI DROPDOWN -->
                </div>
            </div>
        </div>
    </div>

    <div class="content-wrapper">
        
        <!-- HERO SECTION -->
        <div class="hero-profile">
            <div class="hero-content">
                <div class="hero-title">
                    <h2><i class="bi bi-person-circle me-2"></i> Profil Saya</h2>
                    <p>Kelola informasi akun dan keamanan Anda</p>
                </div>
                <div class="member-since">
                    <div class="label">Member Sejak</div>
                    <div class="date"><?= date('d F Y', strtotime($user['created_at'])) ?></div>
                </div>
            </div>
        </div>

        <!-- NOTIFICATION -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-custom" id="successAlert" style="background: rgba(34,197,94,0.1); border: 1px solid #22c55e; color: #22c55e;">
                <i class="bi bi-check-circle-fill" style="font-size: 18px;"></i> <?= $_SESSION['success'] ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-custom" id="errorAlert" style="background: rgba(255,107,107,0.1); border: 1px solid #ff6b6b; color: #ff8e53;">
                <i class="bi bi-exclamation-triangle-fill" style="font-size: 18px;"></i> <?= $_SESSION['error'] ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <!-- PROFILE CARD -->
        <div class="profile-card">
            <div class="card-tab">
                <button class="tab-btn active" onclick="showTab('info')">
                    <i class="bi bi-person-badge"></i> Informasi Profil
                </button>
                <button class="tab-btn" onclick="showTab('edit')">
                    <i class="bi bi-pencil-square"></i> Edit Profil
                </button>
                <button class="tab-btn" onclick="showTab('password')">
                    <i class="bi bi-shield-lock"></i> Ganti Password
                </button>
            </div>

            <!-- Tab Informasi Profil -->
            <div id="tab-info" class="tab-content active">
                <div class="info-grid">
                    <div class="info-card">
                        <div class="info-icon">
                            <i class="bi bi-person-fill"></i>
                        </div>
                        <div class="label">Nama Lengkap</div>
                        <div class="value"><?= htmlspecialchars($user['nama']) ?></div>
                    </div>
                    <div class="info-card">
                        <div class="info-icon">
                            <i class="bi bi-envelope-fill"></i>
                        </div>
                        <div class="label">Alamat Email</div>
                        <div class="value"><?= htmlspecialchars($user['email']) ?></div>
                    </div>
                    <div class="info-card">
                        <div class="info-icon">
                            <i class="bi bi-phone-fill"></i>
                        </div>
                        <div class="label">Nomor Handphone</div>
                        <div class="value"><?= !empty($user['no_hp']) ? htmlspecialchars($user['no_hp']) : '<span class="text-muted">Belum diisi</span>' ?></div>
                    </div>
                    <div class="info-card">
                        <div class="info-icon">
                            <i class="bi bi-geo-alt-fill"></i>
                        </div>
                        <div class="label">Alamat</div>
                        <div class="value"><?= !empty($user['alamat']) ? htmlspecialchars($user['alamat']) : '<span class="text-muted">Belum diisi</span>' ?></div>
                    </div>
                </div>
            </div>

            <!-- Tab Edit Profil -->
            <div id="tab-edit" class="tab-content">
                <form action="" method="POST">
                    <div class="form-group">
                        <label><i class="bi bi-person-fill me-1"></i> Nama Lengkap</label>
                        <input type="text" class="form-control" name="nama" value="<?= htmlspecialchars($user['nama']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label><i class="bi bi-envelope-fill me-1"></i> Email</label>
                        <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled style="background: #050505; color: #666;">
                        <small class="text-muted">Email tidak dapat diubah</small>
                    </div>
                    <div class="form-group">
                        <label><i class="bi bi-phone-fill me-1"></i> Nomor Handphone</label>
                        <input type="tel" class="form-control" name="no_hp" id="no_hp" value="<?= htmlspecialchars($user['no_hp']) ?>" placeholder="081234567890" maxlength="13" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0,13)">
                        <small class="text-muted">Maksimal 13 digit angka</small>
                    </div>
                    <div class="form-group">
                        <label><i class="bi bi-geo-alt-fill me-1"></i> Alamat</label>
                        <textarea class="form-control" name="alamat" rows="3" placeholder="Masukkan alamat lengkap"><?= htmlspecialchars($user['alamat']) ?></textarea>
                    </div>
                    <div class="d-flex gap-3 mt-4">
                        <button type="submit" name="update_profile" class="btn-save">
                            <i class="bi bi-save-fill"></i> Simpan Perubahan
                        </button>
                        <button type="button" class="btn-cancel" onclick="showTab('info')">
                            <i class="bi bi-x-lg"></i> Batal
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tab Ganti Password -->
            <div id="tab-password" class="tab-content">
                <form action="" method="POST">
                    <div class="form-group">
                        <label><i class="bi bi-lock-fill me-1"></i> Password Lama</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" name="password_lama" id="old_password" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('old_password')">
                                <i class="bi bi-eye-slash"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="bi bi-key-fill me-1"></i> Password Baru</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" name="password_baru" id="new_password" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('new_password')">
                                <i class="bi bi-eye-slash"></i>
                            </button>
                        </div>
                        <small class="text-muted">Minimal 6 karakter</small>
                    </div>
                    <div class="form-group">
                        <label><i class="bi bi-check-circle-fill me-1"></i> Konfirmasi Password Baru</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" name="konfirmasi_password" id="confirm_password" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">
                                <i class="bi bi-eye-slash"></i>
                            </button>
                        </div>
                        <div id="passwordMatch" style="font-size: 12px; margin-top: 8px;"></div>
                    </div>
                    <div class="d-flex gap-3 mt-4">
                        <button type="submit" name="change_password" class="btn-save" id="changePassBtn" disabled>
                            <i class="bi bi-key-fill"></i> Ganti Password
                        </button>
                        <button type="button" class="btn-cancel" onclick="showTab('info')">
                            <i class="bi bi-x-lg"></i> Batal
                        </button>
                    </div>
                </form>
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

// Tab switching function
function showTab(tabName) {
    document.getElementById('tab-info').classList.remove('active');
    document.getElementById('tab-edit').classList.remove('active');
    document.getElementById('tab-password').classList.remove('active');
    
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    if (tabName === 'info') {
        document.getElementById('tab-info').classList.add('active');
        document.querySelectorAll('.tab-btn')[0].classList.add('active');
    } else if (tabName === 'edit') {
        document.getElementById('tab-edit').classList.add('active');
        document.querySelectorAll('.tab-btn')[1].classList.add('active');
    } else if (tabName === 'password') {
        document.getElementById('tab-password').classList.add('active');
        document.querySelectorAll('.tab-btn')[2].classList.add('active');
    }
}

// Toggle password visibility
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const icon = input.parentElement.querySelector('.toggle-password i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    } else {
        input.type = 'password';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    }
}

// Password match checker
const newPassword = document.getElementById('new_password');
const confirmPassword = document.getElementById('confirm_password');
const changePassBtn = document.getElementById('changePassBtn');
const matchDiv = document.getElementById('passwordMatch');

function checkPasswordMatch() {
    if (newPassword && confirmPassword) {
        if (newPassword.value === confirmPassword.value && newPassword.value !== '') {
            matchDiv.innerHTML = '<i class="bi bi-check-circle-fill" style="color: #22c55e;"></i> Password cocok';
            matchDiv.style.color = '#22c55e';
            if (changePassBtn) changePassBtn.disabled = false;
        } else if (confirmPassword.value !== '') {
            matchDiv.innerHTML = '<i class="bi bi-x-circle-fill" style="color: #ff6b6b;"></i> Password tidak cocok';
            matchDiv.style.color = '#ff6b6b';
            if (changePassBtn) changePassBtn.disabled = true;
        } else {
            matchDiv.innerHTML = '';
            if (changePassBtn) changePassBtn.disabled = true;
        }
    }
}

if (newPassword && confirmPassword) {
    newPassword.addEventListener('input', checkPasswordMatch);
    confirmPassword.addEventListener('input', checkPasswordMatch);
}

// Validasi nomor HP
const noHpInput = document.getElementById('no_hp');
if (noHpInput) {
    noHpInput.addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0,13);
    });
}

// Auto hide notification after 3 seconds
setTimeout(function() {
    const successAlert = document.getElementById('successAlert');
    const errorAlert = document.getElementById('errorAlert');
    
    if (successAlert) {
        successAlert.style.transition = 'opacity 0.5s';
        successAlert.style.opacity = '0';
        setTimeout(() => {
            if (successAlert) successAlert.remove();
        }, 500);
    }
    
    if (errorAlert) {
        errorAlert.style.transition = 'opacity 0.5s';
        errorAlert.style.opacity = '0';
        setTimeout(() => {
            if (errorAlert) errorAlert.remove();
        }, 500);
    }
}, 3000);
</script>

</body>
</html>    