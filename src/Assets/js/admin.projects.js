/**
 * ProjectPress Projects and Clients JavaScript.
 *
 * @package ProjectPress
 * @since 1.0.0
 */
(() => {
	const initWorkspaceViews = () => {
		document.querySelectorAll('[data-ppw-page]').forEach((root) => {
			const page = root.dataset.ppwPage || 'workspace';
			const storageKey = `projectpress.workspace.view.${page}`;
			const buttons = Array.from(root.querySelectorAll('[data-ppw-switch]'));
			const panels = Array.from(root.querySelectorAll('[data-ppw-panel]'));

			const setView = (view) => {
				const valid = panels.some((panel) => panel.dataset.ppwPanel === view);
				if (!valid) {
					view = panels[0]?.dataset.ppwPanel || '';
				}
				buttons.forEach((button) => {
					const active = button.dataset.ppwSwitch === view;
					button.classList.toggle('is-active', active);
					button.setAttribute('aria-pressed', active ? 'true' : 'false');
				});
				panels.forEach((panel) => {
					panel.hidden = panel.dataset.ppwPanel !== view;
				});
				try {
					localStorage.setItem(storageKey, view);
				} catch (error) {}
			};

			buttons.forEach((button) => {
				button.addEventListener('click', () => setView(button.dataset.ppwSwitch || ''));
			});

			let preferred = root.dataset.ppwDefaultView || panels[0]?.dataset.ppwPanel || '';
			try {
				preferred = localStorage.getItem(storageKey) || preferred;
			} catch (error) {}
			setView(preferred);

			const search = root.querySelector('[data-ppw-search]');
			if (search) {
				search.addEventListener('input', () => {
					const query = search.value.trim().toLocaleLowerCase();
					root.querySelectorAll('[data-ppw-record]').forEach((record) => {
						record.hidden = query !== '' && !record.textContent.toLocaleLowerCase().includes(query);
					});
				});
			}
		});
	};

	initWorkspaceViews();
	/**
	 * Clients page actions.
	 *
	 * @param {Event} event The click event.
	 * @param {HTMLElement} trigger The element that triggered the action.
	 * @since 1.0.0
	 */
	const clientsPage = document.querySelector('.projectpress-project-clients');
	if (clientsPage) {
		const modal = document.querySelector('#projectpress-actions-modal');
		const form = modal?.querySelector('#projectpress-actions-form');
		const title = modal?.querySelector('[data-actions-modal-title]');
		const body = modal?.querySelector('[data-actions-modal-body]');
		const submit = modal?.querySelector('[data-actions-modal-submit]');
		const actionInput = form?.querySelector('input[name="action"]');
		const nonceInput = form?.querySelector('input[name="_wpnonce"]');
		const clientIdInput = form?.querySelector('input[name="client_id"]');

		clientsPage.addEventListener('click', (event) => {
			const trigger = event.target.closest('[data-projectpress-action="delete-client"]');
			if (!trigger) {
				return;
			}
			if (actionInput) actionInput.value = 'projectpress_delete_client';
			if (clientIdInput) clientIdInput.value = trigger.dataset.clientId || '';
			if (nonceInput) nonceInput.value = trigger.dataset.clientNonce || '';
			if (title) title.textContent = 'Delete client';
			if (body) {
				body.textContent = trigger.dataset.clientTitle
					? `Are you sure you want to delete ${trigger.dataset.clientTitle}?`
					: 'Are you sure you want to delete this client?';
			}
			if (submit) submit.textContent = 'Delete';
		});

		form?.addEventListener('submit', (event) => {
			if (actionInput?.value === 'projectpress_delete_client' && !clientIdInput?.value) {
				event.preventDefault();
			}
		});
	}
	/**
	 * Show field options only for field types that support choices.
	 * 
	 * @param {HTMLElement} typeSelect The field type select element.
	 * @since 1.0.0
	 */
	const updateFieldOptionsRow = (typeSelect) => {
		const modal = typeSelect.closest('.modal');
		const optionsRow = modal?.querySelector('[data-field-options-row]');
		if (!optionsRow) {
			return;
		}
		const choiceType = ['radio', 'select', 'multi_select'].includes(typeSelect.value);
		optionsRow.classList.toggle('d-none', !choiceType);
		const optionsInput = optionsRow.querySelector('textarea[name="options"]');
		if (optionsInput) {
			optionsInput.disabled = !choiceType;
		}
	};
	/**
	 * Initialize field options rows for all type selects.
	 *
	 * @param {HTMLElement} typeSelect The field type select element.
	 * @since 1.0.0
	 */
	document.querySelectorAll('.modal select[name="type"]').forEach((typeSelect) => {
		updateFieldOptionsRow(typeSelect);
		typeSelect.addEventListener('change', () => updateFieldOptionsRow(typeSelect));
	});

	/**
	 * Generate project slugs from project names for new projects.
	 *
	 * @param {string} value The project name to generate the slug from.
	 * @since 1.0.0
	 */
	const slugify = (value) => value
		.normalize('NFKD')
		.replace(/[\u0300-\u036f]/g, '')
		.toLowerCase()
		.trim()
		.replace(/['’]/g, '')
		.replace(/[^a-z0-9]+/g, '-')
		.replace(/^-+|-+$/g, '');
	/**
	 * Bind slug generation for project name inputs.
	 *
	 * @param {HTMLElement} nameInput The project name input field.
	 * @since 1.0.0
	 */
	document.querySelectorAll('[data-projectpress-slug-source="true"]').forEach((nameInput) => {
		const form = nameInput.closest('form');
		const projectIdInput = form?.querySelector('input[name="project_id"]');
		if (!form || projectIdInput?.value !== '0') {
			return;
		}
		const scope = nameInput.closest('.modal') || form;
		const slugInput = scope.querySelector('[data-projectpress-slug-target="true"]');
		if (!slugInput) {
			return;
		}
		const mode = slugInput.dataset.projectpressSlugMode || 'from_name_with_manual_override';
		let slugManuallyEdited = false;

		slugInput.addEventListener('input', () => {
			slugManuallyEdited = true;
		});
		nameInput.addEventListener('input', () => {
			if ('from_name_with_manual_override' === mode && slugManuallyEdited) {
				return;
			}
			slugInput.value = slugify(nameInput.value);
		});
	});

	/**
	 * Generate project keys from project names and the saved key prefix.
	 *
	 * @param {string} value The project name to generate the key from.
	 * @since 1.0.0
	 */
	const keyify = (value) => value
		.normalize('NFKD')
		.replace(/[\u0300-\u036f]/g, '')
		.toUpperCase()
		.replace(/[^A-Z0-9]+/g, '-')
		.replace(/^-+|-+$/g, '')
		.slice(0, 24);
	/**
	 * Bind key generation for project name inputs.
	 *
	 * @param {HTMLElement} nameInput The project name input field.
	 * @since 1.0.0
	 */
	document.querySelectorAll('[data-projectpress-key-source="true"]').forEach((nameInput) => {
		const form = nameInput.closest('form');
		const projectIdInput = form?.querySelector('input[name="project_id"]');
		if (!form || projectIdInput?.value !== '0') {
			return;
		}
		const scope = nameInput.closest('.modal') || form;
		const keyInput = scope.querySelector('[data-projectpress-key-target="true"]');
		if (!keyInput) {
			return;
		}
		const mode = keyInput.dataset.projectpressKeyMode || 'automatic_with_manual_override';
		const prefix = (keyInput.dataset.projectpressKeyPrefix || '').replace(/[^A-Z0-9]+/g, '-').replace(/^-+|-+$/g, '');
		let keyManuallyEdited = false;

		keyInput.addEventListener('input', () => {
			keyManuallyEdited = true;
		});
		nameInput.addEventListener('input', () => {
			if ('automatic_with_manual_override' === mode && keyManuallyEdited) {
				return;
			}
			const nameKey = keyify(nameInput.value);
			const generated = [prefix, nameKey || 'PROJECT'].filter(Boolean).join('-');
			keyInput.value = generated.slice(0, 32);
		});
	});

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
				collapse.id = collapseId;
				item.dataset.projectpressRepeaterId = collapseId;
				button.dataset.bsTarget = `#${collapseId}`;
				button.setAttribute('aria-controls', collapseId);
				button.textContent = titleInput?.value.trim() || `Milestone ${number}`;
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

	/**
	 * Repeat wizard task accordion items and update parent-task choices.
	 * 
	 * @param {HTMLElement} taskRepeater The task repeater container.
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
			if (window.jQuery && window.jQuery(select).hasClass('selectpicker')) {
				window.jQuery(select).selectpicker('refresh');
			}
		};

		const renumberTasks = () => {
			const items = Array.from(taskRepeater.querySelectorAll('[data-projectpress-task-item]'));
			items.forEach((item, index) => {
				const number = index + 1;
				const collapse = item.querySelector('.accordion-collapse');
				const button = item.querySelector('.accordion-button');
				const collapseId = `wizard-task-${number}`;
				collapse.id = collapseId;
				item.dataset.projectpressRepeaterId = collapseId;
				button.dataset.bsTarget = `#${collapseId}`;
				button.setAttribute('aria-controls', collapseId);
				const titleInput = item.querySelector('[data-projectpress-task-title]');
				const unsavedLabel = titleInput?.value.trim() || `Task ${number}`;
				button.textContent = unsavedLabel;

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
			window.requestAnimationFrame(renumberTasks);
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
			remove.closest('[data-projectpress-task-item]')?.remove();
			renumberTasks();
		});

		renumberTasks();
	}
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
	 * Team and classification delete actions.
	 *
	 * @param {Event} event The click event.
	 * @since 1.0.0
	 */
	document.addEventListener('click', (event) => {
		const fieldTrigger = event.target.closest('[data-field-id][data-field-name]');
		if (fieldTrigger) {
			const modal = document.querySelector('#projectpress-field-delete-modal');
			const idInput = modal?.querySelector('input[name="field_id"]');
			const name = modal?.querySelector('[data-field-name]');
			if (idInput) idInput.value = fieldTrigger.dataset.fieldId || '';
			if (name) name.textContent = fieldTrigger.dataset.fieldName || '';
		}

		const teamTrigger = event.target.closest('[data-team-id][data-team-name]');
		if (teamTrigger) {
			const modal = document.querySelector('#projectpress-team-delete-modal');
			const idInput = modal?.querySelector('input[name="team_id"]');
			const message = modal?.querySelector('[data-team-delete-message]');
			if (idInput) idInput.value = teamTrigger.dataset.teamId || '';
			if (message) {
				message.textContent = `Are you sure you want to delete ${teamTrigger.dataset.teamName || 'this team'}?`;
			}
		}

		const classificationTrigger = event.target.closest('[data-classification-id][data-classification-name]');
		if (classificationTrigger) {
			const modal = document.querySelector('#projectpress-classification-delete-modal');
			const idInput = modal?.querySelector('input[name="term_id"]');
			const taxonomyInput = modal?.querySelector('input[name="taxonomy"]');
			const message = modal?.querySelector('[data-classification-delete-message]');
			if (idInput) idInput.value = classificationTrigger.dataset.classificationId || '';
			if (taxonomyInput) taxonomyInput.value = classificationTrigger.dataset.classificationTaxonomy || '';
			if (message) {
				message.textContent = `Are you sure you want to delete ${classificationTrigger.dataset.classificationName || 'this classification'}?`;
			}
		}
	});
	/**
	 * Set the county variant based on the selected country.
	 *
	 * @param {HTMLElement} scope The scope element to search within.
	 * @param {string} countryValue The selected country value.
	 * @since 1.0.0
	 */
	const setCountyVariant = (scope, countryValue) => {
		const modal = scope.closest('.modal') || scope;
		const general = modal.querySelector('[data-client-address-county-general]');
		const us = modal.querySelector('[data-client-address-county-us]');
		const uk = modal.querySelector('[data-client-address-county-uk]');
		if (!general || !us || !uk) {
			return;
		}

		const country = String(countryValue || '').trim().toUpperCase();
		general.classList.toggle('d-none', country === 'US' || country === 'GB');
		us.classList.toggle('d-none', country !== 'US');
		uk.classList.toggle('d-none', country !== 'GB');
	};
	/**
	 * Initialize the country select elements for client addresses.
	 *
	 * @param {Event} event The change event.
	 * @since 1.0.0
	 */
	document.querySelectorAll('[name="country"]').forEach((countrySelect) => {
		const modal = countrySelect.closest('.modal');
		if (!modal) {
			return;
		}
		setCountyVariant(countrySelect, countrySelect.value);
		countrySelect.addEventListener('change', (event) => {
			setCountyVariant(event.target, event.target.value);
		});
	});
})();
