<?php
require_once BASEPATH . '/php/RichText.php';

/**
 * Page to view a selected group
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * 
 * @link        /groups/view/<id>
 *
 * @package     OSIRIS
 * @since       1.3.0
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */
include_once BASEPATH . '/php/Vocabulary.php';
$Vocabulary = new Vocabulary();

$level = $Groups->getLevel($id);

$children = $Groups->getChildren($group['id']);

$persons = $Groups->getAllPersons($group['id'], null, true);

if (isset($group['head'])) {
    $head = $group['head'];
    if (is_string($head)) $head = [$head];
    else $head = DB::doc2Arr($head);
} else {
    $head = [];
}

$users = array_column($persons, 'username');
$synonyms = DB::doc2Arr($group['synonyms'] ?? []);

$unitInitiatives = [];
$unitInitiativeFields = [];
$unitInitiativeRelationships = [];
if ($level > 0 && $Settings->featureEnabled('initiatives')) {
    if (!class_exists('Initiatives')) require_once BASEPATH . '/php/Initiatives.php';
    if (Initiatives::canView($Settings)) {
        $viewer = $osiris->persons->findOne(['username' => $_SESSION['username']]);
        $unitInitiativeFields = array_column(Initiatives::visibleFields(Initiatives::fields($osiris), DB::doc2Arr($viewer['roles'] ?? [])), 'id');
        if (array_intersect(['units', 'departments'], $unitInitiativeFields)) {
            $initiativeUnitIds = array_values(array_unique(array_map('strval', array_merge([$group['id']], $children))));
            $unitInitiatives = Initiatives::sortCurrentFirst($osiris->initiatives->find(['units' => ['$in' => $initiativeUnitIds]])->toArray());
            foreach ($unitInitiatives as $linkedInitiative) {
                $assignments = [];
                foreach (DB::doc2Arr($linkedInitiative['units'] ?? []) as $unitId) {
                    if (!in_array((string) $unitId, $initiativeUnitIds, true)) continue;
                    $assignments[] = (string) $unitId === (string) $group['id']
                        ? t('initiatives.direct_assignment')
                        : t('initiatives.via_unit', ['unit' => $Groups->getName($unitId)]);
                }
                $unitInitiativeRelationships[(string) $linkedInitiative['_id']] = array_values(array_unique($assignments));
            }
        }
    }
}
$show_general = true;

$edit_perm = ($Settings->hasPermission('units.add') || $Groups->editPermission($id));

$count_activities = 0;
$count_projects = 0;
$count_publications = 0;
$count_wordcloud = 0;
$count_spectrum = 0;
if ($Settings->featureEnabled('spectrum')) {
    $count_spectrum = $osiris->activities->count([
        'units' => $id,
        'type' => 'publication',
        'openalex.topics' => ['$exists' => true, '$ne' => []]
    ]);
}

$publication_filter = [
    'units' => $id,
    'type' => 'publication'
];
$count_publications = $osiris->activities->count($publication_filter);


$activities_filter = [
    'units' => $id,
    'type' => ['$ne' => 'publication']
];
$count_activities = $osiris->activities->count($activities_filter);

if ($Settings->featureEnabled('projects')) {
    $project_filter = [
        '$or' => array(
            ['contact' => ['$in' => $users]],
            ['persons.user' => ['$in' => $users]]
        ),
    ];
    $count_projects = $osiris->projects->count($project_filter);
}


if ($Settings->featureEnabled('wordcloud')) {
    $count_wordcloud = $osiris->activities->count([
        'title' => ['$exists' => true],
        'units' => $id,
        'type' => 'publication'
    ]);
}
?>

<link rel="stylesheet" href="<?= ROOTPATH ?>/css/usertable.css?v=<?= OSIRIS_BUILD ?>">

<!-- all necessary javascript -->
<script src="<?= ROOTPATH ?>/js/chart.min.js"></script>
<script src="<?= ROOTPATH ?>/js/d3.v4.min.js"></script>
<script src="<?= ROOTPATH ?>/js/popover.js"></script>
<script src="<?= ROOTPATH ?>/js/d3-chords.js?v=<?= OSIRIS_BUILD ?>"></script>
<script src="<?= ROOTPATH ?>/js/d3.layout.cloud.js"></script>
<!-- <script src="<?= ROOTPATH ?>/js/d3-graph.js"></script> -->

<!-- all variables for this page -->
<script>
    const USERS = <?= je($users) ?>;
    const DEPT_TREE = <?= je($children) ?>;
    const DEPT = '<?= $id ?>';
