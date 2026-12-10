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
            ['name' => lang("All activities", "Alle Aktivitäten")]
        ];
    } elseif (isset($_GET['user'])) {
        $user = $_GET['user'];
        $breadcrumb = [
            ['name' => lang("Activities of $user", "Aktivitäten von $user")]
        ];
    } else {
        $breadcrumb = [
            ['name' => lang("My activities", "Meine Aktivitäten")]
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
        abortwith(404, lang('Query', "Abfrage"), '/activities/search');
    }
    $collection = $query['type'] ?? 'activities';
    header("Location: " . ROOTPATH . "/$collection/search?query=$id");
    die;
}, 'login');

Route::get('/(activities|projects|proposals|conferences|journals|persons)/search', function ($collection) {
    include_once BASEPATH . "/php/init.php";

    switch ($collection) {
        case 'activities':
            $colName = lang('Activities', "Aktivitäten");
            break;
        case 'projects':
            $colName = lang('Projects', "Projekte");
            break;
        case 'proposals':
            $colName = lang('Proposals', "Anträge");
            break;
        case 'conferences':
            $colName = lang('Events', "Veranstaltungen");
            break;
        case 'journals':
            $colName = $Settings->journalLabel();
            break;
        case 'persons':
            $colName = lang('Persons', "Personen");
            break;
    }
    $breadcrumb = [
        ['name' => $colName, 'path' => "/" . $collection],
        ['name' => lang("Advanced search", "Erweiterte Suche")]
    ];
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/advanced-search.php";
    include BASEPATH . "/footer.php";
}, 'login');

