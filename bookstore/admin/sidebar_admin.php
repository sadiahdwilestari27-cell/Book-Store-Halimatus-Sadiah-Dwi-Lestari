<style>
@import url("https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css");

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.sidebar {
    width: 260px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: linear-gradient(180deg, #0f0f0f, #121212, #0a0a0a);
    font-family: 'Plus Jakarta Sans', 'Segoe UI', sans-serif;
    color: #e0e0e0;
    display: flex;
    flex-direction: column;
    box-shadow: 4px 0 25px rgba(0,0,0,0.4);
    z-index: 1000;
    overflow-y: auto;
    overflow-x: hidden;
    border-right: 1px solid rgba(255,107,107,0.15);
    backdrop-filter: blur(5px);
}

/* Custom Scrollbar */
.sidebar::-webkit-scrollbar {
    width: 4px;
}

.sidebar::-webkit-scrollbar-track {
    background: rgba(255,107,107,0.05);
}

.sidebar::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, #ff6b6b, #ff8e53);
    border-radius: 4px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, #ff8e53, #ff6b6b);
}

/* LOGO AREA */
.sidebar .logo-area {
    padding: 30px 15px 20px;
    text-align: center;
    border-bottom: 1px solid rgba(255,107,107,0.2);
    margin-bottom: 20px;
    flex-shrink: 0;
    position: relative;
    overflow: hidden;
}

.sidebar .logo-area::before {
    content: '✨';
    position: absolute;
    font-size: 60px;
    opacity: 0.05;
    right: -15px;
    top: -15px;
    pointer-events: none;
}

.sidebar .logo-area i {
    font-size: 48px;
    background: linear-gradient(135deg, #ff6b6b, #ff8e53, #ffb347);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 10px;
    animation: logoGlow 3s ease-in-out infinite;
}

@keyframes logoGlow {
    0%, 100% { filter: drop-shadow(0 0 2px rgba(255,107,107,0.3)); }
    50% { filter: drop-shadow(0 0 8px rgba(255,107,107,0.6)); }
}

.sidebar .logo-area h2 {
    font-size: 18px;
    font-weight: 800;
    letter-spacing: 2px;
    background: linear-gradient(135deg, #ff6b6b, #ff8e53, #ffb347);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin: 0;
}

.sidebar .logo-area p {
    font-size: 10px;
    opacity: 0.6;
    margin-top: 5px;
    margin-bottom: 0;
    color: #888;
}

/* MENU CONTAINER */
.sidebar .menu-container {
    flex: 1;
    padding: 0 14px;
}

/* MENU ITEM */
.sidebar .menu-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 12px 16px;
    margin-bottom: 8px;
    color: #a0aec0;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    border-radius: 14px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

/* Shine effect on hover */
.sidebar .menu-item::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.05), transparent);
    transition: left 0.5s;
    pointer-events: none;
}

.sidebar .menu-item:hover::before {
    left: 100%;
}

.sidebar .menu-item i {
    font-size: 20px;
    width: 26px;
    transition: all 0.3s;
}

.sidebar .menu-item span {
    transition: all 0.3s;
}

/* Hover effect */
.sidebar .menu-item:hover {
    background: rgba(255,107,107,0.1);
    color: #ff8e53;
    transform: translateX(5px);
}

.sidebar .menu-item:hover i {
    transform: scale(1.1);
    color: #ff8e53;
}

/* Active menu */
.sidebar .menu-item.active {
    background: linear-gradient(135deg, rgba(255,107,107,0.15), rgba(255,142,83,0.1));
    color: #ff8e53;
    border-left: 3px solid #ff6b6b;
}

.sidebar .menu-item.active i {
    color: #ff8e53;
}

/* CLOCK AREA */
.sidebar .clock-area {
    padding: 15px;
    margin: 15px 14px 20px;
    text-align: center;
    background: rgba(255,107,107,0.05);
    border-radius: 16px;
    border: 1px solid rgba(255,107,107,0.1);
    flex-shrink: 0;
    transition: all 0.3s;
}

