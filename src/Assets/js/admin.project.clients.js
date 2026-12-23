/**
 * admin.project.clients.js
 * @package ProjectPress
 * @since 1.0.0
 */
(() => {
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
	})
})();
