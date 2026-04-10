<?php
session_start();
include '../koneksi.php';

// Cek login
if (!isset($_SESSION['admin_login'])) {
    header("Location: login_admin.php");
    exit();
}

$admin_username = $_SESSION['username'];
$query = mysqli_query($koneksi, "SELECT * FROM admin WHERE username='$admin_username'");
$data_admin = mysqli_fetch_assoc($query);

// Ambil ID buku dari URL
$id_buku = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_buku == 0) {
    header("Location: buku.php");
    exit();
}

// Ambil data buku yang akan diedit
$buku_query = mysqli_query($koneksi, "SELECT b.*, k.nama_kategori 
                                       FROM buku b 
                                       LEFT JOIN kategori k ON b.id_kategori = k.id_kategori 
                                       WHERE b.id_buku = $id_buku");

if (mysqli_num_rows($buku_query) == 0) {
    header("Location: buku.php");
    exit();
}

$buku = mysqli_fetch_assoc($buku_query);

// Ambil data kategori untuk dropdown
$kategori_query = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY id_kategori ASC");

// Proses update buku
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $penulis = mysqli_real_escape_string($koneksi, $_POST['penulis']);
    
    // Bersihkan harga dari format Rupiah
    $harga_clean = preg_replace('/[^0-9]/', '', $_POST['harga']);
    $harga = (int)$harga_clean;
    
    $stok = (int)$_POST['stok'];
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $id_kategori = !empty($_POST['id_kategori']) ? (int)$_POST['id_kategori'] : NULL;
    
    // Ambil nilai rekomendasi (checkbox)
    $is_rekomendasi = isset($_POST['is_rekomendasi']) ? 1 : 0;
    
    // Validasi
    if (empty($judul)) {
        $error = "Judul buku wajib diisi!";
    } elseif ($harga <= 0) {
        $error = "Harga harus lebih dari 0!";
    } else {
        // Upload gambar baru jika ada
        $gambar = $buku['gambar']; // pakai gambar lama sebagai default
        
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $filename = $_FILES['gambar']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $filesize = $_FILES['gambar']['size'];
            
            if (!in_array($ext, $allowed)) {
                $error = "Format gambar tidak valid! Gunakan: JPG, JPEG, PNG, GIF, WEBP";
            } elseif ($filesize > 5 * 1024 * 1024) {
                $error = "Ukuran gambar maksimal 5MB!";
            } else {
                $new_filename = time() . '_' . uniqid() . '.' . $ext;
                
                // Buat folder uploads jika belum ada
                if (!file_exists("../uploads")) {
                    mkdir("../uploads", 0777, true);
                }
                
                $upload_path = "../uploads/" . $new_filename;
                
                if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                    // Hapus gambar lama jika ada
                    if (!empty($buku['gambar']) && file_exists("../uploads/" . $buku['gambar'])) {
                        unlink("../uploads/" . $buku['gambar']);
                    }
                    $gambar = $new_filename;
                } else {
                    $error = "Gagal mengupload gambar!";
                }
            }
        }
        
        // Hapus gambar jika dicentang
        if (isset($_POST['hapus_gambar']) && $_POST['hapus_gambar'] == '1') {
            if (!empty($buku['gambar']) && file_exists("../uploads/" . $buku['gambar'])) {
                unlink("../uploads/" . $buku['gambar']);
            }
            $gambar = NULL;
        }
        
        if (empty($error)) {
            $query_update = "UPDATE buku SET 
                                judul = '$judul',
                                penulis = " . ($penulis ? "'$penulis'" : "NULL") . ",
                                harga = $harga,
                                stok = $stok,
                                deskripsi = " . ($deskripsi ? "'$deskripsi'" : "NULL") . ",
                                gambar = " . ($gambar ? "'$gambar'" : "NULL") . ",
                                id_kategori = " . ($id_kategori ? "$id_kategori" : "NULL") . ",
                                is_rekomendasi = $is_rekomendasi
                             WHERE id_buku = $id_buku";
            
            if (mysqli_query($koneksi, $query_update)) {
                $success = "Buku berhasil diperbarui!";
                echo "<script>
                        setTimeout(function() {
                            window.location.href = 'buku.php';
                        }, 1500);
                      </script>";
            } else {
                $error = "Gagal memperbarui buku: " . mysqli_error($koneksi);
            }
        }
    }
}

