<?php

/**
 * Routing file for activities
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 *
 * @package     OSIRIS
 * @since       1.3.0
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */


Route::get('/(activities|my-activities)', function ($page) {
    include_once BASEPATH . "/php/init.php";

    $user = $_SESSION['username'];
    $path = $page;
    if ($page == 'activities') {
        $breadcrumb = [
            ['name' => t('common.all_activities')]
        ];
    } elseif (isset($_GET['user'])) {
        $user = $_GET['user'];
        $breadcrumb = [
            ['name' => t('activities.activities_of_user', replace: ['user' => $user])]
        ];
    } else {
        $breadcrumb = [
            ['name' => t('activities.my_activities')]
        ];
    }

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/all-activities.php";
    include BASEPATH . "/footer.php";
}, 'login');

Route::get('/advanced-search/(.*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    $query = $osiris->queries->findOne(['_id' => DB::to_ObjectID($id)]);
    if (empty($query)) {
        abortwith(404, t('activities.query'), '/activities/search');
    }
    $collection = $query['type'] ?? 'activities';
    header("Location: " . ROOTPATH . "/$collection/search?query=$id");
    die;
}, 'login');

Route::get('/(activities|projects|proposals|conferences|journals|persons)/search', function ($collection) {
    include_once BASEPATH . "/php/init.php";

    switch ($collection) {
        case 'activities':
            $colName = t('common.activities');
            break;
        case 'projects':
            $colName = t('common.projects');
            break;
        case 'proposals':
            $colName = t('common.proposals');
            break;
        case 'conferences':
            $colName = t('common.events');
            break;
        case 'journals':
            $colName = $Settings->journalLabel();
            break;
        case 'persons':
            $colName = t('common.persons');
            break;
    }
    $breadcrumb = [
        ['name' => $colName, 'path' => "/" . $collection],
        ['name' => t('navigation.advanced_search')]
    ];
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/advanced-search.php";
    include BASEPATH . "/footer.php";
}, 'login');

Route::get('/activities/statistics', function () {
    include_once BASEPATH . "/php/init.php";
    $user = $_SESSION['username'];
    $breadcrumb = [
        ['name' => t('common.activities'), 'path' => "/activities"],
        ['name' => t('common.statistics')]
    ];
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/activities/statistics.php";
    include BASEPATH . "/footer.php";
}, 'login');

Route::get('/add-activity', function () {
    include_once BASEPATH . "/php/init.php";

    $user = $_SESSION['username'];

    global $form, $copy, $draft;
    $form = [];
    $copy = false;
    $draft = false;
    if (isset($_GET['draft']) && !empty($_GET['draft'])) {
        if (!$Settings->featureEnabled('drafts')) {
            $_SESSION['msg'] = t('activities.drafts_are_disabled');
            $_SESSION['msg_type'] = "error";
        } else {
            $draft = $osiris->activitiesDrafts->findOne(['_id' => $DB->to_ObjectID($_GET['draft'])]);
            if (empty($draft)) {
                abortwith(404, t('common.activity'), '/activities');
            }
            $form = DB::doc2Arr($draft);
            unset($form['created']);
            unset($form['created_by']);
            // unset($form['_id']);
            $draft = true;
            $copy = true;
        }
    }

    $breadcrumb = [
        ['name' => t('common.activities'), 'path' => "/activities"],
        ['name' => t('activities.add_new')]
    ];
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/add-activity.php";
    include BASEPATH . "/footer.php";
}, 'login');



Route::get('/activities/drafts', function () {
    include_once BASEPATH . "/php/init.php";

    if (!$Settings->featureEnabled('drafts')) {
        $_SESSION['msg'] = t('activities.drafts_are_disabled');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/activities");
        die();
    }

    $drafts = $osiris->activitiesDrafts->find([
        '$or' => [
            ['created_by' => $_SESSION['username']],
            ['draft_shared_with' => $_SESSION['username']]
        ]
    ], ['sort' => ['created' => -1]]);

    if (isset($_GET['frame'])) {
        include BASEPATH . "/pages/drafts.php";
        die();
    }

    $user = $_SESSION['username'];
    $breadcrumb = [
        ['name' => t('common.activities'), 'path' => "/activities"],
        ['name' => t('common.drafts')]
    ];
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/drafts.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/activities/drafts/(.*)', function ($id) {
    include_once BASEPATH . "/php/init.php";

    if (!$Settings->featureEnabled('drafts')) {
        $_SESSION['msg'] = t('activities.drafts_are_disabled');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/activities");
        die();
    }

    $draft = $osiris->activitiesDrafts->findOne(['_id' => $DB->to_ObjectID($id)]);
    if (empty($draft)) {
        abortwith(404, t('common.activity'), '/activities/drafts');
    }

    if (isset($_GET['frame'])) {
        include BASEPATH . "/pages/draft.php";
        die();
    }

    $breadcrumb = [
        ['name' => t('common.activities'), 'path' => "/activities"],
        ['name' => t('common.drafts'), 'path' => "/activities/drafts"],
        ['name' => $draft['title'] ?? $id]
    ];
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/draft.php";
    include BASEPATH . "/footer.php";
}, 'login');



