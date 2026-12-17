<?php
/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan
 * 15 / PENGGUNA · Riwayat Pembayaran Saya & Struk (Mockup 15)
 * Live connected to MySQL database
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'transaksi';
$page_title = 'Riwayat Transaksi & Struk — Nimantra Studio';

$pdo = getPelangganDB();
$pelanggan = $_SESSION['pelanggan_user'];
$user_id = $pelanggan['id'] ?? 5;
$flash = get_flash_message();

// Inisialisasi data transaksi
$transactions = [];

if ($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT b.*, p.no_pesanan, p.paket_nama, p.jumlah, p.jenis_produk, p.total_harga as p_total, p.subtotal as p_subtotal, p.biaya_layanan as p_layanan, d.nama_desain 
                               FROM pembayaran b 
                               JOIN pesanan p ON b.id_pesanan = p.id_pesanan 
                               LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain 
                               WHERE p.id_user = ? 
                               ORDER BY b.id_pembayaran DESC");
        $stmt->execute([$user_id]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $r) {
            $is_lunas = ($r['status_pembayaran'] === 'Lunas');
            $desain_label = $r['nama_desain'] ?? ($r['jenis_produk'] ?? 'Sage Reverie');
            $desain_full = $desain_label . ' · ' . ($r['paket_nama'] ?? 'Signature');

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

            $transactions[] = [
                'id_pesanan' => (int)$r['id_pesanan'],
                'tgl' => date('d M Y', strtotime($r['tgl_pembayaran'] ?: ($r['created_at'] ?? 'now'))),
                'invoice' => $r['no_invoice'],
                'no_pesanan' => $r['no_pesanan'],
                'desain' => $desain_full,
                'jumlah_ket' => 'Jumlah ' . ($r['jumlah'] ?? 1) . ' undangan ' . strtolower($r['jenis_produk'] ?? 'website'),
                'subtotal' => (float)($r['p_subtotal'] ?: ($r['jumlah_bayar'] - 2500)),
                'biaya_layanan' => (float)($r['p_layanan'] ?: 2500),
                'metode' => $r['metode'],
                'nominal' => (float)$r['jumlah_bayar'],
                'status' => $r['status_pembayaran'],
                'tgl_bayar' => $is_lunas ? date('d F Y, H.i', strtotime($r['tgl_pembayaran'] ?: 'now')) . ' WIB' : (!empty($r['tgl_pembayaran']) ? date('d F Y, H.i', strtotime($r['tgl_pembayaran'])) . ' WIB' : '-'),
                'ref_bayar' => $r['referensi_pembayaran'] ?? ('NMT-PAY-' . substr($r['no_pesanan'], -4)),
                'bukti_url' => $bukti_url,
                'catatan_verifikasi' => $r['catatan_verifikasi'] ?? '',
                'action_type' => $is_lunas ? 'struk' : 'bayar',
                'pay_url' => 'bayar-qris.php?id=' . $r['id_pesanan']
            ];
        }
    } catch (Exception $e) {}
}

