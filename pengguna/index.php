<?php
/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan Dashboard
 * Mockup 05: 05 / PENGGUNA - Dashboard
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'dashboard';
$page_title = 'Dashboard Pelanggan — Nimantra Studio';

// Fetch current user & data
$pdo = getPelangganDB();
$user_id = $_SESSION['user_id'] ?? ($_SESSION['pelanggan_user']['id'] ?? 5);
$pelanggan = $_SESSION['pelanggan_user'] ?? ['nama' => 'Pelanggan'];

// Dynamic stats initialization (0 untuk user baru sesuai Task 1)
$pesanan_aktif = 0;
$perlu_tindakan = 0;
$pesanan_selesai = 0;
$latest_order = null;
$latest_invoice = null;

if ($pdo && $user_id) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM pesanan WHERE id_user = ? AND status_produksi != 'Selesai'");
        $stmt->execute([$user_id]);
        $pesanan_aktif = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM pesanan WHERE id_user = ? AND status_produksi = 'Menunggu persetujuan'");
        $stmt->execute([$user_id]);
        $perlu_tindakan = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM pesanan WHERE id_user = ? AND status_produksi = 'Selesai'");
        $stmt->execute([$user_id]);
        $pesanan_selesai = (int)$stmt->fetchColumn();

        // Ambil pesanan fokus aktif milik user yang sedang login
        $selected_order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : null);
        if ($selected_order_id) {
            $stmtOrder = $pdo->prepare("SELECT p.*, d.nama_desain, d.gambar_desain, b.no_invoice, b.tgl_pembayaran, b.metode, b.status_pembayaran as b_status 
                                        FROM pesanan p 
                                        LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain 
                                        LEFT JOIN pembayaran b ON p.id_pesanan = b.id_pesanan 
                                        WHERE p.id_user = ? AND p.id_pesanan = ? LIMIT 1");
            $stmtOrder->execute([$user_id, $selected_order_id]);
            $latest_order = $stmtOrder->fetch(PDO::FETCH_ASSOC);
        }
        if (!$latest_order) {
            $stmtOrder = $pdo->prepare("SELECT p.*, d.nama_desain, d.gambar_desain, b.no_invoice, b.tgl_pembayaran, b.metode, b.status_pembayaran as b_status 
                                        FROM pesanan p 
                                        LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain 
                                        LEFT JOIN pembayaran b ON p.id_pesanan = b.id_pesanan 
                                        WHERE p.id_user = ? 
                                        ORDER BY p.id_pesanan DESC LIMIT 1");
            $stmtOrder->execute([$user_id]);
            $latest_order = $stmtOrder->fetch(PDO::FETCH_ASSOC);
        }

        // Ambil invoice terakhir milik user yang sedang login
        $stmtInv = $pdo->prepare("SELECT b.*, p.no_pesanan, p.nama_pelanggan, p.jenis_produk, p.paket_nama 
                                  FROM pembayaran b 
                                  JOIN pesanan p ON b.id_pesanan = p.id_pesanan 
                                  WHERE p.id_user = ? 
                                  ORDER BY b.id_pembayaran DESC LIMIT 1");
        $stmtInv->execute([$user_id]);
        $latest_invoice = $stmtInv->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Fallback gracefully
    }
}

$flash = get_flash_message();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="user-main">
  <!-- Top Meta Breadcrumb -->
  <div class="page-top-meta">05 / PENGGUNA · Dashboard</div>

  <?php if ($flash): ?>
    <div class="flash-alert flash-alert-<?= htmlspecialchars($flash['type']) ?>">
      <span><?= htmlspecialchars($flash['text']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer;">✕</button>
    </div>
  <?php endif; ?>

  <!-- Header Row -->
  <div class="page-header-row">
    <div>
      <h1 class="page-title">Selamat datang, <?= htmlspecialchars(explode(' ', $pelanggan['nama'] ?? 'Pelanggan')[0]) ?>.</h1>
      <p class="page-subtitle">Hari bahagia Anda semakin dekat. Semua detailnya tersimpan di sini.</p>
    </div>
    <div>
      <a href="checkout.php?id=1" class="btn-primary">
        <span>+</span> Pesan undangan
      </a>
    </div>
  </div>

  <!-- Stats Grid (3 columns matching Mockup 05) -->
  <div class="stats-grid-3">
    <!-- Stat 1: Pesanan Aktif -->
    <div class="stat-card">
      <div class="stat-card-label">Pesanan aktif</div>
      <div class="stat-card-value"><?= (int)$pesanan_aktif ?></div>
      <div class="stat-card-sub"><?= $pesanan_aktif > 0 ? "$pesanan_aktif pesanan berjalan" : "Belum ada pesanan aktif" ?></div>
    </div>

    <!-- Stat 2: Perlu Tindakan -->
    <div class="stat-card">
      <div class="stat-card-label">Perlu tindakan</div>
      <div class="stat-card-value"><?= (int)$perlu_tindakan ?></div>
      <div class="stat-card-sub"><?= $perlu_tindakan > 0 ? "Draft siap Anda tinjau" : "Tidak ada tindakan tertunda" ?></div>
    </div>

    <!-- Stat 3: Pesanan Selesai -->
    <div class="stat-card">
      <div class="stat-card-label">Pesanan selesai</div>
      <div class="stat-card-value"><?= (int)$pesanan_selesai ?></div>
      <div class="stat-card-sub"><?= $pesanan_selesai > 0 ? "$pesanan_selesai cerita telah dirangkai" : "Belum ada pesanan selesai" ?></div>
    </div>
  </div>

  <!-- Focus Order Section (Undangan Anda sedang dirangkai) -->
  <div class="dashboard-focus-grid">
    <?php if ($latest_order): ?>
      <?php
        $is_done = strtolower($latest_order['status_produksi'] ?? '') === 'selesai';
        $is_approved_or_ready = in_array(strtolower($latest_order['status_produksi'] ?? ''), ['siap terbit', 'siap_terbit']);
        $is_finished_or_ready = $is_done || $is_approved_or_ready;
        $is_waiting_approval = strtolower($latest_order['status_produksi'] ?? '') === 'menunggu persetujuan';
        $is_paid = strtolower($latest_order['status_pembayaran'] ?? '') === 'lunas';
      ?>
      <!-- Main Focus Card -->
      <div class="order-focus-card">
        <div class="order-focus-meta"><?= htmlspecialchars($latest_order['no_pesanan']) ?> · <?= strtoupper(htmlspecialchars($latest_order['paket_nama'] ?? 'WEBSITE SIGNATURE')) ?></div>
        <h2 class="order-focus-heading">
          <?php if ($is_done): ?>
            Undangan Anda telah selesai diterbitkan
          <?php elseif ($is_approved_or_ready): ?>
            Undangan Anda siap terbit
          <?php else: ?>
            Undangan Anda sedang dirangkai
          <?php endif; ?>
        </h2>

        <div class="order-focus-body">
          <div class="order-focus-thumb">
            <img src="../assets/img/<?= htmlspecialchars($latest_order['gambar_desain'] ?: 'cat_sage_reverie.jpg') ?>" alt="<?= htmlspecialchars($latest_order['nama_desain'] ?? 'Undangan') ?>">
          </div>

          <div class="order-focus-info">
            <h3 class="order-focus-couple"><?= htmlspecialchars($latest_order['nama_mempelai'] ?: $pelanggan['nama']) ?></h3>
            <div class="order-focus-event"><?= htmlspecialchars($latest_order['nama_desain'] ?? 'Sage Reverie') ?> · <?= !empty($latest_order['tanggal_acara']) ? date('d F Y', strtotime($latest_order['tanggal_acara'])) : '20 Desember 2026' ?></div>
            <div class="order-focus-location"><?= htmlspecialchars($latest_order['lokasi_acara'] ?: 'Gedung Puri Begawan, Bogor') ?></div>

            <div class="order-focus-badges">
              <span class="badge-status-pembayaran <?= $is_paid ? 'badge-lunas' : 'badge-belum' ?>">
                <span class="badge-dot">●</span> Pembayaran · <?= htmlspecialchars($latest_order['status_pembayaran']) ?>
              </span>
              <span class="badge-status-produksi <?= $is_finished_or_ready ? 'badge-lunas' : 'badge-persetujuan' ?>">
                <span class="badge-dot">●</span> <?= $is_done ? 'Status · Selesai' : ($is_approved_or_ready ? 'Status · Siap Terbit' : 'Proses · ' . htmlspecialchars($latest_order['status_produksi'])) ?>
              </span>
            </div>

            <div class="order-focus-editor-note">
              <?php if ($is_done): ?>
                Undangan telah resmi disetujui &amp; diterbitkan oleh Editor studio. Siap dibagikan ke para tamu undangan.
              <?php elseif ($is_approved_or_ready): ?>
                Draft telah Anda setujui. Tim studio sedang mempersiapkan tautan publikasi resmi.
              <?php elseif ($is_waiting_approval): ?>
                Rani telah mengirim draft revisi. Periksa detail nama dan acara sebelum menyetujui.
              <?php else: ?>
                Pesanan Anda dalam tahap pengerjaan editor studio.
              <?php endif; ?>
            </div>

            <div>
              <?php if ($is_waiting_approval): ?>
                <a href="tinjau-draft.php?id=<?= $latest_order['id_pesanan'] ?>" class="btn-primary" style="display: inline-flex; align-items: center; gap: 6px; padding: 11px 20px;">
                  Tinjau &amp; setujui draft →
                </a>
              <?php elseif ($is_done): ?>
                <a href="../undangan.php?id=<?= (int)$latest_order['id_pesanan'] ?>" target="_blank" class="btn-primary" style="display: inline-flex; align-items: center; gap: 6px; padding: 11px 20px; background: #2E7D32; border-color: #2E7D32;">
                  Lihat undangan terbit ↗
                </a>
              <?php else: ?>
                <a href="tinjau-draft.php?id=<?= $latest_order['id_pesanan'] ?>" class="btn-primary" style="display: inline-flex; align-items: center; gap: 6px; padding: 11px 20px;">
                  Lihat preview undangan →
                </a>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Stepper Tracking (TASK 3: Berubah ke tahap Siap Terbit / Selesai jika disetujui) -->
        <div class="order-stepper">
          <div class="stepper-step completed">
            <span class="step-check">✓</span>
            <span>Pesanan dibuat</span>
          </div>
          <div class="stepper-step <?= $is_paid ? 'completed' : 'active' ?>">
            <span class="step-check"><?= $is_paid ? '✓' : '2' ?></span>
            <span>Pembayaran</span>
          </div>
          <div class="stepper-step <?= ($is_paid && ($is_waiting_approval || $is_finished_or_ready)) ? 'completed' : ($is_paid ? 'active' : '') ?>">
            <span class="step-check"><?= ($is_paid && ($is_waiting_approval || $is_finished_or_ready)) ? '✓' : '3' ?></span>
            <span>Desain</span>
          </div>
          <div class="stepper-step <?= $is_finished_or_ready ? 'completed' : ($is_waiting_approval ? 'active' : '') ?>">
            <span class="step-check"><?= $is_finished_or_ready ? '✓' : '4' ?></span>
            <span>Persetujuan</span>
          </div>
          <div class="stepper-step <?= $is_finished_or_ready ? 'active completed' : '' ?>">
            <span class="step-check"><?= $is_finished_or_ready ? '✓' : '5' ?></span>
            <span><?= $is_done ? 'Selesai' : 'Siap Terbit' ?></span>
          </div>
        </div>
      </div>
    <?php else: ?>
      <!-- Empty State Card for New Users without Orders (Task 1) -->
      <div class="order-focus-card" style="text-align: center; padding: 50px 24px; display: flex; flex-direction: column; align-items: center; justify-content: center;">
        <div style="font-size: 2.4rem; margin-bottom: 12px;">💌</div>
        <h2 class="order-focus-heading" style="margin-bottom: 10px;">Belum ada pesanan aktif</h2>
        <p style="color: var(--usr-text-body); max-width: 420px; margin: 0 auto 22px; font-size: 0.9rem; line-height: 1.6;">
          Mulai rangkai cerita bahagia Anda. Pilih desain undangan pernikahan elegan dari atelier Nimantra Studio untuk memulai.
        </p>
        <a href="katalog.php" class="btn-primary" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px;">
          <span>+</span> Buat pesanan baru
        </a>
      </div>
    <?php endif; ?>

    <!-- Right Side Column -->
    <div class="side-card-stack">
      <!-- Card Satu Langkah Lagi / Status Notice -->
      <div class="side-notice-card">
        <?php if ($latest_order && strtolower($latest_order['status_produksi'] ?? '') === 'selesai'): ?>
          <div class="side-notice-title" style="color: #2E7D32;">Undangan Telah Terbit ✓</div>
          <div class="side-notice-desc">
            Undangan Anda telah resmi disetujui dan diterbitkan oleh editor. Tautan sudah siap dibagikan ke tamu undangan.
          </div>
          <a href="../undangan.php?id=<?= (int)$latest_order['id_pesanan'] ?>" target="_blank" class="btn-outline" style="width: 100%; justify-content: center; margin-top: 10px;">
            Buka hasil undangan ↗
          </a>
        <?php elseif ($latest_order && in_array(strtolower($latest_order['status_produksi'] ?? ''), ['siap terbit', 'siap_terbit'])): ?>
          <div class="side-notice-title" style="color: var(--usr-primary);">Persetujuan Diterima ✓</div>
          <div class="side-notice-desc">
            Terima kasih! Draft undangan telah Anda setujui dan siap diterbitkan oleh editor.
          </div>
        <?php elseif ($latest_order && strtolower($latest_order['status_produksi'] ?? '') === 'menunggu persetujuan'): ?>
          <div class="side-notice-title">Satu langkah lagi</div>
          <div class="side-notice-desc">
            Persetujuan Anda dibutuhkan sebelum undangan diterbitkan.
          </div>
        <?php elseif ($latest_order): ?>
          <div class="side-notice-title">Pesanan dalam proses</div>
          <div class="side-notice-desc">
            Tim atelier sedang merangkai desain undangan sesuai detail pesanan Anda.
          </div>
        <?php else: ?>
          <div class="side-notice-title">Ruang Studio Anda</div>
          <div class="side-notice-desc">
            Pantau setiap progres pesanan, ajukan revisi, dan terbitkan undangan dengan mudah di sini.
          </div>
        <?php endif; ?>
      </div>

      <!-- Card Invoice Terakhir -->
      <div class="invoice-summary-card">
        <div class="invoice-summary-title">Invoice terakhir</div>
        <?php if ($latest_invoice): ?>
          <div class="invoice-summary-meta"><?= htmlspecialchars($latest_invoice['no_invoice']) ?> · <?= htmlspecialchars($latest_invoice['status_pembayaran']) ?></div>
          <div class="invoice-summary-amount"><?= format_rupiah($latest_invoice['jumlah_bayar']) ?></div>
          <div class="invoice-summary-sub"><?= htmlspecialchars($latest_invoice['metode']) ?> · <?= !empty($latest_invoice['tgl_pembayaran']) ? date('d F Y', strtotime($latest_invoice['tgl_pembayaran'])) : date('d F Y') ?></div>
          <div>
            <a href="transaksi.php" class="btn-outline btn-sm" style="display: inline-block; text-decoration: none; padding: 6px 14px;">
              Lihat struk
            </a>
          </div>
        <?php else: ?>
          <div class="invoice-summary-meta">Belum ada transaksi</div>
          <div class="invoice-summary-amount">Rp0</div>
          <div class="invoice-summary-sub">Tidak ada tagihan aktif</div>
          <div>
            <a href="katalog.php" class="btn-outline btn-sm" style="display: inline-block; text-decoration: none; padding: 6px 14px;">
              Lihat katalog
            </a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Bottom Recommendations Section (Lengkapi hari istimewa Anda) -->
  <section class="recommend-section">
    <div class="recommend-header">
      <h2 class="recommend-title">Lengkapi hari istimewa Anda</h2>
      <a href="katalog.php" class="recommend-link">Lihat katalog ↗</a>
    </div>

    <div class="product-cards-grid-3">
      <!-- Card 1: Olive Vow -->
      <div class="product-card">
        <div class="product-card-thumb">
          <img src="../assets/img/cat_olive_vow.jpg" alt="Olive Vow">
        </div>
        <div class="product-card-body">
          <div class="product-card-type">Cetak Premium</div>
          <h3 class="product-card-name">Olive Vow</h3>
          <div class="product-card-price">Rp8.500 / pcs</div>
          <div class="product-card-actions">
            <button type="button" class="btn-card-preview" onclick="openPreviewModal('Olive Vow', 'Cetak Premium', '../assets/img/cat_olive_vow.jpg', 'Rp8.500 / pcs')">
              Preview ↗
            </button>
            <a href="checkout.php?id=4" class="btn-card-order">
              Pilih & pesan
            </a>
          </div>
        </div>
      </div>

      <!-- Card 2: Ivory Letter -->
      <div class="product-card">
        <div class="product-card-thumb">
          <img src="../assets/img/cat_ivory_letter.jpg" alt="Ivory Letter">
        </div>
        <div class="product-card-body">
          <div class="product-card-type">Desain Grafis Undangan</div>
          <h3 class="product-card-name">Ivory Letter</h3>
          <div class="product-card-price">Rp129.000</div>
          <div class="product-card-actions">
            <button type="button" class="btn-card-preview" onclick="openPreviewModal('Ivory Letter', 'Desain Grafis Undangan', '../assets/img/cat_ivory_letter.jpg', 'Rp129.000')">
              Preview ↗
            </button>
            <a href="checkout.php?id=2" class="btn-card-order">
              Pilih & pesan
            </a>
          </div>
        </div>
      </div>

      <!-- Card 3: Petal Motion -->
      <div class="product-card">
        <div class="product-card-thumb">
          <img src="../assets/img/cat_petal_motion.jpg" alt="Petal Motion">
        </div>
        <div class="product-card-body">
          <div class="product-card-type">Video Undangan Simple</div>
          <h3 class="product-card-name">Petal Motion</h3>
          <div class="product-card-price">Rp99.000</div>
          <div class="product-card-actions">
            <button type="button" class="btn-card-preview" onclick="openPreviewModal('Petal Motion', 'Video Undangan Simple', '../assets/img/cat_petal_motion.jpg', 'Rp99.000')">
              Preview ↗
            </button>
            <a href="checkout.php?id=3" class="btn-card-order">
              Pilih & pesan
            </a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Interactive Modal: Draft Tinjauan (Revisi 2) -->
  <div id="draftModal" class="modal-overlay">
    <div class="modal-box" style="max-width: 620px;">
      <button type="button" class="modal-close-btn" onclick="closeModal('draftModal')" aria-label="Tutup tinjau draft">✕</button>
      <div class="page-top-meta" style="margin-bottom: 4px;">DRAFT REVISI 2 · EDITOR RANI</div>
      <h3 style="font-family: var(--usr-font-serif); font-size: 1.7rem; margin-bottom: 8px;">Tinjau Draft Undangan</h3>
      <p style="font-size: 0.84rem; color: var(--usr-text-muted); margin-bottom: 18px;">
        Silakan periksa detail acara, nama mempelai, serta tata letak revisi ke-2 dari atelier Nimantra Studio.
      </p>

      <div style="background-color: #FAF7F2; border: 1px solid var(--usr-border-card); border-radius: 8px; padding: 18px; margin-bottom: 18px; text-align: center;">
        <img src="../assets/img/cat_sage_reverie.jpg" alt="Preview Draft" style="max-height: 260px; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); margin-bottom: 12px;">
        <div style="font-family: var(--usr-font-serif); font-size: 1.35rem; color: var(--usr-text-main);">Nadia & Farhan</div>
        <div style="font-size: 0.84rem; color: var(--usr-text-body); margin-top: 4px;">Minggu, 20 Desember 2026 · Resepsi: 11.00 - 14.00 WIB</div>
        <div style="font-size: 0.8rem; color: var(--usr-text-muted);">Gedung Puri Begawan, Bogor</div>
      </div>

      <form action="actions.php" method="POST">
        <input type="hidden" name="action" value="approve_draft">
        <input type="hidden" name="id_pesanan" value="1">
        
        <div style="margin-bottom: 16px;">
          <label style="display: block; font-size: 0.82rem; font-weight: 600; margin-bottom: 6px;">Catatan Tambahan (Bila masih ada revisi minor):</label>
          <textarea name="catatan_pelanggan" rows="2" class="form-control-custom" placeholder="Tuliskan catatan bila masih ada koreksi..."></textarea>
        </div>

        <div class="usr-action-row" style="justify-content: flex-end;">
          <button type="button" class="btn-outline" onclick="closeModal('draftModal')">Tutup</button>
          <button type="submit" name="status" value="revisi" class="btn-outline" style="border-color: #A16B4D; color: #A16B4D;">Minta Revisi Lanjutan</button>
          <button type="submit" name="status" value="setuju" class="btn-primary">✓ Setujui Draft & Terbitkan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Interactive Modal: Struk Pembayaran -->
  <div id="strukModal" class="modal-overlay">
    <div class="modal-box" style="max-width: 500px; text-align: center;">
      <button type="button" class="modal-close-btn" onclick="closeModal('strukModal')" aria-label="Tutup struk pembayaran">✕</button>
      
      <div style="padding-bottom: 16px; border-bottom: 1px dashed #DCD6CA; margin-bottom: 18px;">
        <img src="../assets/img/logo_nimantra_baru.png" alt="Nimantra" style="width: 44px; height: 44px; margin-bottom: 6px;">
        <div style="font-family: var(--usr-font-serif); font-size: 1.4rem; font-weight: 600;">nimantra studio</div>
        <div style="font-size: 0.72rem; letter-spacing: 0.1em; color: var(--usr-text-muted); text-transform: uppercase;">Bukti Pembayaran Resmi</div>
      </div>

      <div style="font-size: 0.84rem; text-align: left; line-height: 1.8; margin-bottom: 20px;">
        <div style="display: flex; justify-content: space-between;">
          <span style="color: var(--usr-text-muted);">No. Invoice</span>
          <span style="font-weight: 600;">INV/2026/1018/0248</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: var(--usr-text-muted);">Tanggal Bayar</span>
          <span>18 Oktober 2026, 14:32 WIB</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: var(--usr-text-muted);">Pelanggan</span>
          <span>Nadia Amalia</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: var(--usr-text-muted);">Paket</span>
          <span>Sage Reverie (Website Signature)</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: var(--usr-text-muted);">Metode</span>
          <span>QRIS Digital</span>
        </div>
        <div style="display: flex; justify-content: space-between; border-top: 1px dashed #DCD6CA; padding-top: 8px; margin-top: 8px; font-size: 1rem;">
          <span style="font-weight: 600;">Total Lunas</span>
          <span style="font-family: var(--usr-font-serif); font-weight: 700; color: var(--usr-primary-dark);">Rp251.500</span>
        </div>
      </div>

      <div class="usr-action-row" style="justify-content: center;">
        <button type="button" class="btn-outline" onclick="window.print()">Cetak Struk</button>
        <button type="button" class="btn-primary" onclick="closeModal('strukModal')">Selesai</button>
      </div>
    </div>
  </div>

  <!-- Interactive Modal: Preview Desain Modal -->
  <div id="previewModal" class="modal-overlay">
    <div class="modal-box" style="max-width: 520px; text-align: center;">
      <button type="button" class="modal-close-btn" onclick="closeModal('previewModal')" aria-label="Tutup preview desain">✕</button>
      <div id="previewType" class="page-top-meta" style="margin-bottom: 4px;">PREVIEW</div>
      <h3 id="previewTitle" style="font-family: var(--usr-font-serif); font-size: 1.6rem; margin-bottom: 12px;">Desain</h3>
      <div style="max-height: 320px; overflow: hidden; border-radius: 8px; margin-bottom: 14px; border: 1px solid var(--usr-border-card);">
        <img id="previewImg" src="" alt="Preview Desain" style="width: 100%; height: 100%; object-fit: cover;">
      </div>
      <div id="previewPrice" style="font-size: 1.1rem; font-weight: 600; color: var(--usr-primary); margin-bottom: 18px;">Rp0</div>
      <div class="usr-action-row" style="justify-content: center;">
        <button type="button" class="btn-outline" onclick="closeModal('previewModal')">Tutup</button>
        <a id="previewOrderBtn" href="#" class="btn-primary">Pilih & Pesan Desain Ini →</a>
      </div>
    </div>
  </div>

  <script>
  function openPreviewModal(name, type, imgUrl, price, id) {
    document.getElementById('previewTitle').textContent = name;
    document.getElementById('previewType').textContent = type.toUpperCase();
    var imgEl = document.getElementById('previewImg');
    imgEl.onerror = function() {
      imgEl.onerror = null;
      imgEl.src = '../assets/img/cat_sage_reverie.jpg';
    };
    imgEl.src = imgUrl;
    document.getElementById('previewPrice').textContent = price;
    document.getElementById('previewOrderBtn').href = 'checkout.php?design=' + encodeURIComponent(name) + (id ? '&id=' + encodeURIComponent(id) : '');
    openModal('previewModal');
  }
  </script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
