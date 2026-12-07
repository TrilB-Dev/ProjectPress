/**
 * ProjectPress Projects and Clients JavaScript.
 *
 * @package ProjectPress
 * @since 1.0.0
 */
(() => {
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

	document.addEventListener('click', (event) => {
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
			const message = modal?.querySelector('[data-classification-delete-message]');
			if (idInput) idInput.value = classificationTrigger.dataset.classificationId || '';
			if (message) {
				message.textContent = `Are you sure you want to delete ${classificationTrigger.dataset.classificationName || 'this classification'}?`;
			}
		}
	});
})();
