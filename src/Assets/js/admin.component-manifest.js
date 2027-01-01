/* Manifest workflow embedded in the existing seven WizardHelper panels. */
(function () {
  'use strict';
  const root = document.getElementById('projectpress-component-import');
  const cfg = window.ProjectPressSbomImport || {};
  if (!root || !cfg.ajaxUrl || !cfg.nonce) return;
  const form = root.querySelector('[data-pp-wizard-form]');
  const panels = Array.from(root.querySelectorAll('[data-wizard-panel]'));
  if (!form || panels.length !== 7) return;
  // All writes happen through approved AJAX jobs, never the generic wizard submit.
  form.addEventListener('submit', e => e.preventDefault());
  const submit = form.querySelector('[data-wizard-submit]');
  if (submit) { submit.disabled = true; submit.hidden = true; }
  const slot = index => panels[index].querySelector('.row.g-3') || panels[index];
  const element = (tag, className, text) => { const node = document.createElement(tag); node.className = className; if (text) node.textContent = text; return node; };
  const source = element('div', 'col-12');
  const file = element('input', 'form-control mb-2'); file.type = 'file'; file.accept = '.json,.lock'; file.setAttribute('aria-label', 'Choose npm or Composer manifest');
  const upload = element('button', 'btn btn-outline-primary', 'Analyse manifest'); upload.type = 'button';
  source.append(file, upload); slot(0).append(source);
  const analyse = element('div', 'col-12'); analyse.setAttribute('aria-live', 'polite'); slot(1).append(analyse);
  const retrieve = element('div', 'col-12'); retrieve.textContent = 'Exact versions will be fetched from public npm or Packagist registries when importing.'; slot(2).append(retrieve);
  const match = element('div', 'col-12'); match.textContent = 'The importer checks canonical package identities and existing component versions before writing.'; slot(3).append(match);
  const review = element('div', 'col-12');
  const reviewList = element('div', 'table-responsive');
  const approve = element('button', 'btn btn-primary mt-2', 'Approve reviewed packages'); approve.type = 'button'; approve.disabled = true;
  review.append(reviewList, approve); slot(4).append(review);
  const importing = element('div', 'col-12');
  const resume = element('button', 'btn btn-outline-secondary mb-2', 'Resume batch'); resume.type = 'button'; resume.disabled = true;
  const progress = element('p', 'small'); progress.setAttribute('role', 'status'); importing.append(resume, progress); slot(5).append(importing);
  const results = element('div', 'col-12'); results.setAttribute('aria-live', 'polite'); slot(6).append(results);
  let uuid = null, busy = false;
  const request = async (action, values) => {
    const body = new FormData(); body.set('action', action); body.set('nonce', cfg.nonce);
    Object.entries(values).forEach(([key, value]) => body.set(key, value));
    const response = await fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body });
    const payload = await response.json();
    if (!response.ok || !payload.success) throw new Error(payload.data?.message || 'Import request failed.');
    return payload.data;
  };
  const table = items => {
    const wrapper = element('table', 'table table-sm');
    const header = element('thead', ''); const tr = element('tr', '');
    ['Package', 'Version', 'Scope', 'Status', 'Result'].forEach(label => { const th = element('th', '', label); tr.append(th); });
    header.append(tr); wrapper.append(header);
    const body = element('tbody', '');
    items.slice(0, 500).forEach(item => { const row = element('tr', '');
      [item.ecosystem + ':' + item.package_name, item.exact_version || 'Unresolved', item.dependency_scope, item.status, item.result_message || ''].forEach(value => row.append(element('td', '', String(value))));
      body.append(row);
    });
    wrapper.append(body); return wrapper;
  };
  const refresh = async () => {
    const state = await request('projectpress_sbom_manifest_status', { job_uuid: uuid });
    const items = state.items || [];
    reviewList.replaceChildren(table(items));
    const counts = items.reduce((acc, item) => { acc[item.status] = (acc[item.status] || 0) + 1; return acc; }, {});
    const summary = Object.entries(counts).map(([key, value]) => `${key}: ${value}`).join(', ');
    analyse.textContent = `${items.length} packages analysed. ${summary}`;
    results.replaceChildren(element('p', '', summary || 'No packages processed.'));
    if (counts.needs_resolution || counts.needs_review || counts.failed) {
      results.append(element('p', 'alert alert-warning', `${(counts.needs_resolution || 0) + (counts.needs_review || 0)} require manual review; ${counts.failed || 0} failed. These were not imported successfully.`));
    }
    return state;
  };
  upload.addEventListener('click', async () => {
    if (busy || !file.files.length) { analyse.textContent = 'Choose a manifest file first.'; return; }
    busy = true; upload.disabled = true; approve.disabled = true; resume.disabled = true;
    try { const staged = await request('projectpress_sbom_manifest_stage', { manifest: file.files[0] }); uuid = staged.job_uuid;
      const state = await refresh(); approve.disabled = !(state.items || []).some(item => item.status === 'pending');
      analyse.append(element('p', 'small', 'Review exact-version packages on the Review step. Unresolved constraints are excluded.'));
    } catch (error) { analyse.textContent = error.message; }
    finally { busy = false; upload.disabled = false; }
  });
  const run = async () => {
    if (busy || !uuid) return;
    busy = true; approve.disabled = true; resume.disabled = true;
    try {
      for (let i = 0; i < 1000; i++) {
        const batch = await request('projectpress_sbom_manifest_batch', { job_uuid: uuid, limit: '5' });
        await refresh(); progress.textContent = `${batch.remaining} processing items remaining; ${batch.recovered || 0} abandoned claims recovered.`;
        if (batch.finished) { progress.textContent = 'Processing finished. Check Results for unresolved or failed packages.'; return; }
        if (!(batch.outcomes || []).length) { progress.textContent = 'No progress. Wait for active claims or resume later.'; break; }
      }
    } catch (error) { progress.textContent = error.message; }
    finally { busy = false; resume.disabled = false; }
  };
  approve.addEventListener('click', async () => {
    if (busy || !uuid || !window.confirm('Import the reviewed exact-version packages into the Global Component Library?')) return;
    busy = true; approve.disabled = true;
    try { await request('projectpress_sbom_manifest_approve', { job_uuid: uuid, confirm: 'approve' }); }
    catch (error) { progress.textContent = error.message; busy = false; approve.disabled = false; return; }
    busy = false; await run();
  });
  resume.addEventListener('click', run);
})();
