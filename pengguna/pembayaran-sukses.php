<?php
/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan
 * 13 / PENGGUNA · Pembayaran Diterima / Sukses (Mockup 13)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'pesanan';
$page_title = 'Pembayaran Diterima — Nimantra Studio';

$pdo = getPelangganDB();
$pelanggan = $_SESSION['pelanggan_user'];
$user_id = $pelanggan['id'] ?? 5;
$flash = get_flash_message();

// Parameter order atau default NMT-2026-0248
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 1;
$order_param = $_GET['order'] ?? '';

$no_pesanan = 'NMT-2026-0248';
$no_invoice = 'INV/2026/1018/0248';
$ref_bayar = 'NMT-PAY-0248';
$paket_nama = 'Sage Reverie · Website Signature';
$jumlah_ket = 'Jumlah 1 undangan website';
$subtotal = 249000;
$biaya_layanan = 2500;
$total_bayar = 251500;
$tgl_pesan = '18 Oktober 2026';
$tgl_bayar = '18 Oktober 2026, 14.32 WIB';
$metode = 'QRIS';

if ($pdo) {
    try {
        if (!empty($order_param)) {
            $stmt = $pdo->prepare("SELECT p.*, d.nama_desain, b.no_invoice, b.tgl_pembayaran, b.referensi_pembayaran, b.metode as pay_metode 
                                   FROM pesanan p 
                                   LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain 
                                   LEFT JOIN pembayaran b ON p.id_pesanan = b.id_pesanan 
                                   WHERE p.no_pesanan = ? LIMIT 1");
            $stmt->execute([$order_param]);
        } else {
            $stmt = $pdo->prepare("SELECT p.*, d.nama_desain, b.no_invoice, b.tgl_pembayaran, b.referensi_pembayaran, b.metode as pay_metode 
                                   FROM pesanan p 
                                   LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain 
                                   LEFT JOIN pembayaran b ON p.id_pesanan = b.id_pesanan 
                                   WHERE p.id_pesanan = ? LIMIT 1");
            $stmt->execute([$order_id]);
        }
        $row = $stmt->fetch();
        if ($row) {
            $order_id = (int)$row['id_pesanan'];
            $no_pesanan = $row['no_pesanan'];
            $total_bayar = (float)$row['total_harga'];
            $biaya_layanan = (float)($row['biaya_layanan'] ?? 2500);
            $subtotal = $total_bayar > $biaya_layanan ? ($total_bayar - $biaya_layanan) : $total_bayar;
            $nama_d = $row['nama_desain'] ?? ($row['jenis_produk'] ?? 'Sage Reverie');
            $paket_nama = $nama_d . ' · ' . ($row['paket_nama'] ?? 'Website Signature');
            $jumlah_ket = 'Jumlah ' . ($row['jumlah'] ?? 1) . ' undangan ' . strtolower($row['jenis_produk'] ?? 'website');
            $tgl_pesan = date('d F Y', strtotime($row['tgl_pesanan'] ?? '2026-10-18'));
            if (!empty($row['tgl_pembayaran'])) {
                $tgl_bayar = date('d F Y, H.i', strtotime($row['tgl_pembayaran'])) . ' WIB';
            } else {
                $tgl_bayar = date('d F Y, H.i') . ' WIB';
            }
            if (!empty($row['no_invoice'])) $no_invoice = $row['no_invoice'];
            if (!empty($row['referensi_pembayaran'])) $ref_bayar = $row['referensi_pembayaran'];
            if (!empty($row['pay_metode'])) $metode = $row['pay_metode'];
        }
    } catch (Exception $e) {}
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="user-main">
  <!-- Top Meta Breadcrumb -->
  <div class="page-top-meta">13 / PENGGUNA · Pesanan saya</div>

  <?php if ($flash): ?>
    <div class="flash-alert flash-alert-<?= htmlspecialchars($flash['type']) ?>" style="margin-bottom: 20px;">
      <span><?= htmlspecialchars($flash['text']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer;">✕</button>
    </div>
  <?php endif; ?>

  <!-- Page Header -->
  <div style="margin-bottom: 24px;">
    <h1 class="page-title" style="margin-bottom: 6px;">Pembayaran diterima. Terima kasih, Nadia.</h1>
    <p class="page-subtitle" style="margin: 0; font-family: monospace; font-size: 0.88rem; color: var(--usr-text-muted);">
      <?= htmlspecialchars($no_pesanan) ?> · Bukti pembayaran online tersimpan di akun Anda.
    </p>
  </div>

  <!-- Success Alert Banner -->
  <div style="background-color: #EBF1EA; border: 1px solid #D1DFCF; border-radius: var(--usr-radius-sm); padding: 14px 20px; margin-bottom: 28px; display: flex; align-items: flex-start; gap: 12px;">
    <span style="display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 50%; background-color: var(--usr-primary); color: #fff; font-size: 0.75rem; font-weight: bold; flex-shrink: 0; margin-top: 2px;">✓</span>
    <div style="font-size: 0.86rem; color: var(--usr-text-main); line-height: 1.5;">
      <strong style="color: var(--usr-primary-dark); font-weight: 600;">Pembayaran berhasil · Lunas</strong><br>
      <?= format_rupiah($total_bayar) ?> dibayar melalui <?= htmlspecialchars($metode) ?> pada <?= htmlspecialchars($tgl_bayar) ?>. Pesanan Anda siap masuk tahap desain.
    </div>
  </div>

  <!-- Two Column Layout: Receipt Left, Action/Progress Right -->
  <div class="usr-split-equal">
    
    <!-- LEFT: Struk Pembayaran Card -->
    <div>
      <div class="profile-card" style="background-color: #FAF7F2; border: 1px solid var(--usr-border-card); padding: 28px 24px;">
        
        <!-- Header Struk -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 18px;">
          <div style="display: flex; align-items: center; gap: 10px;">
            <img src="../assets/img/logo_nimantra_baru.png" alt="Nimantra Studio Logo" style="width: 32px; height: 32px; object-fit: contain;">
            <span style="font-family: var(--usr-font-serif); font-size: 1.15rem; font-weight: 600; letter-spacing: 0.05em; color: var(--usr-text-main);">nimantra studio</span>
          </div>
          <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.75rem; font-weight: 600; color: #2E5B35; background-color: #E8F0E8; padding: 4px 10px; border-radius: 20px;">
            <span style="font-size: 0.6rem;">●</span> Lunas
          </span>
        </div>

        <h2 style="font-family: var(--usr-font-serif); font-size: 1.75rem; font-weight: 500; color: var(--usr-text-main); margin-bottom: 12px;">
          Struk pembayaran
        </h2>

        <!-- Metadata -->
        <div style="font-size: 0.82rem; color: var(--usr-text-muted); line-height: 1.7; margin-bottom: 20px;">
          <div style="font-family: monospace; font-size: 0.8rem; color: var(--usr-text-main); margin-bottom: 4px;">
            <?= htmlspecialchars($no_invoice) ?> · <?= htmlspecialchars($no_pesanan) ?>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span>Nama pemesan</span>
            <span style="color: var(--usr-text-main); font-weight: 500;"><?= htmlspecialchars($pelanggan['nama']) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span>Tanggal pesanan</span>
            <span style="color: var(--usr-text-main);"><?= htmlspecialchars($tgl_pesan) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span>Tanggal bayar</span>
            <span style="color: var(--usr-text-main);"><?= htmlspecialchars($tgl_bayar) ?></span>
          </div>
        </div>

        <div style="border-top: 1px solid var(--usr-border-subtle); margin: 18px 0;"></div>

        <!-- Detail Produk -->
        <div style="margin-bottom: 18px;">
          <div style="font-family: var(--usr-font-serif); font-size: 1.25rem; font-weight: 600; color: var(--usr-text-main); margin-bottom: 4px;">
            <?= htmlspecialchars($paket_nama) ?>
          </div>
          <div style="font-size: 0.8rem; color: var(--usr-text-muted); margin-bottom: 14px;">
            <?= htmlspecialchars($jumlah_ket) ?>
          </div>

          <div style="font-size: 0.82rem; line-height: 1.9; color: var(--usr-text-body);">
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--usr-text-muted);">Subtotal paket</span>
              <span style="font-weight: 500;"><?= format_rupiah($subtotal) ?></span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--usr-text-muted);">Personalisasi</span>
              <span>Termasuk</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
              <span style="color: var(--usr-text-muted);">Biaya layanan</span>
              <span><?= format_rupiah($biaya_layanan) ?></span>
            </div>
          </div>
        </div>

        <div style="border-top: 1px solid var(--usr-border-subtle); margin: 18px 0;"></div>

        <!-- Total Pembayaran -->
        <div style="margin-bottom: 18px;">
          <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 8px;">
            <span style="font-size: 0.84rem; color: var(--usr-text-muted);">Total pembayaran</span>
            <span style="font-family: var(--usr-font-serif); font-size: 1.7rem; font-weight: 600; color: var(--usr-primary-dark);">
              <?= format_rupiah($total_bayar) ?>
            </span>
          </div>
          <div style="display: flex; justify-content: space-between; font-size: 0.8rem; color: var(--usr-text-muted); margin-bottom: 4px;">
            <span>Metode</span>
            <span style="color: var(--usr-text-main); font-weight: 500;"><?= htmlspecialchars($metode) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between; font-size: 0.8rem; color: var(--usr-text-muted);">
            <span>Referensi pembayaran</span>
            <span style="font-family: monospace; color: var(--usr-text-main);"><?= htmlspecialchars($ref_bayar) ?></span>
          </div>
        </div>

        <div style="font-size: 0.78rem; font-style: italic; color: var(--usr-text-muted); margin-bottom: 24px; line-height: 1.5; padding: 12px 14px; background-color: rgba(255,255,255,0.6); border-radius: 6px;">
          Terima kasih telah mempercayakan cerita bahagia Anda kepada nimantra studio.
        </div>

        <!-- Receipt Action Buttons -->
        <div class="usr-action-row">
          <button type="button" class="btn-primary" style="flex: 1; padding: 10px 14px; cursor: pointer;" onclick="window.print()">
            Unduh PDF
          </button>
          <button type="button" class="btn-outline" style="flex: 1; padding: 10px 14px; cursor: pointer;" onclick="navigator.clipboard.writeText(window.location.href); alert('Tautan struk pembayaran telah disalin ke clipboard Anda.');">
            Bagikan
          </button>
          <button type="button" class="btn-outline" style="flex: 1; padding: 10px 14px; cursor: pointer;" onclick="window.print()">
            Cetak
          </button>
        </div>

      </div>

      <div style="font-size: 0.74rem; color: var(--usr-text-muted); text-align: center; margin-top: 12px;">
        Data contoh · nimantrastudio12@gmail.com
      </div>
    </div>

    <!-- RIGHT: Next Steps & Preparation Checklist -->
    <div style="display: flex; flex-direction: column; gap: 20px;">
      
      <!-- Card: Cerita Anda Segera Dirangkai -->
      <div class="profile-card" style="background-color: #FAF7F2; border: 1px solid var(--usr-border-card); padding: 28px 24px;">
        <h2 style="font-family: var(--usr-font-serif); font-size: 1.6rem; font-weight: 500; color: var(--usr-text-main); margin-bottom: 18px;">
          Cerita Anda segera dirangkai
        </h2>

        <!-- Invitation Preview Mock Frame -->
        <div style="background: #EFECE6; border: 1px solid var(--usr-border-card); border-radius: var(--usr-radius-sm); padding: 22px; text-align: center; margin-bottom: 18px;">
          <div style="font-size: 0.65rem; letter-spacing: 0.18em; text-transform: uppercase; color: var(--usr-text-muted); margin-bottom: 8px;">
            PERNIKAHAN
          </div>
          <div style="font-family: var(--usr-font-serif); font-size: 1.9rem; font-style: italic; color: var(--usr-text-main); line-height: 1.2; margin-bottom: 10px;">
            Nadia<br><span style="font-size: 1.3rem; font-style: normal; font-family: var(--usr-font-sans); color: var(--usr-primary);">&</span><br>Farhan
          </div>
          <div style="font-size: 0.74rem; letter-spacing: 0.08em; text-transform: uppercase; color: var(--usr-text-main); font-weight: 600; margin-bottom: 4px;">
            20 DESEMBER 2026
          </div>
          <div style="font-size: 0.75rem; color: var(--usr-text-muted);">
            Gedung Puri Begawan · Bogor
          </div>
        </div>

        <h3 style="font-family: var(--usr-font-serif); font-size: 1.35rem; font-weight: 600; color: var(--usr-text-main); margin-bottom: 6px;">
          Nadia &amp; Farhan
        </h3>

        <!-- Status indicator -->
        <div style="display: flex; align-items: center; gap: 6px; font-size: 0.8rem; color: #8C7B42; font-weight: 500; margin-bottom: 10px;">
          <span style="font-size: 0.6rem;">●</span> Proses · Menunggu detail lengkap
        </div>

        <p style="font-size: 0.82rem; color: var(--usr-text-body); line-height: 1.6; margin-bottom: 18px;">
          Lengkapi data acara, foto, dan musik Anda. Editor akan menyiapkan draft setelah semua materi tersedia.
        </p>

        <!-- Stepper -->
        <div style="border-top: 1px solid var(--usr-border-subtle); padding-top: 14px; margin-bottom: 22px;">
          <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 6px 10px; font-size: 0.74rem; color: var(--usr-text-muted);">
            <span style="color: var(--usr-primary-dark); font-weight: 600;">✓ Pesanan dibuat</span>
            <span style="color: var(--usr-primary-dark); font-weight: 600;">✓ Pembayaran</span>
            <span>Desain</span>
            <span>Persetujuan</span>
            <span>Selesai</span>
          </div>
          <div style="height: 3px; background: #E0DDD5; border-radius: 2px; margin-top: 8px; position: relative;">
            <div style="position: absolute; left: 0; top: 0; height: 100%; width: 40%; background: var(--usr-primary); border-radius: 2px;"></div>
          </div>
        </div>

        <!-- Action Links -->
        <div style="display: flex; flex-direction: column; gap: 10px;">
          <a href="kustomisasi.php?order=<?= urlencode($no_pesanan) ?>" class="btn-primary" style="text-align: center; justify-content: center; padding: 12px; font-weight: 600;">
            Lanjutkan kustomisasi →
          </a>
          <a href="tinjau-draft.php?id=<?= $order_id ?>" class="btn-outline" style="text-align: center; justify-content: center; padding: 10px;">
            Lihat detail pesanan &amp; draft
          </a>
        </div>
      </div>

      <!-- Card: Yang Perlu Disiapkan -->
      <div class="profile-card" style="background-color: #FAF7F2; border: 1px solid var(--usr-border-card); padding: 24px;">
        <h3 style="font-family: var(--usr-font-serif); font-size: 1.35rem; font-weight: 500; color: var(--usr-text-main); margin-bottom: 14px;">
          Yang perlu disiapkan
        </h3>

        <div style="display: flex; flex-direction: column; gap: 10px; font-size: 0.82rem; color: var(--usr-text-body); line-height: 1.5; margin-bottom: 16px;">
          <div><strong style="color: var(--usr-primary-dark); font-family: monospace;">01</strong> · Nama lengkap kedua mempelai</div>
          <div><strong style="color: var(--usr-primary-dark); font-family: monospace;">02</strong> · Tanggal, waktu, dan lokasi acara</div>
          <div><strong style="color: var(--usr-primary-dark); font-family: monospace;">03</strong> · Foto pilihan dan musik latar</div>
          <div><strong style="color: var(--usr-primary-dark); font-family: monospace;">04</strong> · Cerita atau kutipan personal</div>
        </div>

        <div style="font-size: 0.78rem; color: var(--usr-text-muted); background: rgba(0,0,0,0.02); padding: 8px 12px; border-radius: 6px; margin-bottom: 14px;">
          Estimasi draft 2–3 hari kerja setelah data lengkap.
        </div>

        <div style="font-size: 0.75rem; color: var(--usr-text-muted); line-height: 1.6;">
          Konfirmasi dikirim ke <strong><?= htmlspecialchars($pelanggan['email']) ?></strong>.<br>
          Bantuan studio: <a href="https://wa.me/6281928719607" target="_blank" style="color: var(--usr-primary-dark); font-weight: 500;">081928719607</a>
        </div>
      </div>

    </div>

  </div>

  <!-- Bottom Page Footnote -->
  <div style="font-size: 0.75rem; color: var(--usr-text-muted); text-align: center; margin-top: 40px; padding-top: 20px; border-top: 1px solid var(--usr-border-subtle);">
    nimantra studio · Data contoh · nimantrastudio12@gmail.com
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
