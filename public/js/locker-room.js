/**
 * Obsługa interakcji w Szatni (/locker-room):
 * - kopiowanie numeru telefonu BLIK do schowka,
 * - wysyłanie prawdziwych przypomnień o zrzutce BLIK (dzwonek + Mailpit) przez POST /api/locker-room/remind,
 * - asynchroniczne rozliczanie wpłat BLIK przez fetch() (POST /api/locker-room/payment)
 *   bez przeładowywania strony, ze stanem ładowania, obsługą błędów HTTP i aktualizacją DOM.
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

    function showAsyncAlert(message, isError) {
        const alertBox = document.getElementById('locker-async-alert');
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

    function updateSummaryDom(summary) {
        if (!summary) {
            return;
        }

        const statusBadge = document.getElementById('locker-status-badge');
        if (statusBadge) {
            statusBadge.textContent = summary.statusBadge || '';
            statusBadge.classList.toggle('is-settled', Boolean(summary.isSettled));
        }

        const progressNumbers = document.getElementById('locker-progress-numbers');
        if (progressNumbers) {
            progressNumbers.textContent = summary.targetAmount > 0
                ? summary.collectedAmount + ' / ' + summary.targetAmount + ' PLN'
                : '0 / 0 PLN';
        }

        const progressTrack = document.getElementById('locker-progress-track');
        if (progressTrack) {
            progressTrack.setAttribute('aria-valuenow', String(summary.progressPercent ?? 0));
        }

        const progressFill = document.getElementById('locker-progress-fill');
        if (progressFill) {
            progressFill.style.width = (summary.progressPercent ?? 0) + '%';
        }

        const progressMissing = document.getElementById('locker-progress-missing');
        if (progressMissing) {
            progressMissing.textContent = summary.missingAmount > 0
                ? 'BRAKUJE: ' + summary.missingAmount + ' PLN (ZALICZKA)'
                : 'PEŁNA PULA ROZLICZONA';
        }

        const progressPercent = document.getElementById('locker-progress-percent');
        if (progressPercent) {
            progressPercent.textContent = (summary.progressPercent ?? 0) + '% zrobione!';
        }

        const paidCountEl = document.getElementById('locker-paid-count');
        if (paidCountEl) {
            paidCountEl.textContent = String(summary.paidCount ?? 0);
        }

        const unpaidCount = Number(summary.unpaidCount ?? 0);
        const unpaidCountEl = document.getElementById('locker-unpaid-count');
        if (unpaidCountEl) {
            unpaidCountEl.textContent = String(unpaidCount);
            unpaidCountEl.classList.toggle('is-alert', unpaidCount > 0);
            unpaidCountEl.classList.toggle('is-ok', unpaidCount === 0);
        }

        const unpaidNoteEl = document.getElementById('locker-unpaid-note');
        if (unpaidNoteEl) {
            unpaidNoteEl.textContent = unpaidCount > 0 ? 'Czekamy' : 'Czysto';
            unpaidNoteEl.classList.toggle('is-alert', unpaidCount > 0);
        }

        const remindAllBtn = document.getElementById('locker-ping-all-btn');
        const remindAllLabel = document.getElementById('locker-ping-all-label');
        if (remindAllBtn) {
            remindAllBtn.hidden = unpaidCount === 0;
            if (unpaidCount > 0 && remindAllBtn.disabled) {
                remindAllBtn.disabled = false;
                remindAllBtn.innerHTML =
                    '<span aria-hidden="true">🔔</span>' +
                    '<span id="locker-ping-all-label">PRZYPOMNIJ DŁUŻNIKOM (' + unpaidCount + ')</span>';
            } else if (remindAllLabel) {
                remindAllLabel.textContent = 'PRZYPOMNIJ DŁUŻNIKOM (' + unpaidCount + ')';
            }
        }
    }

    function updateParticipantRowDom(form, participant) {
        if (!participant) {
            return;
        }

        const isPaid = Boolean(participant.paid);
        const row = form.closest('.locker-squad-row');
        const paidInput = form.querySelector('input[name="paid"]');
        const submitBtn = form.querySelector('button[type="submit"]');

        if (row) {
            row.classList.toggle('is-unpaid', !isPaid);

            const statusBadge = row.querySelector('[data-payment-status-badge]');
            if (statusBadge) {
                statusBadge.textContent = participant.statusLabel || (isPaid ? 'OPŁACONE' : 'CZEKA');
                statusBadge.classList.toggle('is-paid', isPaid);
                statusBadge.classList.toggle('is-waiting', !isPaid);
            }

            const remindBtn = row.querySelector('[data-remind-user]');
            if (remindBtn) {
                remindBtn.hidden = isPaid;
                if (!isPaid && remindBtn.disabled) {
                    remindBtn.disabled = false;
                    remindBtn.innerHTML = '<span aria-hidden="true">🔔</span><span>PRZYPOMNIJ</span>';
                }
            }
        }

        if (paidInput) {
            paidInput.value = String(participant.nextPaid ?? (isPaid ? 0 : 1));
        }

        if (submitBtn) {
            submitBtn.classList.toggle('is-undo', isPaid);
            submitBtn.innerHTML = isPaid
                ? '<span aria-hidden="true">↩</span><span>COFNIJ WPŁATĘ</span>'
                : '<span aria-hidden="true">✔</span><span>POTWIERDŹ</span>';
        }
    }

    function initAsyncPaymentForms() {
        const forms = document.querySelectorAll('[data-async-payment-form]');
        if (forms.length === 0 || typeof window.fetch !== 'function') {
            return;
        }

        forms.forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();

                if (form.getAttribute('data-submitting') === '1') {
                    return;
                }

                const gameIdInput = form.querySelector('input[name="game_id"]');
                const participantInput = form.querySelector('input[name="participant_user_id"]');
                const paidInput = form.querySelector('input[name="paid"]');
                const submitBtn = form.querySelector('button[type="submit"]');

                if (!gameIdInput || !participantInput || !paidInput || !submitBtn) {
                    return;
                }

                const gameId = parseInt(gameIdInput.value, 10);
                const participantUserId = parseInt(participantInput.value, 10);
                const targetPaid = paidInput.value === '1';

                const previousBtnHtml = submitBtn.innerHTML;
                form.setAttribute('data-submitting', '1');
                submitBtn.disabled = true;
                submitBtn.classList.add('is-loading');
                submitBtn.setAttribute('aria-busy', 'true');
                submitBtn.innerHTML = '<span class="loading-spinner" aria-hidden="true"></span><span>ZAPISYWANIE...</span>';

                const csrfToken = getCsrfToken(form);

                window.fetch('/api/locker-room/payment', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': csrfToken,
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        game_id: gameId,
                        participant_user_id: participantUserId,
                        paid: targetPaid,
                    }),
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
                                    : 'Nie udało się zapisać statusu wpłaty (HTTP ' + response.status + ').';
                                const error = new Error(msg);
                                error.status = response.status;
                                throw error;
                            }

                            if (!payload || payload.ok !== true) {
                                throw new Error('Serwer zwrócił niepoprawną odpowiedź JSON.');
                            }

                            return payload;
                        });
                    })
                    .then(function (data) {
                        updateParticipantRowDom(form, data.participant);
                        updateSummaryDom(data.summary);
                        showAsyncAlert(data.message || 'Zaktualizowano status rozliczenia zrzutki.', false);
                    })
                    .catch(function (error) {
                        submitBtn.innerHTML = previousBtnHtml;
                        showAsyncAlert(
                            (error && error.message) || 'Błąd połączenia z serwerem. Spróbuj ponownie.',
                            true
                        );
                    })
                    .finally(function () {
                        form.removeAttribute('data-submitting');
                        submitBtn.disabled = false;
                        submitBtn.classList.remove('is-loading');
                        submitBtn.removeAttribute('aria-busy');
                    });
            });
        });
    }

    function sendBlikReminder(button, payload, doneLabel) {
        if (button.getAttribute('data-submitting') === '1') {
            return;
        }

        const previousHtml = button.innerHTML;
        button.setAttribute('data-submitting', '1');
        button.disabled = true;
        button.classList.add('is-loading');
        button.innerHTML = '<span class="loading-spinner" aria-hidden="true"></span><span>WYSYŁANIE...</span>';

        window.fetch('/api/locker-room/remind', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': getCsrfToken(null),
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload),
        })
            .then(function (response) {
                return response.text().then(function (rawText) {
                    let data = null;
                    try {
                        data = rawText ? JSON.parse(rawText) : null;
                    } catch (err) {
                        data = null;
                    }

                    if (!response.ok) {
                        const msg = (data && data.error)
                            ? data.error
                            : 'Nie udało się wysłać przypomnienia (HTTP ' + response.status + ').';
                        throw new Error(msg);
                    }

                    return data;
                });
            })
            .then(function (data) {
                showAsyncAlert(
                    (data && data.message) || 'Wysłano przypomnienie o zrzutce BLIK.',
                    false
                );
                button.innerHTML = '<span aria-hidden="true">✔</span><span>' + doneLabel + '</span>';
            })
            .catch(function (error) {
                button.disabled = false;
                button.innerHTML = previousHtml;
                showAsyncAlert(
                    (error && error.message) || 'Błąd połączenia z serwerem. Spróbuj ponownie.',
                    true
                );
            })
            .finally(function () {
                button.removeAttribute('data-submitting');
                button.classList.remove('is-loading');
            });
    }

    function initRemindButtons() {
        if (typeof window.fetch !== 'function') {
            return;
        }

        document.querySelectorAll('[data-remind-user]').forEach(function (button) {
            button.addEventListener('click', function () {
                const gameId = parseInt(button.getAttribute('data-game-id') || '0', 10);
                const userId = parseInt(button.getAttribute('data-remind-user') || '0', 10);
                if (gameId <= 0 || userId <= 0) {
                    return;
                }

                sendBlikReminder(
                    button,
                    { game_id: gameId, participant_user_id: userId },
                    'WYSŁANO'
                );
            });
        });

        const remindAllBtn = document.querySelector('[data-remind-all]');
        if (remindAllBtn) {
            remindAllBtn.addEventListener('click', function () {
                const gameId = parseInt(remindAllBtn.getAttribute('data-game-id') || '0', 10);
                if (gameId <= 0) {
                    return;
                }

                sendBlikReminder(
                    remindAllBtn,
                    { game_id: gameId, all: true },
                    'PRZYPOMNIANO'
                );
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initCopyButtons();
            initRemindButtons();
            initAsyncPaymentForms();
        });
    } else {
        initCopyButtons();
        initRemindButtons();
        initAsyncPaymentForms();
    }
})();
