<?php

/** Shared database migrations for the admin page and the local CLI command. */
function migrationCard(string $title, string $text, $count = null, ?string $label = null, array $additionalStats = [])
{
    echo '<div class="migration-card">';
    echo '<h3 class="migration-ok">✓ ' . e($title) . '</h3>';
    echo '<p>' . e($text) . '</p>';

    $stats = $additionalStats;
    if ($count !== null) {
        array_unshift($stats, ['count' => $count, 'label' => $label ?? 'documents updated']);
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

    echo "<h1>" . strtr('Migrating OSIRIS to Version <span class="version">{{osiris_version}}</span>', ['{{osiris_version}}' => OSIRIS_VERSION]) . "</h1>";
    flushMigrationOutput();

    if ($DBversion === OSIRIS_VERSION) {
        migrationCard(
            'Everything is up to date',
            'No migration steps were required. OSIRIS is already using the latest database schema and configuration.'
        );
        echo '</div>';
        return false;
    }

    ?>
    <h2>Database migration report</h2>
    <p class="migration-muted">
        OSIRIS is updating required database structures for the current version. Existing data is preserved and adapted where necessary.
    </p>
<?php

    echo '<p class="migration-muted">' . e(strtr('Migration from {{from}} to {{to}} · {{date}}', ['{{from}}' => $DBversion, '{{to}}' => OSIRIS_VERSION, '{{date}}' => date('c')])) . '</p>';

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
        require BASEPATH . "/routes/migration/activity-forms.php";
        require BASEPATH . "/routes/migration/project-forms.php";
        require BASEPATH . "/routes/migration/event-forms.php";
        require BASEPATH . "/routes/migration/deadline-forms.php";
        require BASEPATH . "/routes/migration/initiative-forms.php";
        require BASEPATH . "/routes/migration/infrastructure-forms.php";
        require BASEPATH . "/routes/migration/funding-organizations.php";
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

    migrationCard('Migration completed successfully.', 'The database version and update date have been saved.');
    echo "</div>";
    return true;
}