// Fungsi format rupiah
function format_rupiah($angka) {
    return number_format($angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Buku - <?= htmlspecialchars($buku['judul']) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #0a0a0a;
            overflow-x: hidden;
            position: relative;
        }
        
        /* BACKGROUND IMAGE */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('../assets/background.png') center/cover no-repeat;
            opacity: 0.1;
            pointer-events: none;
            z-index: 0;
            animation: slowZoom 20s ease-in-out infinite alternate;
        }
        
        @keyframes slowZoom {
            0% { transform: scale(1); }
            100% { transform: scale(1.05); }
        }
        
        /* FLOATING DECORATION */
        .floating-books {
            position: fixed;
            bottom: 20px;
            right: 20px;
            font-size: 60px;
            opacity: 0.08;
            pointer-events: none;
            z-index: 0;
            animation: float 6s ease-in-out infinite;
        }
        
        .floating-books-left {
            position: fixed;
            bottom: 20px;
            left: 270px;
            font-size: 50px;
            opacity: 0.08;
            pointer-events: none;
            z-index: 0;
            animation: float 5s ease-in-out infinite reverse;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(3deg); }
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 250px;
            min-height: 100vh;
            position: relative;
            z-index: 1;
        }

        .top-navbar {
            background: rgba(18,18,18,0.95);
            backdrop-filter: blur(12px);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.4);
            position: sticky;
            top: 0;
            z-index: 99;
            border-bottom: 1px solid rgba(255,107,107,0.25);
            animation: slideDown 0.6s ease-out;
        }
        
        @keyframes slideDown {
            from { transform: translateY(-100%); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .nav-greeting h4 {
            font-size: 18px;
            font-weight: 700;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53, #ffb347);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0;
        }

        .nav-greeting p {
            font-size: 12px;
            color: #888;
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
            color: #888;
        }

        .nav-profile .avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
            box-shadow: 0 4px 15px rgba(255,107,107,0.4);
            transition: all 0.3s;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { box-shadow: 0 4px 15px rgba(255,107,107,0.4); }
            50% { box-shadow: 0 4px 25px rgba(255,107,107,0.7); }
        }

        .nav-profile .avatar:hover {
            transform: scale(1.05);
        }

        .content-wrapper {
            padding: 25px 30px;
        }

        /* FORM CONTAINER */
        .form-container {
            background: #121212;
            border-radius: 24px;
            padding: 30px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,107,107,0.15);
            animation: fadeInUp 0.5s ease-out;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-header {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53, #ffb347);
            border-radius: 20px;
            padding: 20px 25px;
            margin-bottom: 25px;
            position: relative;
            overflow: hidden;
        }
        
        .form-header::before {
            content: '✏️';
            position: absolute;
            font-size: 80px;
            opacity: 0.1;
            right: -20px;
            bottom: -20px;
            pointer-events: none;
        }

        .form-header h3 {
            font-size: 20px;
            font-weight: 800;
            color: white;
            margin: 0;
        }

        .form-header p {
            font-size: 12px;
            color: rgba(255,255,255,0.85);
            margin: 5px 0 0;
        }

        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #ff8e53;
            margin-bottom: 8px;
        }

        .form-label i {
            margin-right: 6px;
            color: #ff8e53;
        }

        .form-control, .form-select {
            font-size: 13px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            padding: 10px 15px;
            border: 1px solid #2a2a2a;
            border-radius: 12px;
            transition: all 0.3s;
            background: #0a0a0a;
            color: #e0e0e0;
        }

        .form-control:focus, .form-select:focus {
            border-color: #ff6b6b;
            box-shadow: 0 0 0 3px rgba(255,107,107,0.15);
            background: #121212;
        }

        .input-group-text {
            background: #0a0a0a;
            border: 1px solid #2a2a2a;
            border-radius: 12px 0 0 12px;
            color: #ff8e53;
        }

        textarea.form-control {
            resize: vertical;
        }

        .image-preview {
            margin-top: 15px;
            display: block;
        }

        .image-preview img {
            max-width: 200px;
            max-height: 200px;
            border-radius: 12px;
            border: 2px solid rgba(255,107,107,0.3);
            padding: 5px;
        }

        .current-image {
            margin-top: 10px;
            padding: 10px;
            background: #0a0a0a;
            border-radius: 12px;
            border: 1px solid rgba(255,107,107,0.1);
        }

        .btn-submit {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
            padding: 12px 30px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            border: none;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(34,197,94,0.3);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(34,197,94,0.4);
        }

        .btn-cancel {
            background: #2a2a2a;
            color: #e0e0e0;
            padding: 12px 30px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-cancel:hover {
            background: #3a3a3a;
            color: white;
        }

        .alert-custom {
            border-radius: 12px;
            font-size: 13px;
            padding: 12px 20px;
            margin-bottom: 20px;
        }

        .alert-danger {
            background: rgba(239,68,68,0.1);
            border: 1px solid #ff6b6b;
            color: #ff6b6b;
        }

        .alert-success {
            background: rgba(34,197,94,0.1);
            border: 1px solid #22c55e;
            color: #22c55e;
        }

        .required-star {
            color: #ff6b6b;
            margin-left: 3px;
        }

        .form-text {
            font-size: 11px;
            color: #888;
            margin-top: 5px;
        }

        /* Switch Rekomendasi */
        .rekomendasi-switch {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            background: rgba(255,107,107,0.1);
            border-radius: 16px;
            border: 1px solid rgba(255,107,107,0.2);
            margin: 20px 0;
        }

        .rekomendasi-switch i {
            font-size: 24px;
            color: #f59e0b;
        }

        .rekomendasi-switch .switch-text {
            flex: 1;
        }

        .rekomendasi-switch .switch-text strong {
            color: #f59e0b;
            font-size: 14px;
            display: block;
        }

        .rekomendasi-switch .switch-text span {
            font-size: 11px;
            color: #888;
        }

        /* Custom Switch */
        .switch {
            position: relative;
            display: inline-block;
            width: 52px;
            height: 28px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #2a2a2a;
            transition: 0.3s;
            border-radius: 28px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 22px;
            width: 22px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.3s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: #f59e0b;
        }

        input:checked + .slider:before {
            transform: translateX(24px);
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-size: 12px;
            color: #ff6b6b;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 10px;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 70px;
            }
            .content-wrapper {
                padding: 15px;
            }
            .form-container {
                padding: 20px;
            }
            .floating-books-left {
                left: 90px;
            }
        }
        
        @media (max-width: 576px) {
            .floating-books, .floating-books-left {
                display: none;
            }
        }
    </style>
