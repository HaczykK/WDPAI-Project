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
    <link rel="stylesheet" href="/css/style.css?v=<?= (int) filemtime(dirname(__DIR__) . '/css/style.css') ?>">
</head>
<body class="game-create-body">
    <?php
        $playerData = $player ?? [];
        $nickname = (string) ($playerData['nickname'] ?? 'Kapi');
        $level = (int) ($playerData['level'] ?? 7);
        $data = $formData ?? [];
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
                <button type="button" class="header-btn create-desktop-only" aria-label="Powiadomienia">
                    <span class="dot-badge"></span>
                    <span>🔔</span>
                </button>
                <a href="/settings" class="header-btn create-desktop-only" aria-label="Ustawienia" title="Ustawienia">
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

    <main class="create-layout">
        <section class="create-placeholder-card">
            <h1>STWÓRZ NOWĄ USTAWKĘ</h1>
            <p>Wybrana lokalizacja: <?= htmlspecialchars((string) ($data['location'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
        </section>
    </main>

    <?php require __DIR__ . '/components/nav.html.php'; ?>
    <script src="/js/theme.js" defer></script>
</body>
</html>
