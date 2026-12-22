<?php
/**
 * NIMANTRA STUDIO - Editor Backend Action Handlers
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$action = $_GET['action'] ?? '';
$db = getDB();
$editor_actor = $_SESSION['editor_user']['nama'] ?? 'Rani';
$editor_actor_short = explode(' ', trim($editor_actor))[0] ?: 'Rani';

switch ($action) {
    case 'save_draft':
        $id_pesanan = (int)($_POST['id_pesanan'] ?? 1);
        $nama_mempelai = trim($_POST['nama_mempelai'] ?? '');
        $tanggal_acara_raw = trim($_POST['tanggal_acara'] ?? '');
        $lokasi_acara = trim($_POST['lokasi_acara'] ?? '');
        $waktu_acara = trim($_POST['waktu_acara'] ?? '');
        $tipografi_judul = trim($_POST['tipografi_judul'] ?? '');
        $warna_tema = trim($_POST['warna_tema'] ?? '');
        $foto_sampul = trim($_POST['foto_sampul'] ?? '');
        $musik_latar = trim($_POST['musik_latar'] ?? '');

        $bulan_map_ed = [
            'januari' => 'January', 'februari' => 'February', 'maret' => 'March', 'april' => 'April',
            'mei' => 'May', 'juni' => 'June', 'juli' => 'July', 'agustus' => 'August',
            'september' => 'September', 'oktober' => 'October', 'november' => 'November', 'desember' => 'December'
        ];
        $tanggal_acara_db = null;
        if ($tanggal_acara_raw !== '') {
            $tgl_en = str_ireplace(array_keys($bulan_map_ed), array_values($bulan_map_ed), $tanggal_acara_raw);
            $ts_ed = strtotime($tgl_en);
            if ($ts_ed) {
                $tanggal_acara_db = date('Y-m-d', $ts_ed);
            }
        }

        if ($db !== null) {
            try {
                $stmt = $db->prepare("UPDATE pesanan SET 
                                        nama_mempelai = ?, 
                                        tanggal_acara = COALESCE(?, tanggal_acara),
                                        lokasi_acara = ?, 
                                        waktu_acara = ?,
                                        tipografi_judul = ?,
                                        warna_tema = COALESCE(NULLIF(?, ''), warna_tema),
                                        foto_sampul = COALESCE(NULLIF(?, ''), foto_sampul),
                                        musik_latar = ?,
                                        status_produksi = CASE 
                                            WHEN status_produksi IN ('Belum diproduksi', 'Brief diterima', 'Data diterima') THEN 'Draft awal'
                                            ELSE status_produksi
                                        END,
                                        progres_persen = CASE
                                            WHEN status_produksi IN ('Belum diproduksi', 'Brief diterima', 'Data diterima') AND COALESCE(progres_persen, 0) < 50 THEN 50
                                            ELSE progres_persen
                                        END
                                      WHERE id_pesanan = ?");
                $stmt->execute([
                    $nama_mempelai, 
                    $tanggal_acara_db,
                    $lokasi_acara !== '' ? $lokasi_acara : null, 
                    $waktu_acara, 
                    $tipografi_judul, 
                    $warna_tema,
                    $foto_sampul, 
                    $musik_latar, 
                    $id_pesanan
                ]);

                $time_now = date('d M · H.i');
                $stmtAct = $db->prepare("INSERT INTO pesanan_aktivitas (id_pesanan, waktu, aktivitas, oleh) VALUES (?, ?, 'Draft konten & tampilan disimpan di workspace', ?)");
                $stmtAct->execute([$id_pesanan, $time_now, $editor_actor_short]);
            } catch (Exception $e) {}
        }

        set_flash_message('success', '✓ Draft pesanan berhasil disimpan ke sistem.');
        header("Location: workspace.php?id=" . $id_pesanan);
        exit;

    case 'send_review':
        $id_pesanan = (int)($_GET['id'] ?? 1);
        $time_now = date('d M · H.i');

        if ($db !== null) {
            try {
                $stmtChk = $db->prepare("SELECT status_produksi FROM pesanan WHERE id_pesanan = ? LIMIT 1");
                $stmtChk->execute([$id_pesanan]);
                if (strtolower(trim((string)$stmtChk->fetchColumn())) === 'selesai') {
                    set_flash_message('info', 'Pesanan ini sudah resmi diterbitkan dan berstatus Selesai.');
                    header("Location: workspace.php?id=" . $id_pesanan);
                    exit;
                }

                $stmt = $db->prepare("UPDATE pesanan SET status_produksi = 'Menunggu persetujuan', tahap_editor = 'Revisi 2', progres_persen = 75 WHERE id_pesanan = ? AND status_produksi != 'Selesai'");
                $stmt->execute([$id_pesanan]);

                $stmtAct = $db->prepare("INSERT INTO pesanan_aktivitas (id_pesanan, waktu, aktivitas, oleh) VALUES (?, ?, ?, ?)");
                $stmtAct->execute([$id_pesanan, $time_now, 'Draft revisi dikirim ke pelanggan', $editor_actor_short]);
            } catch (Exception $e) {}
        }

        set_flash_message('success', '✓ Draft berhasil dikirim ke pelanggan untuk proses peninjauan & persetujuan.');
        header("Location: pesanan.php");
        exit;

    case 'upload_draft_result':
        $id_pesanan = (int)($_POST['id_pesanan'] ?? 1);
        $catatan_editor = trim($_POST['catatan_editor'] ?? '');
        $draft_filename = '';

        if ($db !== null) {
            try {
                $stmtOld = $db->prepare("SELECT draft_file, slug_undangan, nama_mempelai FROM pesanan WHERE id_pesanan = ? LIMIT 1");
                $stmtOld->execute([$id_pesanan]);
                $oldRow = $stmtOld->fetch(PDO::FETCH_ASSOC);
                if ($oldRow && !empty($oldRow['draft_file'])) {
                    $draft_filename = $oldRow['draft_file'];
                }
            } catch (Exception $e) {}
        }

        if (isset($_FILES['draft_file']) && $_FILES['draft_file']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['draft_file']['name'], PATHINFO_EXTENSION));
            $draft_filename = 'draft_' . $id_pesanan . '_' . time() . '.' . $ext;
            $uploadDir = __DIR__ . '/../assets/uploads/drafts/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            move_uploaded_file($_FILES['draft_file']['tmp_name'], $uploadDir . $draft_filename);

            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                copy($uploadDir . $draft_filename, __DIR__ . '/../assets/img/' . $draft_filename);
            }
        }

        if ($db !== null) {
            try {
                $stmt = $db->prepare("UPDATE pesanan SET 
                                        draft_file = COALESCE(NULLIF(?, ''), draft_file),
                                        catatan_editor = COALESCE(NULLIF(?, ''), catatan_editor),
                                        status_produksi = CASE WHEN status_produksi = 'Selesai' THEN 'Selesai' ELSE 'Menunggu persetujuan' END, 
                                        tahap_editor = CASE WHEN status_produksi = 'Selesai' THEN 'Selesai' ELSE 'Revisi 2' END, 
                                        progres_persen = CASE WHEN status_produksi = 'Selesai' THEN 100 ELSE 75 END 
                                      WHERE id_pesanan = ?");
                $stmt->execute([$draft_filename, $catatan_editor, $id_pesanan]);

                $time_now = date('d M · H.i');
                $actMsg = $draft_filename !== '' ? "Draft ($draft_filename) dikirim ke pelanggan untuk persetujuan" : "Draft dikirim ke pelanggan untuk persetujuan";
                $stmtAct = $db->prepare("INSERT INTO pesanan_aktivitas (id_pesanan, waktu, aktivitas, oleh) VALUES (?, ?, ?, ?)");
                $stmtAct->execute([$id_pesanan, $time_now, $actMsg, $editor_actor_short]);
            } catch (Exception $e) {}
        }

        $labelRes = $draft_filename !== '' ? "($draft_filename) " : '';
        set_flash_message('success', "✓ Draft {$labelRes}berhasil dikirimkan ke pelanggan untuk validasi persetujuan!");
        header("Location: revisi.php?id=" . $id_pesanan);
        exit;

    case 'save_editor_note':
        $id_pesanan = (int)($_POST['id_pesanan'] ?? 1);
        $catatan_editor = trim($_POST['catatan_editor'] ?? '');
        if ($db !== null && $id_pesanan > 0) {
            try {
                $stmt = $db->prepare("UPDATE pesanan SET catatan_editor = ? WHERE id_pesanan = ?");
                $stmt->execute([$catatan_editor !== '' ? $catatan_editor : null, $id_pesanan]);
            } catch (Exception $e) {}
        }
        set_flash_message('success', '✓ Catatan internal editor berhasil disimpan.');
        header("Location: revisi.php?id=" . $id_pesanan);
        exit;

    case 'save_version':
        $id_pesanan = (int)($_POST['id_pesanan'] ?? 1);
        $keterangan = trim($_POST['keterangan'] ?? 'Versi draft baru');

        if ($db !== null) {
            try {
                $vnum = 'v' . date('y.m.d-Hi');
                $stmt = $db->prepare("INSERT INTO editor_versi (id_pesanan, id_editor, nomor_versi, keterangan, created_at) VALUES (?, 2, ?, ?, NOW())");
                $stmt->execute([$id_pesanan, $vnum, $keterangan]);
            } catch (Exception $e) {}
        }

        set_flash_message('success', '✓ Riwayat versi baru berhasil diarsipkan.');
        header("Location: workspace.php?id=" . $id_pesanan);
        exit;

    case 'update_profile':
        $nama = trim($_POST['nama'] ?? 'Rani Pratiwi');
        $email = trim($_POST['email'] ?? 'rani.pratiwi@gmail.com');
        $wa = trim($_POST['no_whatsapp'] ?? '+6281234567801');

        $_SESSION['editor_user']['nama'] = $nama;
        $_SESSION['editor_user']['email'] = $email;
        $_SESSION['editor_user']['no_whatsapp'] = $wa;

        if ($db !== null) {
            try {
                $stmt = $db->prepare("UPDATE users SET nama = ?, email = ?, no_whatsapp = ? WHERE id_user = 2");
                $stmt->execute([$nama, $email, $wa]);
            } catch (Exception $e) {}
        }

        set_flash_message('success', '✓ Informasi profil editor berhasil diperbarui.');
        header("Location: profil.php");
        exit;

    case 'publish_order':
    case 'approve_order':
        $id_pesanan = (int)($_POST['id_pesanan'] ?? ($_GET['id'] ?? 1));
        $time_now = date('d M · H.i');

        if ($db !== null) {
            try {
                $stmtChk = $db->prepare("SELECT status_pembayaran, status_produksi, nama_mempelai, kode_singkat, slug_undangan FROM pesanan WHERE id_pesanan = ? LIMIT 1");
                $stmtChk->execute([$id_pesanan]);
                $ordChk = $stmtChk->fetch(PDO::FETCH_ASSOC);

                if ($ordChk) {
                    if (strtolower(trim($ordChk['status_produksi'] ?? '')) === 'selesai') {
                        set_flash_message('info', 'Undangan ini sudah diterbitkan dan berstatus Selesai.');
                        header("Location: workspace.php?id=" . $id_pesanan);
                        exit;
                    }
                    if (strtolower(trim($ordChk['status_pembayaran'] ?? '')) !== 'lunas') {
                        set_flash_message('danger', 'Undangan tidak dapat diterbitkan sebelum pembayaran berstatus Lunas.');
                        header("Location: workspace.php?id=" . $id_pesanan);
                        exit;
                    }

                    $slug = trim($ordChk['slug_undangan'] ?? '');
                    if ($slug === '' || ($slug === 'nadia-farhan' && stripos($ordChk['nama_mempelai'] ?? '', 'nadia') === false)) {
                        $slug_base = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $ordChk['nama_mempelai'] ?? 'undangan'), '-'));
                        $slug = ($slug_base ?: 'undangan') . '-' . ($ordChk['kode_singkat'] ?: $id_pesanan);
                    }

                    $stmt = $db->prepare("UPDATE pesanan SET status_produksi = 'Selesai', tahap_editor = 'Selesai', progres_persen = 100, slug_undangan = ? WHERE id_pesanan = ?");
                    $stmt->execute([$slug, $id_pesanan]);

                    $stmtAct = $db->prepare("INSERT INTO pesanan_aktivitas (id_pesanan, waktu, aktivitas, oleh) VALUES (?, ?, 'Undangan disetujui & resmi diterbitkan oleh Editor', ?)");
                    $stmtAct->execute([$id_pesanan, $time_now, $editor_actor_short]);
                }
            } catch (Exception $e) {}
        }

        set_flash_message('success', '✓ Undangan berhasil disetujui & diterbitkan! Status pesanan kini berpindah ke Selesai.');
        header("Location: pesanan.php");
        exit;

    case 'mark_qc_passed':
    case 'advance_print_stage':
        $id_pesanan = (int)($_POST['id_pesanan'] ?? 0);
        $target_stage = trim($_POST['target_stage'] ?? 'selesai');
        $catatan_qc = trim($_POST['catatan_qc'] ?? '');
        $redirect = trim($_POST['redirect'] ?? 'antrean-cetak.php');
        if (strpos($redirect, 'antrean-cetak.php') !== 0) {
            $redirect = 'antrean-cetak.php';
        }
        $time_now = date('d M · H.i');

        if ($id_pesanan > 0 && $db !== null) {
            try {
                $stmtOrd = $db->prepare("SELECT id_pesanan, no_pesanan, status_produksi, tahap_editor FROM pesanan WHERE id_pesanan = ? LIMIT 1");
                $stmtOrd->execute([$id_pesanan]);
                $ord = $stmtOrd->fetch(PDO::FETCH_ASSOC);

                if ($ord) {
                    if ($target_stage === 'finishing') {
                        $upd = $db->prepare("UPDATE pesanan SET tahap_editor = 'Finishing', progres_persen = GREATEST(COALESCE(progres_persen, 0), 65) WHERE id_pesanan = ?");
                        $upd->execute([$id_pesanan]);
                        $logMsg = 'Finishing dimulai';
                        $flashMsg = "✓ Pesanan {$ord['no_pesanan']} dipindahkan ke tahap Finishing.";
                    } elseif ($target_stage === 'qc') {
                        $upd = $db->prepare("UPDATE pesanan SET status_produksi = 'QC akhir', tahap_editor = 'QC akhir', progres_persen = GREATEST(COALESCE(progres_persen, 0), 85) WHERE id_pesanan = ?");
                        $upd->execute([$id_pesanan]);
                        $logMsg = "Masuk QC akhir · {$editor_actor_short}";
                        $flashMsg = "✓ Pesanan {$ord['no_pesanan']} masuk ke tahap QC akhir.";
                    } else {
                        if ($catatan_qc !== '') {
                            $upd = $db->prepare("UPDATE pesanan SET status_produksi = 'Selesai', tahap_editor = 'Siap kirim', progres_persen = 100, catatan_editor = ? WHERE id_pesanan = ?");
                            $upd->execute([$catatan_qc, $id_pesanan]);
                        } else {
                            $upd = $db->prepare("UPDATE pesanan SET status_produksi = 'Selesai', tahap_editor = 'Siap kirim', progres_persen = 100 WHERE id_pesanan = ?");
                            $upd->execute([$id_pesanan]);
                        }
                        $logMsg = "Lolos QC akhir & siap kirim · {$editor_actor_short}";
                        $flashMsg = "✓ Pesanan {$ord['no_pesanan']} ditandai lolos QC & siap kirim!";
                    }

                    $stmtAct = $db->prepare("INSERT INTO pesanan_aktivitas (id_pesanan, waktu, aktivitas, oleh) VALUES (?, ?, ?, ?)");
                    $stmtAct->execute([$id_pesanan, $time_now, $logMsg, $editor_actor_short]);

                    set_flash_message('success', $flashMsg);
                } else {
                    set_flash_message('danger', 'Data pesanan cetak tidak ditemukan.');
                }
            } catch (Exception $e) {
                set_flash_message('danger', 'Gagal memperbarui status QC: ' . $e->getMessage());
            }
        } else {
            set_flash_message('success', '✓ Pesanan ditandai lolos QC & siap kirim!');
        }

        header("Location: $redirect");
        exit;

    default:
        header("Location: index.php");
        exit;
}
