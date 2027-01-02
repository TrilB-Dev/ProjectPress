/* Stage 3: vendor connectivity controls; no arbitrary URL probing. */
(function () {
  'use strict';
  document.addEventListener('DOMContentLoaded', () => {
    const cfg = window.ProjectPressSbomImport;
    const modal = document.getElementById('projectpress-component-vendors');
    const rows = modal?.querySelector('#pp-vendor-rows');
    const feedback = modal?.querySelector('#pp-vendor-feedback');
    if (!cfg?.ajaxUrl || !cfg?.nonce || !rows || !feedback) return;
    const test = async (id, button) => {
      button.disabled = true;
      feedback.textContent = 'Checking saved vendor registry…';
      try {
        const body = new URLSearchParams({ action: 'projectpress_sbom_vendor_test', nonce: cfg.nonce, id: String(id) });
        const response = await fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body });
        const json = await response.json();
        if (!response.ok || !json.success) throw new Error(json.data?.message || 'Connection check failed.');
        feedback.textContent = json.data?.message || 'Connection check completed.';
      } catch (error) { feedback.textContent = error.message; }
      finally { button.disabled = false; }
    };
    // The existing vendor modal renders its rows asynchronously. Decorate each row
    // after loading, without changing its CRUD implementation.
    const decorate = () => {
      rows.querySelectorAll('tr').forEach(tr => {
        if (tr.querySelector('[data-vendor-test]')) return;
        const edit = tr.querySelector('button');
        const action = edit?.closest('td');
        if (!edit || !action) return;
        const button = document.createElement('button');
        button.type = 'button'; button.className = 'btn btn-sm btn-outline-secondary ms-2';
        button.textContent = 'Test connection'; button.dataset.vendorTest = '1';
        button.addEventListener('click', () => {
          // Reuse the existing Edit control to populate the saved vendor ID.
          edit.click();
          const id = Number(modal.querySelector('#pp-vendor-form [name="id"]')?.value);
          if (!Number.isSafeInteger(id) || id <= 0) { feedback.textContent = 'Save the vendor first.'; return; }
          test(id, button);
        });
        action.append(button);
      });
    };
    const observer = new MutationObserver(decorate);
    observer.observe(rows, { childList: true });
    decorate();
  });
})();
