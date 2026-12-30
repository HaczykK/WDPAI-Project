<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) ($pageTitle ?? 'DoGrywka - Zarejestruj się'), ENT_QUOTES, 'UTF-8') ?></title>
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
    <!-- Pasek nawigacyjny na ekranie rejestracji -->
    <header class="auth-top-bar">
        <a href="/home" class="auth-back-mobile" aria-label="Wróć na stronę główną" title="Wróć do bazy">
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
            <a href="/home" class="auth-btn-back">
                <span aria-hidden="true">←</span>
                <span>WRÓĆ DO BAZY</span>
            </a>
            <a href="/faq" class="auth-help-mobile" aria-label="Pomoc i FAQ" title="Pomoc i FAQ">
                <span aria-hidden="true">?</span>
            </a>
        </div>
    </header>

    <main class="auth-main-layout">
        <div class="auth-container">
            <!-- Kolumna lewa (Hero / Slogan - desktop) -->
            <section class="auth-hero-showcase">
                <div class="auth-season-tag">
                    <span class="season-dot" aria-hidden="true">•</span>
                    <span>SEZON #04 // REZERWACJE I ROZGRYWKI</span>
                </div>
                <h1 class="auth-hero-title">
                    ZBIERZ SKŁAD.<br>
                    <span class="text-primary">REZERWUJ BOISKA.</span><br>
                    GRAJ O PUNKTY.
                </h1>
                <p class="auth-hero-desc">
                    Szybkie rezerwacje orlików, zrzutki na oświetlenie i osiedlowe mecze w jednym miejscu.
                </p>

                <div class="auth-promo-card">
                    <div class="promo-icon-badge" aria-hidden="true">✪</div>
                    <div class="promo-content">
                        <div class="promo-header">
                            <span class="promo-badge-tag">VLEPKA #01</span>
                            <strong class="promo-title">STAŁY BYWALEC</strong>
                        </div>
                        <p class="promo-desc">Unikalna odznaka startowa przyznawana automatycznie do Twojego profilu po dołączeniu.</p>
                    </div>
                    <span class="promo-pill"><span aria-hidden="true">✔</span> FREE DROP</span>
                </div>
            </section>

            <!-- Kolumna prawa (Karta formularza rejestracji) -->
            <section class="auth-card-wrapper">
                <!-- Nagłówek powitalny (widok mobilny) -->
                <div class="auth-mobile-header">
                    <div class="auth-avatar-badge" aria-hidden="true">🏀</div>
                    <h2 class="auth-welcome-title">DOŁĄCZ DO GRY</h2>
                    <p class="auth-welcome-subtitle">Załóż konto i zgarnij powitalną vlepkę</p>
                </div>

                <!-- Karta formularza -->
                <div class="auth-card">
                    <!-- Przełącznik trybu logowanie / rejestracja -->
                    <div class="auth-tabs" role="tablist">
                        <a href="/login" class="auth-tab" role="tab" aria-selected="false">[ ZALOGUJ SIĘ ]</a>
                        <a href="/register" class="auth-tab active" role="tab" aria-selected="true">[ ZAREJESTRUJ SIĘ ]</a>
                    </div>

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
                    <div id="register-client-alert" class="auth-alert auth-alert-error" role="alert" hidden>
                        <span class="alert-icon" aria-hidden="true">⚠️</span>
                        <span class="alert-message"></span>
                    </div>

                    <form method="POST" action="/register" id="register-form" class="auth-form" novalidate>
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <!-- Pole: Nick / Login -->
                        <div class="form-group">
                            <label for="register-nickname" class="form-label">NICK / LOGIN</label>
                            <div class="input-wrapper">
                                <span class="input-icon" aria-hidden="true">👤</span>
                                <input
                                    type="text"
                                    id="register-nickname"
                                    name="nickname"
                                    class="form-input"
                                    placeholder="np. kamil_orlik"
                                    minlength="3"
                                    maxlength="30"
                                    value="<?= htmlspecialchars((string) ($oldInput['nickname'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                    autocomplete="username"
                                    aria-describedby="register-nickname-error"
                                >
                            </div>
                            <p id="register-nickname-error" class="field-error" role="alert" hidden></p>
                        </div>

                        <!-- Pole: Adres e-mail -->
                        <div class="form-group">
                            <label for="register-email" class="form-label">ADRES E-MAIL</label>
                            <div class="input-wrapper">
                                <span class="input-icon" aria-hidden="true">✉</span>
                                <input
                                    type="email"
                                    id="register-email"
                                    name="email"
                                    class="form-input"
                                    placeholder="np. kamil@blok.pl"
                                    maxlength="254"
                                    value="<?= htmlspecialchars((string) ($oldInput['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                    autocomplete="email"
                                    aria-describedby="register-email-error"
                                >
                            </div>
                            <p id="register-email-error" class="field-error" role="alert" hidden></p>
                        </div>

                        <!-- Pole: Hasło -->
                        <div class="form-group">
                            <label for="register-password" class="form-label">HASŁO</label>
                            <div class="input-wrapper">
                                <span class="input-icon" aria-hidden="true">🔒</span>
                                <input
                                    type="password"
                                    id="register-password"
                                    name="password"
                                    class="form-input"
                                    placeholder="Min. 8 znaków (a-z, A-Z, 0-9)"
                                    minlength="8"
                                    maxlength="128"
                                    required
                                    autocomplete="new-password"
                                    aria-describedby="register-password-strength-label register-password-error"
                                >
                                <button
                                    type="button"
                                    class="input-action-btn"
                                    data-toggle-password="register-password"
                                    aria-label="Pokaż lub ukryj hasło"
                                    aria-pressed="false"
                                    title="Pokaż / ukryj hasło"
                                >
                                    <span aria-hidden="true">👁</span>
                                </button>
                            </div>
                            <div id="register-password-strength" class="password-strength" hidden>
                                <div class="password-strength-track" aria-hidden="true">
                                    <div id="register-password-strength-fill" class="password-strength-fill"></div>
                                </div>
                                <span id="register-password-strength-label" class="password-strength-label" aria-live="polite"></span>
                            </div>
                            <p id="register-password-error" class="field-error" role="alert" hidden></p>
                        </div>

                        <!-- Pole: Powtórz hasło -->
                        <div class="form-group">
                            <label for="register-password-confirm" class="form-label">POWTÓRZ HASŁO</label>
                            <div class="input-wrapper">
                                <span class="input-icon" aria-hidden="true">🔒</span>
                                <input
                                    type="password"
                                    id="register-password-confirm"
                                    name="password_confirm"
                                    class="form-input"
                                    placeholder="Powtórz hasło"
                                    minlength="8"
                                    maxlength="128"
                                    required
                                    autocomplete="new-password"
                                    aria-describedby="register-password-confirm-error"
                                >
                                <button
                                    type="button"
                                    class="input-action-btn"
                                    data-toggle-password="register-password-confirm"
                                    aria-label="Pokaż lub ukryj powtórzone hasło"
                                    aria-pressed="false"
                                    title="Pokaż / ukryj hasło"
                                >
                                    <span aria-hidden="true">👁</span>
                                </button>
                            </div>
                            <p id="register-password-confirm-error" class="field-error" role="alert" hidden></p>
                        </div>

                        <!-- Opcje: Akceptacja zasad -->
                        <div class="form-options-row">
                            <label class="form-checkbox-label">
                                <input
                                    type="checkbox"
                                    id="register-accept-terms"
                                    name="accept_terms"
                                    value="1"
                                    class="form-checkbox"
                                    required
                                    aria-describedby="register-terms-error"
                                >
                                <span>Akceptuję zasady rejonu i regulamin</span>
                            </label>
                        </div>
                        <p id="register-terms-error" class="field-error" role="alert" hidden></p>

                        <!-- Przycisk zatwierdzenia formularza -->
                        <button type="submit" class="btn-auth-submit">
                            <span>ZAŁÓŻ KONTO</span>
                            <span class="btn-submit-icon" aria-hidden="true">→</span>
                        </button>
                    </form>

                    <!-- Rozdzielacz metod rejestracji -->
                    <div class="auth-divider">
                        <span>LUB ZAREJESTRUJ SIĘ PRZEZ</span>
                    </div>

                    <!-- Rejestracja przez serwisy zewnętrzne -->
                    <div class="auth-social-actions">
                        <button type="button" class="btn-social">
                            <span class="social-icon" aria-hidden="true">G</span>
                            <span>GOOGLE</span>
                        </button>
                        <button type="button" class="btn-social">
                            <span class="social-icon" aria-hidden="true"></span>
                            <span>APPLE</span>
                        </button>
                    </div>

                    <!-- Informacja o logowaniu pod formularzem -->
                    <footer class="auth-card-footer">
                        <p>Masz już konto? <a href="/login" class="auth-register-link">Zaloguj się</a> i wróć na boisko.</p>
                    </footer>
                </div>

                <!-- Karta promocyjna dla nowych graczy (mobilna) -->
                <div class="auth-mobile-promo">
                    <div class="promo-icon-badge" aria-hidden="true">✔</div>
                    <div class="promo-text-wrap">
                        <div class="promo-header-row">
                            <strong>Startujesz w DoGrywce?</strong>
                            <span class="promo-tag-pill">Vlepka #01</span>
                        </div>
                        <p>Odbierz powitalną vlepkę gracza po założeniu konta.</p>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Skrypty obsługujące motyw i dynamiczną walidację rejestracji -->
    <script src="/js/theme.js" defer></script>
    <script src="/js/auth-register.js?v=<?= (int) filemtime(dirname(__DIR__) . '/js/auth-register.js') ?>" defer></script>
</body>
</html>
