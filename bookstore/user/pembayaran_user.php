<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['user_login'])) {
    header("Location: ../auth/login_user.php");
    exit();
}

if (!isset($_SESSION['checkout_data'])) {
    header("Location: checkout_user.php");
    exit();
}

$id_user = $_SESSION['id_user'];
$nama_user = $_SESSION['nama'];
$email = $_SESSION['email'];
$checkout = $_SESSION['checkout_data'];
$cart_items = $checkout['cart_items'];

// Ambil tanggal checkout dari session
$tanggal_checkout = isset($_SESSION['tanggal_checkout']) ? $_SESSION['tanggal_checkout'] : date('Y-m-d');

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['konfirmasi_pembayaran'])) {
    $nama_pengirim = mysqli_real_escape_string($koneksi, $_POST['nama_pengirim']);
    $metode_pembayaran = mysqli_real_escape_string($koneksi, $_POST['metode_pembayaran']);
    $tanggal_transfer = mysqli_real_escape_string($koneksi, $_POST['tanggal_transfer']);
    $jumlah_transfer = (int)str_replace('.', '', $_POST['jumlah_transfer']);
    
    if ($tanggal_transfer != $tanggal_checkout) {
        $error_message = "❌ Tanggal transfer harus sesuai dengan tanggal checkout, yaitu " . date('d/m/Y', strtotime($tanggal_checkout));
    } else {
        $target_dir = "../uploads/bukti_pembayaran/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        
        $file_name = time() . '_' . basename($_FILES["bukti_pembayaran"]["name"]);
        $target_file = $target_dir . $file_name;
        $uploadOk = 1;
        $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        
        if ($_FILES["bukti_pembayaran"]["size"] > 2 * 1024 * 1024) { $error_message = "❌ Ukuran file maksimal 2MB!"; $uploadOk = 0; }
        if ($file_type != "jpg" && $file_type != "jpeg" && $file_type != "png" && $file_type != "pdf") { $error_message = "❌ Hanya file JPG, JPEG, PNG, atau PDF!"; $uploadOk = 0; }
        
        if ($uploadOk && move_uploaded_file($_FILES["bukti_pembayaran"]["tmp_name"], $target_file)) {
            
            // ========== 1. SIMPAN KE TABEL orders ==========
            $tanggal_order = date('Y-m-d H:i:s');
            $total_harga = $checkout['grand_total'];
            $status_order = 'pending';
            $status_pembayaran = 'sudah_bayar';
            $alamat_pengiriman = $checkout['alamat_lengkap'] . ", " . $checkout['kota'] . ", " . $checkout['kode_pos'];
            $ongkir = $checkout['ongkir'];
            
            $query_order = "INSERT INTO orders (id_user, tanggal_order, total_harga, status_order, status_pembayaran, alamat_pengiriman, metode_pembayaran, ongkir) 
                            VALUES ('$id_user', '$tanggal_order', '$total_harga', '$status_order', '$status_pembayaran', '$alamat_pengiriman', '$metode_pembayaran', '$ongkir')";
            
            if (mysqli_query($koneksi, $query_order)) {
                $id_order = mysqli_insert_id($koneksi);
                
                // ========== 2. SIMPAN DETAIL ORDER ==========
                foreach($cart_items as $item) {
                    $id_buku = $item['id_buku'];
                    $jumlah = $item['jumlah'];
                    $harga = $item['harga'];
                    
                    $query_detail = "INSERT INTO detail_order (id_order, id_buku, jumlah, harga) 
                                     VALUES ('$id_order', '$id_buku', '$jumlah', '$harga')";
                    mysqli_query($koneksi, $query_detail);
                    
                    // Kurangi stok
                    mysqli_query($koneksi, "UPDATE buku SET stok = stok - $jumlah WHERE id_buku = $id_buku");
                }
                
                // ========== 3. SIMPAN KE TABEL payment ==========
                $stmt = mysqli_prepare($koneksi, "INSERT INTO payment (id_user, id_order, nama_pengirim, metode, jumlah, bukti, tanggal_bayar, status) 
                                                  VALUES (?, ?, ?, ?, ?, ?, NOW(), 'pending')");
                mysqli_stmt_bind_param($stmt, "iissss", $id_user, $id_order, $nama_pengirim, $metode_pembayaran, $jumlah_transfer, $file_name);
                
                if (mysqli_stmt_execute($stmt)) {
                    $id_payment = mysqli_insert_id($koneksi);
                    
                    // Hapus cart
                    mysqli_query($koneksi, "DELETE FROM cart WHERE id_user = $id_user AND status = 'aktif'");
                    
                    // Simpan session
                    $unique_code = rand(100, 999);
                    $total_bayar = $checkout['grand_total'] + $unique_code;
                    
                    $_SESSION['pembayaran_sukses'] = [
                        'id_payment' => $id_payment,
                        'id_order' => $id_order,
                        'nama_pengirim' => $nama_pengirim,
                        'metode_pembayaran' => $metode_pembayaran,
                        'tanggal_transfer' => $tanggal_transfer,
                        'jumlah_transfer' => $jumlah_transfer,
                        'bukti_pembayaran' => $file_name,
                        'checkout_data' => $checkout,
                        'unique_code' => $unique_code,
                        'total_bayar' => $total_bayar,
                        'waktu' => date('Y-m-d H:i:s')
                    ];
                    unset($_SESSION['checkout_data']);
                    unset($_SESSION['tanggal_checkout']);
                    header("Location: rekapan_pembayaran.php");
                    exit();
                } else {
                    $error_message = "❌ Gagal menyimpan payment: " . mysqli_error($koneksi);
                }
                mysqli_stmt_close($stmt);
            } else {
                $error_message = "❌ Gagal menyimpan order: " . mysqli_error($koneksi);
            }
        } else {
            $error_message = "❌ Gagal mengupload bukti pembayaran!";
        }
    }
}

$unique_code = rand(100, 999);
$total_bayar = $checkout['grand_total'] + $unique_code;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pembayaran - BookStore Empire</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        
        body { 
            font-family: 'Poppins', sans-serif; 
            background: #0f0f0f; 
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        .container-fluid {
            padding: 0 !important;
            margin: 0 !important;
        }
        
        .row {
            margin: 0 !important;
            display: flex;
            flex-wrap: wrap;
        }
        
        /* SIDEBAR */
        .sidebar-wrapper {
            flex: 0 0 auto;
            width: 260px;
        }
        
        .sidebar {
            background: linear-gradient(180deg, #1a1a1a 0%, #0f0f0f 100%);
            height: 100%;
            box-shadow: 2px 0 10px rgba(0,0,0,0.3);
            position: sticky;
            top: 0;
        }
        
        .sidebar .nav-link {
            color: #a0aec0;
            padding: 10px 20px;
            margin-bottom: 3px;
            border-radius: 10px;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover {
            background: rgba(255,107,107,0.1);
            color: #ff8e53;
        }
        
        .sidebar .nav-link.active {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
        }
        
        .sidebar .nav-link i {
            width: 24px;
            margin-right: 10px;
        }
        
        /* MAIN CONTENT */
        .main-content-wrapper {
            flex: 1;
            width: calc(100% - 260px);
        }
        
        .main-content { 
            padding: 15px !important; 
            overflow-x: auto !important;
        }
        
        .payment-card {
            background: #1a1a1a;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.3);
            overflow: hidden;
            border: 1px solid rgba(255,107,107,0.1);
        }
        
        .header {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            padding: 15px 20px;
        }
        
        .header h1 { 
            font-size: 20px; 
            font-weight: 700; 
            margin-bottom: 3px; 
        }
        
        .header p { 
            font-size: 12px; 
            opacity: 0.85; 
            margin: 0;
        }
        
        .section { 
            padding: 15px 20px; 
        }
        
        .section-title { 
            font-size: 16px; 
            font-weight: 600; 
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 12px; 
            display: flex; 
            align-items: center; 
            gap: 8px; 
            border-left: 4px solid #ff6b6b; 
            padding-left: 12px; 
        }
        
        .form-group { 
            margin-bottom: 12px; 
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
            background: #0f0f0f;
            color: #e0e0e0;
        }
        
        .form-group input:focus, 
        .form-group select:focus, 
        .form-group textarea:focus { 
            outline: none; 
            border-color: #ff6b6b; 
            box-shadow: 0 0 0 2px rgba(255,107,107,0.1);
        }
        
        .form-group input[readonly] { 
            background: #0a0a0a; 
            cursor: not-allowed;
            font-weight: 600;
            color: #ff8e53;
        }
        
        .info-box {
            background: #0f0f0f;
            border-radius: 12px;
            padding: 12px 15px;
            margin-bottom: 15px;
            border: 1px solid rgba(255,107,107,0.1);
        }
        
        .info-box h6 {
            font-weight: 700;
            color: #ff8e53;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .info-box hr { 
            margin: 8px 0; 
            border-color: rgba(255,107,107,0.1); 
        }
        
        .total-box {
            background: linear-gradient(135deg, rgba(34,197,94,0.1), rgba(34,197,94,0.05));
            border-radius: 12px;
            padding: 12px 15px;
            text-align: center;
            margin: 15px 0;
            border: 1px solid #22c55e;
        }
        
        .total-box h5 {
            color: #e0e0e0;
        }
        
        .total-amount {
            font-size: 26px;
            font-weight: 800;
            color: #22c55e;
        }
        
        /* PAYMENT METHODS */
        .payment-methods {
            margin-bottom: 15px;
        }
        
        .method-tab {
            display: flex;
            gap: 10px;
            margin-bottom: 12px;
            border-bottom: 1px solid rgba(255,107,107,0.1);
            padding-bottom: 8px;
        }
        
        .method-btn {
            padding: 8px 16px;
            background: none;
            border: none;
            font-weight: 600;
            font-size: 13px;
            color: #a0aec0;
            cursor: pointer;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .method-btn.active {
            color: #ff8e53;
            background: rgba(255,107,107,0.1);
        }
        
        .method-content {
            display: none;
        }
        
        .method-content.active {
            display: block;
        }
        
        .bank-list, .ewallet-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 10px;
        }
        
        .bank-card, .ewallet-card {
            background: #0f0f0f;
            border-radius: 12px;
            padding: 10px 12px;
            border: 1px solid rgba(255,107,107,0.1);
            transition: all 0.2s;
            cursor: pointer;
        }
        
        .bank-card:hover, .ewallet-card:hover {
            border-color: #ff6b6b;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
            transform: translateY(-2px);
        }
        
        .bank-card.selected, .ewallet-card.selected {
            border-color: #22c55e;
            background: rgba(34,197,94,0.1);
        }
        
        .bank-logo, .ewallet-logo {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .bank-name, .ewallet-name {
            font-weight: 700;
            color: white;
            font-size: 13px;
            margin-bottom: 5px;
        }
        
        .account-number {
            font-size: 12px;
            font-weight: 700;
            color: #22c55e;
            font-family: monospace;
            letter-spacing: 1px;
        }
        
        .account-holder {
            font-size: 10px;
            color: #a0aec0;
            margin-top: 3px;
        }
        
        /* UPLOAD CARD */
        .upload-card {
            background: #0f0f0f;
            border-radius: 16px;
            padding: 15px;
            margin-bottom: 15px;
            border: 1px solid rgba(255,107,107,0.1);
        }
        
        .upload-area {
            border: 2px dashed rgba(255,107,107,0.3);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #0a0a0a;
            margin-bottom: 15px;
        }
        
        .upload-area:hover {
            border-color: #ff6b6b;
            background: rgba(255,107,107,0.05);
        }
        
        .upload-area.dragover {
            border-color: #22c55e;
            background: rgba(34,197,94,0.05);
        }
        
        .upload-area i {
            font-size: 40px;
            color: #ff8e53;
            margin-bottom: 10px;
            display: block;
        }
        
        .upload-area .upload-title {
            font-size: 14px;
            font-weight: 500;
            color: #e0e0e0;
            margin-bottom: 5px;
        }
        
        .upload-area .upload-format {
            font-size: 11px;
            color: #a0aec0;
        }
        
        .file-name {
            font-size: 12px;
            color: #22c55e;
            font-weight: 500;
            margin-top: 10px;
            padding: 5px 12px;
            background: rgba(34,197,94,0.1);
            border-radius: 20px;
            display: inline-block;
        }
        
        .info-upload {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 12px;
            background: rgba(34,197,94,0.1);
            border-radius: 10px;
            margin-bottom: 15px;
        }
        
        .file-info-text {
            font-size: 12px;
            color: #22c55e;
            font-weight: 500;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            flex: 1;
        }
        
        .btn-eye-small {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 6px 14px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-eye-small:hover {
            background: linear-gradient(135deg, #ff8e53, #ff6b6b);
            transform: scale(1.02);
        }
        
        .btn-remove-small {
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 6px 14px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            margin-left: 8px;
            transition: all 0.3s;
        }
        
        .btn-remove-small:hover {
            background: #c82333;
            transform: scale(1.02);
        }
        
        .checklist-wrapper {
            margin-top: 5px;
            padding: 10px 0 0 0;
            border-top: 1px solid rgba(255,107,107,0.1);
        }
        
        .checklist-wrapper .form-check {
            margin-bottom: 0;
            padding-left: 2rem;
        }
        
        .checklist-wrapper .form-check-input {
            width: 1.2rem;
            height: 1.2rem;
            margin-top: 0;
            cursor: pointer;
            accent-color: #22c55e;
        }
        
        .checklist-wrapper .form-check-label {
            font-size: 13px;
            font-weight: 500;
            color: #e0e0e0;
            cursor: pointer;
            margin-left: 5px;
        }
        
        /* FLOATING PREVIEW MODAL */
        .floating-preview {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 85%;
            max-width: 500px;
            background: #1a1a1a;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.5);
            z-index: 1000;
            display: none;
            animation: zoomIn 0.3s ease-out;
            overflow: hidden;
            border: 1px solid rgba(255,107,107,0.2);
        }
        
        @keyframes zoomIn {
            from { opacity: 0; transform: translate(-50%, -50%) scale(0.8); }
            to { opacity: 1; transform: translate(-50%, -50%) scale(1); }
        }
        
        @keyframes zoomOut {
            from { opacity: 1; transform: translate(-50%, -50%) scale(1); }
            to { opacity: 0; transform: translate(-50%, -50%) scale(0.8); }
        }
        
        .floating-preview.hide {
            animation: zoomOut 0.3s ease-out forwards;
        }
        
        .floating-header {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .floating-header h5 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
        }
        
        .floating-header .close-preview {
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
            padding: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: background 0.3s;
        }
        
        .floating-header .close-preview:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .floating-body {
            padding: 20px;
            text-align: center;
            max-height: 60vh;
            overflow-y: auto;
            background: #0f0f0f;
        }
        
        .floating-image {
            max-width: 100%;
            max-height: 50vh;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }
        
        .floating-pdf {
            text-align: center;
        }
        
        .floating-pdf i {
            font-size: 80px;
            color: #dc3545;
            margin-bottom: 15px;
        }
        
        .floating-pdf p {
            margin: 10px 0;
            font-size: 14px;
            color: #e0e0e0;
            word-break: break-all;
        }
        
        .btn-view-pdf-floating {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 30px;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-top: 10px;
        }
        
        .btn-view-pdf-floating:hover {
            background: linear-gradient(135deg, #ff8e53, #ff6b6b);
            color: white;
        }
        
        .floating-footer {
            padding: 12px 20px;
            background: #0f0f0f;
            border-top: 1px solid rgba(255,107,107,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .file-info {
            font-size: 12px;
            color: #a0aec0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            flex: 1;
        }
        
        .btn-remove-floating {
            background: #dc3545;
            color: white;
            border: none;
            padding: 6px 15px;
            border-radius: 25px;
            font-size: 12px;
            cursor: pointer;
            margin-left: 15px;
        }
        
        .btn-remove-floating:hover {
            background: #c82333;
        }
        
        .floating-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 999;
            display: none;
        }
        
        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255,107,107,0.1);
        }
        
        .cart-item-info { 
            flex: 1; 
        }
        
        .cart-item-title { 
            font-weight: 600; 
            font-size: 13px; 
            color: white;
        }
        
        .cart-item-price { 
            font-size: 11px; 
            color: #a0aec0; 
        }
        
        .cart-item-qty { 
            font-size: 12px; 
            color: #a0aec0; 
            margin: 0 10px; 
        }
        
        .cart-item-total { 
            font-weight: 700; 
            font-size: 13px;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .ringkasan-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 6px;
            font-size: 13px;
            color: #e0e0e0;
        }
        
        .divider { 
            border-top: 1px dashed rgba(255,107,107,0.2); 
            margin: 8px 0; 
        }
        
        .btn-kirim {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
            border: none;
            font-size: 14px;
            font-weight: 600;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.3s;
            margin-bottom: 10px;
        }
        
        .btn-kirim:hover { 
            background: linear-gradient(135deg, #16a34a, #15803d); 
            transform: translateY(-2px); 
        }
        
        .btn-kirim:disabled { 
            background: #2a2a2a; 
            cursor: not-allowed; 
            transform: none; 
        }
        
        .btn-kembali {
            width: 100%;
            padding: 10px;
            background: #2a2a2a;
            color: #e0e0e0;
            border: none;
            font-size: 13px;
            font-weight: 600;
            border-radius: 10px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-kembali:hover { 
            background: #3a3a3a;
            color: white;
        }
        
        .alert-custom {
            padding: 10px 15px;
            border-radius: 10px;
            margin-bottom: 15px;
        }
        
        .alert-error {
            background: rgba(220,53,69,0.1);
            color: #ff6b6b;
            border-left: 4px solid #ff6b6b;
        }
        
        .catatan {
            background: rgba(255,107,107,0.1);
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 11px;
            color: #ff8e53;
            margin-top: 12px;
            border-left: 3px solid #ff6b6b;
        }
        
        .data-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }
        
        .data-item {
            background: #0a0a0a;
            padding: 8px 10px;
            border-radius: 8px;
            border: 1px solid rgba(255,107,107,0.1);
        }
        
        .data-item .label {
            font-size: 10px;
            color: #a0aec0;
            margin-bottom: 3px;
        }
        
        .data-item .value {
            font-size: 13px;
            font-weight: 600;
            color: white;
        }
        
        .info-tanggal {
            background: rgba(33,150,243,0.1);
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 15px;
            border-left: 4px solid #2196f3;
            font-size: 13px;
            color: #e0e0e0;
        }
        
        .info-tanggal i {
            color: #2196f3;
            margin-right: 8px;
        }
        
        .text-muted {
            color: #a0aec0 !important;
        }
        
        @media (max-width: 992px) {
            .sidebar-wrapper {
                width: 100%;
            }
            .main-content-wrapper {
                width: 100%;
            }
            .main-content { 
                padding: 10px !important; 
            }
            .sidebar {
                position: relative;
                min-height: auto;
            }
        }
        
        @media (max-width: 768px) {
            .main-content { 
                padding: 10px !important; 
            }
            .section { 
                padding: 12px 15px; 
            }
            .total-amount { 
                font-size: 20px; 
            }
            .data-row { 
                grid-template-columns: 1fr; 
                gap: 8px; 
            }
            .bank-list, .ewallet-list {
                grid-template-columns: 1fr;
            }
            .method-btn {
                padding: 6px 12px;
                font-size: 12px;
            }
            .floating-preview {
                width: 95%;
                max-width: 95%;
            }
            .info-upload {
                flex-wrap: wrap;
                gap: 8px;
            }
            .file-info-text {
                width: 100%;
                margin-bottom: 5px;
            }
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <div class="sidebar-wrapper">
            <?php include 'sidebar_user.php'; ?>
        </div>
        
        <div class="main-content-wrapper">
            <div class="main-content">
                <div class="payment-card">
                    <div class="header">
                        <h1>💳 KONFIRMASI PEMBAYARAN</h1>
                        <p>Halo, <?= htmlspecialchars($nama_user) ?>! Silakan transfer dan upload bukti pembayaran</p>
                    </div>
                    <div class="section">
                        <?php if ($error_message): ?>
                            <div class="alert-custom alert-error"><?= $error_message ?></div>
                        <?php endif; ?>
                        
                        <div class="info-tanggal">
                            <i class="bi bi-calendar-check"></i>
                            <strong>Tanggal Checkout:</strong> <?= date('d F Y', strtotime($tanggal_checkout)) ?>
                            <br>
                            <small>⚠️ Tanggal transfer harus sama dengan tanggal checkout di atas!</small>
                        </div>
                        
                        <div class="info-box">
                            <h6><i class="bi bi-person-bounding-box"></i> Data Penerima</h6>
                            <hr>
                            <div class="data-row">
                                <div class="data-item">
                                    <div class="label">📛 Nama Lengkap</div>
                                    <div class="value"><?= htmlspecialchars($checkout['nama_penerima']) ?></div>
                                </div>
                                <div class="data-item">
                                    <div class="label">📱 No. Telepon</div>
                                    <div class="value"><?= htmlspecialchars($checkout['no_hp']) ?></div>
                                </div>
                                <div class="data-item">
                                    <div class="label">📍 Alamat Lengkap</div>
                                    <div class="value"><?= htmlspecialchars($checkout['alamat_lengkap']) ?></div>
                                </div>
                                <div class="data-item">
                                    <div class="label">🏙️ Kota / Provinsi</div>
                                    <div class="value"><?= htmlspecialchars($checkout['kota']) ?></div>
                                </div>
                                <div class="data-item">
                                    <div class="label">📮 Kode Pos</div>
                                    <div class="value"><?= htmlspecialchars($checkout['kode_pos']) ?></div>
                                </div>
                                <div class="data-item">
                                    <div class="label">🚚 Kurir Pengiriman</div>
                                    <div class="value"><?= htmlspecialchars($checkout['kurir']) ?> (Rp <?= number_format($checkout['ongkir'], 0, ',', '.') ?>)</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="info-box">
                            <h6><i class="bi bi-receipt"></i> Ringkasan Pesanan</h6>
                            <hr>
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
                            <div class="divider"></div>
                            <div class="ringkasan-item">
                                <span>📚 Subtotal</span>
                                <span>Rp <?= number_format($checkout['subtotal'], 0, ',', '.') ?></span>
                            </div>
                            <div class="ringkasan-item">
                                <span>🚚 Ongkos Kirim</span>
                                <span>Rp <?= number_format($checkout['ongkir'], 0, ',', '.') ?></span>
                            </div>
                            <div class="ringkasan-item text-muted">
                                <span>🔢 Kode Unik</span>
                                <span>Rp <?= number_format($unique_code, 0, ',', '.') ?></span>
                            </div>
                        </div>
                        
                        <div class="total-box">
                            <h5>💰 TOTAL YANG HARUS DIBAYAR</h5>
                            <div class="total-amount">Rp <?= number_format($total_bayar, 0, ',', '.') ?></div>
                            <small class="text-muted">*Sudah termasuk kode unik Rp <?= number_format($unique_code, 0, ',', '.') ?></small>
                        </div>
                        
                        <div class="payment-methods">
                            <div class="method-tab">
                                <button type="button" class="method-btn active" data-method="bank">
                                    <i class="bi bi-bank2"></i> Transfer Bank
                                </button>
                                <button type="button" class="method-btn" data-method="ewallet">
                                    <i class="bi bi-wallet2"></i> E-Wallet
                                </button>
                            </div>
                            
                            <div id="bank-method" class="method-content active">
                                <div class="bank-list">
                                    <div class="bank-card" data-bank="BCA">
                                        <div class="bank-logo">🏦</div>
                                        <div class="bank-name">BANK CENTRAL ASIA (BCA)</div>
                                        <div class="account-number">123 456 7890</div>
                                        <div class="account-holder">a.n PT BookStore Empire Indonesia</div>
                                    </div>
                                    <div class="bank-card" data-bank="Mandiri">
                                        <div class="bank-logo">🏦</div>
                                        <div class="bank-name">BANK MANDIRI</div>
                                        <div class="account-number">987 654 3210</div>
                                        <div class="account-holder">a.n BookStore Empire</div>
                                    </div>
                                    <div class="bank-card" data-bank="BNI">
                                        <div class="bank-logo">🏦</div>
                                        <div class="bank-name">BANK NEGARA INDONESIA (BNI)</div>
                                        <div class="account-number">555 123 4567</div>
                                        <div class="account-holder">a.n BookStore Empire</div>
                                    </div>
                                    <div class="bank-card" data-bank="BRI">
                                        <div class="bank-logo">🏦</div>
                                        <div class="bank-name">BANK RAKYAT INDONESIA (BRI)</div>
                                        <div class="account-number">888 765 4321</div>
                                        <div class="account-holder">a.n BookStore Empire</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div id="ewallet-method" class="method-content">
                                <div class="ewallet-list">
                                    <div class="ewallet-card" data-ewallet="OVO">
                                        <div class="ewallet-logo">📱</div>
                                        <div class="ewallet-name">OVO</div>
                                        <div class="account-number">0812 3456 7890</div>
                                        <div class="account-holder">a.n BookStore Empire</div>
                                    </div>
                                    <div class="ewallet-card" data-ewallet="GoPay">
                                        <div class="ewallet-logo">📱</div>
                                        <div class="ewallet-name">GoPay</div>
                                        <div class="account-number">0812 3456 7890</div>
                                        <div class="account-holder">a.n BookStore Empire</div>
                                    </div>
                                    <div class="ewallet-card" data-ewallet="Dana">
                                        <div class="ewallet-logo">📱</div>
                                        <div class="ewallet-name">Dana</div>
                                        <div class="account-number">0812 3456 7890</div>
                                        <div class="account-holder">a.n BookStore Empire</div>
                                    </div>
                                    <div class="ewallet-card" data-ewallet="ShopeePay">
                                        <div class="ewallet-logo">📱</div>
                                        <div class="ewallet-name">ShopeePay</div>
                                        <div class="account-number">0812 3456 7890</div>
                                        <div class="account-holder">a.n BookStore Empire</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <form method="POST" action="" enctype="multipart/form-data" id="paymentForm">
                            <div class="section-title" style="margin-top: 0;">📋 Form Konfirmasi Pembayaran</div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="bi bi-person"></i> Nama Pengirim</label>
                                        <input type="text" name="nama_pengirim" id="nama_pengirim" required placeholder="Nama sesuai rekening" value="<?= htmlspecialchars($nama_user) ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="bi bi-credit-card"></i> Metode Pembayaran</label>
                                        <select name="metode_pembayaran" id="metode_pembayaran" required>
                                            <option value="">-- Pilih Metode --</option>
                                            <option value="BCA">BCA Transfer</option>
                                            <option value="Mandiri">Mandiri Transfer</option>
                                            <option value="BNI">BNI Transfer</option>
                                            <option value="BRI">BRI Transfer</option>
                                            <option value="OVO">OVO</option>
                                            <option value="GoPay">GoPay</option>
                                            <option value="Dana">Dana</option>
                                            <option value="ShopeePay">ShopeePay</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="bi bi-calendar"></i> Tanggal Transfer</label>
                                        <input type="date" name="tanggal_transfer" id="tanggal_transfer" required value="<?= $tanggal_checkout ?>" readonly>
                                        <small class="text-muted">*Tanggal transfer sudah ditentukan sesuai tanggal checkout</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="bi bi-cash"></i> Jumlah Transfer</label>
                                        <input type="text" name="jumlah_transfer" id="jumlah_transfer" required placeholder="Masukkan nominal transfer" value="<?= number_format($total_bayar, 0, ',', '.') ?>" readonly>
                                        <small class="text-muted">*Jumlah transfer sudah ditentukan sesuai total pembayaran</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- UPLOAD CARD -->
                            <div class="upload-card">
                                <div class="upload-area" id="uploadArea">
                                    <i class="bi bi-cloud-upload"></i>
                                    <p class="upload-title"><strong>Klik atau drag & drop file</strong></p>
                                    <p class="upload-format">Format: JPG, PNG, PDF (Max 2MB)</p>
                                    <div id="fileName" class="file-name"></div>
                                </div>
                                <input type="file" name="bukti_pembayaran" id="fileInput" accept="image/jpeg,image/png,application/pdf" style="display: none;">
                                
                                <div class="info-upload" id="infoUpload" style="display: none;">
                                    <span class="file-info-text" id="fileInfoText"></span>
                                    <div>
                                        <button type="button" class="btn-eye-small" id="eyeIconBtn">
                                            <i class="bi bi-eye-fill"></i> Preview
                                        </button>
                                        <button type="button" class="btn-remove-small" id="removeFileBtn">
                                            <i class="bi bi-trash-fill"></i> Hapus
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="checklist-wrapper">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="confirmCheck" required>
                                        <label class="form-check-label" for="confirmCheck">
                                            Saya menyatakan bahwa data yang saya masukkan adalah benar dan saya telah melakukan pembayaran sesuai total yang tertera
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" name="konfirmasi_pembayaran" class="btn-kirim" id="kirimBtn" disabled>
                                <i class="bi bi-send-check"></i> KONFIRMASI PEMBAYARAN
                            </button>
                            
                            <a href="checkout_user.php" class="btn-kembali">
                                <i class="bi bi-arrow-left"></i> KEMBALI KE CHECKOUT
                            </a>
                            
                            <div class="catatan">
                                <i class="bi bi-info-circle-fill"></i>
                                <strong>⚠️ Perhatian!</strong><br>
                                • Transfer sesuai dengan total yang harus dibayar: <strong>Rp <?= number_format($total_bayar, 0, ',', '.') ?></strong><br>
                                • Upload bukti transfer yang jelas (foto screenshot atau foto bukti transfer)<br>
                                • Pesanan akan diproses setelah pembayaran diverifikasi admin (1x24 jam)<br>
                                • Kode unik digunakan untuk mempercepat verifikasi pembayaran<br>
                                • <strong>Tanggal transfer dan jumlah transfer sudah otomatis dan tidak dapat diubah!</strong>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="floating-overlay" id="floatingOverlay"></div>

<div id="floatingPreview" class="floating-preview">
    <div class="floating-header">
        <h5><i class="bi bi-eye"></i> Preview Bukti Transfer</h5>
        <button type="button" class="close-preview" id="closeFloatingBtn">&times;</button>
    </div>
    <div class="floating-body" id="floatingBody"></div>
    <div class="floating-footer">
        <div class="file-info" id="floatingFileInfo">-</div>
        <button type="button" class="btn-remove-floating" id="removeFromFloatingBtn">
            <i class="bi bi-trash-fill"></i> Hapus File
        </button>
    </div>
</div>

<script>
const methodBtns = document.querySelectorAll('.method-btn');
const bankMethod = document.getElementById('bank-method');
const ewalletMethod = document.getElementById('ewallet-method');
const metodeSelect = document.getElementById('metode_pembayaran');

methodBtns.forEach(btn => {
    btn.addEventListener('click', () => {
        const method = btn.dataset.method;
        methodBtns.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        if (method === 'bank') {
            bankMethod.classList.add('active');
            ewalletMethod.classList.remove('active');
        } else {
            bankMethod.classList.remove('active');
            ewalletMethod.classList.add('active');
        }
    });
});

const bankCards = document.querySelectorAll('.bank-card');
bankCards.forEach(card => {
    card.addEventListener('click', () => {
        bankCards.forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
        metodeSelect.value = card.dataset.bank;
    });
});

const ewalletCards = document.querySelectorAll('.ewallet-card');
ewalletCards.forEach(card => {
    card.addEventListener('click', () => {
        ewalletCards.forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
        metodeSelect.value = card.dataset.ewallet;
    });
});

const uploadArea = document.getElementById('uploadArea');
const fileInput = document.getElementById('fileInput');
const fileName = document.getElementById('fileName');
const kirimBtn = document.getElementById('kirimBtn');
const confirmCheck = document.getElementById('confirmCheck');
const eyeIconBtn = document.getElementById('eyeIconBtn');
const removeFileBtn = document.getElementById('removeFileBtn');
const infoUpload = document.getElementById('infoUpload');
const fileInfoText = document.getElementById('fileInfoText');
const floatingPreview = document.getElementById('floatingPreview');
const floatingOverlay = document.getElementById('floatingOverlay');
const floatingBody = document.getElementById('floatingBody');
const floatingFileInfo = document.getElementById('floatingFileInfo');
const closeFloatingBtn = document.getElementById('closeFloatingBtn');
const removeFromFloatingBtn = document.getElementById('removeFromFloatingBtn');

let selectedFile = null;
let isFloatingVisible = false;
let currentFileDataUrl = null;

function showFloatingPreview() {
    if (!selectedFile || !currentFileDataUrl) return;
    const file = selectedFile;
    if (file.type.startsWith('image/')) {
        floatingBody.innerHTML = `<img src="${currentFileDataUrl}" class="floating-image" alt="Preview">`;
    } else if (file.type === 'application/pdf') {
        floatingBody.innerHTML = `
            <div class="floating-pdf">
                <i class="bi bi-file-pdf"></i>
                <p><strong>${file.name}</strong></p>
                <p>Ukuran: ${(file.size / 1024).toFixed(1)} KB</p>
                <a href="${currentFileDataUrl}" target="_blank" class="btn-view-pdf-floating">Buka PDF</a>
            </div>
        `;
    }
    floatingFileInfo.innerHTML = `${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
    floatingPreview.style.display = 'block';
    floatingOverlay.style.display = 'block';
    setTimeout(() => floatingPreview.classList.remove('hide'), 10);
    isFloatingVisible = true;
}

function hideFloatingPreview() {
    if (isFloatingVisible) {
        floatingPreview.classList.add('hide');
        floatingOverlay.style.display = 'none';
        setTimeout(() => {
            floatingPreview.style.display = 'none';
            floatingPreview.classList.remove('hide');
            isFloatingVisible = false;
        }, 300);
    }
}

function handleFile(file) {
    const validTypes = ['image/jpeg', 'image/png', 'application/pdf'];
    if (!validTypes.includes(file.type)) { alert('Format harus JPG, PNG, atau PDF!'); fileInput.value = ''; return; }
    if (file.size > 2 * 1024 * 1024) { alert('Ukuran maksimal 2MB!'); fileInput.value = ''; return; }
    
    selectedFile = file;
    fileName.innerHTML = `<i class="bi bi-check-circle-fill"></i> ${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
    uploadArea.style.borderColor = '#22c55e';
    uploadArea.style.background = 'rgba(34,197,94,0.05)';
    fileInfoText.innerHTML = `${file.name}`;
    infoUpload.style.display = 'flex';
    const reader = new FileReader();
    reader.onload = e => currentFileDataUrl = e.target.result;
    reader.readAsDataURL(file);
    checkForm();
}

function removeFile() {
    selectedFile = null;
    currentFileDataUrl = null;
    fileInput.value = '';
    fileName.innerHTML = '';
    uploadArea.style.borderColor = 'rgba(255,107,107,0.3)';
    uploadArea.style.background = '#0a0a0a';
    infoUpload.style.display = 'none';
    hideFloatingPreview();
    checkForm();
}

uploadArea.addEventListener('click', () => fileInput.click());
uploadArea.addEventListener('dragover', e => { e.preventDefault(); uploadArea.classList.add('dragover'); });
uploadArea.addEventListener('dragleave', () => uploadArea.classList.remove('dragover'));
uploadArea.addEventListener('drop', e => { e.preventDefault(); uploadArea.classList.remove('dragover'); if (e.dataTransfer.files.length) handleFile(e.dataTransfer.files[0]); });
fileInput.addEventListener('change', e => { if (e.target.files.length) handleFile(e.target.files[0]); });
eyeIconBtn.addEventListener('click', e => { e.stopPropagation(); if (selectedFile) isFloatingVisible ? hideFloatingPreview() : showFloatingPreview(); });
removeFileBtn.addEventListener('click', () => removeFile());
closeFloatingBtn.addEventListener('click', () => hideFloatingPreview());
floatingOverlay.addEventListener('click', () => hideFloatingPreview());
removeFromFloatingBtn.addEventListener('click', () => removeFile());
confirmCheck.addEventListener('change', () => checkForm());

function checkForm() {
    kirimBtn.disabled = !(confirmCheck.checked && selectedFile);
}

document.addEventListener('keydown', e => { if (e.key === 'Escape' && isFloatingVisible) hideFloatingPreview(); });
</script>
</body>
</html>