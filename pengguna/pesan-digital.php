<?php
/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan Pemesanan Undangan Digital
 * Mockup 07: 07 / PENGGUNA - Katalog undangan (Sage Reverie / Website undangan / Detail & pemesanan)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'katalog';
$page_title = 'Sage Reverie — Detail & Pemesanan — Nimantra Studio';

$pelanggan = $_SESSION['pelanggan_user'];
$flash = get_flash_message();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="user-main">
  <!-- Top Meta Breadcrumb -->
  <div class="page-top-meta">07 / PENGGUNA · Katalog undangan</div>

  <?php if ($flash): ?>
    <div class="flash-alert flash-alert-<?= htmlspecialchars($flash['type']) ?>">
      <span><?= htmlspecialchars($flash['text']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer;">✕</button>
    </div>
  <?php endif; ?>

  <!-- Header Row -->
  <div class="page-header-row" style="margin-bottom: 20px;">
    <div>
      <h1 class="page-title">Sage Reverie</h1>
      <p class="page-subtitle">Katalog / Website undangan / Detail &amp; pemesanan</p>
    </div>
  </div>

  <form action="checkout.php" method="GET">
    <input type="hidden" name="design" value="Sage Reverie">
    <input type="hidden" name="paket" id="selectedPaketNama" value="Website Signature">
    <input type="hidden" name="total" id="inputTotalHarga" value="251500">

    <div class="usr-split-order">
      <!-- Left Column: Visual & Features -->
      <div class="usr-stack-col">
        <!-- Framed Preview Card -->
        <div style="background-color: #EAE6DD; border-radius: var(--usr-radius-md); padding: 18px; text-align: center; margin-bottom: 14px; border: 1px solid var(--usr-border-card);">
          <img src="../assets/img/cat_sage_reverie.jpg" alt="Sage Reverie" style="width: 100%; max-height: 400px; object-fit: cover; border-radius: 6px; box-shadow: var(--usr-shadow-sm);">
        </div>

        <!-- Color Palette Selection Pills -->
        <div style="display: flex; gap: 8px; margin-bottom: 18px;">
          <button type="button" class="payment-method-btn selected" style="padding: 6px 14px; font-size: 0.8rem;">Sage ✓</button>
          <button type="button" class="payment-method-btn" style="padding: 6px 14px; font-size: 0.8rem;">Ivory</button>
          <button type="button" class="payment-method-btn" style="padding: 6px 14px; font-size: 0.8rem;">Olive</button>
        </div>

        <!-- Card: Dirancang untuk Bercerita -->
        <div class="profile-card">
          <h2 style="font-family: var(--usr-font-serif); font-size: 1.45rem; font-weight: 500; margin-bottom: 8px;">
            Dirancang untuk bercerita
          </h2>
          <p style="font-size: 0.82rem; color: var(--usr-text-body); line-height: 1.5; margin-bottom: 16px;">
            Botani lembut, serif romantis, dan ruang yang lega. Sebuah desain klasik yang tetap terasa personal di setiap layar.
          </p>

          <div style="display: flex; flex-direction: column; gap: 10px; font-size: 0.82rem; margin-bottom: 18px;">
            <label style="display: flex; align-items: center; gap: 8px;">
              <input type="checkbox" checked style="accent-color: var(--usr-primary);">
              <span>Responsif untuk desktop &amp; ponsel</span>
            </label>
            <label style="display: flex; align-items: center; gap: 8px;">
              <input type="checkbox" checked style="accent-color: var(--usr-primary);">
              <span>Musik, galeri, RSVP, dan peta lokasi</span>
            </label>
            <label style="display: flex; align-items: center; gap: 8px; color: var(--usr-text-muted);">
              <input type="checkbox" style="accent-color: var(--usr-primary);">
              <span>Aktif 1 tahun setelah terbit</span>
            </label>
            <label style="display: flex; align-items: center; gap: 8px; color: var(--usr-text-muted);">
              <input type="checkbox" style="accent-color: var(--usr-primary);">
              <span>2 kali revisi desain sesuai paket</span>
            </label>
          </div>

          <div>
            <a href="kustomisasi.php" class="btn-outline" style="width: 100%; justify-content: center; font-size: 0.82rem;">
              Buka contoh undangan ↗
            </a>
          </div>
        </div>
      </div>

      <!-- Right Column: Format, Detail Awal, Ringkasan -->
      <div>
        <!-- Card 1: Pilih Format Undangan -->
        <div class="form-group-box">
          <h2 class="form-group-title">Pilih format undangan</h2>

          <div class="usr-action-row" style="margin-bottom: 12px;">
            <button type="button" class="payment-method-btn selected" id="btnFmtWeb" onclick="setFormat('Website', 249000)">Website</button>
            <button type="button" class="payment-method-btn" id="btnFmtGrafis" onclick="setFormat('Grafis', 129000)">Grafis</button>
            <button type="button" class="payment-method-btn" id="btnFmtVideo" onclick="setFormat('Video simple', 99000)">Video simple</button>
          </div>

          <div style="font-size: 0.78rem; color: var(--usr-primary); font-weight: 500; margin-bottom: 6px;">
            ● Website Signature · Direkomendasikan
          </div>

          <div id="formatPriceHeading" style="font-family: var(--usr-font-serif); font-size: 2.2rem; font-weight: 500; color: var(--usr-text-main); margin-bottom: 4px;">
            Rp249.000
          </div>

          <div style="font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 16px;">
            Grafis Rp129.000 · Video simple Rp99.000. Pilihan Anda saat ini: <strong id="currentFormatLabel">Website Signature</strong>.
          </div>

          <div style="display: flex; flex-direction: column; gap: 8px; font-size: 0.82rem; border-top: 1px solid var(--usr-border-subtle); padding-top: 14px;">
            <label style="display: flex; align-items: center; gap: 8px;">
              <input type="checkbox" checked style="accent-color: var(--usr-primary);">
              <span>Personalisasi nama, acara, dan warna</span>
            </label>
            <label style="display: flex; align-items: center; gap: 8px;">
              <input type="checkbox" checked style="accent-color: var(--usr-primary);">
              <span>Galeri hingga 15 foto &amp; 1 musik</span>
            </label>
            <label style="display: flex; align-items: center; gap: 8px; color: var(--usr-text-muted);">
              <input type="checkbox" style="accent-color: var(--usr-primary);">
              <span>RSVP tamu, peta lokasi, dan hitung mundur</span>
            </label>
            <label style="display: flex; align-items: center; gap: 8px; color: var(--usr-text-muted);">
              <input type="checkbox" style="accent-color: var(--usr-primary);">
              <span>Tautan undangan personal siap dibagikan</span>
            </label>
          </div>
        </div>

        <!-- Card 2: Detail Awal Pesanan -->
        <div class="form-group-box">
          <h2 class="form-group-title">Detail awal pesanan</h2>

          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Nama pemesan *</label>
            <input type="text" name="nama_pemesan" class="form-control-custom" value="<?= htmlspecialchars($pelanggan['nama']) ?>" required>
          </div>

          <div class="usr-grid-2" style="margin-bottom: 14px;">
            <div>
              <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Nama mempelai wanita</label>
              <input type="text" id="inputDigitalWanita" name="mempelai_wanita" class="form-control-custom" value="Nadia Amalia" oninput="syncDigitalSummary()">
            </div>
            <div>
              <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Nama mempelai pria</label>
              <input type="text" id="inputDigitalPria" name="mempelai_pria" class="form-control-custom" value="Farhan Hakim" oninput="syncDigitalSummary()">
            </div>
          </div>

          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Tanggal acara</label>
            <input type="text" name="tanggal_acara" class="form-control-custom" value="20 Desember 2026">
          </div>

          <div style="margin-bottom: 12px;">
            <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Catatan untuk studio</label>
            <textarea name="catatan_pesanan" rows="2" class="form-control-custom">Nuansa sage lembut, dengan foto prewedding dan musik instrumental.</textarea>
          </div>

          <div style="font-size: 0.75rem; color: var(--usr-text-muted);">
            Detail lengkap dapat dilengkapi pada halaman kustomisasi setelah pemesanan.
          </div>
        </div>

        <!-- Card 3: Ringkasan Pesanan -->
        <div class="form-group-box">
          <h2 class="form-group-title">Ringkasan pesanan</h2>

          <div style="display: flex; gap: 14px; align-items: center; margin-bottom: 18px;">
            <div style="width: 58px; height: 76px; border-radius: 4px; overflow: hidden; border: 1px solid var(--usr-border-card); flex-shrink: 0;">
              <img src="../assets/img/cat_sage_reverie.jpg" alt="Sage Reverie" style="width: 100%; height: 100%; object-fit: cover;">
            </div>
            <div>
              <div style="font-family: var(--usr-font-serif); font-size: 1.15rem; font-weight: 500; color: var(--usr-text-main);">
                Sage Reverie
              </div>
              <div id="summaryPaketText" style="font-size: 0.78rem; color: var(--usr-text-muted);">
                Website Signature · 1 undangan
              </div>
              <div id="summaryDigitalMempelai" style="font-size: 0.76rem; color: var(--usr-primary); font-weight: 500;">
                ● Nadia &amp; Farhan
              </div>
            </div>
          </div>

          <div style="border-top: 1px solid var(--usr-border-subtle); padding-top: 14px; margin-bottom: 14px; display: flex; flex-direction: column; gap: 8px; font-size: 0.84rem;">
            <div style="display: flex; justify-content: space-between;">
              <span id="labelPaketSubtotal" style="color: var(--usr-text-body);">Website Signature</span>
              <span id="subtotalVal" style="font-weight: 500; color: var(--usr-text-main);">Rp249.000</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--usr-text-muted);">Biaya layanan</span>
              <span style="color: var(--usr-text-body);">Rp2.500</span>
            </div>
          </div>

          <div style="border-top: 1px solid var(--usr-border-subtle); padding-top: 14px; margin-bottom: 14px;">
            <div style="display: flex; justify-content: space-between; align-items: baseline;">
              <span style="font-size: 0.95rem; font-weight: 600; color: var(--usr-text-main);">Total</span>
              <span id="grandTotalVal" style="font-family: var(--usr-font-serif); font-size: 1.85rem; font-weight: 600; color: var(--usr-primary-dark);">
                Rp251.500
              </span>
            </div>
          </div>

          <div style="font-size: 0.75rem; color: var(--usr-text-muted); line-height: 1.4; margin-bottom: 20px;">
            Harga sudah termasuk personalisasi nama, tanggal, dan detail acara.
          </div>

          <div>
            <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; padding: 12px;">
              Lanjutkan ke checkout →
            </button>
          </div>
        </div>
      </div>
    </div>
  </form>

  <script>
  function setFormat(name, price) {
    document.querySelectorAll('#btnFmtWeb, #btnFmtGrafis, #btnFmtVideo').forEach(b => b.classList.remove('selected'));
    if (name === 'Website') {
      document.getElementById('btnFmtWeb').classList.add('selected');
      document.getElementById('selectedPaketNama').value = 'Website Signature';
      document.getElementById('currentFormatLabel').textContent = 'Website Signature';
      document.getElementById('summaryPaketText').textContent = 'Website Signature · 1 undangan';
      document.getElementById('labelPaketSubtotal').textContent = 'Website Signature';
    } else if (name === 'Grafis') {
      document.getElementById('btnFmtGrafis').classList.add('selected');
      document.getElementById('selectedPaketNama').value = 'Grafis Eksklusif';
      document.getElementById('currentFormatLabel').textContent = 'Grafis Eksklusif';
      document.getElementById('summaryPaketText').textContent = 'Grafis Eksklusif · 1 desain';
      document.getElementById('labelPaketSubtotal').textContent = 'Grafis Eksklusif';
    } else {
      document.getElementById('btnFmtVideo').classList.add('selected');
      document.getElementById('selectedPaketNama').value = 'Video Sinematik Simple';
      document.getElementById('currentFormatLabel').textContent = 'Video Sinematik Simple';
      document.getElementById('summaryPaketText').textContent = 'Video Sinematik Simple · 1 video';
      document.getElementById('labelPaketSubtotal').textContent = 'Video Sinematik Simple';
    }

    const total = price + 2500;
    document.getElementById('formatPriceHeading').textContent = 'Rp' + price.toLocaleString('id-ID');
    document.getElementById('subtotalVal').textContent = 'Rp' + price.toLocaleString('id-ID');
    document.getElementById('grandTotalVal').textContent = 'Rp' + total.toLocaleString('id-ID');
    document.getElementById('inputTotalHarga').value = total;
  }

  function syncDigitalSummary() {
    const w = (document.getElementById('inputDigitalWanita')?.value || '').trim().split(/\s+/)[0] || 'Nadia';
    const p = (document.getElementById('inputDigitalPria')?.value || '').trim().split(/\s+/)[0] || 'Farhan';
    const el = document.getElementById('summaryDigitalMempelai');
    if (el) el.textContent = '● ' + w + ' & ' + p;
  }
  </script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
