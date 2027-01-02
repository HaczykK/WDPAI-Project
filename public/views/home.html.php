<!doctype html>
<html lang="pl">
<?php $pageTitle ??= 'DoGrywka - Baza'; require __DIR__ . '/components/head.html.php'; ?>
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

        $stickerList = $stickers ?? [];
        $stickerCount = (int) ($totalUserStickers ?? count($stickerList));
        $myGameList = $myGames ?? [];
        $myGamesTotal = (int) ($totalMyGamesCount ?? count($myGameList));
        $recommendedGameList = $recommendedGames ?? [];
    ?>

    <header class="app-header home-top-header">
        <div class="header-top">
            <div class="header-brand">
                <h1>DoGrywka</h1>
            </div>
            <div class="header-actions">
                <?php require __DIR__ . '/components/notifications-bell.html.php'; ?>
                <a href="/settings" class="header-btn" aria-label="Ustawienia" title="Ustawienia">
                    <span>⚙️</span>
                </a>
                <a href="/profile" class="header-user-pill" aria-label="Twój profil">
                    <div class="header-user-meta">
                        <strong class="header-user-name"><?= htmlspecialchars($nickname, ENT_QUOTES, 'UTF-8') ?></strong>
                        <span class="header-user-level">POZIOM <?= $level ?></span>
                    </div>
                    <span class="header-user-avatar" aria-hidden="true">
                        <?php if ($avatarPath !== ''): ?>
                            <img src="<?= htmlspecialchars($avatarPath, ENT_QUOTES, 'UTF-8') ?>" alt="" class="avatar-img">
                        <?php else: ?>
                            👤
                        <?php endif; ?>
                    </span>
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
        <?php require __DIR__ . '/components/flash-alerts.html.php'; ?>

        <!-- Sekcja 1: Twoje najbliższe ustawki -->
        <section class="matches-section">
            <div class="section-header">
                <h2 class="section-title">
                    <span class="section-bullet bullet-accent">●</span>
                    Twoje najbliższe ustawki
                </h2>
                <a href="/locker-room" class="section-tag">
                    <?= $myGamesTotal > 0 ? 'Szatnia (' . $myGamesTotal . ') →' : 'Otwórz Szatnię →' ?>
                </a>
            </div>

            <?php if ($myGameList === []): ?>
                <p class="empty-state-note">
                    Nie masz jeszcze zaplanowanych ustawek. Wybierz polecaną gierkę poniżej, <a href="/region">otwórz mapę Rejonu</a> albo <a href="/game-create">stwórz własną zbiórkę</a>.
                </p>
            <?php else: ?>
                <div class="matches-list">
                    <?php foreach ($myGameList as $game): ?>
                        <?php
                            $myStatus = $game['myStatus'] ?? null;
                            $isPrivate = !empty($game['isPrivate']);
                        ?>
                        <article class="match-card is-joined">
                            <header class="match-header">
                                <div class="match-meta-left">
                                    <div class="match-badges-row">
                                        <span class="match-discipline-badge"><?= htmlspecialchars((string) $game['sportLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="match-cost-chip">💰 <?= htmlspecialchars((string) ($game['costLabel'] ?? '0 PLN'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if ($isPrivate): ?>
                                            <span class="spot-private-badge">🔒 PRYWATNE</span>
                                        <?php endif; ?>
                                        <?php if ($myStatus === 'squad'): ?>
                                            <span class="spot-joined-badge is-squad">✔ W SKŁADZIE</span>
                                        <?php elseif ($myStatus === 'bench'): ?>
                                            <span class="spot-joined-badge is-bench">⏳ NA ŁAWCE</span>
                                        <?php else: ?>
                                            <span class="spot-joined-badge is-squad">★ ORGANIZATOR</span>
                                        <?php endif; ?>
                                    </div>
                                    <time class="match-time" datetime="<?= htmlspecialchars((string) $game['datetimeAttr'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars((string) $game['timeLabel'], ENT_QUOTES, 'UTF-8') ?>
                                    </time>
                                </div>
                                <div class="match-slots">
                                    <span class="slots-ratio"><?= htmlspecialchars((string) $game['slotsRatio'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="slots-status"><?= htmlspecialchars((string) $game['slotsStatus'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </header>

                            <h3 class="match-title">
                                <a href="/game/<?= (int) $game['id'] ?>" class="match-title-link"><?= htmlspecialchars((string) $game['title'], ENT_QUOTES, 'UTF-8') ?></a>
                            </h3>

                            <footer class="match-footer">
                                <div class="match-location">
                                    <span aria-hidden="true">📍</span>
                                    <address class="match-address"><?= htmlspecialchars((string) $game['address'], ENT_QUOTES, 'UTF-8') ?></address>
                                </div>
                                <a href="<?= htmlspecialchars((string) $game['actionUrl'], ENT_QUOTES, 'UTF-8') ?>" class="btn-join is-joined">
                                    ✔ <?= htmlspecialchars((string) $game['actionLabel'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </footer>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Sekcja 2: Polecane otwarte ustawki z wolnymi miejscami -->
        <section class="matches-section">
            <div class="section-header">
                <h2 class="section-title">
                    <span class="section-bullet bullet-primary">●</span>
                    Polecane z wolnymi miejscami
                </h2>
                <a href="/region" class="section-tag">Wszystkie w Rejonie →</a>
            </div>

            <?php if ($recommendedGameList === []): ?>
                <p class="empty-state-note">
                    Jesteś już zapisany na wszystkie otwarte ustawki z wolnymi miejscami! <a href="/region">Zobacz mapę Rejonu</a> lub <a href="/game-create">utwórz nową zbiórkę</a>.
                </p>
            <?php else: ?>
                <div class="matches-list">
                    <?php foreach ($recommendedGameList as $game): ?>
                        <article class="match-card">
                            <header class="match-header">
                                <div class="match-meta-left">
                                    <div class="match-badges-row">
                                        <span class="match-discipline-badge"><?= htmlspecialchars((string) $game['sportLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="match-cost-chip">💰 <?= htmlspecialchars((string) ($game['costLabel'] ?? '0 PLN'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <time class="match-time" datetime="<?= htmlspecialchars((string) $game['datetimeAttr'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars((string) $game['timeLabel'], ENT_QUOTES, 'UTF-8') ?>
                                    </time>
                                </div>
                                <div class="match-slots">
                                    <span class="slots-ratio"><?= htmlspecialchars((string) $game['slotsRatio'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="slots-status"><?= htmlspecialchars((string) $game['slotsStatus'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </header>

                            <h3 class="match-title">
                                <a href="/game/<?= (int) $game['id'] ?>" class="match-title-link"><?= htmlspecialchars((string) $game['title'], ENT_QUOTES, 'UTF-8') ?></a>
                            </h3>

                            <footer class="match-footer">
                                <div class="match-location">
                                    <span aria-hidden="true">📍</span>
                                    <address class="match-address"><?= htmlspecialchars((string) $game['address'], ENT_QUOTES, 'UTF-8') ?></address>
                                </div>
                                <a href="<?= htmlspecialchars((string) $game['actionUrl'], ENT_QUOTES, 'UTF-8') ?>" class="btn-join">
                                    <?= htmlspecialchars((string) $game['actionLabel'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </footer>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Sekcja 3: Zdobyte vlepki -->
        <section class="stickers-section">
            <div class="section-header">
                <h2 class="section-title">
                    <span class="section-bullet bullet-accent">●</span>
                    Świeże vlepki
                </h2>
                <a href="/profile" class="section-tag">Klaser (<?= $stickerCount ?>) →</a>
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
    </main>

    <footer class="app-footer">
        <p class="footer-slogan">- Do gry albo do domu -</p>
        <p class="footer-copyright">&copy; <?= date('Y') ?> DoGrywka</p>
    </footer>

    <?php require __DIR__ . '/components/nav.html.php'; ?>
    <script src="/js/theme.js" defer></script>
</body>
</html>
