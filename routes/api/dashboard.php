<?php

/**
 * Routing for the API used for OSIRIS internal dashboards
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


Route::get('/api/dashboard/timeline', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }

    $filter = ['year' => CURRENTYEAR];
    if (isset($_GET['filter'])) {
        $filter = $_GET['filter'];
    } elseif (isset($_GET['json'])) {
        $filter = json_decode($_GET['json'], true);
    }
    if (isset($filter['projects'])) {
        $id = $filter['projects'];
        if (DB::is_ObjectID($id)) {
            $mongo_id = $DB->to_ObjectID($id);
            $filter['projects'] = $mongo_id;
        }
    }
    if (isset($filter['initiatives']) || isset($filter['objectives'])) {
        if (!$Settings->featureEnabled('initiatives')
            || (!$Settings->hasPermission('initiatives.view') && !$Settings->hasPermission('initiatives.edit'))) {
            echo return_permission_denied();
            return;
        }
        $filter = $Settings->getActivityFilter($filter);
    }

    $typeInfo = $Settings->getActivities(null);
    $typeInfo = array_column($typeInfo, null, 'id');

    $result = [
        'info' => $typeInfo,
        'events' => []
    ];

    $events = $osiris->activities->find(
        $filter,
        [
            'sort' => ['start' => 1, 'end' => 1],
            'projection' => [
                'title' => '$rendered.title',
                'start_date' => 1,
                'type' => 1,
                'id' => ['$toString' => '$_id']
            ]
        ]
    )->toArray();

    // Convert ISO date string to timestamp in PHP if needed
    foreach ($events as &$event) {
        if (!empty($event['start_date'])) {
            $event['starting_time'] = strtotime($event['start_date']);
        }
    }

    $result['events'] = $events;

    if (!empty($events)) {
        $types = array_column($events, 'type');
        $types = array_unique($types);
        $result['types'] = array_values($types);
    }

    if (!empty($events)) {
        $types = array_column($events, 'type');
        $types = array_unique($types);
        $result['types'] = array_values($types);
    }

    echo return_rest($result, count($result));
});

Route::get('/api/dashboard/event-timeline', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }

    $filter = ['year' => CURRENTYEAR];
    if (isset($_GET['filter'])) {
        $filter = $_GET['filter'];
    } elseif (isset($_GET['json'])) {
        $filter = json_decode($_GET['json'], true);
    } elseif ($_GET['year'] ?? null) {
        $filter['year'] = intval($_GET['year']);
    } else {
        $filter['year'] = ['$gte' => $Settings->get('startyear')];
    }

    $result = [
        'info' => [],
        'events' => [],
        'types' => []
    ];

    $events = $osiris->conferences->find(
        $filter,
        [
            'sort' => ['start' => 1, 'end' => 1],
            'projection' => [
                'title' => '$title',
                'start_date' => '$start',
                'end_time' => '$end',
                'type' => 1,
                'id' => ['$toString' => '$_id']
            ]
        ]
    )->toArray();

    // Convert ISO date string to timestamp in PHP if needed
    foreach ($events as &$event) {
        if (!empty($event['start_date'])) {
            $event['starting_time'] = strtotime($event['start_date']);
        }
        if (!empty($event['end_time'])) {
            $event['ending_time'] = strtotime($event['end_time']);
        }
    }

    $result['events'] = $events;

    if (!empty($events)) {
        $types = array_column($events, 'type');
        $types = array_unique($types);
        $result['types'] = array_values($types);
    }

    echo return_rest($result, count($events));
});

Route::get('/api/dashboard/deadline-timeline', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }

    $filter = ['year' => CURRENTYEAR];
    if (isset($_GET['filter'])) {
        $filter = $_GET['filter'];
    } elseif (isset($_GET['json'])) {
        $filter = json_decode($_GET['json'], true);
    } elseif ($_GET['year'] ?? null) {
        $filter['year'] = intval($_GET['year']);
    } else {
        $filter['year'] = ['$gte' => $Settings->get('startyear')];
    }

    $roles = $Settings->roles;
    $filter['$or'] = [
        ['roles' => ['$in' => $roles]],
        ['created_by' => $_SESSION['username']]
    ];

    $result = [
        'info' => [],
        'events' => [],
        'types' => []
    ];

    $events = $osiris->deadlines->find(
        $filter,
        [
            'sort' => ['date' => 1],
            'projection' => [
                'title' => '$title',
                'date_time' => '$date',
                'type' => 1,
                'id' => ['$toString' => '$_id']
            ]
        ]
    )->toArray();

    // Convert ISO date string to timestamp in PHP if needed
    foreach ($events as &$event) {
        if (!empty($event['date_time'])) {
            $event['starting_time'] = strtotime($event['date_time']);
        }
    }

    $result['events'] = $events;

    if (!empty($events)) {
        $types = array_column($events, 'type');
        $types = array_unique($types);
        $result['types'] = array_values($types);
    }

    echo return_rest($result, count($events));
});


Route::get('/api/dashboard/upcoming-events', function () {
    error_reporting(E_ERROR | E_PARSE);
    include BASEPATH . '/php/init.php';

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }
    include_once BASEPATH . '/php/Vocabulary.php';
    $Vocabulary = new Vocabulary();

    $result = [
        'info' => [],
        'events' => [],
        'types' => []
    ];

    // first get all events that are upcoming or have ended in the last 3 days
    $events = $osiris->conferences->find(
        [
            'end' => ['$gte' => date('Y-m-d', strtotime('today'))],
            'start' => ['$lte' => date('Y-m-d', strtotime('+6 month'))],
            'dismissed' => ['$ne' => $_SESSION['username']]
        ],
        [
            'sort' => ['start' => 1, 'end' => 1],
            'projection' => [
                '_id' => 0,
                'title' => '$title',
                'start_date' => '$start',
                'end_date' => '$end',
                'type' => 1,
                'id' => ['$toString' => '$_id'],
                'category' => 'event'
            ]
        ]
    )->toArray();

    // Convert ISO date string to timestamp in PHP if needed
    foreach ($events as &$event) {
        if (!empty($event['start_date'])) {
            $event['starting_time'] = strtotime($event['start_date']);
        }
        if (!empty($event['end_date'])) {
            $event['ending_time'] = strtotime($event['end_date']);
        }
        unset($event['start_date'], $event['end_date']);
    }

    if ($Settings->featureEnabled('deadlines')) {
        $deadlines = $osiris->deadlines->find(
            [
                '$and' => [
                    ['date' => ['$gte' => date('Y-m-d', strtotime('today'))]],
                    ['date' => ['$lte' => date('Y-m-d', strtotime('+6 month'))]]
                ],
                'roles' => ['$in' => $Settings->roles]
            ],
            ['sort' => ['date' => 1], 'projection' => [
                '_id' => 0,
                'id' => ['$toString' => '$_id'],
                'date' => 1,
                'type' => 1,
                'title' => 1,
                'category' => 'deadline'
            ]]
        )->toArray();

        // Convert ISO date string to timestamp in PHP if needed
        foreach ($deadlines as &$deadline) {
            if (!empty($deadline['date'])) {
                $deadline['starting_time'] = strtotime($deadline['date']);
            }
            unset($deadline['date']);
        }
        $events = array_merge($events, $deadlines);
    }

    $result['events'] = $events;

    if (!empty($events)) {
        $types = array_column($events, 'type');
        $types = array_unique($types);
        $result['types'] = array_values($types);
    }
    foreach (['event', 'deadline'] as $category) {
        $types = $Vocabulary->getValues($category . '-type');
        $types = array_column($types, null, 'id');
        $result['info'][$category] = $types;
    }

    echo return_rest($result, count($events));
});

Route::get('/api/dashboard/oa-status', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }

    $filter = ['oa_status' => ['$ne' => null]];
    if (isset($_GET['year'])) {
        $filter['year'] = $_GET['year'];
    } else {
        $filter['year'] = ['$gte' => $Settings->get('startyear')];
    }

    $result = array();
    $result = $osiris->activities->aggregate([
        ['$match' => $filter],
        [
            '$group' => [
                '_id' => [
                    'status' => '$oa_status',
                    'year' => '$year'
                ],
                'count' => ['$sum' => 1],
            ]
        ],
        ['$project' => ['_id' => 0, 'status' => '$_id.status', 'year' => '$_id.year', 'count' => 1]],
        ['$sort' => ['year' => 1]],
        [
            '$group' => [
                '_id' => '$status',
                'data' => ['$push' => '$$ROOT']
            ]
        ],
    ])->toArray();
    echo return_rest($result, count($result));
});


Route::get('/api/dashboard/collaborators', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    require_once BASEPATH . '/php/Organization.php';

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }
    include(BASEPATH . '/php/Project.php');

    $result = [];
    if (isset($_GET['project'])) {
        $id = $_GET['project'];
        if (DB::is_ObjectID($id)) {
            $mongo_id = $DB->to_ObjectID($id);
            $project = $osiris->projects->findOne(['_id' => $mongo_id]);
        } else {
            $project = $osiris->projects->findOne(['name.en' => $id]);
            $id = strval($project['_id'] ?? '');
        }
        if (empty($project)) {
            die("Project could not be found.");
        } elseif (empty($project['collaborators'] ?? [])) {
            die("Project has no collaborators");
        } else {
            $P = new Project($project);
            $result = $P->getScope();

            $data = [
                'lon' => [],
                'lat' => [],
                'text' => [],
                'marker' => [
                    'size' => 15,
                    'color' => []
                ]
            ];
            // order by role
            $collabs = DB::doc2Arr($project['collaborators']);
            usort($collabs, function ($a, $b) {
                return $b['role'] <=> $a['role'];
            });
            foreach ($collabs as $c) {
                // check if organization is type of MongoDB ObjectID
                if (!$c['organization'] instanceof MongoDB\BSON\ObjectID) {
                    continue;
                }
                $org = $osiris->organizations->findOne(['_id' => DB::to_ObjectID($c['organization'])]);
                // if (empty($c['lng']))
                $data['lon'][] = $org['lng'];
                $data['lat'][] = $org['lat'];
                $data['text'][] = "<b>$org[name]</b><br>$org[location]";
                $color = ($c['role'] == 'partner' ? '#008083' : '#f78104');
                if ($c['role'] == 'associated') {
                    $color = '#a6b1b1';
                }
                $data['marker']['color'][] = $color;
            }
            $institute = $Settings->get('affiliation_details');
            $institute['role'] = $project['role'] ?? 'partner';
            if (isset($institute['lat']) && isset($institute['lng'])) {

                $data['lon'][] = $institute['lng'];
                $data['lat'][] = $institute['lat'];
                $data['text'][] = "<b>$institute[name]</b><br>$institute[location]";
                $color = ($institute['role'] == 'partner' ? '#008083' : '#f78104');
                $data['marker']['color'][] = $color;
            }

            $result['collaborators'] = $data;
        }
    } else {
        $filter = ['collaborators' => ['$exists' => 1]];
        // only for portal
        if (isset($_GET['dept'])) {
            // only for portal
            $dept = $_GET['dept'];

            $persons = $osiris->persons->find(['is_functional' => ['$ne' => true], 'current_units' => $dept, 'is_active' => ['$ne' => false]], ['sort' => ['last' => 1]])->toArray();
            $users = array_column($persons, 'username');
            $filter = [
                'persons.user' => ['$in' => $users],
                "public" => true,
                "status" => ['$ne' => "rejected"],
                'collaborators' => ['$exists' => 1]
            ];
        }
        $result = $osiris->projects->aggregate([
            ['$match' => $filter],
            ['$project' => ['collaborators' => 1, 'public' => 1]],
            ['$unwind' => '$collaborators'],
            [
                '$group' => [
                    '_id' => '$collaborators.organization',
                    'count' => ['$sum' => 1],
                    'public_count' => [
                        '$sum' => [
                            '$cond' => [
                                'if' => ['$eq' => ['$public', true]],
                                'then' => 1,
                                'else' => 0
                            ]
                        ]
                    ],
                    'data' => [
                        '$first' => '$collaborators'
                    ]
                ]
            ],
            Organization::lookupStage('_id', 'org', false),
            ['$unwind' => '$org'],
            ['$project' => [
                '_id' => 1,
                'count' => 1,
                'public_count' => 1,
                'data.name' => '$org.name',
                'data.type' => '$org.type',
                'data.location' => '$org.location',
                'data.country' => '$org.country',
                'data.ror' => '$org.ror',
                'data.lat' => '$org.lat',
                'data.lng' => '$org.lng'
            ]],
            ['$sort' => ['count' => -1]]

        ])->toArray();

        // set all roles to 'partner'
        foreach ($result as $r) {
            $r['data']['role'] = 'partner';
        }

        $institute = $Settings->get('affiliation_details');
        if (isset($institute['lat']) && isset($institute['lng'])) {
            $result[] = [
                '_id' => $institute['ror'] ?? '',
                'count' => 3,
                'data' => $institute,
                'color' => '#f78104'
            ];
        }
    }

    echo return_rest($result, count($result));
});



Route::get('/api/dashboard/organizations', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }
    $filter = ['lat' => ['$exists' => 1], 'lng' => ['$exists' => 1]];

    $result = $osiris->organizations->find($filter)->toArray();

    $institute = $Settings->get('affiliation_details');
    if (isset($institute['lat']) && isset($institute['lng'])) {
        $result[] = [
            '_id' => $institute['ror'] ?? '',
            'count' => 3,
            'data' => $institute,
            'color' => '#f78104'
        ];
    }
    echo return_rest($result, count($result));
});


Route::get('/api/dashboard/author-role', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }
    $result = array(
        'labels' => [],
        'y' => [],
        'colors' => []
    );

    $filter = ['year' => ['$gte' => $Settings->get('startyear')], 'type' => 'publication'];
    if (isset($_GET['user'])) {
        $user = $_GET['user'];
        $filter['rendered.users'] = $user;

        $data = $osiris->activities->aggregate([
            ['$match' => $filter],
            ['$project' => ['authors' => 1]],
            ['$unwind' => '$authors'],
            ['$match' => ['authors.user' => $user, 'authors.aoi' => true]],
            [
                '$group' => [
                    '_id' => '$authors.position',
                    'count' => ['$sum' => 1],
                ]
            ],
            ['$sort' => ['count' => -1]],
            ['$project' => ['_id' => 0, 'x' => '$_id', 'y' => '$count']],
        ])->toArray();

        $editorials = $osiris->activities->count(['editors.user' => $user, 'type' => 'publication']);
        if ($editorials !== 0)
            $data[] = [
                'x' => 'editor',
                'y' => $editorials
            ];
        $supervisorships = $osiris->activities->count(['supervisors.user' => $user, 'type' => 'publication']);
        if ($supervisorships !== 0)
            $data[] = [
                'x' => 'supervisor',
                'y' => $supervisorships
            ];
    }

    foreach ($data as $el) {
        switch ($el['x']) {
            case 'first':
                $label = t('common.first_author');
                $color = '#006EB799';
                break;
            case 'last':
                $label = t('common.last_author');
                $color = '#004d8099';
                break;
            case 'middle':
                $label = t('common.middle_author');
                $color = '#cce2f099';
                break;
            case 'editor':
                $label = t('dashboard.editorship');
                $color = '#002c4999';
                break;
            case 'corresponding':
                $label = t('dashboard.corresponding');
                $color = '#4c99cc99';
                break;
            case 'supervisor':
                $label = t('dashboard.supervisorship');
                $color = '#99336699';
                break;
            default:
                $label = $el['x'];
                $color = '#ffffff';
                break;
        }
        $result['labels'][] = $label;
        $result['y'][] = $el['y'];
        $result['colors'][] = $color;
    }

    echo return_rest($result, count($result));
});



Route::get('/api/dashboard/impact-factor-hist', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }

    $filter = ['year' => ['$gte' => $Settings->get('startyear')], 'impact' => ['$ne' => null], 'type' => 'publication'];
    if (isset($_GET['user'])) {
        $filter['rendered.users'] = $_GET['user'];
    }
    $max = $osiris->activities->find(
        $filter,
        ['sort' => ['impact' => -1], 'limit' => 1, 'projection' => ['impact' => 1]]
    )->toArray();

    if (empty($max)) {
        echo return_rest([], 0);
        die;
    }
    $max_impact = ceil($max[0]['impact']);
    if ($max_impact < 3) $max_impact = 3;
    $x = [];
    for ($i = 1; $i <= $max_impact; $i++) {
        $x[] = $i;
    }
    $data = $osiris->activities->aggregate([
        ['$match' => $filter],
        ['$project' => ['_id' => 0, 'impact' => 1]],
        ['$bucket' => [
            'groupBy' => '$impact',
            'boundaries' => $x,
            'default' => 0
        ]],
        ['$project' => ['_id' => 0, 'x' => '$_id', 'y' => '$count']],
    ])->toArray();

    array_unshift($x, 0);

    $result = [
        'x' => $x,
        'y' => array_fill(0, $max_impact + 1, 0),
        'labels' => $x,
    ];
    foreach ($data as $i => $datum) {
        $result['y'][$datum['x']] = $datum['y'];
    }

    echo return_rest($result, count($result));
});



Route::get('/api/dashboard/activity-chart', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }

    $filter = ['year' => ['$gte' => $Settings->get('startyear')]];
    if (isset($_GET['user'])) {
        $filter['rendered.users'] = $_GET['user'];
    }

    $result = [];
    $years = [];
    for ($i = $Settings->get('startyear'); $i <= CURRENTYEAR; $i++) {
        $years[] = strval($i);
    }
    $result['labels'] = $years;
    $data = $osiris->activities->aggregate([
        ['$match' => $filter],
        [
            '$group' => [
                '_id' => [
                    'type' => '$type',
                    'year' => '$year'
                ],
                'count' => ['$sum' => 1],
            ]
        ],
        ['$project' => ['_id' => 0, 'type' => '$_id.type', 'year' => '$_id.year', 'count' => 1]],
        ['$sort' => ['year' => 1]],
        [
            '$group' => [
                '_id' => '$type',
                'x' => ['$push' => '$year'],
                'y' => ['$push' => '$count'],

            ]
        ],

        // ['$project' => ['_id' => 0, 'data'=>['$arrayToObject' => ['$literal' =>  [
        //     '$x', '$y'
        // ]]]]],
    ])->toArray();

    // dump($data);

    $result['data'] = [];
    foreach ($data as $d) {
        $group = $Settings->getActivities($d['_id']);
        $element = [
            'label' => $group['name'],
            'backgroundColor' => $group['color'] . '95',
            'borderColor' => '#464646',
            'borderWidth' => 1,
            'borderRadius' => 4,
            'data' => [],
        ];
        foreach ($years as $y) {
            $i = array_search($y, DB::doc2Arr($d['x']));
            if ($i === false) $v = 0;
            else $v = $d['y'][$i];

            $element['data'][] = $v;
        }
        $result['data'][] = $element;
    }

    echo return_rest($result, count($result));
});


Route::get('/api/dashboard/project-timeline', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }

    $aggregation = [
        ['$unwind' => '$persons'],
        ['$sort' => ['start' => 1]]
    ];
    if (isset($_GET['user'])) {
        $filter = ['persons.user' => $_GET['user']];
        $aggregation = [
            ['$match' => $filter],
            ['$unwind' => '$persons'],
            ['$match' => $filter],
            ['$sort' => ['start' => 1]]
        ];
    }

    $result = $osiris->projects->aggregate($aggregation)->toArray();
    echo return_rest($result, count($result));
});


Route::get('/api/dashboard/wordcloud', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }
    function mb_preg_match_all($ps_pattern, $ps_subject, &$pa_matches, $pn_flags = PREG_PATTERN_ORDER, $pn_offset = 0, $ps_encoding = NULL)
    {
        // WARNING! - All this function does is to correct offsets, nothing else:
        //
        if (is_null($ps_encoding))
            $ps_encoding = mb_internal_encoding();

        $pn_offset = strlen(mb_substr($ps_subject, 0, $pn_offset, $ps_encoding));
        $ret = preg_match_all($ps_pattern, $ps_subject, $pa_matches, $pn_flags, $pn_offset);

        if ($ret && ($pn_flags & PREG_OFFSET_CAPTURE))
            foreach ($pa_matches as &$ha_match)
                foreach ($ha_match as &$ha_match)
                    $ha_match[1] = mb_strlen(substr($ps_subject, 0, $ha_match[1]), $ps_encoding);
        //
        // (code is independent of PREG_PATTER_ORDER / PREG_SET_ORDER)

        return $ret;
    }

    $filter = [];
    if (isset($_GET['type'])) {
        $filter['type'] = $_GET['type'];
    }
    if (isset($_GET['initiative']) || isset($_GET['objective'])) {
        $associationKey = isset($_GET['objective']) ? 'objective' : 'initiative';
        if (!$Settings->featureEnabled('wordcloud') || !$Settings->featureEnabled('initiatives')
            || (!$Settings->hasPermission('initiatives.view') && !$Settings->hasPermission('initiatives.edit'))) {
            echo return_permission_denied();
            return;
        }
        if (!is_string($_GET[$associationKey]) || !DB::is_ObjectID($_GET[$associationKey])) {
            http_response_code(400);
            echo return_rest([], 0);
            return;
        }
        $filter[$associationKey . 's'] = $_GET[$associationKey];
        $filter = $Settings->getActivityFilter($filter);
    } else if (isset($_GET['user'])) {
        $filter['rendered.users'] = $_GET['user'];
    } else if (isset($_GET['units'])) {
        $units = $_GET['units'];
        if (!is_array($units)) $units = [$units];
        $filter['units'] = ['$in' => $units];
    } else if (isset($_GET['topics'])) {
        $filter['topics'] = $_GET['topics'];
    }

    $result = $osiris->activities->find(
        $filter,
        ['projection' => ['title' => 1, 'abstract' => 1, '_id' => 0]]
    )->toArray();

    $text = "";
    foreach ($result as $a) {

        if (isset($a['title']))
            $text .= " " . localized($a['title']);
        if (isset($a['abstract']))
            $text .= " " . localized($a['abstract']);
    }
    $text = strip_tags($text);
    $pattern = "~\b\w+\b~u";
    mb_preg_match_all($pattern, $text, $words_raw);

    $words = [];
    include_once BASEPATH . "/php/stopwords.php";
    foreach ($words_raw[0] as $word) {
        if (in_array(strtolower($word), $stopwords) || is_numeric($word) || strlen($word) < 2) continue;
        $words[] = strtolower($word);
    }
    $words = array_count_values($words);
    arsort($words);
    echo return_rest(array_slice($words, 0, 300), count($result));
});


// helper function for network chord chards
function combinations($array)
{
    $results = array();
    foreach ($array as $a)
        foreach ($array as $b) {
            $t = [$a, $b];
            sort($t);
            if ($a == $b || in_array($t, $results)) continue;
            $results[] = $t;
        }
    return $results;
}
Route::get('/api/dashboard/department-network', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    // --- Input (keep backward compatibility) ---
    $activity_type = $_GET['type'] ?? 'publication';
    $entity        = $_GET['entity'] ?? 'units'; // 'units' | 'topics'
    $startyear     = intval($_GET['year'] ?? (CURRENTYEAR - 4));
    $level         = $_GET['level'] ?? 1; // 1 || 2
    $hideSoloActivities = $_GET['hideSoloActivities'] ?? 0;

    if ($activity_type === 'all') {
        $activity_type = ['$exists' => true];
    }

    // Optional focus (backward compatible)
    $focus_id = $_GET['id'] ?? null;
    if (empty($focus_id) && $entity === 'units')  $focus_id = $_GET['dept'] ?? null;
    if (empty($focus_id) && $entity === 'topics') $focus_id = $_GET['topic'] ?? null;

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }

    // --- Validate entity & define field ---
    $allowed_entities = ['units', 'topics'];
    if (!in_array($entity, $allowed_entities, true)) {
        echo return_rest(['error' => 'Invalid entity. Use units|topics.'], 400);
        die;
    }
    $field = $entity; // MongoDB field name in activities: "units" or "topics"

    // --- Build allowed IDs list (what you want to show in the chord) ---
    // Units: you already have $Departments + $Groups meta
    if ($entity === 'units') {
        if ($level == 1) {
            $allowed_ids = array_keys($Departments);
        } else {
            // sort labels by department
            $groups = array_filter($Groups->groups, function ($a) use ($level) {
                return ($a['level'] ?? '') == $level;
            });
            $allowed_ids = array_column($groups, 'id');
        }
    } else {
        // Topics: adapt to your project
        $Topics = $osiris->topics->find([], ['projection' => ['id' => 1, 'name' => 1, 'name_de' => 1, 'color' => 1]])->toArray();
        $Topics = array_column($Topics, null, 'id');
        $allowed_ids = array_keys($Topics ?? []); // fallback if you have $Topics as array
    }

    // Defensive: if no allowed IDs, return empty response
    if (empty($allowed_ids)) {
        echo return_rest(['matrix' => [], 'labels' => [], 'warnings' => ['No allowed IDs for entity.']], 0);
        die;
    }

    // --- Base match filter ---
    $match = [
        'type' => $activity_type,
        'year' => ['$gte' => $startyear],
        $field => ['$exists' => true],
    ];

    // If focus is set: keep only activities that contain focus
    // Else: keep only activities that contain at least one allowed id
    if (!empty($focus_id)) {
        $match[$field] = $focus_id;
    } else {
        $match[$field] = ['$in' => $allowed_ids];
    }

    // --- Common projection: intersect entity array with allowed ids ---
    $projectFiltered = [
        '$project' => [
            'filtered' => [
                '$setIntersection' => ['$' . $field, $allowed_ids]
            ]
        ]
    ];

    // --- Pair counts pipeline (co-occurrence edges) ---
    // Creates unique pairs (a,b) with a < b (lexicographically) per activity.
    $pairsPipeline = [
        ['$match' => $match],
        $projectFiltered,
        [
            '$project' => [
                'pairs' => [
                    '$reduce' => [
                        'input' => '$filtered',
                        'initialValue' => [],
                        'in' => [
                            '$concatArrays' => [
                                '$$value',
                                [
                                    '$map' => [
                                        'input' => [
                                            '$filter' => [
                                                'input' => '$filtered',
                                                'as' => 'x',
                                                'cond' => ['$gt' => ['$$x', '$$this']]
                                            ]
                                        ],
                                        'as' => 'x',
                                        'in' => ['$$this', '$$x']
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ],
        ['$unwind' => '$pairs'],
        [
            '$group' => [
                '_id' => [
                    'a' => ['$arrayElemAt' => ['$pairs', 0]],
                    'b' => ['$arrayElemAt' => ['$pairs', 1]]
                ],
                'count' => ['$sum' => 1]
            ]
        ],
        [
            '$project' => [
                '_id'   => 0,
                'a'     => '$_id.a',
                'b'     => '$_id.b',
                'count' => 1
            ]
        ],
        ['$sort' => ['count' => -1]],
    ];

    // --- Node counts pipeline (diagonal + label counts) ---
    $nodesSoloPipeline = [
        ['$match' => $match],
        $projectFiltered,
        [
            '$match' => [
                '$expr' => [
                    '$eq' => [
                        ['$size' => '$filtered'],
                        1
                    ]
                ]
            ]
        ],
        ['$unwind' => '$filtered'],
        [
            '$group' => [
                '_id' => '$filtered',
                'count' => ['$sum' => 1]
            ]
        ],
        [
            '$project' => [
                '_id' => 0,
                'id' => '$_id',
                'count' => 1
            ]
        ]
    ];

    $nodesTotalPipeline = [
        ['$match' => $match],
        $projectFiltered,
        ['$unwind' => '$filtered'],
        [
            '$group' => [
                '_id' => '$filtered',
                'count' => ['$sum' => 1]
            ]
        ],
        [
            '$project' => [
                '_id' => 0,
                'id' => '$_id',
                'count' => 1
            ]
        ]
    ];

    // Build maps for fast lookup
    $pairs     = $osiris->activities->aggregate($pairsPipeline)->toArray();
    $nodesTotal = $osiris->activities->aggregate($nodesTotalPipeline)->toArray();
    $nodesSolo  = $osiris->activities->aggregate($nodesSoloPipeline)->toArray();

    $totalById = [];
    foreach ($nodesTotal as $n) $totalById[(string)$n['id']] = (int)$n['count'];

    $soloById = [];
    foreach ($nodesSolo as $n) $soloById[(string)$n['id']] = (int)$n['count'];

    // Collect all ids that appear in results (focus reduces network)
    $ids = [];
    foreach ($pairs as $p) {
        $ids[] = (string)$p['a'];
        $ids[] = (string)$p['b'];
    }
    $ids = array_values(array_unique($ids));

    // --- Meta resolver (units vs topics) ---
    $labels = [];
    foreach ($ids as $id) {
        if ($entity === 'units') {
            $g = $Groups->getGroup($id);
        } else {
            // Topics meta: adapt to your project
            $g = ($Topics[$id] ?? null);
        }
        $name = $g['name'] ?? $id;
        $labels[] = [
            'id'      => $id,
            'name'    => $entity === 'units' ? apiLocalized($name) : $name,
            'color'   => $g['color'] ?? '#999999',
            'count'   => $soloById[$id] ?? 0,
            'totalCount' => $totalById[$id] ?? 0,
        ];
    }

    // --- Matrix init ---
    $n = count($labels);
    $matrix = array_fill(0, $n, array_fill(0, $n, 0));


    // Build index map
    $indexById = [];
    foreach ($labels as $i => $l) {
        $indexById[(string)$l['id']] = $i;
    }

    // Fill diagonal from node counts (each activity that includes entity)
    foreach ($labels as $i => $l) {
        $matrix[$i][$i] = (int)($soloById[$l['id']] ?? 0);
    }

    // Fill co-occurrence edges
    foreach ($pairs as $p) {
        $a = (string)$p['a'];
        $b = (string)$p['b'];
        if (!isset($indexById[$a], $indexById[$b])) continue;

        $ia = $indexById[$a];
        $ib = $indexById[$b];
        $c  = (int)$p['count'];

        $matrix[$ia][$ib] += $c;
        $matrix[$ib][$ia] += $c;
    }

    if ($hideSoloActivities){
        for ($i = 0; $i < count($matrix); $i++) {
            $matrix[$i][$i] = 0;
        }
    }

    echo return_rest([
        'entity'   => $entity,
        'field'    => $field,
        'matrix'   => $matrix,
        'labels'   => $labels,
        'warnings' => []
    ], $n);
});

Route::get('/api/dashboard/author-network', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }

    $scientist = $_GET['user'] ?? $_SESSION['username'] ?? '';
    $selectedUser = $osiris->persons->findone(['username' => $scientist]);
    $userUnits = DB::doc2Arr($selectedUser['current_units'] ?? []);
    // generate graph json
    $labels = [];
    $combinations = [];

    $single_authors = $_GET['single'] ?? false;

    $depts = null;
    $filter = ['type' => 'publication'];
    if (isset($_GET['user'])) {
        $filter['rendered.users'] = $_GET['user'];
    } else if (isset($_GET['dept'])) {
        $depts = $Groups->getChildren($_GET['dept'], 1);
        $filter['units'] = $_GET['dept'];
    } else if (isset($_GET['topics'])) {
        $filter['topics'] = $_GET['topics'];
    } elseif (isset($_GET['units'])) {
        // $depts = $_GET['units'];
        $filter['units'] = $_GET['units'];
    }

    if (isset($_GET['year'])) {
        $filter['year'] = $_GET['year'];
    } else if (isset($_GET['all']) && $_GET['all'] == 'true') {
        // no year filter
    } else {
        // past 5 years is default
        $filter['year'] = ['$gte' => CURRENTYEAR - 4];
    }

    $activities = $osiris->activities->find($filter, ['projection' => ['authors' => 1]]);
    foreach ($activities as $doc) {
        $authors = [];
        foreach ($doc['authors'] as $a) {
            if (empty($a['user'])) continue;
            if (!($a['aoi'] ?? false)) continue;
            $id = $a['user'];
            if (!empty($depts)) {
                if (empty($a['units'])) continue;
                if (empty(array_intersect(DB::doc2Arr($a['units']), $depts))) continue;
            }
            // dump($a['units']);
            if (array_key_exists($id, $labels)) {
                // $name = $labels[$id]['name'];
                $labels[$id]['count']++;
            } else {
                $name = Document::abbreviateAuthor($a['last'], $a['first'] ?? null, true, ' ');
                // get top level unit
                $units = [];
                foreach ($a['units'] as $unit) {
                    // get unit on 1st level
                    $p = $Groups->getUnitParent($unit, 1);
                    if (!empty($p)) {
                        $units[] = [
                            'id' => $p['id'],
                            'name' => apiLocalized($p['name']),
                            'color' => $p['color']
                        ];
                        break;
                    }
                }

                $labels[$id] = [
                    'name' => $name,
                    'id' => $id,
                    'user' => $a['user'],
                    'dept' => $units[0] ?? [],
                    'count' => 1
                ];
            }
            $authors[] = $id;
        }
        if (count($authors) > 1) {
            $combinations = array_merge($combinations, combinations($authors));
        } elseif ($single_authors && count($authors) == 1) {
            $combinations[] = [$authors[0], $authors[0]];
        }
    }

    // sort labels by department
    $departments = array_filter($Groups->groups, function ($a) {
        return ($a['level'] ?? '') == 1;
    });

    // sort by user depts to have the own dept on top
    $depts = array_column($departments, 'id');
    usort($depts, function ($a, $b) use ($userUnits) {
        if (in_array($a, $userUnits)) return -1;
        return 1;
    });

    uasort($labels, function ($a, $b) use ($depts) {
        $a = array_search($a['dept']['id'] ?? '', $depts);
        $b = array_search($b['dept']['id'] ?? '', $depts);
        if ($b === false) return -1;
        if ($a === false) return 1;
        return ($a < $b ? -1 : 1);
    });

    $i = 0;
    foreach ($labels as $key => $val) {
        $labels[$key]['index'] = $i++;
    }

    $matrix = array_fill(0, count($labels), 0);
    $matrix = array_fill(0, count($labels), $matrix);

    foreach ($combinations as $c) {
        $a = $labels[$c[0]]['index'];
        $b = $labels[$c[1]]['index'];

        $matrix[$a][$b] += 1;
        $matrix[$b][$a] += 1;
    }

    // self connections are counted twice before
    foreach ($labels as $key => $value) {
        $index = $value['index'];
        $matrix[$index][$index] /= 2;
    }

    echo return_rest([
        'matrix' => $matrix,
        'labels' => $labels
    ], count($labels));
});


Route::get('/api/dashboard/activity-(contributors|authors|editors|supervisors|persons)', function ($type) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }

    if (!isset($_GET['activity'])) return [];

    $lvl = 1;
    // select activities from database
    $filter = ['_id' => DB::to_ObjectID($_GET['activity'])];
    $doc = $osiris->activities->findOne($filter);

    $depts = [];
    $multi = false;

    $contributors = [];
    switch ($type) {
        case 'contributors':
            foreach (['authors', 'editors', 'supervisors', 'persons'] as $role) {
                $contributors = array_merge($contributors, DB::doc2Arr($doc[$role] ?? []));
            }
            break;
        case 'persons':
            $contributors = DB::doc2Arr($doc['persons'] ?? []);
            break;
        case 'authors':
            $contributors = DB::doc2Arr($doc['authors'] ?? []);
            break;
        case 'editors':
            $contributors = DB::doc2Arr($doc['editors'] ?? []);
            break;
        case 'supervisors':
            $contributors = DB::doc2Arr($doc['supervisors'] ?? []);
            break;
    }

    if (!empty($contributors)) {
        // $users = array_column(DB::doc2Arr($contributors), 'user');
        foreach ($contributors as $i => $a) {
            $user = $a['user'] ?? null;
            if (!($a['aoi'] ?? false)) {
                if (!isset($depts['external'])) $depts['external'] = 0;
                $depts['external'] += 1;
                continue;
            }
            if (empty($a['units'])) {
                if (!isset($depts['unknown'])) $depts['unknown'] = 0;
                $depts['unknown'] += 1;
                continue;
            }

            $d = [];
            foreach ($a['units'] as $unit) {
                // get unit on 1st level
                $p = $Groups->getUnitParent($unit, 1);
                if (!empty($p)) {
                    $d[] = $p['id'];
                }
            }
            $d = array_unique($d);
            if (count($d) == 0) {
                if (!isset($depts['unknown'])) $depts['unknown'] = 0;
                $depts['unknown'] += 1;
                continue;
            }
            foreach ($d as $unit) {
                if (!isset($depts[$unit])) $depts[$unit] = 0;
                $depts[$unit] += 1;
            }
        }
    }

    $labels = [];
    $y = [];
    $colors = [];
    foreach ($depts as $key => $value) {
        if ($key == 'external' && $value > 0) {
            $labels[] = t('dashboard.external_partners');
            $colors[] = '#ececec95';
        } elseif ($key == 'unknown' && $value > 0) {
            $labels[] = t('dashboard.unknown_unit');
            $colors[] = '#cccccc95';
        } else {
            $group = $Groups->getGroup($key);
            $labels[] = localized($group['name']);
            $colors[] = $group['color'] . 'aa';
        }
        $y[] = $value;
    }
    echo return_rest([
        'y' => $y,
        'colors' => $colors,
        'labels' => $labels,
        'multi' => $multi
    ], count($labels));
});


Route::get('/api/dashboard/department-graph', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }
    $group = $Groups->getGroup($_GET['dept']);
    $children = $Groups->getChildren($group['id']);
    $persons = $Groups->getAllPersons($group['id'], null, true);
    $users = array_column($persons, 'username');
    $nodes = [];
    $links = [];
    $linklist = [];
    $node_users = array_column($persons, 'username');

    function getNode($p)
    {
        // $user = $p['username'] ?? null;
        $name = ($p['first_abbr'] ?? $p['first'][0] . ".") . ' ' . $p['last'];
        $color = '#000000';
        return [
            'id' => $p['username'],
            'name' => $name,
            'group' => 1,
            'color' => $color,
            'value' => 0,
        ];
    }
    foreach ($persons as $p) {
        if (empty($p['username'])) {
            continue;
        }

        $node = getNode($p);
        // get all activities the person has with other authors and aggregate by username
        $activities = $osiris->activities->aggregate([
            ['$match' => [
                'authors' => [
                    '$elemMatch' => [
                        'user' => $p['username'],
                        'aoi' => ['$in' => ['true', true, 1]]
                    ]
                ],
                // 'rendered.users' => ['$in' => $users],
                'type' => 'publication'
            ]],
            ['$unwind' => '$rendered.users'],
            ['$match' => [
                'rendered.users' => ['$in' => $users],
                // 'authors.user' => ['$ne' => null],
                'authors.aoi' => ['$in' => ['true', true, 1]]
            ]],
            ['$group' => [
                '_id' => '$rendered.users',
                'count' => ['$sum' => 1]
            ]]
        ])->toArray();
        // dump($activities, true);

        if (empty($activities)) {
            continue;
        }

        foreach ($activities as $a) {
            if (empty($a['_id'])) continue;
            $user = $a['_id'] ?? null;
            if ($user == $p['username']) {
                $node['value'] = $a['count'];
                continue;
            }
            if (in_array($user, $linklist)) {
                continue;
            }
            // add other users
            if (!in_array($user, $node_users)) {
                $p2 = $DB->getPerson($user);
                if (empty($p2)) {
                    // dump($user, true);
                    continue;
                }
                $n = getNode(DB::doc2Arr($p2));
                $n['group'] = 2;
                $nodes[] = $n;
                $node_users[] = $user;
            }

            if (in_array($user, $node_users))
                $links[] = [
                    'source' => $p['username'],
                    'target' => $user,
                    'value' => $a['count']
                ];
        }

        $nodes[] = $node;
        $linklist[] = $p['username'];
    }
    echo return_rest([
        'nodes' => $nodes,
        'links' => $links
    ], count($nodes));
});

Route::get('/api/dashboard/spectrum-search', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }

    if (!isset($_GET['spectrum'])) return return_rest([], 0);
    $name = $_GET['spectrum'];
    $active_users = $osiris->persons->distinct('username', ['is_functional' => ['$ne' => true], 'is_active' => ['$ne' => false]]);
    $spectrum = $osiris->activities->aggregate(
        [
            ['$match' => ['spectrum.display_name' => $name]],
            ['$project' => ['rendered.users' => 1, 'spectrum' => 1]],
            ['$unwind' => '$spectrum'],
            ['$match' => ['spectrum.display_name' => $name]],
            ['$unwind' => '$rendered.users'],
            ['$match' => ['rendered.users' => ['$in' => $active_users]]],
            [
                '$group' => [
                    '_id' => '$rendered.users',
                    'total' => ['$sum' => 1],
                    'totalScore' => ['$sum' => '$spectrum.score'],
                ]
            ],
            // ['$project' => ['score' => ['$divide' =>], 'spectrum' => 1]],
            ['$match' => ['totalScore' => ['$gte' => 1]]],
            ['$lookup' => ['from' => 'persons', 'localField' => '_id', 'foreignField' => 'username', 'as' => 'person']],
            ['$sort' => ['person.last' => 1, 'person.first' => 1]],
        ]
    )->toArray();

    // $data = [];
    $data = [
        "x" => [],
        "y" => [],
        "mode" => 'markers',
        "marker" => [
            "size" => [],
            "sizemode" => 'area',
            'showlegend' => true
        ],
        'text' => [],
        'hovertemplate' => '%{x}<br>%{y}<br> Total Score: %{text}'
    ];
    foreach ($spectrum as $i => $c) {
        // $author = Document::abbreviateAuthor($c['author']['last'], $c['author']['first'], true, ' ');
        $author = $DB->getNameFromId($c['_id'], true, true);
        // $data[] = [
        //     "x" => $name,
        //     "y" => $author,
        //     "r" => $c['totalScore']
        // ];
        $data['y'][] = $name;
        $data['x'][] = $author;
        $s = round($c['totalScore'], 1);
        $data['text'][] = "$s<br>$c[total] activities";
        $data['marker']['size'][] = $c['totalScore'] * 10;
    }

    echo return_rest($data, count($data['x']));
});

Route::get('/api/groups', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    if (!apikey_check($_GET['apikey'] ?? null, 'catalogs.read')) {
        echo return_permission_denied();
        die;
    }

    $data = $osiris->groups->find()->toArray();
    foreach ($data as &$group) {
        $group = apiLocalizedFields(DB::doc2Arr($group), ['name', 'description']);
        if (!empty($group['research'])) {
            foreach ($group['research'] as &$research) {
                $research = apiLocalizedFields(DB::doc2Arr($research), ['title', 'subtitle', 'info']);
            }
            unset($research);
        }
    }
    unset($group);

    echo return_rest($data, count($data));
});



Route::get('/api/activities-suggest/(.*)', function ($term) {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";

    if (!apikey_check($_GET['apikey'] ?? null, 'activities.read')) {
        echo return_permission_denied();
        die;
    }

    $filter = ['$text' => ['$search' => $term]];
    $options = [
        'projection' => ['score' => ['$meta' => 'textScore'], 'details' => '$rendered', 'id' => ['$toString' => '$_id']],
        'sort' => ['score' => ['$meta' => 'textScore']],
        'limit' => 10
    ];

    // check if term contains a DOI
    if (preg_match('/(10.\d{4,9}\/[-._;()\/:A-Z0-9]+)/i', $term, $matches)) {
        $doi = $matches[0];
        $filter = ['doi' => $doi];
        $options = [
            'projection' => ['details' => '$rendered', 'id' => ['$toString' => '$_id']],
        ];
    }
    // exclude project id
    if (isset($_GET['exclude-project'])) {
        $exclude = DB::to_ObjectID($_GET['exclude-project']);
        $filter['projects'] = ['$ne' => $exclude];
    }

    if (isset($_GET['user'])) {
        $filter['rendered.users'] = $_GET['user'];
    }
    if (isset($_GET['unit'])) {
        $filter['units'] = ['$in' => explode(',', $_GET['unit'])];
    }

    $result = $osiris->activities->find(
        $filter,
        $options
    )->toArray();


    echo return_rest($result, count($result));
});

// Groups->tree 
Route::get('/api/groups/tree', function () {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";

    if (!apikey_check($_GET['apikey'] ?? null, 'catalogs.read')) {
        echo return_permission_denied();
        die;
    }

    $localizeTree = function (array $nodes) use (&$localizeTree, $Groups): array {
        foreach ($nodes as &$node) {
            $group = $Groups->getGroup($node['id']);
            $node['name'] = apiLocalized($group['name'] ?? $node['name']);
            $node['children'] = $localizeTree($node['children'] ?? []);
        }
        unset($node);
        return $nodes;
    };
    $tree = $localizeTree($Groups->tree);
    echo return_rest($tree, count($tree));
});

// events
Route::get('/api/calendar', function () {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";

    if (!apikey_check($_GET['apikey'] ?? null, 'events.read')) {
        echo return_permission_denied();
        die;
    }


    $filter = [];
    if (isset($_GET['start']) && isset($_GET['end'])) {
        $start = $_GET['start'];
        $end = $_GET['end'];
        $filter = [
            '$or' => [
                ['start' => ['$gte' => $start, '$lte' => $end]],
                ['end' => ['$gte' => $start, '$lte' => $end]],
                ['$and' => [['start' => ['$lte' => $start]], ['end' => ['$gte' => $end]]]]
            ]
        ];
    }

    $users = [$_SESSION['username']];
    if (isset($_GET['unit'])) {
        // get all people associated with this unit rn
        $users = $Groups->getAllPersons($_GET['unit'], null, true);
        $users = array_column($users, 'username');
    }
    $filter['participants'] = ['$in' => $users];

    // conferences
    $events = $osiris->conferences->find($filter, [
        'projection' => ['start' => 1, 'end' => 1, 'title' => 1, 'id' => ['$toString' => '$_id'], 'type' => 'event']
    ])->toArray();



    // get activities

    if (isset($_GET['start']) && isset($_GET['end'])) {
        $start = $_GET['start'];
        $end = $_GET['end'];
        $user = $_GET['user'] ?? $_SESSION['username'] ?? '';
        $filter = [
            'rendered.users' => $user,
            '$or' => [
                ['start_date' => ['$gte' => $start, '$lte' => $end]],
                ['end_date' => ['$gte' => $start, '$lte' => $end]],
                ['$and' => [['start_date' => ['$lte' => $start]], ['end_date' => ['$gte' => $end]]]]
            ]
        ];
    }
    if (isset($_GET['unit'])) {
        $filter['units'] = $_GET['unit'];
    } else {
        $filter['rendered.users'] = $_SESSION['username'] ?? '';
    }


    $activities = $osiris->activities->find($filter, [
        'projection' => ['start' => '$start_date', 'end' => '$end_date', 'title' => 1, 'id' => ['$toString' => '$_id'], 'type' => 'activity']
    ])->toArray();

    $events = array_merge($events, $activities);

    // projects
    $filter = [
        'persons.user' => $_GET['user'] ?? $_SESSION['username'] ?? '',
        '$or' => [
            ['start_date' => ['$gte' => $start, '$lte' => $end]],
            ['end_date' => ['$gte' => $start, '$lte' => $end]],
            ['$and' => [['start_date' => ['$lte' => $start]], ['end_date' => ['$gte' => $end]]]]
        ]
    ];

    // $projects = $osiris->projects->find($filter, [
    //     'projection' => ['start' => '$start_date', 'end' => '$end_date', 'title' => 1, 'id' => ['$toString' => '$_id'], 'type' => 'project']
    // ])->toArray();
    // $events = array_merge($events, $projects);

    // // guests
    // $filter = [
    //     // 'guests.user' => $_GET['user'] ?? $_SESSION['username'] ?? '',
    //     '$or' => [
    //         ['start_date' => ['$gte' => $start, '$lte' => $end]],
    //         ['end_date' => ['$gte' => $start, '$lte' => $end]],
    //         ['$and' => [['start_date' => ['$lte' => $start]], ['end_date' => ['$gte' => $end]]]]
    //     ]
    // ];

    // $guests = $osiris->guests->find($filter, [
    //     'projection' => ['start' => '$start_date', 'end' => '$end_date', 'title' => 1, 'id' => 1, 'type' => 'guest']
    // ])->toArray();
    // $events = array_merge($events, $guests);

    echo return_rest($events, count($events));
});


// pivot-data
Route::get('/api/pivot-data', function () {
    error_reporting(E_ERROR | E_PARSE);
    include_once BASEPATH . "/php/init.php";

    if (!apikey_check($_GET['apikey'] ?? null, 'dashboards.read')) {
        echo return_permission_denied();
        die;
    }

    $projection = [
        '_id' => 0,
        'type' => 1,
        'subtype' => 1,
        'year' => 1,
        'month' => 1,
        'start_date' => 1,
        'end_date' => 1,
        'units' => 1,
        'affiliated_positions' => 1,
        'cooperative' => 1,
        'journal' => 1,
        // 'pubtype' => 1,
        'category' => 1,
        'status' => 1,
        'software_type' => 1,
        'country' => 1,
        'oa_status' => 1,
        'quartile' => 1,
        'impact' => 1,
        // 'pubmed' => 1,
        // 'pages' => 1,
        // 'volume' => 1,
        'topics' => 1,
        'created' => 1,
        'imported' => 1,
        'tags' => 1,
        'id' => ['$toString' => '$_id']
    ];

    // add custom fields
    foreach ($osiris->adminFields->find() as $field) {
        $projection[$field['id']] = 1;
    }


    $data = $osiris->activities->find(
        [],
        ['projection' => $projection]
    )->toArray();
    echo return_rest($data, count($data));
});


/**
 * Static command palette endpoint for frontend
 */
