let feedbackId = 0;

function showCopyError(element, feedback) {
    const error = document.querySelector('[data-psbits-copy-error-template]').content.firstElementChild.cloneNode(true);
    const id = `psbits-copy-error-${++feedbackId}`;
    error.querySelector('[data-psbits-copy-error-title]').id = `${id}-title`;
    error.querySelector('[data-psbits-copy-error-description]').id = `${id}-description`;
    const manualCopy = error.querySelector('[data-psbits-copy-manual]');
    manualCopy.setAttribute('aria-describedby', `${id}-description`);
    manualCopy.value = element.dataset.psbitsCopyText;
    const modal = element.closest('.modal');
    const close = () => {
        if (!feedback.copyError?.contains(error)) {
            return;
        }

        feedback.copyError.remove();
        feedback.copyError = null;
        element.focus();
    };

    if (modal) {
        error.setAttribute('role', 'region');
        error.setAttribute('aria-labelledby', `${id}-title`);
        modal.querySelector('.modal-body').append(error);
        feedback.copyError = error;
        error.querySelector('[data-psbits-copy-error-close]').addEventListener('click', close);
    } else {
        const dialog = document.querySelector('[data-psbits-copy-error-modal-template]').content.firstElementChild.cloneNode(true);
        dialog.setAttribute('aria-labelledby', `${id}-title`);
        dialog.setAttribute('aria-describedby', `${id}-description`);
        error.className = '';
        dialog.querySelector('.modal-body').append(error);
        document.body.append(dialog);
        feedback.copyError = dialog;
        const errorModal = new bootstrap.Modal(dialog);
        dialog.addEventListener('hidden.bs.modal', () => {
            errorModal.dispose();
            close();
        }, { once: true });
        dialog.addEventListener('shown.bs.modal', () => {
            manualCopy.focus();
            manualCopy.select();
        }, { once: true });
        error.querySelector('[data-psbits-copy-error-close]').addEventListener('click', () => errorModal.hide());
        errorModal.show();
        return;
    }

    manualCopy.focus();
    manualCopy.select();
}

async function copyToClipboard(element) {
    const feedback = element.closest('[data-psbits-copy-control]').querySelector('[data-psbits-copy-status]');

    clearTimeout(feedback.copyTimeout);
    const success = feedback.querySelector('[data-psbits-copy-success]');
    feedback.copyError?.remove();
    feedback.copyError = null;
    success.classList.add('d-none');

    try {
        await navigator.clipboard.writeText(element.dataset.psbitsCopyText);
        success.classList.remove('d-none');
        feedback.copyTimeout = setTimeout(() => {
            success.classList.add('d-none');
        }, 2000);
    } catch {
        showCopyError(element, feedback);
    }
}

// Register delegated handlers in this shared module, even when entrypoints have different version queries.
document.addEventListener('click', (event) => {
    const element = event.target.closest('[data-psbits-copy-text]');

    if (!element) {
        return;
    }

    event.preventDefault();
    copyToClipboard(element);
});

function showTooltip(event) {
    const button = event.target.closest('button[data-psbits-copy-text]');

    if (button) {
        let tooltip = button.querySelector('[role="tooltip"]');

        if (!tooltip) {
            tooltip = document.createElement('span');
            tooltip.className = 'psbits-copy-tooltip';
            tooltip.id = `psbits-copy-tooltip-${++feedbackId}`;
            tooltip.setAttribute('role', 'tooltip');
            tooltip.textContent = button.getAttribute('aria-label');
            button.setAttribute('aria-describedby', tooltip.id);
            button.append(tooltip);
        }

        tooltip.hidden = false;
    }
}

document.addEventListener('focusin', showTooltip);
document.addEventListener('pointerover', showTooltip);
document.addEventListener('keydown', (event) => {
    if ('Escape' === event.key) {
        document.querySelectorAll('.psbits-copy-tooltip').forEach(tooltip => { tooltip.hidden = true; });
    }
});
