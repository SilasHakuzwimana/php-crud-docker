<?php /** @var array|null $flash */ ?>
<?php if ($flash): ?>
    <div class="alert toast alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"
         id="flash" role="status" aria-live="polite">
        <span><?= e($flash['message']) ?></span>
        <button type="button" class="toast-close" aria-label="Dismiss notification">&times;</button>
    </div>
<?php endif; ?>
