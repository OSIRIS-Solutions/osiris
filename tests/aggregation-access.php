<?php

// Exercise the real endpoint authorization and API-client authenticator together.
ob_start(); require __DIR__ . '/initiatives.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
require BASEPATH . '/php/ApiClient.php';
$apiSource = str_replace("\r\n", "\n", file_get_contents(BASEPATH . '/routes/api/api.php'));
foreach (['apikey_check', 'return_permission_denied'] as $function) {
    $start = strpos($apiSource, 'function ' . $function . '(');
    eval(substr($apiSource, $start, strpos($apiSource, "\n}\n", $start) + 3 - $start));
}
$start = strpos($apiSource, "Route::post('/api/aggregate'");
$routeSource = substr($apiSource, $start);
$routeSource = str_replace('include_once BASEPATH . "/php/init.php";', 'global $osiris, $Settings;', $routeSource);
$routeSource = str_replace("file_get_contents('php://input')", '$GLOBALS[\'aggregationRequestBody\']', $routeSource);
$routeSource = str_replace('die;', 'return;', $routeSource);
eval($routeSource);
$osiris = new class {
    public $apiClients;
    public int $queries = 0;
    public function selectCollection($name) {
        return new class($this) {
            public function __construct(private $database) {}
            public function aggregate($pipeline, $options) {
                $this->database->queries++;
                return new ArrayIterator([['result' => 'allowed']]);
            }
        };
    }
};
$osiris->apiClients = new MemoryCollection(); DB::$database = $osiris;
$clientId = new MongoDB\BSON\ObjectId();
$client = ['_id' => $clientId, 'client_id' => 'osc_aggregate_test', 'enabled' => true,
    'key_hash' => password_hash('aggregate-secret', PASSWORD_DEFAULT), 'surfaces' => ['api'], 'scopes' => ['aggregate.execute']];
$osiris->apiClients->insertOne($client);
$aggregationRequestBody = json_encode(['collection' => 'activities', 'pipeline' => []]);
$callback = Route::$routes['POST /api/aggregate'][0];
$request = static function (bool $session, array $permissions, bool $credentials, bool $expected) use ($callback, $osiris, $Settings) {
    $_SESSION = $session ? ['loggedin' => true, 'username' => 'reviewer'] : [];
    $_SERVER = ['HTTP_HOST' => 'example.test', 'HTTP_SEC_FETCH_SITE' => 'same-origin'];
    $_GET = [];
    if ($credentials) {
        $_SERVER['HTTP_X_OSIRIS_CLIENT_ID'] = 'osc_aggregate_test';
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer aggregate-secret';
    }
    $Settings->permissions = $permissions;
    http_response_code(200); $before = $osiris->queries;
    $level = error_reporting(); ob_start(); $callback(); $response = json_decode(ob_get_clean(), true); error_reporting($level);
    check(($osiris->queries === $before + 1) === $expected, 'Only an authorized session or explicitly scoped client can query the database.');
    check($expected ? ($response['ok'] === true && http_response_code() === 200)
        : (http_response_code() === 403 && $response['status'] === 403), 'Authorization failures return HTTP/JSON 403 before running a pipeline.');
};
$request(true, ['aggregate.see'], false, true);
$request(true, [], false, false);
$request(true, ['documents.manage'], false, false);
$request(false, ['aggregate.see'], false, false);
$request(false, [], true, true);
$request(true, [], true, true); // Explicit client authorization can accompany a lower-privileged session.
$osiris->apiClients->updateOne(['_id' => $clientId], ['$set' => ['scopes' => ['activities.read']]]);
$request(false, [], true, false);
$request(true, [], true, false);
$osiris->apiClients->updateOne(['_id' => $clientId], ['$set' => ['scopes' => ['aggregate.execute'], 'enabled' => false]]);
$request(false, [], true, false);
$osiris->apiClients->updateOne(['_id' => $clientId], ['$set' => ['enabled' => true, 'expires_at' => '2000-01-01']]);
$request(false, [], true, false);
$osiris->apiClients->updateOne(['_id' => $clientId], ['$set' => ['expires_at' => null, 'surfaces' => ['mcp']]]);
$request(false, [], true, false);
check(ApiClient::filterScopes(['aggregate.execute']) === ['aggregate.execute'], 'The aggregation scope can be assigned to API clients.');
check(str_contains(file_get_contents(BASEPATH . '/pages/admin/api-clients.php'), "'aggregate.execute' => t('admin.execute_aggregations')"), 'The scope is available in the existing client administration.');
ob_end_clean(); echo $baselineOutput; echo 'Aggregation authorization checks passed (' . ($checks - $baselineChecks) . " checks).\n";
