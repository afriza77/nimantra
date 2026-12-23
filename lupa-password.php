<?php
/**
 * NIMANTRA STUDIO - Reset Password Pengguna & Tim
 * Terhubung langsung ke database MySQL `db_nimantra`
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

function getResetDB() {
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
$email_input = trim($_GET['email'] ?? ($_POST['email'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($email)) {
        $error = 'Silakan masukkan alamat email atau username akun Anda.';
    } elseif (strlen($password) < 8) {
        $error = 'Password baru harus minimal 8 karakter.';
    } elseif ($password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok dengan password baru.';
    } else {
        $pdo = getResetDB();
        if (!$pdo) {
            $error = 'Koneksi ke database gagal. Pastikan MySQL di Laragon aktif.';
        } else {
            try {
                // Cari pengguna berdasarkan email atau username
                $stmt = $pdo->prepare("SELECT id_user, nama, username, email FROM users WHERE LOWER(email) = ? OR LOWER(username) = ? LIMIT 1");
                $stmt->execute([$email, $email]);
                $user = $stmt->fetch();

                if (!$user) {
                    $error = 'Akun dengan email atau username "' . htmlspecialchars($email) . '" tidak ditemukan.';
                } else {
                    // Update password di database menggunakan password_hash
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?");
                    $upd->execute([$hashed_password, $user['id_user']]);

                    // Jika permintaan AJAX / JSON
                    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                        header('Content-Type: application/json');
                        echo json_encode([
                            'status' => 'success',
                            'message' => '✓ Password untuk ' . $user['nama'] . ' berhasil direset! Silakan masuk dengan password baru.',
                            'email' => $user['email']
                        ]);
                        exit;
                    }

                    // Redirect ke masuk.html dengan alert sukses
                    header('Location: masuk.html?reset_success=1&email=' . urlencode($user['email']));
                    exit;
                }
            } catch (Exception $e) {
                $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
            }
        }
    }

    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'error',
            'message' => $error
        ]);
        exit;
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
  <title>Reset Password — Nimantra Studio</title>
  <meta name="description" content="Atur ulang password akun Nimantra Studio Anda secara aman dan langsung terhubung ke sistem.">
  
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
    ATELIER NIMANTRA · PEMULIHAN KATA SANDI
  </div>

  <div class="container auth-page-container">
    <div class="auth-split-layout auth-split-layout--register">
      <!-- Left Column: Atelier Story -->
      <div class="auth-welcome-pane">
        <a href="index.html" class="brand-logo" style="margin-bottom: 24px;">
          <img src="assets/img/logo_nimantra_baru.png" alt="Nimantra Studio Logo" class="brand-img" width="40" height="40">
          <span class="brand-name">nimantra studio</span>
        </a>

        <div class="auth-eyebrow">
          KEAMANAN AKUN STUDIO
        </div>

        <h1 class="section-title auth-heading-xl">
          Atur ulang<br>password Anda.
        </h1>
        <p class="section-desc auth-welcome-desc">
          Masukkan email atau username terdaftar, lalu tentukan password baru yang aman untuk akun studio Anda.
        </p>

        <!-- Framed Invitation Card -->
        <div class="auth-preview-frame">
          <img src="assets/img/register_invitation.jpg" alt="Preview kartu undangan" width="308" height="400" loading="lazy" decoding="async">
        </div>

        <div class="checklist">
          <div class="checklist-item">
            <div class="check-box-icon">✓</div>
            <span>Password terenkripsi dengan algoritma aman MySQL</span>
          </div>
          <div class="checklist-item">
            <div class="check-box-icon">✓</div>
            <span>Dapat langsung digunakan untuk masuk setelah direset</span>
          </div>
        </div>
      </div>

      <!-- Right Column: Reset Form Card -->
      <div class="auth-card-wrapper">
        <div class="auth-card">
          <h2 class="auth-title">Reset Password</h2>
          <p class="auth-subtitle">
            Masukkan email terdaftar dan password baru Anda.
          </p>

          <?php if (!empty($error)): ?>
            <div style="background: #FDF2F2; border: 1px solid #F8B4B4; color: #9B1C1C; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 0.86rem; display: flex; align-items: center; gap: 10px;">
              <span style="font-size: 1.15rem; font-weight: bold;">✕</span>
              <div><?= htmlspecialchars($error) ?></div>
            </div>
          <?php endif; ?>

          <form action="lupa-password.php" method="POST">
            <div class="form-group">
              <label for="resetEmail" class="form-label">Email atau Username *</label>
              <input type="text" id="resetEmail" name="email" class="form-input" placeholder="contoh@gmail.com atau username" required value="<?= htmlspecialchars($email_input) ?>">
              <small style="font-size: 0.74rem; color: var(--color-text-muted); display: block; margin-top: 4px;">
                Email yang digunakan saat pendaftaran akun.
              </small>
            </div>

            <div class="form-group">
              <label for="resetPass" class="form-label">Password Baru *</label>
              <div class="password-field-wrap">
                <input type="password" id="resetPass" name="password" class="form-input" placeholder="Minimal 8 karakter" required>
                <button type="button" class="btn-toggle-pw" aria-label="Tampilkan password" onclick="togglePassword(this)">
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

            <div class="form-group">
              <label for="resetConfirmPass" class="form-label">Konfirmasi Password Baru *</label>
              <div class="password-field-wrap">
                <input type="password" id="resetConfirmPass" name="confirm_password" class="form-input" placeholder="Ketik ulang password baru" required>
                <button type="button" class="btn-toggle-pw" aria-label="Tampilkan password" onclick="togglePassword(this)">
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

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 13px; font-weight: 600; margin-top: 10px;">
              Simpan Password Baru →
            </button>

            <div style="text-align: center; margin-top: 18px; font-size: 0.88rem;">
              <span style="color: var(--color-text-body);">Sudah ingat password?</span>
              <a href="masuk.html" style="color: var(--color-primary); font-weight: 600; margin-left: 4px;">Kembali ke Login ↗</a>
            </div>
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
