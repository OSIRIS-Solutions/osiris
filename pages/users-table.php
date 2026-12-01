<?php

/**
 * Page to browse all users
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * 
 * @link        /user/browse
 *
 * @package     OSIRIS
 * @since       1.0.0
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */


$topicsEnabled = $Settings->featureEnabled('topics') && $osiris->topics->count() > 0;

$data_fields = $Settings->get('person-data');
if (!is_null($data_fields)) {
    $data_fields = DB::doc2Arr($data_fields);
} else {
    $fields = file_get_contents(BASEPATH . '/data/person-fields.json');
    $fields = json_decode($fields, true);

    $data_fields = array_filter($fields, function ($field) {
        return $field['default'] ?? false;
    });
    $data_fields = array_column($data_fields, 'id');
}

$active = function ($field) use ($data_fields) {
    return in_array($field, $data_fields);
};
$keyword_name = 'Keywords';
if ($active('keywords')) {
    $keyword_name = $Settings->get('staff-keyword-name', 'Keywords');
}

$permissionRoles = [];
if (is_string($_GET['permission'] ?? null)) {
    $permissionRoles = array_column($osiris->adminRights->find(
        ['right' => $_GET['permission'], 'value' => true],
        ['projection' => ['role' => 1, '_id' => 0]]
    )->toArray(), 'role');
}

?>

<link rel="stylesheet" href="<?= ROOTPATH ?>/css/usertable.css?v=<?= OSIRIS_BUILD ?>">

<?php if ($Settings->featureEnabled('portal')) { ?>
    <a href="<?= ROOTPATH ?>/preview/persons" class="btn float-right"><i class="ph ph-eye"></i> <?= t('common.preview') ?></a>
<?php } ?>
<?php if ($Settings->hasPermission('user.synchronize') && strtoupper(USER_MANAGEMENT) === 'LDAP') { ?>
    <a href="<?= ROOTPATH ?>/synchronize-users" class="btn float-right"><i class="ph ph-sync"></i> <?= t('people.synchronize_users') ?></a>
<?php } ?>

<h1>
    <i class="ph-duotone ph-student"></i>
    <?= t('common.users') ?>
</h1>

<div class="btn-toolbar">
    <?php if ($active('expertise')) { ?>
        <a class="btn small primary" href="<?= ROOTPATH ?>/expertise">
            <i class="ph ph-barbell"></i> <?= t('common.expertise') ?>
        </a>
    <?php } ?>
    <?php if ($active('keywords')) { ?>
        <a class="btn small primary" href="<?= ROOTPATH ?>/keywords">
            <i class="ph ph-tag"></i> <?= $keyword_name ?>
        </a>
    <?php } ?>
</div>

