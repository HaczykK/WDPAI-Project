/**
 * Interaktywna mapa OpenStreetMap (Leaflet.js) dla widoku Rejonu (/region):
 * - renderuje kafelki OSM, okrąg zasięgu radaru (z /settings) i własne piny spotów,
 * - kliknięcie w pin otwiera popup z linkiem „Szczegóły / Dołącz” bez scrollowania strony w dół,
 * - obsługuje geolokalizację z zapamiętaniem pozycji w sessionStorage oraz czytelne błędy,
 * - reaguje na zdarzenia region:spots-updated, region:filter-spots i region:view-changed.
 */
(function () {
    'use strict';

    const ORIGIN_STORAGE_KEY = 'dogrywka_region_origin';

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function createSpotPinHtml(spot) {
        const label = escapeHtml(spot.shortPinLabel || spot.title || 'Spot');
        const slots = escapeHtml((spot.slotsFilled ?? 0) + '/' + (spot.slotsTotal ?? 0));
        const tone = escapeHtml(spot.badgeTone || 'neutral');
        const isPrivate = Boolean(spot.isPrivate);
        const isJoined = Boolean(spot.isJoined || spot.myStatus === 'squad' || spot.myStatus === 'bench');
        const lockPrefix = isPrivate ? '<span class="map-pin-lock" aria-hidden="true">🔒</span>' : '';
        const joinedPrefix = isJoined ? '<span class="map-pin-joined" aria-hidden="true">✔</span>' : '';

        return (
            '<div class="map-spot-pin tone-' + tone + (isPrivate ? ' is-private' : '') + (isJoined ? ' is-joined' : '') + '">' +
                joinedPrefix +
                lockPrefix +
                '<span class="map-pin-name">' + label + '</span>' +
                '<span class="map-pin-slots">' + slots + '</span>' +
            '</div>'
        );
    }

    function createPopupHtml(spot) {
        const title = escapeHtml(spot.title || 'Ustawka');
        const time = escapeHtml(spot.startTime || '');
        const slots = escapeHtml((spot.slotsFilled ?? 0) + '/' + (spot.slotsTotal ?? 0) + ' osób');
        const cost = escapeHtml(spot.costLabel || '0 PLN');
        const distance = spot.distanceLabel ? ' • 📍 ' + escapeHtml(spot.distanceLabel) : '';
        const gameUrl = '/game/' + encodeURIComponent(String(spot.gameId || spot.id || 1));
        const isPrivate = Boolean(spot.isPrivate);
        const isJoined = Boolean(spot.isJoined || spot.myStatus === 'squad' || spot.myStatus === 'bench');
        const privateBadge = isPrivate
            ? '<span class="popup-private-badge">🔒 PRYWATNE LOBBY</span>'
            : '';
        let joinedBadge = '';
        if (spot.myStatus === 'squad') {
            joinedBadge = '<span class="spot-joined-badge is-squad">✔ JESTEŚ W SKŁADZIE</span>';
        } else if (spot.myStatus === 'bench') {
            joinedBadge = '<span class="spot-joined-badge is-bench">⏳ JESTEŚ NA ŁAWCE</span>';
        }
        const badgesRow = (privateBadge || joinedBadge)
            ? '<div class="popup-badges-row">' + joinedBadge + privateBadge + '</div>'
            : '';
        const linkLabel = isJoined
            ? 'Szczegóły / Szatnia →'
            : (isPrivate ? 'Wejdź na hasło →' : 'Szczegóły / Dołącz →');

        return (
            '<div class="map-spot-popup">' +
                badgesRow +
                '<strong class="popup-title">' + title + '</strong>' +
                '<p class="popup-meta">🕒 ' + time + ' • 👥 ' + slots + distance + '</p>' +
                '<p class="popup-meta">💰 ' + cost + '</p>' +
                '<a href="' + gameUrl + '" class="popup-link">' + linkLabel + '</a>' +
            '</div>'
        );
    }

    function highlightSpotCard(spotId) {
        const cards = document.querySelectorAll('[data-spot-card]');

        cards.forEach(function (card) {
            const matches = card.getAttribute('data-spot-id') === String(spotId);
            card.classList.toggle('is-highlighted', matches);
        });
    }

    function formatDistance(meters) {
        if (meters < 1000) {
            return Math.max(10, Math.round(meters / 10) * 10) + ' m';
        }
        return (meters / 1000).toFixed(1) + ' km';
    }

    function updateSpotDistances(map, spots, originLatLng) {
        spots.forEach(function (spot) {
            if (typeof spot.lat !== 'number' || typeof spot.lng !== 'number') {
                return;
            }

            const meters = map.distance(originLatLng, [spot.lat, spot.lng]);
            const formatted = formatDistance(meters);
            const card = document.querySelector('[data-spot-card][data-spot-id="' + String(spot.id) + '"]');
            if (!card) {
                return;
            }

            const distEl = card.querySelector('.spot-distance-pill, .featured-distance span:last-child');
            if (distEl) {
                distEl.textContent = formatted;
            }
        });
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
                return [parsed.lat, parsed.lng];
            }
        } catch (err) {
            return null;
        }
        return null;
    }

    function saveOrigin(lat, lng) {
        try {
            window.sessionStorage.setItem(ORIGIN_STORAGE_KEY, JSON.stringify({ lat: lat, lng: lng }));
        } catch (err) {
            // Brak dostępu do sessionStorage nie blokuje działania mapy
        }
    }

    function showMapNotice(message, isError) {
        const banner = document.getElementById('region-async-status');
        if (!banner) {
            return;
        }

        banner.textContent = message;
        banner.classList.remove('is-loading-state', 'is-error-state');
        banner.classList.add(isError ? 'is-error-state' : 'is-loading-state');
        banner.hidden = false;

        window.clearTimeout(banner._hideTimer);
        banner._hideTimer = window.setTimeout(function () {
            if (banner.textContent === message) {
                banner.hidden = true;
            }
        }, 5000);
    }

    function initRegionMap() {
        const mapEl = document.getElementById('region-map');
        if (!mapEl || typeof window.L === 'undefined') {
            return;
        }

        const defaultLat = parseFloat(mapEl.getAttribute('data-center-lat') || '50.0647');
        const defaultLng = parseFloat(mapEl.getAttribute('data-center-lng') || '19.9165');
        let searchRadiusKm = parseInt(mapEl.getAttribute('data-search-radius') || '3', 10);
        if (Number.isNaN(searchRadiusKm) || searchRadiusKm < 1) {
            searchRadiusKm = 3;
        }
        let withinRadius = mapEl.getAttribute('data-within-radius') !== '0';

        const urlParams = new URLSearchParams(window.location.search);
        const hasUrlOrigin = urlParams.has('lat') && urlParams.has('lng');
        const savedOrigin = hasUrlOrigin ? null : readSavedOrigin();
        let currentOrigin = savedOrigin || [defaultLat, defaultLng];

        let currentSpots = [];
        try {
            currentSpots = JSON.parse(mapEl.getAttribute('data-spots') || '[]');
        } catch (err) {
            currentSpots = [];
        }

        mapEl.innerHTML = '';

        const initialZoom = searchRadiusKm >= 6 ? 13 : 14;
        const map = window.L.map(mapEl, {
            zoomControl: false,
            scrollWheelZoom: true,
        }).setView(currentOrigin, initialZoom);

        window.L.control.zoom({ position: 'bottomright' }).addTo(map);

        window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap',
        }).addTo(map);

        // Okrąg zasięgu radaru zgodny z ustawieniem promienia w /settings
        const radarCircle = window.L.circle(currentOrigin, {
            radius: searchRadiusKm * 1000,
            color: '#0284c7',
            fillColor: '#00d2ff',
            fillOpacity: 0.06,
            weight: 1.5,
            dashArray: '6 6',
            interactive: false,
        });

        function syncRadarCircle() {
            radarCircle.setLatLng(currentOrigin);
            radarCircle.setRadius(searchRadiusKm * 1000);

            if (withinRadius) {
                if (!map.hasLayer(radarCircle)) {
                    radarCircle.addTo(map);
                }
            } else if (map.hasLayer(radarCircle)) {
                map.removeLayer(radarCircle);
            }
        }

        syncRadarCircle();

        // Znacznik pozycji użytkownika / centrum rejonu
        const userIcon = window.L.divIcon({
            className: 'leaflet-custom-pin-wrapper',
            html: '<div class="map-user-pin"><span class="user-pin-dot"></span><span>TU STOISZ</span></div>',
            iconSize: [90, 28],
            iconAnchor: [45, 14],
        });
        const userMarker = window.L.marker(currentOrigin, { icon: userIcon, interactive: false }).addTo(map);

        const markersLayer = window.L.layerGroup().addTo(map);
        const markersById = new Map();

        function renderSpotMarkers(spots) {
            currentSpots = Array.isArray(spots) ? spots : [];
            markersLayer.clearLayers();
            markersById.clear();

            currentSpots.forEach(function (spot) {
                if (typeof spot.lat !== 'number' || typeof spot.lng !== 'number') {
                    return;
                }

                const spotIcon = window.L.divIcon({
                    className: 'leaflet-custom-pin-wrapper',
                    html: createSpotPinHtml(spot),
                    iconSize: null,
                    iconAnchor: [55, 16],
                });

                const marker = window.L.marker([spot.lat, spot.lng], { icon: spotIcon });
                marker.bindPopup(createPopupHtml(spot), {
                    offset: [0, -10],
                    autoPan: true,
                    autoPanPadding: [24, 24],
                });
                marker.on('click', function () {
                    highlightSpotCard(spot.id);
                });

                marker.addTo(markersLayer);
                markersById.set(String(spot.id), marker);
            });
        }

        renderSpotMarkers(currentSpots);

        // Jeśli wczytano zapisaną pozycję GPS z sessionStorage, zaktualizuj odległości i powiadom filtry
        if (savedOrigin) {
            updateSpotDistances(map, currentSpots, currentOrigin);
            document.dispatchEvent(new CustomEvent('region:origin-updated', {
                detail: { lat: currentOrigin[0], lng: currentOrigin[1], silent: true },
            }));
        }

        // Przycisk centrowania mapy i pobrania lokalizacji z przeglądarki
        const centerBtn = document.querySelector('[data-center-map]');
        if (centerBtn) {
            centerBtn.addEventListener('click', function () {
                if (!navigator.geolocation) {
                    showMapNotice('Twoja przeglądarka nie obsługuje geolokalizacji.', true);
                    map.setView(currentOrigin, map.getZoom(), { animate: true });
                    return;
                }

                if (!window.isSecureContext) {
                    showMapNotice('GPS wymaga połączenia HTTPS lub localhost — pozostajemy przy punkcie rejonu.', true);
                    map.setView(currentOrigin, map.getZoom(), { animate: true });
                    return;
                }

                centerBtn.setAttribute('aria-busy', 'true');
                centerBtn.classList.add('is-loading');

                navigator.geolocation.getCurrentPosition(
                    function (position) {
                        currentOrigin = [position.coords.latitude, position.coords.longitude];
                        saveOrigin(currentOrigin[0], currentOrigin[1]);

                        userMarker.setLatLng(currentOrigin);
                        syncRadarCircle();
                        map.setView(currentOrigin, 14, { animate: true });
                        updateSpotDistances(map, currentSpots, currentOrigin);

                        centerBtn.removeAttribute('aria-busy');
                        centerBtn.classList.remove('is-loading');

                        document.dispatchEvent(new CustomEvent('region:origin-updated', {
                            detail: { lat: currentOrigin[0], lng: currentOrigin[1], silent: false },
                        }));
                    },
                    function (error) {
                        const message = error && error.code === 1
                            ? 'Brak zgody na udostępnienie lokalizacji GPS.'
                            : 'Nie udało się ustalić pozycji GPS — wyśrodkowano na rejonie.';

                        showMapNotice(message, true);
                        map.setView(currentOrigin, map.getZoom(), { animate: true });
                        centerBtn.removeAttribute('aria-busy');
                        centerBtn.classList.remove('is-loading');
                    },
                    { enableHighAccuracy: true, timeout: 6000, maximumAge: 60000 }
                );
            });
        }

        // Przebudowa pinów i okręgu radaru po odpowiedzi z GET /api/games (Krok 5.10)
        document.addEventListener('region:spots-updated', function (event) {
            const detail = event.detail || {};

            if (typeof detail.originLat === 'number' && typeof detail.originLng === 'number') {
                currentOrigin = [detail.originLat, detail.originLng];
                userMarker.setLatLng(currentOrigin);
            }
            if (typeof detail.radiusKm === 'number' && detail.radiusKm >= 1) {
                searchRadiusKm = detail.radiusKm;
            }
            if (typeof detail.withinRadius === 'boolean') {
                withinRadius = detail.withinRadius;
            }

            syncRadarCircle();
            renderSpotMarkers(detail.spots || []);
        });

        // Kompatybilność wsteczna z filtrowaniem lokalnym (zastępowane w Kroku 5.10)
        document.addEventListener('region:filter-spots', function (event) {
            const visibleIds = new Set((event.detail && event.detail.visibleIds) || []);

            markersById.forEach(function (marker, id) {
                if (visibleIds.has(id)) {
                    if (!markersLayer.hasLayer(marker)) {
                        marker.addTo(markersLayer);
                    }
                } else if (markersLayer.hasLayer(marker)) {
                    markersLayer.removeLayer(marker);
                }
            });
        });

        // Odświeżenie wymiarów mapy po przełączeniu zakładki Lista -> Mapa na mobile
        document.addEventListener('region:view-changed', function (event) {
            if (event.detail && event.detail.view === 'map') {
                window.requestAnimationFrame(function () {
                    map.invalidateSize();
                });
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initRegionMap);
    } else {
        initRegionMap();
    }
})();
