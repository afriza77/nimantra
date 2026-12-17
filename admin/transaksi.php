<?php
/**
 * NIMANTRA STUDIO - Transaksi & Struk Studio (Mockup 29)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();
$current_page = 'transaksi';
$page_title = 'Transaksi & Struk Studio';

$status_tab = $_GET['tab'] ?? 'semua';
$search = trim($_GET['search'] ?? '');
$periode = $_GET['periode'] ?? 'semua';

// Hitung metrik live dari database pembayaran & pesanan
$qStatsTrans = $pdo->query("SELECT
    COUNT(*) AS total_all,
    SUM(CASE WHEN p.status_pembayaran = 'Lunas' THEN 1 ELSE 0 END) AS cnt_lunas,
    COALESCE(SUM(CASE WHEN p.status_pembayaran = 'Lunas' THEN p.jumlah_bayar ELSE 0 END), 0) AS sum_lunas_gross,
    COALESCE(SUM(CASE WHEN p.status_pembayaran = 'Lunas' THEN o.subtotal ELSE 0 END), 0) AS sum_lunas_produk,
    SUM(CASE WHEN p.status_pembayaran = 'Perlu verifikasi' THEN 1 ELSE 0 END) AS cnt_verif,
    COALESCE(SUM(CASE WHEN p.status_pembayaran = 'Perlu verifikasi' THEN p.jumlah_bayar ELSE 0 END), 0) AS sum_verif,
    SUM(CASE WHEN p.status_pembayaran = 'Belum dibayar' THEN 1 ELSE 0 END) AS cnt_belum
    FROM pembayaran p
    JOIN pesanan o ON p.id_pesanan = o.id_pesanan");
$tStats = $qStatsTrans->fetch() ?: [];
$cnt_all_trans = (int)($tStats['total_all'] ?? 0);
$cnt_lunas = (int)($tStats['cnt_lunas'] ?? 0);
$sum_lunas_gross = (float)($tStats['sum_lunas_gross'] ?? 0);
$sum_lunas_produk = (float)($tStats['sum_lunas_produk'] ?? 0);
$cnt_verif = (int)($tStats['cnt_verif'] ?? 0);
$sum_verif = (float)($tStats['sum_verif'] ?? 0);
$cnt_belum = (int)($tStats['cnt_belum'] ?? 0);

// Build query
$where = ["1=1"];
$params = [];

if ($status_tab === 'lunas') {
    $where[] = "p.status_pembayaran = 'Lunas'";
} elseif ($status_tab === 'verifikasi') {
    $where[] = "p.status_pembayaran = 'Perlu verifikasi'";
} elseif ($status_tab === 'belum_bayar') {
    $where[] = "p.status_pembayaran = 'Belum dibayar'";
}

if (preg_match('/^\d{4}-\d{2}$/', $periode)) {
    $where[] = "DATE_FORMAT(COALESCE(p.tgl_pembayaran, o.tgl_pesanan), '%Y-%m') = ?";
    $params[] = $periode;
}

if (!empty($search)) {
    $where[] = "(p.no_invoice LIKE ? OR p.invoice_singkat LIKE ? OR o.nama_pelanggan LIKE ?)";
    $s = "%$search%";
    $params[] = $s; $params[] = $s; $params[] = $s;
}

$sql = "SELECT p.*, o.no_pesanan, o.kode_singkat, o.nama_pelanggan, o.tgl_pesanan, o.paket_nama, o.subtotal, o.biaya_layanan, o.biaya_ongkir, o.total_harga, o.id_desain, d.nama_desain 
        FROM pembayaran p 
        JOIN pesanan o ON p.id_pesanan = o.id_pesanan 
        LEFT JOIN desain_undangan d ON o.id_desain = d.id_desain 
        WHERE " . implode(' AND ', $where) . " 
        ORDER BY p.id_pembayaran DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Selected verification target (default ke yang Perlu verifikasi pertama, atau id dari query)
$verif_id = isset($_GET['verif_id']) ? (int)$_GET['verif_id'] : 0;
if ($verif_id > 0) {
    $stmtV = $pdo->prepare("SELECT p.*, o.nama_pelanggan, o.no_pesanan FROM pembayaran p JOIN pesanan o ON p.id_pesanan = o.id_pesanan WHERE p.id_pembayaran = ?");
    $stmtV->execute([$verif_id]);
    $selected_verif = $stmtV->fetch();
} else {
    $stmtV = $pdo->query("SELECT p.*, o.nama_pelanggan, o.no_pesanan FROM pembayaran p JOIN pesanan o ON p.id_pesanan = o.id_pesanan WHERE p.status_pembayaran = 'Perlu verifikasi' ORDER BY p.id_pembayaran DESC LIMIT 1");
    $selected_verif = $stmtV->fetch();
}

// Selected Struk (default ke struk_id atau transaksi Lunas terbaru)
$struk_id = isset($_GET['struk_id']) ? (int)$_GET['struk_id'] : 0;
if ($struk_id > 0) {
    $stmtS = $pdo->prepare("SELECT p.*, o.no_pesanan, o.nama_pelanggan, o.tgl_pesanan, o.paket_nama, o.subtotal, o.biaya_layanan, o.biaya_ongkir, o.total_harga, o.jumlah, d.nama_desain 
                            FROM pembayaran p 
                            JOIN pesanan o ON p.id_pesanan = o.id_pesanan 
                            LEFT JOIN desain_undangan d ON o.id_desain = d.id_desain 
                            WHERE p.id_pembayaran = ?");
    $stmtS->execute([$struk_id]);
    $struk = $stmtS->fetch();
} else {
    $stmtS = $pdo->query("SELECT p.*, o.no_pesanan, o.nama_pelanggan, o.tgl_pesanan, o.paket_nama, o.subtotal, o.biaya_layanan, o.biaya_ongkir, o.total_harga, o.jumlah, d.nama_desain 
                          FROM pembayaran p 
                          JOIN pesanan o ON p.id_pesanan = o.id_pesanan 
                          LEFT JOIN desain_undangan d ON o.id_desain = d.id_desain 
                          WHERE p.status_pembayaran = 'Lunas'
                          ORDER BY p.id_pembayaran DESC LIMIT 1");
    $struk = $stmtS->fetch();
}
if (!$struk) $struk = $transactions[0] ?? null;

$available_months_tr = $pdo->query("SELECT DISTINCT DATE_FORMAT(COALESCE(tgl_pembayaran, created_at), '%Y-%m') FROM pembayaran ORDER BY 1 DESC")->fetchAll(PDO::FETCH_COLUMN);

$flash = get_flash_message();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
  <!-- Breadcrumb Code Tag -->
  <div class="page-top-meta">29 / ADMIN · Transaksi & struk</div>

  <!-- Page Header -->
  <div class="page-header-row">
    <div>
      <h1 class="page-title">Transaksi & struk studio</h1>
      <p class="page-subtitle">Ledger global · Status pembayaran terpisah dari proses pesanan · Data contoh.</p>
    </div>
    <div>
      <a href="actions.php?action=export&type=transaksi" class="btn btn-primary btn-pill">
        Ekspor transaksi <span style="font-size: 0.9em;">↓</span>
      </a>
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="flash-alert <?= htmlspecialchars($flash['type']) ?>">
      <span><?= htmlspecialchars($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:bold;">&times;</button>
    </div>
  <?php endif; ?>

  <!-- Top Metric Cards (3 Grid) -->
  <div class="metrics-grid-3">
    <div class="metric-card">
      <span class="metric-card-label">Penerimaan lunas</span>
      <span class="metric-card-value"><?= format_rupiah($sum_lunas_gross) ?></span>
      <span class="metric-card-sub">Produk <?= format_rupiah($sum_lunas_produk) ?> + layanan &amp; ongkir</span>
    </div>

    <div class="metric-card">
      <span class="metric-card-label">Perlu verifikasi</span>
      <span class="metric-card-value"><?= $cnt_verif ?> transaksi</span>
      <span class="metric-card-sub"><?= format_rupiah($sum_verif) ?> · Belum masuk penerimaan</span>
    </div>

    <div class="metric-card">
      <span class="metric-card-label">Belum dibayar</span>
      <span class="metric-card-value"><?= $cnt_belum ?> transaksi</span>
      <span class="metric-card-sub">Menunggu pelanggan</span>
    </div>
  </div>

  <!-- Filter Pills / Tabs -->
  <div class="nav-pills-bar">
    <a href="transaksi.php?tab=semua" class="nav-pill-item <?= ($status_tab === 'semua') ? 'active' : '' ?>">Semua (<?= $cnt_all_trans ?>)</a>
    <a href="transaksi.php?tab=lunas" class="nav-pill-item <?= ($status_tab === 'lunas') ? 'active' : '' ?>">Lunas (<?= $cnt_lunas ?>)</a>
    <a href="transaksi.php?tab=verifikasi" class="nav-pill-item <?= ($status_tab === 'verifikasi') ? 'active' : '' ?>">Perlu verifikasi (<?= $cnt_verif ?>)</a>
    <a href="transaksi.php?tab=belum_bayar" class="nav-pill-item <?= ($status_tab === 'belum_bayar') ? 'active' : '' ?>">Belum dibayar (<?= $cnt_belum ?>)</a>
  </div>

  <!-- 2-Columns Split Layout -->
  <div class="grid-2-cols">
    <!-- LEFT COLUMN -->
    <div>
      <!-- Card: Riwayat Transaksi Global -->
      <div class="card" style="margin-bottom: 24px;">
        <h2 class="card-title" style="margin-bottom: 16px;">Riwayat transaksi global</h2>

        <form method="GET" action="transaksi.php" class="filter-bar" style="margin-bottom: 18px;">
          <input type="hidden" name="tab" value="<?= htmlspecialchars($status_tab) ?>">
          <div style="flex: 2; min-width: 180px;">
            <input type="text" name="search" class="form-control" placeholder="Invoice / nama" value="<?= htmlspecialchars($search) ?>" data-table-search="tableTransactions">
          </div>
          <div style="flex: 1; min-width: 140px;">
            <select name="periode" class="form-select" onchange="this.form.submit()">
              <option value="semua" <?= ($periode === 'semua') ? 'selected' : '' ?>>Semua periode ▾</option>
              <?php foreach ($available_months_tr as $ym): if (!$ym) continue; ?>
                <option value="<?= htmlspecialchars($ym) ?>" <?= ($periode === $ym) ? 'selected' : '' ?>><?= htmlspecialchars(date('F Y', strtotime($ym . '-01'))) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </form>

        <div class="table-responsive">
          <table class="admin-table" id="tableTransactions">
            <thead>
              <tr>
                <th>Invoice / Pesanan</th>
                <th>Metode</th>
                <th>Nominal</th>
                <th>Status / Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($transactions as $t): ?>
              <tr>
                <td>
                  <div style="font-weight: 600; font-size: 0.86rem;"><?= htmlspecialchars($t['invoice_singkat']) ?></div>
                  <div class="td-secondary">
                    <?= htmlspecialchars($t['nama_pelanggan']) ?>
                    <?php if (!empty($t['bukti_pembayaran'])): ?>
                      <span style="color: #2F592E;">· 📎 Bukti</span>
                    <?php endif; ?>
                  </div>
                </td>
                <td><?= htmlspecialchars($t['metode']) ?></td>
                <td style="font-weight: 500;"><?= format_rupiah($t['jumlah_bayar']) ?></td>
                <td>
                  <?php if ($t['status_pembayaran'] === 'Lunas'): ?>
                    <a href="transaksi.php?struk_id=<?= $t['id_pembayaran'] ?>" style="color: #2F592E; font-weight: 500; display: inline-flex; align-items: center; gap: 4px;">
                      Lunas · Struk ↗
                    </a>
                  <?php elseif ($t['status_pembayaran'] === 'Perlu verifikasi'): ?>
                    <a href="transaksi.php?verif_id=<?= $t['id_pembayaran'] ?>#verifSelectedCard" class="btn btn-outline btn-sm" style="padding: 2px 8px; font-size: 0.76rem; color: #94621A; border-color: #EAD0A8;">
                      Verifikasi ↗
                    </a>
                  <?php else: ?>
                    <span style="color: var(--adm-text-muted);">Belum dibayar</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div style="font-size: 0.76rem; color: var(--adm-text-muted); margin-top: 14px;">
          Awalan invoice: INV/2026/ · Menampilkan <?= count($transactions) ?> dari <?= $cnt_all_trans ?> transaksi di database.
        </div>
      </div>

      <!-- Card: Verifikasi Terpilih -->
      <?php if ($selected_verif): ?>
      <?php
        $verifBuktiInfo = resolve_bukti_pembayaran_info($selected_verif['bukti_pembayaran'] ?? '');
        $verifTglBukti = $selected_verif['bukti_diunggah_at'] ?? ($selected_verif['tgl_pembayaran'] ?? null);
      ?>
      <div class="card" id="verifSelectedCard" style="margin-bottom: 0;">
        <h2 class="card-title" style="margin-bottom: 12px;">Verifikasi terpilih · <?= htmlspecialchars($selected_verif['no_invoice']) ?></h2>

        <div style="font-size: 0.86rem; margin-bottom: 12px;">
          <div><span style="color: var(--adm-text-muted);">Pelanggan:</span> <strong><?= htmlspecialchars($selected_verif['nama_pelanggan']) ?></strong> (<?= htmlspecialchars($selected_verif['no_pesanan']) ?>)</div>
          <div style="margin-top: 4px;"><span style="color: var(--adm-text-muted);">Metode / nominal:</span> <strong><?= htmlspecialchars($selected_verif['metode']) ?> · <?= format_rupiah($selected_verif['jumlah_bayar']) ?></strong></div>
          <div style="margin-top: 4px;"><span style="color: var(--adm-text-muted);">Referensi:</span> <?= htmlspecialchars($selected_verif['referensi_pembayaran'] ?? '-') ?></div>
          <div style="margin-top: 4px;"><span style="color: var(--adm-text-muted);">Bukti masuk:</span> <?= !empty($verifTglBukti) ? htmlspecialchars(format_tanggal_indo($verifTglBukti, true)) : '-' ?></div>
          <?php if (!empty($selected_verif['catatan_pembayaran'])): ?>
            <div style="margin-top: 4px;"><span style="color: var(--adm-text-muted);">Catatan pelanggan:</span> <?= htmlspecialchars($selected_verif['catatan_pembayaran']) ?></div>
          <?php endif; ?>
        </div>

        <?php if ($verifBuktiInfo['exists']): ?>
          <div style="margin-bottom: 12px; padding: 10px; background: #fff; border: 1px solid var(--adm-border-subtle); border-radius: 8px;">
            <?php if ($verifBuktiInfo['is_pdf']): ?>
              <a href="<?= htmlspecialchars($verifBuktiInfo['url']) ?>" target="_blank" class="btn btn-outline btn-sm">📄 Buka Bukti PDF ↗</a>
            <?php else: ?>
              <a href="javascript:void(0)" onclick="openTransaksiBuktiModal()" title="Klik untuk perbesar">
                <img src="<?= htmlspecialchars($verifBuktiInfo['url']) ?>" alt="Bukti pembayaran" style="max-height: 120px; border-radius: 6px; border: 1px solid var(--adm-border-subtle); display: block;">
              </a>
            <?php endif; ?>
          </div>
        <?php elseif (!empty($verifBuktiInfo['filename'])): ?>
          <div style="font-size: 0.78rem; color: var(--adm-text-muted); margin-bottom: 12px;">
            File bukti tercatat: <strong><?= htmlspecialchars($verifBuktiInfo['filename']) ?></strong>
          </div>
        <?php endif; ?>

        <div style="font-size: 0.78rem; color: var(--adm-text-muted); line-height: 1.4; margin-bottom: 14px;">
          Cocokkan nominal, waktu, dan referensi sebelum menandai lunas. Perubahan dicatat dengan identitas admin.
        </div>

        <div class="adm-action-row">
          <?php if ($verifBuktiInfo['exists']): ?>
            <button type="button" class="btn btn-outline btn-sm" onclick="openTransaksiBuktiModal()">
              Lihat bukti
            </button>
          <?php endif; ?>
          <a href="pesanan-detail.php?id=<?= (int)$selected_verif['id_pesanan'] ?>#verifikasiPembayaranCard" class="btn btn-outline btn-sm">
            Detail pesanan ↗
          </a>
          
          <?php if ($selected_verif['status_pembayaran'] !== 'Lunas'): ?>
          <form action="actions.php?action=verify_payment" method="POST" style="display: inline; margin: 0;">
            <input type="hidden" name="id_pembayaran" value="<?= $selected_verif['id_pembayaran'] ?>">
            <input type="hidden" name="redirect" value="transaksi.php">
            <button type="submit" class="btn btn-primary btn-sm">
              ✓ Verifikasi lunas
            </button>
          </form>
          <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('formTolakTransaksiBox').style.display = (document.getElementById('formTolakTransaksiBox').style.display === 'none' ? 'block' : 'none');" style="color: #9C3828; border-color: #E5A9A2;">
            Tolak bukti
          </button>
          <?php else: ?>
            <span class="badge-status badge-success" style="padding: 6px 12px;">Sudah Lunas ✓</span>
          <?php endif; ?>
        </div>

        <?php if ($selected_verif['status_pembayaran'] !== 'Lunas'): ?>
        <form id="formTolakTransaksiBox" action="actions.php?action=reject_payment" method="POST" style="display: none; margin-top: 12px; padding: 12px; background: #FDF4F3; border: 1px solid #E5A9A2; border-radius: 8px;">
          <input type="hidden" name="id_pembayaran" value="<?= (int)$selected_verif['id_pembayaran'] ?>">
          <input type="hidden" name="redirect" value="transaksi.php?verif_id=<?= (int)$selected_verif['id_pembayaran'] ?>">
          <label class="form-label" style="font-size: 0.78rem; color: #7F261E;">Alasan penolakan (tampil di akun pelanggan):</label>
          <textarea name="catatan_verifikasi" class="form-textarea" rows="2" placeholder="Misal: Bukti buram atau nominal tidak sesuai." required></textarea>
          <div class="adm-action-row" style="margin-top: 8px; justify-content: flex-end;">
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('formTolakTransaksiBox').style.display='none';">Batal</button>
            <button type="submit" class="btn btn-primary btn-sm" style="background: #9C3828; border-color: #9C3828;">Kirim Penolakan</button>
          </div>
        </form>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- RIGHT COLUMN: Struk Pembayaran -->
    <div>
      <?php if ($struk): ?>
      <div class="struk-card">
        <div class="struk-brand">
          <img src="../assets/img/logo_nimantra_baru.png" alt="Nimantra Logo">
          <span>nimantra studio</span>
        </div>

        <div class="struk-title">
          <span>Struk pembayaran</span>
          <?php if (($struk['status_pembayaran'] ?? '') === 'Lunas'): ?>
            <span style="font-size: 0.76rem; color: #2F592E; background-color: #E6EFE4; padding: 2px 8px; border-radius: 9999px;">● Lunas</span>
          <?php elseif (($struk['status_pembayaran'] ?? '') === 'Perlu verifikasi'): ?>
            <span style="font-size: 0.76rem; color: #94621A; background-color: #FDF3E1; padding: 2px 8px; border-radius: 9999px;">● Perlu verifikasi</span>
          <?php else: ?>
            <span style="font-size: 0.76rem; color: #737B70; background-color: #EFECE6; padding: 2px 8px; border-radius: 9999px;">● Belum dibayar</span>
          <?php endif; ?>
        </div>

        <div class="struk-meta-row">
          <?= htmlspecialchars($struk['no_invoice']) ?> · <?= htmlspecialchars($struk['no_pesanan']) ?>
        </div>

        <div style="font-size: 0.84rem; margin-bottom: 12px;">
          <div><span style="color: var(--adm-text-muted);">Nama pemesan:</span> <strong><?= htmlspecialchars($struk['nama_pelanggan']) ?></strong></div>
          <div style="margin-top: 3px;"><span style="color: var(--adm-text-muted);">Tanggal pesanan:</span> <?= format_tanggal_indo($struk['tgl_pesanan']) ?></div>
          <div style="margin-top: 3px;"><span style="color: var(--adm-text-muted);">Tanggal bayar:</span> <?= format_tanggal_indo($struk['tgl_pembayaran'] ?? $struk['tgl_pesanan'], true) ?></div>
        </div>

        <div class="struk-divider"></div>

        <div style="margin-bottom: 12px;">
          <div style="font-weight: 600; font-size: 0.88rem;"><?= htmlspecialchars($struk['nama_desain'] ?? 'Sage Reverie') ?> · <?= htmlspecialchars($struk['paket_nama']) ?></div>
          <div style="font-size: 0.78rem; color: var(--adm-text-muted); margin-top: 2px;">Jumlah: <?= (int)$struk['jumlah'] ?> undangan website</div>

          <div style="margin-top: 10px; display: flex; flex-direction: column; gap: 4px; font-size: 0.82rem;">
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--adm-text-muted);">Subtotal paket</span>
              <span><?= format_rupiah($struk['subtotal']) ?></span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--adm-text-muted);">Personalisasi</span>
              <span>Termasuk</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--adm-text-muted);">Biaya layanan</span>
              <span><?= format_rupiah($struk['biaya_layanan']) ?></span>
            </div>
          </div>
        </div>

        <div class="struk-divider"></div>

        <div class="struk-total-row">
          <span>Total pembayaran</span>
          <span style="font-family: var(--adm-font-serif); font-size: 1.35rem; color: var(--adm-primary-dark);"><?= format_rupiah($struk['total_harga']) ?></span>
        </div>

        <div style="font-size: 0.8rem; color: var(--adm-text-muted); margin-top: 6px;">
          Metode: <?= htmlspecialchars($struk['metode']) ?><br>
          Referensi pembayaran: <?= htmlspecialchars($struk['referensi_pembayaran'] ?? 'NMT-PAY-0248') ?>
        </div>

        <div class="struk-note">
          Terima kasih telah mempercayakan cerita bahagia Anda kepada nimantra studio.
        </div>

        <!-- Action Buttons -->
        <div class="adm-action-row no-print">
          <a href="struk-cetak.php?id=<?= $struk['id_pesanan'] ?>" target="_blank" class="btn btn-primary btn-sm" style="flex: 1;">
            Unduh PDF
          </a>
          <button type="button" class="btn btn-outline btn-sm" onclick="navigator.clipboard.writeText(window.location.href); alert('Tautan struk berhasil disalin!');" style="flex: 1;">
            Bagikan
          </button>
          <button type="button" class="btn btn-outline btn-sm" onclick="window.printReceipt();" style="flex: 1;">
            Cetak
          </button>
        </div>
      </div>

      <div style="font-size: 0.74rem; color: var(--adm-text-muted); margin-top: 10px; line-height: 1.4;">
        Struk terpilih: <?= htmlspecialchars($struk['nama_pelanggan']) ?> · <?= htmlspecialchars($struk['no_pesanan']) ?>. Hanya transaksi lunas yang menerbitkan struk pembayaran.
      </div>
      <?php else: ?>
      <div class="struk-card" style="text-align: center; color: var(--adm-text-muted); padding: 32px;">
        Tidak ada data struk untuk filter ini.
      </div>
      <?php endif; ?>
    </div>
  </div>

  <div style="margin-top: 40px; text-align: center; font-size: 0.76rem; color: var(--adm-text-muted);">
    nimantra studio · Data contoh · nimantrastudio12@gmail.com
  </div>
</main>

<?php if (!empty($selected_verif) && !empty($verifBuktiInfo['exists'])): ?>
<div id="modalTransaksiBukti" class="admin-modal-overlay">
  <div class="admin-modal-card admin-modal-card--wide">
    <div class="admin-modal-header">
      <h3 class="admin-modal-title">Bukti Pembayaran · <?= htmlspecialchars($selected_verif['no_invoice']) ?></h3>
      <button type="button" class="admin-modal-close" onclick="closeTransaksiBuktiModal()" aria-label="Tutup pratinjau">&times;</button>
    </div>
    <div style="font-size:0.82rem; color:var(--adm-text-muted); margin-bottom:12px;">
      Pelanggan: <strong><?= htmlspecialchars($selected_verif['nama_pelanggan']) ?></strong> · Nominal: <strong><?= format_rupiah($selected_verif['jumlah_bayar']) ?></strong>
    </div>
    <?php if ($verifBuktiInfo['is_pdf']): ?>
      <div style="margin-bottom:16px;"><a href="<?= htmlspecialchars($verifBuktiInfo['url']) ?>" target="_blank" class="btn btn-primary btn-sm">Buka File PDF ↗</a></div>
    <?php else: ?>
      <div style="text-align:center; background:#fff; padding:10px; border-radius:8px; border:1px solid var(--adm-border-subtle); margin-bottom:16px;">
        <img src="<?= htmlspecialchars($verifBuktiInfo['url']) ?>" alt="Bukti pembayaran" style="max-width:100%; max-height:60vh; object-fit:contain; border-radius:6px;">
      </div>
    <?php endif; ?>
    <div class="adm-action-row" style="justify-content: flex-end;">
      <?php if ($selected_verif['status_pembayaran'] !== 'Lunas'): ?>
        <form action="actions.php?action=verify_payment" method="POST" style="margin:0;">
          <input type="hidden" name="id_pembayaran" value="<?= (int)$selected_verif['id_pembayaran'] ?>">
          <input type="hidden" name="redirect" value="transaksi.php">
          <button type="submit" class="btn btn-primary btn-sm">✓ Verifikasi lunas</button>
        </form>
      <?php endif; ?>
      <button type="button" class="btn btn-outline btn-sm" onclick="closeTransaksiBuktiModal()">Tutup</button>
    </div>
  </div>
</div>
<script>
function openTransaksiBuktiModal() {
  const m = document.getElementById('modalTransaksiBukti');
  if (m) {
    m.classList.add('open');
    document.body.classList.add('no-scroll');
  }
}
function closeTransaksiBuktiModal() {
  const m = document.getElementById('modalTransaksiBukti');
  if (m) {
    m.classList.remove('open');
    document.body.classList.remove('no-scroll');
  }
}
const modalTransaksiBukti = document.getElementById('modalTransaksiBukti');
if (modalTransaksiBukti) {
  modalTransaksiBukti.addEventListener('click', function(e) {
    if (e.target === this) closeTransaksiBuktiModal();
  });
}
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    const m = document.getElementById('modalTransaksiBukti');
    if (m && m.classList.contains('open')) closeTransaksiBuktiModal();
  }
});
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
