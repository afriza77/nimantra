<?php
/**
 * NIMANTRA STUDIO - Admin Actions & API Processing
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();
$action = $_REQUEST['action'] ?? '';

switch ($action) {

    // 1. Verifikasi Pembayaran Lunas (Pesanan & Pembayaran)
    case 'verify_payment':
        $id_pembayaran = (int)($_POST['id_pembayaran'] ?? 0);
        $id_pesanan_post = (int)($_POST['id_pesanan'] ?? 0);
        $redirect = $_POST['redirect'] ?? 'transaksi.php';
        $adminName = $_SESSION['admin_user']['nama'] ?? 'Alya Salsabila';
        $adminShort = explode(' ', trim($adminName))[0] ?: 'Admin';

        $bayar = null;
        if ($id_pembayaran > 0) {
            $stmt = $pdo->prepare("SELECT p.*, o.id_pesanan, o.no_pesanan, o.nama_pelanggan FROM pembayaran p JOIN pesanan o ON p.id_pesanan = o.id_pesanan WHERE p.id_pembayaran = ?");
            $stmt->execute([$id_pembayaran]);
            $bayar = $stmt->fetch();
        } elseif ($id_pesanan_post > 0) {
            $stmt = $pdo->prepare("SELECT p.*, o.id_pesanan, o.no_pesanan, o.nama_pelanggan FROM pembayaran p JOIN pesanan o ON p.id_pesanan = o.id_pesanan WHERE p.id_pesanan = ? ORDER BY p.id_pembayaran DESC LIMIT 1");
            $stmt->execute([$id_pesanan_post]);
            $bayar = $stmt->fetch();

            if (!$bayar) {
                $stmtOrd = $pdo->prepare("SELECT * FROM pesanan WHERE id_pesanan = ? LIMIT 1");
                $stmtOrd->execute([$id_pesanan_post]);
                $ord = $stmtOrd->fetch();
                if ($ord) {
                    $kode = $ord['kode_singkat'] ?: substr($ord['no_pesanan'], -4);
                    $noInv = 'INV/2026/' . date('md') . '/' . $kode;
                    $invSingkat = date('md') . '/' . $kode;
                    $chk = $pdo->prepare("SELECT id_pembayaran FROM pembayaran WHERE no_invoice = ? LIMIT 1");
                    $chk->execute([$noInv]);
                    if ($chk->fetch()) $noInv .= '-' . $ord['id_pesanan'];

                    $ins = $pdo->prepare("INSERT INTO pembayaran (id_pesanan, no_invoice, invoice_singkat, tgl_pembayaran, jumlah_bayar, metode, referensi_pembayaran, status_pembayaran) VALUES (?, ?, ?, NOW(), ?, ?, ?, 'Perlu verifikasi')");
                    $ins->execute([$ord['id_pesanan'], $noInv, $invSingkat, $ord['total_harga'], $ord['metode_pembayaran'] ?: 'QRIS', 'NMT-PAY-' . $kode]);
                    $newPayId = (int)$pdo->lastInsertId();

                    $stmt->execute([$id_pesanan_post]);
                    $bayar = $stmt->fetch();
                }
            }
        }

        if ($bayar) {
            $updPay = $pdo->prepare("UPDATE pembayaran SET status_pembayaran = 'Lunas', tgl_pembayaran = COALESCE(tgl_pembayaran, NOW()), diverifikasi_oleh = ?, diverifikasi_at = NOW(), catatan_verifikasi = NULL WHERE id_pembayaran = ?");
            $updPay->execute([$adminName, $bayar['id_pembayaran']]);

            $updPesanan = $pdo->prepare("UPDATE pesanan 
                SET status_pembayaran = 'Lunas',
                    status_produksi = CASE WHEN status_produksi = 'Belum diproduksi' THEN 'Data diterima' ELSE status_produksi END,
                    progres_persen = GREATEST(COALESCE(progres_persen, 0), 30)
                WHERE id_pesanan = ?");
            $updPesanan->execute([$bayar['id_pesanan']]);

            $logStmt = $pdo->prepare("INSERT INTO pesanan_aktivitas (id_pesanan, waktu, aktivitas, oleh) VALUES (?, ?, ?, ?)");
            $waktu = date('d M · H.i');
            $logStmt->execute([$bayar['id_pesanan'], $waktu, 'Pembayaran & pesanan diverifikasi Lunas oleh Admin', $adminShort]);

            set_flash_message('success', "✓ Pembayaran invoice {$bayar['no_invoice']} ({$bayar['no_pesanan']}) untuk {$bayar['nama_pelanggan']} berhasil diverifikasi Lunas.");
        } else {
            set_flash_message('danger', 'Data pembayaran pesanan tidak ditemukan.');
        }
        header("Location: $redirect");
        exit;

    // 1b. Tolak / Minta Upload Ulang Bukti Pembayaran
    case 'reject_payment':
        $id_pembayaran = (int)($_POST['id_pembayaran'] ?? 0);
        $id_pesanan_post = (int)($_POST['id_pesanan'] ?? 0);
        $alasan = trim($_POST['catatan_verifikasi'] ?? '');
        if ($alasan === '') {
            $alasan = 'Bukti pembayaran belum sesuai atau kurang jelas. Silakan unggah ulang bukti transfer yang valid.';
        }
        $redirect = $_POST['redirect'] ?? 'transaksi.php';
        $adminName = $_SESSION['admin_user']['nama'] ?? 'Alya Salsabila';
        $adminShort = explode(' ', trim($adminName))[0] ?: 'Admin';

        $bayar = null;
        if ($id_pembayaran > 0) {
            $stmt = $pdo->prepare("SELECT p.*, o.id_pesanan, o.no_pesanan, o.nama_pelanggan FROM pembayaran p JOIN pesanan o ON p.id_pesanan = o.id_pesanan WHERE p.id_pembayaran = ?");
            $stmt->execute([$id_pembayaran]);
            $bayar = $stmt->fetch();
        } elseif ($id_pesanan_post > 0) {
            $stmt = $pdo->prepare("SELECT p.*, o.id_pesanan, o.no_pesanan, o.nama_pelanggan FROM pembayaran p JOIN pesanan o ON p.id_pesanan = o.id_pesanan WHERE p.id_pesanan = ? ORDER BY p.id_pembayaran DESC LIMIT 1");
            $stmt->execute([$id_pesanan_post]);
            $bayar = $stmt->fetch();
        }

        if ($bayar) {
            $updPay = $pdo->prepare("UPDATE pembayaran SET status_pembayaran = 'Belum dibayar', diverifikasi_oleh = ?, diverifikasi_at = NOW(), catatan_verifikasi = ? WHERE id_pembayaran = ?");
            $updPay->execute([$adminName, $alasan, $bayar['id_pembayaran']]);

            $updPes = $pdo->prepare("UPDATE pesanan SET status_pembayaran = 'Belum dibayar' WHERE id_pesanan = ?");
            $updPes->execute([$bayar['id_pesanan']]);

            $logStmt = $pdo->prepare("INSERT INTO pesanan_aktivitas (id_pesanan, waktu, aktivitas, oleh) VALUES (?, ?, ?, ?)");
            $waktu = date('d M · H.i');
            $logStmt->execute([$bayar['id_pesanan'], $waktu, 'Bukti pembayaran ditolak: ' . substr($alasan, 0, 120), $adminShort]);

            set_flash_message('warning', "Bukti pembayaran {$bayar['no_pesanan']} ditolak. Pelanggan akan diminta mengunggah ulang bukti pembayaran.");
        }
        header("Location: $redirect");
        exit;

    // 2. Simpan / Ubah Penugasan Editor
    case 'assign_editor':
        $id_pesanan = (int)($_POST['id_pesanan'] ?? 0);
        $id_editor = !empty($_POST['id_editor']) ? (int)$_POST['id_editor'] : null;
        $deadline_draft = trim($_POST['deadline_draft'] ?? '');
        $redirect = $_POST['redirect'] ?? 'pesanan.php';

        if ($id_pesanan > 0) {
            $upd = $pdo->prepare("UPDATE pesanan SET id_editor = ?, deadline_draft = ? WHERE id_pesanan = ?");
            $upd->execute([$id_editor, $deadline_draft, $id_pesanan]);

            $editorName = 'Editor';
            if ($id_editor) {
                $edStmt = $pdo->prepare("SELECT nama FROM users WHERE id_user = ?");
                $edStmt->execute([$id_editor]);
                $ed = $edStmt->fetch();
                if ($ed) $editorName = $ed['nama'];
            }

            // Log aktivitas
            $waktu = date('d M · H.i');
            $actText = $id_editor ? "Penugasan editor ke $editorName (Deadline: $deadline_draft)" : "Penugasan editor dibatalkan";
            $logStmt = $pdo->prepare("INSERT INTO pesanan_aktivitas (id_pesanan, waktu, aktivitas, oleh) VALUES (?, ?, ?, ?)");
            $logStmt->execute([$id_pesanan, $waktu, $actText, 'Alya']);

            set_flash_message('success', "Penugasan pesanan berhasil disimpan. Editor: $editorName.");
        }
        header("Location: $redirect");
        exit;

    // 3. Simpan Catatan Internal Pesanan
    case 'save_order_notes':
        $id_pesanan = (int)($_POST['id_pesanan'] ?? 0);
        $catatan_admin = trim($_POST['catatan_admin'] ?? '');
        $redirect = $_POST['redirect'] ?? "pesanan-detail.php?id=$id_pesanan";

        if ($id_pesanan > 0) {
            $upd = $pdo->prepare("UPDATE pesanan SET catatan_admin = ? WHERE id_pesanan = ?");
            $upd->execute([$catatan_admin, $id_pesanan]);
            set_flash_message('success', "Catatan internal pesanan berhasil diperbarui.");
        }
        header("Location: $redirect");
        exit;

    // 4. Update Status Produksi Pesanan
    case 'update_production_status':
        $id_pesanan = (int)($_POST['id_pesanan'] ?? 0);
        $status_produksi = trim($_POST['status_produksi'] ?? '');
        $redirect = $_POST['redirect'] ?? "pesanan-detail.php?id=$id_pesanan";

        if ($id_pesanan > 0 && !empty($status_produksi)) {
            $upd = $pdo->prepare("UPDATE pesanan SET status_produksi = ? WHERE id_pesanan = ?");
            $upd->execute([$status_produksi, $id_pesanan]);

            $waktu = date('d M · H.i');
            $logStmt = $pdo->prepare("INSERT INTO pesanan_aktivitas (id_pesanan, waktu, aktivitas, oleh) VALUES (?, ?, ?, ?)");
            $logStmt->execute([$id_pesanan, $waktu, "Status produksi diubah menjadi: $status_produksi", 'Alya']);

            set_flash_message('success', "Status produksi pesanan diperbarui menjadi: $status_produksi.");
        }
        header("Location: $redirect");
        exit;

    // 5. Update Paket Desain Katalog
    case 'update_catalog_package':
        $id_desain = (int)($_POST['id_desain'] ?? 1);
        $nama_paket = trim($_POST['nama_paket'] ?? '');
        $harga = (float)str_replace(['Rp', '.', ','], ['', '', ''], $_POST['harga'] ?? '0');
        $isi_paket = trim($_POST['isi_paket'] ?? '');
        $estimasi = trim($_POST['estimasi_pengerjaan'] ?? '2-3 hari kerja');
        $ketersediaan = trim($_POST['ketersediaan'] ?? 'Tersedia');

        $upd = $pdo->prepare("UPDATE desain_undangan SET nama_paket = ?, harga = ?, isi_paket = ?, estimasi_pengerjaan = ?, ketersediaan = ? WHERE id_desain = ?");
        $upd->execute([$nama_paket, $harga, $isi_paket, $estimasi, $ketersediaan, $id_desain]);

        set_flash_message('success', "Perubahan paket berhasil disimpan ke etalase.");
        header("Location: katalog.php");
        exit;

    // 5b. Arsipkan / Aktifkan Kembali Desain Katalog
    case 'toggle_catalog_status':
        $id_desain = (int)($_POST['id_desain'] ?? 0);
        $new_status = (($_POST['status'] ?? '') === 'Aktif') ? 'Aktif' : 'Diarsipkan';
        $redirect = $_POST['redirect'] ?? 'katalog.php';
        if (strpos($redirect, 'katalog.php') !== 0) {
            $redirect = 'katalog.php';
        }

        if ($id_desain > 0) {
            $stmt = $pdo->prepare("SELECT id_desain, nama_desain FROM desain_undangan WHERE id_desain = ?");
            $stmt->execute([$id_desain]);
            $desain = $stmt->fetch();

            if ($desain) {
                $upd = $pdo->prepare("UPDATE desain_undangan SET status = ? WHERE id_desain = ?");
                $upd->execute([$new_status, $id_desain]);

                if ($new_status === 'Diarsipkan') {
                    set_flash_message('success', "Koleksi {$desain['nama_desain']} berhasil diarsipkan.");
                } else {
                    set_flash_message('success', "Koleksi {$desain['nama_desain']} berhasil diaktifkan kembali.");
                }
            } else {
                set_flash_message('danger', 'Data koleksi katalog tidak ditemukan.');
            }
        }
        header("Location: $redirect");
        exit;

    // 5c. Tambah Desain Katalog Baru
    case 'create_catalog_design':
        $nama_desain = trim($_POST['nama_desain'] ?? '');
        $nama_paket = trim($_POST['nama_paket'] ?? '');
        $id_kategori = (int)($_POST['id_kategori'] ?? 1);
        $kode_katalog = strtoupper(trim($_POST['kode_katalog'] ?? ''));
        $harga_raw = str_replace(['Rp', '.', ',', ' '], ['', '', '', ''], $_POST['harga'] ?? '0');
        $harga = (float)$harga_raw;
        $harga_unit = (($_POST['harga_unit'] ?? 'paket') === '/ pcs') ? '/ pcs' : 'paket';
        $min_order = max(1, (int)($_POST['min_order'] ?? 1));
        $isi_paket = trim($_POST['isi_paket'] ?? '');
        $estimasi = trim($_POST['estimasi_pengerjaan'] ?? '2-3 hari kerja');
        if ($estimasi === '') $estimasi = '2-3 hari kerja';
        $ketersediaan = (($_POST['ketersediaan'] ?? 'Tersedia') === 'Habis') ? 'Habis' : 'Tersedia';
        $status = (($_POST['status'] ?? 'Aktif') === 'Diarsipkan') ? 'Diarsipkan' : 'Aktif';

        $jenisMap = [
            1 => 'Website undangan',
            2 => 'Desain grafis undangan',
            3 => 'Video undangan simple',
            4 => 'Cetak premium',
            5 => 'Cetak biasa',
        ];
        if (!isset($jenisMap[$id_kategori])) {
            $id_kategori = 1;
        }
        $jenis_label = $jenisMap[$id_kategori];

        if ($nama_desain === '' || $nama_paket === '' || $isi_paket === '' || $harga <= 0) {
            set_flash_message('danger', 'Nama desain, nama paket, harga jual, dan isi paket wajib diisi dengan benar.');
            header('Location: tambah-desain.php');
            exit;
        }

        // Validasi & upload foto preview (wajib)
        if (!isset($_FILES['gambar_desain']) || $_FILES['gambar_desain']['error'] !== UPLOAD_ERR_OK) {
            set_flash_message('danger', 'Foto preview undangan wajib diunggah.');
            header('Location: tambah-desain.php');
            exit;
        }

        $imgFile = $_FILES['gambar_desain'];
        $imgExt = strtolower(pathinfo($imgFile['name'], PATHINFO_EXTENSION));
        $allowedImg = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($imgExt, $allowedImg, true) || $imgFile['size'] > 5 * 1024 * 1024) {
            set_flash_message('danger', 'Format foto harus JPG, PNG, atau WebP dengan ukuran maksimal 5 MB.');
            header('Location: tambah-desain.php');
            exit;
        }

        $imgDir = dirname(__DIR__) . '/assets/img/';
        if (!is_dir($imgDir)) {
            @mkdir($imgDir, 0775, true);
        }
        $slugSafe = preg_replace('/[^a-z0-9]+/', '_', strtolower($nama_desain));
        $slugSafe = trim($slugSafe, '_') ?: 'desain';
        $gambarFilename = 'cat_' . $slugSafe . '_' . time() . '_' . mt_rand(100, 999) . '.' . $imgExt;
        if (!move_uploaded_file($imgFile['tmp_name'], $imgDir . $gambarFilename)) {
            set_flash_message('danger', 'Gagal menyimpan file foto preview ke server.');
            header('Location: tambah-desain.php');
            exit;
        }

        // Validasi & upload sound preview (opsional)
        $soundFilename = null;
        if (isset($_FILES['sound_preview']) && $_FILES['sound_preview']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['sound_preview']['error'] !== UPLOAD_ERR_OK) {
                set_flash_message('danger', 'Terjadi kesalahan saat mengunggah file sound.');
                header('Location: tambah-desain.php');
                exit;
            }
            $sndFile = $_FILES['sound_preview'];
            $sndExt = strtolower(pathinfo($sndFile['name'], PATHINFO_EXTENSION));
            $allowedSnd = ['mp3', 'wav', 'ogg', 'm4a'];
            if (!in_array($sndExt, $allowedSnd, true) || $sndFile['size'] > 10 * 1024 * 1024) {
                set_flash_message('danger', 'Format sound harus MP3, WAV, OGG, atau M4A dengan ukuran maksimal 10 MB.');
                header('Location: tambah-desain.php');
                exit;
            }
            $sndDir = dirname(__DIR__) . '/assets/audio/';
            if (!is_dir($sndDir) && !@mkdir($sndDir, 0775, true)) {
                set_flash_message('danger', 'Direktori penyimpanan sound tidak dapat dibuat di server.');
                header('Location: tambah-desain.php');
                exit;
            }
            if (!is_writable($sndDir)) {
                set_flash_message('danger', 'Direktori penyimpanan sound tidak memiliki izin tulis.');
                header('Location: tambah-desain.php');
                exit;
            }
            $soundFilename = 'snd_' . $slugSafe . '_' . time() . '_' . mt_rand(100, 999) . '.' . $sndExt;
            if (!@move_uploaded_file($sndFile['tmp_name'], $sndDir . $soundFilename)) {
                set_flash_message('danger', 'Gagal menyimpan file sound ke server.');
                header('Location: tambah-desain.php');
                exit;
            }
        }

        // Pastikan kolom sound_preview tersedia di tabel desain_undangan
        try {
            $colCheck = $pdo->query("SHOW COLUMNS FROM desain_undangan LIKE 'sound_preview'")->fetch();
            if (!$colCheck) {
                $pdo->exec("ALTER TABLE desain_undangan ADD COLUMN sound_preview VARCHAR(255) NULL DEFAULT NULL AFTER gambar_desain");
            }
        } catch (Throwable $e) {
            // Lanjutkan tanpa menghentikan proses jika hak ALTER tidak tersedia
        }

        if ($kode_katalog === '') {
            $words = preg_split('/\s+/', trim($nama_desain));
            $initials = '';
            foreach ($words as $w) {
                if ($w !== '') $initials .= strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $w), 0, 1));
            }
            $initials = substr($initials ?: 'NM', 0, 3);
            $nextNum = (int)$pdo->query("SELECT COALESCE(MAX(id_desain), 0) + 1 FROM desain_undangan")->fetchColumn();
            $kode_katalog = sprintf('CAT-%s-%02d', $initials, $nextNum);
        }

        try {
            $hasSoundCol = (bool)$pdo->query("SHOW COLUMNS FROM desain_undangan LIKE 'sound_preview'")->fetch();
            if ($hasSoundCol) {
                $ins = $pdo->prepare("INSERT INTO desain_undangan (id_kategori, nama_desain, kode_katalog, jenis_label, gambar_desain, sound_preview, harga, harga_unit, status, ketersediaan, nama_paket, isi_paket, estimasi_pengerjaan, min_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $ins->execute([$id_kategori, $nama_desain, $kode_katalog, $jenis_label, $gambarFilename, $soundFilename, $harga, $harga_unit, $status, $ketersediaan, $nama_paket, $isi_paket, $estimasi, $min_order]);
            } else {
                $ins = $pdo->prepare("INSERT INTO desain_undangan (id_kategori, nama_desain, kode_katalog, jenis_label, gambar_desain, harga, harga_unit, status, ketersediaan, nama_paket, isi_paket, estimasi_pengerjaan, min_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $ins->execute([$id_kategori, $nama_desain, $kode_katalog, $jenis_label, $gambarFilename, $harga, $harga_unit, $status, $ketersediaan, $nama_paket, $isi_paket, $estimasi, $min_order]);
            }

            set_flash_message('success', "✓ Desain baru {$nama_desain} ({$nama_paket}) berhasil ditambahkan ke katalog.");
            header('Location: katalog.php');
            exit;
        } catch (Throwable $e) {
            set_flash_message('danger', 'Gagal menyimpan desain ke database: ' . $e->getMessage());
            header('Location: tambah-desain.php');
            exit;
        }

    // 6. Moderasi Ulasan & Balasan Studio
    case 'moderate_review':
        $id_ulasan = (int)($_POST['id_ulasan'] ?? 0);
        $status = $_POST['review_status'] ?? 'dipublikasikan';
        $balasan = trim($_POST['balasan_studio'] ?? '');
        $rev_page = max(1, (int)($_POST['page'] ?? 1));

        if ($id_ulasan > 0) {
            $upd = $pdo->prepare("UPDATE ulasan SET status = ?, balasan_studio = ? WHERE id_ulasan = ?");
            $upd->execute([$status, $balasan, $id_ulasan]);
            set_flash_message('success', "Ulasan berhasil dimoderasi (Status: $status).");
        }
        header("Location: pengguna.php?tab=ulasan&page=" . $rev_page);
        exit;

    // 7. Simpan Pengaturan Akun Admin
    case 'update_profile':
        $nama = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $no_whatsapp = trim($_POST['no_whatsapp'] ?? '');
        $email = trim($_POST['email'] ?? '');

        $upd = $pdo->prepare("UPDATE users SET nama = ?, username = ?, no_whatsapp = ?, email = ? WHERE id_user = 1");
        $upd->execute([$nama, $username, $no_whatsapp, $email]);

        $_SESSION['admin_user']['nama'] = $nama;
        $_SESSION['admin_user']['username'] = $username;
        $_SESSION['admin_user']['no_whatsapp'] = $no_whatsapp;
        $_SESSION['admin_user']['email'] = $email;

        set_flash_message('success', "Informasi profil admin berhasil diperbarui.");
        header("Location: pengguna.php?tab=akun");
        exit;

    // 8. Ekspor Data CSV
    case 'export':
        $type = $_GET['type'] ?? 'pesanan';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=nimantra_' . $type . '_' . date('Ymd_His') . '.csv');

        $output = fopen('php://output', 'w');
        // UTF-8 BOM
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        if ($type === 'pesanan') {
            fputcsv($output, ['No Pesanan', 'Pelanggan', 'Jenis Produk', 'Mempelai', 'Total Harga', 'Status Bayar', 'Status Produksi', 'Editor', 'Tanggal']);
            $rows = $pdo->query("SELECT o.no_pesanan, o.nama_pelanggan, o.jenis_produk, o.nama_mempelai, o.total_harga, o.status_pembayaran, o.status_produksi, COALESCE(u.nama, 'Belum ditugaskan') as editor, o.tgl_pesanan FROM pesanan o LEFT JOIN users u ON o.id_editor = u.id_user ORDER BY o.id_pesanan DESC");
            while ($r = $rows->fetch()) {
                fputcsv($output, $r);
            }
        } elseif ($type === 'transaksi') {
            fputcsv($output, ['No Invoice', 'No Pesanan', 'Pelanggan', 'Metode', 'Nominal', 'Status', 'Ref Pembayaran', 'Tanggal']);
            $rows = $pdo->query("SELECT p.no_invoice, o.no_pesanan, o.nama_pelanggan, p.metode, p.jumlah_bayar, p.status_pembayaran, p.referensi_pembayaran, p.tgl_pembayaran FROM pembayaran p JOIN pesanan o ON p.id_pesanan = o.id_pesanan ORDER BY p.id_pembayaran DESC");
            while ($r = $rows->fetch()) {
                fputcsv($output, $r);
            }
        } elseif ($type === 'laporan') {
            fputcsv($output, ['Kategori', 'Pesanan Lunas', 'Pendapatan Produk', 'Kontribusi', 'Rata-rata']);
            $qRep = $pdo->query("SELECT kategori_produk, paket_nama, jenis_produk, id_desain, subtotal FROM pesanan WHERE status_pembayaran = 'Lunas'");
            $cats = [
                'website' => ['nama' => 'Website undangan', 'orders' => 0, 'amount' => 0.0],
                'grafis' => ['nama' => 'Desain grafis undangan', 'orders' => 0, 'amount' => 0.0],
                'video' => ['nama' => 'Video undangan simple', 'orders' => 0, 'amount' => 0.0],
                'cetak_premium' => ['nama' => 'Cetak premium', 'orders' => 0, 'amount' => 0.0],
                'cetak_biasa' => ['nama' => 'Cetak biasa', 'orders' => 0, 'amount' => 0.0],
            ];
            $grandRev = 0.0;
            $grandOrd = 0;
            while ($r = $qRep->fetch()) {
                $rk = strtolower(trim($r['kategori_produk'] ?? ''));
                $rp = strtolower(trim($r['paket_nama'] ?? ''));
                $rj = strtolower(trim($r['jenis_produk'] ?? ''));
                if (isset($cats[$rk])) $ck = $rk;
                elseif (strpos($rp, 'biasa') !== false || strpos($rj, 'biasa') !== false || (int)$r['id_desain'] === 5) $ck = 'cetak_biasa';
                elseif (strpos($rk, 'cetak') !== false || strpos($rp, 'cetak') !== false || (int)$r['id_desain'] === 4) $ck = 'cetak_premium';
                elseif (strpos($rp, 'grafis') !== false || (int)$r['id_desain'] === 2) $ck = 'grafis';
                elseif (strpos($rp, 'video') !== false || (int)$r['id_desain'] === 3) $ck = 'video';
                else $ck = 'website';
                $amt = (float)($r['subtotal'] ?? 0);
                $cats[$ck]['orders'] += 1;
                $cats[$ck]['amount'] += $amt;
                $grandRev += $amt;
                $grandOrd += 1;
            }
            foreach ($cats as $c) {
                $pct = $grandRev > 0 ? number_format(($c['amount'] / $grandRev) * 100, 2) . '%' : '0%';
                $avg = $c['orders'] > 0 ? round($c['amount'] / $c['orders']) : 0;
                fputcsv($output, [$c['nama'], $c['orders'], $c['amount'], $pct, $avg]);
            }
            $grandAvg = $grandOrd > 0 ? round($grandRev / $grandOrd) : 0;
            fputcsv($output, ['TOTAL', $grandOrd, $grandRev, '100%', $grandAvg]);
        }
        fclose($output);
        exit;

    // 9. Simpan Hak Akses Editor (Laporan keuangan khusus Admin, tidak dapat dikelola untuk Editor)
    case 'save_editor_access':
        $id_editor = (int)($_POST['id_editor'] ?? 0);
        $hak_akses_raw = $_POST['hak_akses'] ?? [];
        if (!is_array($hak_akses_raw)) {
            $hak_akses_raw = array_map('trim', explode(',', (string)$hak_akses_raw));
        }
        $hak_akses_filtered = array_values(array_filter(array_map('trim', $hak_akses_raw), function ($item) {
            if ($item === '') return false;
            $low = strtolower($item);
            return strpos($low, 'keuangan') === false && strpos($low, 'laporan') === false && strpos($low, 'penugasan global') === false;
        }));
        $hak_akses_str = implode(', ', $hak_akses_filtered);
        $redirect = $_POST['redirect'] ?? 'pengguna.php?tab=pengguna';

        if ($id_editor > 0) {
            $stmt = $pdo->prepare("UPDATE users SET hak_akses_editor = ? WHERE id_user = ? AND role = 'editor'");
            $stmt->execute([$hak_akses_str, $id_editor]);

            $stmtName = $pdo->prepare("SELECT nama FROM users WHERE id_user = ?");
            $stmtName->execute([$id_editor]);
            $edName = $stmtName->fetchColumn() ?: 'Editor';

            if (isset($_SESSION['editor_user']) && ($_SESSION['editor_user']['id'] ?? 0) == $id_editor) {
                $_SESSION['editor_user']['hak_akses_editor'] = $hak_akses_str;
            }

            set_flash_message('success', "✓ Hak akses editor untuk {$edName} berhasil diperbarui di database.");
        }
        header("Location: $redirect");
        exit;

    // 10. Tambah / Undang Editor Baru
    case 'invite_editor':
        $nama = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $no_whatsapp = trim($_POST['no_whatsapp'] ?? '');
        $password = trim($_POST['password'] ?? 'editor123');
        $hak_akses_raw = $_POST['hak_akses'] ?? [];
        if (!is_array($hak_akses_raw)) {
            $hak_akses_raw = array_map('trim', explode(',', (string)$hak_akses_raw));
        }
        $hak_akses_filtered = array_values(array_filter(array_map('trim', $hak_akses_raw), function ($item) {
            if ($item === '') return false;
            $low = strtolower($item);
            return strpos($low, 'keuangan') === false && strpos($low, 'laporan') === false && strpos($low, 'penugasan global') === false;
        }));
        $hak_akses_str = implode(', ', $hak_akses_filtered);
        if (empty($hak_akses_str)) {
            $hak_akses_str = 'Pekerjaan ditugaskan, workspace';
        }

        if (empty($nama) || empty($email) || empty($username)) {
            set_flash_message('danger', 'Nama, username, dan email editor wajib diisi.');
            header('Location: pengguna.php?tab=pengguna');
            exit;
        }

        $stmtCheck = $pdo->prepare("SELECT id_user FROM users WHERE email = ? OR username = ? LIMIT 1");
        $stmtCheck->execute([$email, $username]);
        if ($stmtCheck->fetch()) {
            set_flash_message('danger', 'Email atau username tersebut sudah terdaftar.');
            header('Location: pengguna.php?tab=pengguna');
            exit;
        }

        $pw_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmtIns = $pdo->prepare("INSERT INTO users (nama, username, email, no_whatsapp, password, role, status_aktif, aktivitas_terakhir, hak_akses_editor, created_at, tgl_bergabung) VALUES (?, ?, ?, ?, ?, 'editor', 'Aktif', 'Baru bergabung', ?, NOW(), ?)");
        $tgl = date('d F Y');
        $stmtIns->execute([$nama, $username, $email, $no_whatsapp, $pw_hash, $hak_akses_str, $tgl]);

        set_flash_message('success', "✓ Editor baru {$nama} berhasil ditambahkan ke tim studio.");
        header('Location: pengguna.php?tab=pengguna');
        exit;

    default:
        header("Location: index.php");
        exit;
}
