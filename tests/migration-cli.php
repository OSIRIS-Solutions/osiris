<?php
// Run: php tests/migration-cli.php. Uses a temporary installation with no MongoDB connection.
error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) return false;
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$repository = dirname(__DIR__);
$root = sys_get_temp_dir() . '/osiris-migration-cli-' . bin2hex(random_bytes(6));
$checks = 0;
function check($condition, $message) {
    global $checks;
    $checks++;
    if (!$condition) throw new RuntimeException($message);
}
function command(array $arguments, bool $withoutIni = false): array {
    global $root;
    $process = proc_open([PHP_BINARY, ...($withoutIni ? ['-n'] : []), $root . '/bin/migrate.php', ...$arguments], [
        0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w'],
    ], $pipes, sys_get_temp_dir());
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]); fclose($pipes[2]);
    return [proc_close($process), $stdout, $stderr];
}
function state(array $value): void {
    global $root;
    file_put_contents($root . '/state.json', json_encode($value));
    file_put_contents($root . '/steps.log', '');
}
function cleanup(string $path): void {
    if (is_dir($path) && !is_link($path)) {
        foreach (new FilesystemIterator($path) as $entry) cleanup($entry->getPathname());
        rmdir($path);
    } else {
        unlink($path);
    }
}

try {
    foreach (['bin', 'php', 'routes/migration'] as $directory) mkdir($root . '/' . $directory, 0700, true);
    foreach (['bin/migrate.php', 'php/MigrationCli.php', 'php/DatabaseMigration.php', 'routes/migration/v3.0.0.php',
        'php/localization.php', 'php/Language.php', 'php/LanguageOverrides.php', 'php/init.php'] as $file) {
        copy($repository . '/' . $file, $root . '/' . $file);
    }
    symlink($repository . '/lang', $root . '/lang');
    copy(__DIR__ . '/fixtures/migration-cli-database.php', $root . '/php/DB.php');
    foreach (['Settings', 'Groups', 'Categories', 'JSON', 'Render'] as $file) {
        file_put_contents($root . '/php/' . $file . '.php', '<?php');
    }
    file_put_contents($root . '/php/_config.php', '<?php function e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, "UTF-8"); }');
    file_put_contents($root . '/CONFIG.fallback.php', '<?php');
    file_put_contents($root . '/version.php', '<?php define("OSIRIS_VERSION", "3.0.0");');

    [$code, $out, $err] = command(['--help']);
    check($code === 0 && str_contains($out, 'Usage:') && $err === '', 'Help works without configuration.');
    [$code, $out, $err] = command(['--lang=invalid']);
    check($code === 2 && $out === '' && str_contains($err, 'Unknown option'), 'Invalid arguments exit before bootstrap.');
    [$code, $out, $err] = command([]);
    check($code === 1 && str_contains($err, 'CONFIG.php is missing'), 'Missing configuration returns a failure.');

    file_put_contents($root . '/CONFIG.php', '<?php define("DB_NAME", "isolated-test"); define("ROOTPATH", "/osiris"); define("OSIRIS_BASE_LANGUAGE", "en");');
    [$code, $out, $err] = command(['--status'], true);
    check($code === 1 && str_contains($err, 'MongoDB PHP extension is not loaded') && str_contains($err, PHP_BINARY), 'A missing CLI MongoDB extension reports the PHP binary and actionable configuration guidance.');
    $steps = ['languages', 'localization', 'activity-forms', 'project-forms', 'event-forms', 'deadline-forms', 'initiative-forms', 'cooperation-forms', 'infrastructure-forms', 'funding-organizations'];
    foreach ($steps as $step) {
        file_put_contents($root . '/routes/migration/' . $step . '.php', '<?php file_put_contents(BASEPATH . "/steps.log", ' . var_export($step . "\n", true) . ', FILE_APPEND); migrationCard("' . $step . '", "Completed", 0);');
    }

    state(['version' => '2.2.0']);
    $before = file_get_contents($root . '/state.json');
    [$code, $out, $err] = command(['--status']);
    check($code === 0 && str_contains($out, 'Migration required: yes') && $err === '', 'Status works from another working directory, without a user or cron secret.');
    check(file_get_contents($root . '/state.json') === $before && file_get_contents($root . '/steps.log') === '', 'Status does not write or run migrations.');

    [$code, $out, $err] = command(['--lang=de']);
    check($code === 0 && $err === '', 'CLI executes with no user, no HTTP server and no cron secret: ' . $err);
    check(str_contains($out, 'Migration completed successfully.') && !str_contains($out, '<div'), 'The shared report stays English even with --lang=de and is converted to plain text.');
    check(file_get_contents($root . '/steps.log') === implode("\n", $steps) . "\n", 'CLI executes all 3.0 steps in the existing order.');
    $after = json_decode(file_get_contents($root . '/state.json'), true);
    check($after['version'] === '3.0.0' && isset($after['last_update']), 'Successful migration saves version and update date.');

    // Run the real activity migration inside the full upgrade, with a damaged definition.
    $activityStep = file_get_contents($root . '/routes/migration/activity-forms.php');
    copy($repository . '/routes/migration/activity-forms.php', $root . '/routes/migration/activity-forms.php');
    file_put_contents($root . '/php/Modules.php', '<?php class Modules { public $all_modules = []; }');
    $brokenForms = [['_id' => 'broken', 'id' => 'broken', 'modules' => 'invalid']];
    state(['version' => '2.2.0', 'activityTypes' => $brokenForms]);
    [$code, $out, $err] = command(['--lang=de']);
    $afterWarning = json_decode(file_get_contents($root . '/state.json'), true);
    check($code === 0 && $err === '' && $afterWarning['version'] === '3.0.0', 'Unresolved activity forms do not leave the installation blocked on the old version.');
    check(str_contains($out, 'the upgrade continues') && str_contains($out, 'broken') && str_contains($out, 'Migration completed successfully.'), 'The complete upgrade reports the damaged form and still completes successfully.');
    check($afterWarning['activityTypes'] === $brokenForms, 'A damaged form is preserved for later manual repair.');
    file_put_contents($root . '/routes/migration/activity-forms.php', $activityStep);

    $before = file_get_contents($root . '/state.json');
    [$code, $out, $err] = command([]);
    check($code === 0 && str_contains($out, 'Everything is up to date') && $err === '', 'Already current installations exit successfully.');
    check(file_get_contents($root . '/state.json') === $before, 'An already current database is unchanged.');

    file_put_contents($root . '/version.php', '<?php define("OSIRIS_VERSION", "3.0.1");');
    state(['version' => '3.0.0']);
    [$code, $out, $err] = command(['--status']);
    check($code === 0 && json_decode(file_get_contents($root . '/state.json'), true) === ['version' => '3.0.0'], 'Patch status does not automatically advance the version.');
    [$code, $out, $err] = command([]);
    check($code === 0 && $err === '' && json_decode(file_get_contents($root . '/state.json'), true)['version'] === '3.0.1', 'A patch upgrade is handled by the shared runner.');
    check(file_get_contents($root . '/steps.log') === '', 'Patch upgrades do not repeat major-version migrations.');
    file_put_contents($root . '/version.php', '<?php define("OSIRIS_VERSION", "3.0.0");');

    file_put_contents($root . '/routes/migration/project-forms.php', '<?php throw new RuntimeException("Simulated migration failure");');
    state(['version' => '2.2.0']);
    [$code, $out, $err] = command([]);
    check($code === 1 && str_contains($err, 'Simulated migration failure'), 'A failed step reports an error on stderr with exit code 1.');
    check(json_decode(file_get_contents($root . '/state.json'), true) === ['version' => '2.2.0'], 'Failure does not advance version or last_update.');
    check(file_get_contents($root . '/steps.log') === "languages\nlocalization\nactivity-forms\n", 'Later steps are not run after a failure.');
    check(!str_contains($out, 'Migration completed successfully'), 'A failed run never prints success.');

    file_put_contents($root . '/routes/migration/project-forms.php', '<?php exit("Simulated legacy exit");');
    state(['version' => '2.2.0']);
    [$code, $out, $err] = command([]);
    check($code === 1 && str_contains($err, 'stopped before completion'), 'A legacy exit/die cannot accidentally report success to deployment tools.');
    check(json_decode(file_get_contents($root . '/state.json'), true) === ['version' => '2.2.0'], 'A legacy exit does not advance the installed version.');

    unlink($root . '/routes/migration/project-forms.php');
    state(['version' => '2.2.0']);
    [$code, $out, $err] = command([]);
    check($code === 1 && json_decode(file_get_contents($root . '/state.json'), true)['version'] === '2.2.0', 'A missing migration file fails without saving the target version.');

    foreach ([[], ['version' => '3.1.0'], ['version' => 'invalid']] as $initial) {
        state($initial);
        [$code, $out, $err] = command([]);
        check($code === 1 && $err !== '', 'Uninstalled, newer and invalid database versions are rejected.');
        check(json_decode(file_get_contents($root . '/state.json'), true) === $initial && file_get_contents($root . '/steps.log') === '', 'Rejected versions remain unchanged.');
    }

    require $repository . '/php/MigrationCli.php';
    check(migrationCliText('<h3>A &amp; B</h3><div><strong>0</strong><span>Preserved</span></div>') === "A & B\n0 Preserved\n", 'Text rendering keeps counts separated from labels and decodes entities.');
    echo "Migration CLI tests passed ($checks checks).\n";
} finally {
    if (is_dir($root)) cleanup($root);
}
