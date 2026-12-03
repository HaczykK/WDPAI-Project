<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) ($pageTitle ?? 'DoGrywka - Szczegóły gry'), ENT_QUOTES, 'UTF-8') ?></title>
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
<body class="game-details-body">
    <?php
        $gameData = $game ?? [];
        $gameId = (int) ($gameData['id'] ?? 1);
        $title = (string) ($gameData['title'] ?? 'Ustawka sportowa');
        $sport = (string) ($gameData['sport'] ?? 'Piłka nożna');
        $location = (string) ($gameData['location'] ?? 'Orlik');
        $date = (string) ($gameData['date'] ?? '2026-11-10');
        $time = (string) ($gameData['time'] ?? '18:00');
        $missingPlayers = (int) ($gameData['missingPlayers'] ?? 0);
        $description = (string) ($gameData['description'] ?? 'Brak opisu.');
    ?>

    <header class="app-header game-details-header">
        <div class="header-top">
            <div class="header-brand">
                <h1>DOGRYWKA</h1>
                <span class="header-subtitle">SZCZEGÓŁY USTAWKI #<?= $gameId ?></span>
            </div>
            <div class="header-actions">
                <a href="/home" class="details-back-btn" aria-label="Wróć do bazy">
                    <span aria-hidden="true">←</span>
                    <span>Wróć do bazy</span>
                </a>
            </div>
        </div>
    </header>

    <main class="game-details-layout">
        <article class="details-main-card">
            <header>
                <span><?= htmlspecialchars($sport, ENT_QUOTES, 'UTF-8') ?></span>
                <h2><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h2>
                <p>ID ustawki: #<?= $gameId ?></p>
            </header>

            <section>
                <h3>Szczegóły wydarzenia</h3>
                <dl>
                    <dt>Lokalizacja:</dt>
                    <dd><?= htmlspecialchars($location, ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt>Data i godzina:</dt>
                    <dd>
                        <time datetime="<?= htmlspecialchars($date . 'T' . $time, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?>, godz. <?= htmlspecialchars($time, ENT_QUOTES, 'UTF-8') ?>
                        </time>
                    </dd>

                    <dt>Brakujący gracze:</dt>
                    <dd><?= $missingPlayers ?></dd>
                </dl>
            </section>

            <section>
                <h3>Opis</h3>
                <p><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
            </section>
        </article>
    </main>

    <?php require __DIR__ . '/components/nav.html.php'; ?>
    <script src="/js/theme.js" defer></script>
</body>
</html>
