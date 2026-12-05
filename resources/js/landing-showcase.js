import '../css/landing-showcase.css';

const select = (root, selector) => root.querySelector(selector);
const selectAll = (root, selector) => Array.from(root.querySelectorAll(selector));
const formatTime = (seconds) => {
  const time = Number.isFinite(seconds) ? Math.max(0, Math.floor(seconds)) : 0;
  const hours = Math.floor(time / 3600);
  const minutes = Math.floor((time % 3600) / 60);
  return `${hours ? `${hours}:${String(minutes).padStart(2, '0')}` : minutes}:${String(time % 60).padStart(2, '0')}`;
};

function createVideoPlayer(card, signal, pauseOthers) {
  const player = select(card, '[data-video-player]');
  const video = select(card, '[data-stack-video]');
  if (!player || !video) return null;

  const isIndonesian = document.documentElement.lang === 'id';
  const playButtons = selectAll(player, '[data-video-play]');
  const controls = select(player, '[data-video-controls]');
  const current = select(player, '[data-video-current]');
  const duration = select(player, '[data-video-duration]');
  const seek = select(player, '[data-video-seek]');
  const mute = select(player, '[data-video-mute]');
  const fullscreen = select(player, '[data-video-fullscreen]');
  const loading = select(player, '.landing-video-player__loading');
  const error = select(player, '.landing-video-player__error');
  const isActive = () => card.classList.contains('is-active');
  let disposed = false;

  const setState = (state) => {
    player.dataset.state = state;
    loading.hidden = state !== 'loading';
    error.hidden = state !== 'error';
    player.setAttribute('aria-busy', String(state === 'loading'));
  };
  const syncPlayback = () => {
    const playing = !video.paused && !video.ended;
    playButtons.forEach((button) => {
      button.setAttribute('aria-label', playing
        ? (isIndonesian ? 'Jeda video' : 'Pause video')
        : (isIndonesian ? 'Putar video' : 'Play video'));
      button.setAttribute('aria-pressed', String(playing));
    });
    selectAll(player, '[data-play-icon]').forEach((icon) => { icon.toggleAttribute('hidden', playing); });
    selectAll(player, '[data-pause-icon]').forEach((icon) => { icon.toggleAttribute('hidden', !playing); });
  };
  const syncProgress = () => {
    const total = Number.isFinite(video.duration) ? video.duration : 0;
    const position = Number.isFinite(video.currentTime) ? video.currentTime : 0;
    const percentage = total > 0 ? position / total * 100 : 0;
    current.textContent = formatTime(position);
    duration.textContent = formatTime(total);
    seek.disabled = total <= 0;
    seek.value = String(percentage);
    seek.style.setProperty('--landing-progress', `${percentage}%`);
    seek.setAttribute('aria-valuetext', `${formatTime(position)} / ${formatTime(total)}`);
  };
  const syncVolume = () => {
    const muted = video.muted || video.volume === 0;
    mute.setAttribute('aria-pressed', String(muted));
    mute.setAttribute('aria-label', muted
      ? (isIndonesian ? 'Aktifkan suara' : 'Unmute video')
      : (isIndonesian ? 'Bisukan video' : 'Mute video'));
    select(player, '[data-volume-on]').toggleAttribute('hidden', muted);
    select(player, '[data-volume-off]').toggleAttribute('hidden', !muted);
  };
  const prepare = () => {
    if (disposed || !isActive() || video.hasAttribute('src')) return;
    video.preload = 'metadata';
    video.src = video.dataset.src;
    video.load();
  };
  const pause = () => {
    video.pause();
    if (player.dataset.state !== 'error') setState('paused');
    syncPlayback();
  };
  const play = async () => {
    if (!isActive() || disposed) return;
    if (!video.paused) {
      pause();
      return;
    }
    pauseOthers(video);
    prepare();
    setState('loading');
    try {
      await video.play();
    } catch (failure) {
      if (disposed || !isActive() || failure.name === 'AbortError') return;
      setState(failure.name === 'NotAllowedError' ? 'paused' : 'error');
      syncPlayback();
    }
  };

  playButtons.forEach((button) => button.addEventListener('click', play, { signal }));
  video.addEventListener('click', play, { signal });
  video.addEventListener('play', () => {
    if (!isActive() || document.hidden) {
      pause();
      return;
    }
    pauseOthers(video);
    syncPlayback();
  }, { signal });
  video.addEventListener('playing', () => {
    if (!isActive() || document.hidden) {
      pause();
      return;
    }
    setState('playing');
    syncPlayback();
  }, { signal });
  video.addEventListener('pause', () => {
    if (player.dataset.state !== 'error') setState('paused');
    syncPlayback();
  }, { signal });
  video.addEventListener('ended', () => { setState('paused'); syncPlayback(); }, { signal });
  ['waiting', 'stalled'].forEach((event) => video.addEventListener(event, () => {
    if (!video.paused && !video.ended) setState('loading');
  }, { signal }));
  video.addEventListener('canplay', () => {
    if (player.dataset.state === 'loading') setState(video.paused ? 'paused' : 'playing');
  }, { signal });
  video.addEventListener('error', () => { setState('error'); syncPlayback(); }, { signal });
  ['timeupdate', 'loadedmetadata', 'durationchange', 'seeked'].forEach((event) => video.addEventListener(event, syncProgress, { signal }));
  seek.addEventListener('input', () => {
    if (isActive() && Number.isFinite(video.duration) && video.duration > 0) {
      video.currentTime = Number(seek.value) / 100 * video.duration;
      syncProgress();
    }
  }, { signal });
  mute.addEventListener('click', () => {
    video.muted = !(video.muted || video.volume === 0);
    if (!video.muted && video.volume === 0) video.volume = 1;
    syncVolume();
  }, { signal });
  video.addEventListener('volumechange', syncVolume, { signal });
  select(player, '[data-video-retry]').addEventListener('click', () => {
    if (!isActive()) return;
    video.removeAttribute('src');
    prepare();
    play();
  }, { signal });
  fullscreen.hidden = !player.requestFullscreen && !video.webkitEnterFullscreen;
  fullscreen.addEventListener('click', async () => {
    try {
      if (document.fullscreenElement === player) await document.exitFullscreen();
      else if (player.requestFullscreen) await player.requestFullscreen();
      else video.webkitEnterFullscreen?.();
    } catch {
      fullscreen.focus({ preventScroll: true });
    }
  }, { signal });
  document.addEventListener('fullscreenchange', () => {
    fullscreen.setAttribute('aria-label', document.fullscreenElement === player
      ? (isIndonesian ? 'Keluar layar penuh' : 'Exit fullscreen')
      : (isIndonesian ? 'Layar penuh' : 'Enter fullscreen'));
  }, { signal });

  video.controls = false;
  controls.hidden = false;
  player.dataset.enhanced = 'true';
  syncProgress();
  syncVolume();
  syncPlayback();

  return {
    element: video,
    prepare,
    pause,
    deactivate() {
      pause();
      if (document.fullscreenElement === player) document.exitFullscreen().catch(() => {});
    },
    destroy() {
      disposed = true;
      pause();
      video.removeAttribute('src');
      video.load();
    },
  };
}

