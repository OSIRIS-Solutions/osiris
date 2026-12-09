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
            <?php if (!$editing): ?>
                <section class="col-12" data-existing-cooperations hidden data-labels="<?= e(je([
                    'loading' => t('cooperations.existing_loading'),
                    'empty' => t('cooperations.no_cooperations'),
                    'error' => t('cooperations.existing_error'),
                ])) ?>">
                    <div class="card primary">
                        <h3 class="title"><?= t('cooperations.existing_title') ?></h3>
                        <p data-existing-status role="status" class="mb-0"></p>
                        <ul data-existing-list class="mb-0" hidden></ul>
                    </div>
                </section>
            <?php endif; ?>
        </div>
        <div class="bottom-buttons d-flex gap-10">
            <button class="btn success" type="submit" <?= $config->errors ? 'disabled' : '' ?>>
                <i class="ph ph-floppy-disk"></i> <?= t('action.save') ?>
            </button>
            <a class="btn" href="<?= ROOTPATH ?>/cooperations<?= $editing ? '/view/' . e($form['_id']) : '' ?>"><?= t('action.cancel') ?></a>
        </div>
    </form>

</div>
<?php if (!$editing): ?>
    <script src="<?= ROOTPATH ?>/js/cooperation-form.js?v=<?= OSIRIS_BUILD ?>" defer></script>
<?php endif; ?>
