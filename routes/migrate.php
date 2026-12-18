<?php

/**
 * Routing file for the database migration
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


require_once BASEPATH . '/php/DatabaseMigration.php';

Route::get('/migration-needed', function () {
    include_once BASEPATH . "/php/init.php";
    // check if we need to run the migration
    $version = $osiris->system->findOne(['key' => 'version']);
    if (empty($version) || version_compare($version['value'], OSIRIS_VERSION, '<')) {
        // migration needed
    } else {
        $_SESSION['msg'] = 'Your OSIRIS installation is up to date.';
        header('Location: ' . ROOTPATH . '/');
    }
    include_once BASEPATH . "/header.php";

    if ($Settings->hasPermission('admin.see')) {
?>
        <div class="container text-center" style="max-width: 70rem;">
            <img src="<?= ROOTPATH ?>/img/sophie/sophie-maintenance.png" alt="Maintenance" style="width: 100%; max-width: 50rem; margin: 0 auto; display: block;">
            <h1 class="mt-0">
                <?= 'A new OSIRIS version has been found' ?>!
            </h1>
            <p>
                <?= 'OSIRIS will be updated and set up automatically. Depending on the version, this might take some time, so please make sure not to reload or close the page during the process.' ?>
            </p>
            <p class="text-muted">
                <span><?= 'Installed' ?>: <?= $version['value'] ?></span> | <b><?= 'Latest' ?>: <?= OSIRIS_VERSION ?></b>
            </p>
            <a href="<?= ROOTPATH ?>/migrate" class="btn cta large">
                <?= 'Update OSIRIS' ?>
            </a>
        </div>
    <?php
    } else {
    ?>
        <div class="container text-center">
            <img src="<?= ROOTPATH ?>/img/sophie/sophie-maintenance.png" alt="Maintenance" style="width: 100%; max-width: 50rem; margin: 0 auto; display: block;">
            <h1 class="mt-0">
                <?= 'OSIRIS is being updated' ?>...
            </h1>

            <p>
                <?= 'OSIRIS is currently being updated to the latest version. Please check back later.' ?>
            </p>

            <div class="spacer h-100"></div>
            <small class="text-muted">
                <?= 'In case you are seeing this message for a long time, please contact your administrator.' ?>
            </small>
        </div>
    <?php
    }
    include_once BASEPATH . "/footer.php";
    die;
});

Route::get('/migrate/countries', function () {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/Country.php";

    set_time_limit(6000);
    include BASEPATH . "/header.php";
    include_once BASEPATH . "/routes/migration/v1.4.2.php";
    include BASEPATH . "/footer.php";
});


Route::get('/migrate/files', function () {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/Country.php";

    set_time_limit(6000);
    include BASEPATH . "/header.php";
    include_once BASEPATH . "/routes/migration/filemigration.php";
    include BASEPATH . "/footer.php";
});

Route::get('/migrate/languages', function () {
    include_once BASEPATH . "/php/init.php";

    if (!$Settings->hasPermission('admin.see')) {
        return abortwith(403, 'You do not have permission to access the admin area.', "/", 'Go back to homepage');
    }

    set_time_limit(6000);
    include BASEPATH . "/header.php";
    include BASEPATH . "/routes/migration/languages.php";
    include BASEPATH . "/footer.php";
});

// Temporary entry point while project phases move from modules to fields.
Route::get('/migrate/project-forms', function () {
    include_once BASEPATH . "/php/init.php";

    if (!$Settings->hasPermission('admin.see')) {
        return abortwith(403, 'You do not have permission to access the admin area.', "/", 'Go back to homepage');
    }

    set_time_limit(6000);
    include BASEPATH . "/header.php";
    include BASEPATH . "/routes/migration/project-forms.php";
    include BASEPATH . "/footer.php";
});

Route::get('/migrate/activity-forms', function () {
    include_once BASEPATH . '/php/init.php';
    if (!$Settings->hasPermission('admin.see')) return abortwith(403, 'You do not have permission to access the admin area.');
    require_once BASEPATH . '/php/DatabaseMigration.php';
    include BASEPATH . '/header.php';
    include BASEPATH . '/routes/migration/activity-forms.php';
    include BASEPATH . '/footer.php';
}, 'login');

Route::get('/migrate/event-forms', function () {
    include_once BASEPATH . '/php/init.php';
    if (!$Settings->hasPermission('admin.see')) return abortwith(403, 'You do not have permission to access the admin area.');
    include BASEPATH . '/header.php';
    include BASEPATH . '/routes/migration/event-forms.php';
    include BASEPATH . '/footer.php';
}, 'login');

Route::get('/migrate/deadline-forms', function () {
    include_once BASEPATH . '/php/init.php';
    if (!$Settings->hasPermission('admin.see')) return abortwith(403, 'You do not have permission to access the admin area.');
    include BASEPATH . '/header.php';
    include BASEPATH . '/routes/migration/deadline-forms.php';
    include BASEPATH . '/footer.php';
}, 'login');

Route::get('/migrate/infrastructure-forms', function () {
    include_once BASEPATH . '/php/init.php';
    if (!$Settings->hasPermission('admin.see')) return abortwith(403, 'You do not have permission to access the admin area.');
    include BASEPATH . '/header.php';
    include BASEPATH . '/routes/migration/infrastructure-forms.php';
    include BASEPATH . '/footer.php';
}, 'login');

Route::get('/migrate/localization', function () {
    include_once BASEPATH . "/php/init.php";

    if (!$Settings->hasPermission('admin.see')) {
        return abortwith(403, 'You do not have permission to access the admin area.', "/", 'Go back to homepage');
    }

    set_time_limit(6000);
    include BASEPATH . "/header.php";
    include BASEPATH . "/routes/migration/localization.php";
    include BASEPATH . "/footer.php";
});


Route::get('/migrate/index', function () {
    include_once BASEPATH . "/php/init.php";
    set_time_limit(6000);
    include BASEPATH . "/header.php";
    include_once BASEPATH . "/routes/migration/ensureindexes.php";
    include BASEPATH . "/footer.php";
});

Route::get('/migrate/cv', function () {
    // error_reporting(E_ERROR | E_PARSE);
    set_time_limit(6000);
    include_once BASEPATH . "/php/init.php";

    include BASEPATH . "/header.php";
    include_once BASEPATH . "/php/Render.php";

    // migrate cv dates
    $users = $osiris->persons->find(['cv' => ['$exists' => true]])->toArray();
    foreach ($users as $user) {
        $cv = $user['cv'];
        if (empty($cv)) continue;
        foreach ($cv as $i => $con) {
            $con = json_encode($con);
            $con = json_decode($con, true); // convert to array if it is still an object
            if (!isset($con['from']) || (is_array($con['from']) && array_key_exists('year', $con['from']) && is_null($con['from']['year']))) {
                $con['from'] = null;
            }
            if (!is_string($con['from'] ?? null) && isset($con['from']['year'])) {
                $con['from'] = ($con['from']['year'] ?? '') . '-' . str_pad(($con['from']['month'] ?? ''), 2, '0', STR_PAD_LEFT);
            }
            if (!isset($con['to']) || (is_array($con['to']) && array_key_exists('year', $con['to']) && is_null($con['to']['year']))) {
                $con['to'] = null;
            }
            if (!is_string($con['to'] ?? null) && isset($con['to']['year'])) {
                $con['to'] = ($con['to']['year'] ?? '') . '-' . str_pad(($con['to']['month'] ?? ''), 2, '0', STR_PAD_LEFT);
            }
            $cv[$i] = $con;
        }
        $osiris->persons->updateOne(
            ['_id' => $user['_id']],
            ['$set' => ['cv' => $cv]]
        );
    }
    echo 'CV dates migrated successfully.';

    include BASEPATH . "/footer.php";
});

Route::get('/migrate/version/(.*)', function ($v) {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/Country.php";
    include_once BASEPATH . "/php/Render.php";
    if (!$Settings->hasPermission('admin.see')) {
        return abortwith(403);
    }
    set_time_limit(6000);
    include BASEPATH . "/header.php";

    echo '<div class="migration-report" id="migration-report">';

    echo "<h1>" . strtr('Migrating OSIRIS to Version <span class="version">{{osiris_version}}</span>', ['{{osiris_version}}' => OSIRIS_VERSION]) . "</h1>";
    flush();
    ob_flush();

    // check if version file exists
    if (!file_exists(BASEPATH . "/routes/migration/v$v.php")) {
        echo "<p>Migration file for version $v not found. Please check if the file <code>v$v.php</code> exists in the <code>routes/migration</code> folder.</p>";
    } else {
        include_once BASEPATH . "/routes/migration/v$v.php";
    }
    echo '</div>';
    ?>
    <div class="migration-report">
        <button type="button" class="btn" id="download-migration-report" hidden>
            <?= e('Download report (HTML)') ?>
        </button>
    </div>
    <script src="<?= ROOTPATH ?>/js/migration-report.js?v=<?= e(OSIRIS_VERSION) ?>" defer></script>
    <?php
    include BASEPATH . "/footer.php";
});

Route::get('/install', function () {
    // include_once BASEPATH . "/php/init.php";
    unset($_SESSION['username']);
    $_SESSION['logged_in'] = false;

    include BASEPATH . "/header.php";

    include_once BASEPATH . "/php/DB.php";

    // Database connection
    global $DB;
    $DB = new DB;

    global $osiris;
    $osiris = $DB->db;

    echo "<h1>Willkommen bei OSIRIS</h1>";

    // check version
    $version = $osiris->system->findOne(['key' => 'version']);
    if (!empty($version)) {
        echo "<p>Es sieht so aus, als wäre OSIRIS bereits initialisiert.</p>";
        include BASEPATH . "/footer.php";
        die;
    }

    echo "<p>Ich initialisiere die Datenbank für dich und werde erst mal die Standardeinstellungen übernehmen. Du kannst alles Weitere später anpassen.</p>";

    $json = file_get_contents(BASEPATH . "/settings.default.json");
    $settings = json_decode($json, true, 512, JSON_NUMERIC_CHECK);
    $file_name = BASEPATH . "/settings.json";
    if (file_exists($file_name)) {
        echo "<p>Ich habe bereits vorhandene Einstellungen in <code>settings.json</code> gefunden. Ich werde versuchen, diese zu übernehmen.</p>";
        $json = file_get_contents($file_name);
        $set = json_decode($json, true, 512, JSON_NUMERIC_CHECK);
        // replace existing keys with new ones
        $settings = array_merge($settings, $set);
    }

    // echo "<h3>Generelle Einstellungen</h3>";
    $osiris->adminGeneral->deleteMany([]);
    $affiliation = $settings['affiliation'];
    $osiris->adminGeneral->insertOne([
        'key' => 'affiliation',
        'value' => $affiliation
    ]);

    $osiris->adminGeneral->insertOne([
        'key' => 'startyear',
        'value' => date('Y')
    ]);
    $roles = $settings['roles']['roles'];
    $osiris->adminGeneral->insertOne([
        'key' => 'roles',
        'value' => $roles
    ]);
    echo "<p>";
    echo "Ich habe die generellen Einstellungen vorgenommen. ";


    $json = file_get_contents(BASEPATH . "/roles.json");
    $rights = json_decode($json, true, 512, JSON_NUMERIC_CHECK);

    $osiris->adminRights->deleteMany([]);
    $rights = $settings['roles']['rights'];
    foreach ($rights as $right => $perm) {
        foreach ($roles as $n => $role) {
            $r = [
                'role' => $role,
                'right' => $right,
                'value' => $perm[$n]
            ];
            $osiris->adminRights->insertOne($r);
        }
    }
    echo "Ich habe Rechte und Rollen etabliert. ";

    // echo "<h3>Aktivitäten</h3>";
    $osiris->adminCategories->deleteMany([]);
    $osiris->adminTypes->deleteMany([]);
    foreach ($settings['activities'] as $type) {
        $t = $type['id'];
        $cat = [
            "id" => $type['id'],
            "icon" => $type['icon'],
            "color" => $type['color'],
            "name" => $type['name'],
            "name_de" => $type['name_de']
        ];
        $osiris->adminCategories->insertOne($cat);
        foreach ($type['subtypes'] as $s => $subtype) {
            $subtype['parent'] = $t;
            $osiris->adminTypes->insertOne($subtype);
        }
    }

    // set up indices
    $indexNames = $osiris->adminCategories->createIndexes([
        ['key' => ['id' => 1], 'unique' => true],
    ]);
    $indexNames = $osiris->adminTypes->createIndexes([
        ['key' => ['id' => 1], 'unique' => true],
    ]);

    echo "Ich habe die Standard-Aktivitäten hinzugefügt. ";


    // echo "<h3>Organisationseinheiten</h3>";
    $osiris->groups->deleteMany([]);

    // add institute as root level
    $dept = [
        'id' => $affiliation['id'] ?? 'INSTITUTE',
        'color' => '#000000',
        'name' => $affiliation['name'],
        'parent' => null,
        'level' => 0,
        'unit' => 'Institute',
    ];
    $osiris->groups->insertOne($dept);
    echo "Ich habe die Organisationseinheiten initialisiert, indem ich eine übergeordnete Einheit hinzugefügt habe. 
        Bitte bearbeite diese und füge weitere Einheiten hinzu. ";


    $json = file_get_contents(BASEPATH . "/achievements.json");
    $achievements = json_decode($json, true, 512, JSON_NUMERIC_CHECK);

    $osiris->achievements->deleteMany([]);
    $osiris->achievements->insertMany($achievements);
    $osiris->achievements->createIndexes([
        ['key' => ['id' => 1], 'unique' => true],
    ]);
    echo "Zu guter Letzt habe ich die Achievements initialisiert. ";

    echo "</p>";

    // make sure to create an index
    $osiris->activities->createIndex(['rendered.plain' => 'text']);

    require_once BASEPATH . "/setup/defaults.php";
    setupDefaults($osiris);

    // New installations store profile pictures in MongoDB; preserve explicit choices.
    $osiris->adminFeatures->updateOne(
        ['feature' => 'db_pictures'],
        ['$setOnInsert' => ['enabled' => true]],
        ['upsert' => true]
    );

    require_once BASEPATH . '/php/DatabaseMigration.php';
    include BASEPATH . '/routes/migration/activity-forms.php';

    // last step: write Version number to database
    $osiris->system->deleteMany(['key' => 'version']);
    $osiris->system->insertOne(
        ['key' => 'version', 'value' => OSIRIS_VERSION]
    );

    echo "<h3>Fertig</h3>";
    echo "<p>
        Ich habe alle Einstellungen gespeichert und OSIRIS erfolgreich initialisiert.
        Am besten gehst du als nächstes zum <a href='" . ROOTPATH . "/admin/general'>Admin-Dashboard</a> und nimmst dort die wichtigsten Einstellungen vor.
    </p>";

    if (strtoupper(USER_MANAGEMENT) == 'AUTH') {
        echo '<b style="color:#e95709;">Wichtig:</b> Wie ich sehe benutzt du das Auth-Addon für die Nutzer-Verwaltung. Wenn du deinen Account anlegst, achte bitte darauf, dass der Nutzername mit dem vorkonfigurierten Admin-Namen (in <code>CONFIG.php</code>)  exakt übereinstimmt. Nur der vorkonfigurierte Admin kann die Ersteinstellung übernehmen und weiteren Personen diese Rolle übertragen.';
    }

    include BASEPATH . "/footer.php";
});

Route::get('/migrate', function () {
    set_time_limit(6000);
    // show all errors for debugging
    error_reporting(E_ALL);

    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/Render.php";

    include BASEPATH . "/header.php";


    // check if user is logged in and has admin rights
    if (!$Settings->hasPermission('admin.see')) {
        echo "<p class='alert danger'>" . 'You do not have permission to access this page.' . "</p>";
        include BASEPATH . "/footer.php";
        die;
    }

    runDatabaseMigration();
    ?>
    <div class="migration-report">
        <button type="button" class="btn" id="download-migration-report" hidden>
            <?= e('Download report (HTML)') ?>
        </button>
    </div>
    <script src="<?= ROOTPATH ?>/js/migration-report.js?v=<?= e(OSIRIS_VERSION) ?>" defer></script>
    <?php
    include BASEPATH . "/footer.php";
});


Route::post('/migrate/custom-fields-to-topics', function () {
    include_once BASEPATH . "/php/init.php";

    /**
     * 1. The selected custom field is used to create new research areas on this basis. Don\'t worry, you can still edit them later.
     * 2. All activities for which the custom field was completed are assigned to the respective research areas.
     * 3. The custom field is then deleted, i.e. the field itself, the assignment to forms and the values set for the activities are removed.
     */
    include BASEPATH . "/header.php";
    if (!isset($_POST['field'])) die('No field selected.');
    $field = $_POST['field'];

    // 1. 
    $fieldArr = $osiris->adminFields->findOne(['id' => $field]);
    if (empty($fieldArr) || empty($fieldArr['values'])) die('Field not found.');
    $values = $fieldArr['values'];

    $topics = [];
    foreach ($values as $value) {
        if ($value instanceof \MongoDB\BSON\Document) {
            $value = DB::doc2Arr($value);
        }
        // dump type of value
        if (is_array($value) || is_object($value)) {
            $de = $value[1] ?? $value[0];
            $en = $value[0];
        } else {
            $en = $value;
            $de = $value;
        }
        // add topic
        // generate random soft color
        $color = '#' . str_pad(dechex(mt_rand(0, 0xFFFFFF)), 6, '0', STR_PAD_LEFT);
        $id = str_replace(' ', '-', strtolower($en));

        $topic = [
            "id" => $id,
            "color" => $color,
            "name" => $en,
            "subtitle" => null,
            "name_de" => $de,
            "subtitle_de" => null,
            "description" => null,
            "description_de" => null,
            "created" => date('Y-m-d'),
            "created_by" => $_SESSION['username'],
        ];
        $osiris->topics->insertOne($topic);

        $topics[$en] = $id;
    }
    echo count($topics) . " topics created. Colors have been chosen randomly, you can edit them later if you have the permission to do so. <br>";

    // 2. All activities for which the custom field was completed are assigned to the respective research areas.
    $docs = $osiris->activities->find([$field => ['$exists' => true]], ['project' => [$field => 1]])->toArray();
    foreach ($docs as $doc) {
        $id = $doc['_id'];
        $value = $doc[$field];

        if (!array_key_exists($value, $topics)) {
            echo "Topic not found: $value <br>";
            continue;
        }
        $topic = $topics[$value];
        // dump($topic, true);
        $osiris->activities->updateOne(
            ['_id' => $id],
            ['$set' => ['topics' => [$topic]]]
        );
    }
    echo count($docs) . " activities has been assigned to topics. <br>";

    // 3. The custom field is then deleted, i.e. the field itself, the assignment to forms and the values set for the activities are removed.
    $osiris->adminFields->deleteOne(['id' => $field]);
    echo "The Custom Field was deleted. <br>";

    $res = $osiris->adminTypes->updateMany(
        ['fields' => ['$elemMatch' => ['id' => $field, 'type' => 'custom']]],
        ['$pull' => ['fields' => ['id' => $field, 'type' => 'custom']]]
    );
    $N = $res->getModifiedCount();
    echo "The field has been removed from $N activity forms. <br>";

    $res = $osiris->activities->updateMany(
        [$field => ['$exists' => true]],
        ['$unset' => [$field => '']]
    );
    echo "The field has been removed from " . $res->getModifiedCount() . " activities. <br>";

    include BASEPATH . "/footer.php";
});

Route::get('/migrate/funding-organizations', function () {
    include_once BASEPATH . '/php/init.php';
    if (!$Settings->hasPermission('admin.see')) return abortwith(403, t('error.admin_no_permission'), '/');
    include BASEPATH . '/header.php';
    include BASEPATH . '/routes/migration/funding-organizations.php';
    include BASEPATH . '/footer.php';
}, 'login');
