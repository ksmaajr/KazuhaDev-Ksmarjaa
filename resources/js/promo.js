// Promo: limited markdown editor toolbar + live preview (admin), and checkout
// coupon apply/remove feedback. No new dependencies; vanilla only.

const promo$ = (selector, root = document) => root.querySelector(selector);
const promo$$ = (selector, root = document) => [...root.querySelectorAll(selector)];

// ---- Checkout coupon form: loading/feedback state ----
function initCouponForm() {
  promo$$('[data-coupon-form]').forEach((form) => {
    form.addEventListener('submit', () => {
      const btn = promo$('[data-coupon-submit]', form);
      if (!btn) return;
      btn.disabled = true;
      btn.classList.add('is-loading');
      btn.setAttribute('aria-busy', 'true');
      btn.textContent = '…';
    });
  });
  // Prevent double-submit on any marked once-form (apply + remove).
  promo$$('form[data-once]').forEach((form) => {
    form.addEventListener('submit', () => {
      const btn = form.querySelector('button[type=submit]');
      if (btn) { btn.disabled = true; btn.classList.add('is-loading'); }
    });
  });
}

// ---- Limited markdown editor ----
const MD_BUTTONS = [
  { label: 'B', title: 'Bold', syntax: ['**', '**'] },
  { label: 'I', title: 'Italic', syntax: ['*', '*'] },
  { label: '•', title: 'Bullet list', block: '- ' },
  { label: '1.', title: 'Numbered list', block: '1. ' },
  { label: 'H4', title: 'Subheading', block: '### ' },
  { label: '—', title: 'Divider', block: '---\n' },
];

function injectMarkdown(textarea, item) {
  const { selectionStart: s, selectionEnd: e } = textarea;
  const val = textarea.value;
  // For block items operate on the line containing the caret.
  if (item.block) {
    const lineStart = val.lastIndexOf('\n', s - 1) + 1;
    const lineEnd = val.indexOf('\n', e);
    const end = lineEnd === -1 ? val.length : lineEnd;
    const line = val.slice(lineStart, end);
    const nl = line ? '' : '';
    const next = val.slice(0, lineStart) + item.block + line + nl + val.slice(end);
    textarea.value = next;
    const pos = lineStart + item.block.length + line.length;
    textarea.setSelectionRange(pos, pos);
  } else {
    const [open, close] = item.syntax;
    const sel = val.slice(s, e);
    const next = val.slice(0, s) + open + sel + close + val.slice(e);
    textarea.value = next;
    textarea.setSelectionRange(s + open.length, e + open.length);
  }
  textarea.dispatchEvent(new Event('input', { bubbles: true }));
}

async function previewMarkdown(textarea, container) {
  const desc = textarea.value;
  const fmt = promo$('[name=description_format]', textarea.closest('form'))?.value || 'markdown';
  try {
    const res = await fetch(textarea.dataset.previewUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': (promo$('meta[name=csrf-token]') || {}).content || '' },
      body: JSON.stringify({ description: desc, format: fmt }),
    });
    if (!res.ok) return;
    const { html, plain } = await res.json();
    container.innerHTML = html || '<p class="md-preview-empty">Belum ada deskripsi.</p>';
    container.dataset.plain = plain;
  } catch { /* keep previous preview on network error */ }
}

