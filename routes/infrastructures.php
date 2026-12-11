<?php

/**
 * Routing file for research infrastructures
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

Route::get('/infrastructures', function () {
    include_once BASEPATH . "/php/init.php";
    $user = $_SESSION['username'];
    $breadcrumb = [
        ['name' => $Settings->infrastructureLabel()]
    ];
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/infrastructures/list.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/infrastructures/statistics', function () {
    include_once BASEPATH . "/php/init.php";
    $user = $_SESSION['username'];
    $breadcrumb = [
        ['name' => $Settings->infrastructureLabel(), 'path' => "/infrastructures"],
        ['name' => t('common.statistics')]
    ];
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/infrastructures/statistics.php";
    include BASEPATH . "/footer.php";
}, 'login');

Route::get('/infrastructures/new', function () {
    include_once BASEPATH . "/php/init.php";
    $user = $_SESSION['username'];
    if (!$Settings->hasPermission('infrastructures.edit')) {
        abortwith(403, t('infrastructures.you_do_not_have_permission_to_create_a_new_infrastructure'), '/infrastructures', t('infrastructures.go_back_to_infrastructures'));
    }

    $breadcrumb = [
        ['name' => $Settings->infrastructureLabel(), 'path' => "/infrastructures"],
        ['name' => t('common.new')]
    ];
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/infrastructures/edit.php";
    include BASEPATH . "/footer.php";
}, 'login');



Route::get('/infrastructures/view/(.*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/Infrastructure.php";
    if (DB::is_ObjectID($id)) {
        $osiris_id = $DB->to_ObjectID($id);
        $infrastructure = $osiris->infrastructures->findOne(['_id' => $osiris_id]);
    } else {
        $infrastructure = $osiris->infrastructures->findOne(['id' => $id]);
        $id = strval($infrastructure['_id'] ?? '');
    }

    if (!$Settings->hasPermission('infrastructures.view')) {
        $permission = false;
        foreach ($infrastructure['persons'] ?? [] as $person) {
            if ($person['user'] == $_SESSION['username']) {
                $permission = true;
                break;
            }
        }
        if (!$permission) {
            abortwith(403, t('infrastructures.you_do_not_have_permission_to_view_this_infrastructure'), '/infrastructures', t('infrastructures.go_back_to_infrastructures'));
        }
    }
    if (empty($infrastructure)) {
        abortwith(404, $Settings->infrastructureLabel(), '/infrastructures');
    }
    $breadcrumb = [
        ['name' => $Settings->infrastructureLabel(), 'path' => "/infrastructures"],
        ['name' => localized($infrastructure['name'])]
    ];

    $Infra = new Infrastructure();

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/infrastructures/view.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/infrastructures/edit/(.*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    $user = $_SESSION['username'];

    if (!$Settings->hasPermission('infrastructures.edit') && !$Settings->hasPermission('infrastructures.edit-own')) {
        abortwith(403, t('error.infrastructure_no_edit_permission'), '/infrastructures/view/' . $id, t('infrastructures.go_back_to_infrastructure'));
    }
    global $form;

    if (DB::is_ObjectID($id)) {
        $osiris_id = $DB->to_ObjectID($id);
        $form = $osiris->infrastructures->findOne(['_id' => $osiris_id]);
    } else {
        $form = $osiris->infrastructures->findOne(['id' => $id]);
        $id = strval($form['_id'] ?? '');
    }
    if (empty($form)) {
        abortwith(404, $Settings->infrastructureLabel(), '/infrastructures');
    }
    // check if user is allowed to edit the infrastructure
    if (!$Settings->hasPermission('infrastructures.edit') && $Settings->hasPermission('infrastructures.edit-own')) {
        $permission = false;
        foreach ($form['persons'] ?? [] as $person) {
            if ($person['user'] == $_SESSION['username']) {
                $permission = true;
                break;
            }
        }
        if (!$permission) {
            abortwith(403, t('error.infrastructure_no_edit_permission'), '/infrastructures/view/' . $id, t('infrastructures.go_back_to_infrastructure'));
        }
    }
    $breadcrumb = [
        ['name' => $Settings->infrastructureLabel(), 'path' => "/infrastructures"],
        ['name' => localized($form['name']), 'path' => "/infrastructures/view/$id"],
        ['name' => t('action.edit')]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/infrastructures/edit.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/infrastructures/persons/(.*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    $user = $_SESSION['username'];

    if (!$Settings->hasPermission('infrastructures.edit') && !$Settings->hasPermission('infrastructures.edit-own')) {
        abortwith(403, t('error.infrastructure_no_edit_permission'), '/infrastructures/view/' . $id, t('infrastructures.go_back_to_infrastructure'));
    }

    global $form;
    if (DB::is_ObjectID($id)) {
        $osiris_id = $DB->to_ObjectID($id);
        $form = $osiris->infrastructures->findOne(['_id' => $osiris_id]);
    } else {
        $form = $osiris->infrastructures->findOne(['id' => $id]);
        $id = strval($form['_id'] ?? '');
    }
    if (empty($form)) {
        abortwith(404, $Settings->infrastructureLabel(), '/infrastructures');
    }
    if (!$Settings->hasPermission('infrastructures.edit') && $Settings->hasPermission('infrastructures.edit-own')) {
        $permission = false;
        foreach ($form['persons'] ?? [] as $person) {
            if ($person['user'] == $_SESSION['username']) {
                $permission = true;
                break;
            }
        }
        if (!$permission) {
            abortwith(403, t('error.infrastructure_no_edit_permission'), '/infrastructures', t('infrastructures.go_back_to_infrastructures'));
        }
    }
    $breadcrumb = [
        ['name' => $Settings->infrastructureLabel(), 'path' => "/infrastructures"],
        ['name' => localized($form['name']), 'path' => "/infrastructures/view/$id"],
        ['name' => t('common.persons')]
    ];

    include_once BASEPATH . "/php/Infrastructure.php";
    $Infra = new Infrastructure();

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/infrastructures/persons.php";
    include BASEPATH . "/footer.php";
}, 'login');



/**
 * CRUD routes
 */

