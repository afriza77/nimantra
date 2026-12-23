/**
 * Nimantra Studio - Main JavaScript
 * Interactive behaviors, WhatsApp form integration, modal preview & accordions
 */

document.addEventListener('DOMContentLoaded', () => {
  // -------------------------------------------------------------------------
  // 1. Sticky Header scroll state (passive + guarded for pages without header)
  // -------------------------------------------------------------------------
  const siteHeader = document.querySelector('.site-header');
  if (siteHeader) {
    const syncHeaderScroll = () => {
      if (window.scrollY > 20) {
        siteHeader.classList.add('scrolled');
      } else {
        siteHeader.classList.remove('scrolled');
      }
    };
    window.addEventListener('scroll', syncHeaderScroll, { passive: true });
    syncHeaderScroll();
  }

  // -------------------------------------------------------------------------
  // 2. Mobile Menu Toggle
  // -------------------------------------------------------------------------
  const mobileToggle = document.getElementById('mobileToggle');
  const navMenu = document.getElementById('navMenu');

  const closeMobileMenu = () => {
    if (!navMenu || !mobileToggle) return;
    navMenu.classList.remove('open');
    mobileToggle.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('no-scroll');
  };

  if (mobileToggle && navMenu) {
    mobileToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = !navMenu.classList.contains('open');
      navMenu.classList.toggle('open', willOpen);
      mobileToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      document.body.classList.toggle('no-scroll', willOpen);

      // Prevent login dropdown and mobile nav drawer from overlapping on small screens
      if (willOpen) {
        const loginMenu = document.getElementById('loginDropdownMenu');
        const loginBtn = document.getElementById('btnNavMasuk');
        if (loginMenu) loginMenu.style.display = 'none';
        if (loginBtn) loginBtn.setAttribute('aria-expanded', 'false');
      }
    });

    // Close menu when clicking any nav link or mobile CTA
    navMenu.querySelectorAll('.nav-link, .nav-cta-mobile').forEach(link => {
      link.addEventListener('click', closeMobileMenu);
    });

    // Close login dropdown -> also ensure mobile menu closes so they never stack
    const loginBtn = document.getElementById('btnNavMasuk');
    if (loginBtn) {
      loginBtn.addEventListener('click', closeMobileMenu);
    }

    // Close mobile menu on outside tap/click
    document.addEventListener('click', (e) => {
      if (navMenu.classList.contains('open') && siteHeader && !siteHeader.contains(e.target)) {
        closeMobileMenu();
      }
    });

    // Close mobile menu on Escape key
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && navMenu.classList.contains('open')) {
        closeMobileMenu();
        mobileToggle.focus();
      }
    });

    // Reset drawer state when crossing desktop breakpoint (>= 1024px)
    const desktopMq = window.matchMedia('(min-width: 1024px)');
    const handleViewportChange = (mq) => {
      if (mq.matches) closeMobileMenu();
    };
    if (desktopMq.addEventListener) {
      desktopMq.addEventListener('change', handleViewportChange);
    } else if (desktopMq.addListener) {
      desktopMq.addListener(handleViewportChange);
    }
  }

  // -------------------------------------------------------------------------
  // 3. FAQ Accordion
  // -------------------------------------------------------------------------
  const faqItems = document.querySelectorAll('.faq-item');

  faqItems.forEach(item => {
    const trigger = item.querySelector('.faq-trigger');
    if (trigger) {
      trigger.addEventListener('click', () => {
        const isActive = item.classList.contains('active');

        // Close all items
        faqItems.forEach(otherItem => {
          otherItem.classList.remove('active');
          const otherTrigger = otherItem.querySelector('.faq-trigger');
          if (otherTrigger) otherTrigger.setAttribute('aria-expanded', 'false');
        });

        // Toggle current item
        if (!isActive) {
          item.classList.add('active');
          trigger.setAttribute('aria-expanded', 'true');
        }
      });
    }
  });

  // -------------------------------------------------------------------------
  // 4. Interactive Material Samples in "Kenangan yang bisa disentuh"
  // -------------------------------------------------------------------------
  const materialTags = document.querySelectorAll('.material-tag');
  const materialNotice = document.getElementById('materialNotice');

  const materialDescriptions = {
    'ivory': 'Kertas tebal 260 gsm dengan permukaan halus doff/matte yang mewah dan kokoh.',
    'linen': 'Kertas impor serat linen dengan tekstur silang alami khas fine stationery atelier.',
    'sage': 'Amplop berwarna sage green earthy dengan flap segitiga berpenutup wax seal emas.'
  };

  materialTags.forEach(tag => {
    tag.addEventListener('click', () => {
      materialTags.forEach(t => t.classList.remove('active'));
      tag.classList.add('active');

      const matType = tag.getAttribute('data-material');
      if (materialNotice && materialDescriptions[matType]) {
        materialNotice.textContent = materialDescriptions[matType];
        materialNotice.style.opacity = '0';
        setTimeout(() => {
          materialNotice.style.opacity = '1';
        }, 80);
      }
    });
  });

  // -------------------------------------------------------------------------
  // 5. Select Package & Scroll to Form (event delegation for live catalog)
  // -------------------------------------------------------------------------
  const serviceSelect = document.getElementById('consultService');
  const consultSection = document.getElementById('konsultasi');
  const nameInput = document.getElementById('clientName');

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.btn-select-package');
    if (!btn) return;
    e.preventDefault();
    const packageName = btn.getAttribute('data-package');

    if (serviceSelect && packageName) {
      const hasOption = Array.from(serviceSelect.options).some(opt => opt.value === packageName);
      if (!hasOption) {
        const opt = document.createElement('option');
        opt.value = packageName;
        opt.textContent = packageName;
        serviceSelect.appendChild(opt);
      }
      serviceSelect.value = packageName;
    }

    if (consultSection) {
      const reducedMotion =
        window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      consultSection.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth' });
      setTimeout(() => {
        if (nameInput) nameInput.focus();
      }, reducedMotion ? 50 : 600);
    }
  });

  // -------------------------------------------------------------------------
  // 6. WhatsApp Consultation Form Handler
  // -------------------------------------------------------------------------
  const consultForm = document.getElementById('consultForm');
  const studioWhatsAppNumber = '6281928719607';

  if (consultForm) {
    consultForm.addEventListener('submit', (e) => {
      e.preventDefault();

      const name = document.getElementById('clientName').value.trim();
      const phone = document.getElementById('clientPhone').value.trim();
      const service = document.getElementById('consultService').value;
      const message = document.getElementById('clientMessage').value.trim();

      if (!name) {
        alert('Mohon masukkan nama lengkap Anda.');
        document.getElementById('clientName').focus();
        return;
      }

      // Build friendly WhatsApp message
      const text = 
`*Halo Nimantra Studio,*
Saya tertarik untuk berdiskusi mengenai undangan untuk momen istimewa kami.

*Rincian Konsultasi:*
• *Nama:* ${name}
• *Nomor WhatsApp:* +62 ${phone || '-'}
• *Layanan / Paket:* ${service}
• *Cerita / Pertanyaan:*
${message || 'Ingin menanyakan detail paket, kustomisasi desain, dan jadwal pengerjaan.'}

Terima kasih, mohon informasinya.`;

      const encodedText = encodeURIComponent(text);
      const waUrl = `https://wa.me/${studioWhatsAppNumber}?text=${encodedText}`;

      // Open WhatsApp in new tab
      window.open(waUrl, '_blank');
    });
  }

  // -------------------------------------------------------------------------
  // 7. Interactive Invitation Preview Modal
  // -------------------------------------------------------------------------
  const previewModal = document.getElementById('previewModal');
  const modalClose = document.getElementById('modalClose');
  const previewButtons = document.querySelectorAll('.btn-preview-invitation');

  const modalTitle = document.getElementById('modalTitle');
  const modalBadge = document.getElementById('modalBadge');
  const modalThemeName = document.getElementById('modalThemeName');
  const modalCoverImg = document.getElementById('modalCoverImg');
  const modalPhoneEyebrow = previewModal ? previewModal.querySelector('.phone-screen .badge-mini') : null;
  const modalPhoneDate = previewModal ? previewModal.querySelector('.phone-screen .date-mini') : null;
  const modalPhoneLocation = modalCoverImg ? modalCoverImg.nextElementSibling : null;
  const defaultPhoneEyebrow = modalPhoneEyebrow ? modalPhoneEyebrow.textContent : 'THE WEDDING OF';
  const defaultPhoneDate = modalPhoneDate ? modalPhoneDate.textContent : '20 Desember 2026';
  const defaultPhoneLocation = modalPhoneLocation ? modalPhoneLocation.textContent : 'Gedung Puri Begawan, Kota Bogor';
  const musicStatus = document.getElementById('musicStatus');
  const btnToggleMusic = document.getElementById('btnToggleMusic');

  const catalogDetails = {
    'sage-reverie': {
      title: 'Sage Reverie',
      badge: 'WEBSITE UNDANGAN',
      couple: 'Nadia & Farhan',
      date: '20 Desember 2026 · Gedung Puri Begawan, Bogor',
      img: 'assets/img/cat_sage_reverie.jpg',
      bgAudioNote: 'Memutar instrumen piano romantis "A Thousand Years"'
    },
    'ivory-letter': {
      title: 'Ivory Letter',
      badge: 'DESAIN GRAFIS UNDANGAN',
      couple: 'Nadia & Farhan',
      date: '20 Desember 2026 · Gedung Puri Begawan, Bogor',
      img: 'assets/img/cat_ivory_letter.jpg',
      bgAudioNote: 'Format PDF Interaktif & Video 1080p HD'
    },
    'petal-motion': {
      title: 'Petal Motion',
      badge: 'VIDEO UNDANGAN SIMPLE',
      couple: 'Nadia & Farhan',
      date: '20 Desember 2026 · Gedung Puri Begawan, Bogor',
      img: 'assets/img/cat_petal_motion.jpg',
      bgAudioNote: 'Animasi transisi kelopak bunga & tipografi halus'
    },
    'olive-vow': {
      title: 'Olive Vow',
      badge: 'CETAK PREMIUM',
      couple: 'Nadia & Farhan',
      date: '20 Desember 2026 · Gedung Puri Begawan, Bogor',
      img: 'assets/img/cat_olive_vow.jpg',
      bgAudioNote: 'Hardcover Linen, Hotprint Gold Foil & Amplop Sage'
    },
    'kirana-paper': {
      title: 'Kirana Paper',
      badge: 'CETAK BIASA',
      couple: 'Nadia & Farhan',
      date: '20 Desember 2026 · Gedung Puri Begawan, Bogor',
      img: 'assets/img/cat_kirana_paper.jpg',
      bgAudioNote: 'Ivory 260 gsm dengan finishing rapi doff'
    },
    'garden-serenade': {
      title: 'Garden Serenade',
      badge: 'WEBSITE UNDANGAN',
      couple: 'Nadia & Farhan',
      date: '20 Desember 2026 · Gedung Puri Begawan, Bogor',
      img: 'assets/img/cat_garden_serenade.jpg',
      bgAudioNote: 'Tema dedaunan botanical eucalyptus & galeri foto'
    }
  };

  let isMusicPlaying = false;
  let currentAudioUrl = '';
  let currentAudioNote = '';
  const previewAudio = typeof Audio !== 'undefined' ? new Audio() : null;

  const resetMusicUI = (statusText) => {
    isMusicPlaying = false;
    if (btnToggleMusic) btnToggleMusic.textContent = '▶ Putar Musik';
    if (musicStatus && typeof statusText === 'string') {
      musicStatus.textContent = statusText;
    }
  };

  if (previewAudio) {
    previewAudio.addEventListener('ended', () => {
      resetMusicUI(currentAudioNote || 'Musik selesai diputar');
    });
    previewAudio.addEventListener('error', () => {
      if (isMusicPlaying) {
        resetMusicUI('File audio preview tidak tersedia atau gagal dimuat.');
      }
    });
  }

  if (btnToggleMusic) {
    btnToggleMusic.addEventListener('click', () => {
      if (!currentAudioUrl || !previewAudio) {
        resetMusicUI('Audio preview belum tersedia untuk desain ini.');
        return;
      }

      if (!isMusicPlaying) {
        if (previewAudio.src !== currentAudioUrl) {
          previewAudio.src = currentAudioUrl;
        }
        const playPromise = previewAudio.play();
        if (playPromise && typeof playPromise.then === 'function') {
          playPromise
            .then(() => {
              isMusicPlaying = true;
              btnToggleMusic.textContent = '⏸ Jeda Musik';
              if (musicStatus) musicStatus.textContent = '♪ Sedang memutar audio preview';
            })
            .catch(() => {
              resetMusicUI('Audio preview gagal diputar di perangkat ini.');
            });
        } else {
          isMusicPlaying = true;
          btnToggleMusic.textContent = '⏸ Jeda Musik';
          if (musicStatus) musicStatus.textContent = '♪ Sedang memutar audio preview';
        }
      } else {
        previewAudio.pause();
        resetMusicUI('Musik dijeda');
      }
    });
  }

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.btn-preview-invitation');
    if (!btn || !previewModal) return;
    e.preventDefault();
    const themeKey = btn.getAttribute('data-theme') || 'sage-reverie';
    const fallback = catalogDetails[themeKey] || catalogDetails['sage-reverie'];
    const data = {
      title: btn.getAttribute('data-title') || fallback.title,
      badge: btn.getAttribute('data-badge') || fallback.badge,
      couple: fallback.couple,
      img: btn.getAttribute('data-img') || fallback.img,
      sound: btn.getAttribute('data-sound') || '',
      bgAudioNote: btn.getAttribute('data-note') || fallback.bgAudioNote
    };

    const isNimantraProfile = String(data.title || '').trim().toLowerCase() === 'nimantra' || String(themeKey || '').trim().toLowerCase() === 'nimantra';
    if (modalThemeName) modalThemeName.textContent = data.title;
    if (modalBadge) modalBadge.textContent = data.badge;
    if (modalPhoneEyebrow) modalPhoneEyebrow.textContent = isNimantraProfile ? 'THE GROUP OF' : defaultPhoneEyebrow;
    if (modalTitle) modalTitle.textContent = isNimantraProfile ? 'NIMANTRA' : data.couple;
    if (modalPhoneDate) modalPhoneDate.textContent = isNimantraProfile ? 'Together in One Vision And Mission' : defaultPhoneDate;
    if (modalPhoneLocation) modalPhoneLocation.textContent = isNimantraProfile ? 'SMKN 1 GUNUNG PUTRI , Kab.Bogor' : defaultPhoneLocation;
    if (modalCoverImg) {
      modalCoverImg.onerror = () => {
        modalCoverImg.onerror = null;
        modalCoverImg.src = 'assets/img/cat_sage_reverie.jpg';
      };
      modalCoverImg.src = data.img;
    }

    currentAudioNote = isNimantraProfile ? 'Tumbuh Bersama, Sukses Bersama.' : data.bgAudioNote;
    if (musicStatus) musicStatus.textContent = currentAudioNote;

    if (previewAudio) {
      previewAudio.pause();
      previewAudio.currentTime = 0;
    }
    currentAudioUrl = data.sound ? new URL(data.sound, window.location.href).href : '';
    resetMusicUI();

    const modalCta = previewModal.querySelector('.modal-body > a.btn-primary');
    if (modalCta) {
      const href = modalCta.getAttribute('href') || '';
      if (href.includes('wa.me/')) {
        const waMsg = `Halo Nimantra Studio, saya ingin pesan desain "${data.title}" (${data.badge}).`;
        modalCta.href = `https://wa.me/${studioWhatsAppNumber}?text=${encodeURIComponent(waMsg)}`;
      } else if (serviceSelect) {
        const pkgLabel = `${data.badge} - ${data.title}`;
        modalCta.onclick = () => {
          closeModal();
          const hasOption = Array.from(serviceSelect.options).some(opt => opt.value === pkgLabel);
          if (!hasOption) {
            const opt = document.createElement('option');
            opt.value = pkgLabel;
            opt.textContent = pkgLabel;
            serviceSelect.appendChild(opt);
          }
          serviceSelect.value = pkgLabel;
        };
      }
    }

    previewModal.classList.add('open');
    document.body.classList.add('no-scroll');
  });

  const closeModal = () => {
    if (previewModal) {
      previewModal.classList.remove('open');
      document.body.classList.remove('no-scroll');
      if (previewAudio) {
        previewAudio.pause();
        previewAudio.currentTime = 0;
      }
      resetMusicUI();
    }
  };

  if (modalClose) modalClose.addEventListener('click', closeModal);
  if (previewModal) {
    previewModal.addEventListener('click', (e) => {
      if (e.target === previewModal) closeModal();
    });
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && previewModal && previewModal.classList.contains('open')) {
      closeModal();
    }
  });

  // -------------------------------------------------------------------------
  // 8. Bind password visibility toggle buttons without inline onclick
  // -------------------------------------------------------------------------
  const toggleButtons = document.querySelectorAll('.btn-toggle-pw');
  toggleButtons.forEach(btn => {
    if (!btn.getAttribute('onclick')) {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        window.togglePassword(btn);
      });
    }
  });
});

