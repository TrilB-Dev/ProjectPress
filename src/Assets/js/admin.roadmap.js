/* ProjectPress Roadmap, Timeline and Gantt shared timeline engine. */
(() => {
	'use strict';

	const DAY = 86400000;
	const parse = (value) => {
		if (!/^\d{4}-\d{2}-\d{2}$/.test(value || '')) return NaN;
		const time = Date.parse(value + 'T00:00:00Z');
		return Number.isFinite(time) && new Date(time).toISOString().slice(0, 10) === value ? time : NaN;
	};
	const iso = (time) => new Date(time).toISOString().slice(0, 10);
	const el = (tag, className, text) => {
		const node = document.createElement(tag);
		if (className) node.className = className;
		if (text !== undefined) node.textContent = text;
		return node;
	};
	const clamp = (value, low, high) => Math.max(low, Math.min(high, value));

	class Roadmap {
		constructor(root) {
			this.root = root;
			try { this.config = JSON.parse(root.dataset.roadmapConfig || '{}'); } catch (_) { this.config = {}; }
			this.items = (this.config.items || []).map((item) => ({ ...item }));
			this.dependencies = Array.isArray(this.config.dependencies) ? this.config.dependencies : [];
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
			this.overlay = root.querySelector('.roadmap-dependency-overlay');
			this.tableElement = root.querySelector('.roadmap-table');
			this.feedback = root.querySelector('.roadmap-feedback');

			root.querySelector('.roadmap-zoom').value = this.zoom;
			root.querySelector('.roadmap-group').value = this.groupBy;
			this.populateStatuses();
			root.querySelector('.roadmap-search').addEventListener('input', (event) => {
				this.query = event.target.value.toLocaleLowerCase();
				this.render();
			});
			root.querySelector('.roadmap-status').addEventListener('change', (event) => {
				this.status = event.target.value;
				this.render();
			});
			root.querySelector('.roadmap-group').addEventListener('change', (event) => {
				this.groupBy = event.target.value;
				this.collapsed.clear();
				this.render();
			});
			root.querySelector('.roadmap-zoom').addEventListener('change', (event) => {
				this.zoom = event.target.value;
				this.render();
			});
			root.querySelector('.roadmap-today').addEventListener('click', () => this.scrollToToday());
			root.querySelector('.roadmap-edit-form').addEventListener('submit', (event) => this.submitForm(event));

			this.render();
			this.scrollToToday();
			window.addEventListener('resize', () => this.drawDependencies());
		}

		populateStatuses() {
			const select = this.root.querySelector('.roadmap-status');
			[...new Set(this.items.map((item) => item.status).filter(Boolean))].sort().forEach((status) => {
				const option = el('option', '', status);
				option.value = status;
				select.append(option);
			});
		}

		bounds() {
			const scheduled = this.items.filter((item) => item.scheduled && parse(item.start) && parse(item.end));
			const dates = scheduled.flatMap((item) => [parse(item.start), parse(item.end)]).filter(Number.isFinite);
			const now = Math.floor(Date.now() / DAY) * DAY;
			const start = parse(this.config.start) || (dates.length ? Math.min(now, ...dates) : now) - 14 * DAY;
			const end = parse(this.config.end) || (dates.length ? Math.max(now, ...dates) : now) + 30 * DAY;
			this.start = Math.floor(start / DAY) * DAY;
			this.end = Math.max(this.start + DAY, Math.floor(end / DAY) * DAY);
			this.dayWidth = { month: 24, quarter: 9, year: 3 }[this.zoom] || 24;
			this.width = Math.min(200000, ((this.end - this.start) / DAY + 1) * this.dayWidth);
		}

		visible() {
			return this.items.filter((item) => (
				(!this.status || item.status === this.status)
				&& (!this.query || [item.title, item.status, item.group, item.assignee].join(' ').toLocaleLowerCase().includes(this.query))
			));
		}

		grouped() {
			const map = new Map();
			this.visible().forEach((item) => {
				const key = this.groupBy === 'none' ? '' : (item[this.groupBy] || 'Ungrouped');
				if (!map.has(key)) map.set(key, []);
				map.get(key).push(item);
			});
			return map;
		}

		render() {
			this.bounds();
			const oldScroll = this.pane.scrollLeft;
			this.header.replaceChildren();
			this.body.replaceChildren();
			this.header.style.width = this.width + 'px';
			this.body.style.width = this.width + 'px';
			this.drawHeader();

			const tbody = this.tableElement.querySelector('tbody');
			if (this.table) {
				this.table.destroy();
				this.table = null;
		}
			tbody.replaceChildren();

			this.grouped().forEach((items, group) => {
				if (this.groupBy !== 'none') {
					const tr = el('tr', 'roadmap-group-row');
					tr.dataset.roadmapGroup = 'true';
					const td = el('td');
					const button = el('button', 'roadmap-collapse btn btn-link btn-sm',
						(this.collapsed.has(group) ? '▸ ' : '▾ ') + group + ' (' + items.length + ')');
					button.type = 'button';
					button.setAttribute('aria-expanded', String(!this.collapsed.has(group)));
					button.addEventListener('click', () => {
						this.collapsed.has(group) ? this.collapsed.delete(group) : this.collapsed.add(group);
						this.render();
					});
					td.append(button);
					tr.append(td, el('td'));
					tbody.append(tr);
					this.body.append(el('div', 'roadmap-group-track'));
					if (this.collapsed.has(group)) return;
				}

				items.forEach((item) => {
					const tr = el('tr', 'roadmap-item-row');
					tr.dataset.roadmapId = item.id;
					tr.dataset.roadmapScheduled = item.scheduled ? '1' : '0';
					const name = el('td');
					const button = el('button', 'roadmap-item-link btn btn-link btn-sm text-start', item.title);
					button.type = 'button';
					button.addEventListener('click', () => this.openEditor(item));
					name.append(button);
					tr.append(name, el('td', '', item.status));
					tbody.append(tr);

					const track = el('div', 'roadmap-track');
					track.dataset.roadmapId = item.id;
					if (!item.scheduled || !parse(item.start) || !parse(item.end)) {
						const unscheduled = el('span', 'roadmap-unscheduled', 'Unscheduled');
						track.append(unscheduled);
					} else {
						const startDay = (parse(item.start) - this.start) / DAY;
						const length = (parse(item.end) - parse(item.start)) / DAY + 1;
						const left = startDay * this.dayWidth;
						if (item.type === 'milestone') {
							const diamond = el('button', 'roadmap-milestone');
							diamond.type = 'button';
							diamond.style.left = (left + this.dayWidth / 2) + 'px';
							diamond.style.backgroundColor = item.colour;
							diamond.title = item.title + ': ' + item.start;
							diamond.setAttribute('aria-label', item.title + ', ' + item.start);
							diamond.addEventListener('click', () => this.openEditor(item));
							track.append(diamond);
						} else {
							const bar = el('div', 'roadmap-bar');
							bar.dataset.roadmapId = item.id;
							bar.style.left = left + 'px';
							bar.style.width = Math.max(this.dayWidth, length * this.dayWidth) + 'px';
							bar.style.backgroundColor = item.colour;
							bar.title = item.title + ': ' + item.start + ' to ' + item.end;
							const progress = el('div', 'roadmap-progress');
							progress.style.width = clamp(item.progress || 0, 0, 100) + '%';
							const title = el('span', 'roadmap-bar-label', item.title);
							const leftHandle = el('span', 'roadmap-resize roadmap-resize-left');
							const rightHandle = el('span', 'roadmap-resize roadmap-resize-right');
							bar.append(progress, leftHandle, title, rightHandle);
							if (this.config.editable && item.editable !== false) this.attachDrag(bar, item);
							else bar.addEventListener('click', () => this.openEditor(item));
							track.append(bar);
						}
					}
					this.body.append(track);
				});
			});

			this.drawMarkers();
			if (window.DataTable && tbody.querySelectorAll('tr.roadmap-item-row').length) {
				this.table = new window.DataTable(this.tableElement, {
					paging: true,
					pageLength: 25,
					searching: false,
					ordering: true,
					info: true,
					autoWidth: false,
					drawCallback: () => this.syncTableTimeline(),
					layout: { topStart: null, topEnd: null, bottomStart: null, bottomEnd: null },
				});
			}
			this.pane.scrollLeft = oldScroll;
			this.drawChart();
			requestAnimationFrame(() => this.drawDependencies());
		}

		syncTableTimeline() {
			if (!this.table) return;
			const visibleIds = new Set();
			this.table.rows({ page: 'current' }).nodes().forEach((row) => {
				if (row.dataset.roadmapId) visibleIds.add(row.dataset.roadmapId);
			});
			// During initialization or a responsive redraw, DataTables may briefly
			// return no nodes. Keep timeline tracks visible in that indeterminate
			// state rather than erasing the timeline.
			if (visibleIds.size === 0) {
				this.body.querySelectorAll('.roadmap-track').forEach((track) => {
					track.hidden = false;
				});
				requestAnimationFrame(() => this.drawDependencies());
				return;
			}
			this.body.querySelectorAll('.roadmap-track').forEach((track) => {
				track.hidden = track.dataset.roadmapId ? !visibleIds.has(track.dataset.roadmapId) : false;
			});
			requestAnimationFrame(() => this.drawDependencies());
		}

		drawHeader() {
			const total = Math.floor((this.end - this.start) / DAY) + 1;
			for (let day = 0; day < total; day++) {
				const date = new Date(this.start + day * DAY);
				const boundary = this.zoom === 'month' ? date.getUTCDay() === 1 : date.getUTCDate() === 1;
				if (!boundary && day !== 0) continue;
				const tick = el('div', 'roadmap-date-tick');
				tick.style.left = (day * this.dayWidth) + 'px';
				tick.textContent = this.zoom === 'month'
					? date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', timeZone: 'UTC' })
					: date.toLocaleDateString('en-GB', { month: 'short', year: 'numeric', timeZone: 'UTC' });
				this.header.append(tick);
			}
		}

		drawMarkers() {
			const now = Math.floor(Date.now() / DAY) * DAY;
			const markers = [{ date: iso(now), label: 'Today', today: true }, ...(this.config.markers || [])];
			markers.forEach((marker) => {
				const time = parse(marker.date);
				if (!Number.isFinite(time) || time < this.start || time > this.end) return;
				const line = el('div', 'roadmap-marker' + (marker.today ? ' roadmap-marker-today' : ''));
				line.style.left = (((time - this.start) / DAY + 0.5) * this.dayWidth) + 'px';
				line.title = marker.label || marker.date;
				this.body.append(line);
			});
		}

		scrollToToday() {
			this.pane.scrollLeft = clamp((Date.now() - this.start) / DAY * this.dayWidth - this.pane.clientWidth / 2, 0, this.width);
		}

		attachDrag(bar, item) {
			bar.addEventListener('pointerdown', (event) => {
				if (event.button !== 0 || bar.dataset.saving === 'true') return;
				const mode = event.target.classList.contains('roadmap-resize-left') ? 'left'
					: event.target.classList.contains('roadmap-resize-right') ? 'right' : 'move';
				const initialX = event.clientX;
				const initialStart = parse(item.start);
				const initialEnd = parse(item.end);
				let start = initialStart;
				let end = initialEnd;
				let changed = false;
				bar.setPointerCapture(event.pointerId);
				const move = (moveEvent) => {
					const delta = Math.round((moveEvent.clientX - initialX) / this.dayWidth);
					if (mode === 'move') {
						start = initialStart + delta * DAY;
						end = initialEnd + delta * DAY;
					} else if (mode === 'left') {
						start = Math.min(initialEnd, initialStart + delta * DAY);
					} else {
						end = Math.max(initialStart, initialEnd + delta * DAY);
					}
					changed = start !== initialStart || end !== initialEnd;
					bar.style.left = ((start - this.start) / DAY * this.dayWidth) + 'px';
					bar.style.width = (((end - start) / DAY + 1) * this.dayWidth) + 'px';
				};
				const finish = () => {
					bar.removeEventListener('pointermove', move);
					bar.removeEventListener('pointerup', finish);
					bar.removeEventListener('pointercancel', cancel);
					if (changed) this.persist(item, iso(start), iso(end));
					else this.openEditor(item);
				};
				const cancel = () => {
					bar.removeEventListener('pointermove', move);
					bar.removeEventListener('pointerup', finish);
					bar.removeEventListener('pointercancel', cancel);
					this.render();
				};
				bar.addEventListener('pointermove', move);
				bar.addEventListener('pointerup', finish);
				bar.addEventListener('pointercancel', cancel);
			});
		}

		openEditor(item) {
			const form = this.root.querySelector('.roadmap-edit-form');
			for (const key of ['id', 'title', 'start', 'end']) {
				if (form.elements[key]) form.elements[key].value = item[key] || '';
			}
			const editable = this.config.editable && item.editable !== false;
			form.elements.start.disabled = form.elements.end.disabled = !editable;
			form.querySelector('.roadmap-submit').hidden = !editable;
			if (window.bootstrap?.Offcanvas) {
				window.bootstrap.Offcanvas.getOrCreateInstance(this.root.querySelector('.roadmap-editor')).show();
			} else {
				this.feedback.textContent = item.title + ': ' + (item.start || 'Unscheduled') + ' to ' + (item.end || 'Unscheduled');
			}
		}

		async submitForm(event) {
			event.preventDefault();
			if (!this.config.editable) return;
			const form = event.currentTarget;
			const item = this.items.find((candidate) => candidate.id === form.elements.id.value);
			if (!item) return;
			const saved = await this.persist(item, form.elements.start.value, form.elements.end.value);
			if (saved && window.bootstrap?.Offcanvas) {
				window.bootstrap.Offcanvas.getOrCreateInstance(this.root.querySelector('.roadmap-editor')).hide();
			}
		}

		async persist(item, start, end) {
			if (!this.config.editable || item.editable === false) return false;
			if (!Number.isFinite(parse(start)) || !Number.isFinite(parse(end)) || parse(end) < parse(start)) {
				this.feedback.textContent = 'Please enter a valid date range.';
				return false;
			}
			this.feedback.textContent = 'Saving changes…';
			const body = new URLSearchParams({
				action: this.config.save.action,
				nonce: this.config.save.nonce,
				id: item.id,
				start,
				end,
			});
			try {
				const response = await fetch(this.config.save.url, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
					body,
				});
				const json = await response.json();
				if (!response.ok || !json.success) throw new Error(json?.data?.message || 'Unable to save planning item.');
				item.start = start;
				item.end = end;
				item.scheduled = true;
				this.feedback.textContent = 'Saved ' + item.title + '.';
				this.root.dispatchEvent(new CustomEvent('projectpress:roadmap:saved', { detail: { ...item }, bubbles: true }));
				this.render();
				return true;
			} catch (error) {
				this.feedback.textContent = error.message || 'Save failed. Changes reverted.';
				this.render();
				return false;
			}
		}

		drawDependencies() {
			if (!this.overlay) return;
			const svg = this.overlay;
			svg.replaceChildren();
			const paneRect = this.pane.getBoundingClientRect();
			svg.setAttribute('width', String(this.width));
			svg.setAttribute('height', String(this.body.scrollHeight));
			svg.style.width = this.width + 'px';
			svg.style.height = this.body.scrollHeight + 'px';

			this.dependencies.forEach((dependency) => {
				const from = this.root.querySelector(`[data-roadmap-id="${CSS.escape(dependency.from)}"]`);
				const to = this.root.querySelector(`[data-roadmap-id="${CSS.escape(dependency.to)}"]`);
				if (!from || !to || from.hidden || to.hidden) return;
				const barFrom = from.querySelector('.roadmap-bar, .roadmap-milestone') || from;
				const barTo = to.querySelector('.roadmap-bar, .roadmap-milestone') || to;
				const rectFrom = barFrom.getBoundingClientRect();
				const rectTo = barTo.getBoundingClientRect();
				const startX = rectFrom.right - paneRect.left + this.pane.scrollLeft;
				const startY = rectFrom.top - paneRect.top + this.pane.scrollTop + rectFrom.height / 2;
				const endX = rectTo.left - paneRect.left + this.pane.scrollLeft;
				const endY = rectTo.top - paneRect.top + this.pane.scrollTop + rectTo.height / 2;
				const midX = startX + Math.max(20, (endX - startX) / 2);
				const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
				path.setAttribute('d', `M ${startX} ${startY} C ${midX} ${startY}, ${midX} ${endY}, ${endX} ${endY}`);
				path.setAttribute('class', 'roadmap-dependency-path');
				path.setAttribute('data-dependency-type', dependency.type || 'FS');
				path.append(document.createElementNS('http://www.w3.org/2000/svg', 'title'));
				path.lastChild.textContent = `${dependency.type || 'FS'}${dependency.lag_minutes ? ' lag ' + dependency.lag_minutes + ' min' : ''}`;
				svg.append(path);
			});
		}

		drawChart() {
			const canvas = this.root.querySelector('.roadmap-chart');
			if (!canvas || !window.Chart) return;
			const counts = new Map();
			this.visible().forEach((item) => counts.set(item.status, (counts.get(item.status) || 0) + 1));
			if (this.chart) this.chart.destroy();
			this.chart = new window.Chart(canvas, {
				type: 'bar',
				data: {
					labels: [...counts.keys()],
					datasets: [{ label: 'Items', data: [...counts.values()], backgroundColor: '#6366f1', borderRadius: 4 }],
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					plugins: { legend: { display: false } },
					scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
				},
			});
		}
	}

	function init() {
		document.querySelectorAll('[data-projectpress-roadmap="true"]').forEach((root) => {
			if (root.dataset.roadmapReady) return;
			root.dataset.roadmapReady = 'true';
			new Roadmap(root);
		});
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
	window.ProjectPressRoadmap = { init };
})();
