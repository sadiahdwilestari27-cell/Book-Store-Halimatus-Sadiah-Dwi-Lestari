<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['admin_login'])) {
    exit("Akses ditolak");
}

$id_order = mysqli_real_escape_string($koneksi, $_GET['id']);

// Ambil data order
$query_order = "SELECT o.*, u.nama, u.email, u.alamat, u.no_hp 
                FROM orders o 
                JOIN user u ON o.id_user = u.id_user 
                WHERE o.id_order = '$id_order'";
$result_order = mysqli_query($koneksi, $query_order);
$order = mysqli_fetch_assoc($result_order);

// Cek query error
if (!$order) {
    echo "<div class='alert alert-danger'>Data pesanan tidak ditemukan</div>";
    exit();
}

// Ambil detail item pesanan
$query_items = "SELECT d.*, b.judul as nama_produk, b.gambar 
                FROM detail_order d 
                JOIN buku b ON d.id_buku = b.id_buku 
                WHERE d.id_order = '$id_order'";
$items = mysqli_query($koneksi, $query_items);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #121212; line-height: 1.5; }
        
        .detail-container { padding: 0; }
        
        .order-header {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53, #ffb347);
            color: white;
            padding: 20px 24px;
            border-radius: 20px;
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
        }
        .order-header::before { content: '📦'; position: absolute; font-size: 80px; opacity: 0.1; right: -10px; bottom: -15px; pointer-events: none; }
        .order-header h3 { font-size: 18px; font-weight: 700; margin-bottom: 4px; }
        .order-header p { font-size: 13px; opacity: 0.85; margin-bottom: 0; }
        .order-id-badge { background: rgba(255,255,255,0.15); backdrop-filter: blur(5px); padding: 5px 14px; border-radius: 30px; font-size: 12px; display: inline-block; margin-top: 10px; font-weight: 600; }
        
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px; }
        .info-card { background: #121212; border-radius: 20px; padding: 18px 20px; border: 1px solid rgba(255,107,107,0.15); transition: all 0.3s; }
        .info-card:hover { border-color: rgba(255,107,107,0.3); transform: translateY(-2px); }
        .info-card h4 { font-size: 14px; font-weight: 700; background: linear-gradient(135deg, #ff6b6b, #ff8e53); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 14px; display: flex; align-items: center; gap: 8px; }
        .info-card h4 i { color: #ff8e53; font-size: 18px; }
        .info-card p { font-size: 13px; margin-bottom: 8px; color: #e0e0e0; }
        .info-card .label { font-weight: 500; color: #888; min-width: 80px; display: inline-block; }
        
        .items-section { margin-bottom: 24px; }
        .items-section h4 { font-size: 14px; font-weight: 700; background: linear-gradient(135deg, #ff6b6b, #ff8e53); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 14px; display: flex; align-items: center; gap: 8px; }
        
        .items-table { width: 100%; border-collapse: collapse; background: #121212; border-radius: 16px; overflow: hidden; }
        .items-table th { text-align: left; padding: 14px 12px; background: #0a0a0a; font-size: 12px; font-weight: 700; color: #ff8e53; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid rgba(255,107,107,0.2); }
        .items-table td { padding: 14px 12px; font-size: 13px; border-bottom: 1px solid rgba(255,107,107,0.08); vertical-align: middle; color: #e0e0e0; }
        .items-table tr:hover td { background: rgba(255,107,107,0.03); }
        
        .product-img { width: 50px; height: 50px; object-fit: cover; border-radius: 12px; background: linear-gradient(135deg, #ff6b6b20, #ff8e5320); }
        .product-name { font-weight: 600; color: white; }
        
        .summary-card { background: #121212; border-radius: 20px; padding: 20px; border: 1px solid rgba(255,107,107,0.15); }
        .summary-card h4 { font-size: 14px; font-weight: 700; background: linear-gradient(135deg, #ff6b6b, #ff8e53); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
        .summary-row { display: flex; justify-content: space-between; padding: 8px 0; font-size: 13px; color: #e0e0e0; }
        .summary-row.total { border-top: 1px dashed rgba(255,107,107,0.2); margin-top: 8px; padding-top: 12px; font-weight: 800; font-size: 16px; }
        .summary-row.total .value { background: linear-gradient(135deg, #ff6b6b, #ff8e53); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-size: 18px; }
        
        .status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 30px; font-size: 12px; font-weight: 600; }
        .status-paid { background: rgba(34,197,94,0.12); color: #22c55e; border: 1px solid rgba(34,197,94,0.3); }
        .status-pending { background: rgba(245,158,11,0.12); color: #f59e0b; border: 1px solid rgba(245,158,11,0.3); }
        .status-diproses { background: rgba(59,130,246,0.12); color: #3b82f6; border: 1px solid rgba(59,130,246,0.3); }
        .status-dikirim { background: rgba(2,132,199,0.12); color: #0284c7; border: 1px solid rgba(2,132,199,0.3); }
        
        .footer-status { margin-top: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        
        @media (max-width: 576px) {
            .info-grid { grid-template-columns: 1fr; gap: 12px; }
            .items-table th, .items-table td { padding: 10px 8px; }
            .order-header { padding: 16px; }
            .footer-status { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>
<div class="detail-container">
    <div class="order-header">
        <h3><i class="bi bi-receipt"></i> Detail Pesanan</h3>
        <p>Informasi lengkap pesanan customer</p>
        <div class="order-id-badge"><i class="bi bi-upc-scan"></i> ORDER #<?= str_pad($order['id_order'], 5, '0', STR_PAD_LEFT) ?></div>
    </div>
    
    <div class="info-grid">
        <div class="info-card">
            <h4><i class="bi bi-person-circle"></i> Informasi Customer</h4>
            <p><span class="label">Nama:</span> <?= htmlspecialchars($order['nama']) ?></p>
            <p><span class="label">Email:</span> <?= htmlspecialchars($order['email']) ?></p>
            <p><span class="label">No. HP:</span> <?= htmlspecialchars($order['no_hp'] ?? '-') ?></p>
        </div>
        <div class="info-card">
            <h4><i class="bi bi-geo-alt"></i> Alamat Pengiriman</h4>
            <p><?= nl2br(htmlspecialchars($order['alamat'])) ?></p>
        </div>
    </div>
    
    <div class="items-section">
        <h4><i class="bi bi-box-seam"></i> Produk yang Dipesan</h4>
        <table class="items-table">
            <thead><tr><th>Produk</th><th>Harga</th><th>Qty</th><th>Subtotal</th></tr></thead>
            <tbody>
                <?php 
                $subtotal_produk = 0;
                while($item = mysqli_fetch_assoc($items)): 
                    $subtotal_item = $item['subtotal'] ?? ($item['harga'] * $item['jumlah']);
                    $subtotal_produk += $subtotal_item;
                    
                    $gambar_url = '';
                    if (!empty($item['gambar'])) {
                        $paths = ["../uploads/", "../assets/", "../auth/uploads/", "uploads/", "../uploads/buku/"];
                        foreach ($paths as $path) {
                            if (file_exists($path . $item['gambar'])) { $gambar_url = $path . $item['gambar']; break; }
                        }
                    }
                ?>
                <tr>
                    <td><div style="display: flex; align-items: center; gap: 12px;">
                        <?php if($gambar_url): ?><img src="<?= $gambar_url ?>" class="product-img"><?php else: ?><div class="product-img" style="background: rgba(255,107,107,0.1); display: flex; align-items: center; justify-content: center;"><i class="bi bi-journal-bookmark-fill" style="color: #ff8e53; font-size: 24px;"></i></div><?php endif; ?>
                        <span class="product-name"><?= htmlspecialchars($item['nama_produk']) ?></span>
                    </div></td>
                    <td>Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
                    <td><?= $item['jumlah'] ?></td>
                    <td style="color: #22c55e; font-weight: 700;">Rp <?= number_format($subtotal_item, 0, ',', '.') ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <div class="summary-card">
        <h4><i class="bi bi-calculator"></i> Ringkasan Pembayaran</h4>
        <div class="summary-row"><span>Subtotal Produk</span><span>Rp <?= number_format($subtotal_produk, 0, ',', '.') ?></span></div>
        <div class="summary-row"><span>Biaya Ongkos Kirim</span><span>Rp <?= number_format($order['ongkir'] ?? 0, 0, ',', '.') ?></span></div>
        <div class="summary-row total"><span>TOTAL PEMBAYARAN</span><span class="value">Rp <?= number_format($order['total_harga'], 0, ',', '.') ?></span></div>
    </div>
    
    <div class="footer-status">
        <span class="status-badge status-paid"><i class="bi bi-credit-card"></i> Pembayaran: <?= ucfirst($order['status_pembayaran'] ?? 'Belum Dibayar') ?></span>
        <span class="status-badge <?php if($order['status_order'] == 'pending') echo 'status-pending'; elseif($order['status_order'] == 'diproses') echo 'status-diproses'; elseif($order['status_order'] == 'dikirim') echo 'status-dikirim'; else echo 'status-paid'; ?>">
            <i class="bi bi-box-seam"></i> Status Pesanan: <?php if($order['status_order'] == 'pending') echo 'Menunggu Verifikasi'; elseif($order['status_order'] == 'diproses') echo 'Sedang Diproses'; elseif($order['status_order'] == 'dikirim') echo 'Sedang Dikirim'; else echo 'Selesai'; ?>
        </span>
    </div>
</div>
</body>
</html>