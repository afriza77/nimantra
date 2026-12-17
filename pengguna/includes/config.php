<?php
/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan
 * Database & Session Configuration
 * Matching Mockups: 05 (Dashboard), 08 (Profil), 11 (Pesanan / Checkout), 16 (Ulasan & Rating)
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

function getPelangganDB() {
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
            $pdo = false;
        }
    }
    return $pdo;
}

// Wajib login sebagai pelanggan/pengguna untuk mengakses Dashboard Pelanggan
if (empty($_SESSION['pelanggan_user']) || empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'user') {
    header('Location: ../masuk.html?role=pengguna&auth_required=1');
    exit;
}

// Sinkronisasi session dinamis dari database MySQL berdasarkan user_id login
$current_uid = $_SESSION['user_id'] ?? ($_SESSION['pelanggan_user']['id'] ?? null);

if ($current_uid && empty($_SESSION['pelanggan_switched'])) {
    // Pastikan session data selalu sinkron dengan database
    $pdo_conf = getPelangganDB();
    if ($pdo_conf) {
        $stmtConf = $pdo_conf->prepare("SELECT * FROM users WHERE id_user = ? LIMIT 1");
        $stmtConf->execute([$current_uid]);
        $uRow = $stmtConf->fetch();
        if ($uRow) {
            $_SESSION['user_id'] = (int)$uRow['id_user'];
            $_SESSION['nama'] = $uRow['nama'];
            $_SESSION['role'] = $uRow['role'];
            $_SESSION['email'] = $uRow['email'];
            $_SESSION['username'] = $uRow['username'];
            $_SESSION['pelanggan_user'] = [
                'id' => (int)$uRow['id_user'],
                'nama' => $uRow['nama'],
                'username' => $uRow['username'],
                'email' => $uRow['email'],
                'no_whatsapp' => $uRow['no_whatsapp'] ?? '',
                'role' => $uRow['role'],
                'kode_anggota' => $uRow['kode_anggota'] ?? ('USR-' . str_pad($uRow['id_user'], 4, '0', STR_PAD_LEFT)),
                'tgl_bergabung' => $uRow['tgl_bergabung'] ?? date('d F Y', strtotime($uRow['created_at'] ?? 'now')),
                'alamat_pengiriman' => $uRow['alamat_pengiriman'] ?? '',
                'foto_profil' => $uRow['foto_profil'] ?? '',
                'google_connected' => !empty($uRow['google_connected']),
                'title' => 'RUANG PENGGUNA'
            ];
        }
    }
}

