/**
 * Settings Manager JS
 *
 * @package: ProjectPress
 * @subpackage: Admin\Settings
 * @version 1.0.0
 * @since 1.0.0
 */
(() => {
  /**
   * Initialize settings tabs and conditional fields.
   *
   * @since 1.0.0
   */
  const initSettingsManager = () => {
    const root = document;
    const panel = root.querySelector('#projectpress-settings-panel');
    const config = window.projectpressSettingsTabs;
    if (!panel || !config) {
      return;
    }

    /**
     * Read a settings field value.
     *
     * @since 1.0.0
     */
    const fieldValue = (name, scope = root) => {
      const source = scope || root;
      const candidates = source.querySelectorAll('[name]');
      const match = Array.from(candidates).find((field) => {
        const fieldName = field.getAttribute('name') || '';
        return fieldName === name || fieldName === `settings[${name}]`;
      }) || Array.from(root.querySelectorAll('[name]')).find((field) => {
        const fieldName = field.getAttribute('name') || '';
        return fieldName === name || fieldName === `settings[${name}]`;
      });

      if (!match) {
        return '';
      }
      if (match.type === 'checkbox') {
        return match.checked ? '1' : '0';
      }
      if (match.type === 'radio') {
        const checked = (scope || root).querySelectorAll(`input[name="${match.name}"]:checked`)[0]
          || root.querySelectorAll(`input[name="${match.name}"]:checked`)[0];
        return checked ? checked.value : '';
      }
      return match.value;
    };

    /**
     * Check whether a settings condition matches.
     *
     * @since 1.0.0
     */
    const conditionMatches = (condition, scope = root) => {
      if (!condition || typeof condition !== 'object') {
        return true;
      }
      return Object.entries(condition).every(([key, expected]) => {
        const actual = String(fieldValue(key, scope) ?? '');
        const target = Array.isArray(expected) ? expected.map(String) : String(expected ?? '');
        if (Array.isArray(expected)) {
          return target.includes(actual);
        }
        return actual === target;
      });
    };

    /**
     * Apply conditional settings field visibility.
     *
     * @since 1.0.0
     */
    const updateConditionalFields = () => {
      root.querySelectorAll('[data-projectpress-visible-when], [data-projectpress-required-when]').forEach((field) => {
        const visibleRule = field.dataset.projectpressVisibleWhen ? JSON.parse(field.dataset.projectpressVisibleWhen) : null;
        const requiredRule = field.dataset.projectpressRequiredWhen ? JSON.parse(field.dataset.projectpressRequiredWhen) : null;
        const visible = (!visibleRule || conditionMatches(visibleRule, field.closest('form') || root))
          && (!requiredRule || conditionMatches(requiredRule, field.closest('form') || root));
        field.hidden = !visible;
        field.style.display = visible ? '' : 'none';
        field.querySelectorAll('input, select, textarea, button').forEach((element) => {
          if (element === field) {
            return;
          }
          element.disabled = !visible;
        });
      });
    };

    /**
     * Resolve the active settings tab from the URL hash.
     *
     * @since 1.0.0
     */
    const stateFromHash = () => {
      const hash = window.location.hash.replace(/^#/, '') || panel.dataset.currentTab || 'general';
      if (hash.indexOf('layout-') === 0) {
        return { tab: 'layout', section: hash.replace('layout-', '') || 'general' };
      }
      return { tab: hash, section: 'general' };
    };

    /**
     * Set active settings navigation links.
     *
     * @since 1.0.0
     */
    const setActive = (tab, section) => {
      root.querySelectorAll('[data-projectpress-settings-tab]').forEach((link) => {
        const active = link.dataset.projectpressSettingsTab === tab
          && (!link.dataset.projectpressSettingsSection || link.dataset.projectpressSettingsSection === section);
        link.classList.toggle('active', active);
        link.setAttribute('aria-selected', active ? 'true' : 'false');
        if (active) {
          link.setAttribute('aria-current', 'page');
        } else {
          link.removeAttribute('aria-current');
        }
      });
    };

    /**
     * Bind settings form submissions and conditional controls.
     *
     * @since 1.0.0
     */
    const bindForms = () => root.querySelectorAll('.projectpress-settings-form, .projectpress-import-form').forEach((form) => {
      form.addEventListener('submit', () => {
        const submit = form.querySelector('[type="submit"]');
        if (submit) {
          submit.disabled = true;
        }
      });
      form.querySelectorAll('input, select, textarea').forEach((input) => {
        input.addEventListener('change', updateConditionalFields);
        input.addEventListener('input', updateConditionalFields);
      });
    });

    /**
     * Activate a layout settings tab.
     *
     * @since 1.0.0
     */
    const activateLayoutTab = (button) => {
      const target = root.querySelector(button.dataset.bsTarget);
      if (!target) {
        return;
      }

      const current = root.querySelector('#projectpress-layout-tab .nav-link.active');
      const currentPane = root.querySelector('#projectpress-layout-tab-content .tab-pane.active');
      if (current === button && currentPane === target) {
        return;
      }

      root.querySelectorAll('#projectpress-layout-tab .nav-link').forEach((tab) => {
        const active = tab === button;
        tab.classList.toggle('active', active);
        tab.setAttribute('aria-selected', active ? 'true' : 'false');
      });

      if (currentPane) {
        currentPane.classList.remove('show');
        window.setTimeout(() => currentPane.classList.remove('active'), 150);
      }

      target.classList.add('active');
      requestAnimationFrame(() => target.classList.add('show'));
    };

    /**
     * Load a settings tab through the WordPress AJAX endpoint.
     *
     * @since 1.0.0
     */
    const loadTab = (tab, section, updateHash = true) => {
      const currentContent = panel.querySelector('.projectpress-settings-tab-content');
      if (currentContent) {
        currentContent.classList.add('is-loading');
      }
      panel.setAttribute('aria-busy', 'true');
      const body = new URLSearchParams({
        action: 'projectpress_load_settings_tab',
        nonce: config.nonce,
        tab,
        layout_section: section
      });
      fetch(config.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body
      })
        .then((response) => response.json())
        .then((response) => {
          if (!response.success || !response.data.html) {
            throw new Error('Unable to load settings tab');
          }
          panel.innerHTML = response.data.html;
          panel.dataset.currentTab = response.data.tab;
          panel.dataset.currentSection = response.data.layout_section;
          setActive(response.data.tab, response.data.layout_section);
          if (updateHash) {
            window.history.pushState({}, '', `${window.location.pathname}${window.location.search}#${response.data.tab === 'layout' ? `layout-${response.data.layout_section}` : response.data.tab}`);
          }
          bindForms();
          const nextContent = panel.querySelector('.projectpress-settings-tab-content');
          if (nextContent) {
            requestAnimationFrame(() => nextContent.classList.remove('is-loading'));
          }
        })
        .catch(() => {
          panel.classList.remove('is-loading');
        })
        .finally(() => panel.removeAttribute('aria-busy'));
    };

    root.addEventListener('click', (event) => {
      const layoutButton = event.target.closest?.('[data-projectpress-layout-tab]');
      if (layoutButton) {
        event.preventDefault();
        activateLayoutTab(layoutButton);
        window.history.pushState({}, '', `${window.location.pathname}${window.location.search}#layout-${layoutButton.dataset.projectpressLayoutTab}`);
        panel.dataset.currentTab = 'layout';
        panel.dataset.currentSection = layoutButton.dataset.projectpressLayoutTab;
        return;
      }

      const link = event.target.closest?.('#projectpress-settings-panel [data-projectpress-settings-tab]');
      if (!link) {
        return;
      }
      event.preventDefault();
      event.stopPropagation();
      loadTab(link.dataset.projectpressSettingsTab, link.dataset.projectpressSettingsSection || 'general');
    }, true);

    /**
     * Navigate settings from the current URL hash.
     *
     * @since 1.0.0
     */
    const navigateFromHash = () => {
      const state = stateFromHash();
      if ('layout' === state.tab) {
        const button = root.querySelector(`[data-projectpress-layout-tab="${state.section}"]`);
        if (button) {
          activateLayoutTab(button);
          panel.dataset.currentTab = 'layout';
          panel.dataset.currentSection = state.section;
        }
        return;
      }
      loadTab(state.tab, state.section, false);
    };

    window.addEventListener('popstate', navigateFromHash);
    window.addEventListener('hashchange', navigateFromHash);

    const initial = stateFromHash();
    setActive(initial.tab, initial.section);
    if ('layout' === initial.tab) {
      const button = root.querySelector(`[data-projectpress-layout-tab="${initial.section}"]`);
      if (button) {
        activateLayoutTab(button);
      }
    }
    if (window.location.hash && 'layout' !== initial.tab
      && (initial.tab !== panel.dataset.currentTab || initial.section !== panel.dataset.currentSection)) {
      loadTab(initial.tab, initial.section, false);
    }
    updateConditionalFields();
    bindForms();
    updateConditionalFields();
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSettingsManager, { once: true });
  } else {
    initSettingsManager();
  }
})();
