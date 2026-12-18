<?php

namespace OsirisLdapUniqueIdTests;

// Run with: php tests/ldap-unique-id.php (no LDAP server or database required).
function check($condition, $message)
{
    if (!$condition) {
        throw new \RuntimeException($message);
    }
}

if (!isset($argv[1])) {
    $cases = [
        ['name' => 'AD with no optional constants'],
        ['name' => 'AD default', 'openldap' => false],
        ['name' => 'Enabled AD account', 'control' => '512', 'expires' => '0', 'active' => true],
        ['name' => 'Disabled AD account', 'control' => '514', 'expires' => '0', 'active' => false],
        ['name' => 'Expired AD account', 'control' => '512', 'expires' => '134444735990000000', 'active' => false],
        ['name' => 'AD expiry boundary', 'control' => '512', 'expires' => '134444736000000000', 'active' => false],
        ['name' => 'Future AD expiry', 'control' => '512', 'expires' => '134444736010000000', 'active' => true],
        ['name' => 'AD never expires maximum', 'control' => '512', 'expires' => '9223372036854775807', 'active' => true],
        ['name' => 'Disabled with future expiry', 'control' => '514', 'expires' => '134444736010000000', 'active' => false],
        ['name' => 'OpenLDAP without AD attributes stays active', 'openldap' => true, 'control' => '514', 'expires' => '1', 'active' => true],
        ['name' => 'OpenLDAP default', 'openldap' => true],
        ['name' => 'OpenLDAP GUID override', 'openldap' => true, 'override' => ' GUID '],
        ['name' => 'AD GUID override', 'openldap' => false, 'override' => 'GUID'],
        ['name' => 'AD objectGUID override', 'openldap' => false, 'override' => 'objectGUID'],
        ['name' => 'AD entryUUID override', 'openldap' => false, 'override' => 'entryUUID'],
        ['name' => 'OpenLDAP custom text ID', 'openldap' => true, 'override' => 'employeeNumber'],
        ['name' => 'AD custom text ID', 'openldap' => false, 'override' => 'employeeNumber'],
        ['name' => 'Missing GUID stays missing', 'openldap' => true, 'override' => 'guid', 'missing' => true],
        ['name' => 'Empty guid stays missing', 'openldap' => true, 'override' => 'guid', 'empty_id' => true],
        ['name' => 'Empty objectguid stays missing', 'openldap' => false, 'override' => 'objectguid', 'empty_id' => true],
        ['name' => 'Empty entryuuid stays missing', 'openldap' => true, 'override' => 'entryuuid', 'empty_id' => true],
        ['name' => 'Empty employeenumber stays missing', 'openldap' => true, 'override' => 'employeenumber', 'empty_id' => true],
        ['name' => 'Whitespace text ID stays missing', 'openldap' => true, 'override' => 'entryuuid', 'blank_id' => true],
        ['name' => 'Printable binary GUID is still hex encoded', 'openldap' => true, 'override' => 'guid', 'printable' => true],
        ['name' => 'Empty override retains OpenLDAP default', 'openldap' => true, 'override' => ''],
        ['name' => 'Whitespace override retains OpenLDAP default', 'openldap' => true, 'override' => '  '],
        ['name' => 'Null override retains AD default', 'override' => null],
        ['name' => 'Boolean override retains AD default', 'openldap' => false, 'override' => false],
        ['name' => 'Numeric override retains OpenLDAP default', 'openldap' => true, 'override' => 123],
    ];
    foreach ($cases as $case) {
        $process = proc_open([PHP_BINARY, __FILE__, json_encode($case)], [
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes);
        check(is_resource($process), 'Could not start test process.');
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        check(proc_close($process) === 0 && $errors === '', $case['name'] . ': ' . $errors . $output);
        check(trim($output) === 'OK', $case['name'] . ': unexpected output: ' . $output);
    }
    echo 'LDAP unique-ID checks passed (' . count($cases) . " scenarios).\n";
    exit;
}

// Freeze the FILETIME boundary for reproducible expiration tests.
function time() { return 1800000000; }

// Namespace-local LDAP doubles also work when the real LDAP extension is loaded.
function ldap_connect($uri)
{
    $GLOBALS['ldap_connects'] = ($GLOBALS['ldap_connects'] ?? 0) + 1;
    return (object) ['uri' => $uri];
}
function ldap_set_option($connection, $option, $value) { return true; }
function ldap_bind($connection, $dn, $password) { return true; }
function ldap_unbind($connection) { return true; }
function ldap_escape($value, $ignore, $flags) { return $value; }
function ldap_error($connection) { return 'Synthetic LDAP error'; }
function ldap_search($connection, $base, $filter, $attributes, ...$options)
{
    $GLOBALS['last_requested_attributes'] = $attributes;
    return (object) ['attributes' => $attributes];
}
function ldap_parse_result($connection, $result, &$code, &$dn, &$message, &$referrals, &$controls)
{
    $code = 0;
    $dn = $message = '';
    $referrals = $controls = [];
    return true;
}
function ldap_get_entries($connection, $result)
{
    if (!empty($GLOBALS['empty_search'])) {
        return ['count' => 0];
    }
    $entry = ['dn' => 'cn=example,o=example'];
    foreach ($result->attributes as $attribute) {
        $attribute = strtolower($attribute);
        if (array_key_exists($attribute, $GLOBALS['ldap_record'])) {
            $entry[$attribute] = ['count' => 1, 0 => $GLOBALS['ldap_record'][$attribute]];
        }
    }
    $entry['count'] = count($entry) - 1;
    return ['count' => 1, 0 => $entry];
}
class Groups
{
    public static int $instances = 0;
    public function __construct() { self::$instances++; }
}
class Persons
{
    public array $queries = [];
    public array $updates = [];
    public bool $matchUsername = false;
    public function findOne($filter, $options = [])
    {
        json_encode($filter, JSON_THROW_ON_ERROR);
        if (class_exists('MongoDB\\Driver\\Query')) {
            new \MongoDB\Driver\Query($filter);
        }
        if (array_key_exists('uniqueid', $filter)) {
            check(is_string($filter['uniqueid']) && trim($filter['uniqueid']) !== '', 'Never query by an empty unique ID.');
        }
        $this->queries[] = $filter;
        if ($this->matchUsername && ($filter['username'] ?? null) === 'example') {
            return ['username' => 'example'];
        }
        if (array_key_exists('uniqueid', $filter)) {
            return ['username' => 'previous-login'];
        }
        return null;
    }
    public function updateOne($filter, $update)
    {
        json_encode([$filter, $update], JSON_THROW_ON_ERROR);
        $this->updates[] = [$filter, $update];
    }
}

$case = json_decode($argv[1], true, 512, JSON_THROW_ON_ERROR);
if (array_key_exists('openldap', $case)) {
    define('OPEN_LDAP', $case['openldap']);
}
if (array_key_exists('override', $case)) {
    define('LDAP_UNIQUE_ID_ATTRIBUTE', $case['override']);
}
foreach ([
    'LDAP_IP' => 'unused.invalid', 'LDAP_PORT' => 636, 'LDAP_USE_SSL' => true,
    'LDAP_USER' => 'cn=service,o=example', 'LDAP_PASSWORD' => 'synthetic-only',
    'LDAP_DOMAIN' => '', 'LDAP_BASEDN' => 'o=example', 'LDAP_BIND_METHOD' => 'dn',
    'LDAP_OPT_PROTOCOL_VERSION' => 17, 'LDAP_OPT_REFERRALS' => 8,
    'LDAP_OPT_NETWORK_TIMEOUT' => 20485, 'LDAP_DEREF_NEVER' => 0,
    'LDAP_CONTROL_PAGEDRESULTS' => '1.2.840.113556.1.4.319', 'LDAP_ESCAPE_FILTER' => 1,
] as $constant => $value) {
    if (!defined($constant)) {
        define($constant, $value);
    }
}

$defaultAttribute = !empty($case['openldap']) ? 'entryuuid' : 'objectguid';
$validOverride = isset($case['override']) && is_string($case['override']) && trim($case['override']) !== '';
$attribute = $validOverride ? strtolower(trim($case['override'])) : $defaultAttribute;
$userAttribute = !empty($case['openldap']) ? 'uid' : 'samaccountname';
$guid = !empty($case['printable']) ? '0123456789abcdef' : hex2bin('e31b65a7f03fdc42b6d6e31b65a7f03f');
$GLOBALS['ldap_record'] = [
    'uid' => 'example', 'samaccountname' => 'example', 'cn' => 'Example',
    'givenname' => 'Example', 'sn' => 'Person', 'mail' => 'example@example.invalid',
    'entryuuid' => '00112233-4455-6677-8899-aabbccddeeff',
    'objectguid' => hex2bin('00112233445566778899aabbccddeeff'),
    'guid' => $guid, 'employeenumber' => 'EMP-001',
];
if (isset($case['control'])) {
    $GLOBALS['ldap_record']['useraccountcontrol'] = $case['control'];
    $GLOBALS['ldap_record']['accountexpires'] = $case['expires'];
}
$expectedActive = $case['active'] ?? true;
$expected = match ($attribute) {
    'guid' => bin2hex($guid),
    'objectguid', 'entryuuid' => '00112233-4455-6677-8899-aabbccddeeff',
    'employeenumber' => 'EMP-001',
};
if (!empty($case['missing'])) {
    unset($GLOBALS['ldap_record'][$attribute]);
    $expected = null;
}

if (!empty($case['empty_id']) || !empty($case['blank_id'])) {
    $GLOBALS['ldap_record'][$attribute] = !empty($case['blank_id']) ? '  ' : '';
    $expected = null;
}

$fixture = sys_get_temp_dir() . '/osiris-ldap-' . bin2hex(random_bytes(6));
mkdir($fixture, 0700);
$previousErrorLog = ini_set('error_log', $fixture . '/errors.log');
try {
    // Load the real implementation under a namespace for mockable LDAP calls.
    // Only the namespace is added; Groups.php is an empty dependency fixture.
    $source = file_get_contents(__DIR__ . '/../php/LDAPInterface.php');
    check(str_starts_with($source, '<?php'), 'Unexpected PHP source header.');
    file_put_contents($fixture . '/LDAPInterface.php', "<?php\nnamespace OsirisLdapUniqueIdTests;\n" . substr($source, 5));
    file_put_contents($fixture . '/Groups.php', '<?php');
    require $fixture . '/LDAPInterface.php';
    $ldap = new LDAPInterface();
    $reflection = new \ReflectionObject($ldap);
    check($reflection->getProperty('uniqueid')->getValue($ldap) === $attribute, 'Selected unique-ID attribute differs.');
    check($reflection->getProperty('userkey')->getValue($ldap) === $userAttribute, 'Override changed the username attribute.');
    check($reflection->getProperty('keys')->getValue($ldap)['uniqueid'] === $attribute, 'Profile mapping does not use the override.');
    check(in_array($attribute, $ldap->attributes, true), 'LDAP does not request the selected attribute.');
    if ($validOverride && $attribute !== $defaultAttribute) {
        check(!in_array($defaultAttribute, $ldap->attributes, true), 'Old unique-ID attribute is still requested.');
    }

    $activity = $ldap->fetchUserActivity();
    check($activity[0]['is_active'] === $expectedActive, 'Activity must respect disabled/expired AD status.');
    check(in_array('accountexpires', $GLOBALS['last_requested_attributes'], true) === empty($case['openldap']), 'Request AD status attributes only for AD directories.');
    check($activity[0]['uniqueid'] === $expected, 'User activity did not normalize the ID.');
    check($activity[0]['displayname'] === 'Example', 'Bulk query must provide the preview display name.');
    json_encode(['uniqueid' => ['$nin' => array_column($activity, 'uniqueid')]], JSON_THROW_ON_ERROR);
    if (class_exists('MongoDB\\Driver\\Query')) {
        new \MongoDB\Driver\Query(['uniqueid' => ['$nin' => array_column($activity, 'uniqueid')]]);
    }

    $filtered = $ldap->fetchUsers('(cn=*)', ['mail']);
    check(in_array($attribute, $GLOBALS['last_requested_attributes'], true), 'Filtered request omitted the ID.');
    check(isset($filtered[0][$userAttribute]), 'Filtered result lost the username.');
    check(!empty($case['missing']) || isset($filtered[0][$attribute]), 'Filtered result lost the unique ID.');

    $person = $ldap->newUser('example');
    check($person['is_active'] === $expectedActive, 'Import must agree with activity status.');
    check($person['uniqueid'] === $expected, 'New profile ID differs from the activity ID.');
    $secondPerson = $ldap->newUser('example');
    check($secondPerson['uniqueid'] === $expected, 'Reused connection changed the profile ID.');
    check(Groups::$instances === 1, 'Importing multiple profiles must reuse the group catalogue.');
    check($GLOBALS['ldap_connects'] === 1, 'Importing multiple profiles must reuse the LDAP connection.');
    $_SESSION = [];
    $login = $ldap->login('example', 'synthetic-only');
    check($login['success'] && $login['uniqueid'] === $expected, 'Login ID differs from the activity ID.');

    $persons = new Persons();
    ob_start();
    try {
        $ldap->synchronizeAttributes(['mail' => 'mail'], (object) ['persons' => $persons]);
    } finally {
        ob_end_clean();
    }
    if ($expected === null) {
        check($persons->updates === [], 'Missing identity must not produce an identity-based match.');
        $persons->matchUsername = true;
        ob_start();
        try {
            $ldap->synchronizeAttributes(['mail' => 'mail'], (object) ['persons' => $persons]);
        } finally {
            ob_end_clean();
        }
        check(count($persons->updates) === 1, 'An existing username must still synchronize without an ID.');
        check($persons->updates[0][0] === ['username' => 'example'], 'Missing-ID updates must target only the matching username.');
        foreach ($persons->queries as $query) {
            check(!array_key_exists('uniqueid', $query), 'Missing-ID synchronization must not issue an identity lookup.');
        }
    } else {
        check(count($persons->updates) === 1, 'Renamed profile was not matched by ID.');
        check(in_array(['uniqueid' => $expected], $persons->queries, true), 'Identity lookup differs from login/activity IDs.');
        [$filter, $update] = $persons->updates[0];
        check($filter === ['username' => 'previous-login'], 'Matched profile username was not preserved.');
        check($update['$set']['uniqueid'] === $expected, 'Stored ID differs from the lookup ID.');
    }

    // Missing, null, empty and whitespace-only mappings must never write activity.
    foreach ([[], ['is_active' => null], ['is_active' => ''], ['is_active' => '  ']] as $mapping) {
        $statusPersons = new Persons();
        $statusPersons->matchUsername = true;
        ob_start();
        try {
            $ldap->synchronizeAttributes(['mail' => 'mail'] + $mapping, (object) ['persons' => $statusPersons]);
        } finally {
            ob_end_clean();
        }
        check(count($statusPersons->updates) === 1, 'Unmapped activity must not prevent other attributes from synchronizing.');
        check(!array_key_exists('is_active', $statusPersons->updates[0][1]['$set']), 'Unmapped activity must preserve either existing database status.');
    }
    $statusPersons = new Persons();
    $statusPersons->matchUsername = true;
    ob_start();
    try {
        $ldap->synchronizeAttributes(['mail' => 'mail', 'is_active' => 'useraccountcontrol'], (object) ['persons' => $statusPersons]);
    } finally {
        ob_end_clean();
    }
    // OpenLDAP requests a status attribute only when explicitly mapped; expiration is AD-specific here.
    $expectedMappedActive = empty($case['openldap']) ? $expectedActive : (((int)($case['control'] ?? 0) & 2) === 0);
    check($statusPersons->updates[0][1]['$set']['is_active'] === $expectedMappedActive, 'Mapped activity must respect account-control and requested AD expiration after subset filtering.');

    $groupsBeforeMissingUser = Groups::$instances;
    $missingUserLdap = new LDAPInterface();
    $GLOBALS['empty_search'] = true;
    check($missingUserLdap->newUser('missing') === null, 'Missing LDAP user must not create a profile.');
    check(Groups::$instances === $groupsBeforeMissingUser, 'Missing users must not load a group catalogue.');
    $GLOBALS['empty_search'] = false;

    $log = is_file($fixture . '/errors.log') ? file_get_contents($fixture . '/errors.log') : '';
    if (array_key_exists('override', $case) && !$validOverride) {
        check(str_contains($log, 'LDAP_UNIQUE_ID_ATTRIBUTE must be a non-empty string'), 'Invalid override must be logged without an exception.');
    } else {
        check($log === '', 'Unexpected runtime warning: ' . $log);
    }
    echo "OK\n";
} finally {
    ini_set('error_log', $previousErrorLog);
    foreach (glob($fixture . '/*') as $file) {
        unlink($file);
    }
    rmdir($fixture);
}
