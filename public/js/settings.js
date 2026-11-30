/**
 * Obsługa interakcji po stronie klienta na ekranie ustawień (/settings):
 * - aktualizacja etykiety suwaka zasięgu (DO X KM) na żywo,
 * - przeniesienie fokusu i zaznaczenie pola przy kliknięciu przycisków ZMIEŃ / EDYTUJ.
 */
(function () {
    'use strict';

    function initRadiusSlider() {
        const slider = document.getElementById('search-radius');
        const output = document.getElementById('radius-output');

        if (!slider || !output) {
            return;
        }

        const updateRadiusLabel = function () {
            output.textContent = 'DO ' + slider.value + ' KM';
        };

        slider.addEventListener('input', updateRadiusLabel);
        slider.addEventListener('change', updateRadiusLabel);
        updateRadiusLabel();
    }

    function initInlineEditButtons() {
        const buttons = document.querySelectorAll('[data-focus-target]');

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                const targetId = button.getAttribute('data-focus-target');
                if (!targetId) {
                    return;
                }

                const input = document.getElementById(targetId);
                if (!input) {
                    return;
                }

                input.focus();
                if (typeof input.select === 'function') {
                    input.select();
                }
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initRadiusSlider();
            initInlineEditButtons();
        });
    } else {
        initRadiusSlider();
        initInlineEditButtons();
    }
})();
