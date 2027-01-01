/**
 * ProjectPress Requirements, Features and User Stories filtering.
 *
 * @package ProjectPress
 * @since 1.0.0
 */

(() => {
	"use strict";

	document.querySelectorAll("[data-pp-work-list]").forEach((root) => {
		const search = root.querySelector("[data-work-search]");
		const status = root.querySelector("[data-work-status]");
		const priority = root.querySelector("[data-work-priority]");
		const rows = [...root.querySelectorAll("[data-work-row]")];
		const count = root.querySelector("[data-work-count]");
		const tableElement = root.querySelector("table[id]");
		const tableApi = window.projectpressDataTables;
		let table = tableElement ? tableApi?.getInstance(tableElement) : null;
		const hiddenColumns = table?.columns().header().toArray().map((header, index) => ({
			index,
			title: header.textContent.trim().toLowerCase(),
		})) || [];
		const statusColumn = hiddenColumns.find((column) => column.title === "status slug")?.index;
		const priorityColumn = hiddenColumns.find((column) => column.title === "priority slug")?.index;

		const apply = () => {
			const query = search?.value.trim().toLocaleLowerCase() || "";
			const statusValue = status?.value || "";
			const priorityValue = priority?.value || "";
			let visible = 0;

			if (table) {
				table.search(query);
				if (typeof statusColumn === "number") {
					table.column(statusColumn).search(statusValue);
				}
				if (typeof priorityColumn === "number") {
					table.column(priorityColumn).search(priorityValue);
				}
				table.draw();
				visible = table.rows({ search: "applied" }).count();
			} else {
			rows.forEach((row) => {
				const matchesQuery = !query || row.textContent.toLocaleLowerCase().includes(query);
				const matchesStatus = !statusValue || row.dataset.status === statusValue;
				const matchesPriority = !priorityValue || row.dataset.priority === priorityValue;
				row.hidden = !(matchesQuery && matchesStatus && matchesPriority);
				if (!row.hidden) visible++;
			});
			}

			if (count) {
				count.textContent = `${visible} of ${rows.length} items shown`;
			}
		};

		search?.addEventListener("input", apply);
		status?.addEventListener("change", apply);
		priority?.addEventListener("change", apply);

		document.addEventListener("projectpress:datatables:initialized", (event) => {
			if (tableElement && event.target !== tableElement) return;
			table = tableApi?.getInstance(tableElement);
			if (!table) return;
			table.on("draw", apply);
			apply();
		});
		apply();
	});
})();