Route::post('/crud/infrastructures/create', function () {
    include_once BASEPATH . "/php/init.php";

    if (!$Settings->hasPermission('infrastructures.edit')) {
        abortwith(403, t('infrastructures.you_do_not_have_permission_to_create_a_new_infrastructure'), '/infrastructures', t('infrastructures.go_back_to_infrastructures'));
    }

    if (!isset($_POST['values'])) abortwith(500, t('error.no_values'));
    $collection = $osiris->infrastructures;

    require_once BASEPATH . '/php/InfrastructureForms.php';
    $previous = [];
    try {
        if (!is_array($_POST['values'])) throw new InvalidArgumentException(t('error.no_values'));
        $values = InfrastructureForms::values($_POST['values'], $osiris, $Settings, $previous);
    } catch (InvalidArgumentException $error) {
        global $form;
        $form = InfrastructureForms::redisplay(is_array($_POST['values']) ? $_POST['values'] : [], $previous);
        include BASEPATH . '/header.php';
        printMsg($error->getMessage(), 'error', t('common.error'));
        include BASEPATH . '/pages/infrastructures/edit.php';
        include BASEPATH . '/footer.php';
        return;
    }
    if ($collection->findOne(['id' => $values['id']])) return abortwith(400, t('infrastructures.infrastructure_id_already_exists_please_choose_a_different_one'));
    // add information on creating process
    $values['created'] = date('Y-m-d');
    $values['created_by'] = $_SESSION['username'];

    $insertOneResult  = $collection->insertOne($values);
    $id = $insertOneResult->getInsertedId();

    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $red = str_replace("*", $id, $_POST['redirect']);
        $_SESSION['msg'] = t('infrastructures.infrastructure_created_successfully');
        $_SESSION['msg_type'] = 'success';
        header("Location: " . $red);
        die();
    }

    echo json_encode([
        'inserted' => $insertOneResult->getInsertedCount(),
        'id' => $id,
    ]);
});


