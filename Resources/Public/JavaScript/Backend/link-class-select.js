function replaceClassField() {
    const field = document.querySelector('[name="lclass"]');

    if (!field || field.hasAttribute('data-psbits-link-class-select')) {
        return;
    }

    const value = field.value;
    const select = document.createElement('select');

    for (const attribute of field.attributes) {
        if (!['type', 'value', 'class'].includes(attribute.name)) {
            select.setAttribute(attribute.name, attribute.value);
        }
    }

    select.className = 'form-select t3js-class-selector';
    select.setAttribute('data-psbits-link-class-select', '');

    const choices = [
        ['', TYPO3.lang['linkClass.default']],
        ['btn btn-primary', TYPO3.lang['linkClass.primary']],
        ['btn btn-secondary', TYPO3.lang['linkClass.secondary']],
    ];

    for (const [className, label] of choices) {
        const option = document.createElement('option');

        option.value = className;
        option.textContent = label;
        select.append(option);
    }

    select.value = choices.some(([className]) => className === value) ? value : '';
    field.replaceWith(select);
}

// Wizard tab navigation can replace the form without reloading the document.
new MutationObserver(replaceClassField).observe(document.documentElement, { childList: true, subtree: true });
replaceClassField();
