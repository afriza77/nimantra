<?php
/**
 * NIMANTRA STUDIO - Unified Login Gateway
 * Routes requests to Pengguna, Editor, or Admin
 * Sesi tersimpan dinamis dari database MySQL `db_nimantra`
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

function getLoginDB() {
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

$role_param = strtolower(trim($_REQUEST['role'] ?? ''));
$login_input = strtolower(trim($_POST['email'] ?? ($_REQUEST['email'] ?? '')));
$password_input = $_POST['password'] ?? '';
$is_post = ($_SERVER['REQUEST_METHOD'] === 'POST');

$pdo = getLoginDB();

// -----------------------------------------------------------------------------
// 0. Tangani Permintaan Reset Password (POST)
// -----------------------------------------------------------------------------
if ($is_post && (($_REQUEST['action'] ?? '') === 'reset_password' || isset($_POST['reset_password']))) {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $new_pw = $_POST['password'] ?? '';
    if ($pdo && !empty($email) && strlen($new_pw) >= 8) {
        $stmt = $pdo->prepare("SELECT id_user, email FROM users WHERE LOWER(email) = ? OR LOWER(username) = ? LIMIT 1");
        $stmt->execute([$email, $email]);
        $u = $stmt->fetch();
        if ($u) {
            $hashed = password_hash($new_pw, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?");
            $upd->execute([$hashed, $u['id_user']]);
            header('Location: masuk.html?reset_success=1&email=' . urlencode($u['email']));
            exit;
        }
    }
}

// -----------------------------------------------------------------------------
// 1. Tangani Submit Form Login (POST)
// -----------------------------------------------------------------------------
if ($is_post && !empty($login_input)) {
    if ($pdo) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(email) = ? OR LOWER(username) = ? LIMIT 1");
        $stmt->execute([$login_input, $login_input]);
        $user = $stmt->fetch();

        if ($user) {
            // Verifikasi password (hash atau plaintext fallback)
            $is_pw_valid = password_verify($password_input, $user['password']) || ($password_input === $user['password']);

            if ($is_pw_valid) {
                session_regenerate_id(true);
                unset($_SESSION['admin_user'], $_SESSION['editor_user'], $_SESSION['pelanggan_user'], $_SESSION['pelanggan_switched']);

                // Simpan sesi spesifik sesuai TASK 1: user_id, nama, role
                $_SESSION['user_id'] = (int)$user['id_user'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['kode_anggota'] = $user['kode_anggota'] ?? ('USR-' . str_pad($user['id_user'], 4, '0', STR_PAD_LEFT));
                $_SESSION['no_whatsapp'] = $user['no_whatsapp'] ?? '';

                if ($user['role'] === 'admin') {
                    $_SESSION['admin_user'] = [
                        'id' => (int)$user['id_user'],
                        'nama' => $user['nama'],
                        'username' => $user['username'],
                        'email' => $user['email'],
                        'role' => 'admin',
                        'no_whatsapp' => $user['no_whatsapp'] ?? '081928719607',
                        'title' => 'RUANG ADMIN'
                    ];
                    header('Location: admin/index.php');
                    exit;
                } elseif ($user['role'] === 'editor') {
                    $_SESSION['editor_user'] = [
                        'id' => (int)$user['id_user'],
                        'nama' => $user['nama'],
                        'username' => $user['username'],
                        'email' => $user['email'],
                        'role' => 'editor',
                        'no_whatsapp' => $user['no_whatsapp'] ?? '+6281234567801',
                        'jabatan' => 'Senior Invitation Specialist',
                        'spesialisasi' => 'Editor undangan',
                        'tgl_bergabung' => $user['tgl_bergabung'] ?? '8 Januari 2026',
                        'hak_akses_editor' => $user['hak_akses_editor'] ?? 'Pekerjaan ditugaskan, workspace',
                        'akun_google' => !empty($user['google_connected']),
                        'status_kerja' => 'Tersedia',
                        'notifikasi_email' => true,
                        'verifikasi_2fa' => true,
                        'sesi_perangkat' => 2,
                        'title' => 'RUANG EDITOR'
                    ];
                    header('Location: editor/index.php');
                    exit;
                } else {
                    // Role user / pelanggan
                    $_SESSION['pelanggan_user'] = [
                        'id' => (int)$user['id_user'],
                        'nama' => $user['nama'],
                        'username' => $user['username'],
                        'email' => $user['email'],
                        'no_whatsapp' => $user['no_whatsapp'] ?? '',
                        'role' => 'user',
                        'kode_anggota' => $user['kode_anggota'] ?? ('USR-' . str_pad($user['id_user'], 4, '0', STR_PAD_LEFT)),
                        'tgl_bergabung' => $user['tgl_bergabung'] ?? date('d F Y', strtotime($user['created_at'] ?? 'now')),
                        'alamat_pengiriman' => $user['alamat_pengiriman'] ?? '',
                        'foto_profil' => $user['foto_profil'] ?? '',
                        'google_connected' => !empty($user['google_connected']),
                        'title' => 'RUANG PENGGUNA'
                    ];
                    header('Location: pengguna/index.php');
                    exit;
                }
            }
        }
    }

    // Jika gagal verifikasi, kembali ke login dengan pesan error
    header('Location: masuk.html?error=1&email=' . urlencode($login_input));
    exit;
}

// Request GET biasa: tampilkan halaman login (File nomor 2)
include __DIR__ . '/masuk.html';
exit;
