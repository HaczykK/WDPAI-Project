/**
 * Obsługa rozwijanego panelu powiadomień pod dzwonkiem (GET /api/notifications, POST /api/notifications/read):
 * - pobiera aktualną liczbę nieprzeczytanych powiadomień i wyświetla czerwoną odznakę (1..9+),
 * - renderuje listę powiadomień z kategorią, czasem, opisem, kropką nieprzeczytania i linkiem,
 * - oznacza pojedyncze powiadomienie przy kliknięciu oraz wszystkie naraz przyciskiem „Oznacz wszystkie”.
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

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? (meta.getAttribute('content') || '') : '';
    }

    function categoryToneClass(category) {
        const upper = String(category || '').toUpperCase();
        if (upper.includes('BLIK')) {
            return 'is-blik';
        }
        if (upper.includes('ALARM')) {
            return 'is-alarm';
        }
        if (upper.includes('VLEPKA') || upper.includes('POZIOM')) {
            return 'is-reward';
        }
        return 'is-squad';
    }

    function initNotificationsWidget() {
        const widget = document.querySelector('[data-notifications-widget]');
        if (!widget || typeof window.fetch !== 'function') {
            return;
        }

        const toggleBtn = widget.querySelector('[data-notifications-toggle]');
        const badgeEl = widget.querySelector('[data-notifications-badge]');
        const dropdownEl = widget.querySelector('[data-notifications-dropdown]');
        const newPillEl = widget.querySelector('[data-notifications-new-pill]');
        const listEl = widget.querySelector('[data-notifications-list]');
        const markAllBtn = widget.querySelector('[data-notifications-mark-all]');

        if (!toggleBtn || !dropdownEl || !listEl) {
            return;
        }

        let isOpen = false;
        let currentItems = [];
        let unreadCount = 0;

        function updateCounters(count) {
            unreadCount = Math.max(0, Number(count) || 0);

            if (badgeEl) {
                if (unreadCount > 0) {
                    badgeEl.textContent = unreadCount > 9 ? '9+' : String(unreadCount);
                    badgeEl.hidden = false;
                } else {
                    badgeEl.textContent = '0';
                    badgeEl.hidden = true;
                }
            }

            if (newPillEl) {
                if (unreadCount > 0) {
                    const suffix = unreadCount === 1 ? 'nowe' : (unreadCount >= 2 && unreadCount <= 4 ? 'nowe' : 'nowych');
                    newPillEl.textContent = unreadCount + ' ' + suffix;
                    newPillEl.hidden = false;
                } else {
                    newPillEl.hidden = true;
                }
            }

            if (markAllBtn) {
                markAllBtn.disabled = unreadCount === 0;
            }
        }

        function renderList(items) {
            currentItems = Array.isArray(items) ? items : [];

            if (currentItems.length === 0) {
                listEl.innerHTML =
                    '<p class="notifications-empty">' +
                        'Brak powiadomień — tu pojawią się przypomnienia o zrzutkach BLIK, awanse z ławki i alarmy meczowe.' +
                    '</p>';
                return;
            }

            const markup = currentItems.map(function (item) {
                const isUnread = !item.isRead;
                const href = item.linkUrl && String(item.linkUrl).startsWith('/')
                    ? String(item.linkUrl)
                    : '/locker-room';
                const tone = categoryToneClass(item.category);
                const unreadDot = isUnread
                    ? '<span class="notifications-unread-dot" aria-label="Nieprzeczytane"></span>'
                    : '';

                return (
                    '<a' +
                        ' href="' + escapeHtml(href) + '"' +
                        ' class="notification-item' + (isUnread ? ' is-unread' : '') + '"' +
                        ' data-notification-id="' + escapeHtml(item.id) + '"' +
                    '>' +
                        '<div class="notification-item-top">' +
                            '<span class="notification-cat ' + tone + '">' + escapeHtml(item.category) + '</span>' +
                            '<span class="notification-meta-right">' +
                                '<span class="notification-time">' + escapeHtml(item.timeLabel || '') + '</span>' +
                                '<span class="notification-arrow" aria-hidden="true">→</span>' +
                                unreadDot +
                            '</span>' +
                        '</div>' +
                        '<strong class="notification-title">' + escapeHtml(item.title) + '</strong>' +
                        '<span class="notification-body">' + escapeHtml(item.body) + '</span>' +
                    '</a>'
                );
            }).join('');

            listEl.innerHTML = markup;
        }

        function fetchNotifications(showLoading) {
            if (showLoading && currentItems.length === 0) {
                listEl.innerHTML = '<p class="notifications-empty">Ładowanie powiadomień...</p>';
            }

            return window.fetch('/api/notifications', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    return response.json();
                })
                .then(function (data) {
                    if (!data || data.ok !== true) {
                        return;
                    }
                    updateCounters(data.unreadCount);
                    renderList(data.notifications);
                })
                .catch(function () {
                    if (isOpen && currentItems.length === 0) {
                        listEl.innerHTML = '<p class="notifications-empty">Nie udało się pobrać powiadomień.</p>';
                    }
                });
        }

        function postMarkRead(bodyPayload, keepalive) {
            const csrfToken = getCsrfToken();
            return window.fetch('/api/notifications/read', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': csrfToken,
                },
                credentials: 'same-origin',
                keepalive: Boolean(keepalive),
                body: JSON.stringify(bodyPayload),
            });
        }

        function setDropdownOpen(open) {
            isOpen = open;
            dropdownEl.hidden = !open;
            toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggleBtn.classList.toggle('is-open', open);

            if (open) {
                fetchNotifications(true);
            }
        }

        toggleBtn.addEventListener('click', function (event) {
            event.stopPropagation();
            setDropdownOpen(!isOpen);
        });

        dropdownEl.addEventListener('click', function (event) {
            const itemLink = event.target.closest('[data-notification-id]');
            if (!itemLink) {
                return;
            }

            const id = parseInt(itemLink.getAttribute('data-notification-id') || '0', 10);
            if (id > 0 && itemLink.classList.contains('is-unread')) {
                itemLink.classList.remove('is-unread');
                updateCounters(Math.max(0, unreadCount - 1));
                postMarkRead({ id: id }, true).catch(function () {});
            }
        });

        if (markAllBtn) {
            markAllBtn.addEventListener('click', function () {
                if (unreadCount === 0) {
                    return;
                }

                markAllBtn.disabled = true;
                postMarkRead({ all: true }, false)
                    .then(function (response) {
                        return response.json();
                    })
                    .then(function (data) {
                        if (data && data.ok === true) {
                            updateCounters(data.unreadCount);
                            currentItems = currentItems.map(function (item) {
                                return Object.assign({}, item, { isRead: true });
                            });
                            renderList(currentItems);
                        }
                    })
                    .catch(function () {
                        markAllBtn.disabled = unreadCount === 0;
                    });
            });
        }

        document.addEventListener('click', function (event) {
            if (isOpen && !widget.contains(event.target)) {
                setDropdownOpen(false);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (isOpen && event.key === 'Escape') {
                setDropdownOpen(false);
                toggleBtn.focus();
            }
        });

        // Pierwsze lekkie pobranie licznika nieprzeczytanych w tle
        fetchNotifications(false);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initNotificationsWidget);
    } else {
        initNotificationsWidget();
    }
})();
