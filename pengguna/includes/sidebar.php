<?php
/**
 * NIMANTRA STUDIO - User / Pelanggan Sidebar Component
 * Matching Mockup Sidebar (05, 08, 11, 16) + Mobile Off-Canvas Drawer
 */
$pelanggan = $_SESSION['pelanggan_user'] ?? [];
$user_display_name = $_SESSION['nama'] ?? ($pelanggan['nama'] ?? 'Pelanggan');
$user_display_title = $pelanggan['title'] ?? 'RUANG PENGGUNA';

$active_page = $current_page ?? 'dashboard';
?>
<!-- Mobile Topbar (< 1024px) -->
<header class="user-mobile-topbar">
  <a href="index.php" class="user-mobile-brand">
    <img src="../assets/img/logo_nimantra_baru.png" alt="Nimantra Studio" class="user-mobile-brand-img" width="32" height="32">
    <span class="user-mobile-brand-text">
      <span class="user-mobile-brand-title">nimantra studio</span>
      <span class="user-mobile-brand-sub"><?= htmlspecialchars($user_display_title) ?></span>
    </span>
  </a>
  <button type="button" id="userSidebarToggle" class="user-mobile-toggle" aria-label="Buka menu navigasi" aria-controls="userSidebar" aria-expanded="false">
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <line x1="3" y1="6" x2="21" y2="6"></line>
      <line x1="3" y1="12" x2="21" y2="12"></line>
      <line x1="3" y1="18" x2="21" y2="18"></line>
    </svg>
  </button>
</header>

<div id="userSidebarBackdrop" class="user-sidebar-backdrop" aria-hidden="true"></div>

<aside id="userSidebar" class="user-sidebar" aria-label="Navigasi Ruang Pengguna">
  <!-- Brand Logo matching Official Studio Identity -->
  <div class="sidebar-top-row">
    <a href="index.php" class="sidebar-brand">
      <img src="../assets/img/logo_nimantra_baru.png" alt="Nimantra Studio Logo" class="sidebar-brand-img">
      <div class="sidebar-brand-text">
        <span class="sidebar-brand-title">nimantra studio</span>
        <span class="sidebar-brand-sub">WEDDING & EVENT STATIONERY</span>
      </div>
    </a>
    <button type="button" id="userSidebarClose" class="sidebar-close-btn" aria-label="Tutup menu navigasi">✕</button>
  </div>

  <!-- User / Pelanggan Badge -->
  <div class="sidebar-user">
    <a href="profil.php" class="sidebar-user-name">
      <span><?= htmlspecialchars($user_display_name) ?></span>
      <span class="arrow-icon">▾</span>
    </a>
    <div class="sidebar-user-role"><?= htmlspecialchars($user_display_title) ?></div>
  </div>

  <!-- Navigation Menu -->
  <nav class="sidebar-nav">
    <a href="index.php" class="sidebar-nav-link <?= ($active_page === 'dashboard') ? 'active' : '' ?>">
      <span class="sidebar-nav-dot"></span>
      <span>Dashboard</span>
    </a>
    <a href="profil.php" class="sidebar-nav-link <?= ($active_page === 'profil') ? 'active' : '' ?>">
      <span class="sidebar-nav-dot"></span>
      <span>Profil saya</span>
    </a>
    <a href="katalog.php" class="sidebar-nav-link <?= ($active_page === 'katalog') ? 'active' : '' ?>">
      <span class="sidebar-nav-dot"></span>
      <span>Katalog undangan</span>
    </a>
    <a href="pesanan.php" class="sidebar-nav-link <?= ($active_page === 'pesanan') ? 'active' : '' ?>">
      <span class="sidebar-nav-dot"></span>
      <span>Pesanan saya</span>
    </a>
    <a href="transaksi.php" class="sidebar-nav-link <?= ($active_page === 'transaksi') ? 'active' : '' ?>">
      <span class="sidebar-nav-dot"></span>
      <span>Riwayat transaksi</span>
    </a>
    <a href="ulasan.php" class="sidebar-nav-link <?= ($active_page === 'ulasan') ? 'active' : '' ?>">
      <span class="sidebar-nav-dot"></span>
      <span>Ulasan & rating</span>
    </a>
    <a href="pengaturan.php" class="sidebar-nav-link <?= ($active_page === 'pengaturan') ? 'active' : '' ?>">
      <span class="sidebar-nav-dot"></span>
      <span>Pengaturan akun</span>
    </a>
  </nav>

  <!-- Sidebar Footer Support -->
  <div class="sidebar-footer">
    <div class="studio-help">
      <div class="studio-help-title">Bantuan studio</div>
      <div class="studio-help-text">
        WhatsApp <a href="https://wa.me/6281928719607" target="_blank" rel="noopener noreferrer" class="studio-help-wa">081928719607</a><br>
        08.00-17.00 WIB
      </div>
    </div>
    <div class="sidebar-footer-actions">
      <a href="../index.html" class="sidebar-back-link">
        <span>←</span> Kembali ke website
      </a>
      <a href="../logout.php?role=pengguna" class="sidebar-logout-link" onclick="return confirm('Apakah Anda yakin ingin keluar dari akun Anda?');">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
          <polyline points="16 17 21 12 16 7"></polyline>
          <line x1="21" y1="12" x2="9" y2="12"></line>
        </svg>
        <span>Keluar (Logout)</span>
      </a>
    </div>
  </div>
</aside>
