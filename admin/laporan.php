<?php
/**
 * NIMANTRA STUDIO - Laporan Penjualan (Mockup 28)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();
$current_page = 'laporan';
$page_title = 'Laporan Penjualan';

$rentang = trim($_GET['rentang'] ?? 'Semua periode');
$kategori = $_GET['kategori'] ?? '';
$metode = $_GET['metode'] ?? '';

$kategori_meta = [
    'website' => ['nama' => 'Website undangan', 'is_digital' => true],
    'grafis' => ['nama' => 'Desain grafis undangan', 'is_digital' => true],
    'video' => ['nama' => 'Video undangan simple', 'is_digital' => true],
    'cetak_premium' => ['nama' => 'Cetak premium', 'is_digital' => false],
    'cetak_biasa' => ['nama' => 'Cetak biasa', 'is_digital' => false],
];

// Inisialisasi struktur agregasi live dari database
$dataset = [];
foreach ($kategori_meta as $kKey => $kInfo) {
    $dataset[$kKey] = [
        'nama' => $kInfo['nama'],
        'is_digital' => $kInfo['is_digital'],
        'methods' => [
            'QRIS' => ['orders' => 0, 'amount' => 0],
            'DANA' => ['orders' => 0, 'amount' => 0],
            'GoPay' => ['orders' => 0, 'amount' => 0],
        ]
    ];
}

$service_fee = 0;
$ongkir_fee = 0;
$trend_bars = [];

// Query langsung dari tabel pesanan & pembayaran (hanya Lunas)
$whereLap = ["o.status_pembayaran = 'Lunas'"];
$paramsLap = [];
if (preg_match('/^\d{4}-\d{2}$/', $rentang)) {
    $whereLap[] = "DATE_FORMAT(o.tgl_pesanan, '%Y-%m') = ?";
    $paramsLap[] = $rentang;
}

$sqlLap = "SELECT o.*, COALESCE(p.metode, o.metode_pembayaran, 'QRIS') AS metode_bayar
           FROM pesanan o
           LEFT JOIN pembayaran p ON o.id_pesanan = p.id_pesanan
           WHERE " . implode(' AND ', $whereLap) . "
           ORDER BY o.tgl_pesanan ASC";
$stmtLap = $pdo->prepare($sqlLap);
$stmtLap->execute($paramsLap);
$paidOrders = $stmtLap->fetchAll();

// Bucket harian untuk grafik tren pendapatan
$daily_totals = [];

foreach ($paidOrders as $po) {
    $rawKat = strtolower(trim($po['kategori_produk'] ?? ''));
    $rawPaket = strtolower(trim($po['paket_nama'] ?? ''));
    $rawJenis = strtolower(trim($po['jenis_produk'] ?? ''));

    if (in_array($rawKat, ['website', 'grafis', 'video', 'cetak_premium', 'cetak_biasa'], true)) {
        $catKey = $rawKat;
    } elseif (strpos($rawPaket, 'biasa') !== false || strpos($rawJenis, 'biasa') !== false || (int)$po['id_desain'] === 5) {
        $catKey = 'cetak_biasa';
    } elseif (strpos($rawKat, 'cetak') !== false || strpos($rawPaket, 'cetak') !== false || (int)$po['id_desain'] === 4) {
        $catKey = 'cetak_premium';
    } elseif (strpos($rawPaket, 'grafis') !== false || (int)$po['id_desain'] === 2) {
        $catKey = 'grafis';
    } elseif (strpos($rawPaket, 'video') !== false || (int)$po['id_desain'] === 3) {
        $catKey = 'video';
    } else {
        $catKey = 'website';
    }

    $mRaw = strtoupper(trim($po['metode_bayar'] ?? 'QRIS'));
    if ($mRaw === 'DANA') $mKey = 'DANA';
    elseif ($mRaw === 'GOPAY') $mKey = 'GoPay';
    else $mKey = 'QRIS';

    $prodAmt = (float)($po['subtotal'] ?? 0);

    $dataset[$catKey]['methods'][$mKey]['orders'] += 1;
    $dataset[$catKey]['methods'][$mKey]['amount'] += $prodAmt;

    // Hitung layanan, ongkir, dan harian bila lolos filter kategori & metode
    $passKat = empty($kategori) || $kategori === $catKey;
    $passMet = empty($metode) || $metode === $mKey;
    if ($passKat && $passMet) {
        $service_fee += (float)($po['biaya_layanan'] ?? 0);
        $ongkir_fee += (float)($po['biaya_ongkir'] ?? 0);

        $tglKey = !empty($po['tgl_pesanan']) ? date('Y-m-d', strtotime($po['tgl_pesanan'])) : date('Y-m-d');
        if (!isset($daily_totals[$tglKey])) $daily_totals[$tglKey] = 0;
        $daily_totals[$tglKey] += $prodAmt;
    }
}

// Bangun bar chart hingga 12 tanggal terakhir
$daily_slice = array_slice($daily_totals, -12, 12, true);
$maxDaily = !empty($daily_slice) ? max($daily_slice) : 0;
$bulanShortMap = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun','07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];
$idxBar = 0;
$totalBarCount = count($daily_slice);
foreach ($daily_slice as $tglStr => $amt) {
    $idxBar++;
    $ts = strtotime($tglStr);
    $lbl = date('d', $ts) . ' ' . ($bulanShortMap[date('m', $ts)] ?? date('M', $ts));
    $pct = $maxDaily > 0 ? max(12, round(($amt / $maxDaily) * 100)) : 4;
    $trend_bars[] = [
        'label' => $lbl,
        'pct' => $pct,
        'accent' => ($idxBar === $totalBarCount),
        'title' => date('d M Y', $ts) . ': ' . format_rupiah($amt)
    ];
}

// Calculate filtered statistics
$filtered_categories = [];
$total_revenue = 0;
$total_orders = 0;
$digital_orders = 0;
$cetak_orders = 0;
$method_totals = [
    'QRIS' => ['orders' => 0, 'amount' => 0],
    'DANA' => ['orders' => 0, 'amount' => 0],
    'GoPay' => ['orders' => 0, 'amount' => 0],
];

foreach ($dataset as $cat_key => $cat_data) {
    if (!empty($kategori) && $kategori !== $cat_key) {
        continue;
    }

    $cat_orders = 0;
    $cat_amount = 0;

    foreach ($cat_data['methods'] as $m_key => $m_data) {
        if (!empty($metode) && $metode !== $m_key) {
            continue;
        }

        $cat_orders += $m_data['orders'];
        $cat_amount += $m_data['amount'];

        $method_totals[$m_key]['orders'] += $m_data['orders'];
        $method_totals[$m_key]['amount'] += $m_data['amount'];
    }

    $total_orders += $cat_orders;
    $total_revenue += $cat_amount;

    if ($cat_data['is_digital']) {
        $digital_orders += $cat_orders;
    } else {
        $cetak_orders += $cat_orders;
    }

    $filtered_categories[$cat_key] = [
        'nama' => $cat_data['nama'],
        'orders' => $cat_orders,
        'amount' => $cat_amount,
        'avg' => $cat_orders > 0 ? round($cat_amount / $cat_orders) : 0,
    ];
}

$avg_order = $total_orders > 0 ? round($total_revenue / $total_orders) : 0;
$layanan_dan_ongkir = $service_fee + $ongkir_fee;
$total_net = $total_revenue + $layanan_dan_ongkir;

// Daftar bulan tersedia untuk filter rentang
$available_months = $pdo->query("SELECT DISTINCT DATE_FORMAT(tgl_pesanan, '%Y-%m') FROM pesanan WHERE tgl_pesanan IS NOT NULL ORDER BY 1 DESC")->fetchAll(PDO::FETCH_COLUMN);

$flash = get_flash_message();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
  <!-- Breadcrumb Code Tag -->
  <div class="page-top-meta">28 / ADMIN · Laporan penjualan</div>

  <!-- Page Header -->
  <div class="page-header-row">
    <div>
      <h1 class="page-title">Laporan penjualan</h1>
      <p class="page-subtitle">Data contoh · Nilai produk dari pesanan lunas, di luar biaya layanan dan ongkir.</p>
    </div>
    <div>
      <a href="actions.php?action=export&type=laporan" class="btn btn-primary btn-pill">
        Ekspor laporan <span style="font-size: 0.9em;">↓</span>
      </a>
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="flash-alert <?= htmlspecialchars($flash['type']) ?>">
      <span><?= htmlspecialchars($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:bold;">&times;</button>
    </div>
  <?php endif; ?>

  <!-- Filters Bar -->
  <form method="GET" action="laporan.php" class="filter-bar" style="margin-bottom: 24px;">
    <div style="flex: 2; min-width: 180px;">
      <label class="form-label">Rentang periode</label>
      <select name="rentang" class="form-select">
        <option value="Semua periode" <?= ($rentang === 'Semua periode' || $rentang === '') ? 'selected' : '' ?>>Semua periode ▾</option>
        <?php foreach ($available_months as $ym): ?>
          <option value="<?= htmlspecialchars($ym) ?>" <?= ($rentang === $ym) ? 'selected' : '' ?>><?= htmlspecialchars(date('F Y', strtotime($ym . '-01'))) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="flex: 1.5; min-width: 160px;">
      <label class="form-label">Kategori</label>
      <select name="kategori" class="form-select">
        <option value="" <?= ($kategori === '') ? 'selected' : '' ?>>Semua kategori ▾</option>
        <option value="website" <?= ($kategori === 'website') ? 'selected' : '' ?>>Website</option>
        <option value="grafis" <?= ($kategori === 'grafis') ? 'selected' : '' ?>>Grafis</option>
        <option value="video" <?= ($kategori === 'video') ? 'selected' : '' ?>>Video Simple</option>
        <option value="cetak_premium" <?= ($kategori === 'cetak_premium') ? 'selected' : '' ?>>Cetak Premium</option>
        <option value="cetak_biasa" <?= ($kategori === 'cetak_biasa') ? 'selected' : '' ?>>Cetak Biasa</option>
      </select>
    </div>
    <div style="flex: 1.5; min-width: 160px;">
      <label class="form-label">Metode pembayaran</label>
      <select name="metode" class="form-select">
        <option value="" <?= ($metode === '') ? 'selected' : '' ?>>Semua metode ▾</option>
        <option value="QRIS" <?= ($metode === 'QRIS') ? 'selected' : '' ?>>QRIS</option>
        <option value="DANA" <?= ($metode === 'DANA') ? 'selected' : '' ?>>DANA</option>
        <option value="GoPay" <?= ($metode === 'GoPay') ? 'selected' : '' ?>>GoPay</option>
      </select>
    </div>
    <div style="align-self: flex-end;">
      <button type="submit" class="btn btn-primary">
        Terapkan filter
      </button>
    </div>
  </form>

  <!-- Metric Cards (4 Grid) -->
  <div class="metrics-grid-4">
    <div class="metric-card">
      <span class="metric-card-label">Pendapatan produk</span>
      <span class="metric-card-value"><?= format_rupiah($total_revenue) ?></span>
      <span class="metric-card-sub">Seluruh <?= $total_orders ?> pesanan lunas</span>
    </div>
    <div class="metric-card">
      <span class="metric-card-label">Pesanan lunas</span>
      <span class="metric-card-value"><?= $total_orders ?></span>
      <span class="metric-card-sub">Digital <?= $digital_orders ?> · Cetak <?= $cetak_orders ?></span>
    </div>
    <div class="metric-card">
      <span class="metric-card-label">Rata-rata pesanan</span>
      <span class="metric-card-value"><?= format_rupiah($avg_order) ?></span>
      <span class="metric-card-sub"><?= format_rupiah($total_revenue) ?> ÷ <?= max(1, $total_orders) ?></span>
    </div>
    <div class="metric-card">
      <span class="metric-card-label">Biaya layanan</span>
      <span class="metric-card-value"><?= format_rupiah($service_fee) ?></span>
      <span class="metric-card-sub"><?= $total_orders ?> × Rp2.500 · Terpisah</span>
    </div>
  </div>

  <!-- Row: Tren Pendapatan & Metode Pembayaran -->
  <div class="grid-2-cols" style="margin-bottom: 24px;">
    <!-- Tren Pendapatan -->
    <div class="card" style="margin-bottom: 0;">
      <h2 class="card-title" style="margin-bottom: 4px;">Tren pendapatan</h2>
      <div style="font-size: 0.76rem; color: var(--adm-text-muted); margin-bottom: 14px;">Ringkasan per tanggal transaksi lunas</div>

      <div class="bar-chart-container" style="height: 175px;">
        <?php if (!empty($trend_bars)): ?>
          <?php foreach ($trend_bars as $b): ?>
            <div class="bar-col" title="<?= htmlspecialchars($b['title']) ?>">
              <div class="bar-pill<?= $b['accent'] ? ' accent' : '' ?>" style="height: <?= (int)$b['pct'] ?>%;"></div>
              <span class="bar-label"><?= htmlspecialchars($b['label']) ?></span>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div style="width: 100%; text-align: center; color: var(--adm-text-muted); font-size: 0.82rem; align-self: center;">
            Belum ada data penjualan lunas pada filter ini.
          </div>
        <?php endif; ?>
      </div>

      <div style="font-size: 0.76rem; color: var(--adm-text-muted); margin-top: 10px;">
        Data database · Total periode <?= format_rupiah($total_revenue) ?>
      </div>
    </div>

    <!-- Breakdown Metode Pembayaran -->
    <div class="card" style="margin-bottom: 0; display: flex; flex-direction: column;">
      <h2 class="card-title" style="margin-bottom: 18px;">Metode pembayaran</h2>

      <div style="display: flex; flex-direction: column; gap: 16px; flex: 1;">
        <?php
          $qris_pct = $total_revenue > 0 ? round(($method_totals['QRIS']['amount'] / $total_revenue) * 100, 1) : 0;
          $dana_pct = $total_revenue > 0 ? round(($method_totals['DANA']['amount'] / $total_revenue) * 100, 1) : 0;
          $gopay_pct = $total_revenue > 0 ? round(($method_totals['GoPay']['amount'] / $total_revenue) * 100, 1) : 0;
        ?>
        <!-- QRIS -->
        <div>
          <div style="display: flex; justify-content: space-between; font-size: 0.84rem; margin-bottom: 6px;">
            <span><strong>QRIS</strong> · <?= $method_totals['QRIS']['orders'] ?> pesanan</span>
            <span style="font-weight: 600;"><?= format_rupiah($method_totals['QRIS']['amount']) ?></span>
          </div>
          <div style="height: 10px; background-color: #EEE; border-radius: 9999px; overflow: hidden;">
            <div style="width: <?= $qris_pct ?>%; height: 100%; background-color: #4C604C;"></div>
          </div>
        </div>

        <!-- DANA -->
        <div>
          <div style="display: flex; justify-content: space-between; font-size: 0.84rem; margin-bottom: 6px;">
            <span><strong>DANA</strong> · <?= $method_totals['DANA']['orders'] ?> pesanan</span>
            <span style="font-weight: 600;"><?= format_rupiah($method_totals['DANA']['amount']) ?></span>
          </div>
          <div style="height: 10px; background-color: #EEE; border-radius: 9999px; overflow: hidden;">
            <div style="width: <?= $dana_pct ?>%; height: 100%; background-color: #798E79;"></div>
          </div>
        </div>

        <!-- GoPay -->
        <div>
          <div style="display: flex; justify-content: space-between; font-size: 0.84rem; margin-bottom: 6px;">
            <span><strong>GoPay</strong> · <?= $method_totals['GoPay']['orders'] ?> pesanan</span>
            <span style="font-weight: 600;"><?= format_rupiah($method_totals['GoPay']['amount']) ?></span>
          </div>
          <div style="height: 10px; background-color: #EEE; border-radius: 9999px; overflow: hidden;">
            <div style="width: <?= $gopay_pct ?>%; height: 100%; background-color: #A37956;"></div>
          </div>
        </div>
      </div>

      <div style="margin-top: 20px; padding-top: 14px; border-top: 1px solid var(--adm-border-subtle); display: flex; justify-content: space-between; font-size: 0.92rem;">
        <span style="color: var(--adm-text-muted);">Total metode</span>
        <strong style="font-family: var(--adm-font-serif); font-size: 1.25rem;"><?= format_rupiah($total_revenue) ?></strong>
      </div>
    </div>
  </div>

  <!-- Table: Penjualan per Kategori -->
  <div class="card" style="margin-bottom: 24px;">
    <h2 class="card-title" style="margin-bottom: 16px;">Penjualan per kategori</h2>

    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Kategori Produk</th>
            <th>Pesanan</th>
            <th>Pendapatan Produk</th>
            <th>Kontribusi</th>
            <th>Rata-rata</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($filtered_categories)): ?>
            <tr>
              <td colspan="5" style="text-align: center; padding: 20px; color: var(--adm-text-muted);">
                Tidak ada data penjualan yang sesuai dengan filter yang dipilih.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($filtered_categories as $item): ?>
              <?php $kontribusi = $total_revenue > 0 ? round(($item['amount'] / $total_revenue) * 100, 2) : 0; ?>
              <tr>
                <td><strong><?= htmlspecialchars($item['nama']) ?></strong></td>
                <td><?= $item['orders'] ?></td>
                <td style="font-weight: 500;"><?= format_rupiah($item['amount']) ?></td>
                <td><?= str_replace('.', ',', (string)$kontribusi) ?>%</td>
                <td><?= format_rupiah($item['avg']) ?></td>
              </tr>
            <?php endforeach; ?>
            <tr style="background-color: #F7F5F0; font-weight: 600;">
              <td>TOTAL</td>
              <td><?= $total_orders ?></td>
              <td><?= format_rupiah($total_revenue) ?></td>
              <td>100%</td>
              <td><?= format_rupiah($avg_order) ?></td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div style="font-size: 0.78rem; color: var(--adm-text-muted); margin-top: 14px;">
      Pendapatan mencakup paket dan variasi pesanan historis. Biaya layanan <?= format_rupiah($service_fee) ?> dan ongkir <?= format_rupiah($ongkir_fee) ?> dicatat terpisah.
    </div>
  </div>

  <!-- Bottom Summary Strip -->
  <div style="background-color: #EFEAE0; border-radius: var(--adm-radius-sm); padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; font-size: 0.88rem;">
    <div>Pendapatan produk <strong style="color: var(--adm-text-main);"><?= format_rupiah($total_revenue) ?></strong></div>
    <div>Layanan + ongkir <strong style="color: var(--adm-text-main);"><?= format_rupiah($layanan_dan_ongkir) ?></strong></div>
    <div>Total penerimaan lunas <strong style="font-family: var(--adm-font-serif); font-size: 1.3rem; color: var(--adm-primary-dark);"><?= format_rupiah($total_net) ?></strong></div>
  </div>

  <div style="margin-top: 40px; text-align: center; font-size: 0.76rem; color: var(--adm-text-muted);">
    nimantra studio · Data contoh · nimantrastudio12@gmail.com
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