Route::get('/api/command-palette', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!apikey_check($_GET['apikey'] ?? null, 'catalogs.read')) {
        echo return_permission_denied();
        die;
    }
    require_once BASEPATH . "/php/CommandPalette.php";
    $Palette = new CommandPalette($Settings);

    header('Content-Type: application/json; charset=utf-8');

    // Static navigation items from json
    $result = $Palette->get();

    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
});


/**
 * Search endpoint for command palette
 */
Route::get('/api/command-palette/search', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');

    if (!apikey_check($_GET['apikey'] ?? null, 'catalogs.read')) {
        echo return_permission_denied();
        die;
    }

    header('Content-Type: application/json; charset=utf-8');

    $q = trim($_GET['q'] ?? '');
    $minChars = 3;

    if (mb_strlen($q) < $minChars) {
        echo json_encode(['q' => $q, 'groups' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return;
    }

    // Basic hard limits to keep this endpoint fast and safe
    $limitProjects = 8;
    $limitPersons  = 8;

    // Escape regex input (prevent regex injection / weird backtracking)
    $escaped = preg_quote($q, '/');

    // Case-insensitive patterns
    $rxPrefix  = '^' . $escaped;
    $rxContain = $escaped;

    $groups = [];

    // --- Initiatives and objectives
    if ($Settings->featureEnabled('initiatives') && ($Settings->hasPermission('initiatives.view') || $Settings->hasPermission('initiatives.edit'))) {
        require_once BASEPATH . '/php/Initiatives.php';
        $viewer = $osiris->persons->findOne(['username' => $_SESSION['username'] ?? '']);
        $initiativeFields = Initiatives::visibleFields(Initiatives::fields($osiris), DB::doc2Arr($viewer['roles'] ?? []));
        $initiativeSearchFields = ['name'];
        if (array_intersect(['title', 'title-loc'], array_column($initiativeFields, 'id'))) $initiativeSearchFields[] = 'title';
        $languages = array_unique(array_merge([OSIRIS_BASE_LANGUAGE], $Settings->contentLanguages()));
        foreach (['initiatives' => $initiativeSearchFields, 'objectives' => ['code', 'name']] as $collection => $fields) {
            $matches = [];
            $prefixes = [];
            foreach ($fields as $field) {
                $paths = [$field];
                if ($field !== 'code') foreach ($languages as $language) $paths[] = $field . '.' . $language;
                foreach ($paths as $path) {
                    $matches[] = [$path => ['$regex' => $rxContain, '$options' => 'i']];
                    $prefixes[] = ['$cond' => [
                        ['$regexMatch' => ['input' => ['$convert' => ['input' => '$' . $path, 'to' => 'string', 'onError' => '', 'onNull' => '']], 'regex' => $rxPrefix, 'options' => 'i']],
                        $field === 'code' ? 60 : ($field === 'name' ? 40 : 20), 0,
                    ]];
                }
            }
            $pipeline = [
                ['$match' => ['$or' => $matches]],
                ['$addFields' => ['_cp_score' => ['$max' => $prefixes]]],
                ['$sort' => ['_cp_score' => -1, 'inactive' => 1, 'name' => 1]],
                ['$limit' => 6],
                ['$project' => ['_id' => 1, 'name' => 1, 'code' => 1, '_cp_score' => 1]],
            ];
            $items = [];
            $objective = $collection === 'objectives';
            foreach ($osiris->$collection->aggregate($pipeline) as $record) {
                $record = DB::doc2Arr($record);
                $id = (string) $record['_id'];
                $label = trim(strip_tags(localized($record['name'] ?? ''))) ?: $id;
                if ($objective && !empty($record['code'])) $label = $record['code'] . ': ' . $label;
                $items[] = [
                    'id' => ($objective ? 'objective:' : 'initiative:') . $id,
                    'type' => t('common.entity'), 'entity' => $objective ? 'objective' : 'initiative',
                    'label' => $label, 'url' => '/initiatives/' . ($objective ? 'objectives/' : '') . 'view/' . $id,
                    'icon' => $objective ? 'target' : 'compass', 'priority' => (int) $record['_cp_score'],
                ];
            }
            if ($items) $groups[] = ['id' => $collection, 'label' => t($objective ? 'initiatives.objectives' : 'common.initiatives'), 'items' => $items];
        }
    }

    // --- Central documents
    if ($Settings->hasPermission('documents.central') || $Settings->hasPermission('documents.manage')) {
        $cursor = $osiris->uploads->find(
            [
                'type' => 'central',
                '$or' => [
                    ['name' => ['$regex' => $rxContain, '$options' => 'i']],
                    ['description' => ['$regex' => $rxContain, '$options' => 'i']],
                    ['category' => ['$regex' => $rxContain, '$options' => 'i']],
                    ['tags' => ['$regex' => $rxContain, '$options' => 'i']],
                    ['filename' => ['$regex' => $rxContain, '$options' => 'i']],
                ],
            ],
            [
                'projection' => [
                    '_id' => 1,
                    'name' => 1,
                    'description' => 1,
                    'category' => 1,
                    'filename' => 1,
                    'extension' => 1,
                ],
                'sort' => ['uploaded' => -1],
                'limit' => 8,
            ]
        );
        $items = [];

        foreach ($cursor as $document) {
            $id = (string) $document->_id;
            $filename = trim((string) ($document->filename ?? ''));
            $label = trim((string) ($document->name ?? '')) ?: $filename;
            $description = trim((string) ($document->description ?? ''));
            if (mb_strlen($description) > 180) $description = mb_substr($description, 0, 177) . '…';
            $category = trim((string) ($document->category ?? ''));
            $extension = strtolower(trim((string) ($document->extension ?? '')));
            $meta = array_values(array_filter([$category, $description]));

            $items[] = [
                'id' => 'central-document:' . $id,
                'type' => t('common.central_document'),
                'entity' => 'central-document',
                'label' => $label ?: t('common.untitled_document'),
                'description' => implode(' · ', $meta),
                'url' => '/documents/central?document=' . rawurlencode($id),
                'icon' => getFileIcon($extension),
                'priority' => 45,
            ];
        }

        if ($items) {
            $groups[] = [
                'id' => 'central-documents',
                'label' => t('common.central_documents'),
                'items' => $items,
            ];
        }
    }

    // --- Projects
    if ($Settings->featureEnabled('projects') && $Settings->hasPermission('projects.view')) {

        // Aggregation pipeline to rank prefix matches higher than contains matches.
        // Fields: acronym, name (as you said)
        $pipeline = [
            ['$set' => ['name' => '$name.en']],
            [
                '$match' => [
                    '$or' => [
                        ['acronym' => ['$regex' => $rxContain, '$options' => 'i']],
                        ['name'    => ['$regex' => $rxContain, '$options' => 'i']],
                    ]
                ]
            ],
            [
                '$addFields' => [
                    // Prefix boosts
                    '_cp_prefix_acronym' => [
                        '$cond' => [['$regexMatch' => ['input' => '$acronym', 'regex' => $rxPrefix, 'options' => 'i']], 1, 0]
                    ],
                    '_cp_prefix_name' => [
                        '$cond' => [['$regexMatch' => ['input' => '$name', 'regex' => $rxPrefix, 'options' => 'i']], 1, 0]
                    ],
                    // Contains (weaker) boosts
                    '_cp_contain_acronym' => [
                        '$cond' => [['$regexMatch' => ['input' => '$acronym', 'regex' => $rxContain, 'options' => 'i']], 1, 0]
                    ],
                    '_cp_contain_name' => [
                        '$cond' => [['$regexMatch' => ['input' => '$name', 'regex' => $rxContain, 'options' => 'i']], 1, 0]
                    ],
                ]
            ],
            [
                '$addFields' => [
                    // Weighted score (tweak weights later)
                    '_cp_score' => [
                        '$add' => [
                            ['$multiply' => ['$_cp_prefix_acronym', 50]],
                            ['$multiply' => ['$_cp_prefix_name', 30]],
                            ['$multiply' => ['$_cp_contain_acronym', 10]],
                            ['$multiply' => ['$_cp_contain_name', 5]],
                        ]
                    ]
                ]
            ],
            ['$sort' => ['_cp_score' => -1, 'acronym' => 1, 'name' => 1]],
            ['$limit' => $limitProjects],
            [
                '$project' => [
                    '_id' => 1,
                    'acronym' => 1,
                    'name' => 1,
                    '_cp_score' => 1
                ]
            ]
        ];

        $cursor = $osiris->projects->aggregate($pipeline);
        $items = [];

        foreach ($cursor as $doc) {
            $id = (string)$doc->_id;
            $label = ($doc->name ?? '');
            if (isset($doc->acronym) && !empty($doc->acronym)) {
                $label = $doc->acronym . ' - ' . $label;
            }

            $items[] = [
                'id' => 'project:' . $id,
                'type' => t('common.entity'),
                'entity' => 'project',
                'label' => $label,
                'url' => '/projects/view/' . $id,
                'icon' => 'tree-structure',
                'priority' => (int)($doc->_cp_score ?? 0),
            ];
        }

        if (!empty($items)) {
            $groups[] = [
                'id' => 'projects',
                'label' => t('common.projects'),
                'items' => $items
            ];
        }
    }

    // --- Proposals
    if ($Settings->featureEnabled('projects') && $Settings->hasPermission('proposals.view')) {

        // Aggregation pipeline to rank prefix matches higher than contains matches.
        // Fields: acronym, name (as you said)
        $pipeline = [
            ['$set' => ['name' => '$name.en']],
            [
                '$match' => [
                    '$or' => [
                        ['acronym' => ['$regex' => $rxContain, '$options' => 'i']],
                        ['name'    => ['$regex' => $rxContain, '$options' => 'i']],
                    ]
                ]
            ],
            [
                '$addFields' => [
                    // Prefix boosts
                    '_cp_prefix_acronym' => [
                        '$cond' => [['$regexMatch' => ['input' => '$acronym', 'regex' => $rxPrefix, 'options' => 'i']], 1, 0]
                    ],
                    '_cp_prefix_name' => [
                        '$cond' => [['$regexMatch' => ['input' => '$name', 'regex' => $rxPrefix, 'options' => 'i']], 1, 0]
                    ],
                    // Contains (weaker) boosts
                    '_cp_contain_acronym' => [
                        '$cond' => [['$regexMatch' => ['input' => '$acronym', 'regex' => $rxContain, 'options' => 'i']], 1, 0]
                    ],
                    '_cp_contain_name' => [
                        '$cond' => [['$regexMatch' => ['input' => '$name', 'regex' => $rxContain, 'options' => 'i']], 1, 0]
                    ],
                ]
            ],
            [
                '$addFields' => [
                    // Weighted score (tweak weights later)
                    '_cp_score' => [
                        '$add' => [
                            ['$multiply' => ['$_cp_prefix_acronym', 50]],
                            ['$multiply' => ['$_cp_prefix_name', 30]],
                            ['$multiply' => ['$_cp_contain_acronym', 10]],
                            ['$multiply' => ['$_cp_contain_name', 5]],
                        ]
                    ]
                ]
            ],
            ['$sort' => ['_cp_score' => -1, 'acronym' => 1, 'name' => 1]],
            ['$limit' => $limitProjects],
            [
                '$project' => [
                    '_id' => 1,
                    'acronym' => 1,
                    'name' => 1,
                    '_cp_score' => 1
                ]
            ]
        ];

        $cursor = $osiris->proposals->aggregate($pipeline);
        $items = [];

        foreach ($cursor as $doc) {
            $id = (string)$doc->_id;
            $label = ($doc->name ?? '');
            if (isset($doc->acronym) && !empty($doc->acronym)) {
                $label = $doc->acronym . ' - ' . $label;
            }

            $items[] = [
                'id' => 'proposal:' . $id,
                'type' => t('common.entity'),
                'entity' => 'proposal',
                'label' => $label,
                'url' => '/proposals/view/' . $id,
                'icon' => 'tree-structure',
                'priority' => (int)($doc->_cp_score ?? 0),
            ];
        }

        if (!empty($items)) {
            $groups[] = [
                'id' => 'proposals',
                'label' => t('common.project_proposals'),
                'items' => $items
            ];
        }
    }

    // --- Persons

    $pipeline = [
        [
            '$match' => [
                'search_text' => ['$regex' => $rxContain, '$options' => 'i']
            ]
        ],
        [
            '$addFields' => [
                '_cp_prefix' => [
                    '$cond' => [['$regexMatch' => ['input' => '$search_text', 'regex' => $rxPrefix, 'options' => 'i']], 1, 0]
                ],
                '_cp_contain' => [
                    '$cond' => [['$regexMatch' => ['input' => '$search_text', 'regex' => $rxContain, 'options' => 'i']], 1, 0]
                ],
            ]
        ],
        [
            '$addFields' => [
                '_cp_score' => [
                    '$add' => [
                        ['$multiply' => ['$_cp_prefix', 40]],
                        ['$multiply' => ['$_cp_contain', 10]],
                    ]
                ]
            ]
        ],
        ['$sort' => ['_cp_score' => -1, 'displayname' => 1]],
        ['$limit' => $limitPersons],
        [
            '$project' => [
                '_id' => 1,
                'displayname' => 1,
                '_cp_score' => 1
            ]
        ]
    ];

    $cursor = $osiris->persons->aggregate(array_merge([['$match' => ['is_functional' => ['$ne' => true]]]], $pipeline));
    $items = [];

    foreach ($cursor as $doc) {
        $id = (string)$doc->_id;

        $items[] = [
            'id' => 'person:' . $id,
            'type' => t('common.entity'),
            'entity' => 'person',
            'label' => (string)($doc->displayname ?? $id),
            'url' => '/profile/' . $id,
            'icon' => 'user',
            'priority' => (int)($doc->_cp_score ?? 0),
        ];
    }

    if (!empty($items)) {
        $groups[] = [
            'id' => 'persons',
            'label' => t('common.people'),
            'items' => $items
        ];
    }

    // --- Infrastructures
    if (
        $Settings->featureEnabled('infrastructures') &&
        $Settings->hasPermission('infrastructures.view')
    ) {

        $pipeline = [
            [
                '$match' => [
                    '$or' => [
                        ['name.en' => ['$regex' => $rxContain, '$options' => 'i']],
                        ['name.de' => ['$regex' => $rxContain, '$options' => 'i']],
                    ]
                ]
            ],
            [
                '$addFields' => [
                    '_cp_prefix_name' => [
                        '$cond' => [['$regexMatch' => ['input' => ['$ifNull' => ['$name.en', '']], 'regex' => $rxPrefix, 'options' => 'i']], 1, 0]
                    ],
                    '_cp_prefix_name_de' => [
                        '$cond' => [['$regexMatch' => ['input' => ['$ifNull' => ['$name.de', '']], 'regex' => $rxPrefix, 'options' => 'i']], 1, 0]
                    ],
                    '_cp_contain_name' => [
                        '$cond' => [['$regexMatch' => ['input' => ['$ifNull' => ['$name.en', '']], 'regex' => $rxContain, 'options' => 'i']], 1, 0]
                    ],
                ]
            ],
            [
                '$addFields' => [
                    '_cp_score' => [
                        '$add' => [
                            ['$multiply' => ['$_cp_prefix_name', 40]],
                            ['$multiply' => ['$_cp_prefix_name_de', 40]],
                            ['$multiply' => ['$_cp_contain_name', 10]],
                        ]
                    ]
                ]
            ],
            ['$sort' => ['_cp_score' => -1, 'name.en' => 1]],
            ['$limit' => 6],
            ['$project' => ['_id' => 1, 'name' => 1, '_cp_score' => 1]]
        ];

        $cursor = $osiris->infrastructures->aggregate($pipeline);
        $items = [];

        foreach ($cursor as $doc) {
            $id = (string)$doc->_id;

            $items[] = [
                'id' => 'infrastructure:' . $id,
                'type' => t('common.entity'),
                'entity' => 'infrastructure',
                'label' => localized($doc->name ?? $id),
                'url' => '/infrastructures/view/' . $id,
                'icon' => 'cube-transparent',
                'priority' => (int)$doc->_cp_score,
            ];
        }

        if ($items) {
            $groups[] = [
                'id' => 'infrastructures',
                'label' => t('common.infrastructures'),
                'items' => $items
            ];
        }
    }

    // --- Events
    if ($Settings->featureEnabled('events')) {

        $pipeline = [
            [
                '$match' => [
                    '$or' => [
                        ['title' => ['$regex' => $rxContain, '$options' => 'i']],
                        ['title_full' => ['$regex' => $rxContain, '$options' => 'i']],
                    ]
                ]
            ],
            [
                '$addFields' => [
                    '_cp_prefix' => [
                        '$cond' => [['$regexMatch' => ['input' => '$title', 'regex' => $rxPrefix, 'options' => 'i']], 1, 0]
                    ],
                    '_cp_contain' => [
                        '$cond' => [['$regexMatch' => ['input' => '$title_full', 'regex' => $rxContain, 'options' => 'i']], 1, 0]
                    ],
                ]
            ],
            [
                '$addFields' => [
                    '_cp_score' => [
                        '$add' => [
                            ['$multiply' => ['$_cp_prefix', 40]],
                            ['$multiply' => ['$_cp_contain', 10]],
                        ]
                    ]
                ]
            ],
            ['$sort' => ['_cp_score' => -1, 'title' => 1]],
            ['$limit' => 6],
            ['$project' => ['_id' => 1, 'title' => 1, '_cp_score' => 1]]
        ];

        $cursor = $osiris->events->aggregate($pipeline);
        $items = [];

        foreach ($cursor as $doc) {
            $id = (string)$doc->_id;

            $items[] = [
                'id' => 'event:' . $id,
                'type' => t('common.entity'),
                'entity' => 'event',
                'label' => $doc->title ?? $id,
                'url' => '/conferences/view/' . $id,
                'icon' => 'calendar-dots',
                'priority' => (int)$doc->_cp_score,
            ];
        }

        if ($items) {
            $groups[] = [
                'id' => 'events',
                'label' => t('common.events'),
                'items' => $items
            ];
        }
    }

    if ($Settings->featureEnabled('deadlines')) {
        $pipeline = [
            [
                '$match' => [
                    '$or' => [
                        ['title' => ['$regex' => $rxContain, '$options' => 'i']],
                    ]
                ]
            ],
            [
                '$addFields' => [
                    '_cp_prefix' => [
                        '$cond' => [['$regexMatch' => ['input' => '$title', 'regex' => $rxPrefix, 'options' => 'i']], 1, 0]
                    ],
                    '_cp_contain' => [
                        '$cond' => [['$regexMatch' => ['input' => '$title', 'regex' => $rxContain, 'options' => 'i']], 1, 0]
                    ],
                ]
            ],
            [
                '$addFields' => [
                    '_cp_score' => [
                        '$add' => [
                            ['$multiply' => ['$_cp_prefix', 40]],
                            ['$multiply' => ['$_cp_contain', 10]],
                        ]
                    ]
                ]
            ],
            ['$sort' => ['_cp_score' => -1, 'title' => 1]],
            ['$limit' => 6],
            ['$project' => ['_id' => 1, 'title' => 1, '_cp_score' => 1]]
        ];

        $cursor = $osiris->deadlines->aggregate($pipeline);
        $items = [];

        foreach ($cursor as $doc) {
            $id = (string)$doc->_id;

            $items[] = [
                'id' => 'deadline:' . $id,
                'type' => t('common.entity'),
                'entity' => 'deadline',
                'label' => $doc->title ?? $id,
                'url' => '/deadlines/view/' . $id,
                'icon' => 'flag',
                'priority' => (int)$doc->_cp_score,
            ];
        }

        if ($items) {
            $groups[] = [
                'id' => 'deadlines',
                'label' => t('dashboard.deadlines'),
                'items' => $items
            ];
        }
    }

    // --- Groups / Units
    $pipeline = [
        [
            '$match' => [
                '$or' => [
                    ['id'      => ['$regex' => $rxContain, '$options' => 'i']],
                    ['name.en' => ['$regex' => $rxContain, '$options' => 'i']],
                    ['name.de' => ['$regex' => $rxContain, '$options' => 'i']],
                ]
            ]
        ],
        [
            '$addFields' => [
                '_cp_prefix_id' => [
                    '$cond' => [['$regexMatch' => ['input' => '$id', 'regex' => $rxPrefix, 'options' => 'i']], 1, 0]
                ],
                '_cp_prefix_name' => [
                    '$cond' => [['$regexMatch' => ['input' => ['$ifNull' => ['$name.en', '']], 'regex' => $rxPrefix, 'options' => 'i']], 1, 0]
                ],
                '_cp_prefix_name_de' => [
                    '$cond' => [['$regexMatch' => ['input' => ['$ifNull' => ['$name.de', '']], 'regex' => $rxPrefix, 'options' => 'i']], 1, 0]
                ],
                '_cp_contain_name' => [
                    '$cond' => [['$regexMatch' => ['input' => ['$ifNull' => ['$name.en', '']], 'regex' => $rxContain, 'options' => 'i']], 1, 0]
                ],
            ]
        ],
        [
            '$addFields' => [
                '_cp_score' => [
                    '$add' => [
                        ['$multiply' => ['$_cp_prefix_id', 60]],
                        ['$multiply' => ['$_cp_prefix_name', 40]],
                        ['$multiply' => ['$_cp_prefix_name_de', 40]],
                        ['$multiply' => ['$_cp_contain_name', 10]],
                    ]
                ]
            ]
        ],
        ['$sort' => ['_cp_score' => -1, 'name.en' => 1, 'id' => 1]],
        ['$limit' => 6],
        ['$project' => ['_id' => 1, 'id' => 1, 'name' => 1, '_cp_score' => 1]]
    ];

    $cursor = $osiris->groups->aggregate($pipeline);
    $items = [];

    foreach ($cursor as $doc) {
        $mongoId = (string)$doc->_id;
        $label = localized(DB::doc2Arr($doc->name ?? [])) ?: (string)($doc->id ?? $mongoId);

        $items[] = [
            'id' => 'unit:' . $mongoId,
            'type' => t('common.entity'),
            'entity' => 'unit',
            'label' => $label,
            'url' => '/groups/view/' . $mongoId,
            'icon' => 'users-three',
            'priority' => (int)($doc->_cp_score ?? 0),
        ];
    }

    if ($items) {
        $groups[] = [
            'id' => 'units',
            'label' => t('common.units'),
            'items' => $items
        ];
    }

    // --- Organizations (synonyms is an array)
    $pipeline = [
        [
            '$match' => [
                '$or' => [
                    ['name' => ['$regex' => $rxContain, '$options' => 'i']],
                    ['synonyms' => ['$regex' => $rxContain, '$options' => 'i']], // works with arrays
                ]
            ]
        ],
        [
            '$addFields' => [
                '_cp_prefix_name' => [
                    '$cond' => [['$regexMatch' => ['input' => '$name', 'regex' => $rxPrefix, 'options' => 'i']], 1, 0]
                ],
                '_cp_contain_name' => [
                    '$cond' => [['$regexMatch' => ['input' => '$name', 'regex' => $rxContain, 'options' => 'i']], 1, 0]
                ],
            ]
        ],
        [
            '$addFields' => [
                '_cp_score' => [
                    '$add' => [
                        ['$multiply' => ['$_cp_prefix_name', 50]],
                        ['$multiply' => ['$_cp_contain_name', 10]],
                    ]
                ]
            ]
        ],
        ['$sort' => ['_cp_score' => -1, 'name' => 1]],
        ['$limit' => 6],
        ['$project' => ['_id' => 1, 'name' => 1, '_cp_score' => 1]]
    ];

    $cursor = $osiris->organizations->aggregate($pipeline);
    $items = [];

    foreach ($cursor as $doc) {
        $id = (string)$doc->_id;
        $items[] = [
            'id' => 'org:' . $id,
            'type' => t('common.entity'),
            'entity' => 'organization',
            'label' => (string)($doc->name ?? $id),
            'url' => '/organizations/view/' . $id,
            'icon' => 'building-office',
            'priority' => (int)($doc->_cp_score ?? 0),
        ];
    }

    if ($items) {
        $groups[] = [
            'id' => 'organizations',
            'label' => t('common.organizations'),
            'items' => $items
        ];
    }


    // --- Journals (always enabled)
    {
        $pipeline = [
            [
                '$match' => [
                    '$or' => [
                        ['journal' => ['$regex' => $rxContain, '$options' => 'i']],
                        ['abbr'    => ['$regex' => $rxContain, '$options' => 'i']],
                        ['issn'    => ['$regex' => $rxContain, '$options' => 'i']],
                    ]
                ]
            ],
            [
                '$addFields' => [
                    '_cp_prefix_journal' => [
                        '$cond' => [['$regexMatch' => ['input' => '$journal', 'regex' => $rxPrefix, 'options' => 'i']], 1, 0]
                    ],
                    '_cp_prefix_abbr' => [
                        '$cond' => [['$regexMatch' => ['input' => '$abbr', 'regex' => $rxPrefix, 'options' => 'i']], 1, 0]
                    ],
                    '_cp_exact_issn' => [
                        '$cond' => [['$eq' => ['$issn', $q]], 1, 0]
                    ]
                ]
            ],
            [
                '$addFields' => [
                    '_cp_score' => [
                        '$add' => [
                            ['$multiply' => ['$_cp_exact_issn', 60]],
                            ['$multiply' => ['$_cp_prefix_journal', 40]],
                            ['$multiply' => ['$_cp_prefix_abbr', 30]],
                        ]
                    ]
                ]
            ],
            ['$sort' => ['_cp_score' => -1, 'journal' => 1]],
            ['$limit' => 6],
            ['$project' => ['_id' => 1, 'journal' => 1, '_cp_score' => 1]]
        ];

        $cursor = $osiris->journals->aggregate($pipeline);
        $items = [];

        foreach ($cursor as $doc) {
            $id = (string)$doc->_id;

            $items[] = [
                'id' => 'journal:' . $id,
                'type' => t('common.entity'),
                'entity' => 'journal',
                'label' => $doc->journal ?? $id,
                'url' => '/journal/view/' . $id,
                'icon' => 'stack',
                'priority' => (int)$doc->_cp_score,
            ];
        }

        if ($items) {
            $groups[] = [
                'id' => 'journals',
                'label' => t('dashboard.journals'),
                'items' => $items
            ];
        }
    }


    echo json_encode(['q' => $q, 'groups' => $groups], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
});
