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

			const oldZone = card.closest('[data-dropzone]');
			const oldNext = card.nextElementSibling;
			const status = zone.closest('[data-status]')?.dataset.status;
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
			card.classList.add('is-dragging');
			event.dataTransfer.effectAllowed = 'move';
			event.dataTransfer.setData('text/plain', card.dataset.taskId);
		});

		board.addEventListener('dragend', () => {
			dragged?.classList.remove('is-dragging');
			dragged = null;
			board.querySelectorAll('.is-drop-before, .is-drop-after').forEach((card) => {
				card.classList.remove('is-drop-before', 'is-drop-after');
			});
		});

		board.addEventListener('dragover', (event) => {
			const zone = event.target.closest('[data-dropzone]');
			if (!editable || busy || !dragged || !zone) {
				return;
			}
			event.preventDefault();
			event.dataTransfer.dropEffect = 'move';
			board.querySelectorAll('.is-drop-before, .is-drop-after').forEach((card) => {
				card.classList.remove('is-drop-before', 'is-drop-after');
			});
			const targetCard = event.target.closest('[data-task-id]');
			if (targetCard && targetCard !== dragged) {
				const rect = targetCard.getBoundingClientRect();
				const before = event.clientY < rect.top + rect.height / 2;
				targetCard.classList.add(before ? 'is-drop-before' : 'is-drop-after');
			} else if (!targetCard && zone) {
				const cards = Array.from(zone.querySelectorAll('[data-task-id]')).filter((card) => card !== dragged);
				const lastCard = cards[cards.length - 1];
				if (lastCard) {
					board.querySelectorAll('.is-drop-before, .is-drop-after').forEach((card) => {
						card.classList.remove('is-drop-before', 'is-drop-after');
					});
					lastCard.classList.add('is-drop-after');
				}
			}
		});

		board.addEventListener('dragleave', (event) => {
			const zone = event.target.closest('[data-dropzone]');
			if (zone && !zone.contains(event.relatedTarget)) {
				board.querySelectorAll('.is-drop-before, .is-drop-after').forEach((card) => {
					card.classList.remove('is-drop-before', 'is-drop-after');
				});
			}
		});

		board.addEventListener('drop', (event) => {
			const zone = event.target.closest('[data-dropzone]');
			if (!editable || busy || !zone || !dragged) {
				return;
			}
			event.preventDefault();
			const targetCard = event.target.closest('[data-task-id]');
			const insertBefore = targetCard?.classList.contains('is-drop-before');
			const insertAfter = targetCard?.classList.contains('is-drop-after');
			board.querySelectorAll('.is-drop-before, .is-drop-after').forEach((card) => {
				card.classList.remove('is-drop-before', 'is-drop-after');
			});
			if (targetCard && targetCard !== dragged && targetCard.parentElement === zone) {
				zone.insertBefore(dragged, insertAfter ? targetCard.nextElementSibling : targetCard);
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
