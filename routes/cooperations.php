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

    $breadcrumb = [
        ['name' => t('admin.cooperations'), 'path' => '/cooperations'],
    ];
    include BASEPATH . '/header.php';
    include BASEPATH . '/pages/cooperations/list.php';
    include BASEPATH . '/footer.php';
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

    $breadcrumb = [
        ['name' => t('admin.cooperations'), 'path' => '/cooperations'],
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

    // TODO: Create an independent cooperation.
    http_response_code(501);
    return abortwith(501, t('cooperations.not_implemented'), '/');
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

    // TODO: Update an independent cooperation.
    http_response_code(501);
    return abortwith(501, t('cooperations.not_implemented'), '/');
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

    // TODO: Delete an independent cooperation and clean up its references/documents; keep linked resources.
    http_response_code(501);
    return abortwith(501, t('cooperations.not_implemented'), '/');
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

    // TODO: Update the end date of an independent cooperation.
    http_response_code(501);
    return abortwith(501, t('cooperations.not_implemented'), '/');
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

    // TODO: Update project/infrastructure links, respecting the linked entities' permissions.
    http_response_code(501);
    return abortwith(501, t('cooperations.not_implemented'), '/');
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

    // TODO: Validate that the document belongs to this cooperation, then serve the protected file.
    http_response_code(501);
    return abortwith(501, t('cooperations.not_implemented'), '/');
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

    // TODO: Upload a confidential document for this cooperation.
    http_response_code(501);
    return abortwith(501, t('cooperations.not_implemented'), '/');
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

    // TODO: Validate that the document belongs to this cooperation, then delete it.
    http_response_code(501);
    return abortwith(501, t('cooperations.not_implemented'), '/');
}, 'login');
