/* ProjectPress SBOM: reviewed public registry package import. */
(function () {
  'use strict';
  const root = document.getElementById('projectpress-component-import');
  const cfg = window.ProjectPressSbomImport || {};
  if (!root || !cfg.ajaxUrl || !cfg.nonce) return;
  const form = root.querySelector('[data-pp-wizard-form]');
  const panels = [...root.querySelectorAll('[data-wizard-panel]')];
  const registry = form?.querySelector('[name="registry"]');
  const query = form?.querySelector('[name="package_query"]');
  const source = form?.querySelector('[name="source_type"]');
  if (!form || !registry || !query || !source || panels.length !== 7) return;
  const make = (tag, cls, label) => { const n = document.createElement(tag); n.className = cls; if (label) n.textContent = label; return n; };
  const place = (index, node) => (panels[index].querySelector('.row.g-3') || panels[index]).append(node);
  const area = make('div', 'col-12'); area.setAttribute('aria-live', 'polite');
  const search = make('button', 'btn btn-outline-primary', 'Search registry'); search.type = 'button';
  const status = make('p', 'small text-secondary mt-2'); const matches = make('div', 'list-group');
  area.append(search, status, matches); place(0, area);
  const details = make('div', 'col-12'); place(2, details);
  const comparison = make('div', 'col-12'); place(3, comparison);
  const review = make('div', 'col-12');
  const approve = make('button', 'btn btn-primary', 'Approve and import selected package'); approve.type = 'button'; approve.disabled = true;
  review.append(approve); place(4, review);
  const progress = make('p', 'col-12'); progress.setAttribute('role', 'status'); place(5, progress);
  const resultPanel = make('div', 'col-12'); resultPanel.setAttribute('aria-live', 'polite'); place(6, resultPanel);
  let selected = null, jobId = null, busy = false, abort = null;
  const request = async (action, values) => {
    const body = new URLSearchParams({ action, nonce: cfg.nonce, ...values });
    const response = await fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body });
    const payload = await response.json();
    if (!response.ok || !payload.success) throw new Error(payload.data?.message || 'Registry request failed.');
    return payload.data;
  };
  search.addEventListener('click', async () => {
    if (source.value !== 'registry') { status.textContent = 'Choose Package Registry first.'; return; }
    const term = query.value.trim();
    if (term.length < 2 || term.length > 120) { status.textContent = 'Enter 2 to 120 characters.'; return; }
    if (busy) return;
    busy = true; search.disabled = true; selected = null; jobId = null; approve.disabled = true; matches.replaceChildren();
    try {
      const data = await request('projectpress_sbom_registry_search', { registry: registry.value, query: term, page_number: '1' });
      const items = Array.isArray(data.items) ? data.items.slice(0, 20) : [];
      status.textContent = `${items.length} packages found.`;
      items.forEach(item => {
        const row = make('div', 'list-group-item d-flex justify-content-between align-items-center gap-2');
        const info = make('div', ''); info.append(make('strong', '', item.name), make('p', 'small mb-0', item.description || ''));
        const select = make('button', 'btn btn-sm btn-outline-primary', 'Select'); select.type = 'button';
        select.addEventListener('click', async () => {
          if (busy) return; busy = true; select.disabled = true;
          try {
            const metadata = await request('projectpress_sbom_registry_fetch', { registry: registry.value, package: item.name, version: '' });
            if (!metadata.package_name || !metadata.version) throw new Error('Registry did not return an exact package version.');
            selected = { registry: registry.value, name: metadata.package_name, version: metadata.version };
            jobId = null;
            details.textContent = `${selected.name} ${selected.version}: ${metadata.description || 'Public package metadata retrieved.'}`;
            comparison.textContent = 'Canonical component identity and version will be checked server-side during import.';
            status.textContent = `Selected ${selected.name} ${selected.version}. Review before importing.`;
            approve.disabled = false;
          } catch (error) { status.textContent = error.message; }
          finally { busy = false; select.disabled = false; }
        });
        row.append(info, select); matches.append(row);
      });
    } catch (error) { status.textContent = error.message; }
    finally { busy = false; search.disabled = false; }
  });
  approve.addEventListener('click', async () => {
    if (busy || !selected || source.value !== 'registry') return;
    if (!window.confirm(`Import ${selected.name} ${selected.version} into the Global Component Library?`)) return;
    busy = true; approve.disabled = true; progress.textContent = 'Staging and verifying package metadata...';
    try {
      if (!jobId) {
        const job = await request('projectpress_sbom_import_create', {});
        jobId = job.id;
      }
      const staged = await request('projectpress_sbom_import_stage', { job_id: jobId, registry: selected.registry, package: selected.name, version: selected.version });
      progress.textContent = `Approved ${staged.metadata.package_name} ${staged.metadata.version}; committing...`;
      const outcome = await request('projectpress_sbom_import_commit', { job_id: jobId });
      resultPanel.textContent = (outcome.results || []).map(r => `${r.status}: component ${r.component_id}, version ${r.version_id}`).join('; ') || 'Import completed.';
      progress.textContent = 'Import finished. Review the Results step.';
    } catch (error) { progress.textContent = error.message; approve.disabled = false; }
    finally { busy = false; }
  });
  form.addEventListener('submit', event => event.preventDefault());
})();
