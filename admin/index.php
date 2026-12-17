<?php
/**
 * NIMANTRA STUDIO - Admin Dashboard (Mockup 24)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();
$current_page = 'dashboard';
$page_title = 'Dashboard Studio';

// Ambil data verifikasi pembayaran dari DB
$stmtVerif = $pdo->query("SELECT p.*, o.nama_pelanggan, o.kode_singkat, o.no_pesanan 
                          FROM pembayaran p 
                          JOIN pesanan o ON p.id_pesanan = o.id_pesanan 
                          WHERE p.status_pembayaran = 'Perlu verifikasi' OR o.status_pembayaran = 'Perlu verifikasi'
                          ORDER BY p.id_pembayaran DESC LIMIT 3");
$pembayaran_verif = $stmtVerif->fetchAll();

// Helper nama bulan Indonesia
$nama_bulan_id = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
$nama_bulan_short = [
    '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
    '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
    '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'
];

$selected_periode = trim($_GET['periode'] ?? 'all');
$available_periods = [];
if ($pdo) {
    try {
        $qPeriods = $pdo->query("SELECT DISTINCT DATE_FORMAT(tgl_pesanan, '%Y-%m') AS ym FROM pesanan WHERE tgl_pesanan IS NOT NULL ORDER BY ym DESC");
        $available_periods = $qPeriods->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {}
}
$current_ym = date('Y-m');
if (!in_array($current_ym, $available_periods, true)) {
    array_unshift($available_periods, $current_ym);
}
if ($selected_periode !== 'all' && !preg_match('/^\d{4}-\d{2}$/', $selected_periode)) {
    $selected_periode = 'all';
}

$periode_label = 'Semua periode';
$pendapatan_label = 'Total pendapatan';
if ($selected_periode !== 'all') {
    [$yr, $mo] = explode('-', $selected_periode);
    $periode_label = ($nama_bulan_id[$mo] ?? $mo) . ' ' . $yr;
    $pendapatan_label = 'Pendapatan ' . ($nama_bulan_id[$mo] ?? $mo);
}

// Metrik Live Studio dari Database
$pendapatan_total = 0;
$pesanan_lunas_count = 0;
$belum_dibayar_count = 0;
$pesanan_aktif_total = 0;
$pesanan_digital_aktif = 0;
$pesanan_cetak_aktif = 0;
$menunggu_verifikasi_count = 0;
$menunggu_verifikasi_total = 0;
$rata_rata_pesanan = 0;
$trend_bars = [];
$trend_range_label = 'DATA TERKINI';

if ($pdo) {
    try {
        $wherePeriod = '';
        $periodParams = [];
        if ($selected_periode !== 'all') {
            $wherePeriod = " AND DATE_FORMAT(tgl_pesanan, '%Y-%m') = ?";
            $periodParams[] = $selected_periode;
        }

        // 1. Pendapatan & Pesanan Lunas (Nilai produk = subtotal, tidak termasuk layanan & ongkir)
        $stmtLunas = $pdo->prepare("SELECT COUNT(*) as jml, COALESCE(SUM(subtotal), 0) as total FROM pesanan WHERE status_pembayaran = 'Lunas'" . $wherePeriod);
        $stmtLunas->execute($periodParams);
        $rowLunas = $stmtLunas->fetch();
        if ($rowLunas) {
            $pesanan_lunas_count = (int)$rowLunas['jml'];
            $pendapatan_total = (float)$rowLunas['total'];
        }

        // Belum dibayar count
        $stmtBelum = $pdo->prepare("SELECT COUNT(*) FROM pesanan WHERE status_pembayaran = 'Belum dibayar'" . $wherePeriod);
        $stmtBelum->execute($periodParams);
        $belum_dibayar_count = (int)$stmtBelum->fetchColumn();

        // 2. Pesanan Aktif (seluruh pesanan belum selesai)
        $qAktif = $pdo->query("SELECT 
            COUNT(*) as jml,
            SUM(CASE WHEN LOWER(COALESCE(kategori_produk, '')) NOT LIKE '%cetak%' AND LOWER(COALESCE(jenis_produk, '')) NOT LIKE '%cetak%' THEN 1 ELSE 0 END) as digital,
            SUM(CASE WHEN LOWER(COALESCE(kategori_produk, '')) LIKE '%cetak%' OR LOWER(COALESCE(jenis_produk, '')) LIKE '%cetak%' THEN 1 ELSE 0 END) as cetak
            FROM pesanan WHERE status_produksi != 'Selesai'");
        $rowAktif = $qAktif->fetch();
        if ($rowAktif) {
            $pesanan_aktif_total = (int)$rowAktif['jml'];
            $pesanan_digital_aktif = (int)$rowAktif['digital'];
            $pesanan_cetak_aktif = (int)$rowAktif['cetak'];
        }

        // 3. Menunggu Verifikasi
        $qVerif = $pdo->query("SELECT COUNT(*) as jml, COALESCE(SUM(total_harga), 0) as total FROM pesanan WHERE status_pembayaran = 'Perlu verifikasi'");
        $rowVerif = $qVerif->fetch();
        if ($rowVerif) {
            $menunggu_verifikasi_count = (int)$rowVerif['jml'];
            $menunggu_verifikasi_total = (float)$rowVerif['total'];
        }

        // 4. Rata-rata Pesanan
        if ($pesanan_lunas_count > 0) {
            $rata_rata_pesanan = $pendapatan_total / $pesanan_lunas_count;
        }

        // 5. Tren Penjualan (Live Bar Chart)
        if ($selected_periode === 'all') {
            $qTrend = $pdo->query("SELECT DATE(tgl_pesanan) as tgl, COALESCE(SUM(subtotal), 0) as total, COUNT(*) as jml 
                                   FROM pesanan 
                                   WHERE status_pembayaran = 'Lunas' AND tgl_pesanan IS NOT NULL 
                                   GROUP BY DATE(tgl_pesanan) 
                                   ORDER BY tgl DESC LIMIT 12");
            $rowsTrend = array_reverse($qTrend->fetchAll());
            $maxVal = 0;
            foreach ($rowsTrend as $rt) {
                if ((float)$rt['total'] > $maxVal) $maxVal = (float)$rt['total'];
            }
            $totalBars = count($rowsTrend);
            foreach ($rowsTrend as $idx => $rt) {
                $ts = strtotime($rt['tgl']);
                $d = date('d', $ts);
                $m = $nama_bulan_short[date('m', $ts)] ?? date('M', $ts);
                $val = (float)$rt['total'];
                $pct = $maxVal > 0 ? max(12, round(($val / $maxVal) * 100)) : 0;
                $trend_bars[] = [
                    'label' => $d . ' ' . $m,
                    'value' => $val,
                    'count' => (int)$rt['jml'],
                    'pct' => $pct,
                    'is_accent' => ($idx === $totalBars - 1),
                    'title' => date('d M Y', $ts) . ': ' . format_rupiah($val) . ' (' . $rt['jml'] . ' pesanan)'
                ];
            }
            if ($totalBars > 0) {
                $firstTs = strtotime($rowsTrend[0]['tgl']);
                $lastTs = strtotime($rowsTrend[$totalBars - 1]['tgl']);
                $trend_range_label = strtoupper(date('d', $firstTs) . ' ' . ($nama_bulan_short[date('m', $firstTs)] ?? '') . ' – ' . date('d', $lastTs) . ' ' . ($nama_bulan_short[date('m', $lastTs)] ?? '') . ' ' . date('Y', $lastTs));
            }
        } else {
            [$yr, $mo] = explode('-', $selected_periode);
            $daysInMonth = (int)date('t', strtotime($selected_periode . '-01'));
            $stmtMonth = $pdo->prepare("SELECT DAY(tgl_pesanan) as hari, COALESCE(SUM(subtotal), 0) as total, COUNT(*) as jml 
                                        FROM pesanan 
                                        WHERE status_pembayaran = 'Lunas' AND DATE_FORMAT(tgl_pesanan, '%Y-%m') = ? 
                                        GROUP BY DAY(tgl_pesanan)");
            $stmtMonth->execute([$selected_periode]);
            $dayTotals = [];
            $dayCounts = [];
            foreach ($stmtMonth->fetchAll() as $dm) {
                $dayTotals[(int)$dm['hari']] = (float)$dm['total'];
                $dayCounts[(int)$dm['hari']] = (int)$dm['jml'];
            }
            $buckets = [];
            for ($d = 1; $d <= $daysInMonth; $d += 2) {
                $v = ($dayTotals[$d] ?? 0) + ($dayTotals[$d + 1] ?? 0);
                $c = ($dayCounts[$d] ?? 0) + ($dayCounts[$d + 1] ?? 0);
                $buckets[] = [
                    'label' => str_pad((string)$d, 2, '0', STR_PAD_LEFT),
                    'value' => $v,
                    'count' => $c
                ];
            }
            $maxVal = 0;
            $peakIdx = count($buckets) - 1;
            foreach ($buckets as $idx => $b) {
                if ($b['value'] > $maxVal) {
                    $maxVal = $b['value'];
                    $peakIdx = $idx;
                }
            }
            foreach ($buckets as $idx => $b) {
                $pct = $maxVal > 0 ? ($b['value'] > 0 ? max(12, round(($b['value'] / $maxVal) * 100)) : 4) : 4;
                $trend_bars[] = [
                    'label' => $b['label'],
                    'value' => $b['value'],
                    'count' => $b['count'],
                    'pct' => $pct,
                    'is_accent' => ($maxVal > 0 && $idx === $peakIdx),
                    'title' => 'Tgl ' . $b['label'] . ' ' . $periode_label . ': ' . format_rupiah($b['value']) . ' (' . $b['count'] . ' pesanan)'
                ];
            }
            $trend_range_label = '01–' . str_pad((string)$daysInMonth, 2, '0', STR_PAD_LEFT) . ' ' . strtoupper($periode_label);
        }
    } catch (Exception $e) {}
}

// Flash message
$flash = get_flash_message();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
  <!-- Breadcrumb Code Tag -->
  <div class="page-top-meta">24 / ADMIN · Dashboard</div>

  <!-- Page Header -->
  <div class="page-header-row">
    <div>
      <h1 class="page-title">Gambaran studio hari ini</h1>
      <p class="page-subtitle">24 Oktober 2026 · Data contoh untuk operasional dan laporan, bukan klaim bisnis.</p>
    </div>
    <div>
      <a href="actions.php?action=export&type=laporan" class="btn btn-primary btn-pill">
        Unduh ringkasan <span style="font-size: 0.9em;">↓</span>
      </a>
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="flash-alert <?= htmlspecialchars($flash['type']) ?>">
      <span><?= htmlspecialchars($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:bold;">&times;</button>
    </div>
  <?php endif; ?>

  <!-- Row 1: Top 4 Metric Cards -->
  <div class="metrics-grid-4">
    <!-- Card 1 -->
    <div class="metric-card">
      <span class="metric-card-label"><?= htmlspecialchars($pendapatan_label) ?></span>
      <span class="metric-card-value"><?= format_rupiah($pendapatan_total) ?></span>
      <span class="metric-card-sub"><?= $pesanan_lunas_count ?> pesanan lunas · Nilai produk</span>
    </div>

    <!-- Card 2 -->
    <div class="metric-card">
      <span class="metric-card-label">Pesanan aktif</span>
      <span class="metric-card-value"><?= $pesanan_aktif_total ?></span>
      <span class="metric-card-sub"><?= $pesanan_digital_aktif ?> digital · <?= $pesanan_cetak_aktif ?> cetak</span>
    </div>

    <!-- Card 3 -->
    <div class="metric-card">
      <span class="metric-card-label">Menunggu verifikasi</span>
      <span class="metric-card-value"><?= $menunggu_verifikasi_count ?></span>
      <span class="metric-card-sub"><?= format_rupiah($menunggu_verifikasi_total) ?> · Bukti masuk</span>
    </div>

    <!-- Card 4 -->
    <div class="metric-card">
      <span class="metric-card-label">Rata-rata pesanan</span>
      <span class="metric-card-value"><?= format_rupiah($rata_rata_pesanan) ?></span>
      <span class="metric-card-sub">Pendapatan ÷ <?= $pesanan_lunas_count ?> pesanan</span>
    </div>
  </div>

  <!-- Row 2: Tren Penjualan & Beban Kerja Editor -->
  <div class="grid-2-cols" style="margin-bottom: 24px;">
    <!-- Tren Penjualan -->
    <div class="card" style="margin-bottom: 0;">
      <div class="card-header-flex">
        <div>
          <div style="font-size: 0.72rem; letter-spacing: 0.08em; color: var(--adm-text-muted); text-transform: uppercase;"><?= htmlspecialchars($trend_range_label) ?></div>
          <h2 class="card-title" style="margin-top: 2px;">Tren penjualan</h2>
          <div class="card-subtitle">Pendapatan produk · Tidak termasuk biaya layanan & ongkir</div>
        </div>
        <form method="GET" action="index.php" style="margin: 0;">
          <select name="periode" onchange="this.form.submit()" aria-label="Pilih periode tren penjualan" style="color: var(--adm-primary-dark); font-weight: 500; background: transparent; border: none; cursor: pointer; outline: none;">
            <option value="all" <?= $selected_periode === 'all' ? 'selected' : '' ?>>● Semua periode</option>
            <?php foreach ($available_periods as $ym):
              [$yOpt, $mOpt] = explode('-', $ym);
              $lblOpt = ($nama_bulan_id[$mOpt] ?? $mOpt) . ' ' . $yOpt;
            ?>
              <option value="<?= htmlspecialchars($ym) ?>" <?= $selected_periode === $ym ? 'selected' : '' ?>>● <?= htmlspecialchars($lblOpt) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>

      <!-- Bar Chart -->
      <div class="bar-chart-container">
        <?php if (!empty($trend_bars)): ?>
          <?php foreach ($trend_bars as $bar): ?>
            <div class="bar-col" title="<?= htmlspecialchars($bar['title']) ?>">
              <div class="bar-pill<?= $bar['is_accent'] ? ' accent' : '' ?>" style="height: <?= (int)$bar['pct'] ?>%;"></div>
              <span class="bar-label"><?= htmlspecialchars($bar['label']) ?></span>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div style="width: 100%; text-align: center; color: var(--adm-text-muted); font-size: 0.82rem; align-self: center;">
            Belum ada data penjualan lunas pada periode ini.
          </div>
        <?php endif; ?>
      </div>

      <div style="font-size: 0.74rem; color: var(--adm-text-muted); margin-top: 8px;">
        <?= htmlspecialchars($periode_label) ?> · Data database · Total <?= format_rupiah($pendapatan_total) ?>
      </div>

      <div class="adm-split-stats">
        <div>
          <div style="font-size: 0.78rem; color: var(--adm-text-muted);">Pesanan lunas</div>
          <div style="font-family: var(--adm-font-serif); font-size: 1.8rem; font-weight: 500;"><?= $pesanan_lunas_count ?></div>
          <div style="font-size: 0.72rem; color: var(--adm-text-muted);">Seluruh kategori</div>
        </div>
        <div class="adm-split-stats-item">
          <div style="font-size: 0.78rem; color: var(--adm-text-muted);">Belum dibayar</div>
          <div style="font-family: var(--adm-font-serif); font-size: 1.8rem; font-weight: 500;"><?= $belum_dibayar_count ?></div>
          <div style="font-size: 0.72rem; color: var(--adm-text-muted);">Tidak masuk pendapatan</div>
        </div>
      </div>
    </div>

    <!-- Beban Kerja Editor -->
    <div class="card" style="margin-bottom: 0; display: flex; flex-direction: column;">
      <h2 class="card-title" style="margin-bottom: 16px;">Beban kerja editor</h2>
      
      <div style="display: flex; flex-direction: column; gap: 14px; flex: 1;">
        <!-- Rani Pratiwi -->
        <div style="padding-bottom: 12px; border-bottom: 1px solid var(--adm-border-subtle);">
          <div style="display: flex; justify-content: space-between; align-items: baseline;">
            <span style="font-weight: 600; font-size: 0.92rem;">Rani Pratiwi</span>
            <span style="font-size: 0.74rem; color: var(--adm-primary);">Status: Tersedia ●</span>
          </div>
          <div style="font-size: 0.8rem; color: var(--adm-text-muted); margin-top: 2px;">
            8 tugas · 3 deadline hari ini
          </div>
        </div>

        <!-- Dewi Lestari -->
        <div style="padding-bottom: 12px; border-bottom: 1px solid var(--adm-border-subtle);">
          <div style="display: flex; justify-content: space-between; align-items: baseline;">
            <span style="font-weight: 600; font-size: 0.92rem;">Dewi Lestari</span>
            <span style="font-size: 0.74rem; color: var(--adm-primary);">Status: Tersedia ●</span>
          </div>
          <div style="font-size: 0.8rem; color: var(--adm-text-muted); margin-top: 2px;">
            7 tugas · 2 revisi menunggu
          </div>
        </div>

        <!-- Fajar Ramadhan -->
        <div style="padding-bottom: 12px; border-bottom: 1px solid var(--adm-border-subtle);">
          <div style="display: flex; justify-content: space-between; align-items: baseline;">
            <span style="font-weight: 600; font-size: 0.92rem;">Fajar Ramadhan</span>
            <span style="font-size: 0.74rem; color: var(--adm-primary);">Status: Tersedia ●</span>
          </div>
          <div style="font-size: 0.8rem; color: var(--adm-text-muted); margin-top: 2px;">
            6 tugas · 2 siap terbit
          </div>
        </div>
      </div>

      <div style="margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--adm-border-subtle); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <span style="font-size: 0.82rem; color: var(--adm-text-muted);">
          Belum ditugaskan <strong style="color: var(--adm-text-main);">3 pesanan</strong>
        </span>
        <a href="pesanan.php" class="btn btn-outline btn-sm">
          Atur penugasan →
        </a>
      </div>
    </div>
  </div>

  <!-- Row 3: Pembayaran Perlu Diperiksa & Aktivitas Operasional -->
  <div class="grid-2-cols">
    <!-- Pembayaran Perlu Diperiksa -->
    <div class="card" style="margin-bottom: 0;">
      <h2 class="card-title" style="margin-bottom: 14px;">Pembayaran perlu diperiksa</h2>
      
      <div class="table-responsive">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Invoice / Pelanggan</th>
              <th>Metode</th>
              <th>Nominal</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($pembayaran_verif)): ?>
            <tr>
              <td colspan="4" style="text-align: center; color: var(--adm-text-muted); padding: 16px;">
                Tidak ada pembayaran menunggu verifikasi.
              </td>
            </tr>
            <?php else: ?>
            <?php foreach ($pembayaran_verif as $row): ?>
            <tr>
              <td>
                <div style="font-weight: 500; font-size: 0.84rem;"><?= htmlspecialchars($row['no_invoice']) ?></div>
                <div class="td-secondary"><?= htmlspecialchars($row['nama_pelanggan']) ?></div>
              </td>
              <td><?= htmlspecialchars($row['metode']) ?></td>
              <td style="font-weight: 500;"><?= format_rupiah($row['jumlah_bayar']) ?></td>
              <td>
                <a href="transaksi.php?verif_id=<?= $row['id_pembayaran'] ?>" class="btn btn-outline btn-sm" style="font-size: 0.76rem; padding: 3px 8px;">
                  Verifikasi ↗
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div style="margin-top: 16px; font-size: 0.78rem; color: var(--adm-text-muted);">
        <?= $menunggu_verifikasi_count > 0 ? count($pembayaran_verif) . " dari " . $menunggu_verifikasi_count . " pembayaran menunggu verifikasi" : "0 pembayaran menunggu verifikasi" ?> · <a href="transaksi.php" style="color: var(--adm-primary); font-weight: 500; text-decoration: underline;">Lihat semua transaksi</a>
      </div>
    </div>

    <!-- Aktivitas Operasional -->
    <div class="card" style="margin-bottom: 0; display: flex; flex-direction: column;">
      <h2 class="card-title" style="margin-bottom: 14px;">Aktivitas operasional</h2>

      <div style="display: flex; flex-direction: column; gap: 12px; flex: 1; font-size: 0.84rem;">
        <div style="display: flex; gap: 12px; align-items: baseline;">
          <span style="font-weight: 600; color: var(--adm-primary-dark); font-size: 0.8rem; width: 42px;">09.42</span>
          <span style="color: var(--adm-text-body);">Rani menyimpan draft revisi <strong>NMT-2026-0248</strong>.</span>
        </div>
        <div style="display: flex; gap: 12px; align-items: baseline;">
          <span style="font-weight: 600; color: var(--adm-primary-dark); font-size: 0.8rem; width: 42px;">09.30</span>
          <span style="color: var(--adm-text-body);"><strong>NMT-2026-0250</strong> masuk QC cetak.</span>
        </div>
        <div style="display: flex; gap: 12px; align-items: baseline;">
          <span style="font-weight: 600; color: var(--adm-primary-dark); font-size: 0.8rem; width: 42px;">09.15</span>
          <span style="color: var(--adm-text-body);">Bukti QRIS Maya diterima.</span>
        </div>
        <div style="display: flex; gap: 12px; align-items: baseline;">
          <span style="font-weight: 600; color: var(--adm-primary-dark); font-size: 0.8rem; width: 42px;">09.00</span>
          <span style="color: var(--adm-text-body);">Pesanan baru menunggu penugasan.</span>
        </div>
      </div>

      <div style="margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--adm-border-subtle); text-align: right;">
        <a href="pesanan.php" class="btn btn-outline btn-sm">
          Semua pesanan ↗
        </a>
      </div>
    </div>
  </div>

  <div style="margin-top: 40px; text-align: center; font-size: 0.76rem; color: var(--adm-text-muted);">
    nimantra studio · Data contoh · nimantrastudio12@gmail.com
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