// -------------------------------------------------------------------------
// 8b. Global Password Visibility Toggle (available before DOMContentLoaded)
// -------------------------------------------------------------------------
window.togglePassword = function (btn) {
  if (!btn) return;
  const fieldWrap = btn.closest('.password-field-wrap');
  if (!fieldWrap) return;

  const input = fieldWrap.querySelector('input');
  const eyeOpen = btn.querySelector('.eye-open');
  const eyeClosed = btn.querySelector('.eye-closed');
  if (!input) return;

  if (input.type === 'password') {
    input.type = 'text';
    if (eyeOpen) eyeOpen.style.display = 'none';
    if (eyeClosed) eyeClosed.style.display = 'block';
    btn.setAttribute('aria-label', 'Sembunyikan password');
    btn.setAttribute('title', 'Sembunyikan password');
  } else {
    input.type = 'password';
    if (eyeOpen) eyeOpen.style.display = 'block';
    if (eyeClosed) eyeClosed.style.display = 'none';
    btn.setAttribute('aria-label', 'Tampilkan password');
    btn.setAttribute('title', 'Tampilkan password');
  }
};

// -------------------------------------------------------------------------
// 9. Role Selection Dropdown & Modal (Pengguna, Editor, Admin)
// -------------------------------------------------------------------------
window.toggleLoginDropdown = function(e) {
  if (e) {
    e.stopPropagation();
    e.preventDefault();
  }
  const menu = document.getElementById('loginDropdownMenu');
  const btn = document.getElementById('btnNavMasuk');
  if (menu) {
    const isShown = menu.style.display === 'block';
    menu.style.display = isShown ? 'none' : 'block';
    if (btn) btn.setAttribute('aria-expanded', !isShown ? 'true' : 'false');
  }
};

