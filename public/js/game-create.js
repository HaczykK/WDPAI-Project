/**
 * Obsługa interakcji w kreatorze ustawki (/game-create):
 * - przyciski - / + dla limitu graczy,
 * - auto-kalkulator zrzutki na osobę (koszt obiektu / limit graczy),
 * - aktualizacja na żywo karty podsumowania (Szkic rozpisu).
 */
(function () {
    'use strict';

    function clampNumber(value, min, max) {
        if (Number.isNaN(value)) {
            return min;
        }
        return Math.min(max, Math.max(min, value));
    }

    function initGameCreateForm() {
        const playersInput = document.getElementById('create-players-limit');
        const costInput = document.getElementById('create-total-cost');
        const perPersonEl = document.getElementById('create-cost-per-person');
        const stepperButtons = document.querySelectorAll('[data-stepper]');

        const locationInput = document.getElementById('create-location');
        const dateInput = document.getElementById('create-date');
        const timeInput = document.getElementById('create-time');
        const durationSelect = document.getElementById('create-duration');

        const visibilityRadios = document.querySelectorAll('input[name="visibility"]');
        const sportRadios = document.querySelectorAll('input[name="sport"]');

        const summarySportEl = document.getElementById('summary-sport');
        const summaryLocationEl = document.getElementById('summary-location');
        const summaryDatetimeEl = document.getElementById('summary-datetime');
        const summaryPlayersEl = document.getElementById('summary-players');
        const summaryCostEl = document.getElementById('summary-cost');
        const summaryVisibilityEl = document.getElementById('summary-visibility');

        function updateFinanceSummary() {
            if (!playersInput || !costInput) {
                return;
            }

            const players = clampNumber(parseInt(playersInput.value, 10) || 2, 2, 40);
            const totalCost = Math.max(0, parseInt(costInput.value, 10) || 0);
            const perPerson = totalCost > 0 ? Math.ceil(totalCost / players) : 0;

            if (perPersonEl) {
                perPersonEl.textContent = perPerson > 0 ? perPerson + ' PLN / OS.' : '0 PLN (FREE)';
            }

            if (summaryPlayersEl) {
                summaryPlayersEl.textContent = players + ' OSÓB';
            }

            if (summaryCostEl) {
                summaryCostEl.textContent = perPerson > 0 ? perPerson + ' PLN / OS.' : 'FREE (0 PLN)';
            }
        }

        function updateScheduleSummary() {
            if (summaryLocationEl && locationInput) {
                const text = locationInput.value.trim();
                summaryLocationEl.textContent = text !== '' ? text : 'Nie podano jeszcze adresu';
            }

            if (summaryDatetimeEl && dateInput && timeInput && durationSelect) {
                const dateVal = dateInput.value || '---- -- --';
                const timeVal = timeInput.value || '--:--';
                const durationVal = durationSelect.value || '90';
                summaryDatetimeEl.textContent = dateVal + ', ' + timeVal + ' • ' + durationVal + ' min';
            }
        }

        function updateSportSummary() {
            if (!summarySportEl) {
                return;
            }

            const checked = document.querySelector('input[name="sport"]:checked');
            if (!checked) {
                return;
            }

            const icon = checked.getAttribute('data-sport-icon') || '⚽';
            const name = checked.getAttribute('data-sport-name') || 'Sport';
            const spans = summarySportEl.querySelectorAll('span');

            if (spans.length >= 2) {
                spans[0].textContent = icon;
                spans[1].textContent = name;
            }
        }

        function updateVisibilitySummary() {
            if (!summaryVisibilityEl) {
                return;
            }

            const checked = document.querySelector('input[name="visibility"]:checked');
            if (checked) {
                summaryVisibilityEl.textContent = checked.getAttribute('data-visibility-label') || 'PUBLICZNA';
            }
        }

        stepperButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                if (!playersInput) {
                    return;
                }

                const min = parseInt(playersInput.min, 10) || 2;
                const max = parseInt(playersInput.max, 10) || 40;
                const current = parseInt(playersInput.value, 10) || min;
                const delta = button.getAttribute('data-stepper') === 'plus' ? 1 : -1;

                playersInput.value = String(clampNumber(current + delta, min, max));
                updateFinanceSummary();
            });
        });

        if (playersInput) {
            playersInput.addEventListener('input', updateFinanceSummary);
            playersInput.addEventListener('change', function () {
                playersInput.value = String(clampNumber(parseInt(playersInput.value, 10) || 2, 2, 40));
                updateFinanceSummary();
            });
        }

        if (costInput) {
            costInput.addEventListener('input', updateFinanceSummary);
        }

        if (locationInput) {
            locationInput.addEventListener('input', updateScheduleSummary);
        }
        if (dateInput) {
            dateInput.addEventListener('change', updateScheduleSummary);
        }
        if (timeInput) {
            timeInput.addEventListener('change', updateScheduleSummary);
        }
        if (durationSelect) {
            durationSelect.addEventListener('change', updateScheduleSummary);
        }

        sportRadios.forEach(function (radio) {
            radio.addEventListener('change', updateSportSummary);
        });

        visibilityRadios.forEach(function (radio) {
            radio.addEventListener('change', updateVisibilitySummary);
        });

        updateFinanceSummary();
        updateScheduleSummary();
        updateSportSummary();
        updateVisibilitySummary();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initGameCreateForm);
    } else {
        initGameCreateForm();
    }
})();
