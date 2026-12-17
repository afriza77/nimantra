<?php
/**
 * Migration Script: Dukungan Unggah Bukti Pembayaran Pelanggan & Verifikasi Admin
 */
try {
    $pdo = new PDO('mysql:host=localhost;dbname=db_nimantra;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    function addPayCol($pdo, $table, $col, $def) {
        $stmt = $pdo->query("SHOW COLUMNS FROM `$table` LIKE '$col'");
        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$col` $def");
            echo "Added $col to $table\n";
        } else {
            echo "$col already exists in $table\n";
        }
    }

    addPayCol($pdo, 'pembayaran', 'bukti_pembayaran', 'VARCHAR(255) NULL AFTER referensi_pembayaran');
    addPayCol($pdo, 'pembayaran', 'catatan_pembayaran', 'TEXT NULL AFTER bukti_pembayaran');
    addPayCol($pdo, 'pembayaran', 'bukti_diunggah_at', 'DATETIME NULL AFTER catatan_pembayaran');
    addPayCol($pdo, 'pembayaran', 'catatan_verifikasi', 'TEXT NULL AFTER diverifikasi_at');

    // Backfill pembayaran row untuk pesanan yang belum memiliki entri pembayaran
    $missing = $pdo->query("SELECT o.* FROM pesanan o LEFT JOIN pembayaran p ON o.id_pesanan = p.id_pesanan WHERE p.id_pembayaran IS NULL")->fetchAll();
    foreach ($missing as $ord) {
        $kode = $ord['kode_singkat'] ?: substr($ord['no_pesanan'], -4);
        $tglSrc = $ord['tgl_pesanan'] ?: date('Y-m-d H:i:s');
        $md = date('md', strtotime($tglSrc));
        $noInv = 'INV/2026/' . $md . '/' . $kode;
        $invSingkat = $md . '/' . $kode;
        $ref = 'NMT-PAY-' . $kode;
        $isPaid = ($ord['status_pembayaran'] === 'Lunas');

        $chk = $pdo->prepare("SELECT id_pembayaran FROM pembayaran WHERE no_invoice = ? LIMIT 1");
        $chk->execute([$noInv]);
        if ($chk->fetch()) {
            $noInv .= '-' . $ord['id_pesanan'];
        }

        $ins = $pdo->prepare("INSERT INTO pembayaran (id_pesanan, no_invoice, invoice_singkat, tgl_pembayaran, jumlah_bayar, metode, referensi_pembayaran, status_pembayaran, diverifikasi_oleh, diverifikasi_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $ins->execute([
            $ord['id_pesanan'],
            $noInv,
            $invSingkat,
            $isPaid ? $tglSrc : null,
            $ord['total_harga'],
            $ord['metode_pembayaran'] ?: 'QRIS',
            $ref,
            $ord['status_pembayaran'] ?: 'Belum dibayar',
            $isPaid ? 'Alya Salsabila' : null,
            $isPaid ? $tglSrc : null
        ]);
        echo "Backfilled pembayaran for order {$ord['no_pesanan']}\n";
    }

    // Pastikan direktori upload bukti pembayaran tersedia
    $uploadDir = __DIR__ . '/../assets/uploads/bukti_pembayaran';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
        echo "Created upload directory: $uploadDir\n";
    }

    echo "Payment proof migration completed successfully!\n";
} catch (Exception $e) {
    echo "Migration Error: " . $e->getMessage() . "\n";
    exit(1);
}
