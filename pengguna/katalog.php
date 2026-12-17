<?php
/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan Katalog Koleksi Atelier
 * Mockup 04: 04 / PUBLIK - Koleksi atelier (terintegrasi di ruang pengguna)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'katalog';
$page_title = 'Koleksi Atelier — Nimantra Studio';

$koleksi = [
    [
        'id' => 1,
        'nama' => 'Sage Reverie',
        'kategori' => 'Website undangan',
        'kategori_slug' => 'website',
        'harga' => 'Rp249.000',
        'gambar' => '../assets/img/cat_sage_reverie.jpg',
        'deskripsi' => 'Nuansa botanical sage dengan font serif klasik, galeri foto, peta lokasi, countdown, dan RSVP otomatis.'
    ],
    [
        'id' => 2,
        'nama' => 'Ivory Letter',
        'kategori' => 'Desain grafis undangan',
        'kategori_slug' => 'grafis',
        'harga' => 'Rp129.000',
        'gambar' => '../assets/img/cat_ivory_letter.jpg',
        'deskripsi' => 'Undangan satu lembar resolusi tinggi untuk WhatsApp & Instagram stories dengan detail tipografi lembut.'
    ],
    [
        'id' => 3,
        'nama' => 'Petal Motion',
        'kategori' => 'Video undangan simple',
        'kategori_slug' => 'video',
        'harga' => 'Rp99.000',
        'gambar' => '../assets/img/cat_petal_motion.jpg',
        'deskripsi' => 'Video sinematik transisi kelopak bunga romantis dengan alunan instrumen piano yang menyentuh hati.'
    ],
    [
        'id' => 4,
        'nama' => 'Olive Vow',
        'kategori' => 'Cetak premium',
        'kategori_slug' => 'cetak_premium',
        'harga' => 'Rp8.500 / pcs',
        'gambar' => '../assets/img/cat_olive_vow.jpg',
        'deskripsi' => 'Kertas linen bertekstur mewah dengan foil emas timbul, amplop handmade, dan segel lilin wax seal elegan.'
    ],
    [
        'id' => 5,
        'nama' => 'Kirana Paper',
        'kategori' => 'Cetak biasa',
        'kategori_slug' => 'cetak_biasa',
        'harga' => 'Rp3.500 / pcs',
        'gambar' => '../assets/img/cat_kirana_paper.jpg',
        'deskripsi' => 'Undangan fisik cetak bersih art carton doff dengan amplop senada dan stiker nama tamu ekonomis.'
    ],
    [
        'id' => 6,
        'nama' => 'Garden Serenade',
        'kategori' => 'Website undangan',
        'kategori_slug' => 'website',
        'harga' => 'Rp299.000',
        'gambar' => '../assets/img/cat_garden_serenade.jpg',
        'deskripsi' => 'Eksklusif botanical website dengan tema bunga lili hidup, video intro, background instrumental, dan gift registry.'
    ]
];

