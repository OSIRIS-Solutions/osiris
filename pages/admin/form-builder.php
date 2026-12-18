<?php

/**
 * Form Builder
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026  Julia Koblitz, OSIRIS Solutions GmbH
 *
 * @package     OSIRIS
 * @since       1.5.1
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */
include_once BASEPATH . '/header-editor.php';
$systemFields = FormBuilder::systemFieldsFor($fields, $config->systemFields);
$fields = FormBuilder::prepareFields($fields, $systemFields);
$fields = $config->availableFields($fields);

?>

<style>
    /* Leichtes Layout-Tuning auf Basis Bootstrap-Klassen */
    body {
        background: #f7f7fb
    }

    .subtitle {
        text-transform: none;
    }

    .editor-header {
        position: sticky;
        top: 0;
        z-index: 10;
        background: #fff;
    }

    .editor-header .btn {
        margin-left: .5rem
    }

    .panel {
        border: var(--border-width) solid var(--border-color);
        border-radius: .5rem;
        background: #fff
    }

    .panel .card-header {
        background: #fff;
    }

    .droparea {
        min-height: 320px;
        border: 2px dashed #e5e7eb;
        border-radius: .5rem;
        background: #fff;
    }

    .row.row-eq-spacing.droparea {
        padding: 1rem 1rem 4rem;
        margin: 0;
        position: relative;
    }

    .row.row-eq-spacing.droparea::after {
        content: "<?= t('admin.select_fields_on_the_left_and_place_them_here') ?>";
        position: absolute;
        bottom: 10px;
        left: 50%;
        transform: translateX(-50%);
        text-align: center;
        color: var(--muted-color);
        font-size: 1rem;

    }


    .canvas-item,
    #canvas-list .drag-item {
        border: var(--border-width) solid var(--border-color);
        border-radius: .5rem;
        padding: .75rem;
        background: #fff;
        margin-bottom: .75rem;
        display: flex;
        gap: .75rem;
        align-items: center;
        width: 100%;
    }

    .canvas-item .handle {
        width: 8px;
        align-self: stretch;
        border-right: 1px dashed var(--border-color)
    }

    .canvas-item .title,
    #canvas-list .drag-item span {
        font-weight: 600;
        font-size: 1.4rem;
    }

    .canvas-item .subtitle {
        font-size: .875rem;
        color: #6b7280;
        margin-top: -0.5rem;
    }

    .canvas-item .actions .btn {
        margin-left: .25rem
    }

    .canvas-item .icon {
        color: var(--primary-color);
        opacity: 0.7;
        font-size: 1.6rem;
        /* height: 2rem; */
    }

    #canvas-list .drag-item::before {
        content: "\E3D6";
        font-family: var(--icon-font);
        font-size: 1.6rem;
        color: var(--primary-color);
        /* opacity: 0.3; */
        margin-right: .5rem;
        margin-left: .2rem;
    }

    .is-selected {
        outline: 2px solid var(--primary-color);
    }

    .list-group li {
        cursor: grab;
        border-top: var(--border-width) solid var(--border-color) !important;
        margin-top: -1px;
        /* display: flex;
        justify-content: space-between;
        align-items: center; */
    }

    .list-group li .badge {
        font-size: .75rem
    }

    .list-group li.dragging {
        background: #f3f4f6;
        border-top-width: 1px;
    }

    .sticky-footer {
        position: sticky;
        bottom: 0;
        background: #fff;
        padding: .75rem
    }

    .pillbar {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem;
        padding: .5rem 0;
    }

    a.tag {
        cursor: pointer;
        font-size: .75rem
    }

    a.tag.active {
        background-color: var(--primary-color-30);
    }

    .sticky-panel {
        position: sticky;
        top: 8rem;
        max-height: calc(100vh - 10rem);
        overflow-y: auto;
    }

    #catalog-search-header {
        position: sticky;
        top: 0rem;
        z-index: 1000;
        background: white;
        margin: 0rem -2rem;
        padding: 2rem 2rem 1rem;
        border-bottom: var(--border-width) solid var(--border-color);
    }


    .form-help {
        display: none;
        position: absolute;
        right: 2rem;
        /* in d-flex row sitzt es angenehm rechts */
        top: 100%;
        margin-top: -.75rem;
        max-width: 28rem;
        z-index: 10;
        background: var(--signal-color-very-light);
        border: var(--border-width) solid var(--signal-color);
        border-radius: .5rem;
        box-shadow: 0 6px 20px rgba(0, 0, 0, .08);
        padding: .5rem .75rem;
        font-size: 1rem;
        color: #374151;
    }

    .data-module:focus-within .form-help {
        display: block;
    }

    /* kleine Pfeilspitze */
    .form-help::before {
        content: "";
        position: absolute;
        right: .75rem;
        top: -13px;
        border: 6px solid transparent;
        border-bottom-color: var(--signal-color);
    }

    .form-help::after {
        content: "";
        position: absolute;
        right: .75rem;
        top: -11px;
        border: 6px solid transparent;
        border-bottom-color: var(--signal-color-very-light);
    }

    label.has-help::before {
        content: "\E2CE";
        font-family: var(--icon-font);
        font-size: .85em;
        margin-right: .4rem;
        color: var(--signal-color);
        cursor: help;
    }

    /* Mobile: Hilfe unter das Feld in den Fluss setzen */
    @media (max-width: 576px) {
        .form-help {
            position: static;
            display: none;
            margin-top: .25rem;
        }

        .data-module:focus-within .form-help {
            display: block;
        }
    }


    .custom-checkbox label:before {
        border-radius: 50%;
    }
</style>


<div class="modal" id="preview" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content bg-white">
            <button type="button" data-dismiss="modal" class="close" role="button" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <div id="field-preview"></div>
            <div class="text-right mt-20">
                <button class="btn mr-5" type="button" data-dismiss="modal"><?= t('action.close') ?></button>
            </div>
        </div>
    </div>
</div>

<div class="modal" id="field-props-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content bg-white">
            <button type="button" data-dismiss="modal" class="close" role="button" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h2 class="title">
                <?= t('admin.field_properties') ?>
            </h2>

            <!-- required: cannot be saved without a value -->
            <!-- recommended: influences the quality score of the entry -->
            <p>
                <?= t('admin.required_fields_must_be_filled_in_by_the_user_otherwise_the_form_cannot_be') ?>
            </p>

            <p>
                <?= t('admin.recommended_fields_are_highlighted_but_not_mandatory_they_will_in_the_futur') ?>
            </p>

            <div class="alert signal my-20">
                <?=t('admin.recommended_fields_have_currently_no_impact_but_are_here_in_preparation_for')?>
            </div>

            <p>
                <?= t('admin.please_be_aware_that_the_portfolio_setting_only_affects_the_visibility_in_t') ?>
            </p>

            <div class="text-right mt-20">
                <button class="btn mr-5" type="button" data-dismiss="modal"><?= t('action.close') ?></button>
            </div>
        </div>
    </div>
