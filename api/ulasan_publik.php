<?php
/**
 * NIMANTRA STUDIO - Public Published Reviews API
 * Mengembalikan ulasan berstatus 'dipublikasikan' dengan dukungan pagination untuk halaman utama (index.html).
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$host = getenv('DB_HOST') ?: 'localhost';
$port = getenv('DB_PORT') ?: '3306';
$dbname = getenv('DB_NAME') ?: 'db_nimantra';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = max(1, min(12, (int)($_GET['limit'] ?? 3)));
$reviews = [];

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $total = (int)$pdo->query("SELECT COUNT(*) FROM ulasan WHERE status = 'dipublikasikan'")->fetchColumn();
    $total_pages = max(1, (int)ceil($total / $per_page));
    if ($page > $total_pages) {
        $page = $total_pages;
    }
    $offset = ($page - 1) * $per_page;

    $stmt = $pdo->prepare("SELECT u.id_ulasan, u.nama_pelanggan, u.nama_desain, u.rating, u.komentar, u.tgl_ulasan, u.balasan_studio, u.tampilkan_nama,
                                  p.nama_mempelai, p.paket_nama
                           FROM ulasan u
                           LEFT JOIN pesanan p ON u.id_pesanan = p.id_pesanan
                           WHERE u.status = 'dipublikasikan'
                           ORDER BY u.id_ulasan DESC
                           LIMIT ? OFFSET ?");
    $stmt->bindValue(1, $per_page, PDO::PARAM_INT);
    $stmt->bindValue(2, $offset, PDO::PARAM_INT);
    $stmt->execute();

    foreach ($stmt->fetchAll() as $row) {
        $showName = !isset($row['tampilkan_nama']) || (int)$row['tampilkan_nama'] === 1;
        $rawName = !empty($row['nama_mempelai']) ? $row['nama_mempelai'] : ($row['nama_pelanggan'] ?: 'Pasangan Nimantra');
        if (!$showName) {
            $first = mb_substr($row['nama_pelanggan'] ?: 'P', 0, 1);
            $author = $first . '*** · Pasangan Nimantra';
        } else {
            $author = $rawName;
        }

        $paketLabel = $row['nama_desain'] ?: ($row['paket_nama'] ?: 'Undangan Nimantra');

        $reviews[] = [
            'id' => (int)$row['id_ulasan'],
            'author' => $author,
            'paket' => $paketLabel,
            'rating' => max(1, min(5, (int)$row['rating'])),
            'komentar' => $row['komentar'],
            'tgl_ulasan' => $row['tgl_ulasan'],
            'balasan_studio' => $row['balasan_studio'] ?? ''
        ];
    }

    echo json_encode([
        'status' => 'ok',
        'page' => $page,
        'per_page' => $per_page,
        'total' => $total,
        'total_pages' => $total_pages,
        'reviews' => $reviews
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'page' => 1, 'per_page' => $per_page, 'total' => 0, 'total_pages' => 1, 'reviews' => []]);
}
