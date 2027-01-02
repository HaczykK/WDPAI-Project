<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) ($pageTitle ?? 'DoGrywka - Baza'), ENT_QUOTES, 'UTF-8') ?></title>
    <script>
        (function() {
            var saved = localStorage.getItem('theme');
            var theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    <link rel="stylesheet" href="/css/style.css?v=<?= (int) filemtime(dirname(__DIR__) . '/css/style.css') ?>">
</head>
<body>
    <?php
        $playerData = $player ?? [];
        $nickname = (string) ($playerData['nickname'] ?? 'Kamil_10');
        $avatarPath = trim((string) ($playerData['avatarPath'] ?? ''));
        $level = (int) ($playerData['level'] ?? 1);
        $rank = (string) ($playerData['rank'] ?? 'Gracz Rejonu');
        $nextRank = (string) ($playerData['nextRank'] ?? 'Weteran Orlika');
        $currentLevelXp = (int) ($playerData['currentLevelXp'] ?? 0);
        $xpTarget = (int) ($playerData['xpTarget'] ?? 1000);
        $remainingXp = (int) ($playerData['remainingXp'] ?? 1000);
        $xpPercent = max(0, min(100, (int) ($playerData['xpPercent'] ?? 0)));
        $subtitle = (string) ($headerSubtitle ?? 'Kraków • Krowodrza / Błonia');

        $stickerList = $stickers ?? [];
        $stickerCount = (int) ($totalUserStickers ?? count($stickerList));
        $gameList = $games ?? [];
        $gamesCount = count($gameList);
    ?>

    <header class="app-header">
        <div class="header-top">
            <div class="header-brand">
                <h1>DoGrywka</h1>
                <span class="header-subtitle"><?= htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="header-actions">
                <a href="/locker-room" class="header-btn" aria-label="Szatnia i powiadomienia" title="Szatnia">
                    <span class="dot-badge"></span>
                    <span>🔔</span>
                </a>
                <a href="/settings" class="header-btn" aria-label="Ustawienia" title="Ustawienia">
                    <span>⚙️</span>
                </a>
            </div>
        </div>

        <section class="user-status-card">
            <div class="user-status-header">
                <div class="user-badge-level">
                    <div class="user-avatar-mini">
                        <?php if ($avatarPath !== ''): ?>
                            <img src="<?= htmlspecialchars($avatarPath, ENT_QUOTES, 'UTF-8') ?>" alt="Avatar gracza <?= htmlspecialchars($nickname, ENT_QUOTES, 'UTF-8') ?>" class="avatar-img">
                        <?php else: ?>
                            🔥
                        <?php endif; ?>
                    </div>
                    <div class="user-title-group">
                        <span class="user-level-tag">Poziom <?= $level ?></span>
                        <h2><?= htmlspecialchars($nickname, ENT_QUOTES, 'UTF-8') ?></h2>
                    </div>
                </div>
                <span class="user-xp"><?= $currentLevelXp ?> / <?= $xpTarget ?> XP</span>
            </div>

            <div class="xp-progress" role="progressbar" aria-valuenow="<?= $xpPercent ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="xp-progress-bar" style="width: <?= $xpPercent ?>%;"></div>
            </div>

            <div class="user-status-footer">
                <span>Ranga: <strong><?= htmlspecialchars($rank, ENT_QUOTES, 'UTF-8') ?> (Poziom <?= $level ?>)</strong></span>
                <span class="user-xp-bonus">+<?= $remainingXp ?> XP do „<?= htmlspecialchars($nextRank, ENT_QUOTES, 'UTF-8') ?>”</span>
            </div>
        </section>
    </header>

    <main class="home-layout">
        <?php if (!empty($statusMessage)): ?>
            <div class="auth-alert auth-alert-success" role="status">
                <span class="alert-icon" aria-hidden="true">✔</span>
                <span class="alert-message"><?= htmlspecialchars((string) $statusMessage, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <!-- Sekcja 1: Zdobyte vlepki -->
        <section class="stickers-section">
            <div class="section-header">
                <h2 class="section-title">
                    <span class="section-bullet bullet-accent">●</span>
                    Świeże vlepki
                </h2>
                <a href="/profile" class="section-tag">Klaser (<?= $stickerCount ?>)</a>
            </div>

            <?php if ($stickerList === []): ?>
                <p class="empty-state-note">Brak odblokowanych vlepek — wbij na pierwszą ustawkę w Rejonie!</p>
            <?php else: ?>
                <ul class="stickers-list">
                    <?php foreach ($stickerList as $sticker): ?>
                        <li class="sticker-card">
                            <div class="sticker-badge"><?= htmlspecialchars((string) $sticker['icon'], ENT_QUOTES, 'UTF-8') ?></div>
                            <strong class="sticker-name"><?= htmlspecialchars((string) $sticker['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <span class="sticker-desc"><?= htmlspecialchars((string) $sticker['shortDesc'], ENT_QUOTES, 'UTF-8') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <!-- Sekcja 2: Ustawki na rejonie -->
        <section class="matches-section">
            <div class="section-header">
                <h2 class="section-title">
                    <span class="section-bullet bullet-primary">●</span>
                    Ustawki na rejonie
                </h2>
                <span class="section-tag section-tag-muted"><?= $gamesCount ?> w bazie</span>
            </div>

            <?php if ($gameList === []): ?>
                <p class="empty-state-note">Brak otwartych ustawek w tym momencie. <a href="/game-create">Stwórz pierwszą zbiórkę</a>.</p>
            <?php else: ?>
                <div class="matches-list">
                    <?php foreach ($gameList as $game): ?>
                        <article class="match-card">
                            <header class="match-header">
                                <div class="match-meta-left">
                                    <span class="match-discipline-badge"><?= htmlspecialchars((string) $game['sportLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <time class="match-time" datetime="<?= htmlspecialchars((string) $game['datetimeAttr'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars((string) $game['timeLabel'], ENT_QUOTES, 'UTF-8') ?>
                                    </time>
                                </div>
                                <div class="match-slots">
                                    <span class="slots-ratio"><?= htmlspecialchars((string) $game['slotsRatio'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="slots-status"><?= htmlspecialchars((string) $game['slotsStatus'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </header>

                            <h3 class="match-title"><?= htmlspecialchars((string) $game['title'], ENT_QUOTES, 'UTF-8') ?></h3>

                            <footer class="match-footer">
                                <p class="match-location">
                                    <span>📍</span>
                                    <address style="display:inline; font-style:normal;"><?= htmlspecialchars((string) $game['address'], ENT_QUOTES, 'UTF-8') ?></address>
                                </p>
                                <a href="/game/<?= (int) $game['id'] ?>" class="btn-join"><?= htmlspecialchars((string) $game['actionLabel'], ENT_QUOTES, 'UTF-8') ?></a>
                            </footer>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer class="app-footer">
        <p class="footer-slogan">- Do gry albo do domu -</p>
        <p class="footer-copyright">&copy; <?= date('Y') ?> DoGrywka</p>
    </footer>

    <?php require __DIR__ . '/components/nav.html.php'; ?>
    <script src="/js/theme.js" defer></script>
</body>
</html>
