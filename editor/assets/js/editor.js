/**
 * NIMANTRA STUDIO - RUANG EDITOR JAVASCRIPT
 * Mobile off-canvas drawer, real-time workspace preview, device toggling, live task filter, and version control
 */

document.addEventListener('DOMContentLoaded', function () {
  // 0. Mobile Sidebar Off-Canvas Drawer Controller
  const sidebar = document.getElementById('editorSidebar') || document.querySelector('.editor-sidebar');
  const sidebarToggle = document.getElementById('editorSidebarToggle');
  const sidebarClose = document.getElementById('editorSidebarClose');
  const sidebarBackdrop = document.getElementById('editorSidebarBackdrop');

  function closeEditorSidebar() {
    if (!sidebar) return;
    sidebar.classList.remove('open');
    if (sidebarBackdrop) sidebarBackdrop.classList.remove('open');
    if (sidebarToggle) sidebarToggle.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('no-scroll');
  }

  function openEditorSidebar() {
    if (!sidebar) return;
    sidebar.classList.add('open');
    if (sidebarBackdrop) sidebarBackdrop.classList.add('open');
    if (sidebarToggle) sidebarToggle.setAttribute('aria-expanded', 'true');
    document.body.classList.add('no-scroll');
  }

  if (sidebar && sidebarToggle) {
    sidebarToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      if (sidebar.classList.contains('open')) {
        closeEditorSidebar();
      } else {
        openEditorSidebar();
      }
    });

    if (sidebarClose) {
      sidebarClose.addEventListener('click', closeEditorSidebar);
    }

    if (sidebarBackdrop) {
      sidebarBackdrop.addEventListener('click', closeEditorSidebar);
    }

    sidebar.querySelectorAll('.sidebar-nav-link, .sidebar-back-link').forEach(function (link) {
      link.addEventListener('click', closeEditorSidebar);
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && sidebar.classList.contains('open')) {
        closeEditorSidebar();
        sidebarToggle.focus();
      }
    });

    if (window.matchMedia) {
      const desktopMq = window.matchMedia('(min-width: 1024px)');
      const onViewportChange = function (mq) {
        if (mq.matches) closeEditorSidebar();
      };
      if (desktopMq.addEventListener) {
        desktopMq.addEventListener('change', onViewportChange);
      } else if (desktopMq.addListener) {
        desktopMq.addListener(onViewportChange);
      }
    }
  }

  // Initialize Toast System
  const toastEl = document.createElement('div');
  toastEl.className = 'editor-toast';
  toastEl.id = 'editorToast';
  document.body.appendChild(toastEl);

  window.showToast = function (message, duration = 3000) {
    toastEl.textContent = message;
    toastEl.classList.add('show');
    setTimeout(() => {
      toastEl.classList.remove('show');
    }, duration);
  };

  // =========================================================================
  // 1. WORKSPACE LIVE INTERACTIVE PREVIEW (Mockup 21)
  // =========================================================================
  const inputMempelai = document.getElementById('inputMempelai');
  const inputTanggal = document.getElementById('inputTanggal');
  const inputLokasi = document.getElementById('inputLokasi');
  const inputJam = document.getElementById('inputJam');
  const previewNames = document.getElementById('previewNames');
  const previewDate = document.getElementById('previewDate');
  const previewVenue = document.getElementById('previewVenue');

  if (inputMempelai && previewNames) {
    inputMempelai.addEventListener('input', function () {
      previewNames.textContent = this.value.trim() || 'Nadia & Farhan';
    });
  }

  if (inputTanggal && previewDate) {
    inputTanggal.addEventListener('input', function () {
      previewDate.textContent = this.value.trim() || '20 DESEMBER 2026';
    });
  }

  if (inputLokasi && previewVenue) {
    const updateVenue = () => {
      const loc = inputLokasi ? inputLokasi.value.trim() : 'Lokasi acara';
      const time = inputJam ? inputJam.value.trim() : '';
      previewVenue.textContent = time ? `${loc || 'Lokasi acara'} · ${time}` : (loc || 'Lokasi acara');
    };
    inputLokasi.addEventListener('input', updateVenue);
    if (inputJam) inputJam.addEventListener('input', updateVenue);
  }

  // Color Swatches (click + keyboard Enter/Space)
  const swatches = document.querySelectorAll('.color-swatch-circle');
  const hiddenWarnaInput = document.getElementById('inputEditorWarnaTema');
  swatches.forEach(swatch => {
    const activateSwatch = function () {
      swatches.forEach(s => {
        s.classList.remove('selected');
        s.setAttribute('aria-pressed', 'false');
      });
      swatch.classList.add('selected');
      swatch.setAttribute('aria-pressed', 'true');
      const chosenColor = swatch.getAttribute('data-color');
      if (hiddenWarnaInput) {
        hiddenWarnaInput.value = chosenColor;
      }
      if (previewNames) {
        previewNames.style.color = chosenColor;
      }
      const openBtn = document.querySelector('.invitation-open-btn');
      if (openBtn) {
        openBtn.style.backgroundColor = chosenColor;
      }
      showToast('Warna tema diperbarui: ' + chosenColor);
    };
    swatch.addEventListener('click', activateSwatch);
    swatch.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        activateSwatch();
      }
    });
  });

  // Device Switcher (Ponsel / Desktop) & Zoom Controller
  const phoneFrame = document.getElementById('phoneMockupFrame');
  const previewStage = phoneFrame ? phoneFrame.closest('.workspace-preview-stage') : null;
  const btnPonsel = document.getElementById('btnDevicePonsel');
  const btnDesktop = document.getElementById('btnDeviceDesktop');
  const zoomBtn = document.getElementById('zoomController');
  let currentZoom = 80;

  function applyWorkspaceZoom() {
    if (!phoneFrame) return;
    const scale = currentZoom / 100;
    phoneFrame.style.transform = `scale(${scale})`;

    if (scale > 1) {
      const extraH = Math.max(0, Math.round(phoneFrame.offsetHeight * (scale - 1)));
      phoneFrame.style.marginBottom = extraH + 'px';
      const stageInnerW = previewStage ? Math.max(0, previewStage.clientWidth - 24) : 0;
      const scaledW = phoneFrame.offsetWidth * scale;
      if (previewStage && scaledW > stageInnerW) {
        phoneFrame.style.transformOrigin = 'top left';
        phoneFrame.style.marginLeft = '0';
        phoneFrame.style.marginRight = Math.max(0, Math.round(scaledW - phoneFrame.offsetWidth)) + 'px';
      } else {
        phoneFrame.style.transformOrigin = 'top center';
        phoneFrame.style.marginLeft = 'auto';
        phoneFrame.style.marginRight = 'auto';
      }
    } else {
      phoneFrame.style.transformOrigin = 'top center';
      phoneFrame.style.marginBottom = '';
      phoneFrame.style.marginLeft = 'auto';
      phoneFrame.style.marginRight = 'auto';
    }
  }

  if (phoneFrame && btnPonsel && btnDesktop) {
    btnPonsel.addEventListener('click', function () {
      btnPonsel.classList.add('active');
      btnDesktop.classList.remove('active');
      phoneFrame.classList.remove('desktop-mode');
      window.requestAnimationFrame(applyWorkspaceZoom);
    });

    btnDesktop.addEventListener('click', function () {
      btnDesktop.classList.add('active');
      btnPonsel.classList.remove('active');
      phoneFrame.classList.add('desktop-mode');
      window.requestAnimationFrame(applyWorkspaceZoom);
    });
  }

  if (zoomBtn && phoneFrame) {
    zoomBtn.addEventListener('click', function () {
      if (currentZoom === 80) currentZoom = 100;
      else if (currentZoom === 100) currentZoom = 120;
      else currentZoom = 80;

      zoomBtn.textContent = `• Zoom ${currentZoom}%`;
      applyWorkspaceZoom();
    });

    window.addEventListener('resize', function () {
      if (currentZoom > 100) applyWorkspaceZoom();
    });
  }

  // Workspace Tabs (Isi / Gaya / Terbit)
  const workspaceTabs = document.querySelectorAll('button.workspace-tab-btn');
  workspaceTabs.forEach(tab => {
    tab.addEventListener('click', function () {
      workspaceTabs.forEach(t => t.classList.remove('active'));
      this.classList.add('active');
      showToast(`Tab berpindah ke: ${this.textContent}`);
    });
  });

  // Action Buttons in Workspace
  const btnSaveDraft = document.getElementById('btnSaveDraft');
  const editorContentForm = document.getElementById('editorContentForm');
  if (btnSaveDraft) {
    btnSaveDraft.addEventListener('click', function (e) {
      e.preventDefault();
      if (editorContentForm) {
        editorContentForm.submit();
      } else {
        showToast('✓ Draft berhasil disimpan (Tersimpan ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ')');
      }
    });
  }

  const btnSendReview = document.getElementById('btnSendReview');
  if (btnSendReview) {
    btnSendReview.addEventListener('click', function (e) {
      e.preventDefault();
      const couple = inputMempelai ? inputMempelai.value.trim() : 'pelanggan';
      if (confirm('Kirim draft ini ke pelanggan untuk ditinjau & disetujui?')) {
        showToast('✓ Draft revisi berhasil dikirim ke pelanggan ' + couple + '!');
      }
    });
  }

  const btnUndo = document.getElementById('btnUndo');
  if (btnUndo) {
    btnUndo.addEventListener('click', function (e) {
      e.preventDefault();
      if (inputMempelai) inputMempelai.value = inputMempelai.defaultValue;
      if (inputTanggal) inputTanggal.value = inputTanggal.defaultValue;
      if (inputLokasi) inputLokasi.value = inputLokasi.defaultValue;
      if (inputJam) inputJam.value = inputJam.defaultValue;
      if (previewNames) previewNames.textContent = (inputMempelai?.defaultValue || '').trim() || 'Mempelai';
      if (previewDate) previewDate.textContent = ((inputTanggal?.defaultValue || '').trim() || '-').toUpperCase();
      if (previewVenue) {
        const loc = (inputLokasi?.defaultValue || '').trim() || 'Lokasi acara';
        const tm = (inputJam?.defaultValue || '').trim();
        previewVenue.textContent = tm ? `${loc} · ${tm}` : loc;
      }
      showToast('↶ Perubahan berhasil di-undo ke versi tersimpan.');
    });
  }

  // Version History Modal
  const btnVersionHistory = document.getElementById('btnVersionHistory');
  const versionModal = document.getElementById('versionHistoryModal');
  const btnCloseVersionModal = document.getElementById('btnCloseVersionModal');

  if (btnVersionHistory && versionModal) {
    btnVersionHistory.addEventListener('click', function (e) {
      e.preventDefault();
      versionModal.classList.add('active');
      document.body.classList.add('no-scroll');
    });
  }

  if (btnCloseVersionModal && versionModal) {
    btnCloseVersionModal.addEventListener('click', function () {
      versionModal.classList.remove('active');
      document.body.classList.remove('no-scroll');
    });
  }

  if (versionModal) {
    versionModal.addEventListener('click', function (e) {
      if (e.target === versionModal) {
        versionModal.classList.remove('active');
        document.body.classList.remove('no-scroll');
      }
    });
  }

  // =========================================================================
  // 2. PESANAN DITUGASKAN LIVE FILTER & SEARCH (Mockup 19)
  // =========================================================================
  const searchInput = document.getElementById('taskSearchInput');
  const typeFilter = document.getElementById('taskTypeSelect');
  const taskRows = document.querySelectorAll('.task-table-row');
  const taskPills = document.querySelectorAll('.nav-pill-item');

  function filterTasks() {
    const q = searchInput ? searchInput.value.toLowerCase().trim() : '';
    const selectedType = typeFilter ? typeFilter.value.toLowerCase() : '';

    let activeTab = 'semua';
    taskPills.forEach(p => {
      if (p.classList.contains('active')) {
        activeTab = p.getAttribute('data-tab') || 'semua';
      }
    });

    let visibleCount = 0;

    taskRows.forEach(row => {
      const text = row.textContent.toLowerCase();
      const tabCategory = row.getAttribute('data-category') || '';
      const prodType = row.getAttribute('data-type') || '';

      const matchesSearch = !q || text.includes(q);
      const matchesTab = (activeTab === 'semua') || (tabCategory === activeTab);
      const matchesType = !selectedType || (prodType === selectedType);

      if (matchesSearch && matchesTab && matchesType) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });

    const countIndicator = document.getElementById('taskCountIndicator');
    if (countIndicator) {
      countIndicator.textContent = `Menampilkan ${visibleCount} dari ${taskRows.length} tugas · Semua ID berawalan NMT-2026.`;
    }
  }

  if (searchInput) {
    searchInput.addEventListener('input', filterTasks);
  }

  if (typeFilter) {
    typeFilter.addEventListener('change', filterTasks);
  }

  if (taskPills) {
    taskPills.forEach(pill => {
      pill.addEventListener('click', function (e) {
        if (!this.getAttribute('href') || this.getAttribute('href') === '#') {
          e.preventDefault();
          taskPills.forEach(p => p.classList.remove('active'));
          this.classList.add('active');
          filterTasks();
        }
      });
    });
  }

  // Proof Modal Overlay & Escape close (revisi.php / workspace.php)
  const proofModal = document.getElementById('proofModal');
  if (proofModal) {
    proofModal.addEventListener('click', (e) => {
      if (e.target === proofModal) {
        proofModal.classList.remove('active');
        document.body.classList.remove('no-scroll');
      }
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.editor-modal-overlay.active').forEach(function (modal) {
        modal.classList.remove('active');
      });
      document.body.classList.remove('no-scroll');
    }
  });

  // Draft File Dropzone (revisi.php)
  const dropzone = document.getElementById('draftDropzone');
  if (dropzone) {
    dropzone.addEventListener('dragover', (e) => {
      e.preventDefault();
      dropzone.style.borderColor = '#384A38';
      dropzone.style.backgroundColor = '#EEF4ED';
    });
    dropzone.addEventListener('dragleave', () => {
      dropzone.style.borderColor = '#D5CEBF';
      dropzone.style.backgroundColor = '#FCFAF6';
    });
    dropzone.addEventListener('drop', (e) => {
      e.preventDefault();
      dropzone.style.borderColor = '#D5CEBF';
      dropzone.style.backgroundColor = '#FCFAF6';
      if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
        const file = e.dataTransfer.files[0];
        showToast('✓ File draft diterima: ' + file.name);
      }
    });
  }

  // =========================================================================
  // 3. CHECKLIST INTERACTIVITY & PER-PAGE LOCAL PERSISTENCE
  // =========================================================================
  const pageName = window.location.pathname.split('/').pop().replace('.php', '') || 'index';
  const checkboxes = document.querySelectorAll('.checklist-label input[type="checkbox"]');
  checkboxes.forEach((cb, index) => {
    const storageKey = 'editor_check_' + pageName + '_' + index;
    const saved = localStorage.getItem(storageKey);
    if (saved !== null) {
      cb.checked = (saved === '1');
    }
    cb.addEventListener('change', function () {
      localStorage.setItem(storageKey, this.checked ? '1' : '0');
    });
  });
});
