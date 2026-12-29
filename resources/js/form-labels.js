const FIELDS = 'input:not([type="hidden"]), select, textarea';
let uid = 0;

// shortcut: links labels at runtime instead of adding for/id to ~240 Blade labels; move to markup when those forms are next touched.
export function linkFormLabels(root = document) {
    root.querySelectorAll('label:not([for])').forEach((label) => {
        if (label.querySelector(FIELDS)) return; // already wraps its field
        const fields = label.parentElement?.querySelectorAll(FIELDS) ?? [];
        if (fields.length !== 1) return; // ambiguous group: leave it alone
        const field = fields[0];
        if (!field.id) field.id = `field-${++uid}`;
        label.htmlFor = field.id;
    });
    root.querySelectorAll(FIELDS).forEach((field) => {
        if (field.labels?.length || field.hasAttribute('aria-label') || field.hasAttribute('aria-labelledby')) return;
        if (field.placeholder) field.setAttribute('aria-label', field.placeholder);
    });
}

// Inline browser validation bubble instead of a blocking alert().
export function flagField(field, message) {
    field.setCustomValidity(message);
    field.reportValidity();
    field.addEventListener('input', () => field.setCustomValidity(''), { once: true });
}

export function initializeFormLabels() {
    linkFormLabels();
    let queued = false;
    new MutationObserver(() => {
        if (queued) return;
        queued = true;
        requestAnimationFrame(() => { queued = false; linkFormLabels(); });
    }).observe(document.body, { childList: true, subtree: true });
    window.flagField = flagField;
}
