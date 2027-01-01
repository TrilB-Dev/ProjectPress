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
     * Initialize Bootstrap Select positioning for dynamically loaded settings.
     *
     * @param {ParentNode} scope Content containing select elements.
     */
    const initBootstrapSelects = (scope = panel) => {
      if (!window.Selectpicker) {
        return;
      }

      scope.querySelectorAll('[data-bs-toggle="tab"][data-bs-target]').forEach((tab) => {
        if (tab.dataset.projectpressTabBound === 'true') {
          return;
        }
        tab.dataset.projectpressTabBound = 'true';
        tab.addEventListener('shown.bs.tab', (event) => {
          const target = event.target.dataset.bsTarget;
          const pane = target ? document.querySelector(target) : null;
          pane?.querySelectorAll('select.selectpicker').forEach((select) => {
            const picker = window.Selectpicker.getInstance(select);
            if (picker) {
              requestAnimationFrame(() => picker.refresh());
            }
          });
        });
      });

      scope.querySelectorAll('select.selectpicker').forEach((select) => {
        select.dataset.dropupAuto = select.dataset.dropupAuto || 'true';
        select.dataset.width = select.dataset.width || '100%';

        const hasCountryData =
          Boolean(select.dataset.bscdType) ||
          Boolean(select.dataset.bscdGroup) ||
          Boolean(select.dataset.bscdFlags) ||
          Boolean(select.dataset.bscdCurrencyFormat) ||
          Boolean(select.dataset.bscdCurrencySymbols) ||
          Boolean(select.dataset.bscdCurrencyCodeSymbol) ||
          Boolean(select.dataset.bscdCurrencyFlags) ||
          Boolean(select.dataset.bscdCurrencyFlagCodeSymbol);

        if (
          hasCountryData &&
          window.BsCountryData &&
          typeof window.BsCountryData.applySelectData === 'function'
        ) {
          window.BsCountryData.applySelectData(select);
        }

        const picker = window.Selectpicker.getInstance(select);
        if (picker) {
          const savedValue = select.dataset.bscdSelected || select.value;
          if (savedValue) {
            if (typeof picker.val === 'function') {
              picker.val(savedValue);
            } else {
              select.value = savedValue;
              picker.refresh();
            }
          } else {
            picker.refresh();
          }
        }

        if (select.dataset.projectpressSelectPositionBound === 'true') {
          return;
        }
        select.dataset.projectpressSelectPositionBound = 'true';

        select.addEventListener('show.bs.select', () => {
          root.querySelectorAll('select.selectpicker').forEach((otherSelect) => {
            if (otherSelect === select) {
              return;
            }
            const otherPicker = window.Selectpicker.getInstance(otherSelect);
            if (otherPicker) {
              otherPicker.close();
            }
          });

          const activePicker = window.Selectpicker.getInstance(select);
          if (activePicker) {
            activePicker.refresh();
          }
        });

        select.addEventListener('shown.bs.select', () => {
          const activePicker = window.Selectpicker.getInstance(select);
          if (activePicker) {
            requestAnimationFrame(() => activePicker.refresh());
          }
        });
      });

      root.addEventListener('pointerdown', (event) => {
        if (event.target.closest('.bootstrap-select, .bs-container, .bs-searchbox')) {
          return;
        }
        scope.querySelectorAll('select.selectpicker').forEach((select) => {
          const picker = window.Selectpicker.getInstance(select);
          if (picker) {
            picker.close();
          }
        });
      }, true);
    };

    const initProjectFormatFields = (scope = panel) => {
      [
        {
          selectId: 'projectpress-date-format',
          rowId: 'projectpress-date-format-custom-row',
        },
        {
          selectId: 'projectpress-time-format',
          rowId: 'projectpress-time-format-custom-row',
        },
      ].forEach(({ selectId, rowId }) => {
        const select = scope.querySelector(`#${selectId}`);
        const row = scope.querySelector(`#${rowId}`);
        if (!select || !row) {
          return;
        }

        const update = () => {
          const custom = select.value === 'custom';
          row.classList.toggle('d-none', !custom);
          row.hidden = !custom;
          row.querySelectorAll('input, select, textarea, button').forEach((field) => {
            field.disabled = !custom;
          });
        };

        select.addEventListener('change', update);
        update();
      });
    };

    const initClientAccountPreview = () => {
      const enabled = root.querySelector('[name="projectpress_general[client_account_numbers_enabled]"]');
      const format = root.querySelector('[name="projectpress_general[client_account_number_format]"]');
      const prefix = root.querySelector('[name="projectpress_general[client_account_number_prefix]"]');
      const length = root.querySelector('[name="projectpress_general[client_account_number_length]"]');
      const next = root.querySelector('[name="projectpress_general[client_account_number_next]"]');
      const preview = root.querySelector('[data-client-account-preview]');
      const prefixStatus = root.querySelector('[data-client-account-prefix-status]');
      if (!format || !prefix || !length || !next || !preview) {
        return;
      }

      const update = () => {
        const active = !enabled || enabled.checked;
        const generatedRows = root.querySelectorAll('[data-client-account-generated]');
        generatedRows.forEach((row) => {
          row.hidden = !active;
          row.querySelectorAll('input, select, textarea, button').forEach((field) => {
            field.disabled = !active;
          });
        });

        if (!active) {
          preview.textContent = '';
          return;
        }

        let template = format.value || '{prefix}-{number}';
        const sequence = String(Math.max(1, Number.parseInt(next.value, 10) || 1)).padStart(
          Math.max(1, Math.min(12, Number.parseInt(length.value, 10) || 5)),
          '0'
        );
        const now = new Date();
        template = template
          .replaceAll('{prefix}', prefix.value || '')
          .replaceAll('{number}', sequence)
          .replaceAll('{year}', String(now.getFullYear()))
          .replaceAll('{year_short}', String(now.getFullYear()).slice(-2))
          .replaceAll('{month}', String(now.getMonth() + 1).padStart(2, '0'))
          .replaceAll('{day}', String(now.getDate()).padStart(2, '0'));
        preview.textContent = template;

        if (prefixStatus) {
          const formatValue = String(format.value || '');
          prefixStatus.textContent = formatValue.includes('{prefix}')
            ? ''
            : 'Not used by current format';
        }
      };

      [enabled, format, prefix, length, next].filter(Boolean).forEach((input) => {
        input.addEventListener('change', update);
        input.addEventListener('input', update);
      });
      update();
    };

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
          initBootstrapSelects(panel);
          initProjectFormatFields(panel);
          initClientAccountPreview();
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
    initBootstrapSelects(panel);
    initProjectFormatFields(panel);
    initClientAccountPreview();
    updateConditionalFields();
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSettingsManager, { once: true });
  } else {
    initSettingsManager();
  }
})();
