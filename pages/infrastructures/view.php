<?php
require_once BASEPATH . '/php/RichText.php';

/**
 * The detail view of an infrastructure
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


$edit_perm = ($infrastructure['created_by'] == $_SESSION['username'] || $Settings->hasPermission('infrastructures.edit'));

$user_infrastructure = false;
$user_role = null;
$reporter = false;
$persons = DB::doc2Arr($infrastructure['persons'] ?? array());
foreach ($persons as $p) {
    if (strval($p['user']) == $_SESSION['username']) {
        $user_infrastructure = True;
        $user_role = $p['role'];
        $reporter = $p['reporter'] ?? false;
        if ($Settings->hasPermission('infrastructures.edit-own')) $edit_perm = true;

        break;
    }
}

include_once BASEPATH . '/php/Vocabulary.php';
$Vocabulary = new Vocabulary();

require_once BASEPATH . '/php/InfrastructureForms.php';
$infrastructureFields = InfrastructureForms::visibleFields($osiris, $Settings);
$data_fields = [];
$config = InfrastructureForms::builder();
foreach ($infrastructureFields as $field) $data_fields = array_merge($data_fields, $config->modules[$field['id'] ?? '']['fields'] ?? []);

$active = function ($field) use ($data_fields) {
    return in_array($field, $data_fields);
};


$activityCount = $osiris->activities->countDocuments($Settings->getActivityFilter(['infrastructures' => $infrastructure['id']]));
$showConsortium = $active('collaborative') && !empty($infrastructure['collaborative']);
$partnerCount = count(Organization::normalizeLinks($infrastructure['collaborators'] ?? []));
$openStatistics = isset($_GET['edit-stats']) && ($reporter || $Settings->hasPermission('infrastructures.statistics') || $edit_perm);

// $statistics

$stat_frequency = $infrastructure['statistic_frequency'] ?? 'annual';

$statistic_fields = DB::doc2Arr($infrastructure['statistic_fields'] ?? ['internal', 'national', 'international', 'hours', 'accesses']);
$fields = $Vocabulary->getVocabulary('infrastructure-stats');
$fields = DB::doc2Arr($fields['values'] ?? []);
$fields = array_filter($fields, function ($field) use ($statistic_fields) {
    return in_array($field['id'], $statistic_fields);
});
// get statistics ordered by year desc that are in the selected fields
$statistics = $osiris->infrastructureStats->find(
    [
        'infrastructure' => $infrastructure['id'],
        'field' => ['$in' => $statistic_fields]
    ],
    [
        'sort' => ['year' => -1]
    ]
)->toArray();
?>
<script src="<?= ROOTPATH ?>/js/chart.min.js"></script>

<style>
    .inactive {
        color: var(--muted-color);
        opacity: 0.7;
        transition: opacity 0.3s, color 0.3s;

    }

    .inactive:hover {
        opacity: 1;
        color: var(--text-color);
    }

    .infrastructure-logo {
        max-width: 15rem;
        max-height: 10rem;
        object-fit: contain;
        border-radius: 8px;

        /* border: var(--border-width) solid var(--border-color); */
        background-color: white;
    }

    .infrastructure-logo-placeholder {
        width: 10rem;
        height: 10rem;
        border-radius: 8px;
        border: var(--border-width) solid var(--primary-color);
        background-color: var(--primary-color-20);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary-color);
    }

    .infrastructure-logo-placeholder i {
        font-size: 5rem;
    }

    .edit-picture {
        position: absolute;
        padding: 1rem;
        bottom: 0;
        right: 0;
        color: var(--muted-color);
        font-size: 1rem;
    }
</style>


<?php