// Fallback mock dataset for orders
function get_fallback_pelanggan_orders() {
    return [
        1 => [
            'id_pesanan' => 1,
            'no_pesanan' => 'NMT-2026-0248',
            'kode_singkat' => '0248',
            'id_user' => 5,
            'id_desain' => 1,
            'id_editor' => 2,
            'nama_pelanggan' => 'Nadia Amalia',
            'nama_mempelai' => 'Nadia & Farhan',
            'no_whatsapp' => '+6281212345678',
            'email' => 'nadia.amalia@gmail.com',
            'tanggal_acara' => '2026-12-20',
            'waktu_acara' => '11.00 - 14.00 WIB',
            'lokasi_acara' => 'Gedung Puri Begawan, Bogor',
            'jenis_produk' => 'Digital · Website',
            'kategori_produk' => 'website',
            'paket_nama' => 'Website Signature',
            'gambar_desain' => 'cat_sage_reverie.jpg',
            'jumlah' => 1,
            'subtotal' => 249000.00,
            'biaya_layanan' => 2500.00,
            'biaya_ongkir' => 0.00,
            'total_harga' => 251500.00,
            'status_pembayaran' => 'Lunas',
            'status_produksi' => 'Menunggu persetujuan',
            'progres_persen' => 75,
            'tahap_editor' => 'Revisi 2',
            'prioritas' => 'Tinggi',
            'catatan_pesanan' => 'Nuansa sage lembut, foto prewedding dan musik instrumental.',
            'catatan_revisi' => 'Mohon jam resepsi menjadi 11.00-14.00 WIB dan ganti foto sampul dengan foto nomor 3.',
            'editor_pesan' => 'Rani telah mengirim draft revisi kedua. Periksa detail nama dan acara sebelum menyetujui.',
            'tgl_pesanan' => '2026-10-18 14:32:00',
            'metode_bayar' => 'QRIS',
            'no_invoice' => 'INV/2026/1018/0248',
            'invoice_singkat' => '1018/0248'
        ],
        2 => [
            'id_pesanan' => 2,
            'no_pesanan' => 'NMT-2026-0249',
            'kode_singkat' => '0249',
            'id_user' => 5,
            'id_desain' => 4,
            'id_editor' => null,
            'nama_pelanggan' => 'Nadia Amalia',
            'nama_mempelai' => 'Nadia & Farhan',
            'no_whatsapp' => '+6281212345678',
            'email' => 'nadia.amalia@gmail.com',
            'tanggal_acara' => '2026-12-20',
            'waktu_acara' => '11.00 - 14.00 WIB',
            'lokasi_acara' => 'Gedung Puri Begawan, Bogor',
            'jenis_produk' => 'Cetak premium · 200',
            'kategori_produk' => 'cetak_premium',
            'paket_nama' => 'Cetak Premium Linen',
            'gambar_desain' => 'cat_olive_vow.jpg',
            'jumlah' => 200,
            'subtotal' => 1700000.00,
            'biaya_layanan' => 2500.00,
            'biaya_ongkir' => 35000.00,
            'total_harga' => 1737500.00,
            'status_pembayaran' => 'Belum dibayar',
            'status_produksi' => 'Belum diproduksi',
            'progres_persen' => 0,
            'tahap_editor' => 'Menunggu antrean',
            'prioritas' => 'Normal',
            'catatan_pesanan' => 'Kertas linen textured, amplop sage green, segel lilin emas.',
            'editor_pesan' => 'Menunggu pembayaran diverifikasi sebelum diteruskan ke meja produksi.',
            'tgl_pesanan' => '2026-10-20 11:15:00',
            'metode_bayar' => 'QRIS',
            'no_invoice' => 'INV/2026/1020/0249',
            'invoice_singkat' => '1020/0249'
        ],
        3 => [
            'id_pesanan' => 11,
            'no_pesanan' => 'NMT-2026-0211',
            'kode_singkat' => '0211',
            'id_user' => 5,
            'id_desain' => 2,
            'id_editor' => 2,
            'nama_pelanggan' => 'Nadia Amalia',
            'nama_mempelai' => 'Nadia & Farhan',
            'no_whatsapp' => '+6281212345678',
            'email' => 'nadia.amalia@gmail.com',
            'tanggal_acara' => '2026-12-20',
            'waktu_acara' => '11.00 - 14.00 WIB',
            'lokasi_acara' => 'Gedung Puri Begawan, Bogor',
            'jenis_produk' => 'Digital · Grafis',
            'kategori_produk' => 'grafis',
            'paket_nama' => 'Grafis Eksklusif',
            'nama_desain' => 'Ivory Letter',
            'gambar_desain' => 'cat_ivory_letter.jpg',
            'jumlah' => 1,
            'subtotal' => 129000.00,
            'biaya_layanan' => 2500.00,
            'biaya_ongkir' => 0.00,
            'total_harga' => 131500.00,
            'status_pembayaran' => 'Lunas',
            'status_produksi' => 'Selesai',
            'progres_persen' => 100,
            'tahap_editor' => 'Selesai',
            'prioritas' => 'Normal',
            'catatan_pesanan' => 'Desain satu lembar format Instagram story dan PDF print.',
            'tgl_pesanan' => '2026-10-02 10:20:00',
            'tgl_selesai' => '5 Oktober 2026',
            'metode_bayar' => 'DANA',
            'no_invoice' => 'INV/2026/1002/0211',
            'invoice_singkat' => '1002/0211'
        ],
        4 => [
            'id_pesanan' => 12,
            'no_pesanan' => 'NMT-2026-0205',
            'kode_singkat' => '0205',
            'id_user' => 5,
            'id_desain' => 3,
            'id_editor' => 4,
            'nama_pelanggan' => 'Nadia Amalia',
            'nama_mempelai' => 'Nadia & Farhan',
            'no_whatsapp' => '+6281212345678',
            'email' => 'nadia.amalia@gmail.com',
            'tanggal_acara' => '2026-12-20',
            'lokasi_acara' => 'Gedung Puri Begawan, Bogor',
            'jenis_produk' => 'Video simple',
            'kategori_produk' => 'video',
            'paket_nama' => 'Video Sinematik Simple',
            'nama_desain' => 'Petal Motion',
            'gambar_desain' => 'cat_petal_motion.jpg',
            'jumlah' => 1,
            'subtotal' => 99000.00,
            'biaya_layanan' => 2500.00,
            'biaya_ongkir' => 0.00,
            'total_harga' => 101500.00,
            'status_pembayaran' => 'Lunas',
            'status_produksi' => 'Selesai',
            'progres_persen' => 100,
            'tahap_editor' => 'Selesai',
            'prioritas' => 'Normal',
            'tgl_pesanan' => '2026-09-20 14:00:00',
            'tgl_selesai' => '28 September 2026',
            'metode_bayar' => 'GoPay',
            'no_invoice' => 'INV/2026/0920/0205',
            'invoice_singkat' => '0920/0205'
        ],
        5 => [
            'id_pesanan' => 13,
            'no_pesanan' => 'NMT-2026-0198',
            'kode_singkat' => '0198',
            'id_user' => 5,
            'id_desain' => 5,
            'id_editor' => 2,
            'nama_pelanggan' => 'Nadia Amalia',
            'nama_mempelai' => 'Nadia & Farhan',
            'no_whatsapp' => '+6281212345678',
            'email' => 'nadia.amalia@gmail.com',
            'tanggal_acara' => '2026-12-20',
            'lokasi_acara' => 'Gedung Puri Begawan, Bogor',
            'jenis_produk' => 'Cetak biasa · 100',
            'kategori_produk' => 'cetak_biasa',
            'paket_nama' => 'Cetak Art Carton Minimalis',
            'nama_desain' => 'Kirana Paper',
            'gambar_desain' => 'cat_kirana_paper.jpg',
            'jumlah' => 100,
            'subtotal' => 350000.00,
            'biaya_layanan' => 2500.00,
            'biaya_ongkir' => 0.00,
            'total_harga' => 352500.00,
            'status_pembayaran' => 'Lunas',
            'status_produksi' => 'Selesai',
            'progres_persen' => 100,
            'tahap_editor' => 'Selesai',
            'prioritas' => 'Normal',
            'tgl_pesanan' => '2026-09-15 10:00:00',
            'tgl_selesai' => '22 September 2026',
            'metode_bayar' => 'QRIS',
            'no_invoice' => 'INV/2026/0915/0198',
            'invoice_singkat' => '0915/0198'
        ]
    ];
}