Route::post('/crud/infrastructures/update/([A-Za-z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";

    if (!$Settings->hasPermission('infrastructures.edit')) {
        $permission = false;
        if ($Settings->hasPermission('infrastructures.edit-own')) {
            // check if person is part of the infrastructure and is set as reporter
            $infrastructure = $osiris->infrastructures->findOne(['_id' => $DB->to_ObjectID($id)]);
            foreach (($infrastructure['persons'] ?? []) as $person) {
                if ($person['user'] == $_SESSION['username']) {
                    $permission = true;
                    break;
                }
            }
        }
        if (!$permission) {
            abortwith(403, t('error.infrastructure_no_edit_permission'), '/infrastructures', t('infrastructures.go_back_to_infrastructures'));
        }
    }
    if (!isset($_POST['values'])) abortwith(500, t('error.no_values'));
    $collection = $osiris->infrastructures;

    require_once BASEPATH . '/php/InfrastructureForms.php';
    $previous = DB::doc2Arr($collection->findOne(['_id' => DB::to_ObjectID($id)]) ?? []);
    if (!$previous) return abortwith(404, $Settings->infrastructureLabel(), '/infrastructures');
    try {
        if (!is_array($_POST['values'])) throw new InvalidArgumentException(t('error.no_values'));
        $values = InfrastructureForms::values($_POST['values'], $osiris, $Settings, $previous);
    } catch (InvalidArgumentException $error) {
        global $form;
        $form = InfrastructureForms::redisplay(is_array($_POST['values']) ? $_POST['values'] : [], $previous);
        include BASEPATH . '/header.php';
        printMsg($error->getMessage(), 'error', t('common.error'));
        include BASEPATH . '/pages/infrastructures/edit.php';
        include BASEPATH . '/footer.php';
        return;
    }
    $values['updated'] = date('Y-m-d');
    $values['updated_by'] = $_SESSION['username'];

    $id = $DB->to_ObjectID($id);
    $updateResult = $collection->updateOne(
        ['_id' => $id],
        ConditionalFields::update($values)
    );

    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $_SESSION['msg'] = t('infrastructures.infrastructure_updated_successfully');
        $_SESSION['msg_type'] = 'success';
        header("Location: " . $_POST['redirect']);
        die();
    }

    echo json_encode([
        'inserted' => $updateResult->getModifiedCount(),
        'id' => $id,
    ]);
});


Route::post('/crud/infrastructures/stats/([A-Za-z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";

    // get infrastructure
    $infrastructure = $osiris->infrastructures->findOne(['_id' => $DB->to_ObjectID($id)]);
    if (empty($infrastructure)) {
        abortwith(404, t('infrastructures.infrastructure_not_found'), '/infrastructures', t('infrastructures.go_back_to_infrastructures'));
    }
    if (!isset($_POST['values'])) abortwith(500, t('error.no_values'));

    $year = intval($_POST['year'] ?? 0);
    $base = [
        'infrastructure' => $infrastructure['id'],
        'year' => $year,
        'comment' => $_POST['comment'] ?? '',
    ];
    if (isset($_POST['month'])) {
        $date = explode('-', $_POST['month']);
        $base['month'] = intval($date[1]);
        $base['year'] = intval($date[0]);
    } elseif (isset($_POST['quarter'])) {
        $date = explode('-', $_POST['quarter']);
        $base['quarter'] = $date[1];
        $base['year'] = intval($date[0]);
    } elseif (isset($_POST['date'])) {
        $date = explode('-', $_POST['date']);
        $base['date'] = $_POST['date'];
        $base['year'] = intval($date[0]);
    }
    foreach ($_POST['values'] as $field => $value) {
        $entry = $base;
        $entry['field'] = $field;

        // check if entry already exists
        $existing = $osiris->infrastructureStats->findOne($entry);
        if (!empty($existing)) {
            if (empty($value) || !is_numeric($value) || $value == 0) {
                // delete entry
                $osiris->infrastructureStats->deleteOne(['_id' => $existing['_id']]);
                continue;
            }
            // update
            $osiris->infrastructureStats->updateOne(
                ['_id' => $existing['_id']],
                ['$set' => ['value' => intval($value), 'updated_by' => $_SESSION['username']]]
            );
        } else {
            // do not insert empty values
            if (empty($value) || !is_numeric($value) || $value == 0) continue;
            // insert
            $entry['value'] = intval($value);
            $entry['created_by'] = $_SESSION['username'];
            $osiris->infrastructureStats->insertOne($entry);
        }
    }
    // redirect
    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $_SESSION['msg'] = t('infrastructures.statistics_updated_successfully');
        $_SESSION['msg_type'] = "success";
        header("Location: " . $_POST['redirect'] . "#statistics");
        die();
    }
});