// Fallback jika database belum ada data pembayaran (khusus akun demo Nadia Amalia ID 5)
if (empty($transactions) && (int)$user_id === 5) {
    $transactions = [
        [
            'id_pesanan' => 1,
            'tgl' => '18 Okt 2026',
            'invoice' => 'INV/2026/1018/0248',
            'no_pesanan' => 'NMT-2026-0248',
            'desain' => 'Sage Reverie · Website Signature',
            'jumlah_ket' => 'Jumlah 1 undangan website',
            'subtotal' => 249000,
            'biaya_layanan' => 2500,
            'metode' => 'QRIS',
            'nominal' => 251500,
            'status' => 'Lunas',
            'tgl_bayar' => '18 Oktober 2026, 14.32 WIB',
            'ref_bayar' => 'NMT-PAY-0248',
            'action_type' => 'struk'
        ],
        [
            'id_pesanan' => 2,
            'tgl' => '20 Okt 2026',
            'invoice' => 'INV/2026/1020/0249',
            'no_pesanan' => 'NMT-2026-0249',
            'desain' => 'Olive Vow · Cetak 200 pcs',
            'jumlah_ket' => 'Jumlah 200 pcs kartu cetak',
            'subtotal' => 1735000,
            'biaya_layanan' => 2500,
            'metode' => 'QRIS',
            'nominal' => 1737500,
            'status' => 'Menunggu',
            'tgl_bayar' => '-',
            'ref_bayar' => 'NMT-PAY-0249',
            'action_type' => 'bayar',
            'pay_url' => 'bayar-qris.php?id=2'
        ],
        [
            'id_pesanan' => 11,
            'tgl' => '02 Okt 2026',
            'invoice' => 'INV/2026/1002/0211',
            'no_pesanan' => 'NMT-2026-0211',
            'desain' => 'Ivory Letter · Grafis Eksklusif',
            'jumlah_ket' => 'Jumlah 1 bundle desain grafis',
            'subtotal' => 129000,
            'biaya_layanan' => 2500,
            'metode' => 'DANA',
            'nominal' => 131500,
            'status' => 'Lunas',
            'tgl_bayar' => '02 Oktober 2026, 10.15 WIB',
            'ref_bayar' => 'NMT-PAY-0211',
            'action_type' => 'struk'
        ],
        [
            'id_pesanan' => 12,
            'tgl' => '25 Sep 2026',
            'invoice' => 'INV/2026/0925/0187',
            'no_pesanan' => 'NMT-2026-0187',
            'desain' => 'Petal Motion · Video simple',
            'jumlah_ket' => 'Jumlah 1 video undangan 30s',
            'subtotal' => 99000,
            'biaya_layanan' => 2500,
            'metode' => 'GoPay',
            'nominal' => 101500,
            'status' => 'Lunas',
            'tgl_bayar' => '25 September 2026, 16.40 WIB',
            'ref_bayar' => 'NMT-PAY-0187',
            'action_type' => 'struk'
        ],
        [
            'id_pesanan' => 13,
            'tgl' => '14 Sep 2026',
            'invoice' => 'INV/2026/0914/0162',
            'no_pesanan' => 'NMT-2026-0162',
            'desain' => 'Kirana Paper · Cetak 100 pcs',
            'jumlah_ket' => 'Jumlah 100 pcs kartu cetak',
            'subtotal' => 380000,
            'biaya_layanan' => 2500,
            'metode' => 'QRIS',
            'nominal' => 382500,
            'status' => 'Lunas',
            'tgl_bayar' => '14 September 2026, 11.20 WIB',
            'ref_bayar' => 'NMT-PAY-0162',
            'action_type' => 'struk'
        ]
    ];
}

// Perhitungan Live Statistik Penjualan & Transaksi (Requirement 3)
$total_terbayar = 0;
$count_lunas = 0;
$menunggu_nominal = 0;
foreach ($transactions as $t) {
    if ($t['status'] === 'Lunas') {
        $total_terbayar += $t['nominal'];
        $count_lunas++;
    } else {
        $menunggu_nominal += $t['nominal'];
    }
}

// Invoice aktif untuk display struk di kolom kanan
$selected_inv = $_GET['inv'] ?? ($transactions[0]['invoice'] ?? 'INV/2026/1018/0248');
$active_receipt = $transactions[0] ?? null;
foreach ($transactions as $t) {
    if ($t['invoice'] === $selected_inv) {
        $active_receipt = $t;
        break;
    }
}

