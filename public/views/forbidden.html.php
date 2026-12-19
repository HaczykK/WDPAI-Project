<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) ($pageTitle ?? 'DoGrywka - 403 Brak uprawnień'), ENT_QUOTES, 'UTF-8') ?></title>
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
<body class="not-found-body">
    <header class="auth-top-bar">
        <a href="/home" class="auth-back-mobile" aria-label="Wróć na stronę główną" title="Wróć do bazy">
            <span aria-hidden="true">←</span>
        </a>

        <div class="auth-brand">
            <a href="/home" class="auth-brand-logo">DOGRYWKA</a>
        </div>

        <div class="auth-top-actions">
            <button type="button" class="theme-toggle auth-theme-toggle" aria-label="Przełącz motyw" title="Przełącz motyw">
                <span class="theme-toggle-icon" aria-hidden="true">🌙</span>
            </button>
            <a href="/home" class="auth-btn-back">
                <span aria-hidden="true">←</span>
                <span>WRÓĆ DO BAZY</span>
            </a>
        </div>
    </header>

    <main class="not-found-main">
        <section class="not-found-card" aria-labelledby="forbidden-title">
            <div class="not-found-badge">
                <span class="season-dot" aria-hidden="true">•</span>
                <span>BŁĄD 403 // STREFA ORGANIZATORA</span>
            </div>

            <p class="not-found-code" aria-hidden="true">403</p>
            <h1 id="forbidden-title" class="not-found-title">Brak uprawnień do tej akcji</h1>
            <p class="not-found-description">
                <?= htmlspecialchars((string) ($message ?? 'Nie masz wymaganych uprawnień, aby wykonać tę operację.'), ENT_QUOTES, 'UTF-8') ?>
            </p>

            <div class="not-found-actions">
                <a href="/home" class="not-found-btn not-found-btn-primary">Wróć do Bazy</a>
                <a href="/locker-room" class="not-found-btn not-found-btn-secondary">Otwórz Szatnię</a>
            </div>
        </section>
    </main>

    <footer class="app-footer">
        <p class="footer-slogan">- Do gry albo do domu -</p>
        <p class="footer-copyright">&copy; <?= date('Y') ?> DoGrywka</p>
    </footer>

    <script src="/js/theme.js?v=<?= (int) filemtime(dirname(__DIR__) . '/js/theme.js') ?>" defer></script>
</body>
</html>
