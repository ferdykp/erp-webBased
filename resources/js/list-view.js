const KEY = 'beamCustom.listView';
const ACTIONS = /^(actions?|aksi)?$/i;

function storedView() {
    try { return window.localStorage.getItem(KEY); } catch (_) { return null; }
}

// Chosen view wins; otherwise cards on phones and a table elsewhere.
export function resolveListView(stored, isMobile) {
    return stored === 'table' || stored === 'card' ? stored : (isMobile ? 'card' : 'table');
}

// Card mode reads each cell's column name from data-label, so copy it from the header row.
export function labelTableCells(root = document) {
    root.querySelectorAll('table[data-list-table]').forEach((table) => {
        const heads = Array.from(table.querySelectorAll('thead th'), (th) => th.textContent.trim());
        table.querySelectorAll('tbody tr').forEach((row) => {
            let column = 0;
            Array.from(row.cells).forEach((cell, index) => {
                const head = heads[column] ?? '';
                if (!cell.dataset.cellRole) {
                    if (cell.colSpan > 1 && cell.colSpan >= heads.length) cell.dataset.cellRole = 'full'; // empty-state row
                    else if (index === 0) cell.dataset.cellRole = 'title';
                    else if (ACTIONS.test(head)) cell.dataset.cellRole = 'actions';
                }
                if (!cell.hasAttribute('data-label') && head) cell.dataset.label = head;
                column += cell.colSpan || 1;
            });
        });
    });
}

export function initializeListView() {
    const mobile = window.matchMedia('(max-width: 767px)');
    const apply = () => {
        const view = resolveListView(storedView(), mobile.matches);
        document.documentElement.dataset.listView = view;
        document.querySelectorAll('[data-list-view-toggle]').forEach((button) =>
            button.setAttribute('aria-pressed', String(button.dataset.listViewToggle === view)));
    };
    const refresh = () => { labelTableCells(); apply(); };

    refresh();
    mobile.addEventListener('change', apply);
    document.addEventListener('click', (event) => {
        const button = event.target instanceof Element && event.target.closest('[data-list-view-toggle]');
        if (!button) return;
        try { window.localStorage.setItem(KEY, button.dataset.listViewToggle); } catch (_) {}
        apply();
    });
    // Filters apply as soon as a status or date changes.
    document.addEventListener('change', (event) => {
        if (event.target instanceof Element && event.target.matches('[data-list-filters] [data-autosubmit]')) {
            event.target.form.requestSubmit();
        }
    });

    let queued = false;
    new MutationObserver(() => {
        if (queued) return;
        queued = true;
        requestAnimationFrame(() => { queued = false; refresh(); });
    }).observe(document.body, { childList: true, subtree: true });
}

// Row "⋯" menus are position:fixed so scrollable tables cannot clip them; open upward near the bottom.
export function menuPosition(rect, viewportWidth, viewportHeight, menuHeight = 280) {
    const right = Math.max(8, viewportWidth - rect.right);
    return rect.bottom + 4 + menuHeight > viewportHeight && rect.top > menuHeight
        ? `right:${right}px; bottom:${viewportHeight - rect.top + 4}px`
        : `right:${right}px; top:${rect.bottom + 4}px`;
}

export function rowMenu() {
    return {
        open: false,
        position: '',
        toggle() {
            this.open = !this.open;
            if (this.open) this.position = menuPosition(this.$refs.trigger.getBoundingClientRect(), window.innerWidth, window.innerHeight);
        },
        close() { this.open = false; },
    };
}
