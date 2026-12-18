<?php

/**
 * Page for admin settings for other data model elements
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * 
 * @link /admin/data-model
 *
 * @package OSIRIS
 * @since 1.1.0
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */
require_once BASEPATH . '/php/Initiatives.php';
require_once BASEPATH . '/php/EventForms.php';
require_once BASEPATH . '/php/DeadlineForms.php';
require_once BASEPATH . '/php/Cooperations.php';
$config = new FormBuilder(
    entityLabel: t('common.initiatives'),
    redirectUrl: ROOTPATH . '/crud/admin/initiativesFields',
    entity: 'initiatives',
    systemFields: FormBuilder::INITIATIVE_SYSTEM_FIELDS
);
$fields = Initiatives::fields($osiris);
$systemFields = FormBuilder::systemFieldsFor($fields, $config->systemFields);
$fields = $config->availableFields($fields);
?>

<div class="container w-800 mw-full">

    <h1>
        <i class="ph-duotone ph-gear-six"></i>
        <?= t('common.data_model') ?>
    </h1>


    <div class="box">
        <div class="content">

            <h2 class="title">
                <i class="ph-duotone ph-compass"></i>
                <?= t('common.initiatives') ?>
            </h2>


            <?php if (!$Settings->featureEnabled('initiatives')) { ?>
                <div class="alert signal">
                    <?= t('initiatives.feature_disabled', [
                        'entity' => t('common.initiatives'),
                        'link' => new Html('<a href="' . ROOTPATH . '/admin/features#initiatives">' . e(t('admin.features')) . '</a>'),
                    ]) ?>
                </div>
            <?php } ?>

            <h2 class="font-size-18"><?= t('common.data_fields') ?>:</h2>
            <div class="my-10">
                <?php include BASEPATH . '/components/form-builder-errors.php'; foreach ($fields as $field):
                    $props = $field['props'] ?? [];
                    $fieldType = $field['type'] ?? 'field';
                    $id = $field['id'] ?? '';
                    $module = $config->modules[$id] ?? [];
                    $name = '';
                    $title = '';
                    $icon = match ($fieldType) {
                        'custom' => 'ph-textbox',
                        'heading' => 'ph-text-h',
                        'paragraph' => 'ph-paragraph',
                        'hr' => 'ph-minus',
                        default => 'ph-database'
                    };
                    if (in_array($fieldType, ['field', 'custom'], true)) {
                        $name = !empty($props['label']) || !empty($props['label_de'])
                            ? lang(($props['label'] ?? '') ?: ($module['label'] ?? $id), $props['label_de'] ?? null)
                            : ($fieldType === 'custom' ? lang($module['label'] ?? $id, $module['label_de'] ?? null) : ($module['label'] ?? $id));
                        $title = $id;
                    } else {
                        $title = strip_tags(lang($props['text'] ?? 'Divider', $props['text_de'] ?? 'Trennlinie'));
                    }
                ?>
                    <span class="badge mb-5" title="<?= e($title) ?>"><i class="ph <?= $icon ?>"></i> <?= e($name) ?>
                        <?php if (!empty($props['required'])): ?><i class="ph ph-asterisk text-danger" aria-label="<?= e(t('admin.required_fields')) ?>"></i><?php endif; ?>
                        <?php if (isset($systemFields[$id])): ?><i class="ph ph-lock-simple" aria-label="<?= e(t('admin.system_field')) ?>"></i><?php endif; ?>
                    </span>
                <?php endforeach; ?>
            </div>
            <a class="btn secondary" href="<?= ROOTPATH ?>/admin/initiatives/fields">
                <i class="ph ph-edit"></i> <?= t('admin.edit_in_form_builder') ?>
            </a>
        </div>
    </div>

    <?php
    foreach (['events' => [EventForms::class, 'ph-calendar-dots'], 'deadlines' => [DeadlineForms::class, 'ph-flag-pennant'], 'cooperations' => [Cooperations::class, 'ph-handshake']] as $entity => [$forms, $entityIcon]):
        $config = $forms::builder();
        $fields = $forms::fields($osiris);
        $systemFields = FormBuilder::systemFieldsFor($fields, $config->systemFields);
        $fields = $config->availableFields($fields);
    ?>
        <div class="box" id="<?= e($entity) ?>">
            <div class="content">
                <h2 class="title"><i class="ph-duotone <?= e($entityIcon) ?>"></i> <?= e($config->entityLabel) ?></h2>
                <?php if ($entity === 'cooperations'): ?>
                    <?php if (!$Settings->featureEnabled('cooperations')): ?>
                        <div class="alert signal"><?= t('cooperations.feature_disabled') ?></div>
                    <?php endif; ?>
                    <p><a href="<?= ROOTPATH ?>/admin/vocabulary/cooperation-type"><?= t('cooperations.configure_types') ?></a></p>
                <?php endif; ?>
                <h2 class="font-size-18"><?= t('common.data_fields') ?>:</h2>
                <div class="my-10">
                    <?php include BASEPATH . '/components/form-builder-errors.php'; foreach ($fields as $field):
                        $props = $field['props'] ?? [];
                        $fieldType = $field['type'] ?? 'field';
                        $id = $field['id'] ?? '';
                        $module = $config->modules[$id] ?? [];
                        $name = '';
                        $title = '';
                        $icon = match ($fieldType) {
                            'custom' => 'ph-textbox',
                            'heading' => 'ph-text-h',
                            'paragraph' => 'ph-paragraph',
                            'hr' => 'ph-minus',
                            default => 'ph-database'
                        };
                        if (in_array($fieldType, ['field', 'custom'], true)) {
                            $name = !empty($props['label']) || !empty($props['label_de'])
                                ? lang(($props['label'] ?? '') ?: ($module['label'] ?? $id), $props['label_de'] ?? null)
                                : ($fieldType === 'custom' ? lang($module['label'] ?? $id, $module['label_de'] ?? null) : ($module['label'] ?? $id));
                            $title = $id;
                        } else {
                            $title = strip_tags(lang($props['text'] ?? 'Divider', $props['text_de'] ?? 'Trennlinie'));
                        }
                    ?>
                        <span class="badge mb-5" title="<?= e($title) ?>"><i class="ph <?= $icon ?>"></i> <?= e($name) ?>
                            <?php if (!empty($props['required'])): ?><i class="ph ph-asterisk text-danger" aria-label="<?= e(t('admin.required_fields')) ?>"></i><?php endif; ?>
                            <?php if (isset($systemFields[$id])): ?><i class="ph ph-lock-simple" aria-label="<?= e(t('admin.system_field')) ?>"></i><?php endif; ?>
                        </span>
                    <?php endforeach; ?>
                </div>
                <a class="btn secondary" href="<?= ROOTPATH ?>/admin/<?= e($entity) ?>/fields">
                    <i class="ph ph-edit"></i> <?= t('admin.edit_in_form_builder') ?>
                </a>
            </div>
        </div>
    <?php endforeach; ?>


    <?php
    require_once BASEPATH . '/php/InfrastructureForms.php';
    $config = InfrastructureForms::builder();
    $fields = InfrastructureForms::fields($osiris);
    $systemFields = FormBuilder::systemFieldsFor($fields, $config->systemFields);
    $fields = $config->availableFields($fields);
    ?>
    <div class="box" id="infrastructures">
        <div class="content">
            <h2 class="title"><i class="ph-duotone ph-hard-drives"></i> <?= t('common.infrastructures') ?></h2>
            <h2 class="font-size-18"><?= t('common.data_fields') ?>:</h2>
            <div class="my-10">
                <?php include BASEPATH . '/components/form-builder-errors.php'; 
                foreach ($fields as $field):
                    $props = $field['props'] ?? [];
                    $fieldType = $field['type'] ?? 'field';
                    $id = $field['id'] ?? '';
                    $module = $config->modules[$id] ?? [];
                    $name = '';
                    $title = '';
                    $icon = match ($fieldType) {
                        'custom' => 'ph-textbox',
                        'heading' => 'ph-text-h',
                        'paragraph' => 'ph-paragraph',
                        'hr' => 'ph-minus',
                        default => 'ph-database'
                    };
                    if (in_array($fieldType, ['field', 'custom'], true)) {
                        $name = !empty($props['label']) || !empty($props['label_de'])
                            ? lang(($props['label'] ?? '') ?: ($module['label'] ?? $id), $props['label_de'] ?? null)
                            : ($fieldType === 'custom' ? lang($module['label'] ?? $id, $module['label_de'] ?? null) : ($module['label'] ?? $id));
                        $title = $id;
                    } else {
                        $title = strip_tags(lang($props['text'] ?? 'Divider', $props['text_de'] ?? 'Trennlinie'));
                    }
                ?>
                    <span class="badge mb-5" title="<?= e($title) ?>"><i class="ph <?= $icon ?>"></i> <?= e($name) ?>
                        <?php if (!empty($props['required'])): ?><i class="ph ph-asterisk text-danger" aria-label="<?= e(t('admin.required_fields')) ?>"></i><?php endif; ?>
                        <?php if (isset($systemFields[$id])): ?><i class="ph ph-lock-simple" aria-label="<?= e(t('admin.system_field')) ?>"></i><?php endif; ?>
                    </span>
                <?php endforeach; ?>
            </div>
            <a class="btn secondary" href="<?= ROOTPATH ?>/admin/infrastructures/fields">
                <i class="ph ph-edit"></i> <?= t('admin.edit_in_form_builder') ?>
            </a>

            <hr>

            <p class="text-muted">
                <?= t('admin.to_add_more_fields_to_the_annual_statistics_you_can_update') ?>
                <a href="<?= ROOTPATH ?>/admin/vocabulary/infrastructure-stats"><?= t('admin.the_vocabulary_for_infrastructure_statistics') ?></a>
                <?= t('admin.and_add_the_fields_you_want_to_use_there') ?>
            </p>
        </div>

    </div>

</div>