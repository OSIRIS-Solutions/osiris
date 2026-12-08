<?php

/** Cooperation details, using the same metadata rows and sidebar widgets as initiatives. */
require_once BASEPATH . '/php/Modules.php';
require_once BASEPATH . '/php/Document.php';
require_once BASEPATH . '/php/RichText.php';

$id = (string) $cooperation['_id'];
$canEdit = $Settings->hasPermission('cooperations.edit');
$fields = Cooperations::visibleFields($osiris);
$fieldIds = array_column($fields, 'id');
$modules = new Modules($cooperation, entity: 'cooperations');
$modules->setFields($fields);
$format = new Document(false, 'list');
$format->doc = $cooperation;
$vocabulary = new Vocabulary();
$organization = $osiris->organizations->findOne(['_id' => DB::to_ObjectID($cooperation['organization'])]);
$status = Cooperations::status($cooperation);
$showPersons = (bool) array_intersect(['persons', 'persons-role'], $fieldIds) && !empty($cooperation['persons']);
$showUnits = (bool) array_intersect(['units', 'departments'], $fieldIds) && !empty($cooperation['units']);
$hasSidebar = $showPersons || $showUnits;
$details = [];
$heading = null;
foreach ($fields as $field) {
    $fieldType = $field['type'] ?? 'field';
    $props = $field['props'] ?? [];
    if ($fieldType === 'heading') {
        $heading = ['type' => 'heading', 'value' => lang($props['text'] ?? '', $props['text_de'] ?? null)];
        continue;
    }
    if (in_array($fieldType, ['paragraph', 'hr'], true)) {
        $value = $fieldType === 'hr' ? '' : lang($props['text'] ?? '', $props['text_de'] ?? null);
        if ($fieldType === 'paragraph' && trim($value) !== '') {
            if ($heading && trim($heading['value']) !== '') $details[] = $heading;
            $heading = null;
            $details[] = ['type' => $fieldType, 'value' => $value];
        } elseif ($fieldType === 'hr' && $details && $heading === null) {
            $details[] = ['type' => 'hr', 'value' => ''];
        }
        continue;
    }
    if (!in_array($fieldType, ['field', 'custom'], true)) continue;
    $fieldId = $field['id'];
    if ($fieldType === 'field' && in_array($fieldId, ['date-range-ongoing', 'persons', 'persons-role', 'units', 'departments'], true)) continue;
    $richtext = in_array($fieldId, ['description', 'description-loc'], true) || ($format->custom_fields[$fieldId]['format'] ?? '') === 'text-format';
    if ($fieldType === 'field' && $fieldId === 'organization') {
        $name = e(localized($organization['name'] ?? t('common.unknown')));
        $value = $organization ? '<a href="' . ROOTPATH . '/organizations/view/' . e($organization['_id']) . '">' . $name . '</a>' : $name;
    } elseif ($fieldType === 'field' && $fieldId === 'cooperation-type') {
        $value = e($vocabulary->getValue('cooperation-type', $cooperation['type'], $cooperation['type']));
    } else {
        $value = $format->get_field($fieldId, '', 'cooperations');
        if ($value === null || $value === '' || $value === '-') continue;
        if (!$richtext) {
            $value = ($format->custom_fields[$fieldId]['format'] ?? '') === 'url'
                ? RichText::sanitize((string) $value) : nl2br(e($value));
        }
    }
    if ($heading && trim($heading['value']) !== '') $details[] = $heading;
    $heading = null;
    $details[] = ['type' => 'field', 'id' => $fieldId, 'label' => $modules->get_name($fieldId), 'value' => $value, 'richtext' => $richtext];
}
?>
<div data-cooperation-page>
    <h1><i class="ph-duotone ph-handshake"></i> <?= e(Cooperations::title($cooperation, $osiris)) ?></h1>
    <p>
        <span class="badge <?= $status === 'active' ? 'primary' : ($status === 'future' ? 'signal' : 'muted') ?>"><?= t('cooperations.' . $status) ?></span>
        <span class="text-muted ml-10" title="<?= e($modules->get_name('date-range-ongoing')) ?>"><?= e(format_date(valueFromDateArray($cooperation['start']))) ?> – <?= empty($cooperation['end']) ? e(t('cooperations.unlimited')) : e(format_date(valueFromDateArray($cooperation['end']))) ?></span>
    </p>
    <?php if ($canEdit): ?>
        <div class="btn-toolbar my-20">
            <a class="btn primary" href="<?= ROOTPATH ?>/cooperations/edit/<?= e($id) ?>"><i class="ph ph-edit"></i> <?= t('action.edit') ?></a>
            <a class="btn text-danger" href="#deleteCooperationModal"><i class="ph ph-trash"></i> <?= t('action.delete') ?></a>
        </div>
    <?php endif; ?>
    <div class="row row-eq-spacing">
        <div class="<?= $hasSidebar ? 'col-lg-7' : 'col-12' ?>">
            <table class="table"><tbody>
                <?php include BASEPATH . '/components/project-details.php'; ?>
            </tbody></table>
        </div>
        <?php if ($hasSidebar): ?>
            <aside class="col-lg-5">
                <?php if ($showPersons): ?>
                    <h2 class="mt-0"><i class="ph ph-users text-primary"></i> <?= e($modules->get_name(in_array('persons-role', $fieldIds, true) ? 'persons-role' : 'persons')) ?></h2>
                    <?php
                    $cardPersons = DB::doc2Arr($cooperation['persons']);
                    $cardRole = in_array('persons-role', $fieldIds, true) ? fn($person) => $vocabulary->getValue('persons-role', $person['role'] ?? 'member', $person['role'] ?? 'member') : null;
                    $cardDates = [];
                    include BASEPATH . '/components/person-cards.php';
                    ?>
                <?php endif; ?>
                <?php if ($showUnits): ?>
                    <?php $widgetUnits = DB::doc2Arr($cooperation['units']); include BASEPATH . '/components/unit-hierarchy.php'; ?>
                <?php endif; ?>
            </aside>
        <?php endif; ?>
    </div>

    <?php if ($canEdit): ?>
        <div class="modal" id="deleteCooperationModal" tabindex="-1" role="dialog" aria-labelledby="delete-cooperation-title">
            <div class="modal-dialog"><div class="modal-content">
                <a href="#close-modal" class="close" aria-label="<?= e(t('action.close')) ?>">&times;</a>
                <h2 class="title" id="delete-cooperation-title"><?= t('action.delete') ?></h2>
                <p><?= e(t('cooperations.delete_confirm')) ?></p>
                <form action="<?= ROOTPATH ?>/crud/cooperations/delete/<?= e($id) ?>" method="post">
                    <button class="btn danger" type="submit"><i class="ph ph-trash"></i> <?= t('action.delete') ?></button>
                    <a class="btn" href="#close-modal"><?= t('action.cancel') ?></a>
                </form>
            </div></div>
        </div>
    <?php endif; ?>
</div>
