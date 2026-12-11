<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) ($pageTitle ?? 'DoGrywka - Pomoc i FAQ'), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Permanent+Marker&display=swap" rel="stylesheet">
    <!-- Skrypt anty-FOUC zapobiegający mignięciu motywu -->
    <script>
        (function() {
            var saved = localStorage.getItem('theme');
            var theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    <link rel="stylesheet" href="/css/style.css?v=<?= (int) filemtime(dirname(__DIR__) . '/css/style.css') ?>">
</head>
<body class="faq-body">
    <?php $sections = $faqSections ?? []; ?>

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

    <main class="faq-main">
        <section class="faq-hero" aria-labelledby="faq-page-title">
            <div class="faq-badge">
                <span class="season-dot" aria-hidden="true">•</span>
                <span>POMOC // ZASADY REJONU</span>
            </div>
            <h1 id="faq-page-title" class="faq-title">Częste pytania i zasady boiska</h1>
            <p class="faq-subtitle">
                Wszystko o dołączaniu do ustawek w Krakowie, zrzutkach BLIK, obecności oraz kulturze gry na orlikach i halach.
            </p>

            <?php if (!empty($sections)): ?>
                <nav class="faq-quick-nav" aria-label="Szybka nawigacja po sekcjach FAQ">
                    <?php foreach ($sections as $section): ?>
                        <?php
                            $sectionId = (string) ($section['id'] ?? 'sekcja');
                            $sectionTitle = (string) ($section['title'] ?? '');
                        ?>
                        <a href="#<?= htmlspecialchars($sectionId, ENT_QUOTES, 'UTF-8') ?>" class="faq-quick-link">
                            <?= htmlspecialchars($sectionTitle, ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </section>

        <div class="faq-grid">
            <?php foreach ($sections as $sectionIndex => $section): ?>
                <?php
                    $sectionId = (string) ($section['id'] ?? ('sekcja-' . $sectionIndex));
                    $sectionTag = (string) ($section['tag'] ?? '');
                    $sectionTitle = (string) ($section['title'] ?? '');
                    $items = $section['items'] ?? [];
                ?>
                <section id="<?= htmlspecialchars($sectionId, ENT_QUOTES, 'UTF-8') ?>" class="faq-section-card" aria-labelledby="faq-heading-<?= htmlspecialchars($sectionId, ENT_QUOTES, 'UTF-8') ?>">
                    <header class="faq-section-header">
                        <span class="faq-section-tag"><?= htmlspecialchars($sectionTag, ENT_QUOTES, 'UTF-8') ?></span>
                        <h2 id="faq-heading-<?= htmlspecialchars($sectionId, ENT_QUOTES, 'UTF-8') ?>" class="faq-section-title">
                            <?= htmlspecialchars($sectionTitle, ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                    </header>

                    <div class="faq-items-list">
                        <?php foreach ($items as $itemIndex => $item): ?>
                            <?php
                                $question = (string) ($item['question'] ?? '');
                                $answer = (string) ($item['answer'] ?? '');
                                $isOpenAttr = ($sectionIndex === 0 && $itemIndex === 0) ? ' open' : '';
                            ?>
                            <details class="faq-item"<?= $isOpenAttr ?>>
                                <summary class="faq-question">
                                    <span><?= htmlspecialchars($question, ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="faq-chevron" aria-hidden="true">+</span>
                                </summary>
                                <p class="faq-answer"><?= htmlspecialchars($answer, ENT_QUOTES, 'UTF-8') ?></p>
                            </details>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>

        <section class="faq-cta-card" aria-label="Szybkie przejścia">
            <div class="faq-cta-text">
                <h2 class="faq-cta-title">Gotowy na granie?</h2>
                <p class="faq-cta-desc">Sprawdź najbliższe zbiórki w Krakowie albo wróć do panelu logowania.</p>
            </div>
            <div class="faq-cta-actions">
                <a href="/region" class="faq-cta-btn faq-cta-btn-primary">Mapa Rejonu</a>
                <a href="/login" class="faq-cta-btn faq-cta-btn-secondary">Logowanie</a>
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
