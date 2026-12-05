import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { initLandingShowcases } from './landing-showcase';

gsap.registerPlugin(ScrollTrigger);

// Biarkan scroll restoration & navigasi anchor tetap alami — jangan paksa pindah ke atas.
// Reveal berbasis ScrollTrigger di-refresh saat load (lihat bawah) sehingga posisinya akurat.

(() => {
  'use strict';

  document.documentElement.classList.add('js');

  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

  let lightboxSuppress = false;

  /* Header compact on scroll */
  function initHeader() {
    const header = $('[data-header]');
    if (!header) return;
    const update = () => header.setAttribute('data-compact', String(window.scrollY > 8));
    update();
    window.addEventListener('scroll', update, { passive: true });
  }

  /* Catalog filter over server-rendered cards */
  function initCatalog() {
    const grid = $('[data-package-grid]');
    const countEl = $('[data-result-count]');
    const emptyEl = $('[data-empty]');
    const resetBtn = $('[data-reset]');
    const searchInput = $('[data-search]');
    const filterGroup = $('[data-filter-group]');
    if (!grid) return;

    const state = { q: '', game: '' };

    const readStateFromUrl = () => {
      const params = new URLSearchParams(window.location.search);
      state.q = params.get('q') || '';
      state.game = params.get('game') || '';
    };
    const writeStateToUrl = () => {
      const params = new URLSearchParams();
      if (state.q) params.set('q', state.q);
      if (state.game) params.set('game', state.game);
      const qs = params.toString();
      const url = window.location.pathname + (qs ? '?' + qs : '') + '#katalog';
      window.history.replaceState(null, '', url);
    };

    const render = () => {
      const keyword = state.q.trim().toLowerCase();
      let visible = 0;
      // Hitung dari DOM terkini (mendukung load-more / kartu yang ditambahkan sesudah init).
      const cards = $$('.pkg', grid);
      cards.forEach((card) => {
        const haystack = (card.dataset.haystack || '').toLowerCase();
        const gameIds = (card.dataset.games || '').split(' ').filter(Boolean);
        const matchQ = !keyword || haystack.includes(keyword);
        const matchGame = !state.game || gameIds.includes(state.game);
        const show = matchQ && matchGame;
        card.hidden = !show;
        if (show) visible += 1;
      });

      if (countEl) {
        countEl.innerHTML = '';
        const s = document.createElement('strong');
        s.textContent = String(visible);
        countEl.appendChild(s);
        const isId = document.documentElement.lang === 'id';
        const countText = isId
          ? (visible === 1 ? ' paket ditemukan' : ' paket ditemukan')
          : (visible === 1 ? ' package found' : ' packages found');
        countEl.appendChild(document.createTextNode(countText));
      }
      if (emptyEl) emptyEl.setAttribute('data-visible', String(visible === 0));
      if (resetBtn) resetBtn.setAttribute('data-visible', String(Boolean(state.q.trim() || state.game)));

      // Mode swipe hanya saat lebih dari satu paket terlihat (CSS membatasinya ke mobile).
      grid.classList.toggle('package-grid--swipe', visible > 1);
      // Filter berubah → kembalikan posisi scroll daftar ke awal, tanpa menggeser halaman.
      grid.scrollLeft = 0;
      // Tata letak berubah (kartu disembunyikan/ditampilkan) → ukur ulang posisi trigger reveal.
      ScrollTrigger.refresh();
    };

    const syncChips = () => {
      if (!filterGroup) return;
      $$('[data-game-filter]', filterGroup).forEach((chip) => {
        chip.setAttribute('aria-pressed', String(chip.dataset.gameFilter === state.game));
      });
    };

    readStateFromUrl();

    if (searchInput) {
      searchInput.value = state.q;
      let timer = null;
      searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
          state.q = searchInput.value;
          writeStateToUrl();
          render();
        }, 200);
      });
    }

    if (filterGroup) {
      filterGroup.addEventListener('click', (event) => {
        const chip = event.target.closest('[data-game-filter]');
        if (!chip) return;
        state.game = state.game === chip.dataset.gameFilter ? '' : chip.dataset.gameFilter;
        syncChips();
        writeStateToUrl();
        render();
      });
    }

    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        state.q = '';
        state.game = '';
        if (searchInput) searchInput.value = '';
        syncChips();
        writeStateToUrl();
        render();
        if (searchInput) searchInput.focus();
      });
    }

    // Fokus keyboard: bawa kartu ke area terlihat jika sebagian terpotong (mode swipe).
    grid.addEventListener('focusin', (event) => {
      if (!grid.classList.contains('package-grid--swipe')) return;
      const card = event.target.closest('.pkg');
      if (!card) return;
      const cr = card.getBoundingClientRect();
      const gr = grid.getBoundingClientRect();
      if (cr.left < gr.left - 1 || cr.right > gr.right + 1) {
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        card.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: reduce ? 'auto' : 'smooth' });
      }
    });

    syncChips();
    render();
  }

  /* FAQ accordion */
  function initFaq() {
    $$('[data-faq] .faq__item').forEach((item) => {
      const btn = $('.faq__question', item);
      if (!btn) return;
      btn.addEventListener('click', () => {
        const isOpen = item.getAttribute('data-open') === 'true';
        $$('[data-faq] .faq__item[data-open="true"]').forEach((openItem) => {
          openItem.setAttribute('data-open', 'false');
          const openBtn = $('.faq__question', openItem);
          if (openBtn) openBtn.setAttribute('aria-expanded', 'false');
        });
        if (!isOpen) {
          item.setAttribute('data-open', 'true');
          btn.setAttribute('aria-expanded', 'true');
        }
      });
    });
  }

  /* Active nav on scroll */
  function initActiveNav() {
    const links = $$('.nav__link[href^="#"]');
    const sections = links
      .map((link) => {
        const section = $(link.getAttribute('href'));
        return section ? { link, section } : null;
      })
      .filter(Boolean);
    if (!sections.length) return;
    const update = () => {
      let current = sections[0];
      sections.forEach((entry) => {
        if (entry.section.getBoundingClientRect().top <= window.innerHeight * 0.35) current = entry;
      });
      sections.forEach((entry) => {
        entry.link.setAttribute('aria-current', entry === current ? 'true' : 'false');
      });
    };
    update();
    window.addEventListener('scroll', update, { passive: true });
  }

  /* Native dialogs (open / close) */
  function initDialogs() {
    document.addEventListener('click', (event) => {
      const openBtn = event.target.closest('[data-open-dialog]');
      if (openBtn) {
        const dialog = document.getElementById(openBtn.getAttribute('data-open-dialog'));
        if (dialog && typeof dialog.showModal === 'function') dialog.showModal();
        return;
      }
      const closeBtn = event.target.closest('[data-close-dialog]');
      if (closeBtn) {
        const dialog = closeBtn.closest('dialog');
        if (dialog) dialog.close();
      }
    });

    const anchor = $('#checkout-error-anchor');
    if (anchor) {
      const id = anchor.getAttribute('data-dialog');
      const dialog = id ? document.getElementById(id) : null;
      if (dialog && typeof dialog.showModal === 'function') dialog.showModal();
    }
  }

  /* Show/hide password or license key inside the auth dialog */
  function initToggles() {
    $$('[data-auth-toggle]').forEach((btn) => {
      const input = document.getElementById(btn.dataset.authToggle);
      if (!input) return;
      btn.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-pressed', String(show));
        const isId = document.documentElement.lang === 'id';
        btn.setAttribute('aria-label', show ? (isId ? 'Sembunyikan' : 'Hide') : (isId ? 'Tampilkan' : 'Show'));
      });
    });
  }

  /* In-page authentication panels (member / admin) inside a single dialog */
  function initAuth() {
    const dialog = $('#auth-dialog');
    if (!dialog) return;
    const panels = $$('[data-auth-panel]', dialog);

    const showPanel = (name) => {
      panels.forEach((panel) => {
        const active = panel.dataset.authPanel === name;
        panel.hidden = !active;
        if (active) panel.setAttribute('data-active', '');
        else panel.removeAttribute('data-active');
      });
    };

    const focusInitial = () => {
      if (window.matchMedia('(pointer: fine)').matches) {
        const input = $('[data-auth-autofocus]:not([disabled])', dialog);
        if (input) input.focus();
      }
    };

    const openAuth = (panel) => {
      showPanel(panel || 'member');
      if (typeof dialog.showModal === 'function') dialog.showModal();
      focusInitial();
    };

    document.addEventListener('click', (event) => {
      const openBtn = event.target.closest('[data-open-auth]');
      if (openBtn) {
        openAuth(openBtn.getAttribute('data-open-auth'));
        return;
      }
      const switcher = event.target.closest('[data-auth-switch]');
      if (switcher) {
        showPanel(switcher.getAttribute('data-auth-switch'));
        focusInitial();
        return;
      }
      const goCatalog = event.target.closest('[data-auth-goto-catalog]');
      if (goCatalog) {
        if (dialog.open) dialog.close();
        const section = document.getElementById('katalog');
        if (section) section.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });

    const anchor = $('#auth-error-anchor');
    if (anchor && anchor.getAttribute('data-open-auth')) {
      openAuth(anchor.getAttribute('data-open-auth'));
    }
  }

  /* Reveal-on-scroll (GSAP ScrollTrigger) — muncul sekali saat masuk viewport lalu tetap terlihat */
  function initReveal() {
    const items = $$('[data-reveal]');
    if (!items.length) return;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    items.forEach((el) => {
      if (reduce) {
        // Reduced-motion: konten langsung tampil, tanpa animasi penyembunyian.
        gsap.set(el, { clearProps: 'all' });
        return;
      }

      const dir = el.getAttribute('data-reveal') || 'up';
      let from = { opacity: 0, y: 16 };
      if (dir === 'down') from = { opacity: 0, y: -12 };
      if (dir === 'left') from = { opacity: 0, x: -20 };
      if (dir === 'right') from = { opacity: 0, x: 20 };
      if (dir === 'scale') from = { opacity: 0, scale: 0.96 };

      const parent = el.parentElement;
      let idx = 0;
      if (parent) {
        const sibs = Array.prototype.filter.call(parent.children, (n) => n.nodeType === 1);
        idx = sibs.indexOf(el);
      }
      const delay = Math.min(idx * 0.08, 0.4);

      gsap.from(el, {
        ...from,
        duration: 0.95,
        delay,
        ease: 'power3.out',
        scrollTrigger: {
          trigger: el,
          start: 'top 90%',
          toggleActions: 'play none none none',
        },
      });
    });

    // Safety net: reveal elemen yang sudah melampaui viewport (di atas layar) agar tak tertinggal
    // tersembunyi saat halaman dimuat di tengah scroll. Elemen di bawah fold menunggu trigger-nya.
    window.addEventListener(
      'load',
      () => {
        items.forEach((el) => {
          const r = el.getBoundingClientRect();
          if (r.bottom <= 0 && parseFloat(getComputedStyle(el).opacity) < 1) {
            gsap.set(el, { opacity: 1, x: 0, y: 0, scale: 1 });
          }
        });
      },
      { once: true }
    );
  }

  /* Kinetic typography — hero: judul muncul per kata (fade + naik singkat, sekali), lalu desc/CTA menyusul */
  function initKineticTypography() {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const touch = window.matchMedia('(pointer: coarse)').matches;
    const hero = $('.hero');
    const title = $('.hero__title', hero);
    const lines = title ? $$('.hero__line', title) : [];

    if (title && !title.dataset.kinetic) {
      title.dataset.kinetic = 'done';

      if (reduce) {
        gsap.set(title, { clearProps: 'all' });
      } else {
        const original = lines.map((l) => l.textContent.trim()).join(' ');
        if (original) title.setAttribute('aria-label', original);

        lines.forEach((line) => {
          const words = line.textContent.trim().split(/\s+/).filter(Boolean);
          if (!words.length) return;
          line.innerHTML = '';
          words.forEach((w) => {
            const mask = document.createElement('span');
            mask.className = 'motion-word-mask';
            const word = document.createElement('span');
            word.className = 'motion-word';
            word.textContent = w;
            mask.appendChild(word);
            line.appendChild(mask);
            line.appendChild(document.createTextNode(' '));
          });
        });

        const chunks = $$('.motion-word', title);
        const entry = gsap.timeline({ delay: 0.1 });

        // Judul: per kata, fade + naik singkat (total ±600–900ms).
        entry.to(chunks, {
          yPercent: 0,
          opacity: 1,
          duration: 0.5,
          ease: 'power3.out',
          stagger: 0.05,
        });

        // Deskripsi & CTA menyusul dengan jeda singkat.
        const follow = ['.hero__desc', '.hero__cta', '.hero__note']
          .map((s) => $(s, hero))
          .filter(Boolean);
        entry.to(follow, {
          y: 0,
          opacity: 1,
          duration: 0.45,
          ease: 'power3.out',
          stagger: 0.06,
        }, '+=0.12');

        gsap.set(chunks, { yPercent: 120, opacity: 0 });
        gsap.set(follow, { y: 14, opacity: 0 });
      }

      // Parallax sangat ringan — hanya non-sentuh & non-reduced-motion (keterbacaan terjaga).
      if (hero && !reduce && !touch) {
        const content = $('.hero__content', hero);
        if (content) {
          gsap.to(content, {
            y: -28,
            ease: 'none',
            scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: true },
          });
        }
        const mediaImg = $('.hero__media-img', hero);
        if (mediaImg) {
          gsap.to(mediaImg, {
            yPercent: 8,
            ease: 'none',
            scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: true },
          });
        }
      }
    }

    const track = $('.hero-marquee__track');
    if (track && !reduce && hero) {
      gsap.to(track, {
        xPercent: -20,
        ease: 'none',
        scrollTrigger: {
          trigger: hero,
          start: 'top top',
          end: 'bottom top',
          scrub: 1,
        },
      });
    }
  }

  /* Motion text — judul section dibelah per kata (muncul sekali saat masuk viewport, tetap terlihat) */
  function initMotionText() {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const heads = $$('[data-motion-text]');
    if (!heads.length) return;

    heads.forEach((heading) => {
      if (reduce) {
        gsap.set(heading, { clearProps: 'all' });
        return;
      }
      const words = heading.textContent.trim().split(/\s+/).filter(Boolean);
      if (!words.length) return;
      heading.setAttribute('aria-label', heading.textContent.trim());
      heading.innerHTML = '';
      words.forEach((w) => {
        const mask = document.createElement('span');
        mask.className = 'motion-word-mask';
        const word = document.createElement('span');
        word.className = 'motion-word';
        word.textContent = w;
        mask.appendChild(word);
        heading.appendChild(mask);
        heading.appendChild(document.createTextNode(' '));
      });

      const chunks = $$('.motion-word', heading);
      gsap.from(chunks, {
        yPercent: 100,
        opacity: 0,
        duration: 0.95,
        ease: 'power3.out',
        stagger: 0.06,
        scrollTrigger: {
          trigger: heading,
          start: 'top 88%',
          end: 'bottom 12%',
          toggleActions: 'play reverse play reverse',
        },
      });
    });
  }

  /* Reveal grup — kartu/figur tampil berurutan saat masuk viewport (katalog, showcase, langkah).
     Initial state diterapkan SEKARANG pada elemen yang berhasil diinisialisasi (bukan saat trigger),
     sehingga kartu di bawah lipatan tersembunyi & siap reveal — tidak muncul lebih dulu.
     Pakai ScrollTrigger.batch: satu trigger per item (bukan satu wrapper panjang), sehingga hanya
     item yang mendekati viewport yang tampil, per baris/batch kecil. Setelah reveal, trigger
     di-kill agar elemen tetap terlihat (sekali, tidak memudar). */
  function initRevealGroup() {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const groups = $$('[data-reveal-group]');
    if (!groups.length) return;

    groups.forEach((group) => {
      const items = $$('[data-reveal-item]', group);
      if (!items.length) return;

      if (reduce) {
        items.forEach((el) => gsap.set(el, { clearProps: 'all' }));
        return;
      }

      // Initial state: sembunyikan + posisikan di bawah, hanya utk elemen terinisialisasi.
      // (Tidak ada CSS global; aman bila JS gagal → konten tetap terlihat.)
      gsap.set(items, { autoAlpha: 0, y: 28 });

      // Trigger per item → animasikan saat masuk/keluar viewport (atas & bawah).
      ScrollTrigger.batch(items, {
        start: 'top 88%',
        end: 'bottom 12%',
        onEnter: (els) => {
          gsap.to(els, {
            autoAlpha: 1,
            y: 0,
            duration: 0.9,
            ease: 'power3.out',
            stagger: 0.1,
            overwrite: true,
          });
        },
        onLeave: (els) => {
          gsap.to(els, {
            autoAlpha: 0,
            y: -20,
            duration: 0.45,
            ease: 'power2.in',
            overwrite: true,
          });
        },
        onEnterBack: (els) => {
          gsap.to(els, {
            autoAlpha: 1,
            y: 0,
            duration: 0.9,
            ease: 'power3.out',
            stagger: 0.1,
            overwrite: true,
          });
        },
        onLeaveBack: (els) => {
          gsap.to(els, {
            autoAlpha: 0,
            y: 28,
            duration: 0.45,
            ease: 'power2.in',
            overwrite: true,
          });
        },
      });
    });
  }

  /* Langkah pembelian — konektor terisi mengikuti scroll */
  function initStepsConnect() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const fill = $('.steps__connector-fill');
    const steps = $('[data-steps]');
    if (!fill || !steps) return;
    const isWide = window.matchMedia('(min-width:640px)').matches;
    const prop = isWide ? 'scaleX' : 'scaleY';
    gsap.fromTo(fill, { [prop]: 0 }, {
      [prop]: 1,
      ease: 'none',
      scrollTrigger: {
        trigger: steps,
        start: 'top 72%',
        end: 'center 40%',
        scrub: 0.6,
      },
    });
  }

  /* Hero background carousel (crossfade slides) */
  function initHeroCarousel() {
    const root = $('[data-hero-carousel]');
    if (!root) return;
    const track = $('.hero__carousel', root);
    const slides = $$('[data-slide]', root);
    if (!track || slides.length === 0) return;

    const prev = $('[data-carousel-prev]', root);
    const next = $('[data-carousel-next]', root);
    const dots = $$('[data-dot]', root);
    const dotsWrap = $('[data-carousel-dots]', root);
    const playBtn = $('[data-carousel-play]', root);

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const single = slides.length < 2;
    const INTERVAL = parseInt(root.getAttribute('data-autoplay-interval') || '6000', 10);
    const DUR = reducedMotion ? 0 : 700;
    const EASE = 'cubic-bezier(.22,.61,.36,1)';

    // Loop mulus: klon slide terakhir di depan + slide pertama di belakang.
    const lastClone = slides[slides.length - 1].cloneNode(true);
    const firstClone = slides[0].cloneNode(true);
    lastClone.classList.add('is-clone');
    firstClone.classList.add('is-clone');
    [lastClone, firstClone].forEach((c) => {
      c.setAttribute('aria-hidden', 'true');
      c.inert = true;
      c.removeAttribute('data-slide');
    });
    track.insertBefore(lastClone, track.firstChild);
    track.appendChild(firstClone);
    const total = slides.length + 2;
    let index = 1; // posisi slide asli pertama
    let moveToken = 0;

    let playing = false;
    let userPaused = false;
    let raf = null;
    let intervalStart = 0;

    const setTransition = (on) => {
      track.style.transition = on && !reducedMotion ? `transform ${DUR}ms ${EASE}` : 'none';
    };
    const setTranslate = (i) => { track.style.transform = `translateX(-${i * 100}%)`; };
    const realIndex = () => index - 1;

    const updateActive = () => {
      const ri = realIndex();
      slides.forEach((s, idx) => {
        const active = idx === ri;
        s.classList.toggle('is-active', active);
        s.inert = !active;
        if (active) s.removeAttribute('aria-hidden');
        else s.setAttribute('aria-hidden', 'true');
      });
      dots.forEach((d, idx) => {
        d.classList.toggle('is-active', idx === ri);
        const f = d.querySelector('.hero__dot-fill');
        if (f) f.style.transform = 'scaleX(0)';
      });
    };

    const goTo = (i) => {
      const t = ++moveToken;
      setTransition(true);
      index = ((i % total) + total) % total;
      setTranslate(index);
      updateActive();
      if (index === 0 || index === total - 1) {
        const target = index === 0 ? slides.length : 1;
        setTimeout(() => {
          if (t !== moveToken) return;
          setTransition(false);
          setTranslate(target);
          index = target;
          updateActive();
          requestAnimationFrame(() => {
            if (t === moveToken) setTransition(true);
          });
        }, DUR);
      }
    };

    const renderProgress = () => {
      if (!playing || reducedMotion) return;
      const frac = Math.min(1, (performance.now() - intervalStart) / INTERVAL);
      const fill = dots[realIndex()]?.querySelector('.hero__dot-fill');
      if (fill) fill.style.transform = `scaleX(${frac})`;
    };

    const tick = (now) => {
      if (!playing) return;
      renderProgress();
      if (now - intervalStart >= INTERVAL) {
        goTo(index + 1);
        intervalStart = performance.now();
      }
      raf = requestAnimationFrame(tick);
    };

    const startAuto = () => {
      if (single || reducedMotion || userPaused || playing) return;
      playing = true;
      intervalStart = performance.now();
      cancelAnimationFrame(raf);
      raf = requestAnimationFrame(tick);
    };

    const stopAuto = () => {
      playing = false;
      cancelAnimationFrame(raf);
      raf = null;
      dots.forEach((d) => {
        const f = d.querySelector('.hero__dot-fill');
        if (f) f.style.transform = 'scaleX(0)';
      });
    };

    const manual = (fn) => {
      fn();
      if (!userPaused && !reducedMotion && !single) {
        stopAuto();
        startAuto();
      }
    };

    if (prev) prev.addEventListener('click', () => manual(() => goTo(index - 1)));
    if (next) next.addEventListener('click', () => manual(() => goTo(index + 1)));

    dots.forEach((d) => {
      d.addEventListener('click', () => {
        const i = Number(d.getAttribute('data-dot')) + 1;
        manual(() => goTo(i));
      });
    });

    if (playBtn) {
      const icPause = $('.hero__play-ic--pause', playBtn);
      const icPlay = $('.hero__play-ic--play', playBtn);
      const syncPlayUi = () => {
        playBtn.setAttribute('aria-pressed', String(userPaused));
        playBtn.setAttribute('aria-label', userPaused ? (playBtn.dataset.playLabel || 'Play autoplay') : (playBtn.dataset.pauseLabel || 'Pause autoplay'));
        if (icPause) icPause.hidden = userPaused;
        if (icPlay) icPlay.hidden = !userPaused;
      };
      playBtn.addEventListener('click', () => {
        userPaused = !userPaused;
        if (userPaused) stopAuto();
        else startAuto();
        syncPlayUi();
      });
      syncPlayUi();
    }

    root.addEventListener('mouseenter', stopAuto);
    root.addEventListener('mouseleave', startAuto);
    root.addEventListener('focusin', stopAuto);
    root.addEventListener('focusout', (e) => {
      if (!e.relatedTarget || !root.contains(e.relatedTarget)) startAuto();
    });
    document.addEventListener('visibilitychange', () => {
      if (document.hidden) stopAuto();
      else startAuto();
    });

    root.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowLeft') { e.preventDefault(); manual(() => goTo(index - 1)); }
      else if (e.key === 'ArrowRight') { e.preventDefault(); manual(() => goTo(index + 1)); }
    });

    let touchX = null;
    root.addEventListener('touchstart', (e) => { touchX = e.touches[0].clientX; }, { passive: true });
    root.addEventListener('touchend', (e) => {
      if (touchX === null) return;
      const dx = e.changedTouches[0].clientX - touchX;
      if (Math.abs(dx) > 44) manual(dx < 0 ? () => goTo(index + 1) : () => goTo(index - 1));
      touchX = null;
    }, { passive: true });

    // Init
    setTransition(false);
    setTranslate(index);
    updateActive();

    if (single) {
      stopAuto();
      if (dotsWrap) dotsWrap.hidden = true;
      if (prev) prev.hidden = true;
      if (next) next.hidden = true;
      if (playBtn) playBtn.hidden = true;
    } else {
      startAuto();
    }
  }

  /* Gallery lightbox — foto diklik → tampil besar (fade+scale halus), Tutup via tombol/backdrop/Esc */
  function initLightbox() {
    const box = $('[data-lightbox]');
    if (!box) return;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const img = $('[data-lightbox-img]', box);
    const closeBtn = $('[data-lightbox-close]', box);
    const frame = $('.lightbox__frame', box);
    let lastTrigger = null;

    const open = (src, opener) => {
      if (!img || !src) return;
      lastTrigger = opener || null;
      img.src = src;
      box.hidden = false;
      document.body.style.overflow = 'hidden';

      if (reduce) {
        if (closeBtn) closeBtn.focus();
        return;
      }
      // Morphing ringan: fade + scale (250–350ms).
      gsap.fromTo(frame, { autoAlpha: 0, scale: 0.94 }, { autoAlpha: 1, scale: 1, duration: 0.3, ease: 'power2.out' });
      gsap.fromTo(img, { autoAlpha: 0 }, { autoAlpha: 1, duration: 0.25, ease: 'power1.out', delay: 0.06 });
      if (closeBtn) closeBtn.focus();
    };

    const close = () => {
      const done = () => {
        box.hidden = true;
        document.body.style.overflow = '';
        if (img) img.removeAttribute('src');
        // Kembalikan fokus ke pemicu.
        if (lastTrigger && typeof lastTrigger.focus === 'function') {
          lastTrigger.focus();
          lastTrigger = null;
        }
      };
      if (reduce) { done(); return; }
      gsap.to(frame, {
        autoAlpha: 0,
        scale: 0.96,
        duration: 0.2,
        ease: 'power2.in',
        onComplete: done,
      });
    };

    document.addEventListener('click', (event) => {
      if (lightboxSuppress) { lightboxSuppress = false; return; }
      const opener = event.target.closest('[data-lightbox-src]');
      if (opener) {
        open(opener.getAttribute('data-lightbox-src'), opener);
        return;
      }
      if (event.target.closest('[data-lightbox-close]') || event.target === box) {
        close();
      }
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !box.hidden) close();
    });
  }

  /* Particle background hero - canvas ringan: titik bergerak + garis penghubung antar-dekat. */
  function initHeroParticles() {
    const canvas = document.querySelector('[data-hero-particles]');
    if (!canvas || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    let w = 0;
    let h = 0;
    let dpr = 1;
    let particles = [];
    let raf = null;
    let running = false;

    const PALETTE = ['rgba(124,58,237,', 'rgba(167,139,250,', 'rgba(196,181,253,'];
    const MAX_DIST = 150;
    const LINE_ALPHA = 0.28;

    const capCount = () => Math.max(40, Math.min(110, Math.floor(w * h / 12000)));

    const makeParticle = () => ({
      x: Math.random() * w,
      y: Math.random() * h,
      vx: (Math.random() - 0.5) * 0.35,
      vy: (Math.random() - 0.5) * 0.35,
      r: 1 + Math.random() * 2,
      color: PALETTE[Math.floor(Math.random() * PALETTE.length)] + (0.45 + Math.random() * 0.45) + ')',
    });

    const resize = () => {
      dpr = Math.min(2, window.devicePixelRatio || 1);
      w = canvas.clientWidth;
      h = canvas.clientHeight;
      canvas.width = Math.round(w * dpr);
      canvas.height = Math.round(h * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      particles = Array.from({ length: capCount() }, () => makeParticle());
    };

    const step = () => {
      ctx.clearRect(0, 0, w, h);
      const n = particles.length;

      for (let i = 0; i < n; i++) {
        const p = particles[i];
        p.x += p.vx;
        p.y += p.vy;
        if (p.x < -8) p.x = w + 8; else if (p.x > w + 8) p.x = -8;
        if (p.y < -8) p.y = h + 8; else if (p.y > h + 8) p.y = -8;
      }

      for (let i = 0; i < n; i++) {
        const a = particles[i];
        for (let j = i + 1; j < n; j++) {
          const b = particles[j];
          const dx = a.x - b.x;
          const dy = a.y - b.y;
          const d2 = dx * dx + dy * dy;
          if (d2 < MAX_DIST * MAX_DIST) {
            const dist = Math.sqrt(d2);
            const alpha = LINE_ALPHA * (1 - dist / MAX_DIST);
            ctx.strokeStyle = `rgba(167,139,250,${alpha.toFixed(3)})`;
            ctx.lineWidth = dist < MAX_DIST * 0.4 ? 1.4 : 1;
            ctx.beginPath();
            ctx.moveTo(a.x, a.y);
            ctx.lineTo(b.x, b.y);
            ctx.stroke();
          }
        }
      }

      for (let i = 0; i < n; i++) {
        const p = particles[i];
        ctx.fillStyle = p.color;
        ctx.beginPath();
        ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
        ctx.fill();
      }

      raf = requestAnimationFrame(step);
    };

    const start = () => {
      if (running) return;
      running = true;
      raf = requestAnimationFrame(step);
    };
    const stop = () => {
      running = false;
      cancelAnimationFrame(raf);
      raf = null;
    };

    const onVis = () => { if (document.hidden) stop(); else start(); };
    window.addEventListener('resize', resize);
    document.addEventListener('visibilitychange', onVis);
    window.addEventListener('pagehide', stop);

    resize();
    start();
  }

  /* Hero rotating phrase (baris kedua judul): tiap frasa tampil 3 detik lalu
     crossfade 300ms; pause saat hero keluar viewport / tab tidak aktif. */
  function initHeroRotate() {
    const root = document.querySelector('[data-hero-rotate]');
    if (!root) return;
    const items = Array.from(root.querySelectorAll('.hero__rotate-item'));
    if (items.length < 2) return;
    const hero = document.querySelector('.hero');
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const HOLD = 3;
    const DUR = 0.3;
    if (reduce || typeof gsap === 'undefined') {
      if (typeof gsap !== 'undefined') gsap.set(items[0], { opacity: 1, y: 0 });
      return;
    }
    gsap.set(items[0], { opacity: 1, y: 0 });
    gsap.set(items.slice(1), { opacity: 0, y: 16 });
    let idx = 0;
    let timer = null;
    const switchTo = (next) => {
      gsap.to(items[idx], { y: -16, opacity: 0, duration: DUR, ease: 'power2.out' });
      gsap.fromTo(items[next], { y: 16, opacity: 0 }, { y: 0, opacity: 1, duration: DUR, ease: 'power2.out' });
      idx = next;
    };
    const schedule = () => {
      clearTimeout(timer);
      timer = setTimeout(() => { switchTo((idx + 1) % items.length); schedule(); }, HOLD * 1000);
    };
    let heroVisible = true;
    let tabVisible = !document.hidden;
    const sync = () => {
      if (!heroVisible || !tabVisible) clearTimeout(timer);
      else schedule();
    };
    if (hero && 'IntersectionObserver' in window) {
      const io = new IntersectionObserver((entries) => {
        heroVisible = entries[0].isIntersecting;
        sync();
      }, { threshold: 0.05 });
      io.observe(hero);
    }
    document.addEventListener('visibilitychange', () => { tabVisible = !document.hidden; sync(); });
    sync();
  }

  function bootLanding() {
    // Refresh/reload → selalu kembali ke atas halaman (matikan pemulihan posisi scroll browser).
    if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
    // Paksa ke atas beberapa kali singkat (init + rAF + setelah load) agar menang
    // atas restore posisi scroll yang dilakukan browser setelah halaman selesai dimuat.
    const toTop = () => window.scrollTo(0, 0);
    const settleTop = () => {
      toTop();
      let ticks = 0;
      const id = setInterval(() => {
        if (window.scrollY <= 0 || ++ticks > 40) { clearInterval(id); return; }
        toTop();
      }, 50);
    };
    settleTop();
    window.addEventListener('load', settleTop, { once: true });

    const safe = (fn) => {
      try {
        fn();
      } catch (err) {
        if (window.console) console.error(err);
      }
    };
    safe(initHeader);
    safe(initCatalog);
    safe(initFaq);
    safe(initActiveNav);
    safe(initDialogs);
    safe(initToggles);
    safe(initAuth);
    safe(initReveal);
    safe(initMotionText);
    safe(initRevealGroup);
    safe(initStepsConnect);
    safe(initKineticTypography);
    safe(initHeroCarousel);
    safe(initLandingShowcases);
    safe(initLightbox);
    safe(initHeroParticles);
    safe(initHeroRotate);
    if (document.readyState === 'complete') {
      ScrollTrigger.refresh();
    } else {
      window.addEventListener('load', () => ScrollTrigger.refresh(), { once: true });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootLanding, { once: true });
  } else {
    bootLanding();
  }
})();
