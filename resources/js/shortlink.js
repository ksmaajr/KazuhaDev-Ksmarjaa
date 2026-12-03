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

function initialize() {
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
  if (event.defaultPrevented || !event.target.matches('[data-shortlink-progress-form]')) return;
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
    button.disabled = false;
    button.removeAttribute('aria-busy');
    button.querySelector('[data-shortlink-ready]').hidden = false;
    button.querySelector('[data-shortlink-busy]').hidden = true;
  });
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
  if (!event.target.closest('[data-shortlink-language]') || !window.KZI18N) return;
  const i18n = window.KZI18N;
  i18n.setL(i18n.current() === 'id' ? 'en' : 'id');
  i18n.apply();
  updateLanguageButtons();
});
