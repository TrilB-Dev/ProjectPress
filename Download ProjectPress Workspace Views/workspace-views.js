/* ProjectPress workspace presentation: client-side view switching and search only.
   Mutations must be wired to existing authenticated PHP handlers by GitHub Copilot. */
(() => {
  'use strict';
  document.querySelectorAll('[data-ppw-page]').forEach(root => {
    const page = root.dataset.ppwPage;
    const storageKey = `projectpress.workspace.view.${page}`;
    const buttons = [...root.querySelectorAll('[data-ppw-switch]')];
    const panels = [...root.querySelectorAll('[data-ppw-panel]')];
    const setView = view => {
      if (!panels.some(panel => panel.dataset.ppwPanel === view)) return;
      buttons.forEach(button => {
        const active = button.dataset.ppwSwitch === view;
        button.classList.toggle('is-active', active);
        button.setAttribute('aria-pressed', String(active));
      });
      panels.forEach(panel => panel.hidden = panel.dataset.ppwPanel !== view);
      try { localStorage.setItem(storageKey, view); } catch (_) {}
    };
    buttons.forEach(button => button.addEventListener('click', () => setView(button.dataset.ppwSwitch)));
    let preferred = root.dataset.ppwDefaultView;
    try { preferred = localStorage.getItem(storageKey) || preferred; } catch (_) {}
    setView(preferred);
    const search = root.querySelector('[data-ppw-search]');
    if (search) search.addEventListener('input', () => {
      const query = search.value.trim().toLocaleLowerCase();
      root.querySelectorAll('[data-ppw-record]').forEach(record => {
        record.hidden = query !== '' && !record.textContent.toLocaleLowerCase().includes(query);
      });
    });
  });
})();
