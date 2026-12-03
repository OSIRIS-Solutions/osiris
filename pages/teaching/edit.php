<?php

/**
 * Edit details of a teaching module
 * Created in cooperation with DSMZ
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 *
 * @package     OSIRIS
 * @since       1.8.0
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

$form = $GLOBALS['form'] ?? [];
function val($index, $default = '')
{
    $val = $GLOBALS['form'][$index] ?? $default;
    if (is_string($val)) {
        return e($val);
    }
    if ($val instanceof MongoDB\Model\BSONArray) {
        return implode(',', DB::doc2Arr($val));
    }
    return $val;
}

function sel($index, $value)
{
    return strtolower(val($index)) == strtolower($value) ? 'selected' : '';
}


if (empty($form) || !isset($form['_id'])) {
    $formaction = ROOTPATH . "/crud/teaching/create";
    $url = ROOTPATH . "/teaching/view/*";
} else {
    $formaction = ROOTPATH . "/crud/teaching/update/" . $form['_id'];
    $url = ROOTPATH . "/teaching/view/" . $form['_id'];
}
include_once BASEPATH . "/header-editor.php";
?>

<div class="container" style="max-width: 80rem;">
    <?php if (empty($form) || !isset($form['_id'])) { ?>

        <h1 class="title">
            <i class="ph-duotone ph-chalkboard" aria-hidden="true"></i>
            <?= t('teaching.new_teaching_module') ?>
        </h1>

    <?php } else { ?>
        <h1 class="title">
            <i class="ph-duotone ph-chalkboard" aria-hidden="true"></i>
            <?= t('common.edit_teaching_module') ?>
        </h1>
    <?php } ?>
    <form action="<?= $formaction ?>" method="post" class="form">
        <input type="hidden" name="redirect" value="<?= $url ?>">

        <div class="form-group">
            <label for="module" class="required element-other"><?= t('teaching.module_number') ?></label>
            <input type="text" class="form-control" name="values[module]" id="module" required value="<?= val('module') ?>" placeholder="MB05">
        </div>

        <div class="form-group lang-<?= t('common.this_language') ?>">
            <label for="title" class="required element-title">
                <?= t('teaching.name_of_the_module') ?>
            </label>

            <div class="form-group title-editor" id="title-editor"><?= RichText::sanitize($form['title'] ?? '') ?></div>
            <input type="text" class="form-control hidden" name="values[title]" id="title" required value="<?= val('title') ?>">
        </div>

        <script>
            initQuill(document.getElementById('title-editor'));
        </script>

        <?php
        $suggestions = [];
        $frequent = $osiris->teaching->aggregate([
            ['$group' => ['_id' => '$organization', 'count' => ['$sum' => 1]]],
            ['$sort' => ['count' => -1]], ['$limit' => 5],
        ])->toArray();
        foreach ($frequent as $item) {
            $organizationId = (string) ($item['_id'] ?? '');
            if (!DB::is_ObjectID($organizationId)) continue;
            $organization = $osiris->organizations->findOne(['_id' => DB::to_ObjectID($organizationId)]);
            if ($organization) $suggestions[] = ['id' => $organizationId, 'name' => $organization['name'], 'location' => $organization['location'] ?? ''];
        }
        $orgField = [
            'field' => 'organization', 'value' => $form['organization'] ?? null,
            'label' => t('common.teaching_venue_university'), 'required' => true,
            'database' => $osiris, 'suggestions' => $suggestions,
        ];
        ?>
        <div class="form-group"><?php include BASEPATH . '/components/organization-field.php'; ?></div>

        <button type="submit" class="btn secondary" id="submit"><?= t('action.save') ?></button>
    </form>


</div>
