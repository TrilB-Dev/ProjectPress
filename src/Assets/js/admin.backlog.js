/**
 * ProjectPress Backlog workspace interactions.
 *
 * @package ProjectPress
 * @since 1.0.0
 */

(() => {
	"use strict";

	document.querySelectorAll("[data-pp-backlog]").forEach((root) => {
		const list = root.querySelector("[data-backlog-list]");
		const board = root.querySelector("[data-backlog-board]");
		const search = root.querySelector("[data-backlog-search]");
		const type = root.querySelector("[data-backlog-type]");
		const status = root.querySelector("[data-backlog-status]");
		const priority = root.querySelector("[data-backlog-priority]");
		const count = root.querySelector("[data-backlog-count]");
		const tableElement = root.querySelector("#projectpress-project-backlog-table");
		const tableApi = window.projectpressDataTables;
		const table = tableElement ? tableApi?.getInstance(tableElement) : null;

		const applyTableFilters = () => {
			if (!table) return;
			table.search(search?.value || "");
			table.column(4).search(type?.value || "");
			table.column(5).search(status?.value || "");
			table.column(6).search(priority?.value || "");
			table.draw();
		};

		const applyBoardFilters = () => {
			const query = search?.value.trim().toLocaleLowerCase() || "";
			const typeValue = type?.value || "";
			const statusValue = status?.value || "";
			const priorityValue = priority?.value || "";
			let visible = 0;

			root.querySelectorAll("[data-backlog-item]").forEach((item) => {
				const matchesQuery = !query || item.textContent.toLocaleLowerCase().includes(query);
				const matchesType = !typeValue || item.dataset.type === typeValue;
				const matchesStatus = !statusValue || item.dataset.status === statusValue;
				const matchesPriority = !priorityValue || item.dataset.priority === priorityValue;
				item.hidden = !(matchesQuery && matchesType && matchesStatus && matchesPriority);
				if (!item.hidden) {
					visible++;
				}
			});

			if (count) {
				count.textContent = `${visible} matching open item${visible === 1 ? "" : "s"}`;
			}
		};

		search?.addEventListener("input", () => {
			applyBoardFilters();
			applyTableFilters();
		});
		type?.addEventListener("change", () => {
			applyBoardFilters();
			applyTableFilters();
		});
		status?.addEventListener("change", () => {
			applyBoardFilters();
			applyTableFilters();
		});
		priority?.addEventListener("change", () => {
			applyBoardFilters();
			applyTableFilters();
		});

		root.querySelectorAll("[data-backlog-view]").forEach((button) => {
			button.addEventListener("click", () => {
				const isList = button.dataset.backlogView === "list";
				if (list) list.hidden = !isList;
				if (board) board.hidden = isList;
				root.querySelectorAll("[data-backlog-view]").forEach((candidate) => {
					const active = candidate === button;
					candidate.classList.toggle("btn-primary", active);
					candidate.classList.toggle("btn-outline-primary", !active);
					candidate.setAttribute("aria-pressed", String(active));
				});
			});
		});
	});
})();
