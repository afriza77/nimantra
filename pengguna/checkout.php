<?php
/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan Konfirmasi Pesanan & Checkout
 * Mockup 11: 11 / PENGGUNA - Pesanan saya (Checkout)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'pesanan';
$page_title = 'Konfirmasi Pesanan — Nimantra Studio';

// Fetch current user & order
$pelanggan = $_SESSION['pelanggan_user'];
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 1;

// Default values matching Mockup 11 (Sage Reverie, Nadia & Farhan)
$design_name = $_GET['design'] ?? 'Sage Reverie';
$paket_nama = $_GET['paket'] ?? 'Website Signature';
$qty = isset($_GET['qty']) ? (int)$_GET['qty'] : 1;

// Baca nama mempelai dari parameter GET bila berasal dari halaman pesan-digital / pesan-cetak
$mempelai_w = trim($_GET['mempelai_wanita'] ?? '');
$mempelai_p = trim($_GET['mempelai_pria'] ?? '');
if (!empty($_GET['nama_mempelai'])) {
    $nama_mempelai = trim($_GET['nama_mempelai']);
} elseif ($mempelai_w !== '' || $mempelai_p !== '') {
    $wShort = explode(' ', $mempelai_w)[0] ?? '';
    $pShort = explode(' ', $mempelai_p)[0] ?? '';
    $nama_mempelai = trim($wShort . ($wShort && $pShort ? ' & ' : '') . $pShort);
} else {
    $nama_mempelai = 'Nadia & Farhan';
}
$waktu_acara = trim($_GET['waktu_acara'] ?? '08.00 WIB / 11.00 - 14.00 WIB');
$lokasi_acara = trim($_GET['lokasi_acara'] ?? '');

// Normalisasi tanggal acara ke format Y-m-d untuk input date
$raw_tgl = trim($_GET['tanggal_acara'] ?? '2026-12-20');
$bulan_map_id_en = [
    'januari' => 'January', 'februari' => 'February', 'maret' => 'March', 'april' => 'April',
    'mei' => 'May', 'juni' => 'June', 'juli' => 'July', 'agustus' => 'August',
    'september' => 'September', 'oktober' => 'October', 'november' => 'November', 'desember' => 'December'
];
$raw_tgl_en = str_ireplace(array_keys($bulan_map_id_en), array_values($bulan_map_id_en), $raw_tgl);
$parsed_ts = strtotime($raw_tgl_en);
$tanggal_acara_iso = $parsed_ts ? date('Y-m-d', $parsed_ts) : '2026-12-20';
$tanggal_acara = format_tanggal_indo($tanggal_acara_iso);

$catatan_pesanan = isset($_GET['catatan_pesanan']) && trim($_GET['catatan_pesanan']) !== ''
    ? trim($_GET['catatan_pesanan'])
    : 'Nuansa sage lembut, foto prewedding dan musik instrumental.';

$biaya_layanan = 2500;
$biaya_ongkir = 0;
$is_cetak = false;
$harga_satuan = 249000;
$harga_paket = 249000;
$total_harga = 251500;
$jumlah_undangan = '1 undangan website';
$invoice_no = 'INV/2026/' . date('md') . '/0248';
$tgl_dibuat = format_tanggal_indo(date('Y-m-d'));
$gambar_desain = '../assets/img/cat_sage_reverie.jpg';

// Adjust if user clicked another design from catalog or print flow
$dbDesign = null;
try {
    $pdoCheckout = getDB();
    if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
        $stD = $pdoCheckout->prepare("SELECT * FROM desain_undangan WHERE id_desain = ? LIMIT 1");
        $stD->execute([(int)$_GET['id']]);
        $dbDesign = $stD->fetch();
    }
    if (!$dbDesign && !empty($_GET['design'])) {
        $stD = $pdoCheckout->prepare("SELECT * FROM desain_undangan WHERE nama_desain = ? LIMIT 1");
        $stD->execute([trim($_GET['design'])]);
        $dbDesign = $stD->fetch();
    }
} catch (Throwable $e) {
    $dbDesign = null;
}

