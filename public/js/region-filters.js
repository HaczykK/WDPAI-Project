/**
 * Filtrowanie spotów na żywo w widoku Rejonu (/region):
 * - filtruje karty po frazie wyszukiwania i wybranej dyscyplinie bez przeładowania strony,
 * - synchronizuje widoczne piny na mapie Leaflet przez zdarzenie 'region:filter-spots'.
 */
(function () {
    'use strict';

    function initRegionFilters() {
        const searchForm = document.querySelector('.region-search-form');
        const searchInput = document.getElementById('region-search-input');
        const sportHiddenInput = searchForm ? searchForm.querySelector('input[name="sport"]') : null;
        const filterLinks = document.querySelectorAll('[data-sport-filter]');
        const cards = Array.from(document.querySelectorAll('[data-spot-card]'));
        const visibleCountEl = document.getElementById('region-visible-count');
        const emptyStateEl = document.getElementById('region-empty-state');

        if (!searchInput || cards.length === 0) {
            return;
        }

        const urlParams = new URLSearchParams(window.location.search);
        const hasServerPrefilter =
            (urlParams.get('sport') && urlParams.get('sport') !== 'all') ||
            (urlParams.get('q') && urlParams.get('q').trim() !== '');

        let activeSport = sportHiddenInput ? sportHiddenInput.value : 'all';

        function applyFilters() {
            const query = searchInput.value.trim().toLowerCase();
            const visibleIds = [];
            let otherVisibleCount = 0;

            cards.forEach(function (card) {
                const cardSport = card.getAttribute('data-sport') || '';
                const cardSearch = (card.getAttribute('data-search') || '').toLowerCase();

                const matchesSport = activeSport === 'all' || cardSport === activeSport;
                const matchesQuery = query === '' || cardSearch.indexOf(query) !== -1;
                const isVisible = matchesSport && matchesQuery;

                card.hidden = !isVisible;

                if (isVisible) {
                    const spotId = card.getAttribute('data-spot-id');
                    if (spotId) {
                        visibleIds.push(spotId);
                    }
                    if (card.classList.contains('region-spot-card')) {
                        otherVisibleCount += 1;
                    }
                }
            });

            if (visibleCountEl) {
                visibleCountEl.textContent = otherVisibleCount + ' dostępne';
            }

            if (emptyStateEl) {
                emptyStateEl.hidden = visibleIds.length > 0;
            }

            document.dispatchEvent(new CustomEvent('region:filter-spots', {
                detail: { visibleIds: visibleIds },
            }));
        }

        if (!hasServerPrefilter) {
            searchInput.addEventListener('input', applyFilters);
            searchInput.addEventListener('search', applyFilters);

            if (searchForm) {
                searchForm.addEventListener('submit', function (event) {
                    event.preventDefault();
                    applyFilters();
                });
            }

            filterLinks.forEach(function (link) {
                link.addEventListener('click', function (event) {
                    event.preventDefault();
                    activeSport = link.getAttribute('data-sport-filter') || 'all';

                    if (sportHiddenInput) {
                        sportHiddenInput.value = activeSport;
                    }

                    filterLinks.forEach(function (item) {
                        const isActive = item === link;
                        item.classList.toggle('active', isActive);
                        if (isActive) {
                            item.setAttribute('aria-current', 'page');
                        } else {
                            item.removeAttribute('aria-current');
                        }
                    });

                    applyFilters();
                });
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initRegionFilters);
    } else {
        initRegionFilters();
    }
})();
