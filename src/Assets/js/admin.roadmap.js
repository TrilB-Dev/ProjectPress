import { ProjectPressTimeline } from './projectpress.timeline';

function init(root) {
  if (root.dataset.roadmapReady) return;
  const tableElement = root.querySelector('.roadmap-table');
  const api = window.projectpressDataTables;
  if (!api || !tableElement) return;
  const table = api.getInstance(tableElement) || api.initializeTable(tableElement);
  if (!table) return;
  root.dataset.roadmapReady = 'true';
  const timeline = new ProjectPressTimeline(root, table);
  root.querySelector('.roadmap-chart')?.addEventListener('projectpress:chart:initialized', () => timeline.updateChart());
  const search = root.querySelector('.roadmap-search');
  const status = root.querySelector('.roadmap-status');
  search.addEventListener('input', () => timeline.setSearch(search.value, status.value));
  const statuses = [...new Set((timeline.config.items || []).map(i => i.status))].sort();
  statuses.forEach(s => {
    const opt = document.createElement('option');
    opt.value = s;
    const item = (timeline.config.items || []).find(i => i.status === s);
    opt.textContent = item?.status_name || s;
    status.append(opt);
  });
  status.addEventListener('change', () => timeline.setSearch(search.value, status.value));
  const group = root.querySelector('.roadmap-group');
  group.value = timeline.groupBy;
  group.addEventListener('change', () => timeline.setGroupBy(group.value));
  const zoom = root.querySelector('.roadmap-zoom');
  zoom.value = timeline.zoom;
  zoom.addEventListener('change', () => timeline.setZoom(zoom.value));
  root.querySelector('.roadmap-today').addEventListener('click', () => timeline.today());
  const divider = root.querySelector('.roadmap-divider');
  let startX = 0;
  let initial = 0;
  divider.addEventListener('pointerdown', e => {
    startX = e.clientX;
    initial = root.querySelector('.roadmap-list-pane').getBoundingClientRect().width;
    divider.setPointerCapture(e.pointerId);
  });
  divider.addEventListener('pointermove', e => {
    if (!divider.hasPointerCapture(e.pointerId)) return;
    const workspace = root.querySelector('.roadmap-workspace');
    const next = Math.max(220, Math.min(workspace.clientWidth - 180, initial + e.clientX - startX));
    workspace.style.setProperty('--roadmap-list-width', `${next}px`);
    timeline.align();
  });
  divider.addEventListener('keydown', e => {
    if (!['ArrowLeft', 'ArrowRight'].includes(e.key)) return;
    e.preventDefault();
    const workspace = root.querySelector('.roadmap-workspace');
    const width = root.querySelector('.roadmap-list-pane').getBoundingClientRect().width;
    workspace.style.setProperty('--roadmap-list-width', `${Math.max(220, Math.min(workspace.clientWidth - 180, width + (e.key === 'ArrowRight' ? 20 : -20)))}px`);
    timeline.align();
  });
  root.querySelector('.roadmap-edit-form').addEventListener('submit', async e => {
    e.preventDefault();
    const form = e.currentTarget;
    const row = timeline.items.get(form.elements.id.value);
    if (!row) return;
    await timeline.save(row, form.elements.start.value, form.elements.end.value);
  });
  document.addEventListener('projectpress:kanban:updated', event => {
    const detail = event.detail || {};
    if (!detail.taskId) return;
    timeline.updateTaskStatus(detail.taskId, detail.status, detail.statusName, detail.statusColour);
  });
}

function boot() {
  document.querySelectorAll('[data-projectpress-roadmap]').forEach(init);
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', boot);
} else {
  boot();
}

document.addEventListener('projectpress:datatables:initialized', e => {
  const root = e.target.closest('[data-projectpress-roadmap]');
  if (root) init(root);
});
