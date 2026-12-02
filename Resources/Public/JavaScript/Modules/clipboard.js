const feedbackElements = new WeakMap();

export default async function copyToClipboard(element) {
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
    error.hidden = true;
    success.hidden = true;

    try {
        await navigator.clipboard.writeText(element.dataset.psbitsCopyText);
        success.hidden = false;
        feedback.copyTimeout = setTimeout(() => {
            success.hidden = true;
        }, 2000);
    } catch {
        const manualCopy = feedback.querySelector('[data-psbits-copy-manual]');
        manualCopy.value = element.dataset.psbitsCopyText;
        error.hidden = false;
        manualCopy.focus();
        manualCopy.select();
    }
}
