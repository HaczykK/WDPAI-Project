/**
 * Obsługa interakcji i dynamicznej walidacji w kreatorze ustawki (/game-create):
 * - przyciski - / + dla limitu graczy,
 * - auto-kalkulator zrzutki na osobę (koszt obiektu / limit graczy),
 * - aktualizacja na żywo karty podsumowania (Szkic rozpisu),
 * - dynamiczna walidacja pól spójna z GameController::validateGameCreate().
 */
(function () {
    'use strict';

    const ALLOWED_DURATIONS = ['60', '90', '120'];
    const DIGITS_REGEX = /^\d+$/;

    function clampNumber(value, min, max) {
        if (Number.isNaN(value)) {
            return min;
        }
        return Math.min(max, Math.max(min, value));
    }

    function parseLocalDateTime(dateValue, timeValue) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(dateValue) || !/^\d{2}:\d{2}$/.test(timeValue)) {
            return null;
        }

        const dateParts = dateValue.split('-').map(Number);
        const timeParts = timeValue.split(':').map(Number);
        const year = dateParts[0];
        const month = dateParts[1];
        const day = dateParts[2];
        const hours = timeParts[0];
        const minutes = timeParts[1];

        const parsed = new Date(year, month - 1, day, hours, minutes, 0, 0);

        if (
            Number.isNaN(parsed.getTime()) ||
            parsed.getFullYear() !== year ||
            parsed.getMonth() !== month - 1 ||
            parsed.getDate() !== day ||
            parsed.getHours() !== hours ||
            parsed.getMinutes() !== minutes
        ) {
            return null;
        }

        return parsed;
    }

    function initGameCreateForm() {
        const form = document.getElementById('game-create-form');
        const clientAlert = document.getElementById('create-client-alert');
        const clientAlertMessage = clientAlert ? clientAlert.querySelector('.alert-message') : null;

        const titleInput = document.getElementById('create-title');
        const joinCodeBox = document.getElementById('create-join-code-box');
        const joinCodeInput = document.getElementById('create-join-code');
        const joinCodeToggleBtn = document.querySelector('[data-toggle-join-code]');
        const locationInput = document.getElementById('create-location');
        const dateInput = document.getElementById('create-date');
        const timeInput = document.getElementById('create-time');
        const durationSelect = document.getElementById('create-duration');
        const latInput = document.getElementById('create-lat');
        const lngInput = document.getElementById('create-lng');
        const playersInput = document.getElementById('create-players-limit');
        const costInput = document.getElementById('create-total-cost');

        const perPersonEl = document.getElementById('create-cost-per-person');
        const stepperButtons = document.querySelectorAll('[data-stepper]');
        const visibilityRadios = document.querySelectorAll('input[name="visibility"]');
        const sportRadios = document.querySelectorAll('input[name="sport"]');

        const summarySportEl = document.getElementById('summary-sport');
        const summaryLocationEl = document.getElementById('summary-location');
        const summaryDatetimeEl = document.getElementById('summary-datetime');
        const summaryPlayersEl = document.getElementById('summary-players');
        const summaryCostEl = document.getElementById('summary-cost');
        const summaryVisibilityEl = document.getElementById('summary-visibility');

        const errors = {
            joinCode: document.getElementById('create-join-code-error'),
            title: document.getElementById('create-title-error'),
            location: document.getElementById('create-location-error'),
            date: document.getElementById('create-date-error'),
            time: document.getElementById('create-time-error'),
            duration: document.getElementById('create-duration-error'),
            coords: document.getElementById('create-coords-error'),
            players: document.getElementById('create-players-limit-error'),
            cost: document.getElementById('create-total-cost-error'),
        };

        const touched = {
            joinCode: false,
            title: false,
            location: false,
            date: false,
            time: false,
            duration: false,
            players: false,
            cost: false,
        };
        let hasSubmitted = false;

        function isPrivateVisibilitySelected() {
            const checked = document.querySelector('input[name="visibility"]:checked');
            return Boolean(checked && checked.value === 'private');
        }

        function setFieldState(input, visualTarget, errorEl, message, shouldShowValid) {
            const isInvalid = message !== '';

            if (visualTarget) {
                visualTarget.classList.toggle('is-invalid', isInvalid);
                visualTarget.classList.toggle('is-valid', !isInvalid && shouldShowValid);
            }

            if (input) {
                if (isInvalid) {
                    input.setAttribute('aria-invalid', 'true');
                } else {
                    input.removeAttribute('aria-invalid');
                }
            }

            if (errorEl) {
                errorEl.textContent = message;
                errorEl.hidden = !isInvalid;
            }
        }

        function updateClientAlert(message) {
            if (!clientAlert || !clientAlertMessage) {
                return;
            }

            if (message) {
                clientAlertMessage.textContent = message;
                clientAlert.hidden = false;
            } else {
                clientAlertMessage.textContent = '';
                clientAlert.hidden = true;
            }
        }

        function validateJoinCode(forceDisplay) {
            if (!joinCodeInput) {
                return true;
            }

            const wrapper = joinCodeInput.closest('.create-input-with-icon') || joinCodeInput;

            if (!isPrivateVisibilitySelected()) {
                setFieldState(joinCodeInput, wrapper, errors.joinCode, '', false);
                return true;
            }

            const value = joinCodeInput.value.trim();
            const message = value.length < 4 || value.length > 32
                ? 'Podaj hasło lub kod dostępu dla zamkniętego lobby (od 4 do 32 znaków).'
                : '';

            if (forceDisplay || touched.joinCode || hasSubmitted) {
                setFieldState(joinCodeInput, wrapper, errors.joinCode, message, value.length >= 4);
            }

            return message === '';
        }

        function validateTitle(forceDisplay) {
            if (!titleInput) {
                return true;
            }

            const value = titleInput.value.trim();
            const message = value.length > 100
                ? 'Tytuł ustawki nie może przekraczać 100 znaków.'
                : '';

            if (forceDisplay || touched.title || hasSubmitted) {
                setFieldState(titleInput, titleInput, errors.title, message, value.length > 0);
            }

            return message === '';
        }

        function validateLocation(forceDisplay) {
            if (!locationInput) {
                return true;
            }

            const value = locationInput.value.trim();
            const message = value.length < 3 || value.length > 120
                ? 'Podaj nazwę boiska lub adres (od 3 do 120 znaków).'
                : '';

            if (forceDisplay || touched.location || hasSubmitted) {
                const wrapper = locationInput.closest('.create-input-with-icon') || locationInput;
                setFieldState(locationInput, wrapper, errors.location, message, value.length >= 3);
            }

            return message === '';
        }

        function validateDateTime(forceDisplay) {
            if (!dateInput || !timeInput) {
                return true;
            }

            const dateVal = dateInput.value.trim();
            const timeVal = timeInput.value.trim();
            let dateMessage = '';
            let timeMessage = '';

            if (dateVal === '') {
                dateMessage = 'Wybierz datę spotkania.';
            }
            if (timeVal === '') {
                timeMessage = 'Wybierz godzinę rozpoczęcia.';
            }

            if (dateMessage === '' && timeMessage === '') {
                const parsed = parseLocalDateTime(dateVal, timeVal);
                if (!parsed) {
                    dateMessage = 'Podaj poprawną datę oraz godzinę rozpoczęcia ustawki.';
                } else if (parsed.getTime() < Date.now() - 300000) {
                    dateMessage = 'Termin ustawki nie może być w przeszłości.';
                }
            }

            if (forceDisplay || touched.date || touched.time || hasSubmitted) {
                setFieldState(dateInput, dateInput, errors.date, dateMessage, dateVal !== '');
                setFieldState(timeInput, timeInput, errors.time, timeMessage, timeVal !== '' && dateMessage === '');
            }

            return dateMessage === '' && timeMessage === '';
        }

        function validateDuration(forceDisplay) {
            if (!durationSelect) {
                return true;
            }

            const value = durationSelect.value;
            const message = ALLOWED_DURATIONS.indexOf(value) === -1
                ? 'Wybierz poprawny czas trwania ustawki.'
                : '';

            if (forceDisplay || touched.duration || hasSubmitted) {
                setFieldState(durationSelect, durationSelect, errors.duration, message, true);
            }

            return message === '';
        }

        function validatePlayers(forceDisplay) {
            if (!playersInput) {
                return true;
            }

            const raw = playersInput.value.trim();
            const num = DIGITS_REGEX.test(raw) ? parseInt(raw, 10) : NaN;
            const message = Number.isNaN(num) || num < 2 || num > 40
                ? 'Limit graczy musi wynosić od 2 do 40 osób.'
                : '';

            if (forceDisplay || touched.players || hasSubmitted) {
                const box = playersInput.closest('.create-stepper-box') || playersInput;
                setFieldState(playersInput, box, errors.players, message, false);
            }

            return message === '';
        }

        function validateCost(forceDisplay) {
            if (!costInput) {
                return true;
            }

            const raw = costInput.value.trim();
            const num = DIGITS_REGEX.test(raw) ? parseInt(raw, 10) : NaN;
            const message = Number.isNaN(num) || num < 0 || num > 5000
                ? 'Koszt wynajęcia obiektu musi mieścić się w zakresie 0–5000 PLN.'
                : '';

            if (forceDisplay || touched.cost || hasSubmitted) {
                const box = costInput.closest('.create-cost-box') || costInput;
                setFieldState(costInput, box, errors.cost, message, false);
            }

            return message === '';
        }

        function validateCoords(forceDisplay) {
            if (!latInput || !lngInput) {
                return true;
            }

            const lat = Number(latInput.value);
            const lng = Number(lngInput.value);
            const isValid =
                Number.isFinite(lat) &&
                Number.isFinite(lng) &&
                lat >= -90 &&
                lat <= 90 &&
                lng >= -180 &&
                lng <= 180;
            const message = isValid ? '' : 'Współrzędne lokalizacji na mapie są nieprawidłowe.';

            if (forceDisplay || hasSubmitted) {
                if (errors.coords) {
                    errors.coords.textContent = message;
                    errors.coords.hidden = !message;
                }
            }

            return isValid;
        }

        function refreshAlertIfResolved() {
            if (!hasSubmitted) {
                return;
            }

            if (
                validateJoinCode(false) &&
                validateTitle(false) &&
                validateLocation(false) &&
                validateDateTime(false) &&
                validateDuration(false) &&
                validateCoords(false) &&
                validatePlayers(false) &&
                validateCost(false)
            ) {
                updateClientAlert('');
            }
        }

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
            const isPrivate = isPrivateVisibilitySelected();

            if (joinCodeBox) {
                joinCodeBox.hidden = !isPrivate;
            }

            if (joinCodeInput) {
                joinCodeInput.required = isPrivate;
                if (!isPrivate) {
                    touched.joinCode = false;
                    validateJoinCode(true);
                }
            }

            if (summaryVisibilityEl) {
                const checked = document.querySelector('input[name="visibility"]:checked');
                if (checked) {
                    summaryVisibilityEl.textContent = checked.getAttribute('data-visibility-label') || 'PUBLICZNA';
                }
                summaryVisibilityEl.classList.toggle('is-private', isPrivate);
                summaryVisibilityEl.classList.toggle('is-public', !isPrivate);
            }

            refreshAlertIfResolved();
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
                touched.players = true;
                updateFinanceSummary();
                validatePlayers(true);
                refreshAlertIfResolved();
            });
        });

        if (joinCodeToggleBtn && joinCodeInput) {
            joinCodeToggleBtn.addEventListener('click', function () {
                const isHidden = joinCodeInput.type === 'password';
                joinCodeInput.type = isHidden ? 'text' : 'password';
                joinCodeToggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            });
        }

        if (joinCodeInput) {
            joinCodeInput.addEventListener('blur', function () {
                touched.joinCode = true;
                validateJoinCode(true);
            });
            joinCodeInput.addEventListener('input', function () {
                if (touched.joinCode || hasSubmitted) {
                    validateJoinCode(true);
                    refreshAlertIfResolved();
                }
            });
        }

        if (titleInput) {
            titleInput.addEventListener('blur', function () {
                touched.title = true;
                validateTitle(true);
            });
            titleInput.addEventListener('input', function () {
                if (touched.title || hasSubmitted || titleInput.value.trim().length > 100) {
                    touched.title = true;
                    validateTitle(true);
                    refreshAlertIfResolved();
                }
            });
        }

        if (locationInput) {
            locationInput.addEventListener('blur', function () {
                touched.location = true;
                validateLocation(true);
            });
            locationInput.addEventListener('input', function () {
                updateScheduleSummary();
                if (touched.location || hasSubmitted) {
                    validateLocation(true);
                    refreshAlertIfResolved();
                }
            });
        }

        if (dateInput) {
            dateInput.addEventListener('blur', function () {
                touched.date = true;
                validateDateTime(true);
            });
            dateInput.addEventListener('change', function () {
                touched.date = true;
                updateScheduleSummary();
                validateDateTime(true);
                refreshAlertIfResolved();
            });
        }

        if (timeInput) {
            timeInput.addEventListener('blur', function () {
                touched.time = true;
                validateDateTime(true);
            });
            timeInput.addEventListener('change', function () {
                touched.time = true;
                updateScheduleSummary();
                validateDateTime(true);
                refreshAlertIfResolved();
            });
        }

        if (durationSelect) {
            durationSelect.addEventListener('change', function () {
                touched.duration = true;
                updateScheduleSummary();
                validateDuration(true);
                refreshAlertIfResolved();
            });
        }

        if (playersInput) {
            playersInput.addEventListener('blur', function () {
                touched.players = true;
                validatePlayers(true);
            });
            playersInput.addEventListener('input', function () {
                updateFinanceSummary();
                if (touched.players || hasSubmitted) {
                    validatePlayers(true);
                    refreshAlertIfResolved();
                }
            });
        }

        if (costInput) {
            costInput.addEventListener('blur', function () {
                touched.cost = true;
                validateCost(true);
            });
            costInput.addEventListener('input', function () {
                updateFinanceSummary();
                if (touched.cost || hasSubmitted) {
                    validateCost(true);
                    refreshAlertIfResolved();
                }
            });
        }

        sportRadios.forEach(function (radio) {
            radio.addEventListener('change', updateSportSummary);
        });

        visibilityRadios.forEach(function (radio) {
            radio.addEventListener('change', updateVisibilitySummary);
        });

        if (form) {
            form.addEventListener('submit', function (event) {
                hasSubmitted = true;
                touched.joinCode = isPrivateVisibilitySelected();
                touched.title = true;
                touched.location = true;
                touched.date = true;
                touched.time = true;
                touched.duration = true;
                touched.players = true;
                touched.cost = true;

                const checks = [
                    { valid: validateJoinCode(true), element: joinCodeInput },
                    { valid: validateTitle(true), element: titleInput },
                    { valid: validateLocation(true), element: locationInput },
                    { valid: validateDateTime(true), element: dateInput && dateInput.value.trim() === '' ? dateInput : (timeInput && timeInput.value.trim() === '' ? timeInput : dateInput) },
                    { valid: validateDuration(true), element: durationSelect },
                    { valid: validateCoords(true), element: locationInput },
                    { valid: validatePlayers(true), element: playersInput },
                    { valid: validateCost(true), element: costInput },
                ];

                const firstInvalid = checks.find(function (item) {
                    return !item.valid;
                });

                if (firstInvalid) {
                    event.preventDefault();
                    updateClientAlert('Popraw zaznaczone pola przed opublikowaniem ustawki.');
                    if (firstInvalid.element) {
                        firstInvalid.element.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        firstInvalid.element.focus();
                    }
                    return;
                }

                updateClientAlert('');
            });
        }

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