Route::get('/activities/statistics', function () {
    include_once BASEPATH . "/php/init.php";
    $user = $_SESSION['username'];
    $breadcrumb = [
        ['name' => lang('Activities', "Aktivitäten"), 'path' => "/activities"],
        ['name' => lang("Statistics", "Statistiken")]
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
            $_SESSION['msg'] = lang("Drafts are disabled.", "Entwürfe sind deaktiviert.");
            $_SESSION['msg_type'] = "error";
        } else {
            $draft = $osiris->activitiesDrafts->findOne(['_id' => $DB->to_ObjectID($_GET['draft'])]);
            if (empty($draft)) {
                abortwith(404, lang('Activity', "Aktivität"), '/activities');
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
        ['name' => lang('Activities', "Aktivitäten"), 'path' => "/activities"],
        ['name' => lang("Add new", "Neu hinzufügen")]
    ];
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/add-activity.php";
    include BASEPATH . "/footer.php";
}, 'login');



Route::get('/activities/drafts', function () {
    include_once BASEPATH . "/php/init.php";

    if (!$Settings->featureEnabled('drafts')) {
        $_SESSION['msg'] = lang("Drafts are disabled.", "Entwürfe sind deaktiviert.");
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
        ['name' => lang('Activities', "Aktivitäten"), 'path' => "/activities"],
        ['name' => lang("Drafts", "Entwürfe")]
    ];
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/drafts.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/activities/drafts/(.*)', function ($id) {
    include_once BASEPATH . "/php/init.php";

    if (!$Settings->featureEnabled('drafts')) {
        $_SESSION['msg'] = lang("Drafts are disabled.", "Entwürfe sind deaktiviert.");
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/activities");
        die();
    }

    $draft = $osiris->activitiesDrafts->findOne(['_id' => $DB->to_ObjectID($id)]);
    if (empty($draft)) {
        abortwith(404, lang('Activity', "Aktivität"), '/activities/drafts');
    }

    if (isset($_GET['frame'])) {
        include BASEPATH . "/pages/draft.php";
        die();
    }

    $breadcrumb = [
        ['name' => lang('Activities', "Aktivitäten"), 'path' => "/activities"],
        ['name' => lang("Drafts", "Entwürfe"), 'path' => "/activities/drafts"],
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

    $name = $form['title'] ?? $id;
    if (strlen($name) > 20)
        $name = mb_substr(strip_tags($name), 0, 20) . "&hellip;";
    $name = ucfirst($form['type']) . ": " . $name;
    $breadcrumb = [
        ['name' => lang('Activities', "Aktivitäten"), 'path' => "/activities"],
        ['name' => lang("New from Import", "Neu aus Import")]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/add-activity.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/activities/online-search', function () {
    include_once BASEPATH . "/php/init.php";
    $user = $_SESSION['username'];
    $breadcrumb = [
        ['name' => lang('Activities', "Aktivitäten"), 'path' => "/activities"],
        ['name' => lang("Search in Pubmed", "Suche in Pubmed")]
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
        abortwith(404, lang('Activity', "Aktivität"), '/activities');
    }

    $doc = json_decode(json_encode($activity->getArrayCopy(), JSON_PARTIAL_OUTPUT_ON_ERROR), true);
    $locked = $activity['locked'] ?? false;
    renderActivities(['_id' =>  $activity['_id']]);
    $user_activity = $DB->isUserActivity($doc, $user);
    // User context
    $user_units = DB::doc2Arr($USER['units'] ?? []);
    if (!empty($user_units)) {
        $user_units = array_column($user_units, 'unit');
    }

    $Format = new Document;
    $Format->setDocument($doc);

    $name = $activity['rendered']['title'] ?? $id;

    $breadcrumb = [
        ['name' => lang('Activities', "Aktivitäten"), 'path' => "/activities"],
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
    $typeModules = DB::doc2Arr($subtypeArr['modules'] ?? array());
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
        abortwith(404, lang('Activity', "Aktivität"), '/activities');
    }

    $user_activity = $DB->isUserActivity($doc, $user);
    $edit_perm = ($user_activity || $Settings->hasPermission('activities.edit'));
    if (!$edit_perm) {
        abortwith(403, lang('You do not have permission to edit this activity.', 'Du hast keine Berechtigung, diese Aktivität zu bearbeiten.'), '/activities/view/' . $id, lang('Go back to activity', 'Zurück zur Aktivität'));
    }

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

    $connected_activities = $osiris->activitiesConnections->find(
        ['$or' => [['source_id' => $id], ['target_id' => $id]]]
    )->toArray();

    // User context
    $user_units = DB::doc2Arr($USER['units'] ?? []);
    if (!empty($user_units)) {
        $user_units = array_column($user_units, 'unit');
    }

    $breadcrumb = [
        ['name' => lang('Activities', "Aktivitäten"), 'path' => "/activities"],
        ['name' => $name, 'path' => "/activities/view/$id"],
        ['name' => lang("Connections", "Verknüpfungen")]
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
        abortwith(403, lang('You do not have permission to edit this activity.', 'Du hast keine Berechtigung, diese Aktivität zu bearbeiten.'), '/activities/view/' . $id, lang('Go back to activity', 'Zurück zur Aktivität'));
    }

    $name = $form['title'] ?? $id;
    if (strlen($name) > 20)
        $name = mb_substr(strip_tags($name), 0, 20) . "&hellip;";
    $name = ucfirst($form['type']) . ": " . $name;
    $breadcrumb = [
        ['name' => lang('Activities', "Aktivitäten"), 'path' => "/activities"],
        ['name' => $name, 'path' => "/activities/view/$id"],
        ['name' => lang("Edit", "Bearbeiten")]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/add-activity.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/activities/locking', function () {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->hasPermission('activities.lock')) {
        abortwith(403, lang('You do not have permission to lock activities.', 'Du hast keine Berechtigung, Aktivitäten zu sperren.'), '/activities', lang('Go back to activities', 'Zurück zu Aktivitäten'));
    }
    $breadcrumb = [
        ['name' => lang('Activities', "Aktivitäten"), 'path' => "/activities"],
        ['name' => lang("Locking", "Sperren")]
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
        ['name' => lang('Activities', "Aktivitäten"), 'path' => "/activities"],
        ['name' => lang("Doublet", "Dublette")]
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
        abortwith(404, lang('Activity', "Aktivität"), '/activities');
    }
    $copy = true;

    $breadcrumb = [
        ['name' => lang('Activities', "Aktivitäten"), 'path' => "/activities"],
        ['name' => lang("Copy", "Kopieren")]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/add-activity.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/activities/edit/([a-zA-Z0-9]*)/(authors|editors|supervisors)', function ($id, $role) {
    include_once BASEPATH . "/php/init.php";
    $user = $_SESSION['username'];
    $id = $DB->to_ObjectID($id);

    $form = $osiris->activities->findOne(['_id' => $id]);
    if (!$form) {
        abortwith(404, lang('Activity', "Aktivität"), '/activities');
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
        abortwith(403, lang('You do not have permission to edit this activity.', 'Du hast keine Berechtigung, diese Aktivität zu bearbeiten.'), '/activities/view/' . $id, lang('Go back to activity', 'Zurück zur Aktivität'));
    }

    $name = $form['title'] ?? $id;
    $breadcrumb = [
        ['name' => lang('Activities', "Aktivitäten"), 'path' => "/activities"],
        ['name' => $name, 'path' => "/activities/view/$id"]
    ];
    if ($role == "authors") {
        $breadcrumb[] = ['name' => lang("Authors", "Autoren")];
    } else {
        $breadcrumb[] = ['name' => lang("Editors", "Editoren")];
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
    if (!isset($_POST['values'])) abortwith(500, lang('No values provided.', 'Keine Werte angegeben.'), '/add-activity', lang('Go back to add activity', 'Zurück zum Hinzufügen einer Aktivität'));
    $collection = $osiris->activities;
    $activityType = $_POST['values']['type'];

    $values = validateValues($_POST['values'], $DB);

    // add information on creating process
    $values['created'] = date('Y-m-d');
    $values['created_by'] = ($_SESSION['username']);

    if (isset($values['doi']) && !empty($values['doi'])) {
        $doi_exist = $collection->findOne(['doi' => new MongoDB\BSON\Regex('^' . preg_quote($values['doi']) . '$', 'i')]);
        if (!empty($doi_exist)) {
            $_SESSION['msg'] = lang("DOI already exists.", "DOI existiert bereits.");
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
            $_SESSION['msg'] = lang("Pubmed-ID already exists.", "Pubmed-ID existiert bereits.");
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
    if (isset($values['authors']) || isset($values['editors']) || isset($values['supervisors'])) {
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
        $_SESSION['msg'] = lang("Activity added successfully.", "Aktivität erfolgreich hinzugefügt.");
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
    if (!isset($_POST['values'])) abortwith(500, lang('No values provided.', 'Keine Werte angegeben.'), '/add-activity', lang('Go back to add activity', 'Zurück zum Hinzufügen einer Aktivität'));
    if (!$Settings->featureEnabled('drafts')) die("Drafts are disabled.");
    $collection = $osiris->activitiesDrafts;

    $old = empty($_POST['values']['draft_id']) ? [] : $collection->findOne(['_id' => $DB->to_ObjectID($_POST['values']['draft_id'])]);
    $values = validateValues($_POST['values'], $DB, old:$old);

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
            $_SESSION['msg'] = lang("Draft could not be updated.", "Entwurf konnte nicht aktualisiert werden.");
            $_SESSION['msg_type'] = "error";
        } else {
            $_SESSION['msg'] = lang("Draft updated successfully.", "Entwurf erfolgreich aktualisiert.");
            $_SESSION['msg_type'] = "success";
        }
        header("Location: " . ROOTPATH . "/activities/drafts/" . $draft_id);
        die();
    }

    $insertOneResult  = $collection->insertOne($values);
    $id = $insertOneResult->getInsertedId();
    if ($insertOneResult->getInsertedCount() == 0) {
        $_SESSION['msg'] = lang("Draft could not be saved.", "Entwurf konnte nicht gespeichert werden.");
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/activities/drafts");
        die();
    }
    $_SESSION['msg'] = lang("Draft saved successfully.", "Entwurf erfolgreich gespeichert.");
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
        $_SESSION['msg'] = lang("Draft could not be deleted.", "Entwurf konnte nicht gelöscht werden.");
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/activities/drafts");
        die();
    }
    $_SESSION['msg'] = lang("Draft deleted.", "Entwurf gelöscht.");
    $_SESSION['msg_type'] = "success";

    header("Location: " . ROOTPATH . "/activities/drafts");
});

// POST /crud/activities/invite-draft/([A-Za-z0-9]*)
Route::post('/crud/activities/invite-draft/([A-Za-z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->featureEnabled('drafts')) die("Drafts are disabled.");
    if (!isset($_POST['invitee']) || empty($_POST['invitee'])) {
        $_SESSION['msg'] = lang("No invitee given.", "Kein Einzuladender angegeben.");
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/activities/draft/" . $id);
        die();
    }
    $id = $DB->to_ObjectID($id);
    $draft = $osiris->activitiesDrafts->findOne(['_id' => $id]);
    if (empty($draft)) {
        $_SESSION['msg'] = lang("Draft not found.", "Entwurf nicht gefunden.");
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
        $_SESSION['msg'] = lang("Tags deleted.", "Tags gelöscht.");
        $_SESSION['msg_type'] = "success";
    } else {
        $values = validateValues($_POST['values'], $DB);
        $collection->updateOne(
            ['_id' => $id],
            ['$set' => ['tags' => $values['tags']]]
        );
        $_SESSION['msg'] = lang("Tags updated.", "Tags aktualisiert.");
        $_SESSION['msg_type'] = "success";
    }

    header("Location: " . ROOTPATH . "/activities/view/$id");
    die();
});


Route::post('/crud/activities/update/([A-Za-z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/Render.php";
    if (!isset($_POST['values'])) abortwith(500, lang('No values provided.', 'Keine Werte angegeben.'));
    $collection = $osiris->activities;
    $old = $collection->findOne(['_id' => $DB->to_ObjectID($id)]);
    $values = validateValues($_POST['values'], $DB, old:$old);

    if (isset($_POST['minor']) && $_POST['minor'] == 1) {
        unset($values['authors']);
        unset($values['editors']);
    }

    $values['updated'] = date('Y-m-d');
    $values['updated_by'] = ($_SESSION['username']);

    // Recompute affiliations for role changes and activity date changes.
    if (array_intersect(['authors', 'editors', 'supervisors', 'start', 'year', 'month', 'day', 'start_date'], array_keys($values))) {
        // check if authors have been changed
        foreach (['authors', 'editors', 'supervisors'] as $role) {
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
        $_SESSION['msg'] = lang("Activity updated successfully.", "Aktivität erfolgreich aktualisiert.");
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
        abortwith(404, lang('Activity', "Aktivität"), '/activities');
    }
    $user_activity = $DB->isUserActivity($doc, $_SESSION['username']);
    if (!$user_activity && !$Settings->hasPermission('activities.delete')) {
        abortwith(403, lang('You do not have permission to delete this activity.', 'Du hast keine Berechtigung, diese Aktivität zu löschen.'), '/activities/view/' . $id, lang('Go back to activity', 'Zurück zur Aktivität'));
    }
    // check if locked
    if (($doc['locked'] ?? false) && !$Settings->hasPermission('activities.delete-locked')) {
        abortwith(403, lang('You do not have permission to delete this locked activity.', 'Du hast keine Berechtigung, diese gesperrte Aktivität zu löschen.'), '/activities/view/' . $id, lang('Go back to activity', 'Zurück zur Aktivität'));
    }

    $updateResult = $osiris->activities->deleteOne(
        ['_id' => $id]
    );
    $deletedCount = $updateResult->getDeletedCount();
    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $_SESSION['msg'] = lang("Activity deleted successfully.", "Aktivität erfolgreich gelöscht.");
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
        if (empty($_POST['infrastructures'])) {
            $update['infrastructures'] = [];
        } else {
            $update['infrastructures'] = $_POST['infrastructures'];
        }
    }
    if (!empty($update)) {
        $osiris->activities->updateOne(
            ['_id' => $mongoid],
            ['$set' => $update]
        );
    }
    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $_SESSION['msg'] = lang("Connections updated successfully.", "Verknüpfungen erfolgreich aktualisiert.");
        $_SESSION['msg_type'] = "success";
        header("Location: " . $_POST['redirect']);
        die();
    }
    echo json_encode([
        'updated' => $update
    ]);
});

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
                1 => lang('The uploaded file exceeds the upload_max_filesize directive in php.ini', 'Die hochgeladene Datei überschreitet die Richtlinie upload_max_filesize in php.ini'),
                2 => lang("File is too big: max 16 MB is allowed.", "Die Datei ist zu groß: maximal 16 MB sind erlaubt."),
                3 => lang('The uploaded file was only partially uploaded.', 'Die hochgeladene Datei wurde nur teilweise hochgeladen.'),
                4 => lang('No file was uploaded.', 'Es wurde keine Datei hochgeladen.'),
                6 => lang('Missing a temporary folder.', 'Der temporäre Ordner fehlt.'),
                7 => lang('Failed to write file to disk.', 'Datei konnte nicht auf die Festplatte geschrieben werden.'),
                8 => lang('A PHP extension stopped the file upload.', 'Eine PHP-Erweiterung hat den Datei-Upload gestoppt.'),
                default => lang('Something went wrong.', 'Etwas ist schiefgelaufen.') . " (" . $_FILES['file']['error'] . ")"
            };
            $_SESSION['msg'] = ($errorMsg);
            $_SESSION['msg_type'] = "error";
        } else if ($filesize > 16000000) {
            $_SESSION['msg'] = (lang("File is too big: max 16 MB is allowed.", "Die Datei ist zu groß: maximal 16 MB sind erlaubt."));
            $_SESSION['msg_type'] = "error";
        } else if (file_exists($target_dir . $filename)) {
            $_SESSION['msg'] = (lang("Sorry, file already exists.", "Die Datei existiert bereits. Um sie zu überschreiben, muss sie zunächst gelöscht werden."));
            $_SESSION['msg_type'] = "error";
        } else if (move_uploaded_file($_FILES["file"]["tmp_name"], $target_dir . $filename)) {
            $_SESSION['msg'] = (lang("The file $filename has been uploaded.", "Die Datei <q>$filename</q> wurde hochgeladen."));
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
            $_SESSION['msg'] = (lang("Sorry, there was an error uploading your file.", "Entschuldigung, aber es gab einen Fehler beim Dateiupload."));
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
                $_SESSION['msg'] = (lang("$filename has been deleted.", "$filename wurde gelöscht."));
                $_SESSION['msg_type'] = "success";
            }
        } else {
            $_SESSION['msg'] = (lang("File $filename not found.", "Datei $filename nicht gefunden."));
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
        $_SESSION['msg'] = lang("Connections updated.", "Verbindungen aktualisiert.");
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['msg'] = lang("No changes made to connections.", "Keine Änderungen an den Verbindungen vorgenommen.");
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
        $_SESSION['msg'] = lang("Projects updated.", "Projekte aktualisiert.");
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['msg'] = lang("No changes made to projects.", "Keine Änderungen an den Projekten vorgenommen.");
        $_SESSION['msg_type'] = "info";
    }
    header("Location: " . ROOTPATH . "/activities/view/$id");
});


