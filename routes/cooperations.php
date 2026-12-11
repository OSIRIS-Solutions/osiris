<?php

/**
 * Routes for cooperations
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * 
 * @package     OSIRIS
 * @since       3.0.0
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

Route::get('/cooperations', function () {
    include_once BASEPATH . '/php/init.php';
    global $Settings;

    if (!$Settings->featureEnabled('cooperations')) {
        http_response_code(404);
        return abortwith(404, t('admin.cooperations'), '/');
    }
    if (!$Settings->hasPermission('cooperations.view')) {
        http_response_code(403);
        return abortwith(403, t('cooperations.no_permission'), '/');
    }

    require_once BASEPATH . '/php/Cooperations.php';
    $breadcrumb = [
        ['name' => t('admin.cooperations'), 'path' => '/cooperations'],
    ];
    include BASEPATH . '/header.php';
    include BASEPATH . '/pages/cooperations/list.php';
    include BASEPATH . '/footer.php';
}, 'login');

Route::get('/api/cooperations/organization/([a-fA-F0-9]{24})', function ($id) {
    include_once BASEPATH . '/php/init.php';
    global $Settings;

    if (!$Settings->featureEnabled('cooperations')) return abortwith(404, t('admin.cooperations'));
    if (!$Settings->hasPermission('cooperations.view') || !$Settings->hasPermission('cooperations.edit')) {
        return abortwith(403, t('cooperations.no_permission'));
    }
    if (!$osiris->organizations->findOne(['_id' => DB::to_ObjectID($id)])) {
        return abortwith(404, t('cooperations.invalid_organization'));
    }

    require_once BASEPATH . '/php/Cooperations.php';
    $rows = [];
    foreach (Cooperations::overviewRows($osiris, $Settings, strtolower($id)) as $row) {
        $rows[] = [
            'title' => $row['title'], 'url' => ROOTPATH . $row['url'],
            'origin' => t('cooperations.origin_' . $row['origin']),
            'status' => t('cooperations.' . $row['status']),
            'period' => $row['dates_known']
                ? format_date($row['start']) . ' – ' . ($row['end'] ? format_date($row['end']) : t('cooperations.unlimited'))
                : t('cooperations.unknown'),
            'rank' => $row['rank'],
        ];
    }
    usort($rows, static fn($a, $b) => $a['rank'] <=> $b['rank'] ?: strnatcasecmp($a['title'], $b['title']));
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['data' => $rows]);
}, 'login');

Route::get('/cooperations/statistics', function () {
    include_once BASEPATH . '/php/init.php';
    global $Settings;

    if (!$Settings->featureEnabled('cooperations')) {
        http_response_code(404);
        return abortwith(404, t('admin.cooperations'), '/');
    }
    if (!$Settings->hasPermission('cooperations.view')) {
        http_response_code(403);
        return abortwith(403, t('cooperations.no_permission'), '/');
    }

    require_once BASEPATH . '/php/Cooperations.php';
    try {
        $reportdate = Initiatives::dateInput($_GET['reportdate'] ?? date('Y-m-d')) ?? date('Y-m-d');
    } catch (InvalidArgumentException $error) {
        http_response_code(400);
        return abortwith(400, e($error->getMessage()), '/cooperations/statistics');
    }

    $breadcrumb = [
        ['name' => t('admin.cooperations'), 'path' => '/cooperations'],
        ['name' => t('common.statistics')],
    ];
    include BASEPATH . '/header.php';
    include BASEPATH . '/pages/cooperations/statistics.php';
    include BASEPATH . '/footer.php';
}, 'login');

Route::get('/cooperations/view/([a-fA-F0-9]{24})', function ($id) {
    include_once BASEPATH . '/php/init.php';
    global $Settings;

    if (!$Settings->featureEnabled('cooperations')) {
        http_response_code(404);
        return abortwith(404, t('admin.cooperations'), '/');
    }
    if (!$Settings->hasPermission('cooperations.view')) {
        http_response_code(403);
        return abortwith(403, t('cooperations.no_permission'), '/');
    }

    require_once BASEPATH . '/php/Cooperations.php';
    $cooperation = Cooperations::find($osiris, $id);

    $breadcrumb = [
        ['name' => t('admin.cooperations'), 'path' => '/cooperations'],
        ['name' => Cooperations::title($cooperation, $osiris)],
    ];
    include BASEPATH . '/header.php';
    include BASEPATH . '/pages/cooperations/view.php';
    include BASEPATH . '/footer.php';
}, 'login');

Route::get('/cooperations/new', function () {
    include_once BASEPATH . '/php/init.php';
    global $Settings;

    if (!$Settings->featureEnabled('cooperations')) {
        http_response_code(404);
        return abortwith(404, t('admin.cooperations'), '/');
    }
    if (!$Settings->hasPermission('cooperations.view') || !$Settings->hasPermission('cooperations.edit')) {
        http_response_code(403);
        return abortwith(403, t('cooperations.no_permission'), '/');
    }

    require_once BASEPATH . '/php/Cooperations.php';
    $cooperation = $_SESSION['cooperation_form']['new'] ?? [];
    unset($_SESSION['cooperation_form']['new']);
    if (!array_key_exists('organization', $cooperation) && isset($_GET['organization'])) {
        $organizationId = $_GET['organization'];
        if (!is_string($organizationId) || !DB::is_ObjectID($organizationId)
            || !$osiris->organizations->findOne(['_id' => DB::to_ObjectID($organizationId)])) {
            http_response_code(400);
            return abortwith(400, t('cooperations.invalid_organization'), '/cooperations');
        }
        $cooperation['organization'] = strtolower($organizationId);
    }

    $breadcrumb = [
        ['name' => t('admin.cooperations'), 'path' => '/cooperations'],
        ['name' => t('common.new')],
    ];
    include BASEPATH . '/header.php';
    include BASEPATH . '/pages/cooperations/edit.php';
    include BASEPATH . '/footer.php';
}, 'login');

Route::get('/cooperations/edit/([a-fA-F0-9]{24})', function ($id) {
    include_once BASEPATH . '/php/init.php';
    global $Settings;

    if (!$Settings->featureEnabled('cooperations')) {
        http_response_code(404);
        return abortwith(404, t('admin.cooperations'), '/');
    }
    if (!$Settings->hasPermission('cooperations.view') || !$Settings->hasPermission('cooperations.edit')) {
        http_response_code(403);
        return abortwith(403, t('cooperations.no_permission'), '/');
    }

    require_once BASEPATH . '/php/Cooperations.php';
    $cooperation = Cooperations::find($osiris, $id);
    if (isset($_SESSION['cooperation_form'][$id])) {
        $cooperation = array_replace($cooperation, $_SESSION['cooperation_form'][$id]);
        unset($_SESSION['cooperation_form'][$id]);
    }

    $breadcrumb = [
        ['name' => t('admin.cooperations'), 'path' => '/cooperations'],
        ['name' => t('action.edit')],
    ];
    include BASEPATH . '/header.php';
    include BASEPATH . '/pages/cooperations/edit.php';
    include BASEPATH . '/footer.php';
}, 'login');

Route::get('/cooperations/follow-up/([a-fA-F0-9]{24})', function ($id) {
    include_once BASEPATH . '/php/init.php';
    global $Settings;

    if (!$Settings->featureEnabled('cooperations')) {
        http_response_code(404);
        return abortwith(404, t('admin.cooperations'), '/');
    }
    if (!$Settings->hasPermission('cooperations.view') || !$Settings->hasPermission('cooperations.edit')) {
        http_response_code(403);
        return abortwith(403, t('cooperations.no_permission'), '/');
    }

    require_once BASEPATH . '/php/Cooperations.php';
    $predecessor = Cooperations::find($osiris, $id);
    $formKey = 'follow-up:' . (string) $predecessor['_id'];
    $cooperation = $_SESSION['cooperation_form'][$formKey] ?? Cooperations::followUpForm($predecessor, $osiris);
    unset($_SESSION['cooperation_form'][$formKey]);
    $breadcrumb = [
        ['name' => t('admin.cooperations'), 'path' => '/cooperations'],
        ['name' => t('cooperations.follow_up')],
    ];
    include BASEPATH . '/header.php';
    include BASEPATH . '/pages/cooperations/edit.php';
    include BASEPATH . '/footer.php';
}, 'login');

Route::post('/crud/cooperations/create', function () {
    include_once BASEPATH . '/php/init.php';
    global $Settings;

    if (!$Settings->featureEnabled('cooperations')) {
        http_response_code(404);
        return abortwith(404, t('admin.cooperations'), '/');
    }
    if (!$Settings->hasPermission('cooperations.view') || !$Settings->hasPermission('cooperations.edit')) {
        http_response_code(403);
        return abortwith(403, t('cooperations.no_permission'), '/');
    }

    require_once BASEPATH . '/php/Cooperations.php';
    $cooperation = [];
    $formKey = 'new';
    $predecessor = null;
    if (isset($_POST['predecessor'])) {
        if (!is_string($_POST['predecessor']) || !DB::is_ObjectID($_POST['predecessor'])) {
            http_response_code(400);
            return abortwith(400, t('cooperations.invalid_predecessor'), '/cooperations');
        }
        $predecessor = Cooperations::find($osiris, $_POST['predecessor']);
        $formKey = 'follow-up:' . (string) $predecessor['_id'];
    }
    $input = $_POST['values'] ?? null;
    try {
        if (!is_array($input)) throw new InvalidArgumentException(t('error.no_values'));
        $values = Cooperations::values($input, $osiris);
    } catch (InvalidArgumentException $error) {
        $_SESSION['cooperation_form'][$formKey] = is_array($input) ? Cooperations::redisplay($input, $osiris) : [];
        $_SESSION['msg'] = e($error->getMessage());
        $_SESSION['msg_type'] = 'error';
        header('Location: ' . ROOTPATH . ($predecessor ? '/cooperations/follow-up/' . $predecessor['_id'] : '/cooperations/new'));
        return;
    }
    if ($predecessor) {
        $values['predecessor'] = (string) $predecessor['_id'];
    }
    $objectId = new MongoDB\BSON\ObjectId();
    $values += ['_id' => $objectId, 'created' => date('Y-m-d'), 'created_by' => $_SESSION['username']];
    $osiris->cooperations->insertOne($values);
    $id = (string) $objectId;
    unset($_SESSION['cooperation_form'][$formKey]);
    $_SESSION['msg'] = t('cooperations.saved');
    $_SESSION['msg_type'] = 'success';
    header('Location: ' . ROOTPATH . '/cooperations/view/' . $id);
}, 'login');

Route::post('/crud/cooperations/update/([a-fA-F0-9]{24})', function ($id) {
    include_once BASEPATH . '/php/init.php';
    global $Settings;

    if (!$Settings->featureEnabled('cooperations')) {
        http_response_code(404);
        return abortwith(404, t('admin.cooperations'), '/');
    }
    if (!$Settings->hasPermission('cooperations.view') || !$Settings->hasPermission('cooperations.edit')) {
        http_response_code(403);
        return abortwith(403, t('cooperations.no_permission'), '/');
    }

    require_once BASEPATH . '/php/Cooperations.php';
    $cooperation = Cooperations::find($osiris, $id);
    $formKey = $id;
    $input = $_POST['values'] ?? null;
    try {
        if (!is_array($input)) throw new InvalidArgumentException(t('error.no_values'));
        $values = Cooperations::values($input, $osiris);
    } catch (InvalidArgumentException $error) {
        $_SESSION['cooperation_form'][$formKey] = is_array($input) ? Cooperations::redisplay($input, $osiris) : [];
        $_SESSION['msg'] = e($error->getMessage());
        $_SESSION['msg_type'] = 'error';
        header('Location: ' . ROOTPATH . '/cooperations/edit/' . $id);
        return;
    }
    $values['updated'] = date('Y-m-d');
    $values['updated_by'] = $_SESSION['username'];
    $osiris->cooperations->updateOne(['_id' => $cooperation['_id']], ['$set' => $values]);
    unset($_SESSION['cooperation_form'][$formKey]);
    $_SESSION['msg'] = t('cooperations.saved');
    $_SESSION['msg_type'] = 'success';
    header('Location: ' . ROOTPATH . '/cooperations/view/' . $id);
}, 'login');

Route::post('/crud/cooperations/delete/([a-fA-F0-9]{24})', function ($id) {
    include_once BASEPATH . '/php/init.php';
    global $Settings;

    if (!$Settings->featureEnabled('cooperations')) {
        http_response_code(404);
        return abortwith(404, t('admin.cooperations'), '/');
    }
    if (!$Settings->hasPermission('cooperations.view') || !$Settings->hasPermission('cooperations.edit')) {
        http_response_code(403);
        return abortwith(403, t('cooperations.no_permission'), '/');
    }

    require_once BASEPATH . '/php/Cooperations.php';
    $cooperation = Cooperations::find($osiris, $id);
    $osiris->activities->updateMany(['cooperations' => $id], ['$pull' => ['cooperations' => $id]]);
    require_once BASEPATH . '/php/UploadedDocuments.php';
    foreach ($osiris->uploads->find(['type' => 'cooperations', 'id' => (string) $cooperation['_id']]) as $document) {
        UploadedDocuments::delete($osiris, DB::doc2Arr($document));
    }
    $osiris->cooperations->deleteOne(['_id' => $cooperation['_id']]);
    unset($_SESSION['cooperation_form'][$id]);
    $_SESSION['msg'] = t('cooperations.deleted');
    $_SESSION['msg_type'] = 'success';
    header('Location: ' . ROOTPATH . '/cooperations');
}, 'login');

Route::post('/crud/cooperations/extend/([a-fA-F0-9]{24})', function ($id) {
    include_once BASEPATH . '/php/init.php';
    global $Settings;

    if (!$Settings->featureEnabled('cooperations')) {
        http_response_code(404);
        return abortwith(404, t('admin.cooperations'), '/');
    }
    if (!$Settings->hasPermission('cooperations.view') || !$Settings->hasPermission('cooperations.edit')) {
        http_response_code(403);
        return abortwith(403, t('cooperations.no_permission'), '/');
    }

    require_once BASEPATH . '/php/Cooperations.php';
    $cooperation = Cooperations::find($osiris, $id);
    try {
        $end = Initiatives::dateInput($_POST['end'] ?? null);
        $previousEnd = Initiatives::dateInput(valueFromDateArray($cooperation['end'] ?? null));
        $start = Initiatives::dateInput(valueFromDateArray($cooperation['start'] ?? null));
        if ($end === null || $previousEnd === null || $end <= $previousEnd || $start === null || $end < $start) {
            throw new InvalidArgumentException(t('cooperations.invalid_extension'));
        }
    } catch (InvalidArgumentException $error) {
        $_SESSION['msg'] = e($error->getMessage());
        $_SESSION['msg_type'] = 'error';
        header('Location: ' . ROOTPATH . '/cooperations/view/' . $id);
        return;
    }
    $osiris->cooperations->updateOne(['_id' => $cooperation['_id']], ['$set' => [
        'end' => $end, 'updated' => date('Y-m-d'), 'updated_by' => $_SESSION['username'],
    ]]);
    $_SESSION['msg'] = t('cooperations.extended');
    $_SESSION['msg_type'] = 'success';
    header('Location: ' . ROOTPATH . '/cooperations/view/' . $id);
}, 'login');

Route::post('/crud/cooperations/update-resources/([a-fA-F0-9]{24})', function ($id) {
    include_once BASEPATH . '/php/init.php';
    global $Settings;

    if (!$Settings->featureEnabled('cooperations')) {
        http_response_code(404);
        return abortwith(404, t('admin.cooperations'), '/');
    }
    if (!$Settings->hasPermission('cooperations.view') || !$Settings->hasPermission('cooperations.edit')) {
        http_response_code(403);
        return abortwith(403, t('cooperations.no_permission'), '/');
    }

    if (!$Settings->featureEnabled('infrastructures')) {
        http_response_code(404);
        return abortwith(404, t('common.infrastructures'), '/cooperations/view/' . $id);
    }
    require_once BASEPATH . '/php/Cooperations.php';
    $cooperation = Cooperations::find($osiris, $id);
    try {
        $infrastructures = Cooperations::infrastructureLinks($_POST['infrastructures'] ?? [], $cooperation, $osiris, $Settings);
    } catch (InvalidArgumentException $error) {
        http_response_code(400);
        return abortwith(400, e($error->getMessage()), '/cooperations/view/' . $id);
    }
    $osiris->cooperations->updateOne(['_id' => $cooperation['_id']], ['$set' => [
        'infrastructures' => $infrastructures,
        'updated' => date('Y-m-d'),
        'updated_by' => $_SESSION['username'],
    ]]);
    $_SESSION['msg'] = t('cooperations.infrastructures_saved');
    $_SESSION['msg_type'] = 'success';
    header('Location: ' . ROOTPATH . '/cooperations/view/' . $id . '#infrastructures');
}, 'login');

Route::get('/cooperations/documents/([a-fA-F0-9]{24})/download/([a-fA-F0-9]{24})', function ($id, $documentId) {
    include_once BASEPATH . '/php/init.php';
    global $Settings;

    if (!$Settings->featureEnabled('cooperations')) {
        http_response_code(404);
        return abortwith(404, t('admin.cooperations'), '/');
    }
    if (!$Settings->hasPermission('cooperations.view') || !$Settings->hasPermission('cooperations.documents')) {
        http_response_code(403);
        return abortwith(403, t('cooperations.no_permission'), '/');
    }

    require_once BASEPATH . '/php/Cooperations.php';
    require_once BASEPATH . '/php/UploadedDocuments.php';
    $document = Cooperations::document($osiris, $id, $documentId);
    UploadedDocuments::serve(UploadedDocuments::path($document), $document['filename'], ($_GET['download'] ?? '') === '1', true);
}, 'login');

Route::post('/crud/cooperations/([a-fA-F0-9]{24})/documents/upload', function ($id) {
    include_once BASEPATH . '/php/init.php';
    global $Settings;

    if (!$Settings->featureEnabled('cooperations')) {
        http_response_code(404);
        return abortwith(404, t('admin.cooperations'), '/');
    }
    if (!$Settings->hasPermission('cooperations.view') || !$Settings->hasPermission('cooperations.documents')) {
        http_response_code(403);
        return abortwith(403, t('cooperations.no_permission'), '/');
    }

    require_once BASEPATH . '/php/Cooperations.php';
    require_once BASEPATH . '/php/UploadedDocuments.php';
    $cooperation = Cooperations::find($osiris, $id);
    $documentId = new MongoDB\BSON\ObjectId();
    $target = null;
    try {
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        if (!is_string($name) || !is_string($description)) throw new InvalidArgumentException(t('error.no_values'));
        [$file, $filename, $extension, $mime] = UploadedDocuments::upload();
        $document = [
            '_id' => $documentId, 'type' => 'cooperations', 'id' => (string) $cooperation['_id'],
            'filename' => $filename, 'extension' => $extension, 'mimetype' => $mime,
            'size' => filesize($file['tmp_name']), 'confidential' => true,
            'name' => mb_substr(trim(strip_tags($name)), 0, 200) ?: $filename,
            'description' => mb_substr(trim(strip_tags($description)), 0, 500),
            'uploaded' => date('Y-m-d H:i:s'), 'uploaded_by' => $_SESSION['username'],
        ];
        $target = UploadedDocuments::path($document);
        if (!move_uploaded_file($file['tmp_name'], $target)) throw new RuntimeException();
        if (!chmod($target, 0600)) throw new RuntimeException();
        $osiris->uploads->insertOne($document);
        $_SESSION['msg'] = t('common.document_uploaded_successfully');
        $_SESSION['msg_type'] = 'success';
    } catch (Throwable $error) {
        if ($target !== null && is_file($target)) unlink($target);
        $_SESSION['msg'] = $error instanceof InvalidArgumentException ? e($error->getMessage()) : t('common.the_document_could_not_be_saved');
        $_SESSION['msg_type'] = 'error';
    }
    header('Location: ' . ROOTPATH . '/cooperations/view/' . $id . '#section-documents');
}, 'login');

Route::post('/crud/cooperations/([a-fA-F0-9]{24})/documents/delete/([a-fA-F0-9]{24})', function ($id, $documentId) {
    include_once BASEPATH . '/php/init.php';
    global $Settings;

    if (!$Settings->featureEnabled('cooperations')) {
        http_response_code(404);
        return abortwith(404, t('admin.cooperations'), '/');
    }
    if (!$Settings->hasPermission('cooperations.view') || !$Settings->hasPermission('cooperations.documents')) {
        http_response_code(403);
        return abortwith(403, t('cooperations.no_permission'), '/');
    }

    require_once BASEPATH . '/php/Cooperations.php';
    require_once BASEPATH . '/php/UploadedDocuments.php';
    $document = Cooperations::document($osiris, $id, $documentId);
    try {
        UploadedDocuments::delete($osiris, $document);
        $_SESSION['msg'] = t('common.document_deleted_successfully');
        $_SESSION['msg_type'] = 'success';
    } catch (RuntimeException $error) {
        $_SESSION['msg'] = e($error->getMessage());
        $_SESSION['msg_type'] = 'error';
    }
    header('Location: ' . ROOTPATH . '/cooperations/view/' . $id . '#section-documents');
}, 'login');