if ($dbDesign) {
    $design_name = $dbDesign['nama_desain'];
    $paket_nama = !empty($_GET['paket']) ? $_GET['paket'] : ($dbDesign['nama_paket'] ?: 'Website Signature');
    $gambar_desain = '../assets/img/' . (!empty($dbDesign['gambar_desain']) ? $dbDesign['gambar_desain'] : 'cat_sage_reverie.jpg');
    $hargaDb = (float)($dbDesign['harga'] ?? 249000);
    if (($dbDesign['harga_unit'] ?? '') === '/ pcs') {
        $is_cetak = true;
        $minOrder = max(50, (int)($dbDesign['min_order'] ?? 100));
        if ($qty < $minOrder) $qty = $minOrder;
        $harga_satuan = $hargaDb;
        $harga_paket = $qty * $harga_satuan;
        $biaya_ongkir = 35000;
        $total_harga = $harga_paket + $biaya_ongkir + $biaya_layanan;
        $jumlah_undangan = $qty . ' pcs undangan fisik';
    } else {
        $is_cetak = false;
        $harga_satuan = $hargaDb;
        $harga_paket = $hargaDb;
        $biaya_ongkir = 0;
        $total_harga = $harga_paket + $biaya_layanan;
        $jumlah_undangan = '1 ' . strtolower($dbDesign['jenis_label'] ?? 'undangan digital');
    }
} elseif ($design_name === 'Olive Vow' || $order_id === 4) {
    $design_name = 'Olive Vow';
    $is_cetak = true;
    $paket_nama = !empty($_GET['paket']) ? $_GET['paket'] : 'Cetak Premium Linen';
    if ($qty < 50) $qty = 200;
    $harga_satuan = (stripos($paket_nama, 'biasa') !== false) ? 3500 : 8500;
    $harga_paket = $qty * $harga_satuan;
    $biaya_ongkir = 35000;
    $total_harga = $harga_paket + $biaya_ongkir + $biaya_layanan;
    $jumlah_undangan = $qty . ' pcs undangan fisik';
    $gambar_desain = '../assets/img/cat_olive_vow.jpg';
} elseif ($design_name === 'Kirana Paper') {
    $design_name = 'Kirana Paper';
    $is_cetak = true;
    $paket_nama = 'Cetak Biasa Art Carton';
    if ($qty < 50) $qty = 100;
    $harga_satuan = 3500;
    $harga_paket = $qty * $harga_satuan;
    $biaya_ongkir = 35000;
    $total_harga = $harga_paket + $biaya_ongkir + $biaya_layanan;
    $jumlah_undangan = $qty . ' pcs undangan fisik';
    $gambar_desain = '../assets/img/cat_kirana_paper.jpg';
} elseif ($design_name === 'Ivory Letter' || $order_id === 2) {
    $design_name = 'Ivory Letter';
    $paket_nama = 'Grafis Eksklusif';
    $jumlah_undangan = '1 desain grafis (High-Res)';
    $harga_paket = 129000;
    $total_harga = $harga_paket + $biaya_layanan;
    $gambar_desain = '../assets/img/cat_ivory_letter.jpg';
} elseif ($design_name === 'Petal Motion' || $order_id === 3) {
    $design_name = 'Petal Motion';
    $paket_nama = 'Video Sinematik Simple';
    $jumlah_undangan = '1 video animasi sinematik';
    $harga_paket = 99000;
    $total_harga = $harga_paket + $biaya_layanan;
    $gambar_desain = '../assets/img/cat_petal_motion.jpg';
} elseif ($design_name === 'Garden Serenade' || $order_id === 6) {
    $design_name = 'Garden Serenade';
    $paket_nama = 'Website Exclusive Botanical';
    $jumlah_undangan = '1 undangan website eksklusif';
    $harga_paket = 299000;
    $total_harga = $harga_paket + $biaya_layanan;
    $gambar_desain = '../assets/img/cat_garden_serenade.jpg';
}