</div>

<div class="modal" id="form-preview" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content bg-white">
            <button type="button" data-dismiss="modal" class="close" role="button" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h2 class="title">
                <?= t('admin.form_preview') ?>: <?= lang($type['name'] ?? $type['id'], $type['name_de'] ?? null) ?>
            </h2>
            <div id="data-modules" class="row row-eq-spacing">
            </div>
            <div class="text-right mt-20">
                <button class="btn mr-5" type="button" data-dismiss="modal"><?= t('action.close') ?></button>
            </div>
        </div>
    </div>
</div>


<?php if ($config->canBeCopied): ?>
<div class="modal" id="load-form" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content bg-white">
            <button type="button" data-dismiss="modal" class="close" role="button" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h2 class="title">
                <?= t('admin.load_form') ?>
            </h2>

            <p class="text-muted">
                <?= t('admin.select_a_form_to_load_its_fields_into_the_builder') ?>
            </p>

            <form action="#" method="GET">
                <div class="form-group">
                    <label for="load-form-select"><?= t('admin.select_form') ?></label>
                    <select id="load-form-select" class="form-control" name="copy" required>
                        <option value="" disabled selected><?= t('admin.select_a_form') ?></option>
                        <?php 
                        $formTypes = $osiris->adminTypes->find(['id' => ['$ne' => $type['id']]])->toArray();
                        $currentParent = $type['parent'] ?? null;
                        usort($formTypes, static function ($a, $b) use ($currentParent) {
                            $parentOrder = (($b['parent'] ?? null) === $currentParent)
                                <=> (($a['parent'] ?? null) === $currentParent);
                            return $parentOrder ?: strcasecmp(
                                lang($a['name'], $a['name_de'] ?? null),
                                lang($b['name'], $b['name_de'] ?? null)
                            );
                        });

                        foreach ($formTypes as $at): ?>
                            <option value="<?= $at['id'] ?>"><?= lang($at['name'], $at['name_de'] ?? null) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <p class="text-signal">
                    <i class="ph ph-info"></i>
                    <?= t('admin.this_will_load_the_select_form_into_the_builder_however_as_long_as_you_do_n') ?>
                </p>

                <button class="btn signal">
                    <i class="ph ph-download-simple"></i>
                    <?= t('admin.load_form') ?>
                </button>
            </form>
            <div class="text-right mt-20">
                <button class="btn mr-5" type="button" data-dismiss="modal"><?= t('action.close') ?></button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>


<div class="btn-toolbar float-right">
    <?php if ($config->canBeCopied): ?>
    <a class="btn" href="#load-form">
        <i class="ph ph-download-simple"></i>
        <?= t('admin.load_form') ?>
    </a>
    <?php endif; ?>
    <a class="btn" href="<?= $config->backUrl ?>">
        <i class="ph ph-x"></i>
        <?= t('action.cancel') ?>
    </a>
</div>

<a href="<?= $config->backUrl ?>">
    <i class="ph ph-arrow-left"></i>
    <?= t('admin.back_to_configuration') ?>
</a>

<h1 class="m-0">
    <?= t('admin.form_builder') ?>
</h1>

<ul class="breadcrumb category" style="--highlight-color:<?= $parent['color'] ?? '' ?>">
    <?php if (isset($parent)): ?>
    <li>
        <a href="<?= ROOTPATH ?>/admin/categories/<?= $t ?>" class="colorless">
            <?= lang($parent['name'], $parent['name_de'] ?? null) ?>
        </a>
    </li>
    <?php endif; ?>
    <li>
        <a href="<?= $config->backUrl ?>" class="colorless">
            <?= lang($type['name'] ?? '', $type['name_de'] ?? null) ?>
        </a>
    </li>
</ul>

<?php if ($copy && $config->canBeCopied) { ?>
    <div class="alert info">
        <?= t('admin.you_have_loaded_the_fields_from_the_following_activity_into_your_working_sp') ?>: <strong><?= lang($copy['name'], $copy['name_de'] ?? null) ?></strong>.
        <br>
        <?= t('admin.once_you_save_the_form_it_will_overwrite_the_fields_of_this_activity') ?>
    </div>
<?php } ?>


