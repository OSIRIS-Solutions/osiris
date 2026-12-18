<?php

/**
 * Component to connect infrastructures to activities or cooperations.
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * 
 * @link /activity
 *
 * @package OSIRIS
 * @since 1.4.1
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

if (!class_exists('Infrastructure')) require_once BASEPATH . '/php/Infrastructure.php';
$permission = $Settings->hasPermission('infrastructures.connect') || $Settings->hasPermission('infrastructures.edit');
$all_infrastructures = Infrastructure::connectionOptions($osiris, $Settings);
?>

<form action="<?= e($infrastructureConnectionAction ?? ROOTPATH . '/crud/activities/update-infrastructure-data/' . $id) ?>" method="post">

    <table class="table simple">
        <thead>
            <tr>
                <th><?= e($Settings->infrastructureLabel()) ?></th>
                <th></th>
            </tr>
        </thead>
        <tbody id="infrastructure-list">
            <?php
            if (!isset($doc['infrastructures']) || empty($doc['infrastructures'])) {
                $doc['infrastructures'] = [''];
            }
            foreach ($doc['infrastructures'] as $i => $con) { ?>
                <tr>
                    <td class="w-full">
                        <select name="infrastructures[<?= $i ?>]" id="infrastructures-<?= $i ?>" class="form-control" required>
                            <option value="" disabled <?= empty($con) ? 'selected' : '' ?>>-- <?= t('forms.select_infrastructure') ?> --</option>
                            <?php
                            foreach ($all_infrastructures as $s) { ?>
                                <option <?= $con == $s['id'] ? 'selected' : '' ?> value="<?= e($s['id']) ?>"><?= e(localized($s['name'])) ?></option>
                            <?php } ?>
                        </select>
                    </td>

                    <td>
                        <button class="btn danger" type="button" onclick="$(this).closest('tr').remove()"><i class="ph ph-trash"></i></button>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
        <tfoot>
            <tr id="last-row">
                <td colspan="2">
                    <button class="btn small" type="button" onclick="addInfrastructureRow()"><i class="ph ph-plus text-success"></i> <?= t('infrastructures.add_row') ?></button>
                </td>
            </tr>
        </tfoot>

    </table>
<?php if (!$permission) { ?>
    
    <p>
        <?= t('infrastructures.note_only_infrastructures_in_which_you_participate_are_shown_here') ?>
        <a href="<?= ROOTPATH ?>/infrastructures" class="link"><?= t('infrastructures.see_all') ?></a>
    </p>
<?php } ?>

    <button class="btn secondary">
        <i class="ph ph-check"></i>
        <?= t('action.submit') ?>
    </button>
</form>


<script>
    var infrastructureCounter = <?= $i ?? 0 ?>;
    const infraTr = $('#infrastructure-list tr').first()

    function addInfrastructureRow() {
        infrastructureCounter++;
        const row = infraTr.clone()
        row.find('select').first().attr('name', 'infrastructures[' + infrastructureCounter + ']');
        $('#infrastructure-list').append(row)
    }
</script>
<?php unset($infrastructureConnectionAction); ?>
