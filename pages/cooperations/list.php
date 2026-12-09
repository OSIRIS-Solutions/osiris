<?php

/** All cooperation sources, displayed through a read-only common representation. */
?>
<h1><i class="ph-duotone ph-handshake"></i> <?= t('admin.cooperations') ?></h1>

<?php if ($Settings->hasPermission('cooperations.edit')): ?>
    <div class="btn-toolbar my-20">
        <a class="btn primary" href="<?= ROOTPATH ?>/cooperations/new"><i class="ph ph-plus"></i> <?= t('cooperations.new') ?></a>
    </div>
<?php endif; ?>

<?php include BASEPATH . '/components/cooperation-overview.php'; ?>
