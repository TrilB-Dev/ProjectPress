/**
 * Bootstrap global export
 *
 * @package: ProjectPress
 * @subpackage: Assets
 * @version 1.0.0
 * @since 1.0.0
 */
import * as bootstrap from 'bootstrap';

(() => {
  'use strict';

  /**
   * Export Bootstrap to the browser global scope.
   *
   * @since 1.0.0
   *
   * @return {void}
   */
  const initBootstrapGlobal = () => {
    if (typeof window !== 'undefined') {
      window.bootstrap = bootstrap;
    }
  };

  initBootstrapGlobal();
})();


