<?php
/**
 * NIMANTRA STUDIO - Public Published Portfolio API
 * Mengembalikan maksimal 3 cerita undangan terbaru yang sudah berstatus 'Selesai'
 * untuk ditampilkan pada Section 06 ("Cerita yang pernah kami rangkai.") di index.html.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$host = getenv('DB_HOST') ?: 'localhost';
$port = getenv('DB_PORT') ?: '3306';
$dbname = getenv('DB_NAME') ?: 'db_nimantra';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

function format_short_date_id($datetimeStr) {
    if (!$datetimeStr) return '';
    $ts = strtotime($datetimeStr);
    if (!$ts) return '';
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];
    return (int)date('j', $ts) . ' ' . ($bulan[(int)date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
}

function format_event_date_id($dateStr) {
    if (!$dateStr) return '';
    $ts = strtotime($dateStr);
    if (!$ts) return $dateStr;
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    return (int)date('j', $ts) . ' ' . ($bulan[(int)date('n', $ts)] ?? date('F', $ts)) . ' ' . date('Y', $ts);
}

$portfolios = [];

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $sql = "SELECT p.id_pesanan, p.no_pesanan, p.nama_mempelai, p.nama_pelanggan,
                   p.jenis_produk, p.kategori_produk, p.paket_nama, p.tema,
                   p.tanggal_acara, p.tgl_pesanan, p.lokasi_acara,
                   p.foto_sampul, p.foto_prewedding, p.draft_file, p.warna_tema, p.slug_undangan,
                   d.nama_desain, d.gambar_desain, d.jenis_label,
                   COALESCE(
                       (SELECT MAX(pa.created_at)
                        FROM pesanan_aktivitas pa
                        WHERE pa.id_pesanan = p.id_pesanan
                          AND (pa.aktivitas LIKE '%diterbitkan%' OR pa.aktivitas LIKE '%Selesai%')),
                       p.tgl_pesanan,
                       p.created_at
                   ) AS published_at
            FROM pesanan p
            LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain
            WHERE p.status_produksi = 'Selesai'
            ORDER BY published_at DESC, p.id_pesanan DESC
            LIMIT 3";

    $stmt = $pdo->query($sql);
    $rootDir = dirname(__DIR__);

    foreach ($stmt->fetchAll() as $row) {
        $rawCouple = trim($row['nama_mempelai'] ?: ($row['nama_pelanggan'] ?: 'Pasangan Nimantra'));
        $couple = preg_replace('/\s*&\s*/', ' & ', $rawCouple);

        // Tentukan gambar sampul kustom atau desain katalog yang sesuai
        $image = 'assets/img/' . ($row['gambar_desain'] ?: 'cat_sage_reverie.jpg');
        if (!is_file($rootDir . '/' . $image)) {
            $image = 'assets/img/cat_sage_reverie.jpg';
        }
        $hasCustomPhoto = false;

        $fotoSampul = trim($row['foto_sampul'] ?? '');
        if ($fotoSampul !== '' && is_file($rootDir . '/assets/uploads/prewedding/' . basename($fotoSampul))) {
            $image = 'assets/uploads/prewedding/' . basename($fotoSampul);
            $hasCustomPhoto = true;
        }

        if (!$hasCustomPhoto && !empty($row['foto_prewedding'])) {
            $decoded = json_decode($row['foto_prewedding'], true);
            if (is_array($decoded)) {
                foreach ($decoded as $fn) {
                    $fn = basename((string)$fn);
                    if ($fn !== '' && is_file($rootDir . '/assets/uploads/prewedding/' . $fn)) {
                        $image = 'assets/uploads/prewedding/' . $fn;
                        $hasCustomPhoto = true;
                        break;
                    }
                }
            }
        }

        if (!$hasCustomPhoto && !empty($row['draft_file'])) {
            $df = basename(trim($row['draft_file']));
            $ext = strtolower(pathinfo($df, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && is_file($rootDir . '/assets/uploads/drafts/' . $df)) {
                $image = 'assets/uploads/drafts/' . $df;
                $hasCustomPhoto = true;
            }
        }

        $warnaTema = trim($row['warna_tema'] ?? '#4F6550');
        if (!preg_match('/^#[0-9A-Fa-f]{3,6}$/', $warnaTema) || strtolower($warnaTema) === '#faf7f2') {
            $warnaTema = '#4F6550';
        }

        $designLabel = trim($row['nama_desain'] ?: ($row['tema'] ?: ($row['paket_nama'] ?: 'Kustom')));
        $publishedAt = $row['published_at'] ?: $row['tgl_pesanan'];
        $publishedLabel = format_short_date_id($publishedAt) ?: date('Y');
        $eventDateLabel = format_event_date_id($row['tanggal_acara'] ?? '');

        $portfolios[] = [
            'id' => (int)$row['id_pesanan'],
            'no_pesanan' => $row['no_pesanan'],
            'couple' => $couple,
            'design' => $designLabel,
            'paket' => $row['paket_nama'] ?: 'Undangan Nimantra',
            'tema' => $row['tema'] ?: 'Botanical Sage',
            'warna_tema' => $warnaTema,
            'tanggal_acara' => $eventDateLabel,
            'lokasi_acara' => trim($row['lokasi_acara'] ?? ''),
            'published_at' => $publishedAt,
            'published_label' => $publishedLabel,
            'meta' => 'Pernikahan · ' . $designLabel . ' · ' . $publishedLabel,
            'image' => $image,
            'has_custom_photo' => $hasCustomPhoto,
            'url' => 'undangan.php?id=' . (int)$row['id_pesanan'],
        ];
    }

    echo json_encode(['status' => 'ok', 'portfolios' => $portfolios], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'portfolios' => []]);
}
