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
    let activeIndex = 0;
    let nearViewport = false;
    let gesture = null;
    let suppressClickUntil = 0;
    let wheelTotal = 0;
    let lastWheel = 0;
    let lastNavigation = 0;

    const render = (announce = false) => {
      const occupied = new Set();
      cards.forEach((card, index) => {
        let offset = (index - activeIndex + cards.length) % cards.length;
        if (offset > Math.floor(cards.length / 2)) offset -= cards.length;
        const active = offset === 0;
        const depth = Math.abs(offset);
        if (depth <= 2) occupied.add(offset);
        card.hidden = depth > 2;
        card.classList.toggle('is-active', active);
        card.inert = !active;
        card.setAttribute('aria-hidden', String(!active));
        card.style.setProperty('--landing-offset', String(offset));
        card.style.setProperty('--landing-scale', String(1 - Math.min(depth, 3) * .07));
        card.style.setProperty('--landing-opacity', String(active ? 1 : depth === 1 ? .7 : .4));
        card.style.setProperty('--landing-layer', String(10 - Math.min(depth, 3) * 2));
      });
      echoes.forEach((echo) => {
        echo.hidden = occupied.has(Number(echo.dataset.stackEcho));
        const image = select(echo, 'img');
        if (image.getAttribute('src') !== cards[activeIndex].dataset.poster) image.src = cards[activeIndex].dataset.poster;
      });
      dots.forEach((dot, index) => {
        const active = index === activeIndex;
        dot.classList.toggle('is-active', active);
        dot.setAttribute('aria-current', String(active));
      });
      caption.textContent = cards[activeIndex].dataset.mediaTitle;
      counter.textContent = `${activeIndex + 1} / ${cards.length}`;
      root.dataset.activeIndex = String(activeIndex);
      if (announce) announcement.textContent = `${counter.textContent} — ${caption.textContent}`;
      if (nearViewport) cardPlayers[activeIndex]?.prepare();
    };
    const goTo = (index) => {
      const nextIndex = (index + cards.length) % cards.length;
      if (nextIndex === activeIndex) return;
      if (cards[activeIndex].contains(document.activeElement)) root.focus({ preventScroll: true });
      cardPlayers[activeIndex]?.deactivate();
      activeIndex = nextIndex;
      render(true);
    };

    selectAll(root, '[data-stack-previous]').forEach((button) => button.addEventListener('click', () => goTo(activeIndex - 1), { signal }));
    selectAll(root, '[data-stack-next]').forEach((button) => button.addEventListener('click', () => goTo(activeIndex + 1), { signal }));
    dots.forEach((dot, index) => dot.addEventListener('click', () => goTo(index), { signal }));
    root.addEventListener('keydown', (event) => {
      if (event.altKey || event.ctrlKey || event.metaKey || event.target.closest('input, textarea, select, iframe')) return;
      const direction = { ArrowUp: 1, ArrowRight: 1, ArrowDown: -1, ArrowLeft: -1 }[event.key];
      if (cards.length > 1 && (direction || event.key === 'Home' || event.key === 'End')) {
        event.preventDefault();
        goTo(event.key === 'Home' ? 0 : event.key === 'End' ? cards.length - 1 : activeIndex + direction);
      }
    }, { signal });
    stage.addEventListener('pointerdown', (event) => {
      if (cards.length < 2 || !event.isPrimary || event.button !== 0 || event.target.closest('[data-video-controls], .landing-video-player__error')) return;
      gesture = { id: event.pointerId, x: event.clientX, y: event.clientY, dragging: false };
    }, { signal });
    stage.addEventListener('pointermove', (event) => {
      if (!gesture || gesture.id !== event.pointerId) return;
      const vertical = Math.abs(event.clientY - gesture.y);
      if (vertical > 12 && vertical > Math.abs(event.clientX - gesture.x) * 1.2) {
        gesture.dragging = true;
        if (!stage.hasPointerCapture(event.pointerId)) stage.setPointerCapture(event.pointerId);
        if (event.cancelable) event.preventDefault();
      }
    }, { signal });
    stage.addEventListener('pointerup', (event) => {
      if (!gesture || gesture.id !== event.pointerId) return;
      const distance = event.clientY - gesture.y;
      const vertical = Math.abs(distance) > Math.abs(event.clientX - gesture.x) * 1.2;
      if (gesture.dragging) {
        suppressClickUntil = performance.now() + 450;
      }
      if (gesture.dragging && vertical && Math.abs(distance) >= 36) {
        goTo(activeIndex + (distance < 0 ? 1 : -1));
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
        goTo(activeIndex + (wheelTotal > 0 ? 1 : -1));
        lastNavigation = now;
        wheelTotal = 0;
      }
    }, { signal, passive: false });

    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver(([entry]) => {
        nearViewport = entry.isIntersecting;
        if (nearViewport) cardPlayers[activeIndex]?.prepare();
        else cardPlayers[activeIndex]?.pause();
      }, { rootMargin: '160px 0px', threshold: 0 });
      observer.observe(stage);
      cleanups.push(() => observer.disconnect());
    } else {
      nearViewport = true;
    }
    render();
    root.dataset.ready = 'true';
    cleanups.push(() => { delete root.dataset.ready; });
  });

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
