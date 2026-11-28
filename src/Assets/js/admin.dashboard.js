/**
 * Admin dashboard
 *
 * @package: ProjectPress
 * @subpackage: Admin
 * @version 1.0.0
 * @since 1.0.0
 */
(() => {
  'use strict';

  /**
   * Mark dashboard count elements as ready.
   *
   * @since 1.0.0
   *
   * @param {Document|Element} root Root used to locate count elements.
   * @return {void}
   */
  const initDashboardCounts = (root = document) => {
    if (!root || typeof root.querySelectorAll !== 'function') {
      return;
    }

    root.querySelectorAll('[data-projectpress-count]').forEach((element) => {
      if (element && element.classList) {
        element.classList.add('projectpress-count-ready');
      }
    });
  };

  /**
   * Initialize the dashboard.
   *
   * @since 1.0.0
   *
   * @return {void}
   */
  const initDashboard = () => {
    if (typeof document !== 'undefined') {
      initDashboardCounts(document);
    }
  };

  if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', initDashboard, { once: true });
    } else {
      initDashboard();
    }
  }
})();