function createEmbedPlayer(card, signal, pauseOthers) {
  const player = select(card, '[data-embed-player]');
  if (!player) return null;
  const button = select(player, '[data-embed-play]');
  const error = select(player, '.landing-video-player__error');
  let frame = null;

  const pause = () => {
    frame?.remove();
    frame = null;
    player.dataset.state = 'idle';
    error.hidden = true;
  };
  const showError = () => {
    frame?.remove();
    frame = null;
    player.dataset.state = 'error';
    error.hidden = false;
  };
  button.addEventListener('click', () => {
    if (!card.classList.contains('is-active')) return;
    const source = new URL(player.dataset.src, window.location.href);
    if (!['http:', 'https:'].includes(source.protocol)) {
      showError();
      return;
    }
    pauseOthers(player);
    pause();
    source.searchParams.set('autoplay', '0');
    frame = document.createElement('iframe');
    frame.src = source.href;
    frame.title = card.dataset.mediaTitle;
    frame.allow = 'encrypted-media; fullscreen; picture-in-picture';
    frame.allowFullscreen = true;
    frame.addEventListener('error', showError, { signal });
    player.appendChild(frame);
    player.dataset.state = 'playing';
  }, { signal });
  document.addEventListener('securitypolicyviolation', (event) => {
    if (!frame || !['frame-src', 'child-src', 'default-src'].includes(event.effectiveDirective)) return;
    if (frame.src.startsWith(event.blockedURI)) showError();
  }, { signal });
  return { element: player, prepare() {}, pause, deactivate: pause, destroy: pause };
}

