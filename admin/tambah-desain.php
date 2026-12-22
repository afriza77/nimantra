<?php
/**
 * NIMANTRA STUDIO - Tambah Desain Katalog Baru
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();
$current_page = 'katalog';
$page_title = 'Tambah Desain Baru';

$flash = get_flash_message();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
  <div class="page-top-meta">27 / ADMIN · Katalog &amp; paket · Tambah desain</div>

  <div class="page-header-row">
    <div>
      <h1 class="page-title">Tambah desain baru</h1>
      <p class="page-subtitle">Tambahkan koleksi undangan baru beserta paket, harga, foto preview, dan musik opsional.</p>
    </div>
    <div>
      <a href="katalog.php" class="btn btn-outline btn-pill">← Kembali ke katalog</a>
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="flash-alert <?= htmlspecialchars($flash['type']) ?>">
      <span><?= htmlspecialchars($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:bold;">&times;</button>
    </div>
  <?php endif; ?>

  <form action="actions.php?action=create_catalog_design" method="POST" enctype="multipart/form-data">
    <div class="grid-2-cols" style="align-items: start;">
      <!-- Kolom Kiri: Informasi Desain & Paket -->
      <div class="card" style="margin-bottom: 0;">
        <h2 class="card-title" style="margin-bottom: 16px;">Informasi desain &amp; paket</h2>

        <div class="adm-grid-2" style="margin-bottom: 14px;">
          <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Nama desain / tema <span style="color: #B91C1C;">*</span></label>
            <input type="text" name="nama_desain" class="form-control" placeholder="Contoh: Ivory Whisper" required>
            <div style="font-size: 0.74rem; color: var(--adm-text-muted); margin-top: 4px;">Nama koleksi yang tampil di etalase (mis. Ivory, Sage Reverie).</div>
          </div>
          <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Nama paket <span style="color: #B91C1C;">*</span></label>
            <input type="text" name="nama_paket" class="form-control" placeholder="Contoh: Website Signature" required>
          </div>
        </div>

        <div class="adm-grid-2" style="margin-bottom: 14px;">
          <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Jenis undangan <span style="color: #B91C1C;">*</span></label>
            <select name="id_kategori" id="selectJenisUndangan" class="form-select" required>
              <option value="1">Website undangan</option>
              <option value="2">Desain grafis undangan</option>
              <option value="3">Video undangan simple</option>
              <option value="4">Cetak premium</option>
              <option value="5">Cetak biasa</option>
            </select>
          </div>
          <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Kode katalog (opsional)</label>
            <input type="text" name="kode_katalog" class="form-control" placeholder="Otomatis jika dikosongkan">
          </div>
        </div>

        <div class="adm-grid-2" style="margin-bottom: 14px;">
          <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Harga jual (Rp) <span style="color: #B91C1C;">*</span></label>
            <input type="number" name="harga" class="form-control" min="0" step="500" placeholder="249000" required>
          </div>
          <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Satuan &amp; minimal order</label>
            <div style="display: flex; gap: 8px;">
              <select name="harga_unit" id="selectHargaUnit" class="form-select" style="flex: 1;">
                <option value="paket">per paket</option>
                <option value="/ pcs">/ pcs</option>
              </select>
              <input type="number" name="min_order" id="inputMinOrder" class="form-control" value="1" min="1" style="width: 88px;" title="Minimal order">
            </div>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Isi paket (deskripsi) <span style="color: #B91C1C;">*</span></label>
          <textarea name="isi_paket" class="form-textarea" rows="4" placeholder="Contoh: Website aktif 1 tahun; 15 foto; musik; RSVP; peta lokasi; 2 revisi." required></textarea>
        </div>

        <div class="adm-grid-2" style="margin-bottom: 14px;">
          <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Estimasi pengerjaan</label>
            <input type="text" name="estimasi_pengerjaan" class="form-control" value="2-3 hari kerja" placeholder="Contoh: 2-3 hari kerja">
          </div>
          <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Status ketersediaan</label>
            <select name="ketersediaan" class="form-select">
              <option value="Tersedia" selected>Tersedia</option>
              <option value="Habis">Habis</option>
            </select>
          </div>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
          <label class="form-label">Status tampil di etalase</label>
          <select name="status" class="form-select">
            <option value="Aktif" selected>Aktif (tampil di etalase publik &amp; pelanggan)</option>
            <option value="Diarsipkan">Diarsipkan (disembunyikan sementara)</option>
          </select>
        </div>
      </div>

      <!-- Kolom Kanan: Upload Foto Preview & Sound Opsional -->
      <div class="card" style="margin-bottom: 0;">
        <h2 class="card-title" style="margin-bottom: 16px;">Media preview undangan</h2>

        <div class="form-group">
          <label class="form-label">Foto preview undangan <span style="color: #B91C1C;">*</span></label>
          <input type="file" name="gambar_desain" id="inputPreviewFoto" class="form-control" accept="image/jpeg,image/png,image/webp" required>
          <div style="font-size: 0.74rem; color: var(--adm-text-muted); margin-top: 4px;">Format JPG, PNG, atau WebP (maks. 5 MB).</div>

          <div id="fotoPreviewBox" style="margin-top: 12px; border: 1px dashed var(--adm-border-subtle); border-radius: var(--adm-radius-sm); padding: 12px; text-align: center; background: #FAF8F4;">
            <img id="fotoPreviewImg" src="" alt="Preview foto undangan" style="display: none; width: 100%; max-height: 220px; object-fit: cover; border-radius: 8px;">
            <div id="fotoPreviewPlaceholder" style="font-size: 0.8rem; color: var(--adm-text-muted); padding: 28px 10px;">
              Pratinjau foto akan muncul di sini setelah Anda memilih gambar.
            </div>
          </div>
        </div>

        <div class="form-group" style="margin-top: 18px;">
          <label class="form-label">Sound / musik latar (opsional)</label>
          <input type="file" name="sound_preview" id="inputPreviewSound" class="form-control" accept="audio/mpeg,audio/mp3,audio/wav,audio/ogg,audio/mp4">
          <div style="font-size: 0.74rem; color: var(--adm-text-muted); margin-top: 4px;">Tidak wajib diisi. Format MP3, WAV, OGG, atau M4A (maks. 10 MB).</div>

          <div id="soundPreviewBox" style="display: none; margin-top: 10px;">
            <audio id="soundPreviewPlayer" controls style="width: 100%;"></audio>
          </div>
        </div>

        <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid var(--adm-border-subtle); display: flex; gap: 10px; justify-content: flex-end;">
          <a href="katalog.php" class="btn btn-outline">Batal</a>
          <button type="submit" class="btn btn-primary">Simpan &amp; terbitkan desain</button>
        </div>
      </div>
    </div>
  </form>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var jenisSelect = document.getElementById('selectJenisUndangan');
  var unitSelect = document.getElementById('selectHargaUnit');
  var minOrderInput = document.getElementById('inputMinOrder');

  if (jenisSelect && unitSelect && minOrderInput) {
    jenisSelect.addEventListener('change', function () {
      var val = jenisSelect.value;
      if (val === '4' || val === '5') {
        unitSelect.value = '/ pcs';
        if (parseInt(minOrderInput.value, 10) < 100) minOrderInput.value = '100';
      } else {
        unitSelect.value = 'paket';
        minOrderInput.value = '1';
      }
    });
  }

  var fotoInput = document.getElementById('inputPreviewFoto');
  var fotoImg = document.getElementById('fotoPreviewImg');
  var fotoPlaceholder = document.getElementById('fotoPreviewPlaceholder');
  if (fotoInput && fotoImg && fotoPlaceholder) {
    fotoInput.addEventListener('change', function () {
      var file = fotoInput.files && fotoInput.files[0];
      if (!file) {
        fotoImg.style.display = 'none';
        fotoImg.src = '';
        fotoPlaceholder.style.display = 'block';
        return;
      }
      var reader = new FileReader();
      reader.onload = function (e) {
        fotoImg.src = e.target.result;
        fotoImg.style.display = 'block';
        fotoPlaceholder.style.display = 'none';
      };
      reader.readAsDataURL(file);
    });
  }

  var soundInput = document.getElementById('inputPreviewSound');
  var soundBox = document.getElementById('soundPreviewBox');
  var soundPlayer = document.getElementById('soundPreviewPlayer');
  if (soundInput && soundBox && soundPlayer) {
    soundInput.addEventListener('change', function () {
      var file = soundInput.files && soundInput.files[0];
      if (!file) {
        soundBox.style.display = 'none';
        soundPlayer.src = '';
        return;
      }
      soundPlayer.src = URL.createObjectURL(file);
      soundBox.style.display = 'block';
    });
  }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
