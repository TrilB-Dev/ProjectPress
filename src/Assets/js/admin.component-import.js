/* ProjectPress SBOM import wizard: public registry search preview. */
(function () {
  'use strict';
  const root = document.getElementById('projectpress-component-import');
  if (!root) return;
  const cfg = window.ProjectPressSbomImport || {};
  const form = root.querySelector('[data-pp-wizard-form]');
  const registry = form && form.querySelector('[name="registry"]');
  const query = form && form.querySelector('[name="package_query"]');
  const source = form && form.querySelector('[name="source_type"]');
  if (!form || !registry || !query || !source) return;

  const area = document.createElement('section');
  area.className = 'mt-3';
  area.setAttribute('aria-live', 'polite');
  const button = document.createElement('button');
  button.type = 'button';
  button.className = 'btn btn-outline-primary';
  button.textContent = 'Search registry';
  const status = document.createElement('p');
  status.className = 'small text-secondary mt-2 mb-1';
  const results = document.createElement('div');
  results.className = 'list-group';
  area.append(button, status, results);
  query.closest('[data-wizard-field]').after(area);

  let controller = null;
  let selected = null;
  const text = (node, value) => { node.textContent = String(value || ''); };
  const request = async (action, values) => {
    if (!cfg.ajaxUrl || !cfg.nonce) throw new Error('Import AJAX is not configured.');
    const body = new URLSearchParams({ action, nonce: cfg.nonce, ...values });
    const response = await fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body, signal: controller.signal });
    const data = await response.json();
    if (!response.ok || !data.success) throw new Error(data.data?.message || 'Registry request failed.');
    return data.data;
  };
  button.addEventListener('click', async () => {
    if (source.value !== 'registry') { text(status, 'Choose Package Registry as the import source.'); return; }
    const term = query.value.trim();
    if (term.length < 2 || term.length > 120) { text(status, 'Enter 2 to 120 characters.'); return; }
    if (controller) controller.abort();
    controller = new AbortController();
    button.disabled = true;
    results.replaceChildren();
    text(status, 'Searching public packages...');
    try {
      const data = await request('projectpress_sbom_registry_search', { registry: registry.value, query: term, page_number: '1' });
      const items = Array.isArray(data.items) ? data.items.slice(0, 20) : [];
      text(status, items.length ? `${items.length} results. Select a package to preview its metadata.` : 'No packages found.');
      for (const item of items) {
        const row = document.createElement('div');
        row.className = 'list-group-item d-flex justify-content-between align-items-start gap-2';
        const details = document.createElement('div');
        const title = document.createElement('strong');
        text(title, item.name);
        const desc = document.createElement('p');
        desc.className = 'small mb-0 text-secondary';
        text(desc, item.description);
        details.append(title, desc);
        const select = document.createElement('button');
        select.type = 'button';
        select.className = 'btn btn-sm btn-outline-primary';
        text(select, 'Select');
        select.addEventListener('click', async () => {
          if (controller) controller.abort();
          controller = new AbortController();
          select.disabled = true;
          text(status, 'Retrieving package details...');
          try {
            selected = await request('projectpress_sbom_registry_fetch', { registry: registry.value, package: item.name, version: '' });
            text(status, `${selected.package_name} ${selected.version} selected for review. No component has been imported.`);
            root.dispatchEvent(new CustomEvent('projectpress:sbom-package-selected', { detail: selected, bubbles: true }));
          } catch (error) {
            if (error.name !== 'AbortError') text(status, error.message);
          } finally { select.disabled = false; }
        });
        row.append(details, select);
        results.append(row);
      }
    } catch (error) {
      if (error.name !== 'AbortError') text(status, error.message);
    } finally { button.disabled = false; }
  });
  // Prevent the preview-only wizard from posting to an unregistered admin-post action.
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    text(status, selected ? 'Import is not enabled yet. Review and persistence are still being connected.' : 'Select a package first.');
  });
})();
