<?php
/**
 * NIMANTRA STUDIO - Detail Pekerjaan & Revisi (Mockup 20)
 * 20 / EDITOR - Pesanan ditugaskan
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/../includes/invitation_hero.php';

$current_page = 'pesanan';
$page_title = 'Detail Pekerjaan & Revisi';

$id_pesanan = (int)($_GET['id'] ?? 1);
$order = get_editor_order_detail($id_pesanan);
$activities = get_editor_activities_list($id_pesanan);

$mempelai_parsed = nimantra_parse_mempelai($order['nama_mempelai'] ?? ($order['nama_pelanggan'] ?? 'Mempelai'));
$mempelai_display = $mempelai_parsed['display'];
$full_w = trim((string)($order['nama_lengkap_wanita'] ?? ''));
$full_p = trim((string)($order['nama_lengkap_pria'] ?? ''));
$mempelai_brief = ($full_w !== '' || $full_p !== '')
    ? trim($full_w . ($full_w && $full_p ? ' & ' : '') . $full_p) . ' (' . $mempelai_display . ')'
    : $mempelai_display;

$tgl_acara_brief = format_tanggal_indo_full($order['tanggal_acara'] ?? '');
$waktu_acara_brief = trim((string)($order['waktu_acara'] ?? '')) ?: 'Belum diisi pelanggan';
$lokasi_raw_brief = trim((string)($order['lokasi_acara'] ?? ''));
$lokasi_brief = $lokasi_raw_brief !== '' ? $lokasi_raw_brief : 'Belum diisi pelanggan';

$prewed_list = [];
if (!empty($order['foto_prewedding'])) {
    $dec = json_decode($order['foto_prewedding'], true);
    if (is_array($dec)) $prewed_list = $dec;
}
$prewed_count = count($prewed_list);

$editor_assigned = trim((string)($order['nama_editor'] ?? '')) ?: 'Rani Pratiwi';
$tahap_badge = trim((string)($order['tahap_editor'] ?? '')) ?: 'Dalam pengerjaan';
$status_badge = trim((string)($order['status_produksi'] ?? '')) ?: 'Dalam pengerjaan';
$deadline_badge = trim((string)($order['deadline_draft'] ?? '')) ?: 'Sesuai jadwal';

$flash = get_flash_message();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
  <!-- Breadcrumb / Page Meta Tag -->
  <div class="page-top-meta">20 / EDITOR · Pesanan ditugaskan</div>

  <!-- Page Header Row -->
  <div class="page-header-row">
    <div>
      <h1 class="page-title">Detail pekerjaan &amp; revisi</h1>
      <p class="page-subtitle">Pesanan ditugaskan / <?= htmlspecialchars($order['no_pesanan']) ?> / <?= htmlspecialchars($mempelai_display) ?></p>
      
      <!-- Badges Line -->
      <div style="display: flex; gap: 10px; margin-top: 10px; flex-wrap: wrap;">
        <span class="badge-status" style="background:#EBF5EB; color:#2E6030; border:1px solid #C8E6C9; padding:4px 12px; border-radius:9999px; font-size:0.78rem; font-weight:600;">
          ● Ditugaskan ke <?= htmlspecialchars($editor_assigned) ?>
        </span>
        <span class="badge-status" style="background:#FDF3E9; color:#A65B21; border:1px solid #F5D6B6; padding:4px 12px; border-radius:9999px; font-size:0.78rem; font-weight:600;">
          ● <?= htmlspecialchars($tahap_badge) ?> · <?= htmlspecialchars($status_badge) ?>
        </span>
        <span class="badge-status" style="background:#F4F6F4; color:#5A6459; border:1px solid #DFE5DE; padding:4px 12px; border-radius:9999px; font-size:0.78rem; font-weight:500;">
          ● Deadline <?= htmlspecialchars($deadline_badge) ?>
        </span>
      </div>
    </div>
    
    <div>
      <a href="workspace.php?id=<?= (int)$order['id_pesanan'] ?>" class="btn btn-primary btn-pill">
        Buka workspace →
      </a>
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="flash-alert <?= htmlspecialchars($flash['type']) ?>" style="background:#EDF3EC; border:1px solid #D8E3D6; padding:12px 18px; border-radius:8px; margin-bottom:20px; display:flex; justify-content:space-between;">
      <span><?= htmlspecialchars($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:bold;">&times;</button>
    </div>
  <?php endif; ?>

  <!-- 2-Column Split Layout -->
  <div class="grid-2-cols">
    <!-- LEFT COLUMN -->
    <div>
      <!-- Card 1: Brief Pelanggan -->
      <div class="card" style="margin-bottom: 22px;">
        <h2 class="card-title" style="margin-bottom: 16px;">Brief pelanggan</h2>

        <div style="display: flex; flex-direction: column; gap: 12px; font-size: 0.86rem;">
          <div class="ed-brief-row">
            <span class="ed-brief-label">Produk</span>
            <strong style="color: var(--ed-text-main);"><?= htmlspecialchars(($order['nama_desain'] ?: $order['jenis_produk']) . (!empty($order['paket_nama']) ? ' · ' . $order['paket_nama'] : '')) ?></strong>
          </div>
          <div class="ed-brief-row">
            <span class="ed-brief-label">Mempelai</span>
            <span><?= htmlspecialchars($mempelai_brief) ?></span>
          </div>
          <div class="ed-brief-row">
            <span class="ed-brief-label">Tanggal</span>
            <span><?= htmlspecialchars($tgl_acara_brief) ?></span>
          </div>
          <div class="ed-brief-row">
            <span class="ed-brief-label">Akad / resepsi</span>
            <span><?= htmlspecialchars($waktu_acara_brief) ?></span>
          </div>
          <div class="ed-brief-row">
            <span class="ed-brief-label">Lokasi</span>
            <span style="color: var(--ed-text-body); line-height: 1.45;">
              <?= htmlspecialchars($lokasi_brief) ?>
              <?php if (!empty($order['tema']) || !empty($order['musik_latar'])): ?>
                <br><span style="color: var(--ed-text-muted); font-size: 0.8rem;">Tema: <?= htmlspecialchars($order['tema'] ?: 'Botanical Sage') ?> · Font: <?= htmlspecialchars($order['font_judul'] ?: 'Cormorant Garamond') ?> · Musik: <?= htmlspecialchars($order['musik_latar'] ?: '-') ?></span>
              <?php endif; ?>
            </span>
          </div>
          <?php if (!empty($order['catatan_pesanan'])): ?>
          <div class="ed-brief-row">
            <span class="ed-brief-label">Catatan pesanan</span>
            <span style="color: var(--ed-text-body); line-height: 1.45;"><?= htmlspecialchars($order['catatan_pesanan']) ?></span>
          </div>
          <?php endif; ?>

          <!-- Divider -->
          <div style="border-top: 1px solid var(--ed-border); margin: 6px 0;"></div>

          <!-- Aset Pelanggan -->
          <div>
            <div style="font-size: 0.82rem; font-weight: 600; color: var(--ed-text-main); margin-bottom: 8px;">Aset pelanggan</div>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
              <button type="button" class="btn btn-outline btn-sm" onclick="showToast('<?= $prewed_count > 0 ? "Terdapat $prewed_count foto pelanggan tersimpan." : "Pelanggan belum mengunggah foto tambahan." ?>')">
                <?= $prewed_count > 0 ? $prewed_count . ' foto terunggah ↓' : 'Belum ada foto ↓' ?>
              </button>
              <a href="workspace.php?id=<?= (int)$order['id_pesanan'] ?>" class="btn btn-outline btn-sm">
                Data brief &amp; teks ↗
              </a>
              <button type="button" class="btn btn-outline btn-sm" onclick="showToast('Musik dipilih: <?= htmlspecialchars(addslashes($order['musik_latar'] ?: 'Default')) ?>')">
                <?= htmlspecialchars($order['musik_latar'] ?: 'Musik default') ?> ♪
              </button>
            </div>
            <div style="font-size: 0.76rem; color: var(--ed-text-muted); margin-top: 10px;">
              Materi hanya digunakan untuk pesanan ini. Jangan bagikan di luar tim.
            </div>
          </div>
        </div>
      </div>

      <!-- Card 2: Catatan Revisi Pelanggan -->
      <div class="card" style="margin-bottom: 22px;">
        <h2 class="card-title" style="margin-bottom: 16px;">Catatan revisi pelanggan</h2>

        <!-- Header Catatan -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
          <strong style="font-size: 0.95rem; color: var(--ed-text-main);"><?= htmlspecialchars($order['nama_pelanggan'] ?: $mempelai_display) ?></strong>
          <span style="font-size: 0.78rem; color: var(--ed-text-muted);">
            <?= !empty($order['tgl_pesanan']) ? format_tanggal_indo($order['tgl_pesanan'], true) : '-' ?>
          </span>
        </div>

        <!-- Quote Block -->
        <div class="focus-quote-box" style="margin: 0 0 16px 0; font-size: 0.86rem; line-height: 1.5;">
          "<?= htmlspecialchars($order['catatan_revisi'] ?: ($order['catatan_pesanan'] ?: 'Belum ada catatan revisi dari pelanggan.')) ?>"
        </div>

        <!-- Checklist Revisi -->
        <?php
          $is_done_rev = (strtolower(trim($order['status_produksi'] ?? '')) === 'selesai');
          $is_ready_rev = in_array(strtolower(trim($order['status_produksi'] ?? '')), ['siap terbit', 'siap_terbit', 'menunggu persetujuan'], true);
        ?>
        <div class="checklist-items" style="margin-bottom: 18px;">
          <label class="checklist-label">
            <input type="checkbox" checked>
            <span>Nama mempelai (<?= htmlspecialchars($mempelai_display) ?>) sesuai brief</span>
          </label>
          <label class="checklist-label">
            <input type="checkbox" checked>
            <span>Tanggal &amp; waktu acara (<?= htmlspecialchars($tgl_acara_brief) ?>)</span>
          </label>
          <label class="checklist-label">
            <input type="checkbox" <?= ($is_ready_rev || $is_done_rev) ? 'checked' : '' ?>>
            <span>Lokasi &amp; tampilan ponsel diperiksa</span>
          </label>
          <label class="checklist-label">
            <input type="checkbox" <?= $is_done_rev ? 'checked' : '' ?>>
            <span>Draft dikirim untuk persetujuan pelanggan</span>
          </label>
        </div>

        <!-- Box Catatan Internal Editor -->
        <form action="actions.php?action=save_editor_note" method="POST" style="background-color: #FAF8F4; border: 1px solid var(--ed-border); border-radius: 8px; padding: 12px 14px;">
          <input type="hidden" name="id_pesanan" value="<?= (int)$order['id_pesanan'] ?>">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
            <label for="catatanEditorBox" style="font-size: 0.76rem; color: var(--ed-text-muted); font-weight: 500;">Catatan internal editor</label>
            <button type="submit" class="btn btn-outline btn-sm" style="padding:2px 10px; font-size:0.72rem;">Simpan catatan</button>
          </div>
          <textarea id="catatanEditorBox" name="catatan_editor" rows="2" class="filter-input" style="width:100%; background:#FFFFFF; resize:vertical;" placeholder="Tuliskan catatan internal pengerjaan atau penyesuaian untuk pesanan ini..."><?= htmlspecialchars($order['catatan_editor'] ?? ($order['catatan_admin'] ?? '')) ?></textarea>
        </form>
      </div>

      <!-- Card 3: Unggah Hasil Pekerjaan -->
      <div class="card">
        <h2 class="card-title" style="margin-bottom: 16px;">Unggah hasil pekerjaan</h2>

        <form action="actions.php?action=upload_draft_result" method="POST" enctype="multipart/form-data">
          <input type="hidden" name="id_pesanan" value="<?= (int)$order['id_pesanan'] ?>">

          <!-- Dashed Dropzone -->
          <div id="draftDropzone" onclick="document.getElementById('fileUploadInput').click();" style="border: 2px dashed #D5CEBF; border-radius: 8px; padding: 28px 20px; text-align: center; background-color: #FCFAF6; cursor: pointer; transition: all 0.2s ease;">
            <div style="font-size: 1.8rem; color: var(--ed-primary); margin-bottom: 4px;">↑</div>
            <div style="font-weight: 600; font-size: 0.95rem; color: var(--ed-text-main); margin-bottom: 4px;">
              Letakkan file draft di sini
            </div>
            <div style="font-size: 0.78rem; color: var(--ed-text-muted); margin-bottom: 14px;">
              PDF, JPG, PNG atau ZIP · Maksimal 50 MB
            </div>
            <button type="button" class="btn btn-outline btn-sm" onclick="event.stopPropagation(); document.getElementById('fileUploadInput').click();">
              Pilih file
            </button>
            <input type="file" name="draft_file" id="fileUploadInput" style="display: none;" onchange="handleDraftFileChosen(this)">
          </div>

          <div style="font-size: 0.8rem; color: var(--ed-text-muted); margin: 12px 0 16px 0;">
            Draft terbaru: <strong id="labelDraftTerbaru" style="color: var(--ed-primary-dark);"><?= !empty($order['draft_file']) ? htmlspecialchars($order['draft_file']) : 'Belum ada file draft diunggah' ?></strong>
          </div>

          <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center;">
            Kirim draft ke pelanggan →
          </button>
        </form>
      </div>
    </div>

    <!-- RIGHT COLUMN -->
    <div>
      <!-- Card 1: Proof saat ini -->
      <div class="card" style="margin-bottom: 22px;">
        <h2 class="card-title" style="margin-bottom: 16px;">Proof saat ini</h2>

        <?php
        $has_uploaded_draft_img = false;
        $proof_img = '';
        if (!empty($order['draft_file'])) {
            $draft_path = __DIR__ . '/../assets/uploads/drafts/' . basename($order['draft_file']);
            $draft_ext = strtolower(pathinfo($order['draft_file'], PATHINFO_EXTENSION));
            if (in_array($draft_ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) && file_exists($draft_path)) {
                $has_uploaded_draft_img = true;
                $proof_img = '../assets/uploads/drafts/' . rawurlencode(basename($order['draft_file']));
            }
        }
        ?>
        <div style="background-color: #FAF8F4; border: 1px solid var(--ed-border); border-radius: 8px; overflow: hidden; margin-bottom: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
          <?php if ($has_uploaded_draft_img): ?>
            <div style="padding: 12px; text-align: center;">
              <img src="<?= htmlspecialchars($proof_img) ?>" alt="Proof Undangan" style="width: 100%; max-width: 280px; height: auto; border-radius: 4px; display: inline-block;">
            </div>
          <?php else: ?>
            <?= render_invitation_hero($order, ['compact' => true, 'asset_prefix' => '../']) ?>
          <?php endif; ?>
        </div>

        <div style="font-size: 0.82rem; color: var(--ed-text-muted); margin-bottom: 14px; text-align: center;">
          <?= !empty($order['draft_file']) ? 'Draft revisi terunggah: ' . htmlspecialchars($order['draft_file']) : htmlspecialchars($order['nama_desain'] ?: 'Pratinjau Desain') . ' · ' . htmlspecialchars($order['status_produksi'] ?: 'Dalam pengerjaan') ?>
        </div>

        <div style="display:flex; flex-direction:column; gap:8px;">
          <button type="button" class="btn btn-outline" style="width: 100%; justify-content: center;" onclick="document.getElementById('proofModal').classList.add('active'); document.body.classList.add('no-scroll');">
            Lihat proof penuh ↗
          </button>
          <a href="../undangan.php?id=<?= (int)$order['id_pesanan'] ?>" target="_blank" class="btn btn-outline btn-sm" style="width: 100%; justify-content: center;">
            Buka pratinjau halaman undangan ↗
          </a>
        </div>
      </div>

      <!-- Card 2: Linimasa pekerjaan -->
      <div class="card">
        <h2 class="card-title" style="margin-bottom: 16px;">Linimasa pekerjaan</h2>

        <!-- Stepper 4 Steps -->
        <?php
          $revSt = strtolower(trim($order['status_produksi'] ?? ''));
          $revDone = ($revSt === 'selesai');
          $revReady = in_array($revSt, ['siap terbit', 'siap_terbit'], true);
          $revWait = ($revSt === 'menunggu persetujuan');
          $revLineW = ($revDone || $revReady) ? '100%' : ($revWait ? '80%' : '65%');
        ?>
        <div class="stepper-container" style="margin-bottom: 22px;">
          <div class="stepper-line"></div>
          <div class="stepper-line-active" style="width: <?= $revLineW ?>;"></div>
          <div class="stepper-steps">
            <div class="step-node completed">✓ Brief</div>
            <div class="step-node completed">✓ Draft</div>
            <div class="step-node <?= ($revDone || $revReady || $revWait) ? 'completed' : 'current' ?>"><?= ($revDone || $revReady || $revWait) ? '✓ Revisi' : 'Revisi' ?></div>
            <div class="step-node <?= $revDone ? 'completed' : ($revReady ? 'current' : ($revWait ? 'current' : '')) ?>"><?= $revDone ? '✓ Terbit' : ($revReady ? 'Siap Terbit' : 'Setuju') ?></div>
          </div>
        </div>

        <!-- Timeline Log -->
        <div style="display: flex; flex-direction: column; gap: 14px; font-size: 0.84rem;">
          <?php if (!empty($activities)): ?>
            <?php foreach ($activities as $idxAct => $act): ?>
              <div class="ed-timeline-row">
                <span class="ed-timeline-time"><?= htmlspecialchars($act['waktu']) ?></span>
                <div style="color: <?= $idxAct === 0 ? 'var(--ed-primary-dark)' : 'var(--ed-text-main)' ?>; <?= $idxAct === 0 ? 'font-weight: 600;' : '' ?>">
                  <?= htmlspecialchars($act['aktivitas']) ?>
                  <?php if (!empty($act['oleh'])): ?>
                    <span style="color: var(--ed-text-muted); font-weight: 400;"> · <?= htmlspecialchars($act['oleh']) ?></span>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="ed-timeline-row">
              <span class="ed-timeline-time"><?= !empty($order['tgl_pesanan']) ? format_tanggal_indo($order['tgl_pesanan'], true) : '-' ?></span>
              <div style="color: var(--ed-text-main);">Pesanan <?= htmlspecialchars($order['no_pesanan']) ?> dibuat oleh <?= htmlspecialchars($order['nama_pelanggan']) ?></div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Full Proof Lightbox Modal -->
  <div class="editor-modal-overlay" id="proofModal">
    <div class="editor-modal-card editor-modal-card--wide" style="text-align: center;">
      <div class="editor-modal-header">
        <h3 class="editor-modal-title">Proof Desain · <?= htmlspecialchars($order['nama_desain'] ?: $order['paket_nama']) ?></h3>
        <button type="button" class="editor-modal-close" aria-label="Tutup modal proof" onclick="document.getElementById('proofModal').classList.remove('active'); document.body.classList.remove('no-scroll');">&times;</button>
      </div>
      <div class="editor-modal-body" style="background-color: #FAF8F4;">
        <?php if ($has_uploaded_draft_img): ?>
          <img src="<?= htmlspecialchars($proof_img) ?>" alt="Proof Penuh" style="max-width: 100%; height: auto; border-radius: 6px; box-shadow: 0 4px 16px rgba(0,0,0,0.1);">
        <?php else: ?>
          <div style="border-radius:10px; overflow:hidden; border:1px solid var(--ed-border); box-shadow: 0 4px 16px rgba(0,0,0,0.08);">
            <?= render_invitation_hero($order, ['asset_prefix' => '../']) ?>
          </div>
        <?php endif; ?>
        <div style="margin-top: 14px; font-size: 0.84rem; color: var(--ed-text-body);">
          <?= htmlspecialchars($order['no_pesanan']) ?> · <?= htmlspecialchars($mempelai_display) ?> · <?= htmlspecialchars($tgl_acara_brief) ?> · <?= htmlspecialchars($waktu_acara_brief) ?>
        </div>
      </div>
    </div>
  </div>

<script>
function handleDraftFileChosen(input) {
  if (input.files && input.files[0]) {
    const file = input.files[0];
    const label = document.getElementById('labelDraftTerbaru');
    if (label) {
      label.textContent = file.name + ' (' + (file.size / (1024 * 1024)).toFixed(2) + ' MB)';
    }
    if (typeof showToast === 'function') {
      showToast('File dipilih: ' + file.name + '. Silakan klik "Kirim draft ke pelanggan".');
    }
  }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
