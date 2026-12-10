<?php $flashGroups = flashes(); ?>
<?php if ($flashGroups !== []): ?>
    <div class="alert-stack" role="status" aria-live="polite">
        <?php foreach ($flashGroups as $flashType => $flashMessages): ?>
            <?php foreach ($flashMessages as $flashMessage): ?>
                <div class="alert alert-<?= e(in_array($flashType, ['success', 'error', 'warning', 'info'], true) ? $flashType : 'info') ?>">
                    <?= e($flashMessage) ?>
                </div>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
