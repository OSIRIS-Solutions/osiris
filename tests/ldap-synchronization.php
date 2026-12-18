<?php

namespace LdapSynchronizationTests;

// Run with: php tests/ldap-synchronization.php (no LDAP, database or HTTP server required).
function check($condition, $message)
{
    if (!$condition) {
        throw new \RuntimeException($message);
    }
}
function t($key, ...$args) { return $key; }
function session_status() { return $GLOBALS['sessionActive'] ? PHP_SESSION_ACTIVE : PHP_SESSION_NONE; }
function session_write_close()
{
    check($GLOBALS['sessionActive'], 'Do not close an inactive session.');
    $GLOBALS['sessionActive'] = false;
    $GLOBALS['sessionCloses']++;
    return true;
}
function getUsers()
{
    check(!$GLOBALS['sessionActive'], 'Release the session before the bulk LDAP query.');
    $GLOBALS['bulkQueries']++;
    return $GLOBALS['previewUsers'];
}
function newUser($username)
{
    throw new \RuntimeException('Do not open a new LDAP connection via the global newUser helper.');
}
function renderCurrentUnits($person) {}
function abortwith($status, ...$args) { throw new \RuntimeException('Permission denied', $status); }
class Route
{
    public static array $routes = [];
    public static function get($path, $callback, $visibility = null) {}
    public static function post($path, $callback, $visibility = null) { self::$routes[$path] = $callback; }
}
class Settings
{
    public bool $allowed = true;
    public function get($key, $default = null) { return $default; }
    public function hasPermission($right) { return $this->allowed; }
}
class FakeDB
{
    public array $people = [];
    public array $ids = [];
    public function getPerson($username) { return $this->people[$username] ?? null; }
    public function getPersonByUniqueID($id)
    {
        check(is_string($id) && trim($id) !== '', 'Preview must never look up empty IDs.');
        return $this->ids[$id] ?? null;
    }
    public function getNameFromId($username) { return $username; }
}
class Collection
{
    public array $inserted = [];
    public array $queries = [];
    public function find($filter, $options = [])
    {
        $this->queries[] = $filter;
        return new class extends \ArrayIterator {
            public function toArray() { return []; }
        };
    }
    public function insertOne($person) { $this->inserted[] = $person; }
}
class LDAPInterface
{
    public static int $instances = 0;
    public static array $requested = [];
    public function __construct()
    {
        check(!$GLOBALS['sessionActive'], 'Release the session before opening LDAP.');
        self::$instances++;
    }
    public function newUser($username)
    {
        self::$requested[] = $username;
        if ($username === 'missing') {
            return null;
        }
        return ['username' => $username, 'displayname' => 'LDAP ' . $username];
    }
}

$fixture = sys_get_temp_dir() . '/osiris-ldap-sync-' . bin2hex(random_bytes(6));
mkdir($fixture . '/php', 0700, true);
file_put_contents($fixture . '/php/init.php', '<?php global $DB, $Settings, $osiris, $USER;');
file_put_contents($fixture . '/php/_login.php', '<?php');
file_put_contents($fixture . '/php/Render.php', '<?php');
file_put_contents($fixture . '/header.php', '<?php');
file_put_contents($fixture . '/footer.php', '<?php');
define('BASEPATH', $fixture);
define('ROOTPATH', '/osiris');
$DB = new FakeDB();
$Settings = new Settings();
$osiris = (object) ['persons' => new Collection(), 'guestAccounts' => new Collection()];
$USER = ['username' => 'admin', 'displayname' => 'Administrator', 'is_active' => true];
$admin = $USER;
$sessionActive = true;
$sessionCloses = 0;
$bulkQueries = 0;
$previewUsers = [];

