/**
 * Reusable ProjectPress Kanban behavior.
 *
 * @package ProjectPress
 * @since 1.0.0
 */
(() => {
	'use strict';

	document.querySelectorAll('[data-pp-kanban]').forEach((board) => {
		const editable = board.dataset.canEdit === '1';
		const endpoint = board.dataset.updateUrl;
		const action = board.dataset.action || 'projectpress_kanban_move';
		const message = board.querySelector('[data-kanban-message]');
		let dragged = null;
		let busy = false;
		let placeholder = null;
		let originZone = null;
		let originNext = null;

		const clearPlaceholder = () => {
			placeholder?.remove();
			placeholder = null;
			board.querySelectorAll('[data-task-id]').forEach((card) => {
				card.classList.remove('is-drop-before', 'is-drop-after');
			});
			lastZone = null;
			lastBefore = null;
			lastTarget = null;
		};

		const ensurePlaceholder = (zone) => {
			if (!placeholder) {
				placeholder = document.createElement('div');
				placeholder.className = 'pp-kanban-placeholder';
				placeholder.setAttribute('aria-hidden', 'true');
				placeholder.style.pointerEvents = 'none';
			}
			if (placeholder.parentElement !== zone) {
				zone.append(placeholder);
			}
			return placeholder;
		};
		let lastZone = null;
		let lastBefore = null;
		let lastTarget = null;

		const say = (text) => {
			if (message) {
				message.textContent = text;
			}
		};

		const counts = () => {
			board.querySelectorAll('.pp-kanban-column').forEach((column) => {
				const count = column.querySelector('[data-count]');
				if (count) {
					count.textContent = String(column.querySelectorAll('[data-task-id]').length);
				}
				column.querySelectorAll('[data-task-id]').forEach((card, index) => {
					const order = card.querySelector('[data-card-order]');
					if (order) {
						order.textContent = String(index + 1);
					}
				});
			});
		};

		const persistMove = async (card, zone) => {
			if (!editable || busy || !endpoint || !card || !zone) {
				return;
			}

			const oldZone = originZone || card.closest('[data-dropzone]');
			const oldNext = originNext;
			const status = zone.closest('[data-status]')?.dataset.status
				|| zone.dataset.status
				|| '';
			if (!status) {
				return;
			}

			const position = Array.from(zone.querySelectorAll('[data-task-id]')).indexOf(card);
			const positions = Array.from(zone.querySelectorAll('[data-task-id]')).map((item, index) => ({
				task_id: item.dataset.taskId,
				position: index,
			}));
			if (oldZone && oldZone !== zone) {
				Array.from(oldZone.querySelectorAll('[data-task-id]')).forEach((item, index) => {
					positions.push({
						task_id: item.dataset.taskId,
						position: index,
					});
				});
			}
			busy = true;
			say('Saving item order…');

			try {
				const body = new URLSearchParams({
					action,
					project_id: board.dataset.projectId,
					task_id: card.dataset.taskId,
					status,
					position: String(position < 0 ? 0 : position),
					positions: JSON.stringify(positions),
					_wpnonce: board.dataset.nonce
				});
				const response = await fetch(endpoint, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
					body
				});
				const result = await response.json();
				if (!response.ok || !result.success) {
					throw new Error(result?.data?.message || 'Unable to save item status.');
				}
				say('Item updated.');
				document.dispatchEvent(new CustomEvent('projectpress:kanban:updated', {
					detail: {
						taskId: String(card.dataset.taskId),
						status: String(result.data.status || status),
						statusName: String(result.data.status_name || ''),
						statusColour: String(result.data.status_colour || ''),
						position: String(result.data.position ?? position)
					}
				}));
				const taskTableElement = document.querySelector('#projectpress-project-tasks-table');
				const taskTableApi = window.projectpressDataTables;
				if (taskTableElement && taskTableApi) {
					const taskTable = taskTableApi.getInstance(taskTableElement);
					if (taskTable) {
						const slug = String(result.data.status || status);
						const name = String(result.data.status_name || slug);
						const colour = String(result.data.status_colour || '#64748b');
						const hex = colour.replace('#', '').toLowerCase();
						const alpha = '12';
						const escapeHtml = (value) => {
							const node = document.createElement('span');
							node.textContent = String(value);
							return node.innerHTML;
						};
						const badge = `<span class="badge pp-classification-badge" data-pp-classification="pp_status" data-pp-value="${escapeHtml(slug)}" data-pp-colour="${escapeHtml(colour)}" style="--pp-badge-colour:${escapeHtml(colour)};background-color:#${hex}${alpha};border-color:#${hex}28;color:${escapeHtml(colour)};">${escapeHtml(name)}</span>`;
						taskTable.rows().every(function () {
							const row = taskTable.row(this).data();
							if (String(row?.task_id || '') === String(card.dataset.taskId)) {
								row.status = badge;
								taskTable.row(this).data(row);
							}
						});
						taskTable.draw(false);
					}
				}
			} catch (error) {
				if (oldZone) {
					if (oldNext && oldNext.parentElement === oldZone) {
						oldZone.insertBefore(card, oldNext);
					} else {
						oldZone.append(card);
					}
				}
				counts();
				say(error.message || 'Unable to save item status.');
			} finally {
				busy = false;
			}
		};

		board.addEventListener('dragstart', (event) => {
			const card = event.target.closest('[data-task-id]');
			if (!editable || busy || !card) {
				event.preventDefault();
				return;
			}
			dragged = card;
			originZone = card.closest('[data-dropzone]');
			originNext = card.nextElementSibling;
			card.classList.add('is-dragging');
			event.dataTransfer.effectAllowed = 'move';
			event.dataTransfer.setData('text/plain', card.dataset.taskId);
		});

		board.addEventListener('dragend', () => {
			dragged?.classList.remove('is-dragging');
			dragged = null;
			originZone = null;
			originNext = null;
			lastZone = null;
			lastBefore = null;
			lastTarget = null;
			clearPlaceholder();
		});

		// Compute the insertion point from card centres, ignoring the placeholder.
		// This avoids oscillation as the placeholder changes card positions.
		board.addEventListener('dragover', (event) => {
			const zone = event.target.closest('[data-dropzone]');
			if (!editable || busy || !dragged || !zone) return;
			event.preventDefault();
			event.dataTransfer.dropEffect = 'move';
			const slot = ensurePlaceholder(zone);
			const cards = Array.from(zone.children).filter((node) =>
				node.matches('[data-task-id]') && node !== dragged
			);
			// Compare against the cards' positions with the placeholder removed
			// from the flow. Its own height must not shift the midpoint test.
			const height = slot.getBoundingClientRect().height;
			const slotIndex = Array.from(zone.children).indexOf(slot);
			let reference = null;
			for (const card of cards) {
				const rect = card.getBoundingClientRect();
				const cardIndex = Array.from(zone.children).indexOf(card);
				const midpoint = rect.top + rect.height / 2 - (slotIndex >= 0 && slotIndex < cardIndex ? height : 0);
				if (event.clientY < midpoint) { reference = card; break; }
			}
			if (slot.nextElementSibling !== reference) {
				zone.insertBefore(slot, reference);
			}
		});
		// Do not remove the placeholder on child-to-child drag transitions.
		// The drop and dragend handlers are responsible for cleanup.
		board.addEventListener('drop', (event) => {
			const zone = event.target.closest('[data-dropzone]');
			if (!editable || busy || !zone || !dragged) {
				return;
			}
			event.preventDefault();
			const destinationStatus = zone.closest('[data-status]')?.dataset.status;
			if (!destinationStatus) {
				return;
			}
			if (placeholder?.parentElement === zone) {
				zone.insertBefore(dragged, placeholder);
				placeholder.remove();
				placeholder = null;
			} else if (dragged.parentElement !== zone) {
				zone.append(dragged);
			}
			counts();
			void persistMove(dragged, zone);
		});

		board.addEventListener('change', (event) => {
			const select = event.target.closest('[data-move-select]');
			if (!select?.value) {
				return;
			}
			const zone = board.querySelector(`[data-status="${CSS.escape(select.value)}"] [data-dropzone]`);
			const card = select.closest('[data-task-id]');
			if (zone && card) {
				zone.append(card);
				counts();
				void persistMove(card, zone);
			}
			select.value = '';
		});

		counts();
	});
})();
