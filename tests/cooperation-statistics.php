<?php

ob_start(); require __DIR__ . '/cooperation-overview.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
$osiris = (object) [];
foreach (['cooperations', 'projects', 'infrastructures', 'organizations', 'countries'] as $collection) $osiris->$collection = new CooperationCollection();
$Settings = $overviewSettings;
$Settings->features = ['cooperations', 'projects', 'infrastructures'];
$Settings->permissions = ['cooperations.view', 'infrastructures.view', 'projects.view'];
$osiris->organizations->insertOne(['_id' => $partnerA, 'name' => 'Institute A', 'country' => 'DE']);
$osiris->organizations->insertOne(['_id' => $partnerB, 'name' => 'Institute B']);
$osiris->countries->insertOne(['iso' => 'DE', 'iso3' => 'DEU', 'name' => 'Germany', 'name_de' => 'Deutschland']);
$base = ['organization' => (string) $partnerA, 'type' => 'cooperation', 'documents' => ['statistics-secret.pdf']];
foreach ([['2020-01-01', '2020-12-31'], ['2020-06-01', null], ['2021-01-01', null], ['2018-01-01', '2019-12-31'], [null, null], ['2020-01-01', '2019-01-01'], ['2020-02-29', '2020-02-29']] as [$start, $end]) {
    $osiris->cooperations->insertOne($base + ['start' => $start, 'end' => $end]);
}
$projectId = new MongoDB\BSON\ObjectId();
$osiris->projects->insertOne(['_id' => $projectId, 'name' => 'Project', 'start_date' => '2020-12-31', 'end_date' => '2021-12-31',
    'collaborators' => [['organization' => (string) $partnerA], ['organization' => (string) $partnerB]]]);
$infrastructureId = new MongoDB\BSON\ObjectId();
$osiris->infrastructures->insertOne(['_id' => $infrastructureId, 'name' => 'Lab', 'start_date' => '2018-01-01', 'end_date' => '2020-12-31',
    'collaborative' => true, 'collaborators' => [(string) $partnerA, (string) $partnerB]]);
$snapshot = static fn($date) => array_values(array_filter(iterator_to_array(Cooperations::overviewRows($osiris, $Settings, referenceDate: $date), false), fn($row) => $row['status'] === 'active'));
$before = serialize($osiris);
foreach (['2020-12-31' => 6, '2020-12-30' => 4, '2021-01-01' => 4, '2020-01-01' => 3, '1900-01-01' => 0] as $date => $expected) {
    check(count($snapshot($date)) === $expected, 'A snapshot uses inclusive start/end dates and excludes unknown or invalid periods: ' . $date);
}
$rows = $snapshot('2020-12-31');
check(count(array_unique(array_column($rows, 'origin'))) === 3 && array_unique(array_column($rows, 'rank')) === [0], 'All three cooperation sources share snapshot-relative status and ordering.');
check(count(array_filter($snapshot('2020-02-29'), fn($row) => $row['start'] === $row['end'])) === 1, 'A single-day cooperation on leap day is active on that date.');
$reportdate = '2020-12-31';
ob_start(); include BASEPATH . '/pages/cooperations/statistics.php'; $html = ob_get_clean();
$dom = new DOMDocument(); @$dom->loadHTML($html); $xpath = new DOMXPath($dom);
check($xpath->query('//table[@id="cooperations-table"]/tbody/tr')->length === 6, 'Statistics reuse the shared cooperation table with precisely the snapshot rows.');
check(str_contains($html, 'name="reportdate" value="2020-12-31"') && str_contains($html, 'cooperation-organization') && str_contains($html, 'data-value="origin:project"') && str_contains($html, 'data-value="origin:infrastructure"'), 'The reporting-date form and existing organization and kind filters are available.');
check(!str_contains($html, 'data-cooperation-filter="status"') && !str_contains($html, 'id="filter-from"'), 'Current-status and overlap filters do not contradict the fixed active-on-date snapshot.');
check(!str_contains($html, 'statistics-secret.pdf') && str_contains($html, '#section-collabs') && str_contains($html, '#collaborative'), 'The shared view retains source links and protects document metadata.');
$data = json_decode($xpath->query('//*[@id="cooperation-statistics-data"]')->item(0)->textContent, true, flags: JSON_THROW_ON_ERROR);
check(count($data['rows']) === 11 && $data['reportdate'] === '2020-12-31', 'Analytics receive all accessible periods, including expired and future rows, rather than only the current cohort.');
check(count(array_filter($data['rows'], fn($row) => $row['iso3'] === 'DEU')) > 0
    && count(array_filter($data['rows'], fn($row) => $row['countryName'] === 'Unknown')) > 0, 'Country metadata supports mapping while retaining unknown countries.');
check($xpath->query('//*[@data-cooperation-statistics]//section')->length === 4
    && $xpath->query('//nav/a[@href="#cooperation-timeline"]')->length === 1, 'Analytics are organized into navigable sections.');
check(!str_contains($html, 'cooperation-origin-statistics') && !str_contains($html, 'cooperation-origin-chart')
    && $xpath->query('//nav/a[@href="#cooperation-countries"]')->length === 1,
    'Origins are covered by the unified kind breakdown while geography retains its own section.');
$reportdate = '1900-01-01';
ob_start(); include BASEPATH . '/pages/cooperations/statistics.php'; $html = ob_get_clean();
$dom = new DOMDocument(); @$dom->loadHTML($html); $xpath = new DOMXPath($dom);
check($xpath->query('//table[@id="cooperations-table"]/tbody/tr')->length === 0 && str_contains($html, 'name="reportdate" value="1900-01-01"'), 'An empty snapshot preserves the date selector and shared empty table UI.');
$Settings->features = ['cooperations'];
check(count($snapshot('2020-12-31')) === 2, 'Disabled source modules do not appear in the snapshot.');
$Settings->features = ['cooperations', 'projects', 'infrastructures'];
$Settings->permissions = ['cooperations.view', 'projects.view'];
check(count($snapshot('2020-12-31')) === 4, 'Infrastructure visibility permissions also apply to historical snapshots.');
$statistics = Route::$routes['GET /cooperations/statistics'][0];
foreach (['2026-02-30', 'not-a-date', ['2020-12-31']] as $invalid) {
    $_GET = ['reportdate' => $invalid]; aborts($statistics, 400);
}
$_GET = [];
http_response_code(200); $statistics();
check(http_response_code() === 200, 'The reporting date defaults to today.');
$_GET = ['reportdate' => '2020-12-31'];
http_response_code(200); $statistics();
check(http_response_code() === 200, 'A valid reporting date can be linked through the URL.');
$Settings->permissions = [];
aborts($statistics, 403);
$Settings->features = [];
aborts($statistics, 404);
check(serialize($osiris) === $before, 'Historical reports never modify cooperation records or source relationships.');
$_GET = [];
ob_end_clean(); echo $baselineOutput; echo 'Cooperation snapshot checks passed (' . ($checks - $baselineChecks) . " checks).\n";
