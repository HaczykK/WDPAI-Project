<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) ($pageTitle ?? 'DoGrywka - Odzyskiwanie hasła'), ENT_QUOTES, 'UTF-8') ?></title>
    <!-- Czcionki miejskie / markerowe dla nagłówków -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Permanent+Marker&display=swap" rel="stylesheet">
    <!-- Skrypt anty-FOUC zapobiegający mignięciu motywu -->
    <script>
        (function() {
            var saved = localStorage.getItem('theme');
            var theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    <link rel="stylesheet" href="/css/style.css?v=<?= (int) filemtime(dirname(__DIR__) . '/css/style.css') ?>">
</head>
<body class="auth-body">
    <header class="auth-top-bar">
        <a href="/login" class="auth-back-mobile" aria-label="Wróć do logowania" title="Wróć do logowania">
            <span aria-hidden="true">←</span>
        </a>

        <div class="auth-brand">
            <a href="/" class="auth-brand-logo">DOGRYWKA</a>
        </div>

        <div class="auth-top-actions">
            <button type="button" class="theme-toggle auth-theme-toggle" aria-label="Przełącz motyw" title="Przełącz motyw">
                <span class="theme-toggle-icon" aria-hidden="true">🌙</span>
            </button>
            <a href="/faq" class="auth-faq-link">POMOC / FAQ</a>
            <a href="/login" class="auth-btn-back">
                <span aria-hidden="true">←</span>
                <span>WRÓĆ DO LOGOWANIA</span>
            </a>
            <a href="/faq" class="auth-help-mobile" aria-label="Pomoc i FAQ" title="Pomoc i FAQ">
                <span aria-hidden="true">?</span>
            </a>
        </div>
    </header>

    <main class="auth-main-layout">
        <div class="auth-container">
            <section class="auth-hero-showcase">
                <div class="auth-season-tag">
                    <span class="season-dot" aria-hidden="true">•</span>
                    <span>SEZON #04 // DOSTĘP DO KONTA</span>
                </div>
                <h1 class="auth-hero-title">
                    ODZYSKAJ DOSTĘP.<br>
                    <span class="text-primary">WRÓĆ NA BOISKO.</span><br>
                    SKŁAD CZEKA.
                </h1>
                <p class="auth-hero-desc">
                    Podaj adres e-mail powiązany z Twoim kontem gracza, aby zresetować hasło i wrócić do aktywnych ustawek w Krakowie.
                </p>

                <div class="auth-promo-card">
                    <div class="promo-icon-badge" aria-hidden="true">🔑</div>
                    <div class="promo-content">
                        <div class="promo-header">
                            <span class="promo-badge-tag">BEZPIECZEŃSTWO</span>
                            <strong class="promo-title">SZYBKI RESET</strong>
                        </div>
                        <p class="promo-desc">Link resetujący wygasa automatycznie, a Twoje vlepki i aktywne zrzutki pozostają nienaruszone.</p>
                    </div>
                    <span class="promo-pill"><span aria-hidden="true">✔</span> BEZPIECZNE</span>
                </div>
            </section>

            <section class="auth-card-wrapper">
                <div class="auth-mobile-header">
                    <div class="auth-avatar-badge" aria-hidden="true">🔑</div>
                    <h2 class="auth-welcome-title">RESET HASŁA</h2>
                    <p class="auth-welcome-subtitle">Podaj e-mail przypisany do konta DoGrywka</p>
                </div>

                <div class="auth-card">
                    <div class="auth-tabs" role="tablist">
                        <a href="/login" class="auth-tab" role="tab" aria-selected="false">[ ZALOGUJ SIĘ ]</a>
                        <a href="/register" class="auth-tab" role="tab" aria-selected="false">[ ZAREJESTRUJ SIĘ ]</a>
                    </div>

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

                    <form method="POST" action="/forgot-password" class="auth-form" novalidate>
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="form-group">
                            <label for="forgot-email-field" class="form-label">ADRES E-MAIL</label>
                            <div class="input-wrapper">
                                <span class="input-icon" aria-hidden="true">✉</span>
                                <input
                                    type="email"
                                    id="forgot-email-field"
                                    name="email"
                                    class="form-input"
                                    placeholder="np. kapi@osiedle.pl"
                                    maxlength="254"
                                    value="<?= htmlspecialchars((string) ($oldInput['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                    autocomplete="email"
                                >
                            </div>
                        </div>

                        <button type="submit" class="btn-auth-submit">
                            <span>WYŚLIJ LINK RESETUJĄCY</span>
                            <span class="btn-submit-icon" aria-hidden="true">→</span>
                        </button>
                    </form>

                    <footer class="auth-card-footer">
                        <p>Pamiętasz już hasło? <a href="/login" class="auth-register-link">Wróć do logowania</a>.</p>
                    </footer>
                </div>
            </section>
        </div>
    </main>

    <script src="/js/theme.js?v=<?= (int) filemtime(dirname(__DIR__) . '/js/theme.js') ?>" defer></script>
</body>
</html>
