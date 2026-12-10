<?php

/**
 * Routing file for custom fields admin settings
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 *
 * @package     OSIRIS
 * @since       1.3.1
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

Route::get('/admin/fields', function () {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->hasPermission('admin.see')) die('You have no permission to be here.');

    $breadcrumb = [
        ['name' => t('admin.manage_content'), 'path' => '/admin'],
        ['name' => t('common.custom_fields')]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/admin/fields.php";
    include BASEPATH . "/footer.php";
}, 'login');

Route::get('/admin/fields/new', function () {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->hasPermission('admin.see')) die('You have no permission to be here.');

    $user = $_SESSION['username'];
    $form = [];
    $breadcrumb = [
        ['name' => t('admin.fields'), 'path' => "/admin/fields"],
        ['name' => t('common.new')]
    ];
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/admin/field.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/admin/fields/(.*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->hasPermission('admin.see')) die('You have no permission to be here.');

    $user = $_SESSION['username'];

    $category = $osiris->adminFields->findOne(['id' => $id]);
    if (empty($category)) {
        abortwith(404, t('admin.custom_field'), '/admin/fields');
    }
    $name = lang($category['name'], $category['name_de']);
    $breadcrumb = [
        ['name' => t('admin.manage_content'), 'path' => '/admin'],
        ['name' => t('common.custom_fields'), 'path' => "/admin/fields"],
        ['name' => $name]
    ];

    global $form;
    $form = DB::doc2Arr($category);

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/admin/field.php";
    include BASEPATH . "/footer.php";
}, 'login');



/**
 * CRUD routes
 */

Route::post('/crud/fields/create', function () {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->hasPermission('admin.see')) die('You have no permission to be here.');

    if (!isset($_POST['values'])) abortwith(500, lang('No values provided.', 'Keine Werte angegeben.'));

    $input = $_POST['values'];
    if ($input['format'] === 'list') {
        $values = validateValues($input, $DB, numericAllowed:false);
    } else {
        $values = validateValues($input, $DB);
    }

    // Reserve the generated answer key so it cannot overwrite another custom field.
    if (str_ends_with($values['id'], '--confirmed') || (!empty($values['conditional']) && $osiris->adminFields->findOne(['id' => $values['id'] . '--confirmed']))) {
        abortwith(400, lang('The suffix --confirmed is reserved for Yes/No answers. Please choose another field ID.', 'Der Zusatz --confirmed ist für Ja/Nein-Antworten reserviert. Bitte wähle eine andere Feld-ID.'));
    }

    if (isset($values['values']) && !empty($values['values'])) {
        $en = $values['values'];
        $de = $values['values_de'] ?? $en;

        $values['values'] = [];
        foreach ($en as $i => $e) {
            $values['values'][] = [
                $e,
                ($de[$i] ?? $e)
            ];
        }
    }

    // check if category ID already exists:
    $category_exist = $osiris->adminFields->findOne(['id' => $values['id']]);
    if (!empty($category_exist)) {
        $_SESSION['msg'] = t('admin.field_name_does_already_exist');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/admin/fields/new");
        die();
    }

    require_once BASEPATH . '/php/CustomFields.php';
    try {
        $values = CustomFields::definitionValues($values);
    } catch (InvalidArgumentException $error) {
        $_SESSION['msg'] = $error->getMessage();
        $_SESSION['msg_type'] = 'error';
        header('Location: ' . ROOTPATH . '/admin/fields/' . ($values['id'] ?? 'new'));
        die();
    }

    $osiris->adminFields->insertOne($values);

    $_SESSION['msg'] = t('admin.custom_field_created_successfully');
    $_SESSION['msg_type'] = "success";
    header("Location: " . ROOTPATH . "/admin/fields");
});

Route::post('/crud/fields/update/(.*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->hasPermission('admin.see')) die('You have no permission to be here.');

    if (!isset($_POST['values'])) abortwith(500, t('error.no_values'));

    $input = $_POST['values'];
    if ($input['format'] === 'list') {
        $values = validateValues($input, $DB, numericAllowed:false);
    } else {
        $values = validateValues($input, $DB);
    }
    $values['id'] = $id;

    // Reserve the generated answer key so it cannot overwrite another custom field.
    if (str_ends_with($values['id'], '--confirmed') || (!empty($values['conditional']) && $osiris->adminFields->findOne(['id' => $values['id'] . '--confirmed']))) {
        abortwith(400, lang('The suffix --confirmed is reserved for Yes/No answers. Please choose another field ID.', 'Der Zusatz --confirmed ist für Ja/Nein-Antworten reserviert. Bitte wähle eine andere Feld-ID.'));
    }


    
    if (isset($values['values']) && !empty($values['values'])) {
        $en = $values['values'];
        $de = $values['values_de'] ?? $en;

        $values['values'] = [];
        foreach ($en as $i => $e) {
            $values['values'][] = [
                $e,
                $de[$i] ?? $e
            ];
        }
    }

<<<<<<< HEAD
    $old = $osiris->adminFields->findOne(['id' => $id]);
    ConditionalFields::initializeAnswers($values, $old, $osiris);
=======
    require_once BASEPATH . '/php/CustomFields.php';
    try {
        $values = CustomFields::definitionValues($values, $osiris->adminFields->findOne(['id' => $id]) ?? []);
    } catch (InvalidArgumentException $error) {
        $_SESSION['msg'] = $error->getMessage();
        $_SESSION['msg_type'] = 'error';
        header('Location: ' . ROOTPATH . '/admin/fields/' . ($values['id'] ?? 'new'));
        die();
    }

>>>>>>> missions
    $updateResult = $osiris->adminFields->updateOne(
        ['id' => $id],
        ['$set' => $values]
    );

    $_SESSION['msg'] = t('admin.custom_field_updated_successfully');
    $_SESSION['msg_type'] = "success";
    header("Location: " . ROOTPATH . "/admin/fields/$id");
});


Route::post('/crud/fields/localize/(.*)', function ($id) {
    include_once BASEPATH . '/php/init.php';
    require_once BASEPATH . '/php/CustomFields.php';
    if (!$Settings->hasPermission('admin.see')) abortwith(403);
    $field = $osiris->adminFields->findOne(['id' => $id]);
    if (empty($field)) abortwith(404);
    if (($_POST['confirm_localize'] ?? '') !== 'yes') abortwith(400, t('admin.localized_conversion_warning'));

    try {
        CustomFields::convertToLocalized($field, $osiris);
        $_SESSION['msg'] = t('admin.localized_conversion_done');
        $_SESSION['msg_type'] = 'success';
    } catch (InvalidArgumentException $error) {
        $_SESSION['msg'] = $error->getMessage();
        $_SESSION['msg_type'] = 'error';
    }
    header('Location: ' . ROOTPATH . '/admin/fields/' . rawurlencode($id));
});

Route::post('/crud/fields/delete/(.*)', function ($id) {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->hasPermission('admin.see')) die('You have no permission to be here.');

    $mongo_id = DB::to_ObjectID($id);
    $updateResult = $osiris->adminFields->deleteOne(
        ['_id' => $mongo_id]
    );
    if ($updateResult->getDeletedCount() === 0) {
        $_SESSION['msg'] = t('admin.custom_field_not_found');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/admin/fields");
        die();
    }

    $_SESSION['msg'] = t('admin.custom_field_deleted_successfully');
    $_SESSION['msg_type'] = "success";
    header("Location: " . ROOTPATH . "/admin/fields");
});
