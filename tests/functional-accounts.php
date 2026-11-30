<?php
// Run with: php tests/functional-accounts.php (no database required).
function checkFunctional($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
if (!isset($argv[1])) {
    // Execute the real update callback in separate processes because it bootstraps once.
    $update = function (array $values, bool $canManage) {
        $process = proc_open([PHP_BINARY, __FILE__, json_encode([$values, $canManage])], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        checkFunctional(proc_close($process) === 0 && $errors === '', 'Update callback failed: ' . $errors . $output);
        return json_decode($output, true, 512, JSON_THROW_ON_ERROR);
    };
    foreach ([true, false, 1, 0, '1', '0'] as $value) {
        $result = $update(['is_functional' => $value], true);
        checkFunctional($result['error'] === null && $result['saved']['is_functional'] === (bool) $value, 'Authorized updates must store a boolean, including unchecked form submissions.');
        $result = $update(['is_functional' => $value], false);
        checkFunctional(!array_key_exists('is_functional', $result['saved']), 'Ordinary self-edit must not change the account classification.');
    }
    checkFunctional(!array_key_exists('is_functional', $update([], true)['saved']), 'Partial updates must preserve the existing classification.');
    checkFunctional(!array_key_exists('is_functional.child', $update(['is_functional.child' => true], true)['saved']), 'Dotted updates must not bypass the protected flag.');
    foreach ([[], null, 'false', 'true', 2] as $value) {
        $result = $update(['is_functional' => $value], true);
        checkFunctional($result['error'] === 400 && $result['saved'] === [], 'Malformed flags must be rejected before writing.');
    }
}

$fixture = sys_get_temp_dir() . '/osiris-functional-' . bin2hex(random_bytes(6));
mkdir($fixture . '/php', 0700, true);
mkdir($fixture . '/data', 0700, true);
file_put_contents($fixture . '/php/Portfolio.php', '<?php class Portfolio {}');
file_put_contents($fixture . '/php/init.php', '<?php global $osiris, $Settings, $DB;');
file_put_contents($fixture . '/data/social-media.json', '{}');
define('BASEPATH', $fixture);
define('ROOTPATH', '/osiris');
define('USER_MANAGEMENT', 'AUTH');
class Route {
    public static array $routes = [];
    public static function get($path, $callback, $visibility = null) { self::$routes[$path] = $callback; }
    public static function post($path, $callback, $visibility = null) { self::$routes[$path] = $callback; }
}
class DB {
    public static function doc2Arr($value) { return $value; }
    public static function to_ObjectID($value) { return $value; }
    public function getPerson($user) { return ['username' => $user, 'hide' => false]; }
}
class Settings {
    public array $rights = [];
    public function get($key, $default = null) { return $default; }
    public function hasPermission($right) { return in_array($right, $this->rights, true); }
}
function apiLocalized($value) { return $value; }
function validateValues($values, $DB) { return $values; }
function osirisOAuthLinked($person) { return false; }
function getProfileContactMethods(...$args) { return []; }
function abortwith($status, ...$args) { throw new RuntimeException('Update rejected', $status); }
$Settings = new Settings();
$DB = new DB();
$osiris = (object) ['persons' => new class {
    public array $filter = [];
    public array $saved = [];
    public ?array $document = null;
    public function findOne($filter) {
        $this->filter = $filter;
        return !empty($this->document['is_functional']) ? null : $this->document;
    }
    public function find($filter, $options) {
        $this->filter = $filter;
        return new class extends ArrayIterator { public function toArray() { return []; } };
    }
    public function updateOne($filter, $update) {
        $this->saved = $update['$set'];
        return new class { public function getModifiedCount() { return 1; } };
    }
}];
$osiris->adminProjects = new class {
    public function find($filter, $options) {
        return new class extends ArrayIterator { public function toArray() { return []; } };
    }
};
try {
    if (isset($argv[1])) {
        [$values, $canManage] = json_decode($argv[1], true, 512, JSON_THROW_ON_ERROR);
        $Settings->rights = $canManage ? ['admin.give-right'] : [];
        $_SESSION = ['username' => 'technical-admin'];
        $_POST = ['values' => $values];
        require __DIR__ . '/../routes/users.php';
        $error = null;
        ob_start();
        try {
            Route::$routes['/crud/users/update/(.*)']('technical-admin');
        } catch (RuntimeException $exception) {
            $error = $exception->getCode();
        }
        ob_end_clean();
        echo json_encode(['saved' => $osiris->persons->saved, 'error' => $error]);
    } else {
        // The Portfolio must ignore requests to include functional accounts.
        require __DIR__ . '/../routes/api/portfolio.php';
        $_GET = ['include_functional' => 'true'];
        ob_start();
        Route::$routes['/portfolio/persons']();
        $response = json_decode(ob_get_clean(), true);
        checkFunctional($osiris->persons->filter === ['hide' => ['$ne' => true], 'is_functional' => ['$ne' => true]], 'Portfolio must always exclude functional accounts.');
        checkFunctional(is_array($response), 'Portfolio callback must still produce JSON.');
        foreach (['/portfolio/(unit|person)/([^/]*)/teaching', '/portfolio/(unit|person|topic)/([^/]*)/projects'] as $route) {
            foreach ([null, ['username' => 'technical-admin', 'is_functional' => true]] as $person) {
                $osiris->persons->document = $person;
                ob_start();
                Route::$routes[$route]('person', '0123456789abcdef01234567');
                $response = json_decode(ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
                checkFunctional(http_response_code() === 404 && $response['msg'] === 'Person not found', 'Missing or functional persons must stop teaching/project queries with a 404 response.');
                checkFunctional($osiris->persons->filter['is_functional'] === ['$ne' => true], 'Person detail queries must exclude functional accounts.');
            }
        }
        echo "Functional account checks passed.\n";
    }
} finally {
    unlink($fixture . '/php/Portfolio.php');
    unlink($fixture . '/php/init.php');
    unlink($fixture . '/data/social-media.json');
    rmdir($fixture . '/php');
    rmdir($fixture . '/data');
    rmdir($fixture);
}
