<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) ($pageTitle ?? 'DoGrywka - Rejon'), ENT_QUOTES, 'UTF-8') ?></title>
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
<body class="region-body">
    <?php
        $meta = $regionMeta ?? [];
        $sector = (string) ($meta['sector'] ?? 'Rejon 04');
        $city = (string) ($meta['city'] ?? 'Warszawa, Praga-Północ');
        $spotsList = $mapSpots ?? [];
    ?>

    <header class="app-header region-top-header">
        <div class="header-top">
            <div class="header-brand">
                <h1>DOGRYWKA</h1>
                <span class="header-subtitle"><?= htmlspecialchars($city, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="header-actions">
                <a href="/settings" class="header-btn" aria-label="Ustawienia" title="Ustawienia">
                    <span>⚙️</span>
                </a>
            </div>
        </div>
    </header>

    <main class="region-layout">
        <section class="region-placeholder-card">
            <h2><?= htmlspecialchars($sector, ENT_QUOTES, 'UTF-8') ?> — aktywne spoty (<?= count($spotsList) ?>)</h2>
            <p>Bazowy widok podłączony pod trasę /region.</p>
        </section>
    </main>

    <?php require __DIR__ . '/components/nav.html.php'; ?>
    <script src="/js/theme.js" defer></script>
</body>
</html>
