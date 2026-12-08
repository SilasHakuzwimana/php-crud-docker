(() => {
    'use strict';
    document.documentElement.classList.add('js');

    const perPage = document.getElementById('per_page');
    perPage.addEventListener('change', () => document.getElementById('per-page-form').submit());

    const flash = document.getElementById('flash');
    if (flash) {
        const DISMISS_MS = 3000;
        let timer;
        const dismiss = () => {
            flash.classList.add('hide');
            // Remove after the fade (or immediately if transitions are off).
            setTimeout(() => flash.remove(), 300);
        };
        const start = () => { timer = setTimeout(dismiss, DISMISS_MS); };
        // Pause while the user hovers or focuses it, so it can still be read.
        flash.addEventListener('mouseenter', () => clearTimeout(timer));
        flash.addEventListener('mouseleave', start);
        flash.addEventListener('focusin',  () => clearTimeout(timer));
        flash.addEventListener('focusout', start);
        flash.querySelector('.toast-close').addEventListener('click', dismiss);
        start();
    }

    const dialog  = document.getElementById('confirm-dialog');
    const okBtn   = document.getElementById('confirm-ok');
    let pendingForm = null;

    document.querySelectorAll('.delete-form').forEach((form) => {
        form.addEventListener('submit', (ev) => {
            ev.preventDefault();
            const { name, email } = form.dataset;

            // Fallback for browsers without <dialog> support.
            if (typeof dialog.showModal !== 'function') {
                if (window.confirm(`Delete ${name} (${email})? This can't be undone.`)) form.submit();
                return;
            }

            pendingForm = form;
            // textContent (not innerHTML) so user data can never inject markup.
            document.getElementById('confirm-name').textContent  = name;
            document.getElementById('confirm-email').textContent = email;
            dialog.showModal();
            document.getElementById('confirm-cancel').focus(); // safe default
        });
    });

    okBtn.addEventListener('click', () => {
        if (!pendingForm) return;
        okBtn.disabled = true;
        okBtn.textContent = 'Deleting…';
        pendingForm.submit();
    });
    document.getElementById('confirm-cancel').addEventListener('click', () => dialog.close());
    // Click on the backdrop closes the dialog; Esc is handled natively.
    dialog.addEventListener('click', (ev) => { if (ev.target === dialog) dialog.close(); });
    dialog.addEventListener('close', () => { pendingForm = null; });

    const userForm = document.getElementById('user-form');
    const email    = document.getElementById('email');
    const emailErr = document.getElementById('email-error');
    const MAX      = email.maxLength > 0 ? email.maxLength : 100;
    // local@domain.tld — no spaces, one @, dotted domain, TLD of 2+ letters.
    const EMAIL_RE = /^[^\s@]+@[^\s@.]+(?:\.[^\s@.]+)*\.[a-z]{2,}$/i;
    let touched = email.getAttribute('aria-invalid') === 'true';

    function emailMessage(value) {
        if (value === '') return 'Email is required.';
        if (value.length > MAX) return `Email must be at most ${MAX} characters.`;
        if (/\.\./.test(value)) return 'Email cannot contain consecutive dots.';
        if (!EMAIL_RE.test(value)) return 'Please enter a valid email address (e.g. name@example.com).';
        return '';
    }

    function validateEmail() {
        const msg = emailMessage(email.value.trim());
        emailErr.textContent = msg;
        emailErr.hidden = msg === '';
        email.setAttribute('aria-invalid', msg ? 'true' : 'false');
        email.classList.toggle('is-valid', !msg);
        return !msg;
    }

    // Validate after the user leaves the field, then live while they fix it.
    email.addEventListener('blur', () => { touched = true; validateEmail(); });
    email.addEventListener('input', () => { if (touched) validateEmail(); });

    userForm.addEventListener('submit', (ev) => {
        touched = true;
        email.value = email.value.trim();
        if (!validateEmail()) {
            ev.preventDefault();
            email.focus();
        }
    });
})();
