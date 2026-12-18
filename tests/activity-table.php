<?php
// Run with: php tests/activity-table.php. Query/response regression tests without a live database.
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../php/activity_table.php';
function checkActivityTable($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
function activityFixtureField(array $document, string $path) {
    $value = $document;
    foreach (explode('.', $path) as $key) $value = is_array($value) ? ($value[$key] ?? null) : null;
    return $value;
}
function activityFixtureMatches(array $document, array $filter): bool {
    foreach ($filter as $field => $condition) {
        if ($field === '$and' || $field === '$or' || $field === '$nor') {
            $matches = array_map(fn($clause) => activityFixtureMatches($document, $clause), $condition);
            if ($field === '$and' ? in_array(false, $matches, true) : ($field === '$or' ? !in_array(true, $matches, true) : in_array(true, $matches, true))) return false;
            continue;
        }
        $value = activityFixtureField($document, $field);
        $values = is_array($value) ? $value : [$value];
        if ($condition instanceof MongoDB\BSON\Regex) {
            if (!array_filter($values, fn($item) => is_string($item) && preg_match('~' . str_replace('~', '\\~', $condition->getPattern()) . '~' . $condition->getFlags(), $item))) return false;
        } elseif (is_array($condition)) {
            foreach ($condition as $operator => $expected) {
                $pass = match ($operator) {
                    '$in' => (bool) array_filter($values, fn($item) => in_array($item, $expected, true)),
                    '$ne' => !in_array($expected, $values, true),
                    '$gte' => (bool) array_filter($values, fn($item) => is_string($item) && $item >= $expected),
                    '$gt' => (bool) array_filter($values, fn($item) => is_string($item) && $item > $expected),
                    '$lte' => (bool) array_filter($values, fn($item) => is_string($item) && $item <= $expected),
                    default => throw new RuntimeException('Unsupported fixture operator ' . $operator)
                };
                if (!$pass) return false;
            }
        } elseif (!in_array($condition, $values, true)) return false;
    }
    return true;
}
$documents = [
    ['_id' => 1, 'type' => 'publication', 'subtype' => 'article', 'units' => ['lab1'], 'topics' => ['climate'], 'tags' => ['A+B'], 'year' => 2026, 'affiliated' => true, 'start_date' => '2026-01-10', 'end_date' => '', 'rendered' => ['plain' => 'Climate study Alice Smith'], 'workflow' => ['status' => 'verified']],
    ['_id' => 2, 'type' => 'publication', 'subtype' => 'review', 'units' => ['lab1'], 'start_date' => '2025-11-01', 'end_date' => '2026-02-01', 'rendered' => ['plain' => 'Climate review']],
    ['_id' => 3, 'type' => 'publication', 'subtype' => 'article', 'units' => ['lab2'], 'epub' => true, 'start_date' => '2026-03-01', 'rendered' => ['plain' => 'Other study'], 'workflow' => ['status' => 'rejected']],
    ['_id' => 4, 'type' => 'software', 'units' => ['lab1'], 'start_date' => '2026-01-11', 'rendered' => ['plain' => 'Climate study secret']],
    ['_id' => 5, 'type' => 'publication', 'start_date' => '', 'rendered' => ['plain' => 'No date']],
];
$base = ['type' => 'publication'];
$ids = function($request, $scope = null) use ($documents, $base) {
    $query = activityTableFilter($scope ?? $base, $request);
    return array_column(array_filter($documents, fn($document) => activityFixtureMatches($document, $query)), '_id');
};
checkActivityTable($ids([]) === [1, 2, 3, 5], 'Unfiltered requests must retain the permission scope.');
checkActivityTable($ids(['activity_filters' => ['unit' => 'lab1']]) === [1, 2], 'Units must filter membership.');
checkActivityTable($ids(['activity_filters' => ['type' => 'software']]) === [], 'UI filters must never override permissions.');
checkActivityTable($ids(['activity_filters' => ['tags' => 'A+B']]) === [1], 'Tag punctuation must be literal.');
checkActivityTable($ids(['activity_filters' => ['start' => '2026-01-01', 'end' => '2026-01-31']]) === [1, 2], 'Date overlap must include spanning activities and fall back to start for empty end dates.');
checkActivityTable($ids(['activity_filters' => ['workflow' => 'verif']]) === [1, 2, 5], 'Verified-or-no-workflow must match the old rendered fallback.');
checkActivityTable($ids(['activity_filters' => ['epub' => 'true']]) === [1, 2, 5], 'Epub exclusion includes legacy documents without the flag.');
checkActivityTable($ids(['search' => ['value' => 'climate !review']]) === [1], 'Smart text search must combine positive and negative terms.');
checkActivityTable($ids(['search' => ['value' => '"Alice Smith" 2026']]) === [1], 'Quoted phrases and numeric years must work together.');
checkActivityTable($ids(['search' => ['value' => 'Climate !"Alice Smith"']]) === [2], 'Negative phrases must stay together.');
checkActivityTable($ids(['search' => ['value' => '“Alice Smith”']]) === [1], 'Mobile smart quotes must behave like straight quotes.');
checkActivityTable($ids(['search' => ['value' => '.*']]) === [], 'Search terms must not execute regex.');
foreach ([['activity_filters' => ['start' => '2026-02-30']], ['activity_filters' => ['type' => ['$ne' => null]]], ['search' => 'invalid'], ['search' => ['value' => "\xff"]]] as $request) {
    try { activityTableFilter($base, $request); throw new RuntimeException('Invalid input accepted.'); }
    catch (InvalidArgumentException $expected) {}
}
checkActivityTable(activityTableOrder(['order' => [['column' => '5', 'dir' => 'asc'], ['column' => '999', 'dir' => 'asc']]]) === ['start_date' => 1, '_id' => 1], 'Sort fields must be whitelisted and ties stable.');
$collection = new class {
    public array $pipelines = [];
    public int $countCalls = 0;
    public function countDocuments($filter) { $this->countCalls++; return 237; }
    public function aggregate($pipeline, $options = []) {
        $this->pipelines[] = $pipeline;
        return new class { public function toArray() { return []; } };
    }
};
$response = activityTableResponse($collection, $base, ['_id' => 0, 'activity' => '$rendered.web', 'search-text' => '$rendered.print'], ['start' => 25, 'length' => 25, 'draw' => '7']);
$pipeline = $collection->pipelines[0];
checkActivityTable($response['draw'] === 7 && $response['recordsTotal'] === 237 && $response['recordsFiltered'] === 237, 'Response metadata must describe all matching records.');
checkActivityTable($collection->countCalls === 1, 'Unfiltered total/filtered counts should share one query.');
checkActivityTable($pipeline[2] === ['$skip' => 25] && $pipeline[3] === ['$limit' => 25] && isset($pipeline[4]['$project']), 'Page bounds must be applied before projecting HTML.');
activityTableResponse($collection, $base, ['_id' => 0, 'activity' => '$rendered.web', 'search-text' => '$rendered.print'], ['table_export' => '1', 'length' => 25]);
$export = end($collection->pipelines);
checkActivityTable(!array_filter($export, fn($stage) => isset($stage['$limit'], $stage['$skip']) || isset($stage['$limit']) || isset($stage['$skip'])), 'Explicit exports must cover every matching row.');
checkActivityTable(!isset($export[2]['$project']['activity']) && isset($export[2]['$project']['search-text']), 'Exports should omit display HTML and retain printable text.');
activityTableResponse($collection, $base, [], ['length' => 100000, 'table_facets' => '1']);
$limited = $collection->pipelines[count($collection->pipelines) - 2];
checkActivityTable($limited[3] === ['$limit' => 100], 'Normal requests must not request an unbounded page.');
$facets = end($collection->pipelines);
checkActivityTable((array) $facets[0]['$match'] === $base && isset($facets[2]['$facet']['unit']), 'All facet counts must remain within the permission scope.');
activityTableResponse($collection, [], [], ['table_facets' => '1']);
foreach (array_slice($collection->pipelines, -2) as $emptyScopePipeline) {
    checkActivityTable($emptyScopePipeline[0]['$match'] instanceof stdClass, 'Empty permission filters must encode as BSON documents, not arrays.');
}
echo "Activity table query/response checks passed.\n";
