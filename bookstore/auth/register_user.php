<?php
include "../koneksi.php";
session_start();

// --- LOGIKA PHP TETAP SAMA ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $no_hp = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Email tidak valid!";
        header("Location: register_user.php");
        exit;
    }
    
    $check_email = mysqli_query($koneksi, "SELECT * FROM user WHERE email='$email'");
    if (mysqli_num_rows($check_email) > 0) {
        $_SESSION['error'] = "Email sudah terdaftar!";
        header("Location: register_user.php");
        exit;
    }
    
    if (!empty($no_hp)) {
        $no_hp_clean = preg_replace('/[^0-9]/', '', $no_hp);
        if (strlen($no_hp_clean) > 13) {
            $_SESSION['error'] = "Nomor Handphone maksimal 13 digit!";
            header("Location: register_user.php");
            exit;
        }
    }
    
    if (strlen($password) < 6) {
        $_SESSION['error'] = "Password minimal 6 karakter!";
        header("Location: register_user.php");
        exit;
    }
    
    if ($password != $confirm_password) {
        $_SESSION['error'] = "Password tidak cocok!";
        header("Location: register_user.php");
        exit;
    }
    
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $query = "INSERT INTO user (nama, email, password, alamat, no_hp, created_at) 
              VALUES ('$nama', '$email', '$hashed_password', '$alamat', '$no_hp', NOW())";
    
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['registrasi_berhasil'] = true;
        $_SESSION['nama_user'] = $nama;
        $_SESSION['email_user'] = $email;
        header("Location: daftar_sukses.php");
        exit;
    } else {
        $_SESSION['error'] = "Registrasi gagal: " . mysqli_error($koneksi);
        header("Location: register_user.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Member - BookStore Empire</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* CSS TETAP SAMA PERSIS SEPERTI SEBELUMNYA */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #0f0f0f; min-height: 100vh; padding: 40px 0; position: relative; }
        body::before { content: ''; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: url('../assets/background.png') center/cover no-repeat; opacity: 0.15; z-index: 0; }
        .register-container { max-width: 900px; margin: 0 auto; position: relative; z-index: 1; }
        .register-card { background: rgba(26, 26, 26, 0.95); backdrop-filter: blur(10px); border-radius: 30px; box-shadow: 0 25px 60px rgba(0,0,0,.5); overflow: hidden; border: 1px solid rgba(255,107,107,0.2); }
        .register-header { background: linear-gradient(135deg, #ff6b6b, #ff8e53); color: white; padding: 2.5rem; text-align: center; }
        .register-title { font-weight: 800; font-size: 28px; margin-bottom: 5px; }
        .register-body { padding: 3rem; }
        .form-label { font-weight: 600; color: #ff8e53; font-size: 14px; margin-bottom: 8px; }
        .form-control { border-radius: 12px; padding: 12px 18px; border: 2px solid #2a2a2a; background: rgba(15, 15, 15, 0.9); color: #ffffff !important; transition: 0.3s; }
        .form-control:focus { border-color: #ff6b6b; background: #1a1a1a; box-shadow: 0 0 0 4px rgba(255,107,107,.1); }
        .form-check-input { width: 1.2em; height: 1.2em; background-color: #1a1a1a; border: 2px solid #ff8e53; cursor: pointer; }
        .form-check-input:checked { background-color: #ff6b6b; border-color: #ff6b6b; background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3e%3cpath fill='none' stroke='%23fff' stroke-linecap='round' stroke-linejoin='round' stroke-width='3' d='m6 10 3 3 6-6'/%3e%3c/svg%3e"); }
        .form-check-label { color: #ccc; font-size: 13px; cursor: pointer; }
        .password-wrapper { position: relative; }
        .toggle-password { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); border: none; background: none; color: #ff8e53; font-size: 1.2rem; z-index: 5; }
        .btn-submit { background: linear-gradient(135deg, #ff6b6b, #ff8e53); color: white; font-weight: 700; padding: 14px; border-radius: 12px; border: none; width: 100%; margin-top: 15px; transition: 0.3s; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(255,107,107,0.3); color: white; }
        .btn-back-home { display: flex; align-items: center; justify-content: center; gap: 10px; background: transparent; color: #888; border: 1px solid #333; border-radius: 12px; padding: 12px; text-decoration: none; margin-top: 10px; transition: 0.3s; font-size: 14px; }
        .btn-back-home:hover { background: #1a1a1a; color: white; border-color: #444; }
        .login-link a { color: #ff8e53; text-decoration: none; font-weight: 600; font-size: 14px; }
        .info-box { background: rgba(255,107,107,0.05); border-left: 4px solid #ff6b6b; padding: 15px; border-radius: 10px; margin-bottom: 25px; color: #bbb; font-size: 13px; }
        .alert { border-radius: 12px; font-size: 14px; background: rgba(220, 53, 69, 0.1); border: 1px solid #dc3545; color: #ff8e53; }
    </style>
</head>
<body>

<div class="container register-container">
    <div class="register-card">
        <div class="register-header">
            <h1 class="register-title">Daftar Member Baru</h1>
            <p class="mb-0 opacity-75">Bergabunglah dengan komunitas pembaca kami</p>
        </div>
        
        <div class="register-body">
            <div class="info-box d-flex align-items-center">
                <i class="bi bi-info-circle-fill me-3 fs-5" style="color: #ff8e53;"></i>
                <span>Bergabunglah menjadi member BookStore Empire untuk mendapatkan berbagai keuntungan seperti diskon khusus, poin reward, dan akses pre-order buku terbaru!</span>
            </div>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert mb-4">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $_SESSION['error'] ?>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <form action="" method="POST" autocomplete="off">
                <input type="text" name="fake_email" style="display:none" aria-hidden="true">
                <input type="password" name="fake_password" style="display:none" aria-hidden="true">

                <div class="row g-4 mb-4">
                    <div class="col-12">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" class="form-control" name="nama" required placeholder="Nama sesuai KTP" autocomplete="off">
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" required placeholder="email@contoh.com" autocomplete="new-password">
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">No. Handphone</label>
                        <input type="tel" class="form-control" name="no_hp" id="no_hp" placeholder="08xxxxxxxxxx" maxlength="13" autocomplete="off">
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">Password</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" name="password" id="password" required placeholder="Min. 6 karakter" autocomplete="new-password">
                            <button type="button" class="toggle-password" data-target="password">
                                <i class="bi bi-eye-slash"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">Konfirmasi Password</label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" name="confirm_password" id="confirm_password" required placeholder="Ulangi password" autocomplete="new-password">
                            <button type="button" class="toggle-password" data-target="confirm_password">
                                <i class="bi bi-eye-slash"></i>
                            </button>
                        </div>
                        <div id="passwordMatch" style="font-size: 11px; margin-top: 5px;"></div>
                    </div>
                    
                    <div class="col-12">
                        <label class="form-label">Alamat Lengkap</label>
                        <textarea class="form-control" name="alamat" rows="2" placeholder="Tulis alamat pengiriman Anda"></textarea>
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" required id="agreeTerms">
                    <label class="form-check-label ms-2" for="agreeTerms">
                        Saya setuju dengan Syarat & Ketentuan BookStore Empire.
                    </label>
                </div>

                <button type="submit" name="register" class="btn-submit">
                    <i class="bi bi-person-plus-fill me-2"></i>Konfirmasi Pendaftaran
                </button>
                
                <a href="../index.php" class="btn-back-home">
                    <i class="bi bi-arrow-left me-2"></i>Kembali ke Beranda
                </a>
                
                <div class="login-link text-center mt-4">
                    <span class="text-secondary">Sudah member?</span> <a href="login_user.php">Login Sekarang</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // JS TETAP SAMA
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('confirm_password');
    const matchDiv = document.getElementById('passwordMatch');
    
    function checkMatch() {
        if (confirmInput.value === '') {
            matchDiv.innerHTML = '';
        } else if (passwordInput.value === confirmInput.value) {
            matchDiv.innerHTML = '<span style="color: #28a745;"><i class="bi bi-check-circle-fill"></i> Password Cocok</span>';
        } else {
            matchDiv.innerHTML = '<span style="color: #ff6b6b;"><i class="bi bi-x-circle-fill"></i> Password Berbeda</span>';
        }
    }

    confirmInput.addEventListener('input', checkMatch);
    passwordInput.addEventListener('input', checkMatch);

    document.querySelectorAll('.toggle-password').forEach(btn => {
        btn.addEventListener('click', function() {
            const target = document.getElementById(this.dataset.target);
            const icon = this.querySelector('i');
            if (target.type === 'password') {
                target.type = 'text';
                icon.classList.replace('bi-eye-slash', 'bi-eye');
            } else {
                target.type = 'password';
                icon.classList.replace('bi-eye', 'bi-eye-slash');
            }
        });
    });
</script>
</body>
</html>