<form id="activity-form" action="<?= $config->redirectUrl; ?>" method="post">
    <?php include BASEPATH . '/components/form-builder-errors.php'; ?>
    <input type="hidden" name="activityType" value="<?= $type['id'] ?>">
    <input type="hidden" name="schema" id="schema">

    <div class="row row-eq-spacing">
        <!-- KATALOG (links) -->
        <div class="col-4" id="catalog-panel">
            <div class="panel card catalog sticky-panel pt-0">
                <div class="card-header" id="catalog-search-header">
                    <input id="catalog-search" type="search" class="form-control" placeholder="<?= t('admin.search_in_fields') ?>">

                    <!-- Layout-Sektion -->
                    <div class="pillbar">
                        <a class="badge tag" data-tag="all"><?= t('common.all') ?></a>
                        <!-- <a class="badge tag" data-tag="layout">Layout</a> -->
                        <?php foreach ($config->tags as $tag): ?>
                            <a class="badge tag" data-tag="<?= $tag ?>"><?= localized(FormBuilder::$tagLabels[$tag]?? ucfirst($tag)) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- -->
                <div class="card-body py-10">
                    <div class="font-size-12 text-muted">Layout</div>
                    <ul id="catalog-layout" class="list-group mb-10">
                        <li class="drag-item"
                            data-tag="layout"
                            data-type="layout-heading" data-label="Überschrift">
                            <span><?= t('common.heading') ?></span>
                            <!-- <span class="badge bg-light ">H2–H4</span> -->
                        </li>
                        <li class="drag-item"
                            data-tag="layout"
                            data-type="layout-hr" data-label="Trennlinie">
                            <span><?= t('admin.horizontal_line') ?></span>
                        </li>
                        <li class="drag-item"
                            data-tag="layout"
                            data-type="layout-paragraph" data-label="Absatz">
                            <span><?= t('common.paragraph') ?></span>
                        </li>
                    </ul>

                    <div class="font-size-12 text-muted"><?= t('common.custom_fields') ?></div>
                    <ul id="catalog-custom" class="list-group mb-10">
                        <?php foreach ($config->modules as $id => $field) {
                            if ($field['type'] !== 'custom' || in_array($id, array_column($fields, 'id'))) {
                                continue;
                            }
                        ?>
                            <li class="drag-item"
                                data-type="custom"
                                data-id="<?= e($field['id']) ?>"
                                data-label="<?= e($field['name']) ?>"
                                data-label-de="<?= e($field['name_de'] ?? $field['name']) ?>">
                                <div class="d-flex justify-content-between">
                                    <span><?= lang($field['name'], $field['name_de'] ?? null) ?></span>
                                    <a class="preview" href="#preview"><i class="ph ph-question"></i></a>
                                </div>
                                <code class="badge"><?= $field['id'] ?></code>
                            </li>
                        <?php } ?>

                    </ul>

                    <div class="font-size-12 text-muted mt-10"><?= t('common.data_fields') ?></div>
                    <ul id="catalog-list" class="list-group mb-10">
                        <?php foreach ($config->modules as $id => $def):
                            // skip elements that are in the form already
                            if (in_array($id, array_column($fields, 'id'))) {
                                continue; // bereits im Formular enthalten
                            }
                            // skip elements that are hidden
                            if (($def['show'] ?? true) === false || $def['type'] === 'custom') {
                                continue;
                            }
                        ?>
                            <li class="drag-item"
                                data-type="field"
                                data-id="<?= e($id) ?>"
                                data-label="<?= e($def['label'] ?? $def['name']) ?>"
                                data-label-de="<?= e($def['label_de'] ?? '') ?>"
                                data-tags="<?= e($def['tags'] ?? '') ?>">
                                <div class="d-flex justify-content-between">
                                    <span><?= lang($def['name'] ?? $id, $def['name_de'] ?? null) ?></span>
                                    <a class="preview" href="#preview"><i class="ph ph-question"></i></a>
                                </div>
                                <code class="badge"><?= $id ?></code>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>

        <!-- PROPERTIES -->
        <div class="col-4 d-none" id="properties-panel">
            <div class="panel card sticky-panel">

                <button type="button" class="close" role="button" aria-label="Close" id="close-properties-btn">
                    <span aria-hidden="true">&times;</span>
                </button>
                <!-- <b><?= t('admin.properties_of') ?></b><br> -->
                <div class="title text-monospace" id="prop-id">
                </div>
                <div class="card-body">

                    <div class="action mb-20">
                        <button class="btn small danger" type="button" id="deleteSelection">
                            <i class="ph ph-trash"></i> <?= t('admin.delete_element') ?>
                        </button>
                    </div>

                    <p id="system-field-note" class="text-muted" hidden>
                        <i class="ph ph-lock-simple"></i>
                        <?= t('admin.system_field_can_be_moved_but_cannot_be_removed_or_hidden') ?>
                    </p>

                    <div id="props-field" style="display:none;">
                        <b>
                            <?= t('admin.overwrite_the_default_label') ?>
                        </b>
                        <div class="form-group">
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">EN</span>
                                </div>
                                <input type="text" class="form-control" placeholder="z. B. „Journal“" id="prop-label-en">
                            </div>
                            <div class="input-group mt-5">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">DE</span>
                                </div>
                                <input type="text" class="form-control" placeholder="z. B. Zeitschrift" id="prop-label-de">
                            </div>
                        </div>

                        <div class="form-group">
                            <b>
                                <?= t('admin.field_properties') ?>
                                <a href="#field-props-modal">
                                    <i class="ph ph-info"></i> 
                                </a>
                            </b>
                            <div class="custom-checkbox radio mt-10">
                                <input type="checkbox" id="prop-required" value="">
                                <label for="prop-required"><?= t('admin.required_field') ?></label>
                            </div>

                            <div class="custom-checkbox radio mt-10">
                                <input type="checkbox" id="prop-recommended" value="">
                                <label for="prop-recommended"><?= t('admin.recommended_field') ?></label>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="custom-switch">
                                <input type="checkbox" id="prop-portfolio" value="">
                                <label for="prop-portfolio"><?= t('admin.deliver_in_portfolio') ?></label>
                            </div>
                        </div>

                        <!-- role visibility -->
                        <div class="form-group">
                            <label class="font-weight-bold d-block mb-0"><?= t('admin.visible_for') ?></label>
                            <select id="prop-roles" class="form-control">
                                <option value="" selected><?= t('admin.all_roles') ?></option>
                                <?php foreach ($Settings->getRoles() as $role) {
                                    if ($role === 'user') continue; // skip user role since it basically means everyone
                                ?>
                                    <option value="<?= $role ?>"><?= ucfirst($role) ?></option>
                                <?php } ?>
                            </select>
                        </div>




                        <b>
                            <?= t('admin.help_text') ?>
                        </b>
                        <div class="form-group">
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">EN</span>
                                </div>
                                <textarea class="form-control" rows="1" placeholder="Short help text …" id="prop-help"></textarea>
                            </div>
                            <div class="input-group mt-5">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">DE</span>
                                </div>
                                <textarea class="form-control" rows="1" placeholder="Kurzer Hilfetext …" id="prop-help-de"></textarea>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="font-weight-bold d-block mb-0"><?= t('admin.width') ?></label>
                            <select class="form-control w-auto d-inline" id="prop-width">
                                <option value="" selected>Default</option>
                                <option value="12"><?= t('admin.full_width') ?></option>
                                <option value="9">3/4</option>
                                <option value="8">2/3</option>
                                <option value="6">1/2</option>
                                <option value="4">1/3</option>
                                <option value="3">1/4</option>
                            </select>
                            <small>
                                Default: <span id="default-width"></span>
                            </small>
                        </div>

                    </div>


                    <div id="props-heading" style="display:none;">

                        <div class="input-group form-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text">EN</span>
                            </div>
                            <input type="text" class="form-control" placeholder="z. B. „Journal“" id="prop-heading">
                        </div>
                        <div class="input-group form-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text">DE</span>
                            </div>
                            <input type="text" class="form-control" placeholder="z. B. Zeitschrift" id="prop-heading-de">
                        </div>

                        <!-- role visibility -->
                        <div class="form-group">
                            <label class="font-weight-bold d-block mb-0" for="prop-heading-roles"><?= t('admin.visible_for') ?></label>
                            <select id="prop-heading-roles" class="form-control">
                                <option value="" selected><?= t('admin.all_roles') ?></option>
                                <?php foreach ($Settings->getRoles() as $role) {
                                    if ($role === 'user') continue; // skip user role since it basically means everyone
                                ?>
                                    <option value="<?= $role ?>"><?= ucfirst($role) ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>

                    <div id="props-paragraph" style="display:none;">
                        <div class="form-group">
                            <label class="form-label">EN</label>
                            <textarea class="form-control" rows="4" placeholder="Text für Absatz …" id="prop-paragraph"></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">DE</label>
                            <textarea class="form-control" rows="4" placeholder="Text für Absatz …" id="prop-paragraph-de"></textarea>
                        </div>

                        <!-- role visibility -->
                        <div class="form-group">
                            <label class="font-weight-bold d-block mb-0" for="prop-paragraph-roles"><?= t('admin.visible_for') ?></label>
                            <select id="prop-paragraph-roles" class="form-control">
                                <option value="" selected><?= t('admin.all_roles') ?></option>
                                <?php foreach ($Settings->getRoles() as $role) {
                                    if ($role === 'user') continue; // skip user role since it basically means everyone
                                ?>
                                    <option value="<?= $role ?>"><?= ucfirst($role) ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>

                    <!-- <button class="btn" type="button" id="schemaPrint">
                        Echo Schema
                    </button> -->
                </div>
            </div>
        </div>

        <!-- CANVAS (rechts) -->
        <div class="col-8">
            <div class="panel card">
                <div class="card-header d-flex align-items-center">
                    <div class="title"><?= t('admin.this_form') ?></div>
                    <div class="ml-auto">
                        <span class="badge" id="field-count">Felder: 0</span>
                    </div>
                </div>
                <div class="card-body">
                    <ul id="canvas-list" class="row row-eq-spacing droparea">
                        <?php if (!empty($fields)): ?>
                            <?php foreach ($fields as $it):
                                $field_type = $it['type'] ?? 'field';
                                $props = $it['props'] ?? [];
                                if ($field_type === 'field' || $field_type === 'custom'):
                                    $module = $config->modules[$it['id']] ?? [];
                                    $label = $module['label'] ?? lang($module['name'] ?? $it['id'], $module['name_de'] ?? null);
                                    if (!empty($props['label']) || !empty($props['label_de'])) {
                                        $label = lang(($props['label'] ?? '') ?: $label, $props['label_de'] ?? null);
                                    }
                            ?>
                                    <li class="canvas-item col-sm-<?= $props['width'] ?? $module['width'] ?? 12 ?>"
                                        data-type="<?= e($field_type) ?>"
                                        data-id="<?= e($it['id']) ?>"
                                        data-props='<?= je($props ?? []) ?>'>
                                        <div class="handle"></div>
                                        <div class="icon">
                                            <?php if ($field_type === 'field') { ?>
                                                <i class="ph ph-database"></i>
                                            <?php } else { ?>
                                                <i class="ph ph-textbox"></i>
                                            <?php } ?>
                                        </div>
                                        <div class="flex-fill">
                                            <div class="title">
                                                <?php if (isset($systemFields[$it['id']])): ?>
                                                    <i class="ph ph-lock-simple" title="<?= t('admin.system_field') ?>"></i>
                                                <?php endif; ?>
                                                <?= e($label) ?>
                                            </div>
                                            <div class="subtitle">
                                                <code class="badge"><?= $it['id'] ?></code>
                                                <?php if (!empty($props['required'])): ?>
                                                    <span class="badge danger"><i class="ph ph-asterisk m-0"></i></span>
                                                <?php endif; ?>
                                                <?php if (!empty($props['recommended'])): ?>
                                                    <span class="badge warning"><i class="ph ph-thumbs-up m-0"></i></span>
                                                <?php endif; ?>
                                                <?php if (!empty($props['label'])): ?>
                                                    <span class="badge primary"><i class="ph ph-tag m-0"></i></span>
                                                <?php endif; ?>
                                                <?php if (!empty($props['help'])): ?>
                                                    <span class="badge primary"><i class="ph ph-question m-0"></i></span>
                                                <?php endif; ?>
                                                <?php if (!empty($props['width'])): ?>
                                                    <span class="badge primary"><i class="ph ph-ruler m-0"></i></span>
                                                <?php endif; ?>
                                                <?php if (!empty($props['portfolio'])): ?>
                                                    <span class="badge primary"><i class="ph ph-globe m-0"></i></span>
                                                <?php endif; ?>
                                                <?php if (!empty($props['roles'])): ?>
                                                    <span class="badge primary"><i class="ph ph-eye m-0"></i></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <!-- <div class="actions ms-auto">
                                                <button type="button" class="btn link small text-danger js-del"><i class="ph ph-trash"></i></button>
                                            </div> -->
                                    </li>
                                <?php elseif ($field_type === 'heading'): ?>
                                    <li class="canvas-item" data-type="layout-heading" data-props='<?= je($it['props'] ?? []) ?>'>
                                        <div class="handle"></div>
                                        <div class="icon">
                                            <i class="ph ph-text-h"></i>
                                        </div>
                                        <div class="flex-fill">
                                            <div class="title"><?= t('admin.header_form_builder') ?></div>
                                            <div class="subtitle">
                                                <?= (e($it['props']['text'] ?? 'Platzhaltertext')) ?>
                                                <?php if (!empty($it['props']['roles'])): ?>
                                                    <span class="badge primary"><i class="ph ph-eye m-0"></i></span>
                                                <?php endif; ?>

                                            </div>
                                        </div>
                                    </li>
                                <?php elseif ($field_type === 'paragraph'): ?>
                                    <li class="canvas-item" data-type="layout-paragraph" data-props='<?= je($it['props'] ?? []) ?>'>
                                        <div class="handle"></div>
                                        <div class="icon">
                                            <i class="ph ph-paragraph"></i>
                                        </div>
                                        <div class="flex-fill">
                                            <div class="title"><?= t('common.paragraph') ?></div>
                                            <div class="subtitle">
                                                <?= e(($it['props']['text'] ?? 'Placeholder')) ?>
                                                <?php if (!empty($it['props']['roles'])): ?>
                                                    <span class="badge primary"><i class="ph ph-eye m-0"></i></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </li>
                                <?php elseif ($field_type === 'hr'): ?>
                                    <li class="canvas-item" data-type="layout-hr">
                                        <div class="handle"></div>
                                        <div class="icon">
                                            <i class="ph ph-minus"></i>
                                        </div>
                                        <div class="flex-fill">
                                            <div class="title"><?= t('admin.horizontal_line_form_builder') ?></div>
                                        </div>
                                    </li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <!-- leerer Canvas -->
                        <?php endif; ?>
                    </ul>
                    <!-- <?php if (empty($fields)): ?>
                        <div class="droparea">
                            <div class="text-center text-muted small py-4">Felder links auswählen und hier platzieren.</div>
                        </div>
                    <?php endif; ?> -->
                </div>
                <div class="sticky-footer text-end">
                    <button class="btn primary" type="submit" id="saveBtn" <?= $config->errors ? 'disabled' : '' ?>>
                        <i class="ph ph-floppy-disk"></i>
                        <?= t('action.save') ?>
                    </button>
                    <button class="btn" type="button" id="preview-button">
                        <i class="ph ph-eye"></i>
                        <?= t('common.preview') ?>
                    </button>
                </div>
            </div>
        </div>

    </div>
</form>
<!-- sortable -->
<script src="<?= ROOTPATH ?>/js/Sortable.min.js"></script>
<script src="<?= ROOTPATH ?>/js/jquery-sortable.min.js"></script>
<script>
    const ALL = <?= je($config->modules) ?>;
    const SYSTEM_FIELDS = <?= je((object) $systemFields) ?>;
    const UNIT_FIELDS = ['units', 'departments'];
    const UNIT_FIELD_HINT = 'Use either organisational units or departments; both store the same selection.';
    const INITIATIVE_FIELDS = ['initiatives', 'objectives', 'initiatives-objectives'];
    const INITIATIVE_FIELD_HINT = <?= je(t('initiatives.combined_conflict')) ?>;

    function systemFieldFor(id) {
        const counterpart = id?.endsWith('-loc') ? id.slice(0, -4) : id + '-loc';
        return SYSTEM_FIELDS[id] || SYSTEM_FIELDS[counterpart];
    }

    $(function() {

        // --- 2) Canvas als Sortier-/Drop-Ziel ---
        $('#catalog-layout').sortable({
            group: {
                name: 'fields',
                pull: 'clone',
                put: false
            },
            sort: false,
            animation: 150
        });

        $('#catalog-list,#catalog-custom').sortable({
            group: {
                name: 'fields',
                pull: true,
                put: false
            },
            sort: false,
            animation: 150
        });

        // Canvas: Ziel (empfangen + sortieren)
        const canvas = $('#canvas-list').sortable({
            group: {
                name: 'fields',
                pull: false,
                put: true
            },
            animation: 150,
            onAdd: function(evt) {
                // Wird ausgelöst, wenn ein Katalog-Item hineingezogen wird
                console.log(evt.item);
                const $src = $(evt.item);
                const t = $src.data('type'); // "field" | "layout-heading" | "layout-hr" | "layout-paragraph"
                const id = $src.data('id') || null; // nur bei "field"
                const label = ALL[id]?.label || $src.find('span').text() || $src.data('label') || '—'; // Fallback auf data-label

                if (t === 'field' && UNIT_FIELDS.includes(id)
                    && $('#canvas-list .canvas-item').toArray().some(item => $(item).data('type') === 'field' && UNIT_FIELDS.includes($(item).data('id')))) {
                    evt.from.insertBefore(evt.item, evt.from.children[evt.oldIndex] || null);
                    toastError(UNIT_FIELD_HINT);
                    return;
                }

                if (t === 'field' && INITIATIVE_FIELDS.includes(id)
                    && $('#canvas-list .canvas-item').toArray().some(item => $(item).data('type') === 'field' && INITIATIVE_FIELDS.includes($(item).data('id')))) {
                    evt.from.insertBefore(evt.item, evt.from.children[evt.oldIndex] || null);
                    toastError(INITIATIVE_FIELD_HINT);
                    return;
                }

                // Ersetze den rohen <li> aus dem Katalog durch ein Canvas-Item-Template
                const $item = buildCanvasItem(t, id, label);
                let props = {};
                if (t === 'field') {
                    const counterpart = id.endsWith('-loc') ? id.slice(0, -4) : id + '-loc';
                    $('#canvas-list .canvas-item').each(function () {
                        const existing = $(this);
                        if (existing.data('type') !== 'field' || existing.data('id') !== counterpart) return;
                        props = existing.data('props') || {};
                        deleteItem(existing, true);
                    });
                    if (systemFieldFor(id)?.required) props = {...props, required: true, recommended: false};
                    $item.data('props', props);
                }
                $src.replaceWith($item);
            }
        });

        // preview
        $('#catalog-list, #catalog-custom').on('click', '.preview', function(e) {
            e.preventDefault();
            var $item = $(this).closest('.drag-item');
            var type = $item.data('type');
            var id = $item.data('id') || null;
            $('#field-preview').empty();
            $.ajax({
                url: ROOTPATH + '/get-module/' + id,
                data: {
                    description: true,
                    entity: <?= je($config->entity) ?>
                },
                success: function(data) {
                    $('#field-preview').html(data);
                    $('#preview').addClass('show');
                },
                error: function() {
                    $('#field-preview').html('<p class="text-danger">Fehler beim Laden der Vorschau.</p>');
                    $('#preview').addClass('show');
                }
            });
        });

        $('#preview-button').click(function(e) {
            e.preventDefault();
            var schema = readSchemaFromDOM();
            $('#data-modules').empty();
            $.ajax({
                url: ROOTPATH + '/get-form-preview',
                data: {
                    schema: JSON.stringify(schema),
                    entity: <?= je($config->entity) ?>
                },
                success: function(data) {
                    $('#data-modules').html(data);
                    $('#form-preview').addClass('show');
                },
                error: function() {
                    console.log(data);
                    $('#data-modules').html('<p class="text-danger">Fehler beim Laden der Vorschau.</p>');
                    $('#form-preview').addClass('show');
                }
            });
        });

        function clearSelection() {
            // reset properties pane
            $('#activity-form input[type="text"]').val(''); // Reset input
            $('#activity-form textarea').val(''); // Reset textarea
            $('#activity-form select').val(''); // Reset selects
            $('#activity-form input[type="checkbox"]').prop('checked', false); // Reset checkboxes

            // hide all properties panes
            $('#props-field, #props-heading, #props-paragraph').hide();
            $('#canvas-list .canvas-item').removeClass('is-selected');
        }

        // close properties panel
        $('#close-properties-btn').on('click', function(e) {
            // Deselect
            $('.is-selected').removeClass('is-selected');
            $('#properties-panel').addClass('d-none');
            $('#catalog-panel').removeClass('d-none');
            clearSelection();
        });

        // --- 3) Auswahl (Markierung) ---
        $('#canvas-list').on('click', '.canvas-item', function(e) {
            if ($(e.target).closest('.actions').length) return;

            // check if already selected
            if ($(this).hasClass('is-selected')) {
                // Deselect
                $('#properties-panel').addClass('d-none');
                $('#catalog-panel').removeClass('d-none');
                clearSelection();
                return;
            }
            $('#properties-panel').removeClass('d-none');
            $('#catalog-panel').addClass('d-none');
            // Select this item
            clearSelection(); // Deselect all first
            $(this).addClass('is-selected');

            // update properties pane
            var type = $(this).data('type');
            var id = $(this).data('id') || '';
            var title = $(this).find('.title').text() || '—';

            const systemField = systemFieldFor(id);
            $('#deleteSelection').prop('disabled', !!systemField);
            $('#system-field-note').prop('hidden', !systemField);

            if (type === 'field' || type === 'custom') {
                const defaults = ALL[id] || {};
                $('#prop-id').text(id);
                $('#props-field').show();

                $('#prop-label-en').attr('placeholder', defaults.label_en || defaults.label || title);
                $('#prop-label-de').attr('placeholder', defaults.label_de || title);

                if (defaults.width === 0) {
                    // it is not possible to select a width for this module
                    $('#prop-width').val(''); // Reset width
                    $('#prop-width').prop('disabled', true);
                    $('#default-width').text('Disabled'); // No default width
                } else {
                    $('#prop-width').val(defaults.width || '12'); // Set default width
                    $('#prop-width').prop('disabled', false);
                    $('#default-width').text(translateWidth(defaults.width || '12'));
                }
                var props = $(this).data('props') || {};
                console.log('Feld-Eigenschaften:', props);
                $('#prop-help').val(props.help || '');
                $('#prop-help-de').val(props.help_de || props.help || '');
                $('#prop-roles').val(props.roles || '').prop('disabled', !!systemField);
                $('#prop-width').val(props.width || '');
                $('#prop-required').prop('checked', props.required || false).prop('disabled', !!systemField?.required);
                $('#prop-recommended').prop('checked', props.recommended || false).prop('disabled', !!systemField?.required);
                $('#prop-label-en').val(props.label || '');
                $('#prop-label-de').val(props.label_de || '');

                const fixedPortfolio = ['always', 'impossible'].includes(defaults.portfolio);
                const portfolio = defaults.portfolio === 'always'
                    || (!fixedPortfolio && (props.portfolio ?? defaults.portfolio ?? false));
                $('#prop-portfolio').prop('checked', portfolio).prop('disabled', fixedPortfolio);
                // Weitere Logik für Felder…
            } else if (type === 'layout-heading') {
                $('#props-heading').show();
                // Überschrift-Einstellungen laden
                var props = $(this).data('props') || {};
                $('#prop-heading').val(props.text || '');
                $('#prop-heading-de').val(props.text_de || '');
                $('#prop-heading-roles').val(props.roles || '');
            } else if (type === 'layout-paragraph') {
                $('#props-paragraph').show();
                // Absatz-Einstellungen laden
                var props = $(this).data('props') || {};
                $('#prop-paragraph').val(props.text || '');
                $('#prop-paragraph-de').val(props.text_de || props.text || '');
                $('#prop-paragraph-roles').val(props.roles || '');
            }
        });

        // on change of properties: update the selected item
        $('#activity-form').on('change', '#prop-label-en, #prop-label-de, #prop-help, #prop-help-de, #prop-roles, #prop-width, #prop-required, #prop-recommended, #prop-portfolio, #prop-paragraph, #prop-paragraph-de, #prop-paragraph-roles, #prop-heading, #prop-heading-de, #prop-heading-roles', function() {
            var $selected = $('#canvas-list .canvas-item.is-selected');
            if ($selected.length === 0) return; // Nichts ausgewählt

            // Update data attributes
            var type = $selected.data('type');
            if (type === 'field' || type === 'custom') {
                // reset subtitle
                $subtitle = $selected.find('.subtitle')
                $subtitle.html('<code class="badge">' + $selected.data('id') + '</code>');

                let defaults = ALL[$selected.data('id')] || {};
                let props = {}

                if (systemFieldFor($selected.data('id'))?.required) {
                    $('#prop-required').prop('checked', true);
                    $('#prop-recommended').prop('checked', false);
                }

                // required/recommended must be mutually exclusive, but both can be false
                if ($(this).attr('id') === 'prop-required' && $('#prop-required').is(':checked')) {
                    $('#prop-recommended').prop('checked', false);
                }
                if ($(this).attr('id') === 'prop-recommended' && $('#prop-recommended').is(':checked') && !systemFieldFor($selected.data('id'))?.required) {
                    $('#prop-required').prop('checked', false);
                }

                if ($('#prop-required').is(':checked')) {
                    props.required = true;
                    $subtitle.append(' <span class="badge danger"><i class="ph ph-asterisk m-0"></i></span>');
                } else {
                    props.required = false;
                }
                if ($('#prop-recommended').is(':checked')) {
                    props.recommended = true;
                    $subtitle.append(' <span class="badge warning"><i class="ph ph-thumbs-up m-0"></i></span>');
                } else {
                    props.recommended = false;
                }
                delete props.label;
                delete props.label_de;
                if ($('#prop-label-en').val()) {
                    props.label = $('#prop-label-en').val();
                    $subtitle.append(' <span class="badge primary"><i class="ph ph-tag m-0"></i></span>');
                }
                if ($('#prop-label-de').val()) {
                    props.label_de = $('#prop-label-de').val();
                }
                if ($('#prop-help').val()) {
                    props.help = $('#prop-help').val();
                    $subtitle.append(' <span class="badge primary"><i class="ph ph-question m-0"></i></span>');
                }
                if ($('#prop-help-de').val()) {
                    props.help_de = $('#prop-help-de').val();
                }
                if ($('#prop-roles').val()) {
                    props.roles = $('#prop-roles').val();
                    $subtitle.append(' <span class="badge primary"><i class="ph ph-eye m-0"></i></span>');
                }
                if ($('#prop-width').val()) {
                    props.width = $('#prop-width').val();
                    $width = $('#prop-width').val();
                    $selected.removeClass('col-sm-1 col-sm-2 col-sm-3 col-sm-4 col-sm-6 col-sm-8 col-sm-9 col-sm-12');
                    $selected.addClass('col-sm-' + $width);
                    $subtitle.append(` <span class="badge primary"><i class="ph ph-ruler m-0"></i></span>`);
                } else {
                    $selected.removeClass('col-sm-1 col-sm-2 col-sm-3 col-sm-4 col-sm-6 col-sm-8 col-sm-9 col-sm-12');
                    $selected.addClass('col-sm-' + defaults.width ?? '12');
                }
                if ($('#prop-portfolio').is(':checked')) {
                    props.portfolio = true;
                    $subtitle.append(' <span class="badge primary"><i class="ph ph-globe m-0"></i></span>');
                } else {
                    props.portfolio = false;
                }
                $selected.data('props', props);
                const ownLabel = <?= je(t('common.this_language')) ?> === 'de' && props.label_de ? props.label_de : props.label;
                if (ownLabel) $selected.find('.title').text(ownLabel);
                else $selected.find('.title').html(defaults.label || '—');

            } else if (type === 'layout-heading') {
                var props = {
                    text: $('#prop-heading').val() || 'Überschrift',
                    text_de: $('#prop-heading-de').val() || 'Überschrift',
                    roles: $('#prop-heading-roles').val() || ''
                };
                $selected.data('props', props);
                // $selected.find('.title').text(props.text);
                $selected.find('.subtitle').text(props.text);
                if (props.roles) {
                    $selected.find('.subtitle').append(' <span class="badge primary"><i class="ph ph-eye m-0"></i></span>');
                }

            } else if (type === 'layout-paragraph') {
                var props = {
                    text: $('#prop-paragraph').val() || '',
                    text_de: $('#prop-paragraph-de').val() || '',
                    roles: $('#prop-paragraph-roles').val() || ''
                };
                $selected.data('props', props);
                $selected.find('.subtitle').text(props.text);
                if (props.roles) {
                    $selected.find('.subtitle').append(' <span class="badge primary"><i class="ph ph-eye m-0"></i></span>');
                }
            }
        });

        $('#schemaPrint').on('click', function() {
            var schema = readSchemaFromDOM();
            console.log('Aktuelles Schema:', schema);
        });

        function deleteItem(item, replacing = false) {
            if (!replacing && systemFieldFor(item.data('id'))) return;
            var type = item.data('type');
            if (item.hasClass('is-selected')) {
                $('#properties-panel').addClass('d-none');
                $('#catalog-panel').removeClass('d-none');
                clearSelection();
            }

            let label = item.find('.title').text() || '—';

            if (type == 'field') {
                let module = ALL[item.data('id')] || {};
                $('#catalog-list').prepend(
                    $('<li class="drag-item">')
                    .data('type', 'field')
                    .data('id', item.data('id'))
                    .data('tags', module.tags ?? '')
                    .append(`
                        <div class="d-flex justify-content-between">
                            <span>${label}</span>
                            <a class="preview" href="#preview"><i class="ph ph-question"></i></a>
                        </div>
                        <code class="badge">${item.data('id')}</code>
                    `)
                );
            } else if (type == 'custom') {
                $('#catalog-custom').prepend(
                    $('<li class="drag-item">')
                    .data('type', 'custom')
                    .data('id', item.data('id'))
                    .append(`
                        <div class="d-flex justify-content-between">
                            <span>${label}</span>
                            <a class="preview" href="#preview"><i class="ph ph-question"></i></a>
                        </div>
                        <code class="badge">${item.data('id')}</code>
                    `)
                );
            } else if (type == 'layout-heading' || type == 'layout-hr' || type == 'layout-paragraph') {
                // do nothing, these are layout items
            }
            // clear selection if deleting the selected item

            // remove from canvas
            item.remove();
            updateFieldCount();
        }

        $('#deleteSelection').on('click', function() {
            // Lösche das aktuell ausgewählte Element
            var $item = $('#canvas-list .canvas-item.is-selected');
            if ($item.length === 0) return; // Nichts ausgewählt
            deleteItem($item);
        });

        // --- 4) Aktionen im Canvas ---
        $('#canvas-list').on('click', '.js-del', function() {

            // if it is a field, add it back to the catalog
            var $item = $(this).closest('.canvas-item');
            deleteItem($item);
        });

        // --- 5) Suche im Katalog (einfacher Client-Filter) ---
        $('#catalog-search').on('input', function() {
            var q = $(this).val().toLowerCase();
            $('.catalog .list-group li').each(function() {
                var s = $(this).text().toLowerCase();
                $(this).toggle(s.indexOf(q) !== -1);
            });
        });

        function searchByTag(tag) {
            // Filter the catalog by tag
            $('.catalog .list-group li').each(function() {
                var tags = $(this).data('tags') ? $(this).data('tags').split(',') : [];
                $(this).toggle(tags.includes(tag));
            });
        }
        // Tag-Filter in der Katalog-Sektion
        $('.pillbar .tag').on('click', function() {
            // highlight the selected tag
            var tag = $(this).data('tag');

            if ($(this).hasClass('active')) {
                $(this).removeClass('active');
                tag = 'all'; // Reset to show all
            }
            $('.pillbar .tag').removeClass('active');
            if (tag === 'all') {
                // Zeige alle Elemente
                $('.catalog .list-group li').show();
            } else {
                $(this).addClass('active');
                searchByTag(tag);
            }
        });

        // --- 6) Serialisierung beim Speichern ---
        $('#activity-form').on('submit', function() {
            if (<?= je(!empty($config->errors)) ?>) return false;
            var schema = readSchemaFromDOM();
            $('#schema').val(JSON.stringify(schema));
        });

        // --- 7) Validierung vor dem Speichern ---
        $('#saveBtn').on('click', function(e) {
            e.preventDefault();
            var schema = readSchemaFromDOM();
            console.log(schema);
            // check if schema is empty
            if (schema.items.length === 0) {
                toastError(<?= je(t('admin.the_form_does_not_contain_any_fields_please_add_at_least_one_field')) ?>);
                return;
            }

            // check if there are duplicate IDs
            var ids = schema.items.map(item => item.id);
            ids = ids.filter(id => id); // remove empty IDs
            var duplicates = ids.filter((id, index) => ids.indexOf(id) !== index);
            if (duplicates.length > 0) {
                toastError(<?= je(t('admin.the_form_contains_duplicate_ids')) ?> + duplicates.join(', '));
                return;
            }

            if (ids.some(id => id.endsWith('-loc') && ids.includes(id.slice(0, -4)))) {
                toastError(<?= je(t('admin.use_only_one_version_of_each_field')) ?>);
                return;
            }
            if (schema.items.filter(item => item.type === 'field' && UNIT_FIELDS.includes(item.id)).length > 1) {
                toastError(UNIT_FIELD_HINT);
                return;
            }
            if (schema.items.filter(item => item.type === 'field' && INITIATIVE_FIELDS.includes(item.id)).length > 1) {
                toastError(INITIATIVE_FIELD_HINT);
                return;
            }
            const personModules = schema.items.filter(item => item.type === 'field' && ['persons', 'persons-role'].includes(item.id));
            if (personModules.length > 1) {
                toastError(<?= je(t('admin.use_either_persons_or_persons_with_roles')) ?>);
                return;
            }

            <?php if ($config->entity === 'activities'): ?>
            // check if an author field is present
            let authorFields = ["authors", "author-table", "scientist", "supervisor", "supervisor-thesis", "supervisor-thesis-details", "editor", "persons", "persons-role"];
            let hasAuthorField = schema.items.some(item => item.type === 'field' && authorFields.includes(item.id));
            if (!hasAuthorField) {
                toastError(<?= je(t('admin.the_form_must_contain_at_least_one_person_field')) ?>);
                // filter by authors tag
                $('.pillbar .tag').removeClass('active');
                searchByTag('authors');
                $('.pillbar .tag[data-tag="authors"]').addClass('active');
                return;
            }

            // check if a date field is present
            let dateFields = ["date", "date-range", "date-range-ongoing"];
            let hasDateField = schema.items.some(item => item.type === 'field' && dateFields.includes(item.id));
            if (!hasDateField) {
                toastError('The form must contain at least one date field', 'Das Formular muss mindestens ein Datumsfeld enthalten.');
                // filter by date tag
                $('.pillbar .tag').removeClass('active');
                searchByTag('date');
                $('.pillbar .tag[data-tag="date"]').addClass('active');
                return;
            }
            <?php endif; ?>
            // Alles ok, Formular absenden
            $('#activity-form').submit();
        });

        function translateWidth(width) {
            // Übersetzt die Breite in einen lesbaren Text
            console.log(width);
            switch (width) {
                case '12':
                case 12:
                    return 'Vollbreite';
                case '9':
                case 9:
                    return '3/4';
                case '8':
                case 8:
                    return '2/3';
                case '6':
                case 6:
                    return '1/2';
                case '4':
                case 4:
                    return '1/3';
                case '3':
                case 3:
                    return '1/4';
                default:
                    return width;
            }
        }

        // ---- Helpers ----
        function buildCanvasItem(type, id, label) {
            // Erzeugt ein Canvas-Item basierend auf Typ und ID
            let defaults = ALL[id] || {};
            let width = defaults.width || '12'; // Default width is full width
            if (type === 'field') {
                return $('<li class="canvas-item col-sm-' + width + '" data-type="field">')
                    .attr('data-id', id)
                    // .attr('data-label', props.label || label)
                    // .attr('data-label-de', props.label_de || label)
                    .append('<div class="handle"></div>')
                    .append('<div class="icon"><i class="ph ph-database"></i></div>')
                    .append('<div class="flex-fill"><div class="title">' + (label || '—') + '</div><div class="subtitle"><code class="badge">' + id + '</code></div></div>')
                // .append('<div class="actions ms-auto"><button type="button" class="btn small text-danger js-del"><i class="ph ph-trash"></i></button></div>')
            }
            if (type === 'custom') {
                return $('<li class="canvas-item col-sm-' + width + '" data-type="custom">')
                    .attr('data-id', id)
                    // .attr('data-label', props.label || label)
                    // .attr('data-label-de', props.label_de || label)
                    .append('<div class="handle"></div>')
                    .append('<div class="icon"><i class="ph ph-textbox"></i></div>')
                    .append('<div class="flex-fill"><div class="title">' + (label || '—') + '</div><div class="subtitle"><code class="badge">' + id + '</code></div></div>')
                // .append('<div class="actions ms-auto"><button type="button" class="btn small text-danger js-del"><i class="ph ph-trash"></i></button></div>')
            }
            if (type === 'layout-heading') {
                return $('<li class="canvas-item col-sm-12" data-type="layout-heading">')
                    .append('<div class="handle"></div>')
                    .append('<div class="icon"><i class="ph ph-text-h"></i></div>')
                    .append('<div class="flex-fill"><div class="title">Überschrift</div><div class="subtitle">Heading</div></div>')
                // .append('<div class="actions ms-auto"><button type="button" class="btn small text-danger js-del"><i class="ph ph-trash"></i></button></div>')
            }
            if (type === 'layout-hr') {
                return $('<li class="canvas-item col-sm-12" data-type="layout-hr">')
                    .append('<div class="handle"></div>')
                    .append('<div class="icon"><i class="ph ph-minus"></i></div>')
                    .append('<div class="flex-fill"><div class="title">Trennlinie</div></div>')
                // .append('<div class="actions ms-auto"><button type="button" class="btn small text-danger js-del"><i class="ph ph-trash"></i></button></div>')
            }
            if (type === 'layout-paragraph') {
                return $('<li class="canvas-item col-sm-12" data-type="layout-paragraph">')
                    .append('<div class="handle"></div>')
                    .append('<div class="icon"><i class="ph ph-paragraph"></i></div>')
                    .append('<div class="flex-fill"><div class="title">Absatz</div><div class="subtitle">Platzhaltertext</div></div>')
                // .append('<div class="actions ms-auto"><button type="button" class="btn small text-danger js-del"><i class="ph ph-trash"></i></button></div>')
            }
            return $('<li class="canvas-item col-sm-12" data-type="unknown"><div class="handle"></div><div>Unbekannt</div></li>');
        }

        function readSchemaFromDOM() {
            var items = [];
            $('#canvas-list .canvas-item').each(function() {
                var $it = $(this);
                var t = $it.data('type');
                if (t === 'field') {
                    items.push({
                        type: 'field',
                        id: $it.data('id'),
                        props: $it.data('props') || {}
                    });
                } else if (t === 'custom') {
                    items.push({
                        type: 'custom',
                        id: $it.data('id'),
                        props: $it.data('props') || {}
                    });
                } else if (t === 'layout-heading') {
                    // Props später über Properties-Pane setzen; hier Defaults
                    var props = $it.data('props') || {
                        text: 'Überschrift',
                        level: 'h2'
                    };
                    items.push({
                        type: 'heading',
                        props: props
                    });
                } else if (t === 'layout-hr') {
                    items.push({
                        type: 'hr',
                        props: {}
                    });
                } else if (t === 'layout-paragraph') {
                    var p = $it.data('props') || {
                        text: 'Platzhaltertext'
                    };
                    items.push({
                        type: 'paragraph',
                        props: p
                    });
                }
            });
            return {
                activityType: $('input[name="activityType"]').val(),
                items: items
            };
        }

        function updateFieldCount() {
            var count = $('#canvas-list .canvas-item').length;
            $('#field-count').text(<?= je(t('admin.fields_form_builder')) ?> + count);
        }

        // init count (falls serverseitig Items vorhanden)
        updateFieldCount();
    });

    $('#properties-panel').on('click', '.disabled', function(e) {
        e.preventDefault();
        toastError(<?= je(t('admin.this_option_is_not_available_for_this_field')) ?>);
    });
</script>
