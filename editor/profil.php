<?php
/**
 * NIMANTRA STUDIO - Profil & Pengaturan Editor (Mockup 23)
 * 23 / EDITOR - Profil & pengaturan
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'profil';
$page_title = 'Profil & Pengaturan Editor';

if (isset($_GET['switch'])) {
    $_SESSION['editor_active_account'] = $_GET['switch'] === 'pribadi' ? 'pribadi' : 'utama';
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'active' => $_SESSION['editor_active_account']]);
        exit;
    }
    set_flash_message('success', '✓ Berhasil beralih akun.');
    header('Location: profil.php');
    exit;
}
$editor_active = $_SESSION['editor_active_account'] ?? 'utama';

$user = $_SESSION['editor_user'] ?? [
    'nama' => 'Rani Pratiwi',
    'username' => 'rani.editor',
    'email' => 'rani.pratiwi@gmail.com',
    'no_whatsapp' => '+6281387654321',
    'spesialisasi' => 'Editor undangan',
    'tgl_bergabung' => '8 Januari 2026'
];

$db = getDB();
$editor_id = (int)($_SESSION['user_id'] ?? 2);
if ($db) {
    try {
        $stmtEd = $db->prepare("SELECT * FROM users WHERE id_user = ? LIMIT 1");
        $stmtEd->execute([$editor_id]);
        $editorDb = $stmtEd->fetch();
        if ($editorDb) {
            $user['nama'] = $editorDb['nama'];
            $user['email'] = $editorDb['email'];
            $user['no_whatsapp'] = $editorDb['no_whatsapp'];
            $user['username'] = $editorDb['username'];
            $user['hak_akses_editor'] = $editorDb['hak_akses_editor'];
        }
    } catch (Exception $e) {}
}

$active_tab = $_GET['tab'] ?? 'profil';
$flash = get_flash_message();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
  <!-- Breadcrumb / Page Meta Tag -->
  <div class="page-top-meta">23 / EDITOR · Profil & pengaturan</div>

  <!-- Page Header Row -->
  <div class="page-header-row" style="margin-bottom: 14px;">
    <div>
      <h1 class="page-title">Profil & pengaturan editor</h1>
      <p class="page-subtitle">Rani Pratiwi · Editor undangan · Bergabung 8 Januari 2026</p>
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="flash-alert <?= htmlspecialchars($flash['type']) ?>" style="background:#EDF3EC; border:1px solid #D8E3D6; padding:12px 18px; border-radius:8px; margin-bottom:18px; display:flex; justify-content:space-between;">
      <span><?= htmlspecialchars($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:bold;">&times;</button>
    </div>
  <?php endif; ?>

  <!-- Tabs Navigation -->
  <div class="nav-pills-bar" style="margin-bottom: 18px;">
    <a href="profil.php?tab=profil" class="nav-pill-item <?= ($active_tab === 'profil') ? 'active' : '' ?>">
      Profil & keamanan
    </a>
    <a href="profil.php?tab=akun" class="nav-pill-item <?= ($active_tab === 'akun') ? 'active' : '' ?>">
      Akun terhubung
    </a>
    <a href="profil.php?tab=ketersediaan" class="nav-pill-item <?= ($active_tab === 'ketersediaan') ? 'active' : '' ?>">
      Ketersediaan
    </a>
  </div>

  <!-- Banner Box: Akses editor · Dikelola admin -->
  <div class="editor-access-banner" style="margin-bottom: 24px; background: #FAF5EB; border: 1px solid #E4D8C4; border-radius: 8px; padding: 16px 20px;">
    <div class="editor-access-title" style="font-weight: 600; color: #2D3D2D; margin-bottom: 4px;">Akses editor · Dikelola admin</div>
    <div class="editor-access-desc" style="font-size: 0.84rem; color: #5A5448; margin-bottom: 8px;">
      Anda dapat mengelola identitas dan ketersediaan sendiri. Hak akses peran Anda ditentukan oleh Admin melalui basis data studio.
    </div>
    <div style="font-size: 0.82rem; font-weight: 600; color: #2F592E; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
      <span>Izin aktif di database:</span>
      <span style="background: #E8F0E6; padding: 3px 10px; border-radius: 6px; border: 1px solid #CFDEC9;">
        <?= htmlspecialchars($user['hak_akses_editor'] ?? 'Pekerjaan ditugaskan, workspace, produksi cetak') ?>
      </span>
    </div>
  </div>

  <!-- Main 2 Columns Layout -->
  <div class="ed-split-profile" style="margin-bottom: 24px;">
    <!-- LEFT COLUMN -->
    <div>
      <!-- Card 1: Informasi pribadi -->
      <div class="card" style="margin-bottom: 24px; padding: 24px 26px;">
        <h2 class="card-title" style="margin-bottom: 18px;">Informasi pribadi</h2>

        <form method="POST" action="actions.php?action=update_profile">
          <div class="ed-grid-2" style="margin-bottom: 14px;">
            <div class="filter-group">
              <label>Nama</label>
              <input type="text" name="nama" class="filter-input" value="Rani Pratiwi">
            </div>
            <div class="filter-group">
              <label>Username</label>
              <input type="text" class="filter-input" value="rani.editor" readonly style="background:#FAF8F4;">
            </div>
          </div>

          <div class="filter-group" style="margin-bottom: 14px;">
            <label>Nomor WhatsApp</label>
            <input type="text" name="no_whatsapp" class="filter-input" value="+6281387654321">
          </div>

          <div class="filter-group" style="margin-bottom: 14px;">
            <label>Email</label>
            <input type="email" name="email" class="filter-input" value="rani.pratiwi@gmail.com">
          </div>

          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; font-size: 0.84rem;">
            <span style="color: var(--ed-text-body);">Akun Google</span>
            <span style="color: #2E6030; font-weight: 600; display: flex; align-items: center; gap: 4px;">
              Terhubung ✓
            </span>
          </div>

          <button type="button" class="btn btn-primary" onclick="showToast('✓ Informasi pribadi berhasil disimpan')">
            Simpan perubahan
          </button>
        </form>
      </div>

      <!-- Card 2: Ubah password -->
      <div class="card" style="padding: 24px 26px;">
        <h2 class="card-title" style="margin-bottom: 18px;">Ubah password</h2>

        <div class="filter-group" style="margin-bottom: 14px;">
          <label>Password saat ini</label>
          <div style="position: relative; display: flex; align-items: center;">
            <input type="password" class="filter-input" value="secreteditor123" style="width: 100%; padding-right: 48px;">
            <button type="button" class="ed-pw-toggle-btn" onclick="togglePasswordVisibility(this)" title="Lihat/Sembunyikan password" aria-label="Lihat/Sembunyikan password">
              <svg class="eye-open" style="width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
              <svg class="eye-closed" style="display: none; width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
            </button>
          </div>
        </div>

        <div class="ed-grid-2" style="margin-bottom: 10px;">
          <div class="filter-group">
            <label>Password baru</label>
            <div style="position: relative; display: flex; align-items: center;">
              <input type="password" class="filter-input" placeholder="••••••••••••" style="width: 100%; padding-right: 48px;">
              <button type="button" class="ed-pw-toggle-btn" onclick="togglePasswordVisibility(this)" title="Lihat/Sembunyikan password" aria-label="Lihat/Sembunyikan password">
                <svg class="eye-open" style="width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                <svg class="eye-closed" style="display: none; width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
              </button>
            </div>
          </div>
          <div class="filter-group">
            <label>Konfirmasi password baru</label>
            <div style="position: relative; display: flex; align-items: center;">
              <input type="password" class="filter-input" placeholder="••••••••••••" style="width: 100%; padding-right: 48px;">
              <button type="button" class="ed-pw-toggle-btn" onclick="togglePasswordVisibility(this)" title="Lihat/Sembunyikan password" aria-label="Lihat/Sembunyikan password">
                <svg class="eye-open" style="width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                <svg class="eye-closed" style="display: none; width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
              </button>
            </div>
          </div>
        </div>

        <div style="font-size: 0.76rem; color: var(--ed-text-muted); margin-bottom: 18px;">
          Minimal 8 karakter dengan huruf besar, huruf kecil, dan angka.
        </div>

        <button type="button" class="btn btn-outline" onclick="showToast('✓ Password berhasil diperbarui')">
          Perbarui password
        </button>
      </div>
    </div>

    <!-- RIGHT COLUMN -->
    <div>
      <!-- Card 1: Beralih akun -->
      <div class="card" style="margin-bottom: 24px; padding: 24px 26px;">
        <h2 class="card-title" style="margin-bottom: 4px;">Beralih akun</h2>
        <div style="font-size: 0.8rem; color: var(--ed-text-muted); margin-bottom: 16px;">
          Satu akun utama + satu akun tambahan. Maksimal dua akun.
        </div>

        <div id="wrapperAkunUtama">
          <?php if ($editor_active === 'utama'): ?>
            <!-- Akun Utama Active -->
            <div style="background-color: #EDF3EC; border: 1px solid #D8E3D6; border-radius: 8px; padding: 12px 16px; margin-bottom: 12px;">
              <div style="font-weight: 600; color: var(--ed-primary-dark); font-size: 0.9rem;">
                Rani Pratiwi · Utama
              </div>
              <div style="font-size: 0.76rem; color: #386038; display: flex; align-items: center; gap: 4px; margin-top: 2px;">
                ● Sedang digunakan
              </div>
            </div>
          <?php else: ?>
            <!-- Akun Utama Inactive -->
            <div style="border: 1px solid var(--ed-border); border-radius: 8px; padding: 12px 16px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center;">
              <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 28px; height: 28px; border-radius: 50%; background-color: #FAF6EE; display: flex; align-items: center; justify-content: center; color: var(--ed-text-muted); flex-shrink: 0;">
                  ✒️
                </div>
                <div>
                  <div style="font-weight: 600; font-size: 0.86rem; color: var(--ed-text-main);">Rani Pratiwi</div>
                  <div style="font-size: 0.74rem; color: var(--ed-text-muted);">Akun utama · Tidak aktif</div>
                </div>
              </div>
              <button type="button" class="btn btn-outline btn-sm" onclick="switchEditorAccount('utama')">
                Beralih
              </button>
            </div>
          <?php endif; ?>
        </div>

        <div id="wrapperAkunPribadi">
          <?php if ($editor_active === 'pribadi'): ?>
            <!-- Akun Pribadi Active -->
            <div style="background-color: #EDF3EC; border: 1px solid #D8E3D6; border-radius: 8px; padding: 12px 16px; margin-bottom: 14px;">
              <div style="font-weight: 600; color: var(--ed-primary-dark); font-size: 0.9rem;">
                Akun pribadi · Tambahan
              </div>
              <div style="font-size: 0.76rem; color: #386038; display: flex; align-items: center; gap: 4px; margin-top: 2px;">
                ● Sedang digunakan
              </div>
            </div>
          <?php else: ?>
            <!-- Akun Pribadi Inactive -->
            <div style="border: 1px solid var(--ed-border); border-radius: 8px; padding: 12px 16px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center;">
              <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 28px; height: 28px; border-radius: 50%; background-color: #FAF6EE; display: flex; align-items: center; justify-content: center; color: var(--ed-text-muted); flex-shrink: 0;">
                  👤
                </div>
                <div>
                  <div style="font-weight: 600; font-size: 0.86rem; color: var(--ed-text-main);">Akun pribadi</div>
                  <div style="font-size: 0.74rem; color: var(--ed-text-muted);">Akun tambahan · Tidak aktif</div>
                </div>
              </div>
              <button type="button" class="btn btn-outline btn-sm" onclick="switchEditorAccount('pribadi')">
                Beralih
              </button>
            </div>
          <?php endif; ?>
        </div>

        <button type="button" class="btn btn-outline btn-sm" style="width: 100%; margin-bottom: 12px;" onclick="showToast('Maksimal 2 akun telah tercapai')">
          + Tambah akun
        </button>

        <div style="font-size: 0.74rem; color: var(--ed-text-muted); line-height: 1.4;">
          2 dari 2 akun terhubung. Hapus akun tambahan untuk menggantinya.
        </div>
      </div>

      <!-- Card 2: Ketersediaan kerja -->
      <div class="card" style="padding: 24px 26px;">
        <h2 class="card-title" style="margin-bottom: 18px;">Ketersediaan kerja</h2>

        <div style="display: flex; flex-direction: column; gap: 14px; font-size: 0.84rem; margin-bottom: 20px;">
          <div style="display: flex; justify-content: space-between; align-items: center;">
            <span style="color: var(--ed-text-body);">Status kerja</span>
            <span style="color: #2E6030; font-weight: 600; display: flex; align-items: center; gap: 5px;">
              Tersedia ●
            </span>
          </div>

          <div style="display: flex; justify-content: space-between; align-items: center;">
            <span style="color: var(--ed-text-body);">Notifikasi email</span>
            <span style="color: var(--ed-primary); font-weight: 600; display: flex; align-items: center; gap: 5px;">
              Aktif ●
            </span>
          </div>

          <div style="display: flex; justify-content: space-between; align-items: center;">
            <span style="color: var(--ed-text-body);">Verifikasi dua langkah</span>
            <span style="color: var(--ed-primary); font-weight: 600; display: flex; align-items: center; gap: 5px;">
              Aktif ●
            </span>
          </div>

          <div style="display: flex; justify-content: space-between; align-items: center;">
            <span style="color: var(--ed-text-body);">Sesi perangkat</span>
            <span id="editorSesiPerangkat" style="color: var(--ed-text-muted);"><?= ($editor_active === 'pribadi') ? '1 perangkat' : '2 perangkat' ?></span>
          </div>
        </div>

        <button type="button" class="btn btn-outline btn-sm" style="width: 100%;" onclick="showToast('Sesi aktif: ' + (document.getElementById('editorSesiPerangkat').textContent.includes('1') ? 'Chrome Windows (Saat ini)' : 'Chrome Windows (Saat ini) & Mobile Chrome'))">
          Kelola sesi perangkat
        </button>
      </div>
    </div>
  </div>

  <!-- Bottom Bar: Notice & Save Settings Button -->
  <div class="ed-settings-bar">
    <div style="font-size: 0.82rem; color: #5A5448;">
      Perubahan akun tidak mengubah hak akses Anda.
    </div>
    <button type="button" class="btn btn-primary" onclick="showToast('✓ Pengaturan akun editor berhasil disimpan!')">
      Simpan pengaturan
    </button>
  </div>

  <script>
  function togglePasswordVisibility(btn) {
    const input = btn.previousElementSibling;
    if (!input) return;
    const eyeOpen = btn.querySelector('.eye-open');
    const eyeClosed = btn.querySelector('.eye-closed');
    if (input.type === 'password') {
      input.type = 'text';
      if (eyeOpen) eyeOpen.style.display = 'none';
      if (eyeClosed) eyeClosed.style.display = 'block';
    } else {
      input.type = 'password';
      if (eyeOpen) eyeOpen.style.display = 'block';
      if (eyeClosed) eyeClosed.style.display = 'none';
    }
  }

  function switchEditorAccount(target) {
    const wrapUtama = document.getElementById('wrapperAkunUtama');
    const wrapPribadi = document.getElementById('wrapperAkunPribadi');
    const labelSesi = document.getElementById('editorSesiPerangkat');

    if (target === 'pribadi') {
      wrapUtama.innerHTML = `
        <div style="border: 1px solid var(--ed-border); border-radius: 8px; padding: 12px 16px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center;">
          <div style="display: flex; align-items: center; gap: 10px;">
            <div style="width: 28px; height: 28px; border-radius: 50%; background-color: #FAF6EE; display: flex; align-items: center; justify-content: center; color: var(--ed-text-muted); flex-shrink: 0;">✒️</div>
            <div>
              <div style="font-weight: 600; font-size: 0.86rem; color: var(--ed-text-main);">Rani Pratiwi</div>
              <div style="font-size: 0.74rem; color: var(--ed-text-muted);">Akun utama · Tidak aktif</div>
            </div>
          </div>
          <button type="button" class="btn btn-outline btn-sm" onclick="switchEditorAccount('utama')">Beralih</button>
        </div>`;
      wrapPribadi.innerHTML = `
        <div style="background-color: #EDF3EC; border: 1px solid #D8E3D6; border-radius: 8px; padding: 12px 16px; margin-bottom: 14px;">
          <div style="font-weight: 600; color: var(--ed-primary-dark); font-size: 0.9rem;">Akun pribadi · Tambahan</div>
          <div style="font-size: 0.76rem; color: #386038; display: flex; align-items: center; gap: 4px; margin-top: 2px;">● Sedang digunakan</div>
        </div>`;
      if (labelSesi) labelSesi.textContent = '1 perangkat';
      showToast('✓ Berhasil beralih ke Akun pribadi');
    } else {
      wrapUtama.innerHTML = `
        <div style="background-color: #EDF3EC; border: 1px solid #D8E3D6; border-radius: 8px; padding: 12px 16px; margin-bottom: 12px;">
          <div style="font-weight: 600; color: var(--ed-primary-dark); font-size: 0.9rem;">Rani Pratiwi · Utama</div>
          <div style="font-size: 0.76rem; color: #386038; display: flex; align-items: center; gap: 4px; margin-top: 2px;">● Sedang digunakan</div>
        </div>`;
      wrapPribadi.innerHTML = `
        <div style="border: 1px solid var(--ed-border); border-radius: 8px; padding: 12px 16px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center;">
          <div style="display: flex; align-items: center; gap: 10px;">
            <div style="width: 28px; height: 28px; border-radius: 50%; background-color: #FAF6EE; display: flex; align-items: center; justify-content: center; color: var(--ed-text-muted); flex-shrink: 0;">👤</div>
            <div>
              <div style="font-weight: 600; font-size: 0.86rem; color: var(--ed-text-main);">Akun pribadi</div>
              <div style="font-size: 0.74rem; color: var(--ed-text-muted);">Akun tambahan · Tidak aktif</div>
            </div>
          </div>
          <button type="button" class="btn btn-outline btn-sm" onclick="switchEditorAccount('pribadi')">Beralih</button>
        </div>`;
      if (labelSesi) labelSesi.textContent = '2 perangkat';
      showToast('✓ Berhasil beralih ke Akun utama (Rani Pratiwi)');
    }
    fetch('profil.php?switch=' + target, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
  }
  </script>

<?php include __DIR__ . '/includes/footer.php'; ?>
