import LinkBrowser from '@typo3/backend/link-browser.js';

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form.id !== 'psbits-payment-link-form') {
        return;
    }

    event.preventDefault();
    const parameters = new URLSearchParams(new FormData(form));

    const get = (field) => parameters.get(field).trim();
    const iban = get('iban').replaceAll(' ', '').toUpperCase();
    const bic = get('bic').replaceAll(' ', '').toUpperCase();
    const amount = get('amount').replace(',', '.');
    const recipient = get('recipient');
    const reference = get('reference');
    let remainder = 0;

    for (const character of iban.slice(4) + iban.slice(0, 4)) {
        const digits = /[A-Z]/.test(character) ? String(character.charCodeAt(0) - 55) : character;

        for (const digit of digits) {
            remainder = (remainder * 10 + Number(digit)) % 97;
        }
    }

    const normalizedAmount = amount === '' ? '' : Number(amount).toFixed(2);
    const payload = ['BCD', '002', '1', 'SCT', bic, recipient, iban, amount === '' ? '' : `EUR${normalizedAmount}`, '', '', reference].join('\n');
    const checks = [
        ['invalidIban', /^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/.test(iban) && remainder === 1],
        ['invalidBic', bic === '' || /^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/.test(bic)],
        ['invalidAmount', amount === '' || (/^\d{1,9}(\.\d{1,2})?$/.test(amount) && Number(amount) > 0)],
        ['invalidRecipient', recipient !== '' && [...recipient].length <= 70],
        ['invalidReference', [...reference].length <= 140],
        ['invalidCharacters', ![...recipient + reference].some((character) => character.charCodeAt(0) < 32 || character.charCodeAt(0) === 127)],
        ['invalidPayload', new TextEncoder().encode(payload).length <= 331],
    ];
    const error = checks.find(([, valid]) => !valid)?.[0];

    form.querySelectorAll('[data-psbits-payment-error]').forEach((message) => {
        message.hidden = message.dataset.psbitsPaymentError !== error;
    });

    if (error) {
        return;
    }

    parameters.set('amount', normalizedAmount);
    parameters.set('bic', bic);
    parameters.set('iban', iban);
    parameters.set('recipient', recipient);
    parameters.set('reference', reference);
    LinkBrowser.finalizeFunction(`t3://psbitsPayment?${parameters.toString()}`);
});
