<?php

/**
 * Routing file for all static contents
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


// Compatibility for bookmarks to the retired built-in documentation.
// Use a temporary redirect because the destination depends on the user's language.
Route::get('/docs(?:/.*)?', function () {
    include_once BASEPATH . "/php/init.php";
    header('Location: ' . wikiUrl(), true, 302);
    exit;
});

Route::get('/impress', function () {
    include_once BASEPATH . "/php/init.php";
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/impressum.php";
    include BASEPATH . "/footer.php";
});

Route::get('/privacy', function () {
    include_once BASEPATH . "/php/init.php";
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/privacy.php";
    include BASEPATH . "/footer.php";
});

Route::get('/new-stuff', function () {
    include_once BASEPATH . "/php/init.php";
    include_once BASEPATH . "/php/MyParsedown.php";

    // update users last version if necessary
    if (isset($USER) && !empty($USER)) {
        if (!isset($USER['lastversion']) || $USER['lastversion'] !== OSIRIS_VERSION) {
            $updateResult = $osiris->persons->updateOne(
                ['username' => $_SESSION['username']],
                ['$set' => ['lastversion' => OSIRIS_VERSION]]
            );
            // reset last notification check
            $_SESSION['last_notification_check'] = 0;
        }
    }

    $breadcrumb = [
        ['name' => t('common.news')]
    ];

    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/news.php";
    include BASEPATH . "/footer.php";
});


Route::get('/license', function () {

    $breadcrumb = [
        ['name' => t('common.license')]
    ];

    include_once BASEPATH . "/php/init.php";
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/license.html";
    include BASEPATH . "/footer.php";
});


Route::get('/accessibility', function () {

    $breadcrumb = [
        ['name' => t('common.accessibility')]
    ];

    include_once BASEPATH . "/php/init.php";
    include BASEPATH . "/header.php";
    include BASEPATH . "/pages/accessibility.php";
    include BASEPATH . "/footer.php";
});


// Person-list thumbnails are separate from full-size profile and export images.
Route::get('/image/person-list/(.*)', function ($user) {
    global $osiris, $Settings;
    include_once BASEPATH . "/php/init.php";
    // Image requests must not serialize behind the same PHP session lock.
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $user = urldecode($user);
    if ($user === '' || basename($user) !== $user || str_contains($user, '\\')) {
        http_response_code(404);
        return;
    }

    $image = null;
    $file = null;
    if ($Settings->featureEnabled('db_pictures')) {
        $image = $osiris->userImages->findOne(
            ['user' => $user], ['projection' => ['_id' => 1, 'ext' => 1, 'thumbnail' => 1]]
        );
        $version = empty($image) ? null : (string) $image['_id'];
    } else {
        $file = BASEPATH . '/img/users/' . $user . '.jpg';
        $version = is_file($file) ? filemtime($file) . '-' . filesize($file) : null;
    }

    // Cache only versioned list images; a changed upload gets a new URL.
    $etag = '"person-list-v1-' . ($version ?? 'none') . '"';
    header_remove('Pragma');
    header_remove('Expires');
    header('Cache-Control: private, ' . ($version !== null && ($_GET['v'] ?? null) === $version ? 'max-age=86400' : 'no-cache'));
    header('ETag: ' . $etag);
    if (in_array($etag, array_map('trim', explode(',', $_SERVER['HTTP_IF_NONE_MATCH'] ?? '')), true)) {
        http_response_code(304);
        return;
    }

    if ($version === null) {
        $bytes = file_get_contents(BASEPATH . '/img/no-photo.png');
        $mime = 'image/png';
    } elseif ($image !== null) {
        if (($image['thumbnail']['version'] ?? null) === 1
            && isset($image['thumbnail']['img'], $image['thumbnail']['mime'])) {
            $bytes = $image['thumbnail']['img']->getData();
            $mime = $image['thumbnail']['mime'];
        } else {
            // Backfill existing documents only when their preview is actually requested.
            $original = $osiris->userImages->findOne(['_id' => $image['_id']], ['projection' => ['img' => 1]]);
            if (empty($original)) {
                header('Cache-Control: private, no-store');
                http_response_code(404);
                return;
            }
            $bytes = base64_decode($original['img']->getData());
            $mime = $image['ext'] === 'svg' ? 'image/svg+xml' : 'image/' . $image['ext'];
            $thumbnail = createPersonThumbnail($bytes);
            if ($thumbnail !== null) {
                // Matching the original ID prevents backfill from modifying a newer upload.
                $osiris->userImages->updateOne(['_id' => $image['_id']], ['$set' => ['thumbnail' => [
                    'version' => 1,
                    'img' => new MongoDB\BSON\Binary($thumbnail['bytes'], MongoDB\BSON\Binary::TYPE_GENERIC),
                    'mime' => $thumbnail['mime']
                ]]]);
                $bytes = $thumbnail['bytes'];
                $mime = $thumbnail['mime'];
            }
        }
    } else {
        $bytes = file_get_contents($file);
        $mime = 'image/jpeg';
        $thumbnail = createPersonThumbnail($bytes);
        if ($thumbnail !== null) {
            $bytes = $thumbnail['bytes'];
            $mime = $thumbnail['mime'];
        }
    }
    header('Content-Type: ' . $mime);
    echo $bytes;
}, 'login');

Route::get('/image/(.*)', function ($user) {
    include_once BASEPATH . "/php/init.php";
    $user = urldecode($user);
    $img = $osiris->userImages->findOne(['user' => $user]);
    if (empty($img)) {
        $img = file_get_contents(BASEPATH . "/img/no-photo.png");
        $type = 'image/png';
    } else {
        $type = $img['ext'];
        if ($img['ext'] == 'svg') {
            $type = 'image/svg+xml';
        } else {
            $type = 'image/' . $img['ext'];
        }
        $img = $img['img']->getData();
        //if image is base64 encoded
        // if (str_starts_with($img, '/')) {
        //     $img = explode(',', $img)[1];
        // }

        $img = base64_decode($img);
    }
    header('Content-Type: ' . $type);
    echo $img;
    die;
});