window.openLoginRoleModal = function() {
  const modal = document.getElementById('loginRoleModal');
  if (modal) {
    const navMenu = document.getElementById('navMenu');
    const mobileToggle = document.getElementById('mobileToggle');
    if (navMenu && navMenu.classList.contains('open')) {
      navMenu.classList.remove('open');
      if (mobileToggle) mobileToggle.setAttribute('aria-expanded', 'false');
    }
    modal.style.display = 'flex';
    modal.style.opacity = '1';
    modal.classList.add('open');
    document.body.classList.add('no-scroll');
  } else {
    window.location.href = 'masuk.html';
  }
};

window.closeLoginRoleModal = function() {
  const modal = document.getElementById('loginRoleModal');
  if (modal) {
    const wasOpen = modal.classList.contains('open') || modal.style.display === 'flex';
    modal.style.display = 'none';
    modal.classList.remove('open');
    if (wasOpen) {
      document.body.classList.remove('no-scroll');
    }
  }
};

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    const modal = document.getElementById('loginRoleModal');
    if (modal && (modal.classList.contains('open') || modal.style.display === 'flex')) {
      window.closeLoginRoleModal();
    }
    const menu = document.getElementById('loginDropdownMenu');
    const btn = document.getElementById('btnNavMasuk');
    if (menu && menu.style.display === 'block') {
      menu.style.display = 'none';
      if (btn) btn.setAttribute('aria-expanded', 'false');
    }
  }
});

document.addEventListener('click', (e) => {
  const modal = document.getElementById('loginRoleModal');
  if (modal && e.target === modal) {
    window.closeLoginRoleModal();
  }
  const menu = document.getElementById('loginDropdownMenu');
  const btn = document.getElementById('btnNavMasuk');
  if (menu && menu.style.display === 'block') {
    if (!menu.contains(e.target) && (!btn || !btn.contains(e.target))) {
      menu.style.display = 'none';
      if (btn) btn.setAttribute('aria-expanded', 'false');
    }
  }
});

