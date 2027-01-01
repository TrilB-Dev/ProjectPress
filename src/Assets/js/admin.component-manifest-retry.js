/* Per-item retry and exact-version resolution for reviewed manifest jobs. */
(function () {
  'use strict';
  const root = document.getElementById('projectpress-component-import');
  const cfg = window.ProjectPressSbomImport || {};
  if (!root || !cfg.ajaxUrl || !cfg.nonce) return;
  const review = root.querySelector('[data-wizard-panel="4"] .row.g-3');
  if (!review) return;
  const section = document.createElement('div'); section.className = 'col-12 mt-3';
  const heading = document.createElement('h6'); heading.textContent = 'Resolve or retry individual packages';
  const input = document.createElement('input'); input.type = 'text'; input.className = 'form-control mb-2'; input.placeholder = 'Import job UUID'; input.setAttribute('aria-label', 'Import job UUID');
  const load = document.createElement('button'); load.type = 'button'; load.className = 'btn btn-outline-secondary mb-2'; load.textContent = 'Load job items';
  const message = document.createElement('p'); message.setAttribute('role', 'status');
  const items = document.createElement('div'); items.className = 'table-responsive';
  section.append(heading, input, load, message, items); review.append(section);
  const request = async (action, values) => {
    const body = new URLSearchParams({ action, nonce: cfg.nonce, ...values });
    const response = await fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body });
    const payload = await response.json();
    if (!response.ok || !payload.success) throw new Error(payload.data?.message || 'Request failed.');
    return payload.data;
  };
  const refresh = async () => {
    const uuid = input.value.trim();
    if (!uuid) return;
    const state = await request('projectpress_sbom_manifest_status', { job_uuid: uuid });
    items.replaceChildren();
    const table = document.createElement('table'); table.className = 'table table-sm';
    const body = document.createElement('tbody');
    (state.items || []).filter(item => ['failed', 'needs_resolution', 'needs_review'].includes(item.status)).forEach(item => {
      const row = document.createElement('tr');
      const name = document.createElement('td'); name.textContent = `${item.ecosystem}:${item.package_name} (${item.status})`;
      const versionCell = document.createElement('td');
      const version = document.createElement('input'); version.type = 'text'; version.className = 'form-control form-control-sm'; version.value = item.exact_version || ''; version.placeholder = 'Exact version'; version.setAttribute('aria-label', `Exact version for ${item.package_name}`);
      versionCell.append(version);
      const action = document.createElement('td');
      const retry = document.createElement('button'); retry.type = 'button'; retry.className = 'btn btn-sm btn-outline-primary'; retry.textContent = 'Queue retry';
      retry.addEventListener('click', async () => {
        if (!window.confirm(`Retry ${item.package_name} using version ${version.value.trim()}?`)) return;
        retry.disabled = true;
        try {
          await request('projectpress_sbom_manifest_retry_item', { job_uuid: uuid, item_id: String(item.id), version: version.value.trim() });
          message.textContent = `${item.package_name} queued. Use Resume batch on the Import step.`;
          root.dispatchEvent(new CustomEvent('projectpress:sbom-manifest-refresh', { bubbles: true }));
          await refresh();
        } catch (error) { message.textContent = error.message; retry.disabled = false; }
      });
      action.append(retry); row.append(name, versionCell, action); body.append(row);
    });
    table.append(body); items.append(table);
    if (!body.children.length) message.textContent = 'No failed or unresolved items in this job.';
  };
  load.addEventListener('click', () => refresh().catch(error => { message.textContent = error.message; }));
  root.addEventListener('projectpress:sbom-manifest-job', event => {
    const uuid = event.detail?.job_uuid;
    if (!uuid) return;
    input.value = uuid;
    refresh().catch(error => { message.textContent = error.message; });
  });
})();
