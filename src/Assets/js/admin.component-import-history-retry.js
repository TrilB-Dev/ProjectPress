/* Retry failed and unresolved manifest items directly from Import History. */
(function () {
  'use strict';
  const modal = document.getElementById('projectpress-sbom-import-history');
  const cfg = window.ProjectPressSbomImport || {};
  if (!modal || !cfg.ajaxUrl || !cfg.nonce) return;
  const mainTable = modal.querySelector('.modal-body > .table-responsive > table');
  if (!mainTable) return;
  const message = document.createElement('p');
  message.className = 'small mt-2';
  message.setAttribute('role', 'status');
  modal.querySelector('.modal-body').append(message);
  const request = async (action, data) => {
    const body = new URLSearchParams({ action, nonce: cfg.nonce, ...data });
    const response = await fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body });
    const payload = await response.json();
    if (!response.ok || !payload.success) throw new Error(payload.data?.message || 'Request failed.');
    return payload.data;
  };
  const retryable = new Set(['failed', 'needs_resolution', 'needs_review']);
  const rows = mainTable.querySelectorAll(':scope > tbody > tr');
  rows.forEach(jobRow => {
    const uuid = jobRow.querySelector(':scope > td:first-child code')?.textContent?.trim();
    const details = jobRow.querySelector('details');
    if (!uuid || !details) return;
    const nested = details.querySelector('table');
    if (!nested) return;
    const heading = document.createElement('th'); heading.textContent = 'Action';
    nested.querySelector('thead tr')?.append(heading);
    nested.querySelectorAll('tbody tr').forEach(itemRow => {
      const cells = itemRow.querySelectorAll(':scope > td');
      if (cells.length < 4) return;
      const action = document.createElement('td'); itemRow.append(action);
      const status = cells[2].textContent.trim();
      if (!retryable.has(status)) return;
      const button = document.createElement('button');
      button.type = 'button'; button.className = 'btn btn-sm btn-outline-primary'; button.textContent = 'Retry';
      action.append(button);
      button.addEventListener('click', async () => {
        button.disabled = true;
        try {
          const state = await request('projectpress_sbom_manifest_status', { job_uuid: uuid });
          const label = cells[0].textContent.trim();
          const version = cells[1].textContent.trim();
          const item = (state.items || []).find(candidate => `${candidate.ecosystem}:${candidate.package_name}` === label &&
            String(candidate.exact_version || '') === version && retryable.has(candidate.status));
          if (!item) throw new Error('This package is no longer retryable. Refresh Import History.');
          const proposed = window.prompt(`Exact version for ${label}:`, item.exact_version || '');
          if (proposed === null) return;
          const exact = proposed.trim();
          if (!exact) throw new Error('Enter an exact version before retrying.');
          if (!window.confirm(`Queue ${label}@${exact} for retry?`)) return;
          await request('projectpress_sbom_manifest_retry_item', { job_uuid: uuid, item_id: String(item.id), version: exact });
          cells[1].textContent = exact;
          cells[2].textContent = 'pending';
          cells[3].textContent = 'Queued for retry';
          button.remove();
          message.textContent = `${label} queued in job ${uuid}. Open the Import Wizard to resume processing.`;
          const wizard = document.getElementById('projectpress-component-import');
          if (wizard) wizard.dispatchEvent(new CustomEvent('projectpress:sbom-manifest-job', { detail: { job_uuid: uuid }, bubbles: true }));
        } catch (error) { message.textContent = error.message; }
        finally { button.disabled = false; }
      });
    });
  });
})();
