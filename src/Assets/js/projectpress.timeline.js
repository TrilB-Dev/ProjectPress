/** DataTables companion timeline. DataTables remains sole owner of the left table. */
const DAY = 86400000;
const day = (s) => { const n = Date.parse(`${String(s).slice(0, 10)}T00:00:00Z`); return Number.isFinite(n) ? Math.floor(n / DAY) : null; };
const iso = (n) => new Date(n * DAY).toISOString().slice(0, 10);
const el = (tag, cls, text) => { const node = document.createElement(tag); if (cls) node.className = cls; if (text !== undefined) node.textContent = String(text); return node; };
export class ProjectPressTimeline {
  constructor(root, table) {
    this.root = root; this.table = table;
    this.body = root.querySelector('.roadmap-timeline-body');
    this.header = root.querySelector('.roadmap-timeline-header');
    this.content = root.querySelector('.roadmap-timeline-content');
    this.pane = root.querySelector('.roadmap-timeline-pane');
    this.svg = root.querySelector('.roadmap-dependency-overlay');
    this.config = JSON.parse(root.dataset.roadmapConfig || '{}');
    this.items = new Map((this.config.items || []).map(item => [String(item.id), item]));
    this.zoom = this.config.zoom || 'month';
    this.groupBy = this.config.groupBy || 'none';
    this.collapsedGroups = new Set();
    this.collapsedTasks = new Set();
    this.parents = new Map([...this.items.values()].map(i => [String(i.id), String(i.parent_id || '')]));
    this.sortField = 'position'; this.sortDirection = 'asc';
    this.searchTerm = ''; this.statusFilter = ''; this.contextIds = null;
    this.dayWidth = { month: 20, quarter: 8, year: 3 }[this.zoom];
    this.destroyed = false;
    this.onDraw = () => this.sync();
    this.table.search.fixed('projectpress-roadmap-' + root.id, (_text, row) => this.isVisible(row));
    this.bindSorting();
    table.on('draw', this.onDraw);
    this.resizeObserver = new ResizeObserver(() => this.align());
    this.resizeObserver.observe(root.querySelector('.roadmap-list-pane'));
    this.pane.addEventListener('scroll', () => this.drawDependencies(), { passive: true });
    this.sync();
  }
  range() {
    const dates = [...this.items.values()].flatMap(i => [day(i.start), day(i.end)]).filter(n => n !== null);
    const now = Math.floor(Date.now() / DAY);
    this.min = Math.min(now - 14, ...dates) - 7;
    this.max = Math.max(now + 45, ...dates) + 7;
    this.dayWidth = { month: 20, quarter: 8, year: 3 }[this.zoom];
    this.width = Math.max(650, (this.max - this.min + 1) * this.dayWidth);
    this.content.style.width = `${this.width}px`;
  }
  sync() {
    if (this.destroyed) return;
    this.range();
    const rows = this.table.rows({ page: 'current', order: 'applied', search: 'applied' }).data().toArray();
    this.visible = rows;
    this.renderHeader();
    this.body.replaceChildren();
    this.renderVisibleRows(rows);
    requestAnimationFrame(() => { this.align(); this.updateChart(); });
  }
  rootOf(id) {
    let current = String(id), parent = this.parents.get(current);
    const seen = new Set([current]);
    while (parent && this.items.has(parent) && !seen.has(parent)) {
      seen.add(parent); current = parent; parent = this.parents.get(current);
    }
    return current;
  }
  groupOf(row) {
    const root = this.items.get(this.rootOf(row.id)) || row;
    return String(root[this.groupBy] || 'Ungrouped');
  }
  isVisible(row) {
    if (this.contextIds !== null) return this.contextIds.has(String(row.id));
    if (this.groupBy !== 'none' && this.collapsedGroups.has(this.groupOf(row))) return false;
    let parent = this.parents.get(String(row.id));
    const seen = new Set([String(row.id)]);
    while (parent && !seen.has(parent)) {
      if (this.collapsedTasks.has(parent)) return false;
      seen.add(parent); parent = this.parents.get(parent);
    }
    return true;
  }
  renderVisibleRows(rows) {
    const nodes = this.table.rows({ page: 'current', order: 'applied', search: 'applied' }).nodes().toArray();
    const tbody = this.root.querySelector('.roadmap-table tbody');
    tbody.querySelectorAll('tr.roadmap-group-row').forEach(node => node.remove());
    let previous = null;
    rows.forEach((row, index) => {
      const tr = nodes[index];
      if (this.groupBy !== 'none') {
        const group = this.groupOf(row);
        if (group !== previous) {
          previous = group;
          const groupRow = el('tr', 'roadmap-group-row');
          const cell = el('td'); cell.colSpan = 4;
          const toggle = el('button', 'roadmap-group-toggle', `${this.collapsedGroups.has(group) ? '▸' : '▾'} ${group}`);
          toggle.type = 'button'; toggle.setAttribute('aria-expanded', String(!this.collapsedGroups.has(group)));
          toggle.addEventListener('click', () => this.toggleGroup(group));
          cell.append(toggle); groupRow.append(cell);
          if (tr) tbody.insertBefore(groupRow, tr);
          const track = el('div', 'roadmap-group-track', group); track.style.width = `${this.width}px`;
          this.body.append(track);
        }
      }
      if (tr) {
        const first = tr.cells[0];
        if (first) {
          const id = String(row.id);
          const children = [...this.parents.values()].some(parent => parent === id);
          const depth = this.depth(id);
          first.style.paddingLeft = `${8 + depth * 17}px`;
          const old = first.querySelector('.roadmap-tree-toggle'); if (old) old.remove();
          if (children) {
            const button = el('button', 'roadmap-tree-toggle', this.collapsedTasks.has(id) ? '▸' : '▾');
            button.type = 'button'; button.setAttribute('aria-expanded', String(!this.collapsedTasks.has(id)));
            button.setAttribute('aria-label', `Toggle children of ${row.title}`);
            button.addEventListener('click', () => { this.collapsedTasks.has(id) ? this.collapsedTasks.delete(id) : this.collapsedTasks.add(id); this.table.draw(false); });
            first.prepend(button);
          }
        }
      }
      this.renderRow(row);
    });
    if (this.groupBy !== 'none') {
      const allGroups = [...new Set([...this.items.values()].map(row => this.groupOf(row)))].sort();
      allGroups.filter(group => this.collapsedGroups.has(group)).forEach(group => {
        const groupRow = el('tr', 'roadmap-group-row');
        const cell = el('td'); cell.colSpan = 4;
        const toggle = el('button', 'roadmap-group-toggle', `▸ ${group}`);
        toggle.type = 'button'; toggle.setAttribute('aria-expanded', 'false');
        toggle.addEventListener('click', () => this.toggleGroup(group));
        cell.append(toggle); groupRow.append(cell); tbody.append(groupRow);
        const track = el('div', 'roadmap-group-track', group); track.style.width = `${this.width}px`;
        this.body.append(track);
      });
    }
  }
  depth(id) {
    let depth = 0, parent = this.parents.get(id); const seen = new Set([id]);
    while (parent && !seen.has(parent)) { depth++; seen.add(parent); parent = this.parents.get(parent); }
    return Math.min(depth, 10);
  }
  setGroupBy(value) {
    if (!['none', 'group', 'status', 'assignee'].includes(value)) return;
    this.groupBy = value;
    // Grouping uses the selected column to keep each group contiguous.
    this.collapsedGroups.clear();
    this.applyHierarchySort();
  }
  updateTaskStatus(taskId, status, statusName, statusColour) {
    const id = String(taskId);
    const ids = [id, `task:${id}`].filter((value, index, values) => values.indexOf(value) === index);
    ids.forEach(itemId => {
      const item = this.items.get(itemId);
      if (item) {
        item.status = String(status);
        item.status_name = String(statusName || status);
        item.status_colour = String(statusColour || '#64748b');
        item.colour = item.status_colour;
      }
    });
    const rows = this.table.rows().data().toArray();
    rows.forEach((row, index) => {
      if (ids.includes(String(row.id)) || ids.includes(String(row.task_id))) {
        const slug = String(status);
        const name = String(statusName || status);
        const colour = String(statusColour || '#64748b');
        const background = this.hexAlpha(colour, 12);
        const border = this.hexAlpha(colour, 28);
        row.status = row.status_badge;
        row.status_slug = slug;
        row.status_name = name;
        row.status_colour = colour;
        row.status_badge = `<span class="badge pp-classification-badge" data-pp-classification="pp_status" data-pp-value="${this.escapeHtml(slug)}" data-pp-colour="${this.escapeHtml(colour)}" style="--pp-badge-colour:${this.escapeHtml(colour)};background-color:${background};border-color:${border};color:${this.escapeHtml(colour)};">${this.escapeHtml(name)}</span>`;
        this.table.row(index).data(row);
      }
    });
    this.table.draw(false);
  }
  hexAlpha(hex, opacityPercent) {
    let value = String(hex).replace('#', '');
    if (value.length === 3) value = value.split('').map(char => char + char).join('');
    if (!/^[0-9a-f]{6}$/i.test(value)) value = '64748b';
    const alpha = Math.round((255 * opacityPercent) / 100);
    return `#${value.toLowerCase()}${alpha.toString(16).padStart(2, '0').toUpperCase()}`;
  }
  escapeHtml(value) {
    const node = document.createElement('span');
    node.textContent = String(value);
    return node.innerHTML;
  }
  setSearch(term, status) {
    this.searchTerm = String(term || '').trim().toLocaleLowerCase();
    this.statusFilter = String(status || '');
    if (!this.searchTerm && !this.statusFilter) {
      this.contextIds = null;
      this.table.draw();
      return;
    }
    const matches = new Set();
    const rows = this.table.rows().data().toArray();
    const byId = new Map(rows.map(row => [String(row.id), row]));
    for (const row of rows) {
      const item = this.items.get(String(row.id));
      const statusName = item?.status_name || row.status_name || String(row.status || '');
      const searchable = [row.title, statusName, row.assignee, row.group, row.start, row.end].map(v => String(v ?? '')).join(' ').toLocaleLowerCase();
      if (this.searchTerm && !searchable.includes(this.searchTerm)) continue;
      const statusSlug = item?.status || row.status_slug || '';
      if (this.statusFilter && String(statusSlug) !== this.statusFilter) continue;
      const id = String(row.id);
      matches.add(id);
      let parent = this.parents.get(id);
      const visited = new Set([id]);
      while (parent && byId.has(parent) && !visited.has(parent)) {
        visited.add(parent); matches.add(parent);
        parent = this.parents.get(parent);
      }
    }
    this.contextIds = matches;
    this.table.draw();
  }
  toggleGroup(group) {
    if (this.collapsedGroups.has(group)) this.collapsedGroups.delete(group);
    else this.collapsedGroups.add(group);
    this.table.draw(false);
  }
  bindSorting() {
    const fields = ['title', 'status', 'start', 'end'];
    const headers = [...this.root.querySelectorAll('.roadmap-table thead th')];
    headers.slice(0, 4).forEach((th, index) => {
      th.tabIndex = 0; th.setAttribute('role', 'button');
      th.setAttribute('aria-label', `Sort by ${fields[index]}`);
      const activate = () => {
        const field = fields[index];
        this.sortDirection = this.sortField === field && this.sortDirection === 'asc' ? 'desc' : 'asc';
        this.sortField = field;
        headers.forEach(h => h.setAttribute('aria-sort', 'none'));
        th.setAttribute('aria-sort', this.sortDirection === 'asc' ? 'ascending' : 'descending');
        this.applyHierarchySort();
      };
      th.addEventListener('click', activate);
      th.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); activate(); } });
    });
  }
  applyHierarchySort() {
    const rows = this.table.rows().data().toArray();
    const byId = new Map(rows.map(r => [String(r.id), r]));
    const children = new Map();
    rows.forEach(row => {
      const parent = String(row.parent_id || '');
      const key = parent && byId.has(parent) && parent !== String(row.id) ? parent : '';
      if (!children.has(key)) children.set(key, []);
      children.get(key).push(row);
    });
    const collator = new Intl.Collator(undefined, { numeric: true, sensitivity: 'base' });
    const compare = (a, b) => {
      const x = a[this.sortField] ?? '', y = b[this.sortField] ?? '';
      const result = typeof x === 'number' && typeof y === 'number' ? x - y : collator.compare(String(x), String(y));
      return (this.sortDirection === 'desc' ? -result : result) || (Number(a.position) - Number(b.position));
    };
    const result = [], seen = new Set();
    const walk = row => {
      if (seen.has(String(row.id))) return;
      seen.add(String(row.id)); result.push(row);
      (children.get(String(row.id)) || []).sort(compare).forEach(walk);
    };
    let roots = (children.get('') || []).slice();
    if (this.groupBy !== 'none') {
      roots.sort((a, b) => collator.compare(this.groupOf(a), this.groupOf(b)) || compare(a, b));
    } else roots.sort(compare);
    roots.forEach(walk);
    rows.forEach(walk); // cycle/orphan fallback
    this.table.clear(); this.table.rows.add(result); this.table.draw(false);
  }
  updateChart() {
    const canvas = this.root.querySelector('.roadmap-chart');
    if (!canvas || !window.ProjectPressCharts) return;
    const chart = window.ProjectPressCharts.getInstance(canvas) || window.ProjectPressCharts.initializeChart(canvas);
    if (!chart) return;
    const filtered = this.table.rows({ search: 'applied' }).data().toArray();
    const counts = new Map();
    const names = new Map();
    const colours = new Map();
    filtered.forEach(row => {
      const item = this.items.get(String(row.id));
      const slug = String(item?.status || row.status_slug || 'Unknown');
      const name = item?.status_name || row.status_name || slug;
      const colour = item?.status_colour || row.status_colour || '#64748b';
      counts.set(slug, (counts.get(slug) || 0) + 1);
      names.set(slug, name);
      colours.set(slug, colour);
    });
    const slugs = [...counts.keys()].sort();
    chart.data.labels = slugs.map(slug => names.get(slug) || slug);
    if (!chart.data.datasets.length) chart.data.datasets.push({ label: 'Work items', data: [] });
    chart.data.datasets[0].data = slugs.map(slug => counts.get(slug));
    chart.data.datasets[0].backgroundColor = slugs.map(slug => colours.get(slug) || '#64748b');
    chart.update('none');
  }
  renderHeader() {
    this.header.replaceChildren();
    this.header.style.width = `${this.width}px`;
    let last = '';
    for (let d = this.min; d <= this.max; d++) {
      const date = new Date(d * DAY);
      const key = this.zoom === 'month' ? `${date.getUTCFullYear()}-${date.getUTCMonth()}` :
        this.zoom === 'quarter' ? `${date.getUTCFullYear()}-${Math.floor(date.getUTCMonth() / 3)}` : `${date.getUTCFullYear()}`;
      if (key === last) continue;
      last = key;
      const tick = el('div', 'roadmap-date-tick', this.zoom === 'year' ? String(date.getUTCFullYear()) :
        date.toLocaleDateString('en-GB', { month: 'short', year: 'numeric', timeZone: 'UTC' }));
      tick.style.left = `${(d - this.min) * this.dayWidth}px`;
      this.header.append(tick);
    }
  }
  renderRow(row) {
    const track = el('div', 'roadmap-track');
    track.dataset.roadmapId = String(row.id);
    track.style.width = `${this.width}px`;
    const start = day(row.start), end = day(row.end);
    if (start === null || end === null || end < start) {
      track.append(el('span', 'roadmap-unscheduled', 'Unscheduled'));
    } else if (row.type === 'milestone') {
      const marker = el('div', 'roadmap-milestone');
      marker.style.left = `${(start - this.min) * this.dayWidth}px`;
      const item = this.items.get(String(row.id));
      marker.style.backgroundColor = item?.status_colour || row.status_colour || row.colour || '#6366f1';
      marker.title = row.title;
      track.append(marker);
    } else {
      const bar = el('div', 'roadmap-bar');
      bar.style.left = `${(start - this.min) * this.dayWidth}px`;
      bar.style.width = `${(end - start + 1) * this.dayWidth}px`;
      const item = this.items.get(String(row.id));
      bar.style.backgroundColor = item?.status_colour || row.status_colour || row.colour || '#6366f1';
      bar.title = `${row.title}: ${row.start} to ${row.end}`;
      const left = el('span', 'roadmap-resize'); left.dataset.mode = 'start';
      const label = el('span', 'roadmap-bar-label', row.title);
      const progress = el('span', 'roadmap-progress'); progress.style.width = `${Math.max(0, Math.min(100, Number(row.progress) || 0))}%`;
      const right = el('span', 'roadmap-resize'); right.dataset.mode = 'end';
      bar.append(progress, left, label, right);
      if (this.config.editable && row.editable !== false) this.bindDrag(bar, row);
      track.append(bar);
    }
    this.body.append(track);
  }
  align() {
    if (this.destroyed) return;
    const nodes = this.table.rows({ page: 'current', order: 'applied', search: 'applied' }).nodes().toArray();
    let index = 0;
    [...this.body.children].forEach(track => {
      if (track.classList.contains('roadmap-group-track')) {
        track.style.height = '34px';
      } else {
        const height = nodes[index]?.getBoundingClientRect().height || 43;
        track.style.height = `${height}px`;
        index++;
      }
    });
    this.drawDependencies();
  }
  drawDependencies() {
    this.svg.replaceChildren();
    const height = this.header.offsetHeight + this.body.offsetHeight;
    this.svg.setAttribute('width', String(this.width)); this.svg.setAttribute('height', String(height));
    this.svg.setAttribute('viewBox', `0 0 ${this.width} ${height}`);
    const tracks = new Map([...this.body.children].map(node => [node.dataset.roadmapId, node]));
    const edges = this.config.dependencies || [];
    for (const dep of edges) {
      const fromId = String(dep.predecessor_id ?? dep.predecessor_task_id ?? dep.from ?? '');
      const toId = String(dep.successor_id ?? dep.successor_task_id ?? dep.to ?? '');
      const source = tracks.get(fromId) || tracks.get(`task:${fromId}`);
      const target = tracks.get(toId) || tracks.get(`task:${toId}`);
      if (!source || !target) continue;
      const a = source.querySelector('.roadmap-bar'), b = target.querySelector('.roadmap-bar');
      if (!a || !b) continue;
      const type = String(dep.dependency_type ?? dep.type ?? 'FS').toUpperCase();
      const aEnd = type[0] === 'F'; const bEnd = type[1] === 'F';
      const x1 = a.offsetLeft + (aEnd ? a.offsetWidth : 0);
      const x2 = b.offsetLeft + (bEnd ? b.offsetWidth : 0);
      const y1 = this.header.offsetHeight + source.offsetTop + a.offsetTop + a.offsetHeight / 2;
      const y2 = this.header.offsetHeight + target.offsetTop + b.offsetTop + b.offsetHeight / 2;
      const mid = x1 + (x2 >= x1 ? 14 : -14);
      const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
      path.setAttribute('d', `M${x1} ${y1} H${mid} V${y2} H${x2}`);
      path.setAttribute('class', 'roadmap-dependency-path');
      this.svg.append(path);
    }
  }
  bindDrag(bar, row) {
    bar.addEventListener('pointerdown', event => {
      if (event.button !== 0) return;
      const mode = event.target.dataset.mode || 'move';
      const originalStart = day(row.start), originalEnd = day(row.end), origin = event.clientX;
      if (originalStart === null || originalEnd === null) return;
      let start = originalStart, end = originalEnd;
      bar.setPointerCapture(event.pointerId);
      const move = e => {
        const delta = Math.round((e.clientX - origin) / this.dayWidth);
        if (mode === 'move') { start = originalStart + delta; end = originalEnd + delta; }
        if (mode === 'start') start = Math.min(originalEnd, originalStart + delta);
        if (mode === 'end') end = Math.max(originalStart, originalEnd + delta);
        bar.style.left = `${(start - this.min) * this.dayWidth}px`;
        bar.style.width = `${(end - start + 1) * this.dayWidth}px`;
        this.drawDependencies();
      };
      const finish = async e => {
        bar.removeEventListener('pointermove', move);
        bar.removeEventListener('pointerup', finish);
        bar.removeEventListener('pointercancel', cancel);
        if (start === originalStart && end === originalEnd) return;
        await this.save(row, iso(start), iso(end));
      };
      const cancel = () => { bar.removeEventListener('pointermove', move); bar.removeEventListener('pointerup', finish); bar.removeEventListener('pointercancel', cancel); this.sync(); };
      bar.addEventListener('pointermove', move); bar.addEventListener('pointerup', finish); bar.addEventListener('pointercancel', cancel);
    });
  }
  async save(row, start, end) {
    const feedback = this.root.querySelector('.roadmap-feedback');
    try {
      const params = new URLSearchParams({ action: this.config.save.action, nonce: this.config.save.nonce, id: row.id, start, end });
      const response = await fetch(this.config.save.url, { method: 'POST', credentials: 'same-origin', body: params });
      const json = await response.json();
      if (!response.ok || !json.success) throw new Error(json.data?.message || 'Unable to save dates');
      row.start = start; row.end = end;
      const index = this.table.rows().indexes().toArray().find(i => this.table.row(i).data()?.id === row.id);
      if (index !== undefined) { this.table.row(index).data({ ...this.table.row(index).data(), start, end }).invalidate(); this.table.draw(false); }
      feedback.textContent = 'Dates saved.';
    } catch (error) { feedback.textContent = error.message; this.sync(); }
  }
  setZoom(value) { if (!['month', 'quarter', 'year'].includes(value)) return; this.zoom = value; this.sync(); }
  today() { const now = Math.floor(Date.now() / DAY); this.pane.scrollLeft = Math.max(0, (now - this.min) * this.dayWidth - this.pane.clientWidth / 2); }
  destroy() { this.destroyed = true; this.table.off('draw', this.onDraw); this.resizeObserver.disconnect(); }
}
