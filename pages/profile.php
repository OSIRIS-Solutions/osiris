<?php
require_once BASEPATH . '/php/RichText.php';

/**
 * Page to see scientists profile
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * 
 * @link        /profile/<username>
 *
 * @package     OSIRIS
 * @since       1.0.0
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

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

if (!isset($scientist['is_active'])) {
    $scientist['is_active'] = true; // default value if not set
    // update in database because it leads to problems in the frontend otherwise
    $osiris->persons->updateOne(['username' => $user], ['$set' => ['is_active' => true]]);
}
include BASEPATH . '/pages/profile-affiliations-data.php';
$full_spectrum = $_GET['fullspectrum'] ?? false;
?>


<!-- all necessary javascript -->
<script src="<?= ROOTPATH ?>/js/chart.min.js"></script>
<script src="<?= ROOTPATH ?>/js/chartjs-plugin-datalabels.min.js"></script>
<script src="<?= ROOTPATH ?>/js/d3.v4.min.js"></script>
<script src="<?= ROOTPATH ?>/js/popover.js"></script>
<script src="<?= ROOTPATH ?>/js/d3-chords.js?v=<?= OSIRIS_BUILD ?>"></script>
<script src="<?= ROOTPATH ?>/js/d3.layout.cloud.js"></script>

<!-- all variables for this page -->
<script>
    const CURRENT_USER = '<?= $user ?>';
    // const HIGHTLIGHTS = <?= je($scientist['highlighted'] ?? []) ?>;
</script>
<script src="<?= ROOTPATH ?>/js/profile.js?v=<?= OSIRIS_BUILD ?>"></script>


<link rel="stylesheet" href="<?= ROOTPATH ?>/css/achievements.css?v=<?= OSIRIS_BUILD ?>">

<style>
    .box.h-full {
        height: calc(100% - 2rem) !important;
    }

    .expertise {
        border-radius: var(--border-radius);
        background-color: white;
        border: var(--border-width) solid #afafaf;
        display: inline-block;
        padding: .2rem .8rem;
        box-shadow: var(--box-shadow);
        margin-right: .5rem;
    }

    .user-role {
        border-radius: var(--border-radius);
        background-color: white;
        border: var(--border-width) solid #afafaf;
        display: inline-block;
        padding: .2rem .8rem;
        box-shadow: var(--box-shadow);
        margin-right: .5rem;
        font-family: 'Consolas', 'Courier New', Courier, monospace;
        font-weight: 500;
    }
</style>

<?php


$Q = CURRENTQUARTER - 1;
$Y = CURRENTYEAR;
if ($Q < 1) {
    $Q = 4;
    $Y -= 1;
}
$lastquarter = $Y . "Q" . $Q;

$isOwnProfile = $user == $_SESSION['username'];
$isPreview = !empty($_GET['preview']);
// Hide the owner view in preview; keep the signed-in user's permissions.
$currentuser = $isOwnProfile && !$isPreview;
if ($isPreview) {
?>
    <div class="text-center font-weight-bold d-block">
        <a class="btn danger" href="<?= ROOTPATH ?>/profile/<?= (string) $scientist['_id'] ?>"><i class="ph ph-eye-slash"></i> <?= t('people.end-preview') ?></a>
    </div>
<?php
}

// Check for new achievements

if ($Settings->featureEnabled('achievements')) {
    $Achievement = new Achievement($osiris);
    $Achievement->initUser($user);
    $Achievement->checkAchievements();
    $user_ac = $Achievement->userac;
    $show_achievements =  !empty($user_ac) && !($scientist['hide_achievements'] ?? false);
} else {
    $show_achievements = false;
}


// $showcoins = (!($scientist['hide_coins'] ?? true));
if (!$Settings->featureEnabled('coins')) {
    $showcoins = false;
} else {
    $showcoins = ($scientist['show_coins'] ?? 'no');
    if ($showcoins == 'all') {
        $showcoins = true;
    } elseif ($showcoins == 'myself' && $currentuser) {
        $showcoins = true;
    } else {
        $showcoins = false;
    }
}

if ($showcoins) {
    if (!isset($_SESSION['profile_coins'][$user])) {
        include_once BASEPATH . "/php/Coins.php";
        $Coins = new Coins();
        $coins = $Coins->getCoins($user);
        $_SESSION['profile_coins'][$user] = $coins;
    } else {
        $coins = $_SESSION['profile_coins'][$user];
    }
}


?>

<?php if ($showcoins) { ?>
    <div class="modal modal-lg" id="coins" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content w-600 mw-full">
                <a href="#close-modal" class="btn float-right" role="button" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </a>
                <?php
                include BASEPATH . "/components/what-are-coins.php";
                ?>
            </div>
        </div>
    </div>
<?php } ?>

<?php


if ($currentuser || $Settings->hasPermission('user.image')) { ?>
    <!-- Modal for updating the profile picture -->
    <div class="modal modal-lg" id="change-picture" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content w-600 mw-full">
                <a href="#close-modal" class="btn float-right" role="button" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </a>

                <h2 class="title">
                    <?= t('people.change_profile_picture') ?>
                </h2>

                <form action="<?= ROOTPATH ?>/crud/users/profile-picture/<?= $user ?>" method="post" enctype="multipart/form-data">
                    <input type="hidden" class="hidden" name="redirect" value="<?= $_SERVER['REDIRECT_URL'] ?? $_SERVER['REQUEST_URI'] ?>">
                    <div class="custom-file mb-20" id="file-input-div">
                        <input type="file" id="profile-input" name="file" data-default-value="<?= t('common.no_file_chosen') ?>">
                        <label for="profile-input"><?= t('people.upload_new_profile_image') ?></label>
                        <br><small class="text-danger">Max. 2 MB.</small>
                    </div>

                    <p>
                        <?= t('people.please_note_that_your_profile_picture_will_be_visible_to_all_users_of_osiri') ?>
                    </p>
                    <script>
                        var uploadField = document.getElementById("profile-input");

                        uploadField.onchange = function() {
                            if (this.files[0].size > 2097152) {
                                toastError(<?= je(t('common.file_is_too_large_max_2mb_is_supported')) ?>);
                                this.value = "";
                            };
                        };
                    </script>
                    <button class="btn secondary">
                        <i class="ph ph-upload"></i>
                        Upload
                    </button>
                </form>

                <?php if (true) { ?>
                    <hr>
                    <form action="<?= ROOTPATH ?>/crud/users/profile-picture/<?= $user ?>" method="post">
                        <input type="hidden" name="delete" value="true">
                        <button class="btn danger">
                            <i class="ph ph-trash"></i>
                            <?= t('common.delete_current_picture') ?>
                        </button>
                    </form>
                <?php } ?>
            </div>
        </div>
    </div>
<?php } ?>



<div class="row align-items-center my-0">
    <div class="col flex-grow-0">
        <div class="position-relative">
            <?= $Settings->printProfilePicture($user, 'profile-img') ?>
            <?php if ($currentuser && $Settings->hasPermission('user.image-own') || $Settings->hasPermission('user.image')) { ?>
                <a href="#change-picture" class="position-absolute p-10 bottom-0 right-0 text-white"><i class="ph ph-edit"></i></a>
            <?php } ?>
        </div>
    </div>
    <div class="col ml-20">
        <div class="text-muted"><?= $scientist['academic_title'] ?? '' ?></div>
        <h1 class="mt-0"><?= $name ?></h1>
        <h5 class="subtitle">
            <?= e(localized($scientist['position'] ?? '')) ?>
            <?php if ($scientist['hide'] ?? false) { ?>
                <small class="badge danger" data-toggle="tooltip" data-title="<?= t('people.this_person_does_not_wish_to_be_found_in_portfolio') ?>">
                    <i class="ph ph-globe-x m-0"></i>
                </small>
            <?php } ?>
        </h5>

        <?php if (!empty($scientist['is_functional'])) { ?>
            <span class="badge signal" data-toggle="tooltip" data-title="<?= e(t('people.functional_account_profile')) ?>">
                <i class="ph ph-gear" aria-hidden="true"></i>
                <?= t('people.functional_account') ?>
            </span>
        <?php } ?>

        <?php if (!($scientist['is_active'] ?? true)) { ?>
            <span class="text-danger badge">
                <?= t('people.former_employee') ?>
                <?php if (isset($scientist['inactivated'])) { ?>
                    <small>
                        <?= t('people.since') ?>
                        <?= date('d.m.Y', strtotime($scientist['inactivated'])) ?>
                    </small>
                <?php } ?>

            </span>
        <?php } ?>

        <!-- <span class="badge">Last login: <?= $scientist['lastlogin'] ?? 'Never' ?></span> -->
        <?php
        // show current guest state
        if ($Settings->featureEnabled('guests')) {
            $guestState = $osiris->guests->findOne(['username' => $user]);
            if (!empty($guestState)) { ?>
                <span class="badge">
                    <?= t('people.guest') ?>
                    <?= fromToDate($guestState['start'], $guestState['end'] ?? null) ?>
                </span>
            <?php }
        }
        if ($scientist['is_guest'] ?? false) { ?>
            <span class="badge signal">
                <?= t('people.guest_account') ?>
            </span>
        <?php }
        ?>

        <?php if ($active('topics')) {
            echo $Settings->printTopics($scientist['topics'] ?? [], 'mt-10');
        } ?>


    </div>

    <div id="units">
        <h5 class="mt-0">
            <?= t('people.organisational_unit_s') ?>

            <?php if ($currentuser || $Settings->hasPermission('user.edit')) { ?>
                <a href="<?= ROOTPATH ?>/user/units/<?= $user ?>" class="font-size-14 ml-5">
                    <i class="ph ph-edit"></i>
                </a>
            <?php } ?>
        </h5>
        <?php
        $unit_ids = DB::doc2Arr($scientist['current_units'] ?? []);
        ?>
        <table class="table unit-table">
            <tbody>
                <?php
                if (!empty($unit_ids)) {
                    $hierarchy = $Groups->getPersonHierarchyTree($unit_ids);
                    $tree = $Groups->readableHierarchy($hierarchy);

                    foreach ($tree as $row) {
                        $selected = in_array($row['id'], $unit_ids);
                        $dept = $Groups->getGroup($row['id']);
                        $head = (in_array($user, $dept['head'] ?? []));
                        if ($selected) { ?>
                            <tr>
                                <td class="indent-<?= $row['indent'] ?>">
                                    <a href="<?= ROOTPATH ?>/groups/view/<?= $row['id'] ?>">
                                        <?= lang($row['name_en'], $row['name_de'] ?? null) ?>
                                    </a>
                                    <?php if ($head) { ?>
                                        <span data-toggle="tooltip" data-title="<?= t('people.the_person_is_leading_this_unit') ?>">
                                            <i class="ph ph-flag-banner text-signal"></i>
                                        </span>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } else { ?>
                            <tr>
                                <td class="text-muted indent-<?= $row['indent'] ?>">
                                    <?= lang($row['name_en'], $row['name_de'] ?? null) ?>
                                </td>
                            </tr>
                    <?php }
                    }
                } else { ?>
                    <tr>
                        <td>
                            <?= t('people.no_organisational_unit_selected') ?>
                        </td>
                    </tr>
                <?php }
                ?>
            </tbody>
        </table>
    </div>

</div>


<div class="achievements d-flex align-baseline">
    <style>
        .achievement-widget-small img {
            height: 2.8rem;
        }
    </style>

    <?php if ($showcoins) { ?>
        <p class="lead m-0">
            <i class="ph ph-lg ph-coin text-signal"></i>
            <b id="lom-points"><?= $coins ?></b>
            Coins
            <a href='#coins' class="text-muted">
                <i class="ph ph-question text-muted"></i>
            </a>

            <?php
            if ($show_achievements) {
                $Achievement->widget('small ml-20');
            } ?>
        </p>
    <?php } ?>
</div>


<?php if ($currentuser) {

    if (isset($scientist['new']) && defined('USER_MANAGEMENT') && USER_MANAGEMENT == 'AUTH' && $scientist['username'] == ($_SESSION['realuser'] ?? $_SESSION['username'])) { ?>
        <!-- print message to change password -->
        <div class="alert danger mt-10">
            <a class="link text-danger" href='<?= ROOTPATH ?>/user/edit/<?= $scientist['_id'] ?>#section-account'>
                <?= t('people.you_have_not_yet_set_a_password_please_change_your_password_now') ?>
            </a>
        </div>
    <?php  } ?>


    <?php if ($Settings->featureEnabled('quarterly-reporting', true) && isset($notifications['approval'])) {
    ?>
        <div class="box padded success">
            <div class="d-flex align-items-center">
                <div class="flex-grow-1">
                    <b>
                        <?= t('common.you_can_now_approve_the_past_quarter') ?>
                    </b>
                    <p class="text-muted my-5 font-size-12">
                        <?= t('common.to_complete_the_quarterly_review_please_confirm_that_all_activities_from_th') ?>
                    </p>
                    <a class="btn success filled" href="<?= ROOTPATH ?>/my-year/<?= $_SESSION['username'] ?>?quarter=<?= $quarter ?>">
                        <?= t('common.review_approve') ?>
                    </a>
                </div>

                <img src="<?= ROOTPATH ?>/img/sophie/sophie-checklist.png" class="w-100">
            </div>
        </div>
    <?php } ?>

    <div class="btn-toolbar">

        <div class="btn-group btn-group-lg">
            <a href="<?= ROOTPATH ?>/my-activities" class="btn primary outline" data-toggle="tooltip" data-title="<?= t('common.my_activities') ?>">
                <i class="ph-duotone ph-folder-user ph-fw"></i>
            </a>
            <a class="btn primary outline" href="<?= ROOTPATH ?>/my-year/<?= $user ?>" data-toggle="tooltip" data-title="<?= t('common.my_year') ?>">
                <i class="ph-duotone ph-calendar ph-fw"></i>
            </a>

        </div>
        <div class="btn-group btn-group-lg">
            <?php if ($show_achievements) { ?>
                <a class="btn primary outline" href="<?= ROOTPATH ?>/achievements" data-toggle="tooltip" data-title="<?= t('people.my_achievements') ?>">
                    <i class="ph-duotone ph-trophy ph-fw"></i>
                </a>
            <?php } ?>
        </div>

        <div class="btn-group btn-group-lg">
            <a class="btn primary outline" href="<?= ROOTPATH ?>/user/edit/<?= $scientist['_id'] ?>" data-toggle="tooltip" data-title="<?= t('people.edit_user_profile') ?>">
                <i class="ph-duotone ph-note-pencil ph-fw"></i>
                <!-- <?= t('people.edit_user_profile') ?> -->
            </a>
            <a href="<?= ROOTPATH ?>/claim" class="btn primary outline" data-toggle="tooltip" data-title="<?= t('common.claim_activities') ?>">
                <i class="ph-duotone ph-hand ph-fw"></i>
                <!-- <?= t('common.claim_activities') ?> -->
            </a>
        </div>

        <form action="<?= ROOTPATH ?>/download" method="post">
            <input type="hidden" name="filter[user]" value="<?= $user ?>">
            <input type="hidden" name="highlight" value="user">
            <input type="hidden" name="format" value="word">
            <input type="hidden" name="type" value="cv">

            <button class="btn primary outline large mr-10" data-toggle="tooltip" data-title="<?= t('people.export_cv') ?>">
                <i class="ph-duotone ph-identification-card text-primary ph-fw"></i>
            </button>
        </form>

        <?php
        // Import buttons for ORCID, Google Scholar and OpenAlex
        // Temporarily disabled: Google returns a session verification page instead of publication data.
        // $googlescholar = $Settings->featureEnabled('googlescholar', true) && !empty($USER['google_scholar'] ?? null);
        $googlescholar = false;
        // $openalex = $Settings->featureEnabled('openalex', true);
        $openalex = false; // currently not suppoted here
        $orcid = $Settings->featureEnabled('orcid')  && ($scientist['orcid_validated'] ?? false);
        if ($googlescholar || $openalex || $orcid) { ?>
            <div class="btn-group btn-group-lg">
                <?php if ($orcid) { ?>
                    <a class="btn primary outline d-flex align-items-center" href="<?= ROOTPATH ?>/orcid/import" data-toggle="tooltip" data-title="<?= t('common.import_from_orcid') ?>">
                        <img src="<?= ROOTPATH ?>/img/orcid.svg" alt="ORCID iD" width="24" height="24">
                    </a>
                <?php } ?>
                <?php if ($openalex) { ?>
                    <a class="btn primary outline" href="<?= ROOTPATH ?>/openalex/<?= $user ?>" data-toggle="tooltip" data-title="<?= t('common.import_from_openalex') ?>">
                        <i class="ph-duotone ph-globe-hemisphere-west ph-fw"></i>
                    </a>
                <?php } ?>
                <?php if ($googlescholar) { ?>
                    <form action="<?= ROOTPATH ?>/import/googlescholar/<?= $scientist['google_scholar'] ?>" method="get">
                        <button type="submit" class="btn primary outline d-flex align-items-center large" data-toggle="tooltip" data-title="<?= t('common.import_from_google_scholar') ?>" style="<?= (($openalex || $orcid) ? 'border-top-left-radius: 0;border-bottom-left-radius: 0;' : '') ?>height:4rem;">
                            <img src="<?= ROOTPATH ?>/img/google-scholar.svg" alt="Google Scholar" width="24" height="24">
                        </button>
                    </form>
                <?php } ?>
            </div>
        <?php } ?>


        <div class="dropdown with-arrow">
            <button class="btn large square text-primary border-primary" data-toggle="dropdown" type="button" id="user-options" aria-haspopup="true" aria-expanded="false" title="<?= t('people.more_options') ?>">
                <i class="ph ph-dots-three-vertical ph-fw text-primary" aria-hidden="true"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-center" aria-labelledby="user-options">
                <a class="item" href="<?= ROOTPATH ?>/profile/<?= (string) $scientist['_id'] ?>?preview=1">
                    <i class="ph ph-eye ph-fw"></i>
                    <?= t('people.preview-other-user') ?>
                </a>

                <?php if ($Settings->featureEnabled('portal')) { ?>
                    <a class="item" href="<?= ROOTPATH ?>/preview/person/<?= $scientist['_id'] ?>">
                        <i class="ph ph-globe ph-fw"></i>
                        <?= t('people.preview-portfolio') ?>
                    </a>
                <?php } ?>
            </div>
        </div>
    </div>


    <?php
    if ($show_achievements) {
        $new = $Achievement->new;

        if (!empty($new)) {
            $notification = true;
            echo '<div class="mt-20">';
            echo '<h5 class="title font-size-16">' . t('common.congratulation_you_achieved_something_new') . '</h5>';
            foreach ($new as $i => $n) {
                $Achievement->snack($n);
            }
            $Achievement->save();
            echo '</div>';
        }
    }
    ?>

<?php } else { ?>
    <div class="btn-toolbar">

        <!-- Contact button -->
        <?php
        $contactMethods = $Settings->featureEnabled('contact-button') && ($scientist['contact-button'] ?? true)
            ? getProfileContactMethods($scientist, DB::doc2Arr($Settings->get('contact-button', []))) : [];
        if ($contactMethods) {
            $preferredContact = $scientist['contact-button-type'] ?? 'mail';
            if (!isset($contactMethods[$preferredContact])) $preferredContact = array_key_first($contactMethods);
            $contactLabels = ['mail' => 'E-Mail', 'slack' => 'Slack', 'teams' => 'Teams', 'matrix' => 'Matrix'];
        ?>
            <div class="dropdown with-arrow btn-group btn-group-lg d-inline-flex">
                <a class="btn secondary outline d-flex align-items-center gap-5" href="<?= e($contactMethods[$preferredContact]) ?>" target="_blank" rel="noopener noreferrer" data-toggle="tooltip" data-title="<?= e(t('people.contact_via') . $contactLabels[$preferredContact]) ?>">
                    <i class="ph <?= socialLogo($preferredContact) ?>" aria-hidden="true"></i>
                    <b class="font-size-14"><?= t('people.contact') ?> <?= $scientist['first'] ?? t('people.now') ?></b>
                </a>
                <?php if (count($contactMethods) > 1) { ?>
                    <button class="btn secondary outline px-10" type="button" id="contact-methods" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="<?= t('people.other_contact_methods') ?>">
                        <i class="ph ph-caret-down" aria-hidden="true"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="contact-methods">
                        <?php foreach ($contactMethods as $type => $contactURL) {
                            if ($type === $preferredContact) continue; ?>
                            <a class="item" href="<?= e($contactURL) ?>" target="_blank" rel="noopener noreferrer">
                                <i class="ph <?= socialLogo($type) ?>" aria-hidden="true"></i>
                                <?= e($contactLabels[$type]) ?>
                            </a>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>

        <div class="btn-group btn-group-lg">
            <a class="btn primary outline" href="<?= ROOTPATH ?>/my-year/<?= $user ?>" data-toggle="tooltip" data-title="<?= t('people.the_year_of') . $scientist['first'] ?> ">
                <i class="ph ph-calendar ph-fw"></i>
            </a>
            <a href="<?= ROOTPATH ?>/my-activities?user=<?= $user ?>" class="btn primary outline" data-toggle="tooltip" data-title="<?= t('people.all_activities_of') . $scientist['first'] ?>">
                <i class="ph ph-folder-user ph-fw"></i>
            </a>
            <?php if ($show_achievements) { ?>
                <a class="btn primary outline" href="<?= ROOTPATH ?>/achievements/<?= $user ?>" data-toggle="tooltip" data-title="<?= t('people.achievements_of') . $scientist['first'] ?>">
                    <i class="ph ph-trophy ph-fw"></i>
                </a>
            <?php } ?>
            <?php if ($Settings->featureEnabled('portal')) { ?>
                <a class="btn primary outline" href="<?= ROOTPATH ?>/preview/person/<?= $scientist['_id'] ?>" data-toggle="tooltip" data-title="<?= t('common.preview') ?>">
                    <i class="ph ph-eye ph-fw"></i>
                </a>
            <?php } ?>
        </div>

        <?php if ($Settings->hasPermission('user.edit')) { ?>
            <a class="btn large text-primary border-primary" href="<?= ROOTPATH ?>/user/edit/<?= $scientist['_id'] ?>" data-toggle="tooltip" data-title="<?= t('people.edit_user_profile') ?>">
                <i class="ph ph-edit ph-fw"></i>
            </a>
        <?php } ?>

        <?php
        $is_admin = $Settings->hasPermission('user.inactive') || $Settings->hasPermission('user.delete') || $Settings->hasPermission('user.password-reset');
        if ($is_admin) {
        ?>
            <div class="dropdown with-arrow">
                <button class="btn large square text-primary border-primary" data-toggle="dropdown" type="button" id="user-options" aria-haspopup="true" aria-expanded="false" title="<?= t('people.more_options') ?>">
                    <i class="ph ph-dots-three-vertical ph-fw text-primary" aria-hidden="true"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-center" aria-labelledby="user-options">
                    <?php if ($currentuser || $Settings->hasPermission('user.edit')) { ?>
                        <a href="<?= ROOTPATH ?>/user/units/<?= $user ?>" class="item">
                            <i class="ph ph-users-three ph-fw text-primary"></i>
                            <?= t('people.edit_org_units') ?>
                        </a>
                    <?php } ?>
                    <?php if (strtoupper(USER_MANAGEMENT) == 'AUTH' && $Settings->hasPermission('user.password-reset')) { ?>
                        <a class="item" href="<?= ROOTPATH ?>/user/password-reset/<?= $scientist['_id'] ?>">
                            <i class="ph ph-key ph-fw text-primary"></i>
                            <?= t('auth.password_reset') ?>
                        </a>
                    <?php } ?>
                    <?php if ($Settings->hasPermission('user.inactive')) { ?>
                        <?php if (($scientist['is_active'] ?? true)) { ?>
                            <a class="item" href="<?= ROOTPATH ?>/user/inactivate/<?= $user ?>">
                                <i class="ph ph-user-circle-dashed ph-fw text-danger"></i>
                                <?= t('people.inactivate_user') ?>
                            </a>
                        <?php } elseif ($Settings->hasPermission('user.edit')) { ?>
                            <a class="item" href="<?= ROOTPATH ?>/user/edit/<?= $user ?>#section-account">
                                <i class="ph ph-user-circle-plus ph-fw text-success"></i>
                                <?= t('people.re_activate_user') ?>
                            </a>
                        <?php } ?>
                    <?php } ?>
                    <?php if ($Settings->hasPermission('user.delete')) { ?>
                        <a class="item" href="<?= ROOTPATH ?>/user/delete/<?= $user ?>">
                            <i class="ph ph-trash ph-fw text-danger"></i>
                            <?= t('people.delete_user') ?>
                        </a>
                    <?php } ?>

                </div>
            </div>
        <?php } ?>
    </div>
<?php } ?>




<!-- TAB AREA -->

<nav class="pills mt-20 mb-0">

    <a onclick="navigate('general')" id="btn-general" class="btn active">
        <i class="ph ph-info" aria-hidden="true"></i>
        <?= t('common.general') ?>
    </a>

    <?php if ($hasAffiliations): ?>
        <a onclick="navigate('affiliations')" href="#section-affiliations" id="btn-affiliations" class="btn">
            <i class="ph ph-handshake" aria-hidden="true"></i>
            <?= t('people.affiliations') ?>
        </a>
    <?php endif; ?>

    <?php
    $publication_filter = [
        'rendered.users' => $user,
        'type' => 'publication'
    ];
    $count_publications = $osiris->activities->count($publication_filter);

    if ($count_publications > 0) { ?>
        <a onclick="navigate('publications')" id="btn-publications" class="btn">
            <i class="ph ph-books" aria-hidden="true"></i>
            <?= t('common.publications')  ?>
            <span class="index"><?= $count_publications ?></span>
        </a>
    <?php } ?>

    <?php
    $coauthors = $osiris->activities->aggregate([
        ['$match' => ['type' => 'publication', 'rendered.users' => $user, 'year' => ['$gte' => CURRENTYEAR - 4]]],
        ['$unwind' => '$rendered.users'],
        ['$match' => ['rendered.users' => ['$ne' => null]]],
        [
            '$group' => [
                '_id' => '$rendered.users',
                'count' => ['$sum' => 1]
            ]
        ],
    ])->toArray();
    $count_coauthors = count($coauthors) - 1;
    if ($count_coauthors > 3) { ?>
        <a onclick="navigate('coauthors')" id="btn-coauthors" class="btn">
            <i class="ph ph-users" aria-hidden="true"></i>
            <?= t('common.coauthors')  ?>
            <span class="index"><?= $count_coauthors ?></span>
        </a>
    <?php } ?>

    <?php
    $activities_filter = [
        'rendered.users' => $user,
        'type' => ['$ne' => 'publication']
    ];
    $count_activities = $osiris->activities->count($activities_filter);

    if ($count_activities > 0) { ?>
        <a onclick="navigate('activities')" id="btn-activities" class="btn">
            <i class="ph ph-briefcase" aria-hidden="true"></i>
            <?= t('common.activities')  ?>
            <span class="index"><?= $count_activities ?></span>
        </a>
    <?php } ?>

    <?php
    $membership_filter = [
        'rendered.users' => $user,
        'subtype' => ['$in' => $Settings->continuousTypes]
    ];
    $count_memberships = $osiris->activities->count($membership_filter);
    if ($count_memberships > 0) {
        // count ongoing memberships
        $count_memberships_ongoing = $osiris->activities->count([
            'rendered.users' => $user,
            'subtype' => ['$in' => $Settings->continuousTypes],
            '$or' => [
                ['end' => null],
                ['end' => ['$gt' => date('Y-m-d')]]
            ]
        ]);
    ?>
        <a onclick="navigate('memberships')" id="btn-memberships" class="btn">
            <i class="ph ph-user-list" aria-hidden="true"></i>
            <?= t('people.ongoing_activities_profile')  ?>
            <span class="index"><?= $count_memberships_ongoing ?></span>
        </a>
    <?php } ?>

    <?php if ($Settings->featureEnabled('projects')) { ?>
        <?php
        $project_filter = [
            '$or' => array(
                ['contact' => $user],
                ['persons.user' => $user]
            ),
            // "status" => ['$in' => ["approved", 'finished']]
        ];
        // if ($currentuser) {
        //     $project_filter['status']['$in'][] = 'applied';
        // }

        $count_projects = $osiris->projects->count($project_filter);
        if ($count_projects > 0) { ?>
            <a onclick="navigate('projects')" id="btn-projects" class="btn">
                <i class="ph ph-tree-structure" aria-hidden="true"></i>
                <?= t('common.projects')  ?>
                <span class="index"><?= $count_projects ?></span>
            </a>
        <?php } ?>
    <?php } ?>

    <?php if ($Settings->featureEnabled('infrastructures')) { ?>
        <?php
        $infrastructure_filter = ['persons.user' => $user];
        $count_infrastructures = $osiris->infrastructures->count($infrastructure_filter);
        if ($count_infrastructures > 0) { ?>
            <a onclick="navigate('infrastructures')" id="btn-infrastructures" class="btn">
                <i class="ph ph-cube-transparent" aria-hidden="true"></i>
                <?= $Settings->infrastructureLabel() ?>
                <span class="index"><?= $count_infrastructures ?></span>
            </a>
        <?php } ?>
    <?php } ?>


    <!-- Teaching activities -->
    <?php
    $teaching = $osiris->activities->aggregate([
        ['$match' => [
            'rendered.users' => $user,
            'module_id' => ['$ne' => null]
        ]],
        ['$sort' => ['start_date' => -1]],
        [
            '$group' => [
                '_id' => '$module_id',
                'count' => ['$sum' => 1],
                'doc' => ['$push' => '$$ROOT']
            ]
        ],
        ['$sort' => ['count' => -1]]
    ])->toArray();
    $count_teaching = count($teaching);

    if ($count_teaching > 0) { ?>
        <a onclick="navigate('teaching')" id="btn-teaching" class="btn">
            <i class="ph ph-graduation-cap" aria-hidden="true"></i>
            <?= t('people.teaching')  ?>
            <span class="index"><?= $count_teaching ?></span>
        </a>
    <?php } ?>


    <?php if ($Settings->featureEnabled('spectrum')) { ?>
        <?php
        $spectrum_filter = [
            'rendered.users' => $user,
            'type' => 'publication',
            'openalex.topics' => ['$exists' => true, '$ne' => []]
        ];
        $count_spectrum = $osiris->activities->count($spectrum_filter);

        if ($count_spectrum > 0) { ?>
            <a onclick="navigate('spectrum')" id="btn-spectrum" class="btn">
                <i class="ph ph-lightbulb" aria-hidden="true"></i>
                <?= t('common.research_spectrum')  ?>
            </a>
    <?php }
    } ?>


    <?php if ($Settings->featureEnabled('wordcloud')) { ?>
        <?php
        $count_wordcloud = $osiris->activities->count(['title' => ['$exists' => true], 'rendered.users' => $user, 'type' => 'publication']);
        if ($count_wordcloud > 0) { ?>
            <a onclick="navigate('wordcloud')" id="btn-wordcloud" class="btn">
                <i class="ph ph-cloud" aria-hidden="true"></i>
                <?= t('common.word_cloud')  ?>
            </a>
        <?php } ?>
    <?php } ?>

    <?php if ($Settings->hasPermission('raw-data')) { ?>
        <a onclick="navigate('raw')" id="btn-raw" class="btn">
            <i class="ph ph-brackets-curly"></i>
        </a>
    <?php } ?>
</nav>



<?php if ($Settings->hasPermission('raw-data')) { ?>
    <section id="raw" style="display:none" class="box padded tab-box">

        <h2 class="title">
            <?= t('common.raw_data') ?>
        </h2>

        <?= t('common.raw_data_as_they_are_stored_in_the_database') ?>

        <div class="overflow-x-scroll">
            <pre><?= e(json_encode($scientist, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
        </div>

    </section>
<?php } ?>


<?php if ($hasAffiliations) { ?>
    <section id="affiliations" class="profile-affiliations" style="display:none">
        <link rel="stylesheet" href="<?= ROOTPATH ?>/css/profile-affiliations.css?v=<?= OSIRIS_BUILD ?>">
        <div class="affiliation-intro">
            <h2><?= t('people.affiliations') ?></h2>
        </div>

        <?php if ($affiliationTopics): ?>
            <div class="affiliation-block">
                <div class="affiliation-heading">
                    <h3><i class="ph-duotone ph-puzzle-piece" aria-hidden="true"></i> <?= e($Settings->topicLabel()) ?></h3>
                    <?php if ($currentuser || $Settings->hasPermission('user.edit')): ?>
                        <a class="btn small ml-auto" href="<?= ROOTPATH ?>/user/edit/<?= e($user) ?>#section-research" aria-label="<?= e(t('action.edit')) ?>"><i class="ph ph-note-pencil" aria-hidden="true"></i></a>
                    <?php endif; ?>
                </div>
                <div class="mt-20"><?= $Settings->printTopics($affiliationTopics, '', false) ?></div>
            </div>
        <?php endif; ?>

        <?php if (array_filter($affiliationUnits)): ?>
            <div class="affiliation-block">
                <div class="affiliation-heading">
                    <h3>
                        <i class="ph-duotone ph-users-three" aria-hidden="true"></i>
                        <?= t('people.organisational_unit_s') ?>
                    </h3>
                    <?php if ($currentuser || $Settings->hasPermission('user.edit')): ?>
                        <a class="btn small ml-auto" href="<?= ROOTPATH ?>/user/units/<?= e($user) ?>" aria-label="<?= e(t('action.edit')) ?>"><i class="ph ph-note-pencil" aria-hidden="true"></i></a>
                    <?php endif; ?>
                </div>
                <?php foreach ($affiliationUnits as $state => $entries): if (!$entries) continue; ?>
                    <?php if ($state === 'past'): ?><details class="collapse-panel affiliation-history">
                            <summary class="collapse-header"><?= t('people.affiliations_past') ?> <span class="badge"><?= count($entries) ?></span></summary>
                            <div class="collapse-content"><?php else: ?><h4 class="affiliation-subheading"><?= t('people.affiliations_' . $state) ?></h4><?php endif; ?>
                            <div class="affiliation-grid">
                                <?php foreach ($entries as $entry): ?>
                                    <article class="box affiliation-card affiliation-unit-card <?= $state === 'past' ? 'affiliation-card-past' : '' ?>" style="--affiliation-accent: <?= e($entry['color']) ?>">
                                        <div class="content">
                                            <?php if ($entry['parents']): ?><div class="affiliation-parent"><?= e(implode(' / ', $entry['parents'])) ?></div><?php endif; ?>
                                            <h4><a href="<?= ROOTPATH ?>/groups/view/<?= e($entry['id']) ?>"><?= e($entry['name']) ?></a></h4>
                                            <div class="affiliation-period">
                                                <?php if ($entry['implicit']): ?>
                                                    <i class="ph ph-tree-structure" aria-hidden="true"></i> <?= t('people.affiliation_implicit') ?>
                                                <?php else: ?>
                                                    <i class="ph ph-calendar-blank" aria-hidden="true"></i> <?= $entry['start'] || $entry['end'] ? ($entry['start'] ? format_date($entry['start']) : t('common.unknown')) . ' – ' . ($entry['end'] ? format_date($entry['end']) : t('common.open_end')) : t('people.affiliation_dates_unknown') ?>
                                                <?php endif; ?>
                                            </div>
                                            <div class="affiliation-badges">
                                                <?php if ($entry['lead']): ?><span class="badge primary"><i class="ph ph-flag-banner" aria-hidden="true"></i> <?= t('people.affiliation_unit_lead') ?></span><?php endif; ?>
                                                <?php if ($entry['scientific']): ?><span class="badge"><?= t('common.scientific') ?></span><?php endif; ?>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($state === 'past'): ?>
                            </div>
                        </details><?php endif; ?>
                <?php endforeach; ?>

                <?php if ($affiliationTimeline && count($affiliationDates) > 1):
                    $axisSpan = $affiliationAxisEnd - $affiliationAxisStart;
                    $todayPosition = round(100 * (strtotime($affiliationToday) - $affiliationAxisStart) / $axisSpan, 3);
                ?>
                    <details class="collapse-panel affiliation-history" open>
                        <summary class="collapse-header"><?= t('people.affiliation_timeline') ?></summary>
                        <div class="collapse-content">
                            <p class="text-muted font-size-12"><?= t('people.affiliation_timeline_hint') ?> <span class="affiliation-today-legend"><?= t('common.today') ?></span></p>
                            <div class="affiliation-timeline" style="--affiliation-today: <?= $todayPosition ?>%">
                                <div class="affiliation-timeline-axis"><span></span>
                                    <div><span><?= date('Y', $affiliationAxisStart) ?></span><span><?= date('Y', $affiliationAxisEnd) ?></span></div>
                                </div>
                                <?php foreach ($affiliationTimeline as $entry): ?>
                                    <div class="affiliation-timeline-row" data-affiliation-state="<?= $entry['state'] ?>" style="--affiliation-accent: <?= e($entry['color']) ?>">
                                        <a href="<?= ROOTPATH ?>/groups/view/<?= e($entry['id']) ?>"><?= e($entry['name']) ?></a>
                                        <?php if ($entry['from'] !== null):
                                            $left = min(99, round(100 * ($entry['from'] - $affiliationAxisStart) / $axisSpan, 3));
                                            $width = max(1, round(100 * ($entry['to'] - $entry['from']) / $axisSpan, 3));
                                        ?>
                                            <div class="affiliation-track" aria-hidden="true"><span class="affiliation-bar affiliation-bar-<?= $entry['state'] ?><?= $entry['start'] === '' ? ' affiliation-bar-end' : '' ?>" style="left:<?= $left ?>%;width:<?= min(100 - $left, $width) ?>%"></span></div>
                                        <?php endif; ?>
                                        <small class="text-muted"><?php if ($entry['implicit']): ?><?= t('people.affiliation_implicit') ?><?php elseif ($entry['start'] || $entry['end']): ?><?= $entry['start'] ? format_date($entry['start']) : t('common.unknown') ?> – <?= $entry['end'] ? format_date($entry['end']) : t('common.open_end') ?><?php else: ?><?= t('people.affiliation_dates_unknown') ?><?php endif; ?></small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </details>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (array_filter($affiliationInitiatives)): ?>
            <div class="affiliation-block">
                <div class="affiliation-heading">
                    <h3>
                        <i class="ph-duotone ph-compass" aria-hidden="true"></i>
                        <?= t('common.initiatives') ?>
                    </h3>
                </div>
                <?php foreach ($affiliationInitiatives as $state => $entries): if (!$entries) continue; ?>
                    <?php if ($state === 'past'): ?><details class="collapse-panel affiliation-history">
                            <summary class="collapse-header"><?= t('people.affiliations_past') ?> <span class="badge"><?= count($entries) ?></span></summary>
                            <div class="collapse-content"><?php else: ?><h4 class="affiliation-subheading"><?= t('people.affiliations_' . $state) ?></h4><?php endif; ?>
                            <div class="affiliation-grid">
                                <?php foreach ($entries as $initiative): ?>
                                    <article class="box affiliation-card <?= $state === 'past' ? 'affiliation-card-past' : '' ?>">
                                        <div class="content">
                                            <h4><a href="<?= ROOTPATH ?>/initiatives/view/<?= e($initiative['_id']) ?>"><?= e(Initiatives::text($initiative['name'] ?? '')) ?></a></h4>
                                            <?php if ($initiative['affiliation_title'] !== ''): ?><p class="affiliation-parent"><?= e($initiative['affiliation_title']) ?></p><?php endif; ?>
                                            <div class="affiliation-period"><i class="ph ph-calendar-blank" aria-hidden="true"></i> <?= e(Initiatives::period($initiative)) ?></div>
                                            <div class="affiliation-badges"><?php foreach ($initiative['affiliation_roles'] as $role): ?><span class="badge primary"><?= e($role) ?></span><?php endforeach; ?><?php if (!empty($initiative['inactive'])): ?><span class="badge muted"><?= t('initiatives.archived') ?></span><?php endif; ?></div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($state === 'past'): ?>
                            </div>
                        </details><?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php } ?>

<section id="general">

    <div class="row row-eq-spacing my-0">
        <div class="col-md-6 col-lg-4">
            <div class="box h-full">
                <div class="content">
                    <h4 class="title">
                        <?= t('common.details') ?>
                        <?php if ($currentuser) { ?>
                            <a class="font-size-14 ml-10" href="<?= ROOTPATH ?>/user/edit/<?= $user ?>">
                                <i class="ph ph-note-pencil ph-lg"></i>
                            </a>
                        <?php } ?>
                    </h4>
                </div>
                <table class="table simple small">
                    <tbody>
                        <tr>
                            <td>
                                <span class="key"><?= t('common.username') ?></span>
                                <?= $user ?>
                            </td>
                        </tr>
                        <?php if ($Settings->hasPermission('raw-data')) { ?>
                            <tr>
                                <td>
                                    <span class="key"><?= t('people.osiris_id') ?></span>
                                    <?= $scientist['_id'] ?>
                                </td>
                            </tr>
                        <?php } ?>
                        <?php if ($active('internal_id') && isset($scientist['internal_id'])) { ?>
                            <tr>
                                <td>
                                    <span class="key"><?= t('common.internal_id') ?></span>
                                    <?= $scientist['internal_id'] ?>
                                </td>
                            </tr>
                        <?php } ?>
                        <tr>
                            <td>
                                <span class="key"><?= t('common.name_last') ?></span>
                                <?= $scientist['last'] ?? '' ?>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <span class="key"><?= t('common.name_first') ?></span>
                                <?= $scientist['first'] ?? '' ?>
                            </td>
                        </tr>
                        <?php if (isset($scientist['academic_title'])) { ?>
                            <tr>
                                <td>
                                    <span class="key"><?= t('people.academic_title_profile') ?></span>
                                    <?= $scientist['academic_title'] ?? '' ?>
                                </td>
                            </tr>
                        <?php } ?>

                        <tr>
                            <td>
                                <span class="key"><?= t('common.roles') ?></span>

                                <?php foreach (($scientist['roles'] ?? []) as $role) { ?>
                                    <span class="badge">
                                        <?= strtoupper($role) ?>
                                    </span>
                                <?php } ?>
                            </td>
                        </tr>

                        <?php if (($Settings->featureEnabled('quarterly-reporting', true) && $Settings->hasPermission('report.dashboard')) && isset($scientist['approved'])) {
                            $approvedQ = DB::doc2Arr($scientist['approved']);
                            sort($approvedQ);
                            echo "<tr><td>";
                            echo "<span class='key'>" . t('people.quarters_approved') . ":</span>";
                            foreach ($approvedQ as $appr) {
                                $Q = explode('Q', $appr);
                                echo "<a href='" . ROOTPATH . "/my-year/$user?year=$Q[0]&quarter=$Q[1]' class='badge success mr-5 mb-5'>$appr</a>";
                            }
                            echo "</td></tr>";
                        } ?>
                        <?php
                        require_once BASEPATH . '/php/CustomFields.php';
                        $CustomFields = new CustomFields($scientist);
                        foreach ($CustomFields->fields as $field) {
                            if (!$active($field['id']) || !isset($scientist[$field['id']])) continue;
                        ?>
                            <tr>
                                <td>
                                    <span class="key"><?= $CustomFields->name($field['id']) ?></span>
                                    <?php $value = $CustomFields->value($field['id'], '-'); ?>
                                    <?= ($field['format'] ?? '') === 'text-format' ? RichText::render((string) $value, shorten: true) : $value ?>
                                </td>
                            </tr>
                        <?php } ?>
                        <?php if (isset($scientist['mail'])) { ?>
                            <tr>
                                <td>
                                    <span class="key">Email</span>
                                    <a href="mailto:<?= $scientist['mail'] ?>"><?= $scientist['mail'] ?></a>
                                </td>
                            </tr>
                        <?php } ?>
                        <?php if ($active('telephone') && isset($scientist['telephone'])) { ?>
                            <tr>
                                <td>
                                    <span class="key"><?= t('common.telephone') ?></span>
                                    <a href="tel:<?= $scientist['telephone'] ?>"><?= $scientist['telephone'] ?></a>
                                </td>
                            </tr>
                        <?php } ?>
                        <?php if ($active('mobile') && isset($scientist['mobile'])) { ?>
                            <tr>
                                <td>
                                    <span class="key"><?= t('common.mobile') ?></span>
                                    <a href="tel:<?= $scientist['mobile'] ?>"><?= $scientist['mobile'] ?></a>
                                </td>
                            </tr>
                        <?php } ?>

                        <?php if ($active('room') && isset($scientist['room'])) { ?>
                            <tr>
                                <td>
                                    <span class="key"><?= t('common.room') ?></span>
                                    <?= $scientist['room'] ?>
                                </td>
                            </tr>
                        <?php } ?>

                        <?php if (isset($scientist['orcid_validated']) && $scientist['orcid_validated']) { ?>
                            <tr>
                                <td>
                                    <span class="key">ORCID</span>

                                    <a href="https://orcid.org/<?= $scientist['orcid'] ?>" target="_blank" rel="noopener noreferrer">
                                        <img src="<?= ROOTPATH ?>/img/orcid.svg" alt="ORCID iD" width="16" height="16" />
                                        <?= $scientist['orcid'] ?>
                                    </a>
                                </td>
                            </tr>
                        <?php } elseif (!empty($scientist['orcid'] ?? null)) { ?>
                            <tr>
                                <td>
                                    <span class="key">ORCID</span>

                                    <a href="https://orcid.org/<?= $scientist['orcid'] ?>" target="_blank" rel="noopener noreferrer">
                                        <img src="<?= ROOTPATH ?>/img/orcid_unauth.svg" alt="ORCID iD" width="16" height="16" />
                                        <?= $scientist['orcid'] ?>
                                    </a>
                                    <?php if ($Settings->featureEnabled('orcid')) { ?>
                                        <?= t('people.unauthenticated') ?>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>

                        <?php if (!empty($scientist['google_scholar'] ?? null)) { ?>
                            <tr>
                                <td>
                                    <span class="key">Google Scholar</span>

                                    <a href="https://scholar.google.com/citations?user=<?= $scientist['google_scholar'] ?>" target="_blank" rel="noopener noreferrer"><?= $scientist['google_scholar'] ?></a>

                                </td>
                            </tr>
                        <?php } ?>
                        <?php if ($active('socials') && isset($scientist['socials'])) { ?>
                            <tr>
                                <td>
                                    <span class="key"><?= t('people.social_media') ?></span>
                                    <?php
                                    foreach ($scientist['socials'] as $key => $val) { ?>
                                        <a class="btn primary" href="<?= $val ?>" target="_blank" rel="noopener noreferrer"> <i class="ph <?= socialLogo($key) ?>"></i></a>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                        <?php if ($active('expertise') && ($currentuser || !empty($scientist['expertise'] ?? array()))) { ?>
                            <tr>
                                <td>
                                    <span class="key"><?= t('common.expertise') ?></span>
                                    <?php foreach ($scientist['expertise'] ?? array() as $key) { ?><a href="<?= ROOTPATH ?>/expertise?search=<?= $key ?>" class="badge primary mr-5 mb-5"><?= $key ?></a><?php } ?>
                                    <?php if ($currentuser) { ?> <a href="<?= ROOTPATH ?>/user/edit/<?= $user ?>#section-research" class=""><i class="ph ph-edit"></i></a> <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>

                        <?php if ($active('keywords') && !empty($scientist['keywords'] ?? array())) {
                            $kw_name = $Settings->get('staff-keyword-name', 'Keywords');
                            $selected_kw = DB::doc2Arr($scientist['keywords'] ?? []);
                        ?>
                            <tr>
                                <td>
                                    <span class="key"><?= $kw_name ?></span>
                                    <?php foreach ($selected_kw as $key) { ?><a href="<?= ROOTPATH ?>/keywords?search=<?= $key ?>" class="badge primary mr-5 mb-5"><?= $key ?></a><?php } ?>
                                    <?php if ($currentuser) { ?> <a href="<?= ROOTPATH ?>/user/edit/<?= $user ?>#section-research" class=""><i class="ph ph-edit"></i></a> <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>


        <div class="col-md-6 col-lg-8">
            <div class="box h-full">

                <?php if ($active('research')) { ?>
                    <div class="content">

                        <h4 class="title">
                            <?= t('common.research_interests') ?>
                            <?php if ($currentuser || $Settings->hasPermission('user.edit')) { ?>
                                <a class="font-size-14 ml-10" href="<?= ROOTPATH ?>/user/edit/<?= $user ?>#section-research">
                                    <i class="ph ph-note-pencil ph-lg"></i>
                                </a>
                            <?php } ?>
                        </h4>

                        <?php if (isset($scientist['research']) && !empty($scientist['research'])) {
                            $research = DB::doc2Arr($scientist['research']);
                        ?>
                            <ul class="list">
                                <?php foreach ($research as $key) { ?>
                                    <li><?= e(localized($key)) ?></li>
                                <?php } ?>
                            </ul>
                        <?php } else { ?>
                            <p><?= t('people.no_research_interests_stated') ?></p>
                        <?php } ?>

                        <?php if (!empty(localized($scientist['research_profile'] ?? []))) { ?>
                            <h6 class="title">
                                <?= t('people.research_profile') ?>
                            </h6>
                            <?= RichText::render(localized($scientist['research_profile']), shorten: true) ?>
                        <?php } ?>

                    </div>
                    <hr>
                <?php } ?>


                <?php if (isset($scientist['highlighted'])) { ?>
                    <div class="content">
                        <h4 class="title">
                            <?= t('people.highlighted_research') ?>
                        </h4>
                        <table class="table simple">
                            <?php
                            $highlights = DB::doc2Arr($scientist['highlighted']);
                            foreach ($highlights as $h) {
                                $pub = $osiris->activities->findOne(['_id' => DB::to_ObjectID($h)], ['projection' => ['rendered' => 1]]);
                                if ($pub) {
                                    echo '<tr><td class="w-50">';
                                    echo $pub['rendered']['icon'] ?? '';
                                    echo '</td><td>';
                                    echo $pub['rendered']['web'] ?? '';
                                    echo '</td></tr>';
                                }
                            }
                            ?>
                        </table>


                        <?php if ($currentuser || $Settings->hasPermission('user.edit')) { ?>
                            <p class="text-muted font-size-12">
                                <i class="ph ph-edit"></i> <?= t('people.you_can_highlight_unhighlight_publications_by_clicking_on_them_and_changing') ?>
                            </p>
                        <?php } ?>
                    </div>
                    <hr>
                <?php } ?>

                <div class="content">

                    <?php if ($active('cv')) { ?>
                        <h4 class="title">
                            <?= t('common.curriculum_vitae') ?>
                            <?php if ($currentuser || $Settings->hasPermission('user.edit')) { ?>
                                <a class="font-size-14 ml-10" href="<?= ROOTPATH ?>/user/edit/<?= $user ?>#section-biography">
                                    <i class="ph ph-note-pencil ph-lg"></i>
                                </a>
                            <?php } ?>
                        </h4>

                        <?php if (isset($scientist['cv']) && !empty($scientist['cv'])) {
                            $cv = DB::doc2Arr($scientist['cv']);
                        ?>
                            <div class="biography">
                                <?php foreach ($cv as $entry) { ?>
                                    <div class="cv">
                                        <span class="time"><?= $entry['time'] ?></span>
                                        <h5 class="title"><?= $entry['position'] ?></h5>
                                        <span class="affiliation"><?= $entry['affiliation'] ?></span>
                                    </div>
                                <?php } ?>
                            </div>
                        <?php } else { ?>
                            <p><?= t('people.no_cv_given') ?></p>
                        <?php } ?>
                    <?php } ?>


                    <?php if ($active('biography')) { ?>
                        <?php if (!empty(localized($scientist['biography'] ?? []))) { ?>
                            <h6 class="title">
                                <?= t('common.biography') ?>
                            </h6>
                            <div class="biography"><?= RichText::render(localized($scientist['biography']), shorten: true) ?></div>
                        <?php } ?>
                    <?php } ?>

                    <?php if ($active('education')) { ?>
                        <?php if (!empty(localized($scientist['education'] ?? []))) { ?>
                            <h6 class="title">
                                <?= t('common.education_profile') ?>
                            </h6>
                            <div class="biography"><?= RichText::render(localized($scientist['education']), shorten: true) ?></div>
                        <?php } ?>
                    <?php } ?>

                </div>
            </div>
        </div>
    </div>

</section>


<section id="publications" style="display:none">

    <h2><?= t('common.publications') ?></h2>

    <div class="mt-20 w-full">
        <table class="table dataTable responsive" id="publication-table">
            <thead>
                <tr>
                    <th><?= t('common.type') ?></th>
                    <th><?= t('common.activity') ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            </tbody>
        </table>
    </div>

    <div class="row row-eq-spacing my-0">

        <?php
        // IMPACT FACTOR WIDGET
        if (($currentuser || $Settings->featureEnabled('user-metrics'))) { ?>
            <div class="col-md-6 col-lg-8" id="chart-impact">
                <div class="box h-full">
                    <div class="chart content">
                        <h4 class="title mb-0">
                            <?= $Settings->impactLabel() ?>
                            <?= t('people.histogram') ?>
                        </h4>
                        <p class="text-muted mt-0"><?= t('people.since') . " " . $Settings->get('startyear') ?></p>
                        <canvas id="chart-impact-canvas" style="max-height: 30rem;"></canvas>
                    </div>
                </div>
            </div>
        <?php } ?>



        <?php
        // ROLE WIDGET
        if (($currentuser || $Settings->featureEnabled('user-metrics'))) { ?>
            <div class="col-md-6 col-lg-4" id="chart-authors">
                <div class="box h-full">
                    <div class="chart content">
                        <h4 class="title mb-0">
                            <?= t('people.role_in_publications') ?>
                        </h4>
                        <p class="text-muted mt-0"><?= t('people.since') . " " . $Settings->get('startyear') ?></p>

                        <canvas id="chart-authors-canvas" style="max-height: 30rem;"></canvas>

                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
</section>


<section id="activities" style="display:none">


    <h2><?= t('common.other_activities') ?></h2>

    <div class="mt-20 w-full">
        <table class="table dataTable responsive" id="activities-table">
            <thead>
                <tr>
                    <th><?= t('common.type') ?></th>
                    <th><?= t('common.activity') ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            </tbody>

        </table>
    </div>

    <?php if (($currentuser || $Settings->featureEnabled('user-metrics'))) { ?>
        <div class="" id="chart-activities">
            <div class="box">
                <div class="chart content">
                    <h4 class="title mb-0">
                        <?= t('common.all_activities') ?>
                    </h4>
                    <p class="text-muted mt-0"><?= t('people.in_which_scientist_was_involved', replace: ['scientist' => $scientist['first']]) ?></p>

                    <canvas id="chart-activities-canvas" style="max-height: 35rem;"></canvas>

                    <small class="text-muted">
                        <?= t('people.for_multi_year_activities_only_the_start_date_is_relevant') ?>
                    </small>
                </div>
            </div>
        </div>
    <?php } ?>

</section>


<section id="memberships" style="display:none">

    <?php
    if ($count_memberships > 0) {
        $memberships = $osiris->activities->find($membership_filter, ['sort' => ["type" => 1, "year" => -1, "month" => -1, "day" => -1]]);
        $ongoing = [];
        $past = [];

        foreach ($memberships as $doc) {
            $element = [
                '_id' => $doc['_id'],
                'icon' => $doc['rendered']['icon'],
                'web' => $doc['rendered']['web'],
            ];
            if (empty($doc['end']) || new DateTime() < getDateTime($doc['end'])) {
                $ongoing[] = $element;
            } else {
                $past[] = $element;
            }
        }
    ?>

        <div class="">
            <?php if (!empty($ongoing)) { ?>
                <div class="box">
                    <div class="content">
                        <h4 class="title"><?= t('people.ongoing_activities_profile') ?></h4>
                    </div>
                    <table class="table simple">
                        <tbody>
                            <?php
                            $i = 0;
                            foreach ($ongoing as $doc) {
                                $id = $doc['_id'];
                            ?>
                                <tr id='tr-<?= $id ?>'>
                                    <td class="w-50"><?= $doc['icon']; ?></td>
                                    <td>
                                        <?= $doc['web'] ?>
                                    </td>
                                    <td class="unbreakable w-25">
                                        <a class="btn link square" href="<?= ROOTPATH . "/activities/view/" . $id ?>">
                                            <i class="ph ph-arrow-fat-line-right"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
            <?php if (!empty($past)) { ?>
                <details class="collapse-panel">
                    <summary class="collapse-header">
                        <h4 class="m-0"><?= t('people.past_activities') ?></h4>
                    </summary>
                    <div class="collapse-content p-0 pb-5">
                        <table class="table simple">
                            <tbody>
                                <?php
                                $i = 0;
                                foreach ($past as $doc) {
                                    $id = $doc['_id'];
                                ?>
                                    <tr id='tr-<?= $id ?>'>
                                        <td class="w-50"><?= $doc['icon']; ?></td>
                                        <td>
                                            <?= $doc['web'] ?>
                                        </td>
                                        <td class="unbreakable w-25">
                                            <a class="btn link square" href="<?= ROOTPATH . "/activities/view/" . $id ?>">
                                                <i class="ph ph-arrow-fat-line-right"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </details>
            <?php } ?>

        </div>

    <?php } ?>


</section>



<?php if ($Settings->featureEnabled('projects')) {

    require_once BASEPATH . "/php/Project.php";
    $Project = new Project();

?>
    <section id="projects" style="display:none">
        <h3 class="title">
            <?= t('common.timeline_of_all_approved_projects') ?>
        </h3>
        <div class="box">
            <div class="content">
                <div id="project-timeline"></div>
            </div>
        </div>


        <?php
        if ($count_projects > 0) {
            $projects = $osiris->projects->find($project_filter, ['sort' => ["start" => -1, "end" => -1]]);

            $ongoing = [];
            $past = [];

            foreach ($projects as $project) {
                $Project->setProject($project);
                if ($Project->inPast()) {
                    $past[] = $Project->widgetLarge($user);
                } else {
                    $ongoing[] = $Project->widgetLarge($user);
                }
            }
            $i = 0;
        ?>
            <?php if (!empty($ongoing)) { ?>
                <h2><?= t('common.ongoing_projects') ?></h2>

                <div class="row row-eq-spacing my-0">
                    <?php foreach ($ongoing as $html) { ?>
                        <div class="col-md-6">
                            <?= $html ?>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>


            <?php if ($currentuser) {
                $proposals = $osiris->proposals->find(['persons.user' => $user, 'status' => 'proposed'], ['sort' => ["start" => -1, "end" => -1]])->toArray();
                if (!empty($proposals)) {
            ?>

                    <h2><?= t('people.proposed_projects') ?></h2>

                    <div class="row row-eq-spacing my-0">
                        <?php foreach ($proposals as $proposal) {
                            $Project->setProject($proposal);
                        ?>
                            <div class="col-md-6">
                                <?= $Project->widgetLarge($user, false, 'proposals') ?>
                            </div>
                        <?php } ?>
                    </div>

                    <p class="text-muted font-size-12">
                        <?= t('people.others_can_not_see_your_proposals_on_your_profile_page') ?>
                        <a href="<?= ROOTPATH ?>/proposals" class="link"><?= t('people.see_all_proposals') ?></a>
                    </p>
                <?php } ?>
            <?php } ?>


            <?php if (!empty($past)) { ?>
                <h2><?= t('common.past_projects') ?></h2>

                <div class="row row-eq-spacing my-0">
                    <?php foreach ($past as $html) { ?>
                        <div class="col-md-6">
                            <?= $html ?>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        <?php } ?>
    </section>
<?php } ?>


<?php if ($Settings->featureEnabled('infrastructures')) { ?>
    <section id="infrastructures" style="display:none">

        <h2 class="title">
            <?= $Settings->infrastructureLabel() ?>
        </h2>

        <?php if ($count_infrastructures > 0) {
            include_once BASEPATH . "/php/Infrastructure.php";
            $Infra = new Infrastructure();
            $infrastructures = $osiris->infrastructures->find($infrastructure_filter, ['sort' => ["start_date" => -1, "end_date" => -1]]);
        ?>
            <table class="table">
                <tbody>
                    <?php foreach ($infrastructures as $infra) {
                        if (empty($infra)) continue;
                        $person_role = array_filter(DB::doc2Arr($infra['persons'] ?? []), function ($v) use ($user) {
                            return $v['user'] == $user;
                        });
                        if (empty($person_role)) continue;
                        $person_role = array_values($person_role)[0];
                    ?>
                        <tr>
                            <td>
                                <h6 class="m-0">
                                    <a href="<?= ROOTPATH ?>/infrastructures/view/<?= $infra['_id'] ?>" class="link">
                                        <?= e(localized($infra['name'])) ?>
                                    </a>
                                    <br>
                                </h6>

                                <div class="text-muted mb-5">
                                    <?php if (!empty(localized($infra['subtitle'] ?? ''))) { ?>
                                        <?= e(localized($infra['subtitle'])) ?>
                                    <?php } else { ?>
                                        <?= get_preview(localized($infra['description'] ?? ''), 300) ?>
                                    <?php } ?>
                                </div>
                                <div>
                                    <?= t('people.active_as') ?>
                                    <b class="text-primary"><?= $Infra->getRole($person_role['role']) ?></b>
                                    <?= t('common.from') ?>
                                    <?= fromToYear($person_role['start'], $person_role['end'] ?? null, true) ?>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
            </table>

        <?php } else { ?>
            <?= t('common.no_infrastructures_connected') ?>
        <?php } ?>


    </section>
<?php } ?>


<section id="coauthors" style="display:none">
    <h2>
        <i class="ph ph-graph" aria-hidden="true"></i>
        <?= t('people.coauthor_network_of') ?> <?= $scientist['displayname'] ?>
    </h2>
    <p class="text-muted" id="coauthor-network-info-5">
        <?= t('common.based_on_publications_within_the_past_5_years') ?>
    </p>
    <p class="text-muted" id="coauthor-network-info-all" style="display:none">
        <?= t('people.based_on_all_publications') ?>
    </p>
    <div class="box">
        <div class="row">
            <div class="col-md-8" style="max-width: 80rem">
                <div id="chord"></div>
            </div>
            <div class="col-md-4">
                <div class="btn-group mt-20">
                    <button class="btn small" id="toggle-show-5" disabled>
                        <?= t('people.last_5_years') ?>
                    </button>
                    <button class="btn small" id="toggle-show-all">
                        <?= t('people.all_years') ?>
                    </button>
                </div>
                <div id="legend"></div>
            </div>
        </div>
    </div>

</section>

<?php if ($count_teaching > 0) { ?>
    <section id="teaching" style="display: none;">

        <h2><?= t('people.teaching_activities') ?></h2>

        <div class="collapse-group">
            <?php foreach ($teaching as $t) {
                $module = $osiris->teaching->findOne(['_id' => DB::to_ObjectID($t['_id'])]);
                $aff = $module['affiliation'] ?? '';
                if (DB::is_ObjectID($aff)) {
                    $aff = $osiris->organizations->findOne(['_id' => DB::to_ObjectID($aff)], ['projection' => ['name' => 1]]);
                    $aff = $aff['name'] ?? '';
                }
                $activities = $t['doc'] ?? [];
            ?>
                <details class="collapse-panel" id="<?= $t['_id'] ?>">
                    <summary class="collapse-header">
                        <h5 class="mt-0">
                            <strong class="text-primary"><?= $module['module'] ?></strong>:
                            <?= $module['title'] ?>
                            <span class="index-pill"><?= count($activities) ?></span>
                        </h5>

                        <em><?= $aff ?></em>
                    </summary>

                    <div class="collapse-content p-0">
                        <?php
                        if (count($activities) != 0) {
                        ?>
                            <table class="table simple">
                                <?php foreach ($activities as $n => $doc) :
                                    if (!isset($doc['rendered'])) renderActivities(['_id' => $doc['_id']]);
                                ?>
                                    <tr>
                                        <td style="padding-left: 4rem;">
                                            <?= $doc['rendered']['icon'] ?>
                                            <?= $doc['rendered']['web'] ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>


                        <?php } else { ?>

                            <?= t('common.no_activities_connected') ?>

                        <?php } ?>
                    </div>
                </details>
            <?php } ?>

    </section>
<?php } ?>


<?php if ($Settings->featureEnabled('spectrum')) { ?>
    <section id="spectrum" style="display:none">
        <h2>
            <?= t('people.research_spectrum_of') ?> <?= $scientist['displayname'] ?>
        </h2>
        <?php
        $show_link = true;
        if (!$full_spectrum) {
            if ($count_spectrum < 10) {
                // if there are less than 10 publications with topics, show the full spectrum without filtering by year to ensure meaningful results
                $full_spectrum = true;
                $show_link = false;
            } else {
                // limit spectrum by default to the last 5 years to show current research focus
                // but only if there are more than 10 publications in the last 5 years to ensure meaningful results
                $spectrum_filter['year'] = ['$gte' => CURRENTYEAR - 4];
                if ($osiris->activities->count($spectrum_filter) < 10) {
                    unset($spectrum_filter['year']);
                    $full_spectrum = true;
                    $show_link = false;
                }
            }
        }

        $spectrum = $osiris->activities->aggregate([
            ['$match' => $spectrum_filter],

            // total number of matched activities
            ['$group' => [
                '_id' => null,
                'total' => ['$sum' => 1],
                'docs' => ['$push' => '$$ROOT']
            ]],
            ['$unwind' => '$docs'],
            ['$unwind' => '$docs.openalex.topics'],

            // group by topic id
            ['$group' => [
                '_id' => '$docs.openalex.topics.id',
                'count' => ['$sum' => 1],
                'sumScore' => ['$sum' => '$docs.openalex.topics.score'],
                'topic' => ['$first' => '$docs.openalex.topics'],
                'total' => ['$first' => '$total']
            ]],

            // compute averages + share
            ['$addFields' => [
                'avg_score' => ['$divide' => ['$sumScore', '$count']],
                'share' => ['$divide' => ['$count', '$total']],
                // optional combined weight (tweakable)
                'weight' => ['$multiply' => [
                    ['$divide' => ['$count', '$total']],
                    ['$divide' => ['$sumScore', '$count']]
                ]]
            ]],

            // filter noise
            ['$match' => ['share' => ['$gte' => 0.05], 'count' => ['$gte' => 2]]],
            ['$sort' => ['weight' => -1]],
            ['$limit' => 25]
        ])->toArray();
        // Keep preview and other query parameters when switching the spectrum period.
        $recentSpectrumQuery = $_GET;
        unset($recentSpectrumQuery['fullspectrum']);
        $fullSpectrumQuery = array_replace($recentSpectrumQuery, ['fullspectrum' => 1]);
        if (!empty($spectrum)) :
        ?>
            <?php if ($show_link) { ?>
                <p class="text-muted mb-0">
                    <?php if (!$full_spectrum && $count_spectrum > 10) { ?>
                        <?= t('common.based_on_publications_within_the_past_5_years') ?>
                        <a href="?<?= e(http_build_query($fullSpectrumQuery)) ?>#section-spectrum"><?= t('people.view_full_spectrum') ?></a>
                    <?php } elseif ($full_spectrum) { ?>
                        <?= t('people.based_on_all_publications_in_osiris') ?>
                        <a href="?<?= e(http_build_query($recentSpectrumQuery)) ?>#section-spectrum"><?= t('people.view_recent_spectrum') ?></a>
                    <?php } ?>
                </p>
            <?php } ?>
        <?php
            include_once BASEPATH . "/php/Spectrum.php";
            Spectrum::render($spectrum, $count_spectrum, '', '{"rendered.users":"' . $user . '"}');
        else : ?>
            <p>
                <?= t('people.we_do_not_have_enough_data_to_display_a_research_spectrum_for_this_scientis') ?>
            </p>
        <?php endif; ?>
    </section>
<?php } ?>


<?php if ($Settings->featureEnabled('wordcloud')) { ?>
    <section id="wordcloud" style="display:none">
        <h3 class=""><?= t('common.word_cloud') ?></h3>

        <p class="text-muted">
            <?= t('common.based_on_the_title_and_abstract_if_available_of_activities_in_osiris') ?>
        </p>
        <div class="btn-group mt-20">
            <button class="btn small" id="toggle-wordcloud-activities" disabled>
                <?= t('common.all_activities') ?>
            </button>
            <button class="btn small" id="toggle-wordcloud-publications">
                <?= t('people.only_publications') ?>
            </button>
        </div>
        <div id="wordcloud-chart" style="max-width: 80rem" ;></div>
    </section>
<?php } ?>