/* ProjectPress: commercial entitlement management and verified subscription renewals. */
(function () {
  'use strict';
  const cfg = window.ProjectPressSbomImport;
  if (!cfg?.ajaxUrl || !cfg?.nonce || document.getElementById('pp-entitlement-modal')) return;
  const launch = document.createElement('button');
  launch.type = 'button'; launch.className = 'btn btn-outline-primary ms-2'; launch.textContent = 'Purchases & Subscriptions';
  const modal = document.createElement('div');
  modal.id = 'pp-entitlement-modal'; modal.className = 'modal fade'; modal.tabIndex = -1;
  modal.setAttribute('aria-labelledby', 'pp-entitlement-title');
  modal.innerHTML = '<div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="pp-entitlement-title">Commercial Entitlements</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><form id="pp-entitlement-form" class="row g-3"></form><hr><div id="pp-entitlement-list" class="table-responsive"></div><section id="pp-renewal-section" hidden><hr><h3 class="fs-6">Renew subscription</h3><form id="pp-renewal-form" class="row g-3"><div class="col-md-4"><label class="form-label" for="pp-renewal-id">Entitlement ID</label><input id="pp-renewal-id" class="form-control" readonly></div><div class="col-md-4"><label class="form-label" for="pp-renewal-expiry">New expiry (UTC, YYYY-MM-DD HH:MM:SS)</label><input id="pp-renewal-expiry" class="form-control" required placeholder="YYYY-MM-DD HH:MM:SS"></div><div class="col-md-4"><label class="form-label" for="pp-renewal-reference">Verified renewal reference</label><input id="pp-renewal-reference" class="form-control" required></div><div class="col-12 form-check ms-2"><input type="checkbox" id="pp-renewal-verified" class="form-check-input" required><label class="form-check-label" for="pp-renewal-verified">I have independently verified the renewal/payment</label></div><div class="col-12"><button type="submit" class="btn btn-warning">Confirm renewal</button><button type="button" id="pp-renewal-cancel" class="btn btn-outline-secondary ms-2">Cancel</button></div></form></section><p id="pp-entitlement-message" role="status" aria-live="polite"></p></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button type="submit" form="pp-entitlement-form" class="btn btn-primary">Save entitlement</button></div></div></div>';
  document.body.append(modal);
  const heading = document.querySelector('.component-library-header, .page-title, h1');
  if (heading) heading.insertAdjacentElement('afterend', launch);
  const form = modal.querySelector('#pp-entitlement-form');
  const list = modal.querySelector('#pp-entitlement-list');
  const message = modal.querySelector('#pp-entitlement-message');
  const renewal = modal.querySelector('#pp-renewal-section');
  const renewalForm = modal.querySelector('#pp-renewal-form');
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
    const control = document.createElement(type === 'select' ? 'select' : 'input');
    control.name = name; control.id = `pp-ent-${name}`; control.className = type === 'select' ? 'form-select' : 'form-control';
    if (type !== 'select') control.type = type;
    if (type === 'checkbox') control.className = 'form-check-input ms-2';
    if (type === 'select') options.forEach(value => { const option = document.createElement('option'); option.value = value; option.textContent = value.replaceAll('_', ' '); control.append(option); });
    lbl.htmlFor = control.id; wrap.append(lbl, control); form.append(wrap); controls[name] = control;
  });
  controls.currency.value = 'GBP'; controls.cost_minor.value = '0';
  const request = async (action, values) => {
    const body = new URLSearchParams({ action, nonce: cfg.nonce, ...values });
    const response = await fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body });
    const data = await response.json();
    if (!response.ok || !data.success) throw new Error(data.data?.message || 'Request failed');
    return data.data;
  };
  const load = async () => {
    const component_id = controls.component_id.value.trim();
    if (!component_id) { list.textContent = 'Enter a component ID to view its entitlements.'; return; }
    const data = await request('projectpress_sbom_entitlements_list', { component_id });
    list.replaceChildren();
    const table = document.createElement('table'); table.className = 'table table-sm align-middle';
    const caption = document.createElement('caption'); caption.textContent = 'Entitlements for component ' + component_id; table.append(caption);
    const tbody = document.createElement('tbody');
    (data.items || []).forEach(row => {
      const tr = document.createElement('tr');
      ['id','commercial_model','scope','status','purchase_reference','valid_until'].forEach(key => {
        const td = document.createElement('td'); td.textContent = String(row[key] ?? ''); tr.append(td);
      });
      const cell = document.createElement('td');
      const edit = document.createElement('button'); edit.type = 'button'; edit.className = 'btn btn-sm btn-outline-primary'; edit.textContent = 'Edit';
      edit.addEventListener('click', () => fields.forEach(([key, , type]) => {
        if (type === 'checkbox') controls[key].checked = Number(row[key]) === 1;
        else controls[key].value = row[key] ?? '';
      }));
      cell.append(edit);
      if (row.commercial_model === 'subscription' && row.status !== 'revoked') {
        const renew = document.createElement('button'); renew.type = 'button'; renew.className = 'btn btn-sm btn-outline-warning ms-2'; renew.textContent = 'Renew';
        renew.addEventListener('click', () => {
          renewal.hidden = false;
          modal.querySelector('#pp-renewal-id').value = String(row.id);
          modal.querySelector('#pp-renewal-expiry').value = '';
          modal.querySelector('#pp-renewal-reference').value = '';
          modal.querySelector('#pp-renewal-verified').checked = false;
          message.textContent = 'Renewal must extend the existing expiry and be independently verified.';
          renewal.scrollIntoView({ block: 'nearest' });
        });
        cell.append(renew);
      }
      tr.append(cell); tbody.append(tr);
    });
    table.append(tbody); list.append(table);
  };
  controls.component_id.addEventListener('change', () => load().catch(e => { message.textContent = e.message; }));
  form.addEventListener('submit', async e => {
    e.preventDefault();
    const values = {}; fields.forEach(([name, , type]) => { values[name] = type === 'checkbox' ? (controls[name].checked ? '1' : '0') : controls[name].value; });
    try { await request('projectpress_sbom_entitlements_save', values); message.textContent = 'Entitlement saved.'; await load(); }
    catch (error) { message.textContent = error.message; }
  });
  modal.querySelector('#pp-renewal-cancel').addEventListener('click', () => { renewal.hidden = true; });
  renewalForm.addEventListener('submit', async e => {
    e.preventDefault();
    const id = modal.querySelector('#pp-renewal-id').value;
    const valid_until = modal.querySelector('#pp-renewal-expiry').value.trim();
    const purchase_reference = modal.querySelector('#pp-renewal-reference').value.trim();
    const verified = modal.querySelector('#pp-renewal-verified').checked;
    if (!/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(valid_until) || !purchase_reference || !verified) {
      message.textContent = 'Enter an exact UTC expiry, a renewal reference and confirm verification.'; return;
    }
    if (!window.confirm('Confirm that this subscription renewal has been verified and should become active?')) return;
    const submit = renewalForm.querySelector('[type="submit"]'); submit.disabled = true;
    try {
      await request('projectpress_sbom_subscription_renew', { id, valid_until, purchase_reference, verified: 'yes' });
      renewal.hidden = true; message.textContent = 'Subscription renewed successfully.'; await load();
    } catch (error) { message.textContent = error.message; }
    finally { submit.disabled = false; }
  });
  launch.addEventListener('click', () => {
    if (window.bootstrap?.Modal) window.bootstrap.Modal.getOrCreateInstance(modal).show();
    else message.textContent = 'Bootstrap modal is unavailable.';
  });
})();
