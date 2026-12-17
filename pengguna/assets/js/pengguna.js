/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan Interactive Scripts
 */

document.addEventListener('DOMContentLoaded', function() {
  const prefersReducedMotion =
    window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // 0. Mobile Sidebar Off-Canvas Drawer Controller
  const sidebar = document.getElementById('userSidebar');
  const sidebarToggle = document.getElementById('userSidebarToggle');
  const sidebarClose = document.getElementById('userSidebarClose');
  const sidebarBackdrop = document.getElementById('userSidebarBackdrop');

  function closeUserSidebar() {
    if (!sidebar) return;
    sidebar.classList.remove('open');
    if (sidebarBackdrop) sidebarBackdrop.classList.remove('open');
    if (sidebarToggle) sidebarToggle.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('no-scroll');
  }

  function openUserSidebar() {
    if (!sidebar) return;
    sidebar.classList.add('open');
    if (sidebarBackdrop) sidebarBackdrop.classList.add('open');
    if (sidebarToggle) sidebarToggle.setAttribute('aria-expanded', 'true');
    document.body.classList.add('no-scroll');
  }

  if (sidebar && sidebarToggle) {
    sidebarToggle.addEventListener('click', function(e) {
      e.stopPropagation();
      if (sidebar.classList.contains('open')) {
        closeUserSidebar();
      } else {
        openUserSidebar();
      }
    });

    if (sidebarClose) {
      sidebarClose.addEventListener('click', closeUserSidebar);
    }

    if (sidebarBackdrop) {
      sidebarBackdrop.addEventListener('click', closeUserSidebar);
    }

    sidebar.querySelectorAll('.sidebar-nav-link, .sidebar-back-link').forEach(function(link) {
      link.addEventListener('click', closeUserSidebar);
    });

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape' && sidebar.classList.contains('open')) {
        closeUserSidebar();
        sidebarToggle.focus();
      }
    });

    if (window.matchMedia) {
      const desktopMq = window.matchMedia('(min-width: 1024px)');
      const onViewportChange = function(mq) {
        if (mq.matches) closeUserSidebar();
      };
      if (desktopMq.addEventListener) {
        desktopMq.addEventListener('change', onViewportChange);
      } else if (desktopMq.addListener) {
        desktopMq.addListener(onViewportChange);
      }
    }
  }

  // 1. Star Rating Interactive Selector
  const starContainer = document.getElementById('starRatingWrap');
  const ratingInput = document.getElementById('ratingValue');
  const ratingLabel = document.getElementById('ratingLabel');

  const ratingDescriptions = {
    1: '1 dari 5 · Kurang puas',
    2: '2 dari 5 · Cukup',
    3: '3 dari 5 · Baik',
    4: '4 dari 5 · Puas',
    5: '5 dari 5 · Sangat puas'
  };

  if (starContainer && ratingInput) {
    const stars = starContainer.querySelectorAll('svg');

    function updateStars(val) {
      stars.forEach(star => {
        const starVal = parseInt(star.getAttribute('data-value'));
        if (starVal <= val) {
          star.setAttribute('fill', '#C99A58');
          star.setAttribute('stroke', '#C99A58');
        } else {
          star.setAttribute('fill', 'none');
          star.setAttribute('stroke', '#D2C8B8');
        }
      });
      if (ratingLabel) {
        ratingLabel.textContent = ratingDescriptions[val] || (val + ' dari 5');
      }
    }

    stars.forEach(star => {
      star.addEventListener('mouseenter', function() {
        const hoverVal = parseInt(this.getAttribute('data-value'));
        updateStars(hoverVal);
      });

      star.addEventListener('click', function() {
        const selectedVal = parseInt(this.getAttribute('data-value'));
        ratingInput.value = selectedVal;
        updateStars(selectedVal);
      });
    });

    starContainer.addEventListener('mouseleave', function() {
      const currentVal = parseInt(ratingInput.value) || 5;
      updateStars(currentVal);
    });

    // Initial state
    updateStars(parseInt(ratingInput.value) || 5);
  }

  // 2. Photo Upload Trigger Preview
  const uploadBtn = document.getElementById('btnUploadPhoto');
  const photoInput = document.getElementById('photoInput');
  const photoPreviewWrap = document.getElementById('photoPreviewWrap');

  if (uploadBtn && photoInput) {
    uploadBtn.addEventListener('click', function() {
      photoInput.click();
    });

    photoInput.addEventListener('change', function() {
      if (this.files && this.files[0]) {
        const file = this.files[0];
        uploadBtn.textContent = '✓ Foto terpilih: ' + file.name;
        uploadBtn.style.borderColor = 'var(--usr-primary)';
        uploadBtn.style.color = 'var(--usr-primary)';

        if (photoPreviewWrap) {
          const reader = new FileReader();
          reader.onload = function(e) {
            photoPreviewWrap.innerHTML = '<img src="' + e.target.result + '" alt="Pratinjau foto ulasan" style="max-width: 120px; border-radius: 8px; border: 1px solid #ddd; margin-top: 10px;">';
          };
          reader.readAsDataURL(file);
        }
      }
    });
  }

  // 3. Review Tabs Filter (Belum diulas / Ulasan saya)
  const tabBelum = document.getElementById('tabBelumDiulas');
  const tabSudah = document.getElementById('tabUlasanSaya');
  const viewBelum = document.getElementById('viewBelumDiulas');
  const viewSudah = document.getElementById('viewUlasanSaya');

  if (tabBelum && tabSudah) {
    tabBelum.addEventListener('click', function() {
      tabBelum.classList.add('active');
      tabSudah.classList.remove('active');
      if (viewBelum) {
        viewBelum.style.display = 'block';
        viewBelum.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth', block: 'nearest' });
      }
      if (viewSudah) viewSudah.style.display = 'block';
    });

    tabSudah.addEventListener('click', function() {
      tabSudah.classList.add('active');
      tabBelum.classList.remove('active');
      if (viewSudah) {
        viewSudah.style.display = 'block';
        viewSudah.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth', block: 'nearest' });
      }
      if (viewBelum) viewBelum.style.display = 'block';
    });
  }

  // 4. Payment Method Selector in Checkout (scoped strictly to [data-method] buttons)
  const paymentBtns = document.querySelectorAll('.payment-method-btn[data-method]');
  const paymentInput = document.getElementById('selectedPaymentMethod');
  const paymentInfoBox = document.getElementById('paymentMethodInfoBox');

  const paymentDetails = {
    'QRIS': {
      title: 'QRIS · Bayar dari aplikasi pilihan Anda',
      desc: 'Scan QRIS dengan aplikasi bank atau dompet digital. Detail QR dan instruksi tersedia setelah pesanan dikonfirmasi.'
    },
    'DANA': {
      title: 'DANA · Dompet digital terverifikasi',
      desc: 'Lakukan transfer cepat ke akun DANA resmi studio. Nomor virtual/dompet ditampilkan setelah konfirmasi.'
    },
    'GoPay': {
      title: 'GoPay · Pembayaran instan Gojek',
      desc: 'Buka GoPay atau scan kode QR GoPay untuk verifikasi pembayaran otomatis seketika.'
    }
  };

  if (paymentBtns.length > 0) {
    paymentBtns.forEach(btn => {
      btn.addEventListener('click', function() {
        const method = this.getAttribute('data-method');
        if (!method) return;

        paymentBtns.forEach(b => {
          const btnMethod = b.getAttribute('data-method');
          b.classList.remove('selected');
          if (btnMethod) {
            b.textContent = btnMethod;
          }
        });
        this.classList.add('selected');
        this.textContent = method + ' ✓';
        if (paymentInput) paymentInput.value = method;

        if (paymentInfoBox && paymentDetails[method] && typeof window.selectPayMethod !== 'function') {
          let titleEl = document.getElementById('payMethodTitle');
          let descEl = document.getElementById('payMethodDesc');
          if (!titleEl || !descEl) {
            paymentInfoBox.textContent = '';
            titleEl = document.createElement('div');
            titleEl.className = 'payment-method-box-title';
            titleEl.id = 'payMethodTitle';
            descEl = document.createElement('div');
            descEl.className = 'payment-method-box-desc';
            descEl.id = 'payMethodDesc';
            paymentInfoBox.appendChild(titleEl);
            paymentInfoBox.appendChild(descEl);
          }
          titleEl.textContent = paymentDetails[method].title;
          descEl.textContent = paymentDetails[method].desc;
        }
      });
    });
  }

  // 5. Close active .modal-overlay / .usr-modal-overlay on backdrop click or Escape
  document.querySelectorAll('.modal-overlay, .usr-modal-overlay').forEach(function(overlay) {
    overlay.addEventListener('click', function(e) {
      if (e.target === overlay) {
        overlay.classList.remove('active');
        document.body.classList.remove('no-scroll');
      }
    });
  });

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      const activeOverlays = document.querySelectorAll('.modal-overlay.active, .usr-modal-overlay.active');
      if (activeOverlays.length > 0) {
        activeOverlays.forEach(function(overlay) {
          overlay.classList.remove('active');
        });
        if (!sidebar || !sidebar.classList.contains('open')) {
          document.body.classList.remove('no-scroll');
        }
      }
    }
  });
});

// Modal helpers (accessible from inline onclick before/after DOMContentLoaded)
window.openModal = function(id) {
  const modal = document.getElementById(id);
  if (modal) {
    modal.classList.add('active');
    document.body.classList.add('no-scroll');
  }
};

window.closeModal = function(id) {
  const modal = document.getElementById(id);
  if (modal) {
    modal.classList.remove('active');
    document.body.classList.remove('no-scroll');
  }
};
