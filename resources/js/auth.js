((window, document) => {
    'use strict';

    // Show / hide password or license key.
    document.querySelectorAll('[data-auth-toggle]').forEach((btn) => {
        const input = document.getElementById(btn.dataset.authToggle);
        if (!input) {
            return;
        }
        const label = btn.querySelector('[data-toggle-label]');

        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', String(show));
            if (label) {
                label.textContent = show ? 'Sembunyikan' : 'Tampilkan';
            }
        });
    });

    // Autofocus only for precise-pointer devices so the on-screen keyboard
    // does not jump open uninvited on touch screens.
    if (window.matchMedia('(pointer: fine)').matches) {
        const initial = document.querySelector('[data-auth-autofocus]');
        if (initial) {
            initial.focus();
        }
    }
})(window, document);
