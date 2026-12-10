<?php

/**
 * Page to see all activities
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * 
 * @link /activities
 * @link /my-activities
 *
 * @package OSIRIS
 * @since 1.0 
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

$ongoing = false;
$sws = false;
$supervisorThesis = false;
$supervisorDetails = false;
$n_row = 7;

$Format = new Document;
$Format->setDocument($form);
$typeArr = $Format->typeArr;
$upload_possible = $typeArr['upload'] ?? true;
$subtypeArr = $Format->subtypeArr;
$typeModules = Document::getFieldIds($subtypeArr['fields'] ?? []);
foreach ($typeModules as $m) {
    if ($m == 'date-range-ongoing') $ongoing = true;
    if ($m == 'supervisor') {
        $sws = true;
        $n_row++;
    }
    if ($m == 'supervisor-thesis') {
        $supervisorThesis = true;
        $n_row++;
    }
    if ($m == 'supervisor-thesis-details') {
        $supervisorThesis = true;
        $supervisorDetails = true;
        $n_row++;
        $n_row++;
    }
}

require_once BASEPATH . '/php/PersonField.php';
$personsWithRoles = $role === 'persons' && in_array('persons-role', $typeModules, true);
$personRoles = [];
if ($personsWithRoles) {
    $Vocabulary = new Vocabulary();
    $personRoles = $Vocabulary->getValues('persons-role', true);
}
if ($role === 'persons') {
    $sws = false;
    $supervisorThesis = false;
}



$authors = DB::doc2Arr($form[$role] ?? []);
?>

<?php include_once BASEPATH . '/header-editor.php'; ?>
<style>
    tr.ui-sortable-helper {
        background-color: white;
        border: var(--border-width) solid var(--border-color);
    }

    /* Keep override panel subtle */
    .unit-override-panel {
        background: var(--primary-color-very-light);
        padding: .5rem;
        border-radius: .5rem;
    }


    .text-link {
        text-decoration: underline;
        cursor: pointer;
    }