Route::post('/crud/activities/add-activity', function () {
    include_once BASEPATH . "/php/init.php";

    $user = $_SESSION['username'];
    global $form;
    $form = $_POST['form'];
    // dump($form);
    $form = unserialize($form);
    $copy = true;

    $name = localized($form['title'] ?? $id ?? '');
    if (strlen($name) > 20)
        $name = mb_substr(strip_tags($name), 0, 20) . "&hellip;";
    $name = ucfirst($form['type']) . ": " . $name;
    $breadcrumb = [
        ['name' => t('common.activities'), 'path' => "/activities"],
        ['name' => t('activities.new_from_import')]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/add-activity.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/activities/online-search', function () {
    include_once BASEPATH . "/php/init.php";
    $user = $_SESSION['username'];
    $breadcrumb = [
        ['name' => t('common.activities'), 'path' => "/activities"],
        ['name' => t('common.search_in_pubmed')]
    ];
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/pubmed-search.php";
    // include BASEPATH . "/pages/online-search.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/activities/(doi|pubmed)/(.*)', function ($type, $identifier) {
    include_once BASEPATH . "/php/init.php";

    $form = $osiris->activities->findOne([$type => $identifier]);
    if (!empty($form)) {
        $id = strval($form['_id']);
        header("Location: " . ROOTPATH . "/activities/view/$id");
    }
    echo "$type $identifier not found.";
});

Route::get('/activities/view/([a-zA-Z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/Render.php";

    $user = $_SESSION['username'];
    $str_id = $id;
    $id = $DB->to_ObjectID($id);
    $activity = $osiris->activities->findOne(['_id' => $id], ['projection' => ['file' => 0]]);
    if (empty($activity)) {
        abortwith(404, t('common.activity'), '/activities');
    }

    $doc = json_decode(json_encode($activity->getArrayCopy(), JSON_PARTIAL_OUTPUT_ON_ERROR), true);
    $locked = $activity['locked'] ?? false;
    renderActivities(['_id' =>  $activity['_id']]);
    $user_activity = $DB->isUserActivity($doc, $user);
    // User context
    $user_units = DB::doc2Arr($USER['current_units'] ?? []);

    $Format = new Document;
    $Format->setDocument($doc);

    $name = $activity['rendered']['title'] ?? $id;

    $breadcrumb = [
        ['name' => t('common.activities'), 'path' => "/activities"],
        ['name' => $name]
    ];
    if ($Format->hasSchema()) {
        $additionalHead = $Format->schema();
    }


    include_once BASEPATH . "/php/Modules.php";
    $Modules = new Modules($doc);

    include_once BASEPATH . "/php/Vocabulary.php";
    $Vocabulary = new Vocabulary();

    // check if this is an ongoing activity type
    $ongoing = false;
    $sws = false;
    $supervisorThesis = false;
    $supervisorThesisDetails = false;

    $typeArr = $Format->typeArr;
    $upload_possible = $typeArr['upload'] ?? true;
    $subtypeArr = $Format->subtypeArr;
    $typeFields = $Modules->getFields();
    $fields = array_keys($typeFields);

    foreach ($fields as $m) {
        // if (str_ends_with($m, '*')) $m = str_replace('*', '', $m);
        if ($m == 'date-range-ongoing') $ongoing = true;
        if ($m == 'supervisor') $sws = true;
        if ($m == 'supervisor-thesis') $supervisorThesis = true;
        if ($m == 'supervisor-thesis-details') {
            $supervisorThesis = true;
            $supervisorThesisDetails = true;
        }
    }
    $visible_subtypes = $Settings->getActivitiesPortfolio(true);

    // get connected projects, infrastructures and activities
    $projects = [];
    if ($Settings->featureEnabled('projects') && isset($activity['projects']) && count($activity['projects']) > 0) {
        $projects = $osiris->projects->find(
            ['_id' => ['$in' => $activity['projects']]],
            ['projection' => ['_id' => 1, 'acronym' => 1, 'name' => 1, 'start' => 1, 'end' => 1, 'title' => 1, 'funder' => 1]]
        )->toArray();
    }

    $infrastructures = [];
    if ($Settings->featureEnabled('infrastructures') && isset($activity['infrastructures']) && count($activity['infrastructures']) > 0) {
        $infrastructures = $osiris->infrastructures->find(
            ['id' => ['$in' => $activity['infrastructures']]],
            ['projection' => ['_id' => 1, 'name' => 1, 'subtitle' => 1, 'start_date' => 1, 'end_date' => 1]]
        )->toArray();
    }

    require_once BASEPATH . '/php/Cooperations.php';
    $cooperations = Cooperations::activityConnections(DB::doc2Arr($activity), $osiris, $Settings);

    $connected_activities = $osiris->activitiesConnections->find(
        ['$or' => [['source_id' => $id], ['target_id' => $id]]]
    )->toArray();

    $connected_news = [];
    if ($Settings->featureEnabled('news', true)) {
        $connected_news = $osiris->news->find(['activities' => $str_id])->toArray();
    }

    $guests_involved = false;
    $guests = [];
    if ($Settings->featureEnabled('guests')) {
        $guests_involved = boolval($subtypeArr['guests'] ?? false);
        $guests = $doc['guests'] ?? [];
    }

    $edit_perm = ($user_activity || $Settings->hasPermission('activities.edit'));
    $canEdit = ($edit_perm) && (!$locked || $Settings->hasPermission('activities.edit-locked'));
    $canDelete = false;
    if ($locked) {
        $canDelete = $Settings->hasPermission('activities.delete-locked');
    } elseif ($Settings->hasPermission('activities.delete')) {
        $canDelete = true;
    } else if ($user_activity) {
        $canDelete = $Settings->hasPermission('activities.delete-own');
    }

    $tagLabel = '';
    if ($Settings->featureEnabled('tags')) {
        $tagLabel = $Settings->tagLabel();
    }

    $files = $osiris->uploads->find(['type' => 'activities', 'id' => $str_id])->toArray();

    // check user preference for activity view
    $activity_view = $_GET['view'] ?? $USER['activity_view'] ?? 'none';

    $no_container = true;
    include BASEPATH . "/header.php";

    $openalex = null;
    $spectrum = [];
    if ($Settings->featureEnabled('spectrum') && isset($doc['doi']) && $doc['type'] == 'publication') {
        $openalex = $doc['openalex'] ?? null;
        if (empty($openalex)) {
?>
            <script>
                $(document).ready(function() {
                    fetchOpenAlex('<?= $doc['doi'] ?>');
                });
            </script>
<?php
        }
        $spectrum = $openalex['topics'] ?? [];
    }

    if ($Settings->featureEnabled('quality-workflow', false) && ($user_activity || $Settings->hasPermission('workflows.view'))) {
        include_once BASEPATH . '/pages/activities/activity-workflow.php';
    }
    if ($activity_view == 'new' || $activity_view == 'none') {
        $currentView = 'new';
        include BASEPATH . "/pages/activities/preference-banner.php";
        include BASEPATH . "/pages/activities/view.php";
    } else {
        $currentView = 'legacy';
        include BASEPATH . "/pages/activities/preference-banner.php";
        include BASEPATH . "/pages/activities/activity.php";
    }

    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/activities/edit-connections/([a-zA-Z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    $user = $_SESSION['username'];
    $id = $DB->to_ObjectID($id);

    $user = $_SESSION['username'];
    $id = $DB->to_ObjectID($id);
    $doc = $osiris->activities->findOne(['_id' => $id], ['projection' => ['file' => 0]]);
    if (empty($doc)) {
        abortwith(404, t('common.activity'), '/activities');
    }

    $user_activity = $DB->isUserActivity($doc, $user);
    $edit_perm = ($user_activity || $Settings->hasPermission('activities.edit'));
    if (!$edit_perm) {
        abortwith(403, t('common.you_do_not_have_permission_to_edit_this_activity'), '/activities/view/' . $id, t('navigation.go_back_to_activity'));
    }

    if (!empty($doc['locked']) && !$Settings->hasPermission('activities.edit-locked')) return abortwith(403, t('common.you_do_not_have_permission_to_edit_this_activity'));

    $Format = new Document;
    $Format->setDocument($doc);

    $name = $doc['rendered']['title'] ?? $id;

    // get connected projects, infrastructures and activities
    $projects = [];
    if ($Settings->featureEnabled('projects') && isset($doc['projects']) && count($doc['projects']) > 0) {
        $projects = $osiris->projects->find(
            ['_id' => ['$in' => $doc['projects']]],
            ['projection' => ['_id' => 1, 'acronym' => 1, 'name' => 1, 'start' => 1, 'end' => 1, 'title' => 1, 'funder' => 1]]
        )->toArray();
    }

    $infrastructures = [];
    if ($Settings->featureEnabled('infrastructures') && isset($doc['infrastructures']) && count($doc['infrastructures']) > 0) {
        $infrastructures = $osiris->infrastructures->find(
            ['id' => ['$in' => $doc['infrastructures']]],
            ['projection' => ['_id' => 1, 'id' => 1, 'name' => 1, 'subtitle' => 1, 'start_date' => 1, 'end_date' => 1]]
        )->toArray();
    }

    require_once BASEPATH . '/php/Cooperations.php';
    $cooperations = Cooperations::activityConnections(DB::doc2Arr($doc), $osiris, $Settings);

    $connected_activities = $osiris->activitiesConnections->find(
        ['$or' => [['source_id' => $id], ['target_id' => $id]]]
    )->toArray();

    // User context
    $user_units = DB::doc2Arr($USER['current_units'] ?? []);

    $breadcrumb = [
        ['name' => t('common.activities'), 'path' => "/activities"],
        ['name' => $name, 'path' => "/activities/view/$id"],
        ['name' => t('activities.connections')]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . '/header-editor.php';
    include BASEPATH . "/pages/activities/connections.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/activities/edit/([a-zA-Z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";

    $user = $_SESSION['username'];
    $mongoid = $DB->to_ObjectID($id);

    global $form;
    $form = $osiris->activities->findOne(['_id' => $mongoid]);
    $copy = false;
    if (($form['locked'] ?? false) && !$Settings->hasPermission('activities.edit-locked')) {
        include_once BASEPATH . "/header.php";
        echo lockedPage($id);
        include_once BASEPATH . "/footer.php";
        die();
    }


    $user_activity = $DB->isUserActivity($form, $user);
    $edit_perm = ($user_activity || $Settings->hasPermission('activities.edit'));
    if (!$edit_perm) {
        abortwith(403, t('common.you_do_not_have_permission_to_edit_this_activity'), '/activities/view/' . $id, t('navigation.go_back_to_activity'));
    }

    $name = localized($form['title'] ?? $id ?? '');
    if (strlen($name) > 20)
        $name = mb_substr(strip_tags($name), 0, 20) . "&hellip;";
    $name = ucfirst($form['type']) . ": " . $name;
    $breadcrumb = [
        ['name' => t('common.activities'), 'path' => "/activities"],
        ['name' => $name, 'path' => "/activities/view/$id"],
        ['name' => t('action.edit')]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/add-activity.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/activities/locking', function () {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->hasPermission('activities.lock')) {
        abortwith(403, t('activities.you_do_not_have_permission_to_lock_activities'), '/activities', t('activities.go_back_to_activities'));
    }
    $breadcrumb = [
        ['name' => t('common.activities'), 'path' => "/activities"],
        ['name' => t('activities.locking')]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/activities/locking.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/activities/doublet/([a-zA-Z0-9]*)/([a-zA-Z0-9]*)', function ($id1, $id2) {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/Modules.php";

    $Format = new Document(false, 'list');
    $Modules = new Modules();

    $breadcrumb = [
        ['name' => t('common.activities'), 'path' => "/activities"],
        ['name' => t('activities.doublet')]
    ];

    $form = [];
    $html = [];

    // first
    $form1 = $DB->getActivity($id1);
    $form2 = $DB->getActivity($id2);


    include BASEPATH . "/header.php";
    if ($form1['type'] != $form2['type']) {
        echo "Error: Activities must be of the same type.";
    } else {

        // $form = array_merge_recursive($form1, $form2);
        $keys = array_keys(array_merge($form1, $form2));
        $ignore = [
            'rendered',
            'editor-comment',
            'updated',
            'updated_by',
            'created',
            'created_by',
            'duplicate'
        ];

        $Format->setDocument($form1);
        foreach ($keys as $key) {
            if (in_array($key, $ignore)) continue;
            $form[$key] = [
                $form1[$key] ?? null,
                $form2[$key] ?? null
            ];

            $html[$key] = [
                $Format->get_field($key),
                null
            ];
        }
        $Format->setDocument($form2);
        foreach ($keys as $key) {
            if (in_array($key, $ignore)) continue;
            $html[$key][1] = $Format->get_field($key);
        }
    }

    include BASEPATH . "/pages/doublets.php";
    include BASEPATH . "/footer.php";
}, 'login');

Route::get('/activities/copy/([a-zA-Z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    $user = $_SESSION['username'];
    $id = $DB->to_ObjectID($id);

    global $form;
    $form = $osiris->activities->findOne(['_id' => $id]);
    if (!$form) {
        abortwith(404, t('common.activity'), '/activities');
    }
    $copy = true;

    $breadcrumb = [
        ['name' => t('common.activities'), 'path' => "/activities"],
        ['name' => t('activities.copy')]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/add-activity.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/activities/edit/([a-zA-Z0-9]*)/(authors|editors|supervisors|persons)', function ($id, $role) {
    include_once BASEPATH . "/php/init.php";
    $user = $_SESSION['username'];
    $id = $DB->to_ObjectID($id);

    $form = $osiris->activities->findOne(['_id' => $id]);
    if (!$form) {
        abortwith(404, t('common.activity'), '/activities');
    }

    if (($form['locked'] ?? false) && !$Settings->hasPermission('activities.edit-locked')) {
        include_once BASEPATH . "/header.php";
        echo lockedPage($id);
        include_once BASEPATH . "/footer.php";
        die();
    }

    $user_activity = $DB->isUserActivity($form, $user);
    $edit_perm = ($user_activity || $Settings->hasPermission('activities.edit'));
    if (!$edit_perm) {
        abortwith(403, t('common.you_do_not_have_permission_to_edit_this_activity'), '/activities/view/' . $id, t('navigation.go_back_to_activity'));
    }

    $name = localized($form['title'] ?? $id ?? '');
    $breadcrumb = [
        ['name' => t('common.activities'), 'path' => "/activities"],
        ['name' => $name, 'path' => "/activities/view/$id"]
    ];
    if ($role === 'persons') {
        $breadcrumb[] = ['name' => t('common.persons')];
    } elseif ($role == "authors") {
        $breadcrumb[] = ['name' => t('common.authors_all_activities')];
    } else {
        $breadcrumb[] = ['name' => t('activities.editors_activities')];
    }

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/author-editor.php";
    include BASEPATH . "/footer.php";
}, 'login');


/**
 * CRUD routes
 */

Route::post('/crud/activities/create', function () {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/Render.php";
    if (!isset($_POST['values'])) abortwith(500, t('error.no_values'), '/add-activity', t('activities.go_back_to_add_activity'));
    $collection = $osiris->activities;
    $activityType = $_POST['values']['type'];

    if (array_intersect(['initiatives', 'objectives'], array_keys($_POST['values']))) {
        require_once BASEPATH . '/php/Initiatives.php';
        Initiatives::validateActivitySelection($_POST['values'], [], $osiris, $Settings);
    }
    $values = validateValues($_POST['values'], $DB, entity:'activities');

    // add information on creating process
    $values['created'] = date('Y-m-d');
    $values['created_by'] = ($_SESSION['username']);

    if (isset($values['doi']) && !empty($values['doi'])) {
        $doi_exist = $collection->findOne(['doi' => new MongoDB\BSON\Regex('^' . preg_quote($values['doi']) . '$', 'i')]);
        if (!empty($doi_exist)) {
            $_SESSION['msg'] = t('activities.doi_already_exists');
            $_SESSION['msg_type'] = "error";
            header("Location: " . ROOTPATH . "/activities/view/$doi_exist[_id]");
            die;
        }
        // make sure that there is no duplicate entry in the queue
        $osiris->queue->deleteOne(['doi' => $values['doi']]);
    }
    if (isset($values['pubmed']) && !empty($values['pubmed'])) {
        $pubmed_exist = $collection->findOne(['pubmed' => $values['pubmed']]);
        if (!empty($pubmed_exist)) {
            $_SESSION['msg'] = t('activities.pubmed_id_already_exists');
            $_SESSION['msg_type'] = "error";
            header("Location: " . ROOTPATH . "/activities/view/$pubmed_exist[_id]");
            die;
        }
        // make sure that there is no duplicate entry in the queue
        $osiris->queue->deleteOne(['pubmed' => $values['pubmed']]);
    }

    // add projects if possible
    if ($Settings->featureEnabled('projects')) {
        $projects = [];
        if (isset($values['projects']) && !empty($values['projects'])) {
            $projects = array_values($values['projects']);
            // convert values to ObjectID
            $projects = array_map(function ($v) use ($DB) {
                return $DB->to_ObjectID($v);
            }, $projects);
            // make sure that there are no duplicates
            $projects = array_values(array_unique($projects, SORT_REGULAR));
        }
        if (isset($values['funding']) && !empty($values['funding'])) {
            $values['funding'] = explode(',', $values['funding']);
            foreach ($values['funding'] as $key) {
                $project = $osiris->projects->findOne(['funding_number' => $key]);
                if (isset($project['_id']) && !in_array($project['_id'], $projects)) {
                    $projects[] = $project['_id'];
                }
            }
        }
        $values['projects'] = $projects;
    }
    if (isset($values['authors']) || isset($values['editors']) || isset($values['supervisors']) || isset($values['persons'])) {
        $values = renderAuthorUnits($values);
    }

    // if this activity is created from a draft, delete the draft
    if (isset($values['draft_id']) && !empty($values['draft_id'])) {
        $draft_id = $DB->to_ObjectID($values['draft_id']);
        unset($values['draft_id']);
        $osiris->activitiesDrafts->deleteOne(['_id' => $draft_id]);
    }

    $values['history'] = [[
        'date' => date('Y-m-d'),
        'user' => $_SESSION['username'],
        'type' => 'created',
        'data' => DB::convert4humans(array_filter($values))
    ]];

    // check if workflows are enabled
    if ($Settings->featureEnabled('quality-workflow')) {
        $typeArr = $osiris->adminCategories->findOne(['id' => $activityType]);
        // check if workflow is defined for this type
        if (isset($typeArr['workflow']) && !empty($typeArr['workflow'])) {
            include_once BASEPATH . "/php/Workflows.php";
            $template = $osiris->adminWorkflows->findOne(['id' => $typeArr['workflow']]);
            if ($template && !empty($template['steps'])) {
                $template = DB::doc2Arr($template);
                $values['workflow'] = Workflows::buildInitialState($template);
            }
        }
    }

    $insertOneResult  = $collection->insertOne($values);
    $id = $insertOneResult->getInsertedId();

    if (isset($values['conference_id']) && !empty($values['conference_id'])) {
        $osiris->conferences->updateOne(
            ['_id' => $DB->to_ObjectID($values['conference_id'])],
            ['$push' => ['activities' => $id]]
        );
    }

    renderActivities(['_id' => $id]);

    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $red = str_replace("*", $id, $_POST['redirect']);
        $_SESSION['msg'] = t('activities.activity_added_successfully');
        $_SESSION['msg_type'] = "success";
        header("Location: " . $red);
        die();
    }
    echo json_encode([
        'inserted' => $insertOneResult->getInsertedCount(),
        'id' => $id,
    ]);
});


Route::post('/crud/activities/save-draft', function () {
    include_once BASEPATH . "/php/init.php";
    if (!isset($_POST['values'])) abortwith(500, t('error.no_values'), '/add-activity', t('activities.go_back_to_add_activity'));
    if (!$Settings->featureEnabled('drafts')) die("Drafts are disabled.");
    $collection = $osiris->activitiesDrafts;

    $old = empty($_POST['values']['draft_id']) ? [] : $collection->findOne(['_id' => $DB->to_ObjectID($_POST['values']['draft_id'])]);
    $values = validateValues($_POST['values'], $DB, entity:'activities', old:$old);

    $values['created'] = date('Y-m-d');
    $values['created_by'] = ($_SESSION['username']);

    if (isset($values['draft_id']) && !empty($values['draft_id'])) {
        $draft_id = $DB->to_ObjectID($values['draft_id']);
        unset($values['draft_id']);
        $updateResult = $collection->updateOne(
            ['_id' => $draft_id],
            ConditionalFields::update($values)
        );
        if ($updateResult->getModifiedCount() == 0) {
            $_SESSION['msg'] = t('activities.draft_could_not_be_updated');
            $_SESSION['msg_type'] = "error";
        } else {
            $_SESSION['msg'] = t('activities.draft_updated_successfully');
            $_SESSION['msg_type'] = "success";
        }
        header("Location: " . ROOTPATH . "/activities/drafts/" . $draft_id);
        die();
    }

    $insertOneResult  = $collection->insertOne($values);
    $id = $insertOneResult->getInsertedId();
    if ($insertOneResult->getInsertedCount() == 0) {
        $_SESSION['msg'] = t('activities.draft_could_not_be_saved');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/activities/drafts");
        die();
    }
    $_SESSION['msg'] = t('activities.draft_saved_successfully');
    $_SESSION['msg_type'] = "success";
    header("Location: " . ROOTPATH . "/activities/drafts/" . $id);
});

// POST /crud/activities/delete-draft/([A-Za-z0-9]*)
Route::post('/crud/activities/delete-draft/([A-Za-z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->featureEnabled('drafts')) die("Drafts are disabled.");
    $id = $DB->to_ObjectID($id);
    $updateResult = $osiris->activitiesDrafts->deleteOne(
        ['_id' => $id]
    );
    $deletedCount = $updateResult->getDeletedCount();
    if ($deletedCount == 0) {
        $_SESSION['msg'] = t('activities.draft_could_not_be_deleted');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/activities/drafts");
        die();
    }
    $_SESSION['msg'] = t('activities.draft_deleted');
    $_SESSION['msg_type'] = "success";

    header("Location: " . ROOTPATH . "/activities/drafts");
});

// POST /crud/activities/invite-draft/([A-Za-z0-9]*)
Route::post('/crud/activities/invite-draft/([A-Za-z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->featureEnabled('drafts')) die("Drafts are disabled.");
    if (!isset($_POST['invitee']) || empty($_POST['invitee'])) {
        $_SESSION['msg'] = t('activities.no_invitee_given');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/activities/draft/" . $id);
        die();
    }
    $id = $DB->to_ObjectID($id);
    $draft = $osiris->activitiesDrafts->findOne(['_id' => $id]);
    if (empty($draft)) {
        $_SESSION['msg'] = t('activities.draft_not_found');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/activities/drafts");
        die();
    }

    // get username
    $invitee = $_POST['invitee'];
    // append user name to draft_shared_with
    $osiris->activitiesDrafts->updateOne(
        ['_id' => $id],
        ['$addToSet' => ['draft_shared_with' => $invitee]]
    );

    header("Location: " . ROOTPATH . "/activities/drafts/" . $id);
    die();
});


Route::post('/crud/activities/update-tags/([A-Za-z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/Render.php";
    $collection = $osiris->activities;
    $id = $DB->to_ObjectID($id);

    if (!isset($_POST['values'])) {
        // delete tags
        $collection->updateOne(
            ['_id' => $id],
            ['$unset' => ['tags' => '']]
        );
        $_SESSION['msg'] = t('activities.tags_deleted');
        $_SESSION['msg_type'] = "success";
    } else {
        $values = validateValues($_POST['values'], $DB, entity:'activities');
        $collection->updateOne(
            ['_id' => $id],
            ['$set' => ['tags' => $values['tags']]]
        );
        $_SESSION['msg'] = t('activities.tags_updated');
        $_SESSION['msg_type'] = "success";
    }

    header("Location: " . ROOTPATH . "/activities/view/$id");
    die();
});