$active_tab = $_GET['tab'] ?? 'semua';
$filtered_trans = [];
foreach ($transactions as $t) {
    if ($active_tab === 'lunas' && $t['status'] !== 'Lunas') continue;
    if ($active_tab === 'menunggu' && $t['status'] === 'Lunas') continue;
    $filtered_trans[] = $t;
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="user-main">
  <!-- Top Meta Breadcrumb -->
  <div class="page-top-meta">15 / PENGGUNA · Riwayat transaksi</div>

  <?php if ($flash): ?>
    <div class="flash-alert flash-alert-<?= htmlspecialchars($flash['type']) ?>" style="margin-bottom: 20px;">
      <span><?= htmlspecialchars($flash['text']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer;">✕</button>
    </div>
  <?php endif; ?>

  <!-- Header -->
  <div style="margin-bottom: 24px;">
    <h1 class="page-title" style="margin-bottom: 4px;">Riwayat pembayaran saya</h1>
    <p class="page-subtitle" style="margin: 0;">Pembayaran dan struk pribadi Nadia Amalia · Data contoh.</p>
  </div>

  <!-- 3 Top Stat Cards (LIVE METRICS - REQUIREMENT 3) -->
  <div class="usr-stats-3" style="margin-bottom: 28px;">
    <div class="profile-card" style="padding: 20px 22px; background: #FAF7F2; border: 1px solid var(--usr-border-card);">
      <div style="font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 6px;">Pembayaran lunas</div>
      <div style="font-family: var(--usr-font-serif); font-size: 1.8rem; font-weight: 600; color: var(--usr-primary-dark); line-height: 1.1; margin-bottom: 6px;">
        <?= $count_lunas ?> transaksi
      </div>
      <div style="font-size: 0.74rem; color: var(--usr-text-muted);">September–November 2026</div>
    </div>

    <div class="profile-card" style="padding: 20px 22px; background: #FAF7F2; border: 1px solid var(--usr-border-card);">
      <div style="font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 6px;">Total terbayar</div>
      <div style="font-family: var(--usr-font-serif); font-size: 1.8rem; font-weight: 600; color: var(--usr-primary-dark); line-height: 1.1; margin-bottom: 6px;">
        <?= format_rupiah($total_terbayar) ?>
      </div>
      <div style="font-size: 0.74rem; color: var(--usr-text-muted);">Hanya pembayaran akun Anda</div>
    </div>

    <div class="profile-card" style="padding: 20px 22px; background: #FAF7F2; border: 1px solid var(--usr-border-card);">
      <div style="font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 6px;">Menunggu pembayaran</div>
      <div style="font-family: var(--usr-font-serif); font-size: 1.8rem; font-weight: 600; color: var(--usr-primary-dark); line-height: 1.1; margin-bottom: 6px;">
        <?= format_rupiah($menunggu_nominal) ?>
      </div>
      <div style="font-size: 0.74rem; color: var(--usr-text-muted);">Total tagihan belum diselesaikan</div>
    </div>
  </div>

  <!-- Two Column Layout -->
  <div class="usr-split-settings">
    
    <!-- LEFT: Transactions Table & Payment Note -->
    <div class="usr-stack-col">
      
      <div class="profile-card" style="padding: 0; overflow: hidden; background: #FAF7F2; border: 1px solid var(--usr-border-card);">
        <div style="padding: 20px 18px 16px;">
          <h2 style="font-family: var(--usr-font-serif); font-size: 1.45rem; font-weight: 500; color: var(--usr-text-main); margin-bottom: 16px;">
            Transaksi saya
          </h2>

          <!-- Filter Tabs -->
          <div class="usr-tabs-wrap" style="margin-bottom: 16px;">
            <a href="transaksi.php?tab=semua&inv=<?= urlencode($selected_inv) ?>" class="review-tab-btn <?= ($active_tab === 'semua') ? 'active' : '' ?>">
              Semua
            </a>
            <a href="transaksi.php?tab=lunas&inv=<?= urlencode($selected_inv) ?>" class="review-tab-btn <?= ($active_tab === 'lunas') ? 'active' : '' ?>">
              Lunas
            </a>
            <a href="transaksi.php?tab=menunggu&inv=<?= urlencode($selected_inv) ?>" class="review-tab-btn <?= ($active_tab === 'menunggu') ? 'active' : '' ?>">
              Menunggu
            </a>
          </div>

          <!-- Periode Dropdown -->
          <div>
            <label style="display: block; font-size: 0.72rem; color: var(--usr-text-muted); margin-bottom: 4px;">Periode transaksi</label>
            <select class="form-control-custom" style="appearance: auto;">
              <option selected>01 September–31 November 2026 ▾</option>
              <option>01 Juli–31 Agustus 2026</option>
              <option>Semua Waktu</option>
            </select>
          </div>
        </div>

        <!-- Table -->
        <div class="table-responsive">
        <table class="activity-table" style="border-top: 1px solid var(--usr-border-subtle);">
          <thead>
            <tr>
              <th style="padding: 12px 24px; font-size: 0.72rem; letter-spacing: 0.08em; text-transform: uppercase;">TANGGAL / INVOICE</th>
              <th style="font-size: 0.72rem; letter-spacing: 0.08em; text-transform: uppercase;">METODE</th>
              <th style="font-size: 0.72rem; letter-spacing: 0.08em; text-transform: uppercase;">NOMINAL</th>
              <th style="padding-right: 24px; font-size: 0.72rem; letter-spacing: 0.08em; text-transform: uppercase;">STATUS / STRUK</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($filtered_trans as $t): ?>
              <?php $is_selected = ($t['invoice'] === $selected_inv); ?>
              <tr style="<?= $is_selected ? 'background-color: #F3EFE8;' : '' ?>">
                <!-- TANGGAL / INVOICE -->
                <td style="padding: 14px 24px;">
                  <div style="font-size: 0.82rem; font-weight: 500; color: var(--usr-text-main);">
                    <?= htmlspecialchars($t['tgl']) ?>
                  </div>
                  <div style="font-family: monospace; font-size: 0.75rem; color: var(--usr-text-muted);">
                    <?= htmlspecialchars($t['invoice']) ?>
                  </div>
                </td>

                <!-- METODE -->
                <td style="font-size: 0.82rem; color: var(--usr-text-main);">
                  <?= htmlspecialchars($t['metode']) ?>
                </td>

                <!-- NOMINAL -->
                <td style="font-family: var(--usr-font-serif); font-size: 1.05rem; font-weight: 600; color: var(--usr-primary-dark);">
                  <?= format_rupiah($t['nominal']) ?>
                </td>

                <!-- STATUS / STRUK -->
                <td style="padding-right: 24px;">
                  <?php if ($t['status'] === 'Lunas'): ?>
                    <div style="font-size: 0.78rem; color: #2E5B35; font-weight: 500;">Lunas</div>
                    <a href="transaksi.php?tab=<?= urlencode($active_tab) ?>&inv=<?= urlencode($t['invoice']) ?>" style="font-size: 0.78rem; color: var(--usr-text-muted); text-decoration: underline;">
                      Lihat struk ↗
                    </a>
                  <?php elseif ($t['status'] === 'Perlu verifikasi'): ?>
                    <div style="font-size: 0.78rem; color: #94621A; font-weight: 600;">Perlu verifikasi</div>
                    <a href="<?= htmlspecialchars($t['pay_url'] ?? 'bayar-qris.php') ?>" style="font-size: 0.78rem; color: #2E5B35; font-weight: 600; text-decoration: underline;">
                      Lihat / ubah bukti
                    </a>
                  <?php else: ?>
                    <div style="font-size: 0.78rem; color: #B35C1E; font-weight: 500;">Belum dibayar</div>
                    <a href="<?= htmlspecialchars($t['pay_url'] ?? 'bayar-qris.php') ?>" style="font-size: 0.78rem; color: #2E5B35; font-weight: 600; text-decoration: underline;">
                      Kirim bukti bayar
                    </a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        </div>

        <div style="padding: 12px 24px; background: rgba(0,0,0,0.01); border-top: 1px solid var(--usr-border-subtle); font-size: 0.76rem; color: var(--usr-text-muted);">
          <?= count($transactions) ?> transaksi · <?= $count_lunas ?> lunas, <?= count($transactions) - $count_lunas ?> belum dibayar. Status pembayaran terpisah dari progres produksi.
        </div>
      </div>

      <!-- Catatan Pembayaran Card -->
      <div class="profile-card" style="padding: 22px 24px; background: #FAF7F2; border: 1px solid var(--usr-border-card);">
        <h3 style="font-family: var(--usr-font-serif); font-size: 1.35rem; font-weight: 500; color: var(--usr-text-main); margin-bottom: 8px;">
          Catatan pembayaran
        </h3>
        <p style="font-size: 0.82rem; color: var(--usr-text-body); line-height: 1.6; margin-bottom: 12px;">
          Struk dapat diunduh, dibagikan, atau dicetak kapan saja. Untuk pembayaran yang belum terverifikasi, hubungi studio dengan nomor invoice.
        </p>
        <div style="font-size: 0.82rem; color: var(--usr-text-main);">
          WhatsApp <a href="https://wa.me/6281928719607" target="_blank" style="color: var(--usr-primary-dark); font-weight: 600; text-decoration: none;">081928719607</a>
        </div>
      </div>

    </div>

    <!-- RIGHT: Dedicated Struk Pembayaran Card -->
    <div>
      <?php if ($active_receipt): ?>
      <div class="profile-card" style="background-color: #FAF7F2; border: 1px solid var(--usr-border-card); padding: 26px 22px;">
        
        <!-- Header Struk -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 14px;">
          <div style="display: flex; align-items: center; gap: 8px;">
            <img src="../assets/img/logo_nimantra_baru.png" alt="Nimantra Studio Logo" style="width: 28px; height: 28px; object-fit: contain;">
            <span style="font-family: var(--usr-font-serif); font-size: 1.1rem; font-weight: 600; letter-spacing: 0.05em; color: var(--usr-text-main);">nimantra studio</span>
          </div>
          <?php if ($active_receipt['status'] === 'Lunas'): ?>
            <span style="display: inline-flex; align-items: center; gap: 5px; font-size: 0.72rem; font-weight: 600; color: #2E5B35; background-color: #E8F0E8; padding: 3px 8px; border-radius: 20px;">
              <span style="font-size: 0.55rem;">●</span> Lunas
            </span>
          <?php elseif ($active_receipt['status'] === 'Perlu verifikasi'): ?>
            <span style="display: inline-flex; align-items: center; gap: 5px; font-size: 0.72rem; font-weight: 600; color: #94621A; background-color: #FDF3E7; padding: 3px 8px; border-radius: 20px;">
              <span style="font-size: 0.55rem;">●</span> Perlu verifikasi
            </span>
          <?php else: ?>
            <span style="display: inline-flex; align-items: center; gap: 5px; font-size: 0.72rem; font-weight: 600; color: #B35C1E; background-color: #FDF3E7; padding: 3px 8px; border-radius: 20px;">
              <span style="font-size: 0.55rem;">●</span> Menunggu
            </span>
          <?php endif; ?>
        </div>

        <h2 style="font-family: var(--usr-font-serif); font-size: 1.6rem; font-weight: 500; color: var(--usr-text-main); margin-bottom: 10px;">
          Struk pembayaran
        </h2>

        <!-- Metadata -->
        <div style="font-size: 0.8rem; color: var(--usr-text-muted); line-height: 1.7; margin-bottom: 16px;">
          <div style="font-family: monospace; font-size: 0.78rem; color: var(--usr-text-main); margin-bottom: 4px;">
            <?= htmlspecialchars($active_receipt['invoice']) ?> · <?= htmlspecialchars($active_receipt['no_pesanan']) ?>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span>Nama pemesan</span>
            <span style="color: var(--usr-text-main); font-weight: 500;"><?= htmlspecialchars($pelanggan['nama']) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span>Tanggal pesanan</span>
            <span style="color: var(--usr-text-main);"><?= htmlspecialchars($active_receipt['tgl']) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span>Tanggal bayar</span>
            <span style="color: var(--usr-text-main);"><?= htmlspecialchars($active_receipt['tgl_bayar']) ?></span>
          </div>
        </div>

        <div style="border-top: 1px solid var(--usr-border-subtle); margin: 16px 0;"></div>

        <!-- Detail Produk -->
        <div style="margin-bottom: 16px;">
          <div style="font-family: var(--usr-font-serif); font-size: 1.15rem; font-weight: 600; color: var(--usr-text-main); margin-bottom: 2px;">
            <?= htmlspecialchars($active_receipt['desain']) ?>
          </div>
          <div style="font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 12px;">
            <?= htmlspecialchars($active_receipt['jumlah_ket']) ?>
          </div>

          <div style="font-size: 0.8rem; line-height: 1.8; color: var(--usr-text-body);">
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--usr-text-muted);">Subtotal paket</span>
              <span style="font-weight: 500;"><?= format_rupiah($active_receipt['subtotal']) ?></span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--usr-text-muted);">Personalisasi</span>
              <span>Termasuk</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--usr-text-muted);">Biaya layanan</span>
              <span><?= format_rupiah($active_receipt['biaya_layanan']) ?></span>
            </div>
          </div>
        </div>

        <div style="border-top: 1px solid var(--usr-border-subtle); margin: 16px 0;"></div>

        <!-- Total Pembayaran -->
        <div style="margin-bottom: 16px;">
          <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 6px;">
            <span style="font-size: 0.82rem; color: var(--usr-text-muted);">Total pembayaran</span>
            <span style="font-family: var(--usr-font-serif); font-size: 1.55rem; font-weight: 600; color: var(--usr-primary-dark);">
              <?= format_rupiah($active_receipt['nominal']) ?>
            </span>
          </div>
          <div style="display: flex; justify-content: space-between; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 2px;">
            <span>Metode</span>
            <span style="color: var(--usr-text-main); font-weight: 500;"><?= htmlspecialchars($active_receipt['metode']) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between; font-size: 0.78rem; color: var(--usr-text-muted);">
            <span>Referensi pembayaran</span>
            <span style="font-family: monospace; color: var(--usr-text-main);"><?= htmlspecialchars($active_receipt['ref_bayar']) ?></span>
          </div>
        </div>

        <div style="font-size: 0.76rem; font-style: italic; color: var(--usr-text-muted); margin-bottom: 20px; line-height: 1.4; padding: 10px 12px; background-color: rgba(255,255,255,0.6); border-radius: 6px;">
          Terima kasih telah mempercayakan cerita bahagia Anda kepada nimantra studio.
        </div>

        <!-- Action Buttons (REQUIREMENT 2: Functional Buttons) -->
        <div class="usr-action-row">
          <button type="button" class="btn-primary" style="flex: 1; padding: 9px 10px; font-size: 0.8rem; cursor: pointer;" onclick="window.print()">
            Unduh PDF
          </button>
          <button type="button" class="btn-outline" style="flex: 1; padding: 9px 10px; font-size: 0.8rem; cursor: pointer;" onclick="navigator.clipboard.writeText(window.location.href); alert('Tautan struk pembayaran telah disalin.');">
            Bagikan
          </button>
          <button type="button" class="btn-outline" style="flex: 1; padding: 9px 10px; font-size: 0.8rem; cursor: pointer;" onclick="window.print()">
            Cetak
          </button>
        </div>

      </div>

      <div style="font-size: 0.72rem; color: var(--usr-text-muted); text-align: center; margin-top: 10px;">
        Data contoh · nimantrastudio12@gmail.com
      </div>
      <?php else: ?>
      <div class="profile-card" style="background-color: #FAF7F2; border: 1px solid var(--usr-border-card); padding: 32px 22px; text-align: center; color: var(--usr-text-muted);">
        Belum ada struk pembayaran untuk akun ini.
      </div>
      <?php endif; ?>
    </div>

  </div>

  <!-- Bottom Page Footnote -->
  <div style="font-size: 0.75rem; color: var(--usr-text-muted); text-align: center; margin-top: 40px; padding-top: 18px; border-top: 1px solid var(--usr-border-subtle);">
    nimantra studio · Data contoh · nimantrastudio12@gmail.com
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
