<?php
/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan
 * 14 / PENGGUNA · Perjalanan Pesanan Saya (Mockup 14)
 * Live connected to MySQL database
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'pesanan';
$page_title = 'Perjalanan Pesanan Saya — Nimantra Studio';

$pdo = getPelangganDB();
$pelanggan = $_SESSION['pelanggan_user'];
$user_id = $pelanggan['id'] ?? 5;
$flash = get_flash_message();

// Default fallback list jika database offline
$orders_data = [];

if ($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT p.*, d.nama_desain, b.no_invoice, b.tgl_pembayaran, b.referensi_pembayaran, b.bukti_pembayaran, b.catatan_pembayaran, b.bukti_diunggah_at, b.catatan_verifikasi, b.metode AS pay_metode, e.nama AS nama_editor 
                               FROM pesanan p 
                               LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain 
                               LEFT JOIN pembayaran b ON p.id_pesanan = b.id_pesanan 
                               LEFT JOIN users e ON p.id_editor = e.id_user 
                               WHERE p.id_user = ? 
                               ORDER BY p.id_pesanan DESC");
        $stmt->execute([$user_id]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $r) {
            $is_aktif = (strtolower($r['status_produksi']) !== 'selesai' && strtolower($r['status_produksi']) !== 'diterima');
            $desain_label = $r['nama_desain'] ?? ($r['jenis_produk'] ?? 'Undangan');
            $nama_produk = $desain_label . ' · ' . ($r['paket_nama'] ?? 'Signature');
            if (!empty($r['jumlah']) && $r['jumlah'] > 1) {
                $nama_produk .= ' ' . $r['jumlah'] . ' pcs';
            }

            $action_type = ($r['status_pembayaran'] !== 'Lunas') ? 'lanjut_bayar' : 'detail_struk';
            $draft_url = 'tinjau-draft.php?id=' . $r['id_pesanan'];
            $struk_url = 'pembayaran-sukses.php?id=' . $r['id_pesanan'];
            $pay_url = 'bayar-qris.php?id=' . $r['id_pesanan'];

            $bukti_file = $r['bukti_pembayaran'] ?? '';
            $bukti_url = '';
            if (!empty($bukti_file)) {
                $p1 = __DIR__ . '/../assets/uploads/bukti_pembayaran/' . basename($bukti_file);
                $p2 = __DIR__ . '/../assets/img/' . basename($bukti_file);
                if (is_file($p1)) {
                    $bukti_url = '../assets/uploads/bukti_pembayaran/' . rawurlencode(basename($bukti_file));
                } elseif (is_file($p2)) {
                    $bukti_url = '../assets/img/' . rawurlencode(basename($bukti_file));
                }
            }

            $tgl_raw = !empty($r['tgl_pesanan']) ? date('Y-m-d', strtotime($r['tgl_pesanan'])) : '2026-10-18';
            $orders_data[] = [
                'id' => (int)$r['id_pesanan'],
                'no_pesanan' => $r['no_pesanan'],
                'nama_produk' => $nama_produk,
                'tanggal' => date('d M Y', strtotime($tgl_raw)),
                'tgl_raw' => $tgl_raw,
                'periode_ym' => substr($tgl_raw, 0, 7),
                'pembayaran_status' => $r['status_pembayaran'],
                'pembayaran_metode' => $r['pay_metode'] ?? ($r['metode_pembayaran'] ?? 'QRIS'),
                'referensi_pembayaran' => $r['referensi_pembayaran'] ?? '',
                'bukti_pembayaran' => $bukti_file,
                'bukti_url' => $bukti_url,
                'catatan_pembayaran' => $r['catatan_pembayaran'] ?? '',
                'catatan_verifikasi' => $r['catatan_verifikasi'] ?? '',
                'proses' => $r['status_produksi'],
                'total' => (float)$r['total_harga'],
                'is_aktif' => $is_aktif,
                'action_type' => $action_type,
                'draft_url' => $draft_url,
                'struk_url' => $struk_url,
                'pay_url' => $pay_url,
                'nama_mempelai' => $r['nama_mempelai'] ?? 'Nadia & Farhan',
                'nama_editor' => $r['nama_editor'] ?? 'Rani Pratiwi',
                'tanggal_acara' => !empty($r['tanggal_acara']) ? format_tanggal_indo($r['tanggal_acara']) : '20 Desember 2026',
                'lokasi_acara' => $r['lokasi_acara'] ?? 'Gedung Puri Begawan · Bogor',
                'progres_persen' => (int)($r['progres_persen'] ?? 40),
                'catatan_revisi' => $r['catatan_revisi'] ?? ''
            ];
        }
    } catch (Exception $e) {}
}

