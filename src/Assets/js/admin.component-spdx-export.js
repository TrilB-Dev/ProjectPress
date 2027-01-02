/* ProjectPress: administrator project SPDX 2.3 JSON export. */
(function () {
  'use strict';
  document.addEventListener('DOMContentLoaded', () => {
    const cfg = window.ProjectPressSbomImport;
    if (!cfg?.ajaxUrl || !cfg?.nonce || document.getElementById('pp-spdx-export-dialog')) return;
    const launch = document.createElement('button');
    launch.type = 'button'; launch.className = 'btn btn-outline-secondary ms-2';
    launch.textContent = 'Export SPDX 2.3 JSON';
    const dialog = document.createElement('div');
    dialog.id = 'pp-spdx-export-dialog'; dialog.className = 'modal fade'; dialog.tabIndex = -1;
    dialog.setAttribute('aria-labelledby', 'pp-spdx-export-title');
    dialog.innerHTML = '<div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="pp-spdx-export-title">Export project SBOM</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><form id="pp-spdx-export-form"><div class="modal-body"><label class="form-label" for="pp-spdx-project-id">Project ID</label><input class="form-control" id="pp-spdx-project-id" type="number" min="1" step="1" required><p class="form-text">Exports assigned component versions as SPDX 2.3 JSON.</p><p id="pp-spdx-export-feedback" role="status" aria-live="polite"></p></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button type="submit" class="btn btn-primary">Generate and download</button></div></form></div></div>';
    document.body.append(dialog);
    const heading = document.querySelector('.component-library-header, .page-title, h1');
    if (heading) heading.insertAdjacentElement('afterend', launch);
    const input = dialog.querySelector('#pp-spdx-project-id');
    const feedback = dialog.querySelector('#pp-spdx-export-feedback');
    const form = dialog.querySelector('#pp-spdx-export-form');
    const params = new URLSearchParams(window.location.search);
    const initial = Number(params.get('project_id') || params.get('project') || 0);
    if (Number.isSafeInteger(initial) && initial > 0) input.value = String(initial);
    launch.addEventListener('click', () => {
      if (window.bootstrap?.Modal) window.bootstrap.Modal.getOrCreateInstance(dialog).show();
      else feedback.textContent = 'Bootstrap modal is unavailable.';
    });
    form.addEventListener('submit', async event => {
      event.preventDefault();
      const projectId = Number(input.value);
      if (!Number.isSafeInteger(projectId) || projectId < 1) { feedback.textContent = 'Enter a valid project ID.'; return; }
      const button = form.querySelector('[type="submit"]'); button.disabled = true;
      feedback.textContent = 'Generating SPDX document…';
      try {
        const body = new URLSearchParams({ action: 'projectpress_sbom_spdx_export', nonce: cfg.nonce, project_id: String(projectId) });
        const response = await fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.data?.message || 'Export failed.');
        const json = result.data?.json;
        if (typeof json !== 'string' || !json.trim()) throw new Error('The export returned an empty document.');
        JSON.parse(json);
        const blob = new Blob([json], { type: 'application/spdx+json' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = /^project-[0-9]+-sbom\.spdx\.json$/.test(result.data.filename) ? result.data.filename : `project-${projectId}-sbom.spdx.json`;
        document.body.append(link); link.click(); link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
        feedback.textContent = 'SPDX document downloaded. Review validation results before distributing.';
      } catch (error) { feedback.textContent = error.message; }
      finally { button.disabled = false; }
    });
  });
})();