Route::post('/crud/activities/update/([A-Za-z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/Render.php";
    if (!isset($_POST['values'])) abortwith(500, t('error.no_values'));
    $collection = $osiris->activities;
    if (array_intersect(['initiatives', 'objectives'], array_keys($_POST['values']))) {
        require_once BASEPATH . '/php/Initiatives.php';
        Initiatives::validateActivitySelection($_POST['values'], $collection->findOne(['_id' => $DB->to_ObjectID($id)]) ?? [], $osiris, $Settings);
    }
    $old = $collection->findOne(['_id' => $DB->to_ObjectID($id)]);
    $values = validateValues($_POST['values'], $DB, entity:'activities', old:$old);

    if (isset($_POST['minor']) && $_POST['minor'] == 1) {
        unset($values['authors']);
        unset($values['editors']);
        unset($values['persons']);
    }

    $values['updated'] = date('Y-m-d');
    $values['updated_by'] = ($_SESSION['username']);

    // Recompute affiliations for role changes and activity date changes.
    if (array_intersect(['authors', 'editors', 'supervisors', 'persons', 'start', 'year', 'month', 'day', 'start_date'], array_keys($values))) {
        // check if authors have been changed
        $old = $collection->findOne(['_id' => $DB->to_ObjectID($id)]);
        foreach (['authors', 'editors', 'supervisors', 'persons'] as $role) {
            $old_arr = DB::doc2Arr($old[$role] ?? []);
            // Restore omitted accounts only when the name is unique on both sides.
            $current = $values[$role] ?? [];
            foreach ($current as $i => $a) {
                if (!empty($a['user'])) continue;
                $sameName = function ($person) use ($a) {
                    return ($person['last'] ?? '') === ($a['last'] ?? '')
                        && ($person['first'] ?? '') === ($a['first'] ?? '');
                };
                $matches = array_values(array_filter($old_arr, $sameName));
                if (count($matches) === 1 && count(array_filter($current, $sameName)) === 1
                    && !empty($matches[0]['user'])) {
                    $values[$role][$i]['user'] = $matches[0]['user'];
                }
            }
        }
        $values = renderAuthorUnits($values, $old);
    }
    if ($Settings->featureEnabled('projects') && isset($values['projects'])) {
        $projects = [];
        if (!empty($values['projects'])) {
            $projects = array_values($values['projects']);
            // convert values to ObjectID
            $projects = array_map(function ($v) use ($DB) {
                return $DB->to_ObjectID($v);
            }, $projects);
            // make sure that there are no duplicates
            $projects = array_values(array_unique($projects, SORT_REGULAR));
        }
        $values['projects'] = $projects;
    }

    // add information on updating process
    $values = $DB->updateHistory($values, $id);

    $id = $DB->to_ObjectID($id);
    $updateResult = $collection->updateOne(
        ['_id' => $id],
        ConditionalFields::update($values)
    );

    renderActivities(['_id' => $id]);

    if (isset($values['doi']) && !empty($values['doi'])) {
        // make sure that there is no duplicate entry in the queue
        $osiris->queue->deleteOne(['doi' => $values['doi']]);
    }
    if (isset($values['pubmed']) && !empty($values['pubmed'])) {
        // make sure that there is no duplicate entry in the queue
        $osiris->queue->deleteOne(['pubmed' => $values['pubmed']]);
    }

    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $_SESSION['msg'] = t('activities.activity_updated_successfully');
        $_SESSION['msg_type'] = "success";
        header("Location: " . $_POST['redirect']);
        die();
    }
    echo json_encode([
        'updated' => $updateResult->getModifiedCount(),
        'result' => $collection->findOne(['_id' => $id])
    ]);
});

