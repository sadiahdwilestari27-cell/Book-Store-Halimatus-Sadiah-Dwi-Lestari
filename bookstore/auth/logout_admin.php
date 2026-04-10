<?php
session_set_cookie_params(0); // Session hilang saat browser ditutup
session_start();

// PROSES LOGOUT - Jika ada parameter logout
if(isset($_GET['logout']) && $_GET['logout'] == 'yes') {
    // Hapus semua session
    $_SESSION = array();
    
    // Hapus cookie session
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Hancurkan session
    session_destroy();
    
    // Redirect ke login (satu folder)
    header("Location: login_admin.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Logout Admin - BookStore Empire</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    font-family: 'Plus Jakarta Sans', 'Segoe UI', sans-serif;
    display: flex;
    justify-content: center;
    align-items: center;
    position: relative;
    padding: 20px;
    background: #0f0f0f;
}

/* BACKGROUND - SAMA SEPERTI LOGIN USER */
.bg {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: url('../assets/background.png') center center / cover no-repeat;
    z-index: -2;
    opacity: 0.15;
    filter: blur(4px);
    transform: scale(1);
}

/* OVERLAY GELAP */
.bg-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: radial-gradient(circle at center, rgba(0,0,0,0.3) 0%, rgba(0,0,0,0.7) 100%);
    z-index: -1;
}