</script>
<!-- // my year for the activity timeline -->
<script src="<?= ROOTPATH ?>/js/my-year.js?v=<?= OSIRIS_BUILD ?>"></script>
<script src="<?= ROOTPATH ?>/js/units.js?v=<?= OSIRIS_BUILD ?>"></script>


<style>
    .dept-icon {
        border-radius: 10rem;
        color: white;
        width: 1.6em;
        height: 1.6em;
        display: inline-block;
        background-color: var(--highlight-color);
        text-align: center;
    }

    .dept-icon i.ph {
        margin: 0;
    }

    h1 {
        color: var(--highlight-color);
    }

    blockquote {
        font-style: italic;
        border-left: 5px solid var(--secondary-color);
        padding-left: 1rem;
        margin: 1rem 0;
    }

    #research p,
    #general p {
        text-align: justify;
    }

    @media (min-width: 768px) {

        #research figure,
        #general .head {
            max-width: 100%;
            float: right;
            margin: 0 0 1rem 2rem;
        }
    }

    #research figure figcaption {
        font-size: 1.2rem;
        color: var(--muted-color);
        font-style: italic;
    }
</style>


<div <?= $Groups->cssVar($id) ?> class="">
    <div class="btn-toolbar">

        <?php if ($edit_perm) { ?>
            <div class="btn-group">
                <a class="btn" href="<?= ROOTPATH ?>/groups/edit/<?= $id ?>">
                    <i class="ph ph-note-pencil ph-fw"></i>
                    <?= t('action.edit') ?>
                </a>
                <!-- <a class="btn" href="#add-person-modal">
                    <i class="ph ph-user-plus ph-fw"></i>
                    <?= t('common.add_person') ?>
                </a> -->
                <a href="<?= ROOTPATH ?>/groups/new?parent=<?= $id ?>" class="btn">
                    <i class="ph ph-plus-circle ph-fw"></i>
                    <?= t('groups.add_child_unit') ?>
                </a>
            </div>
        <?php } ?>


        <?php if ($Settings->featureEnabled('portal')) { ?>
            <div class="btn-group">
                <a class="btn" href="<?= ROOTPATH ?>/preview/group/<?= $id ?>">
                    <i class="ph ph-eye ph-fw"></i>
                    <?= t('common.preview') ?>
                </a>
            </div>
        <?php } ?>
    </div>

    <h1>
        <?= e(localized($group['name'] ?? '-')) ?>
    </h1>
    <h3 class="subtitle">
        <?= $Groups->getUnit($group['unit'] ?? null, 'name') ?>
        <b class="badge pill primary font-size-12 ml-10">
            Level <?= $Groups->getLevel($id) ?>
        </b>
    </h3>

    <?= $Settings->printTopics($group['topics'] ?? [], 'mt-10'); ?>

    <!-- TAB AREA -->

    <nav class="pills mt-20 mb-0">
        <a onclick="navigate('general')" id="btn-general" class="btn active">
            <i class="ph ph-info" aria-hidden="true"></i>
            <?= t('common.general') ?>
        </a>
        <a onclick="navigate('persons')" id="btn-persons" class="btn">
            <i class="ph ph-users" aria-hidden="true"></i>
            <?= t('common.persons') ?>
            <span class="index"><?= count($users) ?></span>
        </a>

        <?php if (!empty($group['research'] ?? null) || $count_spectrum > 0) { ?>

            <a onclick="navigate('research')" id="btn-research" class="btn">
                <i class="ph ph-lightbulb" aria-hidden="true"></i>
                <?= t('common.research') ?>
            </a>
        <?php } ?>


        <?php if ($level !== 0) { ?>
            <a onclick="navigate('graph')" id="btn-graph" class="btn">
                <i class="ph ph-graph" aria-hidden="true"></i>
                <?= t('common.graph')  ?>
            </a>
        <?php } ?>


        <?php
        if ($count_publications > 0) { ?>
            <a onclick="navigate('publications')" id="btn-publications" class="btn">
                <i class="ph ph-books" aria-hidden="true"></i>
                <?= t('common.publications')  ?>
                <span class="index"><?= $count_publications ?></span>
            </a>
        <?php } ?>

        <?php
        if ($count_activities > 0) { ?>
            <a onclick="navigate('activities')" id="btn-activities" class="btn">
                <i class="ph ph-briefcase" aria-hidden="true"></i>
                <?= t('common.activities')  ?>
                <span class="index"><?= $count_activities ?></span>
            </a>
        <?php } ?>

        <?php
        if ($count_projects > 0) { ?>
            <a onclick="navigate('projects')" id="btn-projects" class="btn">
                <i class="ph ph-tree-structure" aria-hidden="true"></i>
                <?= t('common.projects')  ?>
                <span class="index"><?= $count_projects ?></span>
            </a>
        <?php } ?>

        <?php
        if ($count_wordcloud > 0) { ?>
            <a onclick="navigate('wordcloud')" id="btn-wordcloud" class="btn">
                <i class="ph ph-cloud" aria-hidden="true"></i>
                <?= t('common.word_cloud')  ?>
            </a>
        <?php } ?>

        <?php if ($level != 0) { ?>
            <a onclick="navigate('collab')" id="btn-collab" class="btn">
                <i class="ph ph-users-three" aria-hidden="true"></i>
                <?= t('groups.other_units')  ?>
            </a>
        <?php } ?>

        <?php if ($Settings->hasPermission('raw-data')) { ?>
            <a onclick="navigate('raw')" id="btn-raw" class="btn">
                <i class="ph ph-brackets-curly" aria-label="<?= t('common.raw_data') ?>"></i>
            </a>
        <?php } ?>

    </nav>


    <?php if ($Settings->hasPermission('raw-data')) {
        $raw_data = $group;
        $show_raw = false;
        include_once BASEPATH . '/components/raw-data.php';
    } ?>

    <section id="general">
        <!-- head -->

        <?php
        $children = $osiris->groups->find(['parent' => $id], ['sort' => ['order' => 1]])->toArray();

        if ($edit_perm) { ?>
            <?php include_once BASEPATH . '/header-editor.php'; ?>
            <!-- reorder modal -->
            <div id="reorder-modal" class="modal">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <span class="close">&times;</span>
                        <h2><?= t('groups.reorder_child_units') ?></h2>
                        <form action="<?= ROOTPATH ?>/crud/groups/reorder/<?= $id ?>" method="post">
                            <p>
                                <?= t('groups.drag_and_drop_to_reorder') ?>
                            </p>
                            <ul id="reorder-list" class="list">
                                <?php foreach ($children as $child) { ?>
                                    <li class="cursor-pointer">
                                        <input type="hidden" name="order[]" value="<?= $child['_id'] ?>">
                                        <?= e(localized($child['name'])) ?>
                                    </li>
                                <?php } ?>
                            </ul>
                            <button type="submit" class="btn"><?= t('action.save') ?></button>
                        </form>
                        <script>
                            $('#reorder-list').sortable({
                                // handle: ".handle",
                                // change: function( event, ui ) {}
                            });
                        </script>
                    </div>
                </div>
            </div>

        <?php } ?>

        <div class="row row-eq-spacing">
            <div class="col-lg-3 order-last order-lg-first">
                <table class="table">
                    <tbody>
                        <tr>
                            <td>
                                <span class="key"><?= t('groups.parent_unit') ?></span>
                                <?php if ($group['parent']) { ?>
                                    <a href="<?= ROOTPATH ?>/groups/view/<?= $group['parent'] ?>"><?= $Groups->getName($group['parent']) ?></a>
                                <?php } else { ?>
                                    -
                                <?php } ?>
                            </td>
                        </tr>
                        <?php if (!empty($synonyms)) { ?>
                            <tr>
                                <td>
                                    <span class="key"><?= t('common.synonyms') ?></span>
                                    <ul class="list m-0">
                                        <?php foreach ($synonyms as $synonym) { ?>
                                            <li><?= e($synonym) ?></li>
                                        <?php } ?>
                                    </ul>
                                </td>
                            </tr>
                        <?php } ?>
                        <tr>
                            <td>

                                <span class="key"><?= t('groups.child_units') ?></span>

                                <?php if (!empty($children)) { ?>
                                    <ul class="list">
                                        <?php foreach ($children as $child) { ?>
                                            <li>
                                                <a href="<?= ROOTPATH ?>/groups/view/<?= $child['id'] ?>"><?= e(localized($child['name'])) ?></a><br>
                                                <small class="text-muted"><?= $child['unit'] ?></small>
                                            </li>
                                        <?php } ?>
                                    </ul>
                                    <?php if ($edit_perm) { ?>
                                        <a href="#reorder-modal" class="btn primary small" id="reorder">
                                            <i class="ph ph-sort-ascending"></i>
                                            <?= t('groups.reorder_child_units') ?>
                                        </a>
                                    <?php } ?>
                                <?php } else { ?>
                                    -
                                <?php } ?>

                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="col-lg-9">
                <?php
                $head = $group['head'] ?? [];
                if (is_string($head)) $head = [$head];
                else $head = DB::doc2Arr($head);

                usort($persons, function ($a, $b) use ($head) {
                    return in_array($a['username'], $head)  ? -1 : 1;
                });
                if (!empty($head)) { ?>
                    <div class="head">
                        <h5 class="mt-0"><?= $Groups->getUnit($group['unit'] ?? null, 'head') ?></h5>
                        <div>
                            <?php foreach ($head as $h) {
                                $name = $DB->getNameFromId($h);
                                if (empty($name)) continue; // skip if no name found
                            ?>
                                <a href="<?= ROOTPATH ?>/profile/<?= $h ?>" class="colorless d-flex align-items-center border bg-white p-10 rounded mt-10">
                                    <?= $Settings->printProfilePicture($h, 'profile-img small mr-20') ?>
                                    <div class="">
                                        <h5 class="my-0">
                                            <?= $name ?>
                                        </h5>
                                    </div>
                                </a>
                            <?php } ?>
                        </div>

                    </div>
                <?php } ?>


                <?php if (isset($group['kdsf-ffk'])) { ?>
                    <h5 class="mt-20">
                        <?= t('groups.research_fields') ?>
                    </h5>
                    <div class="kdsf-ffk">
                        <?php
                        $value = DB::doc2Arr($group['kdsf-ffk']);
                        $return = '<ul class="list mb-0">';
                        foreach ($value as $k) {
                            $kdsf = $Vocabulary->getKDSF($k, 'labels');
                            if (empty($kdsf)) continue;
                            $return .= '<li>' . lang($kdsf['en'], $kdsf['de'] ?? null) . '</li>';
                        }
                        echo $return . '</ul>';
                        ?>
                    </div>
                <?php } ?>

                <?php if (!empty(localized($group['description'] ?? []))) { ?>
                    <h5>
                        <?= t('groups.about') ?>
                    </h5>
                    <div id="description">
                        <?= RichText::render(localized($group['description'] ?? ''), shorten: false) ?>
                    </div>
                <?php } ?>

                <?php include BASEPATH . '/pages/groups/images.php'; ?>
                <?php
                // Reuse the same cards on internal unit and external organization pages.
                $linkedInitiatives = $unitInitiatives;
                $initiativeFields = $unitInitiativeFields;
                $initiativeRelationships = $unitInitiativeRelationships;
                include BASEPATH . '/components/initiative-cards.php';
                ?>
            </div>
        </div>

    </section>


    <section id="research" style="display:none;">

        <div class="row row-eq-spacing mt-0">
            <?php if (isset($group['research']) && !empty($group['research'])) { ?>
                <div class="col-md">
                    <h3>
                        <?= t('groups.research_interests') ?>
                        <?php if ($edit_perm) { ?>
                            <a class="font-size-16" href="<?= ROOTPATH ?>/groups/public/<?= $id ?>#section-research-interest">
                                <i class="ph ph-note-pencil ph-fw"></i>
                                <span class="sr-only"><?= t('action.edit') ?></span>
                            </a>
                        <?php } ?>
                    </h3>
                    <?php foreach ($group['research'] as $r) { ?>
                        <div class="box">
                            <div class="content">
                                <h5 class="title">
                                    <?= e(localized($r['title'] ?? '')) ?>
                                </h5>
                                <h6 class="subtitle font-size-16"><?= e(localized($r['subtitle'] ?? '')) ?></h6>
                                <?= RichText::render(localized($r['info'] ?? ''), shorten: true) ?>
                            </div>
                            <?php if (!empty($r['projects'] ?? null)) {
                                echo '<hr>';
                                echo '<div class="content">';
                                echo '<h4>' . t('groups.selected_projects') . '</h4>';
                                foreach ($r['projects'] as $a) {
                                    echo $a;
                                }
                                echo '</div>';
                            } ?>

                            <?php if (!empty($r['activities'] ?? null)) {
                                echo '<hr>';
                                echo '<div class="content">';
                                echo '<h4>' . t('groups.selected_research_activities') . '</h4>';
                                foreach ($r['activities'] as $i => $a) {
                                    $doc = $DB->getActivity($a);
                                    echo $doc['rendered']['web'];
                                    if ($i < count($r['activities']) - 1) {
                                        echo '<br>';
                                    }
                                }
                                echo '</div>';
                            } ?>

                        </div>

                    <?php } ?>
                </div>
            <?php } ?>

            <?php
            if ($Settings->featureEnabled('spectrum')) {
                $spectrum = $osiris->activities->aggregate([
                    ['$match' => [
                        'units' => $id,
                        'type' => 'publication',
                        'openalex.topics' => ['$exists' => true, '$ne' => []]
                    ]],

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
                <div class="col-md">
                    <h3>
                        <?= t('common.research_spectrum') ?>
                    </h3>
                    <?php
                    if (!empty($spectrum)) :
                        include_once BASEPATH . "/php/Spectrum.php";
                        Spectrum::render($spectrum, $count_spectrum, '', '{"units":"' . $id . '"}');
                    else : ?>
                        <p>
                            <?= t('common.no_research_spectrum_is_assigned_to_this_unit') ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php } ?>
        </div>

    </section>


    <section id="persons" style="display: none;">

        <h3><?= t('common.employees') ?></h3>

        <table class="table cards w-full" id="user-table">
            <thead>
                <th></th>
                <th></th>
            </thead>
            <tbody>
            </tbody>
        </table>
    </section>


    <section id="publications" style="display:none">

        <h2><?= t('common.publications') ?></h2>

        <div class="mt-20 w-full">
            <table class="table dataTable responsive" id="publication-table">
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
    </section>


    <section id="activities" style="display:none">
        <h2><?= t('common.other_activities') ?></h2>

        <div class="box">
            <div class="content">
                <div class="btn-toolbar justify-content-between">
                    <div id="event-selector"></div>
                    <div>
                        <div class="input-group small mr-10">
                            <div class="input-group-prepend">
                                <button class="btn" onclick="$('#activity-year').val(parseInt($('#activity-year').val()) - 1).change()"><i class="ph ph-caret-left"></i></button>
                            </div>
                            <input type="number" class="form-control" id="activity-year" placeholder="<?= t('common.year') ?>" value="<?= date('Y') ?>" onchange="timelineChart({'units': DEPT})">
                            <div class="input-group-append">
                                <button class="btn" onclick="$('#activity-year').val(parseInt($('#activity-year').val()) + 1).change()"><i class="ph ph-caret-right"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div id="timeline"></div>
        </div>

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
    </section>



    <?php if ($Settings->featureEnabled('projects')) { ?>
        <section id="projects" style="display:none">

            <?php
            if ($count_projects > 0) {
                $projects = $osiris->projects->find($project_filter, ['sort' => ["start" => -1, "end" => -1]]);

                $ongoing = [];
                $past = [];

                require_once BASEPATH . "/php/Project.php";
                $Project = new Project();
                foreach ($projects as $project) {
                    $Project->setProject($project);
                    if ($Project->inPast()) {
                        $past[] = $Project->widgetSmall();
                    } else {
                        $ongoing[] = $Project->widgetSmall();
                    }
                }
            ?>
                <?php if (!empty($ongoing)) { ?>
                    <h3><?= t('common.ongoing_projects') ?></h3>
                    <div class="row row-eq-spacing my-0">

                        <?php foreach ($ongoing as $html) { ?>
                            <div class="col-md-6">
                                <?= $html ?>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>

                <?php if (!empty($past)) { ?>
                    <h3><?= t('common.past_projects') ?></h3>
                    <div class="row row-eq-spacing my-0">

                        <?php foreach ($past as $html) { ?>
                            <div class="col-md-6">
                                <?= $html ?>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>

            <?php } ?>

            <!-- <h3 class="title">
            <?= t('common.timeline_of_all_approved_projects') ?>
        </h3>
        <div class="box">
            <div class="content">
                <div id="project-timeline"></div>
            </div>
        </div> -->
        </section>
    <?php } ?>

    <?php if ($Settings->featureEnabled('wordcloud')) { ?>
        <section id="wordcloud" style="display:none">
            <h3 class=""><?= t('common.word_cloud') ?></h3>

            <p class="text-muted">
                <?= t('common.based_on_the_title_and_abstract_if_available_of_activities_in_osiris') ?>
            </p>
            <div id="wordcloud-chart" style="max-width: 80rem" ;></div>
        </section>
    <?php } ?>


    <section id="collab" style="display:none">

        <?php if ($level !== 0) { ?>

            <h3><?= t('common.collaboration_with_other_groups') ?></h3>
            <p class="text-muted">
                <?= t('common.based_on_publications_within_the_past_5_years') ?>
            </p>
            <div id="collab-chart" style="max-width: 60rem"></div>

        <?php } ?>



    </section>

    <?php if ($level !== 0) { ?>

        <section id="graph" style="display:none">
            <h3><?= t('common.graph') ?></h3>

            <p class="text-muted m-0">
                <?= t('common.based_on_publications_with_associated_affiliations') ?>
            </p>
            <div id="collabGraph" class="mw-full w-800"></div>

        </section>
    <?php } ?>

</div>