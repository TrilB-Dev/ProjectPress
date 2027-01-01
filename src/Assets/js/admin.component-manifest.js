/* ProjectPress persistent manifest import workflow. */
(function () {
  'use strict';
  const root = document.getElementById('projectpress-component-import');
  const cfg = window.ProjectPressSbomImport || {};
  if (!root || !cfg.ajaxUrl || !cfg.nonce) return;
  const form = root.querySelector('[data-pp-wizard-form]');
  if (!form) return;
  const panel = document.createElement('section');
  panel.className = 'border rounded p-3 my-3';
  const heading = document.createElement('h6'); heading.textContent = 'Manifest import: review and process';
  const file = document.createElement('input'); file.type = 'file'; file.className = 'form-control mb-2';
  file.accept = '.json,.lock'; file.setAttribute('aria-label', 'Choose package or Composer manifest');
  const upload = document.createElement('button'); upload.type = 'button'; upload.className = 'btn btn-outline-primary me-2'; upload.textContent = 'Analyse manifest';
  const approve = document.createElement('button'); approve.type = 'button'; approve.className = 'btn btn-primary me-2'; approve.textContent = 'Approve and import'; approve.disabled = true;
  const resume = document.createElement('button'); resume.type = 'button'; resume.className = 'btn btn-outline-secondary'; resume.textContent = 'Resume batch'; resume.disabled = true;
  const status = document.createElement('p'); status.className = 'mt-3 mb-2'; status.setAttribute('role', 'status');
  const list = document.createElement('div'); list.className = 'table-responsive';
  panel.append(heading, file, upload, approve, resume, status, list);
  form.prepend(panel);
  let uuid = null, busy = false;
  const setStatus = message => { status.textContent = message; };
  const request = async (action, data) => {
    const body = new FormData(); body.set('action', action); body.set('nonce', cfg.nonce);
    for (const [key, value] of Object.entries(data)) body.set(key, value);
    const response = await fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body });
    const payload = await response.json();
    if (!response.ok || !payload.success) throw new Error(payload.data?.message || 'Import request failed.');
    return payload.data;
  };
  const render = items => {
    list.replaceChildren();
    const table = document.createElement('table'); table.className = 'table table-sm';
    const head = document.createElement('thead'); const tr = document.createElement('tr');
    ['Package', 'Version', 'Scope', 'Status', 'Result'].forEach(label => { const th = document.createElement('th'); th.textContent = label; tr.append(th); });
    head.append(tr); table.append(head);
    const body = document.createElement('tbody');
    items.slice(0, 500).forEach(item => {
      const row = document.createElement('tr');
      [item.ecosystem + ':' + item.package_name, item.exact_version || 'Unresolved', item.dependency_scope, item.status, item.result_message || ''].forEach(value => {
        const cell = document.createElement('td'); cell.textContent = String(value); row.append(cell);
      }); body.append(row);
    });
    table.append(body); list.append(table);
  };
  const refresh = async () => {
    const data = await request('projectpress_sbom_manifest_status', { job_uuid: uuid });
    render(data.items || []);
    const counts = (data.items || []).reduce((acc, item) => { acc[item.status] = (acc[item.status] || 0) + 1; return acc; }, {});
    setStatus('Job ' + uuid + ': ' + Object.entries(counts).map(([key, count]) => key + ' ' + count).join(', '));
    return data;
  };
  upload.addEventListener('click', async () => {
    if (busy || !file.files.length) { setStatus('Choose a manifest file first.'); return; }
    busy = true; upload.disabled = true; approve.disabled = true; resume.disabled = true;
    try {
      const staged = await request('projectpress_sbom_manifest_stage', { manifest: file.files[0] });
      uuid = staged.job_uuid;
      const data = await refresh();
      approve.disabled = !(data.items || []).some(item => item.status === 'pending');
      setStatus('Review the listed packages before approving. Unresolved versions will not be imported.');
    } catch (error) { setStatus(error.message); }
    finally { busy = false; upload.disabled = false; }
  });
  const run = async () => {
    if (busy || !uuid) return;
    busy = true; approve.disabled = true; resume.disabled = true;
    try {
      for (let i = 0; i < 1000; i++) {
        const result = await request('projectpress_sbom_manifest_batch', { job_uuid: uuid, limit: '5' });
        await refresh();
        if (result.finished || result.remaining === 0) { setStatus('Import processing complete. Review the package results above.'); return; }
        if (!(result.outcomes || []).length) { setStatus('No progress. Check processing items before resuming.'); break; }
      }
    } catch (error) { setStatus(error.message); }
    finally { busy = false; resume.disabled = false; }
  };
  approve.addEventListener('click', async () => {
    if (busy || !uuid || !window.confirm('Import the reviewed exact-version packages into the Global Component Library?')) return;
    busy = true; approve.disabled = true;
    try { await request('projectpress_sbom_manifest_approve', { job_uuid: uuid, confirm: 'approve' }); }
    catch (error) { setStatus(error.message); busy = false; approve.disabled = false; return; }
    busy = false; await run();
  });
  resume.addEventListener('click', run);
})();
