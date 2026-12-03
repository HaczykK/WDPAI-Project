/**
 * Obsługa kopiowania adresu obiektu w szczegółach ustawki (/game/{id}).
 */
(function () {
    'use strict';

    function initAddressCopy() {
        const buttons = document.querySelectorAll('[data-copy-address]');

        buttons.forEach(function (button) {
            const defaultText = button.textContent;

            button.addEventListener('click', function () {
                const address = button.getAttribute('data-copy-address') || '';
                if (!address || !navigator.clipboard) {
                    return;
                }

                navigator.clipboard.writeText(address).then(function () {
                    button.textContent = '✔ SKOPIOWANO!';
                    setTimeout(function () {
                        button.textContent = defaultText;
                    }, 2000);
                });
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAddressCopy);
    } else {
        initAddressCopy();
    }
})();