</style>
<div class="content">

    <h1>
        <i class="ph-duotone ph-users"></i>
        <?php if ($role === 'persons') { ?>
            <?= t('common.persons') ?>
        <?php } elseif ($role == 'authors') { ?>
            <?= t('people.edit_authors') ?>
        <?php } elseif ($role == 'supervisors') { ?>
            <?= t('people.edit_supervisors') ?>
        <?php } else { ?>
            <?= t('people.edit_editors') ?>
        <?php } ?>
    </h1>
    <form action="<?= ROOTPATH ?>/crud/activities/update-<?= $role ?>/<?= $id ?>" method="post">
        <input type="hidden" name="authors" value="">
        <table class="table">
            <thead>
                <tr>
                    <th></th>
                    <th>Username</th>
                    <th><?= t('common.name_last') ?> <span class="text-danger">*</span></th>
                    <th><?= t('common.name_first') ?></th>
                    <?php if ($personsWithRoles): ?>
                        <th><?= t('common.role') ?></th>
                    <?php elseif ($sws) : ?>
                        <th>SWS</th>
                    <?php elseif ($supervisorThesis) : ?>
                        <th><?= t('common.role') ?></th>
                    <?php elseif ($role == 'authors') : ?>
                        <th>Position</th>
                    <?php endif; ?>
                    <th><?= $Settings->get('affiliation') ?></th>
                    <th><?= t('common.units') ?> *</th>
                    <?php if ($supervisorDetails) { ?>
                        <th><?= lang('Title', 'Titel') ?></th>
                        <th><?= lang('Affiliation', 'Einrichtung') ?></th>
                    <?php } ?>
                    <th></th>
                </tr>
            </thead>
            <tbody id="authors">
                <?php foreach ($authors as $i => $author) {
                    $thesisRole = $author['role'] ?? 'supervisor';
                ?>
                    <tr data-attr="<?= $i ?>">
                        <td>
                            <i class="ph ph-dots-six-vertical text-muted handle"></i>
                        </td>
                        <td>
                            <input name="authors[<?= $i ?>][user]" type="text" class="form-control" list="user-list" value="<?= e($author['user'] ?? '') ?>" onchange="updateUser(this)">
                            <input name="authors[<?= $i ?>][approved]" type="hidden" class="form-control" value="<?= $author['approved'] ?? 0 ?>">
                            <?php if ($role === 'persons' && !$personsWithRoles && isset($author['role'])): ?>
                                <input type="hidden" name="authors[<?= $i ?>][role]" value="<?= e($author['role']) ?>">
                            <?php endif; ?>
                        </td>
                        <td>
                            <input name="authors[<?= $i ?>][last]" type="text" class="form-control lastname" value="<?= e($author['last'] ?? '') ?>" required>
                        </td>
                        <td>
                            <input name="authors[<?= $i ?>][first]" type="text" class="form-control firstname" value="<?= e($author['first'] ?? '') ?>">
                        </td>
                        <?php if ($personsWithRoles):
                            $selectedRole = $author['role'] ?? PersonField::defaultRole($personRoles); ?>
                            <td><select name="authors[<?= $i ?>][role]" class="form-control">
                                <?php foreach ($personRoles as $option):
                                    if (!empty($option['inactive']) && $option['id'] !== $selectedRole) continue; ?>
                                    <option value="<?= e($option['id']) ?>" <?= $option['id'] === $selectedRole ? 'selected' : '' ?>><?= e(lang($option['en'], $option['de'] ?? null)) ?></option>
                                <?php endforeach; ?>
                                <?php if (!in_array($selectedRole, array_column($personRoles, 'id'), true)): ?>
                                    <option value="<?= e($selectedRole) ?>" selected><?= e($selectedRole) ?></option>
                                <?php endif; ?>
                            </select></td>
                        <?php elseif ($sws) : ?>
                            <td>
                                <input type="number" step="0.1" class="form-control" name="authors[<?= $i ?>][sws]" id="teaching-sws" value="<?= $author['sws'] ?? '' ?>">
                            </td>
                        <?php elseif ($supervisorThesis) : ?>
                            <td>
                                <select name="authors[<?= $i ?>][role]" class="form-control">
                                    <option value="supervisor" <?= ($thesisRole == 'supervisor' ? 'selected' : '') ?>><?= t('people.supervisor') ?></option>
                                    <option value="first-reviewer" <?= ($thesisRole == 'first-reviewer' ? 'selected' : '') ?>><?= t('people.first_reviewer') ?></option>
                                    <option value="second-reviewer" <?= ($thesisRole == 'second-reviewer' ? 'selected' : '') ?>><?= t('people.second_reviewer') ?></option>
                                    <option value="third-reviewer" <?= ($thesisRole == 'third-reviewer' ? 'selected' : '') ?>><?= t('people.third_reviewer') ?></option>
                                    <option value="committee-member" <?= ($thesisRole == 'committee-member' ? 'selected' : '') ?>><?= t('people.committee_member') ?></option>
                                    <option value="chair" <?= ($thesisRole == 'chair' ? 'selected' : '') ?>><?= t('people.chair') ?></option>
                                    <option value="mentor" <?= ($thesisRole == 'mentor' ? 'selected' : '') ?>><?= t('people.mentor') ?></option>
                                    <option value="other" <?= ($thesisRole == 'other' ? 'selected' : '') ?>><?= t('common.other') ?></option>
                                </select>
                            </td>
                        <?php elseif ($role == 'authors') :
                            $pos = $author['position'] ?? 'middle';
                        ?>
                            <td>
                                <select name="authors[<?= $i ?>][position]" class="form-control">
                                    <option value="first" <?= ($pos == 'first' ? 'selected' : '') ?>>first</option>
                                    <option value="middle" <?= ($pos == 'middle' ? 'selected' : '') ?>>middle</option>
                                    <option value="corresponding" <?= ($pos == 'corresponding' ? 'selected' : '') ?>>corresponding</option>
                                    <option value="last" <?= ($pos == 'last' ? 'selected' : '') ?>>last</option>
                                </select>
                            </td>
                        <?php endif; ?>
                        <td>
                            <div class="custom-checkbox">
                                <input type="checkbox" id="checkbox-<?= $i ?>" name="authors[<?= $i ?>][aoi]" value="1" <?= (($author['aoi'] ?? 0) == '1' ? 'checked' : '') ?> class="aoi-checkbox">
                                <label for="checkbox-<?= $i ?>" class="blank"></label>
                            </div>
                        </td>
                        <td class="units">
                            <?php
                            $overrides = DB::doc2Arr($author['units'] ?? []);
                            if ($author['aoi'] ?? 0) {
                                $selected = DB::doc2Arr($author['units'] ?? []);
                                if (!is_array($selected)) $selected = [];
                                $person_units = $osiris->persons->findOne(['username' => $author['user']], ['units' => 1]);
                                $person_units = DB::doc2Arr($person_units['units'] ?? []);
                                // reverse to see newest first
                                $person_units = array_reverse($person_units);
                                if (empty($person_units)) {
                                    echo '<small class="text-danger">No units found</small>';
                                } else {
                                    $used_unit_ids = [];
                                    foreach ($person_units as $unit) {
                                        $unit_id = $unit['unit'];
                                        if (in_array($unit_id, $used_unit_ids)) continue; // skip duplicates
                                        // remove from overrides, so we don't show it twice
                                        if (in_array($unit_id, $overrides)) {
                                            // remove from overrides
                                            $overrides = array_diff($overrides, [$unit_id]);
                                        }
                                        $in_past = isset($unit['end']) && date('Y-m-d') > $unit['end'];
                                        $group = $Groups->getGroup($unit_id);
                                        $unit['name'] = localized($group['name'] ?? 'Unit not found');
                                        $used_unit_ids[] = $unit_id;
                            ?>
                                        <div class="custom-checkbox mb-5 <?= $in_past ? 'text-muted' : '' ?>">
                                            <input type="checkbox"
                                                name="authors[<?= $i ?>][units][]"
                                                id="unit-<?= $i ?>-<?= e($unit_id) ?>"
                                                value="<?= e($unit_id) ?>"
                                                <?= in_array($unit_id, $selected) ? 'checked' : '' ?>>
                                            <label for="unit-<?= $i ?>-<?= e($unit_id) ?>">
                                                <span data-toggle="tooltip" data-title="<?= $unit['name'] ?>" class="underline-dashed">
                                                    <?= e($unit_id) ?>
                                                </span>
                                            </label>
                                        </div>
                                <?php }
                                }
                            } else { ?>
                                <small>
                                    <?= t('common.not_applicable') ?>
                                </small>
                            <?php } ?>
                            <div class="unit-override mt-5 font-size-12">
                                <a class="unit-override-toggle text-link" data-author-index="<?= $i ?>">
                                    <?= t('people.set_unit_manually') ?>
                                </a>
                                <div class="unit-override-panel" data-author-index="<?= $i ?>" style="display:<?= !empty($overrides) ? 'block' : 'none' ?>">
                                    <input type="text" name="authors[<?= $i ?>][unit_override]" class="form-control unit-search" placeholder="<?= t('people.search_unit') ?>" list="units-list" value="<?= e(implode(',', $overrides)) ?>">
                                </div>
                            </div>
                        </td>
                        <?php if ($supervisorDetails) { ?>
                            <td>
                                <input name="authors[<?= $i ?>][academic_title]" type="text" class="form-control academic_title" value="<?= $author['academic_title'] ?>">
                            </td>

                            <td>
                                <input name="authors[<?= $i ?>][affiliation]" type="text" class="form-control affiliation" value="<?= $author['affiliation'] ?>">
                            </td>
                        <?php } ?>

                        <td>
                            <button class="btn text-danger" type="button" onclick="$(this).closest('tr').remove()"><i class="ph ph-trash"></i></button>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
            <tfoot>
                <tr id="last-row">
                    <td></td>
                    <td colspan="<?= $n_row ?>">
                    <button class="btn" type="button" onclick="addAuthorRow()"><i class="ph ph-plus"></i> <?= $role === 'persons' ? t('activities.add_person') : t('people.add_author') ?></button>
                    </td>
                </tr>
            </tfoot>

        </table>
        <button class="btn secondary mt-20">
            <i class="ph ph-check"></i>
            <?= t('action.submit') ?>
        </button>


        <datalist id="user-list">
            <?php
            $all_users = $osiris->persons->find(['is_functional' => ['$ne' => true], 'username' => ['$ne' => null]]);
            foreach ($all_users as $s) { ?>
                <option value="<?= e($s['username']) ?>"><?= e("$s[last], $s[first] ($s[username])") ?></option>
            <?php } ?>
        </datalist>


        <datalist id="units-list">
            <?php
            $all_units = $osiris->groups->find();
            foreach ($all_units as $s) { ?>
                <option value="<?= $s['id'] ?>"><?= e(localized($s['name'])) ?> (<?= $s['id'] ?>)</option>
            <?php } ?>
        </datalist>
    </form>

</div>


<script>
    var counter = <?= $i ?? 0 ?>;

    function addAuthorRow() {
        counter++;
        var tr = $('<tr>')
        tr.attr('data-attr', counter);
        tr.append('<td><i class="ph ph-dots-six-vertical text-muted handle"></i></td>')
        tr.append('<td> <input name="authors[' + counter + '][user]" type="text" class="form-control" list="user-list" onchange="updateUser(this)"></td>')
        tr.append('<td><input name="authors[' + counter + '][last]" type="text" class="form-control lastname" required></td>')
        tr.append('<td><input name="authors[' + counter + '][first]" type="text" class="form-control firstname"></td>')

        <?php if ($personsWithRoles): ?>
            const select = $('<select class="form-control">').attr('name', 'authors[' + counter + '][role]');
            const roles = <?= je(array_values(array_filter($personRoles, fn($v) => empty($v['inactive'])))) ?>;
            roles.forEach(role => select.append($('<option>').val(role.id).text(role[<?= je(t('common.this_language')) ?>] || role.en)));
            select.val(<?= je(PersonField::defaultRole($personRoles)) ?>);
            tr.append($('<td>').append(select));
        <?php elseif ($sws) : ?>
            tr.append('<td><input type="number" step="0.1" class="form-control" name="authors[' + counter + '][sws]" id="teaching-sws"></td>')
        <?php elseif ($supervisorThesis) : ?>
            tr.append('<td><select name="authors[' + counter + '][role]" class="form-control"><option value="supervisor"><?= t('people.supervisor') ?></option><option value="first-reviewer"><?= t('people.first_reviewer') ?></option><option value="second-reviewer"><?= t('people.second_reviewer') ?></option><option value="third-reviewer"><?= t('people.third_reviewer') ?></option><option value="committee-member"><?= t('people.committee_member') ?></option><option value="chair"><?= t('people.chair') ?></option><option value="mentor"><?= t('people.mentor') ?></option><option value="other"><?= t('common.other') ?></option></select></td>')
        <?php elseif ($role == 'authors') : ?>
            tr.append('<td><select name="authors[' + counter + '][position]" class="form-control"><option value="first">first</option><option value="middle">middle</option><option value="corresponding">corresponding</option><option value="last">last</option></select></td>')
        <?php endif; ?>
        tr.append('<td><div class="custom-checkbox"><input type="checkbox" id="checkbox-' + counter + '" name="authors[' + counter + '][aoi]" value="1" class="aoi-checkbox"><label for="checkbox-' + counter + '" class="blank"></label></div></td>')
        tr.append('<td class="units"><small>' + <?= je(t('common.not_applicable')) ?> + '</small></td>')
        var btn = $('<button class="btn" type="button">').html('<i class="ph ph-trash"></i>').on('click', function() {
            $(this).closest('tr').remove();
        });
        tr.append($('<td>').append(btn))
        $('#authors').append(tr)
    }

    function updateUser(el) {
        const firstname = $(el).closest('tr').find('.firstname');
        const lastname = $(el).closest('tr').find('.lastname');
        if (!firstname.val() && !lastname.val()) {
            // get from option list if available
            const username = el.value.trim();
            const option = $(`#user-list option[value="${username}"]`);
            if (option.length) {
                const text = option.text();
                const match = text.match(/^(.*), (.*) \(/);
                if (match) {
                    lastname.val(match[1]);
                    firstname.val(match[2]);
                }
                $(el).closest('tr').find('.aoi-checkbox').prop('checked', true); // mark as affiliated
            }
        }

        updateUnits(el);
    }

    function updateUnits(el) {
        let username = el.value.trim();
        let tr = $(el).closest('tr');
        let td = tr.find('.units');
        let counter = tr.data('attr');
        td.html('<i class="ph ph-spinner ph-spin"></i>');
        if (!username) {
            td.html('<small class="text-muted"><?= t('common.not_applicable') ?></small>');
            return;
        }
        $.getJSON(`${ROOTPATH}/api/user-units/${username}`, function(resp) {
            if (resp.status !== 200) {
                td.html('<small class="text-muted"><?= t('common.not_applicable') ?></small>');
                toastError(resp.msg || 'Error fetching user units');
                $(el).val('');
                return;
            }
            const data = resp.data || {};
            const units = data.units || [];

            tr.find('.unit-ids').val('');
            tr.find('.unit-override-panel').hide();

            td.html(`${units.map(unit => `
      <div class="custom-checkbox mb-5 ${unit.in_past ? 'text-muted' : ''}">
        <input type="checkbox" name="authors[${counter}][units][]" id="unit-${counter}-${unit.unit}" value="${unit.unit}" ${(!unit.in_past && unit.scientific) ? 'checked' : ''}>
        <label for="unit-${counter}-${unit.unit}">
          <span data-toggle="tooltip" data-title="${unit.name}" class="underline-dashed">
            ${unit.unit}
          </span>
        </label>
      </div>`).join('')}`);
            // add override link again
            td.append(`
      <div class="unit-override mt-5 font-size-12">
        <a class="unit-override-toggle text-link" data-author-index="${counter}">
          <?= t('people.set_unit_manually') ?>
        </a>
      </div>`);
            // Wenn keine Units → Manual-Link prominent lassen
            if (!units.length) {
                td.prepend('<small class="text-danger">No units found</small>');
            }
        });
    }

    // Toggle the inline override panel
    $(document).on('click', '.unit-override-toggle', function() {
        const idx = $(this).data('author-index');
        $(`.unit-override-panel[data-author-index="${idx}"]`).slideToggle(120);
    });

    // // Remove chip and reset manual flag
    // $(document).on('click', '.chip-remove', function() {
    //     const $panel = $(this).closest('.unit-override-panel');
    //     const idx = $panel.data('author-index');
    //     $(this).parent().remove();
    //     $panel.find('.unit-ids').val('');
    // });

    $(document).ready(function() {
        $('#authors').sortable({
            handle: ".handle",
            // change: function( event, ui ) {}
        });
    })
</script>
