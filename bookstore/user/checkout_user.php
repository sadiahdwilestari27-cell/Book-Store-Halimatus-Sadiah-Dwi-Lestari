<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['user_login'])) {
    header("Location: ../auth/login_user.php");
    exit();
}

$id_user = $_SESSION['id_user'];
$nama_user = $_SESSION['nama'];
$email = $_SESSION['email'];

$selected_ids = isset($_GET['ids']) && !empty($_GET['ids']) ? $_GET['ids'] : '';

if (!empty($selected_ids)) {
    $_SESSION['selected_cart_ids'] = $selected_ids;
    $ids_array = explode(',', $selected_ids);
    $ids_clean = array_map('intval', $ids_array);
    $ids_string = implode(',', $ids_clean);
    $query_cart = mysqli_query($koneksi, "SELECT c.*, b.judul, b.harga, b.stok, b.gambar FROM cart c JOIN buku b ON c.id_buku = b.id_buku WHERE c.id_user = $id_user AND c.id_cart IN ($ids_string) AND c.status = 'aktif'");
} else {
    $query_cart = mysqli_query($koneksi, "SELECT c.*, b.judul, b.harga, b.stok, b.gambar FROM cart c JOIN buku b ON c.id_buku = b.id_buku WHERE c.id_user = $id_user AND c.status = 'aktif'");
}

$cart_items = [];
$subtotal = 0;
while ($row = mysqli_fetch_assoc($query_cart)) {
    $item_total = $row['harga'] * $row['jumlah'];
    $subtotal += $item_total;
    $cart_items[] = $row;
}

