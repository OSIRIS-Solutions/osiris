<?php

/** Shared database migrations for the admin page and the local CLI command. */
function migrationCard(string $title, string $text, $count = null, ?string $label = null, array $additionalStats = [])
{
    echo '<div class="migration-card">';
    echo '<h3 class="migration-ok">✓ ' . e($title) . '</h3>';
    echo '<p>' . e($text) . '</p>';

    $stats = $additionalStats;
    if ($count !== null) {
        array_unshift($stats, ['count' => $count, 'label' => $label ?? t('admin.documents_updated')]);
    }
    if ($stats) {
        echo '<div class="migration-summary">';
        foreach ($stats as $stat) {
            echo '<div class="migration-stat">';
            echo '<strong>' . intval($stat['count']) . '</strong>';
            echo '<span>' . e($stat['label']) . '</span>';
            echo '</div>';
        }
        echo '</div>';
    }

    echo '</div>';
}

function flushMigrationOutput(): void
{
    if (ob_get_level() > 0) ob_flush();
    flush();
}

/** Refuse an uninstalled database or a downgrade before executing any migration. */
function databaseMigrationVersion($database): string
{
    $version = $database->system->findOne(['key' => 'version']);
    $installed = $version['value'] ?? null;
    if (!is_string($installed) || !preg_match('/^\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?$/D', $installed)) {
        throw new RuntimeException('No valid installed database version found. Install OSIRIS before running migrations.');
    }
    if (version_compare($installed, OSIRIS_VERSION, '>')) {
        throw new RuntimeException('The database is newer than this OSIRIS release. Downgrades are not supported.');
    }
    return $installed;
}