Route::post('/crud/activities/delete/([A-Za-z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    $id = $DB->to_ObjectID($id);

    // check permissions
    $doc = $osiris->activities->findOne(['_id' => $id]);
    if (empty($doc)) {
        abortwith(404, t('common.activity'), '/activities');
    }
    $user_activity = $DB->isUserActivity($doc, $_SESSION['username']);
    if (!$user_activity && !$Settings->hasPermission('activities.delete')) {
        abortwith(403, t('activities.you_do_not_have_permission_to_delete_this_activity'), '/activities/view/' . $id, t('navigation.go_back_to_activity'));
    }
    // check if locked
    if (($doc['locked'] ?? false) && !$Settings->hasPermission('activities.delete-locked')) {
        abortwith(403, t('activities.you_do_not_have_permission_to_delete_this_locked_activity'), '/activities/view/' . $id, t('navigation.go_back_to_activity'));
    }

    $updateResult = $osiris->activities->deleteOne(
        ['_id' => $id]
    );
    $deletedCount = $updateResult->getDeletedCount();
    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $_SESSION['msg'] = t('activities.activity_deleted_successfully');
        $_SESSION['msg_type'] = "success";
        header("Location: " . $_POST['redirect']);
        die();
    }
    echo json_encode([
        'deleted' => $deletedCount
    ]);
});

