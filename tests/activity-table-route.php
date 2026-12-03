<?php
// Execute real API callbacks with an isolated bootstrap; no live database required.
if (!isset($argv[1])) {
    foreach (['paged', 'print', 'unrestricted', 'export', 'embedded', 'personal'] as $scenario) {
        $process = proc_open([PHP_BINARY, __FILE__, $scenario], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $output = stream_get_contents($pipes[1]); $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        if (proc_close($process) !== 0 || $error !== '') throw new RuntimeException($scenario . ': ' . $output . $error);
        $result = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
        if ($result['repairs'] !== 1 || $result['repairFilter'] !== ['rendered' => ['$exists' => false]]) throw new RuntimeException('Missing render-data repair was removed or changed.');
        if (in_array($scenario, ['paged', 'print', 'unrestricted', 'export'], true)) {
            if ($result['response']['recordsTotal'] !== 200 || $result['response']['draw'] !== 3) throw new RuntimeException('Paged response contract changed.');
            $limits = array_values(array_filter($result['pipeline'], fn($stage) => isset($stage['$limit'])));
            if ($scenario !== 'export' ? $limits !== [['$limit' => 10]] : $limits !== []) throw new RuntimeException('Page/export bounds incorrect.');
            $expectedScope = $scenario === 'unrestricted' ? [] : ['$and' => [['type' => ['$in' => ['publication']]]]];
            if ($result['scope'] !== $expectedScope) throw new RuntimeException('Permission scope changed.');
            $projection = array_values(array_filter($result['pipeline'], fn($stage) => isset($stage['$project'])))[0]['$project'];
            if ($scenario !== 'export' && $projection['activity'] !== ($scenario === 'print' ? '$rendered.print' : '$rendered.web')) throw new RuntimeException('User display preference changed.');
        } elseif (!isset($result['response']['count']) || isset($result['response']['recordsTotal'])) {
            throw new RuntimeException('Existing personal or embedded tables were switched to server-side mode.');
        }
    }
    echo "Activity table route checks passed (render repair, permissions, export and legacy modes).\n";
    exit;
}
$repository = dirname(__DIR__);
$fixture = sys_get_temp_dir() . '/osiris-activity-table-' . bin2hex(random_bytes(6));
mkdir($fixture . '/php', 0700, true);
file_put_contents($fixture . '/php/init.php', '<?php global $osiris, $Settings, $USER;');
file_put_contents($fixture . '/php/ApiClient.php', '<?php class ApiClient {}');
file_put_contents($fixture . '/php/CustomFields.php', '<?php class CustomFields {}');
file_put_contents($fixture . '/php/Document.php', '<?php // No formatting is needed in this fixture.');
file_put_contents($fixture . '/php/Render.php', '<?php function renderActivities($filter, $return = false) { $GLOBALS["repairs"]++; $GLOBALS["repairFilter"] = $filter; $GLOBALS["ready"] = true; }');
file_put_contents($fixture . '/php/activity_table.php', '<?php require ' . var_export($repository . '/php/activity_table.php', true) . ';');
define('BASEPATH', $fixture); define('ROOTPATH', '/osiris');
class Route {
    public static array $routes = [];
    public static function get($path, $callback, $visibility = null) { self::$routes[$path] = $callback; }
    public static function post($path, $callback, $visibility = null) {}
}
class Settings {
    public function get($key) { return null; }
    public function getActivityFilter($filter) { return $GLOBALS['argv'][1] === 'unrestricted' ? [] : ['type' => ['$in' => ['publication']]]; }
}
$Settings = new Settings(); $USER = ['display_activities' => $argv[1] === 'print' ? 'print' : 'web'];
$osiris = (object) ['activities' => new class {
    public array $pipeline = [];
    public array $scope = [];
    public function countDocuments($scope) { $this->scope = $scope; return 200; }
    public function aggregate($pipeline, $options = []) {
        if (!$GLOBALS['ready']) throw new RuntimeException('Read happened before render-data repair.');
        $this->pipeline = $pipeline;
        return new class {
            public function toArray() { return [['id' => '1', 'activity' => 'Repaired activity']]; }
            public function getIterator() { return new ArrayIterator($this->toArray()); }
        };
    }
}];
// Legacy streaming uses foreach directly.
$osiris->activities = new class($osiris->activities) {
    public function __construct(public $inner) {}
    public function countDocuments($filter) { return $this->inner->countDocuments($filter); }
    public function aggregate($pipeline, $options = []) {
        $result = $this->inner->aggregate($pipeline, $options);
        return new class($result->toArray()) extends ArrayIterator { public function toArray() { return $this->getArrayCopy(); } };
    }
};
$_SESSION = ['username' => 'member', 'loggedin' => true];
$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
$_GET = ['page' => match ($argv[1]) { 'embedded' => 'all-activities', 'personal' => 'my-activities', default => 'activities' }, 'server_side' => '1', 'draw' => '3', 'length' => '10'];
if ($argv[1] === 'export') $_GET['table_export'] = '1';
$repairs = 0; $repairFilter = []; $ready = false;
try {
    require $repository . '/routes/api/api.php';
    ob_start(); Route::$routes['/api/all-activities'](); $response = json_decode(ob_get_clean(), true, 512, JSON_THROW_ON_ERROR);
    echo json_encode(['response' => $response, 'repairs' => $repairs, 'repairFilter' => $repairFilter, 'scope' => $osiris->activities->inner->scope, 'pipeline' => $osiris->activities->inner->pipeline]);
} finally {
    foreach (glob($fixture . '/php/*') as $file) unlink($file);
    rmdir($fixture . '/php'); rmdir($fixture);
}
