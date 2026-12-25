/* ProjectPress RoadmapHelper: requires Bootstrap 5, optionally DataTables and Chart.js. */
(() => {
  'use strict';
  const DAY = 86400000;
  const parse = s => { if (!/^\d{4}-\d{2}-\d{2}$/.test(s || '')) return NaN; const n = Date.parse(s + 'T00:00:00Z'); return Number.isFinite(n) && new Date(n).toISOString().slice(0, 10) === s ? n : NaN; };
  const iso = n => new Date(n).toISOString().slice(0, 10);
  const el = (tag, cls, text) => { const node = document.createElement(tag); if (cls) node.className = cls; if (text !== undefined) node.textContent = text; return node; };
  const clamp = (v, lo, hi) => Math.max(lo, Math.min(hi, v));

  class Roadmap {
    constructor(root) {
      this.root = root;
      try { this.config = JSON.parse(root.dataset.roadmapConfig || '{}'); } catch (_) { this.config = {}; }
      this.items = (this.config.items || []).map(i => ({ ...i }));
      this.zoom = this.config.zoom || 'month';
      this.groupBy = this.config.groupBy || 'group';
      this.collapsed = new Set();
      this.status = '';
      this.query = '';
      this.table = null;
      this.chart = null;
      this.pane = root.querySelector('.roadmap-timeline-pane');
      this.header = root.querySelector('.roadmap-timeline-header');
      this.body = root.querySelector('.roadmap-timeline-body');
      this.tableElement = root.querySelector('.roadmap-table');
      this.feedback = root.querySelector('.roadmap-feedback');
      root.querySelector('.roadmap-zoom').value = this.zoom;
      root.querySelector('.roadmap-group').value = this.groupBy;
      this.populateStatuses();
      root.querySelector('.roadmap-search').addEventListener('input', e => { this.query = e.target.value.toLocaleLowerCase(); this.render(); });
      root.querySelector('.roadmap-status').addEventListener('change', e => { this.status = e.target.value; this.render(); });
      root.querySelector('.roadmap-group').addEventListener('change', e => { this.groupBy = e.target.value; this.collapsed.clear(); this.render(); });
      root.querySelector('.roadmap-zoom').addEventListener('change', e => { this.zoom = e.target.value; this.render(); });
      root.querySelector('.roadmap-today').addEventListener('click', () => this.scrollToToday());
      root.querySelector('.roadmap-edit-form').addEventListener('submit', e => this.submitForm(e));
      this.render();
      this.scrollToToday();
    }
    populateStatuses() {
      const select = this.root.querySelector('.roadmap-status');
      [...new Set(this.items.map(i => i.status))].sort().forEach(s => { const option = el('option', '', s); option.value = s; select.append(option); });
    }
    bounds() {
      const dates = this.items.flatMap(i => [parse(i.start), parse(i.end)]).filter(Number.isFinite);
      const now = Date.now();
      const start = parse(this.config.start) || Math.min(now, ...(dates.length ? dates : [now])) - 14 * DAY;
      const end = parse(this.config.end) || Math.max(now, ...(dates.length ? dates : [now])) + 30 * DAY;
      this.start = Math.floor(start / DAY) * DAY;
      this.end = Math.max(this.start + DAY, Math.floor(end / DAY) * DAY);
      this.dayWidth = { month: 24, quarter: 9, year: 3 }[this.zoom] || 24;
      this.width = Math.min(200000, ((this.end - this.start) / DAY + 1) * this.dayWidth);
    }
    visible() {
      return this.items.filter(i => (!this.status || i.status === this.status) && (!this.query || [i.title, i.status, i.group, i.assignee].join(' ').toLocaleLowerCase().includes(this.query)));
    }
    grouped() {
      const map = new Map();
      this.visible().forEach(i => { const key = this.groupBy === 'none' ? '' : (i[this.groupBy] || 'Ungrouped'); if (!map.has(key)) map.set(key, []); map.get(key).push(i); });
      return map;
    }
    render() {
      this.bounds();
      const oldScroll = this.pane.scrollLeft;
      this.header.replaceChildren(); this.body.replaceChildren();
      this.header.style.width = this.width + 'px'; this.body.style.width = this.width + 'px';
      this.drawHeader();
      const tbody = this.tableElement.querySelector('tbody');
      if (this.table) { this.table.destroy(); this.table = null; }
      tbody.replaceChildren();
      this.grouped().forEach((items, group) => {
        if (this.groupBy !== 'none') {
          const tr = el('tr', 'roadmap-group-row'); const td = el('td');
          const btn = el('button', 'roadmap-collapse btn btn-link btn-sm', (this.collapsed.has(group) ? '▸ ' : '▾ ') + group + ' (' + items.length + ')');
          btn.type = 'button'; btn.setAttribute('aria-expanded', String(!this.collapsed.has(group)));
          btn.addEventListener('click', () => { this.collapsed.has(group) ? this.collapsed.delete(group) : this.collapsed.add(group); this.render(); });
          td.append(btn); tr.append(td, el('td')); tbody.append(tr);
          this.body.append(el('div', 'roadmap-group-track'));
          if (this.collapsed.has(group)) return;
        }
        items.forEach(item => {
          const tr = el('tr', 'roadmap-item-row');
          const name = el('td'); const button = el('button', 'roadmap-item-link btn btn-link btn-sm text-start', item.title);
          button.type = 'button'; button.addEventListener('click', () => this.openEditor(item)); name.append(button);
          const status = el('td', '', item.status); tr.append(name, status); tbody.append(tr);
          const track = el('div', 'roadmap-track'); track.dataset.id = item.id;
          const startDay = (parse(item.start) - this.start) / DAY;
          const length = (parse(item.end) - parse(item.start)) / DAY + 1;
          const left = startDay * this.dayWidth;
          if (item.type === 'milestone') {
            const diamond = el('button', 'roadmap-milestone'); diamond.type = 'button'; diamond.title = item.title + ': ' + item.start;
            diamond.style.left = (left + this.dayWidth / 2) + 'px'; diamond.style.backgroundColor = item.colour;
            diamond.setAttribute('aria-label', item.title + ', ' + item.start);
            diamond.addEventListener('click', () => this.openEditor(item)); track.append(diamond);
          } else {
            const bar = el('div', 'roadmap-bar'); bar.style.left = left + 'px'; bar.style.width = Math.max(this.dayWidth, length * this.dayWidth) + 'px'; bar.style.backgroundColor = item.colour;
            bar.title = item.title + ': ' + item.start + ' to ' + item.end;
            const progress = el('div', 'roadmap-progress'); progress.style.width = clamp(item.progress || 0, 0, 100) + '%';
            const title = el('span', 'roadmap-bar-label', item.title);
            const leftHandle = el('span', 'roadmap-resize roadmap-resize-left'); const rightHandle = el('span', 'roadmap-resize roadmap-resize-right');
            bar.append(progress, leftHandle, title, rightHandle);
            if (this.config.editable) this.attachDrag(bar, item);
            else bar.addEventListener('click', () => this.openEditor(item));
            track.append(bar);
          }
          this.body.append(track);
        });
      });
      this.drawMarkers();
      // DataTables is used for the synchronized list shell. Sorting/paging are intentionally
      // disabled because they would desynchronise table and timeline row positions.
      if (window.DataTable && tbody.querySelectorAll('tr').length) {
        this.table = new window.DataTable(this.tableElement, { paging: false, searching: false, ordering: false, info: false, autoWidth: false, layout: { topStart: null, topEnd: null, bottomStart: null, bottomEnd: null } });
      }
      this.pane.scrollLeft = oldScroll;
      this.drawChart();
    }
    drawHeader() {
      const total = Math.floor((this.end - this.start) / DAY) + 1;
      for (let d = 0; d < total; d++) {
        const date = new Date(this.start + d * DAY);
        const isBoundary = this.zoom === 'month' ? date.getUTCDay() === 1 : date.getUTCDate() === 1;
        if (!isBoundary && d !== 0) continue;
        const cell = el('div', 'roadmap-date-tick'); cell.style.left = (d * this.dayWidth) + 'px';
        cell.textContent = this.zoom === 'month' ? date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', timeZone: 'UTC' }) : date.toLocaleDateString('en-GB', { month: 'short', year: 'numeric', timeZone: 'UTC' });
        this.header.append(cell);
      }
    }
    drawMarkers() {
      const markers = [{ date: iso(Math.floor(Date.now() / DAY) * DAY), label: 'Today', today: true }, ...(this.config.markers || [])];
      markers.forEach(m => {
        const time = parse(m.date); if (!Number.isFinite(time) || time < this.start || time > this.end) return;
        const x = ((time - this.start) / DAY + .5) * this.dayWidth;
        const line = el('div', 'roadmap-marker' + (m.today ? ' roadmap-marker-today' : '')); line.style.left = x + 'px'; line.title = String(m.label || m.date);
        this.body.append(line);
      });
    }
    scrollToToday() { this.pane.scrollLeft = clamp((Date.now() - this.start) / DAY * this.dayWidth - this.pane.clientWidth / 2, 0, this.width); }
    attachDrag(bar, item) {
      bar.addEventListener('pointerdown', e => {
        if (e.button !== 0 || bar.dataset.saving === 'true') return;
        const mode = e.target.classList.contains('roadmap-resize-left') ? 'left' : e.target.classList.contains('roadmap-resize-right') ? 'right' : 'move';
        const initialX = e.clientX, initialStart = parse(item.start), initialEnd = parse(item.end);
        let start = initialStart, end = initialEnd, changed = false;
        bar.setPointerCapture(e.pointerId);
        const move = ev => {
          const delta = Math.round((ev.clientX - initialX) / this.dayWidth);
          if (mode === 'move') { start = initialStart + delta * DAY; end = initialEnd + delta * DAY; }
          else if (mode === 'left') { start = Math.min(initialEnd, initialStart + delta * DAY); }
          else { end = Math.max(initialStart, initialEnd + delta * DAY); }
          changed = start !== initialStart || end !== initialEnd;
          bar.style.left = ((start - this.start) / DAY * this.dayWidth) + 'px';
          bar.style.width = ((end - start) / DAY + 1) * this.dayWidth + 'px';
        };
        const finish = ev => {
          bar.removeEventListener('pointermove', move); bar.removeEventListener('pointerup', finish); bar.removeEventListener('pointercancel', cancel);
          if (changed) this.persist(item, iso(start), iso(end)); else this.openEditor(item);
        };
        const cancel = () => { bar.removeEventListener('pointermove', move); bar.removeEventListener('pointerup', finish); bar.removeEventListener('pointercancel', cancel); this.render(); };
        bar.addEventListener('pointermove', move); bar.addEventListener('pointerup', finish); bar.addEventListener('pointercancel', cancel);
      });
    }
    openEditor(item) {
      const form = this.root.querySelector('.roadmap-edit-form');
      for (const key of ['id', 'title', 'start', 'end']) form.elements[key].value = item[key];
      form.elements.start.disabled = form.elements.end.disabled = !this.config.editable;
      form.querySelector('.roadmap-submit').hidden = !this.config.editable;
      const panel = this.root.querySelector('.roadmap-editor');
      if (window.bootstrap && window.bootstrap.Offcanvas) window.bootstrap.Offcanvas.getOrCreateInstance(panel).show();
      else this.feedback.textContent = item.title + ': ' + item.start + ' to ' + item.end;
    }
    async submitForm(e) {
      e.preventDefault(); if (!this.config.editable) return;
      const form = e.currentTarget, item = this.items.find(i => i.id === form.elements.id.value);
      if (!item) return;
      const ok = await this.persist(item, form.elements.start.value, form.elements.end.value);
      if (ok && window.bootstrap && window.bootstrap.Offcanvas) window.bootstrap.Offcanvas.getOrCreateInstance(this.root.querySelector('.roadmap-editor')).hide();
    }
    async persist(item, start, end) {
      if (!this.config.editable) return false;
      if (!Number.isFinite(parse(start)) || !Number.isFinite(parse(end)) || parse(end) < parse(start)) { this.feedback.textContent = 'Please enter a valid date range.'; this.render(); return false; }
      this.feedback.textContent = 'Saving changes…';
      const body = new URLSearchParams({ action: this.config.save.action, nonce: this.config.save.nonce, id: item.id, start, end });
      try {
        const response = await fetch(this.config.save.url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' }, body });
        const json = await response.json();
        if (!response.ok || !json.success) throw new Error(json?.data?.message || 'Unable to save roadmap item.');
        item.start = start; item.end = end; this.feedback.textContent = 'Saved ' + item.title + '.';
        this.root.dispatchEvent(new CustomEvent('projectpress:roadmap:saved', { detail: { ...item }, bubbles: true }));
        this.render(); return true;
      } catch (error) { this.feedback.textContent = error.message || 'Save failed. Changes reverted.'; this.render(); return false; }
    }
    drawChart() {
      const canvas = this.root.querySelector('.roadmap-chart');
      if (!canvas || !window.Chart) return;
      const counts = new Map(); this.visible().forEach(i => counts.set(i.status, (counts.get(i.status) || 0) + 1));
      const labels = [...counts.keys()]; const values = [...counts.values()];
      if (this.chart) { this.chart.destroy(); this.chart = null; }
      this.chart = new window.Chart(canvas, { type: 'bar', data: { labels, datasets: [{ label: 'Items', data: values, backgroundColor: '#6366f1', borderRadius: 4 }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
    }
  }
  function init() { document.querySelectorAll('[data-projectpress-roadmap="true"]').forEach(root => { if (root.dataset.roadmapReady) return; root.dataset.roadmapReady = 'true'; new Roadmap(root); }); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
  window.ProjectPressRoadmap = { init };
})();