Route::get('/api/infrastructure/stats', function () {
    // Returns aggregated data for Plotly charts.
    // Requires: MongoDB PHP driver, collection "infrastructureStats"
    include_once BASEPATH . "/php/init.php";

    include_once BASEPATH . '/php/Vocabulary.php';
    $Vocabulary = new Vocabulary();

    header('Content-Type: application/json; charset=utf-8');

    $coll = $osiris->infrastructureStats;

    // --- Inputs ---
    $infra = $_GET['infrastructure'] ?? '';
    if (empty($infra)) {
        echo json_encode(['error' => 'infrastructure parameter is required']);
        die();
    }
    $infrastructure = $osiris->infrastructures->findOne(['id' => $infra]);
    if (empty($infrastructure)) {
        echo json_encode(['error' => 'infrastructure not found']);
        die();
    }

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
            'sort' => ['year' => 1, 'month' => 1, 'date' => 1]
        ]
    )->toArray();

    $data = [];
    $fields_map = array_column($fields, null, 'id');
    foreach ($statistics as $stat) {
        $date = null;
        if (!array_key_exists($stat['field'], $data)) {
            $f = $fields_map[$stat['field']] ?? [];
            $data[$stat['field']] = [
                'x' => [],
                'y' => [],
                'type' => 'scatter',
                'mode' => 'lines+markers',
                'name' => lang($f['en'] ?? $stat['field'], $f['de'] ?? null),
            ];
        }
        if ($stat_frequency == 'annual') {
            $date = $stat['year'] . '-01-01';
        } elseif ($stat_frequency == 'quarterly' && isset($stat['quarter'])) {
            $quarter = str_replace('Q', '', $stat['quarter']);
            $month = (intval($quarter) - 1) * 3 + 1;
            $date = sprintf("%04d-%02d-01", $stat['year'], $month);
        } elseif ($stat_frequency == 'monthly' && isset($stat['month'])) {
            $date = sprintf("%04d-%02d-01", $stat['year'], $stat['month']);
        } elseif (isset($stat['date'])) {
            $date = $stat['date'];
        } else {
            $date = $stat['year'] . '-01-01';
        }
        $data[$stat['field']]['x'][] = $date;
        $data[$stat['field']]['y'][] = $stat['value'];
    }

    echo json_encode([
        'data' => array_values($data),
        'labels' => array_column($fields, t('common.this_language'), 'id'),
    ]);
});



Route::post('/crud/infrastructures/update-persons/([A-Za-z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/Infrastructure.php";
    $Infra = new Infrastructure();

    if (!$Settings->hasPermission('infrastructures.edit')) {
        $permission = false;
        if ($Settings->hasPermission('infrastructures.edit-own')) {
            // check if person is part of the infrastructure
            $infrastructure = $osiris->infrastructures->findOne(['_id' => $DB->to_ObjectID($id)]);
            foreach (($infrastructure['persons'] ?? []) as $person) {
                if ($person['user'] == $_SESSION['username']) {
                    $permission = true;
                    break;
                }
            }
        }
        if (!$permission) {
            abortwith(403, t('error.infrastructure_no_edit_permission'), '/infrastructures/view/' . $id, t('infrastructures.go_back_to_infrastructure'));
        }
    }

    $values = $_POST['persons'];
    $users = [];
    foreach ($values as $i => $p) {
        if (empty($p['user'])) continue;
        if (in_array($p['user'], $users)) {
            unset($values[$i]);
            continue;
        }
        $users[] = $p['user'];
        $values[$i]['name'] =  $DB->getNameFromId($p['user']);
        $values[$i]['reporter'] = boolval($p['reporter'] ?? false);
        $values[$i]['fte'] = floatval($p['fte'] ?? 0);
        if (empty($p['start'])) {
            $values[$i]['start'] = null;
        }
        if (empty($p['end'])) {
            $values[$i]['end'] = null;
        }
    }

    $roles = array_keys($Infra->getRoles());
    // sort persons by role and end time (desc)
    usort($values, function ($a, $b) use ($roles) {
        if ($a['end'] == $b['end']) {
            return array_search($a['role'], $roles) - array_search($b['role'], $roles);
        }
        return $a['end'] <=> $b['end'];
    });

    // avoid object transformation
    $values = array_values($values);

    $osiris->infrastructures->updateOne(
        ['_id' => $DB::to_ObjectID($id)],
        ['$set' => ["persons" => $values]]
    );
    $_SESSION['msg'] = t('infrastructures.persons_updated_successfully');
    $_SESSION['msg_type'] = 'success';
    header("Location: " . ROOTPATH . "/infrastructures/view/$id");
});