Route::post('/crud/activities/connections/(.*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    require_once BASEPATH . '/php/Infrastructure.php';
    $activity = $osiris->activities->findOne(['_id' => $DB->to_ObjectID($id)]);
    if (!$activity) return abortwith(404, t('common.activity'));
    if (!$DB->isUserActivity($activity, $_SESSION['username']) && !$Settings->hasPermission('activities.edit')) {
        return abortwith(403, t('common.you_do_not_have_permission_to_edit_this_activity'));
    }
    if (!empty($activity['locked']) && !$Settings->hasPermission('activities.edit-locked')) return abortwith(403, t('common.you_do_not_have_permission_to_edit_this_activity'));
    $mongoid = $DB->to_ObjectID($id);
    $update = [];
    if (isset($_POST['projects'])) {
        if (empty($_POST['projects'])) {
            $update['projects'] = [];
        } else {
            $update['projects'] = array_map(function ($v) use ($DB) {
                return $DB->to_ObjectID($v);
            }, $_POST['projects']);
        }
    }
    if (isset($_POST['infrastructures'])) {
        if (!$Settings->featureEnabled('infrastructures')) return abortwith(404, t('common.infrastructures'));
        try {
            $update['infrastructures'] = Infrastructure::connectionValues($_POST['infrastructures'], $activity['infrastructures'] ?? [], $osiris, $Settings);
        } catch (InvalidArgumentException $error) {
            return abortwith(400, e($error->getMessage()));
        }
    }
    if (isset($_POST['cooperations'])) {
        if (!$Settings->featureEnabled('cooperations')) return abortwith(404, t('admin.cooperations'));
        if (!$Settings->hasPermission('cooperations.view')) return abortwith(403, t('cooperations.no_permission'));
        require_once BASEPATH . '/php/Cooperations.php';
        try {
            $update['cooperations'] = Cooperations::activityConnectionValues($_POST['cooperations'], $osiris);
        } catch (InvalidArgumentException $error) {
            return abortwith(400, e($error->getMessage()));
        }
    }
    if (!empty($update)) {
        $osiris->activities->updateOne(
            ['_id' => $mongoid],
            ['$set' => $update]
        );
    }
    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $_SESSION['msg'] = t('activities.connections_updated_successfully');
        $_SESSION['msg_type'] = "success";
        header("Location: " . $_POST['redirect']);
        die();
    }
    echo json_encode([
        'updated' => $update
    ]);
}, 'login');

