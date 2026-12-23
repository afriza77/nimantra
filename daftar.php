<?php
/**
 * NIMANTRA STUDIO - Pendaftaran Akun Baru (Publik)
 * Terhubung ke Database MySQL `db_nimantra` tabel `users`
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
if (!defined('DB_PORT')) define('DB_PORT', getenv('DB_PORT') ?: '3306');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'db_nimantra');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'root');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

function getDaftarDB() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            $pdo = null;
        }
    }
    return $pdo;
}

$error = '';
$success = '';

// Form values for retention
$nama = '';
$username = '';
$email = '';
$no_whatsapp = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $no_whatsapp = trim($_POST['no_whatsapp'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validasi input
    if (empty($nama) || empty($username) || empty($email) || empty($no_whatsapp) || empty($password)) {
        $error = 'Semua bidang bertanda bintang (*) wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format alamat email tidak valid.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal harus 8 karakter.';
    } elseif ($password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok dengan password yang dimasukkan.';
    } else {
        $pdo = getDaftarDB();
        if (!$pdo) {
            $error = 'Koneksi ke database gagal. Pastikan MySQL di Laragon aktif.';
        } else {
            try {
                // 3. Validasi apakah email sudah terdaftar atau belum
                $stmtCheckEmail = $pdo->prepare("SELECT id_user FROM users WHERE email = ? LIMIT 1");
                $stmtCheckEmail->execute([$email]);
                if ($stmtCheckEmail->fetch()) {
                    $error = 'Alamat email ini sudah terdaftar. Silakan gunakan email lain atau masuk ke akun Anda.';
                } else {
                    // Validasi apakah username sudah digunakan
                    $stmtCheckUser = $pdo->prepare("SELECT id_user FROM users WHERE username = ? LIMIT 1");
                    $stmtCheckUser->execute([$username]);
                    if ($stmtCheckUser->fetch()) {
                        $error = 'Username ini sudah digunakan. Silakan pilih username lain.';
                    } else {
                        // 2. Hash password menggunakan password_hash()
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        
                        // Siapkan metadata
                        $kode_anggota = 'USR-' . str_pad((string)rand(100, 9999), 4, '0', STR_PAD_LEFT);
                        $tgl_bergabung = date('d F Y');

                        // 1. Lakukan query INSERT INTO ke tabel users di MySQL
                        $sql = "INSERT INTO users (nama, username, email, no_whatsapp, password, role, status_aktif, aktivitas_terakhir, created_at, kode_anggota, tgl_bergabung)
                                VALUES (?, ?, ?, ?, ?, 'user', 'Aktif', 'Saat ini', NOW(), ?, ?)";
                        $stmtInsert = $pdo->prepare($sql);
                        $stmtInsert->execute([
                            $nama,
                            $username,
                            $email,
                            $no_whatsapp,
                            $hashed_password,
                            $kode_anggota,
                            $tgl_bergabung
                        ]);

                        // 4. Jika berhasil, redirect ke halaman login
                        header('Location: masuk.html?registered=1&email=' . urlencode($email));
                        exit;
                    }
                }
            } catch (Exception $e) {
                $error = 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#384A38">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="mobile-web-app-capable" content="yes">
  <title>Buat Akun Baru — Nimantra Studio</title>
  <meta name="description" content="Daftar akun di Nimantra Studio untuk merangkai undangan personal, memilih desain atelier, dan memantau pesanan Anda.">
  
  <!-- Favicon Official Monogram -->
  <link rel="icon" type="image/png" href="assets/img/logo_nimantra_baru.png">

  <!-- Fonts Preconnect & Stylesheet -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap">

  <!-- Stylesheet -->
  <link rel="stylesheet" href="node_modules/lenis/dist/lenis.css">
  <link rel="stylesheet" href="assets/css/style.css?v=20261217a">
</head>
<body class="auth-page">

  <!-- Top Announcement Bar -->
  <div class="top-bar">
    01 / PUBLIK · PENDAFTARAN ATELIER NIMANTRA
  </div>

  <div class="container auth-page-container">
    <div class="auth-split-layout auth-split-layout--register">
      <!-- Left Column: Atelier Invitation Story -->
      <div class="auth-welcome-pane">
        <a href="index.html" class="brand-logo" style="margin-bottom: 24px;">
          <img src="assets/img/logo_nimantra_baru.png" alt="Nimantra Studio Logo" class="brand-img" width="40" height="40">
          <span class="brand-name">nimantra studio</span>
        </a>

        <div class="auth-eyebrow">
          ATELIER UNDANGAN BOGOR
        </div>

        <h1 class="section-title auth-heading-xl">
          Mari mulai<br>cerita bahagia Anda.
        </h1>
        <p class="section-desc auth-welcome-desc">
          Buat akun untuk memilih desain, berkolaborasi dengan editor, dan mengikuti proses undangan dari awal hingga selesai.
        </p>

        <!-- Framed Invitation Card -->
        <div class="auth-preview-frame">
          <img src="assets/img/register_invitation.jpg" alt="Preview kartu undangan Nadia & Farhan" width="308" height="400" loading="lazy" decoding="async">
        </div>

        <!-- Checklist -->
        <div class="checklist">
          <div class="checklist-item">
            <div class="check-box-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
            </div>
            <span>Simpan desain dan detail acara Anda</span>
          </div>

          <div class="checklist-item">
            <div class="check-box-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
            </div>
            <span>Pantau pesanan dalam satu tempat</span>
          </div>

          <div class="checklist-item">
            <div class="check-box-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
            </div>
            <span>Struk dan riwayat tersimpan rapi</span>
          </div>
        </div>
      </div>

      <!-- Right Column: Registration Card -->
      <div class="auth-card-wrapper">
        <div class="auth-card-box auth-card-box--register">
          <div class="auth-card-header">
            <h2 class="section-title auth-card-title">Buat akun baru</h2>
            <a href="masuk.html" class="auth-card-switch-link">Sudah punya akun? Masuk ke studio ↗</a>
          </div>

          <!-- Error Alert Banner (Jika gagal) -->
          <?php if (!empty($error)): ?>
            <div style="background: #FDF2F2; border: 1px solid #F8B4B4; color: #9B1C1C; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 0.86rem; display: flex; align-items: center; gap: 10px;">
              <span style="font-size: 1.1rem;">⚠️</span>
              <div><?= htmlspecialchars($error) ?></div>
            </div>
          <?php endif; ?>

          <!-- Google Button -->
          <button type="button" class="btn-google" onclick="alert('Simulasi pendaftaran via Google OAuth');" style="margin-top: 4px; margin-bottom: 20px;">
            <svg width="18" height="18" viewBox="0 0 24 24">
              <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
              <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
              <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
              <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
            </svg>
            Daftar dengan Google
          </button>

          <!-- Registration Form connected to MySQL DB -->
          <form id="registerForm" method="POST" action="daftar.php">
            <div class="form-row-2">
              <div class="form-group">
                <label for="regName" class="form-label">Nama lengkap *</label>
                <input type="text" id="regName" name="nama" class="form-input" placeholder="Nadia Amalia" required value="<?= htmlspecialchars($nama ?: 'Nadia Amalia') ?>">
              </div>
              <div class="form-group">
                <label for="regUsername" class="form-label">Username *</label>
                <input type="text" id="regUsername" name="username" class="form-input" placeholder="nadia.amalia" required value="<?= htmlspecialchars($username ?: '') ?>">
              </div>
            </div>

            <div class="form-group">
              <label for="regEmail" class="form-label">Email *</label>
              <input type="email" id="regEmail" name="email" class="form-input" placeholder="contoh@gmail.com" required value="<?= htmlspecialchars($email ?: '') ?>">
            </div>

            <div class="form-group">
              <label for="regWa" class="form-label">Nomor WhatsApp *</label>
              <input type="tel" id="regWa" name="no_whatsapp" class="form-input" placeholder="+6281212345678" required value="<?= htmlspecialchars($no_whatsapp ?: '+6281212345678') ?>">
              <small style="font-size: 0.74rem; color: var(--color-text-muted); display: block; margin-top: 4px;">
                Digunakan untuk kabar pesanan dan konfirmasi desain.
              </small>
            </div>

            <div class="form-group">
              <label for="regPass" class="form-label">Password *</label>
              <div class="password-field-wrap">
                <input type="password" id="regPass" name="password" class="form-input" placeholder="••••••••••••" required>
                <button type="button" class="btn-toggle-pw" aria-label="Tampilkan password" title="Tampilkan/Sembunyikan password" onclick="togglePassword(this)">
                  <svg class="eye-open" viewBox="0 0 24 24">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                  <svg class="eye-closed" viewBox="0 0 24 24" style="display: none;">
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                  </svg>
                </button>
              </div>
              <small style="font-size: 0.74rem; color: var(--color-text-muted); display: block; margin-top: 4px;">
                Minimal 8 karakter, kombinasi huruf dan angka.
              </small>
            </div>

            <div class="form-group">
              <label for="regConfirmPass" class="form-label">Konfirmasi password *</label>
              <div class="password-field-wrap">
                <input type="password" id="regConfirmPass" name="confirm_password" class="form-input" placeholder="••••••••••••" required>
                <button type="button" class="btn-toggle-pw" aria-label="Tampilkan password" title="Tampilkan/Sembunyikan password" onclick="togglePassword(this)">
                  <svg class="eye-open" viewBox="0 0 24 24">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                  <svg class="eye-closed" viewBox="0 0 24 24" style="display: none;">
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                  </svg>
                </button>
              </div>
            </div>

            <div style="margin: 20px 0;">
              <label style="display: flex; align-items: flex-start; gap: 10px; font-size: 0.82rem; color: var(--color-text-body); cursor: pointer;">
                <input type="checkbox" required checked style="accent-color: var(--color-primary); margin-top: 3px;">
                <span>Saya menyetujui Syarat & ketentuan dan Kebijakan privasi nimantra studio.</span>
              </label>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 13px; font-weight: 600;">
              Buat akun & mulai cerita →
            </button>

            <p style="font-size: 0.75rem; color: var(--color-text-muted); text-align: center; margin-top: 14px;">
              Data pribadi Anda hanya digunakan untuk layanan studio.
            </p>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script src="assets/js/main.js?v=20261223a"></script>
  <script src="node_modules/lenis/dist/lenis.min.js" defer></script>
  <script src="node_modules/gsap/dist/gsap.min.js" defer></script>
  <script src="node_modules/gsap/dist/ScrollTrigger.min.js" defer></script>
  <script src="assets/js/animations.js?v=20261217a" defer></script>
</body>
</html>