Route::post('/crud/infrastructures/delete/([A-Za-z0-9]*)', function ($id) {
    include_once BASEPATH . "/php/init.php";

    if (!$Settings->hasPermission('infrastructures.delete')) {
        abortwith(403, t('infrastructures.you_do_not_have_permission_to_delete_this_infrastructure'), '/infrastructures/view/' . $id, t('infrastructures.go_back_to_infrastructure'));
    }

    $infrastructure = $osiris->infrastructures->findOne(['_id' => $DB->to_ObjectID($id)]);

    // remove infrastructure name from activities
    $osiris->activities->updateMany(
        ['infrastructures' => $infrastructure['id']],
        ['$pull' => ['infrastructures' => $infrastructure['id']]]
    );
    // remove infrastructure name from persons
    // $osiris->persons->updateMany(
    //     ['infrastructures' => $infrastructure['id']],
    //     ['$pull' => ['infrastructures' => $infrastructure['id']]]
    // );
    // // remove infrastructure name from projects
    // $osiris->projects->updateMany(
    //     ['infrastructures' => $infrastructure['id']],
    //     ['$pull' => ['infrastructures' => $infrastructure['id']]]
    // );

    // Cooperation resource links use the same public infrastructure IDs as activities.
    $osiris->cooperations->updateMany(
        ['infrastructures' => $infrastructure['id']],
        ['$pull' => ['infrastructures' => $infrastructure['id']]]
    );

    // remove infrastructure
    $osiris->infrastructures->deleteOne(
        ['_id' => $DB::to_ObjectID($id)]
    );

    $_SESSION['msg'] = t('infrastructures.infrastructure_has_been_deleted_successfully');
    $_SESSION['msg_type'] = 'success';
    header("Location: " . ROOTPATH . "/infrastructures");
});


Route::post('/crud/infrastructures/upload-picture/(.*)', function ($infrastructure_id) {
    include_once BASEPATH . "/php/init.php";

    // get infrastructure id    
    $infrastructure = $osiris->infrastructures->findOne(['id' => $infrastructure_id]);
    if (empty($infrastructure)) {
        abortwith(404, $Settings->infrastructureLabel(), '/infrastructures');
    }
    if (isset($_FILES["file"])) {
        // if ($_FILES['file']['type'] != 'image/jpeg') die('Wrong extension, only JPEG is allowed.');

        if ($_FILES['file']['error'] != UPLOAD_ERR_OK) {
            $errorMsg = match ($_FILES['file']['error']) {
                1 => t('error.file_upload_exceeds_limit'),
                2 => t('error.file_too_big_max_2MB'),
                3 => t('error.file_partially_uploaded'),
                4 => t('error.no_file_uploaded'),
                6 => t('error.file_upload_missing_temp'),
                7 => t('error.file_upload_write_failed'),
                8 => t('error.file_upload_stopped'),
                default => t('error.something_went_wrong') . " (" . $_FILES['file']['error'] . ")"
            };
            $_SESSION['msg'] = $errorMsg;
            $_SESSION['msg_type'] = "error";
        } else if ($_FILES["file"]["size"] > 2000000) {
            $_SESSION['msg'] = t('error.file_too_big_max_2MB');
            $_SESSION['msg_type'] = "error";
        } else {
            // check image settings
            $file = file_get_contents($_FILES["file"]["tmp_name"]);
            $type = pathinfo($_FILES["file"]["name"], PATHINFO_EXTENSION);
            // encode image
            $file = base64_encode($file);
            $img = new MongoDB\BSON\Binary($file, MongoDB\BSON\Binary::TYPE_GENERIC);
            // first: delete old image, then: insert new one
            $updateResult = $osiris->infrastructures->updateOne(
                ['id' => $infrastructure_id],
                ['$set' => ['image' => [
                    'data' => $img,
                    'type' => $type,
                    'extension' => $type,
                    'uploaded_by' => $_SESSION['username'],
                    'uploaded' => date('Y-m-d')
                ]]]
            );
            $_SESSION['msg'] = t('infrastructures.infrastructure_logo_uploaded_successfully');
            $_SESSION['msg_type'] = "success";
            header("Location: " . ROOTPATH . "/infrastructures/view/$infrastructure_id");
            die;
            // printMsg(lang('error.file_upload_generic'), "error");
        }
    } else if (isset($_POST['delete'])) {
        $osiris->infrastructures->updateOne(
            ['id' => $infrastructure_id],
            ['$unset' => ['image' => ""]]
        );
        $_SESSION['msg'] = t('infrastructures.infrastructure_logo_deleted');
        $_SESSION['msg_type'] = "success";
        header("Location: " . ROOTPATH . "/infrastructures/view/$infrastructure_id");
        die;
    }

    header("Location: " . ROOTPATH . "/infrastructures/view/$infrastructure_id");
    die;
});


Route::get('/infrastructures/image/(.*)', function ($id) {
    // print image
    include_once BASEPATH . "/php/init.php";
    $mongo_id = $DB->to_ObjectID($id);
    // get infrastructure id    
    $infrastructure = $osiris->infrastructures->findOne(['_id' => $mongo_id]);
    if (empty($infrastructure)) {
        abortwith(404, $Settings->infrastructureLabel(), '/infrastructures');
    }
    include_once BASEPATH . "/php/Infrastructure.php";
    echo Infrastructure::getLogo($infrastructure, "", "Logo of " . localized($infrastructure['name']), $infrastructure['type'] ?? "");
});
