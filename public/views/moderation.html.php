<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) ($pageTitle ?? 'DoGrywka - Panel Moderatora'), ENT_QUOTES, 'UTF-8') ?></title>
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
<body class="moderation-body">
    <?php
        $modData = $moderator ?? [];
        $modNickname = (string) ($modData['nickname'] ?? 'Moderator');
        $modLevel = (int) ($modData['level'] ?? 1);
        $statsData = $stats ?? [];
        $gamesTotal = (int) ($statsData['gamesTotal'] ?? 0);
        $gamesPrivate = (int) ($statsData['gamesPrivate'] ?? 0);
        $usersTotal = (int) ($statsData['usersTotal'] ?? 0);
        $moderatorsTotal = (int) ($statsData['moderatorsTotal'] ?? 0);
        $bannedTotal = (int) ($statsData['bannedTotal'] ?? 0);
        $gamesList = $games ?? [];
        $usersList = $users ?? [];
    ?>

    <header class="app-header moderation-top-header">
        <div class="header-top">
            <div class="header-brand">
                <h1>DOGRYWKA</h1>
                <span class="header-subtitle">PANEL MODERATORA // KRAKÓW</span>
            </div>
            <div class="header-actions">
                <a href="/profile" class="details-back-btn" aria-label="Wróć do profilu">
                    <span aria-hidden="true">←</span>
                    <span>Wróć do profilu</span>
                </a>
                <a href="/profile" class="header-user-pill" aria-label="Twój profil">
                    <div class="header-user-meta">
                        <strong class="header-user-name"><?= htmlspecialchars($modNickname, ENT_QUOTES, 'UTF-8') ?></strong>
                        <span class="header-user-level">MODERATOR • POZIOM <?= $modLevel ?></span>
                    </div>
                    <span class="header-user-avatar" aria-hidden="true">🛡️</span>
                </a>
            </div>
        </div>
    </header>

    <main class="moderation-layout">
        <?php if (!empty($errorMessage)): ?>
            <div class="auth-alert auth-alert-error" role="alert">
                <span class="alert-icon" aria-hidden="true">⚠️</span>
                <span class="alert-message"><?= htmlspecialchars((string) $errorMessage, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php elseif (!empty($statusMessage)): ?>
            <div class="auth-alert auth-alert-success" role="status">
                <span class="alert-icon" aria-hidden="true">✔</span>
                <span class="alert-message"><?= htmlspecialchars((string) $statusMessage, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <!-- Podsumowanie stanu rejonu -->
        <section class="moderation-stats-grid" aria-label="Podsumowanie rejonu">
            <div class="moderation-stat-card">
                <span class="moderation-stat-label">USTAWKI W BAZIE</span>
                <strong class="moderation-stat-value"><?= $gamesTotal ?></strong>
                <span class="moderation-stat-sub">w tym prywatnych: <?= $gamesPrivate ?></span>
            </div>
            <div class="moderation-stat-card">
                <span class="moderation-stat-label">KONT GRACZY</span>
                <strong class="moderation-stat-value"><?= $usersTotal ?></strong>
                <span class="moderation-stat-sub">moderatorów: <?= $moderatorsTotal ?> • zbanowanych: <?= $bannedTotal ?></span>
            </div>
        </section>

        <!-- Sekcja 1: Wszystkie ustawki (publiczne + prywatne) -->
        <section class="moderation-section-card" aria-labelledby="moderation-games-heading">
            <header class="moderation-section-header">
                <div>
                    <h2 id="moderation-games-heading" class="moderation-section-title">
                        <span aria-hidden="true">🏟️</span>
                        <span>WSZYSTKIE USTAWKI (<?= count($gamesList) ?>)</span>
                    </h2>
                    <p class="moderation-section-subtitle">
                        Przegląd wszystkich zbiórek w bazie (także prywatnych). Możesz od razu usunąć fałszywe lub spamowe ogłoszenia.
                    </p>
                </div>
            </header>

            <?php if ($gamesList === []): ?>
                <p class="empty-state-note">Brak aktywnych ustawek w bazie danych.</p>
            <?php else: ?>
                <ul class="moderation-games-list">
                    <?php foreach ($gamesList as $game): ?>
                        <?php $gameId = (int) $game['id']; ?>
                        <li class="moderation-game-row">
                            <div class="moderation-game-info">
                                <div class="moderation-game-tags">
                                    <span class="match-discipline-badge"><?= htmlspecialchars((string) $game['sportLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="moderation-visibility-pill<?= $game['visibility'] === 'private' ? ' is-private' : '' ?>">
                                        <?= htmlspecialchars((string) $game['visibilityLabel'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <span class="moderation-id-pill">#<?= $gameId ?></span>
                                </div>

                                <h3 class="moderation-game-title"><?= htmlspecialchars((string) $game['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p class="moderation-game-meta">
                                    <span>📅 <?= htmlspecialchars((string) $game['startsAtLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span>•</span>
                                    <span>📍 <?= htmlspecialchars((string) $game['pitchName'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span>•</span>
                                    <span>👤 Org: <strong><?= htmlspecialchars((string) $game['organizerNickname'], ENT_QUOTES, 'UTF-8') ?></strong></span>
                                    <span>•</span>
                                    <span>👥 Skład: <?= htmlspecialchars((string) $game['squadRatio'], ENT_QUOTES, 'UTF-8') ?><?= (int) $game['benchCount'] > 0 ? ' (+' . (int) $game['benchCount'] . ' ławka)' : '' ?></span>
                                </p>
                            </div>

                            <div class="moderation-game-actions">
                                <a href="/game/<?= $gameId ?>" class="moderation-link-btn">Szczegóły</a>
                                <a href="/locker-room?game=<?= $gameId ?>" class="moderation-link-btn">Szatnia</a>
                                <form
                                    method="POST"
                                    action="/moderation"
                                    class="moderation-inline-form"
                                    onsubmit="return confirm('Czy na pewno chcesz trwale usunąć ustawkę #<?= $gameId ?>?');"
                                >
                                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="delete_game">
                                    <input type="hidden" name="game_id" value="<?= $gameId ?>">
                                    <button type="submit" class="moderation-delete-btn">🗑️ Usuń</button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <!-- Sekcja 2: Użytkownicy i role -->
        <section class="moderation-section-card" aria-labelledby="moderation-users-heading">
            <header class="moderation-section-header">
                <div>
                    <h2 id="moderation-users-heading" class="moderation-section-title">
                        <span aria-hidden="true">👥</span>
                        <span>GRACZE I ROLE W REJONIE (<?= count($usersList) ?>)</span>
                    </h2>
                    <p class="moderation-section-subtitle">
                        Nadawaj uprawnienia moderatora oraz blokuj konta łamiące zasady fair-play. Własnego konta nie można zdegradować ani zbanować.
                    </p>
                </div>
            </header>

            <ul class="moderation-users-list">
                <?php foreach ($usersList as $userItem): ?>
                    <?php
                        $uid = (int) $userItem['id'];
                        $userRole = (string) $userItem['role'];
                        $isBanned = !empty($userItem['isBanned']);
                        $isSelf = !empty($userItem['isSelf']);
                        $nickSafe = htmlspecialchars((string) $userItem['nickname'], ENT_QUOTES, 'UTF-8');
                    ?>
                    <li class="moderation-user-row<?= $isSelf ? ' is-self' : '' ?><?= $isBanned ? ' is-banned' : '' ?>">
                        <div class="moderation-user-info">
                            <div class="moderation-user-headline">
                                <strong class="moderation-user-nick"><?= $nickSafe ?></strong>
                                <span class="moderation-role-pill role-<?= htmlspecialchars($userRole, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars(mb_strtoupper((string) $userItem['roleLabel']), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <?php if ($isBanned): ?>
                                    <span class="moderation-banned-pill">ZBANOWANY</span>
                                <?php endif; ?>
                                <?php if ($isSelf): ?>
                                    <span class="squad-me-badge">TY</span>
                                <?php endif; ?>
                            </div>
                            <p class="moderation-user-meta">
                                <?= htmlspecialchars((string) $userItem['email'], ENT_QUOTES, 'UTF-8') ?> • Poziom <?= (int) $userItem['level'] ?>
                            </p>
                        </div>

                        <div class="moderation-user-actions">
                            <?php if ($isSelf): ?>
                                <span class="moderation-self-note">Twoja aktywna sesja</span>
                            <?php else: ?>
                                <form method="POST" action="/moderation" class="moderation-role-form">
                                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="update_role">
                                    <input type="hidden" name="user_id" value="<?= $uid ?>">
                                    <label for="role-user-<?= $uid ?>" class="visually-hidden">
                                        Rola dla <?= $nickSafe ?>
                                    </label>
                                    <select id="role-user-<?= $uid ?>" name="role" class="moderation-role-select">
                                        <option value="player" <?= $userRole === 'player' ? 'selected' : '' ?>>Gracz rejonu (player)</option>
                                        <option value="moderator" <?= $userRole === 'moderator' ? 'selected' : '' ?>>Moderator rejonu (moderator)</option>
                                    </select>
                                    <button type="submit" class="moderation-save-role-btn">Zapisz rolę</button>
                                </form>

                                <form
                                    method="POST"
                                    action="/moderation"
                                    class="moderation-inline-form"
                                    <?= !$isBanned ? 'onsubmit="return confirm(\'Czy na pewno chcesz zablokować konto ' . $nickSafe . '?\');"' : '' ?>
                                >
                                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="toggle_ban">
                                    <input type="hidden" name="user_id" value="<?= $uid ?>">
                                    <input type="hidden" name="banned" value="<?= $isBanned ? '0' : '1' ?>">
                                    <button type="submit" class="<?= $isBanned ? 'moderation-unban-btn' : 'moderation-delete-btn' ?>">
                                        <span aria-hidden="true"><?= $isBanned ? '✔' : '🚫' ?></span>
                                        <span><?= $isBanned ? 'Odbanuj' : 'Zbanuj' ?></span>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </main>

    <?php require __DIR__ . '/components/nav.html.php'; ?>
    <script src="/js/theme.js?v=<?= (int) filemtime(dirname(__DIR__) . '/js/theme.js') ?>" defer></script>
</body>
</html>
