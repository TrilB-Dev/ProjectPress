/* Dedicated read-only purchase and subscription views with navigation to entitlement editor. */
(function () {
  'use strict';
  const cfg = window.ProjectPressSbomImport;
  if (!cfg?.ajaxUrl || !cfg?.nonce || document.getElementById('pp-commercial-views')) return;
  const host = document.getElementById('pp-entitlement-modal');
  if (!host) return;
  const body = host.querySelector('.modal-body');
  if (!body) return;
  const section = document.createElement('section');
  section.id = 'pp-commercial-views'; section.className = 'mb-4';
  section.innerHTML = '<h3 class="fs-6">Commercial records</h3><div class="d-flex flex-wrap gap-2 mb-2"><button type="button" class="btn btn-outline-primary" data-view="purchases">Purchases</button><button type="button" class="btn btn-outline-primary" data-view="subscriptions">Subscriptions</button><select class="form-select w-auto" aria-label="Filter record status" id="pp-commercial-status"><option value="all">All statuses</option><option value="pending">Pending</option><option value="active">Active</option><option value="expired">Expired</option><option value="revoked">Revoked</option></select><button type="button" class="btn btn-outline-secondary" id="pp-commercial-refresh">Refresh</button></div><div class="table-responsive" id="pp-commercial-table"></div><p id="pp-commercial-notice" role="status" aria-live="polite"></p>';
  body.prepend(section);
  const tableHost = section.querySelector('#pp-commercial-table');
  const notice = section.querySelector('#pp-commercial-notice');
  const status = section.querySelector('#pp-commercial-status');
  let view = 'purchases';
  let requestId = 0;
  async function load() {
    const current = ++requestId;
    notice.textContent = 'Loading ' + view + '…';
    const payload = new URLSearchParams({ action: 'projectpress_sbom_commercial_list', nonce: cfg.nonce, view, status: status.value });
    try {
      const response = await fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: payload });
      const json = await response.json();
      if (!response.ok || !json.success) throw new Error(json.data?.message || 'Unable to load commercial records.');
      if (current !== requestId) return;
      const rows = json.data.items || [];
      tableHost.replaceChildren();
      const table = document.createElement('table'); table.className = 'table table-sm align-middle';
      const head = document.createElement('thead');
      const header = document.createElement('tr');
      ['ID', 'Component', 'Model', 'Scope', 'Status', 'Reference', 'Expires', 'Action'].forEach(text => {
        const th = document.createElement('th'); th.scope = 'col'; th.textContent = text; header.append(th);
      });
      head.append(header); table.append(head);
      const tbody = document.createElement('tbody');
      rows.forEach(row => {
        const tr = document.createElement('tr');
        ['id', 'component_id', 'commercial_model', 'scope', 'status', 'purchase_reference', 'valid_until'].forEach(key => {
          const td = document.createElement('td'); td.textContent = String(row[key] ?? ''); tr.append(td);
        });
        const td = document.createElement('td');
        const edit = document.createElement('button'); edit.type = 'button'; edit.className = 'btn btn-sm btn-outline-primary'; edit.textContent = 'Open';
        edit.addEventListener('click', () => {
          const component = host.querySelector('#pp-ent-component_id');
          if (component) { component.value = row.component_id; component.dispatchEvent(new Event('change')); }
          notice.textContent = 'Loaded component ' + row.component_id + '. Select Edit or Renew in its entitlement list.';
        });
        td.append(edit); tr.append(td); tbody.append(tr);
      });
      table.append(tbody); tableHost.append(table);
      notice.textContent = rows.length + ' records shown.' + (json.data.limited ? ' Results limited to the latest 500 records before filtering.' : '');
    } catch (error) { if (current === requestId) notice.textContent = error.message; }
  }
  section.querySelectorAll('[data-view]').forEach(button => button.addEventListener('click', () => {
    view = button.dataset.view;
    section.querySelectorAll('[data-view]').forEach(b => b.classList.toggle('active', b === button));
    load();
  }));
  status.addEventListener('change', load);
  section.querySelector('#pp-commercial-refresh').addEventListener('click', load);
  host.addEventListener('shown.bs.modal', load);
  section.querySelector('[data-view="purchases"]').classList.add('active');
})();