</head>
<body>

<!-- FLOATING DECORATION -->
<div class="floating-books">📚</div>
<div class="floating-books-left">📖</div>

<!-- INCLUDE SIDEBAR -->
<?php include 'sidebar_admin.php'; ?>

<!-- MAIN CONTENT -->
<div class="main-content">
    <div class="top-navbar">
        <div class="nav-greeting">
            <h4>📚 Bookstore, Admin Panel</h4>
            <p>Edit data buku yang sudah ada</p>
        </div>
        <div class="nav-profile">
            <div class="date-time">
                <div class="time" id="navTime">--:--</div>
                <div class="date" id="navDate">--</div>
            </div>
            <div class="avatar">
                <?= strtoupper(substr($data_admin['nama'] ?? 'A', 0, 1)) ?>
            </div>
        </div>
    </div>

    <div class="content-wrapper">
        <div class="form-container">
            <!-- FORM HEADER -->
            <div class="form-header">
                <h3><i class="bi bi-pencil-fill me-2"></i> Edit Buku</h3>
                <p>Perbarui informasi buku yang dipilih</p>
            </div>

            <!-- ALERT MESSAGES -->
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-custom">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success alert-custom">
                    <i class="bi bi-check-circle-fill me-2"></i> <?= $success ?>
                </div>
            <?php endif; ?>

            <!-- FORM EDIT BUKU -->
            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-8">
                        <!-- Judul Buku -->
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="bi bi-journal-bookmark-fill"></i> Judul Buku
                                <span class="required-star">*</span>
                            </label>
                            <input type="text" name="judul" class="form-control" placeholder="Masukkan judul buku" 
                                   value="<?= htmlspecialchars($buku['judul']) ?>" required>
                            <div class="form-text">Judul buku wajib diisi</div>
                        </div>

                        <!-- Penulis -->
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="bi bi-person-fill"></i> Penulis
                            </label>
                            <input type="text" name="penulis" class="form-control" placeholder="Masukkan nama penulis"
                                   value="<?= htmlspecialchars($buku['penulis'] ?? '') ?>">
                            <div class="form-text">Opsional, bisa dikosongkan</div>
                        </div>

                        <!-- Kategori -->
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="bi bi-tags-fill"></i> Kategori
                            </label>
                            <select name="id_kategori" class="form-select">
                                <option value="">-- Pilih Kategori --</option>
                                <?php 
                                // Reset pointer query
                                mysqli_data_seek($kategori_query, 0);
                                while($kategori = mysqli_fetch_assoc($kategori_query)): 
                                    $selected = ($buku['id_kategori'] == $kategori['id_kategori']) ? 'selected' : '';
                                ?>
                                    <option value="<?= $kategori['id_kategori'] ?>" <?= $selected ?>>
                                        <?= htmlspecialchars($kategori['nama_kategori']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <div class="form-text">Pilih kategori buku</div>
                        </div>

                        <div class="row">
                            <!-- Harga -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="bi bi-currency-rupee"></i> Harga
                                    <span class="required-star">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-currency-dollar"></i>
                                    </span>
                                    <input type="text" name="harga" class="form-control" id="hargaInput" 
                                           placeholder="Masukkan harga (contoh: 50000)" 
                                           value="<?= format_rupiah($buku['harga']) ?>" required>
                                </div>
                                <div class="form-text">Masukkan angka harga tanpa titik/koma (contoh: 50000)</div>
                            </div>

                            <!-- Stok -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="bi bi-box-seam-fill"></i> Stok
                                </label>
                                <input type="number" name="stok" class="form-control" placeholder="Jumlah stok tersedia"
                                       value="<?= $buku['stok'] ?>">
                                <div class="form-text">Jumlah buku yang tersedia</div>
                            </div>
                        </div>

                        <!-- SWITCH REKOMENDASI -->
                        <div class="rekomendasi-switch">
                            <i class="bi bi-star-fill"></i>
                            <div class="switch-text">
                                <strong>✨ Buku Rekomendasi</strong>
                                <span>Aktifkan jika buku ini layak menjadi rekomendasi utama untuk ditampilkan di halaman user</span>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="is_rekomendasi" value="1" 
                                    <?= ($buku['is_rekomendasi'] == 1) ? 'checked' : '' ?>>
                                <span class="slider"></span>
                            </label>
                        </div>

                        <!-- Deskripsi -->
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="bi bi-file-text-fill"></i> Deskripsi
                            </label>
                            <textarea name="deskripsi" class="form-control" rows="5" 
                                      placeholder="Masukkan deskripsi buku..."><?= htmlspecialchars($buku['deskripsi'] ?? '') ?></textarea>
                            <div class="form-text">Deskripsi singkat tentang buku (opsional)</div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <!-- Upload Gambar Baru -->
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="bi bi-image-fill"></i> Ganti Cover Buku
                            </label>
                            <input type="file" name="gambar" class="form-control" accept="image/*" id="gambarInput">
                            <div class="form-text">Format: JPG, JPEG, PNG, GIF, WEBP (Max: 5MB)</div>
                            
                            <!-- Preview Gambar Baru -->
                            <div class="image-preview" id="imagePreview" style="display: none;">
                                <img id="previewImg" src="#" alt="Preview Gambar">
                            </div>
                        </div>

                        <!-- Gambar Saat Ini -->
                        <?php if (!empty($buku['gambar']) && file_exists("../uploads/" . $buku['gambar'])): ?>
                            <div class="current-image">
                                <label class="form-label" style="font-size: 12px;">
                                    <i class="bi bi-image-fill"></i> Cover Saat Ini
                                </label>
                                <img src="../uploads/<?= $buku['gambar'] ?>" alt="Current Cover" style="max-width: 100%; border-radius: 10px; margin-top: 5px;">
                                <div class="mt-2">
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="hapus_gambar" value="1">
                                        <i class="bi bi-trash-fill"></i> Hapus gambar ini
                                    </label>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Informasi Tambahan -->
                        <div class="alert alert-light mt-3" style="border-radius: 12px; background: #0a0a0a; border: 1px solid rgba(255,107,107,0.1);">
                            <i class="bi bi-info-circle-fill me-2" style="color: #ff8e53;"></i>
                            <strong style="font-size: 12px; color: #ff8e53;">Informasi</strong>
                            <hr style="margin: 8px 0; border-color: rgba(255,107,107,0.1);">
                            <p style="font-size: 11px; color: #888; margin: 0;">
                                <i class="bi bi-check-circle-fill me-1" style="color: #22c55e; font-size: 10px;"></i> 
                                ID Buku: #<?= $buku['id_buku'] ?><br>
                                <i class="bi bi-check-circle-fill me-1" style="color: #22c55e; font-size: 10px;"></i> 
                                Ditambahkan: <?= date('d/m/Y H:i', strtotime($buku['created_at'])) ?><br>
                                <i class="bi bi-star-fill me-1" style="color: #f59e0b; font-size: 10px;"></i> 
                                Status Rekomendasi: 
                                <?php if ($buku['is_rekomendasi'] == 1): ?>
                                    <span class="badge" style="background: #f59e0b; color: white;">✓ Aktif</span>
                                <?php else: ?>
                                    <span class="badge" style="background: #2a2a2a; color: #888;">✗ Tidak Aktif</span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>

                <hr class="my-4" style="border-color: rgba(255,107,107,0.1);">

                <div class="d-flex gap-3 justify-content-end">
                    <a href="buku.php" class="btn-cancel">
                        <i class="bi bi-arrow-left me-1"></i> Batal
                    </a>
                    <button type="submit" class="btn-submit">
                        <i class="bi bi-save-fill me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function updateNavClock() {
    const now = new Date();
    document.getElementById('navTime').innerText = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    document.getElementById('navDate').innerText = now.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
}
setInterval(updateNavClock, 1000);
updateNavClock();

// Preview Gambar Baru
document.getElementById('gambarInput').addEventListener('change', function(e) {
    const preview = document.getElementById('imagePreview');
    const img = document.getElementById('previewImg');
    
    if (e.target.files && e.target.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(event) {
            img.src = event.target.result;
            preview.style.display = 'block';
        }
        
        reader.readAsDataURL(e.target.files[0]);
    } else {
        preview.style.display = 'none';
        img.src = '#';
    }
});

// Format Harga otomatis saat diketik
const hargaInput = document.getElementById('hargaInput');
if (hargaInput) {
    let originalValue = hargaInput.value.replace(/[^0-9]/g, '');
    
    hargaInput.addEventListener('input', function(e) {
        let value = this.value.replace(/[^0-9]/g, '');
        if (value !== '') {
            this.value = new Intl.NumberFormat('id-ID').format(parseInt(value));
        } else {
            this.value = '';
        }
    });
    
    if (originalValue) {
        hargaInput.value = new Intl.NumberFormat('id-ID').format(parseInt(originalValue));
    }
}
</script>

</body>
</html>