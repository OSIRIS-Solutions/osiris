<?php

/**
 * Page to see all projects
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * 
 * @link        /projects
 *
 * @package     OSIRIS
 * @since       1.2.2
 * @category   Projects
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

require_once BASEPATH . "/php/Project.php";
$Project = new Project();

// $Format = new Document(true);
$form = $form ?? array();

$topicsEnabled = $Settings->featureEnabled('topics') && $osiris->topics->count() > 0;
$tagsEnabled = $Settings->featureEnabled('tags');

function val($index, $default = '')
{
    $val = $GLOBALS['form'][$index] ?? $default;
    if (is_string($val)) {
        return e($val);
    }
    return $val;
}

$pagetitle = t('common.projects');
$filter = [];
if (!$Settings->hasPermission('projects.view')) {
    $filter = [
        '$or' => [
            ['persons.user' => $_SESSION['username']],
            ['created_by' => $_SESSION['username']],
            ['contact' => $_SESSION['username']],
            ['supervisor' => $_SESSION['username']]
        ]
    ];
    $pagetitle = t('projects.my_projects');
}
include_once BASEPATH . "/php/Vocabulary.php";
$Vocabulary = new Vocabulary();

?>

<link rel="stylesheet" href="<?= ROOTPATH ?>/css/projecttable.css?v=<?= OSIRIS_BUILD ?>">

<style>
    .index {
        /* color: transparent; */
        height: 1rem;
        width: 1rem;
        background-color: transparent;
        border-radius: 50%;
        display: inline-block;
        margin-left: .5rem;
    }

    .index.active {
        background-color: var(--secondary-color);
        box-shadow: 0 0 3px 0.2rem rgba(238, 114, 3, 0.6);
    }

    table.dataTable td.dt-control:before {
        display: inline-block;
        box-sizing: border-box;
        content: "";
        border-top: 5px solid transparent;
        border-left: 10px solid rgba(0, 0, 0, 0.5);
        border-bottom: 5px solid transparent;
        border-right: 0px solid transparent;
    }

    .dropdown-menu .item.active {
        background-color: var(--primary-color-20);
        color: var(--primary-color);
        font-weight: bold;
    }
</style>


<h1 class="mt-0">
    <i class="ph-duotone ph-tree-structure"></i>
    <?= $pagetitle ?>
</h1>


<button class="btn primary float-right" onclick="$('.filter-wrapper').slideToggle()">Filter <i class="ph ph-caret-down"></i></button>


<div class="btn-toolbar">

    <div class="btn-group">
        <a href="<?= ROOTPATH ?>/projects/statistics" class="btn">
            <i class="ph ph-chart-line-up"></i>
            <?= t('common.statistics') ?>
        </a>
        <a href="<?= ROOTPATH ?>/visualize/map" class="btn">
            <i class="ph ph-map-pin-line"></i>
            <?= t('projects.show_on_map') ?>
        </a>
    </div>
    <a href="<?= ROOTPATH ?>/projects/search" class="btn">
        <i class="ph ph-magnifying-glass-plus"></i>
        <?= t('navigation.advanced_search') ?>
    </a>

    <?php if ($Settings->canProjectsBeCreated()) { ?>
        <a href="<?= ROOTPATH ?>/projects/new" class="">
            <i class="ph ph-plus"></i>
            <?= t('projects.add_new_project') ?>
        </a>
    <?php } ?>

</div>



