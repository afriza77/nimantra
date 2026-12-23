<?php
/**
 * NIMANTRA STUDIO - Halaman Hasil Undangan Terbit (Publik & Pelanggan)
 * Menampilkan hasil undangan yang telah diterbitkan oleh studio berdasarkan database `db_nimantra`.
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

require_once __DIR__ . '/includes/invitation_hero.php';

function getPublicDB() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            $pdo = false;
        }
    }
    return $pdo;
}

function format_tgl_undangan($date_str) {
    if (!$date_str) return '20 Desember 2026';
    $ts = strtotime($date_str);
    if (!$ts) return $date_str;
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    return date('d', $ts) . ' ' . ($bulan[(int)date('m', $ts)] ?? date('F', $ts)) . ' ' . date('Y', $ts);
}

$pdo = getPublicDB();
$order = null;

$id_param = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$order_param = trim($_GET['order'] ?? '');
$slug_param = trim($_GET['slug'] ?? '');
$guest_name = trim($_GET['to'] ?? 'Tamu Undangan');
if ($guest_name === '') $guest_name = 'Tamu Undangan';

if ($pdo) {
    try {
        $hasSoundCol = false;
        try {
            $hasSoundCol = (bool)$pdo->query("SHOW COLUMNS FROM desain_undangan LIKE 'sound_preview'")->fetch();
        } catch (Throwable $e) {
            $hasSoundCol = false;
        }
        $soundSelect = $hasSoundCol ? ', d.sound_preview' : '';
        $baseSql = "SELECT p.*, d.nama_desain, d.gambar_desain, d.isi_paket, d.jenis_label, d.harga AS harga_desain{$soundSelect}, e.nama AS nama_editor
                    FROM pesanan p
                    LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain
                    LEFT JOIN users e ON p.id_editor = e.id_user ";
        if ($id_param > 0) {
            $stmt = $pdo->prepare($baseSql . "WHERE p.id_pesanan = ? LIMIT 1");
            $stmt->execute([$id_param]);
            $order = $stmt->fetch();
        } elseif ($order_param !== '') {
            $stmt = $pdo->prepare($baseSql . "WHERE p.no_pesanan = ? OR p.kode_singkat = ? LIMIT 1");
            $stmt->execute([$order_param, $order_param]);
            $order = $stmt->fetch();
        } elseif ($slug_param !== '') {
            $stmt = $pdo->prepare($baseSql . "WHERE p.slug_undangan = ? ORDER BY CASE WHEN p.status_produksi = 'Selesai' THEN 0 ELSE 1 END, p.id_pesanan DESC LIMIT 1");
            $stmt->execute([$slug_param]);
            $order = $stmt->fetch();
        }
    } catch (Exception $e) {
        $order = null;
    }
}

$current_uid = (int)($_SESSION['user_id'] ?? 0);
$current_role = $_SESSION['role'] ?? '';
$is_owner_or_staff = $order && (
    ($current_role === 'admin') ||
    ($current_role === 'editor') ||
    ($current_uid > 0 && (int)$order['id_user'] === $current_uid)
);
$is_published = $order && (strtolower(trim($order['status_produksi'] ?? '')) === 'selesai');

// Jika undangan tidak ditemukan atau belum diterbitkan oleh bukan pemilik/staf
if (!$order || (!$is_published && !$is_owner_or_staff)) {
    http_response_code($order ? 403 : 404);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
      <meta name="theme-color" content="#384A38">
      <meta name="apple-mobile-web-app-capable" content="yes">
      <meta name="mobile-web-app-capable" content="yes">
      <title>Undangan Belum Tersedia — Nimantra Studio</title>
      <link rel="preconnect" href="https://fonts.googleapis.com">
      <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
      <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
      <style>
        *, *::before, *::after { box-sizing: border-box; }
        html { font-size: 16px; -webkit-text-size-adjust: 100%; }
        body {
          margin: 0;
          font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
          font-size: 1rem;
          background: #FAF7F2;
          color: #242823;
          display: flex;
          min-height: 100vh;
          min-height: 100dvh;
          align-items: center;
          justify-content: center;
          padding: max(20px, env(safe-area-inset-top, 0px)) max(16px, env(safe-area-inset-right, 0px)) max(20px, env(safe-area-inset-bottom, 0px)) max(16px, env(safe-area-inset-left, 0px));
        }
        .card {
          width: 100%;
          max-width: 460px;
          background: #fff;
          border: 1px solid #E5DEC9;
          border-radius: 16px;
          padding: 28px 20px;
          text-align: center;
          box-shadow: 0 12px 36px rgba(0,0,0,0.06);
        }
        h1 { font-family: 'Cormorant Garamond', serif; font-size: clamp(1.65rem, 1.4rem + 1vw, 2rem); margin: 0 0 10px; color: #2D3D2D; }
        p { font-size: 0.94rem; color: #666D63; line-height: 1.6; margin: 0 0 22px; }
        a {
          display: inline-flex;
          align-items: center;
          justify-content: center;
          min-height: 44px;
          background: #384A38;
          color: #fff;
          text-decoration: none;
          padding: 10px 24px;
          border-radius: 999px;
          font-size: 0.9rem;
          font-weight: 600;
          touch-action: manipulation;
        }
        @media (min-width: 480px) {
          .card { padding: 36px 28px; }
        }
      </style>
    </head>
    <body>
      <div class="card">
        <h1><?= $order ? 'Undangan Belum Diterbitkan' : 'Undangan Tidak Ditemukan' ?></h1>
        <p><?= $order ? 'Undangan ini masih dalam proses penyusunan dan persetujuan di Nimantra Studio. Tautan akan aktif secara penuh setelah diterbitkan oleh editor.' : 'Maaf, tautan undangan yang Anda akses tidak tersedia atau sudah dipindahkan.' ?></p>
        <a href="index.html">Kembali ke Beranda</a>
      </div>
    </body>
    </html>
    <?php
    exit;
}

// Parse fields dari pesanan
$mempelai_parsed = nimantra_parse_mempelai($order['nama_mempelai'] ?: ($order['nama_pelanggan'] ?: 'Mempelai'));
$mempelai_1 = $mempelai_parsed['p1'];
$mempelai_2 = $mempelai_parsed['p2'];
$mempelai = $mempelai_parsed['display'];
$nama_lengkap_w = trim((string)($order['nama_lengkap_wanita'] ?? ''));
$nama_lengkap_p = trim((string)($order['nama_lengkap_pria'] ?? ''));

$tgl_acara_indo = format_tgl_undangan($order['tanggal_acara'] ?? '');
$tgl_acara_upper = strtoupper($tgl_acara_indo);
$raw_lokasi = trim((string)($order['lokasi_acara'] ?? ''));
$has_lokasi = ($raw_lokasi !== '');
$lokasi_acara = $has_lokasi ? $raw_lokasi : 'Lokasi acara akan segera diinformasikan';
$waktu_acara = trim($order['waktu_acara'] ?: '08.00 WIB / 11.00 - 14.00 WIB');
$waktu_parts = array_map('trim', explode('/', $waktu_acara, 2));
$jam_akad = $waktu_parts[0] ?: '08.00 WIB';
$jam_resepsi = $waktu_parts[1] ?? $jam_akad;

$tema = trim($order['tema'] ?: 'Botanical Sage');
$font_judul = trim($order['font_judul'] ?: 'Cormorant Garamond');
$warna_tema = trim($order['warna_tema'] ?: '#384A38');
if (!preg_match('/^#[0-9A-Fa-f]{3,6}$/', $warna_tema) || strtolower($warna_tema) === '#faf7f2') {
    $accent_color = '#384A38';
} else {
    $accent_color = $warna_tema;
}
$musik_latar = trim($order['musik_latar'] ?: 'Piano romantis instrumental');
$musik_otomatis = (int)($order['musik_otomatis'] ?? 1);
$sound_url = '';
$raw_sound = !empty($order['sound_preview']) ? basename((string)$order['sound_preview']) : '';
if ($raw_sound !== '' && file_exists(__DIR__ . '/assets/audio/' . $raw_sound)) {
    $sound_url = 'assets/audio/' . $raw_sound;
} elseif (
    stripos((string)($order['nama_desain'] ?? $order['tema_desain'] ?? ''), 'nimantra') !== false &&
    (abs((float)($order['harga_desain'] ?? 0) - 500000) < 0.01 || stripos((string)($order['jenis_label'] ?? $order['jenis_layanan'] ?? ''), 'cetak premium') !== false) &&
    file_exists(__DIR__ . '/assets/audio/snd_nimantra_premium.mp3')
) {
    $sound_url = 'assets/audio/snd_nimantra_premium.mp3';
}

$kategori = strtolower(trim($order['kategori_produk'] ?? 'website'));
$jenis = strtolower(trim($order['jenis_produk'] ?? ''));
$is_digital_web = ($kategori === 'website' || strpos($jenis, 'website') !== false);
$is_video = (strpos($kategori, 'video') !== false || strpos($jenis, 'video') !== false);
$is_cetak = (strpos($kategori, 'cetak') !== false || strpos($jenis, 'cetak') !== false);

// Foto sampul & galeri prewedding
$cover_img = 'assets/img/' . ($order['gambar_desain'] ?: 'cat_sage_reverie.jpg');
if (!empty($order['foto_sampul'])) {
    if (is_file(__DIR__ . '/assets/uploads/prewedding/' . $order['foto_sampul'])) {
        $cover_img = 'assets/uploads/prewedding/' . $order['foto_sampul'];
    } elseif (is_file(__DIR__ . '/assets/img/' . $order['foto_sampul'])) {
        $cover_img = 'assets/img/' . $order['foto_sampul'];
    }
}

$gallery_imgs = [];
if (!empty($order['foto_prewedding'])) {
    $dec = json_decode($order['foto_prewedding'], true);
    if (is_array($dec)) {
        foreach ($dec as $fn) {
            if (is_file(__DIR__ . '/assets/uploads/prewedding/' . $fn)) {
                $gallery_imgs[] = 'assets/uploads/prewedding/' . $fn;
            } elseif (is_file(__DIR__ . '/assets/img/' . $fn)) {
                $gallery_imgs[] = 'assets/img/' . $fn;
            }
        }
    }
}

// Cek apakah editor mengunggah file hasil draft/final
$draft_file = trim($order['draft_file'] ?? '');
$draft_file_path = $draft_file !== '' ? (__DIR__ . '/assets/uploads/drafts/' . basename($draft_file)) : '';
$has_draft_file = ($draft_file !== '' && is_file($draft_file_path));
$draft_file_url = $has_draft_file ? ('assets/uploads/drafts/' . rawurlencode(basename($draft_file))) : '';
$draft_ext = $has_draft_file ? strtolower(pathinfo($draft_file, PATHINFO_EXTENSION)) : '';

$back_url = 'index.html';
$back_label = 'Beranda Studio';
if ($current_role === 'user') {
    $back_url = 'pengguna/index.php?order_id=' . (int)$order['id_pesanan'];
    $back_label = '← Kembali ke Dashboard';
} elseif ($current_role === 'editor') {
    $back_url = 'editor/workspace.php?id=' . (int)$order['id_pesanan'];
    $back_label = '← Kembali ke Workspace';
} elseif ($current_role === 'admin') {
    $back_url = 'admin/pesanan-detail.php?id=' . (int)$order['id_pesanan'];
    $back_label = '← Kembali ke Detail Pesanan';
}

$maps_url = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($lokasi_acara);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="<?= htmlspecialchars($accent_color) ?>">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="mobile-web-app-capable" content="yes">
  <title><?= htmlspecialchars($mempelai) ?> — Undangan Resmi · Nimantra Studio</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=Playfair+Display:ital,wght@0,500;0,600;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --accent: <?= htmlspecialchars($accent_color) ?>;
      --bg-cream: #FAF7F2;
      --bg-card: #FFFFFF;
      --border-soft: #E4DEC9;
      --text-main: #242823;
      --text-muted: #6C7368;
      --font-heading: '<?= htmlspecialchars($font_judul) ?>', 'Cormorant Garamond', Georgia, serif;
      --safe-top: env(safe-area-inset-top, 0px);
      --safe-right: env(safe-area-inset-right, 0px);
      --safe-bottom: env(safe-area-inset-bottom, 0px);
      --safe-left: env(safe-area-inset-left, 0px);
    }
    *, *::before, *::after { box-sizing: border-box; }
    html {
      font-size: 16px;
      scroll-behavior: smooth;
      scroll-padding-top: 76px;
      -webkit-text-size-adjust: 100%;
      overflow-x: clip;
    }
    body {
      margin: 0;
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
      font-size: 1rem;
      background-color: var(--bg-cream);
      color: var(--text-main);
      line-height: 1.6;
      min-height: 100vh;
      min-height: 100dvh;
      padding-bottom: var(--safe-bottom);
      overflow-x: clip;
      -webkit-font-smoothing: antialiased;
      text-rendering: optimizeLegibility;
      -webkit-overflow-scrolling: touch;
    }
    img { max-width: 100%; height: auto; }
    button, input, select, textarea { font-family: inherit; font-size: 1rem; }
    button, a { touch-action: manipulation; }
    a:focus-visible,
    button:focus-visible,
    input:focus-visible,
    select:focus-visible,
    textarea:focus-visible {
      outline: 2px solid var(--accent);
      outline-offset: 2px;
    }
    #invitationDetails {
      scroll-margin-top: 80px;
    }

    .top-utility-bar {
      position: -webkit-sticky;
      position: sticky;
      top: 0;
      z-index: 100;
      background: rgba(250, 247, 242, 0.94);
      -webkit-backdrop-filter: blur(8px);
      backdrop-filter: blur(8px);
      border-bottom: 1px solid var(--border-soft);
      padding: max(10px, var(--safe-top)) max(12px, var(--safe-right)) 10px max(12px, var(--safe-left));
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 10px 12px;
      flex-wrap: wrap;
    }
    .brand-pill {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 6px 10px;
      font-size: 0.82rem;
      min-width: 0;
    }
    .status-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 0.75rem;
      font-weight: 600;
    }
    .status-pill.published {
      background: #E8F5E9;
      color: #2E7D32;
      border: 1px solid #B9E0BD;
    }
    .status-pill.preview {
      background: #FDF3E9;
      color: #A65B21;
      border: 1px solid #F3D1AE;
    }
    .utility-actions {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
      width: 100%;
    }
    .u-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      min-height: 44px;
      padding: 10px 16px;
      border-radius: 999px;
      font-size: 0.82rem;
      font-weight: 600;
      text-decoration: none;
      cursor: pointer;
      border: 1px solid var(--border-soft);
      background: #FFFFFF;
      color: var(--text-main);
      transition: border-color 0.2s ease, color 0.2s ease, opacity 0.2s ease;
    }
    .u-btn-primary {
      background: var(--accent);
      color: #FFFFFF;
      border-color: var(--accent);
    }

    .container {
      max-width: 780px;
      margin: 0 auto;
      padding: 18px max(12px, var(--safe-right)) 48px max(12px, var(--safe-left));
    }
    .cover-card {
      background: var(--bg-card);
      border: 1px solid var(--border-soft);
      border-radius: 18px;
      overflow: hidden;
      box-shadow: 0 18px 45px rgba(36, 40, 35, 0.08);
      text-align: center;
      margin-bottom: 20px;
    }
    .cover-hero-img {
      width: 100%;
      height: auto;
      aspect-ratio: 16 / 10;
      object-fit: cover;
      display: block;
    }
    .cover-content {
      padding: 26px 16px 30px;
      position: relative;
    }
    .kicker {
      font-size: 0.74rem;
      letter-spacing: 0.16em;
      text-transform: uppercase;
      color: var(--accent);
      font-weight: 600;
      margin-bottom: 10px;
    }
    .couple-title {
      font-family: var(--font-heading);
      font-size: clamp(2rem, 1.5rem + 3vw, 3.6rem);
      line-height: 1.12;
      font-weight: 500;
      color: var(--text-main);
      margin: 0 0 12px;
      overflow-wrap: anywhere;
    }
    .couple-amp {
      font-style: italic;
      color: #C99A58;
      font-size: 0.72em;
      margin: 0 6px;
    }
    .event-meta-top {
      font-size: 0.88rem;
      color: var(--text-muted);
      letter-spacing: 0.04em;
      margin-bottom: 20px;
      overflow-wrap: anywhere;
    }
    .guest-box {
      display: inline-block;
      max-width: 100%;
      background: #FAF7F2;
      border: 1px solid var(--border-soft);
      border-radius: 14px;
      padding: 14px 18px;
      margin-bottom: 20px;
      overflow-wrap: anywhere;
    }
    .btn-open-inv {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 44px;
      background: var(--accent);
      color: #FFFFFF;
      border: none;
      padding: 12px 28px;
      border-radius: 999px;
      font-size: 0.9rem;
      font-weight: 600;
      letter-spacing: 0.04em;
      cursor: pointer;
      box-shadow: 0 8px 20px rgba(56, 74, 56, 0.22);
      transition: opacity 0.2s ease, transform 0.2s ease;
    }

    .section-card {
      background: var(--bg-card);
      border: 1px solid var(--border-soft);
      border-radius: 16px;
      padding: 22px 16px;
      margin-bottom: 18px;
      box-shadow: 0 6px 20px rgba(36, 40, 35, 0.04);
    }
    .section-heading {
      font-family: var(--font-heading);
      font-size: clamp(1.5rem, 1.25rem + 1vw, 1.95rem);
      font-weight: 500;
      color: var(--text-main);
      margin: 0 0 10px;
      text-align: center;
    }
    .event-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 14px;
      margin-top: 18px;
    }
    .event-box {
      background: #FAF7F2;
      border: 1px solid var(--border-soft);
      border-radius: 12px;
      padding: 18px 16px;
      text-align: center;
    }
    .event-box h3 {
      font-family: var(--font-heading);
      font-size: 1.4rem;
      margin: 0 0 6px;
      color: var(--accent);
    }
    /* 4 compact columns stay readable & never clip down to 320px */
    .countdown-grid {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 6px;
      max-width: 440px;
      margin: 18px auto 0;
    }
    .cd-item {
      background: #FAF7F2;
      border: 1px solid var(--border-soft);
      border-radius: 10px;
      padding: 10px 4px;
      text-align: center;
      min-width: 0;
    }
    .cd-num {
      font-family: var(--font-heading);
      font-size: clamp(1.3rem, 1.05rem + 1.4vw, 1.75rem);
      font-weight: 600;
      color: var(--accent);
      line-height: 1.1;
    }
    .cd-lbl {
      font-size: 0.65rem;
      color: var(--text-muted);
      text-transform: uppercase;
      letter-spacing: 0.03em;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .gallery-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 10px;
      margin-top: 16px;
    }
    .gallery-grid img {
      width: 100%;
      height: auto;
      aspect-ratio: 4 / 3;
      object-fit: cover;
      border-radius: 10px;
      border: 1px solid var(--border-soft);
      display: block;
    }
    .draft-media-img {
      max-width: 100%;
      height: auto;
      border-radius: 12px;
      border: 1px solid var(--border-soft);
      margin-bottom: 14px;
    }
    .draft-media-video {
      width: 100%;
      max-width: 560px;
      height: auto;
      aspect-ratio: 16 / 9;
      border-radius: 12px;
      border: 1px solid var(--border-soft);
      margin-bottom: 14px;
      background: #1B1E1A;
    }
    .draft-pdf-frame {
      width: 100%;
      height: 60vh;
      height: 60dvh;
      min-height: 280px;
      max-height: 520px;
      border: 1px solid var(--border-soft);
      border-radius: 10px;
      margin-bottom: 14px;
      background: #FAF7F2;
    }
    .rsvp-input {
      width: 100%;
      min-height: 44px;
      padding: 11px 14px;
      border: 1px solid var(--border-soft);
      border-radius: 8px;
      font-family: inherit;
      /* >= 16px prevents automatic iOS Safari zoom on focus */
      font-size: 1rem;
      background: #FAF7F2;
      color: var(--text-main);
    }
    .wish-item {
      background: #FAF7F2;
      border-left: 3px solid var(--accent);
      border-radius: 0 8px 8px 0;
      padding: 12px 14px;
      font-size: 0.9rem;
      overflow-wrap: anywhere;
    }
    .footer-studio {
      text-align: center;
      font-size: 0.8rem;
      color: var(--text-muted);
      margin-top: 28px;
      overflow-wrap: anywhere;
    }

    @media (hover: hover) and (pointer: fine) {
      .u-btn:hover { border-color: var(--accent); color: var(--accent); }
      .u-btn-primary:hover { opacity: 0.92; color: #FFFFFF; }
      .btn-open-inv:hover { opacity: 0.94; transform: translateY(-1px); }
    }

    @media (min-width: 480px) {
      .top-utility-bar {
        padding: max(10px, var(--safe-top)) max(16px, var(--safe-right)) 10px max(16px, var(--safe-left));
      }
      .container {
        padding: 24px max(16px, var(--safe-right)) 56px max(16px, var(--safe-left));
      }
      .cover-content { padding: 32px 24px 36px; }
      .guest-box { padding: 16px 28px; }
      .section-card { padding: 26px 22px; }
      .event-grid {
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 16px;
        margin-top: 20px;
      }
      .countdown-grid { gap: 10px; margin-top: 20px; }
      .cd-item { padding: 12px 6px; }
      .cd-lbl { font-size: 0.72rem; letter-spacing: 0.06em; }
      .gallery-grid {
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        gap: 12px;
      }
    }

    @media (min-width: 768px) {
      .top-utility-bar {
        padding: max(10px, var(--safe-top)) max(20px, var(--safe-right)) 10px max(20px, var(--safe-left));
      }
      .utility-actions { width: auto; }
      .container {
        padding: 32px max(20px, var(--safe-right)) 64px max(20px, var(--safe-left));
      }
      .cover-card { border-radius: 22px; margin-bottom: 28px; }
      .cover-hero-img { aspect-ratio: 16 / 9; max-height: 360px; }
      .cover-content { padding: 36px 28px 40px; }
      .section-card { border-radius: 18px; padding: 30px 26px; margin-bottom: 22px; }
      .footer-studio { margin-top: 32px; }
    }

    @media (min-width: 1024px) {
      .container {
        max-width: 820px;
        padding: 40px 24px 72px;
      }
    }

    @media (prefers-reduced-motion: reduce) {
      html { scroll-behavior: auto; }
      *, *::before, *::after {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
      }
    }

    @media print {
      .top-utility-bar, .no-print { display: none !important; }
      body { background: #fff; }
    }
  </style>
</head>
<body>

  <!-- Top Utility Bar -->
  <div class="top-utility-bar">
    <div class="brand-pill">
      <strong style="font-family:'Cormorant Garamond', serif; font-size:1.15rem; color:var(--accent);">nimantra studio</strong>
      <span style="color:var(--text-muted);">· <?= htmlspecialchars($order['no_pesanan']) ?></span>
      <?php if ($is_published): ?>
        <span class="status-pill published">✓ Resmi Diterbitkan</span>
      <?php else: ?>
        <span class="status-pill preview">● Pratinjau (<?= htmlspecialchars($order['status_produksi']) ?>)</span>
      <?php endif; ?>
    </div>

    <div class="utility-actions">
      <a href="<?= htmlspecialchars($back_url) ?>" class="u-btn"><?= htmlspecialchars($back_label) ?></a>
      <button type="button" class="u-btn" onclick="copyShareLink()">Salin Tautan Bagikan</button>
      <?php if ($has_draft_file): ?>
        <a href="<?= htmlspecialchars($draft_file_url) ?>" download class="u-btn u-btn-primary">Unduh Hasil Final ↓</a>
      <?php endif; ?>
      <button type="button" id="btnMusicToggle" class="u-btn" onclick="toggleAudio()">▶ Musik</button>
    </div>
  </div>

  <div class="container">
    <!-- Hero Cover Card -->
    <div class="cover-card">
      <?= render_invitation_hero($order) ?>
      <div class="cover-content">
        <div class="kicker"><?= $is_cetak ? 'UNDANGAN CETAK · PROOF RESMI' : ($is_video ? 'VIDEO UNDANGAN DIGITAL' : 'PERNIKAHAN') ?></div>
        <h1 class="couple-title">
          <?php if ($mempelai_2 !== ''): ?>
            <?= htmlspecialchars($mempelai_1) ?><span class="couple-amp">&amp;</span><?= htmlspecialchars($mempelai_2) ?>
          <?php else: ?>
            <?= htmlspecialchars($mempelai) ?>
          <?php endif; ?>
        </h1>
        <?php if ($nama_lengkap_w !== '' || $nama_lengkap_p !== ''): ?>
          <div style="font-size:0.86rem; color:var(--text-muted); margin-bottom:8px;">
            <?= htmlspecialchars(trim($nama_lengkap_w . ($nama_lengkap_w && $nama_lengkap_p ? ' & ' : '') . $nama_lengkap_p)) ?>
          </div>
        <?php endif; ?>
        <div class="event-meta-top">
          <?= htmlspecialchars($tgl_acara_upper) ?><?= $has_lokasi ? ' · ' . htmlspecialchars($lokasi_acara) : '' ?>
        </div>

        <div class="guest-box">
          <div style="font-size:0.74rem; color:var(--text-muted); margin-bottom:2px;">Kepada Yth. Bapak/Ibu/Saudara/i</div>
          <div style="font-size:1.05rem; font-weight:600; color:var(--text-main);"><?= htmlspecialchars($guest_name) ?></div>
        </div>

        <div>
          <button type="button" class="btn-open-inv" onclick="openInvitation()">
            Buka Detail Undangan ↓
          </button>
        </div>
      </div>
    </div>

    <!-- Main Detail Sections -->
    <div id="invitationDetails">
      <!-- Quote & Countdown -->
      <div class="section-card" style="text-align:center;">
        <div class="kicker"><?= htmlspecialchars($order['nama_desain'] ?? 'Sage Reverie') ?> · <?= htmlspecialchars($order['paket_nama'] ?? 'Website Signature') ?></div>
        <h2 class="section-heading">Dengan penuh rasa syukur</h2>
        <p style="max-width:540px; margin:0 auto; font-size:0.9rem; color:var(--text-muted);">
          Merupakan kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu pada hari bahagia pernikahan <strong><?= htmlspecialchars($mempelai) ?></strong>.
        </p>

        <div class="countdown-grid" id="countdownBox" data-date="<?= htmlspecialchars($order['tanggal_acara'] ?? '2026-12-20') ?>">
          <div class="cd-item"><div class="cd-num" id="cdDays">0</div><div class="cd-lbl">Hari</div></div>
          <div class="cd-item"><div class="cd-num" id="cdHours">0</div><div class="cd-lbl">Jam</div></div>
          <div class="cd-item"><div class="cd-num" id="cdMins">0</div><div class="cd-lbl">Menit</div></div>
          <div class="cd-item"><div class="cd-num" id="cdSecs">0</div><div class="cd-lbl">Detik</div></div>
        </div>
      </div>

      <!-- Event Schedule & Location -->
      <div class="section-card">
        <h2 class="section-heading">Waktu &amp; Tempat Acara</h2>
        <div class="event-grid">
          <div class="event-box">
            <h3>Akad Nikah</h3>
            <div style="font-weight:600; font-size:0.9rem; margin-bottom:4px;"><?= htmlspecialchars($tgl_acara_indo) ?></div>
            <div style="font-size:0.84rem; color:var(--text-muted);"><?= htmlspecialchars($jam_akad) ?></div>
          </div>
          <div class="event-box">
            <h3>Resepsi</h3>
            <div style="font-weight:600; font-size:0.9rem; margin-bottom:4px;"><?= htmlspecialchars($tgl_acara_indo) ?></div>
            <div style="font-size:0.84rem; color:var(--text-muted);"><?= htmlspecialchars($jam_resepsi) ?></div>
          </div>
        </div>

        <div style="text-align:center; margin-top:20px; padding-top:18px; border-top:1px solid var(--border-soft);">
          <div style="font-weight:600; font-size:0.92rem; margin-bottom:10px;">📍 <?= htmlspecialchars($lokasi_acara) ?></div>
          <?php if ($has_lokasi): ?>
            <a href="<?= htmlspecialchars($maps_url) ?>" target="_blank" rel="noopener noreferrer" class="u-btn u-btn-primary">Buka Peta Lokasi ↗</a>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($has_draft_file): ?>
      <!-- Hasil File Final dari Editor Studio -->
      <div class="section-card">
        <h2 class="section-heading">Hasil Final dari Studio</h2>
        <p style="text-align:center; font-size:0.84rem; color:var(--text-muted); margin-top:0;">
          Berkas final telah disiapkan oleh editor studio (<?= htmlspecialchars($order['nama_editor'] ?? 'Tim Nimantra') ?>).
        </p>
        <div style="text-align:center; margin-top:16px;">
          <?php if (in_array($draft_ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)): ?>
            <img src="<?= htmlspecialchars($draft_file_url) ?>" alt="Hasil Final Undangan" class="draft-media-img" loading="lazy" decoding="async">
          <?php elseif ($draft_ext === 'mp4' || $draft_ext === 'webm'): ?>
            <video controls class="draft-media-video">
              <source src="<?= htmlspecialchars($draft_file_url) ?>">
            </video>
          <?php elseif ($draft_ext === 'pdf'): ?>
            <iframe src="<?= htmlspecialchars($draft_file_url) ?>" class="draft-pdf-frame" title="Hasil Final Undangan PDF"></iframe>
          <?php endif; ?>
          <div>
            <a href="<?= htmlspecialchars($draft_file_url) ?>" download class="u-btn u-btn-primary">Unduh <?= htmlspecialchars(basename($draft_file)) ?> ↓</a>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Galeri Foto Prewedding -->
      <?php if (!empty($gallery_imgs)): ?>
      <div class="section-card">
        <h2 class="section-heading">Galeri Momen</h2>
        <div class="gallery-grid">
          <?php foreach ($gallery_imgs as $gImg): ?>
            <img src="<?= htmlspecialchars($gImg) ?>" alt="Momen <?= htmlspecialchars($mempelai) ?>" loading="lazy" decoding="async">
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- RSVP & Ucapan Tamu -->
      <?php if ($is_digital_web): ?>
      <div class="section-card no-print">
        <h2 class="section-heading">Konfirmasi Kehadiran &amp; Ucapan</h2>
        <form id="rsvpForm" onsubmit="submitWish(event)" style="display:flex; flex-direction:column; gap:12px; max-width:520px; margin:18px auto 0;">
          <input type="text" id="wishName" class="rsvp-input" placeholder="Nama Anda" required>
          <select id="wishAttend" class="rsvp-input">
            <option value="Hadir">InsyaAllah Hadir</option>
            <option value="Berhalangan">Maaf, Berhalangan Hadir</option>
          </select>
          <textarea id="wishText" rows="3" class="rsvp-input" placeholder="Tuliskan doa dan ucapan hangat untuk kedua mempelai..." required></textarea>
          <button type="submit" class="u-btn u-btn-primary" style="justify-content:center; padding:10px 18px;">Kirim Ucapan &amp; RSVP</button>
        </form>

        <div id="wishList" style="display:flex; flex-direction:column; gap:10px; max-width:520px; margin:20px auto 0;">
          <div class="wish-item">
            <strong>Keluarga Besar Nimantra</strong> · <span style="color:var(--accent); font-size:0.75rem;">Hadir</span>
            <div style="margin-top:2px; color:var(--text-muted);">Selamat menempuh hidup baru untuk <?= htmlspecialchars($mempelai) ?>. Semoga menjadi keluarga yang penuh berkah dan kebahagiaan.</div>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <div class="footer-studio">
      Diterbitkan melalui <strong>Nimantra Studio</strong> · Tema: <?= htmlspecialchars($tema) ?> · Musik: <?= htmlspecialchars($musik_latar) ?>
    </div>
  </div>

  <script>
    function copyShareLink() {
      const url = window.location.href;
      if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(() => alert('Tautan undangan terbit berhasil disalin!'));
      } else {
        prompt('Salin tautan undangan berikut:', url);
      }
    }

    function openInvitation() {
      const el = document.getElementById('invitationDetails');
      const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (el) el.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth' });
      if (!isPlaying && <?= $musik_otomatis ? 'true' : 'false' ?>) {
        toggleAudio();
      }
    }

    // Countdown
    (function initCountdown() {
      const box = document.getElementById('countdownBox');
      if (!box) return;
      const rawDate = (box.getAttribute('data-date') || '').trim();
      let targetTs = /^\d{4}-\d{2}-\d{2}$/.test(rawDate)
        ? new Date(rawDate + 'T08:00:00').getTime()
        : Date.parse(rawDate);
      if (isNaN(targetTs)) {
        document.getElementById('cdDays').textContent = '0';
        document.getElementById('cdHours').textContent = '0';
        document.getElementById('cdMins').textContent = '0';
        document.getElementById('cdSecs').textContent = '0';
        return;
      }
      function tick() {
        const diff = Math.max(0, targetTs - Date.now());
        document.getElementById('cdDays').textContent = Math.floor(diff / 86400000);
        document.getElementById('cdHours').textContent = Math.floor((diff % 86400000) / 3600000);
        document.getElementById('cdMins').textContent = Math.floor((diff % 3600000) / 60000);
        document.getElementById('cdSecs').textContent = Math.floor((diff % 60000) / 1000);
      }
      tick();
      setInterval(tick, 1000);
    })();

    // Background music: real audio file when available, with Web Audio chime fallback
    let audioCtx = null;
    let isPlaying = false;
    let audioTimer = null;
    const bgAudioUrl = <?= json_encode($sound_url) ?>;
    const bgAudio = bgAudioUrl && typeof Audio !== 'undefined' ? new Audio(bgAudioUrl) : null;
    if (bgAudio) {
      bgAudio.loop = true;
    }

    function playChord() {
      try {
        if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        if (audioCtx.state === 'suspended') audioCtx.resume();
        [261.63, 329.63, 392.00, 523.25].forEach((freq, idx) => {
          const osc = audioCtx.createOscillator();
          const gain = audioCtx.createGain();
          osc.type = 'triangle';
          osc.frequency.setValueAtTime(freq, audioCtx.currentTime + idx * 0.16);
          gain.gain.setValueAtTime(0.14, audioCtx.currentTime + idx * 0.16);
          gain.gain.exponentialRampToValueAtTime(0.0001, audioCtx.currentTime + idx * 0.16 + 1.8);
          osc.connect(gain);
          gain.connect(audioCtx.destination);
          osc.start(audioCtx.currentTime + idx * 0.16);
          osc.stop(audioCtx.currentTime + idx * 0.16 + 2.0);
        });
      } catch (e) {}
    }
    function startChimeFallback() {
      playChord();
      if (!audioTimer) {
        audioTimer = setInterval(playChord, 2400);
      }
    }
    function toggleAudio() {
      const btn = document.getElementById('btnMusicToggle');
      if (!isPlaying) {
        isPlaying = true;
        btn.textContent = '■ Jeda Musik';
        if (bgAudio) {
          const p = bgAudio.play();
          if (p && typeof p.catch === 'function') {
            p.catch(() => {
              if (isPlaying) startChimeFallback();
            });
          }
        } else {
          startChimeFallback();
        }
      } else {
        isPlaying = false;
        if (bgAudio) bgAudio.pause();
        if (audioTimer) {
          clearInterval(audioTimer);
          audioTimer = null;
        }
        btn.textContent = '▶ Musik';
      }
    }

    function submitWish(e) {
      e.preventDefault();
      const name = document.getElementById('wishName').value.trim();
      const attend = document.getElementById('wishAttend').value;
      const text = document.getElementById('wishText').value.trim();
      if (!name || !text) return;
      const list = document.getElementById('wishList');
      const div = document.createElement('div');
      div.className = 'wish-item';
      div.innerHTML = `<strong></strong> · <span style="color:var(--accent); font-size:0.75rem;"></span><div style="margin-top:2px; color:var(--text-muted);"></div>`;
      div.querySelector('strong').textContent = name;
      div.querySelector('span').textContent = attend;
      div.querySelector('div').textContent = text;
      list.prepend(div);
      e.target.reset();
    }
  </script>
</body>
</html>