<div class="row row-eq-spacing">
    <div class="col-lg-9">

        <table class="table cards w-full" id="user-table">
            <thead>
                <th><?= t('common.image') ?></th>
                <th></th>
                <th><?= t('common.units') ?></th>
                <th><?= t('common.active') ?></th>
                <th><?= t('people.names') ?></th>
                <th><?= t('people.research_topics') ?></th>
                <th><?= t('common.name_first') ?></th>
                <th><?= t('common.name_last') ?></th>
                <th><?= t('people.academic_title') ?></th>
                <th><?= t('common.email') ?></th>
                <th><?= t('common.telephone') ?></th>
                <th><?= t('common.position') ?></th>
                <th><?= t('common.orcid') ?></th>
                <th><?= t('people.username') ?></th>
                <th><?= $keyword_name ?></th>
            </thead>
            <tbody>

            </tbody>
        </table>

    </div>

    <div class="col-lg-3 d-none d-lg-block">

        <div class="on-this-page-filter filters content" id="filters">

            <div class="title">Filter</div>

            <div id="active-filters"></div>

            <h6>
                <?= t('common.by_organisational_unit') ?>
                <a class="float-right" onclick="filterUsers('#filter-unit .active', null, 2)"><i class="ph ph-x"></i></a>
            </h6>
            <div class="filter">
                <table id="filter-unit" class="table simple">
                    <?php foreach ($Departments as $id => $dept) { ?>
                        <tr <?= $Groups->cssVar($id) ?>>
                            <td>
                                <a data-type="<?= $id ?>" onclick="filterUsers(this, '<?= $id ?>', 2)" class="item d-block colorless" id="<?= $id ?>-btn">
                                    <span><?= $dept ?></span>
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                </table>
            </div>

            <h6>
                <?= t('people.by_role') ?>
                <a class="float-right" onclick="filterUsers('#filter-role .active', null, 15)"><i class="ph ph-x"></i></a>
            </h6>
            <div class="filter">
                <table id="filter-role" class="table simple">
                    <?php foreach ($Settings->getRoles() as $role) {
                        if ($role == 'user') continue;
                    ?>
                        <tr>
                            <td>
                                <a data-type="<?= $role ?>" onclick="filterUsers(this, '<?= $role ?>', 15)" class="item d-block colorless" id="<?= $role ?>-btn">
                                    <span><?= strtoupper($role) ?></span>
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                </table>
            </div>


            <?php if ($topicsEnabled) { ?>
                <h6><?= $Settings->topicLabel() ?>
                    <a class="float-right" onclick="filterUsers('#filter-type .active', null, 5)"><i class="ph ph-x"></i></a>
                </h6>

                <div class="filter">
                    <table id="filter-type" class="table small simple">
                        <?php foreach ($osiris->topics->find([], ['sort' => ['order' => 1]]) as $a) {
                            $id = $a['id'];
                        ?>
                            <tr style="--highlight-color:  <?= $a['color'] ?>;">
                                <td>
                                    <a data-type="<?= $id ?>" onclick="filterUsers(this, '<?= $id ?>', 5)" class="item" id="<?= $id ?>-btn">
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

            <?php if ($active('keywords')) {
                $keywords = $Settings->get('staff-keywords', []);
                if (!empty($keywords) && count($keywords) > 0) { ?>
                    <h6><?= $keyword_name ?>
                        <a class="float-right" onclick="filterUsers('#filter-keywords .active', null, 14)"><i class="ph ph-x"></i></a>
                    </h6>

                    <div class="filter">
                        <table id="filter-keywords" class="table small simple">
                            <?php foreach ($keywords as $kw) { ?>
                                <tr>
                                    <td>
                                        <a data-type="<?= $kw ?>" onclick="filterUsers(this, '<?= $kw ?>', 14)" class="item" id="<?= $kw ?>-btn">
                                            <span><?= $kw ?></span>
                                        </a>
                                    </td>
                                </tr>
                            <?php } ?>
                        </table>
                    </div>
            <?php }
            } ?>


            <h6><?= t('people.active_workers') ?></h6>
            <div class="custom-switch">
                <input type="checkbox" id="active-switch" value="" onchange="filterActive(this)">
                <label for="active-switch"><?= t('people.include_inactive') ?></label>
            </div>
            <div class="custom-switch mt-10">
                <input type="checkbox" id="functional-switch" onchange="filterFunctional()">
                <label for="functional-switch"><?= t('people.include_functional') ?></label>
            </div>
        </div>
    </div>
</div>



<script>
    const headers = [{
            title: lang('common.image'),
            'key': 'img'
        },
        {
            title: '',
            'key': 'html'
        },
        {
            title: lang('common.units'),
            'key': 'dept'
        },
        {
            title: lang('common.active'),
            'key': 'active'
        },
        {
            title: <?= json_encode(t('people.names'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            'key': 'names'
        },
        {
            title: <?= json_encode(t('people.research_topics'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            'key': 'topics'
        },
        {
            title: lang('common.name_first'),
            'key': 'first'
        },
        {
            title: lang('common.name_last'),
            'key': 'last'
        },
        {
            title: <?= json_encode(t('people.academic_title'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            'key': 'academic_title'
        },
        {
            title: <?= json_encode(t('people.email'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            'key': 'mail'
        },
        {
            title: lang('common.telephone'),
            'key': 'telephone'
        },
        {
            title: lang('common.position'),
            'key': 'position'
        },
        {
            title: lang('common.orcid'),
            'key': 'orcid'
        },
        {
            title: <?= json_encode(t('people.username'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            'key': 'username'
        },
        {
            title: <?= json_encode(t('admin.keywords_persons'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            'key': 'keywords'
        },
        {
            title: lang('common.roles'),
            'key': 'roles'
        }
    ]

    var dataTable;
    const activeFilters = $('#active-filters');
    const personFilterKeys = {
        2: 'unit',
        5: 'topics',
        14: 'keywords',
        15: 'roles'
    };
    const personFilterTables = {
        2: '#filter-unit',
        5: '#filter-type',
        14: '#filter-keywords',
        15: '#filter-role'
    };
    const personStateKey = 'osiris:persons:v1:' + <?= json_encode($_SESSION['username'] ?? '') ?> +
        ':' + ROOTPATH + ':' + location.pathname + location.search;
    let personFilters = {};
    let personViewHash = location.hash;

    function personMatchesFilters(row) {
        return Object.keys(personFilterKeys).every(column => {
            const selected = [].concat(personFilters[column] || []).map(String);
            const values = [].concat(row[headers[column].key] || []).map(String);
            return !selected.length || selected.some(value => values.includes(value));
        });
    }

    // Replace the current filter URL without adding a history entry for every click.
    function writePersonHash() {
        const hash = new URLSearchParams(location.hash.slice(1));
        ['unit', 'dept', 'topics', 'keywords', 'roles', 'active', 'functional', 'search', 'page'].forEach(key => hash.delete(key));
        Object.entries(personFilterKeys).forEach(([column, key]) => {
            if (personFilters[column]) hash.set(key, [].concat(personFilters[column]).join('|'));
        });
        if ($('#active-switch').prop('checked')) hash.set('active', 'yes');
        if ($('#functional-switch').prop('checked')) hash.set('functional', 'yes');
        history.replaceState(history.state, '', location.pathname + location.search + (hash.size ? '#' + hash.toString() : ''));
        personViewHash = location.hash;
    }

    function renderPersonFilters() {
        activeFilters.empty();
        Object.entries(personFilterTables).forEach(([column, selector]) => {
            const values = [].concat(personFilters[column] || []);
            $(selector).find('tr').removeClass('active');
            $(selector).find('[data-type]').each(function() {
                $(this).closest('tr').toggleClass('active', values.includes($(this).attr('data-type')));
            });
            if (!values.length) return;
            const badge = $('<span class="badge">');
            badge.append($('<b>').text(headers[column].title + ': '), $('<span>').text(values.join(', ')));
            $('<a type="button" class="small text-danger" aria-label="<?= t('action.delete') ?>">').html('<i class="ph ph-x"></i>')
                .on('click', () => filterUsers(null, null, Number(column))).appendTo(badge);
            activeFilters.append(badge);
        });
    }

    $(document).ready(function() {
        const urlState = new URLSearchParams(location.hash.slice(1));
        const explicitFilter = ['unit', 'dept', 'topics', 'keywords', 'roles', 'active', 'functional', 'search', 'page']
            .some(key => urlState.has(key));
        let savedState = null;
        try {
            savedState = JSON.parse(sessionStorage.getItem(personStateKey));
            if (!savedState || savedState.columns?.length !== headers.length ||
                (explicitFilter && savedState.personHash !== location.hash)) savedState = null;
        } catch (error) {
            /* Storage may be disabled; the table still works. */
        }

        if (savedState) {
            personFilters = savedState.personFilters || {};
            // Old states contain substring searches for these columns. The raw
            // array membership filter below now owns these selections.
            Object.keys(personFilterKeys).forEach(column => {
                savedState.columns[column].search = {search: '', regex: false, smart: false};
            });
            $('#active-switch').prop('checked', !!savedState.personActive);
            $('#functional-switch').prop('checked', !!savedState.personFunctional);
        } else {
            Object.entries(personFilterKeys).forEach(([column, key]) => {
                const value = urlState.get(key) || (key === 'unit' ? urlState.get('dept') : null);
                if (value) personFilters[column] = key === 'roles' ? value.split('|') : value;
            });
            if (!personFilters[15] && <?= json_encode($permissionRoles) ?>.length) personFilters[15] = <?= json_encode($permissionRoles) ?>;
            $('#active-switch').prop('checked', urlState.get('active') === 'yes');
            $('#functional-switch').prop('checked', urlState.get('functional') === 'yes');
        }
        $.fn.dataTable.ext.search.push(function(settings, data, index, row) {
            if (settings.nTable.id !== 'user-table') return true;
            return ($('#functional-switch').prop('checked') || !row.is_functional) && personMatchesFilters(row);
        });
        dataTable = $('#user-table').DataTable({
            "ajax": {
                "url": ROOTPATH + '/api/users',
                "data": {
                    table: true,
                    subtitle: 'position',
                    include_functional: true,
                    list_images: true
                },
                dataSrc: 'data'
            },
            stateSave: true,
            stateDuration: -1,
            columns: headers.map(field => ({
                name: field.key
            })),
            searchCols: headers.map((field, column) => ({
                search: column === 3 ? ($('#active-switch').prop('checked') ? '' : 'yes') : '',
                regex: true,
                smart: false
            })),
            search: {
                search: urlState.get('search') || ''
            },
            displayStart: Math.max(0, (parseInt(urlState.get('page'), 10) || 1) - 1) * 18,
            stateLoadCallback: () => savedState,
            stateSaveCallback: function(settings, data) {
                data.personFilters = personFilters;
                data.personActive = $('#active-switch').prop('checked');
                data.personFunctional = $('#functional-switch').prop('checked');
                data.personHash = personViewHash;
                data.personScroll = window.scrollY;
                try {
                    sessionStorage.setItem(personStateKey, JSON.stringify(data));
                } catch (error) {}
            },
            initComplete: function() {
                renderPersonFilters();
                if (savedState?.personScroll) {
                    requestAnimationFrame(() => window.scrollTo(0, savedState.personScroll));
                }
            },
            deferRender: true,
            responsive: true,
            paging: true,
            autoWidth: true,
            pageLength: 18,
            lengthMenu: [9, 18, 36, 72, 144],
            buttons: [{
                    text: "<i class='ph ph-funnel-simple-x'></i> <?= t('documents.reset_filters') ?>",
                    className: 'btn small',
                    action: () => resetPersonFilters()
                },
                {
                    extend: 'excelHtml5',
                    exportOptions: {
                        columns: [6, 7, 8, 9, 10, 11, 12, 2, 3, 4, 13],
                    },
                    className: 'btn small ml-10',
                    title: 'OSIRIS Users',
                    text: '<i class="ph ph-file-xls"></i> Excel',
                },
                // pdf
                {
                    extend: 'pdfHtml5',
                    exportOptions: {
                        columns: [6, 7, 8, 9, 10, 11, 2]
                    },
                    className: 'btn small pdf-btn',
                    title: 'OSIRIS Users',
                    text: '<i class="ph ph-file-pdf"></i> PDF',
                    customize: function(doc) {
                        doc.defaultStyle = doc.defaultStyle || {};
                        doc.defaultStyle.fontSize = 8; // PDF body font size
                        doc.styles = doc.styles || {};
                        doc.styles.tableHeader = doc.styles.tableHeader || {};
                        doc.styles.tableHeader.fontSize = 9; // header font size
                    }
                }
            ],
            columnDefs: [{
                    targets: 0,
                    data: 'img',
                    title: lang('common.image'),
                    searchable: false,
                    sortable: false,
                    visible: true
                },
                {
                    targets: 1,
                    data: 'html',
                    className: 'flex-grow-1',
                    searchable: false,
                },
                {
                    targets: 2,
                    data: 'dept',
                    title: <?= json_encode(t('people.dept'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    searchable: true,
                    sortable: false,
                    visible: false
                },
                {
                    targets: 3,
                    data: 'active',
                    title: lang('common.active'),
                    searchable: true,
                    sortable: false,
                    visible: false
                },
                {
                    target: 4,
                    data: 'names',
                    title: <?= json_encode(t('people.names'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    searchable: true,
                    visible: false
                },
                {
                    target: 5,
                    data: 'topics',
                    title: <?= json_encode(t('people.research_topics'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    searchable: true,
                    visible: false
                },
                {
                    target: 6,
                    data: 'first',
                    title: lang('common.name_first'),
                    visible: false,
                    defaultContent: ''
                },
                {
                    target: 7,
                    data: 'last',
                    title: lang('common.name_last'),
                    visible: false,
                    defaultContent: ''
                },
                {
                    target: 8,
                    data: 'academic_title',
                    title: <?= json_encode(t('people.academic_title'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    visible: false,
                    defaultContent: ''
                },
                {
                    target: 9,
                    data: 'mail',
                    title: <?= json_encode(t('common.email'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    visible: false,
                    defaultContent: ''
                },
                {
                    target: 10,
                    data: 'telephone',
                    title: lang('common.telephone'),
                    visible: false,
                    defaultContent: ''
                },
                {
                    target: 11,
                    data: 'position',
                    title: lang('common.position'),
                    visible: false,
                    defaultContent: ''
                },
                {
                    target: 12,
                    data: 'orcid',
                    title: lang('common.orcid'),
                    visible: false,
                    defaultContent: ''
                },
                {
                    target: 13,
                    data: 'username',
                    title: <?= json_encode(t('people.username'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    visible: false,
                    defaultContent: ''
                },
                {
                    target: 14,
                    data: 'keywords',
                    title: '<?= $keyword_name ?>',
                    visible: false,
                    defaultContent: ''
                },
                {
                    target: 15,
                    data: 'roles',
                    title: '<?= t('common.roles') ?>',
                    visible: false,
                    defaultContent: ''
                }
            ],
            "order": [
                [1, 'asc'],
            ],
        });

        // Capture the scroll position immediately before leaving the list.
        $('#user-table').on('click', 'a[href]', () => dataTable.state.save());
        $(window).on('pagehide.persons', () => dataTable.state.save());
        $(window).on('pageshow.persons', event => {
            if (event.originalEvent.persisted) dataTable.ajax.reload(null, false);
        });
        $(window).on('hashchange.persons', () => location.reload());
    });

    function filterUsers(btn, attr = null, column = 2) {
        const current = [].concat(personFilters[column] || []);
        if (attr === null || current.includes(attr)) delete personFilters[column];
        else personFilters[column] = attr;
        writePersonHash();
        renderPersonFilters();
        dataTable.draw();
    }

    function filterFunctional() {
        writePersonHash();
        dataTable.draw();
    }

    function filterActive() {
        writePersonHash();
        dataTable.column(3).search($('#active-switch').prop('checked') ? '' : 'yes', false, false).draw();
    }

    function resetPersonFilters() {
        personFilters = {};
        $('#active-switch, #functional-switch').prop('checked', false);
        writePersonHash();
        renderPersonFilters();
        dataTable.search('').columns().search('');
        dataTable.column(3).search('yes', false, false).draw();
    }
</script>