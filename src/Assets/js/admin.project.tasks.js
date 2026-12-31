/**
 * admin.project.tasks.js
 * @package ProjectPress
 * @since 1.0.0
 */
(() => {
	/**
	 * Task wizard functionality
	 * 
	 * @param {HTMLElement} modal The modal element containing the task wizard.
	 * @returns {void}
	 * @since 1.0.0
	 */
	document.querySelectorAll('[data-pp-task-wizard]').forEach(modal => {
		const form = modal.querySelector('[data-pp-wizard-form]'),
			steps = [...modal.querySelectorAll('[data-wizard-panel]')],
			next = modal.querySelector('[data-wizard-next]'),
			prev = modal.querySelector('[data-wizard-prev]'),
			submit = modal.querySelector('[data-wizard-submit]'),
			error = modal.querySelector('[data-wizard-error]');
		submit.dataset.defaultText = submit.textContent.trim();
		let index = 0;
		const refreshBootstrapSelects = (scope) => {
			if (!window.Selectpicker) {
				return;
			}
			scope.querySelectorAll('select.selectpicker').forEach((select) => {
				const picker = window.Selectpicker.getInstance(select);
				if (picker) {
					picker.refresh();
				}
			});
		};
		const teamSelect = form.elements.namedItem('team_id');
		const assigneeSelect = form.elements.namedItem('assignee_id');
		const assigneeContainer = modal.querySelector('[data-team-assignee-container]');
		const teamMemberOptions = assigneeContainer
			? JSON.parse(assigneeContainer.dataset.teamMemberOptions || '{}')
			: {};
		const updateTeamAssignees = () => {
			if (!teamSelect || !assigneeSelect || !assigneeContainer) {
				return;
			}
			const teamId = teamSelect.value;
			const choices = teamMemberOptions[teamId] || { ' ': 'Unassigned' };
			const selected = assigneeSelect.value;
			assigneeSelect.replaceChildren();
			Object.entries(choices).forEach(([value, label]) => {
				assigneeSelect.add(new Option(label, value));
			});
			assigneeSelect.value = Object.prototype.hasOwnProperty.call(choices, selected) ? selected : ' ';
			assigneeContainer.hidden = !teamId || teamId === ' ';
			refreshBootstrapSelects(modal);
		};
		teamSelect?.addEventListener('change', updateTeamAssignees);
		const show = () => {
			steps.forEach((s, i) => s.hidden = i !== index);
			modal.querySelectorAll('[data-wizard-go]').forEach((step, i) => {
				step.classList.toggle('is-active', i === index);
				step.classList.toggle('is-complete', i < index);
				step.setAttribute('aria-current', i === index ? 'step' : 'false');
			});
			prev.hidden = index === 0; next.hidden = index === steps.length - 1;
			submit.hidden = index !== steps.length - 1;
			error.hidden = true;
			updateTeamAssignees();
			refreshBootstrapSelects(modal);
		};
		const check = () => {
			if (index === 0) {
				const title = form.elements.namedItem('title');
				if (!title.value.trim()) {
					error.textContent = 'Please enter a task title.';
					error.hidden = false;
					title.focus();
					return false;
				}
			}
			if (index === 3) {
				const start = form.elements.namedItem('start_date').value, due = form.elements.namedItem('due_date').value;
				if (start && due && due < start) {
					error.textContent = 'The due date cannot be before the start date.';
					error.hidden = false;
					return false;
				}
			}
			return true;
		};
		next.addEventListener('click', () => {
			if (!check()) return;
			index = Math.min(index + 1, steps.length - 1);
			show();
		});
		prev.addEventListener('click', () => {
			index = Math.max(0, index - 1);
			show();
		});
		modal.querySelectorAll('[data-wizard-go]').forEach((step, i) => {
			step.addEventListener('click', () => {
				if (i <= index) {
					index = i;
					show();
					return;
				}
				for (let panel = index; panel < i; panel++) {
					index = panel;
					if (!check()) {
						show();
						return;
					}
				}
				index = i;
				show();
			});
		});
		form.addEventListener('submit', e => {
			if (!check()) {
				e.preventDefault();
				return;
			}
			submit.disabled = true;
			submit.textContent = submit.dataset.defaultText === 'Update Task' ? 'Updating…' : 'Creating…';
		});
		modal.addEventListener('hidden.bs.modal', () => {
			form.reset();
			index = 0;
			submit.disabled = false;
			submit.textContent = submit.dataset.defaultText || 'Create Task';
			show();
		});
		modal.addEventListener('shown.bs.modal', () => {
			refreshBootstrapSelects(modal);
		});
		show();
	});
	/**
	 * Repeat wizard task accordion items and update parent-task choices.
	 * 
	 * @param {HTMLElement} taskRepeater The task repeater container.
	 * @returns {void}
	 * @since 1.0.0
	 */
	const taskRepeater = document.querySelector('[data-projectpress-task-repeater]');
	if (taskRepeater) {
		const firstParentSelect = taskRepeater.querySelector('[data-projectpress-task-parent]');
		const savedParentOptions = firstParentSelect
			? Array.from(firstParentSelect.options).map((option) => ({
				value: option.value,
				label: option.textContent,
			})).filter((option) => option.value !== '')
			: [];
		const firstAssigneeSelect = taskRepeater.querySelector('[data-projectpress-field-key="assignee_id"]');
		const savedAssigneeOptions = firstAssigneeSelect
			? Array.from(firstAssigneeSelect.options).map((option) => ({
				value: option.value,
				label: option.textContent,
			}))
			: [];
		const firstMilestoneSelect = taskRepeater.querySelector('[data-projectpress-field-key="milestone_id"]');
		const savedMilestoneOptions = firstMilestoneSelect
			? Array.from(firstMilestoneSelect.options).map((option) => ({
				value: option.value,
				label: option.textContent,
			}))
			: [];

		const refreshSelect = (select) => {
			if (!window.Selectpicker) {
				return;
			}
			const picker = window.Selectpicker.getInstance(select)
				|| window.Selectpicker.getOrCreateInstance(select);
			if (picker) {
				picker.refresh();
			}
		};

		const normalizeClonedSelects = (clone) => {
			clone.querySelectorAll('.bootstrap-select').forEach((wrapper) => {
				const select = wrapper.querySelector('select.selectpicker');
				if (select) {
					window.Selectpicker?.getInstance(select)?.destroy();
					if (wrapper.isConnected) {
						wrapper.replaceWith(select);
					}
				}
			});
			clone.querySelectorAll('select.selectpicker').forEach((select) => {
				select.classList.add('selectpicker');
				select.removeAttribute('aria-expanded');
				select.removeAttribute('tabindex');
			});
		};

		const renumberTasks = () => {
			const items = Array.from(taskRepeater.querySelectorAll('[data-projectpress-task-item]'));
			items.forEach((item, index) => {
				const number = index + 1;
				const collapse = item.querySelector('.accordion-collapse');
				const button = item.querySelector('.accordion-button');
				const collapseId = `wizard-task-${number}`;
				if (window.bootstrap?.Collapse) {
					window.bootstrap.Collapse.getInstance(collapse)?.dispose();
				}
				collapse.id = collapseId;
				item.dataset.projectpressRepeaterId = collapseId;
				button.removeAttribute('data-bs-toggle');
				button.dataset.projectpressCollapseTarget = `#${collapseId}`;
				button.setAttribute('aria-controls', collapseId);
				const titleInput = item.querySelector('[data-projectpress-task-title]');
				const unsavedLabel = titleInput?.value.trim() || `Task ${number}`;
				button.textContent = unsavedLabel;
				if (!button.dataset.projectpressCollapseBound) {
					button.dataset.projectpressCollapseBound = 'true';
					button.addEventListener('click', (event) => {
						event.preventDefault();
						const target = document.querySelector(button.dataset.projectpressCollapseTarget || '');
						if (!target || !window.bootstrap?.Collapse) return;
						window.bootstrap.Collapse.getOrCreateInstance(target).toggle();
					});
				}

				item.querySelectorAll('input, textarea, select').forEach((field) => {
					const name = field.getAttribute('name');
					if (name) {
						field.name = name.replace(/wizard_tasks\[\d+\]/, `wizard_tasks[${index}]`);
						if (field.type !== 'hidden') {
							const oldId = field.id;
							const key = field.dataset.projectpressFieldKey
								|| name.match(/wizard_tasks\[\d+\]\[([^\]]+)\]$/)?.[1]
								|| 'field';
							field.id = `wizard-task-${number}-${key}`;
							const label = item.querySelector(`label[for="${CSS.escape(oldId)}"]`);
							label?.setAttribute('for', field.id);
							field.closest('.bootstrap-select')
								?.querySelector('.dropdown-toggle')
								?.setAttribute('data-id', field.id);
						}
					}
				});

				const assigneeSelect = item.querySelector('[data-projectpress-field-key="assignee_id"]');
				if (assigneeSelect) {
					const selected = assigneeSelect.value;
					assigneeSelect.replaceChildren();
					savedAssigneeOptions.forEach((option) => {
						assigneeSelect.add(new Option(option.label, option.value));
					});
					assigneeSelect.value = Array.from(assigneeSelect.options).some((option) => option.value === selected)
						? selected
						: '';
					refreshSelect(assigneeSelect);
				}

				const milestoneSelect = item.querySelector('[data-projectpress-field-key="milestone_id"]');
				if (milestoneSelect) {
					const selected = milestoneSelect.value;
					milestoneSelect.replaceChildren();
					savedMilestoneOptions.forEach((option) => {
						milestoneSelect.add(new Option(option.label, option.value));
					});
					milestoneSelect.value = Array.from(milestoneSelect.options).some((option) => option.value === selected)
						? selected
						: '';
					refreshSelect(milestoneSelect);
				}

				const parentSelect = item.querySelector('[data-projectpress-task-parent]');
				if (parentSelect) {
					const selected = parentSelect.value;
					parentSelect.replaceChildren();
					const none = new Option('No parent task', '');
					parentSelect.add(none);
					savedParentOptions.forEach((option) => parentSelect.add(new Option(option.label, option.value)));
					items.slice(0, index).forEach((parentItem, parentIndex) => {
						const parentTitle = parentItem.querySelector('[data-projectpress-task-title]');
						const label = parentTitle?.value.trim() || `Task ${parentIndex + 1}`;
						parentSelect.add(new Option(label, `new:${parentIndex}`));
					});
					parentSelect.value = Array.from(parentSelect.options).some((option) => option.value === selected)
						? selected
						: '';
					refreshSelect(parentSelect);
				}
			});
		};
		/**
		 * Task repeater functionality
		 * 
		 * @param {HTMLElement} taskRepeater The container element for the task repeater.
		 * @returns {void}
		 * @since 1.0.0
		 */
		document.querySelector('[data-projectpress-task-add]')?.addEventListener('click', () => {
			const items = taskRepeater.querySelectorAll('[data-projectpress-task-item]');
			const first = items[0];
			if (!first) {
				return;
			}
			const clone = first.cloneNode(true);
			const cloneNumber = items.length + 1;
			const cloneCollapseId = `wizard-task-${cloneNumber}`;
			clone.querySelectorAll('input, textarea').forEach((field) => {
				field.value = '';
				field.checked = false;
			});
			clone.querySelectorAll('select').forEach((select) => {
				select.value = '';
			});
			normalizeClonedSelects(clone);
			const collapse = clone.querySelector('.accordion-collapse');
			collapse.classList.remove('show');
			collapse.classList.add('collapse');
			collapse.id = cloneCollapseId;
			const button = clone.querySelector('.accordion-button');
			button.classList.add('collapsed');
			button.setAttribute('aria-expanded', 'false');
			button.setAttribute('aria-controls', cloneCollapseId);
			button.dataset.bsTarget = `#${cloneCollapseId}`;
			taskRepeater.appendChild(clone);
			renumberTasks();
			window.requestAnimationFrame(() => {
				normalizeClonedSelects(clone);
				clone.querySelectorAll('select.selectpicker').forEach((select) => refreshSelect(select));
				renumberTasks();
			});
		});

		taskRepeater.addEventListener('input', (event) => {
			if (event.target.matches('[data-projectpress-task-title]')) {
				const item = event.target.closest('[data-projectpress-task-item]');
				const button = item?.querySelector(':scope > .accordion-header > .accordion-button');
				const number = Array.from(taskRepeater.querySelectorAll('[data-projectpress-task-item]')).indexOf(item) + 1;
				if (button) {
					button.textContent = event.target.value.trim() || `Task ${number > 0 ? number : 1}`;
				}
				renumberTasks();
			}
		});

		taskRepeater.addEventListener('change', (event) => {
			if (event.target.matches('[data-projectpress-task-title]')) {
				const item = event.target.closest('[data-projectpress-task-item]');
				const button = item?.querySelector(':scope > .accordion-header > .accordion-button');
				const number = Array.from(taskRepeater.querySelectorAll('[data-projectpress-task-item]')).indexOf(item) + 1;
				if (button) {
					button.textContent = event.target.value.trim() || `Task ${number > 0 ? number : 1}`;
				}
				renumberTasks();
			}
		});

		taskRepeater.addEventListener('click', (event) => {
			const remove = event.target.closest('[data-projectpress-task-remove]');
			if (!remove) {
				return;
			}
			const items = taskRepeater.querySelectorAll('[data-projectpress-task-item]');
			if (items.length <= 1) {
				const item = remove.closest('[data-projectpress-task-item]');
				item?.querySelectorAll('input, textarea').forEach((field) => {
					field.value = '';
				});
				return;
			}
			const item = remove.closest('[data-projectpress-task-item]');
			item?.querySelectorAll('select.selectpicker').forEach((select) => {
				window.Selectpicker?.getInstance(select)?.destroy();
			});
			item?.remove();
			renumberTasks();
		});

		renumberTasks();
	}
})();
