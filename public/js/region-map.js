/**
 * Interaktywna mapa OpenStreetMap (Leaflet.js) dla widoku Rejonu (/region):
 * - renderuje kafelki OSM i własne piny spotów (L.divIcon),
 * - obsługuje kliknięcia w piny (popup + podświetlenie karty na liście),
 * - obsługuje przycisk centrowania mapy oraz zdarzenia filtrowania z region-filters.js.
 */
(function () {
    'use strict';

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

        return (
            '<div class="map-spot-pin tone-' + tone + '">' +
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
        const gameUrl = '/game/' + encodeURIComponent(String(spot.gameId || spot.id || 1));

        return (
            '<div class="map-spot-popup">' +
                '<strong class="popup-title">' + title + '</strong>' +
                '<p class="popup-meta">🕒 ' + time + ' • 👥 ' + slots + '</p>' +
                '<p class="popup-meta">💰 ' + cost + '</p>' +
                '<a href="' + gameUrl + '" class="popup-link">Zobacz szczegóły →</a>' +
            '</div>'
        );
    }

    function highlightSpotCard(spotId) {
        const cards = document.querySelectorAll('[data-spot-card]');
        let targetCard = null;

        cards.forEach(function (card) {
            const matches = card.getAttribute('data-spot-id') === String(spotId);
            card.classList.toggle('is-highlighted', matches);
            if (matches) {
                targetCard = card;
            }
        });

        if (targetCard && !targetCard.hidden) {
            targetCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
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

    function initRegionMap() {
        const mapEl = document.getElementById('region-map');
        if (!mapEl || typeof window.L === 'undefined') {
            return;
        }

        const centerLat = parseFloat(mapEl.getAttribute('data-center-lat') || '50.0647');
        const centerLng = parseFloat(mapEl.getAttribute('data-center-lng') || '19.9165');
        let spots = [];

        try {
            spots = JSON.parse(mapEl.getAttribute('data-spots') || '[]');
        } catch (err) {
            spots = [];
        }

        mapEl.innerHTML = '';

        const map = window.L.map(mapEl, {
            zoomControl: false,
            scrollWheelZoom: true,
        }).setView([centerLat, centerLng], 15);

        window.L.control.zoom({ position: 'bottomright' }).addTo(map);

        window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap',
        }).addTo(map);

        let currentOrigin = [centerLat, centerLng];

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

        spots.forEach(function (spot) {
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
            marker.bindPopup(createPopupHtml(spot), { offset: [0, -10] });
            marker.on('click', function () {
                highlightSpotCard(spot.id);
            });

            marker.addTo(markersLayer);
            markersById.set(String(spot.id), marker);
        });

        // Przycisk centrowania mapy i pobrania lokalizacji z przeglądarki
        const centerBtn = document.querySelector('[data-center-map]');
        if (centerBtn) {
            centerBtn.addEventListener('click', function () {
                if (!navigator.geolocation) {
                    map.setView(currentOrigin, 15, { animate: true });
                    return;
                }

                centerBtn.setAttribute('aria-busy', 'true');
                navigator.geolocation.getCurrentPosition(
                    function (position) {
                        currentOrigin = [position.coords.latitude, position.coords.longitude];
                        userMarker.setLatLng(currentOrigin);
                        map.setView(currentOrigin, 15, { animate: true });
                        updateSpotDistances(map, spots, currentOrigin);
                        centerBtn.removeAttribute('aria-busy');
                    },
                    function () {
                        map.setView(currentOrigin, 15, { animate: true });
                        centerBtn.removeAttribute('aria-busy');
                    },
                    { enableHighAccuracy: true, timeout: 6000, maximumAge: 60000 }
                );
            });
        }

        // Nasłuch na filtrowanie listy spotów (Commit 7)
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
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initRegionMap);
    } else {
        initRegionMap();
    }
})();
