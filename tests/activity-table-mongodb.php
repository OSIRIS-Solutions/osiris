<?php
// OSIRIS_TEST_MONGODB_URI=mongodb://127.0.0.1:27017 php tests/activity-table-mongodb.php
// Uses only a disposable collection, removed even if an assertion fails.
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../php/activity_table.php';
$uri = getenv('OSIRIS_TEST_MONGODB_URI');
if (!$uri) { echo "MongoDB activity table checks skipped (set OSIRIS_TEST_MONGODB_URI).\n"; exit; }
function assertActivityMongo($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
$client = new MongoDB\Client($uri, ['serverSelectionTimeoutMS' => 2000]);
$collection = $client->selectCollection('osiris_table_tests', 'activities_' . bin2hex(random_bytes(8)));
$projection = ['_id' => 0, 'id' => ['$toString' => '$_id'], 'activity' => '$rendered.web',
    'search-text' => '$rendered.print', 'raw_type' => '$type', 'raw_subtype' => '$subtype',
    'departments' => '$units', 'topics' => '$topics', 'tags' => '$tags', 'icon' => '$rendered.icon',
    'title' => '$rendered.title', 'start' => '$start_date'];
$scope = ['$or' => [['type' => 'publication'], ['rendered.users' => 'member']]];
try {
    $collection->insertMany([
        ['_id' => 1, 'type' => 'publication', 'start_date' => '2026-01-03', 'tags' => ['A+B', 'A+B'], 'units' => ['lab'], 'rendered' => ['plain' => 'Climate Müller', 'print' => 'Climate Müller', 'web' => '<p>Climate Müller</p>']],
        ['_id' => 2, 'type' => 'publication', 'start_date' => '2026-01-02', 'tags' => null, 'topics' => null, 'units' => null, 'rendered' => ['plain' => 'Climate review']],
        ['_id' => 3, 'type' => 'publication', 'start_date' => '2026-01-01', 'tags' => 'legacy', 'topics' => 'topic', 'units' => 'lab', 'rendered' => ['plain' => 'Legacy import']],
        ['_id' => 4, 'type' => 'software', 'start_date' => '2026-01-01', 'rendered' => ['users' => ['member'], 'plain' => 'Own restricted activity']],
        ['_id' => 5, 'type' => 'software', 'rendered' => ['users' => ['other'], 'plain' => 'Hidden activity']],
    ]);
    // Materialize the wire representation too: BSON arrays/documents must be JSON-compatible.
    $query = function($request = [], $base = null) use ($collection, $projection, $scope) {
        return json_decode(json_encode(activityTableResponse($collection, $base ?? $scope, $projection, $request), JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    };
    $page = $query(['length' => 1, 'start' => 1, 'table_facets' => '1']);
    assertActivityMongo($page['recordsTotal'] === 4 && count($page['data']) === 1 && $page['data'][0]['id'] === '2', 'Pagination and own-activity permissions must work together.');
    $row = $page['data'][0];
    assertActivityMongo($row['tags'] === [] && $row['topics'] === [] && $row['departments'] === [] && $row['raw_subtype'] === '' && $row['icon'] === '', 'Null arrays and missing optional values must have safe display defaults.');
    $counts = array_column($page['facets']['tags'], 'count', '_id');
    assertActivityMongo($counts === ['A+B' => 1, 'legacy' => 1] || $counts === ['legacy' => 1, 'A+B' => 1], 'Facets must handle scalar imports and deduplicate array values.');
    assertActivityMongo(array_sum(array_column($page['facets']['type'], 'count')) === 4, 'Facet counts must not expose restricted activities.');
    $scalar = $query(['activity_filters' => ['tags' => 'legacy']]);
    assertActivityMongo($scalar['recordsFiltered'] === 1 && $scalar['data'][0]['tags'] === ['legacy'] && $scalar['data'][0]['departments'] === ['lab'], 'Scalar import values must remain filterable and display as arrays.');
    $own = $query(['activity_filters' => ['type' => 'software']]);
    assertActivityMongo($own['recordsFiltered'] === 1 && $own['data'][0]['id'] === '4', 'Allowed own activities must remain visible, other restricted activities hidden.');
    $empty = $query(['start' => 1000, 'activity_filters' => ['type' => 'missing']]);
    assertActivityMongo($empty['recordsFiltered'] === 0 && $empty['pageStart'] === 0 && $empty['data'] === [], 'A stale page with no remaining matches must reset to the first page.');
    $last = $query(['start' => 1000, 'length' => 2]);
    assertActivityMongo($last['pageStart'] === 2 && count($last['data']) === 2, 'A stale page must clamp to the last available page.');
    $export = $query(['table_export' => '1', 'length' => 1, 'start' => 100]);
    assertActivityMongo(count($export['data']) === 4 && !isset($export['data'][0]['activity']), 'Export must include all allowed records and omit display HTML.');
    $unrestricted = $query(['table_facets' => '1'], []);
    assertActivityMongo($unrestricted['recordsTotal'] === 5, 'An empty permission filter must be accepted by MongoDB.');
    $search = $query(['search' => ['value' => '"Climate Müller" !review']]);
    assertActivityMongo($search['recordsFiltered'] === 1 && $search['data'][0]['id'] === '1', 'Unicode phrases and negative search must work with the real regex engine.');
    foreach (['Muller', 'MÜLLER', "Mu\u{0308}ller", 'climate !“Climate review”'] as $text) {
        $search = $query(['search' => ['value' => $text]]);
        assertActivityMongo($search['recordsFiltered'] === 1 && $search['data'][0]['id'] === '1', 'Accent-insensitive names and negative quoted phrases must match: ' . $text);
    }
    echo "MongoDB activity table checks passed (permissions, imports, facets, pagination, exports and search).\n";
} finally {
    $collection->drop();
}
