<?php

/**
 * The overview of all organizations
 * Created in cooperation with DSMZ
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 *
 * @package     OSIRIS
 * @since       1.4.1
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */
include_once BASEPATH . "/php/Organization.php";

$organizations  = $osiris->organizations->find(
    [],
    ['sort' => ['end_date' => -1, 'start_date' => 1]]
)->toArray();
?>


<h1>
    <i class="ph-duotone ph-building-office" aria-hidden="true"></i>
    <?= t('organizations.external_organisations') ?>
</h1>
<div class="btn-toolbar">
    <a href="<?= ROOTPATH ?>/organizations/map" class="btn">
        <i class="ph ph-map-pin"></i>
        <?= t('common.organization_map') ?>
    </a>
    <?php if ($Settings->featureEnabled('cooperations') && $Settings->hasPermission('cooperations.view')): ?>
        <a href="<?= ROOTPATH ?>/cooperations" class="btn">
            <i class="ph ph-handshake"></i> <?= t('admin.cooperations') ?>
        </a>
    <?php endif; ?>
    <?php if ($Settings->hasPermission('organizations.edit')) { ?>
        <a href="<?= ROOTPATH ?>/organizations/new">
            <i class="ph ph-plus"></i>
            <?= t('organizations.add_new_organisation') ?>
        </a>
    <?php } ?>
</div>

<table class="table" id="organizations-table">
    <thead>
        <tr>
            <th><?= t('common.organization') ?></th>
            <th><?= t('common.name') ?></th>
            <th><?= t('common.type') ?></th>
            <th><?= t('common.location') ?></th>
            <th>ROR</th>
            <th><?= t('common.synonyms') ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($organizations as $org) { ?>
            <tr data-row="">
                <td>
                    <div class="d-flex align-items-center">
                        <span data-toggle="tooltip" data-title="<?= $org['type'] ?? '' ?>" class="badge mr-10">
                            <?= Organization::getIcon($org['type'] ?? 'other', 'ph-fw ph-2x m-0') ?>
                        </span>
                        <div class="">
                            <a href="<?= ROOTPATH ?>/organizations/view/<?= $org['_id'] ?>" class="link font-weight-bold colorless">
                                <?= $org['name'] ?? '' ?>
                            </a><br>
                            <?= $org['location'] ?? '' ?>
                            <?php if (isset($org['ror'])) { ?>
                                <a href="<?= $org['ror'] ?>" class="ml-10" target="_blank" rel="noopener noreferrer">ROR <i class="ph ph-arrow-square-out"></i></a>
                            <?php } ?>

                        </div>
                    </div>
                </td>
                <td><?= $org['name'] ?? '' ?></td>
                <td><?= $org['type'] ?? '' ?></td>
                <td><?= $org['location'] ?? '' ?></td>
                <td><?= $org['ror'] ?? '' ?></td>
                <td><?= implode(', ', DB::doc2Arr($org['synonyms'] ?? [])) ?></td>
            </tr>
        <?php } ?>
    </tbody>
</table>


<script>
    $('#organizations-table').DataTable({
        responsive: true,
        columnDefs: [{
            targets: [1, 2, 3, 4, 5],
            visible: false
        }, ],
        paging: true,
        autoWidth: true,
        pageLength: 10,
        buttons: [{
            extend: 'excelHtml5',
            exportOptions: {
                columns: [1, 2, 3, 4, 5] // exclude the first column with the action buttons
            },
            className: 'btn small',
            text: `<i class="ph ph-file-xls"></i> Excel`,
        }]
    });
</script>