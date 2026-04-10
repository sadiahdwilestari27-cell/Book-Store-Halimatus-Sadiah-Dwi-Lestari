<?php
session_start();

if (!isset($_SESSION['registrasi_berhasil'])) {
    header("Location: register_user.php");
    exit();
}

unset($_SESSION['registrasi_berhasil']);
unset($_SESSION['nama_user']);
unset($_SESSION['email_user']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pendaftaran Berhasil - BookStore Empire</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #0f0f0f;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
        }
        
        /* Background Image SAMA seperti halaman registrasi */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('../assets/background.png') center/cover no-repeat;
            opacity: 0.15;
            pointer-events: none;
            z-index: 0;
        }
        
        /* Decorative icons */
        body::after {
            content: '📚';
            position: fixed;
            bottom: 20px;
            right: 20px;
            font-size: 100px;
            opacity: 0.05;
            pointer-events: none;
            z-index: 0;
        }
        
        .success-card {
            background: rgba(26, 26, 26, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 32px;
            padding: 45px 40px;
            max-width: 500px;
            width: 100%;
            text-align: center;
            box-shadow: 0 25px 50px rgba(0,0,0,0.5);
            animation: slideUp 0.6s ease-out;
            position: relative;
            z-index: 10;
            border: 1px solid rgba(255,107,107,0.2);
        }
        
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .success-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #22c55e, #16a34a);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            box-shadow: 0 10px 25px rgba(34,197,94,0.3);
        }
        
        .success-icon i { font-size: 55px; color: white; }
        
        .success-card h1 { 
            font-size: 28px; 
            font-weight: 800; 
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 15px; 
        }
        
        .success-card p { 
            color: #a0aec0; 
            font-size: 14px; 
            margin-bottom: 30px; 
            line-height: 1.6; 
        }
        
        .btn-group { display: flex; gap: 15px; justify-content: center; flex-wrap: wrap; }
        
        .btn-login {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            padding: 12px 25px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(255,107,107,0.3);
        }
        
        .btn-login:hover { 
            background: linear-gradient(135deg, #ff8e53, #ff6b6b); 
            transform: translateY(-2px); 
            box-shadow: 0 10px 20px rgba(255,107,107,0.4); 
            color: white; 
        }
        
        .btn-home {
            background: transparent;
            color: #ff8e53;
            padding: 12px 25px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 2px solid #ff8e53;
        }
        
        .btn-home:hover { 
            background: linear-gradient(135deg, #ff6b6b, #ff8e53); 
            color: white; 
            transform: translateY(-2px);
            border-color: transparent;
            box-shadow: 0 10px 20px rgba(255,107,107,0.3);
        }
        
        .footer-note {
            margin-top: 25px;
            font-size: 12px;
            color: #666;
        }
        
        .footer-note i { color: #22c55e; margin-right: 5px; }
        
        @media (max-width: 480px) {
            .success-card { padding: 30px 20px; }
            .success-card h1 { font-size: 24px; }
            .btn-group { flex-direction: column; }
            .btn-login, .btn-home { justify-content: center; }
        }
    </style>
</head>
<body>
<div class="success-card">
    <div class="success-icon"><i class="bi bi-check-lg"></i></div>
    <h1>Pendaftaran Berhasil! 🎉</h1>
    <p>Selamat, akun Anda telah berhasil dibuat di BookStore Empire. Silakan login untuk mulai berbelanja!</p>
    
    <div class="btn-group">
        <a href="login_user.php" class="btn-login"><i class="bi bi-box-arrow-in-right"></i> Login Sekarang</a>
        <a href="../index.php" class="btn-home"><i class="bi bi-house-door"></i> Kembali ke Beranda</a>
    </div>
    <p class="footer-note"><i class="bi bi-shield-check"></i> Data Anda aman dan terlindungi</p>
</div>
</body>
</html>