if ($edit_perm) { ?>
    <!-- Modal for updating the profile picture -->
    <div class="modal modal-lg" id="change-picture" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content w-600 mw-full">
                <a href="#close-modal" class="btn float-right" role="button" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </a>

                <h2 class="title">
                    <?= t('infrastructures.change_infrastructure_logo') ?>
                </h2>

                <form action="<?= ROOTPATH ?>/crud/infrastructures/upload-picture/<?= $infrastructure['id'] ?>" method="post" enctype="multipart/form-data">
                    <input type="hidden" class="hidden" name="redirect" value="<?= $_SERVER['REDIRECT_URL'] ?? $_SERVER['REQUEST_URI'] ?>">
                    <div class="custom-file mb-20" id="file-input-div">
                        <input type="file" id="profile-input" name="file" data-default-value="<?= t('common.no_file_chosen') ?>" accept="image/*" required>
                        <label for="profile-input"><?= t('common.select_new_logo') ?></label>
                        <br><small class="text-danger">Max. 2 MB.</small>
                    </div>

                    <script>
                        var uploadField = document.getElementById("profile-input");

                        uploadField.onchange = function() {
                            if (this.files[0].size > 2097152) {
                                toastError(<?= je(t('common.file_is_too_large_max_2mb_is_supported')) ?>);
                                this.value = "";
                            };
                        };
                    </script>
                    <button class="btn primary">
                        <i class="ph ph-upload"></i>
                        <?= t('action.upload') ?>
                    </button>
                </form>

                <hr>
                <form action="<?= ROOTPATH ?>/crud/infrastructures/upload-picture/<?= $infrastructure['id'] ?>" method="post">
                    <input type="hidden" name="delete" value="true">
                    <button class="btn danger">
                        <i class="ph ph-trash"></i>
                        <?= t('common.delete_current_picture') ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
<?php } ?>



