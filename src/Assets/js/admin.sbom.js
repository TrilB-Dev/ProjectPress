/**
 * ProjectPress Software Components workspace behavior.
 *
 * @package ProjectPress
 * @since 1.0.0
 */

(() => {
	"use strict";

	document.querySelectorAll("#projectpress-project-component-add").forEach((modal) => {
		const componentSelect = modal.querySelector('select[name="component_id"]');
		const versionSelect = modal.querySelector('select[name="component_version_id"]');
		const dataElement = document.querySelector("#projectpress-component-version-data");
		if (!componentSelect || !versionSelect) return;
		const data = dataElement ? JSON.parse(dataElement.textContent || "{}") : {};
		componentSelect.addEventListener("change", () => {
			const versions = data[componentSelect.value] || [];
			versionSelect.replaceChildren();
			versionSelect.add(new Option("Select a version", ""));
			versions.forEach((version) => {
				versionSelect.add(new Option(version.version, String(version.id)));
			});
			if (window.Selectpicker) {
				window.Selectpicker.getInstance(versionSelect)?.refresh();
			}
		});
	});
})();
