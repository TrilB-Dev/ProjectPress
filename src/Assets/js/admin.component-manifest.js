/* Persistent manifest import workflow using the seven WizardHelper panels. */
(function () {
  'use strict';
  const root = document.getElementById('projectpress-component-import');
  const cfg = window.ProjectPressSbomImport || {};
  if (!root || !cfg.ajaxUrl || !cfg.nonce) return;
  const form = root.querySelector('[data-pp-wizard-form]');
  const panels = [...root.querySelectorAll('[data-wizard-panel]')];
  if (!form || panels.length !== 7) return;
  form.addEventListener('submit', e => e.preventDefault());
  const submit = form.querySelector('[data-wizard-submit]');
  if (submit) { submit.disabled = true; submit.hidden = true; }
  const slot = i => panels[i].querySelector('.row.g-3') || panels[i];
  const node = (tag, cls, value) => { const el = document.createElement(tag); el.className = cls; if (value) el.textContent = value; return el; };
  const source = node('div', 'col-12');
  const file = node('input', 'form-control mb-2'); file.type = 'file'; file.accept = '.json,.lock'; file.setAttribute('aria-label', 'Choose npm or Composer manifest');
  const upload = node('button', 'btn btn-outline-primary', 'Analyse manifest'); upload.type = 'button'; source.append(file, upload); slot(0).append(source);
  const analyse = node('div', 'col-12'); analyse.setAttribute('aria-live', 'polite'); slot(1).append(analyse);
  const retrieve = node('div', 'col-12', 'Exact package versions are retrieved from public registries during import.'); slot(2).append(retrieve);
  const match = node('div', 'col-12'); match.setAttribute('aria-live', 'polite'); slot(3).append(match);
  const review = node('div', 'col-12'); const reviewList = node('div', 'table-responsive');
  const approve = node('button', 'btn btn-primary mt-2', 'Approve reviewed packages'); approve.type = 'button'; approve.disabled = true;
  review.append(reviewList, approve); slot(4).append(review);
  const importing = node('div', 'col-12'); const resume = node('button', 'btn btn-outline-secondary mb-2', 'Resume batch'); resume.type = 'button'; resume.disabled = true;
  const progress = node('p', 'small'); progress.setAttribute('role', 'status'); importing.append(resume, progress); slot(5).append(importing);
  const results = node('div', 'col-12'); results.setAttribute('aria-live', 'polite'); slot(6).append(results);
  let uuid = null, busy = false, unsafeMatches = false;
  const request = async (action, values) => {
    const body = new FormData(); body.set('action', action); body.set('nonce', cfg.nonce);
    Object.entries(values).forEach(([key, value]) => body.set(key, value));
    const response = await fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body });
    const payload = await response.json();
    if (!response.ok || !payload.success) throw new Error(payload.data?.message || 'Import request failed.');
    return payload.data;
  };
  const table = (rows, columns) => {
    const table = node('table', 'table table-sm'); const head = node('thead', ''); const heading = node('tr', '');
    columns.forEach(([label]) => heading.append(node('th', '', label))); head.append(heading); table.append(head);
    const body = node('tbody', ''); rows.slice(0, 500).forEach(row => { const tr = node('tr', ''); columns.forEach(([, key]) => tr.append(node('td', '', String(row[key] ?? '')))); body.append(tr); });
    table.append(body); return table;
  };
  const preview = async () => {
    const data = await request('projectpress_sbom_manifest_match', { job_uuid: uuid });
    const rows = data.matches || [];
    unsafeMatches = rows.some(item => ['identity_conflict', 'missing_component', 'legacy_identity_review', 'slug_review'].includes(item.status));
    match.replaceChildren(node('p', '', Object.entries(data.counts || {}).map(([status, count]) => `${status}: ${count}`).join(', ')),
      table(rows, [['Package', 'package_name'], ['Version', 'exact_version'], ['Match', 'status'], ['Component ID', 'candidate_component_id']]));
    if (unsafeMatches) match.append(node('p', 'alert alert-warning', 'Identity conflicts or unverified legacy matches require manual resolution before approval.'));
    return data;
  };
  const refresh = async () => {
    const state = await request('projectpress_sbom_manifest_status', { job_uuid: uuid });
    const items = state.items || [];
    reviewList.replaceChildren(table(items.map(item => ({ ...item, package: `${item.ecosystem}:${item.package_name}`, exact_version: item.exact_version || 'Unresolved' })),
      [['Package', 'package'], ['Version', 'exact_version'], ['Scope', 'dependency_scope'], ['Status', 'status'], ['Result', 'result_message']]));
    const counts = items.reduce((acc, item) => { acc[item.status] = (acc[item.status] || 0) + 1; return acc; }, {});
    const summary = Object.entries(counts).map(([key, count]) => `${key}: ${count}`).join(', ');
    analyse.textContent = `${items.length} packages analysed. ${summary}`;
    results.replaceChildren(node('p', '', summary || 'No packages processed.'));
    if (counts.needs_resolution || counts.needs_review || counts.failed) {
      results.append(node('p', 'alert alert-warning', `${(counts.needs_resolution || 0) + (counts.needs_review || 0)} require manual review; ${counts.failed || 0} failed.`));
    }
    return state;
  };
  const selectJob = async job => {
    uuid = job; root.dispatchEvent(new CustomEvent('projectpress:sbom-manifest-job', { detail: { job_uuid: uuid }, bubbles: true }));
    const state = await refresh(); await preview();
    approve.disabled = unsafeMatches || !(state.items || []).some(item => item.status === 'pending') || state.job.status !== 'review';
    resume.disabled = !['approved', 'processing'].includes(state.job.status);
    return state;
  };
  // External navigation from Import History must update the wizard's internal job UUID,
  // not merely the retry panel's input. This is a separate event to avoid recursion.
  root.addEventListener('projectpress:sbom-open-job', event => {
    const job = event.detail?.job_uuid;
    if (!job || busy) return;
    selectJob(job).catch(error => { progress.textContent = error.message; });
  });
  upload.addEventListener('click', async () => {
    if (busy || !file.files.length) { analyse.textContent = 'Choose a manifest file first.'; return; }
    busy = true; upload.disabled = true; approve.disabled = true; resume.disabled = true;
    try { const staged = await request('projectpress_sbom_manifest_stage', { manifest: file.files[0] }); await selectJob(staged.job_uuid); }
    catch (error) { analyse.textContent = error.message; }
    finally { busy = false; upload.disabled = false; }
  });
  root.addEventListener('projectpress:sbom-manifest-refresh', () => { if (uuid) selectJob(uuid).catch(error => { progress.textContent = error.message; }); });
  const run = async () => {
    if (busy || !uuid) return; busy = true; approve.disabled = true; resume.disabled = true;
    try { for (let i = 0; i < 1000; i++) {
      const batch = await request('projectpress_sbom_manifest_batch', { job_uuid: uuid, limit: '5' });
      await refresh(); progress.textContent = `${batch.remaining} processing items remaining; ${batch.recovered || 0} claims recovered.`;
      if (batch.finished) { progress.textContent = 'Processing finished. Review the Results step.'; return; }
      if (!(batch.outcomes || []).length) { progress.textContent = 'No progress. Resume after active claims finish.'; break; }
    }} catch (error) { progress.textContent = error.message; }
    finally { busy = false; resume.disabled = false; }
  };
  approve.addEventListener('click', async () => {
    if (busy || !uuid || unsafeMatches || !window.confirm('Import reviewed exact-version packages into the Global Component Library?')) return;
    busy = true; approve.disabled = true;
    try { await request('projectpress_sbom_manifest_approve', { job_uuid: uuid, confirm: 'approve' }); }
    catch (error) { progress.textContent = error.message; busy = false; approve.disabled = false; return; }
    busy = false; await run();
  });
  resume.addEventListener('click', run);
})();
