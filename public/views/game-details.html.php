<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars((string) ($pageTitle ?? 'DoGrywka - Szczegóły gry'), ENT_QUOTES, 'UTF-8') ?></title>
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
    <link rel="stylesheet" href="/css/style.css?v=<?= (int) filemtime(dirname(__DIR__) . '/css/style.css') ?>">
</head>
<body class="game-details-body">
    <?php
        $gameData = $game ?? [];
        $gameId = (int) ($gameData['id'] ?? 1);
        $title = (string) ($gameData['title'] ?? 'Ustawka sportowa');
        $sport = (string) ($gameData['sport'] ?? 'Piłka nożna');
        $location = (string) ($gameData['location'] ?? 'Orlik');
        $facility = (string) ($gameData['facility'] ?? $location);
        $date = (string) ($gameData['date'] ?? '2026-11-10');
        $dateLabel = (string) ($gameData['dateLabel'] ?? $date);
        $time = (string) ($gameData['time'] ?? '18:00');
        $duration = (string) ($gameData['duration'] ?? '90 min');
        $slotsFilled = (int) ($gameData['slotsFilled'] ?? 0);
        $slotsTotal = (int) ($gameData['slotsTotal'] ?? 12);
        $missingPlayers = (int) ($gameData['missingPlayers'] ?? 0);
        $costPerPerson = (int) ($gameData['costPerPerson'] ?? 0);
        $organizer = $gameData['organizer'] ?? [];
        $equipment = (string) ($gameData['equipment'] ?? '');
        $description = (string) ($gameData['description'] ?? 'Brak opisu.');
        $participants = $gameData['participants'] ?? [];
        $isJoined = !empty($gameData['isJoined']);
        $myStatus = (string) ($gameData['myStatus'] ?? ($isJoined ? 'squad' : ''));
        $isPrivate = !empty($gameData['isPrivate']);
        $requiresJoinCode = !empty($gameData['requiresJoinCode']);
        $canManage = !empty($gameData['canManage']);
        $isModeratorAction = !empty($gameData['isModeratorAction']);
        $fillPercent = $slotsTotal > 0 ? (int) round(($slotsFilled / $slotsTotal) * 100) : 0;
    ?>

    <header class="app-header game-details-header">
        <div class="header-top">
            <div class="header-brand">
                <h1>DOGRYWKA</h1>
                <span class="header-subtitle details-subtitle">USTAWKA #<?= $gameId ?> // SZCZEGÓŁY</span>
            </div>
            <div class="header-actions">
                <a href="/home" class="details-back-btn" aria-label="Wróć do bazy">
                    <span aria-hidden="true">←</span>
                    <span>Wróć do bazy</span>
                </a>
                <a href="/settings" class="header-btn" aria-label="Ustawienia konta" title="Ustawienia">
                    <span>⚙️</span>
                </a>
            </div>
        </div>
    </header>

    <main class="game-details-layout">
        <!-- Komunikaty akcji POST (dołączenie / rezygnacja) -->
        <?php if (!empty($errorMessage)): ?>
            <div class="auth-alert auth-alert-error" role="alert">
                <span class="alert-icon" aria-hidden="true">⚠️</span>
                <span class="alert-message"><?= htmlspecialchars((string) $errorMessage, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php elseif (!empty($actionMessage)): ?>
            <div class="auth-alert auth-alert-success" role="status">
                <span class="alert-icon" aria-hidden="true">✔</span>
                <span class="alert-message"><?= htmlspecialchars((string) $actionMessage, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <!-- Dynamiczny komunikat dla asynchronicznego zapisu/wypisania fetch() -->
        <div id="details-async-alert" class="auth-alert auth-alert-success" role="status" aria-live="polite" hidden>
            <span class="alert-icon" aria-hidden="true">✔</span>
            <span class="alert-message"></span>
        </div>

        <div class="details-grid">
            <!-- Lewa / główna kolumna -->
            <div class="details-main-column">
                <!-- Karta główna ustawki -->
                <article class="details-hero-card">
                    <header class="details-hero-top">
                        <div class="details-badges-row">
                            <span class="match-discipline-badge"><?= htmlspecialchars($sport, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if ($isPrivate): ?>
                                <span class="spot-private-badge">🔒 PRYWATNE</span>
                            <?php endif; ?>
                            <span class="details-id-tag">#<?= $gameId ?></span>
                        </div>
                        <span id="details-slots-pill" class="details-slots-pill<?= $missingPlayers <= 1 ? ' is-urgent' : '' ?>">
                            <?= $missingPlayers > 0 ? 'Brakuje ' . $missingPlayers : 'Komplet' ?>
                        </span>
                    </header>

                    <h2 class="details-title"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h2>

                    <dl class="details-meta-grid">
                        <div class="details-meta-tile">
                            <dt><span aria-hidden="true">📅</span> Termin</dt>
                            <dd>
                                <time datetime="<?= htmlspecialchars($date . 'T' . $time, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($dateLabel, ENT_QUOTES, 'UTF-8') ?> • <?= htmlspecialchars($time, ENT_QUOTES, 'UTF-8') ?>
                                </time>
                                <span class="details-meta-sub"><?= htmlspecialchars($duration, ENT_QUOTES, 'UTF-8') ?></span>
                            </dd>
                        </div>

                        <div class="details-meta-tile">
                            <dt><span aria-hidden="true">💰</span> Zrzutka</dt>
                            <dd>
                                <strong><?= $costPerPerson > 0 ? $costPerPerson . ' PLN / os.' : 'Darmowa (0 PLN)' ?></strong>
                                <span class="details-meta-sub"><?= $costPerPerson > 0 ? 'BLIK lub na miejscu' : 'Obiekt otwarty' ?></span>
                            </dd>
                        </div>

                        <div class="details-meta-tile details-meta-wide">
                            <dt><span aria-hidden="true">📍</span> Obiekt i adres</dt>
                            <dd class="details-location-dd">
                                <div>
                                    <strong><?= htmlspecialchars($facility, ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="details-meta-sub"><?= htmlspecialchars($location, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <button
                                    type="button"
                                    class="details-copy-address-btn"
                                    data-copy-address="<?= htmlspecialchars($location, ENT_QUOTES, 'UTF-8') ?>"
                                >
                                    KOPIUJ ADRES
                                </button>
                            </dd>
                        </div>
                    </dl>

                    <div class="details-slots-box">
                        <div class="details-slots-header">
                            <span>Zapełnienie składu</span>
                            <strong id="details-slots-summary"><?= $slotsFilled ?> / <?= $slotsTotal ?> graczy (<?= $fillPercent ?>%)</strong>
                        </div>
                        <div
                            id="details-progress-track"
                            class="details-progress-track"
                            role="progressbar"
                            aria-valuenow="<?= $fillPercent ?>"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-label="Zapełnienie składu"
                        >
                            <div id="details-progress-fill" class="details-progress-fill" style="width: <?= $fillPercent ?>%;"></div>
                        </div>
                    </div>
                </article>

                <!-- Karta opisu i sprzętu -->
                <section class="details-info-card" aria-labelledby="details-info-heading">
                    <h3 id="details-info-heading" class="details-section-title">
                        <span aria-hidden="true">📝</span>
                        <span>OPIS I WYMAGANIA</span>
                    </h3>
                    <p class="details-description"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>

                    <?php if ($equipment !== ''): ?>
                        <div class="details-equipment-box">
                            <strong class="details-equipment-label">
                                <span aria-hidden="true">🎒</span>
                                <span>Sprzęt i obuwie:</span>
                            </strong>
                            <p class="details-equipment-text"><?= htmlspecialchars($equipment, ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- Lista zapisanych uczestników -->
                <section class="details-participants-card" aria-labelledby="details-participants-heading">
                    <header class="details-participants-header">
                        <h3 id="details-participants-heading" class="details-section-title">
                            <span aria-hidden="true">👥</span>
                            <span id="details-participants-title-count">ZAPISANY SKŁAD (<?= $slotsFilled ?>/<?= $slotsTotal ?>)</span>
                        </h3>
                        <span id="details-open-slots-tag" class="details-open-slots-tag"<?= $missingPlayers === 0 ? ' hidden' : '' ?>>+<?= $missingPlayers ?> wolne</span>
                    </header>

                    <ul id="details-participants-list" class="details-participants-list">
                        <?php foreach ($participants as $index => $participant): ?>
                            <li class="details-participant-chip">
                                <span class="participant-index"><?= $index + 1 ?>.</span>
                                <span><?= htmlspecialchars((string) $participant, ENT_QUOTES, 'UTF-8') ?></span>
                            </li>
                        <?php endforeach; ?>

                        <?php for ($slot = 0; $slot < $missingPlayers; $slot++): ?>
                            <li class="details-participant-chip is-open">
                                <span class="participant-index">+</span>
                                <span>Wolne miejsce</span>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </section>
            </div>

            <!-- Prawa kolumna: Organizator + Akcja dołączenia -->
            <aside class="details-side-column">
                <section class="details-organizer-card" aria-labelledby="details-organizer-heading">
                    <h3 id="details-organizer-heading" class="details-side-overline">ORGANIZATOR ZBIÓRKI</h3>
                    <div class="details-organizer-row">
                        <span class="details-organizer-initials" aria-hidden="true">
                            <?= htmlspecialchars((string) ($organizer['initials'] ?? 'OR'), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <div>
                            <strong class="details-organizer-name">
                                <?= htmlspecialchars((string) ($organizer['nickname'] ?? 'Organizator'), ENT_QUOTES, 'UTF-8') ?>
                            </strong>
                            <span class="details-organizer-rank">
                                <?= htmlspecialchars((string) ($organizer['rank'] ?? 'Animator Rejonu'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                    </div>
                </section>

                <section class="details-action-card" aria-labelledby="details-action-heading">
                    <h3 id="details-action-heading" class="details-side-overline">TWÓJ UDZIAŁ</h3>

                    <div
                        id="details-action-body"
                        data-game-id="<?= $gameId ?>"
                        data-requires-join-code="<?= $requiresJoinCode ? '1' : '0' ?>"
                    >
                    <?php if ($isJoined): ?>
                        <p class="details-action-status is-joined">
                            <span aria-hidden="true">✔</span>
                            <span><?= $myStatus === 'bench' ? 'Jesteś na ławce rezerwowych!' : 'Jesteś zapisany na tę ustawkę!' ?></span>
                        </p>
                        <a href="/locker-room?game=<?= $gameId ?>" class="details-locker-link">
                            <span aria-hidden="true">👕</span>
                            <span>OTWÓRZ SZATNIĘ I SKŁADKI</span>
                        </a>
                        <form method="POST" action="/game/<?= $gameId ?>/join" class="details-join-form" data-async-join-form>
                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="leave">
                            <button type="submit" class="details-leave-btn"><?= $myStatus === 'bench' ? 'Wypisz się z ławki' : 'Wypisz się ze składu' ?></button>
                        </form>
                    <?php else: ?>
                        <p class="details-action-status">
                            <?php if ($requiresJoinCode): ?>
                                🔒 Zamknięte lobby — wpisz hasło dostępu od organizatora, aby dołączyć.
                            <?php elseif ($missingPlayers > 0): ?>
                                Wolne miejsca: <strong><?= $missingPlayers ?></strong> • Kliknij, aby zająć slot w zbiórce.
                            <?php else: ?>
                                Brak wolnych miejsc w składzie • Możesz zapisać się na ławkę rezerwowych.
                            <?php endif; ?>
                        </p>
                        <form method="POST" action="/game/<?= $gameId ?>/join" class="details-join-form" data-async-join-form>
                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="join">
                            <?php if ($requiresJoinCode): ?>
                                <div class="details-join-code-group">
                                    <label for="details-join-code" class="details-join-code-label">HASŁO DOSTĘPU DO LOBBY</label>
                                    <div class="details-join-code-wrap">
                                        <span aria-hidden="true">🔑</span>
                                        <input
                                            type="password"
                                            id="details-join-code"
                                            name="join_code"
                                            class="details-join-code-input"
                                            maxlength="32"
                                            required
                                            autocomplete="off"
                                            placeholder="Wpisz hasło od organizatora"
                                        >
                                        <button
                                            type="button"
                                            class="create-code-toggle-btn"
                                            data-toggle-details-code
                                            aria-label="Pokaż lub ukryj hasło dostępu"
                                            aria-pressed="false"
                                            title="Pokaż / ukryj hasło"
                                        >
                                            <span aria-hidden="true">👁</span>
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <button type="submit" class="details-join-btn">
                                <span aria-hidden="true"><?= $requiresJoinCode ? '🔒' : '⚡' ?></span>
                                <span>
                                    <?php if ($requiresJoinCode): ?>
                                        <?= $missingPlayers > 0 ? 'DOŁĄCZ NA HASŁO' : 'NA ŁAWKĘ (HASŁO)' ?>
                                    <?php else: ?>
                                        <?= $missingPlayers > 0 ? 'DOŁĄCZ DO SKŁADU' : 'DOŁĄCZ NA ŁAWKĘ' ?>
                                    <?php endif; ?>
                                </span>
                            </button>
                        </form>
                        <a href="/locker-room?game=<?= $gameId ?>" class="details-locker-link is-secondary">
                            <span aria-hidden="true">👕</span>
                            <span>PODGLĄD SZATNI</span>
                        </a>
                    <?php endif; ?>
                    </div>

                    <button
                        type="button"
                        class="details-invite-copy-btn"
                        data-copy-invite="/game/<?= $gameId ?>"
                    >
                        <span aria-hidden="true">🔗</span>
                        <span>KOPIUJ LINK ZAPROSZENIA</span>
                    </button>
                </section>

                <?php if ($canManage): ?>
                    <section class="details-manage-card" aria-labelledby="details-manage-heading">
                        <h3 id="details-manage-heading" class="details-side-overline">
                            <?= $isModeratorAction ? 'MODERACJA REJONU' : 'ZARZĄDZANIE USTAWKĄ' ?>
                        </h3>
                        <p class="details-manage-note">
                            <?= $isModeratorAction
                                ? 'Jako moderator rejonu możesz usunąć fałszywą lub nieaktualną ustawkę.'
                                : 'Jako organizator tej zbiórki możesz ją odwołać i trwale usunąć.' ?>
                        </p>
                        <form
                            method="POST"
                            action="/game/<?= $gameId ?>/delete"
                            class="details-join-form"
                            onsubmit="return confirm('Czy na pewno chcesz trwale usunąć tę ustawkę?');"
                        >
                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="details-delete-btn">
                                <span aria-hidden="true">🗑️</span>
                                <span><?= $isModeratorAction ? 'USUŃ USTAWKĘ (MODERACJA)' : 'ODWOŁAJ I USUŃ USTAWKĘ' ?></span>
                            </button>
                        </form>
                    </section>
                <?php endif; ?>
            </aside>
        </div>
    </main>

    <?php require __DIR__ . '/components/nav.html.php'; ?>
    <script src="/js/theme.js" defer></script>
    <script src="/js/game-details.js?v=<?= (int) filemtime(dirname(__DIR__) . '/js/game-details.js') ?>" defer></script>
</body>
</html>
