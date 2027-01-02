/**
 * Asynchroniczne filtrowanie spotów w widoku Rejonu (/region) przez fetch('/api/games'):
 * - obsługuje pasek wyszukiwania (debounce), zakładki dyscyplin, panel dodatkowych filtrów
 *   (0 PLN, wolne miejsca, promień radaru) oraz zakładki mobilne MAPA / LISTA,
 * - reaguje na zmianę pozycji GPS (region:origin-updated) i zapisaną pozycję z sessionStorage,
 * - pokazuje stan ładowania, obsługuje kody HTTP (401/403/5xx) i błędy sieci z ponowieniem,
 * - spójnie aktualizuje DOM (Spot dnia, listę kafelków, liczniki) oraz mapę Leaflet (region:spots-updated).
 */
(function () {
    'use strict';

    const ORIGIN_STORAGE_KEY = 'dogrywka_region_origin';
    const SEARCH_DEBOUNCE_MS = 250;

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function readSavedOrigin() {
        try {
            const raw = window.sessionStorage.getItem(ORIGIN_STORAGE_KEY);
            if (!raw) {
                return null;
            }
            const parsed = JSON.parse(raw);
            if (
                parsed &&
                typeof parsed.lat === 'number' &&
                typeof parsed.lng === 'number' &&
                Number.isFinite(parsed.lat) &&
                Number.isFinite(parsed.lng) &&
                parsed.lat >= -90 &&
                parsed.lat <= 90 &&
                parsed.lng >= -180 &&
                parsed.lng <= 180
            ) {
                return { lat: parsed.lat, lng: parsed.lng };
            }
        } catch (err) {
            return null;
        }
        return null;
    }

    function renderJoinedBadge(myStatus) {
        if (myStatus === 'squad') {
            return '<span class="spot-joined-badge is-squad">✔ W SKŁADZIE</span>';
        }
        if (myStatus === 'bench') {
            return '<span class="spot-joined-badge is-bench">⏳ NA ŁAWCE</span>';
        }
        return '';
    }

    function renderFeaturedSpotMarkup(spot) {
        if (!spot) {
            return '';
        }

        const missing = typeof spot.slotsMissing === 'number'
            ? spot.slotsMissing
            : Math.max(0, (spot.slotsTotal || 0) - (spot.slotsFilled || 0));
        const isPrivate = Boolean(spot.isPrivate);
        const isJoined = Boolean(spot.isJoined || spot.myStatus === 'squad' || spot.myStatus === 'bench');
        const hasLighting = Boolean(spot.hasLighting);
        const alertLabel = missing === 1 ? 'BRAKUJE 1 GRACZA!' : 'SPOT DNIA';
        const searchBlob = (String(spot.title || '') + ' ' + String(spot.address || '') + ' ' + String(spot.description || '')).toLowerCase();
        const facilitySuffix = spot.facilityNote ? ' • ' + escapeHtml(spot.facilityNote) : '';
        const gameId = encodeURIComponent(String(spot.gameId || spot.id || 1));
        const pitchId = encodeURIComponent(String(spot.pitchId || 1));
        const privateBadge = isPrivate ? '<span class="spot-private-badge">🔒 PRYWATNE</span>' : '';
        const joinedBadge = renderJoinedBadge(spot.myStatus);
        const lightsBadge = hasLighting ? '<span class="banner-lights-badge">OŚWIETLENIE WŁĄCZONE</span>' : '';
        const actionIcon = isJoined ? '✔' : (isPrivate ? '🔒' : escapeHtml(spot.sportIcon || '⚽'));
        const actionLabel = isJoined ? 'SZCZEGÓŁY / SZATNIA' : (isPrivate ? 'WEJDŹ NA HASŁO' : 'DOŁĄCZ DO GRY');

        return (
            '<article' +
                ' class="region-featured-card' + (isPrivate ? ' is-private' : '') + (isJoined ? ' is-joined' : '') + '"' +
                ' data-spot-card' +
                ' data-spot-id="' + escapeHtml(spot.id) + '"' +
                ' data-sport="' + escapeHtml(spot.sportKey) + '"' +
                ' data-search="' + escapeHtml(searchBlob) + '"' +
            '>' +
                '<header class="featured-top-row">' +
                    '<div class="featured-badges-group">' +
                        '<span class="featured-alert-pill">' +
                            '<span class="featured-dot" aria-hidden="true">●</span>' +
                            '<span>' + alertLabel + '</span>' +
                        '</span>' +
                        privateBadge +
                        joinedBadge +
                    '</div>' +
                    '<span class="featured-distance">' +
                        '<span aria-hidden="true">🏃</span>' +
                        '<span>' + escapeHtml(spot.distanceLabel || '') + '</span>' +
                    '</span>' +
                '</header>' +
                '<h2 class="featured-title">' + escapeHtml(spot.title) + '</h2>' +
                '<p class="featured-address">' + escapeHtml(spot.address) + facilitySuffix + '</p>' +
                '<div class="featured-pitch-banner" aria-hidden="true">' +
                    lightsBadge +
                    '<span class="banner-sport-icon">' + escapeHtml(spot.sportIcon || '🏟️') + '</span>' +
                    '<span class="banner-time-badge">START ' + escapeHtml(spot.startTime || '') + '</span>' +
                '</div>' +
                '<div class="featured-stats-grid">' +
                    '<div class="featured-stat-box">' +
                        '<span class="featured-stat-label">START</span>' +
                        '<strong class="featured-stat-val">' + escapeHtml(spot.startTime || '') + '</strong>' +
                    '</div>' +
                    '<div class="featured-stat-box">' +
                        '<span class="featured-stat-label">SKŁAD</span>' +
                        '<strong class="featured-stat-val is-primary">' + escapeHtml(spot.slotsFilled) + ' / ' + escapeHtml(spot.slotsTotal) + ' OSÓB</strong>' +
                    '</div>' +
                    '<div class="featured-stat-box">' +
                        '<span class="featured-stat-label">ZRZUTKA</span>' +
                        '<strong class="featured-stat-val is-free">' + escapeHtml(spot.costLabel || '0 PLN') + '</strong>' +
                    '</div>' +
                '</div>' +
                '<div class="featured-actions-row">' +
                    '<a href="/game/' + gameId + '" class="region-join-btn' + (isJoined ? ' is-joined' : '') + '">' +
                        '<span aria-hidden="true">' + actionIcon + '</span>' +
                        '<span>' + actionLabel + '</span>' +
                    '</a>' +
                    '<a href="/game-create?pitch=' + pitchId + '" class="region-create-pitch-link" title="Utwórz nową ustawkę na tym obiekcie">' +
                        '+ NOWA TUTAJ' +
                    '</a>' +
                '</div>' +
            '</article>'
        );
    }

    function renderOtherSpotMarkup(spot) {
        const missing = typeof spot.slotsMissing === 'number'
            ? spot.slotsMissing
            : Math.max(0, (spot.slotsTotal || 0) - (spot.slotsFilled || 0));
        const isPrivate = Boolean(spot.isPrivate);
        const isJoined = Boolean(spot.isJoined || spot.myStatus === 'squad' || spot.myStatus === 'bench');
        const tone = escapeHtml(spot.badgeTone || 'neutral');
        const searchBlob = (String(spot.title || '') + ' ' + String(spot.address || '') + ' ' + String(spot.description || '')).toLowerCase();
        const gameId = encodeURIComponent(String(spot.gameId || spot.id || 1));
        const privateBadge = isPrivate ? '<span class="spot-private-badge">🔒 PRYWATNE</span>' : '';
        const joinedBadge = renderJoinedBadge(spot.myStatus);
        const btnLabel = isJoined ? '✔ SZCZEGÓŁY / SZATNIA' : (isPrivate ? '🔒 WEJDŹ NA HASŁO' : 'DOŁĄCZ DO GRY');

        return (
            '<li' +
                ' class="region-spot-card' + (isPrivate ? ' is-private' : '') + (isJoined ? ' is-joined' : '') + '"' +
                ' data-spot-card' +
                ' data-spot-id="' + escapeHtml(spot.id) + '"' +
                ' data-sport="' + escapeHtml(spot.sportKey) + '"' +
                ' data-search="' + escapeHtml(searchBlob) + '"' +
            '>' +
                '<div class="spot-card-top">' +
                    '<div class="spot-icon-box tone-' + tone + '" aria-hidden="true">' +
                        '<span>' + escapeHtml(spot.sportIcon || '🏟️') + '</span>' +
                    '</div>' +
                    '<div class="spot-header-info">' +
                        '<div class="spot-title-row">' +
                            '<h4 class="spot-title">' + escapeHtml(spot.title) + '</h4>' +
                            '<span class="spot-distance-pill">' + escapeHtml(spot.distanceLabel || '') + '</span>' +
                        '</div>' +
                        '<div class="spot-pills-row">' +
                            '<span class="spot-category-pill tone-' + tone + '">' +
                                escapeHtml(String(spot.sportLabel || '').toUpperCase()) +
                            '</span>' +
                            privateBadge +
                            joinedBadge +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<p class="spot-desc">' + escapeHtml(spot.description || '') + '</p>' +
                '<footer class="spot-card-footer">' +
                    '<div class="spot-meta-lines">' +
                        '<span>👥 ' + escapeHtml(spot.slotsFilled) + '/' + escapeHtml(spot.slotsTotal) + ' graczy <strong class="spot-open-count">(' + escapeHtml(missing) + ' wolne)</strong></span>' +
                        '<span>💰 Zrzutka: ' + escapeHtml(spot.costLabel || '0 PLN') + '</span>' +
                    '</div>' +
                    '<a href="/game/' + gameId + '" class="region-spot-join-btn' + (isJoined ? ' is-joined' : '') + '">' + btnLabel + '</a>' +
                '</footer>' +
            '</li>'
        );
    }

    function initRegionUiControls() {
        const filtersToggleBtn = document.getElementById('region-filters-toggle');
        const filtersPanel = document.getElementById('region-filters-panel');

        if (filtersToggleBtn && filtersPanel) {
            filtersToggleBtn.addEventListener('click', function () {
                const isNowOpen = filtersPanel.hidden;
                filtersPanel.hidden = !isNowOpen;
                filtersToggleBtn.setAttribute('aria-expanded', isNowOpen ? 'true' : 'false');
            });
        }

        const regionGrid = document.getElementById('region-grid');
        const viewTabs = document.querySelectorAll('[data-region-view]');

        if (regionGrid && viewTabs.length > 0) {
            viewTabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    const targetView = tab.getAttribute('data-region-view') || 'map';
                    regionGrid.setAttribute('data-mobile-view', targetView);

                    viewTabs.forEach(function (btn) {
                        const isActive = btn === tab;
                        btn.classList.toggle('active', isActive);
                        btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
                    });

                    document.dispatchEvent(new CustomEvent('region:view-changed', {
                        detail: { view: targetView },
                    }));

                    if (targetView === 'map') {
                        window.requestAnimationFrame(function () {
                            window.dispatchEvent(new Event('resize'));
                        });
                    }
                });
            });
        }
    }

    function initRegionFilters() {
        initRegionUiControls();

        const searchForm = document.getElementById('region-search-form');
        const searchInput = document.getElementById('region-search-input');
        const sportHiddenInput = searchForm ? searchForm.querySelector('input[name="sport"]') : null;
        const filterLinks = Array.from(document.querySelectorAll('[data-sport-filter]'));

        const freeCheckbox = document.getElementById('filter-only-free');
        const availableCheckbox = document.getElementById('filter-only-available');
        const withinRadiusCheckbox = document.getElementById('filter-within-radius');
        const resetBtn = document.getElementById('region-filters-reset');
        const filtersToggleBtn = document.getElementById('region-filters-toggle');
        const filtersBadge = document.getElementById('region-filters-badge');

        const statusBanner = document.getElementById('region-async-status');
        const spotsColumn = document.getElementById('region-spots-column');
        const featuredContainer = document.getElementById('region-featured-container');
        const spotsList = document.getElementById('region-spots-list');
        const visibleCountEl = document.getElementById('region-visible-count');
        const emptyStateEl = document.getElementById('region-empty-state');
        const totalSpotsCountEl = document.getElementById('region-total-spots-count');
        const playersCountEl = document.getElementById('region-players-count');
        const mobileListCountEl = document.getElementById('region-mobile-list-count');
        const radarHeadingEl = document.getElementById('region-radar-heading');
        const mapEl = document.getElementById('region-map');

        if (!searchInput || !featuredContainer || !spotsList) {
            return;
        }

        const initialUrlParams = new URLSearchParams(window.location.search);
        const hasUrlCoords = initialUrlParams.has('lat') && initialUrlParams.has('lng');
        const savedOrigin = hasUrlCoords ? null : readSavedOrigin();

        const state = {
            q: searchInput.value.trim(),
            sport: sportHiddenInput ? sportHiddenInput.value : 'all',
            onlyFree: freeCheckbox ? freeCheckbox.checked : false,
            onlyAvailable: availableCheckbox ? availableCheckbox.checked : false,
            withinRadius: withinRadiusCheckbox ? withinRadiusCheckbox.checked : true,
            radiusKm: parseInt((mapEl && mapEl.getAttribute('data-search-radius')) || '3', 10) || 3,
            originLat: hasUrlCoords
                ? parseFloat(initialUrlParams.get('lat'))
                : (savedOrigin ? savedOrigin.lat : null),
            originLng: hasUrlCoords
                ? parseFloat(initialUrlParams.get('lng'))
                : (savedOrigin ? savedOrigin.lng : null),
        };

        let debounceTimer = null;
        let activeController = null;

        function syncExtraFiltersBadge() {
            const count = (state.onlyFree ? 1 : 0) + (state.onlyAvailable ? 1 : 0);

            if (filtersBadge) {
                filtersBadge.textContent = String(count);
                filtersBadge.hidden = count === 0;
            }
            if (filtersToggleBtn) {
                filtersToggleBtn.classList.toggle('has-active-filters', count > 0);
            }
        }

        function syncSportTabsActive() {
            if (sportHiddenInput) {
                sportHiddenInput.value = state.sport;
            }

            filterLinks.forEach(function (link) {
                const isActive = (link.getAttribute('data-sport-filter') || 'all') === state.sport;
                link.classList.toggle('active', isActive);
                if (isActive) {
                    link.setAttribute('aria-current', 'page');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        }

        function buildQueryParams() {
            const params = new URLSearchParams();

            if (state.sport && state.sport !== 'all') {
                params.set('sport', state.sport);
            }
            if (state.q !== '') {
                params.set('q', state.q);
            }
            if (state.onlyFree) {
                params.set('free', '1');
            }
            if (state.onlyAvailable) {
                params.set('available', '1');
            }
            params.set('within_radius', state.withinRadius ? '1' : '0');

            if (typeof state.originLat === 'number' && typeof state.originLng === 'number' && Number.isFinite(state.originLat) && Number.isFinite(state.originLng)) {
                params.set('lat', state.originLat.toFixed(6));
                params.set('lng', state.originLng.toFixed(6));
            }

            return params;
        }

        function syncBrowserUrl(params) {
            const urlParams = new URLSearchParams(params.toString());
            if (urlParams.get('within_radius') === '1') {
                urlParams.delete('within_radius');
            }
            urlParams.delete('lat');
            urlParams.delete('lng');

            const queryString = urlParams.toString();
            const nextUrl = queryString ? '/region?' + queryString : '/region';
            window.history.replaceState(null, '', nextUrl);
        }

        function setLoadingUi(isLoading) {
            if (spotsColumn) {
                spotsColumn.setAttribute('aria-busy', isLoading ? 'true' : 'false');
            }

            if (!statusBanner) {
                return;
            }

            if (isLoading) {
                window.clearTimeout(statusBanner._hideTimer);
                statusBanner.classList.remove('is-error-state');
                statusBanner.classList.add('is-loading-state');
                statusBanner.innerHTML =
                    '<span style="display:inline-flex;align-items:center;gap:8px;">' +
                        '<span class="loading-spinner" aria-hidden="true"></span>' +
                        '<span>Ładowanie spotów w rejonie...</span>' +
                    '</span>';
                statusBanner.hidden = false;
            } else if (statusBanner.classList.contains('is-loading-state')) {
                statusBanner.hidden = true;
            }
        }

        function showErrorUi(message, isAuthError) {
            if (!statusBanner) {
                return;
            }

            window.clearTimeout(statusBanner._hideTimer);
            statusBanner.classList.remove('is-loading-state');
            statusBanner.classList.add('is-error-state');

            if (isAuthError) {
                statusBanner.innerHTML =
                    '<span>⚠️ ' + escapeHtml(message) + '</span>' +
                    '<a href="/login?error=auth_required" class="async-retry-btn">Zaloguj się</a>';
            } else {
                statusBanner.innerHTML =
                    '<span>⚠️ ' + escapeHtml(message) + '</span>' +
                    '<button type="button" class="async-retry-btn" data-retry-region>Spróbuj ponownie</button>';

                const retryBtn = statusBanner.querySelector('[data-retry-region]');
                if (retryBtn) {
                    retryBtn.addEventListener('click', function () {
                        fetchGames();
                    });
                }
            }

            statusBanner.hidden = false;
        }

        function applyApiResponse(data) {
            const spots = Array.isArray(data.spots) ? data.spots : [];
            const otherSpots = Array.isArray(data.otherSpots) ? data.otherSpots : [];
            const featuredSpot = data.featuredSpot || null;
            const meta = data.meta || {};
            const filters = data.filters || {};
            const counts = data.categoryCounts || {};

            if (typeof meta.searchRadius === 'number' && meta.searchRadius >= 1) {
                state.radiusKm = meta.searchRadius;
            }

            featuredContainer.innerHTML = renderFeaturedSpotMarkup(featuredSpot);
            spotsList.innerHTML = otherSpots.map(renderOtherSpotMarkup).join('');

            if (visibleCountEl) {
                visibleCountEl.textContent = otherSpots.length + ' dostępne';
            }

            if (emptyStateEl) {
                emptyStateEl.hidden = spots.length > 0;
            }

            const totalCount = typeof meta.totalSpotsCount === 'number' ? meta.totalSpotsCount : spots.length;
            const playersCount = typeof meta.playersInGameCount === 'number' ? meta.playersInGameCount : 0;

            if (totalSpotsCountEl) {
                totalSpotsCountEl.textContent = totalCount + ' AKTYWNYCH SPOTÓW';
            }
            if (playersCountEl) {
                playersCountEl.textContent = playersCount + ' GRACZY W GRZE';
            }
            if (mobileListCountEl) {
                mobileListCountEl.textContent = String(totalCount);
            }
            if (radarHeadingEl) {
                radarHeadingEl.textContent = state.withinRadius
                    ? 'RADAR // DO ' + state.radiusKm + ' KM'
                    : 'RADAR // CAŁY REJON';
            }

            filterLinks.forEach(function (link) {
                const key = link.getAttribute('data-sport-filter') || 'all';
                const badge = link.querySelector('.filter-count-badge');
                if (badge) {
                    badge.textContent = String(counts[key] ?? 0);
                }
            });

            document.dispatchEvent(new CustomEvent('region:spots-updated', {
                detail: {
                    spots: spots,
                    withinRadius: state.withinRadius,
                    radiusKm: state.radiusKm,
                    originLat: typeof filters.originLat === 'number' ? filters.originLat : state.originLat,
                    originLng: typeof filters.originLng === 'number' ? filters.originLng : state.originLng,
                },
            }));
        }

        function fetchGames() {
            if (activeController) {
                activeController.abort();
            }

            activeController = new AbortController();
            const params = buildQueryParams();
            syncBrowserUrl(params);
            setLoadingUi(true);

            window.fetch('/api/games?' + params.toString(), {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                signal: activeController.signal,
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
                            const errMsg = (payload && payload.error)
                                ? payload.error
                                : 'Nie udało się pobrać listy spotów (HTTP ' + response.status + ').';
                            const error = new Error(errMsg);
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
                    setLoadingUi(false);
                    applyApiResponse(data);
                })
                .catch(function (error) {
                    if (error && error.name === 'AbortError') {
                        return;
                    }

                    setLoadingUi(false);
                    const isAuth = error && (error.status === 401 || error.status === 403);
                    showErrorUi(
                        (error && error.message) || 'Błąd połączenia z serwerem. Sprawdź sieć i spróbuj ponownie.',
                        isAuth
                    );
                });
        }

        function scheduleSearchFetch() {
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(function () {
                state.q = searchInput.value.trim();
                fetchGames();
            }, SEARCH_DEBOUNCE_MS);
        }

        searchInput.addEventListener('input', scheduleSearchFetch);
        searchInput.addEventListener('search', function () {
            window.clearTimeout(debounceTimer);
            state.q = searchInput.value.trim();
            fetchGames();
        });

        if (searchForm) {
            searchForm.addEventListener('submit', function (event) {
                event.preventDefault();
                window.clearTimeout(debounceTimer);
                state.q = searchInput.value.trim();
                fetchGames();
            });
        }

        filterLinks.forEach(function (link) {
            link.addEventListener('click', function (event) {
                event.preventDefault();
                state.sport = link.getAttribute('data-sport-filter') || 'all';
                syncSportTabsActive();
                fetchGames();
            });
        });

        if (freeCheckbox) {
            freeCheckbox.addEventListener('change', function () {
                state.onlyFree = freeCheckbox.checked;
                syncExtraFiltersBadge();
                fetchGames();
            });
        }

        if (availableCheckbox) {
            availableCheckbox.addEventListener('change', function () {
                state.onlyAvailable = availableCheckbox.checked;
                syncExtraFiltersBadge();
                fetchGames();
            });
        }

        if (withinRadiusCheckbox) {
            withinRadiusCheckbox.addEventListener('change', function () {
                state.withinRadius = withinRadiusCheckbox.checked;
                syncExtraFiltersBadge();
                fetchGames();
            });
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                window.clearTimeout(debounceTimer);
                state.q = '';
                state.sport = 'all';
                state.onlyFree = false;
                state.onlyAvailable = false;
                state.withinRadius = false;

                searchInput.value = '';
                if (freeCheckbox) {
                    freeCheckbox.checked = false;
                }
                if (availableCheckbox) {
                    availableCheckbox.checked = false;
                }
                if (withinRadiusCheckbox) {
                    withinRadiusCheckbox.checked = false;
                }

                syncSportTabsActive();
                syncExtraFiltersBadge();
                fetchGames();
            });
        }

        document.addEventListener('region:origin-updated', function (event) {
            const detail = event.detail || {};
            if (typeof detail.lat !== 'number' || typeof detail.lng !== 'number') {
                return;
            }

            state.originLat = detail.lat;
            state.originLng = detail.lng;
            fetchGames();
        });

        syncExtraFiltersBadge();

        // Jeśli w sessionStorage jest zapamiętana pozycja GPS użytkownika, od razu dociągnij spoty wokół niej
        if (savedOrigin) {
            fetchGames();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initRegionFilters);
    } else {
        initRegionFilters();
    }
})();
