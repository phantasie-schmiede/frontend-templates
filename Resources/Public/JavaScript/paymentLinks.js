import './clipboardLinks.js';

// Delegated events also handle links and payment dialogs inserted dynamically.
document.addEventListener('click', (event) => {
    const element = event.target.closest('[data-psbits-payment-dialog]');

    if (!element) {
        return;
    }

    event.preventDefault();

    const template = document.createElement('template');
    template.innerHTML = element.dataset.psbitsPaymentDialog;
    const dialog = template.content.firstElementChild;
    document.body.append(dialog);
    const modal = new bootstrap.Modal(dialog);
    dialog.addEventListener('hidden.bs.modal', () => {
        modal.dispose();
        dialog.remove();
        element.focus();
    }, { once: true });
    modal.show();
});

document.addEventListener('keydown', (event) => {
    if (' ' === event.key && event.target.matches('a[role="button"][data-psbits-payment-dialog]')) {
        event.preventDefault();
        event.target.click();
    }
});
