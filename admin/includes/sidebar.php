<?php
// Admin Sidebar Component
$user = $_SESSION['admin_user'] ?? [
    'nama' => 'Alya Salsabila',
    'title' => 'RUANG ADMIN'
];
?>
<!-- Mobile Topbar (< 1024px) -->
<header class="admin-mobile-topbar no-print">
  <a href="index.php" class="admin-mobile-brand">
    <img src="../assets/img/logo_nimantra_baru.png" alt="Nimantra Studio" class="admin-mobile-brand-img" width="32" height="32">
    <span class="admin-mobile-brand-text">
      <span class="admin-mobile-brand-title">nimantra studio</span>
      <span class="admin-mobile-brand-sub"><?= htmlspecialchars($user['title'] ?? 'RUANG ADMIN') ?></span>
    </span>
  </a>
  <button type="button" id="adminSidebarToggle" class="admin-mobile-toggle" aria-label="Buka menu admin" aria-controls="adminSidebar" aria-expanded="false">
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <line x1="3" y1="6" x2="21" y2="6"></line>
      <line x1="3" y1="12" x2="21" y2="12"></line>
      <line x1="3" y1="18" x2="21" y2="18"></line>
    </svg>
  </button>
</header>

<div id="adminSidebarBackdrop" class="admin-sidebar-backdrop no-print" aria-hidden="true"></div>

<aside id="adminSidebar" class="admin-sidebar no-print" aria-label="Navigasi Ruang Admin">
  <!-- Brand Logo matching Front-End official logo -->
  <div class="sidebar-top-row">
    <a href="index.php" class="sidebar-brand">
      <img src="../assets/img/logo_nimantra_baru.png" alt="Nimantra Studio Logo" class="sidebar-brand-img">
      <div class="sidebar-brand-text">
        <span class="sidebar-brand-title">nimantra studio</span>
        <span class="sidebar-brand-sub">WEDDING & EVENT STATIONERY</span>
      </div>
    </a>
    <button type="button" id="adminSidebarClose" class="sidebar-close-btn" aria-label="Tutup menu admin">✕</button>
  </div>

  <!-- User / Admin Badge -->
  <div class="sidebar-user">
    <a href="pengguna.php?tab=akun" class="sidebar-user-name">
      <span><?= htmlspecialchars($user['nama']) ?></span>
      <span class="arrow-icon">▾</span>
    </a>
    <div class="sidebar-user-role"><?= htmlspecialchars($user['title'] ?? 'RUANG ADMIN') ?></div>
  </div>

  <!-- Navigation Menu -->
  <nav class="sidebar-nav">
    <a href="index.php" class="sidebar-nav-link <?= ($current_page === 'dashboard') ? 'active' : '' ?>">
      <span class="sidebar-nav-dot"></span>
      <span>Dashboard</span>
    </a>
    <a href="pesanan.php" class="sidebar-nav-link <?= ($current_page === 'pesanan') ? 'active' : '' ?>">
      <span class="sidebar-nav-dot"></span>
      <span>Semua pesanan</span>
    </a>
    <a href="katalog.php" class="sidebar-nav-link <?= ($current_page === 'katalog') ? 'active' : '' ?>">
      <span class="sidebar-nav-dot"></span>
      <span>Katalog & paket</span>
    </a>
    <a href="laporan.php" class="sidebar-nav-link <?= ($current_page === 'laporan') ? 'active' : '' ?>">
      <span class="sidebar-nav-dot"></span>
      <span>Laporan penjualan</span>
    </a>
    <a href="transaksi.php" class="sidebar-nav-link <?= ($current_page === 'transaksi') ? 'active' : '' ?>">
      <span class="sidebar-nav-dot"></span>
      <span>Transaksi & struk</span>
    </a>
    <a href="pengguna.php" class="sidebar-nav-link <?= ($current_page === 'pengguna') ? 'active' : '' ?>">
      <span class="sidebar-nav-dot"></span>
      <span>Pengguna & pengaturan</span>
    </a>
    <a href="../index.html" class="sidebar-nav-link" target="_blank" rel="noopener noreferrer" style="margin-top: 10px; border-top: 1px dashed var(--adm-border-subtle); padding-top: 10px;">
      <span class="sidebar-nav-dot" style="background-color: var(--adm-primary);"></span>
      <span>Lihat Website (Landing Page) ↗</span>
    </a>
    <a href="../katalog.html" class="sidebar-nav-link" target="_blank" rel="noopener noreferrer">
      <span class="sidebar-nav-dot" style="background-color: #8C6D46;"></span>
      <span>Katalog Publik ↗</span>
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
      <a href="../logout.php?role=admin" class="sidebar-logout-link" onclick="return confirm('Apakah Anda yakin ingin keluar dari akun Admin?');">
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
