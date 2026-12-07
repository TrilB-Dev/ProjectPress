/**
 * ProjectPress Projects and Clients JavaScript.
 *
 * @package ProjectPress
 * @since 1.0.0
 */
(() => {
	const clientsPage = document.querySelector('.projectpress-project-clients');
	if (!clientsPage) {
		return;
	}

	const modal = clientsPage.querySelector('#projectpress-actions-modal');
	if (!modal) {
		return;
	}

	const form = modal.querySelector('#projectpress-actions-form');
	const title = modal.querySelector('[data-actions-modal-title]');
	const body = modal.querySelector('[data-actions-modal-body]');
	const submit = modal.querySelector('[data-actions-modal-submit]');
	const actionInput = form?.querySelector('input[name="action"]');
	const nonceInput = form?.querySelector('input[name="_wpnonce"]');
	const clientIdInput = form?.querySelector('input[name="client_id"]');

	clientsPage.addEventListener('click', (event) => {
		const trigger = event.target.closest('[data-projectpress-action="delete-client"]');
		if (!trigger) {
			return;
		}

		const clientId = trigger.dataset.clientId || '';
		const clientTitle = trigger.dataset.clientTitle || '';
		const nonce = trigger.dataset.clientNonce || '';

		if (actionInput) {
			actionInput.value = 'projectpress_delete_client';
		}
		if (clientIdInput) {
			clientIdInput.value = clientId;
		}
		if (nonceInput) {
			nonceInput.value = nonce;
		}
		if (title) {
			title.textContent = 'Delete client';
		}
		if (body) {
			body.textContent = clientTitle
				? `Are you sure you want to delete ${clientTitle}?`
				: 'Are you sure you want to delete this client?';
		}
		if (submit) {
			submit.textContent = 'Delete';
		}
	});

	form?.addEventListener('submit', (event) => {
		if (actionInput?.value !== 'projectpress_delete_client') {
			return;
		}
		if (!clientIdInput?.value) {
			event.preventDefault();
		}
	});
})();