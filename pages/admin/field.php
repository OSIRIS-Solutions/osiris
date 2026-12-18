<?php

/**
 * Page to manage custom fields
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * 
 * @link        /admin/fields/<field_id>
 *
 * @package     OSIRIS
 * @since       1.3.1
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

require_once BASEPATH . '/php/CustomFields.php';
$existingField = isset($form['id']);
$localizedLocked = CustomFields::isLocalized($form ?? []);
$canLocalize = $existingField && !$localizedLocked && in_array($form['format'] ?? '', ['string', 'text', 'text-format'], true);

$formaction = ROOTPATH;
if (!empty($form) && isset($form['id'])) {
    $formaction .= "/crud/fields/update/" . $form['id'];
    $btntext = '<i class="ph ph-check"></i> ' . t('action.update');
    $url = ROOTPATH . "/admin/fields/" . $form['id'];
    $title = $name;
} else {
    $formaction .= "/crud/fields/create";
    $btntext = '<i class="ph ph-check"></i> ' . t('action.save');
    $url = ROOTPATH . "/admin/fields";
    $title = t('admin.new_field');
}
$affiliation = (strtolower($Settings->get('affiliation')));
// keep only letters and numbers
$affiliation = preg_replace('/[^a-zA-Z0-9]/', '', $affiliation);
?>
<style>
    tr.ui-sortable-helper {
        background-color: white;
        border: var(--border-width) solid var(--border-color);
    }
</style>

<div class="modal" id="unique" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <a href="#/" class="close" role="button" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </a>
            <h5 class="title"><?= t('common.id_must_be_unique') ?></h5>

            <p>
                <?= t('admin.the_id_is_used_internally_to_save_data_for_this_data_field_in_the_database') ?>
            </p>
            <p>
                <?= t('common.as_the_id_must_be_unique_the_following_previously_used_ids_and_keywords_new') ?>
            </p>
            <ul class="list" id="used-ids">
                <li class="font-weight-bold">--- <?= t('admin.osiris_fields') ?> ---</li>
                <?php
                require_once BASEPATH . '/php/activity_fields.php';
                $Fields = new ActivityFields();
                $field_ids = array_column($Fields->fields, 'id');
                sort($field_ids);
                foreach ($field_ids as $k) {
                    if (str_contains($k, '.')) continue;
                ?>
                    <li><?= $k ?></li>
                <?php } ?>
                <li class="font-weight-bold">--- Custom Fields ---</li>
                <?php foreach ($osiris->adminFields->distinct('id') as $k) { ?>
                    <li><?= $k ?></li>
                <?php } ?>
                <li class="font-weight-bold">--- <?= t('admin.keywords') ?> ---</li>
                <li>language</li>
                <li>new</li>
            </ul>
            <div class="text-right mt-20">
                <a href="#/" class="btn secondary" role="button"><?= t('common.understand') ?></a>
            </div>
        </div>
    </div>
</div>

<h1>
    <i class="ph-duotone ph-textbox"></i>
    <?= $title ?>
</h1>

<form action="<?= $formaction ?>" method="post" id="group-form">

    <div class="box">

        <div class="content">

            <div class="form-group">
                <label for="id">ID</label>
                <input type="text" class="form-control" name="values[id]" id="id" value="<?= $form['id'] ?? $affiliation . '-' ?>" <?= !empty($form) ? 'disabled' : '' ?> oninput="sanitizeID(this, '#used-ids li')" required>

                <small>
                    <a href="#unique"><i class="ph ph-info"></i>
                        <?= t('common.important_must_be_unique') ?>
                    </a>
                </small>
            </div>


            <div class="row row-eq-spacing">
                <div class="col-sm-6">
                    <label for="name" class="required ">Name (en)</label>
                    <input type="text" class="form-control" name="values[name]" required value="<?= $form['name'] ?? '' ?>">
                </div>
                <div class="col-sm-6">
                    <label for="name_de" class="">Name (de)</label>
                    <input type="text" class="form-control" name="values[name_de]" value="<?= $form['name_de'] ?? '' ?>">
                </div>
            </div>

            <div class="row row-eq-spacing">
                <div class="col-sm-6">
                    <label for="format">Format</label>
                    <select class="form-control" name="values[format]" id="format" onchange="updateFields(this.value)" <?= $localizedLocked ? 'disabled' : '' ?>>
                        <option value="string" <?= ($form['format'] ?? '') == 'string' ? 'selected' : '' ?>><?= t('admin.normal_text') ?></option>
                        <option value="text" <?= ($form['format'] ?? '') == 'text' ? 'selected' : '' ?>><?= t('admin.long_text') ?></option>
                        <option value="text-format" <?= ($form['format'] ?? '') == 'text-format' ? 'selected' : '' ?>><?= t('admin.text_with_formatting') ?></option>
                        <option value="int" <?= ($form['format'] ?? '') == 'int' ? 'selected' : '' ?>><?= t('admin.integer') ?></option>
                        <option value="float" <?= ($form['format'] ?? '') == 'float' ? 'selected' : '' ?>><?= t('admin.float') ?></option>
                        <option value="list" <?= ($form['format'] ?? '') == 'list' ? 'selected' : '' ?>><?= t('admin.dropdown_select_from_list') ?></option>
                        <option value="date" <?= ($form['format'] ?? '') == 'date' ? 'selected' : '' ?>><?= t('common.date') ?></option>
                        <option value="bool" <?= ($form['format'] ?? '') == 'bool' ? 'selected' : '' ?>><?= t('admin.boolean_yes_no') ?></option>
                        <option value="bool-check" <?= ($form['format'] ?? '') == 'bool-check' ? 'selected' : '' ?>><?= t('admin.boolean_as_checkbox') ?></option>
                        <option value="url" <?= ($form['format'] ?? '') == 'url' ? 'selected' : '' ?>>URL</option>
                        <option value="str-list" <?= ($form['format'] ?? '') == 'str-list' ? 'selected' : '' ?>><?= t('admin.free_text_list_without_predefined_values') ?></option>
                        <!-- <option value="user">User</option> -->
                    </select>
                    <?php if ($localizedLocked): ?><input type="hidden" name="values[format]" value="<?= e($form['format']) ?>"><?php endif; ?>
                </div>
                <div class="col-sm-6">
                    <label for="default">Default</label>
                    <input type="text" class="form-control" name="values[default]" id="default" value="<?= $form['default'] ?? '' ?>">
                </div>
            </div>



            <div class="form-group" id="localized-option" <?= in_array($form['format'] ?? 'string', ['string', 'text', 'text-format'], true) ? '' : 'style="display:none"' ?>>
                <?php if (!$existingField): ?>
                    <div class="custom-checkbox">
                        <input type="hidden" name="values[localized]" value="false">
                        <input type="checkbox" id="localized" name="values[localized]" value="true">
                        <label for="localized"><?= t('admin.localized_custom_field') ?></label>
                        <small class="d-block text-muted"><?= t('admin.localized_custom_field_help') ?></small>
                    </div>
                <?php elseif ($localizedLocked): ?>
                    <span><i class="ph ph-lock-simple"></i> <?= t('admin.localized_custom_field') ?></span>
                    <small class="d-block text-muted"><?= t('admin.localized_field_locked') ?></small>
                <?php elseif ($canLocalize): ?>
                    <a href="#localize-field" class="btn secondary"><i class="ph ph-translate"></i> <?= t('admin.convert_to_localized_field') ?></a>
                    <small class="d-block text-muted"><?= t('admin.localized_conversion_warning') ?></small>
                <?php endif; ?>
            </div>

            <div class="form-group mt-20">
                <div class="custom-checkbox">
                    <input type="hidden" name="values[conditional]" value="0">
                    <input type="checkbox" name="values[conditional]" id="conditional" value="1" <?= !empty($form['conditional']) ? 'checked' : '' ?>
                        onchange="$('#conditional-settings').toggle(this.checked).prop('disabled', !this.checked)">
                    <label for="conditional"><?= lang('Show input only after answering Yes', 'Eingabe erst nach Ja anzeigen') ?></label>
                </div>
                <small class="text-muted"><?= lang('Adds a Yes/No question before this field, wherever it is used. With No, no field value is saved.', 'Ergänzt vor diesem Feld eine Ja/Nein-Frage, überall dort, wo es verwendet wird. Bei Nein wird kein Feldwert gespeichert.') ?></small>
            </div>
            <fieldset id="conditional-settings" <?= empty($form['conditional']) ? 'style="display: none;" disabled' : '' ?>>
                <legend><?= lang('Yes/No question', 'Ja/Nein-Frage') ?></legend>
                <div class="row row-eq-spacing">
                    <div class="col-sm-6">
                        <label for="condition-label">EN</label>
                        <input type="text" class="form-control" name="values[condition_label]" id="condition-label" value="<?= e($form['condition_label'] ?? '') ?>" required>
                    </div>
                    <div class="col-sm-6">
                        <label for="condition-label-de">DE</label>
                        <input type="text" class="form-control" name="values[condition_label_de]" id="condition-label-de" value="<?= e($form['condition_label_de'] ?? '') ?>">
                    </div>
                </div>
                <small class="text-muted"><?= lang('For required fields, the question must be answered. With Yes, the field value is also required. Existing values are treated as Yes.', 'Bei Pflichtfeldern muss die Frage beantwortet werden. Bei Ja ist auch die Eingabe verpflichtend. Bereits vorhandene Werte werden als Ja behandelt.') ?></small>
            </fieldset>

            <fieldset id="values-field" <?= ($form['format'] ?? null) != 'list' ? 'style="display: none;"' : '' ?>>
                <legend><?= t('admin.possible_values') ?></legend>
                <table class="table simple small">
                    <thead>
                        <tr>
                            <th></th>
                            <th>Value (english)</th>
                            <th>Wert (deutsch)</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="possible-values">
                        <?php if (!empty($form['values'] ?? [])) { ?>
                            <?php foreach ($form['values'] as $value) {
                                if ($value instanceof \MongoDB\BSON\Document) {
                                    $value = DB::doc2Arr($value);
                                }
                                // dump type of value
                                if (is_array($value) || is_object($value)) {
                                    $de = $value[1] ?? $value[0];
                                    $en = $value[0];
                                } else {
                                    $en = $value;
                                    $de = $value;
                                }
                            ?>
                                <tr>
                                    <td class="w-50">
                                        <i class="ph ph-dots-six-vertical text-muted handle"></i>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="values[values][]" value="<?= $en ?>">
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" name="values[values_de][]" value="<?= $de ?>">
                                    </td>
                                    <td>
                                        <a onclick="$(this).closest('tr').remove()"><i class="ph ph-trash"></i></a>
                                    </td>
                                </tr>
                            <?php } ?>
                        <?php } ?>

                    </tbody>
                </table>
                <button class="btn" type="button" onclick="addValuesRow()"><i class="ph ph-plus-circle"></i></button>

                <p class="text-muted">
                    Hint: changing the values will likely conflict with language support.
                </p>

                <!-- multiple? -->
                <div class="form-group mt-20">
                    <div class="custom-checkbox">
                        <input type="hidden" name="values[multiple]" value="0">
                        <input type="checkbox" name="values[multiple]" id="multiple" value="1" <?= ($form['multiple'] ?? 0) == 1 ? 'checked' : '' ?>>
                        <label for="multiple"><?= t('admin.multiple_select') ?></label>
                    </div>
                </div>

                <div class="form-group mt-20">
                    <div class="custom-checkbox">
                        <input type="hidden" name="values[others]" value="0">
                        <input type="checkbox" name="values[others]" id="others" value="1" <?= ($form['others'] ?? 0) == 1 ? 'checked' : '' ?>>
                        <label for="others"><?= t('admin.allow_text_input_as_others') ?></label>
                    </div>
                    <small class="text-muted">
                        <?= t('admin.currently_not_supported_in_combination_with_multiple_select') ?>
                    </small>
                </div>
            </fieldset>

            <button type="submit" class="btn success" id="submitBtn"><?= $btntext ?></button>

        </div>
    </div>


</form>

<?php if ($canLocalize): ?>
    <div class="modal" id="localize-field" tabindex="-1" role="dialog" aria-labelledby="localize-field-title">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <a href="#close-modal" class="close" role="button" aria-label="<?= e(t('action.cancel')) ?>"><span aria-hidden="true">&times;</span></a>
                <h3 class="title" id="localize-field-title"><?= t('admin.convert_to_localized_field') ?></h3>
                <p><strong><?= t('admin.localized_conversion_warning') ?></strong></p>
                <p><?= t('admin.localized_conversion_details') ?></p>
                <form action="<?= ROOTPATH ?>/crud/fields/localize/<?= e(rawurlencode($form['id'])) ?>" method="post">
                    <button type="submit" class="btn secondary" name="confirm_localize" value="yes"><?= t('admin.localized_conversion_confirm') ?></button>
                    <a href="#close-modal" class="btn"><?= t('action.cancel') ?></a>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if (!empty($form['id'] ?? null)) { ?>
    <h3>
        <?= t('admin.entities_that_use_this_field') ?>
    </h3>

    <?php
    $id = $form['id'] ?? '';
    $activities = $osiris->adminTypes->find([
        'fields' => ['$elemMatch' => ['id' => $id, 'type' => 'custom']]
    ], [
        'projection' => ['icon' => 1, 'name' => 1, 'id' => 1, 'name_de' => 1, 'parent' => 1]
    ])->toArray();

    $projects = $osiris->adminProjects->find([
        'phases.modules.module' => $id
    ])->toArray();

    $temp = $Settings->get('person-data');
    if (!empty($temp) && in_array($id, DB::doc2Arr($temp))) {
        $persons = true;
    } else {
        $persons = false;
    }

    $temp = $Settings->get('infrastructure-data');
    if (!empty($temp) && in_array($id, DB::doc2Arr($temp))) {
        $infrastructure = true;
    } else {
        $infrastructure = false;
    }
    ?>
    <table class="table">
        <tbody>
            <tr>
                <th class="w-200">
                    <?= t('common.activities') ?>
                </th>
                <td>
                    <?php if (!empty($activities)) { ?>
                        <?php foreach ($activities as $a) { ?>
                            <a href="<?= ROOTPATH ?>/admin/types/<?= $a['id'] ?>" class="badge badge-<?= $a['parent'] ?> mb-5">
                                <i class="ph ph-<?= $a['icon'] ?? 'folder-open' ?>"></i>
                                <?= lang($a['name'] ?? $a['id'], $a['name_de'] ?? null) ?>
                            </a>
                        <?php } ?>
                    <?php } else { ?>
                        <em class="text-muted"><?= t('admin.no_activity_type_uses_this_field') ?></em>
                    <?php } ?>
                </td>
            </tr>
            <tr>
                <th class="w-200">
                    <?= t('common.projects') ?>
                </th>
                <td>
                    <?php if (!empty($projects)) { ?>
                        <?php foreach ($projects as $p) { ?>
                            <a href="<?= ROOTPATH ?>/admin/projects/2/<?= $p['id'] ?>" class="badge primary">
                                <i class="ph ph-folder-open ph-<?= $p['icon'] ?? '' ?>"></i>
                                <?= lang($p['name'] ?? $p['id'], $p['name_de'] ?? null) ?>
                            </a>
                        <?php } ?>
                    <?php } else { ?>
                        <em class="text-muted"><?= t('admin.no_project_type_uses_this_field') ?></em>
                    <?php } ?>
                </td>
            </tr>
            <tr>
                <th class="w-200">
                    <?= t('common.persons') ?>
                </th>
                <td>
                    <?php if ($persons) { ?>
                        <i class="ph ph-check-circle text-success"></i>
                        <?= t('admin.persons_use_this_field') ?>
                    <?php } else { ?>
                        <em class="text-muted"><?= t('admin.persons_do_not_use_this_field') ?></em>
                    <?php } ?>
                </td>
            </tr>
            <tr>
                <th class="w-200">
                    <?= t('common.infrastructure') ?>
                </th>
                <td>
                    <?php if ($infrastructure) { ?>
                        <i class="ph ph-check-circle text-success"></i>
                        <?= t('admin.infrastructures_use_this_field') ?>
                    <?php } else { ?>
                        <em class="text-muted"><?= t('admin.infrastructures_do_not_use_this_field') ?></em>
                    <?php } ?>
                </td>
            </tr>
        </tbody>
    </table>


<?php } ?>

<?php if (!empty($form) && isset($form['id'])) { ?>
    <div class="alert danger mt-20">
        <form action="<?= ROOTPATH ?>/crud/fields/delete/<?= $form['_id'] ?>" method="post">
            <h5 class="title">
                <?= t('admin.delete_this_field') ?>
            </h5>
            <p>
                <?= t('admin.are_you_sure_you_want_to_delete_this_field_this_action_cannot_be_undone') ?>
                <br>
                <?= t('admin.hint_this_won_t_automatically_remove_the_field_from_all_associated_forms_pl') ?>
                <br>
                <?= t('admin.hint_we_won_t_remove_any_data_from_activities') ?>
            </p>

            <button type="submit" class="btn danger mt-10"><i class="ph-duotone ph-trash text-danger"></i> <?= t('action.delete') ?></button>

        </form>
    </div>
<?php } ?>



<?php include_once BASEPATH . '/header-editor.php'; ?>
<script>
    function addValuesRow() {
        $('#possible-values').append(`
            <tr>
                <td class="w-50">
                    <i class="ph ph-dots-six-vertical text-muted handle"></i>
                </td>
                <td>
                    <input type="text" class="form-control" name="values[values][]">
                </td>
                <td>
                    <input type="text" class="form-control" name="values[values_de][]">
                </td>
                <td>
                    <a onclick="$(this).closest('tr').remove()"><i class="ph ph-trash"></i></a>
                </td>
            </tr>
        `);
    }

    function updateFields(name) {
        const localized = ['string', 'text', 'text-format'].includes(name);
        $('#localized-option').toggle(<?= je($existingField) ?> ? <?= je($canLocalize || $localizedLocked) ?> : localized);
        $('#localized').prop('disabled', !localized || <?= je($localizedLocked) ?>);
        $('#values-field').hide()
        switch (name) {
            case 'string':
                break;
            case 'text':
                break;
            case 'int':
                break;
            case 'float':
                break;
            case 'list':
                $('#values-field').show()
                if ($('#possible-values').find('tr').length == 0) {
                    addValuesRow()
                }
                break;
            case 'date':
                break;
            case 'bool':
                break;
            default:
                break;
        }
    }

    $(document).ready(function() {
        $('#possible-values').sortable({
            handle: ".handle",
            // change: function( event, ui ) {}
        });
    })
</script>


<?php if (isset($_GET['verbose']) && $Settings->hasPermission('raw-data')) {
    $raw_data = $form ?? null;
    $show_raw = true;
    include_once BASEPATH . '/components/raw-data.php';
} ?>