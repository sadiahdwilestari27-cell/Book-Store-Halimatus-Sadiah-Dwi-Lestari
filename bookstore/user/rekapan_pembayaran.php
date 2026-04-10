<?php
session_start();
include "../koneksi.php";

// Cek login
if (!isset($_SESSION['user_login'])) {
    header("Location: ../auth/login_user.php");
    exit();
}

// Cek apakah ada data pembayaran sukses
if (!isset($_SESSION['pembayaran_sukses'])) {
    header("Location: dashboard_user.php");
    exit();
}

$id_user = $_SESSION['id_user'];
$nama_user = $_SESSION['nama'];
$email = $_SESSION['email'];
$no_wa = isset($_SESSION['no_hp']) ? $_SESSION['no_hp'] : 'Belum diisi';
$data = $_SESSION['pembayaran_sukses'];
$checkout = $data['checkout_data'];
$id_order = $data['id_order'];

// Ambil status dari database
$query_status = mysqli_query($koneksi, "SELECT status_order FROM orders WHERE id_order = '$id_order'");
$status_data = mysqli_fetch_assoc($query_status);
$current_status = $status_data['status_order'] ?? 'pending';

// Generate invoice
$invoice = 'INV-' . date('Ymd') . '-' . str_pad($id_order, 5, '0', STR_PAD_LEFT);

