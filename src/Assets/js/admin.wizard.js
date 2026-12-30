/** Shared ProjectPress modal wizard behaviour. */
(() => {
	"use strict";

	document.querySelectorAll("[data-pp-wizard]").forEach((root) => {
		if (root.hasAttribute("data-pp-team-wizard")) return;
		if (root.hasAttribute("data-pp-task-wizard")) return;
		const form = root.querySelector("[data-pp-wizard-form]");
		const panels = [...root.querySelectorAll("[data-wizard-panel]")];
		const steps = [...root.querySelectorAll("[data-wizard-go]")];
		const prev = root.querySelector("[data-wizard-prev]");
		const next = root.querySelector("[data-wizard-next]");
		const submit = root.querySelector("[data-wizard-submit]");
		const error = root.querySelector("[data-wizard-error]");
		if (!form || !panels.length) return;

		let current = 0;
		let furthest = 0;

		const clearError = () => {
			if (!error) return;
			error.hidden = true;
			error.textContent = "";
		};

		const validate = (index) => {
			const panel = panels[index];
			if (!panel) return false;
			const inputs = [...panel.querySelectorAll("input, select, textarea")]
				.filter((input) => !input.disabled && input.willValidate);
			for (const input of inputs) {
				if (!input.checkValidity()) {
					input.setAttribute("aria-invalid", "true");
					if (error) {
						error.textContent = input.validationMessage || "Please check this field.";
						error.hidden = false;
					}
					input.focus();
					return false;
				}
				input.removeAttribute("aria-invalid");
			}
			clearError();
			return true;
		};

		const show = (index) => {
			current = Math.max(0, Math.min(index, panels.length - 1));
			panels.forEach((panel, panelIndex) => {
				panel.hidden = panelIndex !== current;
			});
			steps.forEach((step, stepIndex) => {
				const complete = stepIndex < furthest;
				step.classList.toggle("is-active", stepIndex === current);
				step.classList.toggle("is-complete", complete);
				step.setAttribute("aria-current", stepIndex === current ? "step" : "false");
				step.setAttribute("aria-label", `${step.textContent.trim()}${complete ? ", completed" : ""}`);
			});
			if (prev) prev.hidden = current === 0;
			if (next) next.hidden = current === panels.length - 1;
			if (submit) submit.hidden = current !== panels.length - 1;
			clearError();
		};

		next?.addEventListener("click", () => {
			if (!validate(current)) return;
			furthest = Math.max(furthest, current + 1);
			show(current + 1);
		});
		prev?.addEventListener("click", () => show(current - 1));
		steps.forEach((step, index) => step.addEventListener("click", () => {
			if (index <= current || index <= furthest) {
				show(index);
				return;
			}
			for (let panelIndex = current; panelIndex < index; panelIndex++) {
				if (!validate(panelIndex)) {
					show(panelIndex);
					return;
				}
			}
			furthest = Math.max(furthest, index);
			show(index);
		}));
		form.addEventListener("submit", (event) => {
			for (let index = 0; index < panels.length; index++) {
				if (!validate(index)) {
					event.preventDefault();
					show(index);
					return;
				}
			}
		});
		root.addEventListener("hidden.bs.modal", () => show(0));
		show(0);
	});
})();
