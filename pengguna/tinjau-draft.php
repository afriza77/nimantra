<?php
/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan Preview & Persetujuan Draft
 * Mockup 10: 10 / PENGGUNA - Pesanan saya (Satu pandangan sebelum dibagikan · NMT-2026-0248)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'pesanan';
$page_title = 'Preview & Persetujuan Draft — Nimantra Studio';

$pelanggan = $_SESSION['pelanggan_user'];
$user_id = $pelanggan['id'] ?? ($_SESSION['user_id'] ?? 5);
$flash = get_flash_message();
$pdo = getPelangganDB();

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 1;
$no_pesanan = 'NMT-2026-0248';
$mempelai = 'Nadia & Farhan';
$nama_pelanggan = $pelanggan['nama'] ?? 'Nadia Amalia';
$nama_desain = 'Sage Reverie';
$nama_editor = 'Rani Pratiwi';
$slug_undangan = 'nadia-farhan';
$tahap_revisi = 'Draft revisi 2';
$catatan_revisi_lama = '';
$status_produksi = 'Menunggu persetujuan';
$draft_file = '';
$tgl_acara = '20 DESEMBER 2026';
$tgl_acara_biasa = '20 Desember 2026';
$lokasi_acara = 'Lokasi belum diisi';
$waktu_acara = '08.00 / 11.00–14.00 WIB';
$font_judul = 'Cormorant Garamond';
$warna_tema = '#384A38';
$tema = 'Botanical Sage';

if ($pdo) {
    try {
        if (!isset($_GET['id']) && $user_id) {
            $stmtMy = $pdo->prepare("SELECT id_pesanan FROM pesanan WHERE id_user = ? ORDER BY id_pesanan DESC LIMIT 1");
            $stmtMy->execute([$user_id]);
            $myOrdId = $stmtMy->fetchColumn();
            if ($myOrdId) {
                $order_id = (int)$myOrdId;
            }
        }

        $stmt = $pdo->prepare("SELECT p.*, d.nama_desain, d.gambar_desain, e.nama AS nama_editor FROM pesanan p LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain LEFT JOIN users e ON p.id_editor = e.id_user WHERE p.id_pesanan = ? LIMIT 1");
        $stmt->execute([$order_id]);
        $ord = $stmt->fetch();
        if ($ord) {
            $no_pesanan = $ord['no_pesanan'];
            $mempelai = $ord['nama_mempelai'] ?: ($ord['nama_pelanggan'] ?: 'Mempelai');
            $nama_pelanggan = $ord['nama_pelanggan'] ?: $nama_pelanggan;
            $nama_desain = $ord['nama_desain'] ?: 'Sage Reverie';
            $nama_editor = $ord['nama_editor'] ?: 'Rani Pratiwi';
            $slug_undangan = $ord['slug_undangan'] ?: 'undangan';
            $tahap_revisi = $ord['tahap_editor'] ?: 'Draft revisi 2';
            $catatan_revisi_lama = $ord['catatan_revisi'] ?: '';
            $status_produksi = $ord['status_produksi'] ?: 'Menunggu persetujuan';
            $draft_file = $ord['draft_file'] ?: '';
            if (!empty($ord['tanggal_acara'])) {
                $tgl_acara_biasa = format_tanggal_indo($ord['tanggal_acara']);
                $tgl_acara = strtoupper($tgl_acara_biasa);
            }
            $lokasi_acara = !empty(trim((string)($ord['lokasi_acara'] ?? ''))) ? trim($ord['lokasi_acara']) : 'Lokasi belum diisi';
            if (!empty($ord['waktu_acara'])) {
                $waktu_acara = $ord['waktu_acara'];
            }
            if (!empty($ord['font_judul'])) {
                $font_judul = $ord['font_judul'];
            }
            if (!empty($ord['warna_tema']) && preg_match('/^#[0-9A-Fa-f]{3,6}$/', $ord['warna_tema']) && strtolower($ord['warna_tema']) !== '#faf7f2') {
                $warna_tema = $ord['warna_tema'];
            }
            if (!empty($ord['tema'])) {
                $tema = $ord['tema'];
            }
        }
    } catch (Exception $e) {}
}

if (strpos($mempelai, '&') !== false) {
    $mempelai_parts = array_map('trim', explode('&', $mempelai, 2));
} elseif (stripos($mempelai, ' dan ') !== false) {
    $mempelai_parts = array_map('trim', preg_split('/\s+dan\s+/i', $mempelai, 2));
} else {
    $mempelai_parts = [$mempelai, ''];
}
$mempelai_1 = $mempelai_parts[0] ?: $mempelai;
$mempelai_2 = $mempelai_parts[1] ?? '';
$mempelai_display = $mempelai_2 !== '' ? ($mempelai_1 . ' & ' . $mempelai_2) : $mempelai_1;

