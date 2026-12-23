<?php
/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan Katalog Koleksi Atelier
 * Mockup 04: 04 / PUBLIK - Koleksi atelier (terintegrasi di ruang pengguna)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'katalog';
$page_title = 'Koleksi Atelier — Nimantra Studio';

$pdo = getDB();
$stmt = $pdo->query("SELECT id_desain, nama_desain, jenis_label, gambar_desain, harga, harga_unit, isi_paket FROM desain_undangan WHERE status = 'Aktif' ORDER BY id_desain ASC");
$rows = $stmt->fetchAll();

$koleksi = [];
foreach ($rows as $r) {
    $jenis = $r['jenis_label'] ?? 'Website undangan';
    $low = strtolower($jenis);
    if (strpos($low, 'website') !== false) $katSlug = 'website';
    elseif (strpos($low, 'grafis') !== false) $katSlug = 'grafis';
    elseif (strpos($low, 'video') !== false) $katSlug = 'video';
    elseif (strpos($low, 'cetak premium') !== false) $katSlug = 'cetak_premium';
    elseif (strpos($low, 'cetak biasa') !== false) $katSlug = 'cetak_biasa';
    else $katSlug = 'website';

    $hargaFormatted = 'Rp' . number_format((float)($r['harga'] ?? 0), 0, ',', '.') . (($r['harga_unit'] ?? '') === '/ pcs' ? ' / pcs' : '');
    $koleksi[] = [
        'id' => (int)$r['id_desain'],
        'nama' => $r['nama_desain'],
        'kategori' => $jenis,
        'kategori_slug' => $katSlug,
        'harga' => $hargaFormatted,
        'gambar' => '../assets/img/' . (!empty($r['gambar_desain']) ? $r['gambar_desain'] : 'cat_sage_reverie.jpg'),
        'deskripsi' => $r['isi_paket'] ?? ''
    ];
}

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
    <div id="pelangganCatalogCount"><?= count($filtered_koleksi) ?> desain ditampilkan · Harga resmi studio</div>
    <div>Cetak mulai 100 pcs · Preview tersedia</div>
  </div>

  <!-- Catalog Cards Grid -->
  <div id="pelangganCatalogGrid" class="product-cards-grid-3" style="margin-bottom: 36px;">
    <?php if (empty($filtered_koleksi)): ?>
      <div style="grid-column: 1 / -1; text-align: center; padding: 36px 20px; color: var(--usr-text-muted);">
        Belum ada koleksi katalog yang aktif pada kategori ini.
      </div>
    <?php else: ?>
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
            <button type="button" class="btn-card-preview" onclick="openPreviewModal('<?= htmlspecialchars($item['nama'], ENT_QUOTES) ?>', '<?= htmlspecialchars($item['kategori'], ENT_QUOTES) ?>', '<?= htmlspecialchars($item['gambar'], ENT_QUOTES) ?>', '<?= htmlspecialchars($item['harga'], ENT_QUOTES) ?>', '<?= (int)$item['id'] ?>')">
              Preview ↗
            </button>
            <a href="checkout.php?design=<?= urlencode($item['nama']) ?>&id=<?= $item['id'] ?>" class="btn-card-order">
              Pilih & pesan
            </a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
    <?php endif; ?>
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
  function openPreviewModal(name, type, imgUrl, price, id) {
    document.getElementById('previewTitle').textContent = name;
    document.getElementById('previewType').textContent = type.toUpperCase();
    var imgEl = document.getElementById('previewImg');
    imgEl.onerror = function() {
      imgEl.onerror = null;
      imgEl.src = '../assets/img/cat_sage_reverie.jpg';
    };
    imgEl.src = imgUrl;
    document.getElementById('previewPrice').textContent = price;
    document.getElementById('previewOrderBtn').href = 'checkout.php?design=' + encodeURIComponent(name) + (id ? '&id=' + encodeURIComponent(id) : '');
    openModal('previewModal');
  }

  (function syncPelangganCatalog() {
    var grid = document.getElementById('pelangganCatalogGrid');
    var countEl = document.getElementById('pelangganCatalogCount');
    if (!grid || !window.fetch) return;

    var activeCat = <?= json_encode($active_cat) ?>;
    var lastSig = '';

    function esc(s) {
      var d = document.createElement('div');
      d.textContent = s == null ? '' : String(s);
      return d.innerHTML;
    }

    function render(items) {
      var filtered = items.filter(function(i) {
        return activeCat === 'semua' || i.kategori_slug === activeCat;
      });
      var sig = JSON.stringify(filtered.map(function(i) {
        return [i.id_desain, i.nama_desain, i.harga_formatted, i.jenis_label, i.gambar_desain, i.isi_paket];
      }));
      if (sig === lastSig) return;
      lastSig = sig;

      if (countEl) {
        countEl.textContent = filtered.length + ' desain ditampilkan · Harga resmi studio';
      }

      if (filtered.length === 0) {
        grid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 36px 20px; color: var(--usr-text-muted);">Belum ada koleksi katalog yang aktif pada kategori ini.</div>';
        return;
      }

      grid.innerHTML = filtered.map(function(item) {
        var nama = esc(item.nama_desain);
        var kat = esc(item.jenis_label || '');
        var harga = esc(item.harga_formatted || 'Rp0');
        var img = esc('../assets/img/' + (item.gambar_desain || 'cat_sage_reverie.jpg'));
        var desc = esc(item.isi_paket || '');
        var checkoutUrl = 'checkout.php?design=' + encodeURIComponent(item.nama_desain || '') + '&id=' + encodeURIComponent(item.id_desain || '');

        return (
          '<div class="product-card">' +
            '<div class="product-card-thumb">' +
              '<img src="' + img + '" alt="' + nama + '">' +
            '</div>' +
            '<div class="product-card-body">' +
              '<div class="product-card-type">' + kat + '</div>' +
              '<h3 class="product-card-name">' + nama + '</h3>' +
              '<div class="product-card-price">' + harga + '</div>' +
              '<p style="font-size: 0.78rem; color: var(--usr-text-muted); line-height: 1.45; margin-bottom: 16px;">' + desc + '</p>' +
              '<div class="product-card-actions">' +
                '<button type="button" class="btn-card-preview" data-id="' + esc(item.id_desain || '') + '" data-name="' + nama + '" data-kat="' + kat + '" data-img="' + img + '" data-harga="' + harga + '" onclick="openPreviewModal(this.dataset.name, this.dataset.kat, this.dataset.img, this.dataset.harga, this.dataset.id)">Preview ↗</button>' +
                '<a href="' + checkoutUrl + '" class="btn-card-order">Pilih &amp; pesan</a>' +
              '</div>' +
            '</div>' +
          '</div>'
        );
      }).join('');
    }

    function poll() {
      fetch('../api/katalog_publik.php?t=' + Date.now(), { cache: 'no-store' })
        .then(function(r) { return r.ok ? r.json() : null; })
        .then(function(d) {
          if (d && d.status === 'ok' && Array.isArray(d.catalogs)) {
            render(d.catalogs);
          }
        })
        .catch(function() {});
    }

    poll();
    setInterval(poll, 10000);
    document.addEventListener('visibilitychange', function() {
      if (!document.hidden) poll();
    });
  })();
  </script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
