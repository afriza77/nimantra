/**
 * NIMANTRA STUDIO - Admin Interactive Engine
 */

document.addEventListener('DOMContentLoaded', function () {
  // 1. Mobile Sidebar Off-Canvas Drawer Controller
  const toggleBtn = document.getElementById('adminSidebarToggle');
  const closeBtn = document.getElementById('adminSidebarClose');
  const backdrop = document.getElementById('adminSidebarBackdrop');
  const sidebar = document.getElementById('adminSidebar') || document.querySelector('.admin-sidebar');

  function closeAdminSidebar() {
    if (!sidebar) return;
    sidebar.classList.remove('open');
    if (backdrop) backdrop.classList.remove('open');
    if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('no-scroll');
  }

  function openAdminSidebar() {
    if (!sidebar) return;
    sidebar.classList.add('open');
    if (backdrop) backdrop.classList.add('open');
    if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
    document.body.classList.add('no-scroll');
  }

  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      if (sidebar.classList.contains('open')) {
        closeAdminSidebar();
      } else {
        openAdminSidebar();
      }
    });

    if (closeBtn) {
      closeBtn.addEventListener('click', closeAdminSidebar);
    }

    if (backdrop) {
      backdrop.addEventListener('click', closeAdminSidebar);
    }

    sidebar.querySelectorAll('.sidebar-nav-link, .sidebar-back-link').forEach(function (link) {
      link.addEventListener('click', closeAdminSidebar);
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && sidebar.classList.contains('open')) {
        closeAdminSidebar();
        toggleBtn.focus();
      }
    });

    if (window.matchMedia) {
      const desktopMq = window.matchMedia('(min-width: 1024px)');
      const onViewportChange = function (mq) {
        if (mq.matches) closeAdminSidebar();
      };
      if (desktopMq.addEventListener) {
        desktopMq.addEventListener('change', onViewportChange);
      } else if (desktopMq.addListener) {
        desktopMq.addListener(onViewportChange);
      }
    }
  }

  // 2. Tab Navigation Support (for Pengguna & Pengaturan tabs, or Filter Pills)
  const tabButtons = document.querySelectorAll('[data-admin-tab]');
  tabButtons.forEach(btn => {
    btn.addEventListener('click', function () {
      const targetId = this.getAttribute('data-admin-tab');
      const container = this.closest('.tab-wrapper') || document;

      // Update active button
      const parentPills = this.parentElement.querySelectorAll('[data-admin-tab]');
      parentPills.forEach(p => p.classList.remove('active'));
      this.classList.add('active');

      // Update visible pane
      const panes = container.querySelectorAll('.admin-tab-pane');
      panes.forEach(pane => {
        if (pane.id === targetId) {
          pane.style.display = 'block';
        } else {
          pane.style.display = 'none';
        }
      });
    });
  });

  // 3. Client-side Table Filter for Quick Search
  const searchInputs = document.querySelectorAll('[data-table-search]');
  searchInputs.forEach(input => {
    const tableId = input.getAttribute('data-table-search');
    const table = document.getElementById(tableId);
    if (!table) return;

    input.addEventListener('input', function () {
      const query = this.value.toLowerCase().trim();
      const rows = table.querySelectorAll('tbody tr');
      rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(query) ? '' : 'none';
      });
    });
  });

  // 4. Print Functionality for Receipt
  window.printReceipt = function () {
    window.print();
  };

  // Auto-dismiss alert
  const alertBox = document.querySelector('.flash-alert');
  if (alertBox) {
    setTimeout(() => {
      alertBox.style.opacity = '0';
      alertBox.style.transition = 'opacity 0.4s';
      setTimeout(() => alertBox.remove(), 400);
    }, 4500);
  }
});