Route::post('/crud/activities/update-infrastructure-data/(.*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    if (!isset($_POST['infrastructures'])) {
        $update = $osiris->activities->updateOne(
            ['_id' => $DB::to_ObjectID($id)],
            ['$unset' => ["infrastructures" => '']]
        );
    } else {
        $values = $_POST['infrastructures'];
        $values = array_values($values);

        $update = $osiris->activities->updateOne(
            ['_id' => $DB::to_ObjectID($id)],
            ['$set' => ["infrastructures" => $values]]
        );
    }
    if ($update->getModifiedCount() > 0) {
        $_SESSION['msg'] = lang("Infrastructures updated.", "Infrastrukturen aktualisiert.");
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['msg'] = lang("No changes made to infrastructures.", "Keine Änderungen an den Infrastrukturen vorgenommen.");
        $_SESSION['msg_type'] = "info";
    }

    header("Location: " . ROOTPATH . "/activities/view/$id");
});


Route::post('/crud/activities/update-(authors|editors|supervisors)/([A-Za-z0-9]*)', function ($type, $id) {
    include_once BASEPATH . "/php/init.php";
    // prepare id
    if (!isset($_POST['authors']) || empty($_POST['authors'])) {
        echo "Error: Author list cannot be empty.";
        die();
    }
    $id = $DB->to_ObjectID($id);

    $old_doc = $osiris->activities->findOne(['_id' => $id]);

    $authors = [];
    $units = [];
    foreach ($_POST['authors'] as $i => $a) {
        if (isset($a['unit_override']) && !empty($a['unit_override'])) {
            if (!($a['units'] ?? false)) $a['units'] = [];
            $a['units'] = array_merge($a['units'], explode(',', $a['unit_override']));
        }
        if (isset($a['units']) && !empty($a['units']) && is_array($a['units'])) {
            $units = array_merge($units, $a['units']);
        }
        $author = [
            'last' => $a['last'],
            'first' => $a['first'],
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
        $_SESSION['msg'] = lang(ucfirst($type) . " updated.", ucfirst($type) . " aktualisiert.");
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['msg'] = lang("No changes made to " . $type . ".", "Keine Änderungen an den " . $type . " vorgenommen.");
        $_SESSION['msg_type'] = "info";
    }
    header("Location: " . ROOTPATH . "/activities/view/$id");
});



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

    // Autoren-Update
    $updateAuthors = [
        str_replace('$.', 'authors.$[a].', array_key_first($u)) => current($u),
    ];
    $updateAuthors = key($u) === '$set'
        ? ['$set' => array_combine(
            array_map(fn($k) => str_replace('$.', 'authors.$[a].', $k), array_keys($u['$set'])),
            array_values($u['$set'])
        )]
        : $u; // (falls du später $unset nutzen willst)

    $resA = $collection->updateOne(
        ['_id' => $id, 'authors.user' => $user],
        $updateAuthors,
        ['arrayFilters' => [['a.user' => $user]]]
    );

    // Editoren-Update
    $updateEditors = key($u) === '$set'
        ? ['$set' => array_combine(
            array_map(fn($k) => str_replace('$.', 'editors.$[e].', $k), array_keys($u['$set'])),
            array_values($u['$set'])
        )]
        : $u;

    $resE = $collection->updateOne(
        ['_id' => $id, 'editors.user' => $user],
        $updateEditors,
        ['arrayFilters' => [['e.user' => $user]]]
    );

    $updateCount = ($resA->getModifiedCount() ?? 0) + ($resE->getModifiedCount() ?? 0);

    // supervisor update
    $updateSupervisors = key($u) === '$set'
        ? ['$set' => array_combine(
            array_map(fn($k) => str_replace('$.', 'supervisors.$[s].', $k), array_keys($u['$set'])),
            array_values($u['$set'])
        )]
        : $u;
    $resS = $collection->updateOne(
        ['_id' => $id, 'supervisors.user' => $user],
        $updateSupervisors,
        ['arrayFilters' => [['s.user' => $user]]]
    );
    $updateCount += ($resS->getModifiedCount() ?? 0);

    // force update of user notifications
    $DB->notifications(true);

    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $_SESSION['msg'] = lang("Approval status updated.", "Status der Bestätigung aktualisiert.");
        $_SESSION['msg_type'] = "success";
        header("Location: " . $_POST['redirect']);
        die();
    }
    echo json_encode([
        'updated' => $updateCount
    ]);
});


