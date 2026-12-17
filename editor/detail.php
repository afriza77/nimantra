<?php
/**
 * NIMANTRA STUDIO - Detail Pesanan Editor (Mockup 26)
 * 26 / EDITOR - Detail pesanan
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'pesanan';
$page_title = 'Detail Pesanan';

$id_pesanan = (int)($_GET['id'] ?? 1);
$order = get_editor_order_detail($id_pesanan);
$activities = get_editor_activities_list($id_pesanan);

$payment = null;
$db_det = getDB();
if ($db_det !== null && $order) {
    try {
        $stPay = $db_det->prepare("SELECT * FROM pembayaran WHERE id_pesanan = ? ORDER BY id_pembayaran DESC LIMIT 1");
        $stPay->execute([(int)$order['id_pesanan']]);
        $payment = $stPay->fetch();
    } catch (Exception $e) {}
}
$no_invoice_det = $payment['no_invoice'] ?? ($order['no_invoice'] ?? ('INV/' . date('Y/md') . '/' . ($order['kode_singkat'] ?? '0001')));
$ref_bayar_det = $payment['referensi_pembayaran'] ?? ($order['referensi_bayar'] ?? ('NMT-PAY-' . ($order['kode_singkat'] ?? '0001')));
$metode_det = $payment['metode'] ?? ($order['metode_pembayaran'] ?? ($order['metode_bayar'] ?? 'QRIS'));
$tgl_bayar_det = !empty($payment['tgl_pembayaran']) ? format_tanggal_indo($payment['tgl_pembayaran'], true) : '-';
$verif_oleh_det = !empty($payment['diverifikasi_oleh']) ? $payment['diverifikasi_oleh'] : (($order['status_pembayaran'] ?? '') === 'Lunas' ? 'Alya Salsabila' : 'Belum diverifikasi');
$tgl_pesanan_det = !empty($order['tgl_pesanan']) ? format_tanggal_indo_full($order['tgl_pesanan']) : '-';

$flash = get_flash_message();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
  <!-- Breadcrumb / Page Meta Tag -->
  <div class="page-top-meta">26 / EDITOR · Detail pesanan</div>

  <!-- Page Header Row -->
  <div class="page-header-row">
    <div>
      <h1 class="page-title">Detail pesanan <?= htmlspecialchars($order['no_pesanan']) ?></h1>
      <p class="page-subtitle">Semua pesanan / <?= htmlspecialchars($order['nama_pelanggan']) ?> / <?= htmlspecialchars($order['paket_nama']) ?> · Data contoh</p>
      
      <!-- Badges Line -->
      <div style="display: flex; gap: 10px; margin-top: 10px; flex-wrap: wrap;">
        <span class="badge-status badge-success" style="background:#EBF5EB; color:#2E6030; border:1px solid #C8E6C9; padding:4px 12px; border-radius:9999px; font-size:0.78rem; font-weight:600;">
          ● Pembayaran : <?= htmlspecialchars($order['status_pembayaran']) ?>
        </span>
        <span class="badge-status badge-accent" style="background:#FDF3E9; color:#A65B21; border:1px solid #F5D6B6; padding:4px 12px; border-radius:9999px; font-size:0.78rem; font-weight:600;">
          ● Produksi : <?= htmlspecialchars($order['status_produksi']) ?>
        </span>
        <span class="badge-status badge-info" style="background:#EEF4F8; color:#2B5575; border:1px solid #D2E4F0; padding:4px 12px; border-radius:9999px; font-size:0.78rem; font-weight:500;">
          ● <?= htmlspecialchars($order['jenis_produk']) ?>
        </span>
      </div>
    </div>
    
    <div>
      <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $order['no_whatsapp']) ?>" target="_blank" class="btn btn-primary btn-pill">
        Hubungi pelanggan ↗
      </a>
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="flash-alert <?= htmlspecialchars($flash['type']) ?>" style="background:#EDF3EC; border:1px solid #D8E3D6; padding:12px 18px; border-radius:8px; margin-bottom:20px; display:flex; justify-content:space-between;">
      <span><?= htmlspecialchars($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:bold;">&times;</button>
    </div>
  <?php endif; ?>

  <!-- 2-Column Split Layout -->
  <div class="grid-2-cols">
    <!-- LEFT COLUMN -->
    <div>
      <!-- Card 1: Pelanggan & produk -->
      <div class="card">
        <h2 class="card-title" style="margin-bottom: 16px;">Pelanggan & produk</h2>
        
        <div class="ed-customer-flex">
          <!-- Product Artwork Preview -->
          <div style="width: 110px; border-radius: var(--adm-radius-sm); overflow: hidden; border: 1px solid var(--ed-border); flex-shrink: 0; box-shadow: 0 4px 10px rgba(0,0,0,0.05);">
            <img src="../assets/img/<?= htmlspecialchars($order['gambar_desain'] ?? 'cat_sage_reverie.jpg') ?>" alt="Preview" style="width: 100%; height: auto; display: block;">
          </div>

          <!-- Product & Customer Details -->
          <div style="flex: 1; min-width: 0; overflow-wrap: anywhere;">
            <div style="font-family: var(--adm-font-serif); font-size: 1.5rem; font-weight: 500; color: var(--ed-text-main); margin-bottom: 4px;">
              <?= htmlspecialchars($order['nama_mempelai']) ?>
            </div>
            <div style="font-size: 0.84rem; color: var(--ed-text-muted); margin-bottom: 14px;">
              <?= htmlspecialchars($order['nama_desain'] ?? $order['jenis_produk']) ?> · <?= htmlspecialchars($order['paket_nama']) ?>
            </div>

            <div class="ed-grid-2" style="gap: 10px 16px; font-size: 0.84rem;">
              <div>
                <span style="color: var(--ed-text-muted); display: block; font-size: 0.74rem;">Nama pemesan</span>
                <strong><?= htmlspecialchars($order['nama_pelanggan']) ?></strong>
              </div>
              <div>
                <span style="color: var(--ed-text-muted); display: block; font-size: 0.74rem;">WhatsApp</span>
                <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $order['no_whatsapp']) ?>" target="_blank" style="color: var(--ed-primary); font-weight: 600;">
                  <?= htmlspecialchars($order['no_whatsapp']) ?>
                </a>
              </div>
              <div class="ed-grid-span-2">
                <span style="color: var(--ed-text-muted); display: block; font-size: 0.74rem;">Email</span>
                <span><?= htmlspecialchars($order['email']) ?></span>
              </div>
              <div>
                <span style="color: var(--ed-text-muted); display: block; font-size: 0.74rem;">Tanggal acara</span>
                <span><?= format_tanggal_indo_full($order['tanggal_acara']) ?></span>
              </div>
              <div>
                <span style="color: var(--ed-text-muted); display: block; font-size: 0.74rem;">Waktu acara</span>
                <span><?= htmlspecialchars($order['waktu_acara'] ?: '-') ?></span>
              </div>
              <div class="ed-grid-span-2">
                <span style="color: var(--ed-text-muted); display: block; font-size: 0.74rem;">Lokasi</span>
                <span><?= htmlspecialchars($order['lokasi_acara'] ?: 'Belum diisi pelanggan') ?></span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Card 2: Rincian biaya & verifikasi -->
      <div class="card">
        <h2 class="card-title" style="margin-bottom: 16px;">Rincian biaya & verifikasi</h2>
        
        <div style="display: flex; flex-direction: column; gap: 10px; font-size: 0.86rem; border-bottom: 1px solid var(--ed-border); padding-bottom: 14px; margin-bottom: 14px;">
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--ed-text-body);"><?= htmlspecialchars($order['paket_nama']) ?> × <?= (int)$order['jumlah'] ?></span>
            <strong style="color: var(--ed-text-main);"><?= format_rupiah($order['subtotal']) ?></strong>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--ed-text-muted);">Biaya layanan</span>
            <span><?= format_rupiah($order['biaya_layanan']) ?></span>
          </div>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 18px;">
          <span style="font-weight: 600; font-size: 0.95rem; color: var(--ed-text-main);">Total tagihan</span>
          <span style="font-family: var(--adm-font-serif); font-size: 1.6rem; font-weight: 600; color: var(--ed-primary-dark);">
            <?= format_rupiah($order['total_harga']) ?>
          </span>
        </div>

        <div style="background-color: #FAF8F4; border-radius: var(--adm-radius-sm); border: 1px solid var(--ed-border); padding: 14px 16px; font-size: 0.82rem; display: flex; flex-direction: column; gap: 8px;">
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--ed-text-muted);">Metode pembayaran</span>
            <strong><?= htmlspecialchars($metode_det) ?></strong>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--ed-text-muted);">Referensi</span>
            <span style="font-family: monospace; font-size: 0.84rem;"><?= htmlspecialchars($ref_bayar_det) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--ed-text-muted);">Dibayar</span>
            <span><?= htmlspecialchars($tgl_bayar_det) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--ed-text-muted);">Diverifikasi oleh</span>
            <span><?= htmlspecialchars($verif_oleh_det) ?></span>
          </div>
          <div style="margin-top: 6px; padding-top: 8px; border-top: 1px dashed var(--ed-border); display: flex; justify-content: space-between; align-items: center;">
            <span style="color: <?= ($order['status_pembayaran'] === 'Lunas') ? '#2E6030' : '#A65B21' ?>; font-weight: 600; display: flex; align-items: center; gap: 4px;">
              ● <?= htmlspecialchars($order['status_pembayaran']) ?><?= ($order['status_pembayaran'] === 'Lunas') ? ' · Nominal sesuai ✓' : '' ?>
            </span>
            <button type="button" class="btn btn-outline btn-sm" onclick="showToast('Status pembayaran: <?= htmlspecialchars(addslashes($order['status_pembayaran'])) ?>')">
              Lihat bukti pembayaran
            </button>
          </div>
        </div>
      </div>

      <!-- Card 3: Penugasan & progres -->
      <div class="card">
        <h2 class="card-title" style="margin-bottom: 16px;">Penugasan & progres</h2>
        
        <div class="ed-grid-2" style="margin-bottom: 14px;">
          <div>
            <label style="font-size: 0.76rem; color: var(--ed-text-muted); display: block; margin-bottom: 4px;">Editor ditugaskan</label>
            <select class="filter-input" style="width: 100%;" disabled>
              <option value="2" <?= ((int)($order['id_editor'] ?? 2) === 2) ? 'selected' : '' ?>>Rani Pratiwi</option>
              <option value="3" <?= ((int)($order['id_editor'] ?? 2) === 3) ? 'selected' : '' ?>>Dewi Lestari</option>
              <option value="4" <?= ((int)($order['id_editor'] ?? 2) === 4) ? 'selected' : '' ?>>Fajar Ramadhan</option>
            </select>
          </div>
          <div>
            <label style="font-size: 0.76rem; color: var(--ed-text-muted); display: block; margin-bottom: 4px;">Deadline draft</label>
            <input type="text" class="filter-input" style="width: 100%;" value="<?= htmlspecialchars($order['deadline_draft'] ?: '-') ?>" readonly>
          </div>
        </div>

        <button type="button" class="btn btn-outline btn-sm" style="margin-bottom: 20px;" onclick="showToast('✓ Penugasan berhasil disimpan')">
          Simpan penugasan
        </button>

        <!-- Stepper Progress Tracker -->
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

          $lineWidth = $isDone ? '100%' : ($isReady ? '85%' : ($isWaitApproval ? '65%' : ($isPaid ? '40%' : '12%')));
        ?>
        <div class="stepper-container" style="margin: 18px 0 24px 0;">
          <div class="stepper-line"></div>
          <div class="stepper-line-active" style="width: <?= $lineWidth ?>;"></div>
          <div class="stepper-steps">
            <div class="step-node <?= $clsDibayar ?>"><?= $lblDibayar ?></div>
            <div class="step-node <?= $clsBrief ?>"><?= $lblBrief ?></div>
            <div class="step-node <?= $clsDraft ?>"><?= $lblDraft ?></div>
            <div class="step-node <?= $clsSetuju ?>"><?= $lblSetuju ?></div>
            <div class="step-node <?= $clsTerbit ?>"><?= $lblTerbit ?></div>
          </div>
        </div>

        <!-- Activity Timeline Table -->
        <h3 style="font-size: 0.88rem; font-weight: 600; color: var(--ed-text-main); margin-bottom: 10px;">Riwayat aktivitas pesanan</h3>
        <div class="table-responsive-wrap">
          <table class="editor-table" style="font-size: 0.82rem; min-width: 320px;">
            <thead>
              <tr>
                <th>WAKTU</th>
                <th>AKTIVITAS</th>
                <th>OLEH</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($activities as $act): ?>
                <tr>
                  <td style="color: var(--ed-text-muted);"><?= htmlspecialchars($act['waktu']) ?></td>
                  <td style="font-weight: 500; color: var(--ed-text-main);"><?= htmlspecialchars($act['aktivitas']) ?></td>
                  <td><?= htmlspecialchars($act['oleh']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div style="font-size: 0.78rem; color: var(--ed-text-muted); margin-top: 14px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
          <span>
            <?php if ($isDone): ?>
              Persetujuan pelanggan: <strong style="color:#2E7D32;">Sudah diterima</strong>. Undangan telah resmi diterbitkan &amp; selesai.
            <?php elseif ($isReady): ?>
              Persetujuan pelanggan: <strong style="color:#2E7D32;">Sudah diterima</strong>. Siap diterbitkan di workspace editor.
            <?php elseif ($isWaitApproval): ?>
              Persetujuan pelanggan: Belum diterima. Penerbitan menunggu persetujuan.
            <?php elseif ($isPaid): ?>
              Pesanan dalam tahap pengerjaan draft oleh editor.
            <?php else: ?>
              Menunggu pembayaran dari pelanggan.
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
      <!-- Card 1: Struk Pembayaran -->
      <div class="card struk-card" style="padding: 28px 24px;">
        <!-- Header Struk with Logo Transparent -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
          <div style="display: flex; align-items: center; gap: 10px;">
            <img src="../assets/img/logo_nimantra_baru.png" alt="Logo" style="width: 32px; height: 32px; object-fit: contain;">
            <div>
              <div style="font-family: var(--adm-font-serif); font-size: 1.15rem; font-weight: 600; color: var(--ed-primary-dark); line-height: 1;">nimantra studio</div>
              <div style="font-size: 0.6rem; letter-spacing: 0.12em; color: var(--ed-text-muted); text-transform: uppercase; margin-top: 2px;">WEDDING & EVENT STATIONERY</div>
            </div>
          </div>
          <span style="font-size: 0.74rem; background: <?= ($order['status_pembayaran'] === 'Lunas') ? '#EBF5EB' : '#FDF3E9' ?>; color: <?= ($order['status_pembayaran'] === 'Lunas') ? '#2E6030' : '#A65B21' ?>; border: 1px solid <?= ($order['status_pembayaran'] === 'Lunas') ? '#C8E6C9' : '#F5D6B6' ?>; padding: 2px 8px; border-radius: 9999px; font-weight: 600;">
            ● <?= htmlspecialchars($order['status_pembayaran']) ?>
          </span>
        </div>

        <h3 style="font-family: var(--adm-font-serif); font-size: 1.4rem; font-weight: 500; color: var(--ed-text-main); margin-bottom: 4px;">
          Struk pembayaran
        </h3>
        <div style="font-size: 0.76rem; color: var(--ed-text-muted); font-family: monospace; margin-bottom: 14px;">
          <?= htmlspecialchars($no_invoice_det) ?> · <?= htmlspecialchars($order['no_pesanan']) ?>
        </div>

        <div style="font-size: 0.82rem; border-top: 1px solid var(--ed-border); border-bottom: 1px solid var(--ed-border); padding: 12px 0; margin-bottom: 14px; display: flex; flex-direction: column; gap: 6px;">
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--ed-text-muted);">Nama pemesan</span>
            <strong><?= htmlspecialchars($order['nama_pelanggan']) ?></strong>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--ed-text-muted);">Tanggal pesanan</span>
            <span><?= htmlspecialchars($tgl_pesanan_det) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--ed-text-muted);">Tanggal bayar</span>
            <span><?= htmlspecialchars($tgl_bayar_det) ?></span>
          </div>
        </div>

        <div style="font-size: 0.82rem; margin-bottom: 14px;">
          <div style="font-weight: 600; color: var(--ed-text-main); margin-bottom: 2px;"><?= htmlspecialchars(($order['nama_desain'] ?? $order['jenis_produk']) . ' · ' . $order['paket_nama']) ?></div>
          <div style="display: flex; justify-content: space-between; color: var(--ed-text-muted); margin-bottom: 6px;">
            <span>Jumlah: <?= (int)$order['jumlah'] ?> (<?= htmlspecialchars($order['nama_mempelai']) ?>)</span>
          </div>
          <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
            <span style="color: var(--ed-text-muted);">Subtotal paket</span>
            <span><?= format_rupiah($order['subtotal']) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
            <span style="color: var(--ed-text-muted);">Personalisasi</span>
            <span>Termasuk</span>
          </div>
          <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
            <span style="color: var(--ed-text-muted);">Biaya layanan</span>
            <span><?= format_rupiah($order['biaya_layanan']) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between; padding-top: 10px; border-top: 1px solid var(--ed-border); font-size: 0.95rem; font-weight: 600; color: var(--ed-text-main);">
            <span>Total pembayaran</span>
            <span style="font-family: var(--adm-font-serif); font-size: 1.25rem; color: var(--ed-primary-dark);"><?= format_rupiah($order['total_harga']) ?></span>
          </div>
        </div>

        <div style="background-color: #FAF8F4; border-radius: var(--adm-radius-sm); padding: 10px 12px; font-size: 0.78rem; color: var(--ed-text-muted); margin-bottom: 16px; line-height: 1.4;">
          Metode: <?= htmlspecialchars($metode_det) ?><br>
          Referensi pembayaran: <?= htmlspecialchars($ref_bayar_det) ?><br>
          <em>Terima kasih telah mempercayakan cerita bahagia Anda kepada nimantra studio.</em>
        </div>

        <div class="ed-action-row no-print">
          <button type="button" class="btn btn-primary btn-sm" style="flex:1;" onclick="window.print()">
            Unduh PDF
          </button>
          <button type="button" class="btn btn-outline btn-sm" style="flex:1;" onclick="showToast('Tautan struk disalin ke papan klip')">
            Bagikan
          </button>
          <button type="button" class="btn btn-outline btn-sm" style="flex:1;" onclick="window.print()">
            Cetak
          </button>
        </div>
      </div>

      <!-- Card 2: Catatan admin & revisi -->
      <div class="card">
        <h2 class="card-title" style="margin-bottom: 14px;">Catatan admin</h2>
        
        <div style="margin-bottom: 12px;">
          <label style="font-size: 0.76rem; color: var(--ed-text-muted); display: block; margin-bottom: 4px;">Catatan internal</label>
          <textarea class="filter-input" style="width: 100%; min-height: 80px; resize: vertical; line-height: 1.45;" readonly><?= htmlspecialchars($order['catatan_admin'] ?: ($order['catatan_pesanan'] ?: 'Belum ada catatan admin.')) ?></textarea>
        </div>

        <button type="button" class="btn btn-outline btn-sm" onclick="showToast('✓ Catatan berhasil disimpan')">
          Simpan catatan
        </button>
      </div>
    </div>
  </div>

<?php include __DIR__ . '/includes/footer.php'; ?>
