/**
 * admin.project.teams.js
 * @package ProjectPress
 * @since 1.0.0
 */
(() => {
	/**
	 * Team tree functionality
	 * 
	 * @param {HTMLElement} root The root element containing the team tree.
	 * @returns {void}
	 * @since 1.0.0
	 */
	document.querySelectorAll("[data-pp-teams]").forEach((root) => {
		const nodes = [...root.querySelectorAll("[data-team-tree-node]")];
		const setExpanded = (node, expanded) => {
			const button = node.querySelector(":scope > .pp-team-tree-line [data-team-expand]");
			const children = node.querySelector(":scope > [data-team-children]");
			if (button && children) {
				button.setAttribute("aria-expanded", String(expanded));
				const icon = button.querySelector("i");
				if (icon) {
					icon.className = expanded
						? "fa-solid fa-chevron-down fa-xs"
						: "fa-solid fa-chevron-right fa-xs";
					icon.setAttribute("aria-hidden", "true");
				}
				children.hidden = !expanded;
			}
		};
		root.addEventListener("click", (event) => {
			const toggle = event.target.closest("[data-team-expand]");
			if (toggle) {
				const node = toggle.closest("[data-team-tree-node]");
				setExpanded(node, toggle.getAttribute("aria-expanded") !== "true");
				return;
			}
			const tab = event.target.closest("[data-team-tab]");
			if (tab) {
				root.querySelectorAll("[data-team-tab]").forEach((candidate) => {
					const active = candidate === tab;
					candidate.classList.toggle("active", active);
					candidate.setAttribute("aria-selected", String(active));
				});
				root.querySelectorAll("[data-team-panel]").forEach((panel) => {
					panel.hidden = panel.dataset.teamPanel !== tab.dataset.teamTab;
				});
			}
		});
		root.querySelector("[data-expand-all]")?.addEventListener("click", () => nodes.forEach((node) => setExpanded(node, true)));
		root.querySelector("[data-collapse-all]")?.addEventListener("click", () => nodes.forEach((node) => setExpanded(node, false)));
		root.querySelector("[data-tree-search]")?.addEventListener("input", (event) => {
			const query = event.target.value.trim().toLocaleLowerCase();
			nodes.forEach((node) => {
				const match = !query || node.textContent.toLocaleLowerCase().includes(query);
				node.hidden = !match;
				if (query && match) setExpanded(node, true);
			});
		});
	});
	/**
	 * Team wizard functionality
	 * 
	 * @param {HTMLElement} modal The modal element containing the team wizard.
	 * @returns {void}
	 * @since 1.0.0
	 */
	document.querySelectorAll('[data-pp-team-wizard]').forEach(modal => {
		const form = modal.querySelector('[data-pp-wizard-form]'),
			steps = [...modal.querySelectorAll('[data-wizard-panel]')],
			next = modal.querySelector('[data-wizard-next]'),
			prev = modal.querySelector('[data-wizard-prev]'),
			submit = modal.querySelector('[data-wizard-submit]'),
			error = modal.querySelector('[data-wizard-error]'),
			checks = [...modal.querySelectorAll('[data-member-checkbox]')];
		submit.dataset.defaultText = submit.textContent.trim();
		let step = 0;
		const render = () => {
			steps.forEach((s, i) => s.hidden = i !== step);
			modal.querySelectorAll('[data-wizard-go]').forEach((button, i) => {
				button.classList.toggle('is-active', i === step);
				button.classList.toggle('is-complete', i < step);
				button.setAttribute('aria-current', i === step ? 'step' : 'false');
			});
			prev.hidden = step === 0;
			next.hidden = step !== 0;
			submit.hidden = step !== 1;
			error.hidden = true;
		};
		const parentSelect = form.elements.namedItem('parent_id');
		const managerSelect = form.elements.namedItem('manager_id');
		const refreshSelects = (scope = modal) => {
			if (!window.Selectpicker) return;
			scope.querySelectorAll('select.selectpicker').forEach((select) => {
				const picker = window.Selectpicker.getInstance(select);
				picker?.refresh();
			});
		};
		const applyParentFilter = () => {
			const parentId = String(parentSelect?.value || '0');
			modal.querySelectorAll('[data-user-item]').forEach(item => {
				const eligible = `|${item.dataset.userParentIds || '|'}|`;
				item.dataset.parentFiltered = parentId !== '0' && !eligible.includes(`|${parentId}|`) ? 'true' : 'false';
			});
			if (managerSelect) {
				Array.from(managerSelect.options).forEach(option => {
					if (!option.value) {
						option.hidden = false;
						return;
					}
					const eligibleItem = modal.querySelector(`[data-user-item] input[value="${CSS.escape(option.value)}"]`)?.closest('[data-user-item]');
					option.hidden = parentId !== '0' && eligibleItem?.dataset.parentFiltered === 'true';
				});
				const selectedOption = managerSelect.options[managerSelect.selectedIndex];
				if (selectedOption?.hidden) {
					managerSelect.value = '';
				}
				if (window.Selectpicker) {
					const picker = window.Selectpicker.getInstance(managerSelect);
					picker?.refresh();
				}
			}
			filter();
		};
		const count = () => {
			const n = checks.filter(c => c.checked).length;
			modal.querySelector('[data-selection-count]').textContent = `${n} user${n === 1 ? '' : 's'} selected (manager included automatically)`;
			checks.forEach(c => c.closest('.pp-team-user-card').classList.toggle('selected', c.checked));
		};
		next.addEventListener('click', () => {
			const name = form.elements.namedItem('name'),
				manager = form.elements.namedItem('manager_id');
			if (!name.value.trim() || !manager.value || Number(manager.value) <= 0) {
				error.textContent = 'Enter a team name and select a team manager.';
				error.hidden = false;
				(!name.value.trim() ? name : manager).focus();
				return;
			}
			step = 1;
			applyParentFilter();
			render();
			count();
			requestAnimationFrame(() => refreshSelects());
		});
		prev.addEventListener('click', () => {
			step = 0;
			render();
			requestAnimationFrame(() => refreshSelects());
		});
		modal.querySelector('[data-user-search]').addEventListener('input', filter);
		modal.querySelector('[data-role-filter]').addEventListener('change', filter);
		function filter() {
			const q = modal.querySelector('[data-user-search]').value.trim().toLowerCase(),
				role = modal.querySelector('[data-role-filter]').value;
			modal.querySelectorAll('[data-user-item]').forEach(item => {
				item.hidden =
					item.dataset.parentFiltered === 'true' ||
					(!!q && !item.dataset.userName.includes(q)) ||
					(!!role && !item.dataset.userRoles.includes(`|${role}|`));
			});
		}
		parentSelect?.addEventListener('change', applyParentFilter);
		modal.querySelector('[data-select-all]').addEventListener('click', () => {
			checks.forEach(c => {
				if (!c.closest('[data-user-item]').hidden) c.checked = true;
			});
			count();
		});
		modal.querySelector('[data-deselect-all]').addEventListener('click', () => {
			checks.forEach(c => {
				if (!c.closest('[data-user-item]').hidden) c.checked = false;
			});
			count();
		});
		checks.forEach(c => c.addEventListener('change', count));
		modal.querySelectorAll('[data-wizard-go]').forEach((button, index) => {
			button.addEventListener('click', () => {
				if (index === 0) {
					step = 0;
					render();
					requestAnimationFrame(() => refreshSelects());
					return;
				}
				if (index === 1) {
					next.click();
				}
			});
		});
		form.addEventListener('submit', e => {
			if (step !== 1) {
				e.preventDefault();
				return;
			}
			submit.disabled = true;
			submit.textContent = submit.dataset.defaultText === 'Update Team' ? 'Updating…' : 'Creating…';
		});
		modal.addEventListener('shown.bs.modal', () => {
			refreshSelects();
		});
		modal.addEventListener('hidden.bs.modal', () => {
			form.reset();
			step = 0;
			submit.disabled = false;
			submit.textContent = submit.dataset.defaultText || 'Create Team';
			render();
			count();
		});
		render();
		count();
	});
	/**
	 * Team delete functionality
	 * 
	 * @param {Event} event The click event triggering the delete action.
	 * @returns {void}
	 * @since 1.0.0
	 */
	document.addEventListener("click", (event) => {
		const teamTrigger = event.target.closest("[data-team-id][data-team-name]");
		if (!teamTrigger) {
			return;
		}
		const modal = document.querySelector("#projectpress-team-delete-modal");
		const idInput = modal?.querySelector('input[name="team_id"]');
		const message = modal?.querySelector("[data-team-delete-message]");
		if (idInput) idInput.value = teamTrigger.dataset.teamId || "";
		if (message) {
			message.textContent = `Are you sure you want to delete ${teamTrigger.dataset.teamName || "this team"}?`;
		}
	});

})();
