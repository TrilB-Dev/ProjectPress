/* ProjectPress overview. Enqueue after Chart.js when available. */
(() => {
  'use strict';
  document.querySelectorAll('.pp-overview[data-project]').forEach(root => {
    const grid = root.querySelector('[data-pp-grid]');
    const cards = [...grid.querySelectorAll('[data-pp-widget]')];
    const project = root.dataset.project;
    const key = `projectpress.overview.${project}.${document.body.dataset.userId || 'browser'}`;
    const defaultOrder = cards.map(c => c.dataset.ppWidget);
    let editing = false;
    let saved = {};
    try { saved = JSON.parse(localStorage.getItem(key) || '{}') || {}; } catch (_) { saved = {}; }
    const apply = () => {
      const order = Array.isArray(saved.order) ? [...new Set([...saved.order, ...defaultOrder])] : defaultOrder;
      order.forEach(id => { const card = cards.find(c => c.dataset.ppWidget === id); if (card) grid.append(card); });
      cards.forEach(card => {
        const id = card.dataset.ppWidget;
        card.hidden = Array.isArray(saved.hidden) && saved.hidden.includes(id);
        card.dataset.width = String((saved.sizes || {})[id] || card.dataset.originalWidth || card.dataset.width);
        root.querySelectorAll('[data-pp-toggle]').forEach(input => { if (input.dataset.ppToggle === id) input.checked = !card.hidden; });
      });
    };
    cards.forEach(card => card.dataset.originalWidth = card.dataset.width);
    const persist = () => { saved.order = [...grid.children].map(c => c.dataset.ppWidget); saved.hidden = cards.filter(c => c.hidden).map(c => c.dataset.ppWidget); saved.sizes = Object.fromEntries(cards.map(c => [c.dataset.ppWidget, Number(c.dataset.width)])); try { localStorage.setItem(key, JSON.stringify(saved)); } catch (_) { } };
    root.querySelector('[data-pp-customise]').addEventListener('click', e => {
      editing = !editing; e.currentTarget.setAttribute('aria-expanded', String(editing));
      root.querySelector('[data-pp-picker]').hidden = !editing;
      root.querySelector('[data-pp-reset]').hidden = !editing;
      root.querySelectorAll('.pp-overview-card-tools').forEach(el => el.hidden = !editing);
    });
    root.querySelector('[data-pp-reset]').addEventListener('click', () => { saved = {}; try { localStorage.removeItem(key); } catch (_) { } apply(); });
    root.addEventListener('change', e => { if (!e.target.matches('[data-pp-toggle]')) return; const card = cards.find(c => c.dataset.ppWidget === e.target.dataset.ppToggle); if (card) { card.hidden = !e.target.checked; persist(); } });
    root.addEventListener('click', e => {
      const button = e.target.closest('[data-pp-move],[data-pp-resize],[data-pp-hide]'); if (!button) return;
      const card = button.closest('[data-pp-widget]');
      if (button.hasAttribute('data-pp-hide')) card.hidden = true;
      if (button.hasAttribute('data-pp-resize')) { const widths = [3, 4, 6, 12]; card.dataset.width = widths[(widths.indexOf(Number(card.dataset.width)) + 1) % widths.length]; }
      if (button.hasAttribute('data-pp-move')) { const delta = Number(button.dataset.ppMove); const sibling = delta < 0 ? card.previousElementSibling : card.nextElementSibling; if (sibling) delta < 0 ? grid.insertBefore(card, sibling) : grid.insertBefore(sibling, card); }
      persist(); apply();
    });
    apply();
  });
})();
