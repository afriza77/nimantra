<?php
/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan Selesaikan Pembayaran QRIS
 * Mockup 12: 12 / PENGGUNA - Pesanan saya (Selesaikan pembayaran QRIS · NMT-2026-0248)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'pesanan';
$page_title = 'Selesaikan Pembayaran QRIS — Nimantra Studio';

$pelanggan = $_SESSION['pelanggan_user'];
$flash = get_flash_message();
$pdo = getPelangganDB();

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 1;
$order_param = $_GET['order'] ?? '';

// Default values
$no_pesanan = 'NMT-2026-0248';
$no_invoice = 'INV/2026/1018/0248';
$total_bayar = 251500;
$subtotal = 249000;
$biaya_layanan = 2500;
$paket_label = 'Sage Reverie';
$paket_sub = 'Website Signature · 1 undangan';
$status_bayar = 'Belum dibayar';
$tgl_pesan = '18 Oktober 2026';
$ref_bayar = 'NMT-PAY-0248';
$metode_aktif = 'QRIS';
$bukti_pembayaran = '';
$catatan_pembayaran = '';
$catatan_verifikasi = '';
$bukti_diunggah_at = '';

// Query data pesanan aktual secara live dari database MySQL
if ($pdo) {
    try {
        if (!empty($order_param)) {
            $stmt = $pdo->prepare("SELECT p.*, d.nama_desain, b.no_invoice, b.referensi_pembayaran, b.bukti_pembayaran, b.catatan_pembayaran, b.bukti_diunggah_at, b.catatan_verifikasi, b.metode AS pay_metode
                                   FROM pesanan p 
                                   LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain 
                                   LEFT JOIN pembayaran b ON p.id_pesanan = b.id_pesanan 
                                   WHERE p.no_pesanan = ? LIMIT 1");
            $stmt->execute([$order_param]);
        } else {
            $stmt = $pdo->prepare("SELECT p.*, d.nama_desain, b.no_invoice, b.referensi_pembayaran, b.bukti_pembayaran, b.catatan_pembayaran, b.bukti_diunggah_at, b.catatan_verifikasi, b.metode AS pay_metode
                                   FROM pesanan p 
                                   LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain 
                                   LEFT JOIN pembayaran b ON p.id_pesanan = b.id_pesanan 
                                   WHERE p.id_pesanan = ? LIMIT 1");
            $stmt->execute([$order_id]);
        }
        $row = $stmt->fetch();
        if ($row) {
            $order_id = (int)$row['id_pesanan'];
            $no_pesanan = $row['no_pesanan'];
            $total_bayar = (float)$row['total_harga'];
            $biaya_layanan = (float)($row['biaya_layanan'] ?? 2500);
            $subtotal = $total_bayar > $biaya_layanan ? ($total_bayar - $biaya_layanan) : $total_bayar;
            $paket_label = $row['nama_desain'] ?? ($row['jenis_produk'] ?? 'Sage Reverie');
            $paket_sub = ($row['paket_nama'] ?? 'Website Signature') . ' · ' . ($row['jumlah'] ?? 1) . ' undangan';
            $status_bayar = $row['status_pembayaran'] ?: 'Belum dibayar';
            $tgl_pesan = date('d F Y', strtotime($row['tgl_pesanan'] ?? '2026-10-18'));
            $metode_aktif = $row['pay_metode'] ?: ($row['metode_pembayaran'] ?: 'QRIS');
            $bukti_pembayaran = $row['bukti_pembayaran'] ?? '';
            $catatan_pembayaran = $row['catatan_pembayaran'] ?? '';
            $catatan_verifikasi = $row['catatan_verifikasi'] ?? '';
            $bukti_diunggah_at = $row['bukti_diunggah_at'] ?? '';
            if (!empty($row['no_invoice'])) $no_invoice = $row['no_invoice'];
            if (!empty($row['referensi_pembayaran'])) $ref_bayar = $row['referensi_pembayaran'];
        }
    } catch (Exception $e) {}
}

$is_lunas = ($status_bayar === 'Lunas');
$is_verif = ($status_bayar === 'Perlu verifikasi');
$bukti_url = '';
$bukti_is_pdf = false;
if (!empty($bukti_pembayaran)) {
    $p1 = __DIR__ . '/../assets/uploads/bukti_pembayaran/' . basename($bukti_pembayaran);
    $p2 = __DIR__ . '/../assets/img/' . basename($bukti_pembayaran);
    if (is_file($p1)) {
        $bukti_url = '../assets/uploads/bukti_pembayaran/' . rawurlencode(basename($bukti_pembayaran));
    } elseif (is_file($p2)) {
        $bukti_url = '../assets/img/' . rawurlencode(basename($bukti_pembayaran));
    }
    $bukti_is_pdf = (strtolower(pathinfo($bukti_pembayaran, PATHINFO_EXTENSION)) === 'pdf');
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="user-main">
  <!-- Top Meta Breadcrumb -->
  <div class="page-top-meta">12 / PENGGUNA · Pesanan saya</div>

  <?php if ($flash): ?>
    <div class="flash-alert flash-alert-<?= htmlspecialchars($flash['type']) ?>" style="margin-bottom: 20px;">
      <span><?= htmlspecialchars($flash['text']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer;">✕</button>
    </div>
  <?php endif; ?>

  <!-- Header Row -->
  <div class="page-header-row" style="margin-bottom: 20px;">
    <div>
      <h1 class="page-title">Pembayaran &amp; kirim bukti bayar</h1>
      <p class="page-subtitle"><?= htmlspecialchars($no_pesanan) ?> / <?= htmlspecialchars($no_invoice) ?> · Metode <?= htmlspecialchars($metode_aktif) ?></p>
    </div>
    <div>
      <a href="pesanan.php" class="btn-outline btn-sm" style="padding: 8px 14px; text-decoration: none;">← Kembali ke pesanan</a>
    </div>
  </div>

  <div class="usr-split-payment">
    <!-- Left Column: Payment Instructions & Upload Proof -->
    <div class="usr-stack-col">
      <div class="profile-card usr-card-padded">
        <div class="usr-meta-row" style="margin-bottom: 14px; font-size: 0.8rem;">
          <?php if ($is_lunas): ?>
            <span style="color: #2E5B35; font-weight: 600;">● Lunas · Terverifikasi Admin</span>
          <?php elseif ($is_verif): ?>
            <span style="color: #94621A; font-weight: 600;">● Perlu verifikasi · Menunggu pengecekan Admin</span>
          <?php else: ?>
            <span style="color: var(--usr-accent-terracotta); font-weight: 600;">● Belum dibayar</span>
          <?php endif; ?>
          <span style="color: var(--usr-text-muted);">Berlaku hingga <?= date('d M Y, H.i', strtotime('+1 hour')) ?> WIB</span>
        </div>

        <h2 style="font-family: var(--usr-font-serif); font-size: 1.85rem; font-weight: 500; color: var(--usr-text-main); margin-bottom: 4px;">
          Scan atau transfer. Unggah bukti.
        </h2>
        <p style="font-size: 0.82rem; color: var(--usr-text-muted); margin-bottom: 20px;">
          Lakukan pembayaran sesuai nominal tagihan, lalu kirim bukti transfer agar Admin dapat memverifikasi pesanan Anda.
        </p>

        <?php if ($is_lunas): ?>
          <div style="background: #EBF1EA; border: 1px solid #C8DEC5; border-radius: 8px; padding: 16px 18px; margin-bottom: 20px; font-size: 0.86rem; color: #264A2B;">
            <strong>✓ Pembayaran Anda telah diverifikasi Lunas oleh Admin.</strong><br>
            Pesanan Anda kini sudah masuk ke antrean pengerjaan studio.
            <div style="margin-top: 12px; display: flex; gap: 10px; flex-wrap: wrap;">
              <a href="pembayaran-sukses.php?id=<?= $order_id ?>" class="btn-primary" style="padding: 9px 18px; font-size: 0.82rem;">Lihat Struk Lunas →</a>
              <a href="pesanan.php" class="btn-outline" style="padding: 9px 18px; font-size: 0.82rem;">Kembali ke Pesanan</a>
            </div>
          </div>
        <?php else: ?>

          <?php if ($is_verif): ?>
            <div style="background: #FDF6E8; border: 1px solid #EAD0A8; border-radius: 8px; padding: 14px 16px; margin-bottom: 20px; font-size: 0.84rem; color: #6E4A16;">
              <strong>⏳ Bukti pembayaran telah dikirim &amp; sedang menunggu verifikasi Admin.</strong>
              <?php if (!empty($bukti_diunggah_at)): ?>
                <div style="font-size: 0.76rem; margin-top: 4px;">Diunggah pada: <?= htmlspecialchars(format_tanggal_indo($bukti_diunggah_at, true)) ?></div>
              <?php endif; ?>
              <?php if (!empty($bukti_url)): ?>
                <div style="margin-top: 10px;">
                  <?php if ($bukti_is_pdf): ?>
                    <a href="<?= htmlspecialchars($bukti_url) ?>" target="_blank" class="btn-outline btn-sm" style="background: #fff;">📄 Lihat File Bukti (PDF) ↗</a>
                  <?php else: ?>
                    <a href="<?= htmlspecialchars($bukti_url) ?>" target="_blank" title="Klik untuk perbesar">
                      <img src="<?= htmlspecialchars($bukti_url) ?>" alt="Bukti pembayaran terkirim" style="max-height: 150px; border-radius: 6px; border: 1px solid #DFC9A6; display: block;">
                    </a>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </div>
          <?php elseif (!empty($catatan_verifikasi)): ?>
            <div style="background: #FDECEA; border: 1px solid #E5A9A2; border-radius: 8px; padding: 14px 16px; margin-bottom: 20px; font-size: 0.84rem; color: #7F261E;">
              <strong>✕ Bukti pembayaran sebelumnya perlu diperbaiki:</strong><br>
              <?= htmlspecialchars($catatan_verifikasi) ?><br>
              <span style="font-size: 0.78rem;">Silakan unggah ulang bukti pembayaran yang jelas dan sesuai nominal.</span>
            </div>
          <?php endif; ?>

          <!-- Panel Instruksi Metode Pembayaran -->
          <div id="panelInstruksiQRIS" style="<?= in_array(strtoupper($metode_aktif), ['DANA', 'GOPAY'], true) ? 'display:none;' : '' ?>">
            <!-- QRIS Box Realistic Container with Official Red Corners -->
            <div class="qris-frame">
              <div class="qris-merchant-header">
                <div style="font-weight: 700; font-size: 1.1rem; color: #111; letter-spacing: 0.05em;">Jasa Edit</div>
                <div style="font-size: 0.72rem; color: #555; font-family: monospace;">NMID : ID1026486236601</div>
              </div>

              <!-- Stylized QR Code Graphic -->
              <div class="qris-code-box">
                <svg viewBox="0 0 120 120" class="qris-svg-graphic" xmlns="http://www.w3.org/2000/svg">
                  <rect x="10" y="10" width="30" height="30" fill="none" stroke="#000" stroke-width="4"/>
                  <rect x="18" y="18" width="14" height="14" fill="#000"/>
                  <rect x="80" y="10" width="30" height="30" fill="none" stroke="#000" stroke-width="4"/>
                  <rect x="88" y="18" width="14" height="14" fill="#000"/>
                  <rect x="10" y="80" width="30" height="30" fill="none" stroke="#000" stroke-width="4"/>
                  <rect x="18" y="88" width="14" height="14" fill="#000"/>
                  <rect x="46" y="12" width="6" height="8"/>
                  <rect x="56" y="18" width="8" height="6"/>
                  <rect x="68" y="12" width="6" height="10"/>
                  <rect x="48" y="28" width="8" height="8"/>
                  <rect x="60" y="32" width="6" height="6"/>
                  <rect x="14" y="48" width="8" height="6"/>
                  <rect x="26" y="52" width="6" height="10"/>
                  <rect x="18" y="66" width="10" height="6"/>
                  <rect x="44" y="44" width="8" height="8"/>
                  <rect x="56" y="44" width="8" height="8"/>
                  <rect x="68" y="44" width="8" height="8"/>
                  <rect x="50" y="56" width="6" height="12"/>
                  <rect x="62" y="58" width="8" height="8"/>
                  <rect x="84" y="48" width="8" height="6"/>
                  <rect x="96" y="52" width="6" height="10"/>
                  <rect x="90" y="66" width="10" height="6"/>
                  <rect x="44" y="76" width="8" height="8"/>
                  <rect x="58" y="74" width="6" height="10"/>
                  <rect x="68" y="78" width="8" height="6"/>
                  <rect x="48" y="90" width="6" height="10"/>
                  <rect x="60" y="94" width="10" height="6"/>
                  <rect x="74" y="88" width="6" height="12"/>
                  <rect x="86" y="92" width="8" height="8"/>
                </svg>
              </div>

              <div style="font-size: 0.68rem; color: #888;">
                Dicetak oleh: 93600915
              </div>
            </div>
            <div style="font-size: 0.76rem; color: var(--usr-text-muted); text-align: center; margin-bottom: 14px;">
              Merchant QRIS: <strong>Jasa Edit</strong> · NMID <span style="font-family: monospace;">ID1026486236601</span>
            </div>
          </div>

          <div id="panelInstruksiEwallet" style="<?= in_array(strtoupper($metode_aktif), ['DANA', 'GOPAY'], true) ? '' : 'display:none;' ?> background: #F5F1E9; border: 1px solid var(--usr-border-card); border-radius: 8px; padding: 18px; margin-bottom: 18px; text-align: center;">
            <div style="font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--usr-text-muted); margin-bottom: 6px;">
              Transfer Dompet Digital (<span id="ewalletNameLabel"><?= htmlspecialchars($metode_aktif) ?></span>)
            </div>
            <div style="font-family: monospace; font-size: 1.35rem; font-weight: 700; color: var(--usr-primary-dark); margin-bottom: 4px;">
              0856-9691-9417
            </div>
            <div style="font-size: 0.82rem; color: var(--usr-text-main);">
              a.n. <strong>Nimantra Studio (Alya Salsabila)</strong>
            </div>
          </div>

          <div style="text-align: center; margin-bottom: 20px;">
            <div style="font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 4px;">Total yang harus dibayar</div>
            <div style="font-family: var(--usr-font-serif); font-size: 2.35rem; font-weight: 600; color: var(--usr-primary-dark); line-height: 1;">
              <?= format_rupiah($total_bayar) ?>
            </div>
          </div>

          <!-- Form Kirim Bukti Pembayaran -->
          <div style="border-top: 1px solid var(--usr-border-subtle); padding-top: 20px; margin-top: 10px;">
            <h3 style="font-family: var(--usr-font-serif); font-size: 1.3rem; font-weight: 500; color: var(--usr-text-main); margin-bottom: 6px;">
              <?= $is_verif ? 'Perbarui bukti pembayaran' : 'Kirim bukti pembayaran' ?>
            </h3>
            <p style="font-size: 0.8rem; color: var(--usr-text-muted); margin-bottom: 16px;">
              Unggah tangkapan layar (screenshot) atau struk transfer berformat JPG, PNG, WEBP, atau PDF (maks. 5 MB).
            </p>

            <form action="actions.php" method="POST" enctype="multipart/form-data">
              <input type="hidden" name="action" value="upload_payment_proof">
              <input type="hidden" name="id_pesanan" value="<?= $order_id ?>">
              <input type="hidden" name="redirect" value="bayar-qris.php?id=<?= $order_id ?>">

              <div class="usr-grid-2" style="margin-bottom: 12px;">
                <div>
                  <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Metode yang digunakan *</label>
                  <select name="metode_pembayaran" id="selectMetodeUpload" class="form-control-custom" onchange="syncMetodePanel(this.value)" required>
                    <option value="QRIS" <?= (strtoupper($metode_aktif) === 'QRIS') ? 'selected' : '' ?>>QRIS</option>
                    <option value="DANA" <?= (strtoupper($metode_aktif) === 'DANA') ? 'selected' : '' ?>>DANA</option>
                    <option value="GoPay" <?= (strtoupper($metode_aktif) === 'GOPAY') ? 'selected' : '' ?>>GoPay</option>
                    <option value="Transfer Bank" <?= (stripos($metode_aktif, 'Transfer') !== false) ? 'selected' : '' ?>>Transfer Bank</option>
                  </select>
                </div>
                <div>
                  <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Nama Pengirim / No. Referensi</label>
                  <input type="text" name="referensi_pembayaran" class="form-control-custom" placeholder="Misal: Nadia / REF-12345" value="<?= htmlspecialchars($ref_bayar) ?>">
                </div>
              </div>

              <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">File Bukti Pembayaran (Foto / PDF) *</label>
                <input type="file" name="bukti_pembayaran" id="inputBuktiBayarPage" accept=".jpg,.jpeg,.png,.webp,.gif,.pdf" class="form-control-custom" onchange="previewBuktiBayar(this, 'previewBoxPage')" required style="padding: 8px 10px;">
                <div id="previewBoxPage" style="display: none; margin-top: 10px; padding: 10px; background: #F7F3EB; border-radius: 6px; border: 1px dashed var(--usr-border-card);"></div>
              </div>

              <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Catatan untuk Admin (opsional)</label>
                <textarea name="catatan_pembayaran" rows="2" class="form-control-custom" placeholder="Contoh: Transfer dari BCA a.n. Nadia Amalia pukul 10.30 WIB"><?= htmlspecialchars($catatan_pembayaran) ?></textarea>
              </div>

              <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                <button type="submit" class="btn-primary" style="padding: 12px 24px; font-weight: 600; cursor: pointer;">
                  <?= $is_verif ? 'Kirim Ulang Bukti Pembayaran →' : 'Kirim Bukti Pembayaran →' ?>
                </button>
                <button type="button" class="btn-outline" onclick="alert('Kode QRIS pembayaran berhasil diunduh ke galeri perangkat Anda.');" style="padding: 12px 20px;">
                  Unduh QRIS
                </button>
              </div>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Right Column: Details, Alternatif, Bukti -->
    <div>
      <!-- Card 1: Detail Tagihan -->
      <div class="form-group-box">
        <h2 class="form-group-title">Detail tagihan</h2>

        <div style="display: flex; flex-direction: column; gap: 10px; font-size: 0.84rem; margin-bottom: 16px;">
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--usr-text-muted);">Nama pemesan</span>
            <span style="font-weight: 500;"><?= htmlspecialchars($pelanggan['nama']) ?></span>
          </div>

          <div style="border-top: 1px solid var(--usr-border-subtle); padding-top: 10px;">
            <div style="font-weight: 600; color: var(--usr-text-main); margin-bottom: 2px;">
              <?= htmlspecialchars($paket_label) ?>
            </div>
            <div style="font-size: 0.78rem; color: var(--usr-text-muted);">
              <?= htmlspecialchars($paket_sub) ?>
            </div>
          </div>

          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--usr-text-muted);">Subtotal</span>
            <span><?= format_rupiah($subtotal) ?></span>
          </div>

          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--usr-text-muted);">Biaya layanan</span>
            <span><?= format_rupiah($biaya_layanan) ?></span>
          </div>

          <div style="border-top: 1px solid var(--usr-border-subtle); padding-top: 10px; display: flex; justify-content: space-between; align-items: baseline;">
            <span style="font-weight: 600; color: var(--usr-text-main);">Total</span>
            <span style="font-family: var(--usr-font-serif); font-size: 1.45rem; font-weight: 600; color: var(--usr-primary-dark);">
              <?= format_rupiah($total_bayar) ?>
            </span>
          </div>
        </div>

        <div style="border-top: 1px solid var(--usr-border-subtle); padding-top: 12px; font-size: 0.76rem; color: var(--usr-text-muted); display: flex; flex-direction: column; gap: 3px;">
          <div>Referensi: <?= htmlspecialchars($ref_bayar) ?></div>
          <div>Tanggal pesanan: <?= htmlspecialchars($tgl_pesan) ?></div>
        </div>
      </div>

      <!-- Card 2: Metode Alternatif -->
      <div class="form-group-box">
        <h2 class="form-group-title">Metode alternatif</h2>

        <div class="usr-action-row" style="margin-bottom: 12px;">
          <button type="button" onclick="syncMetodePanel('QRIS')" class="payment-method-btn" style="text-align: center; cursor: pointer;">QRIS</button>
          <button type="button" onclick="syncMetodePanel('DANA')" class="payment-method-btn" style="text-align: center; cursor: pointer;">DANA</button>
          <button type="button" onclick="syncMetodePanel('GoPay')" class="payment-method-btn" style="text-align: center; cursor: pointer;">GoPay</button>
        </div>

        <div style="font-size: 0.76rem; color: var(--usr-text-muted);">
          Klik salah satu metode di atas untuk melihat instruksi pembayaran dan otomatis memilihnya pada formulir bukti bayar.
        </div>
      </div>

      <!-- Card 3: Belum Terverifikasi? -->
      <div style="background-color: var(--usr-bg-sage-light); border: 1px solid #D8E3D6; border-radius: var(--usr-radius-sm); padding: 18px;">
        <div style="font-weight: 600; font-size: 0.84rem; color: var(--usr-primary-dark); margin-bottom: 4px;">Belum terverifikasi?</div>
        <div style="font-size: 0.78rem; color: var(--usr-text-body); line-height: 1.45; margin-bottom: 14px;">
          Simpan bukti pembayaran. Jika status belum berubah, kirim bukti transfer untuk diperiksa tim studio via WhatsApp.
        </div>
        <a href="https://wa.me/6281928719607?text=Halo%20Nimantra%20Studio,%20saya%20sudah%20membayar%20pesanan%20<?= urlencode($no_pesanan) ?>" target="_blank" class="btn-outline btn-sm" style="width: 100%; justify-content: center; background: #fff; text-decoration: none;">
          ↑ Kirim bukti pembayaran WhatsApp
        </a>
        <div style="font-size: 0.72rem; color: var(--usr-text-muted); margin-top: 10px;">
          Jangan membagikan PIN atau kode OTP. Bantuan: 081928719607
        </div>
      </div>
    </div>
  </div>

  <div style="font-size: 0.75rem; color: var(--usr-text-muted); text-align: center; margin-top: 40px; padding-top: 18px; border-top: 1px solid var(--usr-border-subtle);">
    nimantra studio · Data contoh · nimantrastudio12@gmail.com
  </div>
</main>

<script>
function syncMetodePanel(val) {
  const sel = document.getElementById('selectMetodeUpload');
  if (sel) sel.value = val;
  const qrisPanel = document.getElementById('panelInstruksiQRIS');
  const ewalletPanel = document.getElementById('panelInstruksiEwallet');
  const ewalletLabel = document.getElementById('ewalletNameLabel');
  const isEwallet = (val === 'DANA' || val === 'GoPay' || val === 'Transfer Bank');
  if (qrisPanel) qrisPanel.style.display = isEwallet ? 'none' : '';
  if (ewalletPanel) ewalletPanel.style.display = isEwallet ? '' : 'none';
  if (ewalletLabel) ewalletLabel.textContent = val;
}

function previewBuktiBayar(input, containerId) {
  const box = document.getElementById(containerId);
  if (!box) return;
  box.innerHTML = '';
  if (!input.files || !input.files[0]) {
    box.style.display = 'none';
    return;
  }
  const file = input.files[0];
  box.style.display = 'block';
  if (file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf')) {
    box.innerHTML = '<div style="font-size:0.8rem; color:var(--usr-primary-dark); font-weight:500;">📄 File PDF dipilih: ' + file.name + '</div>';
  } else {
    const reader = new FileReader();
    reader.onload = function(e) {
      box.innerHTML = '<div style="font-size:0.75rem; color:var(--usr-text-muted); margin-bottom:6px;">Pratinjau bukti pembayaran:</div><img src="' + e.target.result + '" alt="Preview" style="max-height:170px; border-radius:6px; border:1px solid #DDD; display:block;">';
    };
    reader.readAsDataURL(file);
  }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
