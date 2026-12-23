<?php
/**
 * NIMANTRA STUDIO - Public Active Catalog API
 * Mengembalikan daftar koleksi katalog yang berstatus 'Aktif' dari database
 * untuk ditampilkan secara realtime di index.html, katalog.html, dan pengguna/katalog.php.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$host = getenv('DB_HOST') ?: 'localhost';
$port = getenv('DB_PORT') ?: '3306';
$dbname = getenv('DB_NAME') ?: 'db_nimantra';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

function map_kategori_slug($jenisLabel) {
    $low = strtolower((string)$jenisLabel);
    if (strpos($low, 'website') !== false) return 'website';
    if (strpos($low, 'grafis') !== false) return 'grafis';
    if (strpos($low, 'video') !== false) return 'video';
    if (strpos($low, 'cetak premium') !== false) return 'cetak_premium';
    if (strpos($low, 'cetak biasa') !== false) return 'cetak_biasa';
    return 'website';
}

function map_style_slug($namaDesain, $jenisLabel) {
    $nameLow = strtolower((string)$namaDesain);
    if (strpos($nameLow, 'sage') !== false || strpos($nameLow, 'garden') !== false) return 'botanical';
    if (strpos($nameLow, 'ivory') !== false) return 'classic';
    if (strpos($nameLow, 'petal') !== false) return 'modern';
    if (strpos($nameLow, 'olive') !== false) return 'luxury';
    if (strpos($nameLow, 'kirana') !== false) return 'minimalist';
    $kat = map_kategori_slug($jenisLabel);
    if ($kat === 'cetak_premium') return 'luxury';
    if ($kat === 'cetak_biasa') return 'minimalist';
    if ($kat === 'video') return 'modern';
    if ($kat === 'grafis') return 'classic';
    return 'botanical';
}

function format_rupiah_api($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}

$catalogs = [];

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $hasSoundCol = (bool)$pdo->query("SHOW COLUMNS FROM desain_undangan LIKE 'sound_preview'")->fetch();
    $soundSelect = $hasSoundCol ? ', sound_preview' : '';

    $stmt = $pdo->query("
        SELECT id_desain, nama_desain, kode_katalog, jenis_label, gambar_desain{$soundSelect},
               harga, harga_unit, status, ketersediaan, nama_paket, isi_paket,
               estimasi_pengerjaan, min_order
        FROM desain_undangan
        WHERE status = 'Aktif'
        ORDER BY id_desain ASC
    ");

    while ($row = $stmt->fetch()) {
        $nama = $row['nama_desain'] ?? '';
        $jenis = $row['jenis_label'] ?? 'Website undangan';
        $hargaNum = (float)($row['harga'] ?? 0);
        $hargaUnit = trim((string)($row['harga_unit'] ?? 'paket'));
        $hargaFormatted = format_rupiah_api($hargaNum) . ($hargaUnit === '/ pcs' ? ' / pcs' : '');
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $nama), '-'));
        $gambar = !empty($row['gambar_desain']) ? $row['gambar_desain'] : 'cat_sage_reverie.jpg';
        $soundFile = !empty($row['sound_preview']) ? basename((string)$row['sound_preview']) : '';
        if ($soundFile !== '' && !file_exists(__DIR__ . '/../assets/audio/' . $soundFile)) {
            $soundFile = '';
        }
        if (
            $soundFile === '' &&
            stripos((string)$nama, 'nimantra') !== false &&
            (abs($hargaNum - 500000) < 0.01 || stripos((string)$jenis, 'cetak premium') !== false) &&
            file_exists(__DIR__ . '/../assets/audio/snd_nimantra_premium.mp3')
        ) {
            $soundFile = 'snd_nimantra_premium.mp3';
        }

        $catalogs[] = [
            'id_desain' => (int)$row['id_desain'],
            'nama_desain' => $nama,
            'slug' => $slug,
            'kode_katalog' => $row['kode_katalog'] ?? '',
            'jenis_label' => $jenis,
            'kategori_slug' => map_kategori_slug($jenis),
            'style_slug' => map_style_slug($nama, $jenis),
            'gambar_desain' => $gambar,
            'sound_preview' => $soundFile !== '' ? $soundFile : null,
            'harga' => $hargaNum,
            'harga_unit' => $hargaUnit,
            'harga_formatted' => $hargaFormatted,
            'ketersediaan' => $row['ketersediaan'] ?? 'Tersedia',
            'nama_paket' => $row['nama_paket'] ?? '',
            'isi_paket' => $row['isi_paket'] ?? '',
            'estimasi_pengerjaan' => $row['estimasi_pengerjaan'] ?? '',
            'min_order' => (int)($row['min_order'] ?? 1),
        ];
    }

    echo json_encode([
        'status' => 'ok',
        'count' => count($catalogs),
        'catalogs' => $catalogs,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal memuat katalog aktif.',
        'catalogs' => [],
    ], JSON_UNESCAPED_UNICODE);
}
