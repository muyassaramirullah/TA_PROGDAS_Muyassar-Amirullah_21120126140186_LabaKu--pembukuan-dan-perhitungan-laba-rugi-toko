<?php
require 'config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$notif = "";

// Tambah Produk
if (isset($_POST['tambah_produk'])) {
    $nama  = mysqli_real_escape_string($conn, $_POST['nama_produk']);
    $modal = (float) $_POST['harga_modal'];
    $jual  = (float) $_POST['harga_jual'];
    $stok  = (int) $_POST['stok'];

    $sql = "INSERT INTO produk (user_id, nama_produk, harga_modal, harga_jual, stok) 
            VALUES ('$user_id', '$nama', '$modal', '$jual', '$stok')";
    if (mysqli_query($conn, $sql)) {
        $notif = "Produk berhasil ditambahkan ke katalog toko!";
    }
}

// Hapus Produk
if (isset($_GET['hapus'])) {
    $id_produk = (int) $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM produk WHERE id = '$id_produk' AND user_id = '$user_id'");
    header("Location: produk.php");
    exit;
}

// Update Stok Cepat
if (isset($_POST['update_stok'])) {
    $id_produk = (int) $_POST['id_produk'];
    $stok_baru = (int) $_POST['stok_baru'];
    mysqli_query($conn, "UPDATE produk SET stok = '$stok_baru' WHERE id = '$id_produk' AND user_id = '$user_id'");
    $notif = "Stok produk berhasil diperbarui!";
}

$produk_list = mysqli_query($conn, "SELECT * FROM produk WHERE user_id = '$user_id' ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk — Labaku</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<nav class="navbar">
    <div class="brand">📊 Labaku <span style="font-size:0.85rem; font-weight:500; color:var(--text-muted);">| <?= htmlspecialchars($_SESSION['nama_toko']) ?></span></div>
    <div class="nav-links">
        <a href="produk.php" class="active">1. Data Produk & Stok</a>
        <a href="kasir.php">2. Kasir & Laporan Laba →</a>
        <a href="logout.php" class="btn-logout">Keluar</a>
    </div>
</nav>

<div class="container">
    <?php if ($notif): ?>
        <div class="alert alert-success"><?= $notif ?></div>
    <?php endif; ?>

    <div class="grid-2">
        <!-- Form Input Produk -->
        <div class="card">
            <div class="card-title">➕ Daftarkan Produk Baru</div>
            <form method="POST">
                <div class="form-group">
                    <label>Nama Produk</label>
                    <input type="text" name="nama_produk" required placeholder="Contoh: Kopi Susu Gula Aren">
                </div>
                <div class="form-group">
                    <label>Harga Modal Satuan (Rp)</label>
                    <input type="number" name="harga_modal" required min="0" placeholder="Contoh: 10000">
                </div>
                <div class="form-group">
                    <label>Harga Jual Satuan (Rp)</label>
                    <input type="number" name="harga_jual" required min="0" placeholder="Contoh: 18000">
                </div>
                <div class="form-group">
                    <label>Jumlah Stok Awal</label>
                    <input type="number" name="stok" required min="1" placeholder="Contoh: 50">
                </div>
                <button type="submit" name="tambah_produk" class="btn btn-primary">Simpan Produk</button>
            </form>
        </div>

        <!-- Daftar Produk -->
        <div class="card">
            <div class="card-title">
                <span>📦 Inventaris Produk Toko</span>
                <a href="kasir.php" class="btn btn-primary btn-sm" style="width:auto;">Lanjut ke Kasir →</a>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Modal</th>
                            <th>Harga Jual</th>
                            <th>Stok</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($produk_list) == 0): ?>
                            <tr><td colspan="5" style="text-align:center; color:var(--text-muted);">Belum ada produk terdaftar.</td></tr>
                        <?php endif; ?>
                        <?php while ($p = mysqli_fetch_assoc($produk_list)): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($p['nama_produk']) ?></strong></td>
                            <td><?= formatRupiah($p['harga_modal']) ?></td>
                            <td class="text-primary"><strong><?= formatRupiah($p['harga_jual']) ?></strong></td>
                            <td>
                                <form method="POST" style="display:flex; gap:5px; align-items:center;">
                                    <input type="hidden" name="id_produk" value="<?= $p['id'] ?>">
                                    <input type="number" name="stok_baru" value="<?= $p['stok'] ?>" style="width:70px; padding:4px 8px;">
                                    <button type="submit" name="update_stok" class="btn btn-sm" style="background:#e2e8f0;">✓</button>
                                </form>
                            </td>
                            <td>
                                <a href="?hapus=<?= $p['id'] ?>" onclick="return confirm('Hapus produk ini?')" class="btn btn-danger btn-sm">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</body>
</html>
