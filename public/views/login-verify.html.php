<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) ($pageTitle ?? 'DoGrywka - Weryfikacja 2FA'), ENT_QUOTES, 'UTF-8') ?></title>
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
        </div>
    </header>

    <main class="auth-main-layout">
        <div class="auth-container">
            <section class="auth-hero-showcase">
                <div class="auth-season-tag">
                    <span class="season-dot" aria-hidden="true">•</span>
                    <span>OCHRONA KONTA // 2FA E-MAIL</span>
                </div>
                <h1 class="auth-hero-title">
                    DRUGI KROK.<br>
                    <span class="text-primary">BEZPIECZNA SZATNIA.</span><br>
                    WPISZ KOD.
                </h1>
                <p class="auth-hero-desc">
                    Wysłaliśmy jednorazowy 6-cyfrowy kod weryfikacyjny na adres <strong><?= htmlspecialchars((string) ($maskedEmail ?? '***'), ENT_QUOTES, 'UTF-8') ?></strong>. Kod wygasa po 10 minutach.
                </p>
            </section>

            <section class="auth-card-wrapper">
                <div class="auth-mobile-header">
                    <div class="auth-avatar-badge" aria-hidden="true">🔐</div>
                    <h2 class="auth-welcome-title">WERYFIKACJA 2FA</h2>
                    <p class="auth-welcome-subtitle">Kod wysłano na <?= htmlspecialchars((string) ($maskedEmail ?? '***'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>

                <div class="auth-card">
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

                    <?php if (empty($isLocked)): ?>
                        <form method="POST" action="/login/verify" class="auth-form" novalidate>
                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="verify">

                            <div class="form-group">
                                <label for="two-factor-code" class="form-label">6-CYFROWY KOD WERYFIKACYJNY</label>
                                <div class="input-wrapper">
                                    <span class="input-icon" aria-hidden="true">🔑</span>
                                    <input
                                        type="text"
                                        id="two-factor-code"
                                        name="code"
                                        class="form-input"
                                        inputmode="numeric"
                                        pattern="[0-9]{6}"
                                        maxlength="6"
                                        placeholder="np. 123456"
                                        required
                                        autofocus
                                        autocomplete="one-time-code"
                                        style="letter-spacing: 0.35em; font-weight: 800;"
                                    >
                                </div>
                            </div>

                            <button type="submit" class="btn-auth-submit">
                                <span>POTWIERDŹ I WEJDŹ DO BAZY</span>
                                <span class="btn-submit-icon" aria-hidden="true">→</span>
                            </button>
                        </form>

                        <div class="auth-divider">
                            <span>NIE DOTARŁ KOD?</span>
                        </div>

                        <div style="display:flex;gap:10px;flex-wrap:wrap;">
                            <form method="POST" action="/login/verify" style="flex:1;">
                                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="resend">
                                <button type="submit" class="btn-social" style="width:100%;">
                                    <span aria-hidden="true">↻</span>
                                    <span>WYŚLIJ NOWY KOD</span>
                                </button>
                            </form>

                            <form method="POST" action="/login/verify" style="flex:1;">
                                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="cancel">
                                <button type="submit" class="btn-social" style="width:100%;">
                                    <span aria-hidden="true">←</span>
                                    <span>ANULUJ</span>
                                </button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="auth-form">
                            <a href="/login" class="btn-auth-submit" style="text-decoration:none;">
                                <span>WRÓĆ DO LOGOWANIA</span>
                                <span class="btn-submit-icon" aria-hidden="true">→</span>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <script src="/js/theme.js?v=<?= (int) filemtime(dirname(__DIR__) . '/js/theme.js') ?>" defer></script>
</body>
</html>
