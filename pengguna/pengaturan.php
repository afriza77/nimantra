<?php
/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan
 * 17 / PENGGUNA · Pengaturan Akun (Mockup 17)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'pengaturan';
$page_title = 'Pengaturan Akun — Nimantra Studio';

$pelanggan = $_SESSION['pelanggan_user'];
$flash = get_flash_message();

// Tab aktif (default 'profil')
$tab = $_GET['tab'] ?? 'profil';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="user-main">
  <!-- Top Meta Breadcrumb -->
  <div class="page-top-meta">17 / PENGGUNA · Pengaturan akun</div>

  <?php if ($flash): ?>
    <div class="flash-alert flash-alert-<?= htmlspecialchars($flash['type']) ?>" style="margin-bottom: 20px;">
      <span><?= htmlspecialchars($flash['text']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer;">✕</button>
    </div>
  <?php endif; ?>

  <!-- Page Header -->
  <div style="margin-bottom: 22px;">
    <h1 class="page-title" style="margin-bottom: 4px;">Pengaturan akun</h1>
    <p class="page-subtitle" style="margin: 0;">Kelola identitas, keamanan, dan akun yang terhubung dengan tenang.</p>
  </div>

  <!-- Navigation Tabs -->
  <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 24px;">
    <a href="pengaturan.php?tab=profil" class="review-tab-btn <?= ($tab === 'profil') ? 'active' : '' ?>" style="padding: 6px 16px; font-size: 0.82rem;">
      Profil & keamanan
    </a>
    <a href="pengaturan.php?tab=akun" class="review-tab-btn <?= ($tab === 'akun') ? 'active' : '' ?>" style="padding: 6px 16px; font-size: 0.82rem;">
      Akun terhubung
    </a>
    <a href="pengaturan.php?tab=notifikasi" class="review-tab-btn <?= ($tab === 'notifikasi') ? 'active' : '' ?>" style="padding: 6px 16px; font-size: 0.82rem;">
      Notifikasi
    </a>
  </div>

  <!-- Main 2-Column Grid -->
  <div class="usr-split-settings" style="margin-bottom: 28px;">
    
    <!-- LEFT COLUMN: Informasi Pribadi & Ubah Password -->
    <div class="usr-stack-col">
      
      <!-- Card 1: Informasi Pribadi -->
      <div class="profile-card usr-card-padded" style="background: #FAF7F2; border: 1px solid var(--usr-border-card);">
        <h2 style="font-family: var(--usr-font-serif); font-size: 1.45rem; font-weight: 500; color: var(--usr-text-main); margin-bottom: 20px;">
          Informasi pribadi
        </h2>

        <form action="actions.php" method="POST">
          <input type="hidden" name="action" value="update_profile">

          <!-- 2 Col: Nama & Username -->
          <div class="usr-grid-2" style="margin-bottom: 14px;">
            <div>
              <label style="display: block; font-size: 0.74rem; color: var(--usr-text-muted); margin-bottom: 4px;">Nama</label>
              <input type="text" name="nama" value="<?= htmlspecialchars($pelanggan['nama']) ?>" class="form-control-custom" required>
            </div>
            <div>
              <label style="display: block; font-size: 0.74rem; color: var(--usr-text-muted); margin-bottom: 4px;">Username</label>
              <input type="text" name="username" value="<?= htmlspecialchars($pelanggan['username'] ?? 'nadia.amalia') ?>" class="form-control-custom" required>
            </div>
          </div>

          <!-- WhatsApp -->
          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.74rem; color: var(--usr-text-muted); margin-bottom: 4px;">Nomor WhatsApp</label>
            <input type="text" name="no_whatsapp" value="<?= htmlspecialchars($pelanggan['no_whatsapp']) ?>" class="form-control-custom" required>
          </div>

          <!-- Email -->
          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.74rem; color: var(--usr-text-muted); margin-bottom: 4px;">Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($pelanggan['email']) ?>" class="form-control-custom" required>
          </div>

          <div style="font-size: 0.8rem; color: var(--usr-text-muted); margin-bottom: 20px;">
            Akun Google <span style="color: var(--usr-primary-dark); font-weight: 500;">Terhubung ✓</span>
          </div>

          <button type="submit" class="btn-primary" style="padding: 10px 22px; font-size: 0.84rem;">
            Simpan perubahan
          </button>
        </form>
      </div>

      <!-- Card 2: Ubah Password -->
      <div class="profile-card usr-card-padded" style="background: #FAF7F2; border: 1px solid var(--usr-border-card);">
        <h2 style="font-family: var(--usr-font-serif); font-size: 1.45rem; font-weight: 500; color: var(--usr-text-main); margin-bottom: 20px;">
          Ubah password
        </h2>

        <form action="actions.php" method="POST">
          <input type="hidden" name="action" value="change_password">

          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.74rem; color: var(--usr-text-muted); margin-bottom: 4px;">Password saat ini</label>
            <div style="position: relative; display: flex; align-items: center;">
              <input type="password" name="old_password" placeholder="••••••••••••" class="form-control-custom" style="width: 100%; padding-right: 48px;" required>
              <button type="button" class="usr-pw-toggle-btn" onclick="togglePasswordVisibility(this)" title="Lihat/Sembunyikan password" aria-label="Lihat/Sembunyikan password">
                <svg class="eye-open" style="width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                <svg class="eye-closed" style="display: none; width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
              </button>
            </div>
          </div>

          <!-- 2 Col: Baru & Konfirmasi -->
          <div class="usr-grid-2" style="margin-bottom: 10px;">
            <div>
              <label style="display: block; font-size: 0.74rem; color: var(--usr-text-muted); margin-bottom: 4px;">Password baru</label>
              <div style="position: relative; display: flex; align-items: center;">
                <input type="password" name="new_password" placeholder="••••••••••••" class="form-control-custom" style="width: 100%; padding-right: 48px;" required>
                <button type="button" class="usr-pw-toggle-btn" onclick="togglePasswordVisibility(this)" title="Lihat/Sembunyikan password" aria-label="Lihat/Sembunyikan password">
                  <svg class="eye-open" style="width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                  <svg class="eye-closed" style="display: none; width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                </button>
              </div>
            </div>
            <div>
              <label style="display: block; font-size: 0.74rem; color: var(--usr-text-muted); margin-bottom: 4px;">Konfirmasi password baru</label>
              <div style="position: relative; display: flex; align-items: center;">
                <input type="password" name="confirm_password" placeholder="••••••••••••" class="form-control-custom" style="width: 100%; padding-right: 48px;" required>
                <button type="button" class="usr-pw-toggle-btn" onclick="togglePasswordVisibility(this)" title="Lihat/Sembunyikan password" aria-label="Lihat/Sembunyikan password">
                  <svg class="eye-open" style="width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                  <svg class="eye-closed" style="display: none; width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2;" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                </button>
              </div>
            </div>
          </div>

          <div style="font-size: 0.75rem; color: var(--usr-text-muted); margin-bottom: 20px;">
            Minimal 8 karakter dengan huruf besar, huruf kecil, dan angka.
          </div>

          <button type="submit" class="btn-outline" style="padding: 10px 22px; font-size: 0.84rem;">
            Perbarui password
          </button>
        </form>
      </div>

    </div>

    <!-- RIGHT COLUMN: Beralih Akun & Notifikasi & Keamanan -->
    <div style="display: flex; flex-direction: column; gap: 24px;">
      
      <!-- Card 1: Beralih Akun -->
      <div class="profile-card" style="padding: 26px 24px; background: #FAF7F2; border: 1px solid var(--usr-border-card);">
        <h2 style="font-family: var(--usr-font-serif); font-size: 1.45rem; font-weight: 500; color: var(--usr-text-main); margin-bottom: 4px;">
          Beralih akun
        </h2>
        <p style="font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 18px; line-height: 1.5;">
          Satu akun utama + satu akun tambahan. Maksimal dua akun.
        </p>

        <?php $is_farhan = ($pelanggan['username'] ?? '') === 'farhan.hakim'; ?>

        <!-- Akun 1: Nadia Amalia -->
        <div style="background-color: <?= !$is_farhan ? '#EBF1EA' : '#FAF7F2' ?>; border: 1px solid <?= !$is_farhan ? '#D1DFCF' : 'var(--usr-border-card)' ?>; border-radius: var(--usr-radius-sm); padding: 14px 16px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center;">
          <div>
            <div style="font-weight: 600; font-size: 0.86rem; color: var(--usr-text-main); margin-bottom: 4px;">
              Nadia Amalia · Utama
            </div>
            <?php if (!$is_farhan): ?>
              <div style="font-size: 0.74rem; color: #2E5B35; font-weight: 500; display: flex; align-items: center; gap: 5px;">
                <span style="font-size: 0.55rem;">●</span> Sedang digunakan
              </div>
            <?php else: ?>
              <div style="font-size: 0.74rem; color: var(--usr-text-muted);">Akun utama · Tidak aktif</div>
            <?php endif; ?>
          </div>
          <?php if ($is_farhan): ?>
            <a href="actions.php?action=switch_account&target=nadia" style="font-size: 0.8rem; color: var(--usr-primary-dark); font-weight: 600; text-decoration: underline;">
              Beralih
            </a>
          <?php endif; ?>
        </div>

        <!-- Akun 2: Farhan Hakim -->
        <div style="background-color: <?= $is_farhan ? '#EBF1EA' : '#FAF7F2' ?>; border: 1px solid <?= $is_farhan ? '#D1DFCF' : 'var(--usr-border-card)' ?>; border-radius: var(--usr-radius-sm); padding: 14px 16px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center;">
          <div style="display: flex; align-items: center; gap: 10px;">
            <div style="width: 28px; height: 28px; border-radius: 50%; background: #EAE6DF; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; color: var(--usr-text-muted); flex-shrink: 0;">
              👤
            </div>
            <div>
              <div style="font-weight: 500; font-size: 0.86rem; color: var(--usr-text-main);">Farhan Hakim</div>
              <?php if ($is_farhan): ?>
                <div style="font-size: 0.74rem; color: #2E5B35; font-weight: 500; display: flex; align-items: center; gap: 5px;">
                  <span style="font-size: 0.55rem;">●</span> Sedang digunakan
                </div>
              <?php else: ?>
                <div style="font-size: 0.74rem; color: var(--usr-text-muted);">Akun tambahan · Pasangan</div>
              <?php endif; ?>
            </div>
          </div>
          <?php if (!$is_farhan): ?>
            <a href="actions.php?action=switch_account&target=farhan" style="font-size: 0.8rem; color: var(--usr-primary-dark); font-weight: 600; text-decoration: underline;">
              Beralih
            </a>
          <?php endif; ?>
        </div>

        <!-- Tombol Tambah Akun -->
        <div style="margin-bottom: 16px;">
          <button type="button" class="btn-outline" style="width: 100%; text-align: center; justify-content: center; padding: 10px; font-size: 0.82rem;" onclick="alert('Fitur tambah akun: Anda dapat menambahkan 1 pasangan/keluarga.');">
            + Tambah akun
          </button>
        </div>

        <div style="font-size: 0.74rem; color: var(--usr-text-muted); line-height: 1.4;">
          2 dari 2 akun terhubung. Hapus akun tambahan untuk menggantinya.
        </div>
      </div>

      <!-- Card 2: Notifikasi & Keamanan -->
      <div class="profile-card" style="padding: 26px 24px; background: #FAF7F2; border: 1px solid var(--usr-border-card);">
        <h2 style="font-family: var(--usr-font-serif); font-size: 1.45rem; font-weight: 500; color: var(--usr-text-main); margin-bottom: 18px;">
          Notifikasi & keamanan
        </h2>

        <div style="display: flex; flex-direction: column; gap: 14px; font-size: 0.82rem; margin-bottom: 22px;">
          <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 10px; border-bottom: 1px solid var(--usr-border-subtle);">
            <span style="color: var(--usr-text-body);">Notifikasi WhatsApp</span>
            <span style="color: #2E5B35; font-weight: 500; display: flex; align-items: center; gap: 5px;">
              Aktif <span style="font-size: 0.55rem;">●</span>
            </span>
          </div>

          <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 10px; border-bottom: 1px solid var(--usr-border-subtle);">
            <span style="color: var(--usr-text-body);">Notifikasi email</span>
            <span style="color: #2E5B35; font-weight: 500; display: flex; align-items: center; gap: 5px;">
              Aktif <span style="font-size: 0.55rem;">●</span>
            </span>
          </div>

          <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 10px; border-bottom: 1px solid var(--usr-border-subtle);">
            <span style="color: var(--usr-text-body);">Verifikasi dua langkah</span>
            <span style="color: #2E5B35; font-weight: 500; display: flex; align-items: center; gap: 5px;">
              Aktif <span style="font-size: 0.55rem;">●</span>
            </span>
          </div>

          <div style="display: flex; justify-content: space-between; align-items: center;">
            <span style="color: var(--usr-text-body);">Sesi perangkat</span>
            <span style="color: var(--usr-text-main); font-weight: 500;"><?= $is_farhan ? '1 perangkat' : '2 perangkat' ?></span>
          </div>
        </div>

        <button type="button" class="btn-outline" style="width: 100%; text-align: center; justify-content: center; padding: 10px; font-size: 0.82rem;" onclick="alert('Daftar perangkat: Windows Chrome (saat ini) dan iPhone 14 Safari.');">
          Kelola sesi perangkat
        </button>
      </div>

    </div>

  </div>

  <!-- Bottom Full-Width Action Bar -->
  <form action="actions.php" method="POST" style="margin: 0;">
    <input type="hidden" name="action" value="update_notifications">
    <div class="usr-settings-bar">
      <div style="font-size: 0.82rem; color: var(--usr-text-muted);">
        Perubahan akun tidak mengubah hak akses Anda.
      </div>
      <button type="submit" class="btn-primary" style="padding: 10px 24px; font-size: 0.84rem; cursor: pointer;">
        Simpan pengaturan
      </button>
    </div>
  </form>

  <!-- Footnote -->
  <div style="font-size: 0.75rem; color: var(--usr-text-muted); text-align: center; margin-top: 36px; padding-top: 18px; border-top: 1px solid var(--usr-border-subtle);">
    nimantra studio · Data contoh · nimantrastudio12@gmail.com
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
  </script>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
