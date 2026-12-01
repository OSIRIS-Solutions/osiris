<?php

// Local server access authorizes this command. Never expose it as an HTTP endpoint.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/php/MigrationCli.php';

try {
    $options = migrationCliOptions(array_slice($argv, 1));
} catch (InvalidArgumentException $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(2);
}

if ($options['help']) {
    echo <<<'HELP'
Usage: php /path/to/osiris/bin/migrate.php [--status] [--lang=en|de]

Run the installed database migrations for the deployed OSIRIS release.
Uses CONFIG.php next to the application, independently of the working directory.
No OSIRIS user account or CRON_SECRET is required; local server access is required.

  --status      Show installed and target versions without changing data.
  --lang=en|de  Language of the migration report (default: en).
  --help, -h    Show this help without loading configuration or the database.

Exit codes: 0 = success / already current, 1 = failure, 2 = invalid arguments.
Save the report: php bin/migrate.php > migration.log 2>&1
This command migrates the database; deploy the new application files first.

HELP;
    exit(0);
}

error_reporting(E_ALL);
ini_set('display_errors', 'stderr');
date_default_timezone_set('Europe/Berlin');
set_time_limit(0);
define('BASEPATH', dirname(__DIR__));
define('OSIRIS_CLI_MIGRATION', true);
chdir(BASEPATH);

$outputLevel = ob_get_level();
$finished = false;
// Legacy configuration and migration files can call exit/die instead of throwing.
register_shutdown_function(static function () use (&$finished) {
    if (!$finished) {
        fwrite(STDERR, "Migration stopped before completion.\n");
        exit(1);
    }
});
try {
    if (!is_file(BASEPATH . '/CONFIG.php')) {
        throw new RuntimeException('CONFIG.php is missing. Configure this OSIRIS installation first.');
    }
    if (!class_exists('MongoDB\\Driver\\Manager')) {
        throw new RuntimeException(
            "The MongoDB PHP extension is not loaded in this CLI PHP.\n"
            . 'PHP binary: ' . PHP_BINARY . "\n"
            . 'Loaded php.ini: ' . (php_ini_loaded_file() ?: '(none)') . "\n"
            . "Enable the mongodb extension for this PHP installation, or use the PHP binary configured for OSIRIS.\n"
            . 'Check the CLI configuration with php --ini and php --ri mongodb.'
        );
    }
    // Older configurations may derive BASE_URL from HTTP_HOST. No HTTP request is made.
    $_SERVER['HTTP_HOST'] = 'localhost';
    $_SERVER['REQUEST_URI'] = '/migrate';
    $_SESSION = [];
    $_GET = ['lang' => $options['lang']];
    require BASEPATH . '/CONFIG.php';
    require BASEPATH . '/CONFIG.fallback.php';
    require BASEPATH . '/version.php';
    define('CURRENTYEAR', (int) date('Y'));
    define('CURRENTMONTH', (int) date('n'));
    define('CURRENTQUARTER', (int) ceil(CURRENTMONTH / 3));
    require BASEPATH . '/php/localization.php';
    require BASEPATH . '/php/_config.php';
    require BASEPATH . '/php/DB.php';
    require BASEPATH . '/php/DatabaseMigration.php';

    $DB = new DB();
    $osiris = $DB->db;
    $installed = databaseMigrationVersion($osiris);
    echo 'Database: ' . DB_NAME . "\n";
    echo 'Installed version: ' . $installed . "\n";
    echo 'Target version: ' . OSIRIS_VERSION . "\n";
    if ($options['status']) {
        echo 'Migration required: ' . ($installed === OSIRIS_VERSION ? 'no' : 'yes') . "\n";
        $finished = true;
        exit(0);
    }

    require BASEPATH . '/php/init.php';
    require BASEPATH . '/php/Render.php';
    // Keep progress streaming while the same migration files render HTML for the browser.
    ob_start('migrationCliText');
    runDatabaseMigration();
    ob_end_flush();
    $finished = true;
    exit(0);
} catch (Throwable $error) {
    while (ob_get_level() > $outputLevel) ob_end_flush();
    fwrite(STDERR, 'Migration failed: ' . $error->getMessage() . "\n");
    $finished = true;
    exit(1);
}
