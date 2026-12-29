import test from 'node:test';
import assert from 'node:assert/strict';
import { linkFormLabels } from '../../resources/js/form-labels.js';

const field = (props = {}) => ({ id: '', placeholder: '', labels: [], attrs: {}, ...props,
    hasAttribute(name) { return name in this.attrs; }, setAttribute(name, value) { this.attrs[name] = value; } });
const label = (parentFields, inner = null) => ({ htmlFor: '', querySelector: () => inner, parentElement: { querySelectorAll: () => parentFields } });

test('label links to the only field in its wrapper and keeps an existing id', () => {
    const a = field(), b = field({ id: 'qty' });
    const la = label([a]), lb = label([b]);
    linkFormLabels({ querySelectorAll: (s) => s.startsWith('label') ? [la, lb] : [] });
    assert.match(a.id, /^field-\d+$/); assert.equal(la.htmlFor, a.id);
    assert.equal(lb.htmlFor, 'qty');
});

test('ambiguous groups and wrapping labels are left alone; unlabeled fields get placeholder as name', () => {
    const r1 = field(), r2 = field(), search = field({ placeholder: 'Search by ticket code...' }), named = field({ placeholder: 'x', labels: [{}] });
    const group = label([r1, r2]), wrapping = label([r1], r1);
    linkFormLabels({ querySelectorAll: (s) => s.startsWith('label') ? [group, wrapping] : [search, named] });
    assert.equal(group.htmlFor, ''); assert.equal(wrapping.htmlFor, '');
    assert.equal(search.attrs['aria-label'], 'Search by ticket code...');
    assert.equal(named.attrs['aria-label'], undefined);
});