$active_cat = $_GET['kategori'] ?? 'semua';
$filtered_koleksi = [];
foreach ($koleksi as $item) {
    if ($active_cat === 'semua' || $item['kategori_slug'] === $active_cat) {
        $filtered_koleksi[] = $item;
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="user-main">
  <!-- Top Meta Breadcrumb -->
  <div class="page-top-meta">04 / PUBLIK · Koleksi atelier</div>

  <!-- Header Row -->
  <div class="page-header-row" style="margin-bottom: 24px;">
    <div>
      <h1 class="page-title">Temukan undangan yang terasa seperti Anda.</h1>
      <p class="page-subtitle">Botanical, klasik, atau modern yang hangat. Pilih formatnya, lalu jadikan milik Anda.</p>
    </div>
  </div>

  <!-- Category Pills matching Mockup 04 -->
  <div class="review-tabs" style="margin-bottom: 24px; flex-wrap: wrap;">
    <a href="katalog.php?kategori=semua" class="review-tab-btn <?= ($active_cat === 'semua') ? 'active' : '' ?>">Semua</a>
    <a href="katalog.php?kategori=website" class="review-tab-btn <?= ($active_cat === 'website') ? 'active' : '' ?>">Website undangan</a>
    <a href="katalog.php?kategori=grafis" class="review-tab-btn <?= ($active_cat === 'grafis') ? 'active' : '' ?>">Desain grafis undangan</a>
    <a href="katalog.php?kategori=video" class="review-tab-btn <?= ($active_cat === 'video') ? 'active' : '' ?>">Video undangan simple</a>
    <a href="katalog.php?kategori=cetak_premium" class="review-tab-btn <?= ($active_cat === 'cetak_premium') ? 'active' : '' ?>">Cetak premium</a>
    <a href="katalog.php?kategori=cetak_biasa" class="review-tab-btn <?= ($active_cat === 'cetak_biasa') ? 'active' : '' ?>">Cetak biasa</a>
  </div>

  <!-- Filter & Count Meta Row -->
  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 6px 12px; margin-bottom: 18px; font-size: 0.8rem; color: var(--usr-text-muted);">
    <div><?= count($filtered_koleksi) ?> desain ditampilkan · Harga resmi studio</div>
    <div>Cetak mulai 100 pcs · Preview tersedia</div>
  </div>

  <!-- Catalog Cards Grid (6 cards) -->
  <div class="product-cards-grid-3" style="margin-bottom: 36px;">
    <?php foreach ($filtered_koleksi as $item): ?>
      <div class="product-card">
        <div class="product-card-thumb">
          <img src="<?= htmlspecialchars($item['gambar']) ?>" alt="<?= htmlspecialchars($item['nama']) ?>">
        </div>
        <div class="product-card-body">
          <div class="product-card-type"><?= htmlspecialchars($item['kategori']) ?></div>
          <h3 class="product-card-name"><?= htmlspecialchars($item['nama']) ?></h3>
          <div class="product-card-price"><?= htmlspecialchars($item['harga']) ?></div>
          <p style="font-size: 0.78rem; color: var(--usr-text-muted); line-height: 1.45; margin-bottom: 16px;">
            <?= htmlspecialchars($item['deskripsi']) ?>
          </p>
          <div class="product-card-actions">
            <button type="button" class="btn-card-preview" onclick="openPreviewModal('<?= htmlspecialchars($item['nama']) ?>', '<?= htmlspecialchars($item['kategori']) ?>', '<?= htmlspecialchars($item['gambar']) ?>', '<?= htmlspecialchars($item['harga']) ?>')">
              Preview ↗
            </button>
            <a href="checkout.php?design=<?= urlencode($item['nama']) ?>&id=<?= $item['id'] ?>" class="btn-card-order">
              Pilih & pesan
            </a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Banner Consult Box matching Mockup 04 -->
  <div style="background-color: var(--usr-bg-sage-light); border: 1px solid #D8E3D6; border-radius: var(--usr-radius-md); padding: 24px 28px; display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap;">
    <div>
      <h3 style="font-family: var(--usr-font-serif); font-size: 1.35rem; color: var(--usr-primary-dark); margin-bottom: 4px;">
        Belum menemukan desain yang tepat?
      </h3>
      <p style="font-size: 0.84rem; color: var(--usr-text-body);">
        Ceritakan ide Anda. Kita rangkai arah desainnya bersama.
      </p>
    </div>
    <div>
      <a href="https://wa.me/6281928719607?text=Halo%20Nimantra%20Studio,%20saya%20ingin%20konsultasi%20desain%20undangan%20kustom" target="_blank" class="btn-primary">
        Konsultasi gratis ↗
      </a>
    </div>
  </div>

  <!-- Interactive Modal: Preview Desain Modal -->
  <div id="previewModal" class="modal-overlay">
    <div class="modal-box" style="max-width: 520px; text-align: center;">
      <button type="button" class="modal-close-btn" onclick="closeModal('previewModal')" aria-label="Tutup preview desain">✕</button>
      <div id="previewType" class="page-top-meta" style="margin-bottom: 4px;">PREVIEW</div>
      <h3 id="previewTitle" style="font-family: var(--usr-font-serif); font-size: 1.6rem; margin-bottom: 12px;">Desain</h3>
      <div style="max-height: 320px; overflow: hidden; border-radius: 8px; margin-bottom: 14px; border: 1px solid var(--usr-border-card);">
        <img id="previewImg" src="" alt="Preview Desain" style="width: 100%; height: 100%; object-fit: cover;">
      </div>
      <div id="previewPrice" style="font-size: 1.1rem; font-weight: 600; color: var(--usr-primary); margin-bottom: 18px;">Rp0</div>
      <div class="usr-action-row" style="justify-content: center;">
        <button type="button" class="btn-outline" onclick="closeModal('previewModal')">Tutup</button>
        <a id="previewOrderBtn" href="#" class="btn-primary">Pilih & Pesan Desain Ini →</a>
      </div>
    </div>
  </div>

  <script>
  function openPreviewModal(name, type, imgUrl, price) {
    document.getElementById('previewTitle').textContent = name;
    document.getElementById('previewType').textContent = type.toUpperCase();
    document.getElementById('previewImg').src = imgUrl;
    document.getElementById('previewPrice').textContent = price;
    document.getElementById('previewOrderBtn').href = 'checkout.php?design=' + encodeURIComponent(name);
    openModal('previewModal');
  }
  </script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
