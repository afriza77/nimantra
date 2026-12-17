<?php
/**
 * NIMANTRA STUDIO - Manajemen Semua Pesanan (Mockup 25)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();
$current_page = 'pesanan';
$page_title = 'Semua Pesanan';

// Filter parameters
$status_filter = $_GET['tab'] ?? 'semua';
$search = trim($_GET['search'] ?? '');
$produk_filter = $_GET['produk'] ?? '';
$bayar_filter = $_GET['bayar'] ?? '';
$editor_filter = $_GET['editor'] ?? '';

// Build query
$where = ["1=1"];
$params = [];

if ($status_filter === 'lunas') {
    $where[] = "o.status_pembayaran = 'Lunas' AND o.status_produksi != 'Selesai'";
} elseif ($status_filter === 'selesai') {
    $where[] = "o.status_produksi = 'Selesai'";
} elseif ($status_filter === 'verifikasi') {
    $where[] = "o.status_pembayaran = 'Perlu verifikasi'";
} elseif ($status_filter === 'belum_bayar') {
    $where[] = "o.status_pembayaran = 'Belum dibayar'";
}

if (!empty($search)) {
    $where[] = "(o.no_pesanan LIKE ? OR o.kode_singkat LIKE ? OR o.nama_pelanggan LIKE ? OR o.nama_mempelai LIKE ?)";
    $s = "%$search%";
    $params[] = $s; $params[] = $s; $params[] = $s; $params[] = $s;
}

if (!empty($produk_filter)) {
    $where[] = "o.kategori_produk = ?";
    $params[] = $produk_filter;
}

if (!empty($bayar_filter)) {
    $where[] = "o.status_pembayaran = ?";
    $params[] = $bayar_filter;
}

if (!empty($editor_filter)) {
    if ($editor_filter === 'unassigned') {
        $where[] = "o.id_editor IS NULL";
    } else {
        $where[] = "o.id_editor = ?";
        $params[] = (int)$editor_filter;
    }
}

$sql = "SELECT o.*, u.nama as nama_editor, d.nama_desain, d.gambar_desain,
        b.id_pembayaran, b.bukti_pembayaran, b.metode as pay_metode
        FROM pesanan o 
        LEFT JOIN users u ON o.id_editor = u.id_user 
        LEFT JOIN desain_undangan d ON o.id_desain = d.id_desain 
        LEFT JOIN pembayaran b ON b.id_pembayaran = (
            SELECT MAX(b2.id_pembayaran) FROM pembayaran b2 WHERE b2.id_pesanan = o.id_pesanan
        )
        WHERE " . implode(' AND ', $where) . " 
        ORDER BY o.id_pesanan DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Editors list for assignment dropdown + live active task counts
$editorsStmt = $pdo->query("SELECT u.id_user, u.nama,
    (SELECT COUNT(*) FROM pesanan p WHERE p.id_editor = u.id_user AND p.status_produksi != 'Selesai') AS tugas_aktif
    FROM users u WHERE u.role = 'editor' ORDER BY u.nama ASC");
$editors = $editorsStmt->fetchAll();

// Live tab counts dari database
$qOrdStats = $pdo->query("SELECT
    COUNT(*) AS cnt_semua,
    SUM(CASE WHEN status_pembayaran = 'Lunas' AND status_produksi != 'Selesai' THEN 1 ELSE 0 END) AS cnt_aktif_lunas,
    SUM(CASE WHEN status_produksi = 'Selesai' THEN 1 ELSE 0 END) AS cnt_selesai,
    SUM(CASE WHEN status_pembayaran = 'Perlu verifikasi' THEN 1 ELSE 0 END) AS cnt_verif,
    SUM(CASE WHEN status_pembayaran = 'Belum dibayar' THEN 1 ELSE 0 END) AS cnt_belum_bayar
    FROM pesanan");
$ordStats = $qOrdStats->fetch() ?: [];
$cnt_semua = (int)($ordStats['cnt_semua'] ?? 0);
$cnt_aktif_lunas = (int)($ordStats['cnt_aktif_lunas'] ?? 0);
$cnt_selesai = (int)($ordStats['cnt_selesai'] ?? 0);
$cnt_verif = (int)($ordStats['cnt_verif'] ?? 0);
$cnt_belum_bayar = (int)($ordStats['cnt_belum_bayar'] ?? 0);

// Default quick assign order (prioritaskan yang belum ditugaskan, atau terbaru)
$quickOrder = null;
foreach ($orders as $o) {
    if (empty($o['id_editor'])) {
        $quickOrder = $o;
        break;
    }
}
if (!$quickOrder && !empty($orders)) {
    $quickOrder = $orders[0];
}

$flash = get_flash_message();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
  <!-- Breadcrumb Code Tag -->
  <div class="page-top-meta">25 / ADMIN · Semua pesanan</div>

  <!-- Page Header -->
  <div class="page-header-row">
    <div>
      <h1 class="page-title">Manajemen semua pesanan</h1>
      <p class="page-subtitle">Pandangan global studio - Pembayaran dan proses produksi dipantau terpisah.</p>
    </div>
    <div>
      <a href="actions.php?action=export&type=pesanan" class="btn btn-primary btn-pill">
        Ekspor daftar <span style="font-size: 0.9em;">↓</span>
      </a>
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="flash-alert <?= htmlspecialchars($flash['type']) ?>">
      <span><?= htmlspecialchars($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:bold;">&times;</button>
    </div>
  <?php endif; ?>

  <!-- Filter Pills / Tabs -->
  <div class="nav-pills-bar">
    <a href="pesanan.php?tab=semua" class="nav-pill-item <?= ($status_filter === 'semua') ? 'active' : '' ?>">
      Semua (<?= $cnt_semua ?>)
    </a>
    <a href="pesanan.php?tab=lunas" class="nav-pill-item <?= ($status_filter === 'lunas') ? 'active' : '' ?>">
      Aktif lunas (<?= $cnt_aktif_lunas ?>)
    </a>
    <a href="pesanan.php?tab=selesai" class="nav-pill-item <?= ($status_filter === 'selesai') ? 'active' : '' ?>">
      Selesai (<?= $cnt_selesai ?>)
    </a>
    <a href="pesanan.php?tab=verifikasi" class="nav-pill-item <?= ($status_filter === 'verifikasi') ? 'active' : '' ?>">
      Perlu verifikasi (<?= $cnt_verif ?>)
    </a>
    <a href="pesanan.php?tab=belum_bayar" class="nav-pill-item <?= ($status_filter === 'belum_bayar') ? 'active' : '' ?>">
      Belum dibayar (<?= $cnt_belum_bayar ?>)
    </a>
  </div>

  <!-- Filters Row -->
  <form method="GET" action="pesanan.php" class="filter-bar" style="margin-bottom: 22px;">
    <input type="hidden" name="tab" value="<?= htmlspecialchars($status_filter) ?>">
    
    <div style="flex: 2; min-width: 200px;">
      <input type="text" name="search" class="form-control" placeholder="ID, pelanggan, desain" value="<?= htmlspecialchars($search) ?>" data-table-search="tableOrders">
    </div>

    <div style="flex: 1; min-width: 140px;">
      <select name="produk" class="form-select" onchange="this.form.submit()">
        <option value="">Digital & cetak</option>
        <option value="website" <?= ($produk_filter === 'website') ? 'selected' : '' ?>>Website</option>
        <option value="grafis" <?= ($produk_filter === 'grafis') ? 'selected' : '' ?>>Grafis</option>
        <option value="video" <?= ($produk_filter === 'video') ? 'selected' : '' ?>>Video Simple</option>
        <option value="cetak_premium" <?= ($produk_filter === 'cetak_premium') ? 'selected' : '' ?>>Cetak Premium</option>
        <option value="cetak_biasa" <?= ($produk_filter === 'cetak_biasa') ? 'selected' : '' ?>>Cetak Biasa</option>
      </select>
    </div>

    <div style="flex: 1; min-width: 140px;">
      <select name="bayar" class="form-select" onchange="this.form.submit()">
        <option value="">Semua status</option>
        <option value="Lunas" <?= ($bayar_filter === 'Lunas') ? 'selected' : '' ?>>Lunas</option>
        <option value="Perlu verifikasi" <?= ($bayar_filter === 'Perlu verifikasi') ? 'selected' : '' ?>>Perlu verifikasi</option>
        <option value="Belum dibayar" <?= ($bayar_filter === 'Belum dibayar') ? 'selected' : '' ?>>Belum dibayar</option>
      </select>
    </div>

    <div style="flex: 1; min-width: 140px;">
      <select name="editor" class="form-select" onchange="this.form.submit()">
        <option value="">Semua editor</option>
        <?php foreach ($editors as $ed): ?>
          <option value="<?= $ed['id_user'] ?>" <?= ($editor_filter == $ed['id_user']) ? 'selected' : '' ?>><?= htmlspecialchars($ed['nama']) ?></option>
        <?php endforeach; ?>
        <option value="unassigned" <?= ($editor_filter === 'unassigned') ? 'selected' : '' ?>>Belum ditugaskan</option>
      </select>
    </div>
  </form>

  <!-- Card: Semua Pesanan Studio -->
  <div class="card" style="margin-bottom: 24px;">
    <h2 class="card-title" style="margin-bottom: 18px;">Semua pesanan studio</h2>

    <div class="table-responsive">
      <table class="admin-table" id="tableOrders">
        <thead>
          <tr>
            <th>Pesanan / Pelanggan</th>
            <th>Jenis</th>
            <th>Pembayaran</th>
            <th>Produksi</th>
            <th>Editor</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($orders)): ?>
            <tr>
              <td colspan="6" style="text-align: center; padding: 28px; color: var(--adm-text-muted);">
                Tidak ada pesanan yang sesuai dengan filter.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($orders as $row): ?>
            <tr>
              <td>
                <div style="font-weight: 600; font-size: 0.88rem;"><?= htmlspecialchars($row['kode_singkat']) ?></div>
                <div class="td-secondary"><?= htmlspecialchars($row['nama_pelanggan']) ?></div>
              </td>
              <td><?= htmlspecialchars($row['jenis_produk']) ?></td>
              <td>
                <?php if ($row['status_pembayaran'] === 'Lunas'): ?>
                  <span style="color: #2F592E; font-weight: 500;">Lunas · <?= format_rupiah($row['total_harga']) ?></span>
                <?php elseif ($row['status_pembayaran'] === 'Perlu verifikasi'): ?>
                  <span style="color: #94621A; font-weight: 600;">Perlu verifikasi</span>
                  <?php if (!empty($row['bukti_pembayaran'])): ?>
                    <div class="td-secondary" style="color: #2F592E;">📎 Bukti masuk</div>
                  <?php endif; ?>
                <?php else: ?>
                  <span style="color: var(--adm-text-muted);">Belum dibayar</span>
                <?php endif; ?>
              </td>
              <td>
                <?php
                  $badgeCls = get_production_badge_class($row['status_produksi']);
                ?>
                <span class="badge-status <?= $badgeCls ?>"><?= htmlspecialchars($row['status_produksi']) ?></span>
              </td>
              <td>
                <?= htmlspecialchars($row['nama_editor'] ?? 'Belum ditugaskan') ?>
              </td>
              <td>
                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                  <?php if ($row['status_pembayaran'] === 'Perlu verifikasi'): ?>
                    <a href="pesanan-detail.php?id=<?= $row['id_pesanan'] ?>#verifikasiPembayaranCard" class="btn btn-primary btn-sm" style="padding: 3px 8px; font-size: 0.78rem;">
                      Verifikasi ↗
                    </a>
                  <?php elseif (empty($row['id_editor'])): ?>
                    <a href="pesanan-detail.php?id=<?= $row['id_pesanan'] ?>" class="btn btn-outline btn-sm" style="padding: 3px 8px; font-size: 0.78rem;">
                      Detail ↗
                    </a>
                  <?php else: ?>
                    <a href="pesanan-detail.php?id=<?= $row['id_pesanan'] ?>" class="btn btn-outline btn-sm" style="padding: 3px 8px; font-size: 0.78rem;">
                      Detail ↗
                    </a>
                  <?php endif; ?>
                  <?php if (empty($row['id_editor'])): ?>
                    <a href="#quickAssignBox" onclick="document.getElementById('quickAssignOrder').value='<?= $row['id_pesanan'] ?>'; document.getElementById('assignOrderCode').innerText='<?= htmlspecialchars($row['no_pesanan']) ?>'; document.getElementById('assignCust').innerText='<?= htmlspecialchars($row['nama_pelanggan']) ?>'; document.getElementById('assignProd').innerText='<?= htmlspecialchars($row['nama_desain'] ?? $row['jenis_produk']) ?>';" class="btn btn-outline btn-sm" style="padding: 3px 8px; font-size: 0.78rem;">
                      Tugaskan
                    </a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Table Footer / Pagination -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-top: 20px; font-size: 0.8rem; color: var(--adm-text-muted);">
      <div>Menampilkan <?= count($orders) ?> dari <?= $cnt_semua ?> pesanan · ID lengkap NMT-2026-xxxx</div>
    </div>
  </div>

  <!-- Row: Penugasan Cepat & Aturan Operasional -->
  <div class="grid-2-cols" id="quickAssignBox">
    <!-- Penugasan Cepat -->
    <div class="card" style="margin-bottom: 0;">
      <h2 class="card-title" style="margin-bottom: 14px;">Penugasan cepat · <span id="assignOrderCode"><?= htmlspecialchars($quickOrder['no_pesanan'] ?? '-') ?></span></h2>

      <form action="actions.php?action=assign_editor" method="POST">
        <input type="hidden" name="id_pesanan" id="quickAssignOrder" value="<?= (int)($quickOrder['id_pesanan'] ?? 0) ?>">
        <input type="hidden" name="redirect" value="pesanan.php">

        <div style="margin-bottom: 12px; font-size: 0.86rem;">
          <span style="color: var(--adm-text-muted);">Pelanggan:</span> <strong id="assignCust"><?= htmlspecialchars($quickOrder['nama_pelanggan'] ?? '-') ?></strong>
        </div>
        <div style="margin-bottom: 16px; font-size: 0.86rem;">
          <span style="color: var(--adm-text-muted);">Produk:</span> <strong id="assignProd"><?= htmlspecialchars(($quickOrder['nama_desain'] ?? '') ? $quickOrder['nama_desain'] . ' · ' . $quickOrder['jenis_produk'] : ($quickOrder['jenis_produk'] ?? '-')) ?></strong>
        </div>

        <div class="form-group">
          <label class="form-label">Pilih editor</label>
          <select name="id_editor" class="form-select" required>
            <?php foreach ($editors as $ed): ?>
              <option value="<?= (int)$ed['id_user'] ?>" <?= (!empty($quickOrder['id_editor']) && (int)$quickOrder['id_editor'] === (int)$ed['id_user']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($ed['nama']) ?> · <?= (int)$ed['tugas_aktif'] ?> tugas aktif
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Deadline</label>
          <input type="text" name="deadline_draft" class="form-control" value="<?= htmlspecialchars($quickOrder['deadline_draft'] ?? '3 hari kerja') ?>" required>
        </div>

        <button type="submit" class="btn btn-primary" style="margin-top: 8px;">
          Simpan penugasan
        </button>
      </form>
    </div>

    <!-- Aturan Operasional -->
    <div class="card" style="margin-bottom: 0; display: flex; flex-direction: column;">
      <h2 class="card-title" style="margin-bottom: 14px;">Aturan operasional</h2>

      <!-- Notice Box -->
      <div style="background-color: #EDF3EC; border-radius: var(--adm-radius-sm); padding: 14px 16px; margin-bottom: 16px;">
        <div style="font-weight: 600; font-size: 0.84rem; color: #2F592E; margin-bottom: 4px;">
          Pembayaran belum terverifikasi
        </div>
        <div style="font-size: 0.8rem; color: #435B42; line-height: 1.4;">
          Penugasan persiapan dapat dibuat, tetapi produksi hanya dimulai setelah pembayaran dinyatakan lunas.
        </div>
      </div>

      <div style="font-size: 0.82rem; color: var(--adm-text-muted); line-height: 1.5; flex: 1;">
        Perubahan editor dan deadline tercatat pada linimasa pesanan. Editor hanya melihat pekerjaan yang ditugaskan kepadanya.
      </div>

      <div style="margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--adm-border-subtle);">
        <a href="index.php" style="color: var(--adm-primary); font-size: 0.82rem; font-weight: 500; text-decoration: underline;">
          Lihat beban kerja tim ↗
        </a>
      </div>
    </div>
  </div>

  <div style="margin-top: 40px; text-align: center; font-size: 0.76rem; color: var(--adm-text-muted);">
    nimantra studio · Data contoh · nimantrastudio12@gmail.com
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