if (empty($cart_items)) {
    header("Location: dashboard_user.php?error=keranjang_kosong");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['lanjut_pembayaran'])) {
    $nama_penerima = mysqli_real_escape_string($koneksi, $_POST['nama_penerima']);
    $no_hp = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $alamat_lengkap = mysqli_real_escape_string($koneksi, $_POST['alamat_lengkap']);
    $kota = mysqli_real_escape_string($koneksi, $_POST['kota']);
    $kode_pos = mysqli_real_escape_string($koneksi, $_POST['kode_pos']);
    $kurir = mysqli_real_escape_string($koneksi, $_POST['kurir']);
    $ongkir_final = (int)$_POST['ongkir'];
    $subtotal_final = (int)$_POST['subtotal'];
    $grand_total_final = (int)$_POST['grand_total'];
    
    $_SESSION['checkout_data'] = [
        'nama_penerima' => $nama_penerima,
        'no_hp' => $no_hp,
        'alamat_lengkap' => $alamat_lengkap,
        'kota' => $kota,
        'kode_pos' => $kode_pos,
        'kurir' => $kurir,
        'ongkir' => $ongkir_final,
        'subtotal' => $subtotal_final,
        'grand_total' => $grand_total_final,
        'cart_items' => $cart_items,
        'selected_cart_ids' => $_SESSION['selected_cart_ids'] ?? ''
    ];
    
    header("Location: pembayaran_user.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Checkout Pesanan - BookStore Empire</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #0f0f0f;
            overflow-x: hidden;
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 250px;
            min-height: 100vh;
        }

        .top-navbar {
            background: #1a1a1a;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
            position: sticky;
            top: 0;
            z-index: 99;
            border-bottom: 1px solid rgba(255,107,107,0.2);
        }

        .nav-greeting h4 {
            font-size: 18px;
            font-weight: 600;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0;
        }

        .nav-greeting p {
            font-size: 12px;
            color: #a0aec0;
            margin: 0;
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
            font-size: 14px;
            font-weight: 600;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .nav-profile .date-time .date {
            font-size: 11px;
            color: #a0aec0;
        }

        .nav-profile .avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
            cursor: pointer;
            position: relative;
            box-shadow: 0 4px 15px rgba(255,107,107,0.3);
        }

        /* Dropdown Menu Profile */
        .profile-dropdown {
            position: relative;
        }
        
        .dropdown-menu-profile {
            position: absolute;
            top: 55px;
            right: 0;
            background: #1a1a1a;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            width: 250px;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            z-index: 1000;
            border: 1px solid rgba(255,107,107,0.2);
        }
        
        .profile-dropdown.active .dropdown-menu-profile {
            opacity: 1;
            visibility: visible;
        }
        
        .dropdown-header {
            padding: 16px;
            border-bottom: 1px solid rgba(255,107,107,0.2);
        }
        
        .dropdown-header .user-name {
            font-weight: 700;
            color: white;
            font-size: 14px;
        }
        
        .dropdown-header .user-email {
            font-size: 12px;
            color: #a0aec0;
            word-break: break-all;
        }
        
        .dropdown-item-custom {
            padding: 12px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #e0e0e0;
            text-decoration: none;
            transition: 0.3s;
            font-size: 14px;
        }
        
        .dropdown-item-custom:hover {
            background: rgba(255,107,107,0.1);
            color: #ff8e53;
        }
        
        .dropdown-item-custom i {
            width: 20px;
            color: #ff8e53;
        }
        
        .dropdown-divider {
            height: 1px;
            background: rgba(255,107,107,0.2);
            margin: 5px 0;
        }

        .content-wrapper {
            padding: 25px 30px 30px 30px;
        }

        /* PAGE HEADER */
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

        .header-title h2 {
            font-size: 20px;
            font-weight: 700;
            color: white;
            margin: 0;
        }

        .header-title p {
            font-size: 12px;
            color: rgba(255,255,255,0.8);
            margin: 5px 0 0;
        }

        .btn-back {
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

        .btn-back:hover {
            background: rgba(255,255,255,0.3);
            color: white;
        }

        /* CHECKOUT CARD */
        .checkout-card {
            background: #1a1a1a;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,107,107,0.1);
        }

        .section {
            padding: 20px 25px;
            border-bottom: 1px solid rgba(255,107,107,0.1);
        }

        .section:last-child {
            border-bottom: none;
        }

        .section-title {
            font-size: 16px;
            font-weight: 600;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
            border-left: 4px solid #ff6b6b;
            padding-left: 12px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 500;
            color: #a0aec0;
            margin-bottom: 5px;
            display: block;
        }

        .form-group input, 
        .form-group select, 
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #2a2a2a;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s;
            background: #0f0f0f;
            color: #e0e0e0;
        }

        .form-group input:focus, 
        .form-group select:focus, 
        .form-group textarea:focus {
            outline: none;
            border-color: #ff6b6b;
            box-shadow: 0 0 0 2px rgba(255,107,107,0.1);
            background: #1a1a1a;
        }

        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: #666;
        }

        .btn-hitung-ongkir {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            border: none;
            padding: 10px 20px;
            border-radius: 30px;
            font-weight: 600;
            font-size: 14px;
            color: white;
            cursor: pointer;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 15px;
            box-shadow: 0 4px 15px rgba(255,107,107,0.3);
        }

        .btn-hitung-ongkir:hover {
            background: linear-gradient(135deg, #ff8e53, #ff6b6b);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255,107,107,0.4);
        }

        .kurir-option {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 15px;
            border: 1px solid rgba(255,107,107,0.2);
            border-radius: 12px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.2s;
            background: #0f0f0f;
        }

        .kurir-option:hover {
            background: rgba(255,107,107,0.05);
            border-color: #ff6b6b;
        }

        .kurir-option.selected {
            border-color: #ff6b6b;
            background: rgba(255,107,107,0.1);
        }

        .kurir-option.disabled {
            opacity: 0.5;
            pointer-events: none;
            background: #0a0a0a;
        }

        .kurir-radio {
            width: 18px;
            height: 18px;
            accent-color: #ff6b6b;
            margin-right: 12px;
        }

        .kurir-nama {
            font-weight: 600;
            font-size: 14px;
            color: white;
        }

        .kurir-estimasi {
            font-size: 11px;
            color: #a0aec0;
        }

        .kurir-harga {
            font-weight: 700;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Cart Items */
        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255,107,107,0.1);
        }

        .cart-item-info {
            flex: 1;
        }

        .cart-item-title {
            font-weight: 600;
            font-size: 14px;
            color: white;
        }

        .cart-item-price {
            font-size: 12px;
            color: #a0aec0;
        }

        .cart-item-qty {
            font-size: 13px;
            color: #a0aec0;
            margin: 0 15px;
        }

        .cart-item-total {
            font-weight: 700;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .ringkasan-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
            color: #e0e0e0;
        }

        .divider {
            border-top: 1px dashed rgba(255,107,107,0.2);
            margin: 12px 0;
        }

        .grand-total {
            display: flex;
            justify-content: space-between;
            font-size: 18px;
            font-weight: 700;
            color: white;
            margin-top: 10px;
            padding-top: 10px;
        }

        .btn-lanjut {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            border: none;
            font-size: 15px;
            font-weight: 600;
            border-radius: 12px;
            cursor: pointer;
            transition: 0.3s;
            box-shadow: 0 4px 15px rgba(255,107,107,0.3);
        }

        .btn-lanjut:hover {
            background: linear-gradient(135deg, #ff8e53, #ff6b6b);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255,107,107,0.4);
        }

        .btn-lanjut:disabled {
            background: #2a2a2a;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .btn-kembali {
            width: 100%;
            padding: 12px;
            background: #2a2a2a;
            color: #e0e0e0;
            border: none;
            font-size: 14px;
            font-weight: 600;
            border-radius: 12px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            margin-top: 10px;
        }

        .btn-kembali:hover {
            background: #3a3a3a;
            color: white;
        }

        /* PERINGATAN DI ATAS TOMBOL */
        .catatan {
            background: rgba(255,107,107,0.1);
            padding: 12px 15px;
            border-radius: 10px;
            font-size: 12px;
            color: #ff8e53;
            margin-bottom: 15px;
            border-left: 3px solid #ff6b6b;
        }

        .loading-text {
            font-size: 12px;
            color: #ff8e53;
            margin-left: 10px;
            display: inline-block;
        }

        @media (max-width: 992px) {
            .main-content {
                margin-left: 70px;
            }
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
            .content-wrapper {
                padding: 15px;
            }
            .section {
                padding: 15px 20px;
            }
            .kurir-option {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            .kurir-harga {
                align-self: flex-end;
            }
            .cart-item {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>

<?php include 'sidebar_user.php'; ?>

<div class="main-content">
    <div class="top-navbar">
        <div class="nav-greeting">
            <h4>📚 Bookstore, User Panel</h4>
            <p>Lengkapi data untuk melanjutkan checkout</p>
        </div>
        <div class="nav-profile">
            <div class="date-time">
                <div class="time" id="navTime">--:--</div>
                <div class="date" id="navDate">--</div>
            </div>
            <div class="profile-dropdown" id="profileDropdown">
                <div class="avatar">
                    <?= strtoupper(substr($nama_user, 0, 1)) ?>
                </div>
                <div class="dropdown-menu-profile">
                    <div class="dropdown-header">
                        <div class="user-name"><?= htmlspecialchars($nama_user) ?></div>
                        <div class="user-email"><?= htmlspecialchars($email) ?></div>
                    </div>
                    <div class="dropdown-divider"></div>
                    <a href="profile_user.php" class="dropdown-item-custom">
                        <i class="bi bi-person-circle"></i> Profil Saya
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="content-wrapper">
        
        <!-- PAGE HEADER -->
        <div class="page-header">
            <div class="header-title">
                <h2><i class="bi bi-cart-check-fill me-2"></i> Checkout Pesanan</h2>
                <p>Lengkapi data pengiriman untuk melanjutkan pembayaran</p>
            </div>
            <a href="keranjang_check_out.php" class="btn-back">
                <i class="bi bi-arrow-left"></i> Kembali ke Keranjang
            </a>
        </div>

        <div class="checkout-card">
            <form method="POST" action="" id="checkoutForm">
                <div class="section">
                    <div class="section-title">📍 Alamat Pengiriman</div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nama Penerima</label>
                                <input type="text" name="nama_penerima" id="nama_penerima" required placeholder="Nama lengkap penerima" value="<?= htmlspecialchars($nama_user) ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>No. HP (Aktif)</label>
                                <input type="tel" name="no_hp" id="no_hp" required placeholder="081234567890">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Alamat Lengkap</label>
                        <textarea name="alamat_lengkap" id="alamat_lengkap" rows="3" required placeholder="Jalan, gang, RT/RW, kelurahan, kecamatan"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label>🏙️ Provinsi / Kota</label>
                                <select name="kota" id="kotaSelect" required>
                                    <option value="">-- Pilih Provinsi/Kota --</option>
                                    <optgroup label="🌏 SUMATERA">
                                        <option value="Sabang">🏝️ Sabang, Aceh</option>
                                        <option value="Banda Aceh">Banda Aceh, Aceh</option>
                                        <option value="Medan">Medan, Sumut</option>
                                        <option value="Padang">Padang, Sumbar</option>
                                        <option value="Pekanbaru">Pekanbaru, Riau</option>
                                        <option value="Batam">Batam, Kepri</option>
                                        <option value="Palembang">Palembang, Sumsel</option>
                                        <option value="Lampung">Bandar Lampung</option>
                                    </optgroup>
                                    <optgroup label="🏙️ JAWA">
                                        <option value="Jakarta" selected>🏙️ DKI Jakarta</option>
                                        <option value="Bandung">Bandung, Jabar</option>
                                        <option value="Bogor">Bogor, Jabar</option>
                                        <option value="Bekasi">Bekasi, Jabar</option>
                                        <option value="Depok">Depok, Jabar</option>
                                        <option value="Semarang">Semarang, Jateng</option>
                                        <option value="Yogyakarta">Yogyakarta, DIY</option>
                                        <option value="Surabaya">Surabaya, Jatim</option>
                                        <option value="Malang">Malang, Jatim</option>
                                    </optgroup>
                                    <optgroup label="🌴 BALI & NUSA">
                                        <option value="Denpasar">Denpasar, Bali</option>
                                        <option value="Mataram">Mataram, NTB</option>
                                        <option value="Kupang">Kupang, NTT</option>
                                    </optgroup>
                                    <optgroup label="🌲 KALIMANTAN">
                                        <option value="Pontianak">Pontianak, Kalbar</option>
                                        <option value="Banjarmasin">Banjarmasin, Kalsel</option>
                                        <option value="Samarinda">Samarinda, Kaltim</option>
                                    </optgroup>
                                    <optgroup label="⛰️ SULAWESI">
                                        <option value="Makassar">Makassar, Sulsel</option>
                                        <option value="Manado">Manado, Sulut</option>
                                        <option value="Palu">Palu, Sulteng</option>
                                    </optgroup>
                                    <optgroup label="🏝️ PAPUA">
                                        <option value="Jayapura">Jayapura, Papua</option>
                                        <option value="Merauke">Merauke, Papua Selatan</option>
                                        <option value="Sorong">Sorong, Papua Barat</option>
                                    </optgroup>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>📮 Kode Pos</label>
                                <input type="text" name="kode_pos" id="kode_pos" required placeholder="contoh: 12190" maxlength="6">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="section">
                    <div class="section-title">🚚 Pilih Kurir & Ongkir</div>
                    <button type="button" id="hitungOngkirBtn" class="btn-hitung-ongkir">
                        <i class="bi bi-calculator-fill"></i> HITUNG ONGKIR
                    </button>
                    <div id="loadingOngkir" style="display: none;" class="loading-text">
                        <i class="bi bi-hourglass-split"></i> Menghitung ongkir...
                    </div>
                    <div id="kurirList">
                        <div class="kurir-option disabled" data-kurir="JNE">
                            <div style="display: flex; align-items: center; flex: 1;">
                                <input type="radio" name="kurir" value="JNE Reguler" class="kurir-radio" disabled>
                                <div>
                                    <div class="kurir-nama">JNE Reguler</div>
                                    <div class="kurir-estimasi">⭐ Premium • 2-3 hari</div>
                                </div>
                            </div>
                            <div class="kurir-harga">-</div>
                        </div>
                        <div class="kurir-option disabled" data-kurir="JNT">
                            <div style="display: flex; align-items: center; flex: 1;">
                                <input type="radio" name="kurir" value="J&T Ekonomi" class="kurir-radio" disabled>
                                <div>
                                    <div class="kurir-nama">J&T Ekonomi</div>
                                    <div class="kurir-estimasi">⚡ Hemat • 3-4 hari</div>
                                </div>
                            </div>
                            <div class="kurir-harga">-</div>
                        </div>
                        <div class="kurir-option disabled" data-kurir="SiCepat">
                            <div style="display: flex; align-items: center; flex: 1;">
                                <input type="radio" name="kurir" value="SiCepat Hemat" class="kurir-radio" disabled>
                                <div>
                                    <div class="kurir-nama">SiCepat Hemat</div>
                                    <div class="kurir-estimasi">🚀 Super Cepat • 2-3 hari</div>
                                </div>
                            </div>
                            <div class="kurir-harga">-</div>
                        </div>
                        <div class="kurir-option disabled" data-kurir="POS">
                            <div style="display: flex; align-items: center; flex: 1;">
                                <input type="radio" name="kurir" value="POS Kilat" class="kurir-radio" disabled>
                                <div>
                                    <div class="kurir-nama">POS Kilat Khusus</div>
                                    <div class="kurir-estimasi">🏆 Same Day • 1-2 hari</div>
                                </div>
                            </div>
                            <div class="kurir-harga">-</div>
                        </div>
                    </div>
                    <input type="hidden" name="ongkir" id="ongkirHidden" value="0">
                    <input type="hidden" name="subtotal" id="subtotalHidden" value="<?= $subtotal ?>">
                    <input type="hidden" name="grand_total" id="grandTotalHidden" value="<?= $subtotal ?>">
                </div>

                <div class="section">
                    <div class="section-title">📚 Ringkasan Pesanan</div>
                    <div id="cartItems">
                        <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item">
                            <div class="cart-item-info">
                                <div class="cart-item-title"><?= htmlspecialchars($item['judul']) ?></div>
                                <div class="cart-item-price">Rp <?= number_format($item['harga'], 0, ',', '.') ?> / pcs</div>
                            </div>
                            <div class="cart-item-qty">x<?= $item['jumlah'] ?></div>
                            <div class="cart-item-total">Rp <?= number_format($item['harga'] * $item['jumlah'], 0, ',', '.') ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="divider"></div>
                    <div class="ringkasan-item">
                        <span>📚 Subtotal</span>
                        <span id="subtotalDisplay">Rp <?= number_format($subtotal, 0, ',', '.') ?></span>
                    </div>
                    <div class="ringkasan-item">
                        <span>🚚 Ongkir (<span id="kurirNamaDisplay">-</span>)</span>
                        <span id="ongkirDisplay">Rp 0</span>
                    </div>
                    <div class="divider"></div>
                    <div class="grand-total">
                        <span>💰 GRAND TOTAL</span>
                        <span id="grandTotalDisplay">Rp <?= number_format($subtotal, 0, ',', '.') ?></span>
                    </div>
                </div>

                <div class="section">
                    <div class="catatan">
                        <i class="bi bi-info-circle-fill"></i>
                        <strong>⚠️ Perhatian!</strong><br>
                        • Pilih kota terlebih dahulu, lalu klik "HITUNG ONGKIR" untuk melihat ongkos kirim<br>
                        • Pilih salah satu kurir yang tersedia<br>
                        • Data akan digunakan untuk pengiriman pesanan Anda
                    </div>
                    <button type="submit" name="lanjut_pembayaran" class="btn-lanjut" id="lanjutBtn" disabled>
                        <i class="bi bi-arrow-right-circle-fill"></i> LANJUT KE PEMBAYARAN
                    </button>
                </div>
            </form>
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

// Ongkir Database
const tariffDB = {
    JNE: { Jakarta: 18000, Bandung: 22000, Surabaya: 32000, Medan: 45000, Denpasar: 55000, Makassar: 62000, Yogyakarta: 25000, Semarang: 25000, Palembang: 42000, Pontianak: 75000, Banjarmasin: 70000, Samarinda: 78000, Manado: 70000, Palu: 68000, Jayapura: 125000, Merauke: 130000, Sorong: 110000, Sabang: 85000, BandaAceh: 80000, Padang: 55000, Pekanbaru: 50000, Batam: 48000, Lampung: 35000, Bogor: 20000, Bekasi: 19000, Depok: 19500, Malang: 35000, Mataram: 65000, Kupang: 85000, default: 50000 },
    JNT: { Jakarta: 10000, Bandung: 13000, Surabaya: 18000, Medan: 35000, Denpasar: 38000, Makassar: 45000, Yogyakarta: 15000, Semarang: 15000, Palembang: 32000, Pontianak: 58000, Banjarmasin: 52000, Samarinda: 60000, Manado: 52000, Palu: 50000, Jayapura: 100000, Merauke: 105000, Sorong: 88000, Sabang: 70000, BandaAceh: 65000, Padang: 42000, Pekanbaru: 38000, Batam: 35000, Lampung: 28000, Bogor: 12000, Bekasi: 11000, Depok: 11500, Malang: 20000, Mataram: 48000, Kupang: 65000, default: 38000 },
    SiCepat: { Jakarta: 13000, Bandung: 16000, Surabaya: 23000, Medan: 40000, Denpasar: 42000, Makassar: 50000, Yogyakarta: 19000, Semarang: 19000, Palembang: 38000, Pontianak: 65000, Banjarmasin: 58000, Samarinda: 65000, Manado: 58000, Palu: 56000, Jayapura: 108000, Merauke: 112000, Sorong: 95000, Sabang: 75000, BandaAceh: 70000, Padang: 48000, Pekanbaru: 45000, Batam: 42000, Lampung: 32000, Bogor: 15000, Bekasi: 14000, Depok: 14500, Malang: 25000, Mataram: 52000, Kupang: 70000, default: 43000 },
    POS: { Jakarta: 20000, Bandung: 25000, Surabaya: 35000, Medan: 50000, Denpasar: 60000, Makassar: 68000, Yogyakarta: 28000, Semarang: 28000, Palembang: 47000, Pontianak: 80000, Banjarmasin: 75000, Samarinda: 83000, Manado: 75000, Palu: 73000, Jayapura: 130000, Merauke: 135000, Sorong: 115000, Sabang: 90000, BandaAceh: 85000, Padang: 60000, Pekanbaru: 55000, Batam: 53000, Lampung: 40000, Bogor: 23000, Bekasi: 22000, Depok: 22500, Malang: 38000, Mataram: 70000, Kupang: 90000, default: 55000 }
};

const subtotal = <?= $subtotal ?>;
const kotaSelect = document.getElementById('kotaSelect');
const hitungBtn = document.getElementById('hitungOngkirBtn');
const loadingDiv = document.getElementById('loadingOngkir');
const kurirOptions = document.querySelectorAll('.kurir-option');
const radioButtons = document.querySelectorAll('input[name="kurir"]');
const ongkirHidden = document.getElementById('ongkirHidden');
const grandTotalHidden = document.getElementById('grandTotalHidden');
const ongkirDisplay = document.getElementById('ongkirDisplay');
const grandTotalDisplay = document.getElementById('grandTotalDisplay');
const kurirNamaDisplay = document.getElementById('kurirNamaDisplay');
const lanjutBtn = document.getElementById('lanjutBtn');

function getOngkir(kurirKey, kota) {
    if (!kota || kota === "") return 0;
    let kotaClean = kota.split(',')[0].trim();
    const dataKurir = tariffDB[kurirKey];
    if (dataKurir && dataKurir[kotaClean]) return dataKurir[kotaClean];
    return dataKurir ? dataKurir.default : 0;
}

function hitungSemuaOngkir() {
    const selectedKota = kotaSelect.value;
    if (!selectedKota) {
        Swal.fire('Peringatan', 'Pilih kota terlebih dahulu!', 'warning');
        return false;
    }
    const ongkirValues = {
        JNE: getOngkir('JNE', selectedKota),
        JNT: getOngkir('JNT', selectedKota),
        SiCepat: getOngkir('SiCepat', selectedKota),
        POS: getOngkir('POS', selectedKota)
    };
    kurirOptions.forEach(opt => {
        const kurirKey = opt.getAttribute('data-kurir');
        const ongkir = ongkirValues[kurirKey];
        const hargaSpan = opt.querySelector('.kurir-harga');
        const radio = opt.querySelector('input[type="radio"]');
        if (ongkir > 0) {
            opt.classList.remove('disabled');
            radio.disabled = false;
            radio.setAttribute('data-ongkir', ongkir);
            hargaSpan.innerText = 'Rp ' + ongkir.toLocaleString('id-ID');
        } else {
            opt.classList.add('disabled');
            radio.disabled = true;
            hargaSpan.innerText = '-';
        }
    });
    return true;
}

function updateTotal() {
    const selectedRadio = document.querySelector('input[name="kurir"]:checked');
    if (!selectedRadio) return;
    const ongkir = parseInt(selectedRadio.getAttribute('data-ongkir'));
    const kurirNama = selectedRadio.value;
    const grandTotal = subtotal + ongkir;
    ongkirHidden.value = ongkir;
    grandTotalHidden.value = grandTotal;
    ongkirDisplay.innerText = 'Rp ' + ongkir.toLocaleString('id-ID');
    kurirNamaDisplay.innerText = kurirNama;
    grandTotalDisplay.innerText = 'Rp ' + grandTotal.toLocaleString('id-ID');
    lanjutBtn.disabled = false;
}

hitungBtn.addEventListener('click', function() {
    if (!kotaSelect.value) {
        Swal.fire('Peringatan', 'Pilih kota terlebih dahulu!', 'warning');
        kotaSelect.focus();
        return;
    }
    loadingDiv.style.display = 'inline-block';
    hitungBtn.disabled = true;
    setTimeout(() => {
        hitungSemuaOngkir();
        loadingDiv.style.display = 'none';
        hitungBtn.disabled = false;
        const firstEnabledRadio = document.querySelector('.kurir-option:not(.disabled) input[type="radio"]');
        if (firstEnabledRadio) {
            firstEnabledRadio.checked = true;
            document.querySelectorAll('.kurir-option').forEach(opt => opt.classList.remove('selected'));
            firstEnabledRadio.closest('.kurir-option').classList.add('selected');
            updateTotal();
        }
    }, 500);
});

radioButtons.forEach(radio => {
    radio.addEventListener('change', function() {
        if (!this.disabled) {
            document.querySelectorAll('.kurir-option').forEach(opt => opt.classList.remove('selected'));
            this.closest('.kurir-option').classList.add('selected');
            updateTotal();
        }
    });
});

const kodePosInput = document.getElementById('kode_pos');
if (kodePosInput) {
    kodePosInput.addEventListener('input', function(e) {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
    });
}

document.getElementById('checkoutForm').addEventListener('submit', function(e) {
    const selectedRadio = document.querySelector('input[name="kurir"]:checked');
    if (!selectedRadio || selectedRadio.disabled) {
        e.preventDefault();
        Swal.fire('Peringatan', 'Silakan pilih kota dan hitung ongkir terlebih dahulu, lalu pilih kurir!', 'warning');
        return false;
    }
    const ongkirVal = parseInt(ongkirHidden.value);
    if (ongkirVal === 0) {
        e.preventDefault();
        Swal.fire('Peringatan', 'Ongkir belum dihitung. Klik "HITUNG ONGKIR" dulu!', 'warning');
        return false;
    }
    return true;
});
</script>
</body>
</html>