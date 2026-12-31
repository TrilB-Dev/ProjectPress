/**
 * ProjectPress Costs & Budgets workspace interactions.
 *
 * @package ProjectPress
 * @since 1.0.0
 */

(() => {
	"use strict";

	document.querySelectorAll("[data-pp-costs]").forEach((root) => {
		root.querySelector("[data-cost-export]")?.addEventListener("click", () => {
			const tableElement = root.querySelector("#projectpress-project-cost-expenses-table");
			const tableApi = window.projectpressDataTables;
			const table = tableApi?.getInstance(tableElement);
			if (!tableElement) {
				return;
			}
			const plainText = (value) => {
				const node = document.createElement("span");
				node.innerHTML = String(value ?? "");
				return node.textContent.trim();
			};
			const csvRows = [["Date", "Description", "Category", "Amount", "Status"]];
			if (table) {
				table.rows({ search: "applied", order: "applied" }).every(function () {
					const row = table.row(this).data() || {};
					csvRows.push([
						plainText(row.date),
						plainText(row.description),
						plainText(row.category),
						plainText(row.amount),
						plainText(row.status),
					]);
				});
			} else {
				tableElement.querySelectorAll("tbody tr").forEach((tr) => {
					csvRows.push([...tr.querySelectorAll("td")].map((cell) => plainText(cell.textContent)));
				});
			}
			const csv = csvRows
				.map((row) => row.map((cell) => "\"" + String(cell).replaceAll("\"", "\"\"") + "\"").join(","))
				.join("\r\n");
			const blob = new Blob(["\ufeff", csv], { type: "text/csv;charset=utf-8" });
			const url = URL.createObjectURL(blob);
			const link = document.createElement("a");
			link.href = url;
			link.download = "project-expenses.csv";
			link.click();
			setTimeout(() => URL.revokeObjectURL(url), 1000);
		});
	});
})();
