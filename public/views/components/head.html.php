<?php
$resolvedTitle = (string) ($pageTitle ?? 'DoGrywka');
$loadFonts = !isset($includeFonts) || (bool) $includeFonts;
$loadLeaflet = !empty($includeLeaflet);
$metaCsrfToken = is_string($csrfToken ?? null) ? trim($csrfToken) : '';
$styleFile = dirname(__DIR__, 2) . '/css/style.css';
$styleVersion = is_file($styleFile) ? (int) filemtime($styleFile) : 1;
$notificationsJsFile = dirname(__DIR__, 2) . '/js/notifications.js';
$notificationsJsVersion = is_file($notificationsJsFile) ? (int) filemtime($notificationsJsFile) : 1;
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php if ($metaCsrfToken !== ''): ?>
    <meta name="csrf-token" content="<?= htmlspecialchars($metaCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
<?php endif; ?>
    <title><?= htmlspecialchars($resolvedTitle, ENT_QUOTES, 'UTF-8') ?></title>
<?php if ($loadFonts): ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<?php endif; ?>
    <!-- Skrypt anty-FOUC zapobiegający mignięciu motywu -->
    <script>
        (function() {
            var saved = localStorage.getItem('theme');
            var theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
<?php if ($loadLeaflet): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<?php endif; ?>
    <link rel="stylesheet" href="/css/style.css?v=<?= $styleVersion ?>">
    <script src="/js/notifications.js?v=<?= $notificationsJsVersion ?>" defer></script>
</head>
