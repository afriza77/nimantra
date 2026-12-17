<?php
/**
 * NIMANTRA STUDIO - Antrean Produksi Cetak (Mockup 22)
 * 22 / EDITOR - Antrean cetak
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'antrean_cetak';
$page_title = 'Antrean Produksi Cetak';

$filter_status = $_GET['status'] ?? 'semua';
$flash = get_flash_message();

// 3 Cetak Orders data matching mockup 22
$print_orders = [
    [
        'id' => 2,
        'kode' => 'NMT-2026-0250',
        'mempelai' => 'Alya & Rizky',
        'paket' => 'Premium · 150 pcs',
        'kertas' => 'Kertas Ivory 260 gsm',
        'finishing' => 'Finishing Laminasi doff',
        'tahap' => 'QC akhir',
        'status_key' => 'qc',
        'bg_card' => '#FAF6EE',
        'text_color' => '#384A38',
        'badge_color' => '#B26A28'
    ],
    [
        'id' => 6,
        'kode' => 'NMT-2026-0238',
        'mempelai' => 'Fitri & Aditya',
        'paket' => 'Premium · 200 pcs',
        'kertas' => 'Kertas Linen 250 gsm',
        'finishing' => 'Finishing Emboss & pita',
        'tahap' => 'Siap cetak',
        'status_key' => 'cetak',
        'bg_card' => '#FBF9F4',
        'text_color' => '#384A38',
        'badge_color' => '#526852'
    ],
    [
        'id' => 7,
        'kode' => 'NMT-2026-0235',
        'mempelai' => 'Nisa & Fajar',
        'paket' => 'Biasa · 100 pcs',
        'kertas' => 'Kertas Art carton 230 gsm',
        'finishing' => 'Finishing Tanpa laminasi',
        'tahap' => 'Finishing',
        'status_key' => 'finishing',
        'bg_card' => '#354536',
        'text_color' => '#EAE5D9',
        'badge_color' => '#9E7D63'
    ]
];

// Production logs
$logs = [
    ['waktu' => '09.30 WIB', 'pekerjaan' => '0250', 'aktivitas' => 'Masuk QC akhir · Rani'],
    ['waktu' => '09.00 WIB', 'pekerjaan' => '0235', 'aktivitas' => 'Finishing dimulai'],
    ['waktu' => '08.45 WIB', 'pekerjaan' => '0238', 'aktivitas' => 'File siap produksi'],
    ['waktu' => 'Kemarin', 'pekerjaan' => '0250', 'aktivitas' => 'Cetak 155 lembar selesai']
];

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
  <!-- Breadcrumb / Page Meta Tag -->
  <div class="page-top-meta">22 / EDITOR · Antrean cetak</div>

  <!-- Page Header Row -->
  <div class="page-header-row">
    <div>
      <h1 class="page-title">Antrean produksi cetak</h1>
      <p class="page-subtitle">Proof disetujui, detail terjaga. Hanya produksi yang ditugaskan ke Rani Pratiwi.</p>
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="flash-alert <?= htmlspecialchars($flash['type']) ?>" style="background:#EDF3EC; border:1px solid #D8E3D6; padding:12px 18px; border-radius:8px; margin-bottom:20px; display:flex; justify-content:space-between;">
      <span><?= htmlspecialchars($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:bold;">&times;</button>
    </div>
  <?php endif; ?>

  <!-- Filter Pills Bar -->
  <div class="nav-pills-bar" style="margin-bottom: 24px;">
    <a href="antrean-cetak.php?status=semua" class="nav-pill-item <?= ($filter_status === 'semua') ? 'active' : '' ?>">
      Semua (3)
    </a>
    <a href="antrean-cetak.php?status=cetak" class="nav-pill-item <?= ($filter_status === 'cetak') ? 'active' : '' ?>">
      Siap cetak (1)
    </a>
    <a href="antrean-cetak.php?status=finishing" class="nav-pill-item <?= ($filter_status === 'finishing') ? 'active' : '' ?>">
      Finishing (1)
    </a>
    <a href="antrean-cetak.php?status=qc" class="nav-pill-item <?= ($filter_status === 'qc') ? 'active' : '' ?>">
      QC akhir (1)
    </a>
  </div>

  <!-- Top 3 Print Order Cards Grid -->
  <div class="ed-print-grid-3" style="margin-bottom: 28px;">
    <?php foreach ($print_orders as $item): 
      if ($filter_status !== 'semua' && $filter_status !== $item['status_key']) continue;
    ?>
      <div class="card" style="padding: 20px; display: flex; flex-direction: column; justify-content: space-between;">
        <div>
          <!-- Artwork Image Preview inside Card with Realistic Framing -->
          <div style="background-color: <?= $item['bg_card'] ?>; border-radius: 8px; border: 1px solid var(--ed-border); padding: 28px 16px; margin-bottom: 16px; text-align: center; box-shadow: 0 4px 14px rgba(0,0,0,0.06); position: relative; min-height: 180px; display: flex; flex-direction: column; justify-content: center; align-items: center;">
            <div style="font-size: 0.6rem; letter-spacing: 0.2em; text-transform: uppercase; color: <?= ($item['status_key'] === 'finishing') ? '#C8C2B3' : '#888E83' ?>; margin-bottom: 4px;">PERNIKAHAN</div>
            <div style="font-family: var(--adm-font-serif); font-size: 1.6rem; font-weight: 500; color: <?= $item['text_color'] ?>; line-height: 1.15; margin-bottom: 8px;">
              <?= htmlspecialchars($item['mempelai']) ?>
            </div>
            <div style="font-size: 0.68rem; letter-spacing: 0.1em; color: <?= ($item['status_key'] === 'finishing') ? '#BDB7A8' : '#737A6F' ?>; margin-bottom: 2px;">
              20 DESEMBER 2026
            </div>
            <div style="font-size: 0.65rem; color: <?= ($item['status_key'] === 'finishing') ? '#A59E8E' : '#8E948A' ?>;">
              Gedung Puri Begawan · Bogor
            </div>
          </div>

          <!-- Proof approved badge -->
          <div style="margin-bottom: 8px;">
            <span style="font-size: 0.74rem; color: #2E6030; display: inline-flex; align-items: center; gap: 4px; font-weight: 500;">
              ● Proof disetujui pelanggan ✓
            </span>
          </div>

          <h3 style="font-family: var(--adm-font-serif); font-size: 1.45rem; font-weight: 500; color: var(--ed-text-main); margin-bottom: 2px;">
            <?= htmlspecialchars($item['mempelai']) ?>
          </h3>
          <div style="font-size: 0.76rem; color: var(--ed-text-muted); font-family: monospace; margin-bottom: 12px;">
            <?= htmlspecialchars($item['kode']) ?>
          </div>

          <!-- Specs -->
          <div style="font-size: 0.82rem; color: var(--ed-text-body); display: flex; flex-direction: column; gap: 4px; margin-bottom: 12px;">
            <div><?= htmlspecialchars($item['paket']) ?></div>
            <div><?= htmlspecialchars($item['kertas']) ?></div>
            <div><?= htmlspecialchars($item['finishing']) ?></div>
          </div>

          <!-- Stage indicator -->
          <div style="font-size: 0.8rem; font-weight: 600; color: <?= $item['badge_color'] ?>; margin-bottom: 14px;">
            ● <?= htmlspecialchars($item['tahap']) ?>
          </div>
        </div>

        <div>
          <?php if ($item['status_key'] === 'qc'): ?>
            <a href="#qc-section" class="action-link" style="font-size: 0.84rem;">
              Buka lembar produksi ↗
            </a>
          <?php else: ?>
            <a href="revisi.php?id=<?= $item['id'] ?>" class="action-link" style="font-size: 0.84rem;">
              Buka lembar produksi ↗
            </a>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Bottom Section: 2 Columns (QC & Production Log) -->
  <div class="ed-split-qc">
    <!-- LEFT: QC Akhir NMT-2026-0250 -->
    <div class="card" id="qc-section" style="padding: 24px 26px;">
      <h2 class="card-title" style="margin-bottom: 6px;">QC akhir · NMT-2026-0250</h2>
      <div style="font-size: 0.84rem; color: var(--ed-text-muted); margin-bottom: 4px;">
        Target produksi <strong style="color:var(--ed-text-main);">150 pcs + 5 cadangan</strong>
      </div>
      <div style="font-size: 0.84rem; color: var(--ed-text-muted); margin-bottom: 16px;">
        Deadline <strong style="color:var(--ed-text-main);">24 Okt 2026, 16.00 WIB</strong>
      </div>

      <!-- Stepper 5 Stages -->
      <div class="stepper-container" style="margin-bottom: 20px;">
        <div class="stepper-line"></div>
        <div class="stepper-line-active" style="width: 75%;"></div>
        <div class="stepper-steps">
          <div class="step-node completed">✓ Proof</div>
          <div class="step-node completed">✓ Cetak</div>
          <div class="step-node completed">✓ Finishing</div>
          <div class="step-node current">QC</div>
          <div class="step-node">Siap kirim</div>
        </div>
      </div>

      <!-- Checklist Items -->
      <div class="checklist-items" style="margin-bottom: 18px;">
        <label class="checklist-label">
          <input type="checkbox" checked>
          <span>Nama & tanggal sesuai proof disetujui</span>
        </label>
        <label class="checklist-label">
          <input type="checkbox" checked>
          <span>Warna cetak konsisten dengan proof</span>
        </label>
        <label class="checklist-label">
          <input type="checkbox">
          <span>Potongan dan lipatan rapi</span>
        </label>
        <label class="checklist-label">
          <input type="checkbox">
          <span>Jumlah 150 pcs lengkap + amplop</span>
        </label>
        <label class="checklist-label">
          <input type="checkbox">
          <span>Kemasan aman dan label sesuai</span>
        </label>
      </div>

      <!-- Catatan QC Box -->
      <div style="background-color: #FAF8F4; border: 1px solid var(--ed-border); border-radius: 8px; padding: 12px 14px; margin-bottom: 18px;">
        <div style="font-size: 0.76rem; color: var(--ed-text-muted); margin-bottom: 3px; font-weight: 500;">Catatan QC</div>
        <div style="font-size: 0.84rem; color: var(--ed-text-body);">
          Periksa kembali sudut lipatan pada 10 sampel acak.
        </div>
      </div>

      <button type="button" class="btn btn-primary" onclick="showToast('✓ Pesanan NMT-2026-0250 ditandai lolos QC & siap kirim!')">
        Tandai lolos QC →
      </button>
    </div>

    <!-- RIGHT: Log Produksi Ditugaskan -->
    <div class="card" style="padding: 24px 26px;">
      <h2 class="card-title" style="margin-bottom: 16px;">Log produksi ditugaskan</h2>

      <div class="table-responsive-wrap">
        <table class="editor-table" style="font-size: 0.84rem; margin-bottom: 18px; min-width: 320px;">
          <thead>
            <tr>
              <th style="padding: 8px 10px;">WAKTU</th>
              <th style="padding: 8px 10px;">PEKERJAAN</th>
              <th style="padding: 8px 10px;">AKTIVITAS</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($logs as $log): ?>
              <tr>
                <td style="color: var(--ed-text-muted); padding: 12px 10px;"><?= htmlspecialchars($log['waktu']) ?></td>
                <td style="font-weight: 600; padding: 12px 10px;"><?= htmlspecialchars($log['pekerjaan']) ?></td>
                <td style="color: var(--ed-text-main); padding: 12px 10px;"><?= htmlspecialchars($log['aktivitas']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div style="font-size: 0.78rem; color: var(--ed-text-muted); line-height: 1.45; border-top: 1px solid var(--ed-border); padding-top: 12px;">
        Tidak ada perubahan harga atau penugasan di ruang editor. Koordinasikan kebutuhan produksi dengan admin.
      </div>
    </div>
  </div>

<?php include __DIR__ . '/includes/footer.php'; ?>