// Fallback jika belum ada pesanan di DB (hanya untuk akun demo Nadia Amalia ID 5)
if (empty($orders_data) && (int)$user_id === 5) {
    $orders_data = [
        [
            'id' => 1,
            'no_pesanan' => 'NMT-2026-0248',
            'nama_produk' => 'Sage Reverie · Website',
            'tanggal' => '18 Okt 2026',
            'periode_ym' => '2026-10',
            'pembayaran_status' => 'Lunas',
            'pembayaran_metode' => 'QRIS',
            'proses' => 'Menunggu persetujuan',
            'total' => 251500,
            'is_aktif' => true,
            'action_type' => 'detail_struk',
            'draft_url' => 'tinjau-draft.php',
            'struk_url' => 'pembayaran-sukses.php',
            'pay_url' => 'bayar-qris.php',
            'nama_mempelai' => 'Nadia & Farhan',
            'progres_persen' => 75
        ],
        [
            'id' => 2,
            'no_pesanan' => 'NMT-2026-0249',
            'nama_produk' => 'Olive Vow · Cetak 200 pcs',
            'tanggal' => '20 Okt 2026',
            'periode_ym' => '2026-10',
            'pembayaran_status' => 'Belum dibayar',
            'pembayaran_metode' => 'QRIS',
            'proses' => 'Menunggu pembayaran',
            'total' => 1737500,
            'is_aktif' => true,
            'action_type' => 'lanjut_bayar',
            'pay_url' => 'bayar-qris.php?id=2',
            'draft_url' => 'tinjau-draft.php?id=2',
            'struk_url' => 'pembayaran-sukses.php?id=2',
            'nama_mempelai' => 'Nadia & Farhan',
            'progres_persen' => 20
        ],
        [
            'id' => 3,
            'no_pesanan' => 'NMT-2026-0211',
            'nama_produk' => 'Ivory Letter · Grafis',
            'tanggal' => '02 Okt 2026',
            'periode_ym' => '2026-10',
            'pembayaran_status' => 'Lunas',
            'pembayaran_metode' => 'DANA',
            'proses' => 'Selesai',
            'total' => 131500,
            'is_aktif' => false,
            'action_type' => 'detail_struk',
            'draft_url' => 'ulasan.php',
            'struk_url' => 'transaksi.php?inv=INV/2026/1002/0211',
            'pay_url' => '#',
            'nama_mempelai' => 'Nadia & Farhan',
            'progres_persen' => 100
        ],
        [
            'id' => 4,
            'no_pesanan' => 'NMT-2026-0187',
            'nama_produk' => 'Petal Motion · Video simple',
            'tanggal' => '25 Sep 2026',
            'periode_ym' => '2026-09',
            'pembayaran_status' => 'Lunas',
            'pembayaran_metode' => 'GoPay',
            'proses' => 'Selesai',
            'total' => 101500,
            'is_aktif' => false,
            'action_type' => 'detail_struk',
            'draft_url' => 'ulasan.php',
            'struk_url' => 'transaksi.php?inv=INV/2026/0925/0187',
            'pay_url' => '#',
            'nama_mempelai' => 'Nadia & Farhan',
            'progres_persen' => 100
        ],
        [
            'id' => 5,
            'no_pesanan' => 'NMT-2026-0162',
            'nama_produk' => 'Kirana Paper · Cetak 100 pcs',
            'tanggal' => '14 Sep 2026',
            'periode_ym' => '2026-09',
            'pembayaran_status' => 'Lunas',
            'pembayaran_metode' => 'QRIS',
            'proses' => 'Diterima',
            'total' => 382500,
            'is_aktif' => false,
            'action_type' => 'detail_struk',
            'draft_url' => 'ulasan.php',
            'struk_url' => 'transaksi.php?inv=INV/2026/0914/0162',
            'pay_url' => '#',
            'nama_mempelai' => 'Nadia & Farhan',
            'progres_persen' => 100
        ]
    ];
}

// Dynamic Counts
$count_semua = count($orders_data);
$count_aktif = 0;
$count_selesai = 0;
foreach ($orders_data as $o) {
    if ($o['is_aktif']) $count_aktif++;
    else $count_selesai++;
}

$active_tab = $_GET['tab'] ?? 'semua';
$search_query = trim($_GET['q'] ?? '');

// Bangun daftar periode pembelian secara dinamis (selalu up to date dengan bulan berjalan & tanggal pesanan)
$bulan_indo = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
$period_keys = [date('Y-m')];
for ($i = 1; $i <= 2; $i++) {
    $period_keys[] = date('Y-m', strtotime("-{$i} months"));
}
foreach ($orders_data as $ord) {
    if (!empty($ord['periode_ym'])) {
        $period_keys[] = $ord['periode_ym'];
    }
}
$period_keys = array_values(array_unique($period_keys));
rsort($period_keys);

$period_options = [];
foreach ($period_keys as $ym) {
    $parts = explode('-', $ym);
    if (count($parts) === 2) {
        $yr = $parts[0];
        $mo = $parts[1];
        $period_options[$ym] = ($bulan_indo[$mo] ?? $mo) . ' ' . $yr;
    }
}

$periode_filter = $_GET['periode'] ?? 'semua';
if ($periode_filter !== 'semua' && !isset($period_options[$periode_filter])) {
    $periode_filter = 'semua';
}