// ---- Per-product accent picker (allow-listed tokens / validated hex) ----
function initAccentPicker() {
  promo$$('[data-accent-row]').forEach((row) => {
    const hidden = promo$('[data-accent-color]', row);
    const custom = promo$('[data-accent-custom]', row);
    const setActive = (value) => {
      hidden.value = value || '';
      promo$$('[data-accent-swatch]', row).forEach((s) => s.classList.toggle('is-active', s.dataset.accentSwatch === value));
      if (value && value.startsWith('#')) custom.value = value.toLowerCase();
      else custom.value = '';
    };
    promo$$('[data-accent-swatch]', row).forEach((s) => {
      s.addEventListener('click', () => setActive(s.dataset.accentSwatch));
    });
    custom.addEventListener('change', () => {
      const v = custom.value.trim().toLowerCase();
      if (/^#[0-9a-f]{6}$/.test(v)) setActive(v);
      else if (hidden.value && hidden.value.startsWith('#')) custom.value = hidden.value.toLowerCase();
    });
    promo$('[data-accent-reset]', row).addEventListener('click', () => setActive('purple'));
  });
}

// Re-run description preview when the content format changes.
function initDescriptionFormat() {
  promo$$('[data-description-format]').forEach((sel) => {
    sel.addEventListener('change', () => {
      const textarea = sel.closest('[data-md-editor]')?.querySelector('textarea[data-md-input]');
      if (textarea) previewMarkdown(textarea, textarea.closest('[data-md-editor]')?.querySelector('.md-preview'));
    });
  });
}

// ---- Package duration: limited ↔ lifetime toggle + bonus preview ----
function initProductDuration() {
  promo$$('[data-pk-editor]').forEach((form) => {
    const radios = promo$$('[data-pk-duration-type]', form);
    const days = promo$('[data-pk-days]', form);
    const bonus = promo$('[data-pk-bonus]', form);
    const sample = promo$('[data-pk-duration-sample]', form);
    const reviewDur = promo$('[data-pk-duration]', form);
    if (!radios.length || !days || !bonus) return;

    const render = () => {
      const lifetime = radios.some((r) => r.checked && r.value === 'lifetime');
      days.disabled = lifetime;
      bonus.disabled = lifetime;
      const d = parseInt(days.value, 10) || 0;
      const b = parseInt(bonus.value, 10) || 0;
      let text, review;
      if (lifetime) {
        text = 'Lifetime — akses permanen; tidak memerlukan perpanjangan.';
        review = 'Lifetime';
      } else if (d > 0 && b > 0) {
        text = `${d} hari + ${b} hari bonus = ${d + b} hari`;
        review = `${d} hari + ${b} hari bonus`;
      } else if (d > 0) {
        text = `${d} hari`;
        review = `${d} hari`;
      } else {
        text = 'Masukkan durasi utama (maks 30 hari).';
        review = '—';
      }
      if (sample) sample.textContent = text;
      if (reviewDur) reviewDur.textContent = review;
    };

    radios.forEach((r) => r.addEventListener('change', render));
    [days, bonus].forEach((input) => input.addEventListener('input', render));
    render();
  });
}

function initGenerateCoupon() {
  promo$$('[data-generate-coupon]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const target = promo$('#' + btn.dataset.target);
      if (!target) return;
      btn.disabled = true;
      try {
        const res = await fetch(btn.dataset.url || '/admin/coupons/generate', {
          method: 'POST',
          headers: { 'X-CSRF-TOKEN': (promo$('meta[name=csrf-token]') || {}).content || '', 'Accept': 'application/json' },
        });
        if (res.ok) { const { code } = await res.json(); target.value = code; target.dispatchEvent(new Event('input', { bubbles: true })); }
      } finally { btn.disabled = false; }
    });
  });
}

function initMdEditor() {
  promo$$('[data-md-editor]').forEach((editor) => {
    if (editor.dataset.promoReady) return;
    editor.dataset.promoReady = '1';
    const form = editor.closest('form');
    const textarea = promo$('textarea[data-md-input]', editor);
    const toolbar = document.createElement('div');
    toolbar.className = 'md-toolbar';
    MD_BUTTONS.forEach((item) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'md-btn';
      btn.textContent = item.label;
      btn.title = item.title;
      btn.setAttribute('aria-label', item.title);
      btn.addEventListener('click', () => injectMarkdown(textarea, item));
      toolbar.append(btn);
    });
    editor.prepend(toolbar);

    const preview = document.createElement('div');
    preview.className = 'md-preview';
    editor.append(preview);
    if (!textarea.dataset.previewUrl) {
      textarea.dataset.previewUrl = (promo$('meta[name=md-preview-url]') || {}).content || '';
    }

    let timer = null;
    textarea.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(() => previewMarkdown(textarea, preview), 220);
    });
    previewMarkdown(textarea, preview);
  });
}

function init() {
  initCouponForm();
  initAccentPicker();
  initDescriptionFormat();
  initProductDuration();
  initGenerateCoupon();
  initMdEditor();
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
