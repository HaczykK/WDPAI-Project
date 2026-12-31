<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) ($pageTitle ?? 'DoGrywka - Ustaw nowe hasło'), ENT_QUOTES, 'UTF-8') ?></title>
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
                    <span>SEZON #04 // NOWE HASŁO</span>
                </div>
                <h1 class="auth-hero-title">
                    NOWE HASŁO.<br>
                    <span class="text-primary">PEŁNE BEZPIECZEŃSTWO.</span><br>
                    WRACASZ DO GRY.
                </h1>
                <p class="auth-hero-desc">
                    Ustaw silne hasło (minimum 8 znaków, w tym mała litera, wielka litera oraz cyfra). Po zapisaniu link resetujący wygasa natychmiast.
                </p>
            </section>

            <section class="auth-card-wrapper">
                <div class="auth-mobile-header">
                    <div class="auth-avatar-badge" aria-hidden="true">🔐</div>
                    <h2 class="auth-welcome-title">NOWE HASŁO</h2>
                    <p class="auth-welcome-subtitle">Ustaw nowe hasło do swojego konta DoGrywka</p>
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
                    <?php endif; ?>

                    <?php if (!empty($isTokenValid)): ?>
                        <form method="POST" action="/reset-password" class="auth-form" novalidate>
                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="token" value="<?= htmlspecialchars((string) ($token ?? ''), ENT_QUOTES, 'UTF-8') ?>">

                            <div class="form-group">
                                <label for="reset-password-field" class="form-label">NOWE HASŁO</label>
                                <div class="input-wrapper">
                                    <span class="input-icon" aria-hidden="true">🔒</span>
                                    <input
                                        type="password"
                                        id="reset-password-field"
                                        name="password"
                                        class="form-input"
                                        placeholder="Min. 8 znaków (a-z, A-Z, 0-9)"
                                        minlength="8"
                                        maxlength="128"
                                        required
                                        autocomplete="new-password"
                                    >
                                    <button
                                        type="button"
                                        class="input-action-btn"
                                        data-toggle-password="reset-password-field"
                                        aria-label="Pokaż lub ukryj nowe hasło"
                                        aria-pressed="false"
                                        title="Pokaż / ukryj hasło"
                                    >
                                        <span aria-hidden="true">👁</span>
                                    </button>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="reset-password-confirm-field" class="form-label">POWTÓRZ NOWE HASŁO</label>
                                <div class="input-wrapper">
                                    <span class="input-icon" aria-hidden="true">🔒</span>
                                    <input
                                        type="password"
                                        id="reset-password-confirm-field"
                                        name="password_confirm"
                                        class="form-input"
                                        placeholder="Powtórz nowe hasło"
                                        minlength="8"
                                        maxlength="128"
                                        required
                                        autocomplete="new-password"
                                    >
                                    <button
                                        type="button"
                                        class="input-action-btn"
                                        data-toggle-password="reset-password-confirm-field"
                                        aria-label="Pokaż lub ukryj powtórzone hasło"
                                        aria-pressed="false"
                                        title="Pokaż / ukryj hasło"
                                    >
                                        <span aria-hidden="true">👁</span>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="btn-auth-submit">
                                <span>ZAPISZ NOWE HASŁO</span>
                                <span class="btn-submit-icon" aria-hidden="true">→</span>
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="auth-form">
                            <a href="/forgot-password" class="btn-auth-submit" style="text-decoration:none;">
                                <span>WYŚLIJ NOWY LINK RESETUJĄCY</span>
                                <span class="btn-submit-icon" aria-hidden="true">→</span>
                            </a>
                        </div>
                    <?php endif; ?>

                    <footer class="auth-card-footer">
                        <p>Chcesz wrócić do logowania? <a href="/login" class="auth-register-link">Zaloguj się</a>.</p>
                    </footer>
                </div>
            </section>
        </div>
    </main>

    <script src="/js/theme.js?v=<?= (int) filemtime(dirname(__DIR__) . '/js/theme.js') ?>" defer></script>
    <script src="/js/auth-login.js?v=<?= (int) filemtime(dirname(__DIR__) . '/js/auth-login.js') ?>" defer></script>
</body>
</html>
