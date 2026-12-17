<?php
/**
 * NIMANTRA STUDIO - Kelola Katalog & Paket (Mockup 27)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();
$current_page = 'katalog';
$page_title = 'Kelola Katalog & Paket';

$cat_filter = $_GET['cat'] ?? 'semua';
$search = trim($_GET['search'] ?? '');

$where = ["1=1"];
$params = [];

if ($cat_filter === 'website') {
    $where[] = "d.jenis_label LIKE '%Website%'";
} elseif ($cat_filter === 'grafis') {
    $where[] = "d.jenis_label LIKE '%grafis%'";
} elseif ($cat_filter === 'video') {
    $where[] = "d.jenis_label LIKE '%Video%'";
} elseif ($cat_filter === 'cetak_premium') {
    $where[] = "d.jenis_label LIKE '%Cetak premium%'";
} elseif ($cat_filter === 'cetak_biasa') {
    $where[] = "d.jenis_label LIKE '%Cetak biasa%'";
}

if (!empty($search)) {
    $where[] = "(d.nama_desain LIKE ? OR d.kode_katalog LIKE ?)";
    $s = "%$search%";
    $params[] = $s; $params[] = $s;
}

$stmt = $pdo->prepare("SELECT d.*, k.nama_kategori FROM desain_undangan d LEFT JOIN kategori_undangan k ON d.id_kategori = k.id_kategori WHERE " . implode(' AND ', $where) . " ORDER BY d.id_desain ASC");
$stmt->execute($params);
$catalogs = $stmt->fetchAll();

// Item selected to edit in bottom form
$editId = (int)($_GET['edit'] ?? 1);
$stmtEdit = $pdo->prepare("SELECT * FROM desain_undangan WHERE id_desain = ?");
$stmtEdit->execute([$editId]);
$editItem = $stmtEdit->fetch() ?: $catalogs[0];

$flash = get_flash_message();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
  <!-- Breadcrumb Code Tag -->
  <div class="page-top-meta">27 / ADMIN · Katalog & paket</div>

  <!-- Page Header -->
  <div class="page-header-row">
    <div>
      <h1 class="page-title">Kelola katalog & paket</h1>
      <p class="page-subtitle">Atur koleksi yang tampil di etalase, isi paket, dan ketersediaan produksi.</p>
    </div>
    <div>
      <button type="button" class="btn btn-primary btn-pill" onclick="alert('Formulir tambah desain baru siap diisi.');">
        + Tambah desain baru
      </button>
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="flash-alert <?= htmlspecialchars($flash['type']) ?>">
      <span><?= htmlspecialchars($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:bold;">&times;</button>
    </div>
  <?php endif; ?>

  <!-- Category Filter Tabs -->
  <div class="nav-pills-bar">
    <a href="katalog.php?cat=semua" class="nav-pill-item <?= ($cat_filter === 'semua') ? 'active' : '' ?>">Semua (5)</a>
    <a href="katalog.php?cat=website" class="nav-pill-item <?= ($cat_filter === 'website') ? 'active' : '' ?>">Website</a>
    <a href="katalog.php?cat=grafis" class="nav-pill-item <?= ($cat_filter === 'grafis') ? 'active' : '' ?>">Grafis</a>
    <a href="katalog.php?cat=video" class="nav-pill-item <?= ($cat_filter === 'video') ? 'active' : '' ?>">Video simple</a>
    <a href="katalog.php?cat=cetak_premium" class="nav-pill-item <?= ($cat_filter === 'cetak_premium') ? 'active' : '' ?>">Cetak premium</a>
    <a href="katalog.php?cat=cetak_biasa" class="nav-pill-item <?= ($cat_filter === 'cetak_biasa') ? 'active' : '' ?>">Cetak biasa</a>
  </div>

  <!-- Filters Row -->
  <form method="GET" action="katalog.php" class="filter-bar" style="margin-bottom: 24px;">
    <input type="hidden" name="cat" value="<?= htmlspecialchars($cat_filter) ?>">
    <div style="flex: 2; min-width: 220px;">
      <input type="text" name="search" class="form-control" placeholder="Nama desain atau kode katalog" value="<?= htmlspecialchars($search) ?>">
    </div>
    <div style="flex: 1; min-width: 160px;">
      <select name="status_etalase" class="form-select">
        <option value="">Aktif & diarsipkan</option>
        <option value="aktif">Hanya Aktif</option>
        <option value="diarsipkan">Hanya Diarsipkan</option>
      </select>
    </div>
  </form>

  <!-- Catalog Grid Cards (3 in top row, 2 in bottom row) -->
  <div class="adm-catalog-grid" style="margin-bottom: 32px;">
    <?php foreach ($catalogs as $item): ?>
    <div class="card" style="margin-bottom: 0; padding: 18px; display: flex; flex-direction: column;">
      <!-- Image Thumbnail -->
      <div style="width: 100%; aspect-ratio: 16/10; border-radius: var(--adm-radius-sm); overflow: hidden; background-color: #EEE; margin-bottom: 14px;">
        <img src="../assets/img/<?= htmlspecialchars($item['gambar_desain'] ?? 'cat_sage_reverie.jpg') ?>" alt="<?= htmlspecialchars($item['nama_desain']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
      </div>

      <div style="font-size: 0.74rem; color: var(--adm-primary); font-weight: 500; margin-bottom: 4px;">
        ● <?= htmlspecialchars($item['status']) ?> · <?= htmlspecialchars($item['ketersediaan']) ?>
      </div>

      <h3 style="font-family: var(--adm-font-serif); font-size: 1.45rem; font-weight: 500; color: var(--adm-text-main); margin-bottom: 2px;">
        <?= htmlspecialchars($item['nama_desain']) ?>
      </h3>

      <div style="font-size: 0.8rem; color: var(--adm-text-muted); margin-bottom: 10px;">
        <?= htmlspecialchars($item['jenis_label']) ?>
      </div>

      <div style="font-size: 0.88rem; font-weight: 600; color: var(--adm-text-main); margin-bottom: 16px;">
        Harga <span style="font-family: var(--adm-font-serif); font-size: 1.15rem; font-weight: 600;"><?= format_rupiah($item['harga']) ?></span><?= ($item['harga_unit'] === '/ pcs') ? ' / pcs' : '' ?>
      </div>

      <!-- Actions -->
      <div class="adm-action-row" style="margin-top: auto; padding-top: 12px; border-top: 1px solid var(--adm-border-subtle);">
        <a href="katalog.php?edit=<?= $item['id_desain'] ?>#editPaketSection" class="btn btn-outline btn-sm" style="flex: 1; padding: 4px 8px; font-size: 0.78rem;">
          Edit
        </a>
        <button type="button" class="btn btn-outline btn-sm" onclick="alert('Koleksi <?= htmlspecialchars($item['nama_desain']) ?> berhasil diarsipkan.');" style="flex: 1; padding: 4px 8px; font-size: 0.78rem;">
          Arsipkan
        </button>
        <a href="../katalog.html" target="_blank" class="btn btn-outline btn-sm" style="padding: 4px 10px; font-size: 0.78rem;">
          Preview ↗
        </a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Bottom Row: Edit Paket & Checklist Sebelum Dipublikasikan -->
  <div class="grid-2-cols" id="editPaketSection">
    <!-- Left: Edit Paket Form -->
    <div class="card" style="margin-bottom: 0;">
      <h2 class="card-title" style="margin-bottom: 16px;">Edit paket · <?= htmlspecialchars($editItem['nama_paket'] ?? 'Website Signature') ?></h2>

      <form action="actions.php?action=update_catalog_package" method="POST">
        <input type="hidden" name="id_desain" value="<?= $editItem['id_desain'] ?>">

        <div class="adm-grid-2" style="margin-bottom: 12px;">
          <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Nama paket</label>
            <input type="text" name="nama_paket" class="form-control" value="<?= htmlspecialchars($editItem['nama_paket'] ?? 'Website Signature') ?>" required>
          </div>
          <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Harga jual</label>
            <input type="text" name="harga" class="form-control" value="<?= format_rupiah($editItem['harga']) ?>" required>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Isi paket</label>
          <textarea name="isi_paket" class="form-textarea" rows="3"><?= htmlspecialchars($editItem['isi_paket'] ?? 'Website aktif 1 tahun; 15 foto; musik; RSVP; peta lokasi; 2 revisi.') ?></textarea>
        </div>

        <div class="adm-grid-2" style="margin-bottom: 18px;">
          <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Estimasi pengerjaan</label>
            <input type="text" name="estimasi_pengerjaan" class="form-control" value="<?= htmlspecialchars($editItem['estimasi_pengerjaan'] ?? '2-3 hari kerja') ?>">
          </div>
          <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Status</label>
            <select name="ketersediaan" class="form-select">
              <option value="Tersedia" <?= ($editItem['ketersediaan'] === 'Tersedia') ? 'selected' : '' ?>>Tersedia ▾</option>
              <option value="Habis" <?= ($editItem['ketersediaan'] === 'Habis') ? 'selected' : '' ?>>Habis</option>
            </select>
          </div>
        </div>

        <button type="submit" class="btn btn-primary">
          Simpan perubahan paket
        </button>
      </form>
    </div>

    <!-- Right: Checklist Card -->
    <div class="card" style="margin-bottom: 0; display: flex; flex-direction: column;">
      <h2 class="card-title" style="margin-bottom: 14px;">Sebelum dipublikasikan</h2>

      <div style="display: flex; flex-direction: column; gap: 10px; font-size: 0.84rem; margin-bottom: 18px;">
        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
          <input type="checkbox" checked style="accent-color: var(--adm-primary);">
          <span>Artwork preview berkualitas tinggi</span>
        </label>
        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
          <input type="checkbox" checked style="accent-color: var(--adm-primary);">
          <span>Kategori & format sudah tepat</span>
        </label>
        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
          <input type="checkbox" style="accent-color: var(--adm-primary);">
          <span>Harga dan isi paket sudah jelas</span>
        </label>
        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
          <input type="checkbox" style="accent-color: var(--adm-primary);">
          <span>Ketentuan minimal cetak dicantumkan</span>
        </label>
      </div>

      <div style="font-size: 0.78rem; color: var(--adm-text-muted); line-height: 1.4; flex: 1;">
        Perubahan harga hanya berlaku untuk pesanan baru. Pesanan berjalan tetap memakai harga saat checkout.
      </div>

      <div style="margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--adm-border-subtle);">
        <a href="../katalog.html" target="_blank" class="btn btn-outline btn-sm" style="width: 100%;">
          Lihat etalase publik ↗
        </a>
      </div>
    </div>
  </div>

  <div style="margin-top: 40px; text-align: center; font-size: 0.76rem; color: var(--adm-text-muted);">
    nimantra studio · Data contoh · nimantrastudio12@gmail.com
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
