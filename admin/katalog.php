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
$status_etalase = $_GET['status_etalase'] ?? '';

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

if ($status_etalase === 'aktif') {
    $where[] = "d.status = 'Aktif'";
} elseif ($status_etalase === 'diarsipkan') {
    $where[] = "d.status = 'Diarsipkan'";
}

if (!empty($search)) {
    $where[] = "(d.nama_desain LIKE ? OR d.kode_katalog LIKE ?)";
    $s = "%$search%";
    $params[] = $s; $params[] = $s;
}

$total_catalogs_count = (int)$pdo->query("SELECT COUNT(*) FROM desain_undangan")->fetchColumn();

$stmt = $pdo->prepare("SELECT d.*, k.nama_kategori FROM desain_undangan d LEFT JOIN kategori_undangan k ON d.id_kategori = k.id_kategori WHERE " . implode(' AND ', $where) . " ORDER BY d.id_desain ASC");
$stmt->execute($params);
$catalogs = $stmt->fetchAll();

// Item selected to edit in bottom form
$editId = (int)($_GET['edit'] ?? 1);
$stmtEdit = $pdo->prepare("SELECT * FROM desain_undangan WHERE id_desain = ?");
$stmtEdit->execute([$editId]);
$editItem = $stmtEdit->fetch() ?: ($catalogs[0] ?? null);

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
      <a href="tambah-desain.php" class="btn btn-primary btn-pill">
        + Tambah desain baru
      </a>
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="flash-alert <?= htmlspecialchars($flash['type']) ?>">
      <span><?= htmlspecialchars($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:bold;">&times;</button>
    </div>
  <?php endif; ?>

  <!-- Category Filter Tabs -->
  <?php
    $cat_qs = '';
    if ($search !== '') $cat_qs .= '&search=' . urlencode($search);
    if ($status_etalase !== '') $cat_qs .= '&status_etalase=' . urlencode($status_etalase);
  ?>
  <div class="nav-pills-bar">
    <a href="katalog.php?cat=semua<?= $cat_qs ?>" class="nav-pill-item <?= ($cat_filter === 'semua') ? 'active' : '' ?>">Semua (<?= $total_catalogs_count ?>)</a>
    <a href="katalog.php?cat=website<?= $cat_qs ?>" class="nav-pill-item <?= ($cat_filter === 'website') ? 'active' : '' ?>">Website</a>
    <a href="katalog.php?cat=grafis<?= $cat_qs ?>" class="nav-pill-item <?= ($cat_filter === 'grafis') ? 'active' : '' ?>">Grafis</a>
    <a href="katalog.php?cat=video<?= $cat_qs ?>" class="nav-pill-item <?= ($cat_filter === 'video') ? 'active' : '' ?>">Video simple</a>
    <a href="katalog.php?cat=cetak_premium<?= $cat_qs ?>" class="nav-pill-item <?= ($cat_filter === 'cetak_premium') ? 'active' : '' ?>">Cetak premium</a>
    <a href="katalog.php?cat=cetak_biasa<?= $cat_qs ?>" class="nav-pill-item <?= ($cat_filter === 'cetak_biasa') ? 'active' : '' ?>">Cetak biasa</a>
  </div>

  <!-- Filters Row -->
  <form method="GET" action="katalog.php" class="filter-bar" style="margin-bottom: 24px;">
    <input type="hidden" name="cat" value="<?= htmlspecialchars($cat_filter) ?>">
    <div style="flex: 2; min-width: 220px;">
      <input type="text" name="search" class="form-control" placeholder="Nama desain atau kode katalog" value="<?= htmlspecialchars($search) ?>">
    </div>
    <div style="flex: 1; min-width: 160px;">
      <select name="status_etalase" class="form-select" onchange="this.form.submit()">
        <option value="" <?= ($status_etalase === '') ? 'selected' : '' ?>>Aktif &amp; diarsipkan</option>
        <option value="aktif" <?= ($status_etalase === 'aktif') ? 'selected' : '' ?>>Hanya Aktif</option>
        <option value="diarsipkan" <?= ($status_etalase === 'diarsipkan') ? 'selected' : '' ?>>Hanya Diarsipkan</option>
      </select>
    </div>
  </form>

  <!-- Catalog Grid Cards (3 in top row, 2 in bottom row) -->
  <div class="adm-catalog-grid" style="margin-bottom: 32px;">
    <?php if (empty($catalogs)): ?>
      <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 36px 20px; color: var(--adm-text-muted);">
        Tidak ada desain yang sesuai dengan filter ini.
      </div>
    <?php else: ?>
    <?php
      $preview_notes = [
          'Sage Reverie'    => 'Memutar instrumen piano romantis "A Thousand Years"',
          'Ivory Letter'    => 'Format PDF Interaktif & Video 1080p HD',
          'Petal Motion'    => 'Animasi transisi kelopak bunga & tipografi halus',
          'Olive Vow'       => 'Hardcover Linen, Hotprint Gold Foil & Amplop Sage',
          'Kirana Paper'    => 'Ivory 260 gsm dengan finishing rapi doff',
          'Garden Serenade' => 'Tema dedaunan botanical eucalyptus & galeri foto',
      ];
    ?>
    <?php foreach ($catalogs as $item):
      $item_note = $preview_notes[$item['nama_desain']] ?? ($item['isi_paket'] ?? 'Preview desain undangan Nimantra Studio');
    ?>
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
        <?php
          $isArchived = (($item['status'] ?? 'Aktif') === 'Diarsipkan');
          $targetStatus = $isArchived ? 'Aktif' : 'Diarsipkan';
          $btnLabel = $isArchived ? 'Aktifkan' : 'Arsipkan';
          $confirmMsg = $isArchived
            ? 'Aktifkan kembali koleksi ' . ($item['nama_desain'] ?? '') . '?'
            : 'Arsipkan koleksi ' . ($item['nama_desain'] ?? '') . '?';
          $currentQuery = http_build_query(array_filter([
            'cat' => $cat_filter !== 'semua' ? $cat_filter : null,
            'search' => $search !== '' ? $search : null,
            'status_etalase' => $status_etalase !== '' ? $status_etalase : null,
          ]));
          $redirectUrl = 'katalog.php' . ($currentQuery !== '' ? '?' . $currentQuery : '');
        ?>
        <form action="actions.php?action=toggle_catalog_status" method="POST" style="flex: 1; display: flex; margin: 0;" onsubmit="return confirm('<?= htmlspecialchars($confirmMsg, ENT_QUOTES, 'UTF-8') ?>');">
          <input type="hidden" name="id_desain" value="<?= (int)$item['id_desain'] ?>">
          <input type="hidden" name="status" value="<?= $targetStatus ?>">
          <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectUrl) ?>">
          <button type="submit" class="btn btn-outline btn-sm" style="width: 100%; padding: 4px 8px; font-size: 0.78rem;">
            <?= $btnLabel ?>
          </button>
        </form>
        <?php
          $itemSound = !empty($item['sound_preview']) ? basename((string)$item['sound_preview']) : '';
          if ($itemSound !== '' && !file_exists(__DIR__ . '/../assets/audio/' . $itemSound)) {
            $itemSound = '';
          }
          if (
            $itemSound === '' &&
            stripos((string)($item['nama_desain'] ?? ''), 'nimantra') !== false &&
            (abs((float)($item['harga'] ?? 0) - 500000) < 0.01 || stripos((string)($item['jenis_label'] ?? ''), 'cetak premium') !== false) &&
            file_exists(__DIR__ . '/../assets/audio/snd_nimantra_premium.mp3')
          ) {
            $itemSound = 'snd_nimantra_premium.mp3';
          }
        ?>
        <button type="button"
                class="btn btn-outline btn-sm btn-preview-invitation"
                data-title="<?= htmlspecialchars($item['nama_desain']) ?>"
                data-badge="<?= htmlspecialchars(mb_strtoupper($item['jenis_label'] ?? 'UNDANGAN', 'UTF-8')) ?>"
                data-img="../assets/img/<?= htmlspecialchars($item['gambar_desain'] ?? 'cat_sage_reverie.jpg') ?>"
                data-sound="<?= $itemSound !== '' ? '../assets/audio/' . htmlspecialchars($itemSound) : '' ?>"
                data-note="<?= htmlspecialchars($item_note) ?>"
                style="padding: 4px 10px; font-size: 0.78rem;">
          Preview ↗
        </button>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Bottom Row: Edit Paket & Checklist Sebelum Dipublikasikan -->
  <div class="grid-2-cols" id="editPaketSection">
    <!-- Left: Edit Paket Form -->
    <div class="card" style="margin-bottom: 0;">
      <h2 class="card-title" style="margin-bottom: 16px;">Edit paket · <?= htmlspecialchars($editItem['nama_paket'] ?? 'Website Signature') ?></h2>

      <form action="actions.php?action=update_catalog_package" method="POST">
        <input type="hidden" name="id_desain" value="<?= (int)($editItem['id_desain'] ?? 0) ?>">

        <div class="adm-grid-2" style="margin-bottom: 12px;">
          <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Nama paket</label>
            <input type="text" name="nama_paket" class="form-control" value="<?= htmlspecialchars($editItem['nama_paket'] ?? 'Website Signature') ?>" required>
          </div>
          <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Harga jual</label>
            <input type="text" name="harga" class="form-control" value="<?= format_rupiah($editItem['harga'] ?? 0) ?>" required>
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
              <option value="Tersedia" <?= (($editItem['ketersediaan'] ?? '') === 'Tersedia') ? 'selected' : '' ?>>Tersedia ▾</option>
              <option value="Habis" <?= (($editItem['ketersediaan'] ?? '') === 'Habis') ? 'selected' : '' ?>>Habis</option>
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

