import copyToClipboard from './Modules/clipboard.js';

// Delegated events also handle copy controls inserted dynamically, including payment dialog buttons.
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