/** Output the report; persist the target version only after all steps succeed. */
function runDatabaseMigration(): bool
{
    global $osiris, $DB, $Settings, $Groups, $Categories, $USER;
    $DBversion = databaseMigrationVersion($osiris);

    echo '<div class="migration-report" id="migration-report">';

    echo "<h1>" . t('admin.migrating_osiris_to_version_osiris_version', replace: ['osiris_version' => OSIRIS_VERSION]) . "</h1>";
    flushMigrationOutput();

    if ($DBversion === OSIRIS_VERSION) {
        migrationCard(
            t('admin.everything_is_up_to_date'),
            t('admin.no_migration_steps_were_required_osiris_is_already_using_the_latest_databas')
        );
        echo '</div>';
        return false;
    }

    ?>
    <h2><?= t('admin.database_migration_report') ?></h2>
    <p class="migration-muted">
        <?= t('admin.osiris_is_updating_required_database_structures_for_the_current_version_exi') ?>
    </p>
<?php

    echo '<p class="migration-muted">' . e(t('admin.migration_report_metadata', replace: [
        'from' => $DBversion,
        'to' => OSIRIS_VERSION,
        'date' => date('c'),
    ])) . '</p>';

    $rerender = false;

    if (version_compare($DBversion, '1.2.0', '<')) {
        require BASEPATH . "/routes/migration/v1.2.0.php";
        flushMigrationOutput();
        $rerender = true;
    }

    if (version_compare($DBversion, '1.2.1', '<')) {
        require BASEPATH . "/routes/migration/v1.2.1.php";
        flushMigrationOutput();
        $rerender = true;
    }

    if (version_compare($DBversion, '1.3.0', '<')) {
        require BASEPATH . "/routes/migration/v1.3.0.php";
        flushMigrationOutput();
        $rerender = true;
    }

    if (version_compare($DBversion, '1.3.3', '<')) {
        require BASEPATH . "/routes/migration/v1.3.3.php";
        flushMigrationOutput();
        $rerender = true;
    }

    if (version_compare($DBversion, '1.3.4', '<')) {
        require BASEPATH . "/routes/migration/v1.3.4.php";
        flushMigrationOutput();
        $rerender = true;
    }

    if (version_compare($DBversion, '1.3.6', '<')) {
        require BASEPATH . "/routes/migration/v1.3.6.php";
        flushMigrationOutput();
        $rerender = true;
    }

    if (version_compare($DBversion, '1.3.7', '<')) {
        require BASEPATH . "/routes/migration/v1.3.7.php";
        flushMigrationOutput();
        $rerender = true;
    }

    if (version_compare($DBversion, '1.3.8', '<')) {
        require BASEPATH . "/routes/migration/v1.3.8.php";
        flushMigrationOutput();
        $rerender = true;
    }

    if (version_compare($DBversion, '1.4.0', '<')) {
        require BASEPATH . "/routes/migration/v1.4.0.php";
        flushMigrationOutput();
        $rerender = true;
    }

    if (version_compare($DBversion, '1.4.1', '<')) {
        require BASEPATH . "/routes/migration/v1.4.1.php";
        flushMigrationOutput();
        $rerender = true;
    }

    if (version_compare($DBversion, '1.4.2', '<')) {
        require BASEPATH . "/routes/migration/v1.4.2.php";
        flushMigrationOutput();
        $rerender = true;
    }

    if (version_compare($DBversion, '1.5.0', '<')) {
        require BASEPATH . "/routes/migration/v1.5.0.php";
        flushMigrationOutput();
        $rerender = true;
    }

    if (version_compare($DBversion, '1.6.2', '<')) {
        require BASEPATH . "/routes/migration/v1.6.2.php";
        flushMigrationOutput();
        $rerender = false;
    }

    if (version_compare($DBversion, '1.7.0', '<')) {
        require BASEPATH . "/routes/migration/v1.7.0.php";
        flushMigrationOutput();
        $rerender = true;
    }
    if (version_compare($DBversion, '1.7.1', '<')) {
        require BASEPATH . "/routes/migration/v1.7.1.php";
        flushMigrationOutput();
        $rerender = true;
    }
    if (version_compare($DBversion, '1.8.0', '<')) {
        require BASEPATH . "/routes/migration/v1.8.0.php";
        flushMigrationOutput();
        $rerender = true;
    }
    if (version_compare($DBversion, '2.0.0', '<')) {
        require BASEPATH . "/routes/migration/v2.0.0.php";
        flushMigrationOutput();
        $rerender = true;
    }
    if (version_compare($DBversion, '2.1.0', '<')) {
        require BASEPATH . "/routes/migration/v2.1.0.php";
        flushMigrationOutput();
        $rerender = true;
    }
    if (version_compare($DBversion, '2.2.0', '<')) {
        require BASEPATH . "/routes/migration/v2.2.0.php";
        flushMigrationOutput();
        $rerender = false;
    }
    if (version_compare($DBversion, '3.0.0', '<')) {
        require BASEPATH . "/routes/migration/languages.php";
        require BASEPATH . "/routes/migration/localization.php";
        require BASEPATH . "/routes/migration/project-forms.php";
        require BASEPATH . "/routes/migration/event-forms.php";
        require BASEPATH . "/routes/migration/deadline-forms.php";
        require BASEPATH . "/routes/migration/initiative-forms.php";
        require BASEPATH . "/routes/migration/infrastructure-forms.php";
        flushMigrationOutput();
        $rerender = false;
    }

    if ($rerender) {
        echo "<p>Rerender activities, please wait ...</p>";
        flushMigrationOutput();

        renderActivities();
    }


    $osiris->system->updateOne(
        ['key' => 'last_update'],
        ['$set' => ['value' => date('Y-m-d')]],
        ['upsert' => true]
    );

    $osiris->system->updateOne(
        ['key' => 'version'],
        ['$set' => ['value' => OSIRIS_VERSION]],
        ['upsert' => true]
    );

    migrationCard(t('admin.migration_completed_successfully'), t('admin.migration_version_saved'));
    echo "</div>";
    return true;
}