<!-- Interactive Invitation Preview Modal -->
<style>
  .adm-preview-overlay {
    position: fixed;
    inset: 0;
    background-color: rgba(20, 26, 18, 0.65);
    -webkit-backdrop-filter: blur(8px);
    backdrop-filter: blur(8px);
    z-index: 2000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 16px;
  }
  .adm-preview-overlay.open {
    display: flex;
  }
  .adm-preview-container {
    background-color: #FAF7F2;
    border-radius: 16px;
    max-width: 520px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.25);
    border: 1px solid #E5DFD5;
  }
  .adm-preview-close {
    position: absolute;
    top: 12px;
    right: 12px;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    border: 1px solid #E5DFD5;
    background: #FFFFFF;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #2B332B;
    font-size: 1.3rem;
    z-index: 10;
  }
  .adm-preview-close:hover {
    background: #F2EFE9;
  }
  .adm-preview-body {
    padding: 28px 16px 24px;
    text-align: center;
  }
  .adm-preview-eyebrow {
    display: block;
    font-size: 0.72rem;
    letter-spacing: 0.16em;
    text-transform: uppercase;
    color: #7D705B;
    font-weight: 600;
    margin-bottom: 6px;
  }
  .adm-preview-title {
    font-family: var(--adm-font-serif);
    font-size: 1.85rem;
    font-weight: 500;
    color: #2B332B;
    margin: 0 0 20px;
  }
  .adm-phone-mockup {
    width: 100%;
    max-width: 290px;
    margin: 0 auto 20px;
    background: #FFFFFF;
    border-radius: 32px;
    padding: 10px 9px;
    box-shadow: 0 16px 40px rgba(0, 0, 0, 0.15);
    border: 4px solid #333830;
  }
  .adm-phone-screen {
    background-color: #FAF8F5;
    border-radius: 22px;
    padding: 20px 14px;
    overflow: hidden;
    text-align: center;
    border: 1px solid #ECE7DD;
  }
  .adm-phone-screen .badge-mini {
    font-size: 0.65rem;
    letter-spacing: 0.16em;
    text-transform: uppercase;
    color: #7D705B;
  }
  .adm-phone-screen h3 {
    font-family: var(--adm-font-serif);
    font-size: 1.55rem;
    font-weight: 500;
    color: #2B332B;
    margin: 8px 0 4px;
  }
  .adm-phone-screen .date-mini {
    font-size: 0.75rem;
    color: #6B726B;
    margin-bottom: 14px;
  }
  .adm-phone-screen .invite-card-img {
    width: 100%;
    height: auto;
    aspect-ratio: 16 / 10;
    border-radius: 12px;
    object-fit: cover;
    margin-bottom: 14px;
  }