<div class="infrastructure container">

    <a href="<?= ROOTPATH ?>/preview/infrastructure/<?= $infrastructure['id'] ?>" class="btn float-right">
        <i class="ph ph-eye"></i>
        <?= t('common.preview') ?>
    </a>

    <div class="row align-items-center my-0">
        <div class="col flex-grow-0">
            <div class="position-relative">
                <?php
                $Infra->printLogo($infrastructure, 'infrastructure-logo', t('common.logo_of') . ' ' . localized($infrastructure['name']));
                ?>

                <?php if ($edit_perm) { ?>
                    <a href="#change-picture" class="edit-picture"><i class="ph ph-edit"></i></a>
                <?php } ?>
            </div>
        </div>
        <div class="col ml-20">
            <h1 class="title mt-0">
                <?= e(localized($infrastructure['name'])) ?>
            </h1>

            <?php if (in_array('subtitle', $data_fields, true) && !empty(localized($infrastructure['subtitle'] ?? ''))): ?>
                <h2 class="subtitle"><?= e(localized($infrastructure['subtitle'])) ?></h2>
            <?php endif; ?>

            <!-- show research topics -->
            <?php
            $topicsEnabled = $Settings->featureEnabled('topics') && $osiris->topics->count() > 0;
            if ($topicsEnabled) {
                echo $Settings->printTopics($infrastructure['topics'] ?? [], '', false);
            }
            ?>
        </div>
    </div>

    <div class="btn-toolbar">
        <?php if ($edit_perm) { ?>
            <a href="<?= ROOTPATH ?>/infrastructures/edit/<?= $infrastructure['_id'] ?>" class="btn primary">
                <i class="ph ph-edit"></i>
                <span><?= t('action.edit') ?></span>
            </a>
        <?php } ?>
    </div>
    <nav id="infrastructure-nav" class="pills my-20" aria-label="<?= e($Settings->infrastructureLabel()) ?>">
        <a onclick="navigate('general')" id="btn-general" class="btn <?= $openStatistics ? '' : 'active' ?>" <?= $openStatistics ? '' : 'aria-current="page"' ?>><i class="ph ph-info" aria-hidden="true"></i> <?= t('common.general') ?></a>
        <a onclick="navigate('activities')" id="btn-activities" class="btn"><i class="ph ph-book-bookmark" aria-hidden="true"></i> <?= t('common.activities') ?> <span class="index"><?= $activityCount ?></span></a>
        <a onclick="navigate('statistics')" id="btn-statistics" class="btn <?= $openStatistics ? 'active' : '' ?>" <?= $openStatistics ? 'aria-current="page"' : '' ?>><i class="ph ph-chart-line-up" aria-hidden="true"></i> <?= t('common.statistics') ?></a>
        <?php if ($showConsortium): ?>
            <a onclick="navigate('collaborative')" id="btn-collaborative" class="btn"><i class="ph ph-handshake" aria-hidden="true"></i> <?= t('infrastructures.consortium') ?> <span class="index"><?= $partnerCount ?></span></a>
        <?php endif; ?>
        <?php if ($Settings->hasPermission('raw-data')) { ?>
            <a onclick="navigate('raw')" id="btn-raw" class="btn"><i class="ph ph-brackets-curly" title="<?= t('common.raw_data') ?>"></i></a>
        <?php } ?>
    </nav>


    <?php if ($Settings->hasPermission('raw-data')) {
        $raw_data = $infrastructure;
        $show_raw = false;
        include_once BASEPATH . '/components/raw-data.php';
    } ?>

    <section id="general" style="<?= $openStatistics ? 'display:none' : '' ?>">
    <div class="row row-eq-spacing mt-0">

        <div class="col-md-8">
            <h2 class="mt-0">
                <i class="ph-duotone ph-info" aria-hidden="true"></i>
                <?= t('common.general') ?>
            </h2>
            <table class="table small mt-0" id="infrastructure-details">
                <?php
                require_once BASEPATH . '/php/Modules.php';
                require_once BASEPATH . '/php/Document.php';
                $modules = new Modules(DB::doc2Arr($infrastructure), entity: 'infrastructures');
                $modules->setFields($infrastructureFields);
                $document = new Document(false, 'list');
                $pendingHeading = null;
                foreach ($infrastructureFields as $field):
                    $field_id = $field['id'] ?? '';
                    $field_type = $field['type'] ?? 'field';
                    $props = $field['props'] ?? [];
                    if (in_array($field_id, ['name-loc', 'subtitle-loc', 'persons', 'persons-role', 'units', 'departments'], true)) continue;
                    if ($field_type === 'heading') {
                        $pendingHeading = lang($props['text'] ?? '', $props['text_de'] ?? null);
                        continue;
                    }
                    if (in_array($field_type, ['field', 'custom'], true)) {
                        $value = $document->getInfrastructureField(DB::doc2Arr($infrastructure), $field_id);
                        if ($value === null || $value === '' || $value === '-') continue;
                    } elseif ($field_type === 'paragraph' && trim(lang($props['text'] ?? '', $props['text_de'] ?? null)) === '') continue;
                    if ($pendingHeading !== null && $field_type !== 'hr') {
                        if (trim($pendingHeading) !== '') echo '<tr class="project-detail-section"><td><strong>' . e($pendingHeading) . '</strong></td></tr>';
                        $pendingHeading = null;
                    } elseif ($pendingHeading !== null) continue;

                ?>
                    <tr>
                        <td>
                            <?php if ($field_type === 'heading'): ?>
                                <strong><?= e(lang($props['text'] ?? '', $props['text_de'] ?? null)) ?></strong>
                            <?php elseif ($field_type === 'paragraph'): ?>
                                <?= nl2br(e(lang($props['text'] ?? '', $props['text_de'] ?? null))) ?>
                            <?php elseif ($field_type === 'hr'): ?>
                                <hr>
                            <?php else: ?>
                                <span class="key"><?= e($modules->get_name($field_id)) ?></span>

                                <?= ($field_id === 'description-loc' || ($document->custom_fields[$field_id]['format'] ?? '') === 'text-format') ? (RichText::render((string) $value, shorten: true) ?: '-') : ($value ?: '-') ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($Settings->featureEnabled('portal') && $edit_perm): ?>
                    <tr>
                        <td><span class="key"><?= t('common.public') ?></span><span class="badge"><?= t(!empty($infrastructure['public']) ? 'common.shown' : 'common.not_shown') ?></span></td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>
        <aside class="col-md-4">
            <h2 class="mt-0 d-flex align-items-center gap-10"><i class="ph ph-users text-primary"></i> <?= t('common.operating_personnel') ?>
                <?php if ($edit_perm): ?><a href="<?= ROOTPATH ?>/infrastructures/persons/<?= e($id) ?>" class="btn primary small"><i class="ph ph-edit"></i> <?= t('action.edit') ?></a><?php endif; ?>
            </h2>
            <?php
            $cardPersons = $persons;
            $cardRole = fn($person) => $Infra->getRole($person['role'] ?? '');
            $cardDates = [];
            if ($cardPersons) include BASEPATH . '/components/person-cards.php';
            else echo '<p class="text-muted">' . t('common.no_persons_connected') . '</p>';

            if (array_intersect(['units', 'departments'], array_column($infrastructureFields, 'id')) && !empty($infrastructure['units'])) {
                $widgetUnits = DB::doc2Arr($infrastructure['units']);
                include BASEPATH . '/components/unit-hierarchy.php';
            }
            ?>
        </aside>
    </div>



    </section>
    <section id="activities" style="display:none">
    <h2 class="mt-0">
        <i class="ph ph-book-bookmark text-primary"></i>
        <?= t('common.connected_activities') ?>
    </h2>

    <small>
        <?= t('infrastructures.you_can_connect_an_activity_to_an_infrastructure_on_the_activity_page_itsel') ?>
    </small>

    <div class="mt-20 w-full">
        <table class="table dataTable responsive" id="activities-table">
            <thead>
                <tr>
                    <th><?= t('common.type') ?></th>
                    <th><?= t('common.activity') ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            </tbody>
        </table>
    </div>
    <script>
        $('#activities-table').DataTable({
            "ajax": {
                "url": ROOTPATH + '/api/all-activities',
                "data": {
                    page: 'activities',
                    filter: {
                        'infrastructures': '<?= $infrastructure['id'] ?>'
                    }
                },
                dataSrc: 'data'
            },
            deferRender: true,
            pageLength: 5,
            columnDefs: [{
                    targets: 0,
                    data: 'icon',
                    // className: 'w-50'
                },
                {
                    targets: 1,
                    data: 'activity'
                },
                {
                    targets: 2,
                    data: 'links',
                    className: 'unbreakable'
                },
                {
                    targets: 3,
                    data: 'search-text',
                    searchable: true,
                    visible: false,
                },
                {
                    targets: 4,
                    data: 'start',
                    render: datatableDate,
                    searchable: true,
                    visible: false,
                },
            ],
            "order": [
                [4, 'desc'],
            ]
        });
    </script>



    </section>
    <section id="statistics" style="<?= $openStatistics ? '' : 'display:none' ?>">
    <h2 class="mt-0">
        <i class="ph ph-chart-line-up text-primary"></i>
        <?= t('common.statistics') ?>
    </h2>

    <?php if ($reporter || $Settings->hasPermission('infrastructures.statistics') || $edit_perm) {

    ?>

        <button type="button" class="btn" id="add-stat-btn" onclick="$('#infra-stat-edit-box').toggleClass('hidden');">
            <i class="ph ph-plus"></i>
            <?= ucfirst(t('infrastructures.add_statistics', replace: ['frequency' => $stat_frequency])) ?>
        </button>

        <div class="box padded small hidden" id="infra-stat-edit-box">
            <form action="<?= ROOTPATH ?>/crud/infrastructures/stats/<?= $id ?>" method="post">
                <input type="hidden" name="redirect" value="<?= ROOTPATH ?>/infrastructures/view/<?= $id ?>" />
                <div class="form-group d-flex align-items-center mr-20 mb-10">
                    <?php
                    switch ($stat_frequency) {
                        case 'annual': ?>
                            <label for="year" class="w-300 font-weight-bold"><?= t('common.year') ?>:</label>
                            <input type="number" name="year" id="add-stat-year" class="form-control w-200" value="<?= CURRENTYEAR - 1 ?>" min="1900" max="<?= CURRENTYEAR + 1 ?>" />
                        <?php
                            break;
                        case 'monthly': ?>
                            <label for="month" class="w-300 font-weight-bold"><?= t('common.month') ?>:</label>
                            <input type="month" name="month" id="add-stat-month" class="form-control w-200" value="<?= date('Y-m', strtotime('-1 month')) ?>" />
                        <?php
                            break;
                        case 'quarterly':
                        ?>
                            <label for="quarter" class="w-300 font-weight-bold"><?= t('common.quarter') ?>:</label>
                            <select name="quarter" id="add-stat-quarter" class="form-control w-200">
                                <?php
                                $current_year = date('Y');
                                for ($y = $current_year; $y >= $current_year - 10; $y--) {
                                    for ($q = 1; $q <= 4; $q++) {
                                        $selected = ($y == $current_year && $q == ceil(date('n') / 3) - 1) ? 'selected' : '';
                                        echo "<option value=\"{$y}-Q{$q}\" {$selected}>{$y} - Q{$q}</option>";
                                    }
                                }
                                ?>
                            </select>
                        <?php
                            break;
                        case 'irregularly': ?>
                            <label for="date" class="w-300 font-weight-bold"><?= t('common.date') ?>:</label>
                            <input type="date" name="date" id="add-stat-date" class="form-control w-200" value="<?= date('Y-m-d') ?>" />
                    <?php
                            break;
                    }
                    ?>
                </div>

                <?php foreach ($fields as $key) { ?>
                    <div class="form-group d-flex align-items-center mr-20 mb-10">
                        <label for="<?= $key['id'] ?>" class="w-300 font-weight-bold">
                            <?= lang($key['en'], $key['de']) ?>:
                        </label>
                        <input type="number" class="form-control w-200" name="values[<?= $key['id'] ?>]" id="<?= $key['id'] ?>" value="0" />


                    </div>
                <?php } ?>
                <!-- comment -->
                <div class="form-group d-flex align-items-center mr-20 mb-10">
                    <label for="comment" class="w-300 font-weight-bold"><?= t('common.comment') ?>:</label>
                    <input type="text" name="comment" id="comment" class="form-control w-400" />
                </div>

                <small class="text-muted">
                    <?= t('infrastructures.if_you_fill_in_statistics_for_a_period_that_already_exists_the_existing_ent') ?>
                </small>
                <br>

                <button class="btn btn-primary">
                    <i class="ph ph-save"></i>
                    <?= t('action.save') ?>
                </button>
            </form>
        </div>
    <?php } ?>


    <?php if (empty($statistics)) { ?>
        <div class="alert primary my-20 w-md-half">
            <?= t('infrastructures.no_statistics_found') ?>
        </div>
    <?php } else {
    ?>
        <a href="#detailed-example-modal" class="btn primary" role="button">
            <i class="ph ph-eye"></i>
            <?= t('infrastructures.show_detailed_statistics') ?>
        </a>

        <div class="modal" id="detailed-example-modal" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <a href="#close-modal" class="close" role="button" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </a>
                    <h5 class="title"><?= t('infrastructures.detailed_statistics') ?></h5>

                    <table class="table" id="detailed-statistics">
                        <thead>
                            <tr>
                                <th><?= t('common.year') ?></th>
                                <?php if ($stat_frequency == 'monthly') { ?>
                                    <th><?= t('common.month') ?></th>
                                <?php } elseif ($stat_frequency == 'quarterly') { ?>
                                    <th><?= t('common.quarter') ?></th>
                                <?php } elseif ($stat_frequency == 'irregularly') { ?>
                                    <th><?= t('common.date') ?></th>
                                <?php } ?>
                                <th><?= t('common.field') ?></th>
                                <th class="text-right"><?= t('common.value') ?></th>
                                <th><?= t('infrastructures.entered_by') ?></th>
                                <th><?= t('common.comment') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $f = array_column($fields, null, 'id');
                            foreach ($statistics as $stat) { ?>
                                <tr>
                                    <th><?= $stat['year'] ?></th>
                                    <?php if ($stat_frequency == 'monthly') { ?>
                                        <td><?= $stat['month'] ?? '' ?></td>
                                    <?php } elseif ($stat_frequency == 'quarterly') { ?>
                                        <td><?= $stat['quarter'] ?? '' ?></td>
                                    <?php } elseif ($stat_frequency == 'irregularly') { ?>
                                        <td><?= $stat['date'] ?? '' ?></td>
                                    <?php } ?>
                                    <td>
                                        <?php
                                        $field = $f[$stat['field']] ?? null;
                                        if ($field) {
                                            echo lang($field['en'], $field['de'] ?? null);
                                        } else {
                                            echo $stat['field'] ?? '';
                                        }
                                        ?>
                                    </td>
                                    <td class="text-right"><?= number_format($stat['value'] ?? 0, 0, ',', '.') ?></td>
                                    <td>
                                        <small class="text-muted">
                                            <?= $stat['created_by'] ?? '' ?>
                                            <?= !empty($stat['updated_by']) ? ' | ' . $stat['updated_by'] : '' ?>
                                        </small>
                                    </td>
                                    <td><?= e($stat['comment'] ?? '') ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>

                    <script>
                        $('#detailed-statistics').DataTable({
                            deferRender: true,
                            pageLength: 10,
                            "order": [
                                [0, 'desc']
                            ]
                        });
                    </script>

                    <div class="text-right mt-20">
                        <a href="#close-modal" class="btn mr-5" role="button">Close</a>
                    </div>
                </div>
            </div>
        </div>



        <?php

        // 1) Build $group stage with one accumulator per field
        $group = ['_id' => ['year' => '$year']];
        foreach ($fields as $f) {
            $fid = $f['id'];
            // Sum only docs where field == $fid; coerce to number
            $group[$fid] = [
                '$sum' => [
                    '$cond' => [
                        ['$eq' => ['$field', $fid]],
                        ['$toDouble' => ['$ifNull' => ['$value', 0]]],
                        0
                    ]
                ]
            ];
        }

        // 2) Robust year handling: if "year" is missing (irregular), derive from "date"
        $pipeline = [
            ['$match' => ['infrastructure' => $infrastructure['id']]],
            // sum by year and field
            ['$group' => $group],
            // shape output
            ['$project' => array_merge(['_id' => 0, 'year' => '$_id.year'], array_fill_keys(array_column($fields, 'id'), 1))],
            ['$sort' => ['year' => -1]]
        ];

        $aggregated = $osiris->infrastructureStats->aggregate($pipeline);
        ?>

        <!-- table with all yearly statistics ordered by year -->
        <div class="table-responsive-not">
            <table class="table small my-20 w-auto" id="yearly-statistics">
                <thead>
                    <tr>
                        <th><?= t('common.year') ?></th>
                        <?php foreach ($fields as $field) { ?>
                            <th class="text-right"><?= lang($field['en'], $field['de'] ?? null) ?></th>
                        <?php } ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($aggregated as $stat) { ?>
                        <tr>
                            <th><?= $stat['year'] ?></th>
                            <?php foreach ($fields as $field) { ?>
                                <td class="text-right"><?= number_format($stat[$field['id']] ?? 0, 0, ',', '.') ?></td>
                            <?php } ?>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>


        <div class="box">
            <div class="chart content text-center">
                <h5 class="title mb-0">
                    <?= t('infrastructures.infrastructure_statistics_over_time') ?>
                </h5>

                <div id="chart-infrastructure-stats"></div>
            </div>
        </div>

        <script src="<?= ROOTPATH ?>/js/plotly-3.0.1.min.js" charset="utf-8"></script>
        <script>
            // Load & render
            async function loadStats() {
                //   const infra = $('#infra-select').val();
                const infra = '<?= $infrastructure['id'] ?>';

                const params = new URLSearchParams({
                    infrastructure: infra,
                });

                const res = await fetch(`${ROOTPATH}/api/infrastructure/stats?` + params.toString());
                const json = await res.json();
                const traces = json.data || [];

                // Define a color palette (modify hex values as you like)
                let palette = ['#008083', '#f78104', '#63a308', '#B61F29', '#ECAF00', '#06667d', '#b3b3b3'];

                // Apply colors to each trace (cycles through the palette)
                traces.forEach((trace, i) => {
                    trace.line = trace.line || {};
                    // Only override color if not already set by the API
                    trace.line.color = trace.line.color || palette[i % palette.length];

                    // If markers exist, set their color too
                    if (trace.marker) {
                        trace.marker.color = trace.marker.color || trace.line.color;
                    }
                });

                // Use colorway in layout as a fallback/default palette
                Plotly.newPlot('chart-infrastructure-stats', traces, {
                    paper_bgcolor: 'transparent',
                    plot_bgcolor: 'transparent',
                    colorway: palette,
                    // legend to bottom
                    legend: {
                        orientation: 'h',
                        y: -0.2,
                    },
                    height: 300,
                    margin: {
                        t: 25,
                        r: 20,
                        l: 40,
                        b: 20
                    },
                });
            }

            $(document).ready(loadStats);
        </script>
    <?php
    }
    ?>


    </section>
    <?php if ($showConsortium) { ?>
        <section id="collaborative" style="display:none">
            <h2 class="mt-0">
                <i class="ph ph-handshake text-primary"></i>
                <?= t('common.collaborative_research_infrastructure') ?>
            </h2>

            <h5>
                <?= t('infrastructures.coordinator') ?>
            </h5>
            <table class="table">

                <tbody>
                    <tr>
                        <td>
                            <?php if ($infrastructure['coordinator_institute']) {
                                $org = $Settings->get('affiliation_details');
                            ?>
                                <div class="d-flex align-items-center">
                                    <span class="badge mr-10 success">
                                        <i class="ph ph-heart ph-fw ph-2x m-0"></i>
                                    </span>
                                    <div>
                                        <b><?= $org['name'] ?></b>
                                        <br>
                                        <?= $org['location'] ?? '' ?>
                                        <?php if (isset($org['ror'])) { ?>
                                            <a href="<?= $org['ror'] ?>" class="ml-10" target="_blank" rel="noopener noreferrer">ROR <i class="ph ph-arrow-square-out"></i></a>
                                        <?php } ?>
                                        <br>
                                        <small class="text-success"><?= t('infrastructures.this_is_your_own_organization') ?></small>
                                    </div>
                                </div>

                            <?php } else {
                                $org = $osiris->organizations->findOne(['_id' => DB::to_ObjectID($infrastructure['coordinator_organization'])]);
                            ?>
                                <div class="d-flex align-items-center">
                                    <span data-toggle="tooltip" data-title="<?= $org['type'] ?>" class="badge mr-10">
                                        <?= Organization::getIcon($org['type'], 'ph-fw ph-2x m-0') ?>
                                    </span>
                                    <div>
                                        <a href="<?= ROOTPATH ?>/organizations/view/<?= $org['_id'] ?>" class="link font-weight-bold colorless">
                                            <?= $org['name'] ?>
                                        </a><br>
                                        <?= $org['location'] ?>
                                        <?php if (isset($org['ror'])) { ?>
                                            <a href="<?= $org['ror'] ?>" class="ml-10" target="_blank" rel="noopener noreferrer">ROR <i class="ph ph-arrow-square-out"></i></a>
                                        <?php } ?>

                                    </div>
                                </div>
                            <?php } ?>
                        </td>
                    </tr>

                </tbody>
            </table>

            <h5>
                <?= t('infrastructures.partners_view') ?>
            </h5>
            <table class="table">

                <tbody>
                    <?php if (!$infrastructure['coordinator_institute']) {
                        $org = $Settings->get('affiliation_details');
                    ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <span class="badge mr-10 success">
                                        <i class="ph ph-heart ph-fw ph-2x m-0"></i>
                                    </span>
                                    <div>
                                        <b><?= $org['name'] ?></b>
                                        <br>
                                        <?= $org['location'] ?? '' ?>
                                        <?php if (isset($org['ror'])) { ?>
                                            <a href="<?= $org['ror'] ?>" class="ml-10" target="_blank" rel="noopener noreferrer">ROR <i class="ph ph-arrow-square-out"></i></a>
                                        <?php } ?>
                                        <br>
                                        <small class="text-success"><?= t('infrastructures.this_is_your_own_organization') ?></small>
                                    </div>
                                </div>
                            </td>
                        </tr>

                    <?php }
                    ?>
                    <?php if (empty($infrastructure['collaborative'])) { ?>
                        <tr>
                            <td colspan="2">
                                <?= t('infrastructures.no_partners_connected') ?>
                            </td>
                        </tr>
                        <?php } else foreach ($infrastructure['collaborators'] as $org) {

                        $org = $osiris->organizations->findOne(['_id' => DB::to_ObjectID($org)]);
                        if ($org) { ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span data-toggle="tooltip" data-title="<?= $org['type'] ?>" class="badge mr-10">
                                            <?= Organization::getIcon($org['type'], 'ph-fw ph-2x m-0') ?>
                                        </span>
                                        <div class="">
                                            <a href="<?= ROOTPATH ?>/organizations/view/<?= $org['_id'] ?>" class="link font-weight-bold colorless">
                                                <?= $org['name'] ?>
                                            </a><br>
                                            <?= $org['location'] ?>
                                            <?php if (isset($org['ror'])) { ?>
                                                <a href="<?= $org['ror'] ?>" class="ml-10" target="_blank" rel="noopener noreferrer">ROR <i class="ph ph-arrow-square-out"></i></a>
                                            <?php } ?>

                                        </div>
                                    </div>
                                </td>
                            </tr>
                    <?php  }
                    }  ?>
                </tbody>
            </table>
        </section>
    <?php } ?>
    <br>


    <?php if ($Settings->hasPermission('infrastructures.delete')) { ?>

        <button class="btn danger" type="button" id="delete-infrastructure" aria-haspopup="true" aria-expanded="false" onclick="$(this).next().slideToggle()">
            <i class="ph ph-trash"></i>
            <?= t('action.delete') ?>
            <i class="ph ph-caret-down ml-5" aria-hidden="true"></i>
        </button>
        <div aria-labelledby="delete-infrastructure" style="display: none;">
            <div class="my-20">
                <b class="text-danger"><?= t('common.attention') ?>!</b><br>
                <small>
                    <?= t('infrastructures.the_infrastructure_is_permanently_deleted_and_the_connection_to_all_associa') ?>
                </small>
                <form action="<?= ROOTPATH ?>/crud/infrastructures/delete/<?= $infrastructure['_id'] ?>" method="post">
                    <button class="btn btn-block danger" type="submit"><?= t('common.delete_permanently') ?></button>
                </form>
            </div>
        </div>
    <?php } ?>


</div>

<script src="<?= ROOTPATH ?>/js/infrastructure.js?v=<?= OSIRIS_BUILD ?>" defer></script>

<?php if ($openStatistics) {
    $timeparam = $_GET['edit-stats'];
?>
    <script>
        // scroll to statistics edit box
        document.getElementById('infra-stat-edit-box').classList.remove('hidden');
        document.addEventListener('DOMContentLoaded', () => {
            requestAnimationFrame(() => document.getElementById('infra-stat-edit-box').scrollIntoView());
        });
        // prefill time parameters
        <?php
        switch ($stat_frequency) {
            case 'annual':
                echo "document.getElementById('add-stat-year').value = '$timeparam';";
                break;
            case 'monthly':
                echo "document.getElementById('add-stat-month').value = '$timeparam';";
                break;
            case 'quarterly':
                echo "document.getElementById('add-stat-quarter').value = '$timeparam';";
                break;
            case 'irregularly':
                echo "document.getElementById('add-stat-date').value = '$timeparam';";
                break;
        }
        ?>
    </script>
<?php } ?>
