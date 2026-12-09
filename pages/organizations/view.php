<?php

/**
 * The detail view of an organization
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
include_once BASEPATH . "/php/Project.php";

$Project = new Project();

$created_by = $organization['created_by'] ?? null;
$edit_perm = ($created_by == $_SESSION['username'] || $Settings->hasPermission('organizations.edit'));

$mongo_id = $organization['_id'];
$str_id = strval($mongo_id);


$linkedInitiatives = [];
$initiativeRelationships = [];
$initiativeFields = [];
if ($Settings->featureEnabled('initiatives')) {
    if (!class_exists('Initiatives')) require_once BASEPATH . '/php/Initiatives.php';
    if (Initiatives::canView($Settings)) {
        $viewer = $osiris->persons->findOne(['username' => $_SESSION['username']]);
        $visibleInitiativeFields = Initiatives::visibleFields(Initiatives::fields($osiris), DB::doc2Arr($viewer['roles'] ?? []));
        $initiativeFields = array_column($visibleInitiativeFields, 'id');
        $organizationFields = array_intersect(['organization', 'organizations', 'funding_organization'], $initiativeFields);
        if ($organizationFields) {
            $filter = ['$or' => array_values(array_map(fn($field) => [$field => $str_id], $organizationFields))];
            $linkedInitiatives = Initiatives::sortCurrentFirst($osiris->initiatives->find($filter)->toArray());
            if (!class_exists('Modules')) require_once BASEPATH . '/php/Modules.php';
            $initiativeModules = new Modules(entity: 'initiatives');
            $initiativeModules->setFields($visibleInitiativeFields);
            foreach ($linkedInitiatives as $linkedInitiative) {
                foreach ($organizationFields as $field) {
                    if (in_array($str_id, (array) DB::doc2Arr($linkedInitiative[$field] ?? []), true)) {
                        $initiativeRelationships[(string) $linkedInitiative['_id']][] = $initiativeModules->get_name($field);
                    }
                }
            }
        }
    }
}

$activityFilter = [
    '$or' => [
        ['organization' => $str_id],
        ['organizations' => $str_id]
    ]
];
$activities = $osiris->activities->find($Settings->getActivityFilter($activityFilter), ['projection' => ['_id' => 1]])->toArray();

$count_spectrum = 0;
$spectrum_filter = null;
$projects = [];
if ($Settings->featureEnabled('projects')) {
    $projects = $osiris->projects->find([
        '$or' => [
            ['collaborators.organization' => $str_id],
            ['funding_organization' => $str_id],
            ['university' => $str_id],
        ]
    ])->toArray();
}


if ($Settings->featureEnabled('spectrum')) {
    $spectrum_filter =  [
        'openalex.topics.id' => ['$exists' => true],
        'type' => 'publication',
        '$or' => [['organization' => $str_id], ['organizations' => $str_id]]
    ];
    if ($Settings->featureEnabled('projects')) {
        $project_ids = array_map(function ($project) {
            return ($project['_id']);
        }, $projects);
        $spectrum_filter['$or'][] = ['projects' => ['$in' => $project_ids]];
    }
    $spectrum_filter = $Settings->getActivityFilter($spectrum_filter);
    $count_spectrum = $osiris->activities->count($spectrum_filter);
}
$infrastructures = [];
if ($Settings->featureEnabled('infrastructures')) {
    $infrastructures = $osiris->infrastructures->find(['collaborators' => $str_id])->toArray();
}
$teaching_modules = [];
if ($Settings->featureEnabled('teaching-modules', true)) {
    $teaching_modules = $osiris->teaching->find(['organization' => $str_id])->toArray();
}
$showCooperations = $Settings->featureEnabled('cooperations') && $Settings->hasPermission('cooperations.view');
$organizationTabs = ['general' => ['label' => t('common.general'), 'icon' => 'info']];
if ($showCooperations) {
    require_once BASEPATH . '/php/Cooperations.php';
    $organizationCooperations = iterator_to_array(Cooperations::overviewRows($osiris, $Settings, $str_id), false);
    $organizationTabs['cooperations'] = ['label' => t('admin.cooperations'), 'icon' => 'handshake', 'count' => count($organizationCooperations)];
}
if ($activities) $organizationTabs['activities'] = ['label' => t('common.activities'), 'icon' => 'book-bookmark', 'count' => count($activities)];
if ($Settings->featureEnabled('spectrum') && $count_spectrum > 0) $organizationTabs['spectrum'] = ['label' => t('common.research_spectrum'), 'icon' => 'lightbulb'];
if ($projects) $organizationTabs['projects'] = ['label' => t('common.projects'), 'icon' => 'tree-structure', 'count' => count($projects)];
if ($infrastructures) $organizationTabs['infrastructures'] = ['label' => $Settings->infrastructureLabel(), 'icon' => 'cube-transparent', 'count' => count($infrastructures)];
if ($teaching_modules) $organizationTabs['teaching'] = ['label' => t('organizations.connected_teaching_modules'), 'icon' => 'chalkboard-teacher', 'count' => count($teaching_modules)];
if ($linkedInitiatives) $organizationTabs['initiatives'] = ['label' => t('common.initiatives'), 'icon' => 'compass', 'count' => count($linkedInitiatives)];
?>
<style>
    .org-logo {
        max-width: 15rem;
        max-height: 10rem;
        object-fit: contain;
        border-radius: 8px;

        /* border: var(--border-width) solid var(--border-color); */
        background-color: white;
    }

    .org-logo-placeholder {
        width: 10rem;
        height: 10rem;
        border-radius: 8px;
        border: var(--border-width) solid var(--primary-color);
        background-color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary-color);
    }

    .org-logo-placeholder i {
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
                    <?= t('organizations.change_organization_logo') ?>
                </h2>

                <form action="<?= ROOTPATH ?>/crud/organizations/upload-picture/<?= $mongo_id ?>" method="post" enctype="multipart/form-data">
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
                <form action="<?= ROOTPATH ?>/crud/organizations/upload-picture/<?= $mongo_id ?>" method="post">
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



<div data-organization-page>
    <div class="organization">
        <div class="d-flex align-items-center mb-20">
            <div class="position-relative mr-20">
                <?php
                Organization::printLogo($organization, 'org-logo', t('common.logo_of') . ' ' . $organization['name'], $organization['type'] ?? '');
                ?>

                <?php if ($edit_perm) { ?>
                    <a href="#change-picture" class="edit-picture"><i class="ph ph-edit"></i></a>
                <?php } ?>
            </div>
            <h1 class="title">
                <?= $organization['name'] ?>
            </h1>
        </div>
        <div class="btn-toolbar">
            <?php if ($Settings->hasPermission('organizations.edit')) { ?>
                <a href="<?= ROOTPATH ?>/organizations/edit/<?= $mongo_id ?>" class="btn primary">
                    <i class="ph ph-edit"></i>
                    <?= t('organizations.edit_organization') ?>
                </a>
            <?php } ?>
        </div>

        <nav class="pills my-20" aria-label="<?= e(t('common.organization')) ?>">
            <?php foreach ($organizationTabs as $tabId => $tab): ?>
                <a href="#section-<?= e($tabId) ?>" class="btn <?= $tabId === 'general' ? 'active' : '' ?>" data-organization-tab="<?= e($tabId) ?>" <?= $tabId === 'general' ? 'aria-current="page"' : '' ?>>
                    <i class="ph ph-<?= e($tab['icon']) ?>" aria-hidden="true"></i> <?= e($tab['label']) ?>
                    <?php if (isset($tab['count'])): ?><span class="index"><?= (int) $tab['count'] ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <section id="section-general" data-organization-section="general">
            <div class="row row-eq-spacing mt-0">
                <div class="col-md-6">
                    <h2 class="mt-0"><i class="ph-duotone ph-info text-primary" aria-hidden="true"></i> <?= t('common.general') ?></h2>
                    <table class="table">
                        <tbody>
                            <tr>
                                <td colspan="2">
                                    <span class="key"><?= t('common.type') ?></span>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <?= ucfirst($organization['type']) ?>
                                        <?= Organization::getIcon($organization['type'], 'ph-fw ph-2x m-0') ?>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <span class="key"><?= t('common.name') ?></span>
                                    <?= $organization['name'] ?>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <span class="key"><?= t('common.synonyms_alternative_names_acronyms') ?></span>
                                    <?= !empty($organization['synonyms']) ? implode(', ', DB::doc2Arr($organization['synonyms'])) : '-' ?>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <span class="key"><?= t('common.location') ?></span>
                                    <?= $organization['location'] ?? '-' ?>
                                </td>
                                <td>
                                    <span class="key"><?= t('common.country') ?></span>
                                    <?php if (!empty($organization['country'] ?? '')) { ?>
                                        <?= $DB->getCountry($organization['country'], t('common.field_name_language')) ?>
                                    <?php } else { ?>
                                        -
                                    <?php } ?>

                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <span class="key"><?= t('common.latitude') ?></span>
                                    <?= $organization['lat'] ?? '-' ?>
                                </td>
                                <td>
                                    <span class="key"><?= t('common.longitude') ?></span>
                                    <?= $organization['lng'] ?? '-' ?>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <span class="key"><?= t('organizations.ror') ?></span>
                                    <?php if (!empty($organization['ror'] ?? '')) { ?>
                                        <a href="<?= $organization['ror'] ?>" target="_blank" rel="noopener noreferrer">
                                            <i class="ph ph-arrow-square-out"></i>
                                            <?= $organization['ror'] ?>
                                        </a>
                                    <?php } else { ?>
                                        -
                                    <?php } ?>
                                </td>

                                <td>
                                    <span class="key"><?= t('common.url') ?></span>
                                    <?php if (!empty($organization['url'] ?? '')) {
                                        $url = $organization['url'];
                                        if (isset($url['value'])) {
                                            $url = $url['value'];
                                        }
                                        if (!str_starts_with($url, 'http')) {
                                            $url = 'http://' . $url;
                                        }
                                    ?>
                                        <a href="<?= $url ?>" target="_blank" rel="noopener noreferrer" class="short-link">
                                            <i class="ph ph-arrow-square-out"></i>
                                            <?= $url ?>
                                        </a>
                                    <?php } else { ?>
                                        -
                                    <?php } ?>
                                </td>
                            </tr>
                            <tr>
                                <!-- is_collaborator -->
                                <td>
                                    <span class="key"><?= t('organizations.collaborator') ?></span>
                                    <?= isset($organization['is_collaborator']) && $organization['is_collaborator'] ? t('common.yes') : t('common.no') ?>
                                </td>
                                <td>
                                    <span class="key"><?= t('organizations.collaboration_timeframe') ?></span>
                                    <?= fromToYear($organization['collaboration_start_date'] ?? null, $organization['collaboration_end_date'] ?? null, true) ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="col-md-6">
                    <?php if (!empty($organization['lat'] ?? null) && !empty($organization['lng'] ?? null)) { ?>
                        <div class="map-container mb-20" style="height: 300px;">
                            <div id="map" style="height: 100%;"></div>
                        </div>

                        <script src="<?= ROOTPATH ?>/js/plotly-3.0.1.min.js" charset="utf-8"></script>
                        <script>
                            var layout = {
                                title: '',
                                showlegend: false,
                                geo: {
                                    scope: 'world',
                                    showcountries: true,
                                    showland: true,
                                    showocean: true,
                                    bgcolor: '#f1f1f1',
                                    countrycolor: '#afafaf',
                                    landcolor: '#ffffff',
                                    oceancolor: '#e0e0e0',
                                    subunitcolor: '#afafaf',
                                    coastlinecolor: '#afafaf',
                                    countrywidth: 1,
                                    subunitwidth: 1,
                                    resolution: 110,
                                    // framewidth: 0,
                                    framecolor: '#afafaf',
                                    projection: {
                                        type: 'natural earth'
                                    },
                                    // center: {
                                    //     lon: <?= $organization['lng'] ?>,
                                    //     lat: <?= $organization['lat'] ?>
                                    // },
                                },
                                margin: {
                                    r: 0,
                                    t: 0,
                                    b: 0,
                                    l: 0
                                },
                                // no borders, no background
                                paper_bgcolor: 'transparent',
                                plot_bgcolor: 'transparent',
                            };
                            var data = [{
                                type: 'scattergeo',
                                locationmode: 'country names',
                                lat: [<?= $organization['lat'] ?>],
                                lon: [<?= $organization['lng'] ?>],
                                hoverinfo: 'text',
                                text: ['<?= addslashes(lang($organization['name'], $organization['name_de'] ?? null)) ?>'],
                                mode: 'markers',
                                marker: {
                                    size: 10,
                                    color: '#d62728',
                                    line: {
                                        width: 1,
                                        color: 'rgba(68, 68, 68, 0.6)'
                                    }
                                }
                            }];

                            Plotly.newPlot("map", data, layout, {
                                showLink: false
                            });
                        </script>

                    <?php } ?>

                </div>

            </div>
        </section>
    </div>

    <?php if ($showCooperations): ?>
        <section id="section-cooperations" data-organization-section="cooperations" hidden>
            <h2 class="mt-0">
                <i class="ph-duotone ph-handshake" aria-hidden="true"></i>
                <?= t('admin.cooperations') ?>
            </h2>
            <?php if ($Settings->hasPermission('cooperations.edit')): ?>
                <div class="btn-toolbar my-20">
                    <a class="btn primary" href="<?= ROOTPATH ?>/cooperations/new?organization=<?= e($str_id) ?>"><i class="ph ph-plus"></i> <?= t('cooperations.new') ?></a>
                </div>
            <?php endif; ?>
            <?php
            $cooperationOrganizationId = $str_id;
            $cooperationOverviewRows = $organizationCooperations;
            include BASEPATH . '/components/cooperation-overview.php';
            unset($cooperationOrganizationId, $cooperationOverviewRows);
            ?>
        </section>
    <?php endif; ?>
    <?php if ($linkedInitiatives): ?>
        <section id="section-initiatives" data-organization-section="initiatives" hidden>
            <?php include BASEPATH . '/components/initiative-cards.php'; ?>
        </section>
    <?php endif; ?>

    <style>
        .module:not(.initiative-card) {
            border: none;
            box-shadow: none;
            padding: 0;
            margin: 0;
        }

        a.module:not(.initiative-card):hover {
            box-shadow: none;
            transform: none;
            color: var(--primary-color);
        }
    </style>


    <?php
    if ($Settings->featureEnabled('spectrum') && $count_spectrum > 0) {
        $spectrum = $osiris->activities->aggregate([
            ['$match' => $spectrum_filter],

            // total number of matched activities
            ['$unwind' => '$openalex.topics'],

            // group by topic id
            ['$group' => [
                '_id' => '$openalex.topics.id',
                'count' => ['$sum' => 1],
                'sumScore' => ['$sum' => '$openalex.topics.score'],
                'topic' => ['$first' => '$openalex.topics']
            ]],

            // compute averages + share
            ['$addFields' => [
                'avg_score' => ['$divide' => ['$sumScore', '$count']],
                'share' => ['$divide' => ['$count', $count_spectrum]],
                // optional combined weight (tweakable)
                'weight' => ['$multiply' => [
                    ['$divide' => ['$count', $count_spectrum]],
                    ['$divide' => ['$sumScore', $count_spectrum]]
                ]]
            ]],

            // filter noise
            ['$match' => ['share' => ['$gte' => 0.05]]],

            ['$sort' => ['weight' => -1]],
            ['$limit' => 25]
        ])->toArray();
    ?>
        <section id="section-spectrum" data-organization-section="spectrum" hidden>
            <div id="spectrum-container">
                <h2 class="mt-0">
                    <i class="ph-duotone ph-lightbulb" aria-hidden="true"></i>
                    <?= t('organizations.associated_research_spectrum') ?>
                </h2>
                <p>
                    <?= t('common.research_spectrum_connected_description') ?>
                </p>
                <?php
                if (!empty($spectrum)) :
                    include_once BASEPATH . "/php/Spectrum.php";
                    Spectrum::render($spectrum, $count_spectrum);
                else : ?>
                    <p>
                        <?= t('organizations.no_research_spectrum_is_assigned_to_this_organization') ?>
                    </p>
                <?php endif; ?>
            </div>
        </section>
    <?php } ?>


    <?php if (!empty($activities)): ?>
        <section id="section-activities" data-organization-section="activities" hidden>
            <h2 class="mt-0">
                <i class="ph-duotone ph-book-bookmark" aria-hidden="true"></i>
                <?= t('common.connected_activities') ?>
            </h2>
            <table class="table dataTable responsive w-full" id="activities-table" data-organization-activities="<?= e(je($activityFilter)) ?>">
                <thead>
                    <tr>
                        <th><?= t('common.type') ?></th>
                        <th><?= t('common.activity') ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </section>
    <?php endif; ?>

    <?php if ($Settings->featureEnabled('projects') && !empty($projects)) { ?>
        <section id="section-projects" data-organization-section="projects" hidden>
            <h2 class="mt-0">
                <i class="ph-duotone ph-tree-structure" aria-hidden="true"></i>
                <?= t('common.connected_projects') ?>
            </h2>

            <div class="mt-20 w-full">
                <table class="table dataTable responsive" id="projects-table">
                    <thead>
                        <tr>
                            <th class="w-100"><?= t('common.type') ?></th>
                            <th><?= t('common.project') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        foreach ($projects as $project) {
                            $Project->setProject($project);
                        ?>
                            <tr>
                                <td>
                                    <?= $Project->getType('ph-fw ph-2x m-0') ?>
                                </td>
                                <td>
                                    <?= $Project->widgetSmall() ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <script>
                $('#projects-table').DataTable({});
            </script>
        </section>
    <?php } ?>



    <?php if ($Settings->featureEnabled('infrastructures') && !empty($infrastructures)) { ?>
        <section id="section-infrastructures" data-organization-section="infrastructures" hidden>
            <h2 class="mt-0">
                <i class="ph-duotone ph-cube-transparent" aria-hidden="true"></i>
                <?= t('organizations.connected_infrastructures') ?>
            </h2>

            <div class="mt-20 w-full">
                <table class="table dataTable responsive" id="infrastructures-table">
                    <thead>
                        <tr>
                            <th><?= $Settings->infrastructureLabel() ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        foreach ($infrastructures as $infra) {
                        ?>
                            <tr>
                                <td>
                                    <h6 class="m-0">
                                        <a href="<?= ROOTPATH ?>/infrastructures/view/<?= $infra['_id'] ?>" class="link">
                                            <?= e(localized($infra['name'])) ?>
                                        </a>
                                        <br>
                                    </h6>

                                    <div class="text-muted mb-5">
                                        <?php if (!empty(localized($infra['subtitle'] ?? ''))) { ?>
                                            <?= e(localized($infra['subtitle'])) ?>
                                        <?php } else { ?>
                                            <?= get_preview(localized($infra['description'] ?? ''), 300) ?>
                                        <?php } ?>
                                    </div>
                                    <div>
                                        <?= fromToYear($infra['start_date'], $infra['end_date'] ?? null, true) ?>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <script>
                $('#infrastructures-table').DataTable({});
            </script>
        </section>
    <?php } ?>

    <?php if ($Settings->featureEnabled('teaching-modules', true) && !empty($teaching_modules)) { ?>
        <section id="section-teaching" data-organization-section="teaching" hidden>
            <h2>
                <?= t('organizations.connected_teaching_modules') ?>
            </h2>

            <div class="mt-20 w-full">
                <table class="table dataTable responsive" id="teaching-modules-table">
                    <thead>
                        <tr>
                            <th><?= t('common.module_no') ?></th>
                            <th><?= t('common.title') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        foreach ($teaching_modules as $module) {

                        ?>
                            <tr>
                                <td>
                                    <a href="<?= ROOTPATH ?>/teaching/view/<?= strval($module['_id']) ?>">
                                        <?= e($module['module']) ?>
                                    </a>
                                </td>
                                <td>
                                    <?= e($module['title']) ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <script>
                $('#teaching-modules-table').DataTable({});
            </script>
        </section>
    <?php } ?>


    <?php if ($Settings->hasPermission('organizations.delete')) { ?>
        <button type="button" class="btn danger mt-20" id="delete-organization" onclick="$('#delete-organization-confirm').toggle();$(this).toggle();">
            <i class="ph ph-trash"></i>
            <?= t('organizations.delete_organization') ?>
        </button>

        <div class="mt-20 alert danger" style="display: none;" id="delete-organization-confirm">
            <form action="<?= ROOTPATH ?>/crud/organizations/delete/<?= $str_id ?>" method="post">
                <h4 class="title">
                    <?= t('organizations.delete_organization') ?>
                </h4>
                <p>
                    <?= t('organizations.are_you_sure_you_want_to_delete_this_organization') ?>
                </p>
                <button type="submit" class="btn danger">
                    <?= t('action.delete') ?>
                </button>
            </form>
        </div>
    <?php } ?>



    <?php if (isset($_GET['verbose'])) {
        dump($organization, true);
    } ?>
</div>
<script src="<?= ROOTPATH ?>/js/organization.js?v=<?= OSIRIS_BUILD ?>" defer></script>