$waktu_parts = array_map('trim', explode('/', $waktu_acara, 2));
$jam_akad = $waktu_parts[0] ?: '08.00 WIB';
$jam_resepsi = $waktu_parts[1] ?? $jam_akad;

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<?php
$st_prod_lower = strtolower(trim($status_produksi ?? ''));
$is_done = ($st_prod_lower === 'selesai');
$is_ready = in_array($st_prod_lower, ['siap terbit', 'siap_terbit'], true);
$is_revision_pending = ($st_prod_lower === 'menunggu pengerjaan editor');
$is_waiting_approval = ($st_prod_lower === 'menunggu persetujuan');
?>
<main class="user-main">
  <!-- Top Meta Breadcrumb -->
  <div class="page-top-meta">10 / PENGGUNA · Pesanan saya</div>

  <?php if ($flash): ?>
    <div class="flash-alert flash-alert-<?= htmlspecialchars($flash['type']) ?>">
      <span><?= htmlspecialchars($flash['text']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer;">✕</button>
    </div>
  <?php endif; ?>

  <!-- Header Row -->
  <div class="page-header-row" style="margin-bottom: 16px;">
    <div>
      <h1 class="page-title">Satu pandangan sebelum dibagikan</h1>
      <p class="page-subtitle"><?= htmlspecialchars($no_pesanan) ?> · Preview &amp; persetujuan · <?= htmlspecialchars($tahap_revisi) ?></p>
    </div>
  </div>

  <!-- Status & Switcher -->
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <?php if ($is_done): ?>
      <div style="font-size: 0.82rem; color: #2E7D32; font-weight: 600; display: flex; align-items: center; gap: 6px;">
        <span style="color:#2E7D32;">●</span> Undangan Telah Diterbitkan · Selesai
      </div>
    <?php elseif ($is_ready): ?>
      <div style="font-size: 0.82rem; color: #2E6030; font-weight: 600; display: flex; align-items: center; gap: 6px;">
        <span style="color:#2E6030;">●</span> Disetujui Pelanggan · Siap Terbit
      </div>
    <?php elseif ($is_revision_pending): ?>
      <div style="font-size: 0.82rem; color: #A65B21; font-weight: 600; display: flex; align-items: center; gap: 6px;">
        <span style="color:#A65B21;">●</span> Revisi Diajukan · Menunggu Pengerjaan Editor
      </div>
    <?php elseif ($is_waiting_approval): ?>
      <div style="font-size: 0.82rem; color: var(--usr-primary); font-weight: 500; display: flex; align-items: center; gap: 6px;">
        <span style="color:var(--usr-primary);">●</span> Menunggu persetujuan Anda
      </div>
    <?php else: ?>
      <div style="font-size: 0.82rem; color: var(--usr-text-body); font-weight: 500; display: flex; align-items: center; gap: 6px;">
        <span style="color:var(--usr-primary);">●</span> Status · <?= htmlspecialchars($status_produksi) ?>
      </div>
    <?php endif; ?>
    <div style="display: flex; gap: 4px;">
      <button type="button" class="payment-method-btn selected" style="padding: 4px 12px; font-size: 0.78rem;">Desktop</button>
      <button type="button" class="payment-method-btn" style="padding: 4px 12px; font-size: 0.78rem;" onclick="window.location.href='kustomisasi.php?id=<?= (int)$order_id ?>'">Ponsel</button>
    </div>
  </div>

  <div class="usr-split-draft">
    <!-- Left Column: Browser Mockup Frame -->
    <div style="min-width: 0;">
      <div class="browser-mockup-frame">
        <!-- Browser Header Bar -->
        <div class="browser-header-bar">
          <div class="browser-dots">
            <span class="browser-dot" style="background:#FF5F56;"></span>
            <span class="browser-dot" style="background:#FFBD2E;"></span>
            <span class="browser-dot" style="background:#27C93F;"></span>
          </div>
          <div class="browser-url-bar">
            undangan.nimantra / <?= htmlspecialchars($slug_undangan) ?>
          </div>
        </div>

        <!-- Rendered Invitation Content -->
        <div class="usr-draft-stage">
          <!-- Top Card Arch Frame -->
          <div class="usr-draft-arch">
            <div style="font-size: 0.68rem; letter-spacing: 0.12em; color: <?= htmlspecialchars($warna_tema) ?>; text-transform: uppercase; margin-bottom: 12px; font-weight: 600;">PERNIKAHAN · <?= htmlspecialchars($nama_desain) ?></div>
            
            <h2 class="usr-draft-arch-title" style="font-family: '<?= htmlspecialchars($font_judul) ?>', var(--usr-font-serif);">
              <?php if ($mempelai_2 !== ''): ?>
                <?= htmlspecialchars($mempelai_1) ?><br><span style="font-size: 0.7em; font-style: italic; color: #C99A58;">&amp;</span><br><?= htmlspecialchars($mempelai_2) ?>
              <?php else: ?>
                <?= htmlspecialchars($mempelai_display) ?>
              <?php endif; ?>
            </h2>

            <div style="font-size: 0.8rem; color: var(--usr-text-muted); margin-top: 14px; margin-bottom: 2px;">
              <?= htmlspecialchars($tgl_acara) ?>
            </div>
            <div style="font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 24px;">
              <?= htmlspecialchars($lokasi_acara) ?>
            </div>

            <div style="font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 4px;">Kepada Yth. Bapak/Ibu/Saudara/i</div>
            <div style="font-size: 1rem; font-weight: 600; color: #242823; margin-bottom: 20px;">Tamu Undangan</div>

            <div style="background-color: <?= htmlspecialchars($warna_tema) ?>; color: #FFFFFF; font-size: 0.78rem; padding: 8px 24px; border-radius: 9999px; display: inline-block;">
              BUKA UNDANGAN
            </div>
          </div>

          <!-- Section: Dengan Penuh Rasa Syukur -->
          <div class="usr-draft-story">
            <h3 style="font-family: '<?= htmlspecialchars($font_judul) ?>', var(--usr-font-serif); font-size: 1.6rem; color: var(--usr-text-main); margin-bottom: 6px;">
              Dengan penuh rasa syukur
            </h3>
            <p style="font-size: 0.82rem; color: var(--usr-text-body); line-height: 1.5; margin-bottom: 20px;">
              Kami mengundang Bapak/Ibu/Saudara/i untuk merayakan pernikahan <?= htmlspecialchars($mempelai_display) ?>.
            </p>

            <div class="usr-grid-2" style="margin-bottom: 18px;">
              <div style="background: #FFFFFF; border: 1px solid var(--usr-border-card); border-radius: 8px; padding: 14px;">
                <div style="font-family: var(--usr-font-serif); font-size: 1.15rem; color: var(--usr-text-main); margin-bottom: 4px;">Akad nikah</div>
                <div style="font-size: 0.76rem; color: var(--usr-text-body);"><?= htmlspecialchars($tgl_acara_biasa) ?></div>
                <div style="font-size: 0.74rem; color: var(--usr-text-muted);"><?= htmlspecialchars($jam_akad) ?></div>
              </div>

              <div style="background: #FFFFFF; border: 1px solid var(--usr-border-card); border-radius: 8px; padding: 14px;">
                <div style="font-family: var(--usr-font-serif); font-size: 1.15rem; color: var(--usr-text-main); margin-bottom: 4px;">Resepsi</div>
                <div style="font-size: 0.76rem; color: var(--usr-text-body);"><?= htmlspecialchars($tgl_acara_biasa) ?></div>
                <div style="font-size: 0.74rem; color: var(--usr-text-muted);"><?= htmlspecialchars($jam_resepsi) ?></div>
              </div>
            </div>

            <div style="font-size: 0.78rem; color: var(--usr-text-muted);">
              <?= htmlspecialchars($lokasi_acara) ?>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Right Column: Approval Checklist, Revisions, Warnings -->
    <div>
      <?php if (!empty($draft_file)): ?>
        <!-- Card Draft File Hasil Pekerjaan Editor -->
        <div style="background-color: #FAF8F4; border: 1px solid #D5CEBF; border-radius: 8px; padding: 14px 16px; margin-bottom: 18px;">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
            <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--usr-primary); font-weight: 600;">Draft Hasil Revisi Editor</span>
            <span style="font-size: 0.72rem; background: #EBF5EB; color: #2E6030; padding: 2px 8px; border-radius: 999px; font-weight: 600;">Tersedia</span>
          </div>
          <div style="font-weight: 600; font-size: 0.88rem; color: var(--usr-primary-dark); margin-bottom: 6px; display:flex; align-items:center; gap:6px; word-break:break-all;">
            <span>📄</span> <?= htmlspecialchars($draft_file) ?>
          </div>
          <p style="font-size: 0.78rem; color: var(--usr-text-body); line-height: 1.45; margin-bottom: 10px;">
            Editor telah mengunggah pembaruan desain berdasarkan instruksi revisi. Silakan validasi kesesuaian dan berikan persetujuan di bawah ini.
          </p>
          <?php 
          $draft_url = '../assets/uploads/drafts/' . $draft_file;
          if (file_exists(__DIR__ . '/' . $draft_url)): 
          ?>
            <a href="<?= htmlspecialchars($draft_url) ?>" target="_blank" download class="btn-outline" style="font-size: 0.78rem; padding: 6px 14px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
              Unduh / Buka File Draft ↗
            </a>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if ($is_done): ?>
        <div style="background:#EBF5EB; border:1px solid #C8E6C9; color:#2E6030; border-radius:8px; padding:14px 16px; margin-bottom:18px;">
          <div style="font-weight:600; font-size:0.9rem; margin-bottom:4px; display:flex; align-items:center; gap:6px;">
            <span>✓</span> Undangan Telah Resmi Diterbitkan (Selesai)
          </div>
          <div style="font-size:0.78rem; line-height:1.45; color:#365338; margin-bottom:12px;">
            Undangan Anda telah disetujui dan resmi diterbitkan oleh Editor studio. Kini sudah siap dibagikan ke para tamu undangan.
          </div>
          <a href="../undangan.php?id=<?= (int)$order_id ?>" target="_blank" class="btn-primary" style="display:inline-flex; align-items:center; gap:6px; padding:9px 16px; background:#2E7D32; border-color:#2E7D32;">
            Lihat undangan terbit ↗
          </a>
        </div>

        <!-- Card 1 (Read-only when Selesai): Detail Akhir Penerbitan -->
        <div class="form-group-box">
          <h2 class="form-group-title">Detail penerbitan</h2>

          <div style="font-size: 0.82rem; color: var(--usr-text-body); margin-bottom: 4px;">
            Editor Anda: <strong><?= htmlspecialchars($nama_editor) ?></strong>
          </div>
          <div style="font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 16px;">
            Status produksi: <strong style="color:#2E7D32;"><?= htmlspecialchars($status_produksi) ?></strong>
          </div>

          <div style="display: flex; flex-direction: column; gap: 10px; font-size: 0.82rem; margin-bottom: 18px; color: var(--usr-text-body);">
            <div style="display: flex; align-items: center; gap: 8px;"><span style="color:#2E7D32; font-weight:700;">✓</span><span>Nama mempelai sudah tepat</span></div>
            <div style="display: flex; align-items: center; gap: 8px;"><span style="color:#2E7D32; font-weight:700;">✓</span><span>Tanggal &amp; jam acara sudah benar</span></div>
            <div style="display: flex; align-items: center; gap: 8px;"><span style="color:#2E7D32; font-weight:700;">✓</span><span>Lokasi &amp; tautan peta sudah sesuai</span></div>
            <div style="display: flex; align-items: center; gap: 8px;"><span style="color:#2E7D32; font-weight:700;">✓</span><span>Foto, musik, dan teks sudah tepat</span></div>
          </div>

          <a href="../undangan.php?id=<?= (int)$order_id ?>" target="_blank" class="btn-outline" style="width: 100%; justify-content: center; padding: 10px;">
            Buka hasil undangan terbit ↗
          </a>
        </div>
      <?php else: ?>
        <?php if ($is_ready): ?>
          <div style="background:#EBF5EB; border:1px solid #C8E6C9; color:#2E6030; border-radius:8px; padding:14px 16px; margin-bottom:18px;">
            <div style="font-weight:600; font-size:0.9rem; margin-bottom:4px; display:flex; align-items:center; gap:6px;">
              <span>✓</span> Draft Disetujui &amp; Siap Diterbitkan
            </div>
            <div style="font-size:0.78rem; line-height:1.45; color:#365338;">
              Terima kasih! Seluruh isi dan desain undangan telah disetujui. Tim studio akan melanjutkan proses finalisasi publikasi.
            </div>
          </div>
        <?php endif; ?>

        <!-- Card 1: Periksa Detail Terakhir -->
        <div class="form-group-box">
          <h2 class="form-group-title">Periksa detail terakhir</h2>

          <div style="font-size: 0.82rem; color: var(--usr-text-body); margin-bottom: 4px;">
            Editor Anda: <strong><?= htmlspecialchars($nama_editor) ?></strong>
          </div>
          <div style="font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 16px;">
            Status produksi: <strong style="color:var(--usr-primary-dark);"><?= htmlspecialchars($status_produksi) ?></strong>
          </div>

          <form action="actions.php" method="POST">
            <input type="hidden" name="action" value="approve_draft">
            <input type="hidden" name="id_pesanan" value="<?= $order_id ?>">
            <input type="hidden" name="status" value="setuju">

            <div style="display: flex; flex-direction: column; gap: 10px; font-size: 0.82rem; margin-bottom: 20px;">
              <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                <input type="checkbox" checked <?= $is_ready ? 'disabled' : '' ?> style="accent-color: var(--usr-primary);">
                <span>Nama mempelai sudah tepat</span>
              </label>
              <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                <input type="checkbox" checked <?= $is_ready ? 'disabled' : '' ?> style="accent-color: var(--usr-primary);">
                <span>Tanggal &amp; jam acara sudah benar</span>
              </label>
              <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                <input type="checkbox" checked <?= $is_ready ? 'disabled' : '' ?> style="accent-color: var(--usr-primary);">
                <span>Lokasi &amp; tautan peta sudah sesuai</span>
              </label>
              <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                <input type="checkbox" checked <?= $is_ready ? 'disabled' : '' ?> style="accent-color: var(--usr-primary);">
                <span>Foto, musik, dan teks sudah tepat</span>
              </label>

              <div style="border-top: 1px solid var(--usr-border-subtle); padding-top: 12px; margin-top: 4px;">
                <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer; font-size: 0.78rem; line-height: 1.45;">
                  <input type="checkbox" required checked <?= $is_ready ? 'disabled' : '' ?> style="accent-color: var(--usr-primary); margin-top: 3px;">
                  <span>Saya sudah meninjau seluruh isi undangan dan menyetujui desain ini untuk diterbitkan.</span>
                </label>
              </div>
            </div>

            <?php if ($is_ready): ?>
              <button type="button" disabled class="btn-primary" style="width: 100%; justify-content: center; padding: 11px; opacity: 0.75; cursor: not-allowed;">
                ✓ Sudah Disetujui (Menunggu Terbit Editor)
              </button>
            <?php else: ?>
              <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; padding: 11px;">
                Setujui &amp; siap terbit ✓
              </button>
            <?php endif; ?>
          </form>
        </div>

        <!-- Card 2: Masih Ada Penyesuaian? -->
        <div class="form-group-box">
          <h2 class="form-group-title">Masih ada penyesuaian?</h2>

          <?php if (!empty($catatan_revisi_lama)): ?>
            <div style="font-size: 0.76rem; background-color: #FAF8F4; border-left: 3px solid var(--usr-primary); padding: 8px 10px; margin-bottom: 12px; border-radius: 0 4px 4px 0;">
              <strong style="color: var(--usr-text-main);">Catatan revisi sebelumnya:</strong>
              <div style="color: var(--usr-text-body); margin-top: 2px;">"<?= htmlspecialchars($catatan_revisi_lama) ?>"</div>
            </div>
          <?php endif; ?>

          <form action="actions.php" method="POST">
            <input type="hidden" name="action" value="approve_draft">
            <input type="hidden" name="id_pesanan" value="<?= $order_id ?>">
            <input type="hidden" name="status" value="revisi">

            <div style="margin-bottom: 12px;">
              <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Catatan revisi baru</label>
              <textarea name="catatan_pelanggan" rows="3" class="form-control-custom" placeholder="Tuliskan bagian dan perubahan yang diinginkan untuk editor..." required></textarea>
            </div>

            <div style="font-size: 0.75rem; color: var(--usr-text-muted); margin-bottom: 14px;">
              Revisi diajukan langsung ke dashboard editor untuk dikerjakan ulang sebelum diterbitkan.
            </div>

            <button type="submit" class="btn-outline" style="width: 100%; justify-content: center;">
              Ajukan revisi kembali
            </button>
          </form>
        </div>

        <!-- Card 3: Persetujuan Penting -->
        <div style="background-color: var(--usr-bg-sage-light); border: 1px solid #D8E3D6; border-radius: var(--usr-radius-sm); padding: 16px;">
          <div style="font-weight: 600; font-size: 0.84rem; color: var(--usr-primary-dark); margin-bottom: 4px;">Persetujuan penting</div>
          <div style="font-size: 0.78rem; color: var(--usr-text-body); line-height: 1.45;">
            Penerbitan hanya dilakukan setelah Anda menyetujui draft. Mohon periksa semua informasi dengan teliti.
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
