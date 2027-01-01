/**
 * ProjectPress global Component Library behaviour.
 * Keeps the existing version controls and provides a safe Import Wizard launcher.
 */
(() => {
  'use strict';
  document.querySelectorAll('[data-component-library]').forEach((root) => {
    root.querySelectorAll('[data-component-create-version]').forEach((button) => {
      button.addEventListener('click', () => {
        root.querySelector('[data-component-new-version]')?.focus();
      });
    });

    const modal = document.getElementById('projectpress-component-import');
    if (!modal) return;
    const header = root.querySelector('.card-header');
    if (!header || header.querySelector('[data-component-import-launch]')) return;
    const launch = document.createElement('button');
    launch.type = 'button';
    launch.className = 'btn btn-outline-primary';
    launch.setAttribute('data-component-import-launch', '');
    launch.textContent = 'Import Components';
    launch.addEventListener('click', () => {
      if (window.bootstrap?.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(modal).show();
      } else {
        const warning = root.querySelector('[data-component-import-warning]') || document.createElement('p');
        warning.className = 'text-danger small mb-0';
        warning.setAttribute('data-component-import-warning', '');
        warning.textContent = 'Bootstrap modal is not available.';
        header.append(warning);
      }
    });
    const addButton = header.querySelector('[data-bs-target="#projectpress-component-create"]');
    if (addButton) addButton.before(launch);
    else header.append(launch);
  });
})();
