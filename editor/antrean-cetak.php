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
$qc_id_param = isset($_GET['qc_id']) ? (int)$_GET['qc_id'] : 0;
$flash = get_flash_message();

$db = getDB();
$editor_id = (int)($_SESSION['editor_user']['id_user'] ?? 2);
$editor_name = $_SESSION['editor_user']['nama'] ?? 'Rani Pratiwi';

$print_orders = [];
$logs = [];

if ($db !== null) {
    try {
        $stmt = $db->prepare("
            SELECT p.*, d.isi_paket, d.nama_desain
            FROM pesanan p
            LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain
            WHERE (LOWER(COALESCE(p.kategori_produk, '')) LIKE '%cetak%' OR LOWER(COALESCE(p.jenis_produk, '')) LIKE '%cetak%')
              AND (p.id_editor = ? OR p.id_editor IS NULL)
            ORDER BY
              CASE WHEN p.status_produksi = 'QC akhir' OR p.tahap_editor LIKE '%QC%' THEN 1
                   WHEN p.status_produksi != 'Selesai' THEN 2
                   ELSE 3 END,
              p.id_pesanan DESC
        ");
        $stmt->execute([$editor_id]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $idx => $r) {
            $statusProd = trim((string)($r['status_produksi'] ?? ''));
            $tahapEd = trim((string)($r['tahap_editor'] ?? ''));
            $lowProd = strtolower($statusProd);
            $lowTahap = strtolower($tahapEd);

            if ($lowProd === 'selesai' || strpos($lowTahap, 'siap kirim') !== false || strpos($lowTahap, 'lolos qc') !== false || $lowTahap === 'selesai') {
                $statusKey = 'selesai';
                $tahapLabel = 'Lolos QC · Siap kirim';
                $badgeColor = '#2E6030';
            } elseif ($lowProd === 'qc akhir' || strpos($lowTahap, 'qc') !== false) {
                $statusKey = 'qc';
                $tahapLabel = 'QC akhir';
                $badgeColor = '#B26A28';
            } elseif (strpos($lowTahap, 'finishing') !== false) {
                $statusKey = 'finishing';
                $tahapLabel = 'Finishing';
                $badgeColor = '#9E7D63';
            } else {
                $statusKey = 'cetak';
                $tahapLabel = 'Siap cetak';
                $badgeColor = '#526852';
            }

            $isDark = ($statusKey === 'finishing' || $idx % 3 === 2);
            $qty = max(1, (int)($r['jumlah'] ?? 100));
            $isPremium = (stripos($r['kategori_produk'] ?? $r['jenis_produk'] ?? '', 'premium') !== false);
            $paketLabel = ($isPremium ? 'Premium' : 'Biasa') . ' · ' . $qty . ' pcs';

            $kertasLabel = $isPremium ? 'Kertas Ivory / Linen 260-300 gsm' : 'Kertas Art carton 230-260 gsm';
            $finishingLabel = $isPremium ? 'Finishing Laminasi doff / Foil' : 'Finishing Rapi doff';
            if (!empty($r['isi_paket'])) {
                $parts = array_values(array_filter(array_map('trim', explode(';', $r['isi_paket']))));
                if (!empty($parts[0])) $kertasLabel = $parts[0];
                if (!empty($parts[1])) $finishingLabel = $parts[1];
            }

            $tglAcara = !empty($r['tanggal_acara']) ? strtoupper(format_tanggal_indo_full($r['tanggal_acara'])) : '20 DESEMBER 2026';

            $print_orders[] = [
                'id' => (int)$r['id_pesanan'],
                'kode' => $r['no_pesanan'] ?? ('NMT-' . $r['id_pesanan']),
                'mempelai' => $r['nama_mempelai'] ?: ($r['nama_pelanggan'] ?: 'Pasangan Nimantra'),
                'tanggal_acara_label' => $tglAcara,
                'lokasi_label' => $r['lokasi_acara'] ?: 'Gedung Puri Begawan · Bogor',
                'paket' => $paketLabel,
                'qty' => $qty,
                'kertas' => $kertasLabel,
                'finishing' => $finishingLabel,
                'tahap' => $tahapLabel,
                'status_key' => $statusKey,
                'deadline' => $r['deadline_draft'] ?: '24 Okt 2026, 16.00 WIB',
                'catatan_qc' => $r['catatan_editor'] ?: 'Periksa kembali sudut lipatan pada 10 sampel acak.',
                'bg_card' => $isDark ? '#354536' : '#FAF6EE',
                'text_color' => $isDark ? '#EAE5D9' : '#384A38',
                'badge_color' => $badgeColor,
                'is_dark' => $isDark,
            ];
        }

        // Load real production logs for print orders
        $stmtLogs = $db->query("
            SELECT a.waktu, p.kode_singkat, p.no_pesanan, a.aktivitas
            FROM pesanan_aktivitas a
            JOIN pesanan p ON a.id_pesanan = p.id_pesanan
            WHERE LOWER(COALESCE(p.kategori_produk, '')) LIKE '%cetak%'
               OR LOWER(COALESCE(p.jenis_produk, '')) LIKE '%cetak%'
            ORDER BY a.id_aktivitas DESC
            LIMIT 8
        ");
        while ($lg = $stmtLogs->fetch(PDO::FETCH_ASSOC)) {
            $kodeShort = $lg['kode_singkat'] ?: substr((string)$lg['no_pesanan'], -4);
            $logs[] = [
                'waktu' => $lg['waktu'] ?? '-',
                'pekerjaan' => $kodeShort,
                'aktivitas' => $lg['aktivitas'] ?? '',
            ];
        }
    } catch (Exception $e) {}
}

// Fallback mockup dataset only if DB has no print orders
if (empty($print_orders)) {
    $print_orders = [
        [
            'id' => 2,
            'kode' => 'NMT-2026-0250',
            'mempelai' => 'Alya & Rizky',
            'tanggal_acara_label' => '20 DESEMBER 2026',
            'lokasi_label' => 'Gedung Puri Begawan · Bogor',
            'paket' => 'Premium · 150 pcs',
            'qty' => 150,
            'kertas' => 'Kertas Ivory 260 gsm',
            'finishing' => 'Finishing Laminasi doff',
            'tahap' => 'QC akhir',
            'status_key' => 'qc',
            'deadline' => '24 Okt 2026, 16.00 WIB',
            'catatan_qc' => 'Periksa kembali sudut lipatan pada 10 sampel acak.',
            'bg_card' => '#FAF6EE',
            'text_color' => '#384A38',
            'badge_color' => '#B26A28',
            'is_dark' => false,
        ],
        [
            'id' => 6,
            'kode' => 'NMT-2026-0238',
            'mempelai' => 'Fitri & Aditya',
            'tanggal_acara_label' => '20 DESEMBER 2026',
            'lokasi_label' => 'Gedung Puri Begawan · Bogor',
            'paket' => 'Premium · 200 pcs',
            'qty' => 200,
            'kertas' => 'Kertas Linen 250 gsm',
            'finishing' => 'Finishing Emboss & pita',
            'tahap' => 'Siap cetak',
            'status_key' => 'cetak',
            'deadline' => '25 Okt 2026, 16.00 WIB',
            'catatan_qc' => 'Pastikan foil emboss sejajar pada semua lembar.',
            'bg_card' => '#FBF9F4',
            'text_color' => '#384A38',
            'badge_color' => '#526852',
            'is_dark' => false,
        ],
        [
            'id' => 7,
            'kode' => 'NMT-2026-0235',
            'mempelai' => 'Nisa & Fajar',
            'tanggal_acara_label' => '20 DESEMBER 2026',
            'lokasi_label' => 'Gedung Puri Begawan · Bogor',
            'paket' => 'Biasa · 100 pcs',
            'qty' => 100,
            'kertas' => 'Kertas Art carton 230 gsm',
            'finishing' => 'Finishing Tanpa laminasi',
            'tahap' => 'Finishing',
            'status_key' => 'finishing',
            'deadline' => '26 Okt 2026, 16.00 WIB',
            'catatan_qc' => 'Periksa hasil lipatan dan stiker label nama.',
            'bg_card' => '#354536',
            'text_color' => '#EAE5D9',
            'badge_color' => '#9E7D63',
            'is_dark' => true,
        ]
    ];
}

if (empty($logs)) {
    $logs = [
        ['waktu' => '09.30 WIB', 'pekerjaan' => '0250', 'aktivitas' => 'Masuk QC akhir · Rani'],
        ['waktu' => '09.00 WIB', 'pekerjaan' => '0235', 'aktivitas' => 'Finishing dimulai'],
        ['waktu' => '08.45 WIB', 'pekerjaan' => '0238', 'aktivitas' => 'File siap produksi'],
        ['waktu' => 'Kemarin', 'pekerjaan' => '0250', 'aktivitas' => 'Cetak 155 lembar selesai']
    ];
}

$counts = ['semua' => count($print_orders), 'cetak' => 0, 'finishing' => 0, 'qc' => 0];
foreach ($print_orders as $po) {
    if (isset($counts[$po['status_key']])) {
        $counts[$po['status_key']]++;
    }
}

// Pilih pesanan aktif untuk panel QC Akhir
$selected_qc = null;
if ($qc_id_param > 0) {
    foreach ($print_orders as $po) {
        if ($po['id'] === $qc_id_param) {
            $selected_qc = $po;
            break;
        }
    }
}
if (!$selected_qc) {
    foreach ($print_orders as $po) {
        if ($po['status_key'] === 'qc') {
            $selected_qc = $po;
            break;
        }
    }
}
if (!$selected_qc) {
    $selected_qc = $print_orders[0];
}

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
      Semua (<?= $counts['semua'] ?>)
    </a>
    <a href="antrean-cetak.php?status=cetak" class="nav-pill-item <?= ($filter_status === 'cetak') ? 'active' : '' ?>">
      Siap cetak (<?= $counts['cetak'] ?>)
    </a>
    <a href="antrean-cetak.php?status=finishing" class="nav-pill-item <?= ($filter_status === 'finishing') ? 'active' : '' ?>">
      Finishing (<?= $counts['finishing'] ?>)
    </a>
    <a href="antrean-cetak.php?status=qc" class="nav-pill-item <?= ($filter_status === 'qc') ? 'active' : '' ?>">
      QC akhir (<?= $counts['qc'] ?>)
    </a>
  </div>

  <!-- Top Print Order Cards Grid -->
  <div class="ed-print-grid-3" style="margin-bottom: 28px;">
    <?php foreach ($print_orders as $item): 
      if ($filter_status !== 'semua' && $filter_status !== $item['status_key']) continue;
    ?>
      <div class="card" style="padding: 20px; display: flex; flex-direction: column; justify-content: space-between;">
        <div>
          <!-- Artwork Image Preview inside Card with Realistic Framing -->
          <div style="background-color: <?= $item['bg_card'] ?>; border-radius: 8px; border: 1px solid var(--ed-border); padding: 28px 16px; margin-bottom: 16px; text-align: center; box-shadow: 0 4px 14px rgba(0,0,0,0.06); position: relative; min-height: 180px; display: flex; flex-direction: column; justify-content: center; align-items: center;">
            <div style="font-size: 0.6rem; letter-spacing: 0.2em; text-transform: uppercase; color: <?= !empty($item['is_dark']) ? '#C8C2B3' : '#888E83' ?>; margin-bottom: 4px;">PERNIKAHAN</div>
            <div style="font-family: var(--adm-font-serif); font-size: 1.6rem; font-weight: 500; color: <?= $item['text_color'] ?>; line-height: 1.15; margin-bottom: 8px;">
              <?= htmlspecialchars($item['mempelai']) ?>
            </div>
            <div style="font-size: 0.68rem; letter-spacing: 0.1em; color: <?= !empty($item['is_dark']) ? '#BDB7A8' : '#737A6F' ?>; margin-bottom: 2px;">
              <?= htmlspecialchars($item['tanggal_acara_label'] ?? '20 DESEMBER 2026') ?>
            </div>
            <div style="font-size: 0.65rem; color: <?= !empty($item['is_dark']) ? '#A59E8E' : '#8E948A' ?>;">
              <?= htmlspecialchars($item['lokasi_label'] ?? 'Gedung Puri Begawan · Bogor') ?>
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
          <a href="antrean-cetak.php?status=<?= urlencode($filter_status) ?>&qc_id=<?= (int)$item['id'] ?>#qc-section" class="action-link" style="font-size: 0.84rem;">
            Buka lembar produksi ↗
          </a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Bottom Section: 2 Columns (QC & Production Log) -->
  <div class="ed-split-qc">
    <!-- LEFT: QC Akhir -->
    <?php
      $qcKey = $selected_qc['status_key'] ?? 'qc';
      $stepperPct = '75%';
      if ($qcKey === 'cetak') $stepperPct = '25%';
      elseif ($qcKey === 'finishing') $stepperPct = '50%';
      elseif ($qcKey === 'qc') $stepperPct = '75%';
      elseif ($qcKey === 'selesai') $stepperPct = '100%';
      $isSelesai = ($qcKey === 'selesai');
      $redirectQc = 'antrean-cetak.php?status=' . urlencode($filter_status) . '&qc_id=' . (int)$selected_qc['id'] . '#qc-section';
    ?>
    <div class="card" id="qc-section" style="padding: 24px 26px;">
      <h2 class="card-title" style="margin-bottom: 6px;"><?= htmlspecialchars($selected_qc['tahap']) ?> · <?= htmlspecialchars($selected_qc['kode']) ?></h2>
      <div style="font-size: 0.84rem; color: var(--ed-text-muted); margin-bottom: 4px;">
        Target produksi <strong style="color:var(--ed-text-main);"><?= (int)($selected_qc['qty'] ?? 150) ?> pcs + 5 cadangan</strong>
      </div>
      <div style="font-size: 0.84rem; color: var(--ed-text-muted); margin-bottom: 16px;">
        Deadline <strong style="color:var(--ed-text-main);"><?= htmlspecialchars($selected_qc['deadline'] ?? '24 Okt 2026, 16.00 WIB') ?></strong>
      </div>

      <!-- Stepper 5 Stages -->
      <div class="stepper-container" style="margin-bottom: 20px;">
        <div class="stepper-line"></div>
        <div class="stepper-line-active" style="width: <?= $stepperPct ?>;"></div>
        <div class="stepper-steps">
          <div class="step-node completed">✓ Proof</div>
          <div class="step-node <?= ($qcKey === 'cetak') ? 'current' : 'completed' ?>"><?= ($qcKey === 'cetak') ? 'Cetak' : '✓ Cetak' ?></div>
          <div class="step-node <?= ($qcKey === 'finishing') ? 'current' : (in_array($qcKey, ['qc', 'selesai'], true) ? 'completed' : '') ?>"><?= in_array($qcKey, ['qc', 'selesai'], true) ? '✓ Finishing' : 'Finishing' ?></div>
          <div class="step-node <?= ($qcKey === 'qc') ? 'current' : ($isSelesai ? 'completed' : '') ?>"><?= $isSelesai ? '✓ QC' : 'QC' ?></div>
          <div class="step-node <?= $isSelesai ? 'completed' : '' ?>"><?= $isSelesai ? '✓ Siap kirim' : 'Siap kirim' ?></div>
        </div>
      </div>

      <form action="actions.php?action=mark_qc_passed" method="POST">
        <input type="hidden" name="id_pesanan" value="<?= (int)$selected_qc['id'] ?>">
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectQc) ?>">
        <input type="hidden" name="target_stage" value="<?= ($qcKey === 'cetak') ? 'finishing' : (($qcKey === 'finishing') ? 'qc' : 'selesai') ?>">

        <!-- Checklist Items -->
        <div class="checklist-items" style="margin-bottom: 18px;">
          <label class="checklist-label">
            <input type="checkbox" <?= $isSelesai ? 'checked' : 'checked' ?>>
            <span>Nama &amp; tanggal sesuai proof disetujui</span>
          </label>
          <label class="checklist-label">
            <input type="checkbox" <?= $isSelesai ? 'checked' : 'checked' ?>>
            <span>Warna cetak konsisten dengan proof</span>
          </label>
          <label class="checklist-label">
            <input type="checkbox" <?= $isSelesai ? 'checked' : '' ?>>
            <span>Potongan dan lipatan rapi</span>
          </label>
          <label class="checklist-label">
            <input type="checkbox" <?= $isSelesai ? 'checked' : '' ?>>
            <span>Jumlah <?= (int)($selected_qc['qty'] ?? 150) ?> pcs lengkap + amplop</span>
          </label>
          <label class="checklist-label">
            <input type="checkbox" <?= $isSelesai ? 'checked' : '' ?>>
            <span>Kemasan aman dan label sesuai</span>
          </label>
        </div>

        <!-- Catatan QC Box -->
        <div style="background-color: #FAF8F4; border: 1px solid var(--ed-border); border-radius: 8px; padding: 12px 14px; margin-bottom: 18px;">
          <label for="catatanQcInput" style="display: block; font-size: 0.76rem; color: var(--ed-text-muted); margin-bottom: 4px; font-weight: 500;">Catatan QC</label>
          <textarea id="catatanQcInput" name="catatan_qc" rows="2" style="width: 100%; border: none; background: transparent; font-size: 0.84rem; color: var(--ed-text-body); resize: vertical; outline: none; padding: 0; font-family: inherit;"><?= htmlspecialchars($selected_qc['catatan_qc'] ?? 'Periksa kembali sudut lipatan pada 10 sampel acak.') ?></textarea>
        </div>

        <?php if ($isSelesai): ?>
          <div style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; border-radius: 8px; background: #EDF3EC; color: #2E6030; font-size: 0.86rem; font-weight: 600;">
            ✓ Lolos QC akhir &amp; siap kirim
          </div>
        <?php elseif ($qcKey === 'cetak'): ?>
          <button type="submit" class="btn btn-primary">
            Mulai tahap Finishing →
          </button>
        <?php elseif ($qcKey === 'finishing'): ?>
          <button type="submit" class="btn btn-primary">
            Masuk QC akhir →
          </button>
        <?php else: ?>
          <button type="submit" class="btn btn-primary">
            Tandai lolos QC →
          </button>
        <?php endif; ?>
      </form>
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
