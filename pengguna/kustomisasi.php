<?php
/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan Kustomisasi Detail Undangan
 * Mockup 09: 09 / PENGGUNA - Pesanan saya (Rangkai detail undangan Anda · NMT-2026-0248)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'pesanan';
$page_title = 'Rangkai Detail Undangan — Nimantra Studio';

$pelanggan = $_SESSION['pelanggan_user'] ?? ['nama' => 'Nadia Amalia'];
$flash = get_flash_message();
$pdo = getPelangganDB();

$order_param = $_GET['order'] ?? ($_GET['id'] ?? null);
$order = null;

if ($pdo) {
    try {
        if ($order_param) {
            $stmt = $pdo->prepare("SELECT p.*, d.nama_desain, d.gambar_desain FROM pesanan p LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain WHERE p.no_pesanan = ? OR p.kode_singkat = ? OR p.id_pesanan = ? LIMIT 1");
            $stmt->execute([$order_param, $order_param, (int)$order_param]);
            $order = $stmt->fetch();
        }
        if (!$order && !empty($_SESSION['user_id'])) {
            $stmt = $pdo->prepare("SELECT p.*, d.nama_desain, d.gambar_desain FROM pesanan p LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain WHERE p.id_user = ? ORDER BY p.id_pesanan DESC LIMIT 1");
            $stmt->execute([$_SESSION['user_id']]);
            $order = $stmt->fetch();
        }
    } catch (Exception $e) {}
}

if (!$order) {
    $order = [
        'id_pesanan' => 1,
        'no_pesanan' => 'NMT-2026-0248',
        'nama_desain' => 'Sage Reverie',
        'paket_nama' => 'Website Signature',
        'nama_mempelai' => 'Nadia & Farhan',
        'tanggal_acara' => '2026-12-20',
        'waktu_acara' => '08.00 WIB / 11.00–14.00 WIB',
        'lokasi_acara' => 'Gedung Puri Begawan, Jl. Pajajaran No. 5, Bogor',
        'tema' => 'Botanical Sage',
        'font_judul' => 'Cormorant Garamond',
        'warna_tema' => '#384A38',
        'musik_latar' => 'Piano romantis instrumental',
        'musik_otomatis' => 1,
        'foto_prewedding' => '[]',
        'foto_sampul' => 'cat_sage_reverie.jpg'
    ];
}

// Parse nama mempelai
$raw_mempelai_k = trim($order['nama_mempelai'] ?? 'Nadia & Farhan');
if (strpos($raw_mempelai_k, '&') !== false) {
    $nama_parts = explode('&', $raw_mempelai_k, 2);
} elseif (stripos($raw_mempelai_k, ' dan ') !== false) {
    $nama_parts = preg_split('/\s+dan\s+/i', $raw_mempelai_k, 2);
} else {
    $nama_parts = [$raw_mempelai_k, ''];
}
$panggilan_wanita = trim($nama_parts[0] ?? 'Mempelai 1');
$panggilan_pria = trim($nama_parts[1] ?? '');
$nama_lengkap_wanita_val = !empty($order['nama_lengkap_wanita']) ? $order['nama_lengkap_wanita'] : $panggilan_wanita;
$nama_lengkap_pria_val = !empty($order['nama_lengkap_pria']) ? $order['nama_lengkap_pria'] : $panggilan_pria;

// Parse waktu acara
$waktu_raw = trim($order['waktu_acara'] ?? '08.00 WIB / 11.00–14.00 WIB');
$waktu_parts = explode('/', $waktu_raw, 2);
$jam_akad = trim($waktu_parts[0] ?? '08.00 WIB');
$jam_resepsi = trim($waktu_parts[1] ?? $jam_akad);

// Parse lokasi
$lokasi_raw = trim($order['lokasi_acara'] ?? '');
if ($lokasi_raw !== '') {
    $lokasi_parts = explode(',', $lokasi_raw);
    $nama_tempat = trim($lokasi_parts[0] ?? '');
    $alamat_tempat = trim(implode(',', array_slice($lokasi_parts, 1)));
} else {
    $nama_tempat = '';
    $alamat_tempat = '';
}

