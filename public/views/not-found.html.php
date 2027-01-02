<!doctype html>
<html lang="pl">
<?php $pageTitle ??= 'DoGrywka - 404'; require __DIR__ . '/components/head.html.php'; ?>
<body class="not-found-body">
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
            <a href="/home" class="auth-btn-back">
                <span aria-hidden="true">←</span>
                <span>WRÓĆ DO BAZY</span>
            </a>
        </div>
    </header>

    <main class="not-found-main">
        <section class="not-found-card" aria-labelledby="not-found-title">
            <div class="not-found-badge">
                <span class="season-dot" aria-hidden="true">•</span>
                <span>BŁĄD 404 // POZA BOISKIEM</span>
            </div>

            <p class="not-found-code" aria-hidden="true">404</p>
            <h1 id="not-found-title" class="not-found-title">Ta piłka wyleciała poza boisko</h1>
            <p class="not-found-description">
                Szukana strona lub ustawka nie istnieje albo adres został wpisany z błędem. Wróć do bazy lub sprawdź aktywne spoty w rejonie.
            </p>

            <div class="not-found-actions">
                <a href="/home" class="not-found-btn not-found-btn-primary">Wróć do Bazy</a>
                <a href="/region" class="not-found-btn not-found-btn-secondary">Mapa Rejonu</a>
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
