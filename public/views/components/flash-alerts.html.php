<?php
$flashError = isset($errorMessage) && is_string($errorMessage) && $errorMessage !== '' ? $errorMessage : null;
$flashSuccess = null;
foreach ([$successMessage ?? null, $statusMessage ?? null, $actionMessage ?? null] as $flashCandidate) {
    if (is_string($flashCandidate) && $flashCandidate !== '') {
        $flashSuccess = $flashCandidate;
        break;
    }
}
$flashWarning = isset($warningMessage) && is_string($warningMessage) && $warningMessage !== '' ? $warningMessage : null;
?>
<?php if ($flashError !== null): ?>
    <div class="auth-alert auth-alert-error" role="alert">
        <span class="alert-icon" aria-hidden="true">⚠️</span>
        <span class="alert-message"><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
<?php elseif ($flashSuccess !== null): ?>
    <div class="auth-alert auth-alert-success" role="status">
        <span class="alert-icon" aria-hidden="true">✔</span>
        <span class="alert-message"><?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
<?php endif; ?>

<?php if ($flashWarning !== null): ?>
    <div class="auth-alert auth-alert-error" role="status">
        <span class="alert-icon" aria-hidden="true">ℹ️</span>
        <span class="alert-message"><?= htmlspecialchars($flashWarning, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
<?php endif; ?>
