<?php

/**
 * Page to add new groups
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * 
 * @link        /groups/new
 *
 * @package     OSIRIS
 * @since       1.3.0
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

if (!$Settings->hasPermission('units.add')) {
    echo "You have no right to be here.";
    die;
}

$formaction = ROOTPATH . "/crud/groups/create";
$btntext = '<i class="ph ph-check"></i> ' . t('action.save');
$url = ROOTPATH . "/groups/edit/*";
$title = t('groups.new_group');

?>

<?php include_once BASEPATH . '/header-editor.php'; ?>

<h3 class="title">
    <?= $title ?>
</h3>

<form action="<?= $formaction ?>" method="post" id="group-form">
    <input type="hidden" class="hidden" name="redirect" value="<?= $url ?>">

    <fieldset>
        <legend><?= t('common.general') ?></legend>
        <div class="row row-eq-spacing mt-0">
            <div class="col-md-2">
                <label for="id" class="required">
                    <?= t('common.acronym') ?>
                </label>
                <input type="text" class="form-control" name="values[id]" id="id" required maxlength="9">
            </div>


            <div class="col-sm-5">
                <label for="parent">
                    <?= t('common.parent_group') ?>
                </label>
                <select class="form-control" name="values[parent]" id="parent" onchange="deptSelect(this.value)">
                    <option value="" data-level="99"><?= t('common.attention_no_parent_group_chosen') ?></option>
                    <?php foreach ($Groups->groups as $d => $dept) {
                        $selected = false;
                        $l = $dept['level'] ?? $Groups->getLevel($d);
                        if (isset($_GET['parent']) && $_GET['parent'] == $d) {
                            $selected = true;
                            $level = $l + 1;
                        } else if ($l == 0) {
                            $selected = true;
                            $level = 1;
                        }
                    ?>
                        <option value="<?= $d ?>" data-level="<?= $l ?>" <?= $selected ? 'selected' : '' ?>>
                            <?php $departmentName = localized($dept['name']); ?>
                            <?= $departmentName != $d ? "$d: " : '' ?><?= e($departmentName) ?>
                        </option>
                    <?php } ?>
                </select>
            </div>


            <div class="col-sm-5">
                <label for="unit" class="required">
                    <?= t('common.type_of_group') ?>
                </label>
                <input type="text" class="form-control" name="values[unit]" id="unit" required placeholder="<?= t('common.double_click_to_see_suggestions') ?>" list="unit-list">
            </div>

        </div>
        <div class="form-group" id="color-row" <?= $level != 1 ? 'style="display:none;"' : '' ?>>
            <label for="color" class=""><?= t('common.color') ?></label>
            <input type="color" class="form-control w-50" name="values[color]" required>
            <span><?= t('common.note_that_only_level_1_groups_can_have_a_color') ?></span>
        </div>
    </fieldset>



    <fieldset>
        <?php localizedField([], 'name', t('forms.full_name'), ['required' => true, 'class' => 'large']); ?>
    </fieldset>


    <fieldset>
        <legend>
            <?= t('common.staff') ?>
        </legend>
        <div class="form-group">
            <label for="head">
                <?= t('common.head_s') ?>
            </label>
            <div class="author-widget">
                <div class="author-list p-10">

                </div>
                <div class="footer">
                    <div class="input-group small d-inline-flex w-auto">
                        <select class="head-input form-control">
                            <option value="" disabled selected><?= t('common.add_head') ?></option>
                            <?php
                            $userlist = $osiris->persons->find(['is_functional' => ['$ne' => true], 'username' => ['$ne' => null], 'is_active' => ['$ne' => false]], ['sort' => ["last" => 1]]);
                            foreach ($userlist as $j) {
                            ?>
                                <option value="<?= $j['username'] ?>"><?= $j['last'] ?>, <?= $j['first'] ?></option>
                            <?php } ?>
                        </select>
                        <div class="input-group-append">
                            <button class="btn secondary h-full" type="button" onclick="addHead();">
                                <i class="ph ph-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <script>
                    function addHead(t, st) {
                        var sel = $(`.author-widget .head-input`);
                        var val = sel.val();
                        if (val == null) return;
                        var text = sel.find(`option[value='${val}']`).text();
                        var el = `<div class='author'>${text}<input type='hidden' name='values[head][]' value='${val}'><a onclick='$(this).parent().remove()'>&times;</a></div>`;
                        $(`.author-list`).append(el);
                    }
                </script>
            </div>
        </div>
    </fieldset>


    <button class="btn secondary" type="submit" id="submit-btn">
        <i class="ph ph-check"></i> <?= t('action.save') ?>
    </button>

    <datalist id="unit-list">
        <?php
        $units = $osiris->groups->distinct('unit');
        foreach ($units as $u) { ?>
            <option><?= $u ?></option>
        <?php } ?>
    </datalist>
</form>


<script>
    function deptSelect(val) {
        if (val === '') {
            $('#color-row').hide()
            return;
        }
        var opt = $('#parent').find('[value=' + val + ']')
        console.log(opt.attr('data-level'));
        if (opt.attr('data-level') != '0') {
            $('#color-row').hide()
        } else {
            $('#color-row').show()
        }
    }
</script>
