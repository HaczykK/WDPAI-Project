/**
 * Obsługa interakcji w Szatni (/locker-room):
 * - kopiowanie numeru telefonu BLIK do schowka,
 * - wysłanie przypomnienia (ping) do dłużników zrzutki,
 * - wezwanie gracza z ławki rezerwowych.
 */
(function () {
    'use strict';

    function copyTextToClipboard(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }

        return new Promise(function (resolve, reject) {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.setAttribute('readonly', '');
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();

            try {
                const ok = document.execCommand('copy');
                document.body.removeChild(textarea);
                if (ok) {
                    resolve();
                } else {
                    reject(new Error('Copy command failed'));
                }
            } catch (err) {
                document.body.removeChild(textarea);
                reject(err);
            }
        });
    }

    function initCopyButtons() {
        const copyButtons = document.querySelectorAll('[data-copy-text]');

        copyButtons.forEach(function (button) {
            const defaultMarkup = button.innerHTML;

            button.addEventListener('click', function () {
                const rawPhone = button.getAttribute('data-copy-text') || '';
                const cleanPhone = rawPhone.replace(/\s+/g, '');
                if (!cleanPhone) {
                    return;
                }

                copyTextToClipboard(cleanPhone).then(function () {
                    button.textContent = '✔ SKOPIOWANO!';
                    setTimeout(function () {
                        button.innerHTML = defaultMarkup;
                    }, 2000);
                }).catch(function () {
                    button.textContent = 'BŁĄD KOPIOWANIA';
                    setTimeout(function () {
                        button.innerHTML = defaultMarkup;
                    }, 2000);
                });
            });
        });
    }

    function markButtonAsSent(button, labelText) {
        button.textContent = '✔ ' + labelText;
        button.disabled = true;
        button.style.opacity = '0.75';
        button.style.cursor = 'default';
    }

    function initActionButtons() {
        const pingButtons = document.querySelectorAll('[data-ping-user]');
        pingButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                markButtonAsSent(button, 'WYSŁANO');
            });
        });

        const pingAllButton = document.querySelector('[data-ping-all]');
        if (pingAllButton) {
            pingAllButton.addEventListener('click', function () {
                pingButtons.forEach(function (btn) {
                    markButtonAsSent(btn, 'WYSŁANO');
                });
                markButtonAsSent(pingAllButton, 'PRZYPOMNIANO');
            });
        }

        const summonButtons = document.querySelectorAll('[data-summon-user]');
        summonButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                markButtonAsSent(button, 'WEZWANO');
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initCopyButtons();
            initActionButtons();
        });
    } else {
        initCopyButtons();
        initActionButtons();
    }
})();
