<!doctype html>
<html lang="pl">
<?php $pageTitle ??= 'DoGrywka - Ustawienia'; require __DIR__ . '/components/head.html.php'; ?>
<body class="settings-body">
    <?php
        $playerData = $player ?? [];
        $nickname = (string) ($playerData['nickname'] ?? 'Kapi');
        $avatarPath = trim((string) ($playerData['avatarPath'] ?? ''));
        $email = (string) ($playerData['email'] ?? 'kapi@osiedle.pl');
        $rank = (string) ($playerData['rank'] ?? 'Kierownik Orlika');
        $level = (int) ($playerData['level'] ?? 24);
        $badge = (string) ($playerData['badge'] ?? 'V.I.P. ORLIK');
        $liveMatches = (int) ($playerData['liveMatches'] ?? 14);

        $settingsData = $settings ?? [];
        $notifyMatchAlarm = !empty($settingsData['notify_match_alarm']);
        $notifyBlikPings = !isset($settingsData['notify_blik_pings']) || !empty($settingsData['notify_blik_pings']);
        $searchRadius = (int) ($settingsData['search_radius'] ?? 3);
        $visibility = (string) ($settingsData['visibility'] ?? 'public');
        $blikNumber = (string) ($settingsData['blik_number'] ?? '');
        $twoFactorEnabled = !empty($settingsData['two_factor_enabled']);
    ?>

    <header class="app-header settings-top-header">
        <div class="header-top settings-header-top">
            <!-- Nagłówek mobilny: powrót + tytuł -->
            <div class="settings-mobile-title-wrap">
                <a href="/profile" class="settings-back-btn" aria-label="Wróć do profilu" title="Wróć do profilu">
                    <span aria-hidden="true">←</span>
                </a>
                <h1 class="settings-page-title">USTAWIENIA</h1>
            </div>

            <!-- Akcje prawej strony (mobile: ikona profilu; desktop: status live + skróty) -->
            <div class="header-actions settings-header-actions">
                <span class="settings-live-status">
                    <span class="live-status-dot" aria-hidden="true"></span>
                    <span>TWOJE ZAPISY: <?= $liveMatches ?></span>
                </span>
                <?php require __DIR__ . '/components/notifications-bell.html.php'; ?>
                <a href="/profile" class="settings-profile-btn" aria-label="Przejdź do profilu" title="Twój profil">
                    <span aria-hidden="true">👤</span>
                </a>
            </div>
        </div>
    </header>

    <main class="settings-layout">
        <!-- Komunikaty walidacji z backendu -->
        <?php require __DIR__ . '/components/flash-alerts.html.php'; ?>

        <!-- Karta podsumowania gracza na górze ustawień -->
        <section class="settings-profile-card" aria-label="Podsumowanie profilu">
            <span class="settings-vip-badge"><?= htmlspecialchars($badge, ENT_QUOTES, 'UTF-8') ?></span>

            <div class="settings-profile-main">
                <div class="settings-avatar-wrap">
                    <?php if ($avatarPath !== ''): ?>
                        <img
                            src="<?= htmlspecialchars($avatarPath, ENT_QUOTES, 'UTF-8') ?>"
                            alt="Zdjęcie profilowe gracza <?= htmlspecialchars($nickname, ENT_QUOTES, 'UTF-8') ?>"
                            class="avatar-img"
                        >
                    <?php else: ?>
                        <span class="settings-avatar-icon" aria-hidden="true">⚽</span>
                    <?php endif; ?>
                    <span class="settings-avatar-dot" aria-hidden="true">●</span>
                </div>
                <div class="settings-profile-meta">
                    <h2 class="settings-player-name"><?= htmlspecialchars(strtoupper($nickname), ENT_QUOTES, 'UTF-8') ?> (TY)</h2>
                    <p class="settings-player-email"><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="settings-player-rank">
                        <span class="rank-dot" aria-hidden="true">●</span>
                        <span><?= htmlspecialchars(strtoupper($rank), ENT_QUOTES, 'UTF-8') ?> // POZIOM <?= $level ?></span>
                    </p>
                </div>
            </div>

            <a href="/profile?edit=1#profile-edit-section" class="settings-edit-profile-link" aria-label="Edytuj profil gracza">
                <span aria-hidden="true">✏️</span>
                <span class="settings-edit-profile-text">EDYTUJ PROFIL</span>
            </a>
        </section>

        <form method="POST" action="/settings" class="settings-form" novalidate>
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <div class="settings-sections-grid">
                <!-- Sekcja 1: Powiadomienia -->
                <section class="settings-card settings-card-notifications" aria-labelledby="settings-notifications-title">
                    <header class="settings-card-header">
                        <h3 id="settings-notifications-title" class="settings-card-title">
                            <span class="settings-title-icon" aria-hidden="true">🔔</span>
                            <span>POWIADOMIENIA</span>
                        </h3>
                        <span class="settings-card-tag">DZWONEK &amp; E-MAIL</span>
                    </header>

                    <div class="settings-rows-list">
                        <div class="settings-row settings-toggle-row">
                            <label for="notify-match-alarm" class="settings-row-info">
                                <span class="settings-row-title">Alarm meczowy (2h przed startem)</span>
                                <span class="settings-row-desc">Automatyczny e-mail i powiadomienie w aplikacji przed nadchodzącą ustawką</span>
                            </label>
                            <label class="toggle-switch">
                                <input
                                    type="checkbox"
                                    id="notify-match-alarm"
                                    name="notify_match_alarm"
                                    value="1"
                                    class="toggle-input"
                                    <?= $notifyMatchAlarm ? 'checked' : '' ?>
                                >
                                <span class="toggle-slider" aria-hidden="true"></span>
                            </label>
                        </div>

                        <div class="settings-row settings-toggle-row">
                            <label for="notify-blik-pings" class="settings-row-info">
                                <span class="settings-row-title">Przypomnienia o zrzutkach BLIK</span>
                                <span class="settings-row-desc">Powiadomienie w dzwonku i na e-mail, gdy organizator przypomni o zaległej zrzutce</span>
                            </label>
                            <label class="toggle-switch">
                                <input
                                    type="checkbox"
                                    id="notify-blik-pings"
                                    name="notify_blik_pings"
                                    value="1"
                                    class="toggle-input"
                                    <?= $notifyBlikPings ? 'checked' : '' ?>
                                >
                                <span class="toggle-slider" aria-hidden="true"></span>
                            </label>
                        </div>
                    </div>
                </section>

                <!-- Sekcja 2: Radar i zasięg mapy -->
                <section class="settings-card settings-card-region" aria-labelledby="settings-region-title">
                    <header class="settings-card-header">
                        <h3 id="settings-region-title" class="settings-card-title">
                            <span class="settings-title-icon" aria-hidden="true">🧭</span>
                            <span>RADAR I ZASIĘG MAPY</span>
                        </h3>
                        <span class="settings-card-tag">MAPA REJONU</span>
                    </header>

                    <div class="settings-rows-list">
                        <div class="settings-row settings-range-row">
                            <div class="settings-range-header">
                                <label for="search-radius" class="settings-row-title">Promień wyszukiwania boisk</label>
                                <output id="radius-output" for="search-radius" class="settings-range-badge">DO <?= $searchRadius ?> KM</output>
                            </div>
                            <p class="settings-row-desc">Domyślny promień okręgu radaru na mapie w zakładce Rejon.</p>
                            <input
                                type="range"
                                id="search-radius"
                                name="search_radius"
                                class="settings-range-input"
                                min="1"
                                max="10"
                                step="1"
                                value="<?= $searchRadius ?>"
                            >
                            <div class="settings-range-scale" aria-hidden="true">
                                <span>1 km</span>
                                <span>5 km</span>
                                <span>10 km (Całe miasto)</span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Sekcja 3: Konto i bezpieczeństwo -->
                <section class="settings-card settings-card-security" aria-labelledby="settings-security-title">
                    <header class="settings-card-header">
                        <h3 id="settings-security-title" class="settings-card-title">
                            <span class="settings-title-icon" aria-hidden="true">🛡️</span>
                            <span>KONTO I BEZPIECZEŃSTWO</span>
                        </h3>
                        <span class="settings-card-tag">SZATNIA</span>
                    </header>

                    <div class="settings-rows-list">
                        <div class="settings-row settings-select-row">
                            <div class="settings-row-with-icon">
                                <span class="settings-row-icon" aria-hidden="true">👁</span>
                                <label for="settings-visibility" class="settings-row-info">
                                    <span class="settings-row-title">Widoczność w składach</span>
                                    <span class="settings-row-desc">Kto widzi Cię na liście wolnych graczy</span>
                                </label>
                            </div>
                            <select id="settings-visibility" name="visibility" class="settings-select">
                                <option value="public" <?= $visibility === 'public' ? 'selected' : '' ?>>PUBLICZNY</option>
                                <option value="squad" <?= $visibility === 'squad' ? 'selected' : '' ?>>TYLKO EKIPA</option>
                            </select>
                        </div>

                        <div class="settings-row settings-input-row">
                            <div class="settings-row-with-icon">
                                <span class="settings-row-icon settings-row-icon-primary" aria-hidden="true">💳</span>
                                <div class="settings-row-info">
                                    <label for="settings-blik" class="settings-row-title">Numer do zrzutek BLIK (opcjonalnie)</label>
                                    <input
                                        type="text"
                                        id="settings-blik"
                                        name="blik_number"
                                        class="settings-inline-input"
                                        placeholder="np. 504 123 987"
                                        value="<?= htmlspecialchars($blikNumber, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                </div>
                            </div>
                            <button type="button" class="settings-mini-btn" data-focus-target="settings-blik">EDYTUJ</button>
                        </div>

                        <div class="settings-row settings-toggle-row">
                            <div class="settings-row-with-icon">
                                <span class="settings-row-icon" aria-hidden="true">🔐</span>
                                <label for="settings-two-factor" class="settings-row-info">
                                    <span class="settings-row-title">Weryfikacja dwuetapowa (2FA e-mail)</span>
                                    <span class="settings-row-desc">Przy logowaniu wymagaj 6-cyfrowego kodu wysłanego na Twój adres e-mail</span>
                                </label>
                            </div>
                            <label class="toggle-switch">
                                <input
                                    type="checkbox"
                                    id="settings-two-factor"
                                    name="two_factor_enabled"
                                    value="1"
                                    class="toggle-input"
                                    <?= $twoFactorEnabled ? 'checked' : '' ?>
                                >
                                <span class="toggle-slider" aria-hidden="true"></span>
                            </label>
                        </div>
                    </div>
                </section>

                <!-- Prawa dolna kolumna (desktop): Zapis + wylogowanie + linki pomocnicze -->
                <div class="settings-actions-column">
                    <button type="submit" name="action" value="save" class="settings-save-btn">
                        <span aria-hidden="true">✔</span>
                        <span>ZAPISZ USTAWIENIA</span>
                    </button>

                    <div class="settings-legal-links">
                        <a href="/faq">Regulamin boiska</a>
                        <span aria-hidden="true">•</span>
                        <a href="/faq">Zasady fair-play</a>
                        <span aria-hidden="true">•</span>
                        <a href="/faq">Pomoc</a>
                    </div>

                    <button type="submit" form="logout-form" class="settings-logout-btn">
                        <span aria-hidden="true">↪</span>
                        <span class="logout-mobile-text">WYLOGUJ Z TEGO TELEFONU</span>
                        <span class="logout-desktop-text">WYLOGUJ Z TEGO KONTA</span>
                    </button>
                </div>
            </div>
        </form>
        <form id="logout-form" method="POST" action="/logout" hidden>
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </form>
    </main>

    <?php require __DIR__ . '/components/nav.html.php'; ?>
    <script src="/js/theme.js" defer></script>
    <script src="/js/settings.js?v=<?= (int) filemtime(dirname(__DIR__) . '/js/settings.js') ?>" defer></script>
</body>
</html>
