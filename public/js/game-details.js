/**
 * Obsługa interakcji w szczegółach ustawki (/game/{id}):
 * - kopiowanie adresu obiektu do schowka,
 * - asynchroniczne dołączanie / wypisywanie ze składu przez fetch() (POST /api/games/{id}/join)
 *   bez przeładowania strony, ze stanem ładowania, obsługą błędów HTTP i aktualizacją DOM.
 */
(function () {
    'use strict';

    function getCsrfToken(form) {
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.getAttribute('content')) {
            return meta.getAttribute('content');
        }

        const input = form ? form.querySelector('input[name="_csrf_token"]') : null;
        return input ? input.value : '';
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function copyTextToClipboard(text) {
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            return navigator.clipboard.writeText(text);
        }

        return new Promise(function (resolve, reject) {
            try {
                const area = document.createElement('textarea');
                area.value = text;
                area.setAttribute('readonly', '');
                area.style.position = 'fixed';
                area.style.opacity = '0';
                document.body.appendChild(area);
                area.select();
                document.execCommand('copy');
                document.body.removeChild(area);
                resolve();
            } catch (err) {
                reject(err);
            }
        });
    }

    function initAddressCopy() {
        const buttons = document.querySelectorAll('[data-copy-address]');

        buttons.forEach(function (button) {
            const defaultText = button.textContent;

            button.addEventListener('click', function () {
                const address = button.getAttribute('data-copy-address') || '';
                if (!address) {
                    return;
                }

                copyTextToClipboard(address).then(function () {
                    button.textContent = '✔ SKOPIOWANO!';
                    setTimeout(function () {
                        button.textContent = defaultText;
                    }, 2000);
                });
            });
        });
    }

    function initInviteLinkCopy() {
        const buttons = document.querySelectorAll('[data-copy-invite]');

        buttons.forEach(function (button) {
            const defaultHtml = button.innerHTML;

            button.addEventListener('click', function () {
                const path = button.getAttribute('data-copy-invite') || window.location.pathname;
                const inviteUrl = window.location.origin + path;

                copyTextToClipboard(inviteUrl)
                    .then(function () {
                        button.innerHTML = '<span aria-hidden="true">✔</span><span>SKOPIOWANO LINK ZAPROSZENIA!</span>';
                        setTimeout(function () {
                            button.innerHTML = defaultHtml;
                        }, 2200);
                    })
                    .catch(function () {
                        showAsyncAlert('Nie udało się skopiować linku — skopiuj adres z paska przeglądarki.', true);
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

    function renderActionBody(gameId, gameState, fallbackRequiresJoinCode) {
        const safeId = encodeURIComponent(String(gameId));
        const isJoined = Boolean(gameState.isJoined);
        const myStatus = gameState.myStatus || '';
        const missingPlayers = Number(gameState.missingPlayers ?? 0);
        const requiresJoinCode = typeof gameState.requiresJoinCode === 'boolean'
            ? gameState.requiresJoinCode
            : Boolean(fallbackRequiresJoinCode);

        const csrfToken = escapeHtml(getCsrfToken(null));
        const csrfInput = csrfToken
            ? '<input type="hidden" name="_csrf_token" value="' + csrfToken + '">'
            : '';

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
                    csrfInput +
                    '<input type="hidden" name="action" value="leave">' +
                    '<button type="submit" class="details-leave-btn">' + leaveLabel + '</button>' +
                '</form>'
            );
        }

        const statusLine = requiresJoinCode
            ? '🔒 Zamknięte lobby — wpisz hasło dostępu od organizatora, aby dołączyć.'
            : (missingPlayers > 0
                ? 'Wolne miejsca: <strong>' + missingPlayers + '</strong> • Kliknij, aby zająć slot w zbiórce.'
                : 'Brak wolnych miejsc w składzie • Możesz zapisać się na ławkę rezerwowych.');
        const joinLabel = requiresJoinCode
            ? (missingPlayers > 0 ? 'DOŁĄCZ NA HASŁO' : 'NA ŁAWKĘ (HASŁO)')
            : (missingPlayers > 0 ? 'DOŁĄCZ DO SKŁADU' : 'DOŁĄCZ NA ŁAWKĘ');
        const joinIcon = requiresJoinCode ? '🔒' : '⚡';
        const joinCodeMarkup = requiresJoinCode
            ? (
                '<div class="details-join-code-group">' +
                    '<label for="details-join-code" class="details-join-code-label">HASŁO DOSTĘPU DO LOBBY</label>' +
                    '<div class="details-join-code-wrap">' +
                        '<span aria-hidden="true">🔑</span>' +
                        '<input type="password" id="details-join-code" name="join_code" class="details-join-code-input" maxlength="32" required autocomplete="off" placeholder="Wpisz hasło od organizatora">' +
                        '<button type="button" class="create-code-toggle-btn" data-toggle-details-code aria-label="Pokaż lub ukryj hasło dostępu" aria-pressed="false" title="Pokaż / ukryj hasło">' +
                            '<span aria-hidden="true">👁</span>' +
                        '</button>' +
                    '</div>' +
                '</div>'
            )
            : '';

        return (
            '<p class="details-action-status">' + statusLine + '</p>' +
            '<form method="POST" action="/game/' + safeId + '/join" class="details-join-form" data-async-join-form>' +
                csrfInput +
                '<input type="hidden" name="action" value="join">' +
                joinCodeMarkup +
                '<button type="submit" class="details-join-btn">' +
                    '<span aria-hidden="true">' + joinIcon + '</span>' +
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

        const fallbackRequiresJoinCode = actionBody.getAttribute('data-requires-join-code') === '1';
        if (typeof gameState.requiresJoinCode === 'boolean') {
            actionBody.setAttribute('data-requires-join-code', gameState.requiresJoinCode ? '1' : '0');
        }
        actionBody.innerHTML = renderActionBody(gameId, gameState, fallbackRequiresJoinCode);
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

        actionBody.addEventListener('click', function (event) {
            const toggleBtn = event.target.closest('[data-toggle-details-code]');
            if (!toggleBtn) {
                return;
            }

            const input = actionBody.querySelector('#details-join-code');
            if (!input) {
                return;
            }

            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
        });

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
            const joinCodeInput = form.querySelector('input[name="join_code"]');
            const submitBtn = form.querySelector('button[type="submit"]');
            if (!actionInput || !submitBtn) {
                return;
            }

            const action = actionInput.value;
            const requestBody = { action: action };

            if (action === 'join' && joinCodeInput) {
                const code = joinCodeInput.value.trim();
                if (code === '') {
                    showAsyncAlert('Ta ustawka jest prywatna — podaj hasło dostępu od organizatora.', true);
                    joinCodeInput.focus();
                    return;
                }
                requestBody.join_code = code;
            }

            const previousHtml = submitBtn.innerHTML;
            isSubmitting = true;

            submitBtn.disabled = true;
            submitBtn.classList.add('is-loading');
            submitBtn.setAttribute('aria-busy', 'true');
            submitBtn.innerHTML =
                '<span class="loading-spinner" aria-hidden="true"></span>' +
                '<span>' + (action === 'leave' ? 'WYPISYWANIE...' : 'ZAPISYWANIE...') + '</span>';

            const csrfToken = getCsrfToken(form);

            window.fetch('/api/games/' + encodeURIComponent(String(gameId)) + '/join', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify(requestBody),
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
                    if (joinCodeInput) {
                        joinCodeInput.focus();
                        joinCodeInput.select();
                    }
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
            initInviteLinkCopy();
            initAsyncJoin();
        });
    } else {
        initAddressCopy();
        initInviteLinkCopy();
        initAsyncJoin();
    }
})();
