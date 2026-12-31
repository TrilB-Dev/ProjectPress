/**
 * admin.project.wizard.js
 * @package ProjectPress
 * @since 1.0.0
 */
(() => {
/**
	 * Toggle project calendar custom-format rows.
	 *
	 * @param {HTMLElement} select The date or time format select element.
	 * @since 1.0.0
	 */
	document.querySelectorAll('.modal select[name="project_date_format"], .modal select[name="project_time_format"], #projectpress-wizard-form select[name="project_date_format"], #projectpress-wizard-form select[name="project_time_format"]').forEach((select) => {
		const modal = select.closest('.modal') || select.closest('form');
		const update = () => {
			const kind = select.name === 'project_date_format' ? 'date' : 'time';
			const row = modal?.querySelector(`#projectpress-project-calendar-${kind}-custom-row`);
			const custom = select.value === 'custom';
			row?.classList.toggle('d-none', !custom);
			row?.querySelectorAll('input, select, textarea').forEach((field) => {
				field.disabled = !custom || select.disabled;
			});
		};
		select.addEventListener('change', update);
		update();
	});

/**
	 * Bind existing accordion titles to their respective input fields.
	 *
	 * @param {string} accordionSelector The selector for the accordion container.
	 * @param {string} titleSelector The selector for the title input fields.
	 * @param {string} fallbackPrefix The fallback prefix for the accordion titles.
	 * @since 1.0.0
	 */
	const bindExistingAccordionTitles = (accordionSelector, titleSelector, fallbackPrefix) => {
		document.querySelectorAll(accordionSelector).forEach((accordion) => {
			accordion.querySelectorAll('.accordion-item').forEach((item, index) => {
				const button = item.querySelector('.accordion-button');
				const titleInput = item.querySelector(titleSelector);
				if (!button || !titleInput) {
					return;
				}
				const updateHeader = () => {
					button.textContent = titleInput.value.trim() || `${fallbackPrefix} ${index + 1}`;
				};
				titleInput.addEventListener('input', updateHeader);
				titleInput.addEventListener('change', updateHeader);
				updateHeader();
			});
		});
	};
	/**
	 * Sync accordion title for a given input field.
	 *
	 * @param {HTMLInputElement|HTMLTextAreaElement} titleInput The title input field.
	 * @since 1.0.0
	 */
	const syncAccordionTitle = (titleInput) => {
		if (!(titleInput instanceof HTMLInputElement) && !(titleInput instanceof HTMLTextAreaElement)) {
			return;
		}
		const item = titleInput.closest('.accordion-item');
		const button = item?.querySelector(':scope > .accordion-header > .accordion-button');
		if (!button) {
			return;
		}
		const name = titleInput.getAttribute('name') || '';
		const fallback = name.includes('wizard_existing_milestones') || name.includes('wizard_milestones')
			? 'Milestone'
			: 'Task';
		const siblings = item?.parentElement
			? Array.from(item.parentElement.querySelectorAll(':scope > .accordion-item'))
			: [];
		const index = siblings.indexOf(item);
		button.textContent = titleInput.value.trim() || `${fallback} ${index > -1 ? index + 1 : 1}`;
	};
	/**
	 * Sync accordion title for a given input field.
	 *
	 * @param {HTMLInputElement|HTMLTextAreaElement} titleInput The title input field.
	 * @since 1.0.0
	 */
	document.addEventListener('input', (event) => {
		const titleInput = event.target.closest(
			'[data-projectpress-milestone-title], [data-projectpress-task-title], '
			+ '[name^="wizard_existing_milestones["][name$="][title]"], '
			+ '[name^="wizard_existing_tasks["][name$="][title]"]'
		);
		if (titleInput) {
			syncAccordionTitle(titleInput);
		}
	});
	/**
	 * Sync accordion title on change.
	 * 
	 * @param {Event} event The change event.
	 * @since 1.0.0
	 */
	document.addEventListener('change', (event) => {
		const titleInput = event.target.closest(
			'[data-projectpress-milestone-title], [data-projectpress-task-title], '
			+ '[name^="wizard_existing_milestones["][name$="][title]"], '
			+ '[name^="wizard_existing_tasks["][name$="][title]"]'
		);
		if (titleInput) {
			syncAccordionTitle(titleInput);
		}
	});
	/**
	 * Initialize accordion titles for existing items.
	 * 
	 * @since 1.0.0
	 */
	document.querySelectorAll(
		'[data-projectpress-milestone-title], [data-projectpress-task-title], '
		+ '[name^="wizard_existing_milestones["][name$="][title]"], '
		+ '[name^="wizard_existing_tasks["][name$="][title]"]'
	).forEach(syncAccordionTitle);

	/**
	 * Repair accordion targets in dynamically repeated wizard sections.
	 * Bootstrap Collapse should never receive a missing target after renumbering.
	 */
	const repairAccordionTargets = (root = document) => {
		root.querySelectorAll('.accordion-item').forEach((item) => {
			const collapse = item.querySelector(':scope > .accordion-collapse');
			const button = item.querySelector(':scope > .accordion-header > .accordion-button');
			if (!collapse || !button) {
				return;
			}
			const repeater = item.closest('.accordion');
			if (!repeater) {
				return;
			}
			const siblings = Array.from(repeater.querySelectorAll(':scope > .accordion-item'));
			const index = siblings.indexOf(item);
			if (index < 0) {
				return;
			}
			const prefix = repeater.id.includes('milestone')
				? 'wizard-milestone'
				: repeater.id.includes('task')
					? 'wizard-task'
					: '';
			if (!prefix) {
				return;
			}
			const collapseId = `${prefix}-${index + 1}`;
			if (collapse.id !== collapseId && window.bootstrap?.Collapse) {
				window.bootstrap.Collapse.getInstance(collapse)?.dispose();
			}
			collapse.id = collapseId;
			button.dataset.bsTarget = `#${collapseId}`;
			button.setAttribute('aria-controls', collapseId);
		});
	};

	repairAccordionTargets();
	document.querySelectorAll('[data-projectpress-milestone-repeater], [data-projectpress-task-repeater]')
		.forEach(repeater => new MutationObserver(() => repairAccordionTargets(repeater)).observe(repeater, {
			childList: true,
			subtree: true,
			attributes: true,
			attributeFilter: ['id', 'name'],
		}));
})();
