<?php
// sidebar_user.php - User Sidebar BookStore Empire (Premium Dark Version)
?>
<style>
@import url("https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css");

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.sidebar-user {
    width: 260px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    /* Mengikuti skema warna dashboard #1a1a1a */
    background: #1a1a1a;
    font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif;
    color: #e0e0e0;
    display: flex;
    flex-direction: column;
    border-right: 1px solid rgba(255,107,107,0.2);
    box-shadow: 10px 0 30px rgba(0,0,0,0.3);
    z-index: 1000;
    overflow-y: auto;
    overflow-x: hidden;
}

.sidebar-user::-webkit-scrollbar {
    width: 4px;
}

.sidebar-user::-webkit-scrollbar-thumb {
    background: #ff6b6b;
    border-radius: 4px;
}

.sidebar-user .logo-area {
    padding: 30px 20px;
    text-align: center;
    border-bottom: 1px solid rgba(255,107,107,0.1);
    margin-bottom: 20px;
}

.sidebar-user .logo-area i {
    font-size: 40px;
    /* Gradient color match */
    background: linear-gradient(135deg, #ff6b6b, #ff8e53);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.sidebar-user .logo-area h2 {
    font-size: 18px;
    font-weight: 800;
    letter-spacing: 1px;
    color: #fff;
    margin-top: 10px;
}

.sidebar-user .logo-area p {
    font-size: 11px;
    color: #a0aec0;
    text-transform: uppercase;
    letter-spacing: 2px;
}

.sidebar-user .menu-container {
    flex: 1;
    padding: 0 15px;
}

.sidebar-user .menu-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 14px 18px;
    margin-bottom: 10px;
    color: #a0aec0;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    border-radius: 12px;
    transition: all 0.3s ease;
}

.sidebar-user .menu-item i {
    font-size: 20px;
}

.sidebar-user .menu-item:hover {
    background: rgba(255, 107, 107, 0.1);
    color: #ff8e53;
    transform: translateX(5px);
}

.sidebar-user .menu-item.active {
    background: linear-gradient(135deg, #ff6b6b, #ff8e53);
    color: #fff;
    font-weight: 700;
    box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
}

.sidebar-user .clock-area {
    padding: 15px;
    margin: 20px 15px;
    text-align: center;
    background: #0f0f0f;
    border: 1px solid rgba(255,107,107,0.1);
    border-radius: 15px;
}

.sidebar-user .clock-area .time {
    font-size: 16px;
    font-weight: 700;
    color: #ff8e53;
}

.sidebar-user .clock-area .date {
    font-size: 11px;
    color: #a0aec0;
}

.sidebar-user .logout-item {
    margin: 0 15px 30px;
    background: rgba(255, 68, 68, 0.1);
    color: #ff4444;
}

.sidebar-user .logout-item:hover {
    background: #ff4444;
    color: #fff;
}

/* Tombol toggle sidebar untuk mobile */
.sidebar-toggle {
    display: none;
    position: fixed;
    top: 15px;
    left: 15px;
    z-index: 1001;
    background: linear-gradient(135deg, #ff6b6b, #ff8e53);
    border: none;
    color: white;
    width: 45px;
    height: 45px;
    border-radius: 12px;
    font-size: 24px;
    cursor: pointer;
    box-shadow: 0 4px 15px rgba(0,0,0,0.3);
}

@media (max-width: 768px) {
    .sidebar-user {
        transform: translateX(-100%);
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .sidebar-user.open { transform: translateX(0); }
    .sidebar-toggle { display: flex; align-items: center; justify-content: center; }
}
</style>

<button class="sidebar-toggle" id="sidebarToggle" onclick="toggleSidebar()">
    <i class="bi bi-list"></i>
</button>

<div class="sidebar-user" id="sidebarUser">
    <div class="logo-area">
        <i class="bi bi-journal-bookmark-fill"></i>
        <h2>BOOKSTORE</h2>
        <p>User Area</p>
    </div>
    
    <div class="menu-container">
        <a href="dashboard_user.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'dashboard_user.php' ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Dashboard</span>
        </a>
        
        <a href="keranjang_check_out.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'keranjang_check_out.php' ? 'active' : '' ?>">
            <i class="bi bi-cart3"></i>
            <span>Keranjang</span>
        </a>
        
        <a href="pesanan_saya.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'pesanan_saya.php' ? 'active' : '' ?>">
            <i class="bi bi-bag-check-fill"></i>
            <span>Pesanan Saya</span>
        </a>
        
        <a href="profile_user.php" class="menu-item <?= basename($_SERVER['PHP_SELF']) == 'profile_user.php' ? 'active' : '' ?>">
            <i class="bi bi-person-fill"></i>
            <span>Profil Saya</span>
        </a>
    </div>
    
    <div class="clock-area">
        <div class="time" id="userClockTime">--:--:--</div>
        <div class="date" id="userClockDate">--</div>
    </div>
    
    <a href="../auth/logout_user.php" class="menu-item logout-item">
        <i class="bi bi-box-arrow-right"></i>
        <span>logout</span>
    </a>
</div>

<script>
function updateUserClock() {
    const now = new Date();
    document.getElementById('userClockTime').innerText = 
        now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    document.getElementById('userClockDate').innerText = 
        now.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
}
setInterval(updateUserClock, 1000);
updateUserClock();

function toggleSidebar() {
    const sidebar = document.getElementById('sidebarUser');
    sidebar.classList.toggle('open');
}

// Tutup sidebar saat klik di luar (mobile)
document.addEventListener('click', function(event) {
    const sidebar = document.getElementById('sidebarUser');
    const toggleBtn = document.getElementById('sidebarToggle');
    if (window.innerWidth <= 768) {
        if (!sidebar.contains(event.target) && !toggleBtn.contains(event.target)) {
            sidebar.classList.remove('open');
        }
    }
});
</script>