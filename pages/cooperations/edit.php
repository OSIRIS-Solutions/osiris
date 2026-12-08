<?php

/** Create or edit an independent cooperation using its configured form. */
include_once BASEPATH . '/header-editor.php';
require_once BASEPATH . '/php/Modules.php';

$form = DB::doc2Arr($cooperation);
$editing = isset($form['_id']);
$formaction = ROOTPATH . '/crud/cooperations/' . ($editing ? 'update/' . $form['_id'] : 'create');
$fields = Cooperations::visibleFields($osiris);
$config = Cooperations::builder();
$config->errors = $config->validateSchema($fields);
$fields = $config->availableFields($fields);
$Modules = new Modules($form, entity: 'cooperations');
$Modules->setFields($fields);
?>
<div class="container w-800 mw-full">
    <h1><i class="ph-duotone ph-handshake"></i> <?= e(t($editing ? 'cooperations.edit' : 'cooperations.new')) ?></h1>
    <?php if ($editing): ?>
        <h2 class="subtitle"><?= e(Cooperations::title($cooperation, $osiris)) ?></h2>
    <?php endif; ?>

    <?php include BASEPATH . '/components/form-builder-errors.php'; ?>
    <form action="<?= e($formaction) ?>" method="post" id="cooperation-form">
        <div id="data-modules" class="row row-eq-spacing">
            <?php $Modules->render_form($fields); ?>
        </div>
        <div class="bottom-buttons d-flex gap-10">
            <button class="btn success" type="submit" <?= $config->errors ? 'disabled' : '' ?>>
                <i class="ph ph-floppy-disk"></i> <?= t('action.save') ?>
            </button>
            <a class="btn" href="<?= ROOTPATH ?>/cooperations"><?= t('action.cancel') ?></a>
            <?php if ($editing): ?>
                <a class="btn text-danger ml-auto" href="#deleteCooperationModal"><i class="ph ph-trash"></i> <?= t('action.delete') ?></a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($editing): ?>
        <div class="modal" id="deleteCooperationModal" tabindex="-1" role="dialog" aria-labelledby="delete-cooperation-title">
            <div class="modal-dialog"><div class="modal-content">
                <a href="#close-modal" class="close" aria-label="<?= e(t('action.close')) ?>">&times;</a>
                <h2 id="delete-cooperation-title"><?= t('action.delete') ?></h2>
                <p><?= e(t('cooperations.delete_confirm')) ?></p>
                <form action="<?= ROOTPATH ?>/crud/cooperations/delete/<?= e($form['_id']) ?>" method="post">
                    <button class="btn danger" type="submit"><i class="ph ph-trash"></i> <?= t('action.delete') ?></button>
                    <a class="btn" href="#close-modal"><?= t('action.cancel') ?></a>
                </form>
            </div></div>
        </div>
    <?php endif; ?>
</div>
