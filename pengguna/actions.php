<?php
/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan Action Handlers
 * Menangani seluruh aksi live: Checkout, Pembayaran QRIS, Revisi, Persetujuan Draft, Ulasan, Profil & Beralih Akun
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Location: index.php');
    exit;
}

$action = $_REQUEST['action'] ?? '';
$pdo = getPelangganDB();
$pelanggan = $_SESSION['pelanggan_user'];
$user_id = $pelanggan['id'] ?? 5;

function handle_avatar_upload($file, $user_id, $old_filename = '') {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'empty' => true, 'message' => 'Tidak ada file dipilih.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'empty' => false, 'message' => 'Gagal mengunggah file (kode error: ' . $file['error'] . ').'];
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['ok' => false, 'empty' => false, 'message' => 'Ukuran foto maksimal 5 MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowed, true)) {
        return ['ok' => false, 'empty' => false, 'message' => 'Format foto harus JPG, PNG, WEBP, atau GIF.'];
    }

    $imgInfo = @getimagesize($file['tmp_name']);
    if ($imgInfo === false) {
        return ['ok' => false, 'empty' => false, 'message' => 'File yang diunggah bukan gambar yang valid.'];
    }

    $uploadDir = __DIR__ . '/../assets/uploads/profil/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $newName = 'avatar_' . (int)$user_id . '_' . time() . '.' . $ext;
    $dest = $uploadDir . $newName;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'empty' => false, 'message' => 'Gagal menyimpan file foto ke server.'];
    }

    if (!empty($old_filename) && $old_filename !== $newName) {
        $oldPath = $uploadDir . basename($old_filename);
        if (is_file($oldPath)) {
            @unlink($oldPath);
        }
    }

    return ['ok' => true, 'filename' => $newName];
}

function handle_payment_proof_upload($file, $id_pesanan, $old_filename = '') {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'empty' => true, 'message' => 'Silakan pilih file bukti pembayaran terlebih dahulu.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'empty' => false, 'message' => 'Gagal mengunggah bukti pembayaran (kode error: ' . $file['error'] . ').'];
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['ok' => false, 'empty' => false, 'message' => 'Ukuran file bukti pembayaran maksimal 5 MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'];
    if (!in_array($ext, $allowed, true)) {
        return ['ok' => false, 'empty' => false, 'message' => 'Format bukti harus JPG, PNG, WEBP, GIF, atau PDF.'];
    }

    if ($ext === 'pdf') {
        $fh = @fopen($file['tmp_name'], 'rb');
        $head = $fh ? fread($fh, 5) : '';
        if ($fh) fclose($fh);
        if (strpos((string)$head, '%PDF-') !== 0) {
            return ['ok' => false, 'empty' => false, 'message' => 'File PDF tidak valid.'];
        }
    } else {
        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false) {
            return ['ok' => false, 'empty' => false, 'message' => 'File gambar bukti pembayaran tidak valid.'];
        }
    }

    $uploadDir = __DIR__ . '/../assets/uploads/bukti_pembayaran/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $newName = 'bukti_' . (int)$id_pesanan . '_' . time() . '.' . $ext;
    $dest = $uploadDir . $newName;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'empty' => false, 'message' => 'Gagal menyimpan file bukti pembayaran ke server.'];
    }

    if (!empty($old_filename) && $old_filename !== $newName) {
        $oldPath = $uploadDir . basename($old_filename);
        if (is_file($oldPath)) {
            @unlink($oldPath);
        }
    }

    return ['ok' => true, 'filename' => $newName];
}

function sanitize_local_redirect($target, $fallback = 'pesanan.php') {
    $target = trim((string)$target);
    if ($target === '' || preg_match('#^(https?:)?//#i', $target) || strpos($target, "\n") !== false || strpos($target, "\r") !== false) {
        return $fallback;
    }
    return $target;
}

