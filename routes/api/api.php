<?php

/**
 * Routing for API
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 *
 * @package     OSIRIS
 * @since       1.0.0
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

include_once BASEPATH . '/php/ApiClient.php';
require_once BASEPATH . '/php/CustomFields.php';

function apikey_check($key = null, $scope = null)
{
    $Settings = new Settings();
    $APIKEY = $Settings->get('apikey');
    // dump($_SERVER);
    // 1) Logged-in user via session: always allow
    if (($_SESSION['loggedin'] ?? false) && !empty($_SESSION['username'])) {
        if (isset($_SERVER['HTTP_SEC_FETCH_SITE'])) {
            if ($_SERVER['HTTP_SEC_FETCH_SITE'] === 'same-site' || $_SERVER['HTTP_SEC_FETCH_SITE'] === 'same-origin') {
                return true;
            }
        } else {
            // no Sec-Fetch-Site header (old browser/proxy) → fallback: same host via Referer
            if (!empty($_SERVER['HTTP_REFERER'])) {
                $refHost = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST);
                $host    = $_SERVER['HTTP_HOST'] ?? '';
                if ($refHost === $host) {
                    return true;
                }
            }
        }
    }

    // 2) Keep the configured global API key as an unrestricted legacy key.
    $provided = ApiClient::requestSecret($key);
    if (!empty($APIKEY) && $provided !== '' && hash_equals((string) $APIKEY, $provided)) {
        return true;
    }

    // 3) A missing global key means external access is closed unless a
    // specifically authorized API client is supplied.
    $requiredScopes = $scope === null ? [] : [(string) $scope];
    $clients = new ApiClient();
    return $clients->authenticate('api', $requiredScopes);
}

function return_permission_denied()
{
    http_response_code(403);
    header("Content-Type: application/json");
    header("Cache-Control: no-store");
    header("Pragma: no-cache");
    header("Expires: 0");
    return json_encode(array(
        'status' => 403,
        'count' => 0,
        'error' => 'PermissionDenied',
        'msg' => 'You need a valid API key for this request.'
    ), JSON_NUMERIC_CHECK | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
}

function return_rest($data, $count = 0, $status = 200, $jsonFlags = JSON_NUMERIC_CHECK | JSON_UNESCAPED_SLASHES)
{
    http_response_code($status);
    $result = array();
    // Paginate lists only; detail documents must retain all their fields.
    $offset = max(0, (int) ($_GET['offset'] ?? 0));
    $limit = max(0, (int) ($_GET['limit'] ?? 0));
    if ($status == 200 && is_array($data) && array_is_list($data) && ($offset || $limit)) {
        $data = array_slice($data, $offset, $limit ?: null);
        $result += ['limit' => $limit, 'offset' => $offset];
    }
    header("Content-Type: application/json; charset=utf-8");
    header("Cache-Control: no-store");
    header("Pragma: no-cache");
    header("Expires: 0");
    if ($status == 200) {
        $result += array(
            'status' => 200,
            'count' => $count,
            'data' => $data
        );
    } elseif ($status == 400) {
        $result += array(
            'status' => 400,
            'count' => 0,
            'error' => 'WrongCall',
            'msg' => $data
        );
    } else {
        $result += array(
            'status' => $status,
            'count' => 0,
            'error' => $status == 403 ? 'PermissionDenied' : 'DataNotFound',
            'msg' => $data
        );
    }
    return json_encode($result, $jsonFlags);
}

function return_rest_stream($data)
{
    header("Content-Type: application/json; charset=utf-8");
    header("Pragma: no-cache");
    header("Expires: 0");
    echo '{"status":200,"data":[';
    $i = 0;
    $output = '';
    foreach ($data as $doc) {
        if (empty($doc)) continue;
        $i++;
        // ensure no double commas
        if ($i > 1 && !empty($output)) echo ',';
        $output = json_encode($doc, JSON_NUMERIC_CHECK | JSON_UNESCAPED_SLASHES);
        echo $output;
        // optional: flush() für Chunked Transfer
        flush();
    }
    echo '],"count":' . $i . '}';
}

Route::get('/api/cooperations', function () {
    include_once BASEPATH . '/php/init.php';
    require_once BASEPATH . '/php/Cooperations.php';
    if (!apikey_check($_GET['apikey'] ?? null, 'cooperations.read')
        || (!empty($_SESSION['loggedin']) && !empty($_SESSION['username']) && !$Settings->hasPermission('cooperations.view'))) {
        echo return_rest('You do not have permission to access cooperations.', 0, 403);
        return;
    }
    if (!$Settings->featureEnabled('cooperations')) {
        echo return_rest('Cooperations are not enabled.', 0, 404);
        return;
    }
    try {
        if (isset($_GET['json']) && !is_string($_GET['json'])) throw new InvalidArgumentException('Invalid JSON filter.');
        $filter = $_GET['filter'] ?? (isset($_GET['json']) ? json_decode($_GET['json'], true, 512, JSON_THROW_ON_ERROR) : []);
        if (!is_array($filter) || ($filter !== [] && array_is_list($filter))) throw new InvalidArgumentException('Invalid filter.');
        $privateFields = ['documents', 'legacy_cooperation', 'legacy_organization_id'];
        $operators = ['$and', '$or', '$nor', '$eq', '$ne', '$in', '$nin', '$all', '$gt', '$gte', '$lt', '$lte', '$exists', '$regex', '$options', '$not', '$elemMatch', '$size', '$type'];
        $normalize = static function (array $node) use (&$normalize, $privateFields, $operators): array {
            foreach ($node as $field => &$value) {
                if (is_string($field)) {
                    if (in_array(explode('.', $field)[0], $privateFields, true)) throw new InvalidArgumentException('This field is not available through the cooperation API.');
                    if (str_starts_with($field, '$') && !in_array($field, $operators, true)) throw new InvalidArgumentException('Unsupported filter operator.');
                }
                if ($field === '_id') {
                    if (is_string($value) && DB::is_ObjectID($value)) $value = DB::to_ObjectID($value);
                    elseif (is_array($value)) {
                        foreach ($value as $operator => &$operand) {
                            if (in_array($operator, ['$eq', '$ne'], true) && is_string($operand) && DB::is_ObjectID($operand)) $operand = DB::to_ObjectID($operand);
                            elseif (in_array($operator, ['$in', '$nin', '$all'], true) && is_array($operand)) {
                                $operand = array_map(static fn($id) => is_string($id) && DB::is_ObjectID($id) ? DB::to_ObjectID($id) : $id, $operand);
                            }
                        }
                        unset($operand);
                    }
                }
                if (is_array($value)) $value = $normalize($value);
            }
            unset($value);
            return $node;
        };
        $filter = $normalize($filter);
        $status = $_GET['status'] ?? 'all';
        if (!is_string($status) || !in_array($status, ['all', 'active', 'future', 'expired', 'unknown'], true)) throw new InvalidArgumentException('Invalid cooperation status.');
        $search = $_GET['search'] ?? '';
        if (!is_string($search)) throw new InvalidArgumentException('Invalid search.');
        $result = [];
        foreach ($osiris->cooperations->find($filter, ['projection' => array_fill_keys($privateFields, 0), 'sort' => ['start' => -1, '_id' => 1]]) as $record) {
            $output = DB::doc2Arr($record);
            $output['id'] = (string) $output['_id'];
            unset($output['_id']);
            foreach ($privateFields as $field) unset($output[$field]);
            try { $output['status'] = Cooperations::status($output); }
            catch (InvalidArgumentException $error) { $output['status'] = 'unknown'; }
            if ($status !== 'all' && $output['status'] !== $status) continue;
            $output['title'] = Cooperations::title($output, $osiris);
            $output = apiLocalizedFields($output, ['description']);
            if (trim($search) !== '') {
                $plain = [];
                array_walk_recursive($output, static function ($value) use (&$plain) { if (is_scalar($value)) $plain[] = (string) $value; });
                if (mb_stripos(strip_tags(implode(' ', $plain)), trim($search)) === false) continue;
            }
            $result[] = $output;
        }
        echo return_rest($result, count($result), 200, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    } catch (InvalidArgumentException | JsonException $error) {
        echo return_rest($error->getMessage(), 0, 400);
    } catch (MongoDB\Driver\Exception\Exception $error) {
        echo return_rest('Invalid cooperation filter.', 0, 400);
    }
});

Route::get('/api/(initiatives|objectives)', function ($entity) {
    include_once BASEPATH . '/php/init.php';
    require_once BASEPATH . '/php/Initiatives.php';
    if (!apikey_check($_GET['apikey'] ?? null, 'initiatives.read')
        || (!empty($_SESSION['loggedin']) && !empty($_SESSION['username']) && !Initiatives::canView($Settings))) {
        echo return_rest('You do not have permission to access these initiatives.', 0, 403);
        return;
    }
    if (!$Settings->featureEnabled('initiatives')) {
        echo return_rest('Initiatives are not enabled.', 0, 404);
        return;
    }
    try {
        if (isset($_GET['json']) && !is_string($_GET['json'])) throw new InvalidArgumentException('Invalid JSON filter.');
        $filter = $_GET['filter'] ?? (isset($_GET['json']) ? json_decode($_GET['json'], true, 512, JSON_THROW_ON_ERROR) : []);
        if (!is_array($filter)) throw new InvalidArgumentException('Invalid filter.');
        // Only the primary key uses BSON; relationship filters remain strings.
        $groups = [&$filter];
        for ($i = 0; $i < count($groups); $i++) {
            foreach ($groups[$i] as $field => &$value) {
                if (in_array($field, ['$and', '$or', '$nor'], true)) {
                    if (!is_array($value) || !array_is_list($value)) throw new InvalidArgumentException('Invalid logical filter.');
                    foreach ($value as &$group) {
                        if (!is_array($group)) throw new InvalidArgumentException('Invalid logical filter.');
                        $groups[] = &$group;
                    }
                    unset($group);
                } elseif ($field === '_id') {
                    if (!is_array($value)) {
                        if (is_string($value) && DB::is_ObjectID($value)) $value = DB::to_ObjectID($value);
                    } else {
                        foreach ($value as $operator => &$operand) {
                            if (in_array($operator, ['$eq', '$ne'], true) && is_string($operand) && DB::is_ObjectID($operand)) $operand = DB::to_ObjectID($operand);
                            elseif (in_array($operator, ['$in', '$nin', '$all'], true) && is_array($operand)) {
                                foreach ($operand as &$reference) if (is_string($reference) && DB::is_ObjectID($reference)) $reference = DB::to_ObjectID($reference);
                                unset($reference);
                            }
                        }
                        unset($operand);
                    }
                }
            }
            unset($value);
        }
        unset($groups);
        $parent = null;
        if (isset($_GET['initiative']) && $entity === 'objectives') {
            if (!is_string($_GET['initiative']) || !DB::is_ObjectID($_GET['initiative'])) throw new InvalidArgumentException('Invalid initiative ID.');
            $parent = strtolower($_GET['initiative']);
        }
        if ($parent !== null) $filter = $filter ? ['$and' => [$filter, ['initiative' => $parent]]] : ['initiative' => $parent];
        $records = $osiris->$entity->find($filter)->toArray();
        $status = $_GET['status'] ?? 'all';
        if (!is_string($status) || !in_array($status, ['current', 'past', 'all'], true)) throw new InvalidArgumentException('Invalid status. Use current, past or all.');
        $search = $_GET['search'] ?? '';
        if (!is_string($search)) throw new InvalidArgumentException('Invalid search.');
        $result = [];
        foreach (Initiatives::sortCurrentFirst($records) as $record) {
            $record = DB::doc2Arr($record);
            $past = !empty($record['inactive']) || Initiatives::isExpired($record);
            if (($status === 'current' && $past) || ($status === 'past' && !$past)) continue;
            $output = $record;
            $output['id'] = (string) $output['_id'];
            unset($output['_id']);
            if (isset($output['initiative'])) $output['initiative'] = (string) $output['initiative'];
            $output = apiLocalizedFields($output, ['name', 'title', 'description']);
            $text = [];
            array_walk_recursive($output, function ($value) use (&$text) { if (is_scalar($value)) $text[] = (string) $value; });
            if ($search !== '' && mb_stripos(strip_tags(implode(' ', $text)), trim($search)) === false) continue;
            $result[] = $output;
        }
        echo return_rest($result, count($result), 200, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    } catch (InvalidArgumentException | JsonException $error) {
        echo return_rest($error->getMessage(), 0, 400);
    }
});

Route::get('/api/(initiatives|objectives)/([^/]+)', function ($entity, $id) {
    include_once BASEPATH . '/php/init.php';
    require_once BASEPATH . '/php/Initiatives.php';
    if (!apikey_check($_GET['apikey'] ?? null, 'initiatives.read')
        || (!empty($_SESSION['loggedin']) && !empty($_SESSION['username']) && !Initiatives::canView($Settings))) {
        echo return_rest('You do not have permission to access these initiatives.', 0, 403);
        return;
    }
    if (!$Settings->featureEnabled('initiatives')) {
        echo return_rest('Initiatives are not enabled.', 0, 404);
        return;
    }
    $document = DB::is_ObjectID($id) ? $osiris->$entity->findOne(['_id' => DB::to_ObjectID($id)]) : null;
    if (!$document) { echo return_rest('Record not found.', 0, 404); return; }
    $document = DB::doc2Arr($document);
    $document['id'] = (string) $document['_id'];
    unset($document['_id']);
    if (isset($document['initiative'])) $document['initiative'] = (string) $document['initiative'];
    echo return_rest(apiLocalizedFields($document, ['name', 'title', 'description']), 1, 200, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
});

Route::get('/api/(initiatives|objectives)/([^/]+)/(objectives|activities|projects|proposals|events|infrastructures|deadlines)', function ($entity, $id, $relation) {
    include_once BASEPATH . '/php/init.php';
    require_once BASEPATH . '/php/Initiatives.php';
    if (!apikey_check($_GET['apikey'] ?? null, 'initiatives.read')
        || (!empty($_SESSION['loggedin']) && !empty($_SESSION['username']) && !Initiatives::canView($Settings))) {
        echo return_rest('You do not have permission to access these initiatives.', 0, 403);
        return;
    }
    if (!$Settings->featureEnabled('initiatives')) {
        echo return_rest('Initiatives are not enabled.', 0, 404);
        return;
    }
    $contentScopes = ['activities' => 'activities.read', 'projects' => 'projects.read', 'proposals' => 'projects.read', 'events' => 'events.read', 'infrastructures' => 'infrastructures.read', 'deadlines' => 'events.read'];
    if ($relation !== 'objectives' && !apikey_check($_GET['apikey'] ?? null, $contentScopes[$relation])) {
        echo return_rest('The API client does not have the content read scope.', 0, 403);
        return;
    }
    $document = DB::is_ObjectID($id) ? $osiris->$entity->findOne(['_id' => DB::to_ObjectID($id)]) : null;
    if (!$document) { echo return_rest('Record not found.', 0, 404); return; }
    $document = DB::doc2Arr($document);
    try {
        if ($relation === 'objectives') {
            if ($entity !== 'initiatives') { echo return_rest('Relation not found.', 0, 404); return; }
            if (isset($_GET['json']) && !is_string($_GET['json'])) throw new InvalidArgumentException('Invalid JSON filter.');
            $filter = $_GET['filter'] ?? (isset($_GET['json']) ? json_decode($_GET['json'], true, 512, JSON_THROW_ON_ERROR) : []);
            if (!is_array($filter)) throw new InvalidArgumentException('Invalid filter.');
            // Only the primary key uses BSON; relationship filters remain strings.
            $groups = [&$filter];
            for ($i = 0; $i < count($groups); $i++) {
                foreach ($groups[$i] as $field => &$value) {
                    if (in_array($field, ['$and', '$or', '$nor'], true)) {
                        if (!is_array($value) || !array_is_list($value)) throw new InvalidArgumentException('Invalid logical filter.');
                        foreach ($value as &$group) {
                            if (!is_array($group)) throw new InvalidArgumentException('Invalid logical filter.');
                            $groups[] = &$group;
                        }
                        unset($group);
                    } elseif ($field === '_id') {
                        if (!is_array($value)) {
                            if (is_string($value) && DB::is_ObjectID($value)) $value = DB::to_ObjectID($value);
                        } else {
                            foreach ($value as $operator => &$operand) {
                                if (in_array($operator, ['$eq', '$ne'], true) && is_string($operand) && DB::is_ObjectID($operand)) $operand = DB::to_ObjectID($operand);
                                elseif (in_array($operator, ['$in', '$nin', '$all'], true) && is_array($operand)) {
                                    foreach ($operand as &$reference) if (is_string($reference) && DB::is_ObjectID($reference)) $reference = DB::to_ObjectID($reference);
                                    unset($reference);
                                }
                            }
                            unset($operand);
                        }
                    }
                }
                unset($value);
            }
            unset($groups);
            $parent = null;
            if (isset($_GET['initiative'])) {
                if (!is_string($_GET['initiative']) || !DB::is_ObjectID($_GET['initiative'])) throw new InvalidArgumentException('Invalid initiative ID.');
                $parent = strtolower($_GET['initiative']);
            }
            $constraint = ['initiative' => (string) $document['_id']];
            $filter = $filter ? ['$and' => [$filter, $constraint]] : $constraint;
            $records = $parent !== null && (string) $parent !== $id ? [] : $osiris->objectives->find($filter)->toArray();
            $status = $_GET['status'] ?? 'all';
            if (!is_string($status) || !in_array($status, ['current', 'past', 'all'], true)) throw new InvalidArgumentException('Invalid status. Use current, past or all.');
            $search = $_GET['search'] ?? '';
            if (!is_string($search)) throw new InvalidArgumentException('Invalid search.');
            $result = [];
            foreach (Initiatives::sortCurrentFirst($records) as $record) {
                $record = DB::doc2Arr($record);
                $past = !empty($record['inactive']) || Initiatives::isExpired($record);
                if (($status === 'current' && $past) || ($status === 'past' && !$past)) continue;
                $output = $record;
                $output['id'] = (string) $output['_id'];
                unset($output['_id']);
                if (isset($output['initiative'])) $output['initiative'] = (string) $output['initiative'];
                $output = apiLocalizedFields($output, ['name', 'title', 'description']);
                $text = [];
                array_walk_recursive($output, function ($value) use (&$text) { if (is_scalar($value)) $text[] = (string) $value; });
                if ($search !== '' && mb_stripos(strip_tags(implode(' ', $text)), trim($search)) === false) continue;
                $result[] = $output;
            }
            echo return_rest($result, count($result), 200, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return;
        }
        $collection = $relation === 'events' ? 'conferences' : $relation;
        $feature = match ($relation) { 'projects', 'proposals' => 'projects', 'infrastructures' => 'infrastructures', 'deadlines' => 'deadlines', default => null };
        if ($feature !== null && !$Settings->featureEnabled($feature)) { echo return_rest([], 0, 200, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); return; }
        $filter = [$entity => (string) $document['_id']];
        if (!empty($_SESSION['loggedin']) && !empty($_SESSION['username'])) {
            if ($relation === 'activities') $filter = $Settings->getActivityFilter($filter);
            if (in_array($relation, ['projects', 'proposals'], true) && !$Settings->hasPermission($relation . '.view')) $filter['$or'] = [['persons.user' => $_SESSION['username']], ['created_by' => $_SESSION['username']]];
            if ($relation === 'infrastructures' && !$Settings->hasPermission('infrastructures.view')) $filter['persons.user'] = $_SESSION['username'];
        }
        $result = [];
        foreach ($osiris->$collection->find($filter, ['sort' => ['year' => -1, 'start_date' => -1, 'start' => -1]]) as $record) {
            $record = DB::doc2Arr($record);
            $record['id'] = (string) ($record['id'] ?? $record['_id']);
            unset($record['_id']);
            $result[] = apiLocalizedFields($record, ['name', 'title', 'subtitle', 'abstract', 'description']);
        }
        echo return_rest($result, count($result), 200, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    } catch (InvalidArgumentException | JsonException $error) {
        echo return_rest($error->getMessage(), 0, 400);
    }
});

Route::get('/api/activities', function () {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";
    $customPaths = CustomFields::queryPaths($osiris);

    if (!apikey_check($_GET['apikey'] ?? null, 'activities.read')) {
        echo return_permission_denied();
        die;
    }

    include_once BASEPATH . "/php/Render.php";

    $filter = [];
    if (isset($_GET['filter'])) {
        $filter = $_GET['filter'];
    }
    if (isset($_GET['json'])) {
        $filter = json_decode($_GET['json'], true);
    }

    if (!isset($_GET['apikey']) && isset($_SESSION['username'])) {
        $filter = $Settings->getActivityFilter($filter);
    }

    $filter = CustomFields::filterPaths($filter, $customPaths);

    if (isset($_GET['aggregate'])) {
        // aggregate by one column
        $group = $customPaths[$_GET['aggregate']] ?? $_GET['aggregate'];
        $aggregate = [
            ['$match' => $filter],
        ];
        if ($group === 'funding_organization') {
            $aggregate[] = ['$unwind' => '$funding_organization'];
        } elseif (strpos($group, 'authors') !== false) {
            $aggregate[] = ['$unwind' => '$authors'];
        }
        $aggregate[] =
            ['$group' => ['_id' => '$' . $group, 'count' => ['$sum' => 1]]];

        $aggregate[] = ['$sort' => ['count' => -1]];
        $aggregate[] = ['$project' => ['_id' => 0, 'value' => '$_id', 'count' => 1]];
        // $aggregate[] = ['$limit' => 10];
        $aggregate[] = ['$sort' => ['count' => -1]];
        $aggregate[] = ['$project' => ['_id' => 0, 'value' => 1, 'count' => 1]];
        // $aggregate = array_merge($filter);

        $result = $osiris->activities->aggregate(
            $aggregate
        )->toArray();
        echo return_rest($result, count($result));
        die;
    }

    if (isset($_GET['full'])) {
        $cursor = $osiris->activities->find(
            $filter,
            [
                'sort' => ['_id' => -1],
                // 'projection' => ['rendered' => 0, 'files' => 0],
                'batchSize' => 500,
                // 'noCursorTimeout' => true, // nur wenn nötig
            ]
        );
        return_rest_stream($cursor);
        return;
    }

    $projection = [
        '_id' => 0,
        'id' => ['$toString' => '$_id'],
    ];

    if (isset($_GET['columns'])) {
        $columns = $_GET['columns'];
        foreach ($columns as $c) {
            if (in_array($c, ['web', 'print', 'icon', 'type', 'subtype', 'authors', 'title', 'departments'])) {
                $projection[$c] = '$rendered.' . $c;
            } else {
                $projection[$c] = '$' . $c;
            }
        }
    } else {
        $projection = [
            '_id' => 0,
            'id' => ['$toString' => '$_id'],
            'activity' => '$rendered.web',
            // 'print' => '$rendered.print',
            'icon' => '$rendered.icon',
            'type' => '$rendered.type',
            'subtype' => '$rendered.subtype',
            'year' => '$year',
            // 'authors' => '$rendered.authors',
            // 'title' => '$rendered.title',
            // 'departments' => '$units'
        ];
    }

    foreach ($projection as $key => &$expression) {
        if (isset($customPaths[$key]) && ($expression === 1 || $expression === '$' . $key)) $expression = '$' . $customPaths[$key];
    }
    unset($expression);

    $pipeline = [];
    // Nur `$match` hinzufügen, wenn `$filter` nicht leer ist
    if (!empty($filter)) {
        $pipeline[] = ['$match' => $filter];
    }
    // Füge das Sortieren und die Projektion hinzu
    $pipeline[] = ['$sort' => ['year' => -1]];
    $pipeline[] = [
        '$project' => $projection
    ];

    // Führe die Aggregation aus
    $result = $osiris->activities->aggregate($pipeline)->toArray();

    echo return_rest($result, count($result));
});


Route::get('/api/html', function () {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";

    if (!apikey_check($_GET['apikey'] ?? null, 'activities.read')) {
        echo return_permission_denied();
        die;
    }

    include_once BASEPATH . "/php/Render.php";
    include_once BASEPATH . "/php/Document.php";
    $Format = new Document(true, 'dsmz.de');
    $Format->full = true;
    // $Format->abbr_journal = true;

    $result = [];
    $docs = $osiris->activities->find([
        'type' => 'publication',
        'authors.aoi' => ['$in' => [true, 1, '1']],
        'year' => ['$gte' => $Settings->get('startyear', 1900)]
    ]);

    foreach ($docs as $i => $doc) {
        if (isset($_GET['limit']) && $i >= $_GET['limit']) break;

        if (isset($doc['rendered'])) {
            $rendered = $doc['rendered'];
        } else {
            $rendered = renderActivities(['_id' => $doc['_id']]);
        }

        $link = null;
        if (!empty($doc['doi'] ?? null)) {
            $link = "https://dx.doi.org/" . $doc['doi'];
        } elseif (!empty($doc['pubmed'] ?? null)) {
            $link = "https://www.ncbi.nlm.nih.gov/pubmed/" . $doc['pubmed'];
        } elseif (!empty($doc['link'] ?? null)) {
            $link = $doc['link'];
        }
        $depts = DB::doc2Arr($doc['units'] ?? []);
        $depts = array_intersect($depts, array_keys($Departments));
        $depts = array_values($depts);
        $entry = [
            'id' => strval($doc['_id']),
            'html' => $rendered['print'],
            'year' => $doc['year'] ?? null,
            'departments' => $depts,
            'link' => $link
        ];
        $result[] = $entry;
    }

    echo return_rest($result, count($result));
});

Route::get('/api/all-activities', function () {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";

    if (!apikey_check($_GET['apikey'] ?? null, 'activities.read')) {
        echo return_permission_denied();
        die;
    }

    include_once BASEPATH . "/php/Render.php";

    // render all activities that have not rendered yet (e.g. after data import)
    renderActivities(['rendered' => ['$exists' => false]], false);

    include_once BASEPATH . "/php/Document.php";

    $user = $_GET['user'] ?? $_SESSION['username'] ?? null;
    $page = $_GET['page'] ?? 'all-activities';

    $filter = [];
    if (isset($_GET['filter'])) {
        $filter = $_GET['filter'];
    }
    if (isset($_GET['json'])) {
        $filter = json_decode($_GET['json'], true);
    }

    if (isset($filter['projects'])) {
        $filter['projects'] = DB::to_ObjectID($filter['projects']);
    }
    if (isset($_GET['type']) && $_GET['type'] !== '') {
        $filter['type'] = $_GET['type'];
    }
    $perm_filter = $Settings->getActivityFilter($filter);
    if ($page == "my-activities") {
        // reduced filter for my activities
        if (!empty($perm_filter)) {
            $filter = ['$and' => [$perm_filter]];
        } else {
            $filter = [];
        }
        $filter['$and'][] = [
            'rendered.users' => $user
        ];
    } else if (!empty($perm_filter)) {
        if (!isset($_GET['apikey']) && isset($_SESSION['username'])) {
            $filter['$and'][] = $perm_filter;
        }
    }
    $display = $USER['display_activities'] ?? 'web';
    $activityField = $display === 'web'
        ? '$rendered.web'
        : '$rendered.print';

    $pipeline = [];
    if (!empty($filter)) {
        $pipeline[] = ['$match' => $filter];
    }
    $pipeline[] = ['$project' => [
        '_id' => 0,
        'id' => ['$toString' => '$_id'],
        'quarter' => ['$ifNull' => ['$rendered.quarter', '']],
        'icon' => '$rendered.icon',
        'activity' => $activityField,
        'links' => ['$literal' => ''],
        'search-text' => '$rendered.print',
        'start' => ['$ifNull' => ['$start_date', '']],
        'end' => ['$ifNull' => ['$end_date', '']],
        'departments' => '$units',
        'epub' => '$epub',
        'type' => '$rendered.type',
        'subtype' => '$rendered.subtype',
        'year' => ['$ifNull' => ['$year', 0]],
        'authors' => ['$ifNull' => ['$rendered.authors', '']],
        'editors' => ['$ifNull' => ['$rendered.editors', '']],
        'title' => ['$ifNull' => ['$rendered.title', '']],
        'topics' => ['$ifNull' => ['$topics', []]],
        'raw_type' => '$type',
        'raw_subtype' => '$subtype',
        'affiliated' => ['$ifNull' => ['$affiliated', false]],
        'workflow' => ['$ifNull' => ['$workflow.status', 'verif']],
        'tags' => '$tags'
    ]];

    // Opt-in only: the central All Activities table requests paged results.
    // Missing render data has already been repaired above, before either response mode.
    if (($_GET['server_side'] ?? '') === '1' && $page === 'activities') {
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        require_once BASEPATH . '/php/activity_table.php';
        try {
            $response = activityTableResponse($osiris->activities, $filter, $pipeline[count($pipeline) - 1]['$project'], $_GET);
        } catch (InvalidArgumentException $exception) {
            http_response_code(400);
            $response = ['draw' => max(0, (int) ($_GET['draw'] ?? 0)), 'recordsTotal' => 0,
                'recordsFiltered' => 0, 'data' => [], 'error' => $exception->getMessage()];
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');
        echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        return;
    }

    // stream output
    header("Content-Type: application/json; charset=utf-8");
    header("Pragma: no-cache");
    header("Expires: 0");
    echo '{"status":200,"data":[';
    $i = 0;
    $first = true;

    $cursor = $osiris->activities->aggregate($pipeline);

    foreach ($cursor as $doc) {
        $i++;
        // Pfad-Anpassung wie bisher
        if (isset($_GET['path'])) {
            $doc['activity'] = str_replace(
                [ROOTPATH . "/activities/view", ROOTPATH . "/profile"],
                [$_GET['path'] . "/activity", $_GET['path'] . "/person"],
                $doc['activity']
            );
        } elseif ($page === 'portal') {
            $doc['activity'] = str_replace(
                [ROOTPATH . "/activities/view", ROOTPATH . "/profile"],
                ["/activity", "/person"],
                $doc['activity']
            );
        }
        if (!$first) echo ',';
        echo json_encode($doc, JSON_NUMERIC_CHECK | JSON_UNESCAPED_SLASHES);
        $first = false;
        flush();
    }
    echo '],"count":' . $i . '}';
    // echo return_rest_stream($result, count($result));
});



Route::get('/api/spectrum-activities', function () {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";

    if (!apikey_check($_GET['apikey'] ?? null, 'activities.read')) {
        echo return_permission_denied();
        die;
    }

    include_once BASEPATH . "/php/Document.php";

    $name = $_GET['spectrum'];

    $spectrum = $osiris->activities->aggregate(
        [
            ['$match' => ['spectrum.display_name' => $name]],
            ['$project' => ['rendered' => 1, 'spectrum' => 1]],
            ['$unwind' => '$spectrum'],
            ['$match' => ['spectrum.display_name' => $name]],
            ['$sort' => ['spectrum.score' => -1]],
            ['$project' => [
                '_id' => 0,
                'score' => '$spectrum.score',
                'icon' => '$rendered.icon',
                'activity' => '$rendered.web',
                'type' => '$rendered.type',
                'id' => ['$toString' => '$_id']
            ]]
        ]
    )->toArray();

    echo return_rest($spectrum);
});


Route::get('/api/(conferences|events|deadlines)', function ($type) {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";
    $customPaths = CustomFields::queryPaths($osiris);

    if (!apikey_check($_GET['apikey'] ?? null, 'events.read')) {
        echo return_permission_denied();
        die;
    }
    $collection = 'conferences';
    $filter = [];

    if ($type === 'deadlines') {
        $collection = 'deadlines';
    }
    $filter = CustomFields::filterPaths($filter, $customPaths);
    $events = $osiris->$collection->find(
        $filter,
        ['sort' => ['start' => -1]]
    )->toArray();

    foreach ($events as $i => $row) {
        $events[$i]['id'] = strval($row['_id']);
        if ($type == 'deadlines') {
            $roles = DB::doc2Arr($row['roles'] ?? []);
            $events[$i]['relevant'] = !empty(array_intersect($Settings->roles, $roles));
        }
    }

    echo return_rest($events);
});

Route::get('/api/users', function () {
    error_reporting(E_ERROR | E_PARSE);
    if (!isset($_POST['debug'])) {
        error_reporting(E_ERROR);
        ini_set('display_errors', 0);
    }
    include_once BASEPATH . "/php/init.php";
    $customPaths = CustomFields::queryPaths($osiris);

    if (!apikey_check($_GET['apikey'] ?? null, 'persons.read')) {
        echo return_permission_denied();
        die;
    }
    $path = ROOTPATH;
    if (isset($_GET['path'])) {
        $path = $_GET['path'];
    }

    $filter = ['username' => ['$ne' => null]];
    if (isset($_GET['filter'])) {
        $filter = $_GET['filter'];
        if (is_string($filter)) {
            $filter = json_decode($filter, true);
        }
        if (isset($filter['is_active'])) {
            if (boolval($filter['is_active']) === true) {
                $filter['is_active'] = ['$ne' => false];
            } else {
                $filter['is_active'] = false;
            }
        }
    }
    if (isset($_GET['json'])) {
        $filter = json_decode($_GET['json'], true);
    }
    if (isset($filter['units'])) {
        $filter['current_units'] = ['$in' => (array) $filter['units']];
        unset($filter['units']);
    }
    $filter = CustomFields::filterPaths($filter, $customPaths);
    if (!filter_var($_GET['include_functional'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
        $filter = ['$and' => [$filter, ['is_functional' => ['$ne' => true]]]];
    }
    $result = $osiris->persons->find($filter)->toArray();

    if (isset($_GET['full'])) {
        foreach ($result as &$person) {
            $person = apiLocalizedFields(DB::doc2Arr($person), ['position', 'research_profile', 'biography', 'education']);
            if (array_key_exists('research', $person)) {
                $person['research'] = apiLocalizedList($person['research']);
            }
        }
        unset($person);
        echo return_rest($result, count($result));
        die;
    }

    // Only the person browser opts into thumbnails. Fetch image versions once,
    // without loading the image binaries or querying once per person.
    $listImages = filter_var($_GET['list_images'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $imageVersions = [];
    $dbPictures = $listImages && $Settings->featureEnabled('db_pictures');
    if ($dbPictures && !empty($result)) {
        foreach ($osiris->userImages->find(
            ['user' => ['$in' => array_column($result, 'username')]],
            ['projection' => ['user' => 1, '_id' => 1]]
        ) as $image) {
            $imageVersions[$image['user']] = (string) $image['_id'];
        }
    }

    $topicsEnabled = $Settings->featureEnabled('topics') && $osiris->topics->count() > 0;
    $table = [];
    foreach ($result as $user) {
        $localizedPosition = apiLocalized($user['position'] ?? '');
        $positionText = is_array($localizedPosition)
            ? localized($localizedPosition)
            : $localizedPosition;
        $subtitle = "";
        if (isset($user['is_active']) && !$user['is_active']) {
            $subtitle = '<span class="badge text-danger">' . t('common.former_employee') . '</span>';
        } elseif (isset($_GET['subtitle'])) {
            if ($_GET['subtitle'] == 'position') {
                $subtitle = e($positionText);
            } else {
                $subtitle = $user[$_GET['subtitle']] ?? '';
            }
        } else foreach (($user['depts'] ?? []) as $i => $d) {
            $dept = implode('/', $Groups->getParents($d));
            $subtitle .= '<a href="' . $path . '/groups/view/' . $d . '">
                    ' . $dept . '
                </a>';
        }
        if (!empty($user['is_functional'])) {
            $subtitle .= ' <span class="badge signal">' . t('people.functional_account') . '</span>';
        }
        $guest = '';
        if (isset($user['is_guest']) && $user['is_guest']) {
            $guest = ' <i class="ph ph-user-plus float-right text-signal" title="' . t('people.guest_account') . '"></i>';
        }
        $topics = '';
        if ($topicsEnabled && $user['topics'] ?? false) {
            $topics = '<span class="topic-icons">';
            foreach ($user['topics'] as $topic) {
                $topics .= '<a href="' . ROOTPATH . '/topics/view/' . $topic . '" class="topic-icon topic-' . $topic . '"></a> ';
            }
            $topics .= '</span>';
        }
        // dump($Groups->deptHierarchy($user['units'] ?? [], 1)['id'], true);
        $units = $Groups->getPersonDept($user['current_units'] ?? []);
        if (empty(trim($user['last'])) && empty(trim($user['first']))) {
            if (empty($user['username'])) {
                // this should not happen, but if it does, we set a default name
                $user['username'] = 'unknown_user';
            }
            $user['last'] = $user['username'];
        }
        if (isset($_GET['columns'])) {
            $columns = $_GET['columns'];
            $entry = [
                'id' => strval($user['_id']),
                'username' => $user['username'],
                'name' => $user['first'] . " " . $user['last'],
                'first' => $user['first'],
                'last' => $user['last'],
                'position' => $localizedPosition,
                'mail' => $user['mail'] ?? '',
            ];
            foreach ($columns as $col) {
                $entry[$col] = isset($customPaths[$col]) ? localized($user[$col] ?? '', 'en') : ($user[$col] ?? null);
            }
            $table[] = $entry;
        } else {
            if ($listImages) {
                $username = (string) $user['username'];
                $version = $imageVersions[$username] ?? null;
                if (!$dbPictures && basename($username) === $username && !str_contains($username, '\\')) {
                    $imageFile = BASEPATH . '/img/users/' . $username . '.jpg';
                    if (is_file($imageFile)) $version = filemtime($imageFile) . '-' . filesize($imageFile);
                }
                $imageUrl = $version === null ? ROOTPATH . '/img/no-photo.png'
                    : ROOTPATH . '/image/person-list/' . rawurlencode($username) . '?v=' . rawurlencode($version);
                $profileImage = '<img src="' . e($imageUrl) . '" alt="" class="profile-img" width="40" height="60" loading="lazy" decoding="async">';
            } else {
                $profileImage = $Settings->printProfilePicture($user['username'], 'profile-img');
            }
            $table[] = [
                'id' => strval($user['_id']),
                'username' => $user['username'],
                'img' => $profileImage,
                'html' =>  "<div class='w-full'>
                    <div style='display: none;'>" . $user['first'] . " " . $user['last'] . "</div>$guest
                    $topics
                    <h5 class='my-0'>
                        <a href='" . $path . "/profile/" . $user['_id'] . "'>
                            " . ($user['academic_title'] ?? '') . " " . $user['first'] . " " . $user['last'] . "
                        </a>
                    </h5>
                    <small>
                        " . $subtitle . "
                    </small>
                    <span class='hidden'>$user[username]</span>
                </div>",
                'name' => $user['first'] . " " . $user['last'],
                'names' => !empty($user['names'] ?? null) ? implode(', ', DB::doc2Arr($user['names'])) : '',
                'first' => $user['first'],
                'last' => $user['last'],
                'position' => $localizedPosition,
                'mail' => $user['mail'] ?? '',
                'telephone' => $user['telephone'] ?? '',
                'orcid' => $user['orcid'] ?? '',
                'academic_title' => $user['academic_title'],
                'dept' => $units,
                'active' => ($user['is_active'] ?? true) ? 'yes' : 'no',
                'is_functional' => (bool) ($user['is_functional'] ?? false),
                'public_image' => $user['public_image'] ?? true,
                'topics' => $user['topics'] ?? array(),
                'keywords' => $user['keywords'] ?? array(),
                'roles' => $user['roles'] ?? array(),
            ];
        }
    }
    echo return_rest($table, count($table));
});



Route::get('/api/users/(.*)', function ($id) {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";

    if (!apikey_check($_GET['apikey'] ?? null, 'persons.read')) {
        echo return_permission_denied();
        die;
    }

    if (DB::is_ObjectID($id)) {
        $filter = ['_id' => DB::to_ObjectID($id)];
    } else {
        $filter = ['username' => $id];
    }
    $options = [];
    if (isset($_GET['columns'])) {
        $options['projection'] = [
            'id' => ['$toString' => '$_id']
        ];
        foreach ($_GET['columns'] as $c) {
            $options['projection'][$c] = 1;
        }
    }
    $user = $osiris->persons->findOne($filter, $options);

    if (empty($user)) {
        echo return_rest('User not found', 0, 404);
        die;
    }

    $user = apiLocalizedFields(DB::doc2Arr($user), ['position', 'research_profile', 'biography', 'education']);
    if (array_key_exists('research', $user)) {
        $user['research'] = apiLocalizedList($user['research']);
    }
    echo return_rest($user, 1);
});

Route::get('/api/user-units/(.*)', function ($id) {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";

    if (!apikey_check($_GET['apikey'] ?? null, 'persons.read')) {
        echo return_permission_denied();
        die;
    }
    if (DB::is_ObjectID($id)) {
        $filter = ['_id' => DB::to_ObjectID($id)];
    } else {
        $filter = ['username' => $id];
    }
    $person = $osiris->persons->findOne($filter, ['units' => 1, 'last' => 1, 'first' => 1]);
    if (empty($person)) {
        echo return_rest(t('common.user_not_found'), 0, 404);
        die;
    }
    if (empty($person['units'] ?? null)) {
        return_rest([
            'name' => $person['first'] . ' ' . $person['last'],
            'units' => []
        ]);
    }
    $used_unit_ids = [];
    $units = [];
    $person_units = DB::doc2Arr($person['units'] ?? []);
    // reverse to see newest first
    $person_units = array_reverse($person_units);
    foreach ($person_units as $unit) {
        // make sure units are unique
        if (in_array($unit['unit'], $used_unit_ids)) continue; // skip duplicates
        $unit['in_past'] =  isset($unit['end']) && date('Y-m-d') > $unit['end'];
        $group = $Groups->getGroup($unit['unit']);
        $unit['name'] = apiLocalized($group['name'] ?? 'Unit not found');
        $used_unit_ids[] = $unit['unit'];
        $units[] = $unit;
    }

    echo return_rest([
        'name' => $person['first'] . ' ' . $person['last'],
        'units' => $units
    ], 1);
});


Route::get('/api/teaching', function () {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";

    if (!apikey_check($_GET['apikey'] ?? null, 'teaching.read')) {
        echo return_permission_denied();
        die;
    }

    $filter = [];
    if (isset($_GET['search'])) {
        $j = new \MongoDB\BSON\Regex(trim($_GET['search']), 'i');
        $filter = ['$or' =>  [
            ['title' => ['$regex' => $j]],
            ['module' => $_GET['search']]
        ]];
    }
    $result = $osiris->teaching->find($filter)->toArray();
    $teaching = [];
    foreach ($result as $doc) {
        $aff = $doc['affiliation'] ?? '';
        if (DB::is_ObjectID($aff)) {
            $aff = $osiris->organizations->findOne(['_id' => DB::to_ObjectID($aff)], ['projection' => ['name' => 1]]);
            $aff = $aff['name'] ?? '';
        }
        $t = [
            'id' => strval($doc['_id']),
            'title' => $doc['title'] ?? '',
            'module' => $doc['module'] ?? '',
            'semester' => $doc['semester'] ?? '',
            'affiliation' => $aff
        ];
        $teaching[] = $t;
    }

    echo return_rest($teaching, count($teaching));
});


Route::get('/api/(projects|proposals)', function ($type) {

    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";
    $customPaths = CustomFields::queryPaths($osiris);
    include_once BASEPATH . "/php/Project.php";
    include_once BASEPATH . "/php/project_fields.php";
    $Project = new Project();

    if (!apikey_check($_GET['apikey'] ?? null, 'projects.read')) {
        echo return_permission_denied();
        die;
    }

    $collection = $osiris->$type;

    $filter = [];
    if (isset($_GET['filter'])) {
        $filter = $_GET['filter'];
    }
    if (isset($_GET['json'])) {
        $filter = json_decode($_GET['json'], true);
    }
    if (isset($filter['public'])) $filter['public'] = boolval($filter['public']);

    if (isset($_GET['search'])) {
        $j = new \MongoDB\BSON\Regex(trim($_GET['search']), 'i');
        $filter = ['title' => ['$regex' => $j]];
    }

    if (!$Settings->hasPermission($type . '.view')) {
        $filter['$or'] = [
            ['persons.user' => $_SESSION['username']],
            ['created_by' => $_SESSION['username']]
        ];
    }

    $filter = CustomFields::filterPaths(ProjectFields::filterPaths($filter), $customPaths);

    if (isset($_GET['aggregate'])) {
        // aggregate by one column
        $group = $customPaths[$_GET['aggregate']] ?? ProjectFields::fieldPath($_GET['aggregate']);
        $aggregate = [
            ['$match' => $filter],
        ];
        if (strpos($group, 'persons') !== false) {
            $aggregate[] = ['$unwind' => '$persons'];
        } elseif ($group === 'funding_organization') {
            $aggregate[] = ['$unwind' => '$funding_organization'];
        } elseif (strpos($group, 'collaborators') !== false) {
            $aggregate[] = ['$unwind' => '$collaborators'];
        }
        $aggregate[] =
            ['$group' => ['_id' => '$' . $group, 'count' => ['$sum' => 1]]];

        $aggregate[] = ['$sort' => ['count' => -1]];
        $aggregate[] = ['$project' => ['_id' => 0, 'value' => '$_id', 'count' => 1]];
        // $aggregate[] = ['$limit' => 10];
        $aggregate[] = ['$sort' => ['count' => -1]];
        $aggregate[] = ['$project' => ['_id' => 0, 'value' => 1, 'count' => 1]];
        // $aggregate = array_merge($filter);

        $result = $collection->aggregate(
            $aggregate
        )->toArray();
        echo return_rest($result, count($result));
        die;
    }

    if (isset($_GET['full'])) {
        $cursor = $collection->find(
            $filter,
            [
                'sort' => ['_id' => -1],
                // 'projection' => ['rendered' => 0, 'files' => 0],
                'batchSize' => 500,
                // 'noCursorTimeout' => true, // nur wenn nötig
            ]
        );
        return_rest_stream($cursor);
        return;
    }


    if (isset($_GET['formatted'])) {
        $result = $collection->find($filter)->toArray();
        $data = [];
        foreach ($result as $project) {

            $Project->setProject($project);
            $data[] = [
                'id' => strval($project['_id']),
                'name' => localized($project['name'] ?? '', 'en'),
                'title' => localized($project['title'] ?? '', 'en'),
                'type' => $project['type'],
                'status' => $project['status'],
                'date_range' => $Project->getDateRange(),
                'start' => $project['start_date'] ?? '',
                'funder' => $project['funder'] ?? '-',
                'funding_organization' => $Project->printField('funding_organization', $project['funding_organization'] ?? [], true),
                'funding_numbers' => $Project->getFundingNumbers('; '),
                'applicant' => $DB->getNameFromId($project['contact'] ?? $project['supervisor'] ?? ''),
                'activities' => $osiris->activities->count(['projects' => strval(localized($project['name'] ?? '', 'en'))]),
                'role' => $project['role'] ?? '',
                'topics' => $project['topics'] ?? array(),
                'units' => $Project->getUnits(true),
                'persons' => array_column(DB::doc2Arr($project['persons'] ?? []), 'name'),
                'subproject' => $doc['subproject'] ?? false,
                'tags' => $project['tags'] ?? [],
            ];
        }
        echo return_rest($data, count($data));
    }

    $projection = [
        '_id' => 0,
        'id' => ['$toString' => '$_id'],
    ];

    if (isset($_GET['columns'])) {
        $columns = $_GET['columns'];
        foreach ($columns as $c) {
            $projection[$c] = '$' . $c;
        }
    } else if ($type == 'projects') {
        $projection = [
            '_id' => 0,
            'id' => ['$toString' => '$_id'],
            'type' => '$type',
            'acronym' => '$acronym',
            'funder' => '$funder',
            'scholarship' => '$scholarship',
            'start_date' => '$start_date',
            'end_date' => '$end_date',
            'role' => '$role',
            'applicant' => '$applicant',
            'proposal_id' => '$proposal_id',
            'units' => '$units',
            'topics' => '$topics',
            'funding_organization' => '$funding_organization',
            'name' => '$name',
            'title' => '$title',
            'persons' => '$persons',
            'subproject' => '$subproject',
            'timeline' => '$timeline',
            'tags' => '$tags',
        ];
    } else if ($type == 'proposals') {
        $projection = [
            '_id' => 0,
            'id' => ['$toString' => '$_id'],
            'name' => '$name',
            'acronym' => '$acronym',
            'type' => '$type',
            'funder' => '$funder',
            'start_date' => '$start_date',
            'end_date' => '$end_date',
            'role' => '$role',
            'applicant' => '$applicant',
            'status' => '$status',
            'units' => '$units',
            'topics' => '$topics',
            'funder' => '$funder',
            'name' => '$name',
            'title' => '$title',
            'tags' => '$tags',
            'persons' => '$persons',
        ];
    }

    foreach ($projection as $key => &$expression) {
        if (is_string($expression) && $expression === '$' . $key) $expression = '$' . ProjectFields::fieldPath($key);
    }
    unset($expression);

    foreach ($projection as $key => &$expression) {
        if (isset($customPaths[$key]) && ($expression === 1 || $expression === '$' . $key)) $expression = '$' . $customPaths[$key];
    }
    unset($expression);

    $pipeline = [];
    // Nur `$match` hinzufügen, wenn `$filter` nicht leer ist
    if (!empty($filter)) {
        $pipeline[] = ['$match' => $filter];
    }
    // Füge das Sortieren und die Projektion hinzu
    $pipeline[] = ['$sort' => ['year' => -1]];
    $pipeline[] = [
        '$project' => $projection
    ];

    // Führe die Aggregation aus
    $result = $collection->aggregate($pipeline)->toArray();

    if (!isset($_GET['raw'])) {
        foreach ($result as &$row) {
            $Project->setProject($row);
            foreach ($row as $key => $value) {
                $row[$key] = $Project->printField($key, $value);
            }
        }
    }

    echo return_rest($result, count($result));
});



Route::get('/api/search/(projects|proposals|activities|conferences|journals|persons)', function ($type) {

    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";
    $customPaths = CustomFields::queryPaths($osiris);

    $scopeByType = [
        'projects' => 'projects.read',
        'proposals' => 'projects.read',
        'activities' => 'activities.read',
        'conferences' => 'events.read',
        'journals' => 'journals.read',
        'persons' => 'persons.read',
    ];
    if (!apikey_check($_GET['apikey'] ?? null, $scopeByType[$type])) {
        echo return_permission_denied();
        die;
    }

    $collection = $osiris->$type;

    $filter = [];
    if (isset($_GET['filter'])) {
        $filter = $_GET['filter'];
    }
    if (isset($_GET['json'])) {
        $filter = json_decode($_GET['json'], true);
        if (!is_array($filter)) {
            $filter = [];
        }
        if (isset($filter['$and']) && empty($filter['$and'])) {
            // this will otherwise produce an error, because $and must be a non-empty array
            unset($filter['$and']);
        }
    }

    // recursively go through all filter fields
    array_walk_recursive($filter, function (&$value, $key) {
        if ($key == 'public') $value = boolval($value);

        if ($key == 'projects') {
            $value = DB::to_ObjectID($value);
        }
    });

    if (isset($_GET['search'])) {
        $j = new \MongoDB\BSON\Regex(trim($_GET['search']), 'i');
        $filter = ['title' => ['$regex' => $j]];
    }

    if ($type == 'projects' || $type == 'proposals') {
        include_once BASEPATH . "/php/Project.php";
        $Project = new Project();
        if (!$Settings->hasPermission($type . '.view')) {
            $filter['$or'] = [
                ['persons.user' => $_SESSION['username']],
                ['created_by' => $_SESSION['username']]
            ];
        }
    } elseif ($type == 'activities') {
        if (!isset($_GET['apikey']) && isset($_SESSION['username'])) {
            $filter = $Settings->getActivityFilter($filter);
        }
    }

    $filter = CustomFields::filterPaths($filter, $customPaths);

    if ($type === 'persons') $filter = ['$and' => [$filter, ['is_functional' => ['$ne' => true]]]];

    $unwinds = ['funding_organization', 'authors', 'editors', 'supervisors', 'persons', 'collaborators', 'topics', 'metrics', 'impact', 'units'];

    if (!empty($_GET['aggregate'])) {
        $group = $customPaths[$_GET['aggregate']] ?? $_GET['aggregate'];
        $function = $_GET['aggregate_function'] ?? 'count';
        $value_field = $_GET['aggregate_value'] ?? null;
        $allowed_functions = ['count', 'sum', 'mean', 'median'];
        $valid_field_path = '/^[A-Za-z_][A-Za-z0-9_-]*(\.[A-Za-z_][A-Za-z0-9_-]*)*$/';

        if (!in_array($function, $allowed_functions, true)) {
            echo return_rest('Unsupported aggregation function.', 0, 400);
            die;
        }
        if (!preg_match($valid_field_path, $group)) {
            echo return_rest('Invalid aggregation field.', 0, 400);
            die;
        }
        if ($function !== 'count' && (empty($value_field) || !preg_match($valid_field_path, $value_field))) {
            echo return_rest('A valid numeric value field is required for this aggregation.', 0, 400);
            die;
        }

        if (empty($filter)) {
            $aggregate = [];
        } else {
            $aggregate = [['$match' => $filter]];
        }
        $aggregate_fields = [$group];
        if ($function !== 'count') {
            $aggregate_fields[] = $value_field;
        }

        $unwind_fields = [];
        foreach ($aggregate_fields as $field) {
            $first_part = explode('.', $field)[0];
            if (in_array($first_part, $unwinds, true)) {
                $unwind_fields[$first_part] = true;
            }
        }
        foreach (array_keys($unwind_fields) as $unwind_field) {
            $aggregate[] = ['$unwind' => [
                'path' => '$' . $unwind_field,
                'preserveNullAndEmptyArrays' => true
            ]];
        }

        if ($function === 'count') {
            $aggregate[] = ['$group' => [
                '_id' => '$' . $group,
                'count' => ['$sum' => 1]
            ]];
            $aggregate[] = ['$sort' => ['count' => -1]];
            $aggregate[] = ['$project' => [
                '_id' => 0,
                'value' => '$_id',
                'count' => 1
            ]];
        } else {
            $numeric_types = ['int', 'long', 'double', 'decimal'];
            $aggregate[] = ['$match' => [
                '$expr' => [
                    '$in' => [
                        ['$type' => '$' . $value_field],
                        $numeric_types
                    ]
                ]
            ]];

            if ($function === 'median') {
                $aggregate[] = ['$group' => [
                    '_id' => '$' . $group,
                    'values' => ['$push' => '$' . $value_field]
                ]];
                $aggregate[] = ['$set' => [
                    'values' => [
                        '$sortArray' => [
                            'input' => '$values',
                            'sortBy' => 1
                        ]
                    ]
                ]];
                $aggregate[] = ['$set' => [
                    'result' => [
                        '$let' => [
                            'vars' => [
                                'value_count' => ['$size' => '$values'],
                                'middle' => [
                                    '$toInt' => [
                                        '$floor' => [
                                            '$divide' => [
                                                ['$size' => '$values'],
                                                2
                                            ]
                                        ]
                                    ]
                                ]
                            ],
                            'in' => [
                                '$cond' => [
                                    ['$eq' => [['$mod' => ['$$value_count', 2]], 1]],
                                    ['$arrayElemAt' => ['$values', '$$middle']],
                                    [
                                        '$avg' => [
                                            ['$arrayElemAt' => ['$values', ['$subtract' => ['$$middle', 1]]]],
                                            ['$arrayElemAt' => ['$values', '$$middle']]
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]];
            } else {
                $operator = $function === 'sum' ? '$sum' : '$avg';
                $aggregate[] = ['$group' => [
                    '_id' => '$' . $group,
                    'result' => [$operator => '$' . $value_field]
                ]];
            }

            $aggregate[] = ['$sort' => ['result' => -1]];
            $aggregate[] = ['$project' => [
                '_id' => 0,
                'value' => '$_id',
                'result' => 1
            ]];
        }

        $result = $collection->aggregate($aggregate)->toArray();
        echo return_rest($result, count($result));
        die;
    }

    $projection = [
        '_id' => 0,
        'id' => ['$toString' => '$_id'],
    ];
    $unwind = [];
    if (isset($_GET['columns'])) {
        $columns = $_GET['columns'];
        foreach ($columns as $c) {
            if ($c == 'id') continue;
            if ($type == 'activities' && in_array($c, ['web', 'print', 'icon', 'type', 'subtype', 'authors', 'editors', 'supervisors', 'title', 'departments'])) {
                $projection[$c] = '$rendered.' . $c;
                continue;
            }
            if (in_array(explode('.', $c)[0], $unwinds)) {
                $unwind[] = ['$unwind' => '$' . explode('.', $c)[0]];
            }
            if ($type === 'persons' && in_array(explode('.', $c)[0], ['position', 'research', 'research_profile', 'biography', 'education'], true)) {
                $rootField = explode('.', $c)[0];
                $projection[$rootField] = '$' . $rootField;
                continue;
            }
            $projection[$c] = '$' . $c;
        }
    } else {
        // default projection
        $projection = match ($type) {
            'activities' => [
                '_id' => 0,
                'id' => ['$toString' => '$_id'],
                'activity' => '$rendered.web',
                'icon' => '$rendered.icon',
                'type' => '$rendered.type',
                'subtype' => '$rendered.subtype',
                'year' => '$year',
            ],
            'conferences' => [
                '_id' => 0,
                'id' => ['$toString' => '$_id'],
                'name' => '$name',
                'location' => '$location',
                'start' => '$start',
                'end' => '$end',
            ],
            'journals' => [
                '_id' => 0,
                'id' => ['$toString' => '$_id'],
                'journal' => '$journal',
                'issn' => '$issn',
                'publisher' => '$publisher',
            ],
            'projects' => [
                '_id' => 0,
                'id' => ['$toString' => '$_id'],
                'name' => '$name',
                'title' => '$title',
                'type' => '$type',
            ],
            'proposals' => [
                '_id' => 0,
                'id' => ['$toString' => '$_id'],
                'name' => '$name',
                'title' => '$title',
                'type' => '$type',
            ],
            'persons' => [
                '_id' => 0,
                'id' => ['$toString' => '$_id'],
                'first' => '$first',
                'last' => '$last',
                'username' => '$username',
            ],
            default => [
                '_id' => 0,
                'id' => ['$toString' => '$_id'],
            ]
        };
    }

    foreach ($projection as $key => &$expression) {
        if (isset($customPaths[$key]) && ($expression === 1 || $expression === '$' . $key)) $expression = '$' . $customPaths[$key];
    }
    unset($expression);

    $pipeline = [];
    if (!empty($unwind)) {
        $pipeline = array_merge($pipeline, $unwind);
    }
    // Nur `$match` hinzufügen, wenn `$filter` nicht leer ist
    if (!empty($filter)) {
        $pipeline[] = ['$match' => $filter];
    }
    // Füge das Sortieren und die Projektion hinzu
    $pipeline[] = ['$sort' => ['year' => -1]];
    $pipeline[] = [
        '$project' => $projection
    ];

    // Führe die Aggregation aus
    $result = $collection->aggregate($pipeline)->toArray();

    if (!isset($_GET['raw']) && ($type == 'projects' || $type == 'proposals')) {
        foreach ($result as &$row) {
            $Project->setProject($row);
            foreach ($row as $key => $value) {
                if (in_array($key, ['initiatives', 'objectives'], true)) continue;
                $row[$key] = $Project->printField($key, $value);
            }
        }
    }

    $linkColumns = array_intersect(['initiatives', 'objectives'], $_GET['columns'] ?? []);
    if (!isset($_GET['raw']) && $linkColumns !== []) {
        include_once BASEPATH . '/php/Document.php';
        $format = new Document(false, 'list');
        foreach ($result as &$row) {
            $format->doc = DB::doc2Arr($row);
            foreach ($linkColumns as $field) $row[$field] = $format->get_field($field) ?: '-';
        }
        unset($row);
    }

    echo return_rest($result, count($result));
});



// get projects by funding number
Route::get('/api/projects-by-funding-number', function () {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";

    if (!apikey_check($_GET['apikey'] ?? null, 'projects.read')) {
        echo return_permission_denied();
        die;
    }
    if (!isset($_GET['number'])) {
        echo return_rest('No funding number provided', 0, 400);
        die;
    }
    if (is_array($_GET['number'])) {
        $number = array_map('urldecode', $_GET['number']);
    } else {
        $number = explode(',', urldecode($_GET['number']));
    }
    $filter = ['funding_number' => ['$in' => $number]];
    $result = $osiris->projects->find(
        $filter,
        ['projection' => ['name' => 1, 'title' => 1, '_id' => 1]]
    )->toArray();
    $result = array_map(fn($project) => apiLocalizedFields(DB::doc2Arr($project), ['name', 'title']), $result);
    echo return_rest($result, count($result));
});

Route::get('/api/journal', function () {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";

    if (!apikey_check($_GET['apikey'] ?? null, 'journals.read')) {
        echo return_permission_denied();
        die;
    }

    $filter = [];
    if (isset($_GET['search'])) {
        $j = new \MongoDB\BSON\Regex(trim($_GET['search']), 'i');
        $filter = ['$or' =>  [
            ['journal' => ['$regex' => $j]],
            ['issn' => $_GET['search']]
        ]];
    }
    $result = $osiris->journals->find($filter,)->toArray();
    echo return_rest($result, count($result));
});
Route::get('/api/journals', function () {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";
    $customPaths = CustomFields::queryPaths($osiris);

    if (!apikey_check($_GET['apikey'] ?? null, 'journals.read')) {
        echo return_permission_denied();
        die;
    }

    $fields = DB::doc2Arr($Settings->get('journal-data') ?? []);
    $fields = array_values(array_filter($fields, function ($field) {
        return is_string($field)
            && preg_match('/^[a-zA-Z0-9_-]+$/', $field);
    }));

    // Count related activities once instead of loading them through a lookup.
    $activity_counts = [];

    $counts = $osiris->activities->aggregate([
        [
            '$match' => [
                'journal_id' => [
                    '$type' => 'string',
                    '$ne' => '',
                ],
            ],
        ],
        [
            '$group' => [
                '_id' => '$journal_id',
                'count' => ['$sum' => 1],
            ],
        ],
    ]);

    foreach ($counts as $count) {
        $activity_counts[strval($count['_id'])] =
            intval($count['count'] ?? 0);
    }

    // Only retrieve fields required by the journal table.
    $projection = [
        '_id' => 1,
        'journal' => 1,
        'abbr' => 1,
        'publisher' => 1,
        'oa' => 1,
        'issn' => 1,
        'country' => 1,
        'impact' => 1,
    ];

    foreach ($fields as $field) {
        $projection[$field] = 1;
    }

    $journals = [];

    $cursor = $osiris->journals->find(
        [],
        ['projection' => $projection]
    );

    foreach ($cursor as $document) {
        $document = DB::doc2Arr($document);
        $id = strval($document['_id']);

        // Find the latest impact value without unwinding the complete array.
        $latest_impact = null;
        $latest_impact_year = null;

        foreach (DB::doc2Arr($document['impact'] ?? []) as $impact) {
            $impact = DB::doc2Arr($impact);
            $year = intval($impact['year'] ?? 0);

            if (
                $latest_impact === null
                || $year > $latest_impact_year
            ) {
                $latest_impact = $impact;
                $latest_impact_year = $year;
            }
        }

        $journal = [
            'id' => $id,
            'name' => $document['journal'] ?? '',
            'abbr' => $document['abbr'] ?? '',
            'publisher' => $document['publisher'] ?? '',
            'open_access' => $document['oa'] ?? null,
            'issn' => DB::doc2Arr($document['issn'] ?? []),
            'country' => $document['country'] ?? '',
            'if' => $latest_impact,
            'count' => $activity_counts[$id] ?? 0,
        ];

        // Add all custom fields configured for journals.
        foreach ($fields as $field) {
            if (array_key_exists($field, $document)) {
                $journal[$field] = isset($customPaths[$field]) ? localized($document[$field], 'en') : DB::doc2Arr($document[$field]);
            }
        }

        $journals[] = $journal;
    }

    usort($journals, function ($a, $b) {
        $count_order =
            ($b['count'] ?? 0) <=> ($a['count'] ?? 0);

        if ($count_order !== 0) {
            return $count_order;
        }

        return strnatcasecmp(
            $a['name'] ?? '',
            $b['name'] ?? ''
        );
    });

    echo return_rest($journals, count($journals));
});



// Route::get('/api/google', function () {
//     error_reporting(E_ERROR | E_PARSE);
//     include_once BASEPATH . "/php/init.php";
//     if (!apikey_check($_GET['apikey'] ?? null, 'activities.read')) {
//         echo return_permission_denied();
//         die;
//     }
//     header("Content-Type: application/json");
//     header("Pragma: no-cache");
//     header("Expires: 0");
//     if (!isset($_GET["user"]))
//         exit - 1;

//     include(BASEPATH . '/php/GoogleScholar.php');
//     $user = $_GET["user"];
//     $google = new GoogleScholar($user);
//     # create and load the HTML

//     try {
//         if (!isset($_GET['doc'])) {
//             $result = $google->getAllUserEntries();
//         } else {
//             $doc = $_GET["doc"];
//             $result = $google->getDocumentDetails($doc);
//         }
//     } catch (GoogleScholarException $e) {
//         http_response_code(502);
//         echo json_encode($e->toArray(), JSON_INVALID_UTF8_SUBSTITUTE);
//         return;
//     }

//     echo json_encode($result);
// });


Route::get('/api/levenshtein', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    if (!apikey_check($_GET['apikey'] ?? null, 'persons.read')) {
        echo return_permission_denied();
        die;
    }
    include(BASEPATH . '/php/Levenshtein.php');
    $levenshtein = new Levenshtein($osiris);

    $result = [];

    $title = $_GET['title'];

    if (isset($_GET['pubmed'])) {
        $pubmed = $_GET['pubmed'];
        $test = $osiris->activities->findOne(['pubmed' => $pubmed]);
        if (!empty($test)) {
            $result = [
                'similarity' => 100,
                'id' => strval($test['_id']),
                'title' => localized($test['title'] ?? '')
            ];
        }
    }
    if (isset($_GET['doi'])) {
        $doi = $_GET['doi'];
        $test = $osiris->activities->findOne(['doi' => $doi]);
        if (!empty($test)) {
            $result = [
                'similarity' => 100,
                'id' => strval($test['_id']),
                'title' => localized($test['title'] ?? '')
            ];
        }
    }

    $l = $levenshtein->findDuplicate($title);
    $id = $l[0];
    $sim = round($l[2], 1);
    if ($sim < 50) $sim = 0;
    $result = [
        'similarity' => $sim,
        'id' => $id,
        'title' => $levenshtein->found
    ];

    header("Content-Type: application/json");
    header("Pragma: no-cache");
    header("Expires: 0");

    echo json_encode($result);
});


// Infrastructures
Route::get('/api/infrastructures', function () {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";

    if (!apikey_check($_GET['apikey'] ?? null, 'infrastructures.read')) {
        echo return_permission_denied();
        die;
    }

    $filter = [];
    if (isset($_GET['filter'])) {
        $filter = $_GET['filter'];
    } elseif (isset($_GET['json'])) {
        $filter = json_decode($_GET['json'], true);
    }
    $result = $osiris->infrastructures->find($filter)->toArray();
    echo return_rest($result, count($result));
});

// Organizations
Route::get('/api/organizations', function () {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";
    $customPaths = CustomFields::queryPaths($osiris);

    if (!apikey_check($_GET['apikey'] ?? null, 'organizations.read')) {
        echo return_permission_denied();
        die;
    }

    $options = [
        'projection' => [
            '_id' => 0,
            'id' => ['$toString' => '$_id'],
            'name' => 1,
            'ror' => 1,
            'location' => 1,
        ]
    ];

    $filter = [];
    if (isset($_GET['filter'])) {
        $filter = $_GET['filter'];
    } elseif (isset($_GET['json'])) {
        $filter = json_decode($_GET['json'], true);
    } elseif (isset($_GET['search'])) {
        $search = trim($_GET['search']);
        $ror = null;
        if (str_starts_with($search, 'https://ror.org/')) {
            $ror = $search;
        } else if (preg_match('/^0[a-z|0-9]{6}[0-9]{2}$/', $search)) {
            $ror = 'https://ror.org/' . $search;
        }
        if ($ror) {
            // try finding the organization by ROR first
            $filter = ['ror' => $ror];
            $result = $osiris->organizations->find($filter, $options)->toArray();
            if (count($result) > 0) {
                echo return_rest($result, count($result));
                die;
            }
        }

        $j = new \MongoDB\BSON\Regex(trim($_GET['search']), 'i');
        $filter = ['$or' => [['name' => ['$regex' => $j]], ['synonyms' => ['$regex' => $j]]]];
    }
    $filter = CustomFields::filterPaths($filter, $customPaths);
    $result = $osiris->organizations->find($filter, $options)->toArray();
    echo return_rest($result, count($result));
});


Route::post('/api/openalex/enrich', function () {
    include_once BASEPATH . "/php/init.php";
    header('Content-Type: application/json; charset=utf-8');

    if (!apikey_check($_GET['apikey'] ?? null, 'activities.write')) {
        echo return_permission_denied();
        die;
    }

    if (empty($_POST['doi'])) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Missing doi']);
        return;
    }

    // Normalize DOI (lowercase, strip "doi:" prefix, trim)
    $doi = trim($_POST['doi']);
    $doiNorm = strtolower($doi);
    $doiNorm = preg_replace('~^doi:\s*~i', '', $doiNorm);

    // Find activities by DOI (case-insensitive)
    // Using regex avoids missing mixed-case DOIs in DB.
    $regex = new MongoDB\BSON\Regex('^' . preg_quote($doiNorm, '/') . '$', 'i');

    $cursor = $osiris->activities->find([
        'doi' => $regex
    ], ['projection' => ['_id' => 1]]);

    $activityIds = [];
    foreach ($cursor as $doc) {
        $activityIds[] = (string)$doc['_id'];
    }

    if (empty($activityIds)) {
        // Still respond quickly; no activity found for this DOI
        http_response_code(200);
        echo json_encode(['ok' => true, 'skipped' => true, 'reason' => 'No matching activity for DOI']);
        return;
    }

    @set_time_limit(20);

    // Fetch OpenAlex work by DOI
    $url = "https://api.openalex.org/works/doi:" . rawurlencode($doiNorm) . "?select=id,cited_by_count,updated_date,topics";

    try {
        $resp = CallAPI("GET", $url);
        $json = json_decode($resp, true);
    } catch (Throwable $e) {
        $json = null;
    }

    // helper function to get only the ID from an OpenAlex entity URL
    function extractOpenAlexId($url)
    {
        $parts = explode('/', rtrim($url, '/'));
        return end($parts);
    }

    // Prepare openalex block
    if (empty($json) || empty($json['id'])) {
        $openalex = [
            'status' => 'not_found',
            'doi' => $doiNorm,
            'fetched_at' => date('c'),
            'source' => 'openalex'
        ];
    } else {
        $topics = [];
        if (isset($json['topics']) && is_array($json['topics'])) {
            foreach ($json['topics'] as $topic) {
                if (empty($topic['id'])) continue;
                $t = [
                    'id' => extractOpenAlexId($topic['id']),
                    'name' => $topic['display_name'] ?? null,
                    'score' => $topic['score'] ?? null,
                    "subfield_id" => extractOpenAlexId($topic['subfield']['id'] ?? ''),
                    "subfield" => $topic['subfield']['display_name'] ?? null,
                    "field_id" => extractOpenAlexId($topic['field']['id'] ?? ''),
                    "field" => $topic['field']['display_name'] ?? null,
                    "domain_id" => extractOpenAlexId($topic['domain']['id'] ?? ''),
                    "domain" => $topic['domain']['display_name'] ?? null
                ];
                $path = [];
                if (!empty($t['domain'])) $path[] = $t['domain'];
                if (!empty($t['field'])) $path[] = $t['field'];
                if (!empty($t['subfield'])) $path[] = $t['subfield'];
                $t['path'] = implode(' → ', $path);
                $topics[] = $t;
            }
        }
        $openalex = [
            'id' => $json['id'],
            'doi' => $doiNorm,
            'cited_by_count' => $json['cited_by_count'] ?? null,
            'topics' => $topics,
            'updated_date' => $json['updated_date'] ?? null,
            'fetched_at' => date('c'),
            'source' => 'openalex'
        ];
    }
    // echo json_encode($openalex);
    // Update all matching activities
    foreach ($activityIds as $id) {
        $osiris->activities->updateOne(
            ['_id' => DB::to_ObjectID($id)],
            ['$set' => ['openalex' => $openalex]]
        );
    }
    echo json_encode(['ok' => true, 'updated_activities' => count($activityIds), 'ids' => $activityIds, 'openalex_data' => $openalex]);
});


// api/openalex/topics
Route::get('/api/openalex/topics', function () {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";

    if (!apikey_check($_GET['apikey'] ?? null, 'catalogs.read')) {
        echo return_permission_denied();
        die;
    }
    if (!file_exists(BASEPATH . '/data/openalex-topics.json')) {
        echo return_rest('OpenAlex topics data not found', 0, 404);
        die;
    }
    $data = json_decode(
        file_get_contents(BASEPATH . '/data/openalex-topics.json'),
        true
    );

    $query = mb_strtolower(trim($_GET['q'] ?? ''));

    if (mb_strlen($query) < 2) {
        echo return_rest('Query too short', 0, 400);
        exit;
    }

    $results = [];

    foreach ($data['topics'] as $topic) {
        $name = mb_strtolower($topic['name']);
        $position = mb_stripos($topic['search'], $query);

        if ($position === false) {
            continue;
        }

        $topic['_relevance'] = match (true) {
            $name === $query => 0,
            str_starts_with($name, $query) => 1,
            str_contains($name, $query) => 2,
            default => 3
        };

        $results[] = $topic;
    }

    usort($results, function ($a, $b) {
        return $a['_relevance'] <=> $b['_relevance']
            ?: strcasecmp($a['name'], $b['name']);
    });

    $results = array_slice($results, 0, 20);

    foreach ($results as &$topic) {
        unset($topic['_relevance']);
    }

    echo return_rest($results, count($results));
});



Route::post('/api/aggregate', function () {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";

    $body = json_decode(file_get_contents('php://input'), true);

    $collectionName = $body['collection'] ?? '';
    $pipeline = $body['pipeline'] ?? [];

    // Sessions require the tool permission; external clients require an explicit scope.
    $sessionAllowed = ($_SESSION['loggedin'] ?? false) === true
        && !empty($_SESSION['username'])
        && $Settings->hasPermission('aggregate.see')
        && apikey_check();
    $clientKey = is_string($_GET['apikey'] ?? null) ? $_GET['apikey'] : null;
    if (!$sessionAllowed && !(new ApiClient())->authenticate('api', ['aggregate.execute'], $clientKey)) {
        echo return_permission_denied();
        die;
    }

    $results = [];
    $error = null;
    $pipelineText = '';

    try {
        // Whitelist the collection(s) allowed for aggregation
        $allowedCollections = [
            'activities',
            'conferences',
            'countries',
            'events',
            'groups',
            'infrastructures',
            'journals',
            'organizations',
            'persons',
            'projects',
            'proposals'
        ];
    
        if (!in_array($collectionName, $allowedCollections, true)) {
            throw new Exception('Invalid collection: ' . htmlspecialchars($collectionName));
        }

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception(json_last_error_msg());
        }

        if (!is_array($pipeline)) {
            throw new Exception('Pipeline must be an array.');
        }

        if (count($pipeline) > 10) {
            throw new Exception('Too many pipeline stages.');
        }

        $forbiddenStages = [
            '$merge',
            '$out',
        ];

        foreach ($pipeline as $stage) {

            if (!is_array($stage) || count($stage) !== 1) {
                throw new Exception('Every stage must contain exactly one operator.');
            }

            $operator = array_key_first($stage);

            if (in_array($operator, $forbiddenStages, true)) {
                throw new Exception("Stage '{$operator}' is not allowed.");
            }
        }

        // Validate nested collection reads too: the root whitelist alone does not cover joins.
        $nodesToCheck = [$pipeline];
        while ($nodesToCheck) {
            foreach (array_pop($nodesToCheck) as $operator => $value) {
                if (in_array($operator, $forbiddenStages, true)) {
                    throw new InvalidArgumentException('Write stages are not allowed.');
                }
                $referencedCollection = null;
                if (in_array($operator, ['$lookup', '$graphLookup'], true)) $referencedCollection = $value['from'] ?? null;
                if ($operator === '$unionWith') $referencedCollection = is_string($value) ? $value : ($value['coll'] ?? null);
                if ($referencedCollection !== null && (!is_string($referencedCollection) || !in_array($referencedCollection, $allowedCollections, true))) {
                    throw new InvalidArgumentException('The referenced collection is not available through this API.');
                }
                if (is_array($value)) $nodesToCheck[] = $value;
            }
        }

        $collection = $osiris->selectCollection($collectionName);

        $cursor = $collection->aggregate(
            $pipeline,
            [
                'maxTimeMS' => 100000,      // 100 second timeout
                'allowDiskUse' => false,   // don't spill to disk
                'batchSize' => 100,
            ]
        );

        $results = iterator_to_array($cursor, false);

        // Don't let someone accidentally return millions of docs
        // if (count($results) > 1000) {
        //     $results = array_slice($results, 0, 1000);
        // }

    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
    
    echo json_encode([
        'ok' => $error === null,
        'error' => $error,
        'results' => $results,
        'pipeline' => $pipeline,
    ]);
});