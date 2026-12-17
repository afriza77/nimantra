<?php
/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan Profil Saya
 * Mockup 08: 08 / PENGGUNA - Profil saya
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'profil';
$page_title = 'Profil Saya — Nimantra Studio';

// Fetch user data from DB or session
$pdo = getPelangganDB();
$user_id = $_SESSION['user_id'] ?? ($_SESSION['pelanggan_user']['id'] ?? 5);
$pelanggan = $_SESSION['pelanggan_user'] ?? ['id' => $user_id, 'nama' => 'Pelanggan'];

if ($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id_user = ?");
        $stmt->execute([$user_id]);
        $row = $stmt->fetch();
        if ($row) {
            $pelanggan['nama'] = $row['nama'];
            $pelanggan['username'] = $row['username'];
            $pelanggan['email'] = $row['email'];
            $pelanggan['no_whatsapp'] = $row['no_whatsapp'];
            $pelanggan['kode_anggota'] = $row['kode_anggota'] ?? ('USR-' . str_pad($row['id_user'], 4, '0', STR_PAD_LEFT));
            $pelanggan['alamat_pengiriman'] = $row['alamat_pengiriman'] ?? '';
            $pelanggan['foto_profil'] = $row['foto_profil'] ?? '';
            $pelanggan['tgl_bergabung'] = $row['tgl_bergabung'] ?? date('d F Y', strtotime($row['created_at'] ?? 'now'));

            $stmtDone = $pdo->prepare("SELECT COUNT(*) FROM pesanan WHERE id_user = ? AND status_produksi = 'Selesai'");
            $stmtDone->execute([$user_id]);
            $pelanggan['pesanan_selesai_count'] = (int)$stmtDone->fetchColumn();

            $_SESSION['pelanggan_user'] = $pelanggan;
            $_SESSION['nama'] = $row['nama'];
        }
    } catch (Exception $e) {
        // Fallback gracefully
    }
}

$activities = get_pelanggan_activities();
$flash = get_flash_message();

// Initials calculation
$names = array_values(array_filter(explode(' ', trim($pelanggan['nama'] ?? 'Nadia Amalia'))));
$initials = (isset($names[0][0]) ? strtoupper($names[0][0]) : 'N') . (isset($names[1][0]) ? strtoupper($names[1][0]) : (isset($names[0][1]) ? strtoupper($names[0][1]) : 'A'));

