<?php
require 'config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    header("Location: produk.php");
    exit;
}

$pesan = "";
$tipe_pesan = "";   

// Proses Registrasi
if (isset($_POST['register'])) {
    $nama_toko = mysqli_real_escape_string($conn, $_POST['nama_toko']);
    $username  = mysqli_real_escape_string($conn, $_POST['username']);
    $password  = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $auth_code = $_POST['auth_code'];

    if ($auth_code !== AUTH_CODE_TOKO) {
        $pesan = "Kode Otorisasi (Auth Code) salah! Hubungi admin untuk kode akses.";
        $tipe_pesan = "error";
    } else {
        $cek = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
        if (mysqli_num_rows($cek) > 0) {
            $pesan = "Username sudah terdaftar, silakan gunakan username lain.";
            $tipe_pesan = "error";
        } else {
            $query = "INSERT INTO users (nama_toko, username, password) VALUES ('$nama_toko', '$username', '$password')";
            if (mysqli_query($conn, $query)) {
                $pesan = "Registrasi berhasil! Silakan login ke akun Anda.";
                $tipe_pesan = "success";
            }
        }
    }
}

// Proses Login
if (isset($_POST['login'])) {
    $username  = mysqli_real_escape_string($conn, $_POST['username']);
    $password  = $_POST['password'];
    $auth_code = $_POST['auth_code'];

    if ($auth_code !== AUTH_CODE_TOKO) {
        $pesan = "Kode Auth akses masuk tidak valid!";
        $tipe_pesan = "error";
    } else {
        $result = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username'");
        if ($row = mysqli_fetch_assoc($result)) {
            if (password_verify($password, $row['password'])) {
                $_SESSION['user_id']   = $row['id'];
                $_SESSION['nama_toko'] = $row['nama_toko'];
                header("Location: produk.php");
                exit;
            } else {
                $pesan = "Password yang Anda masukkan salah.";
                $tipe_pesan = "error";
            }
        } else {
            $pesan = "Akun tidak ditemukan.";
            $tipe_pesan = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Labaku — Sistem Pembukuan & Laba Toko</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-box">
        <div style="text-align:center; margin-bottom: 1.5rem;">
            <h1 style="color: var(--primary); font-size: 1.8rem;">📊 Labaku</h1>
            <p style="color: var(--text-muted); font-size: 0.9rem;">Pembukuan Cerdas & Pantauan Laba Toko</p>
        </div>

        <?php if ($pesan): ?>
            <div class="alert alert-<?= $tipe_pesan ?>"><?= $pesan ?></div>
        <?php endif; ?>

        <div class="tab-buttons">
            <button type="button" class="tab-btn active" id="btn-login" onclick="switchTab('login')">Masuk Akun</button>
            <button type="button" class="tab-btn" id="btn-register" onclick="switchTab('register')">Daftar Baru</button>
        </div>

        <!-- Form Login -->
        <form method="POST" id="form-login">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required placeholder="Masukkan username">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="••••••••">
            </div>
            <div class="form-group">
                <label>Kode Auth Akses</label>
                <input type="password" name="auth_code" required placeholder="Masukkan Kode Akses">
            </div>
            <button type="submit" name="login" class="btn btn-primary">Masuk ke Labaku</button>
        </form>

        <!-- Form Registrasi -->
        <form method="POST" id="form-register" style="display: none;">
            <div class="form-group">
                <label>Nama Toko / Usaha</label>
                <input type="text" name="nama_toko" required placeholder="Contoh: Toko Berkah Jaya">
            </div>
            <div class="form-group">
                <label>Username Baru</label>
                <input type="text" name="username" required placeholder="Buat username unik">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Minimal 6 karakter">
            </div>
            <div class="form-group">
                <label>Kode Auth Pendaftaran</label>
                <input type="text" name="auth_code" required placeholder="Masukkan Kode Auth (LABAKU2026)">
            </div>
            <button type="submit" name="register" class="btn btn-primary">Daftarkan Toko</button>
        </form>
    </div>
</div>

<script>
function switchTab(tab) {
    const loginForm = document.getElementById('form-login');
    const regForm = document.getElementById('form-register');
    const btnLogin = document.getElementById('btn-login');
    const btnReg = document.getElementById('btn-register');

    if (tab === 'login') {
        loginForm.style.display = 'block';
        regForm.style.display = 'none';
        btnLogin.classList.add('active');
        btnReg.classList.remove('active');
    } else {
        loginForm.style.display = 'none';
        regForm.style.display = 'block';
        btnReg.classList.add('active');
        btnLogin.classList.remove('active');
    }
}
</script>
</body>
</html>
