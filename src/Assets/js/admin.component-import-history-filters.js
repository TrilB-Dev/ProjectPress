/* Filter the persisted import history rendered by ComponentImportHistoryModal. */
(function () {
  'use strict';
  document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('projectpress-sbom-import-history');
    const table = modal?.querySelector('.modal-body > .table-responsive > table');
    const body = table?.tBodies?.[0];
    if (!body || modal.querySelector('#pp-history-filters')) return;
    const bar = document.createElement('div');
    bar.id = 'pp-history-filters'; bar.className = 'row g-2 mb-3';
    bar.innerHTML = '<div class="col-12 col-md-5"><label class="form-label" for="pp-history-search">Search jobs and packages</label><input id="pp-history-search" type="search" class="form-control" placeholder="Job ID, package, version, result"></div><div class="col-6 col-md-3"><label class="form-label" for="pp-history-status">Job status</label><select id="pp-history-status" class="form-select"><option value="">All statuses</option></select></div><div class="col-6 col-md-4"><label class="form-label" for="pp-history-source">Source</label><select id="pp-history-source" class="form-select"><option value="">All sources</option></select></div><p class="col-12 small mb-0" id="pp-history-count" aria-live="polite"></p>';
    table.parentElement.before(bar);
    const search = bar.querySelector('#pp-history-search');
    const status = bar.querySelector('#pp-history-status');
    const source = bar.querySelector('#pp-history-source');
    const count = bar.querySelector('#pp-history-count');
    const rows = [...body.rows].filter(row => row.cells.length >= 7);
    const options = (select, values) => [...new Set(values.filter(Boolean))].sort().forEach(value => {
      const option = document.createElement('option'); option.value = value; option.textContent = value; select.append(option);
    });
    options(status, rows.map(row => row.cells[3].textContent.trim()));
    options(source, rows.map(row => row.cells[1].textContent.trim()));
    function filter() {
      const query = search.value.trim().toLocaleLowerCase();
      let visible = 0;
      rows.forEach(row => {
        const matches = (!query || row.textContent.toLocaleLowerCase().includes(query)) &&
          (!status.value || row.cells[3].textContent.trim() === status.value) &&
          (!source.value || row.cells[1].textContent.trim() === source.value);
        row.hidden = !matches;
        if (matches) visible++;
      });
      count.textContent = `${visible} of ${rows.length} recent import jobs shown.`;
    }
    search.addEventListener('input', filter);
    status.addEventListener('change', filter);
    source.addEventListener('change', filter);
    filter();
  });
})();