// DEPERCATED: use /upload endpoint instead
// we keep this for backward compatibility and for deleting legacy files
Route::post('/crud/activities/upload-files/(.*)', function ($id) {
    include_once BASEPATH . "/php/init.php";

    $mongoid = DB::to_ObjectID($id);

    $target_dir = BASEPATH . "/uploads/";
    if (!is_writable($target_dir)) {
        die("Upload directory $target_dir is unwritable. Please contact admin.");
    }
    $target_dir .= "$id/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777);
        echo "<!-- The directory $target_dir was successfully created.-->";
    } else {
        echo "<!-- The directory $target_dir exists.-->";
    }

    if (isset($_FILES["file"])) {
        $filename = e(basename($_FILES["file"]["name"]));
        $filetype = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $filesize = $_FILES["file"]["size"];
        $filepath = ROOTPATH . "/uploads/$id/$filename";

        if ($_FILES['file']['error'] != UPLOAD_ERR_OK) {
            $errorMsg = match ($_FILES['file']['error']) {
                1 => t('error.file_upload_exceeds_limit'),
                2 => t('error.file_upload_too_large', replace:['max' => '16 MB']),
                3 => t('error.file_partially_uploaded'),
                4 => t('error.no_file_uploaded'),
                6 => t('error.file_upload_missing_temp'),
                7 => t('error.file_upload_write_failed'),
                8 => t('error.file_upload_stopped'),
                default => t('error.something_went_wrong') . " (" . $_FILES['file']['error'] . ")"
            };
            $_SESSION['msg'] = ($errorMsg);
            $_SESSION['msg_type'] = "error";
        } else if ($filesize > 16000000) {
            $_SESSION['msg'] = (t('error.file_upload_too_large', replace:['max' => '16 MB']));
            $_SESSION['msg_type'] = "error";
        } else if (file_exists($target_dir . $filename)) {
            $_SESSION['msg'] = (t('common.sorry_file_already_exists'));
            $_SESSION['msg_type'] = "error";
        } else if (move_uploaded_file($_FILES["file"]["tmp_name"], $target_dir . $filename)) {
            $_SESSION['msg'] = (t('common.the_file_filename_has_been_uploaded', replace: ['filename' => $filename]));
            $_SESSION['msg_type'] = "success";
            $values = [
                "filename" => $filename,
                "filetype" => $filetype,
                "filesize" => $filesize,
                "filepath" => $filepath,
            ];

            $osiris->activities->updateOne(
                ['_id' => $mongoid],
                ['$push' => ["files" => $values]]
            );
        } else {
            $_SESSION['msg'] = (t('error.file_upload_generic'));
            $_SESSION['msg_type'] = "error";
        }
        header("Location: " . ROOTPATH . "/activities/view/" . $id);
        die();
    } else if (isset($_POST['delete'])) {
        $filename = $_POST['delete'];
        if (file_exists($target_dir . $filename)) {
            // Use unlink() function to delete a file
            if (!unlink($target_dir . $filename)) {
                $_SESSION['msg'] = ("$filename cannot be deleted due to an error.");
                $_SESSION['msg_type'] = "error";
            } else {
                $_SESSION['msg'] = (t('common.filename_has_been_deleted', replace: ['filename' => $filename]));
                $_SESSION['msg_type'] = "success";
            }
        } else {
            $_SESSION['msg'] = (t('activities.file_filename_not_found', replace: ['filename' => $filename]));
            $_SESSION['msg_type'] = "error";
        }
        $osiris->activities->updateOne(
            ['_id' => $mongoid],
            ['$pull' => ["files" => ["filename" => $filename]]]
        );
        header("Location: " . ROOTPATH . "/activities/view/" . $id);
        die();
    }
});



Route::post('/crud/activities/update-tags/(.*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    if (!isset($_POST['connections'])) {
        $update = $osiris->activities->updateOne(
            ['_id' => $DB::to_ObjectID($id)],
            ['$unset' => ["connections" => '']]
        );
    } else {
        $values = $_POST['connections'];
        $values = validateValues($values, $DB);

        $update = $osiris->activities->updateOne(
            ['_id' => $DB::to_ObjectID($id)],
            ['$set' => ["connections" => $values]]
        );
    }
    if ($update->getModifiedCount() > 0) {
        $_SESSION['msg'] = t('activities.connections_updated');
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['msg'] = t('activities.no_changes_made_to_connections');
        $_SESSION['msg_type'] = "info";
    }

    header("Location: " . ROOTPATH . "/activities/view/$id");
});


Route::post('/crud/activities/update-project-data/(.*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    if (!isset($_POST['projects'])) {
        $update = $osiris->activities->updateOne(
            ['_id' => $DB::to_ObjectID($id)],
            ['$unset' => ["projects" => '']]
        );
    } else {
        $values = $_POST['projects'];
        $values = array_values($values);
        // convert values to ObjectID
        $values = array_map(function ($v) use ($DB) {
            return $DB->to_ObjectID($v);
        }, $values);

        $update = $osiris->activities->updateOne(
            ['_id' => $DB::to_ObjectID($id)],
            ['$set' => ["projects" => $values]]
        );
    }
    if ($update->getModifiedCount() > 0) {
        $_SESSION['msg'] = t('activities.projects_updated');
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['msg'] = t('activities.no_changes_made_to_projects');
        $_SESSION['msg_type'] = "info";
    }
    header("Location: " . ROOTPATH . "/activities/view/$id");
});


Route::post('/crud/activities/update-infrastructure-data/(.*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    require_once BASEPATH . '/php/Infrastructure.php';
    $activity = $osiris->activities->findOne(['_id' => $DB->to_ObjectID($id)]);
    if (!$activity) return abortwith(404, t('common.activity'));
    if (!$DB->isUserActivity($activity, $_SESSION['username']) && !$Settings->hasPermission('activities.edit')) {
        return abortwith(403, t('common.you_do_not_have_permission_to_edit_this_activity'));
    }
    if (!$Settings->featureEnabled('infrastructures')) return abortwith(404, t('common.infrastructures'));
    try {
        $values = Infrastructure::connectionValues($_POST['infrastructures'] ?? [], $activity['infrastructures'] ?? [], $osiris, $Settings);
    } catch (InvalidArgumentException $error) {
        return abortwith(400, e($error->getMessage()));
    }
    $update = $osiris->activities->updateOne(
        ['_id' => $activity['_id']], ['$set' => ['infrastructures' => $values]]
    );
    if ($update->getModifiedCount() > 0) {
        $_SESSION['msg'] = t('activities.infrastructures_updated');
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['msg'] = t('activities.no_changes_made_to_infrastructures');
        $_SESSION['msg_type'] = "info";
    }

    header("Location: " . ROOTPATH . "/activities/view/$id");
}, 'login');