$filtered_orders = [];
foreach ($orders_data as $ord) {
    if ($active_tab === 'aktif' && !$ord['is_aktif']) continue;
    if ($active_tab === 'selesai' && $ord['is_aktif']) continue;

    if ($periode_filter !== 'semua' && ($ord['periode_ym'] ?? '') !== $periode_filter) {
        continue;
    }

    if ($search_query !== '') {
        $term = strtolower($search_query);
        if (strpos(strtolower($ord['no_pesanan']), $term) === false && 
            strpos(strtolower($ord['nama_produk']), $term) === false) {
            continue;
        }
    }
    $filtered_orders[] = $ord;
}

// Selected focus order (primary active)
$focus_order = $orders_data[0] ?? null;
foreach ($orders_data as $o) {
    if ($o['no_pesanan'] === 'NMT-2026-0248' || $o['is_aktif']) {
        $focus_order = $o;
        break;
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="user-main">
  <!-- Top Meta Breadcrumb -->
  <div class="page-top-meta">14 / PENGGUNA · Pesanan saya</div>

  <?php if ($flash): ?>
    <div class="flash-alert flash-alert-<?= htmlspecialchars($flash['type']) ?>" style="margin-bottom: 20px;">
      <span><?= htmlspecialchars($flash['text']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer;">✕</button>
    </div>
  <?php endif; ?>

  <!-- Page Header -->
  <div class="page-header-row" style="margin-bottom: 22px;">
    <div>
      <h1 class="page-title" style="margin-bottom: 6px;">Perjalanan pesanan saya</h1>
      <p class="page-subtitle" style="margin: 0;">Hanya pesanan milik Nadia Amalia. Pantau proses dan temukan struk Anda.</p>
    </div>
    <div>
      <a href="katalog.php" class="btn-primary" style="padding: 10px 18px; font-size: 0.86rem; display: inline-flex; align-items: center; gap: 6px;">
        <span style="font-size: 1.1rem; line-height: 1;">+</span> Pesan baru
      </a>
    </div>
  </div>

  <!-- Tab Filter Bar with Live Counts -->
  <?php
    $tab_qs = '';
    if ($search_query !== '') $tab_qs .= '&q=' . urlencode($search_query);
    if ($periode_filter !== 'semua') $tab_qs .= '&periode=' . urlencode($periode_filter);
  ?>
  <div class="usr-tabs-wrap" style="margin-bottom: 18px;">
    <a href="pesanan.php?tab=semua<?= $tab_qs ?>" class="review-tab-btn <?= ($active_tab === 'semua') ? 'active' : '' ?>">
      Semua (<?= $count_semua ?>)
    </a>
    <a href="pesanan.php?tab=aktif<?= $tab_qs ?>" class="review-tab-btn <?= ($active_tab === 'aktif') ? 'active' : '' ?>">
      Aktif (<?= $count_aktif ?>)
    </a>
    <a href="pesanan.php?tab=selesai<?= $tab_qs ?>" class="review-tab-btn <?= ($active_tab === 'selesai') ? 'active' : '' ?>">
      Selesai (<?= $count_selesai ?>)
    </a>
  </div>

  <!-- Search & Period Filter Inputs -->
  <form method="GET" action="pesanan.php" class="usr-filter-bar" style="margin-bottom: 24px;">
    <input type="hidden" name="tab" value="<?= htmlspecialchars($active_tab) ?>">
    <div>
      <div style="position: relative;">
        <span style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--usr-text-muted); font-size: 0.85rem;">🔍</span>
        <input type="text" name="q" value="<?= htmlspecialchars($search_query) ?>" placeholder="Nomor pesanan atau nama desain" class="form-control-custom" style="padding-left: 38px;">
      </div>
    </div>
    <div>
      <div style="position: relative;">
        <select name="periode" class="form-control-custom" style="cursor: pointer; appearance: auto;" onchange="this.form.submit()">
          <option value="semua" <?= ($periode_filter === 'semua') ? 'selected' : '' ?>>Semua Periode</option>
          <?php foreach ($period_options as $ym => $label): ?>
            <option value="<?= htmlspecialchars($ym) ?>" <?= ($periode_filter === $ym) ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </form>

  <!-- Card: Daftar Pesanan Saya -->
  <div class="profile-card" style="padding: 0; overflow: hidden; margin-bottom: 28px;">
    <div style="padding: 20px 24px 14px; border-bottom: 1px solid var(--usr-border-subtle);">
      <h2 style="font-family: var(--usr-font-serif); font-size: 1.45rem; font-weight: 500; color: var(--usr-text-main); margin: 0;">
        Daftar pesanan saya
      </h2>
    </div>

    <div class="table-responsive">
    <table class="activity-table">
      <thead>
        <tr>
          <th style="padding: 14px 24px; font-size: 0.72rem; letter-spacing: 0.08em; text-transform: uppercase;">PESANAN / PRODUK</th>
          <th style="font-size: 0.72rem; letter-spacing: 0.08em; text-transform: uppercase;">TANGGAL</th>
          <th style="font-size: 0.72rem; letter-spacing: 0.08em; text-transform: uppercase;">PEMBAYARAN</th>
          <th style="font-size: 0.72rem; letter-spacing: 0.08em; text-transform: uppercase;">PROSES</th>
          <th style="font-size: 0.72rem; letter-spacing: 0.08em; text-transform: uppercase;">TOTAL</th>
          <th style="text-align: right; padding-right: 24px; font-size: 0.72rem; letter-spacing: 0.08em; text-transform: uppercase;">AKSI</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($filtered_orders)): ?>
          <tr>
            <td colspan="6" style="padding: 30px; text-align: center; color: var(--usr-text-muted);">
              Tidak ada pesanan pada filter ini.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($filtered_orders as $ord): ?>
            <tr>
              <!-- PESANAN / PRODUK -->
              <td style="padding: 16px 24px;">
                <div style="font-weight: 600; font-family: monospace; font-size: 0.84rem; color: var(--usr-text-main);">
                  <?= htmlspecialchars($ord['no_pesanan']) ?>
                </div>
                <div style="font-size: 0.78rem; color: var(--usr-text-muted); margin-top: 2px;">
                  <?= htmlspecialchars($ord['nama_produk']) ?>
                </div>
              </td>

              <!-- TANGGAL -->
              <td style="font-size: 0.82rem; color: var(--usr-text-main);">
                <?= htmlspecialchars($ord['tanggal']) ?>
              </td>

              <!-- PEMBAYARAN -->
              <td>
                <?php if ($ord['pembayaran_status'] === 'Lunas'): ?>
                  <div style="font-size: 0.82rem; color: #2E5B35; font-weight: 500;">
                    Lunas · <?= htmlspecialchars($ord['pembayaran_metode']) ?>
                  </div>
                <?php elseif ($ord['pembayaran_status'] === 'Perlu verifikasi'): ?>
                  <div style="font-size: 0.82rem; color: #94621A; font-weight: 600;">
                    Perlu verifikasi
                  </div>
                  <div style="font-size: 0.72rem; color: var(--usr-text-muted);">
                    Bukti terkirim · Menunggu Admin
                  </div>
                <?php else: ?>
                  <div style="font-size: 0.82rem; color: #B35C1E; font-weight: 500;">
                    <?= htmlspecialchars($ord['pembayaran_status']) ?>
                  </div>
                  <?php if (!empty($ord['catatan_verifikasi'])): ?>
                    <div style="font-size: 0.72rem; color: #A63A2B;">Perlu unggah ulang</div>
                  <?php endif; ?>
                <?php endif; ?>
              </td>

              <!-- PROSES -->
              <td>
                <?php if ($ord['proses'] === 'Menunggu persetujuan'): ?>
                  <span style="display: inline-flex; align-items: center; gap: 5px; font-size: 0.78rem; color: #8A6D3B; background: #FAF2DF; padding: 3px 8px; border-radius: 4px; font-weight: 500;">
                    Menunggu persetujuan
                  </span>
                <?php elseif ($ord['pembayaran_status'] === 'Perlu verifikasi'): ?>
                  <span style="font-size: 0.8rem; color: #94621A;">
                    Menunggu verifikasi
                  </span>
                <?php elseif ($ord['proses'] === 'Menunggu pembayaran' || $ord['pembayaran_status'] !== 'Lunas'): ?>
                  <span style="font-size: 0.8rem; color: var(--usr-text-muted);">
                    Menunggu pembayaran
                  </span>
                <?php elseif ($ord['proses'] === 'Selesai'): ?>
                  <span style="font-size: 0.8rem; color: #2E5B35; font-weight: 500;">
                    Selesai
                  </span>
                <?php else: ?>
                  <span style="font-size: 0.8rem; color: var(--usr-text-main);">
                    <?= htmlspecialchars($ord['proses']) ?>
                  </span>
                <?php endif; ?>
              </td>

              <!-- TOTAL -->
              <td style="font-family: var(--usr-font-serif); font-size: 1.15rem; font-weight: 600; color: var(--usr-primary-dark);">
                <?= format_rupiah($ord['total']) ?>
              </td>

              <!-- AKSI (REQUIREMENT 2: Action Targets) -->
              <td style="text-align: right; padding-right: 24px;">
                <?php if ($ord['pembayaran_status'] !== 'Lunas'): ?>
                  <div style="display: flex; gap: 8px; justify-content: flex-end; align-items: center; flex-wrap: wrap;">
                    <button type="button" onclick='openUploadBuktiModal(<?= htmlspecialchars(json_encode($ord), ENT_QUOTES, "UTF-8") ?>)' class="btn-outline" style="padding: 4px 10px; font-size: 0.76rem; cursor: pointer; background: #fff;">
                      <?= ($ord['pembayaran_status'] === 'Perlu verifikasi') ? 'Lihat / ubah bukti' : '↑ Kirim bukti bayar' ?>
                    </button>
                    <a href="<?= htmlspecialchars($ord['pay_url']) ?>" style="display: inline-block; font-size: 0.78rem; color: #2E5B35; font-weight: 600; text-decoration: underline;">
                      <?= ($ord['pembayaran_status'] === 'Perlu verifikasi') ? 'Detail bayar' : 'Lanjut bayar' ?>
                    </a>
                  </div>
                <?php else: ?>
                  <div style="display: flex; gap: 10px; justify-content: flex-end; align-items: center; font-size: 0.82rem; flex-wrap: wrap;">
                    <?php if (in_array(strtolower($ord['proses'] ?? ''), ['selesai', 'diterima'], true)): ?>
                      <a href="../undangan.php?id=<?= (int)$ord['id'] ?>" target="_blank" style="color: #2E7D32; font-weight: 600; text-decoration: none;">
                        Lihat hasil ↗
                      </a>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars($ord['draft_url']) ?>" style="color: var(--usr-text-main); font-weight: 500; text-decoration: none;">
                      Detail ↗
                    </a>
                    <a href="<?= htmlspecialchars($ord['struk_url']) ?>" style="color: var(--usr-text-muted); text-decoration: underline;">
                      Lihat struk
                    </a>
                  </div>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
    </div>

    <div style="padding: 12px 24px; background: rgba(0,0,0,0.01); border-top: 1px solid var(--usr-border-subtle); font-size: 0.76rem; color: var(--usr-text-muted);">
      Menampilkan <?= count($filtered_orders) ?> dari <?= $count_semua ?> pesanan · Seluruh nominal termasuk biaya layanan.
    </div>
  </div>

  <?php if ($focus_order): ?>
  <?php
    $f_st_prod = strtolower(trim($focus_order['proses'] ?? ''));
    $f_st_bayar = strtolower(trim($focus_order['pembayaran_status'] ?? ''));
    $f_is_paid = ($f_st_bayar === 'lunas');
    $f_is_verif = ($f_st_bayar === 'perlu verifikasi');
    $f_is_done = in_array($f_st_prod, ['selesai', 'diterima'], true);
    $f_is_ready = in_array($f_st_prod, ['siap terbit', 'siap_terbit'], true);
    $f_is_wait_app = ($f_st_prod === 'menunggu persetujuan');
    $f_mempelai = $focus_order['nama_mempelai'] ?? 'Nadia & Farhan';
    $f_parts = array_map('trim', explode('&', $f_mempelai, 2));
    $f_m1 = $f_parts[0] ?: $f_mempelai;
    $f_m2 = $f_parts[1] ?? '';
    $f_tgl = $focus_order['tanggal_acara'] ?? '20 Desember 2026';
    $f_lok = $focus_order['lokasi_acara'] ?? 'Gedung Puri Begawan · Bogor';
    $f_ed = $focus_order['nama_editor'] ?? 'Rani Pratiwi';
    $f_pct = $f_is_done ? 100 : ($f_is_ready ? 90 : ($f_is_wait_app ? 75 : ($f_is_paid ? max(40, (int)($focus_order['progres_persen'] ?? 40)) : ($f_is_verif ? 25 : 15))));
  ?>
  <!-- Lower Section Card: Pesanan Terpilih Focus -->
  <div class="profile-card usr-card-padded" style="background-color: #FAF7F2; border: 1px solid var(--usr-border-card);">
    <div class="usr-meta-row" style="margin-bottom: 20px;">
      <h3 style="font-family: var(--usr-font-serif); font-size: 1.45rem; font-weight: 500; color: var(--usr-text-main); margin: 0;">
        Pesanan terpilih · <?= htmlspecialchars($focus_order['no_pesanan']) ?>
      </h3>
      <?php if ($f_is_done): ?>
        <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.76rem; color: #2E7D32; background: #E8F5E9; padding: 4px 10px; border-radius: 20px; font-weight: 600;">
          <span style="font-size: 0.6rem;">●</span> Selesai · Diterbitkan
        </span>
      <?php elseif ($f_is_paid): ?>
        <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.76rem; color: #2E5B35; background: #E8F0E8; padding: 4px 10px; border-radius: 20px; font-weight: 500;">
          <span style="font-size: 0.6rem;">●</span> Pembayaran - Lunas
        </span>
      <?php elseif ($f_is_verif): ?>
        <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.76rem; color: #94621A; background: #FDF3E1; padding: 4px 10px; border-radius: 20px; font-weight: 600;">
          <span style="font-size: 0.6rem;">●</span> Menunggu verifikasi Admin
        </span>
      <?php else: ?>
        <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.76rem; color: #B35C1E; background: #FAF2DF; padding: 4px 10px; border-radius: 20px; font-weight: 500;">
          <span style="font-size: 0.6rem;">●</span> Menunggu pembayaran
        </span>
      <?php endif; ?>
    </div>

    <div class="usr-order-focus-grid">
      <!-- Thumbnail Cover -->
      <div style="background: #EFECE6; border: 1px solid var(--usr-border-card); border-radius: var(--usr-radius-sm); padding: 18px 12px; text-align: center;">
        <div style="font-size: 0.55rem; letter-spacing: 0.15em; text-transform: uppercase; color: var(--usr-text-muted); margin-bottom: 4px;">
          PERNIKAHAN
        </div>
        <div style="font-family: var(--usr-font-serif); font-size: 1.35rem; font-style: italic; color: var(--usr-text-main); line-height: 1.2; margin-bottom: 6px;">
          <?php if ($f_m2 !== ''): ?>
            <?= htmlspecialchars($f_m1) ?><br><span style="font-size: 0.9rem; font-style: normal;">&amp;</span><br><?= htmlspecialchars($f_m2) ?>
          <?php else: ?>
            <?= htmlspecialchars($f_mempelai) ?>
          <?php endif; ?>
        </div>
        <div style="font-size: 0.62rem; color: var(--usr-text-muted);">
          <?= htmlspecialchars(strtoupper($f_tgl)) ?><br><?= htmlspecialchars($f_lok) ?>
        </div>
      </div>

      <!-- Detail Progres & Tindakan -->
      <div>
        <h4 style="font-family: var(--usr-font-serif); font-size: 1.6rem; font-weight: 500; color: var(--usr-text-main); margin-bottom: 4px;">
          <?= htmlspecialchars($f_mempelai) ?>
        </h4>
        <div style="font-size: 0.82rem; color: var(--usr-text-muted); margin-bottom: 14px;">
          Editor: <strong style="color: var(--usr-text-main);"><?= htmlspecialchars($f_ed) ?></strong> &nbsp;·&nbsp; Acara: <strong style="color: var(--usr-text-main);"><?= htmlspecialchars($f_tgl) ?> · <?= htmlspecialchars($f_lok) ?></strong>
        </div>

        <!-- Stepper -->
        <div style="margin-bottom: 16px;">
          <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 6px 10px; font-size: 0.75rem; color: var(--usr-text-muted); margin-bottom: 6px;">
            <span style="color: var(--usr-primary-dark); font-weight: 500;">✓ Pesanan dibuat</span>
            <span style="<?= $f_is_paid ? 'color: var(--usr-primary-dark); font-weight: 500;' : 'color: var(--usr-primary-dark); font-weight: 700; text-decoration: underline;' ?>"><?= $f_is_paid ? '✓ Pembayaran' : 'Pembayaran' ?></span>
            <span style="<?= ($f_is_wait_app || $f_is_ready || $f_is_done) ? 'color: var(--usr-primary-dark); font-weight: 500;' : ($f_is_paid ? 'color: var(--usr-primary-dark); font-weight: 700; text-decoration: underline;' : '') ?>"><?= ($f_is_wait_app || $f_is_ready || $f_is_done) ? '✓ Desain' : 'Desain' ?></span>
            <span style="<?= ($f_is_ready || $f_is_done) ? 'color: var(--usr-primary-dark); font-weight: 500;' : ($f_is_wait_app ? 'color: var(--usr-primary-dark); font-weight: 700; text-decoration: underline;' : '') ?>"><?= ($f_is_ready || $f_is_done) ? '✓ Persetujuan' : 'Persetujuan' ?></span>
            <span style="<?= $f_is_done ? 'color: #2E7D32; font-weight: 700;' : ($f_is_ready ? 'color: var(--usr-primary-dark); font-weight: 700; text-decoration: underline;' : '') ?>"><?= $f_is_done ? '✓ Selesai' : ($f_is_ready ? 'Siap Terbit' : 'Selesai') ?></span>
          </div>
          <div style="height: 4px; background: #E0DDD5; border-radius: 2px; position: relative;">
            <div style="position: absolute; left: 0; top: 0; height: 100%; width: <?= $f_pct ?>%; background: <?= $f_is_done ? '#2E7D32' : 'var(--usr-primary)' ?>; border-radius: 2px;"></div>
          </div>
        </div>

        <div style="font-size: 0.82rem; color: var(--usr-text-body); background: #FAF7EE; border-left: 3px solid <?= $f_is_done ? '#2E7D32' : ($f_is_verif ? '#C48A2B' : 'var(--usr-primary)') ?>; padding: 8px 12px; border-radius: 0 4px 4px 0; margin-bottom: 18px;">
          <?php if ($f_is_done): ?>
            Undangan telah resmi disetujui &amp; diterbitkan oleh Editor studio. Siap dibagikan ke para tamu undangan.
          <?php elseif ($f_is_ready): ?>
            Draft undangan telah Anda setujui dan menunggu proses penerbitan oleh Editor studio.
          <?php elseif ($f_is_wait_app): ?>
            Draft revisi terbaru dikirim oleh Editor. Persetujuan Anda dibutuhkan sebelum terbit ke domain tamu.
          <?php elseif ($f_is_paid): ?>
            Pesanan Anda sedang dipersiapkan dan dikerjakan oleh Editor studio.
          <?php elseif ($f_is_verif): ?>
            Bukti pembayaran Anda telah diterima sistem dan sedang menunggu verifikasi oleh Admin studio.
          <?php elseif (!empty($focus_order['catatan_verifikasi'])): ?>
            <strong>Bukti pembayaran sebelumnya ditolak:</strong> <?= htmlspecialchars($focus_order['catatan_verifikasi']) ?>. Silakan kirim ulang bukti pembayaran.
          <?php else: ?>
            Selesaikan pembayaran dan kirim bukti transfer agar pesanan dapat diverifikasi Admin dan diproses Editor studio.
          <?php endif; ?>
        </div>

        <!-- Action Buttons -->
        <div class="usr-action-row">
          <?php if ($f_is_done): ?>
            <a href="../undangan.php?id=<?= (int)$focus_order['id'] ?>" target="_blank" class="btn-primary" style="padding: 10px 20px; font-size: 0.84rem; background: #2E7D32; border-color: #2E7D32;">
              Lihat undangan terbit ↗
            </a>
          <?php elseif (!$f_is_paid): ?>
            <button type="button" onclick='openUploadBuktiModal(<?= htmlspecialchars(json_encode($focus_order), ENT_QUOTES, "UTF-8") ?>)' class="btn-primary" style="padding: 10px 20px; font-size: 0.84rem; cursor: pointer;">
              <?= $f_is_verif ? 'Lihat / ubah bukti bayar' : '↑ Kirim bukti pembayaran' ?>
            </button>
            <a href="<?= htmlspecialchars($focus_order['pay_url']) ?>" class="btn-outline" style="padding: 10px 20px; font-size: 0.84rem;">
              Halaman bayar →
            </a>
          <?php else: ?>
            <a href="<?= htmlspecialchars($focus_order['draft_url']) ?>" class="btn-primary" style="padding: 10px 20px; font-size: 0.84rem;">
              <?= $f_is_wait_app ? 'Tinjau &amp; setujui draft →' : 'Lihat detail draft →' ?>
            </a>
          <?php endif; ?>
          <a href="<?= htmlspecialchars($focus_order['struk_url']) ?>" class="btn-outline" style="padding: 10px 20px; font-size: 0.84rem;">
            Lihat struk
          </a>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Footnote -->
  <div style="font-size: 0.75rem; color: var(--usr-text-muted); text-align: center; margin-top: 36px; padding-top: 18px; border-top: 1px solid var(--usr-border-subtle);">
    nimantra studio · Data contoh · nimantrastudio12@gmail.com
  </div>
</main>

<!-- Modal Upload Bukti Pembayaran Pelanggan -->
<div id="modalUploadBukti" class="usr-modal-overlay">
  <div class="usr-modal-box usr-modal-box--sm">
    <div class="usr-modal-header">
      <h3 style="font-family:var(--usr-font-serif); font-size:1.4rem; font-weight:500; margin:0; color:var(--usr-text-main);">Kirim Bukti Pembayaran</h3>
      <button type="button" class="usr-modal-close" onclick="closeUploadBuktiModal()" aria-label="Tutup modal">&times;</button>
    </div>

    <div style="background:#EFEAE0; border-radius:8px; padding:12px 14px; margin-bottom:14px; font-size:0.82rem;">
      <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
        <span style="color:var(--usr-text-muted);">No. Pesanan</span>
        <strong id="mdlBuktiNoPesanan">-</strong>
      </div>
      <div style="display:flex; justify-content:space-between;">
        <span style="color:var(--usr-text-muted);">Total Tagihan</span>
        <strong id="mdlBuktiTotal" style="color:var(--usr-primary-dark);">-</strong>
      </div>
    </div>

    <div id="mdlBuktiRejectAlert" style="display:none; background:#FDECEA; border:1px solid #E5A9A2; border-radius:8px; padding:10px 12px; font-size:0.8rem; color:#7F261E; margin-bottom:12px;"></div>
    <div id="mdlBuktiExistingBox" style="display:none; background:#FDF6E8; border:1px solid #EAD0A8; border-radius:8px; padding:10px 12px; font-size:0.8rem; color:#6E4A16; margin-bottom:12px;"></div>

    <form action="actions.php" method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="upload_payment_proof">
      <input type="hidden" name="id_pesanan" id="mdlBuktiOrderId" value="">
      <input type="hidden" name="redirect" value="pesanan.php">

      <div style="margin-bottom:12px;">
        <label style="display:block; font-size:0.78rem; color:var(--usr-text-muted); margin-bottom:4px;">Metode Pembayaran *</label>
        <select name="metode_pembayaran" id="mdlBuktiMetode" class="form-control-custom" required>
          <option value="QRIS">QRIS</option>
          <option value="DANA">DANA</option>
          <option value="GoPay">GoPay</option>
          <option value="Transfer Bank">Transfer Bank</option>
        </select>
      </div>

      <div style="margin-bottom:12px;">
        <label style="display:block; font-size:0.78rem; color:var(--usr-text-muted); margin-bottom:4px;">Nama Pengirim / No. Referensi</label>
        <input type="text" name="referensi_pembayaran" id="mdlBuktiRef" class="form-control-custom" placeholder="Contoh: Nadia / REF-12345">
      </div>

      <div style="margin-bottom:12px;">
        <label style="display:block; font-size:0.78rem; color:var(--usr-text-muted); margin-bottom:4px;">Unggah Bukti Transfer (JPG, PNG, WEBP, PDF · maks 5 MB) *</label>
        <input type="file" name="bukti_pembayaran" id="mdlBuktiFile" accept=".jpg,.jpeg,.png,.webp,.gif,.pdf" class="form-control-custom" onchange="previewModalBukti(this)" required style="padding:8px 10px;">
        <div id="mdlBuktiPreview" style="display:none; margin-top:8px; padding:8px; background:#fff; border:1px dashed var(--usr-border-card); border-radius:6px;"></div>
      </div>

      <div style="margin-bottom:16px;">
        <label style="display:block; font-size:0.78rem; color:var(--usr-text-muted); margin-bottom:4px;">Catatan Tambahan (opsional)</label>
        <textarea name="catatan_pembayaran" id="mdlBuktiCatatan" rows="2" class="form-control-custom" placeholder="Misal: Sudah transfer lunas via BCA Mobile"></textarea>
      </div>

      <div class="usr-action-row" style="justify-content: flex-end;">
        <button type="button" onclick="closeUploadBuktiModal()" class="btn-outline btn-sm" style="padding:8px 16px; cursor:pointer;">Batal</button>
        <button type="submit" class="btn-primary" style="padding:8px 18px; font-size:0.84rem; cursor:pointer;">Kirim Bukti Pembayaran →</button>
      </div>
    </form>
  </div>
</div>

<script>
function openUploadBuktiModal(ord) {
  if (!ord) return;
  document.getElementById('mdlBuktiOrderId').value = ord.id || '';
  document.getElementById('mdlBuktiNoPesanan').textContent = ord.no_pesanan || '-';
  document.getElementById('mdlBuktiTotal').textContent = 'Rp' + Number(ord.total || 0).toLocaleString('id-ID');
  document.getElementById('mdlBuktiMetode').value = ord.pembayaran_metode || 'QRIS';
  document.getElementById('mdlBuktiRef').value = ord.referensi_pembayaran || '';
  document.getElementById('mdlBuktiCatatan').value = ord.catatan_pembayaran || '';
  document.getElementById('mdlBuktiFile').value = '';
  document.getElementById('mdlBuktiPreview').style.display = 'none';
  document.getElementById('mdlBuktiPreview').innerHTML = '';

  const rejBox = document.getElementById('mdlBuktiRejectAlert');
  if (ord.catatan_verifikasi) {
    rejBox.style.display = 'block';
    rejBox.innerHTML = '<strong>Catatan penolakan Admin:</strong> ' + escapeHtml(ord.catatan_verifikasi);
  } else {
    rejBox.style.display = 'none';
  }

  const extBox = document.getElementById('mdlBuktiExistingBox');
  if (ord.bukti_url) {
    extBox.style.display = 'block';
    if (ord.bukti_url.toLowerCase().endsWith('.pdf')) {
      extBox.innerHTML = '<div>Bukti sebelumnya sudah terunggah: <a href="' + ord.bukti_url + '" target="_blank" style="font-weight:600; text-decoration:underline;">Lihat PDF ↗</a></div>';
    } else {
      extBox.innerHTML = '<div style="margin-bottom:6px;">Bukti pembayaran yang sudah dikirim:</div><a href="' + ord.bukti_url + '" target="_blank"><img src="' + ord.bukti_url + '" alt="Bukti" style="max-height:120px; border-radius:6px; border:1px solid #DFC9A6;"></a>';
    }
  } else {
    extBox.style.display = 'none';
  }

  document.getElementById('modalUploadBukti').classList.add('active');
  document.body.classList.add('no-scroll');
}

function closeUploadBuktiModal() {
  document.getElementById('modalUploadBukti').classList.remove('active');
  document.body.classList.remove('no-scroll');
}

function previewModalBukti(input) {
  const box = document.getElementById('mdlBuktiPreview');
  box.innerHTML = '';
  if (!input.files || !input.files[0]) {
    box.style.display = 'none';
    return;
  }
  const f = input.files[0];
  box.style.display = 'block';
  if (f.type === 'application/pdf' || f.name.toLowerCase().endsWith('.pdf')) {
    box.innerHTML = '<div style="font-size:0.78rem; color:var(--usr-primary-dark); font-weight:500;">📄 File PDF dipilih: ' + escapeHtml(f.name) + '</div>';
  } else {
    const reader = new FileReader();
    reader.onload = function(e) {
      box.innerHTML = '<img src="' + e.target.result + '" alt="Preview" style="max-height:150px; border-radius:6px; display:block;">';
    };
    reader.readAsDataURL(f);
  }
}

function escapeHtml(str) {
  return String(str).replace(/[&<>"']/g, function(m) {
    return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[m];
  });
}

document.getElementById('modalUploadBukti').addEventListener('click', function(e) {
  if (e.target === this) closeUploadBuktiModal();
});
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    const m = document.getElementById('modalUploadBukti');
    if (m && m.classList.contains('active')) closeUploadBuktiModal();
  }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
