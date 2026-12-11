<?php

ob_start(); require __DIR__ . '/cooperation-routes.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
$allowedScopes = ['cooperations.read'];
function apikey_check($key = null, $scope = null) { global $allowedScopes; return in_array($scope, $allowedScopes, true); }
function apiLocalizedFields(array $document, array $fields) {
    foreach ($fields as $field) if (isset($document[$field]) && ($_GET['lang'] ?? '') !== 'all') $document[$field] = localized($document[$field], $_GET['lang'] ?? 'en');
    return $document;
}
$source = str_replace("\r\n", "\n", file_get_contents(BASEPATH . '/routes/api/api.php'));
$start = strpos($source, 'function return_rest(');
eval(substr($source, $start, strpos($source, "\n}\n", $start) + 3 - $start));
$start = strpos($source, "Route::get('/api/cooperations'");
$routeSource = substr($source, $start, strpos($source, "Route::get('/api/(initiatives|objectives)'", $start) - $start);
$routeSource = str_replace("include_once BASEPATH . '/php/init.php';", 'global $osiris, $Settings;', $routeSource);
$routeSource = preg_replace('/^\s*require_once .*;\R/m', '', $routeSource);
eval($routeSource);
$osiris->cooperations = new CooperationCollection();
$osiris->organizations = new CooperationCollection();
$partner = new MongoDB\BSON\ObjectId();
$osiris->organizations->insertOne(['_id' => $partner, 'name' => 'Institute A']);
$numericId = new MongoDB\BSON\ObjectId('123456789012345678901234');
foreach ([['active', '2020-01-01', null], ['future', '2099-01-01', null], ['expired', '2010-01-01', '2011-01-01'], ['unknown', null, null]] as [$label, $start, $end]) {
    $record = ['organization' => (string) $partner, 'type' => 'cooperation', 'start' => $start, 'end' => $end,
        'custom-number' => '1.0', 'description' => ['en' => $label . ' agreement', 'de' => 'Vereinbarung'],
        'documents' => ['secret.pdf'], 'legacy_organization_id' => 'private-marker', 'legacy_cooperation' => ['secret' => 'private-migration-data']];
    if ($label === 'active') $record['_id'] = $numericId;
    $osiris->cooperations->insertOne($record);
}
$osiris->cooperations->insertOne(['organization' => (string) $partner, 'type' => 'cooperation', 'start' => '2021-01-01', 'end' => null]);
$Settings->enabled = true; $Settings->permissions = ['cooperations.view'];
$_SESSION = ['username' => 'reviewer'];
$request = static function (array $query = []) {
    $_GET = $query; http_response_code(200);
    ob_start(); Route::$routes['GET /api/cooperations'][0](); return json_decode(ob_get_clean(), true, flags: JSON_THROW_ON_ERROR);
};
$response = $request();
$records = array_column($response['data'], null, 'id');
check($response['count'] === 5 && count($response['data']) === 5, 'The endpoint returns all explicit records, including expired and multiple cooperations for one partner.');
check($records[(string) $numericId]['id'] === (string) $numericId && $records[(string) $numericId]['custom-number'] === '1.0', 'IDs and numeric-looking custom strings retain their string types.');
check($records[(string) $numericId]['title'] === 'Cooperation with Institute A' && $records[(string) $numericId]['status'] === 'active', 'Titles and current status are derived consistently.');
check(!str_contains(json_encode($response), 'secret.pdf') && !str_contains(json_encode($response), 'private-migration-data') && !str_contains(json_encode($response), 'private-marker'), 'Confidential document and migration metadata never appear in the API.');
check($request(['status' => 'active'])['count'] === 2 && $request(['status' => 'future'])['count'] === 1 && $request(['status' => 'expired'])['count'] === 1 && $request(['status' => 'unknown'])['count'] === 1, 'Status filters include valid and incomplete existing records.');
check($request(['json' => json_encode(['organization' => (string) $partner])])['count'] === 5, 'Organization references are filtered as strings.');
check($request(['filter' => ['_id' => (string) $numericId]])['count'] === 1
    && $request(['json' => json_encode(['$or' => [['_id' => ['$in' => [(string) $numericId]]]]])])['count'] === 1, 'Primary-key filters normalize BSON IDs, including nested logical filters.');
check($request(['search' => 'future agreement'])['count'] === 1, 'Search operates on readable metadata.');
$response = $request(['status' => 'all', 'offset' => 1, 'limit' => 2]);
check($response['count'] === 5 && count($response['data']) === 2, 'The standard response preserves the total match count while paginating.');
check(is_array($request(['lang' => 'all'])['data'][0]['description']), 'The API supports unlocalized language maps.');
foreach ([['json' => '{'], ['json' => []], ['filter' => 'invalid'], ['filter' => [1]], ['status' => []], ['search' => []], ['status' => 'invalid'], ['filter' => ['legacy_cooperation.secret' => 'value']], ['filter' => ['documents' => ['$exists' => true]]], ['filter' => ['$where' => 'return true']], ['filter' => ['organization' => ['$not' => ['$expr' => 'secret']]]]] as $query) {
    check($request($query)['status'] === 400 && http_response_code() === 400, 'Malformed and private/computed filters fail safely.');
}
$allowedScopes = [];
check($request()['status'] === 403, 'A cooperation-specific API scope is required.');
$allowedScopes = ['cooperations.read']; $_SESSION = ['loggedin' => true, 'username' => 'reviewer']; $Settings->permissions = [];
check($request()['status'] === 403, 'Logged-in users need the cooperation view right.');
$_SESSION = []; $Settings->enabled = false;
check($request()['status'] === 404, 'The feature switch is enforced for external clients too.');
require_once BASEPATH . '/php/ApiClient.php';
check(ApiClient::filterScopes(['cooperations.read', 'unsupported']) === ['cooperations.read'], 'The cooperation scope can be assigned to API clients.');
check(str_contains(file_get_contents(BASEPATH . '/pages/admin/api-clients.php'), "'cooperations.read' => t('admin.read_cooperations')"), 'The cooperation scope appears in client administration.');
$_GET = [];
ob_end_clean(); echo $baselineOutput; echo 'Cooperation API checks passed (' . ($checks - $baselineChecks) . " checks).\n";