Route::post('/crud/activities/claim/([A-Za-z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    // get all necessary data
    if (!isset($_POST['index']) || !is_numeric($_POST['index'])) {
        echo "Error: No index given.";
        die();
    }
    $index = intval($_POST['index']);
    $role = $_POST['role'] ?? 'authors';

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

    // $updateCount = $updateResult->getModifiedCount();
    $_SESSION['msg'] = lang("You have claimed this authorship.", "Du hast diese Autorenschaft übernommen.");
    $_SESSION['msg_type'] = "success";
    header("Location: " . ROOTPATH . "/activities/view/$id");
    die();
});


Route::post('/crud/activities/approve-all', function () {
    include_once BASEPATH . "/php/init.php";
    $osiris->activities->updateMany(
        ['authors.user' => $_SESSION['username']],
        ['$set' => ["authors.$.approved" => true]]
    );
    // force update of user notifications
    $DB->notifications(true);
    $_SESSION['msg'] = lang("All pending approvals have been approved.", "Alle ausstehenden Bestätigungen wurden bestätigt.");
    $_SESSION['msg_type'] = "success";
    header("Location: " . ROOTPATH . "/issues");
});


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
        abortwith(403, lang('You do not have permission to lock activities.', 'Du hast keine Berechtigung, Aktivitäten zu sperren.'), '/activities/view/' . $id);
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

    $_SESSION['msg'] = $locked ? lang('Activity unlocked.', 'Aktivität entsperrt.') : lang('Activity locked.', 'Aktivität gesperrt.');
    $_SESSION['msg_type'] = "success";
    header("Location: " . ROOTPATH . "/activities/view/$id");
});

