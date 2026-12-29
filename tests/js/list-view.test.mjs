import test from 'node:test';
import assert from 'node:assert/strict';
import { labelTableCells, menuPosition, resolveListView } from '../../resources/js/list-view.js';

test('saved choice wins; otherwise phones get cards and larger screens get a table', () => {
    assert.equal(resolveListView('table', true), 'table');
    assert.equal(resolveListView('card', false), 'card');
    assert.equal(resolveListView(null, true), 'card');
    assert.equal(resolveListView('junk', false), 'table');
});

test('cells get header labels and roles, respecting colspan and existing labels', () => {
    const cell = (props = {}) => ({ colSpan: 1, dataset: {}, attrs: {}, ...props,
        hasAttribute(name) { return name in this.attrs; } });
    const row = [cell(), cell({ colSpan: 2 }), cell({ attrs: { 'data-label': 'x' } }), cell()];
    const empty = [cell({ colSpan: 5 })];
    const heads = ['Order', 'Customer', 'Product', 'Status', 'Actions'].map((textContent) => ({ textContent }));
    const table = { querySelectorAll: (s) => s === 'thead th' ? heads : [{ cells: row }, { cells: empty }] };
    labelTableCells({ querySelectorAll: () => [table] });

    assert.deepEqual(row.map((c) => c.dataset.label), ['Order', 'Customer', undefined, 'Actions']);
    assert.deepEqual(row.map((c) => c.dataset.cellRole), ['title', undefined, undefined, 'actions']);
    assert.equal(empty[0].dataset.cellRole, 'full');
});

test('row menu opens below its button, or above when the viewport bottom is near', () => {
    assert.equal(menuPosition({ top: 100, bottom: 136, right: 900 }, 1000, 800), 'right:100px; top:140px');
    assert.equal(menuPosition({ top: 700, bottom: 736, right: 990 }, 1000, 800), 'right:10px; bottom:104px');
    assert.equal(menuPosition({ top: 100, bottom: 136, right: 1000 }, 1000, 300), 'right:8px; top:140px');
});
