<?php
/**
 * NIMANTRA STUDIO - Pengguna, Ulasan & Pengaturan (Mockup 30)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();
$current_page = 'pengguna';
$page_title = 'Pengguna, Ulasan & Pengaturan';

$active_tab = $_GET['tab'] ?? 'pengguna'; // 'pengguna', 'ulasan', 'akun'

if (isset($_GET['switch'])) {
    $_SESSION['admin_active_account'] = $_GET['switch'] === 'pribadi' ? 'pribadi' : 'utama';
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'active' => $_SESSION['admin_active_account']]);
        exit;
    }
    set_flash_message('success', '✓ Berhasil beralih akun.');
    header('Location: pengguna.php?tab=akun');
    exit;
}
$admin_active = $_SESSION['admin_active_account'] ?? 'utama';

// Fetch users
$role_filter = $_GET['role'] ?? '';
$whereU = ["1=1"];
$paramsU = [];
if (!empty($role_filter)) {
    $whereU[] = "role = ?";
    $paramsU[] = $role_filter;
}
$stmtUsers = $pdo->prepare("SELECT * FROM users WHERE " . implode(' AND ', $whereU) . " ORDER BY FIELD(role, 'admin', 'editor', 'user'), id_user ASC");
$stmtUsers->execute($paramsU);
$users = $stmtUsers->fetchAll();

// List of all editors for permission management
$editors = array_values(array_filter($users, fn($u) => $u['role'] === 'editor'));
$selectedEditor = !empty($editors) ? $editors[0] : null;

// Fetch reviews (live dari database, terbaru di atas setelah yang menunggu)
$stmtRev = $pdo->query("SELECT u.*, p.nama_mempelai, p.paket_nama 
                        FROM ulasan u 
                        LEFT JOIN pesanan p ON u.id_pesanan = p.id_pesanan 
                        ORDER BY FIELD(u.status, 'menunggu', 'dipublikasikan', 'disembunyikan', 'draft'), u.id_ulasan DESC");
$reviews = $stmtRev->fetchAll();

$rev_counts = [
    'menunggu' => 0,
    'dipublikasikan' => 0,
    'disembunyikan' => 0,
    'draft' => 0
];
foreach ($reviews as $r) {
    $st = strtolower($r['status'] ?? 'menunggu');
    if (isset($rev_counts[$st])) {
        $rev_counts[$st]++;
    }
}

$rev_per_page = 3;
$rev_total = count($reviews);
$rev_total_pages = max(1, (int)ceil($rev_total / $rev_per_page));
$rev_page = max(1, min($rev_total_pages, (int)($_GET['page'] ?? 1)));
$reviews_paged = array_slice($reviews, ($rev_page - 1) * $rev_per_page, $rev_per_page);

// Admin profile
$stmtAdmin = $pdo->query("SELECT * FROM users WHERE id_user = 1 LIMIT 1");
$adminProfile = $stmtAdmin->fetch();

$flash = get_flash_message();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
  <!-- Breadcrumb Code Tag -->
  <div class="page-top-meta">30 / ADMIN · Pengguna & pengaturan</div>

  <!-- Page Header -->
  <div class="page-header-row">
    <div>
      <h1 class="page-title">Pengguna, ulasan & pengaturan</h1>
      <p class="page-subtitle">Kelola akses studio dengan hati-hati, rawat percakapan, dan jaga akun Anda.</p>
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="flash-alert <?= htmlspecialchars($flash['type']) ?>">
      <span><?= htmlspecialchars($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:bold;">&times;</button>
    </div>
  <?php endif; ?>

  <!-- Top Navigation Tabs -->
  <div class="nav-pills-bar" style="margin-bottom: 28px;">
    <a href="pengguna.php?tab=pengguna" class="nav-pill-item <?= ($active_tab === 'pengguna') ? 'active' : '' ?>">
      Pengguna & akses
    </a>
    <a href="pengguna.php?tab=ulasan" class="nav-pill-item <?= ($active_tab === 'ulasan') ? 'active' : '' ?>">
      Moderasi ulasan
    </a>
    <a href="pengguna.php?tab=akun" class="nav-pill-item <?= ($active_tab === 'akun') ? 'active' : '' ?>">
      Akun saya
    </a>
  </div>

  <!-- ========================================================
       TAB 1: PENGGUNA & AKSES TIM
       ======================================================== -->
  <?php if ($active_tab === 'pengguna'): ?>
  <div class="admin-tab-pane" id="pane-pengguna">
    <div class="card" style="margin-bottom: 24px;">
      <div style="font-size: 0.72rem; letter-spacing: 0.08em; color: var(--adm-text-muted); text-transform: uppercase;">01 / MANAJEMEN AKSES</div>
      <div class="card-header-flex" style="margin-top: 4px; margin-bottom: 18px;">
        <h2 class="card-title">Pengguna & akses tim</h2>
        <button type="button" class="btn btn-primary btn-sm" onclick="openUndangModal()">
          + Undang editor
        </button>
      </div>

      <!-- Filters -->
      <form method="GET" action="pengguna.php" class="filter-bar" style="margin-bottom: 18px;">
        <input type="hidden" name="tab" value="pengguna">
        <div style="flex: 2; min-width: 220px;">
          <input type="text" name="search" class="form-control" placeholder="Pengguna dan anggota tim" data-table-search="tableUsers">
        </div>
        <div style="flex: 1; min-width: 160px;">
          <select name="role" class="form-select" onchange="this.form.submit()">
            <option value="">Semua peran ▾</option>
            <option value="admin" <?= ($role_filter === 'admin') ? 'selected' : '' ?>>Admin</option>
            <option value="editor" <?= ($role_filter === 'editor') ? 'selected' : '' ?>>Editor</option>
            <option value="user" <?= ($role_filter === 'user') ? 'selected' : '' ?>>Pengguna</option>
          </select>
        </div>
      </form>

      <!-- Users Table -->
      <div class="table-responsive">
        <table class="admin-table" id="tableUsers">
          <thead>
            <tr>
              <th>Nama / Username</th>
              <th>Email</th>
              <th>Peran</th>
              <th>Status</th>
              <th>Aktivitas</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
              <td>
                <div style="font-weight: 600; font-size: 0.88rem;"><?= htmlspecialchars($u['nama']) ?></div>
                <div class="td-secondary">@<?= htmlspecialchars($u['username']) ?></div>
              </td>
              <td><?= htmlspecialchars($u['email']) ?></td>
              <td>
                <?php
                  $roleLabel = ucfirst($u['role']);
                  if ($u['role'] === 'user') $roleLabel = 'Pengguna';
                  echo htmlspecialchars($roleLabel);
                ?>
                <?php if ($u['role'] === 'editor' && !empty($u['hak_akses_editor'])): ?>
                  <div style="font-size: 0.72rem; color: #2E5B35; font-weight: 500; margin-top: 3px;" title="Hak akses aktif di database">
                    🔑 <?= htmlspecialchars($u['hak_akses_editor']) ?>
                  </div>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($u['id_user'] == 1): ?>
                  <span style="color: var(--adm-primary); font-weight: 500;">Aktif · Anda</span>
                <?php else: ?>
                  <span style="color: var(--adm-primary); font-weight: 500;">Aktif</span>
                <?php endif; ?>
              </td>
              <td style="font-size: 0.8rem; color: var(--adm-text-muted);">
                <?= htmlspecialchars($u['aktivitas_terakhir'] ?? 'Saat ini') ?>
              </td>
              <td>
                <?php if ($u['id_user'] == 1): ?>
                  <a href="pengguna.php?tab=akun" class="btn btn-outline btn-sm" style="font-size: 0.78rem; padding: 3px 8px;">Akun saya</a>
                <?php elseif ($u['role'] === 'editor'): ?>
                  <button type="button" class="btn btn-outline btn-sm" style="font-size: 0.78rem; padding: 3px 8px;" onclick='openAksesModal(<?= htmlspecialchars(json_encode($u), ENT_QUOTES, "UTF-8") ?>)'>
                    Kelola akses
                  </button>
                <?php else: ?>
                  <button type="button" class="btn btn-outline btn-sm" style="font-size: 0.78rem; padding: 3px 8px;" onclick='openDetailModal(<?= htmlspecialchars(json_encode($u), ENT_QUOTES, "UTF-8") ?>)'>
                    Detail ↗
                  </button>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Sub-card: Hak Akses Editor (Interaktif & tersimpan ke DB) -->
    <div class="card" id="editorAccessCard" style="margin-bottom: 24px;">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; flex-wrap: wrap; gap: 10px;">
        <h3 class="card-title" id="cardEditorTitle" style="font-size: 1.25rem; margin-bottom: 0;">
          <?= htmlspecialchars($selectedEditor['nama'] ?? 'Rani Pratiwi') ?> · Hak akses editor
        </h3>
        <?php if (!empty($editors)): ?>
          <div style="display: flex; align-items: center; gap: 8px;">
            <span style="font-size: 0.8rem; color: var(--adm-text-muted);">Pilih editor:</span>
            <select id="selectCardEditor" class="form-select" style="padding: 4px 8px; min-width: 160px;" onchange="switchCardEditor(this.value)">
              <?php foreach ($editors as $ed): ?>
                <option value="<?= $ed['id_user'] ?>" <?= ($selectedEditor && $selectedEditor['id_user'] == $ed['id_user']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($ed['nama']) ?> (@<?= htmlspecialchars($ed['username']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>
      </div>

      <form action="actions.php?action=save_editor_access" method="POST">
        <input type="hidden" name="id_editor" id="cardEditorId" value="<?= (int)($selectedEditor['id_user'] ?? 2) ?>">
        <input type="hidden" name="redirect" value="pengguna.php?tab=pengguna">

        <div style="display: flex; flex-direction: column; gap: 10px; font-size: 0.84rem; margin-bottom: 16px;">
          <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
            <input type="checkbox" name="hak_akses[]" value="Pekerjaan ditugaskan, workspace, produksi cetak" id="cardCheck1" <?= (stripos($selectedEditor['hak_akses_editor'] ?? '', 'Pekerjaan') !== false || empty($selectedEditor['hak_akses_editor'])) ? 'checked' : '' ?> style="accent-color: var(--adm-primary);">
            <span>Pekerjaan ditugaskan, workspace, produksi cetak</span>
          </label>
          <label style="display: flex; align-items: center; gap: 8px; cursor: not-allowed; opacity: 0.55;" title="Hak akses laporan keuangan hanya untuk Admin dan tidak dapat dikelola untuk Editor">
            <input type="checkbox" id="cardCheck2" disabled style="accent-color: var(--adm-primary); cursor: not-allowed;">
            <span>Laporan keuangan, pengguna, dan penugasan global <em style="font-size: 0.74rem; color: var(--adm-text-muted);">(Khusus Admin · Terkunci)</em></span>
          </label>
          <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
            <input type="checkbox" name="hak_akses[]" value="Video studio & multimedia" id="cardCheck3" <?= (stripos($selectedEditor['hak_akses_editor'] ?? '', 'video') !== false) ? 'checked' : '' ?> style="accent-color: var(--adm-primary);">
            <span>Video studio &amp; multimedia</span>
          </label>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
          <div style="font-size: 0.76rem; color: var(--adm-text-muted);">
            Perubahan peran memerlukan konfirmasi admin dan tercatat dalam log akses. Pengguna tidak dapat meningkatkan perannya sendiri.
          </div>
          <button type="submit" class="btn btn-outline btn-sm">
            Simpan perubahan akses
          </button>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <!-- ========================================================
       TAB 2: MODERASI ULASAN
       ======================================================== -->
  <?php if ($active_tab === 'ulasan'): ?>
  <div class="admin-tab-pane" id="pane-ulasan">
    <div style="font-size: 0.72rem; letter-spacing: 0.08em; color: var(--adm-text-muted); text-transform: uppercase; margin-bottom: 8px;">02 / SUARA PELANGGAN</div>
    <h2 class="page-title" style="font-size: 1.7rem; margin-bottom: 20px;">Moderasi ulasan</h2>

    <div class="grid-2-cols">
      <!-- Left: Review Item Card -->
      <div>
        <?php if (empty($reviews)): ?>
          <div class="card" style="text-align: center; color: var(--adm-text-muted); padding: 32px;">
            Belum ada ulasan pelanggan di database.
          </div>
        <?php else: ?>
        <?php foreach ($reviews_paged as $rev): ?>
        <?php
          $revStatus = strtolower($rev['status'] ?? 'menunggu');
          $badgeClass = ($revStatus === 'dipublikasikan') ? 'badge-success' : (($revStatus === 'menunggu') ? 'badge-warning' : 'badge-muted');
          $badgeText = ($revStatus === 'menunggu') ? 'Menunggu moderasi' : (($revStatus === 'draft') ? 'Draft pelanggan' : ucfirst($revStatus));
        ?>
        <div class="card" style="margin-bottom: 20px;">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
            <div style="font-weight: 600; font-size: 0.95rem;">
              <?= htmlspecialchars($rev['nama_pelanggan']) ?> · <?= htmlspecialchars($rev['nama_desain']) ?>
            </div>
            <span class="badge-status <?= $badgeClass ?>">
              ● <?= htmlspecialchars($badgeText) ?>
            </span>
          </div>

          <!-- Stars -->
          <div style="margin-bottom: 8px;">
            <?= render_star_rating((int)$rev['rating']) ?>
          </div>

          <!-- Comment -->
          <div style="font-size: 0.88rem; color: var(--adm-text-body); font-style: italic; line-height: 1.5; margin-bottom: 8px;">
            "<?= htmlspecialchars($rev['komentar']) ?>"
          </div>

          <?php if (!empty($rev['foto_ulasan'])): ?>
            <div style="margin-bottom: 10px;">
              <img src="../assets/img/<?= htmlspecialchars($rev['foto_ulasan']) ?>" alt="Foto ulasan pelanggan" style="max-width: 110px; border-radius: 6px; border: 1px solid var(--adm-border-subtle);">
            </div>
          <?php endif; ?>

          <div style="font-size: 0.76rem; color: var(--adm-text-muted); margin-bottom: 16px;">
            <?= htmlspecialchars($rev['tgl_ulasan']) ?> · Pesanan <?= htmlspecialchars($rev['kode_pesanan']) ?> · <?= !empty($rev['is_verified']) ? 'Pembelian terverifikasi' : 'Belum terverifikasi' ?><?= (isset($rev['tampilkan_nama']) && (int)$rev['tampilkan_nama'] === 0) ? ' · Nama disamarkan di publik' : '' ?>
          </div>

          <!-- Studio Reply Form -->
          <form action="actions.php?action=moderate_review" method="POST">
            <input type="hidden" name="id_ulasan" value="<?= $rev['id_ulasan'] ?>">
            <input type="hidden" name="page" value="<?= $rev_page ?>">

            <div class="form-group">
              <label class="form-label">Balasan studio:</label>
              <textarea name="balasan_studio" class="form-textarea" rows="2" placeholder="Tulis tanggapan studio yang hangat..."><?= htmlspecialchars($rev['balasan_studio'] ?? '') ?></textarea>
            </div>

            <div class="adm-action-row" style="margin-top: 10px;">
              <button type="submit" name="review_status" value="dipublikasikan" class="btn btn-primary btn-sm">
                Publikasikan & balas
              </button>
              <button type="submit" name="review_status" value="disembunyikan" class="btn btn-outline btn-sm">
                Sembunyikan
              </button>
            </div>
          </form>
        </div>
        <?php endforeach; ?>

        <?php
          $rev_page_items = [];
          if ($rev_total_pages <= 7) {
              $rev_page_items = range(1, $rev_total_pages);
          } else {
              $rev_page_items[] = 1;
              if ($rev_page > 3) $rev_page_items[] = '...';
              for ($pi = max(2, $rev_page - 1); $pi <= min($rev_total_pages - 1, $rev_page + 1); $pi++) {
                  $rev_page_items[] = $pi;
              }
              if ($rev_page < $rev_total_pages - 2) $rev_page_items[] = '...';
              $rev_page_items[] = $rev_total_pages;
          }
        ?>
        <div class="rating-pagination-wrap">
          <nav class="rating-pagination" aria-label="Navigasi halaman ulasan admin">
            <a href="pengguna.php?tab=ulasan&amp;page=<?= max(1, $rev_page - 1) ?>" class="rating-page-btn nav-arrow <?= ($rev_page <= 1) ? 'disabled' : '' ?>" aria-label="Halaman sebelumnya">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>
            </a>
            <?php foreach ($rev_page_items as $pItem): ?>
              <?php if ($pItem === '...'): ?>
                <span class="rating-page-ellipsis">&hellip;</span>
              <?php else: ?>
                <a href="pengguna.php?tab=ulasan&amp;page=<?= (int)$pItem ?>" class="rating-page-btn <?= ($pItem === $rev_page) ? 'active' : '' ?>" <?= ($pItem === $rev_page) ? 'aria-current="page"' : '' ?>><?= (int)$pItem ?></a>
              <?php endif; ?>
            <?php endforeach; ?>
            <a href="pengguna.php?tab=ulasan&amp;page=<?= min($rev_total_pages, $rev_page + 1) ?>" class="rating-page-btn nav-arrow <?= ($rev_page >= $rev_total_pages) ? 'disabled' : '' ?>" aria-label="Halaman berikutnya">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </a>
          </nav>
          <div class="rating-pagination-meta">
            Halaman <?= $rev_page ?> dari <?= $rev_total_pages ?> · <?= $rev_total ?> total ulasan
          </div>
        </div>
        <?php endif; ?>
      </div>

      <!-- Right: Jaga Ruang yang Hangat -->
      <div>
        <div class="card" style="margin-bottom: 20px;">
          <h2 class="card-title" style="margin-bottom: 10px;">Jaga ruang yang hangat.</h2>
          <div style="font-size: 0.84rem; color: var(--adm-text-body); line-height: 1.5; margin-bottom: 18px;">
            Ulasan jujur tetap ditampilkan. Sembunyikan hanya spam, data pribadi, atau konten yang melanggar kebijakan. Ulasan yang dipublikasikan tampil otomatis di halaman utama dengan navigasi halaman.
          </div>

          <div style="display: flex; flex-direction: column; gap: 8px; font-size: 0.84rem;">
            <div style="display: flex; justify-content: space-between; padding-bottom: 6px; border-bottom: 1px solid var(--adm-border-subtle);">
              <span style="color: var(--adm-text-muted);">Menunggu:</span>
              <strong><?= (int)$rev_counts['menunggu'] ?> ulasan</strong>
            </div>
            <div style="display: flex; justify-content: space-between; padding-bottom: 6px; border-bottom: 1px solid var(--adm-border-subtle);">
              <span style="color: var(--adm-text-muted);">Dipublikasikan:</span>
              <strong style="color: #2F592E;"><?= (int)$rev_counts['dipublikasikan'] ?> ulasan</strong>
            </div>
            <div style="display: flex; justify-content: space-between; padding-bottom: 6px; border-bottom: 1px solid var(--adm-border-subtle);">
              <span style="color: var(--adm-text-muted);">Disembunyikan:</span>
              <strong style="color: #9C3828;"><?= (int)$rev_counts['disembunyikan'] ?> ulasan</strong>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--adm-text-muted);">Draft pelanggan:</span>
              <strong style="color: var(--adm-text-muted);"><?= (int)$rev_counts['draft'] ?> ulasan</strong>
            </div>
          </div>

          <div style="margin-top: 16px; padding-top: 12px; border-top: 1px solid var(--adm-border-subtle); font-size: 0.78rem;">
            <a href="../index.html#cerita-mereka" target="_blank" style="color: var(--adm-primary); font-weight: 500; text-decoration: underline;">
              Lihat tampilan di halaman utama ↗
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- ========================================================
       TAB 3: AKUN & KEAMANAN SAYA
       ======================================================== -->
  <?php if ($active_tab === 'akun'): ?>
  <div class="admin-tab-pane" id="pane-akun">
    <div style="display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: 10px; margin-bottom: 16px;">
      <div>
        <div style="font-size: 0.72rem; letter-spacing: 0.08em; color: var(--adm-text-muted); text-transform: uppercase;">03 / Akun & keamanan saya</div>
        <h2 class="page-title" style="font-size: 1.7rem; margin-top: 2px;">Akun & keamanan saya</h2>
      </div>
      <div style="font-size: 0.82rem; color: var(--adm-primary); font-weight: 500;">
        ● Alya Salsabila · Admin
      </div>
    </div>

    <div class="grid-2-cols">
      <!-- Left Column: Forms -->
      <div>
        <!-- Informasi Pribadi -->
        <div class="card" style="margin-bottom: 24px;">
          <h3 class="card-title" style="font-size: 1.35rem; margin-bottom: 16px;">Informasi pribadi</h3>

          <form action="actions.php?action=update_profile" method="POST">
            <div class="adm-grid-2" style="margin-bottom: 12px;">
              <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Nama</label>
                <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($adminProfile['nama'] ?? 'Alya Salsabila') ?>" required>
              </div>
              <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($adminProfile['username'] ?? 'alya.admin') ?>" required>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label">Nomor WhatsApp</label>
              <input type="text" name="no_whatsapp" class="form-control" value="<?= htmlspecialchars($adminProfile['no_whatsapp'] ?? '081928719607') ?>" required>
            </div>

            <div class="form-group">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($adminProfile['email'] ?? 'alya@nimantra.studio') ?>" required>
            </div>

            <div style="margin-bottom: 18px; font-size: 0.84rem; display: flex; align-items: center; gap: 8px;">
              <span style="color: var(--adm-text-muted);">Akun Google:</span>
              <span style="color: #2F592E; font-weight: 500;">Terhubung ✓</span>
            </div>

            <button type="submit" class="btn btn-primary">
              Simpan perubahan
            </button>
          </form>
        </div>

        <!-- Ubah Password -->
        <div class="card" style="margin-bottom: 24px;">
          <h3 class="card-title" style="font-size: 1.35rem; margin-bottom: 16px;">Ubah password</h3>

          <form onsubmit="event.preventDefault(); showAdminToast('✓ Password berhasil diperbarui dengan aman!');">
            <div class="form-group">
              <label class="form-label">Password saat ini</label>
              <div style="position: relative; display: flex; align-items: center;">
                <input type="password" class="form-control" value="secretadmin123" required style="width: 100%; padding-right: 48px;">
                <button type="button" class="adm-pw-toggle-btn" onclick="togglePasswordVisibility(this)" title="Lihat/Sembunyikan password" aria-label="Lihat atau sembunyikan password">
                  <svg class="eye-open" style="width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                  <svg class="eye-closed" style="display: none; width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                </button>
              </div>
            </div>

            <div class="adm-grid-2" style="margin-bottom: 12px;">
              <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Password baru</label>
                <div style="position: relative; display: flex; align-items: center;">
                  <input type="password" class="form-control" placeholder="••••••••••••" required style="width: 100%; padding-right: 48px;">
                  <button type="button" class="adm-pw-toggle-btn" onclick="togglePasswordVisibility(this)" title="Lihat/Sembunyikan password" aria-label="Lihat atau sembunyikan password">
                    <svg class="eye-open" style="width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    <svg class="eye-closed" style="display: none; width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                  </button>
                </div>
              </div>
              <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Konfirmasi password baru</label>
                <div style="position: relative; display: flex; align-items: center;">
                  <input type="password" class="form-control" placeholder="••••••••••••" required style="width: 100%; padding-right: 48px;">
                  <button type="button" class="adm-pw-toggle-btn" onclick="togglePasswordVisibility(this)" title="Lihat/Sembunyikan password" aria-label="Lihat atau sembunyikan password">
                    <svg class="eye-open" style="width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    <svg class="eye-closed" style="display: none; width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                  </button>
                </div>
              </div>
            </div>

            <div style="font-size: 0.74rem; color: var(--adm-text-muted); margin-bottom: 16px;">
              Minimal 8 karakter dengan huruf besar, huruf kecil, dan angka.
            </div>

            <button type="submit" class="btn btn-outline">
              Perbarui password
            </button>
          </form>
        </div>
      </div>

      <!-- Right Column: Beralih Akun & Notifikasi -->
      <div>
        <!-- Beralih Akun -->
        <div class="card" style="margin-bottom: 24px;">
          <h3 class="card-title" style="font-size: 1.35rem; margin-bottom: 6px;">Beralih akun</h3>
          <div style="font-size: 0.76rem; color: var(--adm-text-muted); margin-bottom: 16px;">
            Satu akun utama + satu akun tambahan. Maksimal dua akun.
          </div>

          <div id="wrapperAdminAkunUtama">
            <?php if ($admin_active === 'utama'): ?>
              <!-- Akun Utama Active -->
              <div style="background-color: #E2E9DF; border-radius: var(--adm-radius-sm); padding: 12px 14px; margin-bottom: 12px;">
                <div style="font-weight: 600; font-size: 0.88rem; color: #2F592E;">Alya Salsabila · Utama</div>
                <div style="font-size: 0.76rem; color: #435B42; margin-top: 2px;">● Sedang digunakan</div>
              </div>
            <?php else: ?>
              <!-- Akun Utama Inactive -->
              <div style="border: 1px solid var(--adm-border-subtle); border-radius: var(--adm-radius-sm); padding: 12px 14px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 10px;">
                  <div style="width: 28px; height: 28px; border-radius: 50%; background-color: #FAF6EE; display: flex; align-items: center; justify-content: center; color: var(--adm-text-muted); flex-shrink: 0;">⚙️</div>
                  <div>
                    <div style="font-weight: 600; font-size: 0.86rem; color: var(--adm-text-main);">Alya Salsabila</div>
                    <div style="font-size: 0.74rem; color: var(--adm-text-muted);">Akun utama · Tidak aktif</div>
                  </div>
                </div>
                <button type="button" class="btn btn-outline btn-sm" onclick="switchAdminAccount('utama')">
                  Beralih
                </button>
              </div>
            <?php endif; ?>
          </div>

          <div id="wrapperAdminAkunPribadi">
            <?php if ($admin_active === 'pribadi'): ?>
              <!-- Akun Pribadi Active -->
              <div style="background-color: #E2E9DF; border-radius: var(--adm-radius-sm); padding: 12px 14px; margin-bottom: 16px;">
                <div style="font-weight: 600; font-size: 0.88rem; color: #2F592E;">Akun pribadi · Tambahan</div>
                <div style="font-size: 0.76rem; color: #435B42; margin-top: 2px;">● Sedang digunakan</div>
              </div>
            <?php else: ?>
              <!-- Akun Pribadi Inactive -->
              <div style="border: 1px solid var(--adm-border-subtle); border-radius: var(--adm-radius-sm); padding: 12px 14px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 10px;">
                  <div style="width: 28px; height: 28px; border-radius: 50%; background-color: #FAF6EE; display: flex; align-items: center; justify-content: center; color: var(--adm-text-muted); flex-shrink: 0;">👤</div>
                  <div>
                    <div style="font-weight: 500; font-size: 0.86rem;">Akun pribadi</div>
                    <div style="font-size: 0.74rem; color: var(--adm-text-muted);">Akun tambahan · Tidak aktif</div>
                  </div>
                </div>
                <button type="button" class="btn btn-outline btn-sm" onclick="switchAdminAccount('pribadi')">
                  Beralih
                </button>
              </div>
            <?php endif; ?>
          </div>

          <button type="button" class="btn btn-outline btn-sm" style="width: 100%;" onclick="showAdminToast('Fitur multi-akun studio segera hadir.');">
            + Tambah akun
          </button>
        </div>

        <!-- Notifikasi & Keamanan -->
        <div class="card" style="margin-bottom: 24px;">
          <h3 class="card-title" style="font-size: 1.35rem; margin-bottom: 14px;">Notifikasi & keamanan</h3>

          <div style="display: flex; flex-direction: column; gap: 10px; font-size: 0.84rem; margin-bottom: 18px;">
            <div style="display: flex; justify-content: space-between;">
              <span>Notifikasi WhatsApp</span>
              <span style="color: #2F592E; font-weight: 500;">Aktif ●</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span>Notifikasi email</span>
              <span style="color: #2F592E; font-weight: 500;">Aktif ●</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span>Verifikasi dua langkah</span>
              <span style="color: #2F592E; font-weight: 500;">Aktif ●</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span>Sesi perangkat</span>
              <span id="adminSesiPerangkat" style="color: var(--adm-text-muted);"><?= ($admin_active === 'pribadi') ? '1 perangkat' : '2 perangkat' ?></span>
            </div>
          </div>

          <button type="button" class="btn btn-outline btn-sm" style="width: 100%;" onclick="showAdminToast('Sesi aktif: Windows PC (Bogor), iPhone 13 (Jakarta)');">
            Kelola sesi perangkat
          </button>
        </div>
      </div>
    </div>

    <!-- Bottom Sticky Bar -->
    <div class="adm-settings-bar">
      <div style="font-size: 0.82rem; color: var(--adm-text-body);">
        Perubahan akun tidak mengubah hak akses Anda.
      </div>
      <button type="button" class="btn btn-primary btn-sm" onclick="showAdminToast('✓ Pengaturan akun tersimpan dengan aman.');">
        Simpan pengaturan
      </button>
    </div>
  </div>
  <?php endif; ?>

  <div style="margin-top: 40px; text-align: center; font-size: 0.76rem; color: var(--adm-text-muted);">
    nimantra studio · Data contoh · nimantrastudio12@gmail.com
  </div>
</main>

<!-- ========================================================
     MODAL 1: UNDANG EDITOR BARU
     ======================================================== -->
<div class="admin-modal-overlay" id="modalUndangEditor">
  <div class="admin-modal-card">
    <div class="admin-modal-header">
      <h3 class="admin-modal-title">+ Tambah Editor Baru</h3>
      <button type="button" class="admin-modal-close" onclick="closeAdminModals()" aria-label="Tutup modal tambah editor">&times;</button>
    </div>
    <form action="actions.php?action=invite_editor" method="POST">
      <div style="font-size: 0.84rem; color: var(--adm-text-muted); margin-bottom: 16px;">
        Berikan akses kepada editor baru untuk mengelola workspace dan produksi pesanan studio.
      </div>

      <div class="form-group" style="margin-bottom: 12px;">
        <label class="form-label" style="font-size: 0.82rem;">Nama Lengkap *</label>
        <input type="text" name="nama" class="form-control" placeholder="Misal: Budi Santoso" required>
      </div>

      <div class="form-group" style="margin-bottom: 12px;">
        <label class="form-label" style="font-size: 0.82rem;">Username *</label>
        <input type="text" name="username" class="form-control" placeholder="budi.editor" required>
      </div>

      <div class="form-group" style="margin-bottom: 12px;">
        <label class="form-label" style="font-size: 0.82rem;">Email Studio *</label>
        <input type="email" name="email" class="form-control" placeholder="budi@nimantra.studio" required>
      </div>

      <div class="form-group" style="margin-bottom: 12px;">
        <label class="form-label" style="font-size: 0.82rem;">Nomor WhatsApp *</label>
        <input type="tel" name="no_whatsapp" class="form-control" placeholder="+6281234567890" required>
      </div>

      <div class="form-group" style="margin-bottom: 14px;">
        <label class="form-label" style="font-size: 0.82rem;">Password Awal *</label>
        <div style="position: relative; display: flex; align-items: center;">
          <input type="password" name="password" class="form-control" placeholder="Minimal 8 karakter" value="editor123" required style="width: 100%; padding-right: 48px;">
          <button type="button" class="adm-pw-toggle-btn" onclick="togglePasswordVisibility(this)" title="Lihat/Sembunyikan password" aria-label="Lihat atau sembunyikan password">
            <svg class="eye-open" style="width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
            <svg class="eye-closed" style="display: none; width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
          </button>
        </div>
        <small style="font-size: 0.72rem; color: var(--adm-text-muted);">Editor dapat memperbarui password ini kapan saja.</small>
      </div>

      <div class="form-group" style="margin-bottom: 20px;">
        <label class="form-label" style="font-size: 0.82rem; margin-bottom: 6px;">Hak Akses Awal</label>
        <div style="display: flex; flex-direction: column; gap: 8px; font-size: 0.82rem;">
          <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
            <input type="checkbox" name="hak_akses[]" value="Pekerjaan ditugaskan, workspace, produksi cetak" checked style="accent-color: var(--adm-primary);">
            <span>Pekerjaan ditugaskan, workspace, produksi cetak</span>
          </label>
          <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
            <input type="checkbox" name="hak_akses[]" value="Video studio & multimedia" style="accent-color: var(--adm-primary);">
            <span>Video studio &amp; multimedia</span>
          </label>
          <label style="display: flex; align-items: center; gap: 8px; cursor: not-allowed; opacity: 0.55;" title="Hak akses laporan keuangan hanya untuk Admin dan tidak dapat dikelola untuk Editor">
            <input type="checkbox" disabled style="accent-color: var(--adm-primary); cursor: not-allowed;">
            <span>Laporan keuangan, pengguna, dan penugasan global <em style="font-size: 0.72rem; color: var(--adm-text-muted);">(Khusus Admin · Terkunci)</em></span>
          </label>
        </div>
      </div>

      <div class="adm-action-row" style="justify-content: flex-end;">
        <button type="button" class="btn btn-outline btn-sm" onclick="closeAdminModals()">Batal</button>
        <button type="submit" class="btn btn-primary btn-sm">+ Tambahkan Editor</button>
      </div>
    </form>
  </div>
</div>

<!-- ========================================================
     MODAL 2: KELOLA HAK AKSES EDITOR
     ======================================================== -->
<div class="admin-modal-overlay" id="modalKelolaAkses">
  <div class="admin-modal-card">
    <div class="admin-modal-header">
      <h3 class="admin-modal-title">Kelola Hak Akses</h3>
      <button type="button" class="admin-modal-close" onclick="closeAdminModals()" aria-label="Tutup modal kelola hak akses">&times;</button>
    </div>
    <form action="actions.php?action=save_editor_access" method="POST">
      <input type="hidden" name="id_editor" id="modalAksesEditorId" value="">
      <input type="hidden" name="redirect" value="pengguna.php?tab=pengguna">

      <div style="background: #EFEAE0; border-radius: var(--adm-radius-sm); padding: 12px 14px; margin-bottom: 16px;">
        <div style="font-weight: 600; font-size: 0.95rem; color: var(--adm-primary);" id="modalAksesNama">Rani Pratiwi</div>
        <div style="font-size: 0.78rem; color: var(--adm-text-muted); margin-top: 2px;" id="modalAksesEmail">rani.pratiwi@gmail.com</div>
      </div>

      <div style="font-size: 0.84rem; font-weight: 500; margin-bottom: 8px;">Pilih Izin &amp; Hak Akses:</div>
      <div style="display: flex; flex-direction: column; gap: 10px; font-size: 0.84rem; margin-bottom: 20px;">
        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
          <input type="checkbox" name="hak_akses[]" value="Pekerjaan ditugaskan, workspace, produksi cetak" id="modalCheck1" style="accent-color: var(--adm-primary);">
          <span>Pekerjaan ditugaskan, workspace, produksi cetak</span>
        </label>
        <label style="display: flex; align-items: center; gap: 8px; cursor: not-allowed; opacity: 0.55;" title="Hak akses laporan keuangan hanya untuk Admin dan tidak dapat dikelola untuk Editor">
          <input type="checkbox" id="modalCheck2" disabled style="accent-color: var(--adm-primary); cursor: not-allowed;">
          <span>Laporan keuangan, pengguna, dan penugasan global <em style="font-size: 0.74rem; color: var(--adm-text-muted);">(Khusus Admin · Terkunci)</em></span>
        </label>
        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
          <input type="checkbox" name="hak_akses[]" value="Video studio & multimedia" id="modalCheck3" style="accent-color: var(--adm-primary);">
          <span>Video studio &amp; multimedia</span>
        </label>
      </div>

      <div style="font-size: 0.74rem; color: var(--adm-text-muted); line-height: 1.4; margin-bottom: 18px;">
        Perubahan hak akses tersimpan ke basis data MySQL dan berlaku langsung untuk sesi editor terkait.
      </div>

      <div class="adm-action-row" style="justify-content: flex-end;">
        <button type="button" class="btn btn-outline btn-sm" onclick="closeAdminModals()">Batal</button>
        <button type="submit" class="btn btn-primary btn-sm">Simpan Hak Akses</button>
      </div>
    </form>
  </div>
</div>

<!-- ========================================================
     MODAL 3: DETAIL PROFIL PENGGUNA
     ======================================================== -->
<div class="admin-modal-overlay" id="modalDetailPengguna">
  <div class="admin-modal-card">
    <div class="admin-modal-header">
      <h3 class="admin-modal-title">Detail Pengguna</h3>
      <button type="button" class="admin-modal-close" onclick="closeAdminModals()" aria-label="Tutup modal detail pengguna">&times;</button>
    </div>

    <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid var(--adm-border-subtle);">
      <div style="width: 48px; height: 48px; border-radius: 50%; background: #384A38; color: #FAF7F2; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; font-weight: 600; flex-shrink: 0;" id="modalDetMonogram">
        N
      </div>
      <div>
        <div style="font-weight: 600; font-size: 1.05rem;" id="modalDetNama">Nadia Amalia</div>
        <div style="font-size: 0.8rem; color: var(--adm-text-muted);">
          <span id="modalDetRole" style="color: var(--adm-primary); font-weight: 500;">Pengguna Aktif</span> · <span id="modalDetUsername">@nadia.amalia</span>
        </div>
      </div>
    </div>

    <div class="adm-grid-2" style="font-size: 0.82rem; margin-bottom: 16px;">
      <div style="background: #F4EFE6; padding: 10px 12px; border-radius: 6px;">
        <div style="font-size: 0.72rem; color: var(--adm-text-muted);">Email</div>
        <div style="font-weight: 500; word-break: break-all;" id="modalDetEmail">nadia.amalia@gmail.com</div>
      </div>
      <div style="background: #F4EFE6; padding: 10px 12px; border-radius: 6px;">
        <div style="font-size: 0.72rem; color: var(--adm-text-muted);">WhatsApp</div>
        <div style="font-weight: 500;" id="modalDetWa">+6281212345678</div>
      </div>
      <div style="background: #F4EFE6; padding: 10px 12px; border-radius: 6px;">
        <div style="font-size: 0.72rem; color: var(--adm-text-muted);">Kode Anggota</div>
        <div style="font-weight: 500;" id="modalDetCode">USR-0087</div>
      </div>
      <div style="background: #F4EFE6; padding: 10px 12px; border-radius: 6px;">
        <div style="font-size: 0.72rem; color: var(--adm-text-muted);">Bergabung Sejak</div>
        <div style="font-weight: 500;" id="modalDetJoined">12 September 2026</div>
      </div>
    </div>

    <div style="background: #F4EFE6; padding: 10px 12px; border-radius: 6px; font-size: 0.82rem; margin-bottom: 20px;">
      <div style="font-size: 0.72rem; color: var(--adm-text-muted);">Aktivitas Terakhir</div>
      <div style="font-weight: 500;" id="modalDetActivity">Saat ini</div>
    </div>

    <div class="adm-action-row" style="justify-content: space-between;">
      <a href="pesanan.php" id="modalDetOrderLink" class="btn btn-primary btn-sm">
        Lihat Pesanan Pengguna ↗
      </a>
      <button type="button" class="btn btn-outline btn-sm" onclick="closeAdminModals()">
        Tutup
      </button>
    </div>
  </div>
</div>

<script>
const allEditorsData = <?= json_encode($editors, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

function openUndangModal() {
  closeAdminModals();
  const m = document.getElementById('modalUndangEditor');
  if (m) {
    m.classList.add('open');
    document.body.classList.add('no-scroll');
  }
}

function openAksesModal(u) {
  if (!u) return;
  closeAdminModals();

  document.getElementById('modalAksesEditorId').value = u.id_user || '';
  document.getElementById('modalAksesNama').textContent = (u.nama || 'Editor') + ' (@' + (u.username || '') + ')';
  document.getElementById('modalAksesEmail').textContent = u.email || '';

  const hak = (u.hak_akses_editor || '').toLowerCase();
  document.getElementById('modalCheck1').checked = hak.includes('pekerjaan') || hak === '';
  const mc2 = document.getElementById('modalCheck2');
  if (mc2) {
    mc2.checked = false;
    mc2.disabled = true;
  }
  document.getElementById('modalCheck3').checked = hak.includes('video');

  const m = document.getElementById('modalKelolaAkses');
  if (m) {
    m.classList.add('open');
    document.body.classList.add('no-scroll');
  }

  // Sinkronkan juga ke card di bawah jika ada
  switchCardEditor(u.id_user);
  const selCard = document.getElementById('selectCardEditor');
  if (selCard) selCard.value = u.id_user;
}

function openDetailModal(u) {
  if (!u) return;
  closeAdminModals();

  document.getElementById('modalDetNama').textContent = u.nama || 'Pengguna';
  document.getElementById('modalDetMonogram').textContent = (u.nama || 'P').charAt(0).toUpperCase();
  document.getElementById('modalDetUsername').textContent = '@' + (u.username || '');
  document.getElementById('modalDetEmail').textContent = u.email || '-';
  document.getElementById('modalDetWa').textContent = u.no_whatsapp || '-';
  document.getElementById('modalDetCode').textContent = u.kode_anggota || 'USR-0000';
  document.getElementById('modalDetJoined').textContent = u.tgl_bergabung || '2026';
  document.getElementById('modalDetActivity').textContent = u.aktivitas_terakhir || 'Saat ini';
  document.getElementById('modalDetRole').textContent = (u.role === 'user' ? 'Pengguna' : u.role) + ' Aktif';
  document.getElementById('modalDetOrderLink').href = 'pesanan.php?search=' + encodeURIComponent(u.email || u.nama || '');

  const m = document.getElementById('modalDetailPengguna');
  if (m) {
    m.classList.add('open');
    document.body.classList.add('no-scroll');
  }
}

function closeAdminModals() {
  document.querySelectorAll('.admin-modal-overlay').forEach(m => m.classList.remove('open'));
  document.body.classList.remove('no-scroll');
}

function showAdminToast(msg) {
  let toast = document.getElementById('adminDynamicToast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'adminDynamicToast';
    toast.style.cssText = 'position:fixed; bottom:max(18px, env(safe-area-inset-bottom, 0px)); right:max(14px, env(safe-area-inset-right, 0px)); left:max(14px, env(safe-area-inset-left, 0px)); max-width:min(420px, calc(100vw - 28px)); margin-left:auto; background:#242921; color:#FAF7F2; padding:12px 20px; border-radius:8px; font-size:0.86rem; box-shadow:0 10px 25px rgba(0,0,0,0.2); z-index:9999; display:flex; align-items:center; gap:10px; transition:all 0.3s ease; opacity:0; transform:translateY(10px);';
    document.body.appendChild(toast);
  }
  toast.innerHTML = '<span>' + msg + '</span>';
  toast.style.opacity = '1';
  toast.style.transform = 'translateY(0)';
  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateY(10px)';
  }, 3500);
}

function switchCardEditor(id) {
  if (!allEditorsData) return;
  const ed = allEditorsData.find(e => e.id_user == id);
  if (!ed) return;

  const title = document.getElementById('cardEditorTitle');
  if (title) title.textContent = ed.nama + ' · Hak akses editor';

  const hiddenId = document.getElementById('cardEditorId');
  if (hiddenId) hiddenId.value = ed.id_user;

  const hak = (ed.hak_akses_editor || '').toLowerCase();
  const c1 = document.getElementById('cardCheck1');
  const c2 = document.getElementById('cardCheck2');
  const c3 = document.getElementById('cardCheck3');
  if (c1) c1.checked = hak.includes('pekerjaan') || hak === '';
  if (c2) {
    c2.checked = false;
    c2.disabled = true;
  }
  if (c3) c3.checked = hak.includes('video');
}

// Toggle Password Visibility (Mata Password)
function togglePasswordVisibility(btn) {
  const input = btn.previousElementSibling;
  if (!input) return;
  const eyeOpen = btn.querySelector('.eye-open');
  const eyeClosed = btn.querySelector('.eye-closed');
  if (input.type === 'password') {
    input.type = 'text';
    if (eyeOpen) eyeOpen.style.display = 'none';
    if (eyeClosed) eyeClosed.style.display = 'block';
  } else {
    input.type = 'password';
    if (eyeOpen) eyeOpen.style.display = 'block';
    if (eyeClosed) eyeClosed.style.display = 'none';
  }
}

function switchAdminAccount(target) {
  const wrapUtama = document.getElementById('wrapperAdminAkunUtama');
  const wrapPribadi = document.getElementById('wrapperAdminAkunPribadi');
  const labelSesi = document.getElementById('adminSesiPerangkat');

  if (target === 'pribadi') {
    wrapUtama.innerHTML = `
      <div style="border: 1px solid var(--adm-border-subtle); border-radius: var(--adm-radius-sm); padding: 12px 14px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center;">
        <div style="display: flex; align-items: center; gap: 10px;">
          <div style="width: 28px; height: 28px; border-radius: 50%; background-color: #FAF6EE; display: flex; align-items: center; justify-content: center; color: var(--adm-text-muted); flex-shrink: 0;">⚙️</div>
          <div>
            <div style="font-weight: 600; font-size: 0.86rem; color: var(--adm-text-main);">Alya Salsabila</div>
            <div style="font-size: 0.74rem; color: var(--adm-text-muted);">Akun utama · Tidak aktif</div>
          </div>
        </div>
        <button type="button" class="btn btn-outline btn-sm" onclick="switchAdminAccount('utama')">Beralih</button>
      </div>`;
    wrapPribadi.innerHTML = `
      <div style="background-color: #E2E9DF; border-radius: var(--adm-radius-sm); padding: 12px 14px; margin-bottom: 16px;">
        <div style="font-weight: 600; font-size: 0.88rem; color: #2F592E;">Akun pribadi · Tambahan</div>
        <div style="font-size: 0.76rem; color: #435B42; margin-top: 2px;">● Sedang digunakan</div>
      </div>`;
    if (labelSesi) labelSesi.textContent = '1 perangkat';
    showAdminToast('✓ Berhasil beralih ke Akun pribadi');
  } else {
    wrapUtama.innerHTML = `
      <div style="background-color: #E2E9DF; border-radius: var(--adm-radius-sm); padding: 12px 14px; margin-bottom: 12px;">
        <div style="font-weight: 600; font-size: 0.88rem; color: #2F592E;">Alya Salsabila · Utama</div>
        <div style="font-size: 0.76rem; color: #435B42; margin-top: 2px;">● Sedang digunakan</div>
      </div>`;
    wrapPribadi.innerHTML = `
      <div style="border: 1px solid var(--adm-border-subtle); border-radius: var(--adm-radius-sm); padding: 12px 14px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center;">
        <div style="display: flex; align-items: center; gap: 10px;">
          <div style="width: 28px; height: 28px; border-radius: 50%; background-color: #FAF6EE; display: flex; align-items: center; justify-content: center; color: var(--adm-text-muted); flex-shrink: 0;">👤</div>
          <div>
            <div style="font-weight: 500; font-size: 0.86rem;">Akun pribadi</div>
            <div style="font-size: 0.74rem; color: var(--adm-text-muted);">Akun tambahan · Tidak aktif</div>
          </div>
        </div>
        <button type="button" class="btn btn-outline btn-sm" onclick="switchAdminAccount('pribadi')">Beralih</button>
      </div>`;
    if (labelSesi) labelSesi.textContent = '2 perangkat';
    showAdminToast('✓ Berhasil beralih ke Akun utama (Alya Salsabila)');
  }
  fetch('pengguna.php?switch=' + target, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
}

// Close on outside click or ESC
document.addEventListener('click', function(e) {
  if (e.target.classList.contains('admin-modal-overlay')) {
    closeAdminModals();
  }
});
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    closeAdminModals();
  }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