// HAPUS SESSION AGAR TIDAK MUNCUL LAGI SAAT REFRESH
unset($_SESSION['pembayaran_sukses']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pembayaran Berhasil - BookStore Empire</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- AUTO REDIRECT KE pesanan_saya.php SETELAH 10 DETIK -->
    <meta http-equiv="refresh" content="10;url=pesanan_saya.php">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: #0f0f0f; overflow-x: hidden; }

        .main-content { margin-left: 250px; min-height: 100vh; padding: 25px 30px; }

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

        .header-title h2 { font-size: 20px; font-weight: 700; color: white; margin: 0; }
        .header-title p { font-size: 12px; color: rgba(255,255,255,0.8); margin: 5px 0 0; }

        .btn-dashboard {
            background: rgba(255,255,255,0.2);
            border: 1px solid rgba(255,255,255,0.3);
            padding: 10px 20px;
            border-radius: 12px;
            color: white;
            font-weight: 500;
            font-size: 13px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        .btn-dashboard:hover { background: rgba(255,255,255,0.3); color: white; }

        .success-card {
            background: #1a1a1a;
            border-radius: 24px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            overflow: hidden;
            animation: fadeInUp 0.5s ease-out;
            border: 1px solid rgba(255,107,107,0.1);
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .body-content { padding: 32px 30px 36px 30px; }

        .badge-check { text-align: center; margin-bottom: 20px; }
        .circle-check {
            width: 85px; height: 85px;
            background: rgba(34,197,94,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px auto;
            animation: pulse 0.8s ease-out;
            border: 2px solid #22c55e;
        }
        @keyframes pulse {
            0% { transform: scale(0); opacity: 0; }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); opacity: 1; }
        }
        .circle-check i { font-size: 48px; color: #22c55e; }
        .badge-check h3 {
            font-size: 22px; font-weight: 800;
            background: linear-gradient(135deg, #22c55e, #16a34a);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 0;
        }

        .thankyou { text-align: center; margin-bottom: 28px; padding-bottom: 16px; border-bottom: 1px solid rgba(255,107,107,0.1); }
        .thankyou h4 { font-size: 20px; font-weight: 700; color: white; margin-bottom: 6px; }
        .thankyou p { font-size: 13px; color: #a0aec0; margin: 0; }

        .detail-box {
            background: #0f0f0f;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid rgba(255,107,107,0.1);
            transition: all 0.3s;
        }
        .detail-box:hover { border-color: rgba(255,107,107,0.2); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }

        .detail-title {
            font-size: 15px; font-weight: 700; color: #ff8e53;
            margin-bottom: 16px; display: flex; align-items: center; gap: 10px;
            padding-bottom: 10px; border-bottom: 2px solid rgba(255,107,107,0.1);
        }
        .detail-title i { color: #ff6b6b; font-size: 18px; }

        .detail-row { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; }
        .detail-row:not(:last-child) { border-bottom: 1px dashed rgba(255,107,107,0.1); }
        .detail-label { font-size: 12px; font-weight: 500; color: #a0aec0; }
        .detail-value { font-size: 13px; font-weight: 600; color: #e0e0e0; }
        .detail-value.total { color: #22c55e; font-size: 17px; font-weight: 800; }

        .status-badge { padding: 5px 14px; border-radius: 40px; font-size: 11px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; }
        .status-pending { background: rgba(245,158,11,0.1); color: #f59e0b; border: 1px solid #f59e0b; }
        .status-diproses { background: rgba(59,130,246,0.1); color: #3b82f6; border: 1px solid #3b82f6; }
        .status-dikirim { background: rgba(2,132,199,0.1); color: #0284c7; border: 1px solid #0284c7; }
        .status-selesai { background: rgba(34,197,94,0.1); color: #22c55e; border: 1px solid #22c55e; }

        .info-upload {
            background: rgba(59,130,246,0.1);
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 20px;
            border-left: 4px solid #3b82f6;
        }
        .info-upload p { font-size: 12px; margin-bottom: 6px; color: #e0e0e0; }
        .info-upload p i { color: #3b82f6; margin-right: 6px; }
        .info-upload small { font-size: 11px; color: #a0aec0; }

        /* COUNTDOWN TIMER */
        .countdown-box {
            background: rgba(34,197,94,0.1);
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid #22c55e;
        }
        .countdown-box p { color: #e0e0e0; }
        .countdown-timer {
            font-size: 28px;
            font-weight: 800;
            color: #22c55e;
            font-family: monospace;
        }
        .spinner-border-sm {
            width: 1rem;
            height: 1rem;
            border-width: 0.2em;
        }

        .btn-wa-admin {
            width: 100%;
            background: linear-gradient(135deg, #25D366, #128C7E);
            color: white;
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
        }
        .btn-wa-admin:hover { background: linear-gradient(135deg, #20b859, #0e6b5e); transform: translateY(-2px); color: white; }
        .btn-wa-admin i { font-size: 20px; }

        .notif-box {
            background: rgba(255,107,107,0.05);
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 25px;
            border: 1px solid rgba(255,107,107,0.1);
        }
        .notif-box p { font-size: 12px; font-weight: 700; margin-bottom: 12px; color: #ff8e53; display: flex; align-items: center; gap: 8px; }
        .contact-info { display: flex; flex-wrap: wrap; gap: 20px; font-size: 12px; }
        .contact-info span {
            display: inline-flex; align-items: center; gap: 8px; color: #e0e0e0;
            background: #0f0f0f; padding: 6px 14px; border-radius: 40px; border: 1px solid rgba(255,107,107,0.1);
        }

        .button-group { display: flex; gap: 12px; }
        .btn-primary-custom {
            flex: 1; background: linear-gradient(135deg, #ff6b6b, #ff8e53); color: white;
            border: none; padding: 12px; border-radius: 12px; font-size: 13px; font-weight: 600;
            text-decoration: none; text-align: center; transition: all 0.3s;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            box-shadow: 0 4px 15px rgba(255,107,107,0.3);
        }
        .btn-primary-custom:hover { background: linear-gradient(135deg, #ff8e53, #ff6b6b); transform: translateY(-2px); color: white; box-shadow: 0 6px 20px rgba(255,107,107,0.4); }
        .btn-secondary-custom {
            flex: 1; background: #0f0f0f; color: #e0e0e0; border: 1px solid rgba(255,107,107,0.2);
            padding: 12px; border-radius: 12px; font-size: 13px; font-weight: 600;
            text-decoration: none; text-align: center; transition: all 0.3s;
            display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .btn-secondary-custom:hover { background: #1a1a1a; transform: translateY(-2px); color: white; border-color: rgba(255,107,107,0.3); }

        .text-muted { color: #a0aec0 !important; }

        @media (max-width: 992px) {
            .main-content { margin-left: 70px; padding: 15px; }
            .page-header { flex-direction: column; align-items: flex-start; }
            .header-actions { width: 100%; }
            .btn-dashboard { width: 100%; justify-content: center; }
        }
        @media (max-width: 576px) {
            .main-content { margin-left: 0; padding: 15px; }
            .body-content { padding: 24px 20px; }
            .button-group { flex-direction: column; gap: 10px; }
            .circle-check { width: 70px; height: 70px; }
            .circle-check i { font-size: 38px; }
            .badge-check h3 { font-size: 18px; }
            .thankyou h4 { font-size: 18px; }
            .countdown-timer { font-size: 22px; }
        }
    </style>
</head>
<body>

<?php include 'sidebar_user.php'; ?>

<div class="main-content">
    <div class="page-header">
        <div class="header-title">
            <h2><i class="bi bi-check-circle-fill me-2"></i> Konfirmasi Pembayaran</h2>
            <p>Pesanan Anda telah berhasil kami terima</p>
        </div>
        <div class="header-actions">
            <a href="dashboard_user.php" class="btn-dashboard">
                <i class="bi bi-house-door me-1"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>

    <div class="success-card">
        <div class="body-content">
            <div class="badge-check">
                <div class="circle-check"><i class="bi bi-check-lg"></i></div>
                <h3>BERHASIL</h3>
            </div>

            <div class="thankyou">
                <h4>🎉 Terima kasih sudah berbelanja!</h4>
                <p>Pesanan Anda telah kami terima</p>
            </div>

            <!-- COUNTDOWN TIMER -->
            <div class="countdown-box">
                <p><i class="bi bi-hourglass-split"></i> <strong>Mengalihkan ke halaman Pesanan Saya</strong></p>
                <div class="countdown-timer" id="countdown">10</div>
                <small class="text-muted">Anda akan dialihkan secara otomatis...</small>
            </div>

            <div class="detail-box">
                <div class="detail-title">
                    <i class="bi bi-receipt"></i>
                    <span>Detail Pesanan</span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">No. Pesanan</span>
                    <span class="detail-value"><?= $invoice ?></span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">Total Bayar</span>
                    <span class="detail-value total">Rp <?= number_format($data['total_bayar'], 0, ',', '.') ?></span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">Tanggal Order</span>
                    <span class="detail-value"><?= date('d/m/Y H:i', strtotime($data['waktu'])) ?></span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">Status</span>
                    <span class="detail-value">
                        <?php if($current_status == 'pending'): ?>
                            <span class="status-badge status-pending"><i class="bi bi-clock-history"></i> MENUNGGU VERIFIKASI</span>
                        <?php elseif($current_status == 'diproses'): ?>
                            <span class="status-badge status-diproses"><i class="bi bi-truck"></i> SEDANG DIPROSES</span>
                        <?php elseif($current_status == 'dikirim'): ?>
                            <span class="status-badge status-dikirim"><i class="bi bi-send"></i> SEDANG DIKIRIM</span>
                        <?php else: ?>
                            <span class="status-badge status-selesai"><i class="bi bi-check-circle"></i> SELESAI</span>
                        <?php endif; ?>
                    </span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">Metode Bayar</span>
                    <span class="detail-value"><?= htmlspecialchars($data['metode_pembayaran']) ?></span>
                </div>
            </div>

            <div class="info-upload">
                <p><i class="bi bi-cloud-upload-fill"></i> <strong>Bukti pembayaran sudah diupload.</strong></p>
                <p>✅ Admin akan melakukan verifikasi maksimal <strong>2x24 jam</strong></p>
                <small>💡 Status pesanan akan diperbarui setelah diverifikasi</small>
            </div>

            <div class="notif-box">
                <p><i class="bi bi-bell-fill"></i> Notifikasi akan dikirim ke:</p>
                <div class="contact-info">
                    <span><i class="bi bi-whatsapp" style="color: #25D366;"></i> <?= htmlspecialchars($no_wa) ?></span>
                    <span><i class="bi bi-envelope-fill" style="color: #ea4335;"></i> <?= htmlspecialchars($email) ?></span>
                </div>
            </div>

            <div class="button-group">
                <a href="pesanan_saya.php" class="btn-primary-custom" id="skipBtn">
                    <i class="bi bi-arrow-right-circle"></i> LANGSUNG KE PESANAN SAYA
                </a>
                <a href="dashboard_user.php" class="btn-secondary-custom">
                    <i class="bi bi-house-door"></i> KEMBALI KE TOKO
                </a>
            </div>
        </div>
    </div>
</div>

<script>
// COUNTDOWN TIMER 10 DETIK
let countdown = 10;
const countdownElement = document.getElementById('countdown');
const skipBtn = document.getElementById('skipBtn');

const timer = setInterval(function() {
    countdown--;
    countdownElement.textContent = countdown;
    
    if (countdown <= 0) {
        clearInterval(timer);
        window.location.href = 'pesanan_saya.php';
    }
}, 1000);

// Klik tombol skip akan langsung redirect
skipBtn.addEventListener('click', function(e) {
    clearInterval(timer);
});
</script>

</body>
</html>