// Fallback reviews matching Mockup 16
function get_fallback_pelanggan_reviews() {
    return [
        'submitted' => [
            [
                'id_ulasan' => 1,
                'nama_desain' => 'Petal Motion · Video simple',
                'rating' => 5,
                'komentar' => 'Videonya manis dan pas untuk dibagikan ke keluarga. Prosesnya cepat dan musiknya cocok.',
                'tgl_ulasan' => '28 September 2026',
                'balasan_studio' => 'Terima kasih, Kak Nadia. Semoga cerita bahagianya selalu hangat.',
                'status' => 'dipublikasikan',
                'penulis' => 'Nadia Amalia'
            ],
            [
                'id_ulasan' => 2,
                'nama_desain' => 'Kirana Paper · Cetak biasa',
                'rating' => 4,
                'komentar' => 'Hasil cetaknya rapi, warna sesuai proof. Paket diterima dengan aman.',
                'tgl_ulasan' => '22 September 2026',
                'balasan_studio' => null,
                'status' => 'dipublikasikan',
                'penulis' => 'Nadia Amalia'
            ]
        ],
        'pending' => [
            [
                'id_pesanan' => 11,
                'no_pesanan' => 'NMT-2026-0211',
                'nama_desain' => 'Ivory Letter',
                'jenis_produk' => 'Desain grafis undangan',
                'tgl_selesai' => '5 Oktober 2026',
                'gambar_desain' => 'cat_ivory_letter.jpg',
                'mempelai' => 'Nadia & Farhan',
                'default_rating' => 5,
                'default_text' => 'Desainnya lembut dan detail nama tertata rapi. Komunikasi dengan editor sangat membantu sampai hasil akhirnya sesuai harapan.'
            ]
        ]
    ];
}

// User activity log matching Mockup 08
function get_pelanggan_activities() {
    return [
        [
            'waktu' => 'Hari ini, 09.12',
            'aktivitas' => 'Membuka draft revisi kedua',
            'no_pesanan' => 'NMT-2026-0248'
        ],
        [
            'waktu' => '21 Okt, 15.40',
            'aktivitas' => 'Mengirim detail acara',
            'no_pesanan' => 'NMT-2026-0248'
        ],
        [
            'waktu' => '18 Okt, 14.32',
            'aktivitas' => 'Pembayaran QRIS berhasil',
            'no_pesanan' => 'NMT-2026-0248'
        ],
        [
            'waktu' => '18 Okt, 14.20',
            'aktivitas' => 'Memesan Sage Reverie',
            'no_pesanan' => 'NMT-2026-0248'
        ]
    ];
}
