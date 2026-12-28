(() => {
    'use strict';
    document.querySelectorAll('[data-pp-team-wizard]').forEach(modal => {
        const form = modal.querySelector('[data-team-wizard-form]'),
            steps = [...modal.querySelectorAll('[data-wizard-step]')],
            next = modal.querySelector('[data-wizard-next]'),
            prev = modal.querySelector('[data-wizard-prev]'),
            submit = modal.querySelector('[data-wizard-submit]'),
            error = modal.querySelector('[data-wizard-error]'),
            checks = [...modal.querySelectorAll('[data-member-checkbox]')];
        let step = 0;
        const render = () => {
            steps.forEach((s, i) => s.hidden = i !== step);
            modal.querySelectorAll('[data-step-indicator]').forEach((s, i) => s.classList.toggle('active', i === step));
            prev.hidden = step === 0;
            next.hidden = step !== 0;
            submit.hidden = step !== 1;
            error.hidden = true;
        };
        const count = () => {
            const n = checks.filter(c => c.checked).length;
            modal.querySelector('[data-selection-count]').textContent = `${n} user${n === 1 ? '' : 's'} selected (manager included automatically)`;
            checks.forEach(c => c.closest('.pp-team-user-card').classList.toggle('selected', c.checked));
        };
        next.addEventListener('click', () => {
            const name = form.elements.namedItem('name'),
                manager = form.elements.namedItem('manager_id');
            if (!name.value.trim() || !manager.value || Number(manager.value) <= 0) {
                error.textContent = 'Enter a team name and select a team manager.';
                error.hidden = false;
                (!name.value.trim() ? name : manager).focus();
                return;
            }
            step = 1;
            render();
            count();
        });
        prev.addEventListener('click', () => {
            step = 0;
            render();
        });
        modal.querySelector('[data-user-search]').addEventListener('input', filter);
        modal.querySelector('[data-role-filter]').addEventListener('change', filter);
        function filter() {
            const q = modal.querySelector('[data-user-search]').value.trim().toLowerCase(),
                role = modal.querySelector('[data-role-filter]').value;
            modal.querySelectorAll('[data-user-item]').forEach(item => {
                item.hidden = !!q && !item.dataset.userName.includes(q) || !!role && !item.dataset.userRoles.includes(`|${role}|`);
            });
        }
        modal.querySelector('[data-select-all]').addEventListener('click', () => {
            checks.forEach(c => {
                if (!c.closest('[data-user-item]').hidden) c.checked = true;
            });
            count();
        });
        modal.querySelector('[data-deselect-all]').addEventListener('click', () => {
            checks.forEach(c => {
                if (!c.closest('[data-user-item]').hidden) c.checked = false;
            });
            count();
        });
        checks.forEach(c => c.addEventListener('change', count));
        form.addEventListener('submit', e => {
            if (step !== 1) {
                e.preventDefault();
                return;
            }
            submit.disabled = true;
            submit.textContent = 'Creating…';
        });
        modal.addEventListener('hidden.bs.modal', () => {
            form.reset();
            step = 0;
            submit.disabled = false;
            submit.textContent = 'Create Team';
            render();
            count();
        });
        render();
        count();
    });
})();
