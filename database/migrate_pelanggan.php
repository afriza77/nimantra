<?php
/**
 * Migration Script for Pelanggan / Pengguna Features
 */
try {
    $pdo = new PDO('mysql:host=localhost;dbname=db_nimantra;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    function addCol($pdo, $table, $col, $def) {
        $stmt = $pdo->query("SHOW COLUMNS FROM `$table` LIKE '$col'");
        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$col` $def");
            echo "Added $col to $table\n";
        } else {
            echo "$col already exists in $table\n";
        }
    }

    // Ensure all editor & customer columns exist in pesanan
    addCol($pdo, 'pesanan', 'progres_persen', 'INT DEFAULT 0');
    addCol($pdo, 'pesanan', 'tahap_editor', 'VARCHAR(50) DEFAULT "Draft awal"');
    addCol($pdo, 'pesanan', 'prioritas', 'VARCHAR(20) DEFAULT "Normal"');
    addCol($pdo, 'pesanan', 'catatan_revisi', 'TEXT NULL');
    addCol($pdo, 'pesanan', 'slug_undangan', 'VARCHAR(100) DEFAULT "nadia-farhan"');
    addCol($pdo, 'pesanan', 'tipografi_judul', 'VARCHAR(100) DEFAULT "Cormorant Garamond · 54 px"');
    addCol($pdo, 'pesanan', 'warna_tema', 'VARCHAR(30) DEFAULT "#4F6550"');
    addCol($pdo, 'pesanan', 'foto_sampul', 'VARCHAR(100) DEFAULT "cat_sage_reverie.jpg"');
    addCol($pdo, 'pesanan', 'musik_latar', 'VARCHAR(100) DEFAULT "Piano romantis.mp3"');
    addCol($pdo, 'pesanan', 'catatan_pesanan', 'TEXT NULL');
    addCol($pdo, 'pesanan', 'metode_pembayaran', 'VARCHAR(50) DEFAULT "QRIS"');

    // Users columns
    addCol($pdo, 'users', 'kode_anggota', 'VARCHAR(30) DEFAULT "USR-0087"');
    addCol($pdo, 'users', 'alamat_pengiriman', 'TEXT NULL');
    addCol($pdo, 'users', 'foto_profil', 'VARCHAR(255) DEFAULT NULL');
    addCol($pdo, 'users', 'google_connected', 'TINYINT(1) DEFAULT 1');
    addCol($pdo, 'users', 'tgl_bergabung', 'VARCHAR(50) DEFAULT "12 September 2026"');

    // Ulasan columns
    addCol($pdo, 'ulasan', 'id_user', 'INT DEFAULT NULL');
    addCol($pdo, 'ulasan', 'foto_ulasan', 'VARCHAR(255) NULL');
    addCol($pdo, 'ulasan', 'tampilkan_nama', 'TINYINT(1) DEFAULT 1');

    // Update Nadia Amalia
    $pdo->exec("UPDATE users SET 
        kode_anggota = 'USR-0087',
        alamat_pengiriman = 'Jl. Melati Raya No. 18, Cibinong, Bogor, Jawa Barat 16911',
        google_connected = 1,
        tgl_bergabung = '12 September 2026'
        WHERE id_user = 5
    ");
    echo "Updated Nadia Amalia profile in users table.\n";

    // Update Nadia Amalia order 1 (NMT-2026-0248)
    $pdo->exec("UPDATE pesanan SET
        catatan_pesanan = 'Nuansa sage lembut, foto prewedding dan musik instrumental.',
        metode_pembayaran = 'QRIS',
        progres_persen = 75,
        tahap_editor = 'Revisi 2'
        WHERE id_pesanan = 1
    ");

    // Insert completed orders for Nadia Amalia (Petal Motion & Kirana Paper)
    $stmt = $pdo->query("SELECT id_pesanan FROM pesanan WHERE no_pesanan = 'NMT-2026-0205'");
    if (!$stmt->fetch()) {
        $pdo->exec("INSERT INTO pesanan (no_pesanan, kode_singkat, id_user, id_desain, id_editor, nama_pelanggan, nama_mempelai, no_whatsapp, email, tanggal_acara, lokasi_acara, jenis_produk, kategori_produk, paket_nama, jumlah, subtotal, biaya_layanan, biaya_ongkir, total_harga, status_pembayaran, status_produksi, progres_persen, tahap_editor, prioritas, tgl_pesanan) VALUES
        ('NMT-2026-0205', '0205', 5, 3, 4, 'Nadia Amalia', 'Nadia & Farhan', '+6281212345678', 'nadia.amalia@gmail.com', '2026-12-20', 'Gedung Puri Begawan, Bogor', 'Digital · Video simple', 'video', 'Video Sinematik Simple', 1, 99000.00, 2500.00, 0.00, 101500.00, 'Lunas', 'Selesai', 100, 'Selesai', 'Normal', '2026-09-20 14:00:00')");
        echo "Inserted NMT-2026-0205.\n";
    }

    $stmt = $pdo->query("SELECT id_pesanan FROM pesanan WHERE no_pesanan = 'NMT-2026-0198'");
    if (!$stmt->fetch()) {
        $pdo->exec("INSERT INTO pesanan (no_pesanan, kode_singkat, id_user, id_desain, id_editor, nama_pelanggan, nama_mempelai, no_whatsapp, email, tanggal_acara, lokasi_acara, jenis_produk, kategori_produk, paket_nama, jumlah, subtotal, biaya_layanan, biaya_ongkir, total_harga, status_pembayaran, status_produksi, progres_persen, tahap_editor, prioritas, tgl_pesanan) VALUES
        ('NMT-2026-0198', '0198', 5, 5, 2, 'Nadia Amalia', 'Nadia & Farhan', '+6281212345678', 'nadia.amalia@gmail.com', '2026-12-20', 'Gedung Puri Begawan, Bogor', 'Cetak biasa · 100', 'cetak_biasa', 'Cetak Art Carton Minimalis', 100, 350000.00, 2500.00, 0.00, 352500.00, 'Lunas', 'Selesai', 100, 'Selesai', 'Normal', '2026-09-15 10:00:00')");
        echo "Inserted NMT-2026-0198.\n";
    }

    // Seed specific reviews for Nadia Amalia matching Mockup 16
    $stmt = $pdo->query("SELECT id_ulasan FROM ulasan WHERE nama_pelanggan = 'Nadia Amalia' AND nama_desain LIKE '%Petal Motion%'");
    if (!$stmt->fetch()) {
        $pdo->exec("INSERT INTO ulasan (id_pesanan, id_user, nama_pelanggan, nama_desain, rating, komentar, tgl_ulasan, kode_pesanan, is_verified, balasan_studio, status, tampilkan_nama) VALUES
        ((SELECT id_pesanan FROM pesanan WHERE no_pesanan = 'NMT-2026-0205' LIMIT 1), 5, 'Nadia Amalia', 'Petal Motion · Video simple', 5, 'Videonya manis dan pas untuk dibagikan ke keluarga. Prosesnya cepat dan musiknya cocok.', '28 September 2026', 'NMT-2026-0205', 1, 'Terima kasih, Kak Nadia. Semoga cerita bahagianya selalu hangat.', 'dipublikasikan', 1)");
        echo "Inserted Petal Motion review for Nadia.\n";
    }

    $stmt = $pdo->query("SELECT id_ulasan FROM ulasan WHERE nama_pelanggan = 'Nadia Amalia' AND nama_desain LIKE '%Kirana Paper%'");
    if (!$stmt->fetch()) {
        $pdo->exec("INSERT INTO ulasan (id_pesanan, id_user, nama_pelanggan, nama_desain, rating, komentar, tgl_ulasan, kode_pesanan, is_verified, balasan_studio, status, tampilkan_nama) VALUES
        ((SELECT id_pesanan FROM pesanan WHERE no_pesanan = 'NMT-2026-0198' LIMIT 1), 5, 'Nadia Amalia', 'Kirana Paper · Cetak biasa', 4, 'Hasil cetaknya rapi, warna sesuai proof. Paket diterima dengan aman.', '22 September 2026', 'NMT-2026-0198', 1, NULL, 'dipublikasikan', 1)");
        echo "Inserted Kirana Paper review for Nadia.\n";
    }

    // Ensure pembayaran table records for Nadia's orders
    $seed_invoices = [
        [
            'id_pesanan' => 1,
            'no_invoice' => 'INV/2026/1018/0248',
            'invoice_singkat' => 'INV/1018/0248',
            'tgl_pembayaran' => '2026-10-18 14:32:00',
            'jumlah_bayar' => 251500.00,
            'metode' => 'QRIS',
            'referensi' => 'NMT-PAY-0248',
            'status' => 'Lunas'
        ],
        [
            'id_pesanan' => 2,
            'no_invoice' => 'INV/2026/1020/0249',
            'invoice_singkat' => 'INV/1020/0249',
            'tgl_pembayaran' => '2026-10-20 09:00:00',
            'jumlah_bayar' => 1737500.00,
            'metode' => 'QRIS',
            'referensi' => 'NMT-PAY-0249',
            'status' => 'Belum dibayar'
        ],
        [
            'id_pesanan' => 11,
            'no_invoice' => 'INV/2026/1002/0211',
            'invoice_singkat' => 'INV/1002/0211',
            'tgl_pembayaran' => '2026-10-02 10:15:00',
            'jumlah_bayar' => 131500.00,
            'metode' => 'DANA',
            'referensi' => 'NMT-PAY-0211',
            'status' => 'Lunas'
        ],
        [
            'id_pesanan' => 12,
            'no_invoice' => 'INV/2026/0925/0187',
            'invoice_singkat' => 'INV/0925/0187',
            'tgl_pembayaran' => '2026-09-25 16:40:00',
            'jumlah_bayar' => 101500.00,
            'metode' => 'GoPay',
            'referensi' => 'NMT-PAY-0187',
            'status' => 'Lunas'
        ],
        [
            'id_pesanan' => 13,
            'no_invoice' => 'INV/2026/0914/0162',
            'invoice_singkat' => 'INV/0914/0162',
            'tgl_pembayaran' => '2026-09-14 11:20:00',
            'jumlah_bayar' => 382500.00,
            'metode' => 'QRIS',
            'referensi' => 'NMT-PAY-0162',
            'status' => 'Lunas'
        ]
    ];

    foreach ($seed_invoices as $inv) {
        $stmt = $pdo->prepare("SELECT id_pembayaran FROM pembayaran WHERE no_invoice = ? OR id_pesanan = ?");
        $stmt->execute([$inv['no_invoice'], $inv['id_pesanan']]);
        if (!$stmt->fetch()) {
            $stmtInsert = $pdo->prepare("INSERT INTO pembayaran (id_pesanan, no_invoice, invoice_singkat, tgl_pembayaran, jumlah_bayar, metode, referensi_pembayaran, status_pembayaran) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtInsert->execute([
                $inv['id_pesanan'],
                $inv['no_invoice'],
                $inv['invoice_singkat'],
                $inv['tgl_pembayaran'],
                $inv['jumlah_bayar'],
                $inv['metode'],
                $inv['referensi'],
                $inv['status']
            ]);
            echo "Inserted invoice {$inv['no_invoice']}\n";
        }
    }

    // Link user 5
    $pdo->exec("UPDATE ulasan SET id_user = 5 WHERE nama_pelanggan = 'Nadia Amalia'");

    echo "Migration completed successfully!\n";
} catch (Exception $e) {
    echo "Migration Error: " . $e->getMessage() . "\n";
}