Route::post('/crud/activities/update-(authors|editors|supervisors|persons)/([A-Za-z0-9]*)', function ($type, $id) {
    include_once BASEPATH . "/php/init.php";
    $id = $DB->to_ObjectID($id);
    $old_doc = $osiris->activities->findOne(['_id' => $id]);
    if (!$old_doc) abortwith(404, t('common.activity'), '/activities');
    if (!$DB->isUserActivity($old_doc, $_SESSION['username']) && !$Settings->hasPermission('activities.edit')) {
        abortwith(403, t('common.you_do_not_have_permission_to_edit_this_activity'), '/activities/view/' . $id);
    }
    if (($old_doc['locked'] ?? false) && !$Settings->hasPermission('activities.edit-locked')) {
        abortwith(403, t('common.you_do_not_have_permission_to_edit_this_activity'), '/activities/view/' . $id);
    }
    $input = is_array($_POST['authors'] ?? null) ? $_POST['authors'] : [];
    if (!$input && $type !== 'persons') abortwith(400, t('error.no_values'));
    $authors = [];
    $units = [];
    foreach ($input as $i => $a) {
        if (!is_array($a)) abortwith(400, t('error.no_values'));
        if (isset($a['unit_override']) && !empty($a['unit_override'])) {
            if (!($a['units'] ?? false)) $a['units'] = [];
            $a['units'] = array_merge($a['units'], explode(',', $a['unit_override']));
        }
        if (isset($a['units']) && !empty($a['units']) && is_array($a['units'])) {
            $units = array_merge($units, $a['units']);
        }
        $author = [
            'last' => $a['last'] ?? '',
            'first' => $a['first'] ?? '',
            'aoi' => (boolval($a['aoi'] ?? false)),
            //|| ($_SESSION['username'] == $a['user'] ?? '')
            'user' => empty($a['user']) ? null : $a['user'],
            'approved' => boolval($a['approved'] ?? false),
            // 'orcid' => $a['orcid'] ?? null,
            'units' => $a['units'] ?? null,
            'manually' => true
        ];
        if (isset($a['position']) && !empty($a['position'])) {
            $author['position'] = $a['position'];
        } elseif (isset($a['role'])) {
            $author['role'] = $a['role'];
        } elseif (isset($a['sws'])) {
            $author['sws'] = $a['sws'];
        } 

        if (isset($a['academic_title'])) {
            $author['academic_title'] = $a['academic_title'];
        } 
        if (isset($a['affiliation'])) {
            $author['affiliation'] = $a['affiliation'];
        }
        
        $authors[] = $author;
    }

    if ($type === 'persons') {
        require_once BASEPATH . '/php/PersonField.php';
        $authors = PersonField::normalize($authors, $DB);
        if (!$authors) {
            include_once BASEPATH . '/php/Modules.php';
            $modules = new Modules($old_doc);
            foreach ($modules->getFields() as $fieldId => $props) {
                if (in_array($fieldId, ['persons', 'persons-role'], true) && !empty($props['required'])) {
                    abortwith(400, t('error.no_values'));
                }
            }
        }
    }

    // prepare values for update
    $type = strtolower($type);
    $values = [$type => $authors];

    $values['updated'] = date('Y-m-d');
    $values['updated_by'] = ($_SESSION['username']);

    // update History
    $values = $DB->updateHistory($values, $id);

    include_once BASEPATH . "/php/Render.php";
    $values = renderAuthorUnits($values, $old_doc);

    $update = $osiris->activities->updateOne(
        ['_id' => $id],
        ['$set' => $values]
    );

    // update units array
    renderActivities(['_id' =>  $id]);
    // renderAuthorUnitsMany(['_id' => $id]);

    if ($update->getModifiedCount() > 0) {
        $_SESSION['msg'] = t('activities.type_updated', replace: ['type' => ucfirst($type)]);
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['msg'] = t('activities.no_changes_made_to_type', replace: ['type' => $type]);
        $_SESSION['msg_type'] = "info";
    }
    header("Location: " . ROOTPATH . "/activities/view/$id");
}, 'login');



Route::post('/crud/activities/approve/([A-Za-z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";

    $collection = $osiris->activities;

    $id = $DB->to_ObjectID($id);
    $user = $_SESSION['username'] ?? null;
    $approval = intval($_POST['approval'] ?? 0);
    $updateCount = 0;

    function buildUpdate(int $approval)
    {
        switch ($approval) {
            case 1: // ja + affiliiert
                return ['$set' => ['$.approved' => true, '$.aoi' => true]];
            case 2: // ja, aber nicht affiliiert
                return ['$set' => ['$.approved' => true, '$.aoi' => false]];
            case 3: // nein, das bin ich nicht
                return ['$set' => ['$.user' => null, '$.aoi' => false, '$.approved' => false]];
            default:
                return null;
        }
    }

    $u = buildUpdate($approval);
    if (!$u) {
        $updateCount = 0; /* nothing to do */
        return;
    }

    $updateCount = 0;
    foreach (['authors', 'editors', 'supervisors', 'persons'] as $role) {
        $set = [];
        foreach ($u['$set'] as $key => $value) {
            $set[str_replace('$.', $role . '.$[person].', $key)] = $value;
        }
        $result = $collection->updateOne(
            ['_id' => $id, $role . '.user' => $user],
            ['$set' => $set],
            ['arrayFilters' => [['person.user' => $user]]]
        );
        $updateCount += $result->getModifiedCount();
    }
    include_once BASEPATH . '/php/Render.php';
    renderAuthorUnitsMany(['_id' => $id]);
    renderActivities(['_id' => $id]);

    // force update of user notifications
    $DB->notifications(true);

    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $_SESSION['msg'] = t('activities.approval_status_updated');
        $_SESSION['msg_type'] = "success";
        header("Location: " . $_POST['redirect']);
        die();
    }
    echo json_encode([
        'updated' => $updateCount
    ]);
}, 'login');


Route::post('/crud/activities/claim/([A-Za-z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    // get all necessary data
    if (!isset($_POST['index']) || !is_numeric($_POST['index'])) {
        echo "Error: No index given.";
        die();
    }
    $index = intval($_POST['index']);
    $role = $_POST['role'] ?? 'authors';
    if (!in_array($role, ['authors', 'editors', 'supervisors', 'persons'], true)) abortwith(400, t('error.no_values'));

    // prepare id
    $id = $DB->to_ObjectID($id);
    $filter = ['_id' => $id, "$role.user" => null];

    // get name of author
    $activity = $osiris->activities->findOne(['_id' => $id]);
    $author = $activity[$role][$index] ?? null;
    if (empty($author)) {
        echo "Error: No author found.";
        die();
    }
    // add author name to list of names of user
    $osiris->persons->updateOne(
        ['username' => $_SESSION['username']],
        [
            '$addToSet' => ['names' => $author['last'] . ", " . $author['first']]
        ]
    );

    $units = $author['units'] ?? null;

    $updateResult = $osiris->activities->updateOne(
        $filter,
        [
            '$set' => [
                "$role.$index.user" => $_SESSION['username'],
                "$role.$index.approved" => true,
                "$role.$index.aoi" => true,
            ]
        ]
    );

    include_once BASEPATH . "/php/Render.php";
    renderAuthorUnitsMany(['_id' => $id]);
    renderActivities(['_id' => $id]);

    // $updateCount = $updateResult->getModifiedCount();
    $_SESSION['msg'] = t('activities.you_have_claimed_this_authorship');
    $_SESSION['msg_type'] = "success";
    header("Location: " . ROOTPATH . "/activities/view/$id");
    die();
}, 'login');


Route::post('/crud/activities/approve-all', function () {
    include_once BASEPATH . "/php/init.php";
    foreach (['authors', 'editors', 'supervisors', 'persons'] as $role) {
        $osiris->activities->updateMany(
            ['rendered.users' => $_SESSION['username'], $role . '.user' => $_SESSION['username']],
            ['$set' => [$role . '.$[person].approved' => true]],
            ['arrayFilters' => [['person.user' => $_SESSION['username']]]]
        );
    }
    // force update of user notifications
    $DB->notifications(true);
    $_SESSION['msg'] = t('activities.all_pending_approvals_have_been_approved');
    $_SESSION['msg_type'] = "success";
    header("Location: " . ROOTPATH . "/issues");
}, 'login');


