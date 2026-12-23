<?php
$shareUrl = trim((string) ($shareUrl ?? ''));
if ($shareUrl !== '' && str_starts_with($shareUrl, '/')) {
    $baseAppUrl = rtrim((string) (\App\Core\Bootstrap::config('app')['url'] ?? ''), '/');
    $shareUrl = $baseAppUrl !== '' ? ($baseAppUrl . $shareUrl) : url($shareUrl);
}
$shareAppName = (string) ($appName ?? 'COLLABZA');
$shareTitle = trim((string) ($shareTitle ?? $shareAppName));
$shareText = trim((string) ($shareText ?? 'Check this out on ' . $shareAppName));
$shareLabel = trim((string) ($shareLabel ?? 'Share'));
$shareClass = trim((string) ($shareClass ?? 'btn btn-secondary btn-sm'));
?>
<?php if ($shareUrl !== ''): ?>
    <button
        type="button"
        class="<?= e($shareClass) ?> share-action-btn"
        data-share-url="<?= e($shareUrl) ?>"
        data-share-title="<?= e($shareTitle) ?>"
        data-share-text="<?= e($shareText) ?>"
        aria-label="<?= e($shareLabel) ?>"
    >
        <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" style="margin-right:0.35rem;flex-shrink:0;">
            <circle cx="18" cy="5" r="3" fill="none" stroke="currentColor" stroke-width="1.9"></circle>
            <circle cx="6" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.9"></circle>
            <circle cx="18" cy="19" r="3" fill="none" stroke="currentColor" stroke-width="1.9"></circle>
            <path d="M8.59 13.51l6.83 3.98M15.41 6.51L8.59 10.49" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"></path>
        </svg>
        <span><?= e($shareLabel) ?></span>
    </button>
    <span class="badge share-feedback-badge" data-share-status hidden aria-live="polite">Link copied</span>
<?php endif; ?>
