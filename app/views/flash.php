<?php $messages = flashes(); ?>
<?php if ($messages !== []): ?>
    <div class="alert-stack" role="status" aria-live="polite">
        <?php foreach ($messages as $type => $items): ?>
            <?php foreach ($items as $message): ?>
                <div class="alert alert-<?= e(in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info') ?>">
                    <?= e($message) ?>
                </div>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
