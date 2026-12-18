<?php

/**
 * Routing file for users (tables, profiles, searches) and related stuff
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

Route::get('/user/browse', function () {
    // if ($page == 'users') 
    $breadcrumb = [
        ['name' => t('common.users')]
    ];
    include_once BASEPATH . "/php/init.php";
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/users-table.php";
    include BASEPATH . "/footer.php";
}, 'login');

/**
 * Editor routes
 */

Route::get('/user/edit/(.*)', function ($user) {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/Document.php";

    if (empty($user)) {
        $user = $_SESSION['username'];
    }

    if (DB::is_ObjectID($user)) {
        $mongo_id = DB::to_ObjectID($user);
        $scientist = $osiris->persons->findOne(['_id' => $mongo_id]);
        if (empty($scientist)) {
            header("Location: " . ROOTPATH . "/user/browse");
            die;
        }
        $user = $scientist['username'];
    }

    if (!$Settings->hasPermission('user.edit') && $user != $_SESSION['username']) {
        $_SESSION['msg'] = t('people.you_don_t_have_permission_to_edit_users');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/profile/$user");
        die;
    }
    $data = $DB->getPerson($user);
    if (empty($data)) {
        header("Location: " . ROOTPATH . "/user/browse");
        die;
    }
    $breadcrumb = [
        ['name' => t('common.users'), 'path' => "/user/browse"],
        ['name' => $data['name'], 'path' => "/profile/$user"],
        ['name' => t('action.edit')]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/user-editor.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/user/units/(.*)', function ($user) {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->hasPermission('user.edit') && $user != $_SESSION['username']) {
        $_SESSION['msg'] = t('people.you_don_t_have_permission_to_edit_users');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/profile/$user");
        die;
    }
    $data = $DB->getPerson($user);
    if (empty($data)) {
        header("Location: " . ROOTPATH . "/user/browse");
        die;
    }
    $breadcrumb = [
        ['name' => t('common.users'), 'path' => "/user/browse"],
        ['name' => $data['name'], 'path' => "/profile/$user"],
        ['name' => t('people.edit_units')]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/user-units.php";
    include BASEPATH . "/footer.php";
}, 'login');

Route::get('/user/visibility/(.*)', function ($user) {
    include_once BASEPATH . "/php/init.php";
    // include_once BASEPATH . "/php/Document.php";

    if (!$Settings->hasPermission('user.edit') && $user != $_SESSION['username']) {
        $_SESSION['msg'] = t('people.you_don_t_have_permission_to_edit_users');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/profile/$user");
        die;
    }

    $data = $DB->getPerson($user);
    if (empty($data)) {
        header("Location: " . ROOTPATH . "/user/browse");
        die;
    }
    $breadcrumb = [
        ['name' => t('common.users'), 'path' => "/user/browse"],
        ['name' => $data['name'], 'path' => "/profile/$user"],
        ['name' => t('people.configure_web_view')]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/user-webconfigure.php";
    include BASEPATH . "/footer.php";
}, 'login');



Route::get('/user/inactivate/(.*)', function ($user) {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->hasPermission('user.inactive')) {
        $_SESSION['msg'] = t('people.you_don_t_have_permission_to_inactivate_users');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/profile/$user");
        die;
    }
    $data = $DB->getPerson($user);
    $data = DB::doc2Arr($data);
    if (empty($data)) {
        header("Location: " . ROOTPATH . "/user/browse");
        die;
    }
    $breadcrumb = [
        ['name' => t('common.users'), 'path' => "/user/browse"],
        ['name' => $data['name'], 'path' => "/profile/$user"],
        ['name' => t('people.inactivate_inactivate')]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/user/inactivate.php";
    include BASEPATH . "/footer.php";
}, 'login');



Route::get('/user/delete/(.*)', function ($user) {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->hasPermission('user.delete')) {
        $_SESSION['msg'] = t('people.you_don_t_have_permission_to_delete_users');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/profile/$user");
        die;
    }

    $data = $DB->getPerson($user);
    $data = DB::doc2Arr($data);
    if (empty($data)) {
        header("Location: " . ROOTPATH . "/user/browse");
        die;
    }
    $breadcrumb = [
        ['name' => t('common.users'), 'path' => "/user/browse"],
        ['name' => $data['name'], 'path' => "/profile/$user"],
        ['name' => t('action.delete')]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/user/delete.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/user/ldap-example', function () {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/_login.php";

    $data = getUser($_SESSION['username']);
    $data = DB::doc2Arr($data);
    if (empty($data)) {
        header("Location: " . ROOTPATH . "/user/browse");
        die;
    }

    $breadcrumb = [
        ['name' => t('common.users'), 'path' => "/user/browse"],
        ['name' => t('people.ldap_example')]
    ];

    include BASEPATH . "/header.php";
    dump($data, true);
    include BASEPATH . "/footer.php";
}, 'login');


// Profile

Route::get('/profile/?(.*)', function ($user) {
    include_once BASEPATH . "/php/init.php";
    if (empty($user)) $user = $_SESSION['username'];
    if (!empty($user) && DB::to_ObjectID($user)) {
        $mongo_id = DB::to_ObjectID($user);
        $scientist = $osiris->persons->findOne(['_id' => $mongo_id]);
        $user = $scientist['username'];
    } else {
        $scientist = $DB->getPerson($user);
    }
    include_once BASEPATH . "/php/Document.php";
    include_once BASEPATH . "/php/_achievements.php";

    $Format = new Document($user);

    if (empty($scientist)) {
        $_SESSION['msg'] = t('error.user_not_found');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/user/browse");
        die;
    }
    $name = $scientist['displayname'];

    $breadcrumb = [
        ['name' => t('common.users'), 'path' => "/user/browse"],
        ['name' => $name]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/profile.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/my-year/?(.*)', function ($user) {
    include_once BASEPATH . "/php/init.php";

    if (empty($user)) $user = $_SESSION['username'];
    include_once BASEPATH . "/php/Document.php";
    $Format = new Document($user);

    $scientist = $DB->getPerson($user);
    $name = $scientist['displayname'];

    $breadcrumb = [
        ['name' => t('common.users'), 'path' => "/user/browse"],
        ['name' => $name, 'path' => "/profile/$user"],
        ['name' => t('people.the_year')]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/my-year.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::get('/issues', function () {
    include_once BASEPATH . "/php/init.php";
    $user = $_SESSION['username'];

    $breadcrumb = [
        ['name' => t('people.issues')]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/issues.php";
    include BASEPATH . "/footer.php";
});

Route::get('/messages', function () {
    include_once BASEPATH . "/php/init.php";
    $user = $_SESSION['username'];

    $breadcrumb = [
        ['name' => t('people.messages')]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/messages.php";
    include BASEPATH . "/footer.php";
});

Route::get('/(expertise|keywords)', function ($collection) {
    include_once BASEPATH . "/php/init.php";
    $breadcrumb = [
        ['name' => t('common.users'), 'path' => "/user/browse"]
    ];
    if ($collection == 'keywords') {
        $breadcrumb[] = ['name' => t('admin.keywords_persons')];
    } else if ($collection == 'expertise') {
        $breadcrumb[] = ['name' => t('people.expertise_search')];
    }
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/expertise.php";
    include BASEPATH . "/footer.php";
});


Route::get('/achievements/?(.*)', function ($user) {
    if (empty($user)) $user = $_SESSION['username'];

    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/_achievements.php";

    $scientist = $DB->getPerson($user);
    $name = $scientist['displayname'];

    $breadcrumb = [
        ['name' => t('common.users'), 'path' => "/user/browse"],
        ['name' => $name, 'path' => "/profile/$user"],
        ['name' => t('common.achievements')]

    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/achievements.php";
    include BASEPATH . "/footer.php";
});


// not in use
Route::get('/user/picture/(.*)', function ($user, $cls = 'profile-img') {
    include_once BASEPATH . "/php/init.php";
    $default = '<img src="' . ROOTPATH . '/img/no-photo.png" alt="Profilbild" class="' . $cls . '">';
    if ($Settings->featureEnabled('db_pictures')) {
        $img = $osiris->userImages->findOne(['user' => $user]);

        image_type_to_mime_type($img['ext']);
        if (empty($img)) {
            echo $default;
            return;
        }
        if ($img['ext'] == 'svg') {
            $img['ext'] = 'svg+xml';
        }
        echo '<img src="data:image/' . $img['ext'] . ';base64,' . base64_encode($img['img']) . ' " class="' . $cls . '" />';
        return;
    } else {
        $img_exist = file_exists(BASEPATH . "/img/users/$user.jpg");
        if (!$img_exist) {
            echo $default;
            return;
        }
        $img = ROOTPATH . "/img/users/$user.jpg";
        echo ' <img src="' . $img . '" alt="Profilbild" class="' . $cls . '">';
    }
});

// Synchronize users

Route::get('/(synchronize-users)', function () {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/_login.php";
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/synchronize-users.php";
    include BASEPATH . "/footer.php";
});

Route::post('/(synchronize-users|admin/ldap-users)', function ($both) {
    include_once BASEPATH . "/php/init.php";
    if (!$Settings->hasPermission('user.synchronize')) {
        abortwith(403, t('people.you_do_not_have_permission_to_synchronize_users'), '/admin', t('people.go_back_to_settings'));
    }
    include_once BASEPATH . "/php/_login.php";
    include BASEPATH . "/header.php";

    // Authentication and header session updates are complete; do not hold the lock during the batch.
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    if (isset($_POST['inactivate'])) {
        $keep = [
            '_id',
            'displayname',
            'formalname',
            'first_abbr',
            'updated',
            'updated_by',
            "academic_title",
            "first",
            "last",
            "name",
            "orcid",
            // "depts",
            "units",
            "username",
            "created",
            "created_by",
            'uniqueid',
            'is_functional',
        ];
        foreach ($_POST['inactivate'] as $username) {
            $data = $DB->getPerson($username);
            $name = $data['displayname'] ?? $username;
            $arr = [];
            foreach ($data as $key => $value) {
                if (in_array($key, $keep)) continue;
                $arr[$key] = null;
            }
            $arr['is_active'] = false;
            $arr['inactivated'] = date('Y-m-d');
            $osiris->persons->updateOne(
                ['username' => $username],
                ['$set' => $arr]
            );
            if (file_exists(BASEPATH . "/img/users/$username.jpg")) {
                unlink(BASEPATH . "/img/users/$username.jpg");
            }
            echo "<p><i class='ph ph-user-minus text-danger'></i> $name ($username) inactivated and personal data deleted.</p>";
        }
    }


    if (isset($_POST['reactivate'])) {
        foreach ($_POST['reactivate'] as $username) {

            $osiris->persons->updateOne(
                ['username' => $username],
                ['$set' => ['is_active' => ['$ne' => false]]]
            );
            echo "<p><i class='ph ph-user-check text-danger'></i> $name ($username) reactivated.</p>";
        }
    }


    if (isset($_POST['add'])) {
        $LDAP = null;
        foreach ($_POST['add'] as $username) {
            // check if user exists
            $existingUser = $DB->getPerson($username);
            if (!empty($existingUser)) {
                echo "<p><i class='ph ph-warning text-warning'></i> $username already exists.</p>";
                continue;
            }
            $LDAP ??= new LDAPInterface();
            $new_user = $LDAP->newUser($username);
            if (empty($new_user)) {
                echo "<p><i class='ph ph-warning text-danger'></i> $username did not exist.</p>";
                continue;
            }
            $osiris->persons->insertOne($new_user);
            include_once BASEPATH . "/php/Render.php";
            renderCurrentUnits(['username' => $new_user['username']]);
            echo "<p><i class='ph ph-user-plus text-success'></i> New user created: <a href='" . ROOTPATH . "/profile/$new_user[username]' target='_blank'> $new_user[displayname]</a> ($new_user[username])</p>";
        }
    }
    if (isset($_POST['blacklist'])) {
        $bl = $Settings->get('ldap-sync-blacklist');
        if (!empty($bl)) {
            $bl = explode(',', $bl);
            $blacklist = array_filter(array_map('trim', $bl));
        } else {
            $blacklist = [];
        }
        foreach ($_POST['blacklist'] as $username) {
            $blacklist[] = $username;
        }
        $Settings->set('ldap-sync-blacklist', implode(',', $blacklist));
        echo "<p>Blacklist updated.</p>";
    }

    echo "User synchronization successful";
    include BASEPATH . "/footer.php";
});


Route::post('/synchronize-attributes', function () {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/_login.php";

    if (!$Settings->hasPermission('user.synchronize')) {
        echo "<p>Permission denied.</p>";
        die();
    }

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/synchronize-attributes-preview.php";
    include BASEPATH . "/footer.php";
});


Route::post('/synchronize-attributes-now', function () {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . '/php/LDAPInterface.php';

    if (!$Settings->hasPermission('user.synchronize')) {
        echo "<p>Permission denied.</p>";
        die();
    }

    include BASEPATH . "/header.php";
    $settings = $osiris->adminGeneral->findOne(['key' => 'ldap_mappings']);
    $ldapMappings = DB::doc2Arr($settings['value'] ?? []);

    if (empty($ldapMappings)) {
        echo "No LDAP mappings found.\n";
        exit;
    }
    $LDAP = new LDAPInterface();
    $success = $LDAP->synchronizeAttributes($ldapMappings, $osiris);
    if ($success) {
        echo "User attributes synchronized successfully.\n";

        $osiris->system->updateOne(
            ['key' => 'ldap-sync'],
            ['$set' => ['value' => date('Y-m-d H:i:s')]],
            ['upsert' => true]
        );
    } else {
        echo "Failed to synchronize user attributes.\n";
    }
    include BASEPATH . "/footer.php";
});


Route::post('/switch-user', function () {

    if (isset($_POST['OSIRIS-SELECT-MAINTENANCE-USER'])) {
        // someone tries to switch users
        include_once BASEPATH . "/php/init.php";
        $realusername = ($_SESSION['realuser'] ?? $_SESSION['username']);
        $username = ($_POST['OSIRIS-SELECT-MAINTENANCE-USER']);

        // check if the user is allowed to do that
        $allowed = $osiris->persons->count(['username' => $username, 'maintenance' => $realusername]);
        // change username if user is allowed
        if ($allowed == 1 || $realusername == $username) {
            $_SESSION['msg'] = t('people.you_are_now_logged_in_as') . " " . $DB->getNameFromId($username);
            $_SESSION['msg_type'] = "info";
            $_SESSION['realuser'] = $realusername;
            $_SESSION['username'] = $username;
            // reset notifications
            $_SESSION['last_notification_check'] = 0;
            header("Location: " . ROOTPATH . "/profile/$username");
            die;
        }

        // do nothing if user is not allowed
        $_SESSION['msg'] = t('people.you_are_not_allowed_to_switch_to_this_user');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/profile/" . $_SESSION['username']);
    }
});

/** 
 * CRUD routes
 */

Route::post('/crud/users/update/(.*)', function ($user) {
    include_once BASEPATH . "/php/init.php";
    if (!isset($_POST['values'])) abortwith(500, t('error.no_values'));
    if (!$Settings->hasPermission('user.edit') && $user != $_SESSION['username']) {
        $_SESSION['msg'] = t('people.you_don_t_have_permission_to_edit_users');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/profile/$user");
        die;
    }

    $values = $_POST['values'];
    $old = $DB->getPerson($user);
    $values = validateValues($values, $DB, old:$old);

    if (isset($values['position']) && is_array($values['position'])) {
        $allowedLanguages = array_values(array_unique(array_merge(
            [OSIRIS_BASE_LANGUAGE],
            $Settings->contentLanguages()
        )));
        $values['position'] = array_filter(
            $values['position'],
            fn($value, $language) => in_array($language, $allowedLanguages, true)
                && (is_string($value) || is_numeric($value))
                && trim((string) $value) !== '',
            ARRAY_FILTER_USE_BOTH
        );
    }

    if (isset($_POST['research_submitted'])) {
        $allowedLanguages = array_values(array_unique(array_merge(
            [OSIRIS_BASE_LANGUAGE],
            array_filter($Settings->contentLanguages(), fn($language) => $language !== 'keys')
        )));
        $research = [];
        foreach (DB::doc2Arr($values['research'] ?? []) as $entry) {
            $entry = DB::doc2Arr($entry);
            if (!is_array($entry)) continue;

            $translations = [];
            foreach ($allowedLanguages as $language) {
                $translation = $entry[$language] ?? null;
                if (!is_string($translation) && !is_numeric($translation)) continue;
                $translation = trim((string) $translation);
                if ($translation !== '') $translations[$language] = $translation;
            }
            if (empty($translations[OSIRIS_BASE_LANGUAGE])) continue;
            $research[] = $translations;
            if (count($research) === 5) break;
        }
        $values['research'] = $research;
    }

    // separate personal and account information
    $person = $values;
    foreach (array_keys($person) as $key) {
        if (str_starts_with($key, 'is_functional.')) unset($person[$key]);
    }
    if (!$Settings->hasPermission('admin.give-right')) {
        unset($person['is_functional']);
    } elseif (array_key_exists('is_functional', $person)) {
        if (!in_array($person['is_functional'], [true, false, 1, 0, '1', '0'], true)) {
            abortwith(400, 'Invalid functional account flag.');
        }
        $person['is_functional'] = (bool) $person['is_functional'];
    }
    // Authentication identity can only be changed by the dedicated linking flow.
    foreach (array_keys($person) as $key) {
        if ($key === 'sso' || str_starts_with($key, 'sso.')) unset($person[$key]);
    }
    if (isset($person['home_screen'])) {
        $allowedHomeScreens = ['home', 'resource-hub'];
        if (!in_array($person['home_screen'], $allowedHomeScreens, true)) {
            $person['home_screen'] = 'home';
        }
    }
    // $account = [];
    // get old value for rendering
    $old = $DB->getPerson($user);
    if (osirisOAuthLinked($old)) {
        unset($person['mail']);
    }

    $contactProfile = array_merge($old, $person);
    $validLinks = getProfileContactMethods($contactProfile, array_fill_keys(['mail', 'slack', 'teams', 'matrix'], true));
    foreach (['slack', 'teams', 'matrix'] as $type) {
        $value = $person['socials'][$type] ?? null;
        if (!empty($value) && !isset($validLinks[$type])) {
            abortwith(400, t('people.please_enter_a_valid_contact_url'));
        }
    }
    if (array_key_exists('contact-button', $person)) {
        $person['contact-button'] = filter_var($person['contact-button'], FILTER_VALIDATE_BOOLEAN);
        $availableContacts = getProfileContactMethods($contactProfile, DB::doc2Arr($Settings->get('contact-button', [])));
        $preferredContact = $person['contact-button-type'] ?? $old['contact-button-type'] ?? 'mail';
        $person['contact-button-type'] = is_string($preferredContact) && isset($availableContacts[$preferredContact]) ? $preferredContact : array_key_first($availableContacts);
    }

    // update name information
    if (isset($values['last']) && isset($values['first'])) {

        $person['displayname'] = "$values[first] $values[last]";
        $person['formalname'] = "$values[last], $values[first]";
        $person['first_abbr'] = "";
        foreach (explode(" ", $values['first']) as $name) {
            $person['first_abbr'] .= " " . $name[0] . ".";
        }

        // only update public visibility if complete form (user edit) is submitted
        // name is indicating that
        foreach (["public_image", "public_email", "public_phone", "hide"] as $key) {
            $person[$key] = boolval($values[$key] ?? false);
        }
        require_once BASEPATH . "/php/Render.php";
        $complete_person = array_merge($old, $person);
        $person['search_text'] = DB::build_person_search_text($complete_person);
    }

    $person['updated'] = date('Y-m-d');
    $person['updated_by'] = $_SESSION['username'];

    if (isset($values['cv'])) {
        $cv = $values['cv'];
        foreach ($values['cv'] as $key => $entry) {
            // add time text to entry
            $fromto = format_date($entry['from'], 'm/Y');
            $fromto .= " - ";
            if (empty($entry['to'])) {
                $fromto .= "Current";
            } else {
                $fromto .= format_date($entry['to'], 'm/Y');
            }
            $cv[$key]['time'] = $fromto;
        }
        // sort cv descending
        usort($cv, function ($a, $b) {
            return strnatcmp($b['from'], $a['from']);
        });
        $person['cv'] = $cv;
    }

    if (isset($values['is_active'])) {
        $person['is_active'] = boolval($values['is_active']);
    }

    if (isset($values['roles'])) {
        // remove empty roles
        $person['roles'] = array_filter($values['roles'], function ($role) {
            return !empty($role);
        });
        $person['roles'] = array_values($person['roles']);
    }

    // if new password is set, update password
    if (strtoupper(USER_MANAGEMENT) === 'AUTH' && is_string($_POST['password'] ?? null) && $_POST['password'] !== ''
        && $user === $_SESSION['username'] && ($_SESSION['realuser'] ?? $user) === $user) {
        // check if old password matches
        $account = $osiris->accounts->findOne(['username' => $user]);
        if (!empty($account['password'] ?? null) && !password_verify(is_string($_POST['old_password'] ?? null) ? $_POST['old_password'] : '', $account['password'])) {
            $_SESSION['msg'] = t('people.old_password_is_incorrect');
            $_SESSION['msg_type'] = "error";
            header("Location: " . ROOTPATH . "/profile/$user");
            die;
        } else if ($_POST['password'] !== ($_POST['password2'] ?? null)) {
            $_SESSION['msg'] = t('common.passwords_do_not_match');
            $_SESSION['msg_type'] = "error";
            header("Location: " . ROOTPATH . "/profile/$user");
            die;
        } else {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $osiris->accounts->updateOne(
                ['username' => $user],
                ['$set' => ['password' => $password], '$unset' => ['hash' => '', 'reset' => '']],
                ['upsert' => true]
            );
            $osiris->rememberTokens->deleteMany(['username' => $user]);
            $osiris->persons->updateOne(
                ['username' => $user],
                ['$unset' => ['new' => '']]
            );
        }
    }
    if (array_key_exists('position_vocabulary', $_POST) && $_POST['position_vocabulary'] !== 'current') {
        $positionSelection = $_POST['position_vocabulary'];
        $positionIndex = filter_var($_POST['position_vocabulary'], FILTER_VALIDATE_INT);
        $staff = $Settings->get('staff');
        $positions = DB::doc2Arr($staff['positions'] ?? []);
        if ($positionSelection === '') {
            $person['position'] = [];
        } elseif ($positionIndex !== false && isset($positions[$positionIndex])) {
            $position = DB::doc2Arr($positions[$positionIndex]);
            if (is_array($position)) $person['position'] = $position;
        }
    }

    // set orcid_validated to false if orcid is changed while orcid validaiton is disabled
    if (isset($values['orcid']) && $values['orcid'] != ($old['orcid'] ?? null) && !$Settings->featureEnabled('orcid')) {
        $person['orcid_validated'] = false;
    }

    // social media validation
    $socialMedia = json_decode(file_get_contents(BASEPATH . "/data/social-media.json"), true);
    if (isset($values['socials']) && is_array($values['socials'])) {
        foreach ($values['socials'] as $type => $value) {
            if (isset($socialMedia[$type])) {
                $pattern = $socialMedia[$type]['validator'] ?? null;
                $profileUrl = $socialMedia[$type]['profileUrl'] ?? '';
                if ($pattern) {
                    $regex = '~' . $pattern . '~i';
                    if (preg_match($regex, trim($value), $matches) === 1) {
                        $username = $matches['username'] ?? null;
                        if ($username) {
                            $person['socials'][$type] = $profileUrl . $username;
                            continue; // skip setting to null if a valid username was found
                        }
                    }
                }
            }
            $person['socials'][$type] = null; // set to null if no valid username was found
        }
    }

    $updateResult = $osiris->persons->updateOne(
        ['username' => $user],
        ConditionalFields::update($person)
    );

    if (isset($person['hide'])) {
        // check if hide value changed

        if ($old['hide'] != $person['hide']) {
            // rerender all activities
            include_once BASEPATH . "/php/Render.php";
            renderActivities(['rendered.users' => $user]);
        }
    }

    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $_SESSION['msg'] = t('people.user_updated_successfully');
        $_SESSION['msg_type'] = "success";
        header("Location: " . $_POST['redirect']);
        die();
    }
    echo json_encode([
        'updated' => $updateResult->getModifiedCount()
    ]);
});


Route::post('/crud/users/units/(.*)', function ($user) {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/Render.php";
    if (!$Settings->hasPermission('user.edit') && $user != $_SESSION['username']) {
        abortwith(403, t('people.you_don_t_have_permission_to_edit_users'));
    }

    if (!isset($_POST['values']) && isset($_POST['id'])) {
        // first get the unit that should be deleted
        $unit = $osiris->persons->findOne(
            ['username' => $user, 'units.id' => $_POST['id']],
            ['projection' => ['units.$' => 1]]
        );
        if (empty($unit)) {
            abortwith(404, t('common.unit'), "/user/units/$user");
        }
        $unit = $unit['units'][0];

        // delete unit
        $osiris->persons->updateOne(
            ['username' => $user],
            ['$pull' => ['units' => ['id' => $_POST['id']]]]
        );
        renderCurrentUnits(['username' => $user]);

        // update all activities that have this user as author
        if ($unit['scientific']) {
            // only necessary if unit is scientific
            $filter = ['rendered.users' => $user];
            if (isset($unit['start'])) {
                $filter['start_date'] = ['$gte' => $unit['start']];
            }
            if (isset($unit['end'])) {
                $filter['start_date'] = ['$lte' => $unit['end']];
            }
            // render all activities that match the filter
            renderAuthorUnitsMany($filter);
        }

        $_SESSION['msg'] = t('common.unit_deleted_successfully');
        $_SESSION['msg_type'] = "success";
        header("Location: " . ROOTPATH . "/user/units/$user");
        die();
    }

    // transform values if needed
    $values = $_POST['values'];
    $values['scientific'] = boolval($values['scientific'] ?? false);
    $values['start'] = !empty($values['start']) ? $values['start'] : null;
    $values['end'] = !empty($values['end']) ? $values['end'] : null;

    if (isset($_POST['id'])) {
        // update existing unit
        $values['id'] = $_POST['id'];
        $osiris->persons->updateOne(
            ['username' => $user, 'units.id' => $_POST['id']],
            ['$set' => ['units.$' => $values]]
        );
    } else {
        // add new unit
        $values['id'] = uniqid();
        $osiris->persons->updateOne(
            ['username' => $user],
            ['$push' => ['units' => $values]]
        );
    }

    renderCurrentUnits(['username' => $user]);

    // update all activities that have this user as author
    $filter = ['rendered.users' => $user];
    renderAuthorUnitsMany($filter);

    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $_SESSION['msg'] = t('common.unit_updated_successfully');
        $_SESSION['msg_type'] = "success";
        header("Location: " . $_POST['redirect']);
        die();
    }
    echo json_encode([
        'updated' => $updateResult->getModifiedCount()
    ]);
});


Route::post('/crud/users/inactivate/(.*)', function ($user) {
    include_once BASEPATH . "/php/init.php";

    // check permissions
    if (!$Settings->hasPermission('user.inactive')) {
        echo "Permission denied.";
        die();
    }

    $data = $DB->getPerson($user);

    $keep = [
        '_id',
        'displayname',
        'formalname',
        'first_abbr',
        'updated',
        'updated_by',
        "academic_title",
        "first",
        "last",
        "name",
        "orcid",
        // "depts",
        "units",
        "username",
        "created",
        "created_by",
        "search_text",
        'uniqueid',
        'is_functional',
    ];
    $arr = [];
    foreach ($data as $key => $value) {
        if (in_array($key, $keep)) continue;
        $arr[$key] = null;
    }
    $arr['is_active'] = false;
    $arr['inactivated'] = date('Y-m-d');
    $updateResult = $osiris->persons->updateOne(
        ['username' => $user],
        ['$set' => $arr]
    );

    // end person "end" in projects
    $today = date('Y-m-d');

    $running_projects = $osiris->projects->updateMany(
        [
            'persons' => ['$elemMatch' => ['user' => $user, '$or' => [['end' => null], ['end' => ['$gt' => date('Y-m-d')]]]]],
            'end_date' => ['$gt' => date('Y-m-d')]
        ],
        [
            '$set' => [
                'persons.$[elem].end' => $today
            ]
        ],
        [
            'arrayFilters' => [
                [
                    'elem.user' => $user
                ]
            ]
        ]
    );

    // set end_date for activities where user is author to today
    $ongoing_activities = $osiris->activities->updateMany(
        [
            'subtype' => ['$in' => $Settings->continuousTypes],
            'rendered.users' => $user,
            // has only one user
            'authors' => ['$size' => 1],
            '$or' => [
                ['end_date' => null],
                ['end_date' => ['$gt' => $today]]
            ]
        ],
        ['$set' => ['end_date' => $today, 'end' => ['year' => date('Y'), 'month' => date('m'), 'day' => date('d')]]]
    );

    $ongoing_infrastructures = $osiris->infrastructures->updateMany(
        [
            'persons' => ['$elemMatch' => ['user' => $user, '$or' => [['end' => null], ['end' => ['$gt' => date('Y-m-d')]]]]],
            '$or' => [
                ['end_date' => null],
                ['end_date' => ['$gt' => date('Y-m-d')]]
            ]
        ],
        [
            '$set' => [
                'persons.$[elem].end' => $today
            ]
        ],
        [
            'arrayFilters' => [
                [
                    'elem.user' => $user
                ]
            ]
        ]
    );
    // we need to rerender all activities where user is author, because they might have a different end date now
    include_once BASEPATH . "/php/Render.php";
    renderActivities([
        'subtype' => ['$in' => $Settings->continuousTypes],
        'rendered.users' => $user,
        // has only one user
        'authors' => ['$size' => 1],
        'end_date' => $today
    ]);

    if (file_exists(BASEPATH . "/img/users/$user.jpg")) {
        unlink(BASEPATH . "/img/users/$user.jpg");
    }

    $_SESSION['msg'] = t('people.user_inactivated_successfully');
    $_SESSION['msg_type'] = 'success';
    header("Location: " . ROOTPATH . "/profile/" . $user);
    die();
});


Route::post('/crud/users/delete/(.*)', function ($user) {
    include_once BASEPATH . "/php/init.php";

    // check permissions
    if (!$Settings->hasPermission('user.delete')) {
        $_SESSION['msg'] = t('people.you_don_t_have_permission_to_delete_users');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/profile/$user");
        die();
    }

    $data = $DB->getPerson($user);
    if (empty($data)) {
        $_SESSION['msg'] = t('error.user_not_found');
        $_SESSION['msg_type'] = "error";
        header("Location: " . ROOTPATH . "/user/browse");
        die();
    }

    // Array-element updates deliberately target the relevant contributor group.
    foreach (['authors', 'editors', 'supervisors', 'persons'] as $role) {
        $osiris->activities->updateMany(
            ['rendered.users' => $user, $role . '.user' => $user],
            ['$set' => [$role . '.$[person].user' => null]],
            ['arrayFilters' => [['person.user' => $user]]]
        );
    }
    include_once BASEPATH . '/php/Render.php';
    renderActivities(['rendered.users' => $user]);

    // delete user from all projects
    $osiris->projects->updateMany(
        ["persons.user" => $user],
        ['$pull' => ["persons" => ["user" => $user]]]
    );
    // delete user from all proposals
    $osiris->proposals->updateMany(
        ["persons.user" => $user],
        ['$pull' => ["persons" => ["user" => $user]]]
    );

    // delete user from infrastructures
    $osiris->infrastructures->updateMany(
        ["persons.user" => $user],
        ['$pull' => ["persons" => ["user" => $user]]]
    );

    $osiris->accounts->deleteOne(
        ['username' => $user]
    );
    $osiris->persons->deleteOne(
        ['username' => $user]
    );
    $osiris->userImages->deleteOne(
        ['user' => $user]
    );

    if (file_exists(BASEPATH . "/img/users/$user.jpg")) {
        unlink(BASEPATH . "/img/users/$user.jpg");
    }

    $_SESSION['msg'] = t('people.user_deleted');
    // redirect to user browse page
    header("Location: " . ROOTPATH . "/user/browse");
    die();
});


/**
 * Update profile picture
 */
Route::post('/crud/users/profile-picture/(.*)', function ($user) {
    include_once BASEPATH . "/php/init.php";

    if (!$Settings->hasPermission('user.image') && $user != $_SESSION['username']) {
        abortwith(403, t('people.you_don_t_have_permission_to_change_profile_picture'));
    }

    if (isset($_FILES["file"])) {
        // if ($_FILES['file']['type'] != 'image/jpeg') die('Wrong extension, only JPEG is allowed.');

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
            $_SESSION['msg'] = $errorMsg;
            $_SESSION['msg_type'] = 'error';
        } else if ($_FILES["file"]["size"] > 2000000) {
            $_SESSION['msg'] = t('error.file_too_big_max_2MB');
            $_SESSION['msg_type'] = 'error';
        } else {
            // check image settings
            if ($Settings->featureEnabled('db_pictures')) {
                $file = file_get_contents($_FILES["file"]["tmp_name"]);
                $type = pathinfo($_FILES["file"]["name"], PATHINFO_EXTENSION);
                $thumbnail = createPersonThumbnail($file);
                $image = [
                    'user' => $user,
                    'img' => new MongoDB\BSON\Binary(base64_encode($file), MongoDB\BSON\Binary::TYPE_GENERIC),
                    'ext' => $type
                ];
                if ($thumbnail !== null) {
                    $image['thumbnail'] = [
                        'version' => 1,
                        'img' => new MongoDB\BSON\Binary($thumbnail['bytes'], MongoDB\BSON\Binary::TYPE_GENERIC),
                        'mime' => $thumbnail['mime']
                    ];
                }
                // A replacement gets a new document ID, which also versions its thumbnail URL.
                $osiris->userImages->deleteOne(['user' => $user]);
                $updateResult = $osiris->userImages->insertOne($image);
            } else {
                $target_dir = BASEPATH . "/img/users";
                if (!is_writable($target_dir)) {
                    abortwith(500, "User image directory is unwritable. Please contact admin.");
                }
                $target_dir .= "/";
                $filename = "$user.jpg";
                // upload to file system
                if (move_uploaded_file($_FILES["file"]["tmp_name"], $target_dir . $filename)) {
                    $_SESSION['msg'] = t('people.profile_picture_updated');
                    $_SESSION['msg_type'] = 'success';
                    header("Location: " . ROOTPATH . "/profile/$user");
                    die;
                }
            }
            header("Location: " . ROOTPATH . "/profile/$user");
            die;
            // printMsg(lang('error.file_upload_generic'), "error");
        }
    } else if (isset($_POST['delete'])) {
        $filename = "$user.jpg";
        if ($Settings->featureEnabled('db_pictures')) {
            $osiris->userImages->deleteOne(['user' => $user]);
            $_SESSION['msg'] = t('people.profile_picture_deleted');
        } else {
            $target_dir = BASEPATH . "/img/users/";
            if (!is_writable($target_dir)) {
                abortwith(500, "User image directory is unwritable. Please contact admin.");
            } else if (!unlink($target_dir . $filename)) {
                // get error message
                $error = error_get_last();
                $_SESSION['msg'] = t('people.error_deleting_file') . " " . $error['message'];
                $_SESSION['msg_type'] = 'error';
            } else {
                $_SESSION['msg'] = t('people.profile_picture_deleted');
                $_SESSION['msg_type'] = 'success';
            }
        }
        header("Location: " . ROOTPATH . "/profile/$user");
        die();
    }
});


Route::post('/crud/users/approve', function () {
    include_once BASEPATH . "/php/init.php";
    $user = $_SESSION['username'];
    if (!isset($_POST['quarter'])) {
        echo "Quarter was not defined";
        die();
    }
    $q = $_POST['quarter'];

    $updateResult = $osiris->persons->updateOne(
        ['username' => $user],
        ['$push' => ["approved" => $q]]
    );

    $_SESSION['last_notification_check'] = 0;

    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $_SESSION['msg'] = t('people.you_approved_the_activities_for_quarter_q', replace: ['q' => $q]);
        $_SESSION['msg_type'] = 'success';
        header("Location: " . $_POST['redirect']);
        die();
    }
    echo json_encode([
        'updated' => $updateResult->getModifiedCount()
    ]);
});


Route::post('/crud/queries', function () {
    include_once BASEPATH . "/php/init.php";

    $action = $_POST['action'] ?? 'ADD';

    if (isset($_POST['id']) && $action == 'DELETE') {
        // delete query with _id
        $deleteResult = $osiris->queries->deleteOne(['_id' => DB::to_ObjectID($_POST['id'])]);
        return $deleteResult->getDeletedCount();
        die;
    }
    if ($action == 'SHARE') {
        if (isset($_POST['global'])) {
            $values = ['global' => true];
        } else if (isset($_POST['role'])) {
            $values = ['global' => false, 'role' => $_POST['role']];
        } else {
            die("no visibility given");
        }
        $updateResult = $osiris->queries->updateOne(
            ['_id' => DB::to_ObjectID($_POST['id'])],
            ['$set' => $values]
        );
        return $updateResult->getModifiedCount();
        die;
    }

    if (!isset($_POST['name'])) die("no name given");
    if (!isset($_POST['rules'])) die("no rules given");
    if (!isset($_SESSION['username'])) die("no user given");
    $updateResult = $osiris->queries->insertOne([
        'name' => $_POST['name'],
        'rules' => json_encode($_POST['rules']),
        'user' => $_SESSION['username'],
        'created' => date('Y-m-d'),
        'aggregate' => $_POST['aggregate'] ?? null,
        'aggregate_function' => $_POST['aggregate_function'] ?? 'count',
        'aggregate_value' => $_POST['aggregate_value'] ?? null,
        'columns' => $_POST['columns'] ?? null,
        'type' => $_POST['type'] ?? 'activity',
        'expert' => (($_POST['expert'] ?? 'false') == 'true'),
        'collection' => $_POST['collection'] ?? null,
    ]);
    return $updateResult->getInsertedId();
});



Route::get('/claim/?(.*)', function ($user) {
    include_once BASEPATH . "/php/init.php";

    if (empty($user)) $user = $_SESSION['username'];

    $scientist = $DB->getPerson($user);
    $name = $scientist['displayname'];

    $breadcrumb = [
        ['name' => t('common.users'), 'path' => "/user/browse"],
        ['name' => $name, 'path' => "/profile/$user"],
        ['name' => t('action.claim')]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/claim.php";
    include BASEPATH . "/footer.php";
}, 'login');


Route::post('/claim/?(.*)', function ($user) {
    include_once BASEPATH . "/php/init.php";

    if (empty($user)) $user = $_SESSION['username'];

    if (empty($_POST['activity'])) {
        $_SESSION['msg'] = t('people.no_activity_selected');
        $_SESSION['msg_type'] = 'error';
        header("Location: " . ROOTPATH . "/claim/$user");
        die;
    }

    if (empty($_POST['last']) || empty($_POST['first'])) {
        $_SESSION['msg'] = t('people.no_valid_submission');
        $_SESSION['msg_type'] = 'error';
        header("Location: " . ROOTPATH . "/claim/$user");
        die;
    }

    $last = explode(";", $_POST['last']);
    $first = explode(";", $_POST['first']);
    $activities = $_POST['activity'];

    $N = 0;
    foreach ($activities as $key) {
        $mongo_id = DB::to_ObjectID($key);
        // update specific author (by name) in activity
        $updateResult = $osiris->activities->updateOne(
            ['_id' => $mongo_id, 'authors' => ['$elemMatch' => ['user' => null, 'last' => ['$in' => $last], 'first' => ['$in' => $first]]]],
            ['$set' => [
                'authors.$.user' => $user
            ]]
        );
        $N += $updateResult->getModifiedCount();
    }

    $_SESSION['msg'] = t('people.claim_successful_you_claimed_n_activities', replace: ['N' => $N]);
    $_SESSION['msg_type'] = 'success';
    header("Location: " . ROOTPATH . "/profile/$user");
}, 'login');



Route::post('/crud/messages/mark-as-read/(.*)', function ($id) {
    include_once BASEPATH . "/php/init.php";

    $user = $_SESSION['username'];
    $updateResult = $osiris->notifications->updateOne(
        ['user' => $user],
        ['$set' => ['messages.$[elem].read' => true]],
        ['arrayFilters' => [['elem.id' => $id]]]
    );
    $updated = $updateResult->getModifiedCount();
    if ($updated > 0) {
        $_SESSION['last_notification_check'] = 0;
    }
    echo json_encode([
        'updated' => $updated,
        'success' => $updated > 0
    ]);
}, 'login');


Route::post('/crud/messages/mark-all-as-read', function () {
    include_once BASEPATH . "/php/init.php";

    $user = $_SESSION['username'];
    $updateResult = $osiris->notifications->updateOne(
        ['user' => $user],
        ['$set' => ['messages.$[].read' => true]]
    );
    $updated = $updateResult->getModifiedCount();
    if ($updated > 0) {
        $_SESSION['last_notification_check'] = 0;
    }
    echo json_encode([
        'updated' => $updated,
        'success' => $updated > 0
    ]);
}, 'login');


Route::post('/crud/messages/delete/(.*)', function ($id) {
    include_once BASEPATH . "/php/init.php";

    $user = $_SESSION['username'];
    $updateResult = $osiris->notifications->updateOne(
        ['user' => $user],
        ['$pull' => ['messages' => ['id' => $id]]]
    );
    $updated = $updateResult->getModifiedCount();
    if ($updated > 0) {
        $_SESSION['last_notification_check'] = 0;
    }
    echo json_encode([
        'updated' => $updated,
        'success' => $updated > 0
    ]);
}, 'login');

Route::post('/crud/messages/delete-all', function () {
    include_once BASEPATH . "/php/init.php";

    $user = $_SESSION['username'];
    $updateResult = $osiris->notifications->updateOne(
        ['user' => $user],
        ['$set' => ['messages' => []]]
    );
    $updated = $updateResult->getModifiedCount();
    if ($updated > 0) {
        $_SESSION['last_notification_check'] = 0;
    }
    echo json_encode([
        'updated' => $updated,
        'success' => $updated > 0
    ]);
}, 'login');

Route::post('/crud/users/set-preference', function () {
    include_once BASEPATH . "/php/init.php";

    $user = $_SESSION['username'];
    $key = $_POST['key'] ?? null;
    $value = $_POST['value'] ?? null;
    if (empty($key)) {
        abortwith(400, t('people.no_preference_key_provided'));
    }
    $allowedPreferences = [
        'activity_view' => ['new', 'legacy'],
        'resource_hub_view' => ['cards', 'image-map'],
        'home_screen' => ['home', 'resource-hub'],
    ];
    if (!isset($allowedPreferences[$key]) || !in_array($value, $allowedPreferences[$key], true)) {
        abortwith(400, t('people.invalid_preference'));
    }
    $updateResult = $osiris->persons->updateOne(
        ['username' => $user],
        ['$set' => [$key => $value]]
    );
    if (isset($_POST['redirect']) && !str_contains($_POST['redirect'], "//")) {
        $_SESSION['msg'] = t('people.preference_updated');
        $_SESSION['msg_type'] = 'success';
        header("Location: " . $_POST['redirect']);
        die;
    }
    echo json_encode([
        'updated' => $updateResult->getModifiedCount(),
        'success' => $updateResult->getModifiedCount() > 0
    ]);
});


Route::post('/crud/users/dismiss-announcement', function () {
    include_once BASEPATH . "/php/init.php";

    $user = $_SESSION['username'];
    $datetime = new DateTime();
    $updateResult = $osiris->persons->updateOne(
        ['username' => $user],
        ['$set' => ['dismissed_announcement_at' => $datetime->format('Y-m-d H:i:s')]]
    );
    echo json_encode([
        'updated' => $updateResult->getModifiedCount(),
        'success' => $updateResult->getModifiedCount() > 0
    ]);
});
