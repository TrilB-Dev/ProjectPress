/* Detailed import outcomes for the active persistent manifest job. */
(function () {
  'use strict';
  const root = document.getElementById('projectpress-component-import');
  const cfg = window.ProjectPressSbomImport || {};
  if (!root || !cfg.ajaxUrl || !cfg.nonce) return;
  const panel = root.querySelector('[data-wizard-panel="6"] .row.g-3');
  if (!panel) return;
  const area = document.createElement('div'); area.className = 'col-12';
  const refresh = document.createElement('button'); refresh.type = 'button'; refresh.className = 'btn btn-outline-secondary mb-3'; refresh.textContent = 'Refresh results'; refresh.disabled = true;
  const summary = document.createElement('div'); summary.className = 'row g-2 mb-3'; summary.setAttribute('aria-live', 'polite');
  const notice = document.createElement('p'); notice.setAttribute('role', 'status');
  const tableArea = document.createElement('div'); tableArea.className = 'table-responsive';
  area.append(refresh, summary, notice, tableArea); panel.append(area);
  let uuid = null, busy = false;
  const request = async () => {
    const body = new URLSearchParams({ action: 'projectpress_sbom_manifest_status', nonce: cfg.nonce, job_uuid: uuid });
    const response = await fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body });
    const payload = await response.json();
    if (!response.ok || !payload.success) throw new Error(payload.data?.message || 'Could not retrieve results.');
    return payload.data;
  };
  const show = async () => {
    if (!uuid || busy) return; busy = true; refresh.disabled = true;
    try {
      const data = await request(); const items = data.items || [];
      const counts = items.reduce((acc, item) => { acc[item.status] = (acc[item.status] || 0) + 1; return acc; }, {});
      const success = (counts.completed || 0) + (counts.existing || 0);
      const unresolved = (counts.needs_resolution || 0) + (counts.needs_review || 0);
      const incomplete = (counts.pending || 0) + (counts.processing || 0);
      const failed = counts.failed || 0;
      summary.replaceChildren();
      [['Total', items.length], ['Imported or existing', success], ['Failed', failed], ['Needs review', unresolved], ['Remaining', incomplete]].forEach(([label, count]) => {
        const cell = document.createElement('div'); cell.className = 'col-6 col-lg-4';
        const card = document.createElement('div'); card.className = 'border rounded p-2';
        const strong = document.createElement('strong'); strong.className = 'd-block'; strong.textContent = String(count);
        const small = document.createElement('span'); small.className = 'small'; small.textContent = label;
        card.append(strong, small); cell.append(card); summary.append(cell);
      });
      const allDone = incomplete === 0 && failed === 0 && unresolved === 0;
      notice.textContent = allDone ? 'All packages have been processed successfully.' :
        incomplete ? 'Import is partially processed. Resume the batch to continue.' :
        'Processing has stopped, but failed or unresolved packages still need attention.';
      tableArea.replaceChildren();
      const table = document.createElement('table'); table.className = 'table table-sm';
      const header = document.createElement('thead'); const heading = document.createElement('tr');
      ['Package', 'Version', 'Outcome', 'Details'].forEach(label => { const th = document.createElement('th'); th.textContent = label; heading.append(th); });
      header.append(heading); table.append(header);
      const tbody = document.createElement('tbody');
      items.slice(0, 500).forEach(item => {
        const row = document.createElement('tr');
        [`${item.ecosystem}:${item.package_name}`, item.exact_version || 'Unresolved', item.status, item.result_message || ''].forEach(value => {
          const td = document.createElement('td'); td.textContent = String(value); row.append(td);
        }); tbody.append(row);
      });
      table.append(tbody); tableArea.append(table);
    } catch (error) { notice.textContent = error.message; }
    finally { busy = false; refresh.disabled = false; }
  };
  refresh.addEventListener('click', show);
  root.addEventListener('projectpress:sbom-manifest-job', event => {
    uuid = event.detail?.job_uuid || null; refresh.disabled = !uuid; show();
  });
  root.addEventListener('projectpress:sbom-manifest-refresh', show);
})();
