/* ProjectPress Stage 2: administrator entitlement editor. */
(function () {
  'use strict';
  const cfg = window.ProjectPressSbomImport;
  if (!cfg?.ajaxUrl || !cfg?.nonce || document.getElementById('pp-entitlement-modal')) return;
  const launch = document.createElement('button'); launch.type = 'button'; launch.className = 'btn btn-outline-primary ms-2'; launch.textContent = 'Purchases & Subscriptions';
  const modal = document.createElement('div'); modal.id = 'pp-entitlement-modal'; modal.className = 'modal fade'; modal.tabIndex = -1;
  modal.setAttribute('aria-labelledby', 'pp-entitlement-title');
  modal.innerHTML = '<div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="pp-entitlement-title">Commercial Entitlements</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><form id="pp-entitlement-form" class="row g-3"></form><hr><div id="pp-entitlement-list" class="table-responsive"></div><p id="pp-entitlement-message" role="status" aria-live="polite"></p></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button type="submit" form="pp-entitlement-form" class="btn btn-primary">Save entitlement</button></div></div></div>';
  document.body.append(modal);
  const heading = document.querySelector('.component-library-header, .page-title, h1'); if (heading) heading.insertAdjacentElement('afterend', launch);
  const form = modal.querySelector('#pp-entitlement-form'); const list = modal.querySelector('#pp-entitlement-list'); const message = modal.querySelector('#pp-entitlement-message');
  const fields = [
    ['id', 'Record ID (blank for new)', 'number'], ['component_id', 'Component ID', 'number'], ['component_version_id', 'Version ID (optional)', 'number'],
    ['project_id', 'Project ID (for project scope)', 'number'], ['commercial_model', 'Commercial model', 'select', ['free','free_restricted','single_purchase','single_purchase_restricted','perpetual_reusable','subscription']],
    ['scope', 'Scope', 'select', ['project','global']], ['status', 'Status', 'select', ['pending','active','expired','revoked']],
    ['purchase_reference', 'Purchase / subscription reference', 'text'], ['vendor_id', 'Vendor ID (optional)', 'number'],
    ['cost_minor', 'Cost in minor units', 'number'], ['currency', 'Currency', 'text'],
    ['valid_from', 'Valid from (UTC)', 'text'], ['valid_until', 'Valid until (UTC)', 'text'], ['restrictions_approved', 'Restrictions approved', 'checkbox']
  ];
  const controls = {};
  fields.forEach(([name, label, type, options]) => {
    const wrap = document.createElement('div'); wrap.className = type === 'checkbox' ? 'col-12' : 'col-12 col-md-6';
    const lbl = document.createElement('label'); lbl.className = 'form-label'; lbl.textContent = label;
    const control = document.createElement(type === 'select' ? 'select' : 'input'); control.name = name; control.id = `pp-ent-${name}`; control.className = type === 'select' ? 'form-select' : 'form-control';
    if (type !== 'select') control.type = type;
    if (type === 'checkbox') { control.className = 'form-check-input ms-2'; }
    if (type === 'select') options.forEach(value => { const option = document.createElement('option'); option.value = value; option.textContent = value.replaceAll('_', ' '); control.append(option); });
    lbl.htmlFor = control.id; wrap.append(lbl, control); form.append(wrap); controls[name] = control;
  });
  controls.currency.value = 'GBP'; controls.cost_minor.value = '0';
  const request = async (action, values) => {
    const body = new URLSearchParams({ action, nonce: cfg.nonce, ...values });
    const response = await fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body }); const data = await response.json();
    if (!response.ok || !data.success) throw new Error(data.data?.message || 'Request failed'); return data.data;
  };
  const load = async () => {
    const component_id = controls.component_id.value.trim(); if (!component_id) { list.textContent = 'Enter a component ID to view its entitlements.'; return; }
    const data = await request('projectpress_sbom_entitlements_list', { component_id });
    list.replaceChildren(); const table = document.createElement('table'); table.className = 'table table-sm';
    const tbody = document.createElement('tbody'); (data.items || []).forEach(row => {
      const tr = document.createElement('tr'); ['id','commercial_model','scope','status','purchase_reference','valid_until'].forEach(key => { const td = document.createElement('td'); td.textContent = String(row[key] ?? ''); tr.append(td); });
      const cell = document.createElement('td'); const edit = document.createElement('button'); edit.type = 'button'; edit.className = 'btn btn-sm btn-outline-primary'; edit.textContent = 'Edit';
      edit.addEventListener('click', () => fields.forEach(([key, , type]) => { if (type === 'checkbox') controls[key].checked = Number(row[key]) === 1; else controls[key].value = row[key] ?? ''; }));
      cell.append(edit); tr.append(cell); tbody.append(tr);
    }); table.append(tbody); list.append(table);
  };
  controls.component_id.addEventListener('change', () => load().catch(e => { message.textContent = e.message; }));
  form.addEventListener('submit', async e => {
    e.preventDefault(); const values = {}; fields.forEach(([name, , type]) => { values[name] = type === 'checkbox' ? (controls[name].checked ? '1' : '0') : controls[name].value; });
    try { await request('projectpress_sbom_entitlements_save', values); message.textContent = 'Entitlement saved.'; await load(); }
    catch (error) { message.textContent = error.message; }
  });
  launch.addEventListener('click', () => { if (window.bootstrap?.Modal) window.bootstrap.Modal.getOrCreateInstance(modal).show(); else message.textContent = 'Bootstrap modal is unavailable.'; });
})();