$flash = get_flash_message();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="user-main">
  <!-- Top Meta Breadcrumb -->
  <div class="page-top-meta">11 / PENGGUNA · Pesanan saya</div>

  <?php if ($flash): ?>
    <div class="flash-alert flash-alert-<?= htmlspecialchars($flash['type']) ?>" style="margin-bottom: 20px;">
      <span><?= htmlspecialchars($flash['text']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer;">✕</button>
    </div>
  <?php endif; ?>

  <!-- Header Row -->
  <div class="page-header-row" style="margin-bottom: 20px;">
    <div>
      <h1 class="page-title">Konfirmasi pesanan Anda</h1>
      <p class="page-subtitle">Checkout / NMT-2026-0248 · Satu langkah menuju cerita bahagia.</p>
    </div>
  </div>

  <!-- Stepper Bar matching Mockup 11 -->
  <div class="checkout-stepper-bar">
    <div class="checkout-step-item">
      <span>✓ Pilih desain</span>
    </div>
    <div class="checkout-step-item">
      <span>✓ Detail pesanan</span>
    </div>
    <div class="checkout-step-item active">
      <span>Checkout</span>
    </div>
    <div class="checkout-step-item">
      <span>Pembayaran</span>
    </div>
    <div class="checkout-step-item">
      <span>Selesai</span>
    </div>
  </div>

  <!-- Checkout Grid (Left Form vs Right Summary) -->
  <form id="checkoutForm" action="actions.php" method="POST">
    <input type="hidden" name="action" value="submit_checkout">
    <input type="hidden" name="design_name" value="<?= htmlspecialchars($design_name) ?>">
    <input type="hidden" name="paket_nama" value="<?= htmlspecialchars($paket_nama) ?>">
    <input type="hidden" name="nama_lengkap_wanita" value="<?= htmlspecialchars($mempelai_w) ?>">
    <input type="hidden" name="nama_lengkap_pria" value="<?= htmlspecialchars($mempelai_p) ?>">
    <input type="hidden" name="biaya_ongkir" value="<?= (int)$biaya_ongkir ?>">
    <input type="hidden" name="jumlah" id="inputJumlahCheckout" value="<?= (int)$qty ?>">
    <input type="hidden" name="total_amount" id="inputTotalAmount" value="<?= (int)$total_harga ?>">
    <input type="hidden" id="selectedPaymentMethod" name="metode_pembayaran" value="QRIS">

    <div class="checkout-grid">
      <!-- Left Column Form Boxes -->
      <div>
        <!-- Box 1: Data Pemesan -->
        <div class="form-group-box">
          <h2 class="form-group-title">Data pemesan</h2>

          <div style="margin-bottom: 16px;">
            <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Nama pemesan *</label>
            <input type="text" name="nama_pemesan" class="form-control-custom" value="<?= htmlspecialchars($pelanggan['nama']) ?>" required>
          </div>

          <div class="usr-grid-2" style="margin-bottom: 12px;">
            <div>
              <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Email *</label>
              <input type="email" name="email" class="form-control-custom" value="<?= htmlspecialchars($pelanggan['email']) ?>" required>
            </div>
            <div>
              <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Nomor WhatsApp *</label>
              <input type="text" name="no_whatsapp" class="form-control-custom" value="<?= htmlspecialchars($pelanggan['no_whatsapp']) ?>" required>
            </div>
          </div>

          <div style="font-size: 0.76rem; color: var(--usr-text-muted);">
            Konfirmasi pembayaran dan update pesanan dikirim ke kontak ini.
          </div>
        </div>

        <!-- Box 2: Pesanan Terpilih -->
        <div class="form-group-box">
          <h2 class="form-group-title">Pesanan terpilih</h2>

          <div style="display: flex; flex-direction: column; gap: 10px; font-size: 0.86rem; margin-bottom: 16px;">
            <div style="display: flex; gap: 8px;">
              <span style="color: var(--usr-text-muted); width: 110px;">Desain</span>
              <span style="font-weight: 500; color: var(--usr-text-main);"><?= htmlspecialchars($design_name) ?></span>
            </div>

            <div style="display: flex; gap: 8px;">
              <span style="color: var(--usr-text-muted); width: 110px;">Paket</span>
              <span style="font-weight: 500; color: var(--usr-text-main);"><?= htmlspecialchars($paket_nama) ?></span>
            </div>

            <!-- JIKA UNDANGAN CETAK: FITUR PILIH JUMLAH PESANAN (REQUIREMENT 5) -->
            <?php if ($is_cetak): ?>
              <div style="background: #FAF7F2; border: 1px solid #E0DDD5; border-radius: 8px; padding: 12px; margin: 4px 0;">
                <label style="display: block; font-size: 0.78rem; font-weight: 600; color: var(--usr-text-main); margin-bottom: 6px;">
                  Jumlah Pesanan Cetak (Pcs)
                </label>
                <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                  <div class="qty-selector" style="display: flex; align-items: center; border: 1px solid var(--usr-border-card); border-radius: 6px; background: #fff; min-width: 156px; overflow: hidden;">
                    <button type="button" class="qty-btn" onclick="changeQty(-25)" style="border: none; background: #FAF7F2; cursor: pointer; font-weight: bold;">-</button>
                    <input type="number" id="checkoutQtyField" class="qty-input" min="50" step="10" value="<?= $qty ?>" oninput="applyQtyChange(this.value)" style="flex: 1; min-width: 0; border: none; text-align: center; font-weight: 600;">
                    <button type="button" class="qty-btn" onclick="changeQty(25)" style="border: none; background: #FAF7F2; cursor: pointer; font-weight: bold;">+</button>
                  </div>
                  <span style="font-size: 0.78rem; color: var(--usr-text-muted);">@ Rp<?= number_format($harga_satuan, 0, ',', '.') ?> / pcs</span>
                </div>
              </div>
            <?php else: ?>
              <div style="display: flex; gap: 8px;">
                <span style="color: var(--usr-text-muted); width: 110px;">Jumlah</span>
                <span style="color: var(--usr-text-main);"><?= htmlspecialchars($jumlah_undangan) ?></span>
              </div>
            <?php endif; ?>

            <div style="margin-top: 4px;">
              <label for="checkoutMempelaiField" style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Mempelai *</label>
              <input type="text" id="checkoutMempelaiField" name="nama_mempelai" class="form-control-custom" value="<?= htmlspecialchars($nama_mempelai) ?>" placeholder="Contoh: Nadia &amp; Farhan" oninput="syncCheckoutMeta()" required>
            </div>

            <div>
              <label for="checkoutTanggalField" style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Tanggal acara *</label>
              <input type="date" id="checkoutTanggalField" name="tanggal_acara" class="form-control-custom" value="<?= htmlspecialchars($tanggal_acara_iso) ?>" onchange="syncCheckoutMeta()" required>
            </div>

            <div>
              <label for="checkoutWaktuField" style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Waktu acara (Akad / Resepsi)</label>
              <input type="text" id="checkoutWaktuField" name="waktu_acara" class="form-control-custom" value="<?= htmlspecialchars($waktu_acara) ?>" placeholder="Contoh: 08.00 WIB / 11.00 - 14.00 WIB">
            </div>

            <div>
              <label for="checkoutLokasiField" style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Tempat / lokasi acara</label>
              <input type="text" id="checkoutLokasiField" name="lokasi_acara" class="form-control-custom" value="<?= htmlspecialchars($lokasi_acara) ?>" placeholder="Contoh: Gedung Puri Begawan, Bogor">
            </div>
          </div>

          <div>
            <label for="checkoutCatatanField" style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 6px;">Catatan pesanan</label>
            <textarea id="checkoutCatatanField" name="catatan_pesanan" rows="3" class="form-control-custom" placeholder="Tuliskan catatan warna, tema, atau detail khusus pesanan Anda..."><?= htmlspecialchars($catatan_pesanan) ?></textarea>
          </div>
        </div>

        <!-- Box 3: Pilih Metode Pembayaran -->
        <div class="form-group-box">
          <h2 class="form-group-title">Pilih metode pembayaran</h2>

          <div class="payment-method-selector">
            <button type="button" class="payment-method-btn" data-method="DANA" onclick="selectPayMethod('DANA')">DANA</button>
            <button type="button" class="payment-method-btn" data-method="GoPay" onclick="selectPayMethod('GoPay')">GoPay</button>
            <button type="button" class="payment-method-btn selected" data-method="QRIS" onclick="selectPayMethod('QRIS')">QRIS ✓</button>
          </div>

          <div id="paymentMethodInfoBox" class="payment-method-box">
            <div class="payment-method-box-title" id="payMethodTitle">QRIS · Bayar dari aplikasi pilihan Anda</div>
            <div class="payment-method-box-desc" id="payMethodDesc">
              Scan QRIS dengan aplikasi bank atau dompet digital. Detail QR dan instruksi tersedia setelah pesanan dikonfirmasi.
            </div>
          </div>

          <div style="font-size: 0.76rem; color: var(--usr-text-muted);">
            DANA dan GoPay tersedia sebagai alternatif pembayaran. Tidak ada nomor tujuan dompet ditampilkan sebelum memilih metode.
          </div>
        </div>
      </div>

      <!-- Right Column Summary Boxes -->
      <div>
        <!-- Box: Ringkasan Pesanan -->
        <div class="form-group-box">
          <h2 class="form-group-title">Ringkasan pesanan</h2>

          <div style="display: flex; gap: 14px; align-items: center; margin-bottom: 18px;">
            <div style="width: 64px; height: 84px; border-radius: 4px; overflow: hidden; border: 1px solid var(--usr-border-card); flex-shrink: 0;">
              <img src="<?= htmlspecialchars($gambar_desain) ?>" alt="<?= htmlspecialchars($design_name) ?>" style="width: 100%; height: 100%; object-fit: cover;">
            </div>
            <div>
              <div style="font-family: var(--usr-font-serif); font-size: 1.15rem; font-weight: 500; color: var(--usr-text-main); margin-bottom: 2px;">
                <?= htmlspecialchars($design_name) ?>
              </div>
              <div style="font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 2px;">
                <?= htmlspecialchars($paket_nama) ?> · <span id="summaryQtyBadge"><?= $is_cetak ? ($qty . ' pcs') : '1 undangan' ?></span>
              </div>
              <div id="summaryMempelaiBadge" style="font-size: 0.76rem; color: var(--usr-primary); font-weight: 500;">
                ● <?= htmlspecialchars($nama_mempelai) ?>
              </div>
              <div id="summaryTanggalBadge" style="font-size: 0.72rem; color: var(--usr-text-muted); margin-top: 2px;">
                <?= htmlspecialchars($tanggal_acara) ?>
              </div>
            </div>
          </div>

          <div style="border-top: 1px solid var(--usr-border-subtle); padding-top: 14px; margin-bottom: 14px; display: flex; flex-direction: column; gap: 8px; font-size: 0.84rem;">
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--usr-text-body);"><?= htmlspecialchars($paket_nama) ?></span>
              <span style="font-weight: 500; color: var(--usr-text-main);" id="subtotalLabel"><?= format_rupiah($harga_paket) ?></span>
            </div>

            <?php if ($biaya_ongkir > 0): ?>
              <div style="display: flex; justify-content: space-between;">
                <span style="color: var(--usr-text-muted);">Ongkir reguler</span>
                <span style="color: var(--usr-text-body);"><?= format_rupiah($biaya_ongkir) ?></span>
              </div>
            <?php endif; ?>

            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--usr-text-muted);">Biaya layanan</span>
              <span style="color: var(--usr-text-body);"><?= format_rupiah($biaya_layanan) ?></span>
            </div>
          </div>

          <div style="border-top: 1px solid var(--usr-border-subtle); padding-top: 14px; margin-bottom: 14px;">
            <div style="display: flex; justify-content: space-between; align-items: baseline;">
              <span style="font-size: 0.95rem; font-weight: 600; color: var(--usr-text-main);">Total</span>
              <span id="grandTotalCheckout" style="font-family: var(--usr-font-serif); font-size: 1.85rem; font-weight: 600; color: var(--usr-primary-dark);">
                <?= format_rupiah($total_harga) ?>
              </span>
            </div>
          </div>

          <div style="font-size: 0.75rem; color: var(--usr-text-muted); line-height: 1.4;">
            Harga sudah termasuk personalisasi nama, tanggal, dan detail acara.
          </div>
        </div>

        <!-- Box: Sebelum Melanjutkan -->
        <div class="form-group-box">
          <h2 class="form-group-title">Sebelum melanjutkan</h2>

          <div style="margin-bottom: 18px;">
            <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer; font-size: 0.8rem; color: var(--usr-text-body); line-height: 1.45;">
              <input type="checkbox" required checked style="margin-top: 3px; accent-color: var(--usr-primary);">
              <span>Saya telah memeriksa nama, paket, dan jumlah pesanan serta menyetujui syarat layanan.</span>
            </label>
          </div>

          <div style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 18px;">
            <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; padding: 12px; font-weight: 600; cursor: pointer;">
              Buat pesanan &amp; bayar →
            </button>
            <a href="katalog.php" class="btn-outline" style="width: 100%; justify-content: center; padding: 10px; text-align: center;">
              Kembali ke detail
            </a>
          </div>

          <div style="border-top: 1px solid var(--usr-border-subtle); padding-top: 14px; font-size: 0.76rem; color: var(--usr-text-muted); display: flex; flex-direction: column; gap: 4px;">
            <div>Invoice: <?= htmlspecialchars($invoice_no) ?></div>
            <div>Dibuat: <?= htmlspecialchars($tgl_dibuat) ?></div>
            <div style="margin-top: 4px;">
              Transaksi aman · Bantuan WhatsApp <a href="https://wa.me/6281928719607" target="_blank" style="color: var(--usr-primary); font-weight: 500;">081928719607</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </form>

  <script>
  const isCetak = <?= $is_cetak ? 'true' : 'false' ?>;
  const unitPrice = <?= (int)$harga_satuan ?>;
  const ongkir = <?= (int)$biaya_ongkir ?>;
  const layanan = <?= (int)$biaya_layanan ?>;
  let currentQty = <?= (int)$qty ?>;

  function selectPayMethod(method) {
    document.querySelectorAll('.payment-method-btn').forEach(b => {
      b.classList.remove('selected');
      if (b.getAttribute('data-method') === method) {
        b.classList.add('selected');
      }
    });

    document.getElementById('selectedPaymentMethod').value = method;
    const title = document.getElementById('payMethodTitle');
    const desc = document.getElementById('payMethodDesc');

    if (method === 'QRIS') {
      title.textContent = 'QRIS · Bayar dari aplikasi pilihan Anda';
      desc.textContent = 'Scan QRIS dengan aplikasi bank atau dompet digital. Detail QR dan instruksi tersedia setelah pesanan dikonfirmasi.';
    } else if (method === 'DANA') {
      title.textContent = 'DANA · Saldo Dompet Digital';
      desc.textContent = 'Selesaikan pembayaran menggunakan aplikasi DANA ke akun resmi Nimantra Studio.';
    } else if (method === 'GoPay') {
      title.textContent = 'GoPay · Pembayaran Instan Gojek';
      desc.textContent = 'Buka aplikasi Gojek dan lakukan pembayaran ke nomor merchant Nimantra Studio.';
    }
  }

  function changeQty(delta) {
    currentQty = Math.max(50, currentQty + delta);
    document.getElementById('checkoutQtyField').value = currentQty;
    recalcCheckout();
  }

  function applyQtyChange(val) {
    let parsed = parseInt(val);
    if (!isNaN(parsed) && parsed >= 1) {
      currentQty = parsed;
      recalcCheckout();
    }
  }

  function recalcCheckout() {
    if (!isCetak) return;
    const subtotal = currentQty * unitPrice;
    const total = subtotal + ongkir + layanan;

    document.getElementById('inputJumlahCheckout').value = currentQty;
    document.getElementById('inputTotalAmount').value = total;
    document.getElementById('summaryQtyBadge').textContent = currentQty + ' pcs';
    document.getElementById('subtotalLabel').textContent = 'Rp' + subtotal.toLocaleString('id-ID');
    document.getElementById('grandTotalCheckout').textContent = 'Rp' + total.toLocaleString('id-ID');
  }

  function syncCheckoutMeta() {
    const mempelaiInput = document.getElementById('checkoutMempelaiField');
    const tanggalInput = document.getElementById('checkoutTanggalField');
    const mempelaiBadge = document.getElementById('summaryMempelaiBadge');
    const tanggalBadge = document.getElementById('summaryTanggalBadge');

    if (mempelaiInput && mempelaiBadge) {
      const val = mempelaiInput.value.trim() || 'Nama Mempelai';
      mempelaiBadge.textContent = '● ' + val;
    }
    if (tanggalInput && tanggalBadge && tanggalInput.value) {
      const d = new Date(tanggalInput.value + 'T00:00:00');
      if (!isNaN(d.getTime())) {
        tanggalBadge.textContent = d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
      }
    }
  }
  </script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