</style>

<div class="adm-preview-overlay" id="previewModal" role="dialog" aria-modal="true" aria-labelledby="modalThemeName">
  <div class="adm-preview-container">
    <button type="button" class="adm-preview-close" id="modalClose" aria-label="Tutup preview">&times;</button>
    <div class="adm-preview-body">
      <span class="adm-preview-eyebrow" id="modalBadge">WEBSITE UNDANGAN</span>
      <h2 class="adm-preview-title" id="modalThemeName">Sage Reverie</h2>

      <div class="adm-phone-mockup">
        <div class="adm-phone-screen">
          <div class="badge-mini">THE WEDDING OF</div>
          <h3 id="modalTitle">Nadia &amp; Farhan</h3>
          <p class="date-mini">20 Desember 2026</p>
          <img id="modalCoverImg" src="../assets/img/cat_sage_reverie.jpg" alt="Preview tema undangan" class="invite-card-img">
          <p style="font-size: 0.75rem; color: #525B52; margin-bottom: 12px;">
            Gedung Puri Begawan, Kota Bogor
          </p>
          <div style="display: flex; gap: 8px; justify-content: center; margin-bottom: 10px;">
            <button type="button" class="btn btn-primary btn-pill" id="btnToggleMusic" style="font-size: 0.72rem; padding: 6px 14px;">
              ▶ Putar Musik
            </button>
          </div>
          <div id="musicStatus" style="font-size: 0.7rem; color: #7D705B; font-style: italic;">
            Memutar instrumen piano romantis "A Thousand Years"
          </div>
        </div>
      </div>

      <a href="../katalog.html" target="_blank" class="btn btn-primary" style="width: 100%; justify-content: center;">
        Buka Etalase Publik ↗
      </a>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var previewModal = document.getElementById('previewModal');
  var modalClose = document.getElementById('modalClose');
  var modalBadge = document.getElementById('modalBadge');
  var modalThemeName = document.getElementById('modalThemeName');
  var modalTitle = document.getElementById('modalTitle');
  var modalCoverImg = document.getElementById('modalCoverImg');
  var modalPhoneEyebrow = previewModal ? previewModal.querySelector('.adm-phone-screen .badge-mini') : null;
  var modalPhoneDate = previewModal ? previewModal.querySelector('.adm-phone-screen .date-mini') : null;
  var modalPhoneLocation = modalCoverImg ? modalCoverImg.nextElementSibling : null;
  var defaultPhoneEyebrow = modalPhoneEyebrow ? modalPhoneEyebrow.textContent : 'THE WEDDING OF';
  var defaultPhoneTitle = modalTitle ? modalTitle.textContent : 'Nadia & Farhan';
  var defaultPhoneDate = modalPhoneDate ? modalPhoneDate.textContent : '20 Desember 2026';
  var defaultPhoneLocation = modalPhoneLocation ? modalPhoneLocation.textContent : 'Gedung Puri Begawan, Kota Bogor';
  var musicStatus = document.getElementById('musicStatus');
  var btnToggleMusic = document.getElementById('btnToggleMusic');
  var isMusicPlaying = false;
  var currentSoundUrl = '';
  var currentSoundNote = '';
  var previewAudio = typeof Audio !== 'undefined' ? new Audio() : null;

  function resetMusicUI(statusText) {
    isMusicPlaying = false;
    if (btnToggleMusic) btnToggleMusic.textContent = '▶ Putar Musik';
    if (musicStatus && typeof statusText === 'string') {
      musicStatus.textContent = statusText;
    }
  }

  if (previewAudio) {
    previewAudio.addEventListener('ended', function () {
      resetMusicUI(currentSoundNote || 'Musik selesai diputar');
    });
    previewAudio.addEventListener('error', function () {
      if (isMusicPlaying) {
        resetMusicUI('File audio preview tidak tersedia atau gagal dimuat.');
      }
    });
  }

  if (btnToggleMusic) {
    btnToggleMusic.addEventListener('click', function () {
      if (!currentSoundUrl || !previewAudio) {
        resetMusicUI('Audio preview belum tersedia untuk desain ini.');
        return;
      }

      if (!isMusicPlaying) {
        if (previewAudio.src !== currentSoundUrl) previewAudio.src = currentSoundUrl;
        var playPromise = previewAudio.play();
        if (playPromise && typeof playPromise.then === 'function') {
          playPromise
            .then(function () {
              isMusicPlaying = true;
              btnToggleMusic.textContent = '⏸ Jeda Musik';
              if (musicStatus) musicStatus.textContent = '♪ Sedang memutar audio preview';
            })
            .catch(function () {
              resetMusicUI('Audio preview gagal diputar di perangkat ini.');
            });
        } else {
          isMusicPlaying = true;
          btnToggleMusic.textContent = '⏸ Jeda Musik';
          if (musicStatus) musicStatus.textContent = '♪ Sedang memutar audio preview';
        }
      } else {
        previewAudio.pause();
        resetMusicUI('Musik dijeda');
      }
    });
  }

  document.querySelectorAll('.btn-preview-invitation').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var title = btn.getAttribute('data-title') || 'Sage Reverie';
      var badge = btn.getAttribute('data-badge') || 'WEBSITE UNDANGAN';
      var img = btn.getAttribute('data-img') || '../assets/img/cat_sage_reverie.jpg';
      var sound = btn.getAttribute('data-sound') || '';
      var note = btn.getAttribute('data-note') || '';

      var isNimantraProfile = String(title || '').trim().toLowerCase() === 'nimantra';
      if (modalThemeName) modalThemeName.textContent = title;
      if (modalBadge) modalBadge.textContent = badge;
      if (modalPhoneEyebrow) modalPhoneEyebrow.textContent = isNimantraProfile ? 'THE GROUP OF' : defaultPhoneEyebrow;
      if (modalTitle) modalTitle.textContent = isNimantraProfile ? 'NIMANTRA' : defaultPhoneTitle;
      if (modalPhoneDate) modalPhoneDate.textContent = isNimantraProfile ? 'Together in One Vision And Mission' : defaultPhoneDate;
      if (modalPhoneLocation) modalPhoneLocation.textContent = isNimantraProfile ? 'SMKN 1 GUNUNG PUTRI , Kab.Bogor' : defaultPhoneLocation;
      if (modalCoverImg) {
        modalCoverImg.onerror = function () {
          modalCoverImg.onerror = null;
          modalCoverImg.src = '../assets/img/cat_sage_reverie.jpg';
        };
        modalCoverImg.src = img;
      }
      currentSoundNote = isNimantraProfile ? 'Tumbuh Bersama, Sukses Bersama.' : note;
      if (musicStatus) musicStatus.textContent = currentSoundNote;

      if (previewAudio) {
        previewAudio.pause();
        previewAudio.currentTime = 0;
      }
      currentSoundUrl = sound ? new URL(sound, window.location.href).href : '';
      resetMusicUI();

      if (previewModal) {
        previewModal.classList.add('open');
        document.body.style.overflow = 'hidden';
      }
    });
  });

  function closeModal() {
    if (previewModal) {
      previewModal.classList.remove('open');
      document.body.style.overflow = '';
      if (previewAudio) {
        previewAudio.pause();
        previewAudio.currentTime = 0;
      }
      resetMusicUI();
    }
  }

  if (modalClose) modalClose.addEventListener('click', closeModal);
  if (previewModal) {
    previewModal.addEventListener('click', function (e) {
      if (e.target === previewModal) closeModal();
    });
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && previewModal && previewModal.classList.contains('open')) {
      closeModal();
    }
  });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
