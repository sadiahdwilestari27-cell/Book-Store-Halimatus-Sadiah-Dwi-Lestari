<?php
session_start();
include "../koneksi.php";

if (isset($_SESSION['user_login'])) {
    header("Location: ../user/dashboard_user.php");
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $password = $_POST['password'];
    
    $query = mysqli_query($koneksi, "SELECT * FROM user WHERE email = '$email'");
    
    if (mysqli_num_rows($query) == 1) {
        $user = mysqli_fetch_assoc($query);
        
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_login'] = true;
            $_SESSION['id_user'] = $user['id_user'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['email'] = $user['email'];
            
            header("Location: ../user/dashboard_user.php");
            exit();
        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "Email tidak ditemukan!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login Member - BookStore Empire</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            background: #0f0f0f;
        }
        
        /* Background Image SAMA dengan halaman lain */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('../assets/background.png') center/cover no-repeat;
            opacity: 0.15;
            z-index: 0;
        }
        
        /* Decorative elements */
        body::after {
            content: '📚';
            position: fixed;
            bottom: 20px;
            right: 20px;
            font-size: 80px;
            opacity: 0.05;
            pointer-events: none;
            z-index: 0;
        }
        
        .login-container { 
            max-width: 1100px; 
            width: 100%; 
            position: relative; 
            z-index: 1; 
            animation: slideUp 0.6s ease-out; 
            margin: 0 auto; 
        }
        
        @keyframes slideUp { 
            from { opacity: 0; transform: translateY(40px); } 
            to { opacity: 1; transform: translateY(0); } 
        }
        
        .login-card {
            background: rgba(26, 26, 26, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 40px;
            padding: 2rem 3rem;
            box-shadow: 0 30px 60px -12px rgba(0,0,0,0.5);
            display: flex;
            flex-direction: row;
            gap: 3rem;
            border: 1px solid rgba(255,107,107,0.2);
        }
        
        .login-branding {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 1rem;
            border-right: 2px solid rgba(255,107,107,0.2);
            background: rgba(255,107,107,0.05);
            border-radius: 30px 0 0 30px;
        }
        
        .logo-wrapper { 
            text-align: center; 
            margin-bottom: 1.5rem; 
            position: relative; 
        }
        
        .logo-wrapper::after { 
            content: ''; 
            position: absolute; 
            bottom: -12px; 
            left: 50%; 
            transform: translateX(-50%); 
            width: 60px; 
            height: 3px; 
            background: linear-gradient(90deg, transparent, #ff6b6b, #ff8e53, #ff6b6b, transparent); 
            border-radius: 3px; 
        }
        
        .logo-wrapper i { 
            font-size: 90px; 
            color: #ff8e53; 
            transition: all 0.4s; 
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.3)); 
        }
        
        .logo-wrapper i:hover { 
            transform: scale(1.08) rotate(5deg); 
        }
        
        .login-title { 
            font-weight: 800; 
            font-size: 2rem; 
            background: linear-gradient(135deg, #ff6b6b, #ff8e53); 
            -webkit-background-clip: text; 
            background-clip: text;
            -webkit-text-fill-color: transparent; 
            margin-bottom: 0.5rem; 
        }
        
        .login-subtitle { 
            color: #ff8e53; 
            margin-bottom: 1rem; 
            font-weight: 600; 
            font-size: 0.9rem; 
        }
        
        .store-name { 
            margin-top: 1.5rem; 
            font-size: 0.85rem; 
            color: #a0aec0; 
            font-weight: 600; 
        }
        
        .store-name i { 
            color: #ff8e53; 
        }
        
        .login-form-section { 
            flex: 1.2; 
            padding: 0.5rem 0; 
        }
        
        .form-title { 
            font-weight: 700; 
            font-size: 1.5rem; 
            color: white; 
            margin-bottom: 0.25rem; 
        }
        
        .form-subtitle { 
            color: #ff8e53; 
            font-size: 0.85rem; 
            margin-bottom: 1.5rem; 
            font-weight: 500; 
        }
        
        .form-group { 
            position: relative; 
            margin-bottom: 1.25rem; 
        }
        
        .form-group .form-icon { 
            position: absolute; 
            left: 18px; 
            top: 50%; 
            transform: translateY(-50%); 
            color: #ff8e53; 
            z-index: 2; 
            font-size: 1.1rem; 
        }
        
        .form-group .form-control { 
            border-radius: 16px; 
            padding: 0.9rem 1rem 0.9rem 48px; 
            border: 2px solid #2a2a2a; 
            background: #0f0f0f; 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            color: #e0e0e0;
        }
        
        .form-group .form-control:focus { 
            border-color: #ff6b6b; 
            box-shadow: 0 0 0 4px rgba(255,107,107,0.15); 
            background: #1a1a1a; 
            color: white;
        }
        
        .form-group .form-control::placeholder {
            color: #666;
        }
        
        .password-toggle-btn { 
            position: absolute; 
            right: 18px; 
            top: 50%; 
            transform: translateY(-50%); 
            background: none; 
            border: none; 
            color: #ff8e53; 
            cursor: pointer; 
            padding: 8px; 
            border-radius: 10px;
            z-index: 2;
            transition: all 0.3s ease;
        }
        
        .password-toggle-btn:hover {
            color: #ff6b6b;
            background: rgba(255,107,107,0.1);
        }
        
        .btn-login {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            font-weight: 700;
            padding: 0.9rem;
            border-radius: 16px;
            border: none;
            width: 100%;
            transition: all 0.4s ease;
            font-size: 1rem;
            margin-top: 0.5rem;
            cursor: pointer;
            font-family: 'Plus Jakarta Sans', sans-serif;
            box-shadow: 0 4px 15px rgba(255,107,107,0.3);
        }
        
        .btn-login:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 12px 25px -8px rgba(255,107,107,0.5); 
        }
        
        .register-link { 
            text-align: center; 
            margin-top: 1.5rem; 
            padding-top: 1rem; 
            border-top: 1px solid rgba(255,107,107,0.2); 
            color: #a0aec0; 
            font-weight: 500; 
            font-size: 0.85rem; 
        }
        
        .register-link a { 
            color: #ff8e53; 
            font-weight: 700; 
            text-decoration: none; 
        }
        
        .register-link a:hover { 
            text-decoration: underline; 
            color: #ff6b6b;
        }
        
        .back-home-wrapper { 
            display: flex; 
            justify-content: center; 
            margin-top: 1rem; 
        }
        
        .back-home {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            text-decoration: none;
            font-weight: 700;
            padding: 0.9rem;
            border-radius: 16px;
            width: 100%;
            font-family: 'Plus Jakarta Sans', sans-serif;
            box-shadow: 0 4px 15px rgba(255,107,107,0.3);
        }
        
        .back-home:hover { 
            background: linear-gradient(135deg, #ff8e53, #ff6b6b); 
            transform: translateY(-2px); 
            color: white; 
            box-shadow: 0 12px 25px -8px rgba(255,107,107,0.5);
        }
        
        .alert { 
            border-radius: 16px; 
            font-size: 0.85rem; 
            margin-bottom: 1.25rem; 
            padding: 0.75rem 1rem; 
        }
        
        .alert-danger {
            background: rgba(255,107,107,0.1);
            border: 1px solid #ff6b6b;
            color: #ff8e53;
        }
        
        .book-deco { 
            position: fixed; 
            bottom: 20px; 
            left: 20px; 
            font-size: 60px; 
            opacity: 0.05; 
            z-index: 0; 
            pointer-events: none; 
            animation: float 6s ease-in-out infinite; 
        }
        
        .book-deco-right { 
            position: fixed; 
            bottom: 20px; 
            right: 20px; 
            font-size: 50px; 
            opacity: 0.05; 
            z-index: 0; 
            pointer-events: none; 
            animation: float 5s ease-in-out infinite reverse; 
        }
        
        @keyframes float { 
            0%,100% { transform: translateY(0px); } 
            50% { transform: translateY(-20px); } 
        }
        
        @media (max-width: 768px) {
            .login-card { 
                flex-direction: column; 
                padding: 1.5rem; 
                gap: 1.5rem; 
            }
            .login-branding { 
                border-right: none; 
                border-bottom: 2px solid rgba(255,107,107,0.2); 
                padding-bottom: 1rem; 
                border-radius: 30px 30px 0 0; 
            }
            .login-title { 
                font-size: 1.6rem; 
            }
            .logo-wrapper i { 
                font-size: 60px; 
            }
        }
    </style>
</head>
<body>
    <div class="book-deco">📚</div>
    <div class="book-deco-right">📖</div>

    <div class="login-container">
        <div class="login-card">
            <div class="login-branding">
                <div class="logo-wrapper"><i class="bi bi-journal-bookmark-fill"></i></div>
                <h1 class="login-title">BOOKSTORE EMPIRE</h1>
                <p class="login-subtitle">Tempatnya Para Pecinta Buku</p>
                <div class="store-name"><i class="bi bi-trophy-fill"></i> Member Area<br><i class="bi bi-star-fill" style="font-size: 0.7rem;"></i> Nikmati berbagai promo dan diskon eksklusif</div>
            </div>
            
            <div class="login-form-section">
                <h2 class="form-title">Login Member</h2>
                <p class="form-subtitle">Masuk ke akun BookStore Anda</p>
                
                <?php if ($error != ""): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>
                
                <form action="" method="POST">
                    <div class="form-group">
                        <i class="bi bi-envelope-fill form-icon"></i>
                        <input type="email" class="form-control" name="email" required placeholder="Alamat Email" value="">
                    </div>
                    
                    <div class="form-group">
                        <i class="bi bi-shield-lock-fill form-icon"></i>
                        <input type="password" class="form-control" name="password" id="password" required placeholder="Password" value="">
                        <button type="button" class="password-toggle-btn" id="togglePassword">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    
                    <button type="submit" class="btn-login"><i class="bi bi-box-arrow-in-right me-2"></i>Masuk ke Dashboard</button>
                    
                    <div class="register-link">
                        <i class="bi bi-person-plus-fill me-1"></i>
                        Belum punya akun? <a href="register_user.php">Daftar Sekarang</a>
                    </div>
                    
                    <div class="back-home-wrapper">
                        <a href="../index.php" class="back-home">
                            <i class="bi bi-house-door me-2"></i>Kembali ke Beranda
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');

        if (togglePassword && passwordInput) {
            togglePassword.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                const icon = this.querySelector('i');
                if (icon.classList.contains('bi-eye')) {
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                } else {
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                }
            });
        }
    </script>
</body>
</html>