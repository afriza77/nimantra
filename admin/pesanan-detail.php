<?php
/**
 * NIMANTRA STUDIO - Detail Pesanan (Mockup 26)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();
$current_page = 'pesanan';

$id_pesanan = (int)($_GET['id'] ?? 1);

// Fetch order
$stmt = $pdo->prepare("SELECT o.*, u.nama as nama_editor, d.nama_desain, d.gambar_desain, d.isi_paket 
                       FROM pesanan o 
                       LEFT JOIN users u ON o.id_editor = u.id_user 
                       LEFT JOIN desain_undangan d ON o.id_desain = d.id_desain 
                       WHERE o.id_pesanan = ?");
$stmt->execute([$id_pesanan]);
$order = $stmt->fetch();

if (!$order) {
    header("Location: pesanan.php");
    exit;
}

// Fetch payment info
$stmtPay = $pdo->prepare("SELECT * FROM pembayaran WHERE id_pesanan = ? ORDER BY id_pembayaran DESC LIMIT 1");
$stmtPay->execute([$id_pesanan]);
$payment = $stmtPay->fetch();

// Fetch activities / timeline
$stmtAct = $pdo->prepare("SELECT * FROM pesanan_aktivitas WHERE id_pesanan = ? ORDER BY id_aktivitas DESC");
$stmtAct->execute([$id_pesanan]);
$activities = $stmtAct->fetchAll();

// Editors list
$editorsStmt = $pdo->query("SELECT id_user, nama FROM users WHERE role = 'editor' ORDER BY nama ASC");
$editors = $editorsStmt->fetchAll();

$page_title = "Detail Pesanan " . $order['no_pesanan'];
$flash = get_flash_message();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
  <!-- Breadcrumb Code Tag -->
  <div class="page-top-meta">26 / ADMIN · Semua pesanan</div>

  <!-- Page Header -->
  <div class="page-header-row">
    <div>
      <h1 class="page-title">Detail pesanan <?= htmlspecialchars($order['no_pesanan']) ?></h1>
      <p class="page-subtitle">Semua pesanan / <?= htmlspecialchars($order['nama_pelanggan']) ?> / <?= htmlspecialchars($order['paket_nama']) ?> - Data contoh</p>
      
      <!-- Badges Line -->
      <div style="display: flex; gap: 12px; margin-top: 10px; flex-wrap: wrap;">
        <span class="badge-status <?= get_payment_badge_class($order['status_pembayaran']) ?>">
          ● Pembayaran : <?= htmlspecialchars($order['status_pembayaran']) ?>
        </span>
        <span class="badge-status <?= get_production_badge_class($order['status_produksi']) ?>">
          ● Produksi : <?= htmlspecialchars($order['status_produksi']) ?>
        </span>
        <span class="badge-status badge-info">
          ● <?= htmlspecialchars($order['jenis_produk']) ?>
        </span>
      </div>
    </div>
    
    <div>
      <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $order['no_whatsapp']) ?>?text=Halo%20<?= urlencode($order['nama_pelanggan']) ?>%2C%20kami%20dari%20Nimantra%20Studio%20ingin%20mengonfirmasi%20pesanan%20<?= urlencode($order['no_pesanan']) ?>" target="_blank" class="btn btn-primary btn-pill">
        Hubungi pelanggan <span style="font-size: 0.9em;">↗</span>
      </a>
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="flash-alert <?= htmlspecialchars($flash['type']) ?>">
      <span><?= htmlspecialchars($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:bold;">&times;</button>
    </div>
  <?php endif; ?>

  <!-- 2-Column Split Layout -->
  <div class="grid-2-cols">
    <!-- LEFT COLUMN -->
    <div>
      <!-- Card 1: Pelanggan & Produk -->
      <div class="card">
        <h2 class="card-title" style="margin-bottom: 16px;">Pelanggan & produk</h2>
        
        <div style="display: flex; gap: 16px 20px; align-items: flex-start; flex-wrap: wrap;">
          <!-- Product Artwork Preview -->
          <div style="width: 110px; border-radius: var(--adm-radius-sm); overflow: hidden; border: 1px solid var(--adm-border-subtle); flex-shrink: 0;">
            <img src="../assets/img/<?= htmlspecialchars($order['gambar_desain'] ?? 'cat_sage_reverie.jpg') ?>" alt="Preview" style="width: 100%; height: auto; display: block;">
          </div>

          <div style="flex: 1; min-width: 0; font-size: 0.86rem; overflow-wrap: anywhere;">
            <h3 style="font-family: var(--adm-font-serif); font-size: 1.5rem; font-weight: 500; color: var(--adm-text-main); margin-bottom: 2px;">
              <?= htmlspecialchars($order['nama_mempelai']) ?>
            </h3>
            <div style="color: var(--adm-text-muted); font-size: 0.82rem; margin-bottom: 12px;">
              <?= htmlspecialchars($order['nama_desain'] ?? 'Sage Reverie') ?> · <?= htmlspecialchars($order['paket_nama']) ?>
            </div>

            <div class="adm-kv-grid" style="margin-bottom: 6px;">
              <span style="color: var(--adm-text-muted);">Nama pemesan:</span>
              <strong style="color: var(--adm-text-main);"><?= htmlspecialchars($order['nama_pelanggan']) ?></strong>

              <span style="color: var(--adm-text-muted);">WhatsApp:</span>
              <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $order['no_whatsapp']) ?>" target="_blank" style="color: var(--adm-primary); font-weight: 500;"><?= htmlspecialchars($order['no_whatsapp']) ?></a>

              <span style="color: var(--adm-text-muted);">Email:</span>
              <span><?= htmlspecialchars($order['email']) ?></span>

              <span style="color: var(--adm-text-muted);">Tanggal acara:</span>
              <span><?= format_tanggal_indo($order['tanggal_acara']) ?></span>

              <span style="color: var(--adm-text-muted);">Lokasi:</span>
              <span><?= htmlspecialchars($order['lokasi_acara'] ?? '-') ?></span>
            </div>
          </div>
        </div>
      </div>

      <!-- Card 2: Rincian Biaya & Verifikasi -->
      <?php
        $payStatus = $order['status_pembayaran'] ?? 'Belum dibayar';
        $isPayLunas = ($payStatus === 'Lunas');
        $isPayVerif = ($payStatus === 'Perlu verifikasi');
        $buktiInfo = resolve_bukti_pembayaran_info($payment['bukti_pembayaran'] ?? '');
        $tglBukti = $payment['bukti_diunggah_at'] ?? ($payment['tgl_pembayaran'] ?? null);
      ?>
      <div class="card" id="verifikasiPembayaranCard">
        <h2 class="card-title" style="margin-bottom: 16px;">Rincian biaya &amp; verifikasi</h2>

        <div style="display: flex; flex-direction: column; gap: 8px; font-size: 0.86rem; margin-bottom: 14px;">
          <div style="display: flex; justify-content: space-between;">
            <span><?= htmlspecialchars($order['paket_nama']) ?> × <?= (int)$order['jumlah'] ?></span>
            <strong><?= format_rupiah($order['subtotal']) ?></strong>
          </div>
          <div style="display: flex; justify-content: space-between; color: var(--adm-text-muted);">
            <span>Biaya layanan</span>
            <span><?= format_rupiah($order['biaya_layanan']) ?></span>
          </div>
          <?php if ($order['biaya_ongkir'] > 0): ?>
          <div style="display: flex; justify-content: space-between; color: var(--adm-text-muted);">
            <span>Biaya ongkos kirim</span>
            <span><?= format_rupiah($order['biaya_ongkir']) ?></span>
          </div>
          <?php endif; ?>
          <div class="struk-divider" style="margin: 8px 0;"></div>
          <div style="display: flex; justify-content: space-between; font-size: 0.96rem; font-weight: 600;">
            <span>Total tagihan</span>
            <span style="font-family: var(--adm-font-serif); font-size: 1.28rem;"><?= format_rupiah($order['total_harga']) ?></span>
          </div>
        </div>

        <div style="background-color: var(--adm-bg-card-subtle); border-radius: var(--adm-radius-sm); padding: 14px 16px; font-size: 0.82rem; margin-bottom: 16px;">
          <div class="adm-kv-grid">
            <span style="color: var(--adm-text-muted);">Metode pembayaran:</span>
            <strong><?= htmlspecialchars($payment['metode'] ?? ($order['metode_pembayaran'] ?? 'QRIS')) ?></strong>

            <span style="color: var(--adm-text-muted);">Referensi / Pengirim:</span>
            <span><?= htmlspecialchars($payment['referensi_pembayaran'] ?? '-') ?></span>

            <span style="color: var(--adm-text-muted);">Bukti masuk:</span>
            <span><?= !empty($tglBukti) ? htmlspecialchars(format_tanggal_indo($tglBukti, true)) : 'Belum ada pembayaran' ?></span>

            <?php if (!empty($payment['catatan_pembayaran'])): ?>
              <span style="color: var(--adm-text-muted);">Catatan pelanggan:</span>
              <span><?= htmlspecialchars($payment['catatan_pembayaran']) ?></span>
            <?php endif; ?>

            <span style="color: var(--adm-text-muted);">Diverifikasi oleh:</span>
            <span><?= $isPayLunas ? htmlspecialchars($payment['diverifikasi_oleh'] ?: 'Alya Salsabila') : 'Belum diverifikasi' ?></span>
          </div>

          <div style="margin-top: 10px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <?php if ($isPayLunas): ?>
              <span class="badge-status badge-success">● Lunas · Pembayaran terverifikasi ✓</span>
            <?php elseif ($isPayVerif): ?>
              <span class="badge-status badge-warning">● Perlu verifikasi · Menunggu pengecekan Admin</span>
            <?php else: ?>
              <span class="badge-status badge-muted">● Belum dibayar</span>
            <?php endif; ?>
          </div>

          <?php if (!$isPayLunas && !empty($payment['catatan_verifikasi'])): ?>
            <div style="margin-top: 10px; padding: 8px 10px; background: #FDECEA; border: 1px solid #E5A9A2; border-radius: 6px; color: #7F261E; font-size: 0.78rem;">
              <strong>Riwayat penolakan:</strong> <?= htmlspecialchars($payment['catatan_verifikasi']) ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- Pratinjau Bukti Pembayaran Pelanggan -->
        <div style="margin-bottom: 16px; padding: 12px 14px; border: 1px solid var(--adm-border-subtle); border-radius: var(--adm-radius-sm); background: #fff;">
          <div style="font-size: 0.78rem; font-weight: 600; color: var(--adm-text-main); margin-bottom: 8px;">
            Bukti Pembayaran Pelanggan
          </div>
          <?php if ($buktiInfo['exists']): ?>
            <?php if ($buktiInfo['is_pdf']): ?>
              <div class="adm-action-row" style="justify-content: space-between;">
                <span style="font-size: 0.82rem; color: var(--adm-text-muted); min-width: 0; overflow-wrap: anywhere;">📄 File PDF: <?= htmlspecialchars($buktiInfo['filename']) ?></span>
                <a href="<?= htmlspecialchars($buktiInfo['url']) ?>" target="_blank" class="btn btn-outline btn-sm">Buka Bukti PDF ↗</a>
              </div>
            <?php else: ?>
              <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                <a href="javascript:void(0)" onclick="openAdminBuktiModal()" title="Klik untuk perbesar bukti pembayaran">
                  <img src="<?= htmlspecialchars($buktiInfo['url']) ?>" alt="Bukti pembayaran pelanggan" style="max-width: 140px; max-height: 110px; object-fit: cover; border-radius: 6px; border: 1px solid var(--adm-border-subtle); display: block;">
                </a>
                <div style="flex: 1; min-width: 0; font-size: 0.78rem; color: var(--adm-text-muted); overflow-wrap: anywhere;">
                  <div>File: <strong><?= htmlspecialchars($buktiInfo['filename']) ?></strong></div>
                  <div class="adm-action-row" style="margin-top: 8px;">
                    <button type="button" class="btn btn-outline btn-sm" onclick="openAdminBuktiModal()">Lihat ukuran penuh</button>
                    <a href="<?= htmlspecialchars($buktiInfo['url']) ?>" target="_blank" class="btn btn-outline btn-sm">Buka di tab baru ↗</a>
                  </div>
                </div>
              </div>
            <?php endif; ?>
          <?php elseif (!empty($buktiInfo['filename'])): ?>
            <div style="font-size: 0.8rem; color: var(--adm-text-muted);">
              Referensi file tercatat: <strong><?= htmlspecialchars($buktiInfo['filename']) ?></strong> (file contoh / tidak tersedia di folder unggahan).
            </div>
          <?php else: ?>
            <div style="font-size: 0.8rem; color: var(--adm-text-muted);">
              Pelanggan belum mengunggah file bukti pembayaran.
            </div>
          <?php endif; ?>
        </div>

        <!-- Tombol Aksi Verifikasi Admin -->
        <?php if (!$isPayLunas): ?>
          <div class="adm-action-row">
            <form action="actions.php?action=verify_payment" method="POST" style="margin: 0;">
              <input type="hidden" name="id_pesanan" value="<?= (int)$order['id_pesanan'] ?>">
              <input type="hidden" name="id_pembayaran" value="<?= (int)($payment['id_pembayaran'] ?? 0) ?>">
              <input type="hidden" name="redirect" value="pesanan-detail.php?id=<?= (int)$order['id_pesanan'] ?>">
              <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Verifikasi pembayaran dan tandai pesanan ini sebagai Lunas?');">
                ✓ Verifikasi Pembayaran &amp; Pesanan
              </button>
            </form>

            <?php if (!empty($payment['id_pembayaran'])): ?>
              <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('formTolakBuktiBox').style.display = (document.getElementById('formTolakBuktiBox').style.display === 'none' ? 'block' : 'none');" style="color: #9C3828; border-color: #E5A9A2;">
                Tolak / Minta Upload Ulang
              </button>
            <?php endif; ?>
          </div>

          <?php if (!empty($payment['id_pembayaran'])): ?>
            <form id="formTolakBuktiBox" action="actions.php?action=reject_payment" method="POST" style="display: none; margin-top: 12px; padding: 12px; background: #FDF4F3; border: 1px solid #E5A9A2; border-radius: 8px;">
              <input type="hidden" name="id_pesanan" value="<?= (int)$order['id_pesanan'] ?>">
              <input type="hidden" name="id_pembayaran" value="<?= (int)$payment['id_pembayaran'] ?>">
              <input type="hidden" name="redirect" value="pesanan-detail.php?id=<?= (int)$order['id_pesanan'] ?>">
              <label class="form-label" style="font-size: 0.78rem; color: #7F261E;">Alasan penolakan (akan tampil di akun pelanggan):</label>
              <textarea name="catatan_verifikasi" class="form-textarea" rows="2" placeholder="Misal: Nominal transfer tidak sesuai atau gambar bukti buram." required></textarea>
              <div class="adm-action-row" style="margin-top: 8px; justify-content: flex-end;">
                <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('formTolakBuktiBox').style.display='none';">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm" style="background: #9C3828; border-color: #9C3828;">Kirim Penolakan</button>
              </div>
            </form>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <!-- Card 3: Penugasan & Progres -->
      <div class="card">
        <h2 class="card-title" style="margin-bottom: 16px;">Penugasan & progres</h2>

        <form action="actions.php?action=assign_editor" method="POST" style="margin-bottom: 22px;">
          <input type="hidden" name="id_pesanan" value="<?= $order['id_pesanan'] ?>">
          <input type="hidden" name="redirect" value="pesanan-detail.php?id=<?= $order['id_pesanan'] ?>">

          <div class="adm-grid-2" style="margin-bottom: 12px;">
            <div class="form-group" style="margin-bottom: 0;">
              <label class="form-label">Editor ditugaskan</label>
              <select name="id_editor" class="form-select">
                <option value="">-- Pilih Editor --</option>
                <?php foreach ($editors as $ed): ?>
                  <option value="<?= $ed['id_user'] ?>" <?= ($order['id_editor'] == $ed['id_user']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($ed['nama']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
              <label class="form-label">Deadline draft</label>
              <input type="text" name="deadline_draft" class="form-control" value="<?= htmlspecialchars($order['deadline_draft'] ?? '24 Okt 2026, 15.00 WIB') ?>">
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-sm">
            Simpan penugasan
          </button>
        </form>

        <!-- Stepper Visual -->
        <?php
          $stBayar = strtolower(trim($order['status_pembayaran'] ?? ''));
          $stProd  = strtolower(trim($order['status_produksi'] ?? ''));
          $isPaid  = ($stBayar === 'lunas');
          $isDone  = ($stProd === 'selesai');
          $isReady = in_array($stProd, ['siap terbit', 'siap_terbit'], true);
          $isWaitApproval = in_array($stProd, ['menunggu persetujuan', 'qc akhir'], true);
          $isInDraft = $isPaid && !$isDone && !$isReady && !$isWaitApproval;

          $clsDibayar = $isPaid ? 'completed' : 'current';
          $lblDibayar = $isPaid ? '✓ Dibayar' : 'Dibayar';

          $clsBrief = !$isPaid ? '' : (($stProd === 'belum diproduksi') ? 'current' : 'completed');
          $lblBrief = ($clsBrief === 'completed') ? '✓ Brief' : 'Brief';

          $clsDraft = (!$isPaid || $stProd === 'belum diproduksi') ? '' : ($isInDraft ? 'current' : 'completed');
          $lblDraft = ($clsDraft === 'completed') ? '✓ Draft' : 'Draft';

          $clsSetuju = ($isReady || $isDone) ? 'completed' : ($isWaitApproval ? 'current' : '');
          $lblSetuju = ($clsSetuju === 'completed') ? '✓ Persetujuan' : 'Persetujuan';

          $clsTerbit = $isDone ? 'completed' : ($isReady ? 'current' : '');
          $lblTerbit = $isDone ? '✓ Terbit' : 'Terbit';
        ?>
        <div class="stepper-bar">
          <div class="step-node <?= $clsDibayar ?>"><?= $lblDibayar ?></div>
          <div class="step-node <?= $clsBrief ?>"><?= $lblBrief ?></div>
          <div class="step-node <?= $clsDraft ?>"><?= $lblDraft ?></div>
          <div class="step-node <?= $clsSetuju ?>"><?= $lblSetuju ?></div>
          <div class="step-node <?= $clsTerbit ?>"><?= $lblTerbit ?></div>
        </div>

        <!-- Activity Table -->
        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th style="width: 100px;">Waktu</th>
                <th>Aktivitas</th>
                <th style="width: 70px;">Oleh</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($activities as $act): ?>
              <tr>
                <td style="font-size: 0.8rem; color: var(--adm-text-muted);"><?= htmlspecialchars($act['waktu']) ?></td>
                <td><?= htmlspecialchars($act['aktivitas']) ?></td>
                <td><strong style="color: var(--adm-primary);"><?= htmlspecialchars($act['oleh']) ?></strong></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div style="margin-top: 14px; font-size: 0.78rem; color: var(--adm-text-muted); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
          <span>
            <?php if ($isDone): ?>
              Persetujuan pelanggan: <strong style="color:#2E7D32;">Sudah diterima</strong>. Undangan telah resmi diterbitkan &amp; selesai.
            <?php elseif ($isReady): ?>
              Persetujuan pelanggan: <strong style="color:#2E7D32;">Sudah diterima</strong>. Menunggu editor menerbitkan undangan.
            <?php elseif ($isWaitApproval): ?>
              Persetujuan pelanggan: Belum diterima. Penerbitan menunggu persetujuan.
            <?php elseif ($isPaid): ?>
              Pesanan dalam proses pengerjaan draft oleh editor studio.
            <?php else: ?>
              Menunggu konfirmasi / verifikasi pembayaran dari pelanggan.
            <?php endif; ?>
          </span>
          <?php if ($isDone): ?>
            <a href="../undangan.php?id=<?= (int)$order['id_pesanan'] ?>" target="_blank" class="btn btn-outline btn-sm">
              Lihat undangan terbit ↗
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- RIGHT COLUMN -->
    <div>
      <!-- Official Struk Pembayaran -->
      <div class="struk-card" id="strukPrintArea" style="margin-bottom: 24px;">
        <div class="struk-brand">
          <img src="../assets/img/logo_nimantra_baru.png" alt="Nimantra Logo">
          <span>nimantra studio</span>
        </div>

        <div class="struk-title">
          <span>Struk pembayaran</span>
          <?php if ($isPayLunas): ?>
            <span style="font-size: 0.76rem; color: #2F592E; background-color: #E6EFE4; padding: 2px 8px; border-radius: 9999px;">● Lunas</span>
          <?php elseif ($isPayVerif): ?>
            <span style="font-size: 0.76rem; color: #94621A; background-color: #FDF3E1; padding: 2px 8px; border-radius: 9999px;">● Perlu verifikasi</span>
          <?php else: ?>
            <span style="font-size: 0.76rem; color: #737B70; background-color: #EFECE6; padding: 2px 8px; border-radius: 9999px;">● Belum dibayar</span>
          <?php endif; ?>
        </div>

        <div class="struk-meta-row">
          <?= htmlspecialchars($payment['no_invoice'] ?? 'INV/2026/1018/0248') ?> · <?= htmlspecialchars($order['no_pesanan']) ?>
        </div>

        <div style="font-size: 0.82rem; margin-bottom: 12px;">
          <div><span style="color: var(--adm-text-muted);">Nama pemesan:</span> <strong><?= htmlspecialchars($order['nama_pelanggan']) ?></strong></div>
          <div style="margin-top: 3px;"><span style="color: var(--adm-text-muted);">Tanggal pesanan:</span> <?= format_tanggal_indo($order['tgl_pesanan']) ?></div>
          <div style="margin-top: 3px;"><span style="color: var(--adm-text-muted);">Tanggal bayar:</span> <?= format_tanggal_indo($payment['tgl_pembayaran'] ?? $order['tgl_pesanan'], true) ?></div>
        </div>

        <div class="struk-divider"></div>

        <div style="margin-bottom: 14px;">
          <div style="font-weight: 600; font-size: 0.88rem;"><?= htmlspecialchars($order['nama_desain'] ?? 'Sage Reverie') ?> · <?= htmlspecialchars($order['paket_nama']) ?></div>
          <div style="font-size: 0.78rem; color: var(--adm-text-muted); margin-top: 2px;">Jumlah: <?= (int)$order['jumlah'] ?> undangan</div>
          
          <div style="margin-top: 10px; display: flex; flex-direction: column; gap: 4px; font-size: 0.82rem;">
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--adm-text-muted);">Subtotal paket</span>
              <span><?= format_rupiah($order['subtotal']) ?></span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--adm-text-muted);">Personalisasi</span>
              <span>Termasuk</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--adm-text-muted);">Biaya layanan</span>
              <span><?= format_rupiah($order['biaya_layanan']) ?></span>
            </div>
          </div>
        </div>

        <div class="struk-divider"></div>

        <div class="struk-total-row">
          <span>Total pembayaran</span>
          <span style="font-family: var(--adm-font-serif); font-size: 1.35rem; color: var(--adm-primary-dark);"><?= format_rupiah($order['total_harga']) ?></span>
        </div>

        <div style="font-size: 0.78rem; color: var(--adm-text-muted); margin-top: 6px;">
          Metode: <?= htmlspecialchars($payment['metode'] ?? 'QRIS') ?><br>
          Referensi pembayaran: <?= htmlspecialchars($payment['referensi_pembayaran'] ?? 'NMT-PAY-0248') ?>
        </div>

        <div class="struk-note">
          Terima kasih telah mempercayakan cerita bahagia Anda kepada nimantra studio.
        </div>

        <!-- Action Buttons -->
        <div class="adm-action-row no-print">
          <a href="struk-cetak.php?id=<?= $order['id_pesanan'] ?>" target="_blank" class="btn btn-primary btn-sm" style="flex: 1;">
            Unduh PDF
          </a>
          <button type="button" class="btn btn-outline btn-sm" onclick="navigator.clipboard.writeText(window.location.href); alert('Tautan struk berhasil disalin!');" style="flex: 1;">
            Bagikan
          </button>
          <button type="button" class="btn btn-outline btn-sm" onclick="window.printReceipt();" style="flex: 1;">
            Cetak
          </button>
        </div>
      </div>

      <!-- Card: Catatan Admin -->
      <div class="card">
        <h2 class="card-title" style="margin-bottom: 14px;">Catatan admin</h2>

        <form action="actions.php?action=save_order_notes" method="POST">
          <input type="hidden" name="id_pesanan" value="<?= $order['id_pesanan'] ?>">
          <div class="form-group">
            <textarea name="catatan_admin" class="form-textarea" rows="4" placeholder="Catatan internal studio..."><?= htmlspecialchars($order['catatan_admin'] ?? '') ?></textarea>
          </div>

          <button type="submit" class="btn btn-outline btn-sm">
            Simpan catatan
          </button>
        </form>
      </div>
    </div>
  </div>

  <div style="margin-top: 40px; text-align: center; font-size: 0.76rem; color: var(--adm-text-muted);">
    nimantra studio · Data contoh · nimantrastudio12@gmail.com
  </div>
</main>

<!-- Modal Pratinjau Bukti Pembayaran Admin -->
<div id="modalAdminBukti" class="admin-modal-overlay">
  <div class="admin-modal-card admin-modal-card--wide">
    <div class="admin-modal-header">
      <h3 class="admin-modal-title">Bukti Pembayaran · <?= htmlspecialchars($order['no_pesanan']) ?></h3>
      <button type="button" class="admin-modal-close" onclick="closeAdminBuktiModal()" aria-label="Tutup pratinjau">&times;</button>
    </div>
    <div style="font-size:0.82rem; color:var(--adm-text-muted); margin-bottom:12px;">
      Pelanggan: <strong><?= htmlspecialchars($order['nama_pelanggan']) ?></strong> · Total: <strong><?= format_rupiah($order['total_harga']) ?></strong> · Metode: <strong><?= htmlspecialchars($payment['metode'] ?? ($order['metode_pembayaran'] ?? 'QRIS')) ?></strong>
    </div>
    <?php if ($buktiInfo['exists'] && !$buktiInfo['is_pdf']): ?>
      <div style="text-align:center; background:#fff; padding:10px; border-radius:8px; border:1px solid var(--adm-border-subtle); margin-bottom:16px;">
        <img src="<?= htmlspecialchars($buktiInfo['url']) ?>" alt="Bukti pembayaran" style="max-width:100%; max-height:60vh; object-fit:contain; border-radius:6px;">
      </div>
    <?php endif; ?>
    <div class="adm-action-row" style="justify-content: flex-end;">
      <?php if (!$isPayLunas): ?>
        <form action="actions.php?action=verify_payment" method="POST" style="margin:0;">
          <input type="hidden" name="id_pesanan" value="<?= (int)$order['id_pesanan'] ?>">
          <input type="hidden" name="id_pembayaran" value="<?= (int)($payment['id_pembayaran'] ?? 0) ?>">
          <input type="hidden" name="redirect" value="pesanan-detail.php?id=<?= (int)$order['id_pesanan'] ?>">
          <button type="submit" class="btn btn-primary btn-sm">✓ Verifikasi Lunas</button>
        </form>
      <?php endif; ?>
      <button type="button" class="btn btn-outline btn-sm" onclick="closeAdminBuktiModal()">Tutup</button>
    </div>
  </div>
</div>

<script>
function openAdminBuktiModal() {
  const m = document.getElementById('modalAdminBukti');
  if (m) {
    m.classList.add('open');
    document.body.classList.add('no-scroll');
  }
}
function closeAdminBuktiModal() {
  const m = document.getElementById('modalAdminBukti');
  if (m) {
    m.classList.remove('open');
    document.body.classList.remove('no-scroll');
  }
}
const modalAdminBukti = document.getElementById('modalAdminBukti');
if (modalAdminBukti) {
  modalAdminBukti.addEventListener('click', function(e) {
    if (e.target === this) closeAdminBuktiModal();
  });
}
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    const m = document.getElementById('modalAdminBukti');
    if (m && m.classList.contains('open')) closeAdminBuktiModal();
  }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