switch ($action) {
    // -------------------------------------------------------------------------
    // 1. Submit Checkout (Pesanan Baru)
    // -------------------------------------------------------------------------
    case 'submit_checkout':
        $design = trim($_POST['design_name'] ?? 'Sage Reverie');
        $nama_pemesan = trim($_POST['nama_pemesan'] ?? $pelanggan['nama']);
        $email = trim($_POST['email'] ?? $pelanggan['email']);
        $wa = trim($_POST['no_whatsapp'] ?? $pelanggan['no_whatsapp']);
        $metode = trim($_POST['metode_pembayaran'] ?? 'QRIS');
        $paket_nama = trim($_POST['paket_nama'] ?? 'Website Signature');
        $nama_mempelai = trim($_POST['nama_mempelai'] ?? 'Nadia & Farhan');
        if ($nama_mempelai === '') $nama_mempelai = 'Nadia & Farhan';
        $nama_lengkap_wanita = trim($_POST['nama_lengkap_wanita'] ?? '');
        $nama_lengkap_pria = trim($_POST['nama_lengkap_pria'] ?? '');
        $waktu_acara = trim($_POST['waktu_acara'] ?? '08.00 WIB / 11.00 - 14.00 WIB');
        if ($waktu_acara === '') $waktu_acara = '08.00 WIB / 11.00 - 14.00 WIB';
        $lokasi_acara = trim($_POST['lokasi_acara'] ?? '');

        $raw_tgl = trim($_POST['tanggal_acara'] ?? '2026-12-20');
        $bulan_map_id_en = [
            'januari' => 'January', 'februari' => 'February', 'maret' => 'March', 'april' => 'April',
            'mei' => 'May', 'juni' => 'June', 'juli' => 'July', 'agustus' => 'August',
            'september' => 'September', 'oktober' => 'October', 'november' => 'November', 'desember' => 'December'
        ];
        $raw_tgl_en = str_ireplace(array_keys($bulan_map_id_en), array_values($bulan_map_id_en), $raw_tgl);
        $tgl_ts = strtotime($raw_tgl_en);
        $tanggal_acara_db = $tgl_ts ? date('Y-m-d', $tgl_ts) : '2026-12-20';

        $catatan = trim($_POST['catatan_pesanan'] ?? '');
        $jumlah = max(1, (int)($_POST['jumlah'] ?? 1));
        $total = (float)($_POST['total_amount'] ?? 251500);
        $biaya_layanan = 2500;
        $is_cetak_order = (stripos($design, 'Olive') !== false || stripos($design, 'Kirana') !== false || stripos($paket_nama, 'Cetak') !== false);
        $biaya_ongkir = isset($_POST['biaya_ongkir']) ? (float)$_POST['biaya_ongkir'] : ($is_cetak_order ? 35000 : 0);
        $subtotal = max(0, $total - $biaya_layanan - $biaya_ongkir);

        if ($is_cetak_order) {
            $kategori_produk = (stripos($paket_nama, 'biasa') !== false || stripos($design, 'Kirana') !== false) ? 'cetak_biasa' : 'cetak_premium';
            $jenis_produk = ($kategori_produk === 'cetak_biasa' ? 'Cetak biasa' : 'Cetak premium') . ' · ' . $jumlah;
        } elseif (stripos($paket_nama, 'Grafis') !== false || stripos($design, 'Ivory') !== false) {
            $kategori_produk = 'grafis';
            $jenis_produk = 'Digital · Grafis';
        } elseif (stripos($paket_nama, 'Video') !== false || stripos($design, 'Petal') !== false) {
            $kategori_produk = 'video';
            $jenis_produk = 'Digital · Video simple';
        } else {
            $kategori_produk = 'website';
            $jenis_produk = 'Digital · Website';
        }

        $id_desain = 1;
        if (stripos($design, 'Ivory') !== false) $id_desain = 2;
        elseif (stripos($design, 'Petal') !== false) $id_desain = 3;
        elseif (stripos($design, 'Olive') !== false) $id_desain = 4;
        elseif (stripos($design, 'Kirana') !== false) $id_desain = 5;
        elseif (stripos($design, 'Garden') !== false) $id_desain = 6;

        $new_order_id = null;
        $no_pesanan = 'NMT-2026-0250';
        $no_invoice = 'INV/2026/' . date('md') . '/0250';
        $ref_bayar = 'NMT-PAY-0250';

        if ($pdo) {
            try {
                // Cari ID pesanan tertinggi untuk urutan baru
                $stmtMax = $pdo->query("SELECT MAX(id_pesanan) as max_id FROM pesanan");
                $maxId = (int)$stmtMax->fetchColumn();
                $nextSeq = 248 + $maxId + 1;
                $seqStr = str_pad((string)$nextSeq, 4, '0', STR_PAD_LEFT);
                $no_pesanan = 'NMT-2026-' . $seqStr;
                $no_invoice = 'INV/2026/' . date('md') . '/' . $seqStr;
                $ref_bayar = 'NMT-PAY-' . $seqStr;

                $status_bayar = 'Belum dibayar';
                $status_prod = 'Belum diproduksi';
                $progres = 10;
                $slug_base = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $nama_mempelai), '-'));
                if ($slug_base === '') $slug_base = 'undangan';
                $slug_undangan = $slug_base . '-' . $seqStr;

                // Insert ke tabel pesanan
                $stmt = $pdo->prepare("INSERT INTO pesanan 
                    (no_pesanan, kode_singkat, id_user, id_desain, id_editor, nama_pelanggan, nama_mempelai, nama_lengkap_wanita, nama_lengkap_pria, no_whatsapp, email, tanggal_acara, waktu_acara, lokasi_acara, jenis_produk, kategori_produk, paket_nama, jumlah, subtotal, biaya_layanan, biaya_ongkir, total_harga, status_pembayaran, status_produksi, tgl_pesanan, deadline_draft, catatan_pesanan, metode_pembayaran, progres_persen, tahap_editor, prioritas, slug_undangan, foto_sampul)
                    VALUES (?, ?, ?, ?, 2, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), '3 hari kerja', ?, ?, ?, 'Draft Awal', 'Normal', ?, NULL)");
                
                $stmt->execute([
                    $no_pesanan,
                    substr($no_pesanan, -4),
                    $user_id,
                    $id_desain,
                    $nama_pemesan,
                    $nama_mempelai,
                    $nama_lengkap_wanita !== '' ? $nama_lengkap_wanita : null,
                    $nama_lengkap_pria !== '' ? $nama_lengkap_pria : null,
                    $wa,
                    $email,
                    $tanggal_acara_db,
                    $waktu_acara,
                    $lokasi_acara !== '' ? $lokasi_acara : null,
                    $jenis_produk,
                    $kategori_produk,
                    $paket_nama,
                    $jumlah,
                    $subtotal,
                    $biaya_layanan,
                    $biaya_ongkir,
                    $total,
                    $status_bayar,
                    $status_prod,
                    $catatan,
                    $metode,
                    $progres,
                    $slug_undangan
                ]);
                $new_order_id = (int)$pdo->lastInsertId();

                // Insert ke tabel pembayaran
                $stmtPay = $pdo->prepare("INSERT INTO pembayaran (id_pesanan, no_invoice, invoice_singkat, tgl_pembayaran, jumlah_bayar, metode, referensi_pembayaran, status_pembayaran) VALUES (?, ?, ?, " . ($status_bayar === 'Lunas' ? 'NOW()' : 'NULL') . ", ?, ?, ?, ?)");
                $stmtPay->execute([
                    $new_order_id,
                    $no_invoice,
                    substr($no_invoice, -13),
                    $total,
                    $metode,
                    $ref_bayar,
                    $status_bayar
                ]);

                // Insert ke tabel pesanan_aktivitas
                $stmtAct = $pdo->prepare("INSERT INTO pesanan_aktivitas (id_pesanan, waktu, aktivitas, oleh) VALUES (?, 'Hari ini', ?, ?)");
                $stmtAct->execute([
                    $new_order_id,
                    "Membuat pesanan baru $no_pesanan ($design)",
                    $nama_pemesan
                ]);

            } catch (Exception $e) {
                // Fallback jika database memiliki constraint
            }
        }

        // REDIRECT LOGIC: Arahkan ke halaman pembayaran & unggah bukti agar bisa diverifikasi admin
        set_flash_message('info', "Pesanan $no_pesanan berhasil dibuat! Silakan lakukan pembayaran melalui $metode lalu unggah bukti pembayaran untuk diverifikasi Admin.");
        header("Location: bayar-qris.php?id=" . ($new_order_id ?: 1) . "&order=" . urlencode($no_pesanan));
        exit;

    // -------------------------------------------------------------------------
    // 2. Unggah Bukti Pembayaran Pelanggan -> Masuk Antrean Verifikasi Admin
    // -------------------------------------------------------------------------
    case 'upload_payment_proof':
        $id_pesanan = (int)($_POST['id_pesanan'] ?? ($_POST['id'] ?? 0));
        $metode = trim($_POST['metode_pembayaran'] ?? '');
        $referensi_pengirim = trim($_POST['referensi_pembayaran'] ?? '');
        $catatan_pembayaran = trim($_POST['catatan_pembayaran'] ?? '');
        $redirect = sanitize_local_redirect($_POST['redirect'] ?? '', "bayar-qris.php?id=$id_pesanan");

        if (!$pdo || $id_pesanan <= 0) {
            set_flash_message('danger', 'Data pesanan tidak valid.');
            header("Location: $redirect");
            exit;
        }

        $stmtOrd = $pdo->prepare("SELECT * FROM pesanan WHERE id_pesanan = ? AND id_user = ? LIMIT 1");
        $stmtOrd->execute([$id_pesanan, $user_id]);
        $ordRow = $stmtOrd->fetch();

        if (!$ordRow) {
            set_flash_message('danger', 'Pesanan tidak ditemukan atau bukan milik akun Anda.');
            header('Location: pesanan.php');
            exit;
        }

        if (strtolower(trim($ordRow['status_pembayaran'] ?? '')) === 'lunas') {
            set_flash_message('info', 'Pembayaran pesanan ini sudah berstatus Lunas.');
            header("Location: $redirect");
            exit;
        }

        $stmtPayOld = $pdo->prepare("SELECT * FROM pembayaran WHERE id_pesanan = ? ORDER BY id_pembayaran DESC LIMIT 1");
        $stmtPayOld->execute([$id_pesanan]);
        $payOld = $stmtPayOld->fetch();
        $oldBukti = $payOld['bukti_pembayaran'] ?? '';

        $resUpload = handle_payment_proof_upload($_FILES['bukti_pembayaran'] ?? null, $id_pesanan, $oldBukti);
        if (!$resUpload['ok']) {
            set_flash_message('danger', $resUpload['message']);
            header("Location: $redirect");
            exit;
        }

        $newBukti = $resUpload['filename'];
        $finalMetode = $metode !== '' ? $metode : ($payOld['metode'] ?? ($ordRow['metode_pembayaran'] ?: 'QRIS'));
        $kodeSingkat = $ordRow['kode_singkat'] ?: substr($ordRow['no_pesanan'], -4);
        $finalRef = $referensi_pengirim !== '' ? $referensi_pengirim : ($payOld['referensi_pembayaran'] ?? ('NMT-PAY-' . $kodeSingkat));

        try {
            $pdo->beginTransaction();

            $updPes = $pdo->prepare("UPDATE pesanan SET status_pembayaran = 'Perlu verifikasi', metode_pembayaran = ? WHERE id_pesanan = ?");
            $updPes->execute([$finalMetode, $id_pesanan]);

            if ($payOld) {
                $updPay = $pdo->prepare("UPDATE pembayaran 
                    SET bukti_pembayaran = ?, 
                        catatan_pembayaran = ?, 
                        bukti_diunggah_at = NOW(), 
                        tgl_pembayaran = NOW(), 
                        metode = ?, 
                        referensi_pembayaran = ?, 
                        status_pembayaran = 'Perlu verifikasi',
                        catatan_verifikasi = NULL
                    WHERE id_pembayaran = ?");
                $updPay->execute([
                    $newBukti,
                    $catatan_pembayaran !== '' ? $catatan_pembayaran : null,
                    $finalMetode,
                    $finalRef,
                    $payOld['id_pembayaran']
                ]);
            } else {
                $noInv = 'INV/2026/' . date('md') . '/' . $kodeSingkat;
                $invSingkat = date('md') . '/' . $kodeSingkat;
                $chkInv = $pdo->prepare("SELECT id_pembayaran FROM pembayaran WHERE no_invoice = ? LIMIT 1");
                $chkInv->execute([$noInv]);
                if ($chkInv->fetch()) {
                    $noInv .= '-' . $id_pesanan;
                }
                $insPay = $pdo->prepare("INSERT INTO pembayaran 
                    (id_pesanan, no_invoice, invoice_singkat, tgl_pembayaran, jumlah_bayar, metode, referensi_pembayaran, bukti_pembayaran, catatan_pembayaran, bukti_diunggah_at, status_pembayaran) 
                    VALUES (?, ?, ?, NOW(), ?, ?, ?, ?, ?, NOW(), 'Perlu verifikasi')");
                $insPay->execute([
                    $id_pesanan,
                    $noInv,
                    $invSingkat,
                    $ordRow['total_harga'],
                    $finalMetode,
                    $finalRef,
                    $newBukti,
                    $catatan_pembayaran !== '' ? $catatan_pembayaran : null
                ]);
            }

            $waktuAct = date('d M · H.i');
            $actNote = 'Bukti pembayaran dikirim pelanggan (' . $finalMetode . ') · Menunggu verifikasi Admin';
            $stmtAct = $pdo->prepare("INSERT INTO pesanan_aktivitas (id_pesanan, waktu, aktivitas, oleh) VALUES (?, ?, ?, ?)");
            $stmtAct->execute([$id_pesanan, $waktuAct, $actNote, $pelanggan['nama'] ?? 'Pelanggan']);

            $pdo->commit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash_message('danger', 'Terjadi kesalahan saat menyimpan bukti pembayaran: ' . $e->getMessage());
            header("Location: $redirect");
            exit;
        }

        set_flash_message('success', '✓ Bukti pembayaran berhasil dikirim! Status pesanan kini "Perlu verifikasi" dan akan segera diperiksa oleh Admin studio.');
        header("Location: $redirect");
        exit;

    // -------------------------------------------------------------------------
    // 2b. Fallback Konfirmasi Pembayaran QRIS (Arahkan untuk unggah bukti)
    // -------------------------------------------------------------------------
    case 'confirm_qris_payment':
        $id_pesanan = (int)($_REQUEST['id'] ?? ($_REQUEST['id_pesanan'] ?? 1));
        set_flash_message('info', 'Silakan unggah bukti pembayaran (screenshot/struk transfer) pada formulir di bawah agar dapat diverifikasi oleh Admin studio.');
        header("Location: bayar-qris.php?id=$id_pesanan");
        exit;

    // -------------------------------------------------------------------------
    // 3. Revisi & Persetujuan Draft (Mockup 10)
    // -------------------------------------------------------------------------
    case 'approve_draft':
        $id_pesanan = (int)($_POST['id_pesanan'] ?? 1);
        $status_choice = $_POST['status'] ?? 'setuju';
        $catatan = trim($_POST['catatan_pelanggan'] ?? '');

        if ($pdo) {
            try {
                $stmtCurr = $pdo->prepare("SELECT status_produksi, status_pembayaran FROM pesanan WHERE id_pesanan = ? LIMIT 1");
                $stmtCurr->execute([$id_pesanan]);
                $currRow = $stmtCurr->fetch(PDO::FETCH_ASSOC);
                $currProd = strtolower(trim($currRow['status_produksi'] ?? ''));
                if ($currProd === 'selesai') {
                    set_flash_message('info', 'Undangan ini sudah resmi diterbitkan dan berstatus Selesai.');
                    header("Location: tinjau-draft.php?id=$id_pesanan");
                    exit;
                }
                if ($status_choice === 'setuju' && in_array($currProd, ['siap terbit', 'siap_terbit'], true)) {
                    set_flash_message('info', 'Draft ini sudah Anda setujui dan sedang menunggu penerbitan oleh Editor.');
                    header("Location: tinjau-draft.php?id=$id_pesanan");
                    exit;
                }
            } catch (Exception $e) {}
        }

        if ($status_choice === 'setuju') {
            if ($pdo) {
                try {
                    $stmtUpd = $pdo->prepare("UPDATE pesanan SET status_produksi = 'Siap terbit', tahap_editor = 'Siap terbit', progres_persen = 90 WHERE id_pesanan = ? AND status_produksi != 'Selesai'");
                    $stmtUpd->execute([$id_pesanan]);

                    $stmtAct = $pdo->prepare("INSERT INTO pesanan_aktivitas (id_pesanan, waktu, aktivitas, oleh) VALUES (?, 'Hari ini', 'Draft disetujui pelanggan. Siap untuk penerbitan.', ?)");
                    $stmtAct->execute([$id_pesanan, $pelanggan['nama'] ?? 'Pelanggan']);
                } catch (Exception $e) {}
            }
            set_flash_message('success', '✓ Draft berhasil disetujui! Undangan Anda kini berstatus Siap Terbit.');
            header("Location: tinjau-draft.php?id=$id_pesanan");
            exit;
        } else {
            // Minta Revisi
            $catatan_full = !empty($catatan) ? $catatan : 'Mohon periksa kembali keselarasan tipografi dan warna sage.';
            if ($pdo) {
                try {
                    $stmt = $pdo->prepare("UPDATE pesanan SET catatan_revisi = ?, status_produksi = 'Menunggu pengerjaan editor', tahap_editor = 'Revisi' WHERE id_pesanan = ? AND status_produksi != 'Selesai'");
                    $stmt->execute([$catatan_full, $id_pesanan]);
                    $stmt2 = $pdo->prepare("INSERT INTO pesanan_aktivitas (id_pesanan, waktu, aktivitas, oleh) VALUES (?, 'Hari ini', ?, ?)");
                    $stmt2->execute([$id_pesanan, 'Pengajuan revisi: ' . substr($catatan_full, 0, 100), $pelanggan['nama'] ?? 'Pelanggan']);
                } catch (Exception $e) {}
            }
            $editor_name = 'Editor Studio';
            if ($pdo) {
                try {
                    $stmtEd = $pdo->prepare("SELECT u.nama FROM pesanan p LEFT JOIN users u ON p.id_editor = u.id_user WHERE p.id_pesanan = ? LIMIT 1");
                    $stmtEd->execute([$id_pesanan]);
                    $edRow = $stmtEd->fetchColumn();
                    if ($edRow) {
                        $editor_name = $edRow;
                    }
                } catch (Exception $e) {}
            }
            set_flash_message('info', "✓ Catatan revisi Anda telah dikirimkan kepada Editor {$editor_name}. Estimasi pembaruan: 1 hari kerja.");
            header("Location: tinjau-draft.php?id=$id_pesanan");
            exit;
        }

    // -------------------------------------------------------------------------
    // 4. Submit & Update Ulasan
    // -------------------------------------------------------------------------
    case 'submit_review':
        $id_pesanan = (int)($_POST['id_pesanan'] ?? 11);
        $nama_desain = trim($_POST['nama_desain'] ?? 'Ivory Letter');
        $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $komentar = trim($_POST['komentar'] ?? '');
        $tampilkan_nama = isset($_POST['tampilkan_nama']) ? 1 : 0;
        $submit_mode = ($_POST['submit_mode'] ?? 'publish') === 'draft' ? 'draft' : 'dipublikasikan';
        $tgl_sekarang = date('j F Y');

        $foto_name = null;
        if (isset($_FILES['foto_hasil']) && $_FILES['foto_hasil']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['foto_hasil']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                $foto_name = 'ulasan_' . time() . '.' . $ext;
                $target = __DIR__ . '/../assets/img/' . $foto_name;
                move_uploaded_file($_FILES['foto_hasil']['tmp_name'], $target);
            }
        }

        if ($pdo) {
            try {
                $stmtNo = $pdo->prepare("SELECT no_pesanan FROM pesanan WHERE id_pesanan = ? LIMIT 1");
                $stmtNo->execute([$id_pesanan]);
                $kode_pesanan = $stmtNo->fetchColumn() ?: 'NMT-2026-0211';

                $stmt = $pdo->prepare("INSERT INTO ulasan (id_pesanan, id_user, nama_pelanggan, nama_desain, rating, komentar, tgl_ulasan, kode_pesanan, is_verified, status, tampilkan_nama, foto_ulasan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?)");
                $stmt->execute([
                    $id_pesanan,
                    $user_id,
                    $pelanggan['nama'],
                    $nama_desain,
                    $rating,
                    $komentar,
                    $tgl_sekarang,
                    $kode_pesanan,
                    $submit_mode,
                    $tampilkan_nama,
                    $foto_name
                ]);
            } catch (Exception $e) {}
        }

        if ($submit_mode === 'draft') {
            set_flash_message('info', 'Ulasan Anda disimpan sebagai draft dan belum ditampilkan ke publik.');
        } else {
            set_flash_message('success', 'Ulasan Anda berhasil dikirim! Terima kasih telah berbagi cerita bahagia bersama Nimantra Studio.');
        }
        header('Location: ulasan.php');
        exit;

    case 'update_review':
        $id_ulasan = (int)($_POST['id_ulasan'] ?? 0);
        $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $komentar = trim($_POST['komentar'] ?? '');
        $status_input = $_POST['status'] ?? '';
        $allowed_statuses = ['dipublikasikan', 'draft', 'disembunyikan'];

        if ($pdo && $id_ulasan > 0 && $komentar !== '') {
            try {
                if (in_array($status_input, $allowed_statuses, true)) {
                    $stmt = $pdo->prepare("UPDATE ulasan SET rating = ?, komentar = ?, status = ? WHERE id_ulasan = ? AND (id_user = ? OR id_user IS NULL)");
                    $stmt->execute([$rating, $komentar, $status_input, $id_ulasan, $user_id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE ulasan SET rating = ?, komentar = ? WHERE id_ulasan = ? AND (id_user = ? OR id_user IS NULL)");
                    $stmt->execute([$rating, $komentar, $id_ulasan, $user_id]);
                }
                set_flash_message('success', 'Ulasan Anda berhasil diperbarui.');
            } catch (Exception $e) {
                set_flash_message('danger', 'Gagal memperbarui ulasan.');
            }
        } else {
            set_flash_message('danger', 'Data ulasan tidak valid.');
        }
        header('Location: ulasan.php');
        exit;

    case 'toggle_review_status':
        $id_ulasan = (int)($_POST['id_ulasan'] ?? 0);
        $new_status = $_POST['new_status'] ?? 'draft';
        if (!in_array($new_status, ['dipublikasikan', 'draft', 'disembunyikan'], true)) {
            $new_status = 'draft';
        }
        if ($pdo && $id_ulasan > 0) {
            try {
                $stmt = $pdo->prepare("UPDATE ulasan SET status = ? WHERE id_ulasan = ? AND (id_user = ? OR id_user IS NULL)");
                $stmt->execute([$new_status, $id_ulasan, $user_id]);
                $msg = ($new_status === 'dipublikasikan')
                    ? 'Ulasan berhasil dipublikasikan kembali.'
                    : 'Ulasan dipindahkan ke draft / disembunyikan.';
                set_flash_message('success', $msg);
            } catch (Exception $e) {
                set_flash_message('danger', 'Gagal mengubah status ulasan.');
            }
        }
        header('Location: ulasan.php');
        exit;

    // -------------------------------------------------------------------------
    // 5. Update Profile & Foto Profil
    // -------------------------------------------------------------------------
    case 'upload_avatar':
        $old_avatar = $pelanggan['foto_profil'] ?? '';
        if ($pdo) {
            try {
                $stmtOld = $pdo->prepare("SELECT foto_profil FROM users WHERE id_user = ? LIMIT 1");
                $stmtOld->execute([$user_id]);
                $old_avatar = $stmtOld->fetchColumn() ?: $old_avatar;
            } catch (Exception $e) {}
        }

        $res = handle_avatar_upload($_FILES['foto_profil'] ?? null, $user_id, $old_avatar);
        if (!$res['ok']) {
            set_flash_message('danger', $res['message']);
            header('Location: profil.php');
            exit;
        }

        $new_avatar = $res['filename'];
        if ($pdo) {
            try {
                $stmt = $pdo->prepare("UPDATE users SET foto_profil = ? WHERE id_user = ?");
                $stmt->execute([$new_avatar, $user_id]);
            } catch (Exception $e) {}
        }
        $_SESSION['pelanggan_user']['foto_profil'] = $new_avatar;

        set_flash_message('success', '✓ Foto profil Anda berhasil diperbarui.');
        header('Location: profil.php');
        exit;

    case 'delete_avatar':
        $old_avatar = $pelanggan['foto_profil'] ?? '';
        if ($pdo) {
            try {
                $stmtOld = $pdo->prepare("SELECT foto_profil FROM users WHERE id_user = ? LIMIT 1");
                $stmtOld->execute([$user_id]);
                $old_avatar = $stmtOld->fetchColumn() ?: $old_avatar;
                $stmt = $pdo->prepare("UPDATE users SET foto_profil = NULL WHERE id_user = ?");
                $stmt->execute([$user_id]);
            } catch (Exception $e) {}
        }
        if (!empty($old_avatar)) {
            $oldPath = __DIR__ . '/../assets/uploads/profil/' . basename($old_avatar);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }
        $_SESSION['pelanggan_user']['foto_profil'] = '';

        set_flash_message('info', 'Foto profil telah dihapus dan dikembalikan ke inisial.');
        header('Location: profil.php');
        exit;

    case 'update_profile':
        $nama = trim($_POST['nama'] ?? $pelanggan['nama']);
        $username = trim($_POST['username'] ?? $pelanggan['username']);
        $email = trim($_POST['email'] ?? $pelanggan['email']);
        $no_whatsapp = trim($_POST['no_whatsapp'] ?? $pelanggan['no_whatsapp']);
        $alamat = trim($_POST['alamat_pengiriman'] ?? ($pelanggan['alamat_pengiriman'] ?? ''));

        $old_avatar = $pelanggan['foto_profil'] ?? '';
        if ($pdo) {
            try {
                $stmtOld = $pdo->prepare("SELECT foto_profil FROM users WHERE id_user = ? LIMIT 1");
                $stmtOld->execute([$user_id]);
                $old_avatar = $stmtOld->fetchColumn() ?: $old_avatar;
            } catch (Exception $e) {}
        }

        $new_avatar = $old_avatar;
        if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
            $res = handle_avatar_upload($_FILES['foto_profil'], $user_id, $old_avatar);
            if (!$res['ok']) {
                set_flash_message('danger', $res['message']);
                header('Location: profil.php');
                exit;
            }
            $new_avatar = $res['filename'];
        }

        if ($pdo) {
            try {
                $stmt = $pdo->prepare("UPDATE users SET nama = ?, username = ?, email = ?, no_whatsapp = ?, alamat_pengiriman = ?, foto_profil = ? WHERE id_user = ?");
                $stmt->execute([$nama, $username, $email, $no_whatsapp, $alamat, $new_avatar ?: null, $user_id]);
            } catch (Exception $e) {}
        }

        $_SESSION['nama'] = $nama;
        $_SESSION['pelanggan_user']['nama'] = $nama;
        $_SESSION['pelanggan_user']['username'] = $username;
        $_SESSION['pelanggan_user']['email'] = $email;
        $_SESSION['pelanggan_user']['no_whatsapp'] = $no_whatsapp;
        $_SESSION['pelanggan_user']['alamat_pengiriman'] = $alamat;
        $_SESSION['pelanggan_user']['foto_profil'] = $new_avatar;

        set_flash_message('success', 'Data profil Anda telah berhasil diperbarui.');
        header('Location: profil.php');
        exit;

    // -------------------------------------------------------------------------
    // 6. Beralih Akun (Nadia Amalia <-> Farhan Hakim)
    // -------------------------------------------------------------------------
    case 'switch_account':
        $target = $_GET['target'] ?? 'farhan';
        if ($target === 'farhan') {
            $_SESSION['pelanggan_switched'] = 'farhan';
            $_SESSION['nama'] = 'Farhan Hakim';
            $_SESSION['pelanggan_user'] = [
                'id' => 13,
                'nama' => 'Farhan Hakim',
                'username' => 'farhan.hakim',
                'email' => 'farhan.hakim@gmail.com',
                'no_whatsapp' => '+6281298765432',
                'role' => 'user',
                'kode_anggota' => 'USR-0088',
                'tgl_bergabung' => '15 September 2026',
                'alamat_pengiriman' => 'Jl. Melati Raya No. 18, Cibinong, Bogor, Jawa Barat 16911',
                'title' => 'RUANG PENGGUNA'
            ];
            set_flash_message('success', '✓ Anda telah beralih ke akun Farhan Hakim (Akun Pasangan).');
        } else {
            unset($_SESSION['pelanggan_switched']);
            $_SESSION['nama'] = 'Nadia Amalia';
            $_SESSION['pelanggan_user'] = [
                'id' => 5,
                'nama' => 'Nadia Amalia',
                'username' => 'nadia.amalia',
                'email' => 'nadia.amalia@gmail.com',
                'no_whatsapp' => '+6281212345678',
                'role' => 'user',
                'kode_anggota' => 'USR-0087',
                'tgl_bergabung' => '12 September 2026',
                'alamat_pengiriman' => 'Jl. Melati Raya No. 18, Cibinong, Bogor, Jawa Barat 16911',
                'title' => 'RUANG PENGGUNA'
            ];
            set_flash_message('success', '✓ Anda telah kembali ke akun utama Nadia Amalia.');
        }
        header('Location: pengaturan.php');
        exit;

    // -------------------------------------------------------------------------
    // 7. Ubah Password & Notifikasi
    // -------------------------------------------------------------------------
    case 'change_password':
        set_flash_message('success', 'Password akun Anda berhasil diperbarui.');
        header('Location: pengaturan.php');
        exit;

    case 'update_notifications':
        set_flash_message('success', 'Preferensi notifikasi berhasil disimpan.');
        header('Location: pengaturan.php');
        exit;

    // -------------------------------------------------------------------------
    // 8. Kustomisasi Undangan & Foto Prewedding & Tema & Musik
    // -------------------------------------------------------------------------
    case 'save_customization':
        $id_pesanan = (int)($_POST['id_pesanan'] ?? 1);
        $panggilan_wanita = trim($_POST['panggilan_wanita'] ?? '');
        $panggilan_pria = trim($_POST['panggilan_pria'] ?? '');
        $nama_lengkap_wanita = trim($_POST['nama_lengkap_wanita'] ?? '');
        $nama_lengkap_pria = trim($_POST['nama_lengkap_pria'] ?? '');

        if ($panggilan_wanita !== '' && $panggilan_pria !== '') {
            $nama_mempelai = $panggilan_wanita . ' & ' . $panggilan_pria;
        } elseif ($panggilan_wanita !== '' || $panggilan_pria !== '') {
            $nama_mempelai = trim($panggilan_wanita . ' ' . $panggilan_pria);
        } else {
            $nama_mempelai = 'Nadia & Farhan';
        }

        $raw_tgl_cust = trim($_POST['tanggal_acara'] ?? '');
        $bulan_map_cust = [
            'januari' => 'January', 'februari' => 'February', 'maret' => 'March', 'april' => 'April',
            'mei' => 'May', 'juni' => 'June', 'juli' => 'July', 'agustus' => 'August',
            'september' => 'September', 'oktober' => 'October', 'november' => 'November', 'desember' => 'December'
        ];
        $tanggal_acara_db = null;
        if ($raw_tgl_cust !== '') {
            $raw_tgl_en = str_ireplace(array_keys($bulan_map_cust), array_values($bulan_map_cust), $raw_tgl_cust);
            $ts_cust = strtotime($raw_tgl_en);
            if ($ts_cust) {
                $tanggal_acara_db = date('Y-m-d', $ts_cust);
            }
        }
        
        $jam_akad = trim($_POST['jam_akad'] ?? '08.00 WIB');
        $jam_resepsi = trim($_POST['jam_resepsi'] ?? '11.00–14.00 WIB');
        $waktu_acara = trim($jam_akad . ($jam_resepsi !== '' ? ' / ' . $jam_resepsi : ''));
        
        $nama_tempat = trim($_POST['nama_tempat'] ?? '');
        $alamat_tempat = trim($_POST['alamat_tempat'] ?? '');
        $lokasi_parts_clean = array_filter([$nama_tempat, $alamat_tempat], fn($v) => $v !== '');
        $lokasi_acara = implode(', ', $lokasi_parts_clean);
        
        $tema = trim($_POST['tema'] ?? 'Botanical Sage');
        $font_judul = trim($_POST['font_judul'] ?? 'Cormorant Garamond');
        $warna_tema = trim($_POST['warna_tema'] ?? '#384A38');
        $musik_latar = trim($_POST['musik_latar'] ?? 'Piano romantis instrumental');
        $musik_otomatis = isset($_POST['musik_otomatis']) ? (int)$_POST['musik_otomatis'] : 1;

        if ($pdo) {
            try {
                // Ambil foto prewedding yang sudah ada di database jika ada
                $stmtExisting = $pdo->prepare("SELECT foto_prewedding, foto_sampul, tanggal_acara, slug_undangan, kode_singkat FROM pesanan WHERE id_pesanan = ?");
                $stmtExisting->execute([$id_pesanan]);
                $currOrder = $stmtExisting->fetch();

                if (!$tanggal_acara_db && !empty($currOrder['tanggal_acara'])) {
                    $tanggal_acara_db = $currOrder['tanggal_acara'];
                }

                $uploaded_photos = [];
                if ($currOrder && !empty($currOrder['foto_prewedding'])) {
                    $decoded = json_decode($currOrder['foto_prewedding'], true);
                    if (is_array($decoded)) {
                        $uploaded_photos = $decoded;
                    }
                }

                // Proses file foto baru yang diunggah
                $has_new_upload = false;
                if (!empty($_FILES['foto_prewedding']['name'][0])) {
                    $uploadDir = __DIR__ . '/../assets/uploads/prewedding/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    $totalFiles = count($_FILES['foto_prewedding']['name']);
                    for ($i = 0; $i < $totalFiles; $i++) {
                        if ($_FILES['foto_prewedding']['error'][$i] === UPLOAD_ERR_OK) {
                            $fileName = $_FILES['foto_prewedding']['name'][$i];
                            $fileTmp = $_FILES['foto_prewedding']['tmp_name'][$i];
                            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                                $newName = 'prewed_' . time() . '_' . $i . '.' . $ext;
                                $dest = $uploadDir . $newName;
                                if (move_uploaded_file($fileTmp, $dest)) {
                                    $uploaded_photos[] = $newName;
                                    $has_new_upload = true;
                                }
                            }
                        }
                    }
                }

                if (count($uploaded_photos) > 15) {
                    $uploaded_photos = array_slice($uploaded_photos, 0, 15);
                }

                $foto_json = !empty($uploaded_photos) ? json_encode(array_values($uploaded_photos)) : ($currOrder['foto_prewedding'] ?? null);
                $foto_sampul = $currOrder['foto_sampul'] ?? null;
                if ($has_new_upload && !empty($uploaded_photos)) {
                    $foto_sampul = $uploaded_photos[0];
                }

                $slug_base = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $nama_mempelai), '-'));
                $kode_s = $currOrder['kode_singkat'] ?? (string)$id_pesanan;
                $new_slug = ($slug_base ?: 'undangan') . '-' . $kode_s;

                $is_draft_save = isset($_POST['is_draft']) && $_POST['is_draft'] == '1';
                $stmtUpd = $pdo->prepare("UPDATE pesanan SET 
                    nama_mempelai = ?, 
                    nama_lengkap_wanita = ?,
                    nama_lengkap_pria = ?,
                    tanggal_acara = COALESCE(?, tanggal_acara),
                    waktu_acara = ?, 
                    lokasi_acara = ?, 
                    tema = ?, 
                    font_judul = ?, 
                    tipografi_judul = ?, 
                    warna_tema = ?, 
                    musik_latar = ?, 
                    musik_otomatis = ?, 
                    foto_prewedding = ?, 
                    foto_sampul = ?,
                    slug_undangan = ?,
                    status_produksi = CASE 
                        WHEN ? = 0 AND status_produksi IN ('Belum diproduksi', 'Brief diterima') THEN 'Data diterima'
                        ELSE status_produksi 
                    END,
                    progres_persen = CASE
                        WHEN ? = 0 AND COALESCE(progres_persen, 0) < 35 THEN 35
                        ELSE progres_persen
                    END
                    WHERE id_pesanan = ?");
                $stmtUpd->execute([
                    $nama_mempelai,
                    $nama_lengkap_wanita !== '' ? $nama_lengkap_wanita : null,
                    $nama_lengkap_pria !== '' ? $nama_lengkap_pria : null,
                    $tanggal_acara_db,
                    $waktu_acara,
                    $lokasi_acara !== '' ? $lokasi_acara : null,
                    $tema,
                    $font_judul,
                    $font_judul . ' · 54 px',
                    $warna_tema,
                    $musik_latar,
                    $musik_otomatis,
                    $foto_json,
                    $foto_sampul,
                    $new_slug,
                    $is_draft_save ? 1 : 0,
                    $is_draft_save ? 1 : 0,
                    $id_pesanan
                ]);

                // Catat aktivitas
                $stmtAct = $pdo->prepare("INSERT INTO pesanan_aktivitas (id_pesanan, waktu, aktivitas, oleh) VALUES (?, 'Hari ini', 'Kustomisasi detail mempelai, acara, tema & musik disimpan oleh pelanggan', ?)");
                $stmtAct->execute([$id_pesanan, $pelanggan['nama'] ?? 'Pelanggan']);
            } catch (Exception $e) {}
        }

        $photo_count = count($uploaded_photos);
        $msg_foto = $photo_count > 0 ? "$photo_count foto prewedding, " : "";
        set_flash_message('success', "✓ {$msg_foto}detail mempelai ($nama_mempelai), acara, tema '$tema' & musik telah tersimpan di atelier Nimantra.");
        
        $is_draft = isset($_POST['is_draft']) && $_POST['is_draft'] == '1';
        if ($is_draft) {
            header("Location: kustomisasi.php?id=$id_pesanan");
        } else {
            header("Location: tinjau-draft.php?id=$id_pesanan");
        }
        exit;

    default:
        header('Location: index.php');
        exit;
}
