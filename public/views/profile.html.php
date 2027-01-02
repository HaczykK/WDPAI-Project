<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) ($pageTitle ?? 'DoGrywka - Profil i Ściana Sław'), ENT_QUOTES, 'UTF-8') ?></title>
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
<body class="profile-body">
    <?php
        $playerData = $player ?? [];
        $nickname = (string) ($playerData['nickname'] ?? 'Kamil_10');
        $avatarPath = trim((string) ($playerData['avatarPath'] ?? ''));
        $rank = (string) ($playerData['rank'] ?? 'Kierownik Orlika');
        $roleLabel = (string) ($playerData['roleLabel'] ?? 'Gracz rejonu');
        $isModerator = !empty($playerData['isModerator']);
        $level = (int) ($playerData['level'] ?? 7);
        $sector = (string) ($playerData['sector'] ?? 'Kraków');
        $block = (string) ($playerData['block'] ?? 'Krowodrza / Błonia');
        $leagueBadge = (string) ($playerData['leagueBadge'] ?? 'LIVE');
        $attendanceCount = (int) ($playerData['attendanceCount'] ?? 42);
        $availability = (string) ($playerData['availability'] ?? '100% Dyspozycyjność');
        $note = (string) ($playerData['note'] ?? '');
        $reputation = (string) ($playerData['reputation'] ?? 'SZTYWNA');
        $debt = (string) ($playerData['debt'] ?? '0.00 PLN');
        $squadName = (string) ($playerData['squadName'] ?? 'Dzikie Boiska');
        $squadStatus = (string) ($playerData['squadStatus'] ?? 'AKTYWNY');
        $squadDescription = (string) ($playerData['squadDescription'] ?? '');
        $stickerList = $stickers ?? [];
        $stickerTotal = count($stickerList);
        $stickerAvailable = (int) ($totalStickersAvailable ?? $stickerTotal);
        $lastUnlocked = (string) ($lastUnlockedLabel ?? 'AKTYWNA KOLEKCJA');
        $isEditOpen = !empty($editOpen);
        $editFormData = $editForm ?? ['nickname' => $nickname, 'bio' => $note];
        $editNickname = (string) ($editFormData['nickname'] ?? $nickname);
        $editBio = (string) ($editFormData['bio'] ?? $note);
    ?>

    <header class="app-header profile-top-header">
        <div class="header-top">
            <div class="header-brand">
                <h1>DOGRYWKA</h1>
                <span class="header-subtitle profile-league-subtitle">ROLA: <?= htmlspecialchars(mb_strtoupper($roleLabel), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="header-actions">
                <a href="/locker-room" class="header-btn" aria-label="Szatnia i powiadomienia" title="Szatnia i powiadomienia">
                    <span class="dot-badge"></span>
                    <span>🔔</span>
                </a>
                <a href="/settings" class="header-btn" aria-label="Ustawienia konta" title="Ustawienia">
                    <span>⚙️</span>
                </a>
                <div class="header-user-pill">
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
                </div>
            </div>
        </div>
    </header>

    <main class="profile-layout">
        <!-- Lewa kolumna: Karta gracza, notatka ze składu i stała ekipa -->
        <aside class="profile-sidebar-column">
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

            <article class="profile-hero-card">
                <div class="profile-hero-top">
                    <div class="profile-avatar-box">
                        <?php if ($avatarPath !== ''): ?>
                            <img
                                src="<?= htmlspecialchars($avatarPath, ENT_QUOTES, 'UTF-8') ?>"
                                alt="Zdjęcie profilowe gracza <?= htmlspecialchars($nickname, ENT_QUOTES, 'UTF-8') ?>"
                                class="avatar-img"
                            >
                        <?php else: ?>
                            <span class="profile-avatar-placeholder" aria-hidden="true">⚽</span>
                        <?php endif; ?>
                        <span class="profile-live-badge"><?= htmlspecialchars($leagueBadge, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="profile-identity">
                        <h2 class="profile-nickname"><?= htmlspecialchars($nickname, ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="profile-rank-line">
                            <span class="online-dot" aria-hidden="true"></span>
                            <span><?= htmlspecialchars($rank, ENT_QUOTES, 'UTF-8') ?> // Poziom <?= $level ?></span>
                        </p>
                        <p class="profile-location-line">
                            <span aria-hidden="true">📍</span>
                            <span><?= htmlspecialchars($sector, ENT_QUOTES, 'UTF-8') ?> • <?= htmlspecialchars($block, ENT_QUOTES, 'UTF-8') ?></span>
                        </p>
                    </div>
                </div>

                <div class="profile-actions-row">
                    <a
                        href="<?= $isEditOpen ? '/profile' : '/profile?edit=1#profile-edit-section' ?>"
                        class="profile-action-btn profile-action-edit<?= $isEditOpen ? ' is-active' : '' ?>"
                    >
                        <span aria-hidden="true"><?= $isEditOpen ? '✕' : '✏️' ?></span>
                        <span><?= $isEditOpen ? 'ZAMKNIJ EDYCJĘ' : 'EDYTUJ PROFIL' ?></span>
                    </a>
                    <?php if ($isModerator): ?>
                        <a href="/moderation" class="profile-action-btn profile-action-moderator">
                            <span aria-hidden="true">🛡️</span>
                            <span>PANEL MODERATORA</span>
                        </a>
                    <?php endif; ?>
                    <form method="POST" action="/logout" class="profile-logout-form">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="profile-action-btn profile-action-logout">
                            <span aria-hidden="true">↪</span>
                            <span>WYLOGUJ SIĘ</span>
                        </button>
                    </form>
                </div>

                <div class="profile-attendance-box">
                    <div class="attendance-label-wrap">
                        <span class="attendance-check-icon" aria-hidden="true">✔</span>
                        <div>
                            <strong class="attendance-title">OBECNOŚCI NA USTAWKACH:</strong>
                            <span class="attendance-sub"><?= htmlspecialchars($availability, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>
                    <span class="attendance-counter"><?= $attendanceCount ?></span>
                </div>

                <?php if ($note !== ''): ?>
                    <div class="profile-note-box">
                        <span class="profile-note-label">» NOTATKA ZE SKŁADU</span>
                        <p class="profile-note-text">„<?= htmlspecialchars($note, ENT_QUOTES, 'UTF-8') ?>”</p>
                    </div>
                <?php endif; ?>

                <div class="profile-mini-stats">
                    <div class="mini-stat-box">
                        <span class="mini-stat-label">REPUTACJA</span>
                        <strong class="mini-stat-value mini-stat-accent"><?= htmlspecialchars($reputation, ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="mini-stat-box">
                        <span class="mini-stat-label">DŁUG ZRZUTKOWY</span>
                        <strong class="mini-stat-value mini-stat-primary"><?= htmlspecialchars($debt, ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                </div>
            </article>

            <?php if ($isEditOpen): ?>
                <section id="profile-edit-section" class="profile-edit-card" aria-labelledby="profile-edit-heading">
                    <div class="profile-edit-header">
                        <h3 id="profile-edit-heading" class="profile-edit-title">
                            <span aria-hidden="true">✏️</span>
                            <span>EDYCJA PROFILU</span>
                        </h3>
                        <a href="/profile" class="profile-edit-close" aria-label="Zamknij edycję profilu">✕</a>
                    </div>

                    <form method="POST" action="/profile" enctype="multipart/form-data" class="profile-edit-form" novalidate>
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="profile-edit-field">
                            <label for="profile-edit-avatar" class="profile-edit-label">ZDJĘCIE PROFILOWE (AVATAR)</label>
                            <input
                                type="file"
                                id="profile-edit-avatar"
                                name="avatar"
                                class="profile-edit-file-input"
                                accept="image/jpeg,image/png,image/webp"
                            >
                            <span class="profile-edit-hint">Dozwolone formaty: JPG, PNG lub WebP, maksymalnie 2 MB.</span>
                            <?php if ($avatarPath !== ''): ?>
                                <div class="profile-avatar-current-row">
                                    <img
                                        src="<?= htmlspecialchars($avatarPath, ENT_QUOTES, 'UTF-8') ?>"
                                        alt="Aktualny avatar"
                                        class="profile-avatar-thumb"
                                    >
                                    <label class="profile-avatar-remove-label">
                                        <input type="checkbox" name="remove_avatar" value="1">
                                        <span>Usuń obecne zdjęcie profilowe</span>
                                    </label>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="profile-edit-field">
                            <label for="profile-edit-nickname" class="profile-edit-label">NICK GRACZA</label>
                            <input
                                type="text"
                                id="profile-edit-nickname"
                                name="nickname"
                                class="profile-edit-input"
                                value="<?= htmlspecialchars($editNickname, ENT_QUOTES, 'UTF-8') ?>"
                                minlength="3"
                                maxlength="30"
                                required
                                autocomplete="username"
                            >
                            <span class="profile-edit-hint">3–30 znaków (litery, cyfry, _). Po zmianie logujesz się nowym nickiem lub e-mailem.</span>
                        </div>

                        <div class="profile-edit-field">
                            <label for="profile-edit-bio" class="profile-edit-label">NOTATKA ZE SKŁADU (BIO)</label>
                            <textarea
                                id="profile-edit-bio"
                                name="bio"
                                class="profile-edit-textarea"
                                rows="3"
                                maxlength="240"
                                placeholder="np. Zbiórka 15 minut przed gwizdkiem, mam piłkę meczową."
                            ><?= htmlspecialchars($editBio, ENT_QUOTES, 'UTF-8') ?></textarea>
                            <span class="profile-edit-hint">Maksymalnie 240 znaków (opcjonalne).</span>
                        </div>

                        <div class="profile-edit-actions">
                            <button type="submit" class="profile-edit-save-btn">
                                <span aria-hidden="true">✔</span>
                                <span>ZAPISZ ZMIANY</span>
                            </button>
                            <a href="/profile" class="profile-edit-cancel-btn">ANULUJ</a>
                        </div>
                    </form>
                </section>
            <?php endif; ?>

            <article class="profile-squad-card">
                <div class="squad-card-header">
                    <h3 class="squad-card-title">STAŁA EKIPA: <?= htmlspecialchars($squadName, ENT_QUOTES, 'UTF-8') ?></h3>
                    <span class="squad-status-badge"><?= htmlspecialchars($squadStatus, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <p class="squad-card-desc"><?= htmlspecialchars($squadDescription, ENT_QUOTES, 'UTF-8') ?></p>
            </article>
        </aside>

        <!-- Prawa kolumna: Ściana Sław (Vlepki rejonu) -->
        <section class="profile-hall-section" aria-labelledby="hall-of-fame-heading">
            <header class="hall-header-card">
                <div class="hall-header-main">
                    <div class="hall-archive-meta">
                        <span class="hall-archive-pill">KOLEKCJA ODBLOKOWANA</span>
                        <span class="hall-archive-sector"><?= htmlspecialchars($sector, ENT_QUOTES, 'UTF-8') ?> ARCHIWUM</span>
                    </div>
                    <div class="hall-title-row">
                        <h2 id="hall-of-fame-heading" class="hall-title">ŚCIANA SŁAW</h2>
                        <span class="hall-sticker-tag">VLEPKI REJONU</span>
                    </div>
                    <p class="hall-subtitle">
                        Fizyczne vlepki, wrzuty i osiedlowy szacunek zdobyte na asfalcie. Bez pustych statystyk – liczy się tylko czysty charakter na placu.
                    </p>
                </div>

                <div class="hall-counter-box">
                    <span class="hall-counter-mobile">ODBLOKOWANE (<?= $stickerTotal ?>/<?= $stickerAvailable ?>)</span>
                    <div class="hall-counter-desktop">
                        <span class="hall-counter-caption">STAN KOLEKCJI</span>
                        <strong class="hall-counter-value"><?= $stickerTotal ?> / <?= $stickerAvailable ?> <?= $stickerTotal >= $stickerAvailable && $stickerAvailable > 0 ? 'KOMPLET' : 'ZDOBYTE' ?></strong>
                    </div>
                </div>
            </header>

            <ul class="hall-stickers-grid">
                <?php foreach ($stickerList as $sticker): ?>
                    <li class="hall-sticker-card">
                        <div class="sticker-card-tags">
                            <span class="sticker-cat-pill tone-<?= htmlspecialchars((string) $sticker['tone'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars((string) $sticker['category'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="sticker-sub-tag"><?= htmlspecialchars((string) $sticker['tag'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>

                        <div class="sticker-artwork-frame" aria-hidden="true">
                            <span class="sticker-artwork-icon"><?= htmlspecialchars((string) $sticker['icon'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>

                        <div class="sticker-card-body">
                            <div class="sticker-name-row">
                                <h3 class="sticker-card-title"><?= htmlspecialchars((string) $sticker['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <span class="sticker-code"><?= htmlspecialchars((string) $sticker['code'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <p class="sticker-desc-short"><?= htmlspecialchars((string) $sticker['shortDesc'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="sticker-desc-long"><?= htmlspecialchars((string) $sticker['longDesc'], ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>

            <footer class="hall-footer-note">
                <p>
                    <span class="hall-footer-badge" aria-hidden="true">🏅</span>
                    <span>Vlepki są stałe i przypisane do Twojego tagu w całym <?= htmlspecialchars($sector, ENT_QUOTES, 'UTF-8') ?>.</span>
                </p>
                <span class="hall-footer-updated">OSTATNIE ODBLOKOWANIE: <?= htmlspecialchars($lastUnlocked, ENT_QUOTES, 'UTF-8') ?></span>
            </footer>
        </section>
    </main>

    <?php require __DIR__ . '/components/nav.html.php'; ?>
    <script src="/js/theme.js" defer></script>
</body>
</html>
