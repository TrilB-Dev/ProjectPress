/**
 * admin.project.projects.js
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

})();
