<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['user_login'])) {
    echo '<div class="alert alert-danger m-3">Akses ditolak!</div>';
    exit();
}

$id_order = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_order == 0) {
    echo '<div class="alert alert-danger m-3">ID Order tidak valid!</div>';
    exit();
}

$query_order = "SELECT * FROM orders WHERE id_order = $id_order AND id_user = " . $_SESSION['id_user'];
$result_order = mysqli_query($koneksi, $query_order);

if (mysqli_num_rows($result_order) == 0) {
    echo '<div class="alert alert-warning m-3">Data pesanan tidak ditemukan!</div>';
    exit();
}

$order = mysqli_fetch_assoc($result_order);

$query_payment = "SELECT * FROM payment WHERE id_order = $id_order";
$result_payment = mysqli_query($koneksi, $query_payment);
$payment = mysqli_fetch_assoc($result_payment);

$query_detail = "SELECT d.*, b.judul, b.gambar, b.penulis 
                 FROM detail_order d 
                 JOIN buku b ON d.id_buku = b.id_buku 
                 WHERE d.id_order = $id_order";
$result_detail = mysqli_query($koneksi, $query_detail);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: #1a1a1a; 
            padding: 0;
            margin: 0;
        }
        
        .detail-container {
            max-width: 100%;
        }
        
        /* CARD UTAMA */
        .detail-card {
            background: #1a1a1a;
            border-radius: 20px;
            padding: 20px 24px;
            margin-bottom: 20px;
            border: 1px solid rgba(255,107,107,0.15);
        }
        
        .detail-title {
            font-size: 16px;
            font-weight: 700;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 12px;
            border-bottom: 2px solid rgba(255,107,107,0.2);
        }
        
        /* GRID 2 KOLOM */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px;
        }
        
        .info-item {
            background: #0f0f0f;
            padding: 12px 16px;
            border-radius: 14px;
            border: 1px solid rgba(255,107,107,0.1);
        }
        
        .info-label {
            font-size: 11px;
            font-weight: 600;
            color: #a0aec0;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .info-label i {
            margin-right: 4px;
            color: #ff8e53;
        }
        
        .info-value {
            font-size: 14px;
            font-weight: 600;
            color: #e0e0e0;
        }
        
        /* TABEL ITEM - DIPERINDAH */
        .table-wrapper {
            overflow-x: auto;
            margin: 15px 0;
            border-radius: 16px;
        }
        
        .detail-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .detail-table th {
            text-align: left;
            padding: 14px 12px;
            background: #0f0f0f;
            color: #ff8e53;
            font-size: 12px;
            font-weight: 700;
            border-bottom: 2px solid rgba(255,107,107,0.2);
        }
        
        .detail-table td {
            padding: 14px 12px;
            border-bottom: 1px solid rgba(255,107,107,0.08);
            color: #e0e0e0;
            vertical-align: middle;
        }
        
        .detail-table tr:hover td {
            background: rgba(255,107,107,0.03);
        }
        
        /* PRODUCT CELL */
        .product-cell {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        
        .product-img {
            width: 55px;
            height: 55px;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }
        
        .product-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .product-img i {
            font-size: 26px;
            color: white;
        }
        
        .product-title {
            font-weight: 700;
            font-size: 14px;
            color: white;
            margin-bottom: 4px;
        }
        
        .product-author {
            font-size: 11px;
            color: #a0aec0;
        }
        
        .price-cell {
            font-weight: 600;
            color: #ff8e53;
            white-space: nowrap;
        }
        
        .subtotal-cell {
            font-weight: 700;
            color: #22c55e;
            white-space: nowrap;
        }
        
        /* SUMMARY BOX */
        .summary-box {
            background: #0f0f0f;
            border-radius: 16px;
            padding: 18px 20px;
            margin-top: 15px;
            max-width: 350px;
            margin-left: auto;
            border: 1px solid rgba(255,107,107,0.1);
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
        }
        
        .summary-label {
            color: #a0aec0;
            font-size: 13px;
        }
        
        .summary-value {
            font-weight: 600;
            color: #e0e0e0;
        }
        
        .divider-line {
            height: 1px;
            background: linear-gradient(90deg, transparent, #ff6b6b, #ff8e53, transparent);
            margin: 12px 0;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            padding-top: 10px;
        }
        
        .total-label {
            font-size: 16px;
            font-weight: 800;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .total-value {
            font-size: 20px;
            font-weight: 800;
            color: #22c55e;
        }
        
        /* STATUS BADGE */
        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 14px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 700;
        }
        .badge-pending { background: rgba(245,158,11,0.12); color: #f59e0b; border: 1px solid rgba(245,158,11,0.3); }
        .badge-proses { background: rgba(59,130,246,0.12); color: #3b82f6; border: 1px solid rgba(59,130,246,0.3); }
        .badge-kirim { background: rgba(2,132,199,0.12); color: #0284c7; border: 1px solid rgba(2,132,199,0.3); }
        .badge-selesai { background: rgba(34,197,94,0.12); color: #22c55e; border: 1px solid rgba(34,197,94,0.3); }
        
        /* BUKTI BOX */
        .bukti-box {
            background: #0f0f0f;
            border-radius: 14px;
            padding: 15px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
            border: 1px solid rgba(255,107,107,0.1);
        }
        
        .bukti-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .bukti-info i {
            font-size: 28px;
            color: #22c55e;
        }
        
        .bukti-link {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            padding: 8px 20px;
            border-radius: 30px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .bukti-link:hover {
            transform: translateY(-2px);
            color: white;
        }
        
        /* RESPONSIVE */
        @media (max-width: 768px) {
            .detail-card { padding: 16px 18px; }
            .info-grid { grid-template-columns: 1fr; gap: 10px; }
            .summary-box { max-width: 100%; }
            .product-cell { flex-direction: column; align-items: flex-start; gap: 8px; }
            .product-img { width: 45px; height: 45px; }
            .bukti-box { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>
<div class="detail-container">
    <!-- INFORMASI PESANAN -->
    <div class="detail-card">
        <div class="detail-title">
            <i class="bi bi-receipt-fill"></i>
            Informasi Pesanan
        </div>
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label"><i class="bi bi-hash"></i> No. Pesanan</div>
                <div class="info-value">#<?= str_pad($order['id_order'], 5, '0', STR_PAD_LEFT) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="bi bi-calendar3"></i> Tanggal Order</div>
                <div class="info-value"><?= date('d/m/Y H:i', strtotime($order['tanggal_order'])) ?> WIB</div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="bi bi-truck"></i> Status Pesanan</div>
                <div class="info-value">
                    <?php 
                    $st = $order['status_order'];
                    if($st == 'pending') echo '<span class="badge-status badge-pending"><i class="bi bi-clock-history"></i> Menunggu Verifikasi</span>';
                    elseif($st == 'diproses') echo '<span class="badge-status badge-proses"><i class="bi bi-box-seam"></i> Sedang Diproses</span>';
                    elseif($st == 'dikirim') echo '<span class="badge-status badge-kirim"><i class="bi bi-truck"></i> Dikirim</span>';
                    elseif($st == 'selesai') echo '<span class="badge-status badge-selesai"><i class="bi bi-check-circle"></i> Selesai</span>';
                    else echo '<span class="badge-status badge-pending">' . ucfirst($st) . '</span>';
                    ?>
                </div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="bi bi-credit-card"></i> Metode Pembayaran</div>
                <div class="info-value"><?= htmlspecialchars($order['metode_pembayaran'] ?? '-') ?></div>
            </div>
        </div>
    </div>

    <!-- ITEM PESANAN - TABEL DIPERINDAH -->
    <div class="detail-card">
        <div class="detail-title">
            <i class="bi bi-box-seam-fill"></i>
            Item Pesanan
        </div>
        
        <div class="table-wrapper">
            <table class="detail-table">
                <thead>
                    <tr><th style="width: 45%;">Produk</th><th style="width: 20%;">Harga</th><th style="width: 15%; text-align: center;">Jumlah</th><th style="width: 20%;">Subtotal</th></tr>
                </thead>
                <tbody>
                    <?php 
                    $subtotal_item = 0;
                    if(mysqli_num_rows($result_detail) > 0):
                        while($item = mysqli_fetch_assoc($result_detail)): 
                            $sub = $item['harga'] * $item['jumlah'];
                            $subtotal_item += $sub;
                    ?>
                        <tr>
                            <td>
                                <div class="product-cell">
                                    <div class="product-img">
                                        <?php if(!empty($item['gambar']) && file_exists("../uploads/" . $item['gambar'])): ?>
                                            <img src="../uploads/<?= $item['gambar'] ?>" alt="<?= htmlspecialchars($item['judul']) ?>">
                                        <?php else: ?>
                                            <i class="bi bi-journal-bookmark-fill"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <div class="product-title"><?= htmlspecialchars($item['judul']) ?></div>
                                        <div class="product-author"><i class="bi bi-pencil-fill"></i> <?= htmlspecialchars($item['penulis'] ?? 'Penulis tidak diketahui') ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="price-cell">Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
                            <td style="text-align: center; font-weight: 600;">x<?= $item['jumlah'] ?></td>
                            <td class="subtotal-cell">Rp <?= number_format($sub, 0, ',', '.') ?></td>
                        </tr>
                    <?php 
                        endwhile;
                    else: 
                    ?>
                        <tr><td colspan="4" style="text-align: center; padding: 40px; color: #a0aec0;">Tidak ada item</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="summary-box">
            <div class="summary-row">
                <span class="summary-label">Subtotal</span>
                <span class="summary-value">Rp <?= number_format($subtotal_item, 0, ',', '.') ?></span>
            </div>
            <div class="summary-row">
                <span class="summary-label">Ongkos Kirim</span>
                <span class="summary-value">Rp <?= number_format($order['ongkir'], 0, ',', '.') ?></span>
            </div>
            <div class="divider-line"></div>
            <div class="total-row">
                <span class="total-label">TOTAL</span>
                <span class="total-value">Rp <?= number_format($order['total_harga'], 0, ',', '.') ?></span>
            </div>
        </div>
    </div>

    <!-- INFORMASI PENGIRIMAN -->
    <div class="detail-card">
        <div class="detail-title">
            <i class="bi bi-truck"></i>
            Informasi Pengiriman
        </div>
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label"><i class="bi bi-building"></i> Kurir</div>
                <div class="info-value"><?= htmlspecialchars($order['metode_pembayaran'] ?? '-') ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="bi bi-geo-alt-fill"></i> Alamat Pengiriman</div>
                <div class="info-value"><?= nl2br(htmlspecialchars($order['alamat_pengiriman'] ?? '-')) ?></div>
            </div>
        </div>
    </div>

    <!-- INFORMASI PEMBAYARAN -->
    <div class="detail-card">
        <div class="detail-title">
            <i class="bi bi-credit-card"></i>
            Informasi Pembayaran
        </div>
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label"><i class="bi bi-person-fill"></i> Nama Pengirim</div>
                <div class="info-value"><?= htmlspecialchars($payment['nama_pengirim'] ?? '-') ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="bi bi-cash-stack"></i> Jumlah Transfer</div>
                <div class="info-value">Rp <?= number_format($payment['jumlah'] ?? 0, 0, ',', '.') ?></div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="bi bi-calendar-check"></i> Tanggal Bayar</div>
                <div class="info-value"><?= !empty($payment['tanggal_bayar']) ? date('d/m/Y H:i', strtotime($payment['tanggal_bayar'])) : '-' ?> WIB</div>
            </div>
            <div class="info-item">
                <div class="info-label"><i class="bi bi-shield-check"></i> Status Pembayaran</div>
                <div class="info-value">
                    <?php if($order['status_pembayaran'] == 'sudah_bayar'): ?>
                        <span class="badge-status badge-selesai"><i class="bi bi-check-circle-fill"></i> Sudah Dibayar</span>
                    <?php else: ?>
                        <span class="badge-status badge-pending"><i class="bi bi-clock"></i> <?= ucfirst($order['status_pembayaran'] ?? 'Pending') ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- BUKTI PEMBAYARAN -->
    <?php if(!empty($payment['bukti'])): ?>
    <div class="detail-card">
        <div class="detail-title">
            <i class="bi bi-cloud-upload-fill"></i>
            Bukti Pembayaran
        </div>
        <div class="bukti-box">
            <div class="bukti-info">
                <i class="bi bi-file-earmark-image-fill"></i>
                <div>
                    <div class="fw-semibold" style="font-size: 13px;"><?= htmlspecialchars($payment['bukti']) ?></div>
                    <small class="text-muted">Diupload: <?= !empty($payment['tanggal_bayar']) ? date('d/m/Y H:i', strtotime($payment['tanggal_bayar'])) : date('d/m/Y H:i') ?> WIB</small>
                </div>
            </div>
            <a href="../uploads/bukti_pembayaran/<?= $payment['bukti'] ?>" target="_blank" class="bukti-link">
                <i class="bi bi-eye-fill"></i> Lihat Bukti
            </a>
        </div>
    </div>
    <?php endif; ?>
</div>
</body>
</html>