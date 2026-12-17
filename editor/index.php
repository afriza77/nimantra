<?php
/**
 * NIMANTRA STUDIO - Editor Dashboard (Mockup 18)
 * 18 / EDITOR - Dashboard
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'dashboard';
$page_title = 'Dashboard Editor';
$flash = get_flash_message();

// Ambil data antrean tugas
$orders = get_editor_orders_list();
$priority_order = get_editor_order_detail(1); // Nadia & Farhan

$db = getDB();
$pekerjaan_aktif = count($orders) > 0 ? count($orders) : 8;
$digital_count = 5;
$cetak_count = 3;
$deadline_hari_ini = 3;
$revisi_menunggu = 2;
$siap_produksi = 3;

if ($db) {
    try {
        $qAktif = $db->query("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN LOWER(COALESCE(kategori_produk, '')) NOT LIKE '%cetak%' AND LOWER(COALESCE(jenis_produk, '')) NOT LIKE '%cetak%' THEN 1 ELSE 0 END) as digital,
            SUM(CASE WHEN LOWER(COALESCE(kategori_produk, '')) LIKE '%cetak%' OR LOWER(COALESCE(jenis_produk, '')) LIKE '%cetak%' THEN 1 ELSE 0 END) as cetak,
            SUM(CASE WHEN tahap_editor LIKE '%Revisi%' OR status_produksi = 'Menunggu persetujuan' OR (catatan_revisi IS NOT NULL AND catatan_revisi != '') THEN 1 ELSE 0 END) as revisi,
            SUM(CASE WHEN status_produksi IN ('Siap terbit', 'QC akhir') OR tahap_editor LIKE '%QC%' THEN 1 ELSE 0 END) as siap,
            SUM(CASE WHEN prioritas = 'Tinggi' OR deadline_draft LIKE '%24 Okt%' THEN 1 ELSE 0 END) as deadline
            FROM pesanan WHERE id_editor = 2 AND status_produksi != 'Selesai'");
        $stats = $qAktif->fetch();
        if ($stats && $stats['total'] > 0) {
            $pekerjaan_aktif = (int)$stats['total'];
            $digital_count = (int)$stats['digital'];
            $cetak_count = (int)$stats['cetak'];
            $revisi_menunggu = (int)$stats['revisi'];
            $siap_produksi = (int)$stats['siap'];
            $deadline_hari_ini = (int)$stats['deadline'];
        }

        // Ambil revisi aktif terbaru untuk ditampilkan di fokus kerja
        $qRev = $db->query("SELECT p.*, d.gambar_desain FROM pesanan p 
            LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain 
            WHERE p.id_editor = 2 AND (p.catatan_revisi IS NOT NULL AND p.catatan_revisi != '') 
            ORDER BY p.id_pesanan DESC LIMIT 1");
        $latestRev = $qRev->fetch();
        if ($latestRev) {
            $priority_order = $latestRev;
        }
    } catch (Exception $e) {}
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
  <!-- Breadcrumb / Page Meta Tag -->
  <div class="page-top-meta">18 / EDITOR · Dashboard</div>

  <!-- Page Header Row -->
  <div class="page-header-row">
    <div>
      <h1 class="page-title">Selamat berkarya, Rani.</h1>
      <p class="page-subtitle">Sabtu, 24 Oktober 2026 · Fokus pada pekerjaan yang ditugaskan kepada Anda.</p>
    </div>
    <div>
      <a href="pesanan.php" class="btn btn-primary btn-pill">
        Lihat tugas saya
      </a>
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="flash-alert <?= htmlspecialchars($flash['type']) ?>" style="background:#EDF3EC; border:1px solid #D8E3D6; padding:12px 18px; border-radius:8px; margin-bottom:20px; display:flex; justify-content:space-between;">
      <span><?= htmlspecialchars($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:bold;">&times;</button>
    </div>
  <?php endif; ?>

  <!-- 4 Stat Metric Cards -->
  <div class="metrics-grid-4">
    <!-- Card 1 -->
    <div class="metric-card">
      <div class="metric-card-label">Pekerjaan aktif saya</div>
      <div class="metric-card-value"><?= $pekerjaan_aktif ?></div>
      <div class="metric-card-sub"><?= $digital_count ?> digital · <?= $cetak_count ?> cetak</div>
    </div>

    <!-- Card 2 -->
    <div class="metric-card">
      <div class="metric-card-label">Deadline hari ini</div>
      <div class="metric-card-value"><?= $deadline_hari_ini ?></div>
      <div class="metric-card-sub">Prioritaskan sebelum 17.00 WIB</div>
    </div>

    <!-- Card 3 -->
    <div class="metric-card">
      <div class="metric-card-label">Revisi menunggu</div>
      <div class="metric-card-value"><?= $revisi_menunggu ?></div>
      <div class="metric-card-sub">Catatan baru dari pelanggan</div>
    </div>

    <!-- Card 4 -->
    <div class="metric-card">
      <div class="metric-card-label">Siap produksi</div>
      <div class="metric-card-value"><?= $siap_produksi ?></div>
      <div class="metric-card-sub">Proof telah disetujui</div>
    </div>
  </div>

  <!-- 2-Column Split: Focus Task & Guidelines/Checklist -->
  <div class="editor-dashboard-grid">
    <!-- LEFT: Fokus hari ini -->
    <div class="focus-card">
      <div>
        <div class="focus-card-meta">PRIORITAS · DEADLINE 24 OKT, 15.00 WIB</div>
        <h2 class="focus-card-title">Fokus hari ini</h2>
        
        <div class="focus-card-content">
          <!-- Artwork Frame -->
          <div class="focus-artwork-frame">
            <img src="../assets/img/<?= htmlspecialchars($priority_order['gambar_desain'] ?? 'cat_sage_reverie.jpg') ?>" alt="<?= htmlspecialchars($priority_order['paket_nama'] ?? 'Sage Reverie') ?>" class="focus-artwork-img">
          </div>

          <!-- Body -->
          <div class="focus-body">
            <div>
              <span class="badge-revisi-alert">
                <span class="badge-dot badge-dot-orange"></span>
                <?= (!empty($priority_order['catatan_revisi'])) ? 'Revisi pelanggan · 1 catatan baru' : 'Draft pesanan aktif' ?>
              </span>
            </div>

            <h3 class="focus-names"><?= htmlspecialchars($priority_order['nama_mempelai'] ?: $priority_order['nama_pelanggan']) ?></h3>
            <div class="focus-sub">
              <?= htmlspecialchars($priority_order['no_pesanan'] ?? 'NMT-2026-0248') ?> · <?= htmlspecialchars($priority_order['jenis_produk'] ?? 'Sage Reverie') ?><br>
              <?= htmlspecialchars($priority_order['paket_nama'] ?? 'Website Signature') ?> · <?= htmlspecialchars($priority_order['tahap_editor'] ?? 'Draft revisi 2') ?>
            </div>

            <!-- Quote Note Box -->
            <div class="focus-quote-box">
              "<?= htmlspecialchars($priority_order['catatan_revisi'] ?: ($priority_order['catatan_pesanan'] ?: 'Mohon jam resepsi menjadi 11.00-14.00 WIB dan ganti foto sampul dengan foto nomor 3.')) ?>"
            </div>

            <div>
              <a href="workspace.php?id=<?= (int)($priority_order['id_pesanan'] ?? 1) ?>" class="btn btn-primary" style="border-radius: var(--adm-radius-sm); padding: 9px 18px;">
                Lanjutkan workspace →
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- RIGHT: Access Boundary & Checklist -->
    <div>
      <!-- Box 1: Batas akses editor -->
      <div class="editor-access-banner">
        <div class="editor-access-title">Batas akses editor</div>
        <div class="editor-access-desc">
          Anda hanya melihat tugas yang ditugaskan. Penugasan, verifikasi pembayaran, dan peran dikelola admin.
        </div>
      </div>

      <!-- Box 2: Sebelum mengirim draft -->
      <div class="checklist-card">
        <h3 class="checklist-title">Sebelum mengirim draft</h3>
        <div class="checklist-items">
          <label class="checklist-label">
            <input type="checkbox" checked>
            <span>Nama dan tanggal sudah cocok brief</span>
          </label>
          <label class="checklist-label">
            <input type="checkbox" checked>
            <span>Foto beresolusi baik</span>
          </label>
          <label class="checklist-label">
            <input type="checkbox">
            <span>Tautan peta telah diuji</span>
          </label>
          <label class="checklist-label">
            <input type="checkbox">
            <span>Preview ponsel & desktop rapi</span>
          </label>
        </div>
      </div>
    </div>
  </div>

  <!-- Bottom Full-Width Card: Antrean kerja saya -->
  <div class="editor-table-card">
    <h2 class="card-title">Antrean kerja saya</h2>
    
    <div class="table-responsive-wrap">
      <table class="editor-table">
        <thead>
          <tr>
            <th>PEKERJAAN</th>
            <th>JENIS</th>
            <th>DEADLINE</th>
            <th>TAHAP</th>
            <th>TINDAKAN</th>
          </tr>
        </thead>
        <tbody>
          <!-- Row 1: Nadia & Farhan -->
          <tr>
            <td>
              <div class="task-id-tag">NMT-2026-0248</div>
              <div class="task-client-name">Nadia & Farhan</div>
            </td>
            <td>Website</td>
            <td>24 Okt · 15.00</td>
            <td>Revisi 2</td>
            <td>
              <a href="workspace.php?id=1" class="action-link">
                Buka workspace ↗
              </a>
            </td>
          </tr>

          <!-- Row 2: Alya & Rizky -->
          <tr>
            <td>
              <div class="task-id-tag">NMT-2026-0250</div>
              <div class="task-client-name">Alya & Rizky</div>
            </td>
            <td>Cetak premium · 150 pcs</td>
            <td>24 Okt · 16.00</td>
            <td>QC proof</td>
            <td>
              <a href="antrean-cetak.php?id=2" class="action-link">
                Periksa proof ↗
              </a>
            </td>
          </tr>

          <!-- Row 3: Salma & Dimas -->
          <tr>
            <td>
              <div class="task-id-tag">NMT-2026-0252</div>
              <div class="task-client-name">Salma & Dimas</div>
            </td>
            <td>Video simple</td>
            <td>24 Okt · 17.00</td>
            <td>Draft awal</td>
            <td>
              <a href="workspace.php?id=3" class="action-link">
                Lanjutkan ↗
              </a>
            </td>
          </tr>

          <!-- Row 4: Intan & Bagas -->
          <tr>
            <td>
              <div class="task-id-tag">NMT-2026-0254</div>
              <div class="task-client-name">Intan & Bagas</div>
            </td>
            <td>Cetak biasa · 300 pcs</td>
            <td>25 Okt · 12.00</td>
            <td>Layout cetak</td>
            <td>
              <a href="revisi.php?id=4" class="action-link">
                Buka pekerjaan ↗
              </a>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

<?php include __DIR__ . '/includes/footer.php'; ?>
