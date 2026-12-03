function updatePeriod(form) {
  const custom = form.elements.period.value === 'custom';
  for (const label of form.querySelectorAll('[data-shortlink-date]')) {
    const input = label.querySelector('input');
    label.hidden = !custom;
    input.disabled = !custom;
    input.required = custom;
  }
}

const settingsDefaults = new WeakMap();

function updateSettings(form) {
  const values = JSON.stringify([...new FormData(form)]);
  if (!settingsDefaults.has(form)) settingsDefaults.set(form, values);
  form.querySelector('[data-shortlink-dirty]').hidden = settingsDefaults.get(form) === values;
}

const adChecks = new WeakMap();

function checkAdAvailability(section) {
  if (adChecks.get(section) === 'checking') return;
  adChecks.set(section, 'checking');

  const notice = section.querySelector('[data-shortlink-ad-notice]');
  const content = section.querySelector('[data-shortlink-ad-content]');
  const checking = section.querySelector('[data-shortlink-ad-checking]');
  const blocked = section.querySelector('[data-shortlink-ad-blocked]');
  const actions = section.querySelectorAll('[data-shortlink-ad-action]');
  notice.hidden = false;
  content.hidden = true;
  checking.hidden = false;
  blocked.hidden = true;
  actions.forEach(button => { button.disabled = true; });

  const bait = document.createElement('div');
  bait.className = 'adsbox adsbygoogle ad-banner shortlink-ad-probe';
  bait.setAttribute('aria-hidden', 'true');
  section.append(bait);

  const probe = document.createElement('script');
  const url = new URL(section.dataset.shortlinkAdCheck, window.location.href);
  url.searchParams.set('check', Date.now());
  probe.src = url.href;
  let loaded = false;
  let finished = false;
  const recordLoad = () => { loaded = true; };
  window.addEventListener('shortlink:ad-probe-loaded', recordLoad, { once: true });

  function finish(passed) {
    if (finished) return;
    finished = true;
    clearTimeout(timeout);
    window.removeEventListener('shortlink:ad-probe-loaded', recordLoad);
    probe.remove();
    bait.remove();
    adChecks.set(section, passed ? 'passed' : 'blocked');
    notice.hidden = passed;
    content.hidden = !passed;
    checking.hidden = true;
    blocked.hidden = passed;
    actions.forEach(button => { button.disabled = !passed; });
  }

  const timeout = setTimeout(() => finish(false), 4000);
  probe.addEventListener('error', () => finish(false), { once: true });
  probe.addEventListener('load', () => {
    setTimeout(() => {
      const style = getComputedStyle(bait);
      finish(loaded && bait.offsetWidth > 0 && bait.offsetHeight > 0 && style.visibility === 'visible');
    }, 100);
  }, { once: true });
  document.head.append(probe);
}

function initialize() {
  document.querySelectorAll('[data-shortlink-ad-check]').forEach(section => {
    if (!adChecks.has(section)) checkAdAvailability(section);
  });
  document.querySelectorAll('[data-shortlink-period]').forEach(updatePeriod);
  document.querySelectorAll('[data-shortlink-settings]').forEach(updateSettings);
}

document.addEventListener('DOMContentLoaded', initialize);
document.addEventListener('live:updated', initialize);
document.addEventListener('change', event => {
  const period = event.target.closest('[data-shortlink-period]');
  if (period) updatePeriod(period);
});
document.addEventListener('input', event => {
  const range = event.target.closest('[data-shortlink-range]');
  if (range && event.target.type === 'range') {
    range.querySelector('output').value = event.target.value;
  }
  const settings = event.target.closest('[data-shortlink-settings]');
  if (settings) updateSettings(settings);
});
document.addEventListener('submit', event => {
  if (event.defaultPrevented) return;
  const section = event.target.closest('[data-shortlink-ad-check]');
  if (section && event.target.querySelector('[data-shortlink-ad-action]') && adChecks.get(section) !== 'passed') {
    event.preventDefault();
    return;
  }
  if (!event.target.matches('[data-shortlink-progress-form]')) return;
  const button = event.submitter;
  if (!button) return;
  setTimeout(() => {
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    button.querySelector('[data-shortlink-ready]').hidden = true;
    button.querySelector('[data-shortlink-busy]').hidden = false;
  }, 0);
});
window.addEventListener('pageshow', event => {
  if (!event.persisted) return;
  document.querySelectorAll('[data-shortlink-progress-form] button').forEach(button => {
    button.removeAttribute('aria-busy');
    button.querySelector('[data-shortlink-ready]').hidden = false;
    button.querySelector('[data-shortlink-busy]').hidden = true;
  });
  document.querySelectorAll('[data-shortlink-ad-check]').forEach(checkAdAvailability);
});

function updateLanguageButtons() {
  const language = window.KZI18N?.current();
  document.querySelectorAll('[data-shortlink-language]').forEach(button => {
    button.textContent = language === 'id' ? 'EN' : 'ID';
  });
}

document.addEventListener('DOMContentLoaded', updateLanguageButtons);
document.addEventListener('live:updated', updateLanguageButtons);
document.addEventListener('click', event => {
  const retry = event.target.closest('[data-shortlink-ad-retry]');
  if (retry) checkAdAvailability(retry.closest('[data-shortlink-ad-check]'));
  if (!event.target.closest('[data-shortlink-language]') || !window.KZI18N) return;
  const i18n = window.KZI18N;
  i18n.setL(i18n.current() === 'id' ? 'en' : 'id');
  i18n.apply();
  updateLanguageButtons();
});
