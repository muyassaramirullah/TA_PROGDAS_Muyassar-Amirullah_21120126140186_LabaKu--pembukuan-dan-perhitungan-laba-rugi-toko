<?php
require 'config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$pesan = "";
$tipe_pesan = "";

// 1. Proses Transaksi Kasir (Pemasukan)
if (isset($_POST['simpan_penjualan'])) {
    $produk_id = (int) $_POST['produk_id'];
    $qty       = (int) $_POST['qty'];
    $tanggal   = $_POST['tanggal'];

    $q_prod = mysqli_query($conn, "SELECT * FROM produk WHERE id = '$produk_id' AND user_id = '$user_id'");
    $prod   = mysqli_fetch_assoc($q_prod);

    if ($prod && $prod['stok'] >= $qty) {
        $nama_prod   = $prod['nama_produk'];
        $total_jual  = $prod['harga_jual'] * $qty;
        $total_modal = $prod['harga_modal'] * $qty;
        $ket         = "Penjualan: $nama_prod ($qty pcs)";

        // Simpan transaksi pemasukan
        mysqli_query($conn, "INSERT INTO transaksi (user_id, jenis, keterangan, qty, total_modal, nominal, tanggal) 
                             VALUES ('$user_id', 'pemasukan', '$ket', '$qty', '$total_modal', '$total_jual', '$tanggal')");
        
        // Kurangi stok produk
        mysqli_query($conn, "UPDATE produk SET stok = stok - $qty WHERE id = '$produk_id'");

        $pesan = "Transaksi penjualan berhasil dicatat & stok diperbarui!";
        $tipe_pesan = "success";
    } else {
        $pesan = "Gagal! Stok produk tidak mencukupi.";
        $tipe_pesan = "error";
    }
}

// 2. Proses Input Pengeluaran (Expense)
if (isset($_POST['simpan_pengeluaran'])) {
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
    $nominal    = (float) $_POST['nominal'];
    $tanggal    = $_POST['tanggal'];

    mysqli_query($conn, "INSERT INTO transaksi (user_id, jenis, keterangan, qty, total_modal, nominal, tanggal) 
                         VALUES ('$user_id', 'pengeluaran', '$keterangan', 1, 0, '$nominal', '$tanggal')");

    $pesan = "Pengeluaran operasional berhasil dicatat!";
    $tipe_pesan = "success";
}

// 3. Filter Range Waktu (1 Minggu, 2 Minggu, 3 Minggu, 1 Bulan)
$range = isset($_GET['range']) ? $_GET['range'] : '30';
$hari  = (int) $range;
if (!in_array($hari, [7, 14, 21, 30])) $hari = 30;

$tanggal_akhir = date('Y-m-d');
$tanggal_awal  = date('Y-m-d', strtotime("-$hari days"));

// Query Ringkasan Keuangan berdasarkan Range
$q_summary = mysqli_query($conn, "
    SELECT 
        COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN nominal ELSE 0 END), 0) AS total_income,
        COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN total_modal ELSE 0 END), 0) AS total_hpp,
        COALESCE(SUM(CASE WHEN jenis = 'pengeluaran' THEN nominal ELSE 0 END), 0) AS total_expense
    FROM transaksi 
    WHERE user_id = '$user_id' AND tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
");
$summary = mysqli_fetch_assoc($q_summary);

$income  = $summary['total_income'];
$hpp     = $summary['total_hpp'];
$expense = $summary['total_expense'];

// Laba Bersih = Pemasukan - Modal Produk Terjual - Pengeluaran Operasional
$laba_bersih = $income - $hpp - $expense;

// Persentase Keuntungan terhadap total biaya (Modal + Pengeluaran)
$total_beban = $hpp + $expense;
$persen_laba = ($total_beban > 0) ? ($laba_bersih / $total_beban) * 100 : (($income > 0) ? 100 : 0);

// Ambil Daftar Produk untuk Dropdown Kasir
$produk_kasir = mysqli_query($conn, "SELECT * FROM produk WHERE user_id = '$user_id' AND stok > 0 ORDER BY nama_produk ASC");

