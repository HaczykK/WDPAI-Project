<!doctype html>
<html lang="pl">
<?php $pageTitle ??= 'DoGrywka - Szatnia'; require __DIR__ . '/components/head.html.php'; ?>
<body class="locker-body">
    <?php
        $playerData = $player ?? [];
        $nickname = (string) ($playerData['nickname'] ?? 'Kamil_10');
        $avatarPath = trim((string) ($playerData['avatarPath'] ?? ''));
        $level = (int) ($playerData['level'] ?? 7);
        $gamesList = $userGames ?? [];
        $game = $activeGame ?? [];
        $activeGameId = (int) ($game['id'] ?? 0);
        $canManage = !empty($game['canManage']);
        $isCurrentUserParticipant = !empty($game['isCurrentUserParticipant']);
        $currentUserStatus = (string) ($game['currentUserStatus'] ?? '');
        $canLeave = !empty($game['canLeave']);
        $leaveBlockedReason = is_string($game['leaveBlockedReason'] ?? null) ? $game['leaveBlockedReason'] : null;
        $roleContextBadge = (string) ($game['roleContextBadge'] ?? '');

        $costPerPerson = (int) ($game['costPerPerson'] ?? 0);
        $targetAmount = (int) ($game['targetAmount'] ?? 0);
        $collectedAmount = (int) ($game['collectedAmount'] ?? 0);
        $missingAmount = (int) ($game['missingAmount'] ?? 0);
        $progressPercent = (int) ($game['progressPercent'] ?? 100);
        $slotsFilled = (int) ($game['slotsFilled'] ?? 0);
        $slotsTotal = (int) ($game['slotsTotal'] ?? 0);
        $paidCount = (int) ($game['paidCount'] ?? 0);
        $unpaidCount = (int) ($game['unpaidCount'] ?? 0);
        $organizer = $game['organizer'] ?? [];
        $squad = $game['squad'] ?? [];
        $bench = $game['bench'] ?? [];
        $rules = $game['rules'] ?? [];
    ?>

    <header class="app-header locker-top-header">
        <div class="header-top">
            <div class="header-brand">
                <h1>DOGRYWKA</h1>
                <span class="header-subtitle locker-subtitle">SZATNIA // SKŁAD I SKŁADKI</span>
            </div>
            <div class="header-actions">
                <?php require __DIR__ . '/components/notifications-bell.html.php'; ?>
                <a href="/settings" class="header-btn" aria-label="Ustawienia konta" title="Ustawienia">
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

        <!-- Komunikat zwrotny z akcji POST -->
        <?php require __DIR__ . '/components/flash-alerts.html.php'; ?>

        <!-- Dynamiczny komunikat dla asynchronicznych akcji fetch() -->
        <div id="locker-async-alert" class="auth-alert auth-alert-success" role="status" aria-live="polite" hidden>
            <span class="alert-icon" aria-hidden="true">✔</span>
            <span class="alert-message"></span>
        </div>

        <?php if ($activeGameId === 0): ?>
            <section class="locker-match-card">
                <h2 class="locker-match-title">BRAK AKTYWNYCH SZATNI</h2>
                <p class="locker-match-location">Nie jesteś jeszcze zapisany do żadnej ustawki. Wybierz grę w Rejonie albo stwórz własną zbiórkę.</p>
                <div class="featured-actions-row">
                    <a href="/region" class="region-join-btn">PRZEGLĄDAJ REJON</a>
                    <a href="/game-create" class="region-create-pitch-link">+ STWÓRZ USTAWKĘ</a>
                </div>
            </section>
        <?php else: ?>
        <!-- Pasek ostrzegawczy terminu zbiórki (widoczny na desktopie) -->
        <?php if (!empty($game['alertBanner'])): ?>
            <div class="locker-alert-strip" role="note">
                <p class="locker-alert-text">
                    <span aria-hidden="true">⚠️</span>
                    <span><?= htmlspecialchars((string) $game['alertBanner'], ENT_QUOTES, 'UTF-8') ?></span>
                </p>
                <span class="locker-reservation-code"><?= htmlspecialchars((string) ($game['reservationCode'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <div class="locker-grid">
            <!-- Lewa kolumna: Karta meczu/zrzutki i Lista składu -->
            <div class="locker-main-column">
                <article class="locker-match-card">
                    <header class="locker-match-top">
                        <div class="locker-match-meta">
                            <span class="locker-code-tag">
                                <span class="locker-code-dot" aria-hidden="true">●</span>
                                <span><?= htmlspecialchars((string) ($game['code'] ?? ''), ENT_QUOTES, 'UTF-8') ?> • <?= htmlspecialchars((string) ($game['sportTag'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                            </span>
                            <span id="locker-status-badge" class="locker-status-pill<?= $unpaidCount === 0 ? ' is-settled' : '' ?>">
                                <?= htmlspecialchars((string) ($game['statusBadge'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <div class="locker-match-headline">
                            <div>
                                <h2 class="locker-match-title"><?= htmlspecialchars((string) ($game['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h2>
                                <p class="locker-match-location">
                                    <span aria-hidden="true">📍</span>
                                    <span><?= htmlspecialchars((string) ($game['location'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                </p>
                            </div>
                            <div class="locker-fee-badge">
                                <span class="locker-fee-label">STAWKA</span>
                                <strong class="locker-fee-value"><?= $costPerPerson > 0 ? $costPerPerson . ' PLN' : 'FREE' ?></strong>
                                <span class="locker-fee-unit"><?= $costPerPerson > 0 ? '/ OSOBĘ' : 'MIEJSKI' ?></span>
                            </div>
                        </div>
                    </header>

                    <!-- Pasek postępu zrzutki na obiekt -->
                    <div class="locker-progress-box">
                        <div class="locker-progress-header">
                            <span class="locker-progress-label">
                                <?php if ($targetAmount > 0): ?>
                                    Zrzutka na halę (cel: <?= $targetAmount ?> PLN)
                                <?php else: ?>
                                    Rezerwacja bezpłatna (brak zrzutki na obiekt)
                                <?php endif; ?>
                            </span>
                            <strong id="locker-progress-numbers" class="locker-progress-numbers">
                                <?php if ($targetAmount > 0): ?>
                                    <?= $collectedAmount ?> / <?= $targetAmount ?> PLN
                                <?php else: ?>
                                    0 / 0 PLN
                                <?php endif; ?>
                            </strong>
                        </div>

                        <div
                            id="locker-progress-track"
                            class="locker-progress-track"
                            role="progressbar"
                            aria-valuenow="<?= $progressPercent ?>"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-label="Postęp zrzutki na obiekt"
                        >
                            <div id="locker-progress-fill" class="locker-progress-fill" style="width: <?= $progressPercent ?>%;"></div>
                        </div>

                        <div class="locker-progress-footer">
                            <span id="locker-progress-missing" class="locker-progress-missing">
                                <?php if ($missingAmount > 0): ?>
                                    BRAKUJE: <?= $missingAmount ?> PLN (ZALICZKA)
                                <?php else: ?>
                                    PEŁNA PULA ROZLICZONA
                                <?php endif; ?>
                            </span>
                            <span id="locker-progress-percent" class="locker-progress-percent"><?= $progressPercent ?>% zrobione!</span>
                        </div>
                    </div>

                    <!-- Trzy kafelki podsumowania -->
                    <div class="locker-stats-row">
                        <div class="locker-stat-tile">
                            <span class="locker-stat-label">Skład ekipy</span>
                            <strong class="locker-stat-value"><?= $slotsFilled ?>/<?= $slotsTotal ?></strong>
                            <span class="locker-stat-note is-ok"><?= $slotsFilled >= $slotsTotal ? 'Komplet!' : 'Wolne miejsca' ?></span>
                        </div>
                        <div class="locker-stat-tile">
                            <span class="locker-stat-label"><?= $costPerPerson > 0 ? 'Wpłacone' : 'Obecni' ?></span>
                            <strong id="locker-paid-count" class="locker-stat-value is-ok"><?= $paidCount ?></strong>
                            <span class="locker-stat-note">Potwierdzone</span>
                        </div>
                        <div class="locker-stat-tile">
                            <span class="locker-stat-label">Do zrzutki</span>
                            <strong id="locker-unpaid-count" class="locker-stat-value<?= $unpaidCount > 0 ? ' is-alert' : ' is-ok' ?>"><?= $unpaidCount ?></strong>
                            <span id="locker-unpaid-note" class="locker-stat-note<?= $unpaidCount > 0 ? ' is-alert' : '' ?>"><?= $unpaidCount > 0 ? 'Czekamy' : 'Czysto' ?></span>
                        </div>
                    </div>
                </article>

                <!-- Karta listy składu -->
                <section class="locker-squad-section" aria-labelledby="locker-squad-heading">
                    <header class="locker-squad-header">
                        <div class="locker-squad-title-group">
                            <h2 id="locker-squad-heading" class="locker-squad-title">
                                LISTA SKŁADU (<?= $slotsFilled ?>/<?= $slotsTotal ?>)
                            </h2>
                            <p class="locker-squad-subtitle">
                                <?php if ($costPerPerson > 0): ?>
                                    Rozliczenia na miejscu lub BLIK • Stawka: <?= $costPerPerson ?> PLN / os.
                                <?php else: ?>
                                    Zbiórka bezpłatna • Wstęp wolny (0 PLN)
                                <?php endif; ?>
                            </p>
                        </div>

                        <?php if ($canManage && $costPerPerson > 0): ?>
                            <button
                                type="button"
                                id="locker-ping-all-btn"
                                class="locker-ping-all-btn"
                                data-remind-all
                                data-game-id="<?= $activeGameId ?>"
                                <?= $unpaidCount === 0 ? 'hidden' : '' ?>
                            >
                                <span aria-hidden="true">🔔</span>
                                <span id="locker-ping-all-label">PRZYPOMNIJ DŁUŻNIKOM (<?= $unpaidCount ?>)</span>
                            </button>
                        <?php endif; ?>
                    </header>

                    <div class="locker-squad-columns" aria-hidden="true">
                        <span>LP. &amp; ZAWODNIK</span>
                        <span><?= $costPerPerson > 0 ? 'STATUS PŁATNOŚCI' : 'STATUS OBECNOŚCI' ?></span>
                        <span>ZGŁOSZENIE / ADNOTACJA</span>
                        <span>AKCJA</span>
                    </div>

                    <ul class="locker-squad-list">
                        <?php foreach ($squad as $member): ?>
                            <?php
                                $isPaid = !empty($member['paid']);
                                $isMe = !empty($member['isMe']);
                                $roleBadge = (string) ($member['roleBadge'] ?? '');
                                $memberUserId = (int) ($member['userId'] ?? 0);
                                $showPaymentToggle = $canManage && $costPerPerson > 0 && $memberUserId > 0;
                            ?>
                            <li
                                class="locker-squad-row<?= !$isPaid ? ' is-unpaid' : '' ?><?= $isMe ? ' is-me' : '' ?><?= $showPaymentToggle ? ' is-manageable' : '' ?>"
                                data-participant-user-id="<?= $memberUserId ?>"
                            >
                                <div class="squad-player-cell">
                                    <span class="squad-slot-num"><?= htmlspecialchars((string) $member['slot'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="squad-initials" aria-hidden="true"><?= htmlspecialchars((string) $member['initials'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <div class="squad-name-wrap">
                                        <div class="squad-name-line">
                                            <strong class="squad-nickname"><?= htmlspecialchars((string) $member['nickname'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <?php if ($roleBadge !== ''): ?>
                                                <span class="squad-role-badge"><?= htmlspecialchars($roleBadge, ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                            <?php if ($isMe): ?>
                                                <span class="squad-me-badge">TY</span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="squad-note-mobile"><?= htmlspecialchars((string) $member['note'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </div>

                                <div class="squad-status-cell">
                                    <span class="squad-status-badge<?= $isPaid ? ' is-paid' : ' is-waiting' ?>" data-payment-status-badge>
                                        <?= htmlspecialchars((string) $member['statusLabel'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </div>

                                <div class="squad-note-cell">
                                    <span><?= htmlspecialchars((string) $member['note'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>

                                <div class="squad-action-cell">
                                    <?php if ($showPaymentToggle): ?>
                                        <div class="squad-manage-actions">
                                            <button
                                                type="button"
                                                class="locker-ping-btn"
                                                data-remind-user="<?= $memberUserId ?>"
                                                data-game-id="<?= $activeGameId ?>"
                                                <?= $isPaid ? 'hidden' : '' ?>
                                            >
                                                <span aria-hidden="true">🔔</span>
                                                <span>PRZYPOMNIJ</span>
                                            </button>
                                            <form method="POST" action="/locker-room" class="locker-payment-form" data-async-payment-form>
                                                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="game_id" value="<?= $activeGameId ?>">
                                                <input type="hidden" name="action" value="toggle_paid">
                                                <input type="hidden" name="participant_user_id" value="<?= $memberUserId ?>">
                                                <input type="hidden" name="paid" value="<?= $isPaid ? '0' : '1' ?>">
                                                <button type="submit" class="locker-payment-btn<?= $isPaid ? ' is-undo' : '' ?>">
                                                    <span aria-hidden="true"><?= $isPaid ? '↩' : '✔' ?></span>
                                                    <span><?= $isPaid ? 'COFNIJ WPŁATĘ' : 'POTWIERDŹ' ?></span>
                                                </button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span class="squad-settled-text<?= !$isPaid ? ' is-waiting' : '' ?>"><?= htmlspecialchars((string) $member['actionLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>

                        <?php
                            $emptySlotsCount = max(0, $slotsTotal - $slotsFilled);
                            $visibleEmptySlots = $emptySlotsCount <= 5 ? $emptySlotsCount : 4;
                            $hiddenEmptySlots = max(0, $emptySlotsCount - $visibleEmptySlots);
                        ?>
                        <?php for ($i = 1; $i <= $visibleEmptySlots; $i++): ?>
                            <?php $emptySlotNumber = str_pad((string) ($slotsFilled + $i), 2, '0', STR_PAD_LEFT); ?>
                            <li class="locker-squad-row is-empty-slot">
                                <div class="squad-player-cell">
                                    <span class="squad-slot-num"><?= $emptySlotNumber ?></span>
                                    <span class="squad-initials is-empty" aria-hidden="true">+</span>
                                    <div class="squad-name-wrap">
                                        <strong class="squad-nickname is-empty">WOLNE MIEJSCE</strong>
                                    </div>
                                </div>
                                <div class="squad-status-cell">
                                    <span class="squad-status-badge is-open">OTWARTY SLOT</span>
                                </div>
                                <div class="squad-note-cell">
                                    <span>Czeka na kolejnego gracza</span>
                                </div>
                                <div class="squad-action-cell">
                                    <a href="/game/<?= $activeGameId ?>" class="squad-empty-link">KARTA GRY →</a>
                                </div>
                            </li>
                        <?php endfor; ?>

                        <?php if ($hiddenEmptySlots > 0): ?>
                            <li class="locker-empty-summary">
                                + <?= $hiddenEmptySlots ?> kolejnych wolnych miejsc (łącznie <?= $emptySlotsCount ?> wolnych w składzie)
                            </li>
                        <?php endif; ?>
                    </ul>

                    <?php if ($isCurrentUserParticipant): ?>
                        <div class="locker-leave-bar">
                            <?php if ($canLeave): ?>
                                <p class="locker-leave-hint">
                                    Nie możesz przyjść? Wypisz się przed startem, aby zwolnić miejsce dla kolejnej osoby.
                                </p>
                                <form method="POST" action="/locker-room" class="locker-leave-form">
                                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="game_id" value="<?= $activeGameId ?>">
                                    <input type="hidden" name="action" value="leave_game">
                                    <button type="submit" class="locker-leave-btn">
                                        <span aria-hidden="true">↪</span>
                                        <span><?= $currentUserStatus === 'bench' ? 'WYPISZ SIĘ Z ŁAWKI' : 'WYPISZ SIĘ Z USTAWKI' ?></span>
                                    </button>
                                </form>
                            <?php elseif ($leaveBlockedReason !== null): ?>
                                <p class="locker-leave-hint">
                                    <span aria-hidden="true">🔒</span>
                                    <span><?= htmlspecialchars($leaveBlockedReason, ENT_QUOTES, 'UTF-8') ?></span>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </div>

            <!-- Prawa kolumna (mobile pod kartą meczu / nad składem lub pod nim): Organizator BLIK, Ławka, Regulamin -->
            <aside class="locker-side-column">
                <!-- Karta organizatora i numer BLIK -->
                <section class="locker-organizer-card" aria-labelledby="locker-organizer-heading">
                    <header class="locker-side-header">
                        <h2 id="locker-organizer-heading" class="locker-side-title">ORGANIZATOR ZRZUTKI</h2>
                        <?php if ($roleContextBadge !== ''): ?>
                            <span class="locker-role-pill"><?= htmlspecialchars($roleContextBadge, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </header>

                    <div class="organizer-person-row">
                        <span class="organizer-initials" aria-hidden="true"><?= htmlspecialchars((string) ($organizer['initials'] ?? 'SK'), ENT_QUOTES, 'UTF-8') ?></span>
                        <div>
                            <strong class="organizer-nickname"><?= htmlspecialchars((string) ($organizer['nickname'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                            <span class="organizer-role"><?= htmlspecialchars((string) ($organizer['role'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>

                    <p class="organizer-note">„<?= htmlspecialchars((string) ($organizer['note'] ?? ''), ENT_QUOTES, 'UTF-8') ?>”</p>

                    <div class="organizer-blik-box">
                        <div>
                            <span class="blik-caption">ZRZUTKA BLIKIEM NA NR:</span>
                            <strong class="blik-number" id="blik-phone-value"><?= htmlspecialchars((string) ($organizer['blikPhone'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                        <?php if ($costPerPerson > 0): ?>
                            <button
                                type="button"
                                class="locker-copy-btn"
                                data-copy-text="<?= htmlspecialchars((string) ($organizer['blikPhone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            >
                                <span aria-hidden="true">📋</span>
                                <span>KOPIUJ NUMER</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Ławka rezerwowych -->
                <section class="locker-bench-card" aria-labelledby="locker-bench-heading">
                    <header class="locker-side-header">
                        <h2 id="locker-bench-heading" class="locker-side-title">ŁAWKA REZERWOWYCH</h2>
                        <span class="locker-bench-count"><?= count($bench) ?> W GOTOWOŚCI</span>
                    </header>

                    <?php if ($bench === []): ?>
                        <p class="locker-bench-empty">Brak osób na ławce rezerwowych.</p>
                    <?php else: ?>
                        <ul class="locker-bench-list">
                            <?php foreach ($bench as $reserve): ?>
                                <li class="locker-bench-item">
                                    <div class="bench-player-info">
                                        <span class="bench-code"><?= htmlspecialchars((string) $reserve['code'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <div>
                                            <strong class="bench-nickname"><?= htmlspecialchars((string) $reserve['nickname'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <span class="bench-note"><?= htmlspecialchars((string) $reserve['note'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if (!$isCurrentUserParticipant): ?>
                        <form method="POST" action="/locker-room" class="locker-bench-form">
                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="game_id" value="<?= $activeGameId ?>">
                            <input type="hidden" name="action" value="join_bench">
                            <button type="submit" class="locker-join-bench-btn">+ DOPISZ SIĘ DO REZERWY</button>
                        </form>
                    <?php endif; ?>
                </section>

                <!-- Regulamin szatni -->
                <section class="locker-rules-card" aria-labelledby="locker-rules-heading">
                    <header class="locker-side-header">
                        <h2 id="locker-rules-heading" class="locker-side-title">
                            <span aria-hidden="true">ℹ️</span>
                            <span>REGULAMIN SZATNI</span>
                        </h2>
                    </header>

                    <ol class="locker-rules-list">
                        <?php foreach ($rules as $index => $rule): ?>
                            <li class="locker-rule-item">
                                <strong class="locker-rule-title">
                                    <span class="locker-rule-num">0<?= $index + 1 ?></span>
                                    <span><?= htmlspecialchars((string) $rule['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                </strong>
                                <p class="locker-rule-desc"><?= htmlspecialchars((string) $rule['desc'], ENT_QUOTES, 'UTF-8') ?></p>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </section>
            </aside>
        </div>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/components/nav.html.php'; ?>
    <script src="/js/theme.js" defer></script>
    <script src="/js/locker-room.js?v=<?= (int) filemtime(dirname(__DIR__) . '/js/locker-room.js') ?>" defer></script>
</body>
</html>
