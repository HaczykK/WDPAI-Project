<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) ($pageTitle ?? 'DoGrywka - Rejon'), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Permanent+Marker&display=swap" rel="stylesheet">
    <script>
        (function() {
            var saved = localStorage.getItem('theme');
            var theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <link rel="stylesheet" href="/css/style.css?v=<?= (int) filemtime(dirname(__DIR__) . '/css/style.css') ?>">
</head>
<body class="region-body">
    <?php
        $playerData = $player ?? [];
        $nickname = (string) ($playerData['nickname'] ?? 'Kapi');
        $level = (int) ($playerData['level'] ?? 7);

        $meta = $regionMeta ?? [];
        $cityShort = (string) ($meta['cityShort'] ?? 'Kraków');
        $searchRadius = (int) ($meta['searchRadius'] ?? 3);
        $city = (string) ($meta['city'] ?? 'Kraków, Krowodrza / Błonia');
        $centerLat = (float) ($meta['centerLat'] ?? 50.0647);
        $centerLng = (float) ($meta['centerLng'] ?? 19.9165);
        $lighting = (string) ($meta['lighting'] ?? 'Włączone (do 22:30)');
        $moderator = (string) ($meta['moderator'] ?? 'Młody_Koks (On-Duty)');
        $totalSpotsCount = (int) ($meta['totalSpotsCount'] ?? 0);
        $playersInGameCount = (int) ($meta['playersInGameCount'] ?? 28);

        $categoryList = $categories ?? [];
        $counts = $categoryCounts ?? [];
        $query = (string) ($searchQuery ?? '');
        $activeSport = (string) ($selectedSport ?? 'all');
        $featured = $featuredSpot ?? null;
        $spots = $otherSpots ?? [];
        $pinsJson = json_encode($mapSpots ?? [], JSON_UNESCAPED_UNICODE);
    ?>

    <header class="app-header region-top-header">
        <div class="header-top">
            <div class="header-brand">
                <div class="region-brand-line">
                    <h1>DOGRYWKA</h1>
                    <span class="region-sector-badge"><?= htmlspecialchars(mb_strtoupper($cityShort), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <span class="header-subtitle region-city-subtitle">
                    <span aria-hidden="true">📍</span>
                    <span><?= htmlspecialchars($city, ENT_QUOTES, 'UTF-8') ?></span>
                </span>
            </div>

            <div class="header-actions">
                <a href="/locker-room" class="header-btn" aria-label="Szatnia i powiadomienia" title="Szatnia i powiadomienia">
                    <span class="dot-badge"></span>
                    <span>🔔</span>
                </a>
                <a href="/settings" class="header-btn" aria-label="Ustawienia" title="Ustawienia">
                    <span>⚙️</span>
                </a>
                <a href="/profile" class="header-user-pill" aria-label="Twój profil">
                    <div class="header-user-meta">
                        <strong class="header-user-name"><?= htmlspecialchars($nickname, ENT_QUOTES, 'UTF-8') ?></strong>
                        <span class="header-user-level">POZIOM <?= $level ?></span>
                    </div>
                    <span class="header-user-avatar" aria-hidden="true">👤</span>
                </a>
            </div>
        </div>
    </header>

    <main class="region-layout">
        <!-- Pasek wyszukiwania i filtry kategorii -->
        <section class="region-toolbar" aria-label="Wyszukiwanie i filtrowanie spotów">
            <div class="region-search-bar-row">
                <form method="GET" action="/region" class="region-search-form" role="search">
                    <label for="region-search-input" class="visually-hidden">Szukaj boiska, orlika lub klatki</label>
                    <span class="region-search-icon" aria-hidden="true">🔍</span>
                    <input
                        type="search"
                        id="region-search-input"
                        name="q"
                        class="region-search-input"
                        placeholder="Szukaj boiska, orlika lub klatki..."
                        value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <input type="hidden" name="sport" value="<?= htmlspecialchars($activeSport, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="region-search-submit" aria-label="Filtruj rejon" title="Filtruj">
                        <span aria-hidden="true">🎛️</span>
                    </button>
                </form>

                <div class="region-live-counters">
                    <span class="region-counter-pill is-primary">
                        <span class="counter-dot" aria-hidden="true">●</span>
                        <span><?= $totalSpotsCount ?> AKTYWNYCH SPOTÓW</span>
                    </span>
                    <span class="region-counter-pill is-accent">
                        <span aria-hidden="true">👥</span>
                        <span><?= $playersInGameCount ?> GRACZY W GRZE</span>
                    </span>
                </div>
            </div>

            <nav class="region-filter-tabs" aria-label="Filtruj według dyscypliny">
                <?php foreach ($categoryList as $key => $label): ?>
                    <?php
                        $isSelected = $activeSport === $key;
                        $countValue = (int) ($counts[$key] ?? 0);
                        $href = '/region?sport=' . urlencode((string) $key) . ($query !== '' ? '&q=' . urlencode($query) : '');
                    ?>
                    <a
                        href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
                        class="region-filter-pill<?= $isSelected ? ' active' : '' ?>"
                        data-sport-filter="<?= htmlspecialchars((string) $key, ENT_QUOTES, 'UTF-8') ?>"
                        <?= $isSelected ? 'aria-current="page"' : '' ?>
                    >
                        <span><?= htmlspecialchars(strtoupper((string) $label), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="filter-count-badge"><?= $countValue ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </section>

        <div class="region-grid">
            <!-- Lewa kolumna (desktop) / Góra (mobile): Mapa radaru rejonu -->
            <div class="region-map-column">
                <section class="region-map-card" aria-labelledby="region-radar-heading">
                    <div class="region-map-overlay-top">
                        <div class="region-radar-pill">
                            <span class="radar-dot" aria-hidden="true">●</span>
                            <h2 id="region-radar-heading" class="region-radar-title">RADAR // DO <?= $searchRadius ?> KM</h2>
                        </div>
                        <button type="button" class="region-center-btn" data-center-map aria-label="Wyśrodkuj mapę na rejonie" title="Wyśrodkuj mapę">
                            <span aria-hidden="true">🎯</span>
                        </button>
                    </div>

                    <div
                        id="region-map"
                        class="region-map-canvas"
                        data-center-lat="<?= htmlspecialchars((string) $centerLat, ENT_QUOTES, 'UTF-8') ?>"
                        data-center-lng="<?= htmlspecialchars((string) $centerLng, ENT_QUOTES, 'UTF-8') ?>"
                        data-spots="<?= htmlspecialchars($pinsJson ?: '[]', ENT_QUOTES, 'UTF-8') ?>"
                    >
                        <p class="region-map-fallback">Mapa rejonu ładuje się z OpenStreetMap...</p>
                    </div>

                    <footer class="region-map-legend">
                        <span class="legend-item">
                            <span class="legend-dot is-primary" aria-hidden="true"></span>
                            <span>Brakuje 1–2 graczy</span>
                        </span>
                        <span class="legend-item">
                            <span class="legend-dot is-accent" aria-hidden="true"></span>
                            <span>Wolne miejsca</span>
                        </span>
                        <span class="legend-item">
                            <span class="legend-dot is-neutral" aria-hidden="true"></span>
                            <span>Inne / Zapisy</span>
                        </span>
                    </footer>
                </section>

                <!-- Kafelki statusu rejonu (widoczne na desktopie) -->
                <div class="region-info-tiles">
                    <article class="region-status-tile">
                        <span class="region-tile-label">OŚWIETLENIE REJONU</span>
                        <strong class="region-tile-value is-primary">
                            <span aria-hidden="true">📍</span>
                            <span><?= htmlspecialchars($lighting, ENT_QUOTES, 'UTF-8') ?></span>
                        </strong>
                    </article>
                    <article class="region-status-tile">
                        <span class="region-tile-label">LOKALNY MODERATOR</span>
                        <strong class="region-tile-value is-accent">
                            <span aria-hidden="true">🛡️</span>
                            <span><?= htmlspecialchars($moderator, ENT_QUOTES, 'UTF-8') ?></span>
                        </strong>
                    </article>
                </div>
            </div>

            <!-- Prawa kolumna (desktop) / Dół (mobile): Spot dnia i lista spotów -->
            <div class="region-spots-column">
                <?php if ($featured !== null): ?>
                    <?php
                        $featuredMissing = max(0, (int) $featured['slotsTotal'] - (int) $featured['slotsFilled']);
                        $featuredSearch = mb_strtolower($featured['title'] . ' ' . $featured['address'] . ' ' . $featured['description']);
                    ?>
                    <article
                        class="region-featured-card"
                        data-spot-card
                        data-spot-id="<?= (int) $featured['id'] ?>"
                        data-sport="<?= htmlspecialchars((string) $featured['sportKey'], ENT_QUOTES, 'UTF-8') ?>"
                        data-search="<?= htmlspecialchars($featuredSearch, ENT_QUOTES, 'UTF-8') ?>"
                    >
                        <header class="featured-top-row">
                            <span class="featured-alert-pill">
                                <span class="featured-dot" aria-hidden="true">●</span>
                                <span><?= $featuredMissing === 1 ? 'BRAKUJE 1 GRACZA!' : 'SPOT DNIA' ?></span>
                            </span>
                            <span class="featured-distance">
                                <span aria-hidden="true">🏃</span>
                                <span><?= htmlspecialchars((string) $featured['distanceLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                            </span>
                        </header>

                        <h2 class="featured-title"><?= htmlspecialchars((string) $featured['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="featured-address"><?= htmlspecialchars((string) $featured['address'], ENT_QUOTES, 'UTF-8') ?> • <?= htmlspecialchars((string) $featured['facilityNote'], ENT_QUOTES, 'UTF-8') ?></p>

                        <div class="featured-pitch-banner" aria-hidden="true">
                            <span class="banner-lights-badge">OŚWIETLENIE WŁĄCZONE</span>
                            <span class="banner-sport-icon"><?= htmlspecialchars((string) $featured['sportIcon'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="banner-time-badge">START <?= htmlspecialchars((string) $featured['startTime'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>

                        <div class="featured-stats-grid">
                            <div class="featured-stat-box">
                                <span class="featured-stat-label">START</span>
                                <strong class="featured-stat-val"><?= htmlspecialchars((string) $featured['startTime'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                            <div class="featured-stat-box">
                                <span class="featured-stat-label">SKŁAD</span>
                                <strong class="featured-stat-val is-primary"><?= (int) $featured['slotsFilled'] ?> / <?= (int) $featured['slotsTotal'] ?> OSÓB</strong>
                            </div>
                            <div class="featured-stat-box">
                                <span class="featured-stat-label">ZRZUTKA</span>
                                <strong class="featured-stat-val is-free"><?= htmlspecialchars((string) $featured['costLabel'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                        </div>

                        <div class="featured-actions-row">
                            <a href="/game/<?= (int) $featured['gameId'] ?>" class="region-join-btn">
                                <span aria-hidden="true">⚽</span>
                                <span>DOŁĄCZ DO GRY</span>
                            </a>
                            <a href="/game-create?pitch=<?= (int) $featured['pitchId'] ?>" class="region-create-pitch-link" title="Utwórz nową ustawkę na tym obiekcie">
                                + NOWA TUTAJ
                            </a>
                        </div>
                    </article>
                <?php endif; ?>

                <section class="region-other-section" aria-labelledby="region-other-heading">
                    <header class="region-other-header">
                        <h3 id="region-other-heading" class="region-other-title">POZOSTAŁE SPOTY W REJONIE</h3>
                        <span class="region-other-count" id="region-visible-count"><?= count($spots) ?> dostępne</span>
                    </header>

                    <ul class="region-spots-list">
                        <?php foreach ($spots as $spot): ?>
                            <?php
                                $spotMissing = max(0, (int) $spot['slotsTotal'] - (int) $spot['slotsFilled']);
                                $spotSearch = mb_strtolower($spot['title'] . ' ' . $spot['address'] . ' ' . $spot['description']);
                            ?>
                            <li
                                class="region-spot-card"
                                data-spot-card
                                data-spot-id="<?= (int) $spot['id'] ?>"
                                data-sport="<?= htmlspecialchars((string) $spot['sportKey'], ENT_QUOTES, 'UTF-8') ?>"
                                data-search="<?= htmlspecialchars($spotSearch, ENT_QUOTES, 'UTF-8') ?>"
                            >
                                <div class="spot-card-top">
                                    <div class="spot-icon-box tone-<?= htmlspecialchars((string) $spot['badgeTone'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true">
                                        <span><?= htmlspecialchars((string) $spot['sportIcon'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <div class="spot-header-info">
                                        <div class="spot-title-row">
                                            <h4 class="spot-title"><?= htmlspecialchars((string) $spot['title'], ENT_QUOTES, 'UTF-8') ?></h4>
                                            <span class="spot-distance-pill"><?= htmlspecialchars((string) $spot['distanceLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <span class="spot-category-pill tone-<?= htmlspecialchars((string) $spot['badgeTone'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars(strtoupper((string) $spot['sportLabel']), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </div>
                                </div>

                                <p class="spot-desc"><?= htmlspecialchars((string) $spot['description'], ENT_QUOTES, 'UTF-8') ?></p>

                                <footer class="spot-card-footer">
                                    <div class="spot-meta-lines">
                                        <span>👥 <?= (int) $spot['slotsFilled'] ?>/<?= (int) $spot['slotsTotal'] ?> graczy <strong class="spot-open-count">(<?= $spotMissing ?> wolne)</strong></span>
                                        <span>💰 Zrzutka: <?= htmlspecialchars((string) $spot['costLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <a href="/game/<?= (int) $spot['gameId'] ?>" class="region-spot-join-btn">DOŁĄCZ DO GRY</a>
                                </footer>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <p class="region-empty-state" id="region-empty-state"<?= ($featured !== null || count($spots) > 0) ? ' hidden' : '' ?>>
                        Brak spotów spełniających wybrane kryteria w tym rejonie.
                    </p>
                </section>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/components/nav.html.php'; ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin="" defer></script>
    <script src="/js/theme.js" defer></script>
    <script src="/js/region-map.js?v=<?= (int) filemtime(dirname(__DIR__) . '/js/region-map.js') ?>" defer></script>
    <script src="/js/region-filters.js?v=<?= (int) filemtime(dirname(__DIR__) . '/js/region-filters.js') ?>" defer></script>
</body>
</html>
