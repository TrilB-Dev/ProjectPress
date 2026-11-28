/**
 * UI Controls JS
 *
 * @package: ProjectPress
 * @subpackage: Admin
 * @version 1.0.0
 * @since 1.0.0
 */
(() => {
  /**
   * Initialize the onboarding modal and its navigation controls.
   *
   * @param {Document} root Active document root.
   * @since 1.0.0
   */
  const initOnboarding = (root) => {
    const onboardingModal = root.getElementById('projectpress-onboarding-modal');
    if (!onboardingModal || !window.bootstrap?.Modal) {
      return;
    }

    const modal = window.bootstrap.Modal.getOrCreateInstance(onboardingModal);
    const steps = [...onboardingModal.querySelectorAll('[data-step]')];
    const nextButton = onboardingModal.querySelector('[data-role="next"]');
    const prevButton = onboardingModal.querySelector('[data-role="prev"]');
    const skipButton = onboardingModal.querySelector('[data-role="skip"]');
    const finishButton = onboardingModal.querySelector('[data-role="finish"]');

    if (!steps.length || !nextButton || !prevButton || !skipButton || !finishButton) {
      return;
    }

    let currentStep = 1;

    /**
     * Update onboarding step visibility and navigation controls.
     *
     * @since 1.0.0
     */
    const updateStep = () => {
      steps.forEach((step) => {
        const stepNumber = Number(step.dataset.step || 1);
        step.classList.toggle('d-none', stepNumber !== currentStep);
      });

      prevButton.classList.toggle('d-none', currentStep === 1);
      nextButton.classList.toggle('d-none', currentStep === steps.length);
      finishButton.classList.toggle('d-none', currentStep !== steps.length);
    };

    /**
     * Dismiss onboarding on the server and hide the modal.
     *
     * @since 1.0.0
     */
    const dismissOnboarding = () => {
      const config = window.projectpressOnboarding || {};
      const ajaxUrl = config.ajaxUrl || window.ajaxurl || '/wp-admin/admin-ajax.php';
      const formData = new URLSearchParams({
        action: 'projectpress_dismiss_onboarding',
        nonce: config.nonce || '',
      });

      fetch(ajaxUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        },
        credentials: 'same-origin',
        body: formData.toString(),
      }).catch(() => undefined).finally(() => {
        modal.hide();
      });
    };

    nextButton.addEventListener('click', () => {
      if (currentStep < steps.length) {
        currentStep += 1;
        updateStep();
        return;
      }

      dismissOnboarding();
    });

    prevButton.addEventListener('click', () => {
      currentStep = Math.max(1, currentStep - 1);
      updateStep();
    });

    skipButton.addEventListener('click', dismissOnboarding);
    finishButton.addEventListener('click', dismissOnboarding);
    onboardingModal.addEventListener('hidden.bs.modal', () => {
      onboardingModal.classList.remove('show');
      onboardingModal.setAttribute('aria-hidden', 'true');
    });

    updateStep();
    modal.show();
  };

  /**
   * Initialize Bootstrap collapse controls.
   *
   * @param {Document} root Active document root.
   * @since 1.0.0
   */
  const initCollapseControls = (root) => {
    if (!window.bootstrap?.Collapse) {
      return;
    }

    root.querySelectorAll('[data-bs-toggle="collapse"]').forEach((button) => {
      if (!button.dataset.bsTarget) {
        return;
      }

      const target = root.querySelector(button.dataset.bsTarget);
      if (!target) {
        return;
      }

      const instance = window.bootstrap.Collapse.getOrCreateInstance(target, { toggle: false });
      button.addEventListener('click', (event) => {
        event.preventDefault();
        instance.toggle();
      });
    });
  };

  /**
   * Initialize Bootstrap tooltip controls.
   *
   * @param {Document} root Active document root.
   * @since 1.0.0
   */
  const initTooltips = (root) => {
    if (!window.bootstrap?.Tooltip) {
      return;
    }

    root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => {
      window.bootstrap.Tooltip.getOrCreateInstance(element);
    });
  };

  /**
   * Initialize permalink token insertion controls.
   *
   * @param {Document} root Active document root.
   * @since 1.0.0
   */
  const initPermalinkControls = (root) => {
    root.querySelectorAll('[data-permalink-field="permalink"]').forEach((field) => {
      if (!field.parentElement) {
        return;
      }

      const tokenButtons = field.parentElement.querySelectorAll('[data-permalink-token]');

      /**
       * Refresh token visibility against the field value.
       *
       * @since 1.0.0
       */
      const refreshTokens = () => {
        tokenButtons.forEach((button) => {
          button.classList.toggle('d-none', field.value.includes(button.dataset.permalinkToken));
        });
      };

      tokenButtons.forEach((button) => {
        button.addEventListener('click', (event) => {
          event.preventDefault();
          const token = button.dataset.permalinkToken || '';
          if (!token || field.value.includes(token)) {
            return;
          }

          const start = field.selectionStart ?? field.value.length;
          const end = field.selectionEnd ?? start;
          const left = field.value.slice(0, start).replace(/\/+$/, '');
          const right = field.value.slice(end).replace(/^\/+/, '');
          const prefix = left ? `${left}/` : '';
          const suffix = right ? `/${right}` : '';
          field.value = `${prefix}${token}/${suffix}`.replace(/\/{2,}/g, '/');
          field.dispatchEvent(new Event('input', { bubbles: true }));
          field.focus();
        });
      });

      field.addEventListener('input', refreshTokens);
      refreshTokens();
    });
  };

  /**
   * Initialize ProjectPress admin UI controls.
   *
   * @since 1.0.0
   */
  const initAdminUi = () => {
    initOnboarding(document);
    initCollapseControls(document);
    initTooltips(document);
    initPermalinkControls(document);
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAdminUi, { once: true });
  } else {
    initAdminUi();
  }
})();
