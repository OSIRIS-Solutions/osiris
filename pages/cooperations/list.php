<?php

/** All cooperation sources, displayed through a read-only common representation. */
?>
<h1><i class="ph-duotone ph-handshake"></i> <?= t('admin.cooperations') ?></h1>

<div class="btn-toolbar my-20">
    <?php if ($Settings->hasPermission('cooperations.edit')): ?>
        <a class="btn primary" href="<?= ROOTPATH ?>/cooperations/new"><i class="ph ph-plus"></i> <?= t('cooperations.new') ?></a>
    <?php endif; ?>
    <a class="btn" href="<?= ROOTPATH ?>/cooperations/statistics"><i class="ph ph-chart-line-up"></i> <?= t('common.statistics') ?></a>
</div>

<?php include BASEPATH . '/components/cooperation-overview.php'; ?>