.logout-box {
    width: 100%;
    max-width: 420px;
    background: rgba(26, 26, 26, 0.95);
    backdrop-filter: blur(12px);
    border-radius: 28px;
    padding: 40px 35px;
    text-align: center;
    box-shadow: 0 30px 50px rgba(0, 0, 0, 0.5);
    position: relative;
    z-index: 10;
    border: 1px solid rgba(255,107,107,0.2);
    animation: slideUp 0.5s ease-out;
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.icon-circle {
    width: 75px;
    height: 75px;
    background: linear-gradient(135deg, #ff6b6b, #ff8e53);
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: -65px auto 20px;
    box-shadow: 0 12px 25px rgba(255,107,107,0.4);
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { box-shadow: 0 4px 15px rgba(255,107,107,0.4); }
    50% { box-shadow: 0 4px 25px rgba(255,107,107,0.7); }
}

.icon-circle i {
    color: white;
    font-size: 32px;
}

.logout-box h5 {
    font-weight: 800;
    margin-bottom: 15px;
    background: linear-gradient(135deg, #ff6b6b, #ff8e53);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    font-size: 1.6rem;
    font-family: 'Plus Jakarta Sans', sans-serif;
}

.logout-box p {
    color: #a0aec0;
    margin-bottom: 30px;
    font-size: 0.95rem;
    font-weight: 500;
}

.button-group {
    display: flex;
    gap: 15px;
    justify-content: center;
    margin-bottom: 20px;
}

.btn-logout {
    flex: 1;
    padding: 12px;
    border: none;
    border-radius: 14px;
    font-weight: 700;
    font-size: 0.95rem;
    color: white;
    background: linear-gradient(135deg, #ff6b6b, #ff8e53);
    transition: all 0.3s ease;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    text-decoration: none;
    box-shadow: 0 4px 15px rgba(255,107,107,0.3);
}

.btn-logout:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 25px rgba(255,107,107,0.5);
    background: linear-gradient(135deg, #ff8e53, #ff6b6b);
    color: white;
}

.btn-cancel {
    flex: 1;
    padding: 12px;
    border: 2px solid #ff8e53;
    border-radius: 14px;
    font-weight: 600;
    font-size: 0.95rem;
    color: #ff8e53;
    background: transparent;
    transition: all 0.3s ease;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    text-decoration: none;
}

.btn-cancel:hover {
    background: linear-gradient(135deg, #ff6b6b, #ff8e53);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(255,107,107,0.3);
    border-color: transparent;
}

.btn-back {
    width: 100%;
    padding: 11px;
    border: 2px solid #ff8e53;
    border-radius: 14px;
    font-weight: 600;
    color: #ff8e53;
    background: transparent;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-family: 'Plus Jakarta Sans', sans-serif;
}

.btn-back:hover {
    background: linear-gradient(135deg, #ff6b6b, #ff8e53);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(255,107,107,0.3);
    border-color: transparent;
}

.book-deco {
    position: fixed;
    bottom: 20px;
    right: 20px;
    font-size: 60px;
    opacity: 0.1;
    z-index: 0;
    pointer-events: none;
    animation: float 6s ease-in-out infinite;
}

.book-deco-left {
    position: fixed;
    bottom: 20px;
    left: 20px;
    font-size: 50px;
    opacity: 0.1;
    z-index: 0;
    pointer-events: none;
    animation: float 5s ease-in-out infinite reverse;
}

@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-20px); }
}

#logoutTransition {
    position: fixed;
    inset: 0;
    background: linear-gradient(135deg, #ff6b6b, #ff8e53);
    z-index: 9999;
    clip-path: circle(0% at 50% 50%);
    transition: 0.8s cubic-bezier(0.77, 0, 0.18, 1);
    pointer-events: none;
}

#logoutTransition.active {
    clip-path: circle(150% at 50% 50%);
}

@media (max-width: 480px) {
    .logout-box {
        padding: 35px 25px;
        max-width: 95%;
    }
    
    .icon-circle {
        width: 60px;
        height: 60px;
        margin-top: -55px;
    }
    
    .icon-circle i {
        font-size: 26px;
    }
    
    .logout-box h5 {
        font-size: 1.3rem;
    }
    
    .logout-box p {
        font-size: 0.85rem;
    }
    
    .btn-logout, .btn-cancel {
        padding: 10px;
        font-size: 0.85rem;
    }
    
    .book-deco, .book-deco-left {
        font-size: 40px;
    }
}

@media (max-width: 768px) {
    button, .btn {
        font-size: 16px !important;
    }
}

* {
    -webkit-tap-highlight-color: transparent;
}
</style>
</head>
<body>

<div class="bg"></div>
<div class="bg-overlay"></div>

<div class="book-deco">📚</div>
<div class="book-deco-left">📖</div>

<div class="logout-box">
    <div class="icon-circle">
        <i class="bi bi-box-arrow-right"></i>
    </div>

    <h5>Logout Admin</h5>
    <p>Apakah Anda yakin ingin keluar dari panel administrator BookStore?</p>

    <div class="button-group">
        <button class="btn-logout" onclick="logoutYes()">
            <i class="bi bi-check-lg"></i> Ya, Logout
        </button>
        <button class="btn-cancel" onclick="logoutNo()">
            <i class="bi bi-x-lg"></i> Batal
        </button>
    </div>
    <a href="javascript:void(0)" onclick="logoutNo()" class="btn-back">
        <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
    </a>
</div>

<div id="logoutTransition"></div>

<script>
function logoutYes() {
    // Tambahkan animasi transition
    const transition = document.getElementById('logoutTransition');
    transition.classList.add('active');
    
    // Redirect ke halaman yang sama dengan parameter logout=yes
    setTimeout(() => {
        window.location.href = "?logout=yes";
    }, 800);
}

function logoutNo() {
    // Kembali ke dashboard admin
    window.location.href = "../admin/dashboard_admin.php";
}

// Jika user menekan tombol ESC, batalkan logout
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        logoutNo();
    }
});

// Focus ke tombol logout saat halaman dimuat
document.addEventListener('DOMContentLoaded', function() {
    const logoutBtn = document.querySelector('.btn-logout');
    if (logoutBtn) {
        logoutBtn.focus();
    }
});

// Handle touch devices
if ('ontouchstart' in window) {
    const buttons = document.querySelectorAll('button, .btn');
    buttons.forEach(button => {
        button.addEventListener('focus', function() {
            setTimeout(() => {
                window.scrollTo(0, 0);
            }, 100);
        });
    });
}

// Cegah klik kanan pada tombol
document.querySelectorAll('button, .btn').forEach(elem => {
    elem.addEventListener('contextmenu', function(e) {
        e.preventDefault();
        return false;
    });
});
</script>

</body>
</html>