<div class="row row-eq-spacing">
    <div class="col order-last order-sm-first">

        <div class="dropdown float-right">
            <button class="btn small" data-toggle="dropdown" type="button" id="dropdown-1" aria-haspopup="true" aria-expanded="false">
                <i class="ph ph-sort-ascending"></i>
                <?= t('common.sort') ?> <i class="ph ph-caret-down ml-5" aria-hidden="true"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdown-1">
                <a class="item" onclick="sortTable(this, 3, 'asc')">Start date (ASC)</a>
                <a class="item active" onclick="sortTable(this, 3, 'desc')">Start date (DESC)</a>
                <a class="item" onclick="sortTable(this, 4, 'asc')">End date (ASC)</a>
                <a class="item" onclick="sortTable(this, 4, 'desc')">End date (DESC)</a>
                <a class="item" onclick="sortTable(this, 0, 'asc')">Name (ASC)</a>
                <a class="item" onclick="sortTable(this, 0, 'desc')">Name (DESC)</a>
            </div>
        </div>

        <table class="table cards w-full" id="project-table">
            <thead>
                <th>Project</th>
            </thead>
            <tbody>
                <tr>
                    <td class="text-center">
                        <i class="ph ph-spinner-third text-muted"></i>
                        <?= t('projects.loading_projects') ?>
                    </td>
                </tr>
            </tbody>
        </table>

    </div>

    <div class="col-3 filter-wrapper">

        <div class="filters content" id="filters">
            <!-- <div class="content" > -->
            <div class="title">Filter</div>

            <!-- <div id="searchpanes"></div> -->

            <div id="active-filters"></div>
            <div class="filter">
                <table id="filter-own" class="table small simple">
                    <tr>
                        <td>
                            <a data-type="<?= $USER['username'] ?>" onclick="filterProjects(this, '<?= $USER['username'] ?>', 13)" class="item" id="<?= $USER['username'] ?>-btn">
                                <span>
                                    <i class="ph ph-user"></i>&nbsp;
                                    <?= $USER['displayname'] ??  $USER['username'] ?>
                                </span>
                            </a>
                        </td>
                    </tr>
                </table>
            </div>


            <h6>
                <?= t('common.by_type') ?>
                <a class="float-right" onclick="filterProjects('#filter-type .active', null, 1)"><i class="ph ph-x"></i></a>
            </h6>
            <div class="filter">
                <table id="filter-type" class="table small simple">
                    <?php
                    $vocab = $Project->getProjectTypes();
                    foreach ($vocab as $v) { ?>
                        <tr style="--highlight-color: <?= $v['color'] ?>;">
                            <td>
                                <a data-type="<?= $v['id'] ?>" onclick="filterProjects(this, '<?= $v['id'] ?>', 1)" class="item" id="<?= $v['id'] ?>-btn" style="color:var(--highlight-color);">
                                    <span>
                                        <i class="ph ph-<?= $v['icon'] ?>"></i>&nbsp;
                                        <?= lang($v['name'], $v['name_de'] ?? null) ?>
                                    </span>
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                </table>
            </div>


            <h6>
                <?= t('projects.by_timeline') ?>
                <a class="float-right" onclick="filterProjects('#filter-timeline .active', null, 15)"><i class="ph ph-x"></i></a>
            </h6>
            <div class="filter">
                <table id="filter-timeline" class="table small simple">
                    <tr style="--highlight-color: var(--success-color);">
                        <td>
                            <a data-type="ongoing" onclick="filterProjects(this, 'ongoing', 15)" class="item" id="ongoing-btn" style="color:var(--highlight-color);">
                                <span>
                                    <i class="ph ph-calendar-check"></i>&nbsp;
                                    <?= t('projects.ongoing') ?>
                                </span>
                            </a>
                        </td>
                    </tr>
                    <tr style="--highlight-color: var(--danger-color);">
                        <td>
                            <a data-type="past" onclick="filterProjects(this, 'past', 15)" class="item" id="past-btn" style="color:var(--highlight-color);">
                                <span>
                                    <i class="ph ph-calendar-x"></i>&nbsp;
                                    <?= t('projects.past') ?>
                                </span>
                            </a>
                        </td>
                    </tr>
                    <tr style="--highlight-color: var(--signal-color);">
                        <td>
                            <a data-type="future" onclick="filterProjects(this, 'future', 15)" class="item" id="future-btn" style="color:var(--highlight-color);">
                                <span>
                                    <i class="ph ph-calendar-plus"></i>&nbsp;
                                    <?= t('projects.future') ?>
                                </span>
                            </a>
                        </td>
                    </tr>
                </table>
            </div>


            <h6>
                <?= t('common.by_funder') ?>
                <a class="float-right" onclick="filterProjects('#filter-funder .active', null, 2)"><i class="ph ph-x"></i></a>
            </h6>
            <div class="filter">
                <table id="filter-funder" class="table small simple">
                    <?php
                    $vocab = $Vocabulary->getValues('funder');
                    foreach ($vocab as $v) { ?>
                        <tr>
                            <td>
                                <!-- Note: the $ sign is important, since otherwise, "Bund" will also match "Bundesländer" -->
                                <a data-type="<?= $v['id'] ?>" onclick="filterProjects(this, '<?= $v['id'] ?>$', 2)" class="item" id="<?= $v['id'] ?>-btn" style="color:inherit;">
                                    <span>
                                        <?= lang($v['en'], $v['de'] ?? null) ?>
                                    </span>
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                </table>
            </div>


            <?php if ($topicsEnabled) { ?>
                <h6>
                    <?= $Settings->topicLabel() ?>
                    <a class="float-right" onclick="filterProjects('#filter-topics .active', null, 9)"><i class="ph ph-x"></i></a>
                </h6>

                <div class="filter">
                    <table id="filter-topics" class="table small simple">
                        <?php foreach ($osiris->topics->find([], ['sort' => ['inactive' => 1]]) as $a) {
                            $topic_id = $a['id'];
                        ?>
                            <tr style="--highlight-color:  <?= $a['color'] ?>; <?= ($a['inactive'] ?? false) ? 'opacity: 0.5;' : '' ?>">
                                <td>
                                    <a data-type="<?= $topic_id ?>" onclick="filterProjects(this, '<?= $topic_id ?>', 9)" class="item" id="<?= $topic_id ?>-btn">
                                        <span style="color: var(--highlight-color)">
                                            <?= lang($a['name'], $a['name_en'] ?? null) ?>
                                        </span>
                                    </a>
                                </td>
                            </tr>
                        <?php } ?>
                    </table>

                </div>
            <?php } ?>


            <?php if ($tagsEnabled) { ?>
                <h6>
                    <?= $Settings->tagLabel() ?>
                    <a class="float-right" onclick="filterProjects('#filter-tags .active', null, 16)"><i class="ph ph-x"></i></a>
                </h6>
                <div class="filter" style="max-height: 15rem; overflow-y: auto;">
                    <table id="filter-tags" class="table small simple">
                        <?php
                        $keywords = DB::doc2Arr($Settings->get('tags', []));
                        foreach ($keywords as $tag) {
                            $tagId = preg_replace('/[^a-z0-9]+/i', '-', strtolower($tag));
                        ?>
                            <tr>
                                <td>
                                    <a data-type="<?= $tag ?>" onclick="filterProjects(this, '<?= $tag ?>', 16)" class="item" id="<?= $tagId ?>-btn">
                                        <span><?= $tag ?></span>
                                    </a>
                                </td>
                            </tr>
                        <?php } ?>
                    </table>
                </div>
            <?php } ?>


            <h6>
                <?= t('common.by_organisational_unit') ?>
                <a class="float-right" onclick="filterProjects('#filter-units .active', null, 8)"><i class="ph ph-x"></i></a>
            </h6>
            <div class="filter">
                <table id="filter-units" class="table small simple">
                    <?php foreach ($Departments as $dept_id => $dept) { ?>
                        <tr <?= $Groups->cssVar($dept_id) ?>>
                            <td>
                                <a data-type="<?= $dept_id ?>" onclick="filterProjects(this, '<?= $dept_id ?>', 8)" class="item colorless" id="<?= $dept_id ?>-btn">
                                    <span><?= $dept ?></span>
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                </table>
            </div>

            <h6>
                <?= t('projects.by_subproject') ?>
                <a class="float-right" onclick="filterProjects('#filter-subproject .active', null, 14)"><i class="ph ph-x"></i></a>
            </h6>
            <div class="filter">
                <table id="filter-subproject" class="table small simple">
                    <tr>
                        <td>
                            <a data-type="false" onclick="filterProjects(this, '<?= t('projects.main_project') ?>', 14)" class="item" id="subproject-false-btn">
                                <span>
                                    <i class="ph ph-git-commit"></i>&nbsp;
                                    <?= t('projects.main_projects') ?>
                                </span>
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <a data-type="true" onclick="filterProjects(this, '<?= t('common.subproject') ?>', 14)" class="item" id="subproject-true-btn">
                                <span>
                                    <i class="ph ph-git-merge"></i>&nbsp;
                                    <?= t('common.subprojects') ?>
                                </span>
                            </a>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- 
            <h6>
                <?= t('common.by_time') ?>
                <a class="float-right" onclick="resetTime()"><i class="ph ph-x"></i></a>
            </h6>

            <div class="input-group">
                <div class="input-group-prepend">
                    <label for="filter-from" class="input-group-text w-50"><?= t('common.from') ?></label>
                </div>
                <input type="date" name="from" id="filter-from" class="form-control">
            </div>
            <div class="input-group mt-10">
                <div class="input-group-prepend">
                    <label for="filter-from" class="input-group-text w-50"><?= t('common.to_list') ?></label>
                </div>
                <input type="date" name="to" id="filter-to" class="form-control">
            </div> -->

        </div>
    </div>
</div>



<script>
    const topicsEnabled = <?= $topicsEnabled ? 'true' : 'false' ?>;

    var dataTable;

    const minEl = document.querySelector('#filter-from');
    const maxEl = document.querySelector('#filter-to');

    const activeFilters = $('#active-filters')
    const headers = [{
            title: lang('common.project'),
            key: 'name'
        },
        {
            title: lang('common.type'),
            key: 'type'
        },
        {
            title: <?= je(t('common.funder_list')) ?>,
            key: 'funder'
        },
        {
            title: lang('common.start_date'),
            key: 'start_date'
        },
        {
            title: lang('common.end_date'),
            key: 'end_date'
        },
        {
            title: lang('common.role'),
            key: 'role'
        },
        {
            title: <?= je(t('common.applicant')) ?>,
            key: 'applicant'
        },
        {
            title: <?= je(t('projects.proposal_id')) ?>,
            key: 'proposal_id'
        },
        {
            title: lang('common.units'),
            key: 'units'
        },
        {
            title: '<?= $Settings->topicLabel() ?>',
            key: 'topics'
        },
        {
            title: lang('common.funding_organizations'),
            key: 'funding_organization'
        },
        {
            title: lang('common.project'),
            key: 'name'
        },
        {
            title: lang('common.title'),
            key: 'title'
        },
        {
            title: <?= je(t('projects.staff')) ?>,
            key: 'persons'
        },
        {
            title: lang('common.subproject'),
            key: 'subproject'
        },
        {
            title: <?= je(t('projects.timeline')) ?>,
            key: 'timeline'
        },
        {
            title: '<?= $Settings->tagLabel() ?>',
            key: 'tags'
        }
    ]

    function renderType(data, subproject = false) {
        <?php
        $vocab = $Project->getProjectTypes();
        foreach ($vocab as $v) { ?>
            if (data == '<?= $v['id'] ?>' || data == '<?= $v['id'] ?>') {
                let icon = '<i class="ph ph-<?= $v['icon'] ?>"></i>';
                if (subproject) {
                    icon = `<i class="ph ph-git-merge"></i>`
                }
                return `<span class="badge" style="color: <?= $v['color'] ?>">
                            ${icon}&nbsp;<?= lang($v['name'], $v['name_de'] ?? null) ?>
                        </span>`
            }
        <?php } ?>
        // Legacy types
        if (data == 'Eigenfinanziert' || data == 'self-funded') {
            return `<span class="badge text-signal">
                        <i class="ph ph-piggy-bank"></i>&nbsp;${<?= je(t('common.self_funded')) ?>}
                        </span>`
        }
        if (data == 'Stipendium' || data == 'stipendiate') {
            return `<span class="badge text-success no-wrap">
                        <i class="ph ph-tip-jar"></i>&nbsp;${<?= je(t('common.stipendiate')) ?>}
                        </span>`
        }
        if (data == 'Drittmittel' || data == 'third-party') {
            return `<span class="badge text-danger">
                        <i class="ph ph-hand-coins"></i>&nbsp;${<?= je(t('common.third_party_funded')) ?>}
                        </span>`
        }
        if (data == 'Teilprojekt' || data == 'subproject') {
            return `<span class="badge text-danger">
                        <i class="ph ph-hand-coins"></i>&nbsp;${lang('common.subproject')}
                        </span>`
        }
        return data;
    }

    <?php
    $projectExportNames = ['units' => [], 'topics' => [], 'funding_organization' => []];
    foreach ($Groups->groups as $unit) $projectExportNames['units'][$unit['id']] = localized($unit['name'] ?? '');
    foreach ($osiris->topics->find() as $topic) $projectExportNames['topics'][$topic['id']] = localized($topic['name'] ?? '') ?: lang($topic['en'] ?? $topic['id'], $topic['de'] ?? null);
    foreach ($osiris->organizations->find([], ['projection' => ['name' => 1]]) as $organization) $projectExportNames['funding_organization'][(string) $organization['_id']] = $organization['name'] ?? '';
    ?>
    const projectExportNames = <?= je($projectExportNames) ?>;
    function renderProjectReferences(data, type, field) {
        const entries = (Array.isArray(data) ? data : (data ? [data] : [])).filter(item => item !== null);
        const ids = entries.map(item => typeof item === 'object'
            ? (item.id ?? item.unit ?? item.$oid ?? '') : String(item));
        // Sidebar filters continue to match IDs instead of translated names.
        if (type === 'filter') return ids.join(', ');
        const names = entries.map((item, index) => {
            const label = projectExportNames[field][ids[index]];
            if (typeof label === 'string' && label) return label;
            const name = typeof item === 'object' ? item.name : null;
            if (typeof name === 'string') return name;
            if (name && typeof name === 'object') {
                return name[<?= je(currentLanguage()) ?>] || name.en
                    || Object.values(name).find(value => typeof value === 'string' && value.trim()) || ids[index];
            }
            return ids[index];
        }).filter(Boolean).join(', ');
        return type === 'display' ? $('<div>').text(names).html() : names;
    }

    function renderFunder(row) {
        if (!row.funder && row.scholarship) return row.scholarship;
        return row.funder ?? '';
    }

    function renderRole(data) {
        if (data == 'coordinator') {
            return `<span class="badge text-signal">
        <i class="ph ph-crown-simple"></i>
        ${<?= je(t('common.coordinator')) ?>}
        </span>`
        }
        if (data == 'associated') {
            return `<span class="badge text-success">
        <i class="ph ph-address-book"></i>
        ${<?= je(t('projects.associated')) ?>}
        </span>`
        }
        return `<span class="badge text-muted">
        <i class="ph ph-handshake"></i>
        ${lang('common.partner')}
        </span>`
    }

    function renderContact(row) {
        if (!row.contact && row.supervisor)
            return `<a href="<?= ROOTPATH ?>/profile/${row.supervisor}">${row.applicant}</a>`;
        if (!row.contact)
            return row.applicant;
        return `<a href="<?= ROOTPATH ?>/profile/${row.contact}">${row.applicant}</a>`
    }

    function renderTopic(data) {
        let topics = '';
        if (topicsEnabled && data && data.length > 0 && Array.isArray(data)) {
            topics = '<span class="topic-icons">'
            data.forEach(function(topic) {
                topics += `<a href="<?= ROOTPATH ?>/topics/view/${topic}" class="topic-icon topic-${topic}"></a> `
            })
            topics += '</span>'
        }
        return topics;
    }

    function renderDate(data) {
        var start = data.start_date;
        // format from ISO to MM/YYYY
        if (start) {
            start = new Date(start).toLocaleDateString('de-DE', {
                month: 'short',
                year: 'numeric'
            });
        }
        var end = data.end_date;
        if (end) {
            end = new Date(end).toLocaleDateString('de-DE', {
                month: 'short',
                year: 'numeric'
            });
            return `${start} - ${end}`;
        } else {
            return start;
        }
    }

    function renderTimeline(data, type, row) {
        let startDate = row.start_date; // ISO date string
        let endDate = row.end_date; // ISO date string
        if (startDate === undefined || endDate === undefined) {
            return 'unknown';
        }
        if (startDate && new Date(startDate) > new Date()) {
            return `future`;
        }
        // check if end is in the past
        if (endDate && new Date(endDate) < new Date()) {
            return `past`;
        }
        return `ongoing`;
    }

    $(document).ready(function() {
        dataTable = new DataTable('#project-table', {
            ajax: {
                url: '<?= ROOTPATH ?>/api/projects',
                // add data to the request
                data: {
                    json: JSON.stringify(<?= je($filter) ?>),
                    // formatted: true
                    table: true,
                    raw: true
                },
            },
            type: 'GET',
            deferRender: true,
            responsive: true,
            buttons: [{
                    text: '<i class="ph ph-magnifying-glass-plus"></i> <?= t('navigation.advanced_search') ?>',
                    className: 'btn small text-primary mr-10',
                    action: function(e, dt, node, config) {
                        window.location.href = '<?= ROOTPATH ?>/projects/search';
                    }
                },
                {
                    extend: 'excelHtml5',
                    exportOptions: {
                        columns: [11, 1, 2, 10, 3, 4, 5, 6, 7, 8, 9],
                        orthogonal: 'export'
                    },
                    className: 'btn small',
                    title: function() {
                        var filters = []
                        activeFilters.find('.badge').find('span').each(function(i, el) {
                            filters.push(el.innerHTML)
                        })
                        console.log(filters);
                        if (filters.length == 0) return "OSIRIS All Projects";
                        return 'OSIRIS Projects ' + filters.join('_')
                    },
                    text: '<i class="ph ph-file-xls"></i> Export'
                },
            ],
            dom: 'fBrtip',
            columnDefs: [{
                    target: 0,
                    data: 'name',
                    render: function(data, type, row) {
                        let persons = '';
                        if (Array.isArray(row.persons)) {
                            persons = row.persons.map(a => a.name).join(', ')
                        } else if (row.persons) {
                            persons = row.persons;
                        }
                        let acronym = '';
                        if (row.acronym) {
                            acronym = row.acronym + ' – ';
                        }
                        return `
                        ${renderTopic(row.topics ?? [])}
                        <div class="d-flex flex-column h-full">
                        <h4 class="m-0">
                            <a href="<?= ROOTPATH ?>/projects/view/${row.id}">${acronym}${data}</a>
                        </h4>
                       
                        <div class="flex-grow-1">
                         <p class="text-muted mt-0">${renderDate(row)}</p>
                        
                        ${persons}

                        </div>
                        <hr />
                        
                        <div class="d-flex justify-content-between">
                            ${renderType(row.type, row.subproject ?? false)}
                            <span class="badge">
                            ${renderFunder(row)}
                            </span>
                        </div>
                    </div>
                        `
                        // ${renderFunder(row)}
                        // ${renderContact(row)}
                        // ${renderRole(row.role)}
                    }
                },
                {
                    target: 1,
                    data: 'type',
                    searchable: true,
                    visible: false,
                    title: lang('common.type')
                },
                {
                    target: 2,
                    data: 'funder',
                    defaultContent: '',
                    searchable: true,
                    visible: false,
                    title: <?= je(t('common.funder_42a12979')) ?>,
                    render: (data, type, row) => renderFunder(row)
                },
                {
                    target: 3,
                    data: 'start_date',
                    searchable: true,
                    visible: false,
                    title: lang('common.start_date')
                },
                {
                    target: 4,
                    data: 'end_date',
                    searchable: true,
                    visible: false,
                    title: lang('common.end_date')
                },
                {
                    target: 5,
                    data: 'role',
                    searchable: true,
                    visible: false,
                    defaultContent: '',
                    title: lang('common.role')
                },
                {
                    target: 6,
                    data: 'applicant',
                    searchable: true,
                    visible: false,
                    defaultContent: '',
                    title: <?= je(t('common.applicant')) ?>
                },
                {
                    target: 7,
                    data: 'proposal_id',
                    render: (data, type) => {
                        const id = data && typeof data === 'object' ? (data.$oid ?? '') : (data ?? '');
                        return type === 'display' ? $('<div>').text(id).html() : id;
                    },
                    searchable: true,
                    visible: false,
                    title: <?= je(t('projects.proposal_id')) ?>,
                    defaultContent: '-',
                },
                {
                    target: 8,
                    data: 'units',
                    render: (data, type) => renderProjectReferences(data, type, 'units'),
                    searchable: true,
                    visible: false,
                    defaultContent: '',
                    title: lang('common.units')
                },
                {
                    target: 9,
                    data: 'topics',
                    searchable: true,
                    visible: false,
                    defaultContent: '',
                    title: <?= je(t('common.topics')) ?>,
                    render: (data, type) => renderProjectReferences(data, type, 'topics')
                },
                {
                    target: 10,
                    data: 'funding_organization',
                    render: (data, type) => renderProjectReferences(data, type, 'funding_organization'),
                    searchable: true,
                    visible: false,
                    defaultContent: '',
                    title: lang('common.funding_organizations')
                },
                {
                    target: 11,
                    data: 'name',
                    searchable: true,
                    visible: false,
                    defaultContent: '',
                    title: lang('common.project')
                },
                {
                    target: 12,
                    data: 'title',
                    searchable: false,
                    visible: false,
                    defaultContent: '',
                    title: lang('common.title')
                },
                {
                    target: 13,
                    data: 'persons',
                    searchable: true,
                    visible: false,
                    defaultContent: '',
                    title: <?= je(t('projects.staff')) ?>,
                    render: (data, type, row) => {
                        if (Array.isArray(data)) {
                            return data.map(a => a.user).join(', ')
                        }
                        return data
                    }
                },
                {
                    target: 14,
                    data: 'subproject',
                    defaultContent: false,
                    searchable: true,
                    visible: false,
                    title: lang('common.subproject'),
                    render: (data, type, row) => {
                        if (data) {
                            return lang('common.subproject');
                        }
                        return <?= je(t('projects.main_project')) ?>;
                    }
                },
                {
                    target: 15,
                    data: 'timeline',
                    searchable: true,
                    visible: false,
                    defaultContent: '',
                    title: <?= je(t('projects.timeline')) ?>,
                    render: (data, type, row) => renderTimeline(data, type, row)
                },
                {
                    target: 16,
                    data: 'tags',
                    searchable: true,
                    visible: false,
                    defaultContent: '',
                    title: '<?= $Settings->tagLabel() ?>',
                }
            ],
            order: [
                [3, 'desc']
            ],
            paging: true,
            autoWidth: true,
            pageLength: 8,
        });

        // $('#project-table_wrapper').prepend($('.filters'))


        var initializing = true;
        dataTable.on('init', function() {

            var hash = readHash();
            console.log(hash);
            if (hash.status !== undefined) {
                filterProjects(document.getElementById(hash.status + '-btn'), hash.status, 7)
            }
            if (hash.units !== undefined) {
                filterProjects(document.getElementById(hash.unit + '-btn'), hash.unit, 8)
            }
            if (hash.role !== undefined) {
                filterProjects(document.getElementById(hash.role + '-btn'), hash.role, 5)
            }
            if (hash.type !== undefined) {
                filterProjects(document.getElementById(hash.type + '-btn'), hash.type, 1)
            }
            if (hash.funder !== undefined) {
                filterProjects(document.getElementById(hash.funder + '-btn'), hash.funder, 2)
            }
            if (hash.subproject !== undefined) {
                filterProjects(document.getElementById('subproject-' + hash.subproject + '-btn'), hash.subproject, 14)
            }
            if (hash.timeline !== undefined) {
                filterProjects(document.getElementById(hash.timeline + '-btn'), hash.timeline, 15)
            }
            if (topicsEnabled && hash.topics !== undefined) {
                filterProjects(document.getElementById(hash.topics + '-btn'), hash.topics, 9)
            }
            if (hash.tags !== undefined) {
                var tagId = hash.tags.replace(/[^a-z0-9]+/gi, '-').toLowerCase() + '-btn';
                var tag = document.getElementById(tagId).getAttribute('data-type');
                filterProjects(document.getElementById(tagId), tag, 16)
            }

            if (hash.search !== undefined) {
                dataTable.search(decodeURIComponent(hash.search)).draw();
            }
            if (hash.page !== undefined) {
                dataTable.page(parseInt(hash.page) - 1).draw('page');
            }
            initializing = false;

            // count data for the filter and add it to the filter
            let all_filters = {
                1: '#filter-type',
                2: '#filter-funder',
                8: '#filter-units',
                9: '#filter-topics',
                14: '#filter-subproject',
                16: '#filter-tags',
                // 15: '#filter-timeline'
            }
            for (const key in all_filters) {
                if (Object.prototype.hasOwnProperty.call(all_filters, key)) {
                    const element = all_filters[key];
                    const filter = $(element).find('a')
                    filter.each(function(i, el) {
                        let type = $(el).data('type')
                        const count = dataTable.column(key).data().filter(function(d) {
                            if (key == 8 || key == 9 || key == 16) {
                                return d !== null && d.includes(type)
                            }
                            return d == type
                        }).length
                        $(el).append(` <em>${count}</em>`)
                    })
                }
            }
        });


        dataTable.on('draw', function(e, settings) {
            if (initializing) return;
            var info = dataTable.page.info();
            writeHash({
                page: info.page + 1,
                search: dataTable.search(),
            })
        });

    });


    function filterProjects(btn, activity = null, column = 1) {
        var tr = $(btn).closest('tr')
        var table = tr.closest('table')
        $('#filter-' + column).remove()
        const field = headers[column]
        const hash = {}
        hash[field.key] = activity

        if (tr.hasClass('active') || activity === null) {
            hash[field.key] = null
            table.find('.active').removeClass('active')
            dataTable.columns(column).search("", true, false, true).draw();

        } else {

            table.find('.active').removeClass('active')
            tr.addClass('active')
            dataTable.column(column).search(activity, true, false, true).draw();
            // dataTable.column(column).data().filter(function (value, index) {
            //     return value == activity;
            // });
            // indicator
            const filterBtn = $('<span class="badge" id="filter-' + column + '">')
            filterBtn.html(`<b>${field.title}:</b> <span>${activity}</span>`)
            const a = $('<a>')
            a.html('&times;')
            a.on('click', function() {
                filterProjects(btn, null, column);
            })
            filterBtn.append(a)
            activeFilters.append(filterBtn)
        }
        writeHash(hash)

    }

    function sortTable(el, column, direction = 'asc') {
        $(el).closest('.dropdown-menu').find('.active').removeClass('active');
        $(el).addClass('active');

        dataTable.order([column, direction]).draw();
        return false;
    }
</script>
