<?php
/**
 * NIMANTRA STUDIO - Pesanan Ditugaskan (Mockup 19)
 * 19 / EDITOR - Pesanan ditugaskan
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'pesanan';
$page_title = 'Pesanan Ditugaskan';

$tab = $_GET['tab'] ?? 'semua';
$search = trim($_GET['q'] ?? '');
$jenis = $_GET['jenis'] ?? '';
$sort = $_GET['sort'] ?? 'terbaru'; // TASK 2: Default urutan pesanan terbaru di atas

$tasks = get_editor_orders_list($tab, $search, $jenis, $sort);

// Total counts for tabs (TASK 4: perbaikan fatal error array key undefined menggunakan null coalescing ??)
$all_tasks = get_editor_orders_list('semua');
$count_semua = count($all_tasks);
$count_revisi = count(array_filter($all_tasks, fn($t) => ($t['tab_kategori'] ?? '') === 'revisi'));
$count_proses = count(array_filter($all_tasks, fn($t) => ($t['tab_kategori'] ?? '') === 'proses'));
$count_produksi = count(array_filter($all_tasks, fn($t) => ($t['tab_kategori'] ?? '') === 'produksi'));

$flash = get_flash_message();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
  <!-- Breadcrumb / Page Meta Tag -->
  <div class="page-top-meta">19 / EDITOR · Pesanan ditugaskan</div>

  <!-- Page Header Row -->
  <div class="page-header-row">
    <div>
      <h1 class="page-title">Pesanan yang ditugaskan</h1>
      <p class="page-subtitle">8 pekerjaan untuk Rani Pratiwi · Tidak menampilkan pesanan editor lain.</p>
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="flash-alert <?= htmlspecialchars($flash['type']) ?>" style="background:#EDF3EC; border:1px solid #D8E3D6; padding:12px 18px; border-radius:8px; margin-bottom:20px; display:flex; justify-content:space-between;">
      <span><?= htmlspecialchars($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:bold;">&times;</button>
    </div>
  <?php endif; ?>

  <!-- Filter Tabs / Pills -->
  <div class="nav-pills-bar">
    <a href="pesanan.php?tab=semua" class="nav-pill-item <?= ($tab === 'semua') ? 'active' : '' ?>" data-tab="semua">
      Semua tugas (<?= $count_semua ?>)
    </a>
    <a href="pesanan.php?tab=revisi" class="nav-pill-item <?= ($tab === 'revisi') ? 'active' : '' ?>" data-tab="revisi">
      Perlu revisi (<?= $count_revisi ?>)
    </a>
    <a href="pesanan.php?tab=proses" class="nav-pill-item <?= ($tab === 'proses') ? 'active' : '' ?>" data-tab="proses">
      Dalam proses (<?= $count_proses ?>)
    </a>
    <a href="pesanan.php?tab=produksi" class="nav-pill-item <?= ($tab === 'produksi') ? 'active' : '' ?>" data-tab="produksi">
      Siap produksi (<?= $count_produksi ?>)
    </a>
  </div>

  <!-- Filter & Search Controls Bar -->
  <form method="GET" action="pesanan.php" class="filter-bar-grid">
    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
    
    <!-- Search Input -->
    <div class="filter-group">
      <label>Cari pekerjaan</label>
      <input type="text" name="q" id="taskSearchInput" class="filter-input" placeholder="ID pesanan atau nama pelanggan" value="<?= htmlspecialchars($search) ?>">
    </div>

    <!-- Product Type Dropdown -->
    <div class="filter-group">
      <label>Jenis pekerjaan</label>
      <select name="jenis" id="taskTypeSelect" class="filter-input" onchange="this.form.submit()">
        <option value="" <?= ($jenis === '') ? 'selected' : '' ?>>Digital & cetak ▾</option>
        <option value="digital" <?= ($jenis === 'digital') ? 'selected' : '' ?>>Semua Digital (Website, Video, Grafis)</option>
        <option value="cetak" <?= ($jenis === 'cetak') ? 'selected' : '' ?>>Semua Cetak (Premium & Biasa)</option>
      </select>
    </div>

    <!-- Sorting Dropdown -->
    <div class="filter-group">
      <label>Urutkan</label>
      <select name="sort" id="taskSortSelect" class="filter-input" onchange="this.form.submit()">
        <option value="deadline" <?= ($sort === 'deadline') ? 'selected' : '' ?>>Deadline terdekat ▾</option>
        <option value="terbaru" <?= ($sort === 'terbaru') ? 'selected' : '' ?>>Terbaru</option>
        <option value="prioritas" <?= ($sort === 'prioritas') ? 'selected' : '' ?>>Prioritas tertinggi</option>
      </select>
    </div>
  </form>

  <!-- Table Card: Daftar kerja Rani -->
  <div class="editor-table-card">
    <h2 class="card-title">Daftar kerja Rani</h2>

    <div class="table-responsive-wrap">
      <table class="editor-table">
        <thead>
          <tr>
            <th>PESANAN / PELANGGAN</th>
            <th>PRODUK</th>
            <th>DEADLINE</th>
            <th>PROGRES</th>
            <th>PRIORITAS</th>
            <th>AKSI</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tasks as $t): ?>
            <tr class="task-table-row" data-category="<?= htmlspecialchars($t['tab_kategori'] ?? 'semua') ?>" data-type="<?= strpos(strtolower($t['jenis_produk'] ?? ''), 'digital') !== false ? 'digital' : 'cetak' ?>">
              <td>
                <span class="task-id-tag"><?= htmlspecialchars($t['kode_singkat'] ?? '') ?></span>
                <span style="color:var(--ed-text-muted); margin:0 4px;">·</span>
                <span class="task-client-name" style="font-weight:500;"><?= htmlspecialchars($t['nama_mempelai'] ?? '') ?></span>
              </td>
              <td><?= htmlspecialchars($t['paket_nama'] ?? '') ?></td>
              <td><?= htmlspecialchars($t['deadline_draft'] ?? '') ?></td>
              <td>
                <span><?= htmlspecialchars($t['tahap_editor'] ?? '') ?> · <?= (int)($t['progres_persen'] ?? 0) ?>%</span>
              </td>
              <td>
                <span class="<?= (($t['prioritas'] ?? '') === 'Tinggi') ? 'badge-priority-tinggi' : 'badge-priority-normal' ?>">
                  <?= htmlspecialchars($t['prioritas'] ?? 'Normal') ?>
                </span>
              </td>
              <td>
                <?php
                  // Action link destination
                  $target_link = "workspace.php?id=" . ($t['id_pesanan'] ?? 1);
                  if (strpos(strtolower($t['jenis_produk'] ?? ''), 'cetak') !== false) {
                    $target_link = "antrean-cetak.php?id=" . ($t['id_pesanan'] ?? 1);
                  } elseif (strtolower($t['status_produksi'] ?? '') === 'siap terbit' || ($t['aksi_label'] ?? '') === 'Terbitkan ↗') {
                    $target_link = "workspace.php?id=" . ($t['id_pesanan'] ?? 1) . "&tab=terbit";
                  } elseif (($t['id_pesanan'] ?? 0) == 1 || ($t['aksi_label'] ?? '') === 'Buka pekerjaan ↗') {
                    $target_link = "revisi.php?id=" . ($t['id_pesanan'] ?? 1);
                  }
                ?>
                <a href="<?= $target_link ?>" class="action-link">
                  <?= htmlspecialchars($t['aksi_label'] ?? 'Buka pekerjaan ↗') ?>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="table-footer-meta" id="taskCountIndicator">
      Menampilkan <?= count($tasks) ?> dari <?= $count_semua ?> tugas · Semua ID berawalan NMT-2026.
    </div>
  </div>

  <!-- Bottom Card: Sorotan tugas · NMT-2026-0248 -->
  <div class="highlight-card">
    <h2 class="highlight-title">Sorotan tugas · NMT-2026-0248</h2>

    <div class="highlight-inner">
      <!-- Thumbnail -->
      <div class="highlight-thumb">
        <img src="../assets/img/cat_sage_reverie.jpg" alt="Sage Reverie">
      </div>

      <!-- Details -->
      <div class="highlight-details">
        <div>
          <span class="badge-revisi-alert">
            <span class="badge-dot badge-dot-orange"></span>
            Deadline hari ini · 15.00 WIB
          </span>
        </div>

        <div class="highlight-meta-row">
          <div><strong>Pelanggan:</strong> Nadia Amalia</div>
          <div><strong>Brief:</strong> Sage Reverie · Nadia & Farhan</div>
        </div>

        <!-- Stepper Progress Tracker -->
        <div class="stepper-container">
          <div class="stepper-line"></div>
          <div class="stepper-line-active" style="width: 48%;"></div>
          <div class="stepper-steps">
            <div class="step-node completed">✓ Brief</div>
            <div class="step-node completed">✓ Draft</div>
            <div class="step-node current">Revisi</div>
            <div class="step-node">Persetujuan</div>
            <div class="step-node">Terbit</div>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="ed-action-row" style="margin-top: 4px;">
          <a href="revisi.php?id=1" class="btn btn-primary" style="padding: 8px 18px;">
            Buka detail & revisi
          </a>
          <a href="workspace.php?id=1" class="btn btn-outline" style="padding: 8px 18px;">
            Workspace editor
          </a>
        </div>
      </div>
    </div>
  </div>

<?php include __DIR__ . '/includes/footer.php'; ?>
