/**
 * Filtrowanie spotów na żywo w widoku Rejonu (/region):
 * - filtruje karty po frazie wyszukiwania i wybranej dyscyplinie bez przeładowania strony,
 * - synchronizuje widoczne piny na mapie Leaflet przez zdarzenie 'region:filter-spots'.
 */
(function () {
    'use strict';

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

        const resetBtn = document.getElementById('region-filters-reset');
        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                window.location.href = '/region';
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
            (urlParams.get('q') && urlParams.get('q').trim() !== '') ||
            urlParams.get('free') === '1' ||
            urlParams.get('available') === '1' ||
            urlParams.get('within_radius') === '0';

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
