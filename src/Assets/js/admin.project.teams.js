/**
 * admin.project.teams.js
 * @package ProjectPress
 * @since 1.0.0
 */
(() => {
	document.querySelectorAll("[data-pp-teams]").forEach((root) => {
		const nodes = [...root.querySelectorAll("[data-team-tree-node]")];
		const setExpanded = (node, expanded) => {
			const button = node.querySelector(":scope > .pp-team-tree-line [data-team-expand]");
			const children = node.querySelector(":scope > [data-team-children]");
			if (button && children) {
				button.setAttribute("aria-expanded", String(expanded));
				button.textContent = expanded ? "▾" : "▸";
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
		root.querySelector("[data-member-search]")?.addEventListener("input", (event) => {
			const query = event.target.value.trim().toLocaleLowerCase();
			root.querySelectorAll("[data-member-row]").forEach((row) => {
				row.hidden = !!query && !row.textContent.toLocaleLowerCase().includes(query);
			});
		});
	});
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
