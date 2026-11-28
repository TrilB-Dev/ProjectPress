/**
 * Admin project editor page
 *
 * @package: ProjectPress
 * @subpackage: Admin
 * @version 1.0.0
 * @since 1.0.0
 */
(() => {
  'use strict';

  /**
   * Disable a form submit button after editor submission starts.
   *
   * @since 1.0.0
   *
   * @param {HTMLFormElement} form Editor form.
   * @return {void}
   */
  const initEditorForm = (form) => {
    if (!form || typeof form.addEventListener !== 'function') {
      return;
    }

    form.addEventListener('submit', () => {
      const submit = form.querySelector('[type="submit"]');
      if (submit) {
        submit.disabled = true;
      }
    });
  };

  /**
   * Initialize admin editor forms.
   *
   * @since 1.0.0
   *
   * @param {Document|Element} root Root used to locate editor forms.
   * @return {void}
   */
  const initAdminPage = (root = document) => {
    if (!root || typeof root.querySelectorAll !== 'function') {
      return;
    }

    root.querySelectorAll('.projectpress-editor-form').forEach(initEditorForm);
  };

  if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', () => initAdminPage(document), { once: true });
    } else {
      initAdminPage(document);
    }
  }
})();

