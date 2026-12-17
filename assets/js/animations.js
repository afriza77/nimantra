/**
 * Nimantra Studio - Smooth Scroll (Lenis) & Scroll Word Reveal (GSAP + ScrollTrigger)
 * Additive enhancement only; leaves existing layout and interactions intact.
 * Ensures graceful degradation if JS libraries fail, on touch/coarse devices, or reduced motion.
 */
(function () {
  'use strict';

  var lenisInstance = null;
  var lenisTickerFn = null;
  var lenisScrollHandler = null;
  var anchorListenerBound = false;

  function isReducedMotion() {
    return Boolean(
      window.matchMedia &&
      window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
  }

  function canUseDesktopHover() {
    return Boolean(
      window.matchMedia &&
      window.matchMedia('(hover: hover) and (pointer: fine)').matches
    );
  }

  function shouldUseLenis() {
    if (isReducedMotion()) return false;
    if (!window.matchMedia) return false;
    // Enable Lenis strictly on desktop >= 1025px with a fine mouse pointer;
    // touchscreens, coarse pointers, and viewports <= 1024px use native OS scroll momentum.
    return window.matchMedia('(min-width: 1025px) and (hover: hover) and (pointer: fine)').matches;
  }

  function getHeaderScrollOffset() {
    var header = document.querySelector('.site-header');
    if (!header) return 16;
    var rect = header.getBoundingClientRect();
    var h = Math.ceil(rect.height || 0);
    return h > 0 ? h + 12 : 16;
  }

  function bindAnchorScrollHandler() {
    if (anchorListenerBound) return;
    anchorListenerBound = true;

    document.addEventListener('click', function (e) {
      if (e.defaultPrevented) return;
      var link = e.target && e.target.closest ? e.target.closest('a[href^="#"]') : null;
      if (!link) return;
      if (
        link.classList.contains('btn-preview-invitation') ||
        link.classList.contains('btn-select-package')
      ) {
        return;
      }

      var hash = link.getAttribute('href');
      if (!hash || hash.length <= 1) return;

      var targetId;
      try {
        targetId = decodeURIComponent(hash.slice(1));
      } catch (_) {
        targetId = hash.slice(1);
      }
      var targetEl = document.getElementById(targetId);
      if (!targetEl) return;

      e.preventDefault();
      var offset = getHeaderScrollOffset();

      if (lenisInstance) {
        lenisInstance.scrollTo(targetEl, { offset: -offset });
        return;
      }

      var targetTop = targetEl.getBoundingClientRect().top + (window.pageYOffset || document.documentElement.scrollTop || 0) - offset;
      window.scrollTo({
        top: Math.max(0, targetTop),
        behavior: isReducedMotion() ? 'auto' : 'smooth'
      });
    });
  }

  function destroyLenis(hasGsap) {
    if (!lenisInstance) return;
    if (lenisScrollHandler && typeof lenisInstance.off === 'function') {
      lenisInstance.off('scroll', lenisScrollHandler);
    }
    if (hasGsap && lenisTickerFn && window.gsap && window.gsap.ticker) {
      window.gsap.ticker.remove(lenisTickerFn);
    }
    if (typeof lenisInstance.destroy === 'function') {
      lenisInstance.destroy();
    }
    lenisInstance = null;
    lenisTickerFn = null;
    lenisScrollHandler = null;
    window.__nimantraLenis = null;

    if (typeof window.ScrollTrigger !== 'undefined') {
      window.ScrollTrigger.refresh();
    }
  }

  function initLenis(hasGsap, hasScrollTrigger) {
    if (lenisInstance || typeof window.Lenis !== 'function' || !shouldUseLenis()) {
      return lenisInstance;
    }

    var lenis = new window.Lenis({
      duration: 1.15,
      easing: function (t) {
        return Math.min(1, 1.001 - Math.pow(2, -10 * t));
      },
      smoothWheel: true,
      wheelMultiplier: 1,
      touchMultiplier: 1.5,
      prevent: function () {
        return (
          document.body.classList.contains('no-scroll') ||
          document.body.style.overflow === 'hidden'
        );
      }
    });

    lenisInstance = lenis;
    window.__nimantraLenis = lenis;

    if (hasScrollTrigger) {
      lenisScrollHandler = window.ScrollTrigger.update;
      lenis.on('scroll', lenisScrollHandler);
    }

    if (hasGsap) {
      lenisTickerFn = function (time) {
        if (lenisInstance) {
          lenisInstance.raf(time * 1000);
        }
      };
      window.gsap.ticker.add(lenisTickerFn);
      window.gsap.ticker.lagSmoothing(0);
    } else {
      var raf = function (time) {
        if (!lenisInstance) return;
        lenisInstance.raf(time);
        window.requestAnimationFrame(raf);
      };
      window.requestAnimationFrame(raf);
    }

    return lenis;
  }

  function bindLenisMediaSync(hasGsap, hasScrollTrigger) {
    if (!window.matchMedia) return;

    var desktopMq = window.matchMedia('(min-width: 1025px) and (hover: hover) and (pointer: fine)');
    var reducedMq = window.matchMedia('(prefers-reduced-motion: reduce)');

    var sync = function () {
      if (shouldUseLenis()) {
        initLenis(hasGsap, hasScrollTrigger);
      } else {
        destroyLenis(hasGsap);
      }
    };

    if (desktopMq.addEventListener) {
      desktopMq.addEventListener('change', sync);
    } else if (desktopMq.addListener) {
      desktopMq.addListener(sync);
    }

    if (reducedMq.addEventListener) {
      reducedMq.addEventListener('change', sync);
    } else if (reducedMq.addListener) {
      reducedMq.addListener(sync);
    }
  }

  function splitNodeIntoWords(node, wordElements) {
    var children = Array.prototype.slice.call(node.childNodes);

    children.forEach(function (child) {
      if (child.nodeType === Node.TEXT_NODE) {
        var text = child.nodeValue;
        if (!text || !text.trim()) return;

        var parts = text.split(/(\s+)/);
        var frag = document.createDocumentFragment();

        parts.forEach(function (part) {
          if (!part) return;
          if (/^\s+$/.test(part)) {
            frag.appendChild(document.createTextNode(part));
          } else {
            var mask = document.createElement('span');
            mask.className = 'gsap-word-mask';
            mask.setAttribute('aria-hidden', 'true');

            var word = document.createElement('span');
            word.className = 'gsap-word';
            word.textContent = part;

            mask.appendChild(word);
            frag.appendChild(mask);
            wordElements.push(word);
          }
        });

        node.replaceChild(frag, child);
      } else if (child.nodeType === Node.ELEMENT_NODE) {
        var tag = child.tagName;
        if (tag === 'BR' || tag === 'SVG' || tag === 'IMG') return;
        splitNodeIntoWords(child, wordElements);
      }
    });
  }

  function initWordReveal() {
    if (typeof window.gsap === 'undefined' || typeof window.ScrollTrigger === 'undefined') {
      return;
    }

    if (isReducedMotion()) return;

    var gsap = window.gsap;
    var ScrollTrigger = window.ScrollTrigger;
    gsap.registerPlugin(ScrollTrigger);

    var titles = document.querySelectorAll('.hero-title, .section-title');
    if (!titles.length) return;

    var trackedHeadings = [];

    function forceRevealHeading(heading, words) {
      if (!heading || heading.dataset.gsapRevealed === '1') return;
      heading.dataset.gsapRevealed = '1';
      gsap.to(words, {
        yPercent: 0,
        opacity: 1,
        duration: 0.55,
        ease: 'power3.out',
        stagger: 0.04,
        overwrite: 'auto',
        clearProps: 'transform,opacity,willChange'
      });
    }

    titles.forEach(function (heading) {
      if (heading.dataset.gsapSplit === '1') return;
      if (
        heading.id === 'modalThemeName' ||
        heading.closest('.modal-overlay') ||
        heading.closest('#loginRoleModal')
      ) {
        return;
      }

      var rawText = (heading.textContent || '').replace(/\s+/g, ' ').trim();
      if (!rawText) return;

      var words = [];
      splitNodeIntoWords(heading, words);
      if (!words.length) return;

      heading.dataset.gsapSplit = '1';
      if (!heading.getAttribute('aria-label')) {
        heading.setAttribute('aria-label', rawText);
      }

      gsap.set(words, { yPercent: 110, opacity: 0 });
      gsap.to(words, {
        yPercent: 0,
        opacity: 1,
        duration: 0.75,
        ease: 'power3.out',
        stagger: 0.065,
        clearProps: 'transform,opacity,willChange',
        onComplete: function () {
          heading.dataset.gsapRevealed = '1';
        },
        scrollTrigger: {
          trigger: heading,
          start: 'top 90%',
          once: true,
          onEnter: function () {
            heading.dataset.gsapRevealed = '1';
          }
        }
      });

      trackedHeadings.push({ el: heading, words: words });
    });

    // Safety fallback so headings never stay hidden if ScrollTrigger misses on mobile resize/fast scroll
    if ('IntersectionObserver' in window && trackedHeadings.length) {
      var headingObserver = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          for (var i = 0; i < trackedHeadings.length; i++) {
            if (trackedHeadings[i].el === entry.target) {
              var item = trackedHeadings[i];
              window.setTimeout(function () {
                forceRevealHeading(item.el, item.words);
              }, 260);
              headingObserver.unobserve(entry.target);
              break;
            }
          }
        });
      }, { threshold: 0.05 });

      trackedHeadings.forEach(function (item) {
        headingObserver.observe(item.el);
      });
    }

    if (document.fonts && document.fonts.ready) {
      document.fonts.ready.then(function () {
        ScrollTrigger.refresh();
      });
    }

    window.addEventListener('load', function () {
      ScrollTrigger.refresh();
    });
  }

  function initMotionCards() {
    var reduced = isReducedMotion();
    var hasMotion = typeof window.Motion !== 'undefined';

    if (!hasMotion || reduced) {
      window.animateMotionCardsEntrance = function (elements) {
        if (!elements || !elements.length) return;
        Array.prototype.forEach.call(elements, function (el) {
          el.style.opacity = '';
          el.style.transform = '';
          el.style.willChange = 'auto';
        });
      };
      return;
    }

    var Motion = window.Motion;
    var animate = Motion.animate;
    var inView = Motion.inView;
    var hover = Motion.hover;

    if (typeof animate !== 'function') {
      return;
    }

    function ensureVisible(card) {
      card.dataset.motionRevealed = '1';
      card.style.opacity = '1';
      card.style.transform = '';
      card.style.willChange = 'auto';
    }

    function revealCards(cards) {
      cards.forEach(function (card, index) {
        if (card.dataset.motionRevealed === '1') return;
        card.dataset.motionRevealed = '1';

        var delay = index * 0.08;
        var fallbackMs = Math.round((0.65 + delay) * 1000) + 350;
        var safetyTimer = window.setTimeout(function () {
          ensureVisible(card);
        }, fallbackMs);

        try {
          animate(
            card,
            { opacity: [0, 1], y: [28, 0], scale: [0.98, 1] },
            {
              duration: 0.65,
              delay: delay,
              ease: [0.22, 1, 0.36, 1]
            }
          ).then(function () {
            window.clearTimeout(safetyTimer);
            card.style.opacity = '';
            card.style.transform = '';
            card.style.willChange = 'auto';
          }, function () {
            window.clearTimeout(safetyTimer);
            ensureVisible(card);
          });
        } catch (_) {
          window.clearTimeout(safetyTimer);
          ensureVisible(card);
        }
      });
    }

    // Selector for all showcase / catalog card grids
    var gridSelectors = '.catalog-grid, .two-ways-grid, .pricing-grid, .portfolio-grid, .product-cards-grid-3';
    var grids = document.querySelectorAll(gridSelectors);

    grids.forEach(function (grid) {
      var cards = Array.prototype.slice.call(
        grid.querySelectorAll('.catalog-card, .card-way, .pricing-card, .portfolio-card, .product-card')
      );
      if (!cards.length) return;

      var rect = grid.getBoundingClientRect();
      var alreadyNearViewport = rect.top < (window.innerHeight || 800) * 0.95;

      // Keep elements visible immediately if above/already past viewport, or if inView isn't ready
      if (alreadyNearViewport || typeof inView !== 'function') {
        revealCards(cards);
        return;
      }

      // Set initial styles only when guarded by both inView and IntersectionObserver fallbacks
      cards.forEach(function (card) {
        if (!card.dataset.motionInit) {
          card.dataset.motionInit = '1';
          card.style.opacity = '0';
          card.style.transform = 'translateY(28px) scale(0.98)';
          card.style.willChange = 'transform, opacity';
        }
      });

      var triggerReveal = function () {
        revealCards(cards);
      };

      inView(grid, triggerReveal, { amount: 0.05 });

      if ('IntersectionObserver' in window) {
        var gridIo = new IntersectionObserver(function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting || entry.boundingClientRect.top < window.innerHeight) {
              triggerReveal();
              gridIo.disconnect();
            }
          });
        }, { threshold: 0.02 });
        gridIo.observe(grid);
      } else {
        window.setTimeout(triggerReveal, 1600);
      }
    });

    // Interactive Hover ONLY on devices with fine pointer & hover capability
    if (canUseDesktopHover() && typeof hover === 'function') {
      var hoverTargets = document.querySelectorAll(
        '.catalog-card, .card-way, .portfolio-card, .product-card'
      );

      hoverTargets.forEach(function (card) {
        if (card.dataset.motionHoverBound) return;
        card.dataset.motionHoverBound = '1';

        var thumbImg = card.querySelector(
          '.catalog-card-image img, .portfolio-thumb img, .product-card-thumb img, .card-way-thumb img'
        );

        hover(card, function () {
          card.style.willChange = 'transform';
          animate(
            card,
            { y: -7, scale: 1.01 },
            { duration: 0.35, ease: [0.25, 1, 0.5, 1] }
          );

          if (thumbImg) {
            thumbImg.style.willChange = 'transform';
            animate(
              thumbImg,
              { scale: 1.05 },
              { duration: 0.45, ease: [0.25, 1, 0.5, 1] }
            );
          }

          return function () {
            animate(
              card,
              { y: 0, scale: 1 },
              { duration: 0.3, ease: [0.25, 1, 0.5, 1] }
            ).then(function () {
              card.style.willChange = 'auto';
            });

            if (thumbImg) {
              animate(
                thumbImg,
                { scale: 1 },
                { duration: 0.35, ease: [0.25, 1, 0.5, 1] }
              ).then(function () {
                thumbImg.style.willChange = 'auto';
              });
            }
          };
        });
      });
    }

    // Expose dynamic helper for filter transitions on catalog pages & live portfolio
    window.animateMotionCardsEntrance = function (elements) {
      if (!elements || !elements.length) return;
      var els = Array.prototype.slice.call(elements);
      els.forEach(function (el, idx) {
        el.dataset.motionRevealed = '1';
        var delay = idx * 0.05;
        var safety = window.setTimeout(function () {
          el.style.opacity = '';
          el.style.transform = '';
          el.style.willChange = 'auto';
        }, Math.round((0.45 + delay) * 1000) + 300);

        try {
          animate(
            el,
            { opacity: [0, 1], y: [18, 0], scale: [0.98, 1] },
            {
              duration: 0.45,
              delay: delay,
              ease: [0.22, 1, 0.36, 1]
            }
          ).then(function () {
            window.clearTimeout(safety);
            el.style.opacity = '';
            el.style.transform = '';
            el.style.willChange = 'auto';
          }, function () {
            window.clearTimeout(safety);
            el.style.opacity = '';
            el.style.transform = '';
            el.style.willChange = 'auto';
          });
        } catch (_) {
          window.clearTimeout(safety);
          el.style.opacity = '';
          el.style.transform = '';
          el.style.willChange = 'auto';
        }
      });
    };
  }

  function bootstrap() {
    var hasGsap = typeof window.gsap !== 'undefined';
    var hasScrollTrigger = hasGsap && typeof window.ScrollTrigger !== 'undefined';

    try {
      bindAnchorScrollHandler();
      initLenis(hasGsap, hasScrollTrigger);
      bindLenisMediaSync(hasGsap, hasScrollTrigger);
    } catch (err) {
      if (window.console && console.warn) {
        console.warn('Lenis init skipped:', err);
      }
    }

    try {
      initWordReveal();
    } catch (err) {
      if (window.console && console.warn) {
        console.warn('GSAP word reveal skipped:', err);
      }
    }

    try {
      initMotionCards();
    } catch (err) {
      if (window.console && console.warn) {
        console.warn('Motion cards init skipped:', err);
      }
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootstrap);
  } else {
    bootstrap();
  }
})();