Route::post('/crud/activities/fav', function () {
    include_once BASEPATH . "/php/init.php";
    if (!isset($_POST['activity'])) die('Error: no activity given');
    $id = $_POST['activity'];

    // check if user has id already
    $user = $_SESSION['username'];

    $scientist = $osiris->persons->findOne(['username' => $user]);
    if (empty($scientist)) die('Error: No Scientist found');

    $highlighted = DB::doc2Arr($scientist['highlighted'] ?? []);

    if (in_array($id, $highlighted)) {
        $osiris->persons->updateOne(
            ['_id' => $scientist['_id']],
            ['$pull' => ["highlighted" => $id]]
        );
        echo '{"fav": false}';
        // ['$pull' => ["depts" => $group['id']]]['$push' => ['projects' => $values['name']]]
    } else {
        $osiris->persons->updateOne(
            ['_id' => $scientist['_id']],
            ['$push' => ["highlighted" => $id]]
        );
        echo '{"fav": true}';
    }
}, 'login');

Route::post('/crud/activities/hide', function () {
    include_once BASEPATH . "/php/init.php";
    if (!isset($_POST['activity'])) die('Error: no activity given');
    $id = $_POST['activity'];

    // toggle hide
    $activity = $osiris->activities->findOne(['_id' => $DB->to_ObjectID($id)]);
    if (empty($activity)) die('Error: No Activity found');

    $hidden = $activity['hide'] ?? false;

    $osiris->activities->updateOne(
        ['_id' => $activity['_id']],
        ['$set' => ["hide" => !$hidden]]
    );
}, 'login');


Route::post('/crud/activities/([A-Za-z0-9]*)/lock', function ($id) {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->hasPermission('activities.lock')) {
        abortwith(403, t('activities.you_do_not_have_permission_to_lock_activities'), '/activities/view/' . $id);
    }

    // prepare id
    $id = $DB->to_ObjectID($id);
    $activity = $osiris->activities->findOne(['_id' => $id]);
    if (empty($activity)) die('Error: No Activity found');

    $locked = $activity['locked'] ?? false;

    $osiris->activities->updateOne(
        ['_id' => $id],
        ['$set' => ['locked' => !$locked]]
    );

    $_SESSION['msg'] = $locked ? t('activities.activity_unlocked') : t('activities.activity_locked');
    $_SESSION['msg_type'] = "success";
    header("Location: " . ROOTPATH . "/activities/view/$id");
});

Route::post('/crud/activities/lock', function () {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->hasPermission('activities.lock')) {
        abortwith(403, t('activities.you_do_not_have_permission_to_lock_activities'), '/activities/view/' . $id);
    }

    $breadcrumb = [
        ['name' => t('common.activities'), 'path' => "/activities"],
        ['name' => t('activities.locking')]
    ];

    include BASEPATH . "/header.php";

    $changes = 0;
    if (isset($_POST['action']) && isset($_POST['start']) && isset($_POST['end'])) {

        $lock = ($_POST['action'] == 'lock');

        $cursor = $DB->get_reportable_activities($_POST['start'], $_POST['end']);
        foreach ($cursor as $doc) {
            // dump($doc['title'] ?? 'REVIEW');

            if ($lock) {
                // in progress stuff is not locked
                if (in_array($doc['subtype'], $Settings->continuousTypes) && is_null($doc['end'])) {
                    continue;
                }
                if ($doc['type'] == "students" && isset($doc['status']) && $doc['status'] == 'in progress') {
                    continue;
                }
            }

            $updateResult = $osiris->activities->updateOne(
                ['_id' => $doc['_id']],
                ['$set' => ['locked' => $lock]]
            );

            $changes += $updateResult->getModifiedCount();
        }
        // construct output message
        $header = $lock ? t('activities.locked_activities') : t('activities.unlocked_activities');
        $text = t('activities.successfully_changed_the_status_of_changes_activities', replace: ['changes' => $changes]);
        printMsg($text, 'success', $header);
    } else {
        echo 'Nothing to do.';
    }

    include BASEPATH . "/pages/activities/locking.php";
    include BASEPATH . "/footer.php";
}, 'login');



Route::post('/crud/activities/connect', function () {
    include_once BASEPATH . "/php/init.php";
    $target = $_POST['target_id'] ?? null;
    $source = $_POST['source_id'] ?? null;

    if (is_null($target) || is_null($source)) {
        die('Error: source or target missing.');
    }


    $relationship = $_POST['relationship'] ?? 'related';
    $reverse = isset($_POST['reverse']) && $_POST['reverse'] == 1;
    if ($reverse) {
        // swap target and source
        $temp = $target;
        $target = $source;
        $source = $temp;
    }

    $data = [
        'target_id' => $DB->to_ObjectID($target),
        'source_id' => $DB->to_ObjectID($source),
        'relationship' => $relationship,
        'created_at' => date('Y-m-d'),
        'created_by' => $_SESSION['username']
    ];
    // check if connection already exists
    $existing = $osiris->activitiesConnections->findOne([
        'target_id' => ['$in' => [$data['target_id'], $data['source_id']]],
        'source_id' => ['$in' => [$data['target_id'], $data['source_id']]]
    ]);
    if (!empty($existing)) {
        if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
            $_SESSION['msg'] = t('activities.connection_already_exists');
            $_SESSION['msg_type'] = "info";
            header("Location: " . $_POST['redirect']);
            die();
        }
        echo json_encode([
            'inserted' => 0,
            'id' => (string)$existing['_id'],
            'message' => t('activities.connection_already_exists')
        ]);
        die();
    }

    $insertOneResult  = $osiris->activitiesConnections->insertOne($data);
    $id = $insertOneResult->getInsertedId();
    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $_SESSION['msg'] = t('activities.activities_connected_successfully');
        $_SESSION['msg_type'] = "success";
        header("Location: " . $_POST['redirect']);
        die();
    }
    echo json_encode([
        'inserted' => $insertOneResult->getInsertedCount(),
        'id' => (string)$id,
    ]);
});

Route::post('/crud/activities/disconnect', function () {
    include_once BASEPATH . "/php/init.php";
    if (!isset($_POST['connection_id'])) {
        die('Error: no connection id given.');
    }
    $connection_id = $DB->to_ObjectID($_POST['connection_id']);
    $deleteResult = $osiris->activitiesConnections->deleteOne(['_id' => $connection_id]);
    $deletedCount = $deleteResult->getDeletedCount();
    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $_SESSION['msg'] = t('activities.activities_disconnected_successfully');
        $_SESSION['msg_type'] = "success";
        header("Location: " . $_POST['redirect']);
        die();
    }
    echo json_encode([
        'deleted' => $deletedCount
    ]);
});

Route::post('/crud/activities/exclude-from-reports', function () {
    include_once BASEPATH . "/php/init.php";
    if (!isset($_POST['activity'])) {
        die('Error: no activity id given.');
    }
    $activity_id = $DB->to_ObjectID($_POST['activity']);
    // toggle exclude from reports
    $activity = $osiris->activities->findOne(['_id' => $activity_id]);
    if (empty($activity)) die('Error: No Activity found');
    $exclude = $activity['exclude_from_reports'] ?? false;
    $updateResult = $osiris->activities->updateOne(
        ['_id' => $activity['_id']],
        ['$set' => ["exclude_from_reports" => !$exclude]]
    );
    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $_SESSION['msg'] = t('activities.activity_report_status_updated');
        $_SESSION['msg_type'] = "success";
        header("Location: " . $_POST['redirect']);
        die();
    }
    echo json_encode([
        'updated' => $updateResult->getModifiedCount(),
        'exclude_from_reports' => $exclude,
        'success' => $updateResult->getModifiedCount() > 0
    ]);
});