Route::post('/crud/activities/lock', function () {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->hasPermission('activities.lock')) {
        abortwith(403, lang('You do not have permission to lock activities.', 'Du hast keine Berechtigung, Aktivitäten zu sperren.'), '/activities/view/' . $id);
    }

    $breadcrumb = [
        ['name' => lang('Activities', "Aktivitäten"), 'path' => "/activities"],
        ['name' => lang("Locking", "Sperren")]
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
        $header = $lock ? lang('Locked activities.', 'Aktivitäten gesperrt.') : lang('Unlocked activities.', 'Aktivitäten entsperrt.');
        $text = lang(
            "Successfully changed the status of $changes activities.",
            "Es wurde erfolgreich der Status von $changes Aktivitäten geändert."
        );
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
            $_SESSION['msg'] = lang("Connection already exists.", "Verbindung existiert bereits.");
            $_SESSION['msg_type'] = "info";
            header("Location: " . $_POST['redirect']);
            die();
        }
        echo json_encode([
            'inserted' => 0,
            'id' => (string)$existing['_id'],
            'message' => lang("Connection already exists.", "Verbindung existiert bereits.")
        ]);
        die();
    }

    $insertOneResult  = $osiris->activitiesConnections->insertOne($data);
    $id = $insertOneResult->getInsertedId();
    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $_SESSION['msg'] = lang("Activities connected successfully.", "Aktivitäten erfolgreich verbunden.");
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
        $_SESSION['msg'] = lang("Activities disconnected successfully.", "Aktivitäten erfolgreich getrennt.");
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
        $_SESSION['msg'] = lang("Activity report status updated.", "Status der Aktivität im Bericht aktualisiert.");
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
