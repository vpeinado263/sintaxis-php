(() => {
    'use strict';

    const form = document.querySelector('[data-clinical-form]');
    if (!form) {
        return;
    }

    document.body.classList.add('js-enabled');
    form.noValidate = true;

    const steps = Array.from(form.querySelectorAll('.step'));
    const tabs = Array.from(form.querySelectorAll('[data-step-target]'));
    const prevButton = form.querySelector('[data-step-prev]');
    const nextButton = form.querySelector('[data-step-next]');
    const submitButton = form.querySelector('[data-submit]');
    const clientError = document.getElementById('client-error');
    const missingList = clientError ? clientError.querySelector('[data-missing-list]') : null;
    const progressCount = document.querySelector('[data-progress-count]');
    const progressTotal = document.querySelector('[data-progress-total]');
    const progressBar = document.querySelector('[data-progress-bar]');
    const requiredFields = Array.from(form.querySelectorAll('[required]'));

    let currentStep = 0;

    const stepOf = (field) => steps.indexOf(field.closest('.step'));

    const labelFor = (field) => {
        const label = form.querySelector('label[for="' + field.id + '"]');
        return label ? label.textContent.replace('*', '').trim() : field.name;
    };

    const showStep = (index, focusField = false) => {
        if (steps.length === 0) {
            return;
        }

        currentStep = Math.max(0, Math.min(index, steps.length - 1));

        steps.forEach((step, stepIndex) => {
            step.classList.toggle('is-active', stepIndex === currentStep);
        });

        tabs.forEach((tab, tabIndex) => {
            const active = tabIndex === currentStep;
            tab.classList.toggle('is-active', active);
            if (active) {
                tab.setAttribute('aria-current', 'step');
            } else {
                tab.removeAttribute('aria-current');
            }
        });

        if (prevButton) {
            prevButton.hidden = currentStep === 0;
        }
        if (nextButton) {
            nextButton.hidden = currentStep === steps.length - 1;
        }
        if (submitButton) {
            submitButton.hidden = currentStep !== steps.length - 1;
        }

        if (focusField) {
            const firstField = steps[currentStep].querySelector('input, select, textarea');
            if (firstField) {
                firstField.focus({ preventScroll: true });
            }
        }
    };

    const isFilled = (field) => {
        if (field.disabled) {
            return false;
        }
        if (field.type === 'checkbox' || field.type === 'radio') {
            return field.checked;
        }

        return String(field.value).trim() !== '';
    };

    const updateProgress = () => {
        const total = requiredFields.length;
        const complete = requiredFields.filter(isFilled).length;
        const percentage = total === 0 ? 0 : Math.round((complete / total) * 100);

        if (progressCount) {
            progressCount.textContent = String(complete);
        }
        if (progressTotal) {
            progressTotal.textContent = String(total);
        }
        if (progressBar) {
            progressBar.style.width = percentage + '%';
        }

        steps.forEach((step, index) => {
            const tab = tabs[index];
            if (!tab) {
                return;
            }
            const fields = Array.from(step.querySelectorAll('[required]'));
            tab.classList.toggle('is-done', fields.length > 0 && fields.every(isFilled));
        });
    };

    const markField = (field, invalid) => {
        field.setAttribute('aria-invalid', invalid ? 'true' : 'false');
    };

    const invalidFields = () => requiredFields.filter((field) => !field.checkValidity());

    const showClientErrors = (fields) => {
        if (!clientError || !missingList) {
            return;
        }

        missingList.textContent = '';
        fields.forEach((field) => {
            markField(field, true);
            const item = document.createElement('li');
            item.textContent = labelFor(field);
            const link = document.createElement('a');
            link.href = '#' + field.id;
            link.textContent = ' completar';
            item.appendChild(link);
            missingList.appendChild(item);
        });

        clientError.hidden = fields.length === 0;
    };

    const hideClientErrors = () => {
        if (clientError) {
            clientError.hidden = true;
        }
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            showStep(Number(tab.dataset.stepTarget) - 1, true);
        });
    });

    if (prevButton) {
        prevButton.addEventListener('click', () => showStep(currentStep - 1, true));
    }

    if (nextButton) {
        nextButton.addEventListener('click', () => showStep(currentStep + 1, true));
    }

    form.addEventListener('input', (event) => {
        const field = event.target;
        if (!(field instanceof HTMLInputElement) && !(field instanceof HTMLSelectElement)) {
            return;
        }
        if (field.hasAttribute('aria-invalid')) {
            markField(field, !field.checkValidity());
        }
        if (invalidFields().length === 0) {
            hideClientErrors();
        }
        updateProgress();
    });

    form.addEventListener('change', (event) => {
        const field = event.target;
        if (field instanceof HTMLInputElement || field instanceof HTMLSelectElement) {
            if (field.hasAttribute('aria-invalid')) {
                markField(field, !field.checkValidity());
            }
        }
        if (invalidFields().length === 0) {
            hideClientErrors();
        }
        updateProgress();
    });

    form.addEventListener('submit', (event) => {
        const invalid = invalidFields();

        if (invalid.length > 0) {
            event.preventDefault();
            showClientErrors(invalid);
            showStep(stepOf(invalid[0]), true);
            return;
        }

        hideClientErrors();
    });

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        const link = target.closest('a[href^="#"]');
        if (!link) {
            return;
        }

        const id = decodeURIComponent(link.getAttribute('href').slice(1));
        const field = document.getElementById(id);
        if (!field) {
            return;
        }

        const index = stepOf(field);
        if (index === -1) {
            return;
        }

        event.preventDefault();
        showStep(index, true);
    });

    const firstError = form.dataset.firstError;
    if (firstError) {
        const field = form.elements.namedItem(firstError);
        if (field instanceof HTMLElement) {
            const index = stepOf(field);
            if (index !== -1) {
                showStep(index, false);
            }
        }
    } else {
        showStep(0, false);
    }

    updateProgress();
})();
