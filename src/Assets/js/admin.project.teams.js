/**
 * admin.project.teams.js
 * @package ProjectPress
 * @since 1.0.0
 */
(() => {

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