.sidebar .clock-area:hover {
    background: rgba(255,107,107,0.08);
    border-color: rgba(255,107,107,0.2);
    transform: translateY(-2px);
}

.sidebar .clock-area .time {
    font-size: 18px;
    font-weight: 700;
    font-family: monospace;
    letter-spacing: 2px;
    background: linear-gradient(135deg, #ff6b6b, #ff8e53);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.sidebar .clock-area .date {
    font-size: 10px;
    opacity: 0.6;
    margin-top: 5px;
    color: #888;
}

/* LOGOUT BUTTON */
.sidebar .logout-item {
    margin: 0 14px 25px;
    background: rgba(220,53,69,0.1);
    border: 1px solid rgba(220,53,69,0.2);
}

.sidebar .logout-item:hover {
    background: rgba(220,53,69,0.2);
    border-color: rgba(220,53,69,0.4);
}

.sidebar .logout-item:hover i,
.sidebar .logout-item:hover span {
    color: #ff6b6b;
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .sidebar {
        width: 75px;
    }
    
    .sidebar .logo-area h2,
    .sidebar .logo-area p,
    .sidebar .menu-item span,
    .sidebar .clock-area .date {
        display: none;
    }
    
    .sidebar .menu-item {
        justify-content: center;
        padding: 12px;
    }
    
    .sidebar .menu-item i {
        font-size: 22px;
        width: auto;
    }
    
    .sidebar .clock-area .time {
        font-size: 12px;
    }
    
    .sidebar .logo-area i {
        font-size: 28px;
    }
    
    .sidebar .logo-area {
        padding: 20px 8px 15px;
    }
    
    .sidebar .clock-area {
        padding: 10px;
        margin: 10px 8px 15px;
    }
    
    .sidebar .logout-item {
        margin: 0 8px 20px;
    }
    
    .sidebar .menu-item:hover {
        transform: translateX(0);
    }
}
</style>

<div class="sidebar">
    <div class="logo-area">
        <i class="bi bi-journal-bookmark-fill"></i>
        <h2>BOOKSTORE</h2>
        <p>Admin Panel</p>
    </div>
    
    <div class="menu-container">
        <a href="dashboard_admin.php" class="menu-item dashboard">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>
        
        <a href="buku.php" class="menu-item buku">
            <i class="bi bi-journal-bookmark-fill"></i>
            <span>Data Buku</span>
        </a>
        
        <a href="member_admin.php" class="menu-item user">
            <i class="bi bi-people-fill"></i>
            <span>Member</span>
        </a>
        
        <a href="pesanan_admin.php" class="menu-item orders">
            <i class="bi bi-cart-fill"></i>
            <span>Pesanan</span>
        </a>
    </div>
    
    <div class="clock-area">
        <div class="time" id="clockTime">--:--:--</div>
        <div class="date" id="clockDate">--</div>
    </div>
    
    <a href="../auth/logout_admin.php" class="menu-item logout-item">
        <i class="bi bi-box-arrow-right"></i>
        <span>Logout</span>
    </a>
</div>

<script>
function updateClock() {
    const now = new Date();
    document.getElementById('clockTime').innerText = 
        now.toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
    document.getElementById('clockDate').innerText = 
        now.toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });
}
setInterval(updateClock, 1000);
updateClock();

// Active menu detection
document.addEventListener('DOMContentLoaded', function() {
    const currentPage = window.location.pathname.split('/').pop();
    const links = document.querySelectorAll('.sidebar .menu-item');
    
    links.forEach(link => {
        const href = link.getAttribute('href');
        if (href === currentPage) {
            link.classList.add('active');
        }
        if (currentPage === 'member_admin.php' && href === 'member_admin.php') {
            link.classList.add('active');
        }
        if (currentPage === 'user.php' && href === 'member_admin.php') {
            link.classList.add('active');
        }
    });
});
</script>