// Ambil Riwayat Sirkulasi Keuangan
$riwayat = mysqli_query($conn, "SELECT * FROM transaksi WHERE user_id = '$user_id' AND tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir' ORDER BY tanggal DESC, id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir & Laporan Laba — Labaku</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<nav class="navbar">
    <div class="brand">📊 Labaku <span style="font-size:0.85rem; font-weight:500; color:var(--text-muted);">| <?= htmlspecialchars($_SESSION['nama_toko']) ?></span></div>
    <div class="nav-links">
        <a href="produk.php">1. Data Produk & Stok</a>
        <a href="kasir.php" class="active">2. Kasir & Laporan Laba</a>
        <a href="logout.php" class="btn-logout">Keluar</a>
    </div>
</nav>

<div class="container">
    <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipe_pesan ?>"><?= $pesan ?></div>
    <?php endif; ?>

    <!-- Filter Kesehatan Penjualan -->
    <div class="card" style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:1rem;">
        <div>
            <h2 style="font-size:1.2rem;">📈 Kesehatan Keuangan Toko</h2>
            <p style="font-size:0.85rem; color:var(--text-muted);">
                Periode: <strong><?= date('d M Y', strtotime($tanggal_awal)) ?></strong> s/d <strong><?= date('d M Y', strtotime($tanggal_akhir)) ?></strong>
                • Waktu Sistem: <span id="live-clock" style="font-weight:600; color:var(--primary);"></span>
            </p>
        </div>
        <form method="GET" style="display:flex; gap:8px; align-items:center;">
            <label style="font-size:0.85rem; font-weight:600;">Rentang Analisis:</label>
            <select name="range" onchange="this.form.submit()" style="width:auto; padding:0.5rem 1rem;">
                <option value="7" <?= $hari == 7 ? 'selected' : '' ?>>1 Minggu Terakhir (7 Hari)</option>
                <option value="14" <?= $hari == 14 ? 'selected' : '' ?>>2 Minggu Terakhir (14 Hari)</option>
                <option value="21" <?= $hari == 21 ? 'selected' : '' ?>>3 Minggu Terakhir (21 Hari)</option>
                <option value="30" <?= $hari == 30 ? 'selected' : '' ?>>1 Bulan Terakhir (30 Hari)</option>
            </select>
        </form>
    </div>

    <!-- 4 Kartu Ringkasan Laba / Rugi -->
    <div class="grid-4">
        <div class="stat-card">
            <span>Total Pemasukan (Omzet)</span>
            <h3 class="text-success"><?= formatRupiah($income) ?></h3>
        </div>
        <div class="stat-card">
            <span>Modal Terjual + Pengeluaran</span>
            <h3 class="text-danger"><?= formatRupiah($total_beban) ?></h3>
        </div>
        <div class="stat-card">
            <span><?= $laba_bersih >= 0 ? 'Laba Bersih (Profit)' : 'Kerugian (Loss)' ?></span>
            <h3 class="<?= $laba_bersih >= 0 ? 'text-primary' : 'text-danger' ?>">
                <?= formatRupiah($laba_bersih) ?>
            </h3>
        </div>
        <div class="stat-card">
            <span>Persentase Keuntungan</span>
            <h3 class="<?= $persen_laba >= 0 ? 'text-primary' : 'text-danger' ?>">
                <?= number_format($persen_laba, 1) ?>%
            </h3>
        </div>
    </div>

    <!-- Simulasi Kasir & Input Pengeluaran -->
    <div class="grid-2">
        <!-- Simulasi Kasir -->
        <div class="card">
            <div class="card-title">🛒 Simulasi Kasir (Pemasukan)</div>
            <form method="POST">
                <div class="form-group">
                    <label>Pilih Produk</label>
                    <select name="produk_id" id="pilih_produk" required onchange="hitungTotalKasir()">
                        <option value="" data-harga="0" data-stok="0">-- Pilih Produk Tersedia --</option>
                        <?php while ($pk = mysqli_fetch_assoc($produk_kasir)): ?>
                            <option value="<?= $pk['id'] ?>" data-harga="<?= $pk['harga_jual'] ?>" data-stok="<?= $pk['stok'] ?>">
                                <?= htmlspecialchars($pk['nama_produk']) ?> — <?= formatRupiah($pk['harga_jual']) ?> (Stok: <?= $pk['stok'] ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Jumlah Beli (Qty)</label>
                    <input type="number" name="qty" id="qty_kasir" value="1" min="1" required oninput="hitungTotalKasir()">
                </div>
                <div class="form-group">
                    <label>Tanggal Transaksi (Otomatis Sistem)</label>
                    <input type="date" name="tanggal" class="auto-date" required>
                </div>
                <div style="background:var(--secondary); padding:1rem; border-radius:10px; margin-bottom:1rem; display:flex; justify-content:space-between; align-items:center;">
                    <span style="font-weight:600; color:var(--primary);">Total Tagihan:</span>
                    <strong id="tampil_total" style="font-size:1.3rem; color:var(--primary);">Rp 0</strong>
                </div>
                <button type="submit" name="simpan_penjualan" class="btn btn-primary">Proses Pembayaran & Catat</button>
            </form>
        </div>

        <!-- Input Pengeluaran -->
        <div class="card">
            <div class="card-title">💸 Catat Pengeluaran Toko (Expense)</div>
            <form method="POST">
                <div class="form-group">
                    <label>Keterangan Pengeluaran</label>
                    <input type="text" name="keterangan" required placeholder="Contoh: Bayar Listrik, Plastik Kemasan, Gaji Karyawan">
                </div>
                <div class="form-group">
                    <label>Nominal Pengeluaran (Rp)</label>
                    <input type="number" name="nominal" required min="1" placeholder="Contoh: 50000">
                </div>
                <div class="form-group">
                    <label>Tanggal Pengeluaran (Otomatis Sistem)</label>
                    <input type="date" name="tanggal" class="auto-date" required>
                </div>
                <div style="background:#fef2f2; padding:1rem; border-radius:10px; margin-bottom:1rem; font-size:0.85rem; color:#991b1b;">
                    Catatan: Setiap pengeluaran akan otomatis mengurangi kalkulasi laba bersih pada periode terkait.
                </div>
                <button type="submit" name="simpan_pengeluaran" class="btn btn-danger">Simpan Pengeluaran</button>
            </form>
        </div>
    </div>

    <!-- Tabel Riwayat Sirkulasi Keuangan -->
    <div class="card">
        <div class="card-title">📒 Riwayat Sirkulasi Keuangan (Keluar & Masuk)</div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>Keterangan</th>
                        <th>Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($riwayat) == 0): ?>
                        <tr><td colspan="4" style="text-align:center; color:var(--text-muted);">Belum ada sirkulasi transaksi pada rentang waktu ini.</td></tr>
                    <?php endif; ?>
                    <?php while ($r = mysqli_fetch_assoc($riwayat)): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
                        <td>
                            <?php if ($r['jenis'] == 'pemasukan'): ?>
                                <span class="badge badge-in">Pemasukan</span>
                            <?php else: ?>
                                <span class="badge badge-out">Pengeluaran</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($r['keterangan']) ?></td>
                        <td class="<?= $r['jenis'] == 'pemasukan' ? 'text-success' : 'text-danger' ?>">
                            <strong><?= $r['jenis'] == 'pemasukan' ? '+' : '-' ?> <?= formatRupiah($r['nominal']) ?></strong>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// 1. Sinkronisasi Tanggal & Jam sesuai perangkat pengguna yang membuka
function sinkronWaktuSistem() {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    const todayFormatted = `${year}-${month}-${day}`;

    document.querySelectorAll('.auto-date').forEach(input => {
        if (!input.value) input.value = todayFormatted;
    });

    const options = { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
    document.getElementById('live-clock').innerText = now.toLocaleDateString('id-ID', options);
}
sinkronWaktuSistem();
setInterval(sinkronWaktuSistem, 1000);

// 2. Kalkulator Simulasi Kasir Interaktif
function hitungTotalKasir() {
    const select = document.getElementById('pilih_produk');
    const option = select.options[select.selectedIndex];
    const harga = parseFloat(option.getAttribute('data-harga')) || 0;
    const stokMax = parseInt(option.getAttribute('data-stok')) || 0;
    const qtyInput = document.getElementById('qty_kasir');

    if (stokMax > 0) {
        qtyInput.max = stokMax;
    }

    const qty = parseInt(qtyInput.value) || 0;
    const total = harga * qty;

    document.getElementById('tampil_total').innerText = 'Rp ' + total.toLocaleString('id-ID');
}
</script>
</body>
</html>
