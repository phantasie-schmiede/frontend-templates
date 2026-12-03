const feedbackElements = new WeakMap();

async function copyToClipboard(element) {
    let feedback = feedbackElements.get(element);

    if (!feedback) {
        const template = document.createElement('template');
        template.innerHTML = element.dataset.psbitsCopyFeedback;
        feedback = template.content.firstElementChild;
        element.after(feedback);
        feedbackElements.set(element, feedback);
    }

    clearTimeout(feedback.copyTimeout);
    const error = feedback.querySelector('[data-psbits-copy-error]');
    const success = feedback.querySelector('[data-psbits-copy-success]');
    error.classList.add('d-none');
    success.classList.add('d-none');

    try {
        await navigator.clipboard.writeText(element.dataset.psbitsCopyText);
        success.classList.remove('d-none');
        feedback.copyTimeout = setTimeout(() => {
            success.classList.add('d-none');
        }, 2000);
    } catch {
        const manualCopy = feedback.querySelector('[data-psbits-copy-manual]');
        manualCopy.value = element.dataset.psbitsCopyText;
        error.classList.remove('d-none');
        manualCopy.focus();
        manualCopy.select();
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

document.addEventListener('keydown', (event) => {
    if (' ' === event.key && event.target.matches('a[role="button"][data-psbits-copy-text]')) {
        event.preventDefault();
        event.target.click();
    }
});
