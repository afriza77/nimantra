<?php
/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan Pemesanan Cetak
 * Mockup 06: 06 / PENGGUNA - Katalog undangan (Olive Vow / Pemesanan cetak · NMT-2026-0249)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'katalog';
$page_title = 'Undangan Cetak yang Berkesan — Nimantra Studio';

$pelanggan = $_SESSION['pelanggan_user'];
$flash = get_flash_message();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="user-main">
  <!-- Top Meta Breadcrumb -->
  <div class="page-top-meta">06 / PENGGUNA · Katalog undangan</div>

  <?php if ($flash): ?>
    <div class="flash-alert flash-alert-<?= htmlspecialchars($flash['type']) ?>">
      <span><?= htmlspecialchars($flash['text']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer;">✕</button>
    </div>
  <?php endif; ?>

  <!-- Header Row -->
  <div class="page-header-row" style="margin-bottom: 20px;">
    <div>
      <h1 class="page-title">Undangan cetak yang berkesan</h1>
      <p class="page-subtitle">Katalog / Olive Vow / Pemesanan cetak · NMT-2026-0249</p>
    </div>
  </div>

  <form action="checkout.php" method="GET" id="formPesanCetak">
    <input type="hidden" name="design" value="Olive Vow">
    <input type="hidden" name="paket" id="inputPaket" value="Cetak Premium">
    <input type="hidden" name="qty" id="inputJumlah" value="200">
    <input type="hidden" name="total" id="inputTotalHarga" value="1737500">

    <div class="usr-split-order">
      <!-- Left Column: Visual & Specs -->
      <div class="usr-stack-col">
        <!-- Framed Dark Green Preview -->
        <div style="background-color: #2D3D2D; border: 1px solid #1E2B1E; border-radius: var(--usr-radius-md); padding: 24px; text-align: center; color: #FAF7F2; margin-bottom: 18px; box-shadow: var(--usr-shadow-sm);">
          <div style="font-size: 0.68rem; letter-spacing: 0.14em; text-transform: uppercase; color: #96A896; margin-bottom: 16px;">PERNIKAHAN</div>
          <div id="previewCetakWanita" style="font-family: var(--usr-font-serif); font-size: 2.4rem; line-height: 1.1; margin-bottom: 4px;">Nadia</div>
          <div id="previewCetakAmp" style="font-family: var(--usr-font-serif); font-size: 1.8rem; font-style: italic; color: #C99A58; margin-bottom: 4px;">&amp;</div>
          <div id="previewCetakPria" style="font-family: var(--usr-font-serif); font-size: 2.4rem; line-height: 1.1; margin-bottom: 20px;">Farhan</div>
          
          <div id="previewCetakTanggal" style="font-size: 0.8rem; color: #D8E3D6; margin-bottom: 2px;">20 DESEMBER 2026</div>
          <div id="previewCetakLokasi" style="font-size: 0.74rem; color: #96A896; margin-bottom: 24px;">Gedung Puri Begawan · Bogor</div>

          <div style="font-size: 0.74rem; color: #D8E3D6; margin-bottom: 6px;">Kepada Yth. Bapak/Ibu/Saudara/i</div>
          <div style="font-size: 0.95rem; font-weight: 500; color: #FFFFFF; margin-bottom: 18px;">Tamu Undangan</div>

          <div style="display: inline-block; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.25); border-radius: 9999px; padding: 6px 18px; font-size: 0.72rem; letter-spacing: 0.08em; text-transform: uppercase;">
            Buka Undangan
          </div>
        </div>

        <!-- Card: Olive Vow Info -->
        <div class="profile-card" style="margin-bottom: 18px;">
          <h2 style="font-family: var(--usr-font-serif); font-size: 1.5rem; font-weight: 500; margin-bottom: 8px;">Olive Vow</h2>
          <p style="font-size: 0.82rem; color: var(--usr-text-body); line-height: 1.5; margin-bottom: 16px;">
            Sage gelap, kertas ivory, dan aksen botani. Desain yang lembut untuk undangan yang disimpan lama.
          </p>
          <div style="display: flex; flex-direction: column; gap: 8px; font-size: 0.8rem; border-top: 1px solid var(--usr-border-subtle); padding-top: 12px;">
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--usr-text-muted);">Ukuran lipat</span>
              <span style="font-weight: 500;">15 × 21 cm</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--usr-text-muted);">Minimal pesanan</span>
              <span style="font-weight: 500;">50 pcs</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--usr-text-muted);">Produksi</span>
              <span style="font-weight: 500;">5–7 hari kerja</span>
            </div>
          </div>
        </div>

        <!-- Card: Proof Sebelum Produksi -->
        <div style="background-color: var(--usr-bg-sage-light); border: 1px solid #D8E3D6; border-radius: var(--usr-radius-sm); padding: 16px;">
          <div style="font-weight: 600; font-size: 0.84rem; color: var(--usr-primary-dark); margin-bottom: 4px;">Proof sebelum produksi</div>
          <div style="font-size: 0.78rem; color: var(--usr-text-body); line-height: 1.45;">
            Cetak dimulai setelah Anda menyetujui proof digital. Perubahan setelah produksi dapat dikenakan biaya.
          </div>
        </div>
      </div>

      <!-- Right Column: Controls & Pricing -->
      <div>
        <!-- Card 1: Pilihan Cetak & Material -->
        <div class="form-group-box">
          <h2 class="form-group-title">Pilihan cetak &amp; material</h2>

          <div style="display: flex; gap: 10px; margin-bottom: 8px;">
            <button type="button" class="payment-method-btn selected" id="btnTierPremium" onclick="setTier('premium')">Cetak premium</button>
            <button type="button" class="payment-method-btn" id="btnTierBiasa" onclick="setTier('biasa')">Cetak biasa</button>
          </div>
          <div id="tierNote" style="font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 16px;">
            Premium Rp8.500/pcs · Biasa Rp3.500/pcs
          </div>

          <div class="usr-grid-2" style="margin-bottom: 14px;">
            <div>
              <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Kertas</label>
              <select name="jenis_kertas" id="selectKertas" class="form-control-custom" onchange="recalculatePrice()">
                <option value="Ivory 260 gsm" data-price-add="0" selected>Ivory 260 gsm (Standar)</option>
                <option value="Linen textured 280 gsm" data-price-add="1000">Linen textured 280 gsm (+Rp1.000)</option>
                <option value="Art carton 260 gsm" data-price-add="-1000">Art carton 260 gsm (-Rp1.000)</option>
              </select>
            </div>
            <div>
              <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Finishing</label>
              <select name="finishing" class="form-control-custom">
                <option value="Laminasi doff" selected>Laminasi doff ▾</option>
                <option value="Foil emas timbul">Foil emas timbul ▾</option>
                <option value="Emboss &amp; pita">Emboss &amp; pita ▾</option>
              </select>
            </div>
          </div>

          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Amplop</label>
            <input type="text" class="form-control-custom" value="Sage polos · Termasuk" readonly style="background-color: var(--usr-bg-card-subtle);">
          </div>

          <!-- FITUR PEMILIHAN JUMLAH PESANAN (REQUIREMENT 5) -->
          <div style="margin-bottom: 18px; background: #FAF7F2; border: 1px solid #E5DFD5; border-radius: 8px; padding: 14px;">
            <label style="display: block; font-size: 0.8rem; font-weight: 600; color: var(--usr-text-main); margin-bottom: 8px;">
              Pilih Jumlah Pesanan Cetak (Quantity) *
            </label>
            
            <!-- Quick Preset Chips -->
            <div style="display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 10px;">
              <button type="button" class="btn-outline btn-sm qty-chip" onclick="setPresetQty(50, this)" style="padding: 4px 10px; font-size: 0.78rem;">50 pcs</button>
              <button type="button" class="btn-outline btn-sm qty-chip" onclick="setPresetQty(100, this)" style="padding: 4px 10px; font-size: 0.78rem;">100 pcs</button>
              <button type="button" class="btn-outline btn-sm qty-chip active" id="chip200" onclick="setPresetQty(200, this)" style="padding: 4px 10px; font-size: 0.78rem; background: var(--usr-primary); color: #fff; border-color: var(--usr-primary);">200 pcs</button>
              <button type="button" class="btn-outline btn-sm qty-chip" onclick="setPresetQty(300, this)" style="padding: 4px 10px; font-size: 0.78rem;">300 pcs</button>
              <button type="button" class="btn-outline btn-sm qty-chip" onclick="setPresetQty(500, this)" style="padding: 4px 10px; font-size: 0.78rem;">500 pcs</button>
              <button type="button" class="btn-outline btn-sm qty-chip" onclick="setPresetQty(1000, this)" style="padding: 4px 10px; font-size: 0.78rem;">1000 pcs</button>
            </div>

            <div class="usr-qty-grid">
              <div>
                <div class="qty-selector" style="display: flex; align-items: center; border: 1px solid var(--usr-border-card); border-radius: 6px; background: #fff; overflow: hidden;">
                  <button type="button" class="qty-btn" onclick="updateQty(-25)">-</button>
                  <input type="number" id="qtyNumberInput" class="qty-input" min="50" step="10" value="200" oninput="setCustomQty(this.value)" style="flex: 1;">
                  <button type="button" class="qty-btn" onclick="updateQty(25)">+</button>
                </div>
              </div>
              <div>
                <span id="labelUnitPrice" style="font-weight: 600; font-size: 0.92rem; color: var(--usr-text-main);">Rp8.500 / pcs</span>
                <div style="font-size: 0.72rem; color: var(--usr-text-muted);">Harga satuan paket</div>
              </div>
            </div>
          </div>

          <div class="usr-grid-2" style="margin-bottom: 14px;">
            <div>
              <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Nama mempelai *</label>
              <input type="text" id="inputCetakMempelai" name="nama_mempelai" class="form-control-custom" value="Nadia &amp; Farhan" oninput="syncCetakPreview()" required>
            </div>
            <div>
              <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Tanggal acara *</label>
              <input type="date" id="inputCetakTanggal" name="tanggal_acara" class="form-control-custom" value="2026-12-20" onchange="syncCetakPreview()" required>
            </div>
          </div>

          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Lokasi acara</label>
            <input type="text" id="inputCetakLokasi" name="lokasi_acara" class="form-control-custom" value="Gedung Puri Begawan, Bogor" oninput="syncCetakPreview()">
          </div>

          <div>
            <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Catatan desain</label>
            <textarea name="catatan_pesanan" rows="2" class="form-control-custom">Gunakan nama dan acara Nadia &amp; Farhan; warna senada dengan website.</textarea>
          </div>
        </div>

        <!-- Card 2: Alamat & Pengiriman -->
        <div class="form-group-box">
          <h2 class="form-group-title">Alamat &amp; pengiriman</h2>

          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Nama penerima</label>
            <input type="text" name="nama_pemesan" class="form-control-custom" value="<?= htmlspecialchars($pelanggan['nama']) ?>" required>
          </div>

          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Nomor WhatsApp</label>
            <input type="text" name="no_whatsapp" class="form-control-custom" value="<?= htmlspecialchars($pelanggan['no_whatsapp']) ?>" required>
          </div>

          <div style="margin-bottom: 16px;">
            <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Alamat lengkap</label>
            <textarea name="alamat_pengiriman" rows="2" class="form-control-custom"><?= htmlspecialchars($pelanggan['alamat_pengiriman'] ?? 'Jl. Melati Raya No. 18, Cibinong, Bogor, Jawa Barat 16911') ?></textarea>
          </div>

          <div style="display: flex; gap: 10px; margin-bottom: 8px;">
            <button type="button" class="payment-method-btn selected">Kirim reguler</button>
            <button type="button" class="payment-method-btn">Ambil di studio</button>
          </div>

          <div style="display: flex; justify-content: space-between; font-size: 0.82rem; margin-bottom: 4px;">
            <span style="color: var(--usr-text-muted);">Estimasi ongkir</span>
            <span style="font-weight: 600;">Rp35.000</span>
          </div>
          <div style="font-size: 0.74rem; color: var(--usr-text-muted);">
            Estimasi tiba 2–3 hari setelah produksi selesai. Alamat studio tersedia di halaman kontak.
          </div>
        </div>

        <!-- Card 3: Ringkasan Pesanan -->
        <div class="form-group-box">
          <h2 class="form-group-title">Ringkasan pesanan</h2>

          <div style="display: flex; gap: 14px; align-items: center; margin-bottom: 18px;">
            <div style="width: 58px; height: 76px; border-radius: 4px; overflow: hidden; border: 1px solid var(--usr-border-card); flex-shrink: 0;">
              <img src="../assets/img/cat_olive_vow.jpg" alt="Olive Vow" style="width: 100%; height: 100%; object-fit: cover;">
            </div>
            <div>
              <div id="summaryTitleText" style="font-family: var(--usr-font-serif); font-size: 1.15rem; font-weight: 500; color: var(--usr-text-main);">
                Olive Vow · Cetak premium
              </div>
              <div style="font-size: 0.78rem; color: var(--usr-text-muted);">
                <span id="summaryQtyText">200</span> pcs · <span id="summaryPaperText">Ivory 260 gsm</span>
              </div>
              <div id="summaryCetakMempelai" style="font-size: 0.76rem; color: var(--usr-primary); font-weight: 500;">
                ● Nadia &amp; Farhan
              </div>
            </div>
          </div>

          <div style="border-top: 1px solid var(--usr-border-subtle); padding-top: 14px; margin-bottom: 14px; display: flex; flex-direction: column; gap: 8px; font-size: 0.84rem;">
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--usr-text-body);"><span id="calcPieces">200</span> × <span id="calcUnitPriceText">Rp8.500</span></span>
              <span id="subtotalText" style="font-weight: 500; color: var(--usr-text-main);">Rp1.700.000</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--usr-text-muted);">Ongkir reguler</span>
              <span style="color: var(--usr-text-body);">Rp35.000</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--usr-text-muted);">Biaya layanan</span>
              <span style="color: var(--usr-text-body);">Rp2.500</span>
            </div>
          </div>

          <div style="border-top: 1px solid var(--usr-border-subtle); padding-top: 14px; margin-bottom: 14px;">
            <div style="display: flex; justify-content: space-between; align-items: baseline;">
              <span style="font-size: 0.95rem; font-weight: 600; color: var(--usr-text-main);">Total</span>
              <span id="grandTotalText" style="font-family: var(--usr-font-serif); font-size: 1.85rem; font-weight: 600; color: var(--usr-primary-dark);">
                Rp1.737.500
              </span>
            </div>
          </div>

          <div style="font-size: 0.75rem; color: var(--usr-text-muted); line-height: 1.4; margin-bottom: 20px;">
            Harga sudah termasuk personalisasi nama, tanggal, dan detail acara.
          </div>

          <div>
            <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; padding: 12px;">
              Lanjutkan ke checkout &amp; pembayaran →
            </button>
          </div>
        </div>
      </div>
    </div>
  </form>

  <script>
  let currentTier = 'premium'; // 'premium' or 'biasa'
  let currentQty = 200;
  const ongkir = 35000;
  const layanan = 2500;

  function setTier(tier) {
    currentTier = tier;
    const btnPrem = document.getElementById('btnTierPremium');
    const btnBiasa = document.getElementById('btnTierBiasa');
    if (tier === 'premium') {
      btnPrem.classList.add('selected');
      btnBiasa.classList.remove('selected');
      document.getElementById('inputPaket').value = 'Cetak Premium';
      document.getElementById('summaryTitleText').textContent = 'Olive Vow · Cetak premium';
    } else {
      btnBiasa.classList.add('selected');
      btnPrem.classList.remove('selected');
      document.getElementById('inputPaket').value = 'Cetak Biasa';
      document.getElementById('summaryTitleText').textContent = 'Olive Vow · Cetak biasa';
    }
    recalculatePrice();
  }

  function setPresetQty(qty, btnEl) {
    currentQty = parseInt(qty, 10);
    document.getElementById('qtyNumberInput').value = currentQty;
    
    const chips = document.querySelectorAll('.qty-chip');
    chips.forEach(c => {
      c.classList.remove('active');
      c.style.background = '#FAF7F2';
      c.style.color = 'var(--usr-text-main)';
      c.style.borderColor = 'var(--usr-border-card)';
    });
    const activeChip = btnEl || Array.from(chips).find(c => parseInt(c.textContent, 10) === currentQty);
    if (activeChip) {
      activeChip.classList.add('active');
      activeChip.style.background = 'var(--usr-primary)';
      activeChip.style.color = '#fff';
      activeChip.style.borderColor = 'var(--usr-primary)';
    }
    recalculatePrice();
  }

  function setCustomQty(val) {
    let parsed = parseInt(val);
    if (!isNaN(parsed) && parsed >= 1) {
      currentQty = parsed;
      recalculatePrice();
    }
  }

  function updateQty(delta) {
    currentQty = Math.max(50, currentQty + delta);
    document.getElementById('qtyNumberInput').value = currentQty;
    recalculatePrice();
  }

  function recalculatePrice() {
    const selectKertas = document.getElementById('selectKertas');
    const paperName = selectKertas.options[selectKertas.selectedIndex].value;
    const paperAdd = parseInt(selectKertas.options[selectKertas.selectedIndex].getAttribute('data-price-add') || '0');

    let baseUnitPrice = (currentTier === 'premium') ? 8500 : 3500;
    let finalUnitPrice = Math.max(2500, baseUnitPrice + paperAdd);

    document.getElementById('inputJumlah').value = currentQty;
    document.getElementById('summaryQtyText').textContent = currentQty;
    document.getElementById('calcPieces').textContent = currentQty;
    document.getElementById('summaryPaperText').textContent = paperName;
    document.getElementById('labelUnitPrice').textContent = 'Rp' + finalUnitPrice.toLocaleString('id-ID') + ' / pcs';
    document.getElementById('calcUnitPriceText').textContent = 'Rp' + finalUnitPrice.toLocaleString('id-ID');

    const subtotal = currentQty * finalUnitPrice;
    const total = subtotal + ongkir + layanan;

    document.getElementById('subtotalText').textContent = 'Rp' + subtotal.toLocaleString('id-ID');
    document.getElementById('grandTotalText').textContent = 'Rp' + total.toLocaleString('id-ID');
    document.getElementById('inputTotalHarga').value = total;
  }

  function syncCetakPreview() {
    const rawName = (document.getElementById('inputCetakMempelai')?.value || '').trim() || 'Nadia & Farhan';
    const rawDate = document.getElementById('inputCetakTanggal')?.value || '2026-12-20';
    const rawLoc = (document.getElementById('inputCetakLokasi')?.value || '').trim() || 'Lokasi acara';

    let p1 = rawName, p2 = '';
    if (rawName.includes('&')) {
      const pts = rawName.split('&');
      p1 = pts[0].trim();
      p2 = pts.slice(1).join('&').trim();
    } else if (/\s+dan\s+/i.test(rawName)) {
      const pts = rawName.split(/\s+dan\s+/i);
      p1 = pts[0].trim();
      p2 = pts.slice(1).join(' dan ').trim();
    }

    const wEl = document.getElementById('previewCetakWanita');
    const aEl = document.getElementById('previewCetakAmp');
    const pEl = document.getElementById('previewCetakPria');
    const sEl = document.getElementById('summaryCetakMempelai');
    if (wEl) wEl.textContent = p1;
    if (aEl) aEl.style.display = p2 ? 'block' : 'none';
    if (pEl) { pEl.textContent = p2; pEl.style.display = p2 ? 'block' : 'none'; }
    if (sEl) sEl.textContent = '● ' + rawName;

    const tEl = document.getElementById('previewCetakTanggal');
    if (tEl && rawDate) {
      const d = new Date(rawDate + 'T00:00:00');
      if (!isNaN(d.getTime())) {
        tEl.textContent = d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }).toUpperCase();
      }
    }
    const lEl = document.getElementById('previewCetakLokasi');
    if (lEl) lEl.textContent = rawLoc;
  }

  // Initial calculation on load
  recalculatePrice();
  </script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