$current_tema = $order['tema'] ?? 'Botanical Sage';
$current_font = $order['font_judul'] ?? 'Cormorant Garamond';
$current_color = $order['warna_tema'] ?? '#384A38';
$current_music = $order['musik_latar'] ?? 'Piano romantis instrumental';
$current_autoplay = (int)($order['musik_otomatis'] ?? 1);
$tgl_acara_display = !empty($order['tanggal_acara']) ? format_tanggal_indo($order['tanggal_acara']) : '20 Desember 2026';

$saved_photos = [];
if (!empty($order['foto_prewedding'])) {
    $dec = json_decode($order['foto_prewedding'], true);
    if (is_array($dec)) {
        $saved_photos = $dec;
    }
}
$foto_count = count($saved_photos);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="user-main">
  <!-- Top Meta Breadcrumb -->
  <div class="page-top-meta">09 / PENGGUNA · Pesanan saya</div>

  <?php if ($flash): ?>
    <div class="flash-alert flash-alert-<?= htmlspecialchars($flash['type']) ?>" style="display: flex; align-items: center; justify-content: space-between; padding: 12px 18px; margin-bottom: 20px; background: #EBF5EB; border: 1px solid #C8E6C9; border-radius: 8px; color: #2E6030; font-size: 0.88rem;">
      <span><?= htmlspecialchars($flash['message'] ?? ($flash['text'] ?? '')) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-size: 1.1rem; color: #2E6030;">✕</button>
    </div>
  <?php endif; ?>

  <!-- Header Row with Simpan Perubahan Button -->
  <div class="page-header-row" style="margin-bottom: 16px;">
    <div>
      <h1 class="page-title">Rangkai detail undangan Anda</h1>
      <p class="page-subtitle"><?= htmlspecialchars($order['no_pesanan'] ?? 'NMT-2026-0248') ?> / <?= htmlspecialchars($order['nama_desain'] ?? 'Sage Reverie') ?> · <?= htmlspecialchars($order['paket_nama'] ?? 'Website Signature') ?></p>
    </div>
    <div>
      <button type="button" class="btn-primary" onclick="submitKustomisasi(true)">
        Simpan perubahan
      </button>
    </div>
  </div>

  <!-- Status Bar Sub -->
  <div style="background-color: var(--usr-bg-card); border: 1px solid var(--usr-border-card); border-radius: var(--usr-radius-sm); padding: 10px 18px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px 12px; font-size: 0.8rem;">
    <div style="display: flex; align-items: center; gap: 8px; color: var(--usr-text-body);">
      <span style="color: var(--usr-primary);">●</span>
      <span>Draft tersimpan di database · Atelier Nimantra</span>
    </div>
    <div style="display: flex; align-items: center; gap: 8px 14px; flex-wrap: wrap;">
      <a href="#" style="color: var(--usr-text-muted);" onclick="alert('Perubahan terakhir telah diurungkan.'); return false;">↶ Urungkan</a>
      <a href="tinjau-draft.php?id=<?= (int)$order['id_pesanan'] ?>" style="color: var(--usr-primary); font-weight: 500;">Preview undangan ↗</a>
    </div>
  </div>

  <!-- Tabs: Konten | Tema | Media -->
  <div class="review-tabs usr-tabs-wrap" style="margin-bottom: 20px;">
    <button type="button" class="review-tab-btn active">Konten</button>
    <button type="button" class="review-tab-btn">Tema</button>
    <button type="button" class="review-tab-btn">Media</button>
  </div>

  <form id="formKustomisasi" action="actions.php" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="action" value="save_customization">
    <input type="hidden" name="id_pesanan" value="<?= (int)$order['id_pesanan'] ?>">
    <input type="hidden" name="is_draft" id="inputIsDraft" value="0">
    <input type="hidden" name="warna_tema" id="inputWarnaTema" value="<?= htmlspecialchars($current_color) ?>">
    <input type="hidden" name="musik_otomatis" id="inputMusikOtomatis" value="<?= $current_autoplay ?>">
    
    <div class="usr-split-custom">
      <!-- Left Column: Form Pasangan, Acara, Tema -->
      <div class="usr-stack-col">
        <!-- Card 1: Pasangan & Acara -->
        <div class="form-group-box">
          <h2 class="form-group-title">Pasangan &amp; acara</h2>

          <div class="usr-grid-2" style="margin-bottom: 14px;">
            <div>
              <label style="display: block; font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 4px;">Nama panggilan wanita</label>
              <input type="text" id="inputPanggilanWanita" name="panggilan_wanita" class="form-control-custom" value="<?= htmlspecialchars($panggilan_wanita) ?>" oninput="updateLivePreview()">
            </div>
            <div>
              <label style="display: block; font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 4px;">Nama panggilan pria</label>
              <input type="text" id="inputPanggilanPria" name="panggilan_pria" class="form-control-custom" value="<?= htmlspecialchars($panggilan_pria) ?>" oninput="updateLivePreview()">
            </div>
          </div>

          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 4px;">Nama lengkap wanita</label>
            <input type="text" name="nama_lengkap_wanita" class="form-control-custom" value="<?= htmlspecialchars($nama_lengkap_wanita_val) ?>" placeholder="Nama lengkap mempelai wanita">
          </div>

          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 4px;">Nama lengkap pria</label>
            <input type="text" name="nama_lengkap_pria" class="form-control-custom" value="<?= htmlspecialchars($nama_lengkap_pria_val) ?>" placeholder="Nama lengkap mempelai pria">
          </div>

          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 4px;">Tanggal acara</label>
            <input type="text" id="inputTanggalAcara" name="tanggal_acara" class="form-control-custom" value="<?= htmlspecialchars($tgl_acara_display) ?>" oninput="updateLivePreview()">
          </div>

          <div class="usr-grid-2" style="margin-bottom: 14px;">
            <div>
              <label style="display: block; font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 4px;">Akad nikah</label>
              <input type="text" name="jam_akad" class="form-control-custom" value="<?= htmlspecialchars($jam_akad) ?>">
            </div>
            <div>
              <label style="display: block; font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 4px;">Resepsi</label>
              <input type="text" name="jam_resepsi" class="form-control-custom" value="<?= htmlspecialchars($jam_resepsi) ?>">
            </div>
          </div>

          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 4px;">Nama tempat</label>
            <input type="text" id="inputNamaTempat" name="nama_tempat" class="form-control-custom" value="<?= htmlspecialchars($nama_tempat) ?>" placeholder="Contoh: Gedung Puri Begawan" oninput="updateLivePreview()">
          </div>

          <div>
            <label style="display: block; font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 4px;">Alamat tempat</label>
            <input type="text" id="inputAlamatTempat" name="alamat_tempat" class="form-control-custom" value="<?= htmlspecialchars($alamat_tempat) ?>" placeholder="Contoh: Jl. Pajajaran No. 5, Bogor" oninput="updateLivePreview()">
          </div>
        </div>

        <!-- Card 2: Tema, Foto & Musik (File 18 & File 19) -->
        <div class="form-group-box">
          <h2 class="form-group-title">Tema, foto &amp; musik</h2>

          <!-- Pilihan Tema -->
          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 4px;">Tema</label>
            <select name="tema" id="selectTema" class="form-control-custom" onchange="handleTemaChange(this.value)">
              <option value="Botanical Sage" <?= ($current_tema === 'Botanical Sage') ? 'selected' : '' ?>>Botanical Sage ▾</option>
              <option value="Classic Elegance" <?= ($current_tema === 'Classic Elegance') ? 'selected' : '' ?>>Classic Elegance ▾</option>
              <option value="Minimalist Ivory" <?= ($current_tema === 'Minimalist Ivory') ? 'selected' : '' ?>>Minimalist Ivory ▾</option>
            </select>
          </div>

          <!-- Pilihan Font Judul & Warna Tema -->
          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 4px;">Font judul</label>
            <select name="font_judul" id="selectFontJudul" class="form-control-custom" onchange="handleFontChange(this.value)">
              <option value="Cormorant Garamond" <?= ($current_font === 'Cormorant Garamond') ? 'selected' : '' ?>>Cormorant Garamond ▾</option>
              <option value="Plus Jakarta Sans" <?= ($current_font === 'Plus Jakarta Sans') ? 'selected' : '' ?>>Plus Jakarta Sans ▾</option>
              <option value="Playfair Display" <?= ($current_font === 'Playfair Display') ? 'selected' : '' ?>>Playfair Display ▾</option>
            </select>

            <!-- 4 Bulatan Pilihan Warna Berfungsi -->
            <?php
              $isColorSage = ($current_color === '#384A38' || $current_color === '#4F6550');
              $isColorIvory = ($current_color === '#FAF7F2' || $current_color === '#EFEAE0');
              $isColorTerra = ($current_color === '#A16B4D' || $current_color === '#A65B21');
              $isColorCharcoal = ($current_color === '#242823');
            ?>
            <div class="color-swatch-list" style="display: flex; gap: 8px; margin-top: 10px;">
              <div class="color-swatch-item <?= $isColorSage ? 'active' : '' ?>" style="background-color: #384A38; width: 28px; height: 28px; border-radius: 50%; cursor: pointer; border: 2px solid transparent; transition: all 0.2s;" data-color="#384A38" title="Sage Green" role="button" tabindex="0" aria-label="Pilih warna tema Sage Green" aria-pressed="<?= $isColorSage ? 'true' : 'false' ?>" onclick="selectColor(this, '#384A38')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();selectColor(this,'#384A38');}"></div>
              <div class="color-swatch-item <?= $isColorIvory ? 'active' : '' ?>" style="background-color: #FAF7F2; width: 28px; height: 28px; border-radius: 50%; cursor: pointer; border: 2px solid #DCD6CA; transition: all 0.2s;" data-color="#FAF7F2" title="Ivory Cream" role="button" tabindex="0" aria-label="Pilih warna tema Ivory Cream" aria-pressed="<?= $isColorIvory ? 'true' : 'false' ?>" onclick="selectColor(this, '#FAF7F2')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();selectColor(this,'#FAF7F2');}"></div>
              <div class="color-swatch-item <?= $isColorTerra ? 'active' : '' ?>" style="background-color: #A16B4D; width: 28px; height: 28px; border-radius: 50%; cursor: pointer; border: 2px solid transparent; transition: all 0.2s;" data-color="#A16B4D" title="Terracotta Warm" role="button" tabindex="0" aria-label="Pilih warna tema Terracotta Warm" aria-pressed="<?= $isColorTerra ? 'true' : 'false' ?>" onclick="selectColor(this, '#A16B4D')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();selectColor(this,'#A16B4D');}"></div>
              <div class="color-swatch-item <?= $isColorCharcoal ? 'active' : '' ?>" style="background-color: #242823; width: 28px; height: 28px; border-radius: 50%; cursor: pointer; border: 2px solid transparent; transition: all 0.2s;" data-color="#242823" title="Charcoal Classic" role="button" tabindex="0" aria-label="Pilih warna tema Charcoal Classic" aria-pressed="<?= $isColorCharcoal ? 'true' : 'false' ?>" onclick="selectColor(this, '#242823')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();selectColor(this,'#242823');}"></div>
            </div>
          </div>

          <!-- Foto Pasangan Prewedding (File 18) -->
          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 4px;">Foto pasangan (Prewedding)</label>
            <input type="file" id="inputFotoPrewedding" name="foto_prewedding[]" multiple accept="image/*" style="display: none;" onchange="handleFotoUpload(this)">
            <button type="button" class="btn-outline" id="btnUploadFoto" style="width: 100%; justify-content: flex-start; font-size: 0.82rem; padding: 10px 14px;" onclick="document.getElementById('inputFotoPrewedding').click()">
              <span id="btnUploadFotoLabel">↑ Tambah foto · <span id="fotoCountNum"><?= $foto_count ?></span> dari 15 foto</span>
            </button>
            
            <!-- Gallery Thumbnails Preview -->
            <div id="fotoGalleryPreview" style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px;">
              <?php if (!empty($saved_photos)): ?>
                <?php foreach (array_slice($saved_photos, 0, 8) as $idx => $f): ?>
                  <?php $f_src = file_exists(__DIR__ . '/../assets/uploads/prewedding/' . $f) ? '../assets/uploads/prewedding/' . $f : '../assets/img/' . $f; ?>
                  <div style="position: relative; width: 50px; height: 50px; border-radius: 6px; overflow: hidden; border: 1px solid #DCD6CA;">
                    <img src="<?= htmlspecialchars($f_src) ?>" alt="Prewedding" style="width: 100%; height: 100%; object-fit: cover;">
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
            <div style="font-size: 0.72rem; color: var(--usr-text-muted); margin-top: 4px;">
              Klik untuk memilih foto dari perangkat Anda. Foto disimpan langsung ke database atelier.
            </div>
          </div>

          <!-- Musik Latar & Pemutar Musik (File 19) -->
          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.76rem; color: var(--usr-text-muted); margin-bottom: 4px;">Musik latar</label>
            <select name="musik_latar" id="selectMusikLatar" class="form-control-custom" onchange="handleMusikChange(this.value)">
              <option value="Piano romantis instrumental" <?= ($current_music === 'Piano romantis instrumental') ? 'selected' : '' ?>>Piano romantis instrumental ▾</option>
              <option value="Canon in D Acoustic" <?= ($current_music === 'Canon in D Acoustic') ? 'selected' : '' ?>>Canon in D Acoustic ▾</option>
              <option value="A Thousand Years Instrumental" <?= ($current_music === 'A Thousand Years Instrumental') ? 'selected' : '' ?>>A Thousand Years Instrumental ▾</option>
            </select>
            
            <!-- Interactive Audio Player Preview -->
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; margin-top: 8px; background: #FAF7F2; border: 1px solid var(--usr-border-card); border-radius: 8px; padding: 6px 12px;">
              <button type="button" id="btnPlayAudio" onclick="toggleAudioPreview()" style="background: none; border: 1px solid var(--usr-primary); color: var(--usr-primary); border-radius: 20px; padding: 4px 12px; font-size: 0.75rem; cursor: pointer; display: flex; align-items: center; gap: 5px; font-weight: 600;">
                <span id="audioPlayIcon">▶</span> <span id="audioPlayText">Putar cuplikan</span>
              </button>
              <span id="audioStatusText" style="font-size: 0.74rem; color: var(--usr-text-muted);">Siap diputar</span>
            </div>
          </div>

          <!-- Putar Musik Otomatis (Switch Berfungsi) -->
          <div id="switchMusikOtomatis" role="switch" tabindex="0" aria-checked="<?= $current_autoplay ? 'true' : 'false' ?>" aria-label="Putar musik otomatis" style="display: flex; justify-content: space-between; align-items: center; font-size: 0.82rem; cursor: pointer; user-select: none; padding: 8px 0; min-height: 44px;" onclick="toggleAutoplaySwitch()" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();toggleAutoplaySwitch();}">
            <span style="color: var(--usr-text-body);">Putar musik otomatis</span>
            <span id="badgeMusikOtomatis" style="color: <?= $current_autoplay ? 'var(--usr-primary)' : '#888E83' ?>; font-weight: 600;">
              <?= $current_autoplay ? 'Aktif ●' : 'Nonaktif ○' ?>
            </span>
          </div>
        </div>
      </div>

      <!-- Right Column: Live Phone Mockup & Actions -->
      <div class="usr-sticky-preview">
        <div class="usr-meta-row" style="margin-bottom: 10px;">
          <span style="font-size: 0.74rem; letter-spacing: 0.08em; color: var(--usr-text-muted); font-weight: 600;">PRATINJAU LANGSUNG</span>
          <div style="display: flex; gap: 4px;">
            <button type="button" class="payment-method-btn selected" style="padding: 4px 10px; font-size: 0.74rem;">Ponsel</button>
            <button type="button" class="payment-method-btn" style="padding: 4px 10px; font-size: 0.74rem;" onclick="window.location.href='tinjau-draft.php?id=<?= (int)$order['id_pesanan'] ?>'">Desktop</button>
          </div>
        </div>

        <div class="phone-mockup-wrapper">
          <div class="phone-mockup-frame">
            <div class="phone-mockup-notch"></div>
            
            <div class="phone-screen-content" id="phoneScreenContent" style="background-color: #FAF7F2; transition: all 0.3s ease;">
              <!-- Phone Prewedding Cover Preview -->
              <div id="phoneCoverPreviewBox" style="margin-top: 14px; width: 100%; height: 120px; border-radius: 8px; overflow: hidden; background: #EAE6DF; border: 1px solid #DCD6CA; position: relative;">
                <?php 
                  $cover_src = '../assets/img/' . ($order['gambar_desain'] ?? 'cat_sage_reverie.jpg');
                  if (!empty($order['foto_sampul'])) {
                    if (file_exists(__DIR__ . '/../assets/uploads/prewedding/' . $order['foto_sampul'])) {
                      $cover_src = '../assets/uploads/prewedding/' . $order['foto_sampul'];
                    } elseif (file_exists(__DIR__ . '/../assets/img/' . $order['foto_sampul'])) {
                      $cover_src = '../assets/img/' . $order['foto_sampul'];
                    }
                  }
                ?>
                <img id="liveCoverImg" src="<?= htmlspecialchars($cover_src) ?>" alt="Sampul Prewedding" style="width: 100%; height: 100%; object-fit: cover;">
                <div style="position: absolute; bottom: 4px; right: 6px; background: rgba(0,0,0,0.55); color: #FFF; font-size: 0.62rem; padding: 2px 6px; border-radius: 4px;">Foto Sampul</div>
              </div>

              <div id="phoneInvitationCard" style="margin-top: 12px; padding: 16px; background: #FFFFFF; border-radius: 12px; box-shadow: 0 4px 14px rgba(0,0,0,0.06); border: 1px solid #EAE5DC; transition: all 0.3s ease;">
                <div id="previewThemeBadge" style="font-size: 0.65rem; letter-spacing: 0.12em; color: <?= htmlspecialchars($current_color) ?>; text-transform: uppercase; margin-bottom: 8px; font-weight: 600;">PERNIKAHAN</div>
                
                <h3 id="previewPanggilan" style="font-family: '<?= htmlspecialchars($current_font) ?>', serif; font-size: 2.1rem; line-height: 1.15; color: #242823; margin-bottom: 2px; transition: font-family 0.2s;">
                  <?= htmlspecialchars($panggilan_wanita) ?><br><span style="font-size: 1.4rem; font-style: italic; color: #C99A58;">&amp;</span><br><?= htmlspecialchars($panggilan_pria) ?>
                </h3>

                <div id="previewTgl" style="font-size: 0.72rem; color: var(--usr-text-muted); margin-top: 10px; margin-bottom: 2px;">
                  <?= htmlspecialchars(strtoupper($tgl_acara_display)) ?>
                </div>
                <div id="previewLokasi" style="font-size: 0.7rem; color: var(--usr-text-muted); margin-bottom: 18px;">
                  <?= htmlspecialchars($lokasi_raw !== '' ? $lokasi_raw : 'Lokasi acara') ?>
                </div>

                <div style="font-size: 0.7rem; color: var(--usr-text-muted); margin-bottom: 4px;">Kepada Yth. Bapak/Ibu/Saudara/i</div>
                <div style="font-size: 0.85rem; font-weight: 600; color: #242823; margin-bottom: 14px;">Tamu Undangan</div>

                <div id="previewOpenBtn" style="background-color: <?= htmlspecialchars($current_color) ?>; color: #FFFFFF; font-size: 0.72rem; padding: 7px 18px; border-radius: 9999px; display: inline-block; font-weight: 600; transition: background-color 0.2s;">
                  Buka Undangan
                </div>
              </div>

              <div id="previewMusicLabel" style="font-size: 0.7rem; color: #888E83; margin-top: 14px;">
                ♫ Memutar: <?= htmlspecialchars($current_music) ?>
              </div>
            </div>
          </div>
        </div>

        <div style="font-size: 0.74rem; color: var(--usr-text-muted); text-align: center; margin-top: 10px; margin-bottom: 14px;">
          Perubahan Anda tampil di preview. Undangan belum diterbitkan.
        </div>

        <div class="usr-action-row">
          <button type="button" class="btn-outline" style="flex: 1; justify-content: center;" onclick="submitKustomisasi(true)">
            Simpan draft
          </button>
          <button type="button" class="btn-primary" style="flex: 1.4; justify-content: center;" onclick="submitKustomisasi(false)">
            Kirim detail ke editor →
          </button>
        </div>
      </div>
    </div>
  </form>

  <script>
  // Live Preview Text Updates
  function updateLivePreview() {
    const w = document.getElementById('inputPanggilanWanita').value.trim() || 'Mempelai 1';
    const p = document.getElementById('inputPanggilanPria').value.trim();
    const t = document.getElementById('inputTanggalAcara').value.trim() || '-';
    const nt = (document.getElementById('inputNamaTempat')?.value || '').trim();
    const at = (document.getElementById('inputAlamatTempat')?.value || '').trim();
    const locCombined = [nt, at].filter(Boolean).join(', ') || 'Lokasi acara';

    const pEl = document.getElementById('previewPanggilan');
    pEl.textContent = '';
    pEl.appendChild(document.createTextNode(w));
    if (p) {
      pEl.appendChild(document.createElement('br'));
      const amp = document.createElement('span');
      amp.style.cssText = 'font-size: 1.4rem; font-style: italic; color: #C99A58;';
      amp.textContent = '&';
      pEl.appendChild(amp);
      pEl.appendChild(document.createElement('br'));
      pEl.appendChild(document.createTextNode(p));
    }
    document.getElementById('previewTgl').textContent = t.toUpperCase();
    document.getElementById('previewLokasi').textContent = locCombined;
  }

  // 1. Tema Change Handler
  function handleTemaChange(tema) {
    const fontSel = document.getElementById('selectFontJudul');
    const badge = document.getElementById('previewThemeBadge');
    
    if (tema === 'Botanical Sage') {
      fontSel.value = 'Cormorant Garamond';
      handleFontChange('Cormorant Garamond');
      selectColorByHex('#384A38');
    } else if (tema === 'Classic Elegance') {
      fontSel.value = 'Playfair Display';
      handleFontChange('Playfair Display');
      selectColorByHex('#A16B4D');
    } else if (tema === 'Minimalist Ivory') {
      fontSel.value = 'Plus Jakarta Sans';
      handleFontChange('Plus Jakarta Sans');
      selectColorByHex('#242823');
    }
  }

  // 2. Font Change Handler
  function handleFontChange(font) {
    const heading = document.getElementById('previewPanggilan');
    if (heading) {
      heading.style.fontFamily = `"${font}", serif`;
    }
  }

  // 3. Color Swatch Selector
  function selectColor(el, hex) {
    document.querySelectorAll('.color-swatch-item').forEach(item => {
      item.style.outline = '';
      item.style.boxShadow = 'none';
      item.classList.remove('active');
      item.setAttribute('aria-pressed', 'false');
    });
    el.classList.add('active');
    el.setAttribute('aria-pressed', 'true');
    el.style.outline = '2px solid #2E5B35';
    el.style.outlineOffset = '2px';
    
    document.getElementById('inputWarnaTema').value = hex;

    const openBtn = document.getElementById('previewOpenBtn');
    if (openBtn) openBtn.style.backgroundColor = hex;
    
    const badge = document.getElementById('previewThemeBadge');
    if (badge) badge.style.color = hex;
  }

  function selectColorByHex(hex) {
    const target = document.querySelector(`.color-swatch-item[data-color="${hex}"]`);
    if (target) {
      selectColor(target, hex);
    } else {
      document.getElementById('inputWarnaTema').value = hex;
      const openBtn = document.getElementById('previewOpenBtn');
      if (openBtn) openBtn.style.backgroundColor = hex;
    }
  }

  // 4. File Upload Prewedding Photo Handler (File 18)
  function handleFotoUpload(input) {
    if (!input.files || input.files.length === 0) return;
    
    const count = input.files.length;
    const countEl = document.getElementById('fotoCountNum');
    if (countEl) countEl.textContent = count;
    
    const gallery = document.getElementById('fotoGalleryPreview');
    gallery.innerHTML = '';
    
    for (let i = 0; i < Math.min(count, 8); i++) {
      const file = input.files[i];
      const reader = new FileReader();
      reader.onload = function(e) {
        const thumb = document.createElement('div');
        thumb.style.cssText = 'position: relative; width: 50px; height: 50px; border-radius: 6px; overflow: hidden; border: 1px solid #DCD6CA;';
        thumb.innerHTML = `<img src="${e.target.result}" style="width: 100%; height: 100%; object-fit: cover;">`;
        gallery.appendChild(thumb);
        
        // Update first photo as phone cover
        if (i === 0) {
          const liveCover = document.getElementById('liveCoverImg');
          if (liveCover) liveCover.src = e.target.result;
        }
      };
      reader.readAsDataURL(file);
    }
    
    alert(`${count} foto prewedding telah dipilih! Klik 'Simpan perubahan' untuk menyimpannya ke database atelier Nimantra.`);
  }

  // 5. Musik Latar Selector (File 19)
  function handleMusikChange(title) {
    document.getElementById('previewMusicLabel').textContent = '♫ Memutar: ' + title;
    stopAudio();
    document.getElementById('audioStatusText').textContent = 'Siap diputar';
  }

  // 6. Interactive Audio Player (Web Audio API Synthesizer - Romantic Piano Chords)
  let audioCtx = null;
  let isPlaying = false;
  let audioTimer = null;

  function playPianoChord() {
    try {
      if (!audioCtx) {
        audioCtx = new (window.AudioContext || window.webkitAudioContext)();
      }
      if (audioCtx.state === 'suspended') {
        audioCtx.resume();
      }
      
      const freqs = [261.63, 329.63, 392.00, 523.25]; // C Major
      freqs.forEach((freq, idx) => {
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(freq, audioCtx.currentTime + idx * 0.15);
        gain.gain.setValueAtTime(0.18, audioCtx.currentTime + idx * 0.15);
        gain.gain.exponentialRampToValueAtTime(0.0001, audioCtx.currentTime + idx * 0.15 + 1.8);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start(audioCtx.currentTime + idx * 0.15);
        osc.stop(audioCtx.currentTime + idx * 0.15 + 2.0);
      });
    } catch (e) {}
  }

  function toggleAudioPreview() {
    if (!isPlaying) {
      isPlaying = true;
      document.getElementById('audioPlayIcon').textContent = '■';
      document.getElementById('audioPlayText').textContent = 'Jeda';
      document.getElementById('audioStatusText').textContent = 'Sedang memutar instrumental...';
      playPianoChord();
      audioTimer = setInterval(playPianoChord, 2200);
    } else {
      stopAudio();
    }
  }

  function stopAudio() {
    isPlaying = false;
    if (audioTimer) clearInterval(audioTimer);
    document.getElementById('audioPlayIcon').textContent = '▶';
    document.getElementById('audioPlayText').textContent = 'Putar cuplikan';
    document.getElementById('audioStatusText').textContent = 'Jeda';
  }

  // 7. Autoplay Switch Handler
  function toggleAutoplaySwitch() {
    const input = document.getElementById('inputMusikOtomatis');
    const badge = document.getElementById('badgeMusikOtomatis');
    const sw = document.getElementById('switchMusikOtomatis');
    if (input.value === '1') {
      input.value = '0';
      badge.textContent = 'Nonaktif ○';
      badge.style.color = '#888E83';
      if (sw) sw.setAttribute('aria-checked', 'false');
    } else {
      input.value = '1';
      badge.textContent = 'Aktif ●';
      badge.style.color = 'var(--usr-primary)';
      if (sw) sw.setAttribute('aria-checked', 'true');
    }
  }

  // 8. Submit Handler
  function submitKustomisasi(isDraft) {
    document.getElementById('inputIsDraft').value = isDraft ? '1' : '0';
    document.getElementById('formKustomisasi').submit();
  }
  </script>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
