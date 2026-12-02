import LinkBrowser from '@typo3/backend/link-browser.js';

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form.id !== 'psbits-clipboard-link-form') {
        return;
    }

    event.preventDefault();
    const parameters = new URLSearchParams(new FormData(form));
    LinkBrowser.finalizeFunction(`t3://psbitsClipboard?${parameters.toString()}`);
});
