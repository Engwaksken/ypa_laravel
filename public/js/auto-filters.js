(function () {
    'use strict';

    const isFilterAction = (button) => {
        const label = button instanceof HTMLInputElement ? button.value : (button.getAttribute('aria-label') || button.textContent || '');
        return /^(filter|apply|search)$/i.test(label.replace(/\s+/g, ' ').trim());
    };
    const isResetLink = (link) => /^reset$/i.test((link.textContent || '').replace(/\s+/g, ' ').trim());

    document.querySelectorAll('form').forEach((form) => {
        if (form.method.toLowerCase() !== 'get') return;

        const submitButtons = Array.from(form.querySelectorAll('button:not([type]), button[type="submit"], input[type="submit"]'));
        const resetLinks = Array.from(form.querySelectorAll('a')).filter(isResetLink);
        const filterButtons = submitButtons.filter((button) => isFilterAction(button));
        if (!filterButtons.length && !resetLinks.length) return;

        form.dataset.autoFilter = 'true';
        filterButtons.forEach((button) => button.remove());
        resetLinks.forEach((link) => link.remove());

        let timer = null;
        const submit = () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(() => {
                if (form.dataset.autoFilterSubmitting === 'true') return;
                form.dataset.autoFilterSubmitting = 'true';
                if (typeof form.requestSubmit === 'function') form.requestSubmit();
                else form.submit();
            // A short pause per keystroke prevents full-page navigation after
            // the first character when someone types at a normal pace.
            }, 550);
        };

        form.addEventListener('input', (event) => {
            const field = event.target;
            if (!(field instanceof HTMLElement) || !field.matches('input:not([type="hidden"]):not([type="submit"]):not([type="button"]):not([type="reset"]), textarea')) return;
            submit();
        });

        form.addEventListener('change', (event) => {
            const field = event.target;
            if (!(field instanceof HTMLElement) || !field.matches('select, input[type="checkbox"], input[type="radio"], input[type="date"], input[type="month"], input[type="week"]')) return;
            submit();
        });

        form.addEventListener('submit', () => {
            window.clearTimeout(timer);
            form.dataset.autoFilterSubmitting = 'true';
        });
    });
})();
