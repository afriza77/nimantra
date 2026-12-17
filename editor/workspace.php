<?php
/**
 * NIMANTRA STUDIO - Workspace Editor (Mockup 21)
 * 21 / EDITOR - Workspace editor
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'workspace';
$active_tab = $active_tab ?? ($_GET['tab'] ?? 'isi');
$page_title = 'Workspace Editor - ' . ucfirst($active_tab);

$id_pesanan = (int)($_GET['id'] ?? 1);
$order = get_editor_order_detail($id_pesanan);
$versions = get_editor_versions_list($id_pesanan);
$order_id_param = !empty($id_pesanan) ? '?id=' . (int)$id_pesanan : '';

$ws_mempelai = trim((string)($order['nama_mempelai'] ?? ($order['nama_pelanggan'] ?? 'Mempelai')));
$ws_tgl_indo = format_tanggal_indo_full($order['tanggal_acara'] ?? '');
$ws_tgl_upper = strtoupper($ws_tgl_indo);
$ws_lokasi = trim((string)($order['lokasi_acara'] ?? ''));
$ws_waktu = trim((string)($order['waktu_acara'] ?? '10:00 - 13:00 WIB'));
$ws_tipografi = trim((string)($order['tipografi_judul'] ?? 'Cormorant Garamond · 54 px'));
$ws_warna = trim((string)($order['warna_tema'] ?? '#4F6550'));
$ws_sampul = trim((string)($order['foto_sampul'] ?? ($order['gambar_desain'] ?? 'cat_sage_reverie.jpg')));
$ws_musik = trim((string)($order['musik_latar'] ?? 'Piano romantis instrumental'));
$ws_editor = trim((string)($order['nama_editor'] ?? 'Rani'));
$ws_editor_short = explode(' ', $ws_editor)[0] ?: 'Rani';
$ws_venue_preview = ($ws_lokasi !== '' ? $ws_lokasi : 'Lokasi acara') . ($ws_waktu !== '' ? ' · ' . $ws_waktu : '');

$flash = get_flash_message();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
  <!-- Breadcrumb / Page Meta Tag -->
  <div class="page-top-meta">21 / EDITOR · Workspace editor</div>

  <!-- Page Header Row -->
  <div class="page-header-row" style="margin-bottom: 16px;">
    <div>
      <h1 class="page-title">Workspace editor</h1>
      <p class="page-subtitle"><?= htmlspecialchars($order['no_pesanan']) ?> · <?= htmlspecialchars($order['nama_mempelai']) ?> · Hanya pekerjaan ditugaskan</p>
    </div>
    <div>
      <button type="button" id="btnSaveDraft" class="btn btn-primary btn-pill">
        Simpan draft
      </button>
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="flash-alert <?= htmlspecialchars($flash['type']) ?>" style="background:#EDF3EC; border:1px solid #D8E3D6; padding:12px 18px; border-radius:8px; margin-bottom:16px; display:flex; justify-content:space-between;">
      <span><?= htmlspecialchars($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:bold;">&times;</button>
    </div>
  <?php endif; ?>

  <!-- Workspace Top Status Bar -->
  <div class="workspace-status-bar">
    <div class="status-indicator-text">
      <span class="badge-dot badge-dot-green"></span>
      <span><strong><?= htmlspecialchars($order['tahap_editor'] ?: 'Draft') ?></strong> · <?= htmlspecialchars($order['status_produksi'] ?: 'Aktif') ?> · Editor: <?= htmlspecialchars($ws_editor_short) ?></span>
    </div>

    <div class="workspace-actions-group">
      <button type="button" id="btnUndo" class="btn btn-outline btn-sm">
        ↶ Undo
      </button>
      <button type="button" id="btnVersionHistory" class="btn btn-outline btn-sm">
        Riwayat versi
      </button>
      <?php if (($order['status_produksi'] ?? '') === 'Siap terbit'): ?>
        <form action="actions.php?action=publish_order" method="POST" style="margin:0; display:inline;">
          <input type="hidden" name="id_pesanan" value="<?= $order['id_pesanan'] ?>">
          <button type="submit" class="btn btn-primary btn-sm" style="background:#2E7D32; border-color:#2E7D32;">
            ✓ Setujui &amp; Terbitkan (Selesai) →
          </button>
        </form>
      <?php elseif (($order['status_produksi'] ?? '') === 'Selesai'): ?>
        <span class="btn btn-outline btn-sm" style="background:#E8F5E9; color:#2E7D32; border-color:#81C784; cursor:default;">
          ✓ Undangan Diterbitkan (Selesai)
        </span>
      <?php else: ?>
        <a href="actions.php?action=send_review&id=<?= $order['id_pesanan'] ?>" class="btn btn-primary btn-sm">
          Kirim untuk persetujuan →
        </a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Workspace Sub-Toolbar: Device View & Zoom -->
  <div class="workspace-toolbar" style="justify-content: flex-end;">
    <!-- Center/Right Device & Zoom -->
    <div style="display: flex; align-items: center; gap: 18px;">
      <div class="device-switcher">
        <button type="button" class="device-btn" id="btnDeviceDesktop">Desktop</button>
        <button type="button" class="device-btn active" id="btnDevicePonsel">Ponsel</button>
      </div>

      <div class="zoom-indicator" id="zoomController" style="cursor: pointer;" title="Klik untuk ubah zoom">
        • Zoom 80%
      </div>
    </div>
  </div>

  <!-- 2-Column Split: Controls/Forms (Left) vs Real-Time Canvas & Pub Prep (Right) -->
  <div class="workspace-grid">
    <!-- LEFT COLUMN: Struktur & Konten Tampilan -->
    <div>
      <!-- Card 1: Struktur Undangan -->
      <div class="card" style="padding: 20px 22px; margin-bottom: 20px;">
        <h3 class="card-title" style="font-size: 1.3rem; margin-bottom: 14px;">Struktur undangan</h3>
        <div class="structure-list">
          <div class="structure-item active">
            <span><span class="structure-drag-handle">☰</span> Sampul · Aktif</span>
            <span style="font-size: 0.72rem; color: var(--ed-primary); font-weight: 600;">TERLIHAT</span>
          </div>
          <div class="structure-item">
            <span><span class="structure-drag-handle">☰</span> Pembuka & mempelai</span>
          </div>
          <div class="structure-item">
            <span><span class="structure-drag-handle">☰</span> Waktu & lokasi acara</span>
          </div>
          <div class="structure-item">
            <span><span class="structure-drag-handle">☰</span> Galeri foto</span>
          </div>
          <div class="structure-item">
            <span><span class="structure-drag-handle">☰</span> RSVP & ucapan</span>
          </div>
        </div>
      </div>

      <!-- Card 2: Konten & Tampilan Form -->
      <div class="card" style="padding: 22px 24px;">
        <h3 class="card-title" style="font-size: 1.35rem; margin-bottom: 16px;">Konten & tampilan</h3>
        
        <form id="editorContentForm" method="POST" action="actions.php?action=save_draft">
          <input type="hidden" name="id_pesanan" value="<?= (int)$order['id_pesanan'] ?>">
          <input type="hidden" name="warna_tema" id="inputEditorWarnaTema" value="<?= htmlspecialchars($ws_warna) ?>">

          <!-- Nama Mempelai -->
          <div class="filter-group" style="margin-bottom: 14px;">
            <label>Nama mempelai</label>
            <input type="text" name="nama_mempelai" id="inputMempelai" class="filter-input" value="<?= htmlspecialchars($ws_mempelai) ?>">
          </div>

          <!-- Tanggal Acara -->
          <div class="filter-group" style="margin-bottom: 14px;">
            <label>Tanggal acara</label>
            <input type="text" name="tanggal_acara" id="inputTanggal" class="filter-input" value="<?= htmlspecialchars($ws_tgl_indo) ?>">
          </div>

          <!-- Lokasi Acara -->
          <div class="filter-group" style="margin-bottom: 14px;">
            <label>Lokasi</label>
            <input type="text" name="lokasi_acara" id="inputLokasi" class="filter-input" value="<?= htmlspecialchars($ws_lokasi) ?>" placeholder="Contoh: Gedung Puri Begawan, Bogor">
          </div>

          <!-- Jam Resepsi -->
          <div class="filter-group" style="margin-bottom: 14px;">
            <label>Waktu acara (Akad / Resepsi)</label>
            <input type="text" name="waktu_acara" id="inputJam" class="filter-input" value="<?= htmlspecialchars($ws_waktu) ?>">
          </div>

          <!-- Tipografi Judul -->
          <div class="filter-group" style="margin-bottom: 14px;">
            <label>Tipografi judul</label>
            <input type="text" name="tipografi_judul" class="filter-input" value="<?= htmlspecialchars($ws_tipografi) ?>">
          </div>

          <!-- Color Swatches Selection -->
          <div class="filter-group" style="margin-bottom: 14px;">
            <label>Palet warna tema</label>
            <div class="color-swatches-box">
              <?php
                $isSwatchSage = in_array($ws_warna, ['#4F6550', '#384A38'], true);
                $isSwatchGold = ($ws_warna === '#C2AA8C');
                $isSwatchTaupe = ($ws_warna === '#7D6556' || $ws_warna === '#A16B4D');
              ?>
              <div class="color-swatch-circle <?= $isSwatchSage ? 'selected' : '' ?>" style="background-color: #4F6550;" data-color="#4F6550" title="Sage Green" role="button" tabindex="0" aria-label="Pilih warna Sage Green" aria-pressed="<?= $isSwatchSage ? 'true' : 'false' ?>"></div>
              <div class="color-swatch-circle <?= $isSwatchGold ? 'selected' : '' ?>" style="background-color: #C2AA8C;" data-color="#C2AA8C" title="Champagne Gold" role="button" tabindex="0" aria-label="Pilih warna Champagne Gold" aria-pressed="<?= $isSwatchGold ? 'true' : 'false' ?>"></div>
              <div class="color-swatch-circle <?= $isSwatchTaupe ? 'selected' : '' ?>" style="background-color: #7D6556;" data-color="#7D6556" title="Warm Taupe" role="button" tabindex="0" aria-label="Pilih warna Warm Taupe" aria-pressed="<?= $isSwatchTaupe ? 'true' : 'false' ?>"></div>
            </div>
          </div>

          <!-- Foto Sampul Dropdown -->
          <div class="filter-group" style="margin-bottom: 14px;">
            <label>Foto sampul</label>
            <select name="foto_sampul" class="filter-input">
              <?php if ($ws_sampul !== '' && !in_array($ws_sampul, ['foto-prewedding-03.jpg', 'foto-prewedding-01.jpg', 'foto-prewedding-02.jpg'], true)): ?>
                <option value="<?= htmlspecialchars($ws_sampul) ?>" selected><?= htmlspecialchars($ws_sampul) ?> (Aktif)</option>
              <?php endif; ?>
              <option value="foto-prewedding-03.jpg" <?= ($ws_sampul === 'foto-prewedding-03.jpg') ? 'selected' : '' ?>>foto-prewedding-03.jpg</option>
              <option value="foto-prewedding-01.jpg" <?= ($ws_sampul === 'foto-prewedding-01.jpg') ? 'selected' : '' ?>>foto-prewedding-01.jpg</option>
              <option value="foto-prewedding-02.jpg" <?= ($ws_sampul === 'foto-prewedding-02.jpg') ? 'selected' : '' ?>>foto-prewedding-02.jpg</option>
            </select>
          </div>

          <!-- Musik Dropdown -->
          <div class="filter-group">
            <label>Musik</label>
            <select name="musik_latar" class="filter-input">
              <?php if ($ws_musik !== '' && !in_array($ws_musik, ['Piano romantis.mp3', 'Piano romantis instrumental', 'Canon in D.mp3', 'Akustik lembut.mp3'], true)): ?>
                <option value="<?= htmlspecialchars($ws_musik) ?>" selected><?= htmlspecialchars($ws_musik) ?></option>
              <?php endif; ?>
              <option value="Piano romantis instrumental" <?= ($ws_musik === 'Piano romantis instrumental' || $ws_musik === 'Piano romantis.mp3') ? 'selected' : '' ?>>Piano romantis instrumental</option>
              <option value="Canon in D.mp3" <?= ($ws_musik === 'Canon in D.mp3' || $ws_musik === 'Canon in D Acoustic') ? 'selected' : '' ?>>Canon in D.mp3</option>
              <option value="Akustik lembut.mp3" <?= ($ws_musik === 'Akustik lembut.mp3') ? 'selected' : '' ?>>Akustik lembut.mp3</option>
            </select>
          </div>
        </form>
      </div>
    </div>

    <!-- RIGHT COLUMN: Interactive Live Phone Frame & Persiapan Penerbitan -->
    <div class="preview-pane-wrapper">
      <!-- Live Artboard Stage Preview (Mockup 21) -->
      <div class="workspace-preview-stage">
        <div class="phone-mockup-frame" id="phoneMockupFrame">
          <!-- Rendered Invitation Screen -->
          <div class="invitation-canvas" id="invitationCanvas">
            <div class="invitation-card-inner" id="invitationCard">
              <!-- Top Ornament / Subtitle -->
              <div class="invitation-badge-top">PERNIKAHAN</div>

              <!-- Couple Names (Live Editable) -->
              <div class="invitation-couple-names" id="previewNames">
                <?= htmlspecialchars($ws_mempelai) ?>
              </div>

              <!-- Date -->
              <div class="invitation-date" id="previewDate">
                <?= htmlspecialchars($ws_tgl_upper) ?>
              </div>

              <!-- Venue -->
              <div class="invitation-venue" id="previewVenue">
                <?= htmlspecialchars($ws_venue_preview) ?>
              </div>

              <!-- Recipient Greeting Box -->
              <div class="invitation-recipient-box">
                <div class="invitation-guest-label">Kepada Yth. Bapak/Ibu/Saudara/i:</div>
                <div class="invitation-guest-name">Tamu Undangan</div>
                <button type="button" class="invitation-open-btn">
                  BUKA UNDANGAN
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Persiapan Penerbitan Card -->
      <div class="publication-card">
        <h3 class="card-title" style="font-size: 1.35rem; margin-bottom: 16px;">Persiapan penerbitan</h3>

        <!-- Invitation Link -->
        <div class="publication-link-group">
          <label>Tautan undangan</label>
          <div class="publication-input-box">
            <span>undangan.nimantra / <?= htmlspecialchars($order['slug_undangan'] ?? 'nadia-farhan') ?></span>
          </div>
        </div>

        <!-- Checklist -->
        <?php
          $is_approved = in_array(strtolower($order['status_produksi'] ?? ''), ['siap terbit', 'siap_terbit', 'selesai']);
          $is_done = strtolower($order['status_produksi'] ?? '') === 'selesai';
        ?>
        <div class="checklist-items">
          <label class="checklist-label">
            <input type="checkbox" checked>
            <span>Data acara sesuai brief pelanggan</span>
          </label>
          <label class="checklist-label">
            <input type="checkbox" checked>
            <span>Tampilan ponsel & desktop diperiksa</span>
          </label>
          <label class="checklist-label">
            <input type="checkbox" <?= $is_approved ? 'checked' : '' ?>>
            <span>Peta, musik, dan RSVP siap</span>
          </label>
          <label class="checklist-label">
            <input type="checkbox" <?= $is_approved ? 'checked' : '' ?>>
            <span>Persetujuan pelanggan diterima</span>
          </label>
        </div>

        <!-- Alert Notification Box & Actions -->
        <?php if ($is_done): ?>
          <div class="publication-alert-box" style="background: #E8F5E9; border-color: #81C784;">
            <div class="publication-alert-title" style="color: #2E7D32;">✓ Undangan telah resmi diterbitkan (Selesai)</div>
            <div style="color: #1B5E20;">Undangan ini telah aktif secara online dan seluruh tahapan pesanan selesai.</div>
          </div>
          <div class="ed-action-row" style="margin-top: 14px;">
            <a href="../undangan.php?id=<?= (int)$order['id_pesanan'] ?>" target="_blank" class="btn btn-primary" style="background: #2E7D32; border-color: #2E7D32;">
              Lihat undangan terbit ↗
            </a>
            <a href="pesanan.php" class="btn btn-outline">
              ← Kembali ke daftar pesanan
            </a>
          </div>
        <?php elseif ($is_approved): ?>
          <div class="publication-alert-box" style="background: #E8F5E9; border-color: #81C784;">
            <div class="publication-alert-title" style="color: #2E7D32;">✓ Persetujuan pelanggan telah diterima!</div>
            <div style="color: #1B5E20;">Pelanggan telah menyetujui draft undangan. Silakan periksa kelengkapan dan klik tombol terbitkan di bawah untuk mempublikasikan undangan dan mengubah status ke <strong>Selesai</strong>.</div>
          </div>
          <div class="ed-action-row" style="margin-top: 14px;">
            <form action="actions.php?action=publish_order" method="POST" style="margin: 0;">
              <input type="hidden" name="id_pesanan" value="<?= $order['id_pesanan'] ?>">
              <button type="submit" class="btn btn-primary" style="background: #2E7D32; border-color: #2E7D32;">
                ✓ Setujui &amp; Terbitkan Undangan (Selesai) →
              </button>
            </form>
            <button type="button" class="btn btn-outline" onclick="showToast('✓ Versi draft berhasil diarsipkan!')">
              Simpan versi
            </button>
          </div>
        <?php else: ?>
          <div class="publication-alert-box">
            <div class="publication-alert-title">Menunggu persetujuan pelanggan</div>
            <div>Editor dapat menyiapkan penerbitan. Undangan hanya diterbitkan setelah pelanggan menyetujui draft.</div>
          </div>
          <!-- Action Buttons -->
          <div class="ed-action-row" style="margin-top: 14px;">
            <a href="actions.php?action=send_review&id=<?= $order['id_pesanan'] ?>" class="btn btn-primary">
              Kirim draft untuk persetujuan
            </a>
            <button type="button" class="btn btn-outline" onclick="showToast('✓ Versi draft berhasil diarsipkan!')">
              Simpan versi
            </button>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Version History Modal Dialog -->
  <div class="editor-modal-overlay" id="versionHistoryModal">
    <div class="editor-modal-card">
      <div class="editor-modal-header">
        <h3 class="editor-modal-title">Riwayat Versi Draft</h3>
        <button type="button" class="editor-modal-close" id="btnCloseVersionModal" aria-label="Tutup riwayat versi">&times;</button>
      </div>
      <div class="editor-modal-body">
        <div style="display: flex; flex-direction: column; gap: 14px;">
          <?php foreach ($versions as $v): ?>
            <div style="padding: 12px 14px; border: 1px solid var(--ed-border); border-radius: 8px; background: #FAF8F4;">
              <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                <strong style="color: var(--ed-primary-dark); font-size: 0.9rem;"><?= htmlspecialchars($v['nomor_versi']) ?></strong>
                <span style="font-size: 0.76rem; color: var(--ed-text-muted);"><?= htmlspecialchars($v['waktu']) ?></span>
              </div>
              <div style="font-size: 0.82rem; color: var(--ed-text-body); margin-bottom: 8px;">
                <?= htmlspecialchars($v['keterangan']) ?>
              </div>
              <div style="display: flex; justify-content: space-between; align-items: center;">
                <span style="font-size: 0.74rem; color: var(--ed-text-muted);">Editor: <?= htmlspecialchars($v['editor']) ?></span>
                <button type="button" class="btn btn-outline btn-sm" onclick="showToast('Versi berhasil dimuat'); document.getElementById('versionHistoryModal').classList.remove('active'); document.body.classList.remove('no-scroll');">
                  Pulihkan versi ini
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

<?php include __DIR__ . '/includes/footer.php'; ?>
