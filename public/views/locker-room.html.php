<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) ($pageTitle ?? 'DoGrywka - Szatnia'), ENT_QUOTES, 'UTF-8') ?></title>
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
<body class="locker-body">
    <?php
        $playerData = $player ?? [];
        $nickname = (string) ($playerData['nickname'] ?? 'Kapi');
        $level = (int) ($playerData['level'] ?? 7);
        $sector = (string) ($playerData['sector'] ?? 'WARSZAWA // SEKTOR 04');
        $gamesList = $userGames ?? [];
        $game = $activeGame ?? [];
        $activeGameId = (int) ($game['id'] ?? 48);
    ?>

    <header class="app-header locker-top-header">
        <div class="header-top">
            <div class="header-brand">
                <h1>DOGRYWKA</h1>
                <span class="header-subtitle locker-subtitle">SZATNIA // SKŁAD I SKŁADKI</span>
            </div>
            <div class="locker-sector-pill">
                <span aria-hidden="true">📍</span>
                <span><?= htmlspecialchars($sector, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="header-actions">
                <button type="button" class="header-btn" aria-label="Powiadomienia">
                    <span class="dot-badge"></span>
                    <span>🔔</span>
                </button>
                <a href="/settings" class="header-btn" aria-label="Ustawienia konta" title="Ustawienia">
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

    <main class="locker-layout">
        <!-- Przełącznik między szatniami różnych zapisanych ustawek -->
        <?php if (count($gamesList) > 1): ?>
            <nav class="locker-switcher" aria-label="Twoje zapisane ustawki">
                <span class="locker-switcher-label">TWOJE SZATNIE (<?= count($gamesList) ?>):</span>
                <div class="locker-switcher-tabs">
                    <?php foreach ($gamesList as $item): ?>
                        <?php $isCurrent = (int) $item['id'] === $activeGameId; ?>
                        <a
                            href="/locker-room?game=<?= (int) $item['id'] ?>"
                            class="locker-switch-tab<?= $isCurrent ? ' active' : '' ?>"
                            <?= $isCurrent ? 'aria-current="page"' : '' ?>
                        >
                            <?= htmlspecialchars((string) $item['shortLabel'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </nav>
        <?php endif; ?>

        <section class="locker-placeholder-card">
            <h2><?= htmlspecialchars((string) ($game['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h2>
            <p><?= htmlspecialchars((string) ($game['location'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
        </section>
    </main>

    <?php require __DIR__ . '/components/nav.html.php'; ?>
    <script src="/js/theme.js" defer></script>
</body>
</html>
