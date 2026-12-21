<?php
$flashSuccess = flash('success');
$flashError = flash('error');
$flashInfo = flash('info');
?>
<?php if ($flashSuccess || $flashError || $flashInfo): ?>
<div class="container">
    <?php if ($flashSuccess): ?>
        <div class="alert alert-success" role="status"><?= e($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if ($flashInfo): ?>
        <div class="alert alert-info" role="status"><?= e($flashInfo) ?></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-warning" role="alert"><?= e($flashError) ?></div>
    <?php endif; ?>
</div>
<?php endif; ?>
