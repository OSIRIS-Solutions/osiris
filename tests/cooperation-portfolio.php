<?php

ob_start(); require __DIR__ . '/cooperation-overview.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
function portfolio_apikey_check($key) { return $key === 'portfolio-key'; }
$source = file_get_contents(BASEPATH . '/routes/api/portfolio.php');
$start = strpos($source, 'function rest(');
eval(substr($source, $start, strpos($source, "\n}\n", $start) + 3 - $start));
$start = strpos($source, "Route::get('/portfolio/collaborators-map'");
$routeSource = substr($source, $start, strpos($source, "Route::get('/portfolio/unit/", $start) - $start);
$routeSource = str_replace("include(BASEPATH . '/php/init.php');", 'global $osiris, $Settings;', $routeSource);
$routeSource = preg_replace('/^\s*require_once .*;\R/m', '', $routeSource);
eval($routeSource);
$Settings = new class {
    public array $features = ['cooperations', 'projects', 'infrastructures'];
    public array $affiliation = [];
    public function featureEnabled($feature): bool { return in_array($feature, $this->features, true); }
    public function hasPermission($permission): bool { return false; }
    public function get($key, $default = null) { return $key === 'affiliation_details' ? $this->affiliation : $default; }
};
$osiris = (object) [];
foreach (['cooperations', 'projects', 'infrastructures', 'organizations'] as $collection) $osiris->$collection = new CooperationCollection();
$partnerA = new MongoDB\BSON\ObjectId(); $partnerB = new MongoDB\BSON\ObjectId(); $legacy = new MongoDB\BSON\ObjectId();
foreach ([$partnerA, $partnerB, $legacy] as $i => $partner) $osiris->organizations->insertOne([
    '_id' => $partner, 'name' => 'Institute ' . $i, 'ror' => 'https://ror.org/partner' . $i,
    'type' => 'Education', 'location' => 'Berlin', 'country' => 'DE', 'lat' => 52.5, 'lng' => 13.4,
    'is_collaborator' => true, 'documents' => ['private.pdf'],
]);
$today = date('Y-m-d');
foreach ([['2000-01-01', null], [$today, $today], ['2000-01-01', '2001-01-01'], ['2099-01-01', null], [null, null]] as [$start, $end]) {
    $osiris->cooperations->insertOne(['organization' => (string) $partnerA, 'type' => 'cooperation', 'start' => $start, 'end' => $end]);
}
$project = ['start_date' => '2000-01-01', 'end_date' => null, 'public' => true, 'collaborators' => [
    ['organization' => (string) $partnerA], ['organization' => (string) $partnerB], ['organization' => (string) $partnerA],
]];
$osiris->projects->insertOne($project);
$osiris->projects->insertOne(array_replace($project, ['public' => false, 'collaborators' => [['organization' => (string) $partnerA]]]));
$osiris->projects->insertOne(array_replace($project, ['end_date' => '2001-01-01']));
$osiris->projects->insertOne(array_replace($project, ['start_date' => '2099-01-01']));
$osiris->projects->insertOne(['start_date' => '2000-01-01', 'end_date' => null, 'parent' => 'parent-project']);
$osiris->infrastructures->insertOne(['start_date' => '2000-01-01', 'end_date' => null, 'collaborative' => true, 'public' => true,
    'collaborators' => [(string) $partnerA, (string) $partnerA], 'coordinator_organization' => (string) $partnerA,
    'persons' => [['user' => 'someone-else']]]);
$osiris->infrastructures->insertOne(['start_date' => '2000-01-01', 'end_date' => null, 'collaborative' => true, 'public' => false,
    'collaborators' => [(string) $partnerB]]);
$_SESSION = [];
$request = static function () {
    $_GET = ['apikey' => 'portfolio-key'];
    ob_start(); Route::$routes['GET /portfolio/collaborators-map'][0](); return json_decode(ob_get_clean(), true, flags: JSON_THROW_ON_ERROR);
};
$before = serialize($osiris);
$response = $request(); $partners = array_column($response['data'], null, 'id');
check($response['count'] === 2 && count($partners) === 2, 'The map emits each active partner once across all three sources; legacy flags alone do not add markers.');
check($partners[(string) $partnerA]['count'] === 5 && $partners[(string) $partnerA]['public_count'] === 4, 'Both counters include all three active sources, while private projects do not increase public_count; duplicate partners and coordinators do not inflate totals.');
check($partners[(string) $partnerB]['count'] === 2 && $partners[(string) $partnerB]['public_count'] === 1, 'Non-public infrastructures only increase the total counter.');
check(array_keys($response) === ['status', 'count', 'data'] && array_keys($partners[(string) $partnerA]) === ['id', 'count', 'public_count', 'data'], 'The response envelope and partner record shape stay compatible.');
check(array_keys($partners[(string) $partnerA]['data']) === ['name', 'type', 'location', 'country', 'ror', 'lat', 'lng'] && !str_contains(json_encode($response), 'private.pdf'), 'Only existing map metadata is exposed.');
check(serialize($osiris) === $before, 'Map aggregation never modifies stored relationships.');
$_SESSION = ['username' => 'unrelated-user'];
check($request() === $response, 'Portfolio results do not depend on session-based infrastructure permissions.');
$Settings->features = ['projects', 'infrastructures'];
$partners = array_column($request()['data'], null, 'id');
check($partners[(string) $partnerA]['count'] === 3, 'Disabling the cooperation module excludes explicit records while preserving project and infrastructure partnerships.');
$Settings->features = ['cooperations'];
$partners = array_column($request()['data'], null, 'id');
check(count($partners) === 1 && $partners[(string) $partnerA]['count'] === 2 && $partners[(string) $partnerA]['public_count'] === 2, 'Explicit cooperations have no publication flag; disabled derived source modules are respected.');
$Settings->features = ['cooperations', 'projects', 'infrastructures'];
$Settings->affiliation = ['name' => 'Our institute', 'ror' => 'partner0', 'lat' => 52.5, 'lng' => 13.4];
$response = $request();
$self = array_values(array_filter($response['data'], fn($row) => $row['self'] ?? false));
check($response['count'] === 2 && count($self) === 1 && !in_array((string) $partnerA, array_column($response['data'], 'id'), true), 'A partner matching the institute ROR occurs only as the existing self marker.');
check($self[0]['_id'] === 'partner0' && $self[0]['count'] === 1 && $self[0]['data']['role'] === 'coordinator' && $self[0]['data']['current'] === true, 'The self marker retains its established response shape.');
foreach (['cooperations', 'projects', 'infrastructures'] as $collection) $osiris->$collection = new CooperationCollection();
$Settings->affiliation = [];
check($request()['data'] === [], 'An empty database returns a valid empty map.');
$_GET = [];
ob_end_clean(); echo $baselineOutput; echo 'Cooperation Portfolio checks passed (' . ($checks - $baselineChecks) . " checks).\n";