function preview(array $people, bool $activeSession = true)
{
    global $DB, $Settings, $osiris, $USER;
    $GLOBALS['previewUsers'] = $people;
    $GLOBALS['sessionActive'] = $activeSession;
    $GLOBALS['sessionCloses'] = 0;
    $GLOBALS['bulkQueries'] = 0;
    $_GET = ['action' => 'synchronize'];
    ob_start();
    try {
        include BASEPATH . '/preview.php';
        $html = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    check($GLOBALS['bulkQueries'] === 1, 'Preview must perform one bulk LDAP lookup.');
    check($GLOBALS['sessionCloses'] === (int) $activeSession, 'Preview must close only active sessions.');
    return [$actions ?? [], $html];
}

function importUsers(array $names, bool $activeSession = true)
{
    global $osiris;
    $GLOBALS['sessionActive'] = $activeSession;
    $GLOBALS['sessionCloses'] = 0;
    LDAPInterface::$instances = 0;
    LDAPInterface::$requested = [];
    $osiris->persons->inserted = [];
    $_POST = ['add' => $names];
    ob_start();
    try {
        Route::$routes['/(synchronize-users|admin/ldap-users)']('synchronize-users');
    } finally {
        ob_end_clean();
    }
}

try {
    // Execute the real view and route callback, with namespace-local external services.
    $previewSource = file_get_contents(__DIR__ . '/../pages/synchronize-users.php');
    file_put_contents($fixture . '/preview.php', "<?php\nnamespace LdapSynchronizationTests;\n" . substr($previewSource, 5));
    // Each callback invocation represents a fresh HTTP request; reload its fixture globals.
    $routeSource = str_replace('include_once BASEPATH . "/php/init.php";', 'include BASEPATH . "/php/init.php";', file_get_contents(__DIR__ . '/../routes/users.php'));
    eval('namespace LdapSynchronizationTests; ?>' . $routeSource);

    $manyUsers = [];
    for ($i = 0; $i < 100; $i++) {
        $manyUsers[] = ['username' => 'new' . $i, 'uniqueid' => null, 'displayname' => 'LDAP name ' . $i, 'is_active' => true];
    }
    [$actions, $html] = preview($manyUsers);
    check(count($actions['add']) === 100, 'New users without unique IDs must not reuse a previous database match.');
    check($actions['add']['new99'] === 'LDAP name 99', 'Preview must reuse the bulk result display name.');
    check(LDAPInterface::$instances === 0, 'Preview must not open per-user LDAP connections.');
    check($osiris->persons->inserted === [], 'Preview must not import profiles.');
    check($USER === $admin, 'Preview must preserve the authenticated administrator.');

    // Simulate the original failure: an existing admin has an empty ID.
    $DB->ids = ['' => $admin, '  ' => $admin];
    $DB->people = ['existing-no-id' => ['username' => 'existing-no-id', 'displayname' => 'Correct person', 'is_active' => true]];
    [$actions] = preview([
        ['username' => 'empty-id', 'uniqueid' => '', 'is_active' => true],
        ['username' => 'blank-id', 'uniqueid' => '  ', 'is_active' => true],
        ['username' => 'missing-id', 'is_active' => true],
        ['username' => 'existing-no-id', 'uniqueid' => '', 'is_active' => true],
    ]);
    check($actions['unchanged'] === ['existing-no-id' => 'Correct person'], 'Empty IDs must match only by username, never the admin.');
    check(array_keys($actions['add']) === ['empty-id', 'blank-id', 'missing-id'], 'Unmatched usernames must remain new profiles.');
    $removalQuery = $osiris->persons->queries[count($osiris->persons->queries) - 1];
    check($removalQuery['uniqueid']['$nin'] === [], 'Removed-account detection must not treat blank IDs as shared identities.');
    check($USER === $admin, 'Empty IDs must not overwrite the authenticated administrator.');

    $existing = ['username' => 'existing', 'displayname' => 'Database name', 'is_active' => true];
    $inactive = ['username' => 'inactive', 'displayname' => 'Inactive name', 'is_active' => false];
    $DB->people = ['existing' => $existing, 'inactive' => $inactive];
    $DB->ids = ['known-id' => $existing];
    [$actions] = preview([
        ['username' => 'renamed', 'uniqueid' => 'known-id', 'displayname' => 'New LDAP name', 'is_active' => true],
        ['username' => 'without-id', 'uniqueid' => null, 'is_active' => true],
        ['username' => 'existing', 'uniqueid' => null, 'is_active' => true],
        ['username' => 'another-new', 'uniqueid' => null, 'is_active' => true],
        ['username' => 'inactive', 'uniqueid' => null, 'is_active' => true],
    ], false);
    check($actions['unchanged']['renamed'] === 'Database name', 'Existing unique-ID match must keep its database display name.');
    check($actions['unchanged']['existing'] === 'Database name', 'Username matching must still work without a unique ID.');
    check($actions['add'] === ['without-id' => 'without-id', 'another-new' => 'another-new'], 'Missing IDs must neither carry over matches nor trigger LDAP lookups.');
    check($actions['reactivate']['inactive'] === 'Inactive name', 'Reactivation classification must be preserved.');
    check($USER === $admin, 'Mixed preview must not overwrite the authenticated administrator.');

    $DB->people = ['already' => $existing];
    importUsers(['already', 'new-one', 'missing', 'new-two']);
    check($sessionCloses === 1, 'Import must release an active session.');
    check(LDAPInterface::$instances === 1, 'Batch import must share one LDAP connection.');
    check(LDAPInterface::$requested === ['new-one', 'missing', 'new-two'], 'Existing profiles must be skipped; a missing LDAP user must not stop later imports.');
    check(array_column($osiris->persons->inserted, 'username') === ['new-one', 'new-two'], 'Only successfully read profiles may be imported.');
    check($USER === $admin, 'Import must preserve the authenticated administrator.');

    importUsers(['already']);
    check(LDAPInterface::$instances === 0, 'Do not connect to LDAP when every selected profile already exists.');
    importUsers([]);
    check(LDAPInterface::$instances === 0, 'Empty import must not connect to LDAP.');
    importUsers(['new-one'], false);
    check($sessionCloses === 0 && LDAPInterface::$instances === 1, 'An already closed session must not be closed again.');

    $Settings->allowed = false;
    try {
        importUsers(['new-one']);
        throw new \RuntimeException('Unauthorized import was accepted.');
    } catch (\RuntimeException $error) {
        check($error->getCode() === 403, 'Import must enforce the existing permission check.');
    }
    check($sessionCloses === 0 && LDAPInterface::$instances === 0 && $osiris->persons->inserted === [], 'Rejected requests must not release sessions or access LDAP/database writes.');
    echo "LDAP synchronization preview and import checks passed.\n";
} finally {
    foreach (glob($fixture . '/php/*') as $file) {
        unlink($file);
    }
    foreach (glob($fixture . '/*') as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    rmdir($fixture . '/php');
    rmdir($fixture);
}
