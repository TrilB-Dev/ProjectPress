/**
 * admin.project.milestones.js
 * @package ProjectPress
 * @since 1.0.0
 */
(() => {
	document.addEventListener("click", (event) => {
		const trigger = event.target.closest("[data-milestone-id][data-milestone-name]");
		if (!trigger) {
			return;
		}
		const modal = document.querySelector("#projectpress-milestone-delete-modal");
		if (!modal) {
			return;
		}
		const idInput = modal.querySelector("#projectpress-milestone-delete-id");
		const message = modal.querySelector("[data-milestone-delete-message]");
		if (idInput) {
			idInput.value = trigger.dataset.milestoneId || "0";
		}
		if (message) {
			message.textContent = trigger.dataset.milestoneName
				? `Are you sure you want to delete ${trigger.dataset.milestoneName}?`
				: "Are you sure you want to delete this milestone?";
		}
	});
/**
	 * Repeat wizard milestone accordion items.
	 * 
	 * @param {HTMLElement} milestoneRepeater The milestone repeater container.
	 * @since 1.0.0
	 */
	const milestoneRepeater = document.querySelector('[data-projectpress-milestone-repeater]');
	if (milestoneRepeater) {
		const renumberMilestones = () => {
			const items = Array.from(milestoneRepeater.querySelectorAll('[data-projectpress-milestone-item]'));
			items.forEach((item, index) => {
				const number = index + 1;
				const collapse = item.querySelector('.accordion-collapse');
				const button = item.querySelector('.accordion-button');
				const titleInput = item.querySelector('[data-projectpress-milestone-title]');
				const collapseId = `wizard-milestone-${number}`;
				if (window.bootstrap?.Collapse) {
					window.bootstrap.Collapse.getInstance(collapse)?.dispose();
				}
				collapse.id = collapseId;
				item.dataset.projectpressRepeaterId = collapseId;
				button.removeAttribute('data-bs-toggle');
				button.dataset.projectpressCollapseTarget = `#${collapseId}`;
				button.setAttribute('aria-controls', collapseId);
				button.textContent = titleInput?.value.trim() || `Milestone ${number}`;
				if (!button.dataset.projectpressCollapseBound) {
					button.dataset.projectpressCollapseBound = 'true';
					button.addEventListener('click', (event) => {
						event.preventDefault();
						const target = document.querySelector(button.dataset.projectpressCollapseTarget || '');
						if (!target || !window.bootstrap?.Collapse) return;
						window.bootstrap.Collapse.getOrCreateInstance(target).toggle();
					});
				}
				item.querySelectorAll('input, textarea').forEach((field) => {
					const name = field.getAttribute('name');
					if (!name) {
						return;
					}
					field.name = name.replace(/wizard_milestones\[\d+\]/, `wizard_milestones[${index}]`);
					if (field.type !== 'hidden') {
						const oldId = field.id;
						const key = field.dataset.projectpressFieldKey
							|| name.match(/wizard_milestones\[\d+\]\[([^\]]+)\]$/)?.[1]
							|| 'field';
						field.id = `wizard-milestone-${number}-${key}`;
						const label = item.querySelector(`label[for="${CSS.escape(oldId)}"]`);
						label?.setAttribute('for', field.id);
					}
				});
			});
		};

		document.querySelector('[data-projectpress-milestone-add]')?.addEventListener('click', () => {
			const items = milestoneRepeater.querySelectorAll('[data-projectpress-milestone-item]');
			const first = items[0];
			if (!first) {
				return;
			}
			const clone = first.cloneNode(true);
			const cloneNumber = items.length + 1;
			const cloneCollapseId = `wizard-milestone-${cloneNumber}`;
			clone.querySelectorAll('input, textarea').forEach((field) => {
				field.value = '';
				field.checked = false;
			});
			const collapse = clone.querySelector('.accordion-collapse');
			collapse.classList.remove('show');
			collapse.classList.add('collapse');
			collapse.id = cloneCollapseId;
			const button = clone.querySelector('.accordion-button');
			button.classList.add('collapsed');
			button.setAttribute('aria-expanded', 'false');
			button.setAttribute('aria-controls', cloneCollapseId);
			button.dataset.bsTarget = `#${cloneCollapseId}`;
			milestoneRepeater.appendChild(clone);
			renumberMilestones();
			window.requestAnimationFrame(renumberMilestones);
		});

		milestoneRepeater.addEventListener('click', (event) => {
			const remove = event.target.closest('[data-projectpress-milestone-remove]');
			if (!remove) {
				return;
			}
			const items = milestoneRepeater.querySelectorAll('[data-projectpress-milestone-item]');
			if (items.length <= 1) {
				const item = remove.closest('[data-projectpress-milestone-item]');
				item?.querySelectorAll('input, textarea').forEach((field) => {
					field.value = '';
				});
				return;
			}
			remove.closest('[data-projectpress-milestone-item]')?.remove();
			renumberMilestones();
		});

		milestoneRepeater.addEventListener('input', (event) => {
			if (event.target.matches('[data-projectpress-milestone-title]')) {
				renumberMilestones();
			}
		});

		milestoneRepeater.addEventListener('change', (event) => {
			if (event.target.matches('[data-projectpress-milestone-title]')) {
				renumberMilestones();
			}
		});

		renumberMilestones();
	}
})();
