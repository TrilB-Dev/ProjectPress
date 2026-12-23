/**
 * admin.project.labels.js
 * @package ProjectPress
 * @since 1.0.0
 */
(() => {
/**
	 * Show field options only for field types that support choices.
	 * 
	 * @param {HTMLElement} typeSelect The field type select element.
	 * @since 1.0.0
	 */
	const updateFieldOptionsRow = (typeSelect) => {
		const modal = typeSelect.closest('.modal');
		const optionsRow = modal?.querySelector('[data-field-options-row]');
		if (!optionsRow) {
			return;
		}
		const choiceType = ['radio', 'select', 'multi_select'].includes(typeSelect.value);
		optionsRow.classList.toggle('d-none', !choiceType);
		const optionsInput = optionsRow.querySelector('textarea[name="options"]');
		if (optionsInput) {
			optionsInput.disabled = !choiceType;
		}
	};
	/**
	 * Initialize field options rows for all type selects.
	 *
	 * @param {HTMLElement} typeSelect The field type select element.
	 * @since 1.0.0
	 */
	document.querySelectorAll('.modal select[name="type"]').forEach((typeSelect) => {
		updateFieldOptionsRow(typeSelect);
		typeSelect.addEventListener('change', () => updateFieldOptionsRow(typeSelect));
	});

	document.addEventListener("click", (event) => {
		const fieldTrigger = event.target.closest("[data-field-id][data-field-name]");
		if (fieldTrigger) {
			const modal = document.querySelector("#projectpress-field-delete-modal");
			const idInput = modal?.querySelector('input[name="field_id"]');
			const name = modal?.querySelector("[data-field-name]");
			if (idInput) idInput.value = fieldTrigger.dataset.fieldId || "";
			if (name) name.textContent = fieldTrigger.dataset.fieldName || "";
		}

		const classificationTrigger = event.target.closest("[data-classification-id][data-classification-name]");
		if (classificationTrigger) {
			const modal = document.querySelector("#projectpress-classification-delete-modal");
			const idInput = modal?.querySelector('input[name="term_id"]');
			const taxonomyInput = modal?.querySelector('input[name="taxonomy"]');
			const message = modal?.querySelector("[data-classification-delete-message]");
			if (idInput) idInput.value = classificationTrigger.dataset.classificationId || "";
			if (taxonomyInput) taxonomyInput.value = classificationTrigger.dataset.classificationTaxonomy || "";
			if (message) {
				message.textContent = `Are you sure you want to delete ${classificationTrigger.dataset.classificationName || "this classification"}?`;
			}
		}
	});

})();
