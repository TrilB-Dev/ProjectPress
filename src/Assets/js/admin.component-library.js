/**
 * ProjectPress global Component Library behavior.
 *
 * @package ProjectPress
 * @since 1.0.0
 */

(() => {
	"use strict";
	document.querySelectorAll("[data-component-library]").forEach((root) => {
		root.querySelectorAll("[data-component-create-version]").forEach((button) => {
			button.addEventListener("click", () => {
				const versionInput = root.querySelector("[data-component-new-version]");
				versionInput?.focus();
			});
		});
	});
})();
