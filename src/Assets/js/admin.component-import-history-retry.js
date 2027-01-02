/* Retry and reopen persisted manifest jobs from Import History. */
(function () {
  'use strict';
  const modal = document.getElementById('projectpress-sbom-import-history');
  const cfg = window.ProjectPressSbomImport || {};
  if (!modal || !cfg.ajaxUrl || !cfg.nonce) return;
  const mainTable = modal.querySelector('.modal-body > .table-responsive > table');
  if (!mainTable) return;
  const message = document.createElement('p'); message.className = 'small mt-2'; message.setAttribute('role', 'status');
  modal.querySelector('.modal-body').append(message);
  const request = async (action, data) => {
    const body = new URLSearchParams({ action, nonce: cfg.nonce, ...data });
    const response = await fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body });
    const payload = await response.json();
    if (!response.ok || !payload.success) throw new Error(payload.data?.message || 'Request failed.');
    return payload.data;
  };
  const openJob = uuid => {
    const wizard = document.getElementById('projectpress-component-import');
    if (!wizard || !window.bootstrap?.Modal) { message.textContent = 'Import Wizard is unavailable.'; return; }
    const showWizard = () => {
      wizard.dispatchEvent(new CustomEvent('projectpress:sbom-open-job', { detail: { job_uuid: uuid }, bubbles: true }));
      window.bootstrap.Modal.getOrCreateInstance(wizard).show();
    };
    if (modal.classList.contains('show')) {
      modal.addEventListener('hidden.bs.modal', showWizard, { once: true });
      window.bootstrap.Modal.getOrCreateInstance(modal).hide();
    } else showWizard();
  };
  const retryable = new Set(['failed', 'needs_resolution', 'needs_review']);
  mainTable.querySelectorAll(':scope > tbody > tr').forEach(jobRow => {
    const uuid = jobRow.querySelector(':scope > td:first-child code')?.textContent?.trim();
    const details = jobRow.querySelector('details');
    if (!uuid || !details) return;
    const jobCell = jobRow.querySelector(':scope > td:first-child');
    const open = document.createElement('button'); open.type = 'button'; open.className = 'btn btn-sm btn-outline-secondary d-block mt-1'; open.textContent = 'Open in Wizard';
    open.addEventListener('click', () => openJob(uuid)); jobCell.append(open);
    const nested = details.querySelector('table'); if (!nested) return;
    const heading = document.createElement('th'); heading.textContent = 'Action'; nested.querySelector('thead tr')?.append(heading);
    nested.querySelectorAll('tbody tr').forEach(itemRow => {
      const cells = itemRow.querySelectorAll(':scope > td'); if (cells.length < 4) return;
      const action = document.createElement('td'); itemRow.append(action);
      if (!retryable.has(cells[2].textContent.trim())) return;
      const button = document.createElement('button'); button.type = 'button'; button.className = 'btn btn-sm btn-outline-primary'; button.textContent = 'Retry'; action.append(button);
      button.addEventListener('click', async () => {
        button.disabled = true;
        try {
          const state = await request('projectpress_sbom_manifest_status', { job_uuid: uuid });
          const label = cells[0].textContent.trim(), version = cells[1].textContent.trim();
          const item = (state.items || []).find(candidate => `${candidate.ecosystem}:${candidate.package_name}` === label && String(candidate.exact_version || '') === version && retryable.has(candidate.status));
          if (!item) throw new Error('This package is no longer retryable. Refresh Import History.');
          const proposed = window.prompt(`Exact version for ${label}:`, item.exact_version || '');
          if (proposed === null) return;
          const exact = proposed.trim(); if (!exact) throw new Error('Enter an exact version before retrying.');
          if (!window.confirm(`Queue ${label}@${exact} for retry?`)) return;
          await request('projectpress_sbom_manifest_retry_item', { job_uuid: uuid, item_id: String(item.id), version: exact });
          cells[1].textContent = exact; cells[2].textContent = 'pending'; cells[3].textContent = 'Queued for retry'; button.remove();
          message.textContent = `${label} queued in job ${uuid}. Use Open in Wizard to resume processing.`;
        } catch (error) { message.textContent = error.message; }
        finally { button.disabled = false; }
      });
    });
  });
})();