// Check profile photo file
$foto_profil = $pelanggan['foto_profil'] ?? '';
$avatar_rel = '../assets/uploads/profil/' . $foto_profil;
$has_avatar = !empty($foto_profil) && file_exists(__DIR__ . '/../assets/uploads/profil/' . $foto_profil);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="user-main">
  <!-- Top Meta Breadcrumb -->
  <div class="page-top-meta">08 / PENGGUNA · Profil saya</div>

  <?php if ($flash): ?>
    <div class="flash-alert flash-alert-<?= htmlspecialchars($flash['type']) ?>">
      <span><?= htmlspecialchars($flash['text']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer;">✕</button>
    </div>
  <?php endif; ?>

  <!-- Header Row with Edit Profil Button -->
  <div class="page-header-row">
    <div>
      <h1 class="page-title">Profil saya</h1>
      <p class="page-subtitle">Identitas dan perjalanan kecil Anda bersama nimantra studio.</p>
    </div>
    <div>
      <button type="button" class="btn-primary" onclick="openModal('editProfilModal')">
        Edit profil
      </button>
    </div>
  </div>

  <!-- Profile Layout Grid (Mockup 08) -->
  <div class="profile-grid">
    <!-- Left Column -->
    <div>
      <!-- Card: User Identity & Membership -->
      <div class="profile-card">
        <div class="avatar-upload-row">
          <form id="avatarUploadForm" action="actions.php" method="POST" enctype="multipart/form-data" style="margin: 0;">
            <input type="hidden" name="action" value="upload_avatar">
            <input type="file" id="avatarQuickInput" name="foto_profil" accept="image/jpeg,image/png,image/webp,image/gif" style="display: none;" onchange="if (this.files && this.files[0]) document.getElementById('avatarUploadForm').submit();">
          </form>

          <div class="avatar-upload-wrap" onclick="document.getElementById('avatarQuickInput').click()" title="Klik untuk menambah atau mengganti foto profil">
            <div class="avatar-circle">
              <?php if ($has_avatar): ?>
                <img src="<?= htmlspecialchars($avatar_rel) ?>?t=<?= @filemtime(__DIR__ . '/../assets/uploads/profil/' . $foto_profil) ?>" alt="<?= htmlspecialchars($pelanggan['nama']) ?>">
              <?php else: ?>
                <?= htmlspecialchars($initials) ?>
              <?php endif; ?>
            </div>
            <button type="button" class="avatar-camera-btn" aria-label="<?= $has_avatar ? 'Ganti foto profil' : 'Tambah foto profil' ?>">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                <circle cx="12" cy="13" r="4"></circle>
              </svg>
            </button>
          </div>

          <div class="avatar-photo-actions">
            <button type="button" class="avatar-action-link" onclick="document.getElementById('avatarQuickInput').click()">
              <?= $has_avatar ? 'Ganti foto profil' : '+ Tambah foto profil' ?>
            </button>
            <span style="font-size: 0.72rem; color: var(--usr-text-muted);">JPG, PNG, WEBP · Maks 5 MB</span>
            <?php if ($has_avatar): ?>
              <form action="actions.php" method="POST" style="margin: 0;" onsubmit="return confirm('Hapus foto profil saat ini?');">
                <input type="hidden" name="action" value="delete_avatar">
                <button type="submit" class="avatar-remove-link">Hapus foto</button>
              </form>
            <?php endif; ?>
          </div>
        </div>

        <h2 class="profile-name"><?= htmlspecialchars($pelanggan['nama']) ?></h2>
        <div class="profile-handle">@<?= htmlspecialchars($pelanggan['username']) ?></div>

        <div class="profile-verified-badge">
          <span class="dot">●</span>
          <span>Pengguna · Email terverifikasi</span>
        </div>

        <div class="profile-meta-list">
          <div class="profile-meta-item">
            <span class="profile-meta-label">ID anggota</span>
            <span class="profile-meta-value"><?= htmlspecialchars($pelanggan['kode_anggota'] ?? 'USR-0087') ?></span>
          </div>
          <div class="profile-meta-item">
            <span class="profile-meta-label">Bergabung</span>
            <span class="profile-meta-value"><?= htmlspecialchars($pelanggan['tgl_bergabung'] ?? '12 September 2026') ?></span>
          </div>
          <div class="profile-meta-item">
            <span class="profile-meta-label">Pesanan selesai</span>
            <span class="profile-meta-value"><?= (int)($pelanggan['pesanan_selesai_count'] ?? 3) ?> pesanan</span>
          </div>
        </div>

        <div>
          <a href="pengaturan.php" class="btn-outline" style="width: 100%; justify-content: center;">
            Pengaturan akun
          </a>
        </div>
      </div>

      <!-- Card: Cerita Berikutnya -->
      <div class="profile-card">
        <h3 class="profile-section-title">Cerita berikutnya</h3>
        
        <div style="border-radius: var(--usr-radius-sm); overflow: hidden; border: 1px solid var(--usr-border-card); margin-bottom: 14px; background-color: #EFEBE4;">
          <img src="../assets/img/cat_sage_reverie.jpg" alt="Cerita Berikutnya Nadia & Farhan" style="width: 100%; height: 210px; object-fit: cover;">
        </div>

        <h4 style="font-family: var(--usr-font-serif); font-size: 1.35rem; color: var(--usr-text-main); margin-bottom: 4px;">
          Nadia & Farhan
        </h4>
        <div style="font-size: 0.82rem; color: var(--usr-text-muted);">
          20 Desember 2026 · Bogor
        </div>
      </div>
    </div>

    <!-- Right Column -->
    <div>
      <!-- Card: Informasi Kontak -->
      <div class="profile-card">
        <h3 class="profile-section-title">Informasi kontak</h3>

        <div class="contact-info-list">
          <div class="contact-row">
            <span class="contact-row-label">Nama lengkap</span>
            <span class="contact-row-value"><?= htmlspecialchars($pelanggan['nama']) ?></span>
          </div>

          <div class="contact-row">
            <span class="contact-row-label">Username</span>
            <span class="contact-row-value"><?= htmlspecialchars($pelanggan['username']) ?></span>
          </div>

          <div class="contact-row">
            <span class="contact-row-label">Email</span>
            <span class="contact-row-value"><?= htmlspecialchars($pelanggan['email']) ?></span>
          </div>

          <div class="contact-row">
            <span class="contact-row-label">WhatsApp</span>
            <span class="contact-row-value"><?= htmlspecialchars($pelanggan['no_whatsapp']) ?></span>
          </div>

          <div style="border-top: 1px solid var(--usr-border-subtle); padding-top: 14px; margin-top: 4px;">
            <div class="contact-row">
              <span class="contact-row-label">Alamat pengiriman utama</span>
              <span class="contact-row-value" style="font-weight: 400; line-height: 1.5; color: var(--usr-text-body); margin-top: 4px;">
                <?= htmlspecialchars($pelanggan['alamat_pengiriman'] ?? 'Jl. Melati Raya No. 18, Cibinong, Bogor, Jawa Barat 16911') ?>
              </span>
            </div>
          </div>

          <div style="margin-top: 4px;">
            <div class="contact-row">
              <span class="contact-row-label">Google</span>
              <div style="display: flex; align-items: center; gap: 6px; margin-top: 4px;">
                <span style="color: var(--usr-primary); font-weight: 600; font-size: 0.88rem;">Terhubung ✓</span>
              </div>
              <span style="font-size: 0.76rem; color: var(--usr-text-muted); margin-top: 2px;">
                Login dengan Google menggunakan email yang sama.
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Card: Aktivitas Saya -->
      <div class="profile-card" style="padding: 0; overflow: hidden;">
        <div style="padding: 20px 24px 14px;">
          <h3 class="profile-section-title" style="margin-bottom: 0;">Aktivitas saya</h3>
        </div>

        <div class="table-responsive">
        <table class="activity-table">
          <thead>
            <tr>
              <th style="width: 25%;">WAKTU</th>
              <th style="width: 50%;">AKTIVITAS</th>
              <th style="width: 25%;">PESANAN</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($activities as $act): ?>
              <tr>
                <td style="font-size: 0.78rem; color: var(--usr-text-muted);"><?= htmlspecialchars($act['waktu']) ?></td>
                <td style="font-weight: 500; color: var(--usr-text-main);"><?= htmlspecialchars($act['aktivitas']) ?></td>
                <td>
                  <span style="font-family: monospace; font-size: 0.78rem; background-color: var(--usr-bg-card-subtle); padding: 2px 6px; border-radius: 4px;">
                    <?= htmlspecialchars($act['no_pesanan']) ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Interactive Modal: Edit Profil -->
  <div id="editProfilModal" class="modal-overlay">
    <div class="modal-box">
      <button type="button" class="modal-close-btn" onclick="closeModal('editProfilModal')" aria-label="Tutup edit profil">✕</button>
      <div class="page-top-meta" style="margin-bottom: 4px;">PENGATURAN IDENTITAS</div>
      <h3 style="font-family: var(--usr-font-serif); font-size: 1.6rem; margin-bottom: 16px;">Edit Profil Anda</h3>

      <form action="actions.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="update_profile">

        <div style="margin-bottom: 16px; display: flex; align-items: center; gap: 14px; padding: 12px; background: var(--usr-bg-card-subtle); border: 1px solid var(--usr-border-subtle); border-radius: var(--usr-radius-sm);">
          <div id="modalAvatarPreview" class="avatar-circle" style="width: 54px; height: 54px; font-size: 1.35rem; flex-shrink: 0;">
            <?php if ($has_avatar): ?>
              <img src="<?= htmlspecialchars($avatar_rel) ?>?t=<?= @filemtime(__DIR__ . '/../assets/uploads/profil/' . $foto_profil) ?>" alt="Foto Profil">
            <?php else: ?>
              <?= htmlspecialchars($initials) ?>
            <?php endif; ?>
          </div>
          <div class="usr-flex-min0">
            <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 4px;">Foto Profil</label>
            <input type="file" name="foto_profil" id="modalAvatarInput" accept="image/jpeg,image/png,image/webp,image/gif" style="width: 100%;" onchange="previewModalAvatar(this)">
            <small style="display: block; font-size: 0.72rem; color: var(--usr-text-muted); margin-top: 3px;">Opsional. Format JPG, PNG, WEBP, atau GIF (maks 5 MB).</small>
          </div>
        </div>
        
        <div style="margin-bottom: 14px;">
          <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 4px;">Nama Lengkap</label>
          <input type="text" name="nama" class="form-control-custom" value="<?= htmlspecialchars($pelanggan['nama']) ?>" required>
        </div>

        <div style="margin-bottom: 14px;">
          <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 4px;">Username</label>
          <input type="text" name="username" class="form-control-custom" value="<?= htmlspecialchars($pelanggan['username']) ?>" required>
        </div>

        <div style="margin-bottom: 14px;">
          <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 4px;">Nomor WhatsApp</label>
          <input type="text" name="no_whatsapp" class="form-control-custom" value="<?= htmlspecialchars($pelanggan['no_whatsapp']) ?>" required>
        </div>

        <div style="margin-bottom: 14px;">
          <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 4px;">Email</label>
          <input type="email" name="email" class="form-control-custom" value="<?= htmlspecialchars($pelanggan['email']) ?>" required>
        </div>

        <div style="margin-bottom: 20px;">
          <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 4px;">Alamat Pengiriman Utama</label>
          <textarea name="alamat_pengiriman" rows="3" class="form-control-custom"><?= htmlspecialchars($pelanggan['alamat_pengiriman'] ?? '') ?></textarea>
        </div>

        <div class="usr-action-row" style="justify-content: flex-end;">
          <button type="button" class="btn-outline" onclick="closeModal('editProfilModal')">Batal</button>
          <button type="submit" class="btn-primary">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  <script>
  function previewModalAvatar(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function(e) {
      const box = document.getElementById('modalAvatarPreview');
      if (box) {
        box.innerHTML = '<img src="' + e.target.result + '" alt="Preview Foto Profil">';
      }
    };
    reader.readAsDataURL(input.files[0]);
  }
  </script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
