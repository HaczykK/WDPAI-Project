/**
 * Mini-mapa OpenStreetMap (Leaflet.js) w kreatorze ustawki (/game-create):
 * - pozwala ustawić pinezkę boiska kliknięciem na mapie lub przeciągnięciem markera,
 * - geokoduje wpisany adres przez darmowe API OpenStreetMap Nominatim (ZNAJDŹ NA MAPIE),
 * - zapisuje współrzędne w ukrytych polach #create-lat i #create-lng.
 */
(function () {
    'use strict';

    function initCreateMinimap() {
        const mapEl = document.getElementById('create-map');
        const latInput = document.getElementById('create-lat');
        const lngInput = document.getElementById('create-lng');
        const coordsDisplay = document.getElementById('create-coords-display');
        const statusEl = document.getElementById('create-map-status');
        const locationInput = document.getElementById('create-location');
        const geocodeBtn = document.getElementById('create-geocode-btn');

        if (!mapEl || !latInput || !lngInput || typeof window.L === 'undefined') {
            return;
        }

        const initialLat = parseFloat(latInput.value || mapEl.getAttribute('data-lat') || '50.0649');
        const initialLng = parseFloat(lngInput.value || mapEl.getAttribute('data-lng') || '19.9135');

        mapEl.innerHTML = '';

        const map = window.L.map(mapEl, {
            zoomControl: true,
            scrollWheelZoom: false,
        }).setView([initialLat, initialLng], 15);

        window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap',
        }).addTo(map);

        const pinIcon = window.L.divIcon({
            className: 'leaflet-custom-pin-wrapper',
            html: '<div class="map-spot-pin tone-primary"><span class="map-pin-name">MIEJSCE USTAWKI</span></div>',
            iconSize: null,
            iconAnchor: [62, 16],
        });

        const marker = window.L.marker([initialLat, initialLng], {
            icon: pinIcon,
            draggable: true,
        }).addTo(map);

        function setCoordinates(lat, lng, statusText) {
            const fixedLat = Number(lat).toFixed(6);
            const fixedLng = Number(lng).toFixed(6);

            latInput.value = fixedLat;
            lngInput.value = fixedLng;

            if (coordsDisplay) {
                coordsDisplay.textContent = Number(lat).toFixed(4) + ', ' + Number(lng).toFixed(4);
            }

            if (statusEl && statusText) {
                statusEl.textContent = statusText;
            }
        }

        let reverseRequestId = 0;

        function formatReverseAddress(data) {
            if (!data || typeof data !== 'object') {
                return '';
            }

            const addr = data.address && typeof data.address === 'object' ? data.address : {};
            const placeName = typeof data.name === 'string' ? data.name.trim() : '';
            const venue = placeName || addr.leisure || addr.sports_centre || addr.amenity || addr.building || '';
            const road = addr.road || addr.pedestrian || addr.footway || addr.path || addr.square || '';
            const houseNumber = addr.house_number || '';
            const street = road ? (houseNumber ? road + ' ' + houseNumber : road) : '';
            const city = addr.city || addr.town || addr.village || addr.municipality || '';

            const parts = [];
            if (venue && venue.toLowerCase() !== street.toLowerCase()) {
                parts.push(venue);
            }
            if (street) {
                parts.push(street);
            }
            if (city) {
                parts.push(city);
            }

            const combined = parts.join(', ').trim();
            if (combined.length >= 3) {
                return combined.slice(0, 120);
            }

            if (typeof data.display_name === 'string' && data.display_name.trim() !== '') {
                return data.display_name
                    .split(',')
                    .slice(0, 3)
                    .map(function (part) { return part.trim(); })
                    .filter(Boolean)
                    .join(', ')
                    .slice(0, 120);
            }

            return '';
        }

        function reverseGeocodePin(lat, lng, fallbackStatus) {
            if (!locationInput) {
                return;
            }

            const currentRequest = ++reverseRequestId;
            if (statusEl) {
                statusEl.textContent = 'Pobieram adres wybranego punktu na mapie...';
            }

            const url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&addressdetails=1&zoom=18&accept-language=pl&lat='
                + encodeURIComponent(String(lat))
                + '&lon='
                + encodeURIComponent(String(lng));

            fetch(url, {
                headers: { Accept: 'application/json' },
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    return response.json();
                })
                .then(function (data) {
                    if (currentRequest !== reverseRequestId) {
                        return;
                    }

                    const formatted = formatReverseAddress(data);
                    if (formatted !== '') {
                        locationInput.value = formatted;
                        locationInput.dispatchEvent(new Event('input', { bubbles: true }));
                        if (statusEl) {
                            statusEl.textContent = 'Zaktualizowano adres z mapy: ' + formatted;
                        }
                    } else if (statusEl) {
                        statusEl.textContent = fallbackStatus;
                    }
                })
                .catch(function () {
                    if (currentRequest === reverseRequestId && statusEl) {
                        statusEl.textContent = fallbackStatus + ' (możesz dopisać nazwę miejsca ręcznie).';
                    }
                });
        }

        map.on('click', function (event) {
            const lat = event.latlng.lat;
            const lng = event.latlng.lng;
            marker.setLatLng([lat, lng]);
            setCoordinates(lat, lng, 'Pinezka ustawiona ręcznie na mapie.');
            reverseGeocodePin(lat, lng, 'Pinezka ustawiona ręcznie na mapie.');
        });

        marker.on('dragend', function () {
            const pos = marker.getLatLng();
            setCoordinates(pos.lat, pos.lng, 'Przesunięto pinezkę boiska.');
            reverseGeocodePin(pos.lat, pos.lng, 'Przesunięto pinezkę boiska.');
        });

        if (geocodeBtn && locationInput) {
            geocodeBtn.addEventListener('click', function () {
                const query = locationInput.value.trim();
                if (query.length < 3) {
                    if (statusEl) {
                        statusEl.textContent = 'Wpisz dokładniejszy adres lub nazwę ulicy (min. 3 znaki).';
                    }
                    locationInput.focus();
                    return;
                }

                geocodeBtn.disabled = true;
                if (statusEl) {
                    statusEl.textContent = 'Szukam adresu na mapie OpenStreetMap...';
                }

                const url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=pl&q='
                    + encodeURIComponent(query);

                fetch(url, {
                    headers: { Accept: 'application/json' },
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('HTTP ' + response.status);
                        }
                        return response.json();
                    })
                    .then(function (results) {
                        if (!Array.isArray(results) || results.length === 0) {
                            if (statusEl) {
                                statusEl.textContent = 'Nie znaleziono dokładnego adresu – kliknij na mapie, aby ustawić pin.';
                            }
                            return;
                        }

                        const foundLat = parseFloat(results[0].lat);
                        const foundLng = parseFloat(results[0].lon);

                        if (Number.isNaN(foundLat) || Number.isNaN(foundLng)) {
                            return;
                        }

                        marker.setLatLng([foundLat, foundLng]);
                        map.setView([foundLat, foundLng], 16, { animate: true });
                        setCoordinates(
                            foundLat,
                            foundLng,
                            'Znaleziono lokalizację! Możesz jeszcze kliknąć na mapie, aby doprecyzować pin.'
                        );
                    })
                    .catch(function () {
                        if (statusEl) {
                            statusEl.textContent = 'Nie udało się pobrać współrzędnych – ustaw pinezkę kliknięciem na mapie.';
                        }
                    })
                    .finally(function () {
                        geocodeBtn.disabled = false;
                    });
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCreateMinimap);
    } else {
        initCreateMinimap();
    }
})();
