/**
 * Obsługa interakcji w szczegółach ustawki (/game/{id}):
 * - kopiowanie adresu obiektu do schowka,
 * - asynchroniczne dołączanie / wypisywanie ze składu przez fetch() (POST /api/games/{id}/join)
 *   bez przeładowania strony, ze stanem ładowania, obsługą błędów HTTP i aktualizacją DOM.
 */
(function () {
    'use strict';

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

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

    function showAsyncAlert(message, isError) {
        const alertBox = document.getElementById('details-async-alert');
        if (!alertBox) {
            return;
        }

        const iconEl = alertBox.querySelector('.alert-icon');
        const msgEl = alertBox.querySelector('.alert-message');

        alertBox.classList.toggle('auth-alert-error', Boolean(isError));
        alertBox.classList.toggle('auth-alert-success', !isError);
        alertBox.setAttribute('role', isError ? 'alert' : 'status');

        if (iconEl) {
            iconEl.textContent = isError ? '⚠️' : '✔';
        }
        if (msgEl) {
            msgEl.textContent = message;
        }

        alertBox.hidden = false;
    }

    function renderParticipantsList(participants, missingPlayers) {
        const items = [];

        participants.forEach(function (name, index) {
            items.push(
                '<li class="details-participant-chip">' +
                    '<span class="participant-index">' + (index + 1) + '.</span>' +
                    '<span>' + escapeHtml(name) + '</span>' +
                '</li>'
            );
        });

        for (let slot = 0; slot < missingPlayers; slot += 1) {
            items.push(
                '<li class="details-participant-chip is-open">' +
                    '<span class="participant-index">+</span>' +
                    '<span>Wolne miejsce</span>' +
                '</li>'
            );
        }

        return items.join('');
    }

    function renderActionBody(gameId, gameState) {
        const safeId = encodeURIComponent(String(gameId));
        const isJoined = Boolean(gameState.isJoined);
        const myStatus = gameState.myStatus || '';
        const missingPlayers = Number(gameState.missingPlayers ?? 0);

        if (isJoined) {
            const statusText = myStatus === 'bench'
                ? 'Jesteś na ławce rezerwowych!'
                : 'Jesteś zapisany na tę ustawkę!';
            const leaveLabel = myStatus === 'bench'
                ? 'Wypisz się z ławki'
                : 'Wypisz się ze składu';

            return (
                '<p class="details-action-status is-joined">' +
                    '<span aria-hidden="true">✔</span>' +
                    '<span>' + statusText + '</span>' +
                '</p>' +
                '<a href="/locker-room?game=' + safeId + '" class="details-locker-link">' +
                    '<span aria-hidden="true">👕</span>' +
                    '<span>OTWÓRZ SZATNIĘ I SKŁADKI</span>' +
                '</a>' +
                '<form method="POST" action="/game/' + safeId + '/join" class="details-join-form" data-async-join-form>' +
                    '<input type="hidden" name="action" value="leave">' +
                    '<button type="submit" class="details-leave-btn">' + leaveLabel + '</button>' +
                '</form>'
            );
        }

        const statusLine = missingPlayers > 0
            ? 'Wolne miejsca: <strong>' + missingPlayers + '</strong> • Kliknij, aby zająć slot w zbiórce.'
            : 'Brak wolnych miejsc w składzie • Możesz zapisać się na ławkę rezerwowych.';
        const joinLabel = missingPlayers > 0 ? 'DOŁĄCZ DO SKŁADU' : 'DOŁĄCZ NA ŁAWKĘ';

        return (
            '<p class="details-action-status">' + statusLine + '</p>' +
            '<form method="POST" action="/game/' + safeId + '/join" class="details-join-form" data-async-join-form>' +
                '<input type="hidden" name="action" value="join">' +
                '<button type="submit" class="details-join-btn">' +
                    '<span aria-hidden="true">⚡</span>' +
                    '<span>' + joinLabel + '</span>' +
                '</button>' +
            '</form>' +
            '<a href="/locker-room?game=' + safeId + '" class="details-locker-link is-secondary">' +
                '<span aria-hidden="true">👕</span>' +
                '<span>PODGLĄD SZATNI</span>' +
            '</a>'
        );
    }

    function updateGameDetailsDom(actionBody, gameId, gameState) {
        if (!gameState) {
            return;
        }

        const slotsFilled = Number(gameState.slotsFilled ?? 0);
        const slotsTotal = Number(gameState.slotsTotal ?? 0);
        const missingPlayers = Number(gameState.missingPlayers ?? 0);
        const fillPercent = Number(gameState.fillPercent ?? 0);
        const participants = Array.isArray(gameState.participants) ? gameState.participants : [];

        const slotsPill = document.getElementById('details-slots-pill');
        if (slotsPill) {
            slotsPill.textContent = missingPlayers > 0 ? 'Brakuje ' + missingPlayers : 'Komplet';
            slotsPill.classList.toggle('is-urgent', missingPlayers <= 1);
        }

        const slotsSummary = document.getElementById('details-slots-summary');
        if (slotsSummary) {
            slotsSummary.textContent = slotsFilled + ' / ' + slotsTotal + ' graczy (' + fillPercent + '%)';
        }

        const progressTrack = document.getElementById('details-progress-track');
        if (progressTrack) {
            progressTrack.setAttribute('aria-valuenow', String(fillPercent));
        }

        const progressFill = document.getElementById('details-progress-fill');
        if (progressFill) {
            progressFill.style.width = fillPercent + '%';
        }

        const titleCount = document.getElementById('details-participants-title-count');
        if (titleCount) {
            titleCount.textContent = 'ZAPISANY SKŁAD (' + slotsFilled + '/' + slotsTotal + ')';
        }

        const openSlotsTag = document.getElementById('details-open-slots-tag');
        if (openSlotsTag) {
            openSlotsTag.textContent = '+' + missingPlayers + ' wolne';
            openSlotsTag.hidden = missingPlayers === 0;
        }

        const participantsList = document.getElementById('details-participants-list');
        if (participantsList) {
            participantsList.innerHTML = renderParticipantsList(participants, missingPlayers);
        }

        actionBody.innerHTML = renderActionBody(gameId, gameState);
    }

    function initAsyncJoin() {
        const actionBody = document.getElementById('details-action-body');
        if (!actionBody || typeof window.fetch !== 'function') {
            return;
        }

        const gameId = parseInt(actionBody.getAttribute('data-game-id') || '0', 10);
        if (!gameId) {
            return;
        }

        let isSubmitting = false;

        actionBody.addEventListener('submit', function (event) {
            const form = event.target.closest('[data-async-join-form]');
            if (!form) {
                return;
            }

            event.preventDefault();
            if (isSubmitting) {
                return;
            }

            const actionInput = form.querySelector('input[name="action"]');
            const submitBtn = form.querySelector('button[type="submit"]');
            if (!actionInput || !submitBtn) {
                return;
            }

            const action = actionInput.value;
            const previousHtml = submitBtn.innerHTML;
            isSubmitting = true;

            submitBtn.disabled = true;
            submitBtn.classList.add('is-loading');
            submitBtn.setAttribute('aria-busy', 'true');
            submitBtn.innerHTML =
                '<span class="loading-spinner" aria-hidden="true"></span>' +
                '<span>' + (action === 'leave' ? 'WYPISYWANIE...' : 'ZAPISYWANIE...') + '</span>';

            window.fetch('/api/games/' + encodeURIComponent(String(gameId)) + '/join', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: JSON.stringify({ action: action }),
            })
                .then(function (response) {
                    return response.text().then(function (rawText) {
                        let payload = null;
                        try {
                            payload = rawText ? JSON.parse(rawText) : null;
                        } catch (err) {
                            payload = null;
                        }

                        if (!response.ok) {
                            const msg = (payload && payload.error)
                                ? payload.error
                                : 'Nie udało się zaktualizować zapisu (HTTP ' + response.status + ').';
                            throw new Error(msg);
                        }

                        if (!payload || payload.ok !== true) {
                            throw new Error('Serwer zwrócił niepoprawną odpowiedź JSON.');
                        }

                        return payload;
                    });
                })
                .then(function (data) {
                    updateGameDetailsDom(actionBody, gameId, data.game);
                    showAsyncAlert(data.message || 'Zaktualizowano Twój udział w ustawce.', false);
                })
                .catch(function (error) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('is-loading');
                    submitBtn.removeAttribute('aria-busy');
                    submitBtn.innerHTML = previousHtml;
                    showAsyncAlert(
                        (error && error.message) || 'Błąd połączenia z serwerem. Spróbuj ponownie.',
                        true
                    );
                })
                .finally(function () {
                    isSubmitting = false;
                });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initAddressCopy();
            initAsyncJoin();
        });
    } else {
        initAddressCopy();
        initAsyncJoin();
    }
})();