function mountShowcases(scope) {
  const controller = new AbortController();
  const { signal } = controller;
  const desktopLayout = window.matchMedia('(min-width: 1200px)');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const players = [];
  const cleanups = [];
  const pauseOthers = (exception) => players.forEach((player) => {
    if (player.element !== exception) player.pause();
  });

  selectAll(scope, '[data-landing-stack]').forEach((root) => {
    const cards = selectAll(root, '[data-stack-card]');
    const dots = selectAll(root, '[data-stack-dot]');
    const echoes = selectAll(root, '[data-stack-echo]');
    const stage = select(root, '[data-stack-stage]');
    const caption = select(root, '[data-stack-caption]');
    const counter = select(root, '[data-stack-counter]');
    const announcement = select(root, '[data-stack-announcement]');
    if (!cards.length || !stage) return;
    const cardPlayers = cards.map((card) => createVideoPlayer(card, signal, pauseOthers) || createEmbedPlayer(card, signal, pauseOthers));
    players.push(...cardPlayers.filter(Boolean));
    const layers = [...cards, ...echoes];
    const animations = new Map();
    const layerAnimations = new Map();
    const imageDecodes = new WeakMap();
    const enhancedMotion = typeof stage.animate === 'function';
    const easing = getComputedStyle(root).getPropertyValue('--landing-ease').trim();
    let activeIndex = 0;
    let requestedIndex = 0;
    let navigationRequest = 0;
    let nearViewport = false;
    let gesture = null;
    let suppressClickUntil = 0;
    let wheelTotal = 0;
    let lastWheel = 0;
    let lastNavigation = 0;

    if (enhancedMotion) root.dataset.motion = 'enhanced';
    const stopAnimations = () => {
      animations.forEach((animation) => animation.cancel());
      animations.clear();
      layerAnimations.forEach((animation) => animation.cancel());
      layerAnimations.clear();
      delete root.dataset.animating;
    };
    const prepareImage = (image) => {
      if (imageDecodes.get(image)?.src !== image.src) {
        image.loading = 'eager';
        imageDecodes.set(image, { src: image.src, ready: image.decode?.().catch(() => {}) || Promise.resolve() });
      }
      return imageDecodes.get(image).ready;
    };
    const prepareVisibleImages = () => {
      layers.filter((layer) => !layer.hidden).forEach((layer) => selectAll(layer, 'img').forEach(prepareImage));
    };
    const render = (announce = false) => {
      const animate = announce && enhancedMotion && !reducedMotion.matches && !document.hidden;
      const previous = new Map(animate ? layers.filter((layer) => !layer.hidden).map((layer) => {
        const style = getComputedStyle(layer);
        return [layer, { transform: style.transform, opacity: Number(style.opacity), layer: Number(style.zIndex), active: layer.classList.contains('is-active'), offset: Number(layer.style.getPropertyValue('--landing-offset')) }];
      }) : []);
      stopAnimations();
      const targets = [];
      const occupied = new Set();
      cards.forEach((card, index) => {
        let offset = (index - activeIndex + cards.length) % cards.length;
        if (offset > Math.floor(cards.length / 2)) offset -= cards.length;
        const active = offset === 0;
        const depth = Math.abs(offset);
        const visible = depth <= 2;
        if (depth <= 2) occupied.add(offset);
        card.hidden = !visible && !previous.has(card);
        card.classList.toggle('is-active', active);
        card.inert = !active;
        card.setAttribute('aria-hidden', String(!active));
        card.style.setProperty('--landing-offset', String(Math.sign(offset) * Math.min(depth, 3)));
        card.style.setProperty('--landing-scale', String(1 - Math.min(depth, 3) * .07));
        card.style.setProperty('--landing-opacity', String(!visible ? 0 : active ? 1 : depth === 1 ? .7 : .4));
        card.style.setProperty('--landing-layer', String(10 - Math.min(depth, 3) * 2));
        targets.push({ element: card, visible, offset });
      });
      echoes.forEach((echo) => {
        const offset = Number(echo.dataset.stackEcho);
        const visible = !occupied.has(offset);
        echo.hidden = !visible && !previous.has(echo);
        const image = select(echo, 'img');
        if ((!previous.has(echo) || !visible) && image.getAttribute('src') !== cards[activeIndex].dataset.poster) image.src = cards[activeIndex].dataset.poster;
        targets.push({ element: echo, visible, offset });
      });
      if (animate) {
        const step = parseFloat(getComputedStyle(root).getPropertyValue('--landing-step'));
        const transformAt = (offset) => {
          const scale = 1 - Math.min(Math.abs(offset), 3) * .07;
          return `translate3d(${desktopLayout.matches ? offset * step : 0}px, ${desktopLayout.matches ? 0 : offset * step}px, ${(1 - scale) * -240}px) scale(${scale}) rotate${desktopLayout.matches ? 'Y' : 'X'}(${offset * -1}deg)`;
        };
        const destinations = targets.filter(({ element, visible }) => visible || previous.has(element)).map((target) => {
          const style = getComputedStyle(target.element);
          return { ...target, transform: style.transform, opacity: target.visible ? Number(style.opacity) : 0, layer: Number(style.zIndex) };
        });
        root.dataset.animating = 'true';
        destinations.forEach(({ element, visible, offset, transform, opacity, layer }) => {
          const from = previous.get(element);
          const edge = Math.sign(offset || 1) * 3;
          const recycled = from && visible && element.hasAttribute('data-stack-card') && from.offset !== 0 && offset !== 0 && Math.abs(offset - from.offset) > cards.length / 2;
          const outgoing = from && !element.classList.contains('is-active') && (from.active || from.layer >= 10);
          const frames = recycled ? [
            { transform: from.transform, opacity: from.opacity, offset: 0, easing },
            { transform: transformAt(Math.sign(from.offset) * 3), opacity: 0, offset: .42 },
            { transform: transformAt(edge), opacity: 0, offset: .43, easing },
            { transform, opacity, offset: 1 },
          ] : outgoing ? [
            { transform: from.transform, opacity: from.opacity, offset: 0, easing },
            { opacity: 0, offset: .42 },
            { opacity: 0, offset: .43, easing },
            { transform: visible ? transform : transformAt(Math.sign(from.offset || offset || 1) * 3), opacity, offset: 1 },
          ] : [
            { transform: from?.transform || transformAt(edge), opacity: from?.opacity || 0 },
            { transform: visible ? transform : transformAt(Math.sign(from?.offset || offset || 1) * 3), opacity },
          ];
          const animation = element.animate(frames, { duration: 560, easing: recycled || outgoing ? 'linear' : easing });
          animations.set(element, animation);
          if (from && from.layer !== layer) {
            layerAnimations.set(element, element.animate([
              { zIndex: String(from.layer), offset: 0 },
              { zIndex: String(from.layer), offset: .42 },
              { zIndex: String(layer), offset: .43 },
              { zIndex: String(layer), offset: 1 },
            ], { duration: 560 }));
          }
          animation.finished.then(() => {
            if (animations.get(element) !== animation) return;
            if (!visible) element.hidden = true;
            animations.delete(element);
            animation.cancel();
            layerAnimations.get(element)?.cancel();
            layerAnimations.delete(element);
            if (!animations.size) delete root.dataset.animating;
          }, () => {});
        });
      }
      dots.forEach((dot, index) => {
        const active = index === activeIndex;
        dot.classList.toggle('is-active', active);
        dot.setAttribute('aria-current', String(active));
      });
      caption.textContent = cards[activeIndex].dataset.mediaTitle;
      counter.textContent = `${activeIndex + 1} / ${cards.length}`;
      root.dataset.activeIndex = String(activeIndex);
      if (announce) announcement.textContent = `${counter.textContent} — ${caption.textContent}`;
      if (nearViewport) {
        prepareVisibleImages();
        cardPlayers[activeIndex]?.prepare();
      }
    };
    const goTo = (index) => {
      requestedIndex = ((index % cards.length) + cards.length) % cards.length;
      const nextIndex = requestedIndex;
      const request = ++navigationRequest;
      root.removeAttribute('aria-busy');
      const commit = () => {
        if (signal.aborted || request !== navigationRequest) return;
        root.removeAttribute('aria-busy');
        if (nextIndex === activeIndex) return;
        if (cards[activeIndex].contains(document.activeElement)) root.focus({ preventScroll: true });
        cardPlayers[activeIndex]?.deactivate();
        activeIndex = nextIndex;
        render(true);
      };
      const pendingImages = selectAll(cards[nextIndex], 'img').filter((image) => !image.complete).map(prepareImage);
      if (pendingImages.length) {
        root.setAttribute('aria-busy', 'true');
        Promise.all(pendingImages).then(commit);
      } else {
        commit();
      }
    };

    selectAll(root, '[data-stack-previous]').forEach((button) => button.addEventListener('click', () => goTo(requestedIndex - 1), { signal }));
    selectAll(root, '[data-stack-next]').forEach((button) => button.addEventListener('click', () => goTo(requestedIndex + 1), { signal }));
    dots.forEach((dot, index) => dot.addEventListener('click', () => goTo(index), { signal }));
    root.addEventListener('keydown', (event) => {
      if (event.altKey || event.ctrlKey || event.metaKey || event.target.closest('input, textarea, select, iframe')) return;
      const directions = desktopLayout.matches
        ? { ArrowRight: 1, ArrowLeft: -1 }
        : { ArrowUp: 1, ArrowRight: 1, ArrowDown: -1, ArrowLeft: -1 };
      const direction = directions[event.key];
      if (cards.length > 1 && (direction || event.key === 'Home' || event.key === 'End')) {
        event.preventDefault();
        goTo(event.key === 'Home' ? 0 : event.key === 'End' ? cards.length - 1 : requestedIndex + direction);
      }
    }, { signal });
    stage.addEventListener('pointerdown', (event) => {
      if (cards.length < 2 || !event.isPrimary || event.button !== 0 || event.target.closest('[data-video-controls], .landing-video-player__error')) return;
      gesture = { id: event.pointerId, x: event.clientX, y: event.clientY, horizontal: desktopLayout.matches, dragging: false };
    }, { signal });
    stage.addEventListener('pointermove', (event) => {
      if (!gesture || gesture.id !== event.pointerId) return;
      const distance = Math.abs(gesture.horizontal ? event.clientX - gesture.x : event.clientY - gesture.y);
      const crossDistance = Math.abs(gesture.horizontal ? event.clientY - gesture.y : event.clientX - gesture.x);
      if (distance > 12 && distance > crossDistance * 1.2) {
        gesture.dragging = true;
        if (!stage.hasPointerCapture(event.pointerId)) stage.setPointerCapture(event.pointerId);
        if (event.cancelable) event.preventDefault();
      }
    }, { signal });
    stage.addEventListener('pointerup', (event) => {
      if (!gesture || gesture.id !== event.pointerId) return;
      const distance = gesture.horizontal ? event.clientX - gesture.x : event.clientY - gesture.y;
      const crossDistance = gesture.horizontal ? event.clientY - gesture.y : event.clientX - gesture.x;
      const alongAxis = Math.abs(distance) > Math.abs(crossDistance) * 1.2;
      if (gesture.dragging) {
        suppressClickUntil = performance.now() + 450;
      }
      if (gesture.dragging && alongAxis && Math.abs(distance) >= 36) {
        goTo(requestedIndex + (distance < 0 ? 1 : -1));
      }
      if (stage.hasPointerCapture(event.pointerId)) stage.releasePointerCapture(event.pointerId);
      gesture = null;
    }, { signal });
    stage.addEventListener('pointercancel', () => { gesture = null; }, { signal });
    stage.addEventListener('lostpointercapture', (event) => {
      if (event.target === stage) gesture = null;
    }, { signal });
    stage.addEventListener('click', (event) => {
      if (performance.now() < suppressClickUntil) {
        event.preventDefault();
        event.stopImmediatePropagation();
      }
    }, { signal, capture: true });
    stage.addEventListener('wheel', (event) => {
      if (!event.shiftKey || event.ctrlKey || cards.length < 2 || event.target.closest('[data-video-controls]')) return;
      const delta = event.deltaY || event.deltaX;
      if (!delta) return;
      event.preventDefault();
      const now = performance.now();
      if (now - lastWheel > 180) wheelTotal = 0;
      lastWheel = now;
      if (now - lastNavigation < 560) return;
      wheelTotal += delta * (event.deltaMode === 1 ? 16 : 1);
      if (Math.abs(wheelTotal) >= 36) {
        goTo(requestedIndex + (wheelTotal > 0 ? 1 : -1));
        lastNavigation = now;
        wheelTotal = 0;
      }
    }, { signal, passive: false });

    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver(([entry]) => {
        nearViewport = entry.isIntersecting;
        if (nearViewport) {
          prepareVisibleImages();
          cardPlayers[activeIndex]?.prepare();
        }
        else cardPlayers[activeIndex]?.pause();
      }, { rootMargin: '160px 0px', threshold: 0 });
      observer.observe(stage);
      cleanups.push(() => observer.disconnect());
    } else {
      nearViewport = true;
    }
    render();
    root.dataset.ready = 'true';
    desktopLayout.addEventListener('change', () => { gesture = null; render(); }, { signal });
    reducedMotion.addEventListener('change', () => render(), { signal });
    cleanups.push(() => {
      navigationRequest += 1;
      stopAnimations();
      root.removeAttribute('aria-busy');
      delete root.dataset.motion;
      delete root.dataset.ready;
    });
  });

  if ('IntersectionObserver' in window) {
    const columns = selectAll(scope, '.landing-showcase__column');
    const reveal = (column, intersecting) => {
      const focused = column.contains(document.activeElement) && document.activeElement.matches(':focus-visible');
      const visible = reducedMotion.matches || intersecting || focused;
      column.dataset.inView = String(visible);
      if (!visible) players.forEach((player) => {
        if (column.contains(player.element)) player.pause();
      });
    };
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => reveal(entry.target, entry.isIntersecting));
    }, { rootMargin: '-72px 0px -24px 0px', threshold: 0 });
    const syncVisibility = () => columns.forEach((column) => {
      const bounds = column.getBoundingClientRect();
      reveal(column, bounds.bottom > 72 && bounds.top < innerHeight - 24);
    });
    columns.forEach((column) => {
      column.dataset.scrollReveal = 'true';
      column.addEventListener('focusin', () => reveal(column, true), { signal });
      observer.observe(column);
    });
    syncVisibility();
    reducedMotion.addEventListener('change', syncVisibility, { signal });
    cleanups.push(() => {
      observer.disconnect();
      columns.forEach((column) => {
        delete column.dataset.scrollReveal;
        delete column.dataset.inView;
      });
    });
  }

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) pauseOthers();
  }, { signal });
  return () => {
    controller.abort();
    cleanups.forEach((cleanup) => cleanup());
    players.forEach((player) => player.destroy());
  };
}

export function initLandingShowcases() {
  const scope = document.querySelector('[data-landing-showcase]');
  if (!scope) return;
  let unmount = mountShowcases(scope);
  window.addEventListener('pagehide', () => { unmount?.(); unmount = null; });
  window.addEventListener('pageshow', (event) => {
    if (event.persisted && !unmount) unmount = mountShowcases(scope);
  });
}
