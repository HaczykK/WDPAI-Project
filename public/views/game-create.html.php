<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) ($pageTitle ?? 'DoGrywka - Stwórz ustawkę'), ENT_QUOTES, 'UTF-8') ?></title>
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
<body class="game-create-body">
    <?php
        $playerData = $player ?? [];
        $nickname = (string) ($playerData['nickname'] ?? 'Kapi');
        $avatarPath = trim((string) ($playerData['avatarPath'] ?? ''));
        $level = (int) ($playerData['level'] ?? 7);
        $blikPhone = (string) ($playerData['blikPhone'] ?? '504 123 987');

        $sportList = $sports ?? [];
        $data = $formData ?? [];

        $visibility = (string) ($data['visibility'] ?? 'public');
        $selectedSport = (string) ($data['sport'] ?? 'football');
        $titleValue = (string) ($data['title'] ?? '');
        $locationValue = (string) ($data['location'] ?? '');
        $dateValue = (string) ($data['date'] ?? date('Y-m-d', strtotime('+1 day')));
        $timeValue = (string) ($data['time'] ?? '18:30');
        $durationValue = (int) ($data['duration'] ?? 90);
        $playersLimit = (int) ($data['players_limit'] ?? 10);
        $totalCost = (int) ($data['total_cost'] ?? 140);
        $descriptionValue = (string) ($data['description'] ?? '');
        $latValue = (float) ($data['latitude'] ?? 50.0649);
        $lngValue = (float) ($data['longitude'] ?? 19.9135);

        $perPerson = ($playersLimit > 0 && $totalCost > 0) ? (int) ceil($totalCost / $playersLimit) : 0;

        $selectedSportName = 'Piłka nożna';
        $selectedSportIcon = '⚽';
        foreach ($sportList as $sp) {
            if ($sp['key'] === $selectedSport) {
                $selectedSportName = (string) $sp['name'];
                $selectedSportIcon = (string) $sp['icon'];
                break;
            }
        }
    ?>

    <header class="app-header create-top-header">
        <div class="header-top create-header-top">
            <div class="create-mobile-bar">
                <a href="/home" class="create-back-btn" aria-label="Wróć do bazy" title="Wróć">
                    <span aria-hidden="true">←</span>
                </a>
                <span class="create-mobile-bar-title">DODAJ USTAWKĘ</span>
            </div>

            <div class="header-actions create-header-actions">
                <a href="/home" class="create-close-btn" aria-label="Zamknij kreator" title="Anuluj">
                    <span aria-hidden="true">✕</span>
                </a>
                <a href="/locker-room" class="header-btn create-desktop-only" aria-label="Szatnia i powiadomienia" title="Szatnia i powiadomienia">
                    <span class="dot-badge"></span>
                    <span>🔔</span>
                </a>
                <a href="/settings" class="header-btn create-desktop-only" aria-label="Ustawienia" title="Ustawienia">
                    <span>⚙️</span>
                </a>
                <a href="/profile" class="header-user-pill" aria-label="Twój profil">
                    <div class="header-user-meta">
                        <strong class="header-user-name"><?= htmlspecialchars($nickname, ENT_QUOTES, 'UTF-8') ?></strong>
                        <span class="header-user-level">POZIOM <?= $level ?></span>
                    </div>
                    <span class="header-user-avatar" aria-hidden="true">
                        <?php if ($avatarPath !== ''): ?>
                            <img src="<?= htmlspecialchars($avatarPath, ENT_QUOTES, 'UTF-8') ?>" alt="" class="avatar-img">
                        <?php else: ?>
                            👤
                        <?php endif; ?>
                    </span>
                </a>
            </div>
        </div>
    </header>

    <main class="create-layout">
        <!-- Nagłówek sekcji kreatora -->
        <section class="create-intro-row">
            <div class="create-intro-copy">
                <span class="create-kicker-pill">
                    <span class="kicker-dot" aria-hidden="true">●</span>
                    <span>TRYB SZYBKIEGO ROZPISU // KREATOR MECZU</span>
                </span>
                <h1 class="create-main-title">STWÓRZ NOWĄ USTAWKĘ</h1>
                <p class="create-main-subtitle">
                    Wypełnij skład, wklej lokalizację na mapie i rozlicz zrzutkę na rejonie. Szybko i konkretnie.
                </p>
            </div>

            <div class="create-organizer-chip">
                <span class="chip-overline">KAPITAN OGŁOSZENIA</span>
                <strong class="chip-value">
                    <span aria-hidden="true">🏅</span>
                    <span><?= htmlspecialchars(strtoupper($nickname), ENT_QUOTES, 'UTF-8') ?> (POZ. <?= $level ?>)</span>
                </strong>
            </div>
        </section>

        <!-- Komunikaty walidacji z backendu -->
        <?php if (!empty($errorMessage)): ?>
            <div class="auth-alert auth-alert-error" role="alert">
                <span class="alert-icon" aria-hidden="true">⚠️</span>
                <span class="alert-message"><?= htmlspecialchars((string) $errorMessage, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php elseif (!empty($successMessage)): ?>
            <div class="auth-alert auth-alert-success" role="status">
                <span class="alert-icon" aria-hidden="true">✔</span>
                <span class="alert-message"><?= htmlspecialchars((string) $successMessage, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <!-- Komunikat walidacji po stronie klienta -->
        <div id="create-client-alert" class="auth-alert auth-alert-error" role="alert" hidden>
            <span class="alert-icon" aria-hidden="true">⚠️</span>
            <span class="alert-message"></span>
        </div>

        <form method="POST" action="/game-create" id="game-create-form" class="create-form" novalidate>
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <div class="create-grid">
                <!-- Lewa kolumna: 4 kroki kreatora -->
                <div class="create-steps-column">
                    <!-- KROK 01: Dostępność szatni -->
                    <section class="create-step-card" aria-labelledby="step-01-heading">
                        <header class="create-step-header">
                            <h2 id="step-01-heading" class="create-step-title">
                                <span class="step-num">01</span>
                                <span>DOSTĘPNOŚĆ SZATNI</span>
                            </h2>
                            <span class="step-tag">TRYB WIDOCZNOŚCI</span>
                        </header>

                        <div class="create-visibility-grid">
                            <label class="visibility-option-card">
                                <input
                                    type="radio"
                                    name="visibility"
                                    value="public"
                                    class="option-radio-input"
                                    data-visibility-label="PUBLICZNA"
                                    <?= $visibility === 'public' ? 'checked' : '' ?>
                                >
                                <span class="option-card-surface">
                                    <span class="option-card-top">
                                        <span class="option-icon-box" aria-hidden="true">🌐</span>
                                        <span class="option-badge is-public">PUBLIC</span>
                                    </span>
                                    <strong class="option-title">GRA OTWARTA NA REJONIE</strong>
                                    <span class="option-desc">Każdy z okolicy widzi mecz na mapie w Rejonie i w Bazie. Zasada „kto pierwszy, ten gra”.</span>
                                </span>
                            </label>

                            <label class="visibility-option-card">
                                <input
                                    type="radio"
                                    name="visibility"
                                    value="private"
                                    class="option-radio-input"
                                    data-visibility-label="🔒 PRYWATNA (NA HASŁO)"
                                    <?= $visibility === 'private' ? 'checked' : '' ?>
                                >
                                <span class="option-card-surface">
                                    <span class="option-card-top">
                                        <span class="option-icon-box" aria-hidden="true">🔒</span>
                                        <span class="option-badge">ZAPROSZENIE</span>
                                    </span>
                                    <strong class="option-title">ZAMKNIĘTE LOBBY DLA EKIPY</strong>
                                    <span class="option-desc">Widoczne na mapie jako prywatne (zajęte boisko), ale dołączenie wymaga hasła od organizatora.</span>
                                </span>
                            </label>
                        </div>

                        <div
                            id="create-join-code-box"
                            class="create-private-code-box"
                            <?= $visibility === 'private' ? '' : 'hidden' ?>
                        >
                            <div class="create-private-code-header">
                                <label for="create-join-code" class="create-field-label">HASŁO / KOD DOSTĘPU DO LOBBY</label>
                                <span class="create-private-code-pill">🔒 WYMAGANE DLA PRYWATNEJ</span>
                            </div>
                            <div class="create-input-with-icon create-code-input-wrap">
                                <span class="create-input-icon" aria-hidden="true">🔑</span>
                                <input
                                    type="password"
                                    id="create-join-code"
                                    name="join_code"
                                    class="create-input-inner"
                                    minlength="4"
                                    maxlength="32"
                                    autocomplete="new-password"
                                    placeholder="np. EKIPA2026 (4–32 znaki)"
                                    <?= $visibility === 'private' ? 'required' : '' ?>
                                    aria-describedby="create-join-code-hint create-join-code-error"
                                >
                                <button
                                    type="button"
                                    class="create-code-toggle-btn"
                                    data-toggle-join-code
                                    aria-label="Pokaż lub ukryj hasło do lobby"
                                    aria-pressed="false"
                                    title="Pokaż / ukryj hasło"
                                >
                                    <span aria-hidden="true">👁</span>
                                </button>
                            </div>
                            <p id="create-join-code-hint" class="create-private-code-hint">
                                Hasło zapisujemy wyłącznie w postaci bezpiecznego hasha. Podaj je znajomym razem z linkiem do ustawki.
                            </p>
                            <p id="create-join-code-error" class="field-error" role="alert" hidden></p>
                        </div>
                    </section>

                    <!-- KROK 02: Dyscyplina sportowa -->
                    <section class="create-step-card" aria-labelledby="step-02-heading">
                        <header class="create-step-header">
                            <h2 id="step-02-heading" class="create-step-title">
                                <span class="step-num">02</span>
                                <span>DYSCYPLINA SPORTOWA</span>
                            </h2>
                            <span class="step-tag">WYBIERZ JEDNĄ KATEGORIĘ</span>
                        </header>

                        <div class="create-sports-grid">
                            <?php foreach ($sportList as $sportItem): ?>
                                <label class="sport-option-card">
                                    <input
                                        type="radio"
                                        name="sport"
                                        value="<?= htmlspecialchars((string) $sportItem['key'], ENT_QUOTES, 'UTF-8') ?>"
                                        class="option-radio-input"
                                        data-sport-name="<?= htmlspecialchars((string) $sportItem['name'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-sport-icon="<?= htmlspecialchars((string) $sportItem['icon'], ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $selectedSport === $sportItem['key'] ? 'checked' : '' ?>
                                    >
                                    <span class="sport-card-surface">
                                        <span class="sport-card-top">
                                            <span class="sport-card-icon" aria-hidden="true"><?= htmlspecialchars((string) $sportItem['icon'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="sport-card-tag"><?= htmlspecialchars((string) $sportItem['tag'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </span>
                                        <strong class="sport-card-name"><?= htmlspecialchars((string) $sportItem['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <span class="sport-card-sub"><?= htmlspecialchars((string) $sportItem['sub'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <!-- KROK 03: Miejscówka, czas i mini-mapka -->
                    <section class="create-step-card" aria-labelledby="step-03-heading">
                        <header class="create-step-header">
                            <h2 id="step-03-heading" class="create-step-title">
                                <span class="step-num">03</span>
                                <span>MIEJSCÓWKA I CZAS GRY</span>
                            </h2>
                            <span class="step-tag">LOKALIZACJA LIVE</span>
                        </header>

                        <div class="create-fields-stack">
                            <div class="create-field-group">
                                <label for="create-title" class="create-field-label">TYTUŁ USTAWKI (OPCJONALNIE)</label>
                                <input
                                    type="text"
                                    id="create-title"
                                    name="title"
                                    class="create-input"
                                    maxlength="120"
                                    placeholder="np. Wieczorne 6v6 na Orliku lub Planszówki przy herbacie"
                                    value="<?= htmlspecialchars($titleValue, ENT_QUOTES, 'UTF-8') ?>"
                                    aria-describedby="create-title-error"
                                >
                                <p id="create-title-error" class="field-error" role="alert" hidden></p>
                            </div>

                            <div class="create-field-group">
                                <label for="create-location" class="create-field-label">NAZWA BOISKA LUB DOKŁADNY ADRES</label>
                                <div class="create-location-row">
                                    <div class="create-input-with-icon">
                                        <span class="create-input-icon" aria-hidden="true">📍</span>
                                        <input
                                            type="text"
                                            id="create-location"
                                            name="location"
                                            class="create-input-inner"
                                            placeholder="np. Orlik przy ul. Reymonta 22, Kraków"
                                            value="<?= htmlspecialchars($locationValue, ENT_QUOTES, 'UTF-8') ?>"
                                            required
                                            aria-describedby="create-location-error"
                                        >
                                    </div>
                                    <button type="button" id="create-geocode-btn" class="create-find-pin-btn">
                                        <span aria-hidden="true">🔍</span>
                                        <span>ZNAJDŹ NA MAPIE</span>
                                    </button>
                                </div>
                                <p id="create-location-error" class="field-error" role="alert" hidden></p>
                            </div>

                            <div class="create-datetime-grid">
                                <div class="create-field-group">
                                    <label for="create-date" class="create-field-label">DATA SPOTKANIA</label>
                                    <input
                                        type="date"
                                        id="create-date"
                                        name="date"
                                        class="create-input"
                                        value="<?= htmlspecialchars($dateValue, ENT_QUOTES, 'UTF-8') ?>"
                                        required
                                        aria-describedby="create-date-error"
                                    >
                                    <p id="create-date-error" class="field-error" role="alert" hidden></p>
                                </div>

                                <div class="create-field-group">
                                    <label for="create-time" class="create-field-label">GODZINA STARTU</label>
                                    <input
                                        type="time"
                                        id="create-time"
                                        name="time"
                                        class="create-input"
                                        value="<?= htmlspecialchars($timeValue, ENT_QUOTES, 'UTF-8') ?>"
                                        required
                                        aria-describedby="create-time-error"
                                    >
                                    <p id="create-time-error" class="field-error" role="alert" hidden></p>
                                </div>

                                <div class="create-field-group">
                                    <label for="create-duration" class="create-field-label">CZAS GRY</label>
                                    <select id="create-duration" name="duration" class="create-select" aria-describedby="create-duration-error">
                                        <option value="60" <?= $durationValue === 60 ? 'selected' : '' ?>>60 minut</option>
                                        <option value="90" <?= $durationValue === 90 ? 'selected' : '' ?>>90 minut (Standard)</option>
                                        <option value="120" <?= $durationValue === 120 ? 'selected' : '' ?>>120 minut</option>
                                    </select>
                                    <p id="create-duration-error" class="field-error" role="alert" hidden></p>
                                </div>
                            </div>

                            <!-- Podgląd i korekta pinezki na mini-mapce -->
                            <div class="create-minimap-box">
                                <div
                                    id="create-map"
                                    class="create-minimap-canvas"
                                    data-lat="<?= htmlspecialchars((string) $latValue, ENT_QUOTES, 'UTF-8') ?>"
                                    data-lng="<?= htmlspecialchars((string) $lngValue, ENT_QUOTES, 'UTF-8') ?>"
                                >
                                    <p class="create-minimap-fallback">Podgląd mapy lokalizacji (kliknij na boisko w kolejnym kroku JS)...</p>
                                </div>
                                <input type="hidden" id="create-lat" name="latitude" value="<?= htmlspecialchars((string) $latValue, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" id="create-lng" name="longitude" value="<?= htmlspecialchars((string) $lngValue, ENT_QUOTES, 'UTF-8') ?>">
                                <div class="create-minimap-footer">
                                    <span id="create-map-status">Kliknij na mapie, aby ustawić dokładną pinezkę boiska</span>
                                    <span class="create-coords-badge" id="create-coords-display">
                                        <?= number_format($latValue, 4, '.', '') ?>, <?= number_format($lngValue, 4, '.', '') ?>
                                    </span>
                                </div>
                                <p id="create-coords-error" class="field-error" role="alert" hidden></p>
                            </div>
                        </div>
                    </section>

                    <!-- KROK 04: Skład + zrzutka finansowa + opis -->
                    <section class="create-step-card" aria-labelledby="step-04-heading">
                        <header class="create-step-header">
                            <h2 id="step-04-heading" class="create-step-title">
                                <span class="step-num">04</span>
                                <span>SKŁAD + ZRZUTKA FINANSOWA</span>
                            </h2>
                            <span class="step-tag">AUTO-KALKULATOR</span>
                        </header>

                        <div class="create-finance-grid">
                            <div class="create-finance-inputs">
                                <div class="create-stepper-box">
                                    <label for="create-players-limit" class="create-field-label">LIMIT GRACZY W SKŁADZIE (W TYM TY)</label>
                                    <div class="stepper-controls">
                                        <button type="button" class="stepper-btn" data-stepper="minus" aria-label="Zmniejsz limit graczy">−</button>
                                        <div class="stepper-value-wrap">
                                            <input
                                                type="number"
                                                id="create-players-limit"
                                                name="players_limit"
                                                class="stepper-input"
                                                min="2"
                                                max="40"
                                                value="<?= $playersLimit ?>"
                                                required
                                                aria-describedby="create-players-limit-error"
                                            >
                                            <span class="stepper-unit">OSÓB ŁĄCZNIE</span>
                                        </div>
                                        <button type="button" class="stepper-btn" data-stepper="plus" aria-label="Zwiększ limit graczy">+</button>
                                    </div>
                                    <p id="create-players-limit-error" class="field-error" role="alert" hidden></p>
                                </div>

                                <div class="create-cost-box">
                                    <label for="create-total-cost" class="create-field-label">KOSZT WYNAJĘCIA OBIEKTU (PLN)</label>
                                    <div class="cost-input-row">
                                        <input
                                            type="number"
                                            id="create-total-cost"
                                            name="total_cost"
                                            class="cost-input"
                                            min="0"
                                            max="5000"
                                            step="1"
                                            value="<?= $totalCost ?>"
                                            required
                                            aria-describedby="create-total-cost-error"
                                        >
                                        <span class="cost-currency">PLN</span>
                                    </div>
                                    <span class="cost-hint">Wpisz 0 PLN, jeśli boisko jest całkowicie bezpłatne.</span>
                                    <p id="create-total-cost-error" class="field-error" role="alert" hidden></p>
                                </div>
                            </div>

                            <div class="create-calculator-panel">
                                <div class="calculator-top-row">
                                    <span class="create-field-label">ZRZUTKA NA GŁOWĘ</span>
                                    <span class="calculator-badge">AUTO-KALKULATOR</span>
                                </div>
                                <strong class="calculator-result" id="create-cost-per-person">
                                    <?= $perPerson > 0 ? $perPerson . ' PLN / OS.' : '0 PLN (FREE)' ?>
                                </strong>
                                <p class="calculator-desc">
                                    Aplikacja wyśle informację o ustalonej kwocie każdemu, kto dołączy do składu.
                                </p>

                                <div class="create-blik-preview">
                                    <span class="blik-preview-label">DANE DO ZRZUTKI BLIK ORGANIZATORA</span>
                                    <div class="blik-preview-row">
                                        <span>Organizator: <strong><?= htmlspecialchars($nickname, ENT_QUOTES, 'UTF-8') ?> (TY)</strong></span>
                                        <strong class="blik-preview-phone"><?= htmlspecialchars($blikPhone, ENT_QUOTES, 'UTF-8') ?></strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="create-field-group create-description-group">
                            <label for="create-description" class="create-field-label">OPIS I WYMAGANIA SPRZĘTOWE (OPCJONALNIE)</label>
                            <textarea
                                id="create-description"
                                name="description"
                                class="create-textarea"
                                rows="3"
                                placeholder="np. Mamy piłkę i znaczniki, zabierz turfy albo dwie koszulki (jasną i ciemną)..."
                            ><?= htmlspecialchars($descriptionValue, ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                    </section>
                </div>

                <!-- Prawa kolumna: Szkic rozpisu + przycisk wysłania -->
                <aside class="create-summary-column">
                    <section class="create-summary-card" aria-labelledby="create-summary-heading">
                        <span class="summary-ribbon">SZKIC ROZPISU</span>
                        <h2 id="create-summary-heading" class="summary-card-title">
                            <span aria-hidden="true">🏳️</span>
                            <span>KARTA MECZU</span>
                        </h2>

                        <dl class="summary-list">
                            <div class="summary-item">
                                <dt>DYSCYPLINA</dt>
                                <dd id="summary-sport">
                                    <span aria-hidden="true"><?= htmlspecialchars($selectedSportIcon, ENT_QUOTES, 'UTF-8') ?></span>
                                    <span><?= htmlspecialchars($selectedSportName, ENT_QUOTES, 'UTF-8') ?></span>
                                </dd>
                            </div>
                            <div class="summary-item">
                                <dt>MIEJSCÓWKA I ROZKŁAD</dt>
                                <dd>
                                    <strong id="summary-location"><?= htmlspecialchars($locationValue, ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="summary-sub" id="summary-datetime">
                                        <?= htmlspecialchars($dateValue, ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars($timeValue, ENT_QUOTES, 'UTF-8') ?> • <?= $durationValue ?> min
                                    </span>
                                </dd>
                            </div>
                            <div class="summary-two-cols">
                                <div class="summary-item">
                                    <dt>LIMIT GRACZY</dt>
                                    <dd id="summary-players"><?= $playersLimit ?> OSÓB</dd>
                                </div>
                                <div class="summary-item">
                                    <dt>ZRZUTKA</dt>
                                    <dd class="is-accent" id="summary-cost"><?= $perPerson > 0 ? $perPerson . ' PLN / OS.' : 'FREE (0 PLN)' ?></dd>
                                </div>
                            </div>
                            <div class="summary-item summary-status-row">
                                <dt>STATUS SZATNI</dt>
                                <dd class="<?= $visibility === 'public' ? 'is-public' : 'is-private' ?>" id="summary-visibility"><?= $visibility === 'public' ? 'PUBLICZNA' : '🔒 PRYWATNA (NA HASŁO)' ?></dd>
                            </div>
                        </dl>

                        <button type="submit" class="create-submit-btn">
                            <span aria-hidden="true">⚡</span>
                            <span>ODPAL USTAWKĘ NA REJONIE</span>
                        </button>
                        <p class="create-submit-note">Po zapisaniu ustawka trafi na tablicę i mapę rejonu.</p>
                    </section>

                    <article class="create-rules-card">
                        <h3 class="create-rules-title">
                            <span aria-hidden="true">🛡️</span>
                            <span>KODEKS REJONU</span>
                        </h3>
                        <p class="create-rules-desc">
                            Nie odwołuj meczu na mniej niż 2h przed startem. Szanuj ekipę i stan osiedlowych boisk oraz bramek.
                        </p>
                    </article>
                </aside>
            </div>
        </form>
    </main>

    <?php require __DIR__ . '/components/nav.html.php'; ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin="" defer></script>
    <script src="/js/theme.js" defer></script>
    <script src="/js/game-create.js?v=<?= (int) filemtime(dirname(__DIR__) . '/js/game-create.js') ?>" defer></script>
    <script src="/js/game-create-map.js?v=<?= (int) filemtime(dirname(__DIR__) . '/js/game-create-map.js') ?>" defer></script>
</body>
</html>
