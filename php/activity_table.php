<?php

/** Query support for the central All Activities table; other tables keep their existing API mode. */
function activityTableFilter(array $base, array $request): array
{
    $filters = $request['activity_filters'] ?? [];
    if (!is_array($filters)) throw new InvalidArgumentException('Invalid activity filters.');
    $conditions = $base ? [$base] : [];
    foreach (['type' => 'type', 'subtype' => 'subtype', 'unit' => 'units', 'topics' => 'topics', 'tags' => 'tags'] as $key => $field) {
        if (!isset($filters[$key]) || $filters[$key] === '') continue;
        if (!is_string($filters[$key])) throw new InvalidArgumentException('Invalid activity filter.');
        $conditions[] = [$field => $filters[$key]];
    }
    if (in_array($filters['affiliated'] ?? '', ['yes', 'no'], true)) {
        $conditions[] = ['affiliated' => ($filters['affiliated'] === 'yes' ? true : ['$ne' => true])];
    }
    if (!empty($filters['workflow'])) {
        if (!is_string($filters['workflow'])) throw new InvalidArgumentException('Invalid workflow filter.');
        $conditions[] = ['workflow.status' => $filters['workflow'] === 'verif'
            ? ['$in' => ['verified', 'verif', null]] : $filters['workflow']];
    }
    if (filter_var($filters['epub'] ?? false, FILTER_VALIDATE_BOOLEAN)) $conditions[] = ['epub' => ['$ne' => true]];
    foreach (['start', 'end'] as $bound) {
        $date = $filters[$bound] ?? '';
        if ($date === '') continue;
        if (!is_string($date) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts)
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new InvalidArgumentException('Invalid date filter.');
        }
        // Same overlap rule as the former browser filter: empty end means start.
        $conditions[] = $bound === 'start' ? ['$or' => [
            ['end_date' => ['$gte' => $date]],
            ['end_date' => ['$in' => [null, '']], 'start_date' => ['$gte' => $date]]
        ]] : ['start_date' => ['$gt' => '', '$lte' => $date]];
    }
    if (isset($request['search']) && !is_array($request['search'])) throw new InvalidArgumentException('Invalid search.');
    $search = $request['search']['value'] ?? '';
    if (!is_string($search) || strlen($search) > 1000) throw new InvalidArgumentException('Invalid search text.');
    // Search words are ANDed; quoted phrases stay together. Never execute user-provided regex.
    preg_match_all('/"([^"]+)"|(\S+)/u', trim($search), $words, PREG_SET_ORDER);
    foreach ($words as $word) {
        $term = $word[1] !== '' ? $word[1] : $word[2];
        $negative = str_starts_with($term, '!') && strlen($term) > 1;
        if ($negative) $term = substr($term, 1);
        $regex = new MongoDB\BSON\Regex(preg_quote($term), 'i');
        $matches = [];
        foreach (['rendered.plain', 'rendered.title', 'rendered.authors', 'rendered.editors', 'rendered.quarter',
            'type', 'subtype', 'units', 'topics', 'tags', 'start_date', 'end_date', 'workflow.status'] as $field) {
            $matches[] = [$field => $regex];
        }
        if (ctype_digit($term)) $matches[] = ['year' => (int) $term];
        if (strtolower($term) === 'yes') $matches[] = ['affiliated' => true];
        if (strtolower($term) === 'no') $matches[] = ['affiliated' => ['$ne' => true]];
        $conditions[] = [$negative ? '$nor' : '$or' => $matches];
    }
    return count($conditions) > 1 ? ['$and' => $conditions] : ($conditions[0] ?? []);
}

function activityTableOrder(array $request): array
{
    // Whitelist indices; never accept arbitrary MongoDB paths from the browser.
    $fields = [0 => 'rendered.quarter', 2 => 'rendered.plain', 4 => 'rendered.plain', 5 => 'start_date',
        6 => 'end_date', 7 => 'units', 8 => 'epub', 9 => 'type', 10 => 'subtype', 11 => 'rendered.title',
        12 => 'rendered.authors', 13 => 'year', 14 => 'topics', 15 => 'affiliated', 16 => 'workflow.status', 17 => 'tags'];
    $sort = [];
    foreach (array_slice(is_array($request['order'] ?? null) ? $request['order'] : [], 0, 3) as $order) {
        if (!is_array($order)) continue;
        $column = filter_var($order['column'] ?? null, FILTER_VALIDATE_INT);
        if ($column !== false && isset($fields[$column])) $sort[$fields[$column]] = ($order['dir'] ?? '') === 'asc' ? 1 : -1;
    }
    if (!$sort) $sort['start_date'] = -1;
    $sort['_id'] = 1; // Stable page boundaries for activities with equal dates/titles.
    return $sort;
}

function activityTableResponse($collection, array $baseFilter, array $projection, array $request): array
{
    $filter = activityTableFilter($baseFilter, $request);
    $export = filter_var($request['table_export'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $total = $collection->countDocuments($baseFilter);
    $filtered = $filter === $baseFilter ? $total : $collection->countDocuments($filter);
    // An empty PHP array encodes as a BSON array; $match requires a document.
    $pipeline = [['$match' => (object) $filter], ['$sort' => activityTableOrder($request)]];
    if (!$export) {
        $length = min(100, max(1, (int) ($request['length'] ?? 10)));
        $start = max(0, (int) ($request['start'] ?? 0));
        if ($filtered && $start >= $filtered) $start = (int) (floor(($filtered - 1) / $length) * $length);
        $pipeline[] = ['$skip' => $start];
        $pipeline[] = ['$limit' => $length];
    } else {
        // Full filtered exports are explicit and carry only their required fields.
        $projection = array_intersect_key($projection, array_flip(['_id', 'quarter', 'search-text', 'start', 'end', 'raw_type', 'raw_subtype', 'title', 'authors', 'year']));
    }
    $pipeline[] = ['$project' => $projection];
    $response = [
        'draw' => max(0, (int) ($request['draw'] ?? 0)),
        'recordsTotal' => $total,
        'recordsFiltered' => $filtered,
        'data' => $collection->aggregate($pipeline, ['allowDiskUse' => true])->toArray(),
    ];
    if (!$export) $response['pageStart'] = $start;
    if (!$export && filter_var($request['table_facets'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
        $facets = [];
        foreach (['type' => 'type', 'subtype' => 'subtype', 'unit' => 'units', 'topics' => 'topics', 'tags' => 'tags', 'affiliated' => 'affiliated'] as $name => $field) {
            $array = in_array($name, ['unit', 'topics', 'tags'], true);
            $facets[$name] = $array ? [
                ['$project' => ['values' => ['$setUnion' => [['$ifNull' => ['$' . $field, []]], []]]]],
                ['$unwind' => '$values'],
                ['$group' => ['_id' => '$values', 'count' => ['$sum' => 1]]]
            ] : [['$group' => ['_id' => '$' . $field, 'count' => ['$sum' => 1]]]];
        }
        $response['facets'] = $collection->aggregate([['$match' => (object) $baseFilter], ['$project' => ['type' => 1, 'subtype' => 1, 'units' => 1, 'topics' => 1, 'tags' => 1, 'affiliated' => 1]], ['$facet' => $facets]])->toArray()[0] ?? [];
    }
    return $response;
}
