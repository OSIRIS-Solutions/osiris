<?php
require_once BASEPATH . '/php/Organization.php';

/**
 * Routing for the Portfolio-API
 * 
 * This file is part of the OSIRIS package.
 * Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 *
 * @package     OSIRIS
 * @since       1.3.0
 * 
 * @copyright	Copyright (c) 2026 Julia Koblitz, OSIRIS Solutions GmbH
 * @author		Julia Koblitz <julia.koblitz@osiris-solutions.de>
 * @license     MIT
 */

require_once BASEPATH . '/php/Portfolio.php';

function portfolio_apikey_check($key)
{
    global $Settings;
    // ensure that settings is available, otherwise allow access
    if (!isset($Settings) || !$Settings instanceof Settings) return true;
    $apikey = $Settings->get('portfolio_apikey', null);
    if (empty($apikey)) return true;
    if ($key === $apikey) return true;
    if (isset($_SERVER['HTTP_X_API_KEY']) && $_SERVER['HTTP_X_API_KEY'] === $apikey) {
        return true;
    }
    if (isset($_GET['apikey']) && $_GET['apikey'] === $apikey) {
        return true;
    }
    return false;
}

function rest($data, $count = 0, $status = 200, $jsonFlags = JSON_NUMERIC_CHECK | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
{
    http_response_code($status);
    $result = array();
    if ($count == 0 && is_countable($data)) $count = count($data);
    // Paginate lists only; detail documents must retain all their fields.
    $offset = max(0, (int) ($_GET['offset'] ?? 0));
    $limit = max(0, (int) ($_GET['limit'] ?? 0));
    if ($status == 200 && is_array($data) && array_is_list($data) && ($offset || $limit)) {
        $data = array_slice($data, $offset, $limit ?: null);
        $result += ['limit' => $limit, 'offset' => $offset];
    }
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET');
    header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization, X-API-Key');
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

/**
 * Localize selected fields for the requested API language.
 */
function portfolio_localized_fields($document, array $fields)
{
    if ($document === null) return null;
    return apiLocalizedFields(DB::doc2Arr($document), $fields);
}

/** Apply form visibility to legacy properties and optionally add renderable detail fields. */
function portfolio_form_output(array $output, array $fields, string $entity, ?array $document = null, ?Project $project = null): array
{
    global $osiris, $Settings, $Translations;
    require_once BASEPATH . '/php/Modules.php';
    require_once BASEPATH . '/php/Language.php';
    static $moduleInstances = [], $customFields;
    $modules = $moduleInstances[$entity] ??= new Modules(entity: $entity);
    $customFields ??= array_column($osiris->adminFields->find()->toArray(), null, 'id');
    $fields = array_values(array_filter($fields, fn($field) => empty($field['props']['roles'])));
    $modules->setFields($fields);
    $visible = $modules->getPortfolioFields();
    $controlled = $allowed = [];
    foreach ($modules->all_modules as $id => $definition) {
        if (!in_array($entity, $definition['entities'] ?? [], true)) continue;
        // These modules have a fixed API representation or cannot be published.
        if (($definition['portfolio'] ?? false) === 'impossible') continue;
        $keys = array_keys($definition['fields'] ?? []);
        $controlled = array_merge($controlled, $keys);
        if (($definition['portfolio'] ?? false) === 'always' || in_array($id, $visible, true)) $allowed = array_merge($allowed, $keys);
    }
    foreach ($customFields as $id => $definition) {
        $controlled[] = $id;
        if (in_array($id, $visible, true)) $allowed[] = $id;
    }
    $aliases = $entity === 'projects' ? [
        'image' => ['image', 'img'],
        'abstract' => ['abstract', 'teaser'],
        'start' => ['start', 'start_date'], 'end' => ['end', 'end_date'],
        'funding_organization' => ['funding_organization', 'scholarship'],
    ] : ($entity === 'infrastructures' ? [
        'type' => ['category', 'type_id'], 'infrastructure_type' => ['infrastructure_type', 'type'],
        'collaborative' => ['collaborative', 'coordinator_institute', 'coordinator_organization'],
    ] : []);
    // Identifiers, dates, project memberships and enabled topics are fixed API data.
    // Preserve them even when a module is absent or an old configuration disables it.
    $fixed = ['id', 'start', 'end', 'start_date', 'end_date', 'year', 'month', 'day'];
    if ($entity === 'projects') $fixed[] = 'persons';
    if ($Settings->featureEnabled('topics')) $fixed[] = 'topics';
    foreach (array_diff($controlled, $allowed) as $key) {
        foreach ($aliases[$key] ?? [$key] as $property) {
            if (in_array($property, $fixed, true)) continue;
            unset($output[$property], $output[$property . '_en'], $output[$property . '_de']);
        }
    }
    if ($document !== null) {
        $output += array_intersect_key($document, array_flip(['start', 'end', 'start_date', 'end_date']));
    }
    if ($Settings->featureEnabled('topics')) {
        if (array_key_exists('topics', $output) || array_key_exists('topics', $document ?? [])) {
            $topics = DB::doc2Arr($output['topics'] ?? $document['topics'] ?? []);
            // Some legacy properties already contain resolved topic records.
            $output['topics'] = $topics && is_scalar(reset($topics))
                ? $osiris->topics->find(['id' => ['$in' => $topics], 'inactive' => ['$ne' => true]],
                    ['projection' => ['_id' => 0, 'id' => 1, 'name' => 1, 'name_de' => 1, 'color' => 1]])->toArray()
                : $topics;
        }
    } else unset($output['topics']);
    if ($entity === 'projects' && array_key_exists('funding_organization', $output)) {
        $output['funding_organization'] = Organization::formatLinks($osiris, $output['funding_organization'], false);
    }
    if ($document === null) return $output;

    require_once BASEPATH . '/php/Document.php';
    require_once BASEPATH . '/php/RichText.php';
    static $format;
    $format ??= new Document(false, 'list');
    $language = ($_GET['lang'] ?? 'en') === 'all' ? OSIRIS_BASE_LANGUAGE : ($_GET['lang'] ?? 'en');
    $format->setLanguage($language);
    $Translations ??= new Language(BASEPATH . '/lang');
    $output['fields'] = [];
    foreach ($fields as $field) {
        $id = $field['id'] ?? '';
        if (!in_array($id, $visible, true)) continue;
        $definition = $modules->all_modules[$id] ?? null;
        $custom = ($field['type'] ?? '') === 'custom';
        if ($custom) {
            if (!isset($customFields[$id])) continue;
            $definition = $customFields[$id];
        } elseif (!$definition || !in_array($entity, $definition['entities'] ?? [], true)
            || ($definition['portfolio'] ?? false) === 'impossible') continue;
        if (in_array($id, ['topics', 'tags'], true) && !$Settings->featureEnabled($id)) continue;
        if (in_array($id, ['persons', 'persons-role', 'persons-project'], true)) {
            $members = [];
            foreach ($document['persons'] ?? [] as $member) {
                $member = DB::doc2Arr($member);
                if (!empty($member['user'])) {
                    $person = $osiris->persons->findOne(['username' => $member['user']]);
                    if (!$person || !empty($person['hide']) || !empty($person['is_functional'])) continue;
                    $member['name'] = $person['displayname'] ?? ($member['name'] ?? '');
                }
                unset($member['user']); // Public names, without links to internal profiles.
                $members[] = $member;
            }
            $format->doc = ['persons' => $members];
            $value = $format->get_field($id);
        } else {
            $value = match ($entity) {
                'projects' => $format->getProjectField($project, $id),
                'infrastructures' => $format->getInfrastructureField($document, $id),
                default => $format->getEventField($document, $id, $entity),
            };
        }
        if (in_array($id, ['title', 'title-loc'], true)) $value = RichText::sanitize((string) $value);
        if ($custom && ($definition['format'] ?? '') === 'url') {
            $url = (string) ($document[$id] ?? '');
            $value = preg_match('~^https?://~i', $url) ? '<a href="' . e($url) . '" target="_blank" rel="noopener noreferrer">' . e($url) . '</a>' : e($url);
        }
        if (($custom && ($definition['format'] ?? '') === 'text-format')
            || in_array($id, ['abstract', 'abstract-loc', 'description', 'description-loc', 'event-description'], true)) {
            $value = RichText::render((string) $value);
        }
        if ($value === null || $value === '' || $value === '-') continue;
        $props = $field['props'] ?? [];
        $en = $custom ? $definition['name'] : $Translations->resolve($definition['label'], 'en', OSIRIS_BASE_LANGUAGE);
        $de = $custom ? ($definition['name_de'] ?? $en) : $Translations->resolve($definition['label'], 'de', OSIRIS_BASE_LANGUAGE);
        $en = ($props['label'] ?? '') ?: $en;
        $de = ($props['label_de'] ?? '') ?: (($props['label'] ?? '') ?: $de);
        $label = $custom || !empty($props['label']) || !empty($props['label_de'])
            ? localized(['en' => $en, 'de' => $de], $language)
            : $Translations->resolve($definition['label'], $language, OSIRIS_BASE_LANGUAGE);
        $output['fields'][] = ['id' => $id, 'label' => $label, 'key_en' => $en, 'key_de' => $de, 'value' => $value];
    }
    return $output;
}

function portfolio_localized_group($group)
{
    return portfolio_localized_fields($group, ['name', 'description']);
}

function portfolio_localized_unit_type($unit)
{
    return portfolio_localized_fields($unit, ['name', 'head']);
}

function portfolio_localized_research($research)
{
    return portfolio_localized_fields($research, ['title', 'subtitle', 'info']);
}

function help_getProject($osiris, $id)
{
    if (DB::is_ObjectID($id)) {
        $id = DB::to_ObjectID($id);
        $result = $osiris->projects->findOne(
            ['_id' => $id],
        );
    } else {
        $result = $osiris->projects->findOne(
            ['name.en' => $id],
        );
    }
    return $result;
}

function help_getGroup($osiris, $id)
{
    if ($id == 0)
        $group = $osiris->groups->findOne(['level' => 0]);
    else
        $group = $osiris->groups->findOne(['id' => $id]);
    return $group;
}

Route::get('/portfolio/(initiatives|objectives)', function ($entity) {
    include_once BASEPATH . '/php/init.php';
    require_once BASEPATH . '/php/Initiatives.php';
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo rest('You do not have permission to access these initiatives.', 0, 403);
        return;
    }
    if (!$Settings->featureEnabled('initiatives') || !$Settings->featureEnabled('portal')) {
        echo rest('Initiatives are not enabled.', 0, 404);
        return;
    }
    try {
        $filter = ['public' => true];
        if ($entity === 'objectives') {
            $parents = $osiris->initiatives->find(['public' => true], ['projection' => ['_id' => 1, 'public' => 1]])->toArray();
            $parentIds = array_map('strval', array_column(array_filter($parents, fn($parent) => ($parent['public'] ?? false) === true), '_id'));
            $parent = null;
            if (isset($_GET['initiative'])) {
                if (!is_string($_GET['initiative']) || !DB::is_ObjectID($_GET['initiative'])) throw new InvalidArgumentException('Invalid initiative ID.');
                $parent = strtolower($_GET['initiative']);
            }
            if ($parent !== null) $parentIds = in_array($parent, $parentIds, true) ? [$parent] : [];
            $filter['initiative'] = ['$in' => $parentIds];
        }
        $records = array_filter($osiris->$entity->find($filter)->toArray(), fn($record) => ($record['public'] ?? false) === true);
        $status = $_GET['status'] ?? 'current';
        if (!is_string($status) || !in_array($status, ['current', 'past', 'all'], true)) throw new InvalidArgumentException('Invalid status. Use current, past or all.');
        $search = $_GET['search'] ?? '';
        if (!is_string($search)) throw new InvalidArgumentException('Invalid search.');
        $result = [];
        foreach (Initiatives::sortCurrentFirst($records) as $record) {
            $record = DB::doc2Arr($record);
            $past = !empty($record['inactive']) || Initiatives::isExpired($record);
            if (($status === 'current' && $past) || ($status === 'past' && !$past)) continue;
            $output = Initiatives::portfolioMetadata($osiris, $entity, $record);
            $text = [];
            array_walk_recursive($output, function ($value) use (&$text) {
                if (is_scalar($value)) $text[] = (string) $value;
            });
            if ($search !== '' && mb_stripos(strip_tags(implode(' ', $text)), trim($search)) === false) continue;
            $result[] = $output;
        }
        echo rest($result, count($result), 200, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    } catch (InvalidArgumentException | JsonException $error) {
        echo rest($error->getMessage(), 0, 400);
    }
});

Route::get('/portfolio/(initiative|objective)/([^/]+)', function ($entity, $id) {
    include_once BASEPATH . '/php/init.php';
    require_once BASEPATH . '/php/Initiatives.php';
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo rest('You do not have permission to access these initiatives.', 0, 403);
        return;
    }
    if (!$Settings->featureEnabled('initiatives') || !$Settings->featureEnabled('portal')) {
        echo rest('Initiatives are not enabled.', 0, 404);
        return;
    }
    $entity .= 's';
    $document = DB::is_ObjectID($id) ? $osiris->$entity->findOne(['_id' => DB::to_ObjectID($id), 'public' => true]) : null;
    if ($document && ($document['public'] ?? false) !== true) $document = null;
    if ($document && $entity === 'objectives') {
        $parentId = (string) ($document['initiative'] ?? '');
        $parent = DB::is_ObjectID($parentId) ? $osiris->initiatives->findOne(['_id' => DB::to_ObjectID($parentId), 'public' => true]) : null;
        if (!$parent || ($parent['public'] ?? false) !== true) $document = null;
    }
    if (!$document) {
        echo rest('Record not found.', 0, 404);
        return;
    }
    $document = DB::doc2Arr($document);

    $result = Initiatives::portfolioMetadata($osiris, $entity, $document);
    if ($entity === 'initiatives') {
        $result['objectives'] = [];
        $objectives = $osiris->objectives->find(['initiative' => (string) $document['_id'], 'public' => true])->toArray();
        foreach (Initiatives::sortCurrentFirst($objectives) as $objective) {
            if (($objective['public'] ?? false) !== true) continue;
            $result['objectives'][] = Initiatives::portfolioMetadata($osiris, 'objectives', DB::doc2Arr($objective));
        }
    }

    $result['numbers'] = [];
    if ($entity === 'initiatives') $result['numbers']['objectives'] = count($result['objectives']);
    foreach (['publications', 'activities', 'projects', 'events', 'infrastructures'] as $content) {
        $result['numbers'][$content] = 0;
        $feature = match ($content) {
            'projects', 'infrastructures' => $content,
            default => null
        };
        if ($feature !== null && !$Settings->featureEnabled($feature)) continue;
        $collection = match ($content) {
            'publications' => 'activities',
            'events' => 'conferences',
            default => $content
        };
        $filter = [$entity => (string) $document['_id']];
        if (in_array($content, ['publications', 'activities'], true)) {
            // Match the visibility rules of the corresponding related-content endpoints.
            $filter += ['hide' => ['$ne' => true], 'subtype' => ['$in' => $Settings->getActivitiesPortfolio($content === 'publications')]];
            $filter['type'] = $content === 'publications' ? 'publication' : ['$ne' => 'publication'];
            if ($Settings->featureEnabled('quality-workflow')) {
                $visibility = $Settings->get('portfolio-workflow-visibility', 'all');
                if ($visibility === 'only-approved') $filter['workflow.status'] = 'verified';
                elseif ($visibility === 'approved-or-empty') $filter['$or'] = [['workflow' => ['$exists' => false]], ['workflow.status' => 'verified'], ['workflow.status' => ['$exists' => false]]];
            }
        } else $filter['public'] = true;
        if ($content === 'publications') $publicationFilter = $filter;
        $result['numbers'][$content] = $osiris->$collection->countDocuments($filter);
    }
    if ($Settings->featureEnabled('spectrum') && $Settings->featureEnabled('portfolio-spectrum')) {
        require_once BASEPATH . '/php/Spectrum.php';
        $result['spectrum'] = Spectrum::retrieve($osiris, $entity, (string) $document['_id'], $publicationFilter);
    }
    echo rest($result, 1, 200, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
});

Route::get('/portfolio/(initiative|objective)/([^/]+)/(publications|activities|all-activities|projects|events|infrastructures)', function ($entity, $id, $relation) {
    include_once BASEPATH . '/php/init.php';
    require_once BASEPATH . '/php/Initiatives.php';
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo rest('You do not have permission to access these initiatives.', 0, 403);
        return;
    }
    if (!$Settings->featureEnabled('initiatives') || !$Settings->featureEnabled('portal')) {
        echo rest('Initiatives are not enabled.', 0, 404);
        return;
    }
    $entity .= 's';
    $document = DB::is_ObjectID($id) ? $osiris->$entity->findOne(['_id' => DB::to_ObjectID($id), 'public' => true]) : null;
    if ($document && ($document['public'] ?? false) !== true) $document = null;
    if ($document && $entity === 'objectives') {
        $parentId = (string) ($document['initiative'] ?? '');
        $parent = DB::is_ObjectID($parentId) ? $osiris->initiatives->findOne(['_id' => DB::to_ObjectID($parentId), 'public' => true]) : null;
        if (!$parent || ($parent['public'] ?? false) !== true) $document = null;
    }
    if (!$document) {
        echo rest('Record not found.', 0, 404);
        return;
    }
    $document = DB::doc2Arr($document);
    try {
        $content = in_array($relation, ['publications', 'all-activities'], true) ? 'activities' : $relation;
        $collection = $content === 'events' ? 'conferences' : $content;
        $feature = match ($content) {
            'projects' => 'projects',
            'infrastructures' => 'infrastructures',
            default => null
        };
        if ($feature !== null && !$Settings->featureEnabled($feature)) {
            echo rest([], 0, 200, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return;
        }
        $filter = [$entity => (string) $document['_id']];
        if ($content === 'activities') {
            $filter += ['hide' => ['$ne' => true], 'subtype' => ['$in' => $Settings->getActivitiesPortfolio($relation !== 'activities')]];
            if ($relation === 'publications') $filter['type'] = 'publication';
            elseif ($relation === 'activities') $filter['type'] = ['$ne' => 'publication'];
            if ($Settings->featureEnabled('quality-workflow')) {
                $visibility = $Settings->get('portfolio-workflow-visibility', 'all');
                if ($visibility === 'only-approved') $filter['workflow.status'] = 'verified';
                elseif ($visibility === 'approved-or-empty') $filter['$or'] = [['workflow' => ['$exists' => false]], ['workflow.status' => 'verified'], ['workflow.status' => ['$exists' => false]]];
            }
        } else $filter['public'] = true;
        $fields = [
            'activities' => ['title', 'type', 'subtype', 'year', 'month', 'day', 'start', 'end', 'start_date', 'end_date', 'doi', 'topics', 'rendered.portfolio', 'rendered.plain'],
            'projects' => ['name', 'title', 'abstract', 'acronym', 'start', 'end', 'start_date', 'end_date', 'topics'],
            'events' => ['title', 'title_full', 'description', 'start', 'end', 'location', 'country', 'url', 'type', 'topics'],
            'infrastructures' => ['id', 'name', 'subtitle', 'description', 'start_date', 'end_date', 'type', 'topics'],
        ];
        $options = ['sort' => ['year' => -1, 'start_date' => -1, 'start' => -1], 'projection' => array_fill_keys(array_merge(['_id'], $fields[$content]), 1)];
        $result = [];
        foreach ($osiris->$collection->find($filter, $options) as $record) {
            $record = DB::doc2Arr($record);
            $keys = array_merge(['_id'], array_map(fn($key) => explode('.', $key)[0], $fields[$content]));
            $record = array_intersect_key($record, array_flip($keys));
            $record['id'] = (string) ($record['id'] ?? $record['_id']);
            unset($record['_id']);
            if ($content === 'activities') {
                $record['html'] = $record['rendered']['portfolio'] ?? '';
                $record['search'] = $record['rendered']['plain'] ?? '';
                unset($record['rendered']);
            }
            $result[] = apiLocalizedFields($record, ['name', 'title', 'subtitle', 'abstract', 'description']);
        }
        echo rest($result, count($result), 200, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    } catch (InvalidArgumentException | JsonException $error) {
        echo rest($error->getMessage(), 0, 400);
    }
});

Route::get('/portfolio/settings', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    // include_once BASEPATH . "/php/Portfolio.php";
    // $Portfolio = new Portfolio();
    // get Portfolio settings and other Data for the portfolio overview

    $result = [
        'version' => OSIRIS_VERSION,
        'features' => [
            'initiatives' => $Settings->featureEnabled('initiatives') && $Settings->featureEnabled('portal'),
            'projects' => $Settings->featureEnabled('projects'),
            'infrastructures' => $Settings->featureEnabled('infrastructures'),
            'topics' => $Settings->featureEnabled('topics'),
            'news' => $Settings->featureEnabled('news', true),
            'spectrum' => $Settings->featureEnabled('spectrum') && $Settings->featureEnabled('portfolio-spectrum')
        ]
    ];

    $labels = [
        'topics' => ['en' => 'Research Topics', 'de' => 'Forschungsbereiche'],
        'journals' => ['en' => 'Journals', 'de' => 'Journale'],
        'infrastructures' => ['en' => 'Infrastructures', 'de' => 'Infrastrukturen'],
    ];
    $topicLabel = $Settings->get('topics_label');
    if (!empty($topicLabel) && isset($topicLabel['en'])) {
        $labels['topics'] = $topicLabel;
    }
    $journalLabel = $Settings->get('journals_label');
    if (!empty($journalLabel) && isset($journalLabel['en'])) {
        $labels['journals'] = $journalLabel;
    }
    $infrastructureLabel = $Settings->get('infrastructures_label');
    if (!empty($infrastructureLabel) && isset($infrastructureLabel['en'])) {
        $labels['infrastructures'] = $infrastructureLabel;
    }
    foreach (['initiatives' => 'common.initiatives', 'objectives' => 'initiatives.objectives'] as $key => $translationKey) {
        foreach (array_unique(array_merge(['en', 'de'], $Settings->contentLanguages())) as $language) {
            $labels[$key][$language] = $Translations->resolve($translationKey, $language, OSIRIS_BASE_LANGUAGE);
        }
    }
    $result['labels'] = $labels;

    $result['publication_types'] = $osiris->adminTypes->find(
        ['parent' => 'publication', 'portfolio' => ['$in' => [1, true]]],
        ['sort' => ['order' => 1], 'projection' => ['_id' => 0, 'id' => 1, 'en' => '$name', 'de' => '$name_de']]
    )->toArray();

    $portfolioCats = $osiris->adminTypes->distinct('parent', ['portfolio' => ['$in' => [true, 1]], 'parent' => ['$ne' => 'publication']]);
    $result['activity_categories'] = $osiris->adminCategories->find(
        ['id' => ['$in' => $portfolioCats]],
        ['sort' => ['order' => 1], 'projection' => ['_id' => 0, 'id' => 1, 'en' => '$name', 'de' => '$name_de']]
    )->toArray();

    $result['affiliation'] = $Settings->get('affiliation_details', null);

    echo rest($result);
});

Route::get('/portfolio/topics', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    $result = $osiris->topics->find(
        ['inactive' => ['$ne' => true]],
        ['projection' => ['_id' => 0, 'id' => 1, 'name' => 1, 'name_de' => 1, 'subtitle' => 1, 'subtitle_de' => 1, 'description' => 1, 'description_de' => 1, 'color' => 1]]
    )->toArray();
    echo rest($result);
});

Route::get('/portfolio/topic/([^/]*)', function ($id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    $result = $osiris->topics->findOne(
        ['inactive' => ['$ne' => true], 'id' => $id],
        ['projection' => ['_id' => 0, 'id' => 1, 'name' => 1, 'name_de' => 1, 'subtitle' => 1, 'subtitle_de' => 1, 'description' => 1, 'description_de' => 1, 'color' => 1, 'image' => 1]]
    );
    $result = DB::doc2Arr($result);
    $result['numbers'] = [
        'publications' => $osiris->activities->count([
            'topics' => $id,
            'type' => 'publication',
            'hide' => ['$ne' => true]
        ]),
        'activities' => $osiris->activities->count([
            'topics' => $id,
            'subtype' => ['$in' => $Settings->getActivitiesPortfolio()],
            'hide' => ['$ne' => true]
        ]),
        'persons' => $osiris->persons->count([
            'is_functional' => ['$ne' => true],
            'topics' => $id,
            'is_active' => ['$ne' => false],
            'hide' => ['$ne' => true]
        ]),
        'units' => $osiris->groups->count([
            'topics' => $id,
            'hide' => ['$ne' => true]
        ]),
        'projects' => $osiris->projects->count([
            'topics' => $id,
            'public' => true,
        ]),
        'collaborators' => 0
    ];
    if ($result['numbers']['projects'] > 0) {
        $collabs = $osiris->projects->aggregate([
            ['$match' => [
                'topics' => $id,
                'collaborators' => ['$exists' => true, '$ne' => []],
            ]],
            ['$project' => ['collaborators' => 1]],
            ['$unwind' => '$collaborators'],
            [
                '$group' => [
                    '_id' => '$collaborators.organization',
                ]
            ],
            ['$count' => 'count']
        ])->toArray();
        $result['numbers']['collaborators'] = $collabs[0]['count'] ?? 0;
    }


    if ($Settings->featureEnabled('portfolio-spectrum')) {
        include_once(BASEPATH . '/php/Spectrum.php');
        $result['spectrum'] = Spectrum::retrieve($osiris, 'topic', $id);
    }

    if ($Settings->featureEnabled('news', true)) {
        $filter = [
            'date' => ['$lte' => date('Y-m-d')],
            'topics' => $id
        ];
        $news = Portfolio::newsListing($osiris->news->find(
            $Settings->getNewsPortfolioFilter($filter),
            ['sort' => ['date' => -1], 'projection' => Portfolio::newsProjection()]
        ), $Settings->getNewsOutlets());
        $result['news'] = $news;
    }

    // general information for navigation:
    include_once BASEPATH . "/php/Portfolio.php";
    $Portfolio = new Portfolio();
    $result['nav_topics'] = $Portfolio->getTopics();
    $result["nav_units"] = $Portfolio->build_unit_hierarchy($id);
    echo rest($result);
});


Route::get('/portfolio/units', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    $result = $osiris->groups->find(
        [],
        // ['hide' => ['$ne' => true]],
        ['projection' => ['_id' => 0, 'id' => 1, 'name' => 1, 'name_de' => 1, 'parent' => 1, 'unit' => 1, 'level' => 1, 'hide' => 1, 'order' => 1]]
    )->toArray();
    $result = array_map('portfolio_localized_group', $result);
    echo rest($result);
});


Route::get('/portfolio/unit/([^/]*)', function ($id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    include_once BASEPATH . "/php/Portfolio.php";
    $Portfolio = new Portfolio();
    if ($id == 0) {
        $group = $osiris->groups->findOne(['level' => 0]);
        $id = $group['id'];
    } else
        $group = $osiris->groups->findOne(['id' => $id]);

    $head = $group['head'] ?? [];
    if (is_string($head)) $head = [$head];
    else $head = DB::doc2Arr($head);
    unset($group['head']);


    $unit = $Groups->getUnit($group['unit'] ?? null);
    $group['unit'] = portfolio_localized_unit_type($unit);

    $uploadsUrl = rtrim(
        $Settings->getRequestScheme() . '://' . ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost') . ROOTPATH,
        '/'
    ) . '/uploads/';
    $images = DB::doc2Arr($group['images'] ?? []);
    usort($images, function ($a, $b) {
        $order = ($a['order'] ?? 0) <=> ($b['order'] ?? 0);
        if ($order !== 0) return $order;
        return strcmp($b['uploaded_at'] ?? '', $a['uploaded_at'] ?? '');
    });

    $group['images'] = [];
    foreach ($images as $image) {
        if (empty($image['public']) || empty($image['file']) || empty($image['id'])) continue;

        $group['images'][] = [
            'id' => $image['id'],
            'filename' => basename($image['file']),
            'url' => $uploadsUrl . ltrim($image['file'], '/'),
            'thumbnail_url' => !empty($image['thumbnail'])
                ? $uploadsUrl . ltrim($image['thumbnail'], '/')
                : null,
            'mime' => $image['mime'] ?? null,
            'size' => $image['size'] ?? null,
            'width' => $image['width'] ?? null,
            'height' => $image['height'] ?? null,
            'caption' => $image['caption'] ?? '',
            'caption_de' => $image['caption_de'] ?? '',
            'taken_at' => $image['taken_at'] ?? null,
            'credits' => $image['credits'] ?? '',
            'public' => true,
            'uploaded_at' => $image['uploaded_at'] ?? null,
            'order' => $image['order'] ?? 0,
        ];
    }

    // general information for navigation:
    $group['nav_topics'] = $Portfolio->getTopics();
    $group["nav_units"] = $Portfolio->build_unit_hierarchy($id);
    //     $topics_and_groups =
    // $group['topics_and_groups'] = !empty($topics) && !empty($hierarchy);

    if (!empty($head)) {
        $group['heads'] = [];
        foreach ($head as $h) {
            $p = $DB->getPerson($h);
            if (empty($p) || !empty($p['is_functional']) || ($p['hide'] ?? false)) continue;

            if ($p['public_image'] ?? false) {
                $img = $Settings->printProfilePicture($p['username'], 'profile-img small');
            } else {
                $img = $Settings->printProfilePicture(null, 'profile-img small');
            }
            $group['heads'][] = [
                'id' => strval($p['_id']),
                'name' => $p['displayname'],
                'img' => $img,
                'position' => apiLocalized($p['position'] ?? ''),
            ];
        }
    }

    $group['parent_details'] = portfolio_localized_group($osiris->groups->findOne(
        ['id' => $group['parent']],
        ['projection' => ['_id' => 0, 'id' => 1, 'name' => 1, 'name_de' => 1, 'level' => 1, 'hide' => 1]]
    ));
    $group['children'] = $osiris->groups->find(
        ['parent' => $group['id'], 'hide' => ['$ne' => true]],
        ['projection' => ['_id' => 0, 'id' => 1, 'name' => 1, 'name_de' => 1, 'level' => 1, 'hide' => 1]]
    )->toArray();
    $group['children'] = array_map('portfolio_localized_group', $group['children']);

    if (isset($group['topics']) && !empty($group['topics'])) {
        $topics = $osiris->topics->find(
            ['id' => ['$in' => $group['topics']], 'inactive' => ['$ne' => true]],
            ['projection' => ['_id' => 0, 'id' => 1, 'name' => 1, 'name_de' => 1, 'color' => 1]]
        )->toArray();
        $group['topics'] = $topics;
    }

    $research = [];
    if (isset($group['research'])) {
        foreach ($group['research'] as $key => $value) {
            $res = portfolio_localized_research($value);
            if (!empty($value['activities'])) {
                $res['activities'] = [];
                foreach ($value['activities'] as $a) {
                    $doc = $DB->getActivity($a);
                    if (empty($doc)) continue;
                    $res['activities'][] = [
                        'id' => strval($doc['_id']),
                        'icon' => $doc['rendered']['icon'],
                        'html' => $doc['rendered']['print']
                    ];
                }
            }
            $research[] = $res;
        }
    }
    $group['research'] = $research;

    // get all numbers
    $numbers = [];
    $child_ids = $Groups->getChildren($id);

    $group = portfolio_localized_group($group);
    if (!empty($group['description']) || !empty($group['images'])) {
        $numbers['general'] = 1;
    }
    if (!empty($group['research'] ?? null)) {
        $numbers['research'] = 1;
    }

    $numbers['persons'] = $osiris->persons->count([
        'is_functional' => ['$ne' => true],
        'units' => [
            '$elemMatch' => [
                'unit' => ['$in' => $child_ids],
                '$or' => [
                    ['end' => null],
                    ['end' => ['$gte' => date('Y-m-d')]]
                ]
            ]
        ],
        'is_active' => ['$ne' => false],
        'hide' => ['$ne' => true]
    ]);

    $publication_filter = [
        'units' => ['$in' => $child_ids],
        'type' => 'publication',
        'hide' => ['$ne' => true]
    ];

    $activities_filter = [
        'units' => ['$in' => $child_ids],
        'subtype' => ['$in' => $Settings->getActivitiesPortfolio()],
        'hide' => ['$ne' => true]
    ];

    if ($Settings->featureEnabled('quality-workflow')) {
        $visibility = $Settings->get('portfolio-workflow-visibility', 'all');
        if ($visibility == 'only-approved') {
            $publication_filter['workflow.status'] = 'verified';
            $activities_filter['workflow.status'] = 'verified';
        } elseif ($visibility == 'approved-or-empty') {
            $publication_filter['$or'] = [
                ['workflow' => ['$exists' => false]],
                ['workflow.status' => 'verified'],
                ['workflow.status' => ['$exists' => false]]
            ];
            $activities_filter['$or'] = [
                ['workflow' => ['$exists' => false]],
                ['workflow.status' => 'verified'],
                ['workflow.status' => ['$exists' => false]]
            ];
        }
    }

    $numbers['publications'] = $osiris->activities->count($publication_filter);
    $numbers['activities'] = $osiris->activities->count($activities_filter);

    // $numbers['memberships'] = $osiris->activities->count([
    //     'units' => ['$in' => $child_ids],
    //     'subtype' => ['$in' => $Settings->continuousTypes]
    // ]);

    $collabs = $osiris->projects->aggregate([
        ['$match' => [
            'units' => ['$in' => $child_ids],
            'collaborators' => ['$exists' => true, '$ne' => []],
        ]],
        ['$project' => ['collaborators' => 1]],
        ['$unwind' => '$collaborators'],
        [
            '$group' => [
                '_id' => '$collaborators.organization',
            ]
        ],
        ['$count' => 'count']
    ])->toArray();
    $numbers['collaborators'] = $collabs[0]['count'] ?? 0;


    if ($Settings->featureEnabled('projects')) {
        $project_filter = [
            'units' => ['$in' => $child_ids],
            "public" => true,
        ];
        $numbers['projects'] = $osiris->projects->count($project_filter);
    } else {
        $numbers['projects'] = 0;
    }

    // if ($group['level'] == 1) {
    //     // copy from project filter
    //     $cooperation_filter = [
    //         'year' => ['$gte' => CURRENTYEAR - 4],
    //         'units' => $id
    //     ];
    //     $cooperation_filter = array_merge($cooperation_filter, $publication_filter);
    //     $coop = $osiris->activities->aggregate([
    //         ['$match' => $cooperation_filter],
    //         ['$unwind' => '$units'],
    //         ['$group' => ['_id' => '$units', 'count' => ['$sum' => 1]]],
    //         ['$sort' => ['count' => -1]]
    //     ])->toArray();

    //     $numbers['cooperation'] = max(0, count($coop) - 1);
    // }
    $numbers['infrastructures'] = 0;
    if ($group['level'] == 0 && $Settings->featureEnabled('infrastructures')) {
        $numbers['infrastructures'] = $osiris->infrastructures->count([
            // 'units' => ['$in' => $child_ids],
            'public' => true,
        ]);
    }
    $group['numbers'] = $numbers;


    if ($Settings->featureEnabled('portfolio-spectrum')) {
        include_once(BASEPATH . '/php/Spectrum.php');
        $group['spectrum'] = Spectrum::retrieve($osiris, 'groups', $id);
    }

    echo rest($group);
});


Route::get('/portfolio/unit/([^/]*)/research', function ($id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }

    if ($id == 0)
        $group = $osiris->groups->findOne(['level' => 0]);
    else
        $group = $osiris->groups->findOne(['id' => $id]);

    // include(BASEPATH . '/php/MyParsedown.php');
    // $parsedown = new Parsedown();

    $research = [];
    if (isset($group['research'])) foreach ($group['research'] as $key => $value) {
        $res = portfolio_localized_research($value);
        if (!empty($value['activities'])) {
            $res['activities'] = [];
            foreach ($value['activities'] as $a) {
                $doc = $DB->getActivity($a);
                if (empty($doc)) continue;
                $res['activities'][] = [
                    'id' => strval($doc['_id']),
                    'icon' => $doc['rendered']['icon'],
                    'html' => $doc['rendered']['portfolio']
                ];
            }
        }
        $research[] = $res;
    }

    echo rest($research);
});


Route::get('/portfolio/unit/([^/]*)/numbers', function ($id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }

    $base_group = false;
    $numbers = [];
    if ($id == 0) {
        $group = $osiris->groups->findOne(['level' => 0]);
        $id = $group['id'];
    } else
        $group = $osiris->groups->findOne(['id' => $id]);

    if (empty($group)) {
        echo rest('Group not found', 0, 404);
        die;
    }
    if ($group['level'] == 0) {
        $base_group = true;
    }
    $child_ids = $Groups->getChildren($id);

    $publicImages = array_filter(
        DB::doc2Arr($group['images'] ?? []),
        fn($image) => !empty($image['public'])
    );
    if (!empty(localized($group['description'] ?? [])) || !empty($publicImages)) {
        $numbers['general'] = 1;
    }
    if (!empty($group['research'] ?? null)) {
        $numbers['research'] = 1;
    }

    $person_filter = [
        'is_functional' => ['$ne' => true],
        'units' => [
            '$elemMatch' => [
                'unit' => ['$in' => $child_ids],
                '$or' => [
                    ['end' => null],
                    ['end' => ['$gte' => date('Y-m-d')]]
                ]
            ]
        ],
        'is_active' => ['$ne' => false],
        'hide' => ['$ne' => true]
    ];

    $numbers['persons'] = $osiris->persons->count($person_filter);

    $publication_filter = [
        'units' => ['$in' => $child_ids],
        'type' => 'publication',
        'hide' => ['$ne' => true]
    ];

    $activities_filter = [
        'units' => ['$in' => $child_ids],
        'subtype' => ['$in' => $Settings->getActivitiesPortfolio()],
        'hide' => ['$ne' => true]
    ];

    if ($Settings->featureEnabled('quality-workflow')) {
        $visibility = $Settings->get('portfolio-workflow-visibility', 'all');
        if ($visibility == 'only-approved') {
            $publication_filter['workflow.status'] = 'verified';
            $activities_filter['workflow.status'] = 'verified';
        } elseif ($visibility == 'approved-or-empty') {
            $publication_filter['$or'] = [
                ['workflow' => ['$exists' => false]],
                ['workflow.status' => 'verified'],
                ['workflow.status' => ['$exists' => false]]
            ];
            $activities_filter['$or'] = [
                ['workflow' => ['$exists' => false]],
                ['workflow.status' => 'verified'],
                ['workflow.status' => ['$exists' => false]]
            ];
        }
    }

    $numbers['publications'] = $osiris->activities->count($publication_filter);

    $numbers['activities'] = $osiris->activities->count($activities_filter);

    $numbers['memberships'] = $osiris->activities->count([
        'units' => ['$in' => $child_ids],
        'subtype' => ['$in' => $Settings->continuousTypes]
    ]);

    if ($Settings->featureEnabled('projects')) {
        $project_filter = [
            'units' => ['$in' => $child_ids],
            "public" => true,
        ];

        $numbers['projects'] = $osiris->projects->count($project_filter);
    } else {
        $numbers['projects'] = 0;
    }

    if ($group['level'] == 1) {
        // copy from project filter
        $cooperation_filter = [
            'year' => ['$gte' => CURRENTYEAR - 4],
            'units' => $id
        ];
        $cooperation_filter = array_merge($cooperation_filter, $publication_filter);
        $coop = $osiris->activities->aggregate([
            ['$match' => $cooperation_filter],
            ['$unwind' => '$units'],
            ['$group' => ['_id' => '$units', 'count' => ['$sum' => 1]]],
            ['$sort' => ['count' => -1]]
        ])->toArray();

        $numbers['cooperation'] = max(0, count($coop) - 1);
    }
    $numbers['infrastructures'] = 0;
    if ($base_group && $Settings->featureEnabled('infrastructures')) {
        $numbers['infrastructures'] = $osiris->infrastructures->count([
            // 'units' => ['$in' => $child_ids],
            'public' => true,
        ]);
    }

    echo rest($numbers);
});


Route::get('/portfolio/(publications|activities|all-activities)', function ($type) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }

    $filter = ['hide' => ['$ne' => true]];

    if ($type == 'publications') {
        $filter['type'] = 'publication';
    } else if ($type == 'activities') {
        $filter['subtype'] = ['$in' => $Settings->getActivitiesPortfolio(false)];
    } else {
        $filter['subtype'] = ['$in' => $Settings->getActivitiesPortfolio(true)];
    }

    if ($type != 'publications' && isset($_GET['type'])) {
        $filter['type'] = $_GET['type'];
    }

    if ($Settings->featureEnabled('quality-workflow')) {
        $visibility = $Settings->get('portfolio-workflow-visibility', 'all');
        if ($visibility == 'only-approved') {
            $filter['workflow.status'] = 'verified';
        } elseif ($visibility == 'approved-or-empty') {
            $filter['$or'] = [
                ['workflow' => ['$exists' => false]],
                ['workflow.status' => 'verified'],
                ['workflow.status' => ['$exists' => false]]
            ];
        }
    }

    if (isset($_GET['affiliated']) && $_GET['affiliated'] == 'true') {
        $filter['affiliated'] = true;
    }

    $options = [
        'sort' => ['year' => -1, 'month' => -1, 'day' => -1],
        'projection' => [
            '_id' => 0,
            'id' => ['$toString' => '$_id'],
            'html' => '$rendered.portfolio',
            'print' => '$rendered.print',
            'search' => '$rendered.plain',
            'type' => 1,
            'subtype' => 1,
            'year' => 1,
            'month' => 1,
            'day' => 1,
            ...($Settings->featureEnabled('topics') ? ['topics' => 1] : []),
            'start' => 1,
            'end' => 1,
            'start_date' => 1,
            'end_date' => 1,
            'icon' => '$rendered.icon',
            'affiliated' => 1
        ]
    ];

    $result = $osiris->activities->find(
        $filter,
        $options
    )->toArray();

    echo rest($result);
});

Route::get('/portfolio/(unit|person|project|topic)/([^/]*)/(publications|activities|all-activities)', function ($context, $id, $type) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }

    if ($context == 'topic') {
        $filter = [
            'topics' => $id,
            'hide' => ['$ne' => true],
            'affiliated' => true,
        ];
    } elseif ($context == 'unit') {
        if ($id == 0) {
            $group = $osiris->groups->findOne(['level' => 0]);
            $id = $group['id'];
        }

        $child_ids = $Groups->getChildren($id);
        $filter = [
            'units' => ['$in' => $child_ids],
            'hide' => ['$ne' => true],
            'affiliated' => true,
        ];
    } elseif ($context == 'project') {
        if (DB::is_ObjectID($id)) {
            $id = DB::to_ObjectID($id);
        }
        $filter = [
            'projects' => $id,
            'hide' => ['$ne' => true],
            'affiliated' => true,
        ];
    } elseif ($context == 'person') {
        $id = DB::to_ObjectID($id);
        $person = $osiris->persons->findOne(['is_functional' => ['$ne' => true], '_id' => $id]);
        if (empty($person)) {
            echo rest('Person not found', 0, 404);
            die;
        }
        $id = $person['username'];
        $filter = [
            'rendered.users' => $id,
            'hide' => ['$ne' => true]
        ];
    } else {
        echo rest('Context not found', 0, 400);
        die;
    }
    if ($type == 'publications') {
        $filter['type'] = 'publication';
    } else if ($type == 'activities') {
        $filter['subtype'] = ['$in' => $Settings->getActivitiesPortfolio(false)];
    } else {
        $filter['subtype'] = ['$in' => $Settings->getActivitiesPortfolio(true)];
    }

    if ($Settings->featureEnabled('quality-workflow')) {
        $visibility = $Settings->get('portfolio-workflow-visibility', 'all');
        if ($visibility == 'only-approved') {
            $filter['workflow.status'] = 'verified';
        } elseif ($visibility == 'approved-or-empty') {
            $filter['$or'] = [
                ['workflow' => ['$exists' => false]],
                ['workflow.status' => 'verified'],
                ['workflow.status' => ['$exists' => false]]
            ];
        }
    }

    $options = [
        'sort' => ['year' => -1, 'month' => -1, 'day' => -1],
        'projection' => [
            'html' => '$rendered.portfolio',
            'search' => '$rendered.plain',
            'print' => '$rendered.print',
            'type' => 1,
            'subtype' => 1,
            'year' => 1,
            'month' => 1,
            'day' => 1,
            ...($Settings->featureEnabled('topics') ? ['topics' => 1] : []),
            'start' => 1,
            'end' => 1,
            'start_date' => 1,
            'end_date' => 1,
            'icon' => '$rendered.icon',
        ]
    ];

    $result = $osiris->activities->find(
        $filter,
        $options
    )->toArray();

    echo rest($result);
});

Route::get('/portfolio/(unit|person)/([^/]*)/teaching', function ($context, $id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }

    $filter = [
        '$and' => [['type' => 'teaching', 'module_id' => ['$ne' => null], 'hide' => ['$ne' => true]]]
    ];
    if ($context == 'unit') {
        if ($id == 0) {
            $group = $osiris->groups->findOne(['level' => 0]);
            $id = $group['id'];
        }
        $child_ids = $Groups->getChildren($id);
        $filter['$and'][] = ['units' => ['$in' => $child_ids]];
    } else {
        $id = DB::to_ObjectID($id);
        $person = $osiris->persons->findOne(['is_functional' => ['$ne' => true], '_id' => $id]);
        if (empty($person)) {
            echo rest('Person not found', 0, 404);
            return;
        }
        $id = $person['username'];
        $filter['$and'][] = ['rendered.users' => $id];
    }

    if ($Settings->featureEnabled('quality-workflow')) {
        $visibility = $Settings->get('portfolio-workflow-visibility', 'all');
        if ($visibility == 'only-approved') {
            $filter['workflow.status'] = 'verified';
        } elseif ($visibility == 'approved-or-empty') {
            $filter['$and'][] = [
                '$or' => [
                    ['workflow' => ['$exists' => false]],
                    ['workflow.status' => 'verified'],
                    ['workflow.status' => ['$exists' => false]]
                ]
            ];
        }
    }

    $teaching = $osiris->activities->aggregate([
        ['$match' => $filter],
        [
            '$group' => [
                '_id' => '$module_id',
                'count' => ['$sum' => 1],
                // 'doc' => ['$push' => '$$ROOT']
            ]
        ],
        ['$sort' => ['count' => -1]]
    ])->toArray();

    $result = [];
    foreach ($teaching as $t) {
        $module = $osiris->teaching->findOne(['_id' => DB::to_ObjectID($t['_id'])]);
        if (empty($module)) continue;
        $result[] = [
            'id' => strval($module['_id']),
            'name' => $module['module'],
            'title' => $module['title'],
            'affiliation' => $module['affiliation'],
            'count' => $t['count']
        ];
    }

    echo rest($result);
});


Route::get('/portfolio/(person)/([^/]*)/infrastructures', function ($context, $id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    include_once(BASEPATH . '/php/Infrastructure.php');
    $Infra = new Infrastructure();

    $id = DB::to_ObjectID($id);
    $person = $osiris->persons->findOne(['is_functional' => ['$ne' => true], '_id' => $id]);
    if (empty($person)) {
        echo rest('Person not found', 0, 404);
        die;
    }
    $id = $person['username'];

    $filter = [
        'public' => true,
        'persons.user' => $id
    ];

    $options = [
        'sort' => ['name' => 1],
        'projection' => [
            'id' => 1,
            'name' => 1,
            'persons' => 1,
        ]
    ];

    $data = $osiris->infrastructures->find(
        $filter,
        $options
    )->toArray();

    $result = [];
    foreach ($data as $infrastructure) {
        $self = [];
        if (isset($infrastructure['persons'])) {
            foreach ($infrastructure['persons'] as $p) {
                if ($p['user'] == $id) {
                    $self = $p;
                    break;
                }
            }
        }
        $result[] = [
            'id' => $infrastructure['id'],
            'name' => apiLocalized($infrastructure['name']),
            'role' => $Infra->getRole($p['role'] ?? null),
            'start' => $self['start'] ?? '',
            'end' => $self['end'] ?? '',
        ];
    }
    echo rest($result);
});

Route::get('/portfolio/(unit|person|topic)/([^/]*)/projects', function ($context, $id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }

    $filter = [
        'public' => true,
    ];

    $projectTypes = $osiris->adminProjects->find(
        [],
        ['projection' => ['_id' => 0, 'id' => 1, 'name' => 1, 'name_de' => 1]]
    )->toArray();
    $projectTypes = array_column($projectTypes, null, 'id');

    if ($context == 'unit') {
        if ($id == 0) {
            $group = $osiris->groups->findOne(['level' => 0]);
            $id = $group['id'];
        }
        $child_ids = $Groups->getChildren($id);
        $filter['units'] = ['$in' => $child_ids];
    } elseif ($context == 'person') {
        $id = DB::to_ObjectID($id);
        $person = $osiris->persons->findOne(['is_functional' => ['$ne' => true], '_id' => $id]);
        if (empty($person)) {
            echo rest('Person not found', 0, 404);
            return;
        }
        $id = $person['username'];
        $filter['persons.user'] =  $id;
    } elseif ($context == 'topic') {
        $filter['topics'] = $id;
    } else {
        echo rest('Context not found', 0, 400);
        die;
    }

    $options = [
        'sort' => ['year' => -1, 'month' => -1],
        'projection' => [
            'id' => ['$toString' => '$_id'],
            'acronym' => 1,
            'name' => 1,
            'name_de' => 1,
            'title' => 1,
            'title_de' => 1,
            'funder' => 1,
            'abstract' => 1,
            'abstract_de' => 1,
            'funding_organization' => 1,
            'funding_number' => 1,
            'role' => 1,
            'start' => 1,
            'end' => 1,
            'start_date' => 1,
            'end_date' => 1,
            'type' => 1,
            'teaser_en' => 1,
            'teaser_de' => 1,
        ]
    ];

    $result = $osiris->projects->find(
        $filter,
        $options
    )->toArray();

    // Add projectTypes info based on type key
    foreach ($result as &$project) {
        $project = portfolio_localized_fields($project, ['name', 'title', 'abstract']);
        $project['funding_organization'] = Organization::formatLinks($osiris, $project['funding_organization'] ?? [], false);
        if (isset($project['type']) && isset($projectTypes[$project['type']])) {
            $project['type_details'] = $projectTypes[$project['type']];
            $project['type'] = $projectTypes[$project['type']]['name'];
        }
    }
    unset($project);

    echo rest($result);
});

Route::get('/portfolio/(unit|topic)/([^/]*)/staff', function ($context, $id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    // dump($_SERVER, true);

    if ($context == 'topic') {
        $filter = [
            'topics' => $id,
            'is_active' => ['$ne' => false],
            'hide' => ['$ne' => true]
        ];
    } elseif ($context == 'unit') {
        $filter = [
            'is_active' => ['$ne' => false],
            'hide' => ['$ne' => true]
        ];
        if ($id == 0) {
            $group = $osiris->groups->findOne(['level' => 0]);
            $id = $group['id'];
        } else {
            $child_ids = $Groups->getChildren($id);
            $filter['units'] = [
                '$elemMatch' => [
                    'unit' => ['$in' => $child_ids],
                    '$or' => [
                        ['end' => null],
                        ['end' => ['$gte' => date('Y-m-d')]]
                    ]
                ]
            ];
        }
    } else {
        echo rest('Context not found', 0, 400);
        die;
    }

    $filter['is_functional'] = ['$ne' => true];
    $persons = $osiris->persons->find(
        $filter,
        ['sort' => ['last' => 1]]
    )->toArray();
    $result = [];

    foreach ($persons as $person) {
        // $units = $person['units'] ?? [];
        // if (!empty($units)) {
        //     $units = array_column(DB::doc2Arr($units), 'unit');
        //     $units = $Groups->deptHierarchies($units);
        // }
        $row = [
            'displayname' => ($person['first'] ?? '') . ' ' . $person['last'],
            'academic_title' => $person['academic_title'],
            'position' => apiLocalized($person['position'] ?? ''),
            // 'depts' => $units,
            'lastname' => $person['last'],
            'firstname' => $person['first'] ?? ''
        ];
        // if ($person['public_image'] ?? false) {
        //     $row['img'] = $Settings->printProfilePicture($person['username'], 'profile-img');
        // } else {
        //     $row['img'] = $Settings->printProfilePicture(null, 'profile-img');
        // }
        $row['id'] = strval($person['_id']);
        $result[] = $row;
    }
    echo rest($result);
});

Route::get('/portfolio/topic/([^/]*)/units', function ($id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    $filter = [
        'topics' => $id,
        'is_active' => ['$ne' => false],
        'hide' => ['$ne' => true]
    ];
    $units = $osiris->groups->find(
        $filter,
        ['projection' => ['_id' => 0, 'id' => 1, 'name' => 1, 'name_de' => 1, 'parent' => 1, 'unit' => 1, 'level' => 1, 'hide' => 1, 'order' => 1]]
    )->toArray();

    // add head info and unit details
    foreach ($units as &$unit) {
        $u = $Groups->getUnit($unit['unit'] ?? null);
        $unit['unit'] = portfolio_localized_unit_type($u);

        $head = $unit['head'] ?? [];
        if (is_string($head)) $head = [$head];
        else $head = DB::doc2Arr($head);
        unset($unit['head']);

        if (!empty($head)) {
            $unit['heads'] = [];
            foreach ($head as $h) {
                $p = $DB->getPerson($h);
                if (empty($p) || !empty($p['is_functional']) || ($p['hide'] ?? false)) continue;

                if ($p['public_image'] ?? false) {
                    $img = $Settings->printProfilePicture($p['username'], 'profile-img small');
                } else {
                    $img = $Settings->printProfilePicture(null, 'profile-img small');
                }
                $unit['heads'][] = [
                    'id' => strval($p['_id']),
                    'name' => $p['displayname'],
                    'img' => $img,
                    'position' => apiLocalized($p['position'] ?? ''),
                ];
            }
        }
        $unit = portfolio_localized_group($unit);
    }
    unset($unit);
    echo rest($units);
});


Route::get('/portfolio/project/([^/]*)/staff', function ($id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    include(BASEPATH . '/php/Project.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET');
    header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization');
    header('Content-Type: application/json');
    // dump($_SERVER, true);

    // $filter = [
    //     'hide' => ['$ne' => true],
    //     'is_active' => ['$ne'=>false], 'hide'=>['$ne'=>true]
    // ];
    $project = help_getProject($osiris, $id);
    if (empty($project) || !($project['public'] ?? false)) {
        echo rest('Project not found', 0, 404);
        die;
    }
    if (empty($project['persons'])) {
        echo rest([]);
        die;
    }
    $Project = new Project($project);

    $persons = DB::doc2Arr($project['persons']);
    // sort project team by role (custom order)
    $roles = ['applicant', 'PI', 'Co-PI', 'worker', 'associate', 'student'];
    usort($persons, function ($a, $b) use ($roles) {
        return array_search($a['role'], $roles) - array_search($b['role'], $roles);
    });

    $result = [];

    foreach ($persons as $p) {
        $person = $DB->getPerson($p['user']);
        if (empty($person) || !empty($person['is_functional']) || ($person['hide'] ?? false)) continue;
        $row = [
            'displayname' => $person['displayname'],
            'academic_title' => $person['academic_title'],
            'position' => apiLocalized($person['position'] ?? ''),
            'depts' => []
        ];
        // if ($person['public_image'] ?? false) {
        //     $row['img'] = $Settings->printProfilePicture($person['username'], 'profile-img small mr-20');
        // } else {
        //     $row['img'] = $Settings->printProfilePicture(null, 'profile-img small mr-20');
        // }
        $row['id'] = strval($person['_id']);
        $row['role'] = $Project->personRole($row['role']);

        if (!empty($person['depts'])) {
            foreach ($person['depts'] as $d) {
                $dept = $Groups->getGroup($d);
                if ($dept['level'] !== 1) continue;
                $row['depts'][$d] = apiLocalized($dept['name']);
            }
        }
        $result[] = $row;
    }
    echo rest($result);
});

function portfolio_activity_filter($Settings, array $portfolio_types): array
{
    $filter = [
        'hide' => ['$ne' => true],
        'subtype' => ['$in' => $portfolio_types]
    ];

    if ($Settings->featureEnabled('quality-workflow')) {
        $visibility = $Settings->get('portfolio-workflow-visibility', 'all');
        if ($visibility == 'only-approved') {
            $filter['workflow.status'] = 'verified';
        } elseif ($visibility == 'approved-or-empty') {
            $filter['$or'] = [
                ['workflow' => ['$exists' => false]],
                ['workflow.status' => 'verified'],
                ['workflow.status' => ['$exists' => false]]
            ];
        }
    }

    return $filter;
}

function portfolio_activity_batch_limit($value): int
{
    $limit = intval($value ?? 100);
    if ($limit < 1) $limit = 100;
    return min($limit, 500);
}

function portfolio_activity_detail($doc, array $portfolio_types): array
{
    global $DB, $Groups, $Settings, $osiris;

    $mongo_id = $doc['_id'];
    $id = strval($mongo_id);
    include_once(BASEPATH . '/php/Document.php');
    $Format = new Document();
    $Format->setDocument($doc);
    $Format->setLanguage($_GET['lang'] ?? 'en');

    $result = [
        'id' => $id,
        'type' => $doc['type'],
        'subtype' => $doc['subtype'],
        'year' => $doc['year'] ?? null,
        'month' => $doc['month'] ?? null,
        'abstract' => $doc['abstract'] ?? null,
        'doi' => $doc['doi'] ?? null,
        'pubmed' => $doc['pubmed'] ?? null,
        'title' => $Format->getTitle(),
        'authors' => [],
        'depts' => [],
        'projects' => [],
        'affiliated' => false,
        'typeStr' => $Format->activity_type(),
        'subtypeStr' => $Format->activity_subtype()
    ];

    $result += array_intersect_key(DB::doc2Arr($doc), array_flip(['day', 'start', 'end', 'start_date', 'end_date']));

    $authors = DB::doc2Arr($doc['authors'] ?? []);
    $author_usernames = [];
    foreach ($authors as $author) {
        if (!empty($author['user'])) $author_usernames[] = $author['user'];
    }
    $author_usernames = array_values(array_unique($author_usernames));
    $persons_by_username = [];
    if (!empty($author_usernames)) {
        $persons = $osiris->persons->find(
            ['is_functional' => ['$ne' => true], 'username' => ['$in' => $author_usernames]],
            ['projection' => ['_id' => 1, 'username' => 1, 'orcid' => 1, 'hide' => 1]]
        )->toArray();
        foreach ($persons as $person) {
            $persons_by_username[$person['username']] = $person;
        }
    }

    foreach ($authors as $a) {
        if ($a['aoi'] ?? false) $result['affiliated'] = true;
        $i = null;
        $orcid = $a['orcid'] ?? null;
        if (!empty($a['user'])) {
            $person = $persons_by_username[$a['user']] ?? null;
            if (!empty($person) && !($person['hide'] ?? false)) $i = strval($person['_id']);
            if (empty($orcid) && !empty($person['orcid'])) $orcid = $person['orcid'];
        }
        $result['authors'][] = [
            'id' => $i,
            'name' => ($a['first'] ?? '') . ' ' . ($a['last'] ?? ''),
            'orcid' => $orcid
        ];
    }

    foreach (DB::doc2Arr($doc['editors'] ?? []) as $editor) {
        if ($editor['aoi'] ?? false) $result['affiliated'] = true;
    }

    $depts = [];
    if (!empty($doc['units'])) {
        foreach ($doc['units'] as $d) {
            $dept = $Groups->getGroup($d);
            if ($dept['level'] !== 1) continue;
            $depts[$d] = apiLocalized($dept['name']);
        }
    }
    $result['depts'] = $depts;

    if (!empty($doc['projects'])) {
        $project_ids = DB::doc2Arr($doc['projects']);
        $project_docs = $osiris->projects->find(
            ['_id' => ['$in' => $project_ids], 'public' => true],
            ['projection' => [
                '_id' => 0,
                'id' => ['$toString' => '$_id'],
                'name' => 1,
                'title' => 1,
                'funder' => 1,
                'funding_organization' => 1,
                'funding_number' => 1,
                'role' => 1,
                'start' => 1,
                'end' => 1
            ]]
        )->toArray();

        foreach ($project_docs as $project) {
            $result['projects'][] = [
                'id' => $project['id'],
                'name' => apiLocalized($project['name'] ?? ''),
                'title' => apiLocalized($project['title'] ?? ''),
                'funder' => $project['funder'] ?? null,
                'funding_organization' => Organization::formatLinks($osiris, $project['funding_organization'] ?? [], false),
                'funding_number' => $project['funding_number'] ?? null,
                'role' => $project['role'] ?? null,
                'start' => $project['start'] ?? null,
                'end' => $project['end'] ?? null
            ];
        }
    }

    $selected = Document::getFieldIds($Format->subtypeArr['fields'] ?? [], true);
    $Modules = new Modules($doc);

    $Format->usecase = "list";
    $portfolio_fields = $Modules->getPortfolioFields();

    $fields = [];
    foreach ($selected as $module) {
        if (!in_array($module, $portfolio_fields)) continue;
        if ($module == 'teaching-course' && isset($doc['module_id'])) :
            $teaching = $DB->getConnected('teaching', $doc['module_id']);
            $value = $teaching['module'];
        elseif ($module == 'journal' && isset($doc['journal_id'])) :
            $journal = $DB->getConnected('journal', $doc['journal_id']);
            $value = $journal['journal'];
            $result['journal'] = [
                'id' => strval($journal['_id']),
                'name' => $journal['journal'],
                'issn' => $journal['issn'] ?? null
            ];
        elseif ($module == 'organizations' || $module == 'organization') :
            $names = [];
            $orgs = [];
            $arr = $module == 'organizations' ? ($doc['organizations'] ?? []) : (isset($doc['organization']) ? [$doc['organization']] : []);
            $arr = DB::doc2Arr($arr);
            $organization_ids = [];
            foreach ($arr as $o) {
                if (DB::is_ObjectID($o)) $organization_ids[] = DB::to_ObjectID($o);
            }
            $organizations_by_id = [];
            if (!empty($organization_ids)) {
                $organization_docs = $osiris->organizations->find(
                    ['_id' => ['$in' => $organization_ids]],
                    ['projection' => [
                        'name' => 1,
                        'country' => 1,
                        'location' => 1,
                        'synonyms' => 1,
                        'ror' => 1
                    ]]
                )->toArray();
                foreach ($organization_docs as $organization) {
                    $organizations_by_id[strval($organization['_id'])] = $organization;
                }
            }
            foreach ($arr as $o) {
                $org = $organizations_by_id[strval($o)] ?? null;
                if (!empty($org)) {
                    $names[] = $org['name'];
                    $orgs[] = [
                        'id' => strval($org['_id']),
                        'name' => $org['name'],
                        'country' => $org['country'] ?? null,
                        'location' => $org['location'] ?? null,
                        'synonyms' => $org['synonyms'] ?? [],
                        'ror' => $org['ror'] ?? null
                    ];
                }
            }
            $value = implode(', ', $names);
            $result['organizations'] = $orgs;

        elseif ($module == 'conference' && isset($doc['conference_id'])) :
            $conf = $DB->getConnected('conference', $doc['conference_id']);
            $value = $conf['title'];
            $result['event'] = [
                'id' => strval($conf['_id']),
                'name' => $conf['title'],
                'title' => $conf['title_full'] ?? null,
                'location' => $conf['location'] ?? null,
                'country' => $conf['country'] ?? null,
                'start' => $conf['start'] ?? null,
                'end' => $conf['end'] ?? null,
                'link' => $conf['url'] ?? null
            ];
        elseif ($Format->get_field($module) != '-') :
            $value = $Format->get_field($module);
        else :
            continue;
        endif;
        $names = $Modules->all_modules[$module] ?? [];
        $fields[] = [
            'id' => $module,
            'key_en' => $names['name'] ?? ucfirst($module),
            'key_de' => $names['name_de'] ?? ucfirst($module),
            'value' => $value
        ];
    }
    $result['fields'] = $fields;

    // bibtex format
    $result['print'] = $Format->format();
    $result['bibtex'] = $Format->bibtex();
    $result['ris'] = $Format->ris();

    if (!empty($doc['infrastructures']) && $Settings->featureEnabled('infrastructures')) {
        $result['infrastructures'] = [];
        $infrastructure_ids = array_values(array_unique(DB::doc2Arr($doc['infrastructures'])));
        $infrastructures = $osiris->infrastructures->find(
            ['id' => ['$in' => $infrastructure_ids], 'public' => true],
            ['projection' => [
                '_id' => 0,
                'id' => 1,
                'name' => 1,
                'subtitle' => 1,
                'start_date' => 1,
                'end_date' => 1
            ]]
        )->toArray();
        $infrastructures = array_column($infrastructures, null, 'id');

        foreach ($infrastructure_ids as $infra_id) {
            $infrastructure = $infrastructures[$infra_id] ?? null;
            if ($infrastructure === null) continue;
            $result['infrastructures'][] = [
                'id' => $infrastructure['id'],
                'name' => apiLocalized($infrastructure['name']),
                'subtitle' => apiLocalized($infrastructure['subtitle'] ?? ''),
                'start' => $infrastructure['start_date'] ?? null,
                'end' => $infrastructure['end_date'] ?? null,
            ];
        }
    }

    // add topic details
    if ($Settings->featureEnabled('topics') && !empty($doc['topics'])) {
        $topics = $osiris->topics->find(
            ['id' => ['$in' => $doc['topics']], 'inactive' => ['$ne' => true]],
            ['projection' => ['_id' => 0, 'id' => 1, 'name' => 1, 'name_de' => 1, 'color' => 1]]
        )->toArray();
        $result['topics'] = $topics;
    }

    // add connected activities
    $connected_activities = $osiris->activitiesConnections->find(
        ['$or' => [['source_id' => $mongo_id], ['target_id' => $mongo_id]]]
    )->toArray();
    $connected_activity_ids = [];
    foreach ($connected_activities as $connection) {
        $reverse = ($connection['target_id'] == $mongo_id);
        $connected_id = $reverse ? $connection['source_id'] : $connection['target_id'];
        $connected_activity_ids[strval($connected_id)] = $connected_id;
    }
    $connected_activity_docs = [];
    if (!empty($connected_activity_ids)) {
        $connected_filter = portfolio_activity_filter($Settings, $portfolio_types);
        $connected_filter['_id'] = ['$in' => array_values($connected_activity_ids)];
        $documents = $osiris->activities->find(
            $connected_filter,
            ['projection' => [
                'rendered' => 1,
                'subtype' => 1,
                'hide' => 1
            ]]
        )->toArray();
        foreach ($documents as $document) {
            $connected_activity_docs[strval($document['_id'])] = $document;
        }
    }
    $result['connected_activities'] = [];
    foreach ($connected_activities as $conn) {
        $reverse = ($conn['target_id'] == $mongo_id);
        $connected_id = $reverse ? $conn['source_id'] : $conn['target_id'];
        $con_doc = $connected_activity_docs[strval($connected_id)] ?? null;
        if (empty($con_doc)) continue;
        $conLabel = $Format->getRelationshipLabel($conn['relationship'], $reverse);
        $result['connected_activities'][] = [
            'id' => strval($con_doc['_id']),
            'icon' => $con_doc['rendered']['icon'],
            'html' => $con_doc['rendered']['portfolio'] ?? null,
            'print' => $con_doc['rendered']['print'] ?? null,
            'title' => $con_doc['rendered']['title'] ?? null,
            'subtitle' => $con_doc['rendered']['subtitle'] ?? null,
            'relationship' => $conLabel
        ];
    }

    if (isset($doc['openalex']) && $Settings->featureEnabled('portfolio-spectrum')) {
        $result['spectrum'] = $doc['openalex']['topics'] ?? [];
    }

    if ($Settings->featureEnabled('news', true)) {
        $filter = [
            'date' => ['$lte' => date('Y-m-d')],
            'activities' => $id
        ];
        $news = Portfolio::newsListing($osiris->news->find(
            $Settings->getNewsPortfolioFilter($filter),
            ['sort' => ['date' => -1], 'projection' => Portfolio::newsProjection()]
        ), $Settings->getNewsOutlets());
        $result['news'] = $news;
    }

    return $result;
}

Route::get('/portfolio/activity/([^/]*)', function ($id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    include(BASEPATH . '/php/Modules.php');

    $portfolio_types = $Settings->getActivitiesPortfolio(true);
    $filter = portfolio_activity_filter($Settings, $portfolio_types);
    $filter['_id'] = DB::to_ObjectID($id);
    $doc = $osiris->activities->findOne($filter);
    if (empty($doc)) {
        echo rest('Activity not found', 0, 404);
        die;
    }

    echo rest(portfolio_activity_detail($doc, $portfolio_types));
});

Route::get('/portfolio/activities/details', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    include(BASEPATH . '/php/Modules.php');

    $limit = portfolio_activity_batch_limit($_GET['limit'] ?? null);

    $portfolio_types = $Settings->getActivitiesPortfolio(true);
    $filter = portfolio_activity_filter($Settings, $portfolio_types);
    $after = $_GET['after'] ?? null;
    if ($after !== null && $after !== '') {
        if (!DB::is_ObjectID($after)) {
            echo rest('Invalid activity cursor', 0, 400);
            die;
        }
        $filter['_id'] = ['$gt' => DB::to_ObjectID($after)];
    }

    $docs = $osiris->activities->find($filter, [
        'sort' => ['_id' => 1],
        'limit' => $limit + 1
    ])->toArray();
    $has_more = count($docs) > $limit;
    if ($has_more) array_pop($docs);

    $result = [];
    foreach ($docs as $doc) {
        $result[] = portfolio_activity_detail($doc, $portfolio_types);
    }

    $next_cursor = null;
    if ($has_more && !empty($docs)) {
        $last = end($docs);
        $next_cursor = strval($last['_id']);
    }

    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET');
    header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization');
    header('Content-Type: application/json');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo json_encode([
        'status' => 200,
        'count' => count($result),
        'limit' => $limit,
        'has_more' => $has_more,
        'next_cursor' => $next_cursor,
        'data' => $result
    ], JSON_NUMERIC_CHECK | JSON_UNESCAPED_SLASHES);
});


Route::get('/portfolio/project/([^/]*)', function ($id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    include(BASEPATH . '/php/Project.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET');
    header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization');
    header('Content-Type: application/json');
    $result = $DB->getProject($id);
    if (!($result['public'] ?? false)) {
        echo rest('Project not found', 0, 404);
        die;
    }
    $mongo_id = DB::to_ObjectID($id);
    if (empty($result)) {
        echo rest('Project not found', 0, 404);
        die;
    }
    $Project = new Project($result);
    $project_type = $Project->getProjectType($result['type'] ?? null);
    $project = [
        'id' => strval($result['_id']),
        'acronym' => $result['acronym'] ?? null,
        'name' => localized($result['name'] ?? '', 'en'),
        'name_de' => localized($result['name'] ?? '', 'de'),
        'type' => lang($project_type['name'], $project_type['name_de'] ?? null),
        'title' => localized($result['title'] ?? '', 'en'),
        'title_de' => localized($result['title'] ?? '', 'de'),
        'abstract' => localized($result['abstract'] ?? '', 'en'),
        'abstract_de' => localized($result['abstract'] ?? '', 'de'),
        'funder' => $result['funder'] ?? null,
        // 'funding_organization' => $result['funding_organization'] ?? null,
        'funding_number' => $result['funding_number'] ?? null,
        'coordinator' => $result['coordinator'] ?? null,
        // 'scholarship' => $result['scholarship'] ?? null,
        // 'university' => $result['university'] ?? null,
        'role' => $result['role'] ?? 'partner',
        'start' => $result['start'] ?? '',
        'end' => $result['end'] ?? '',
        'start_date' => $result['start_date'] ?? null,
        'end_date' => $result['end_date'] ?? null,
        'persons' => [],
        'activities' => 0,
        'subprojects' => [],
        'collaborators' => [],
        'website' => $result['website'] ?? null,
        'img' => null
    ];
    foreach (['funding_organization', 'scholarship', 'university'] as $key) {
        $project[$key] = $Project->printField($key, $result[$key] ?? null, true);
    }

    if (!empty($result['collaborators'])) {
        foreach ($result['collaborators'] as $c) {
            $org_id = $c['organization'] ?? null;
            if (empty($org_id)) continue;
            $org = $osiris->organizations->findOne(['_id' => DB::to_ObjectID($org_id)]);
            if (empty($org)) continue;
            $project['collaborators'][] = [
                'id' => strval($org['_id']),
                'role' => $c['role'] ?? null,
                'name' => $org['name'],
                'type' => $org['type'] ?? null,
                'location' => $org['location'] ?? null,
                'country' => $org['country'] ?? null,
                'ror' => $org['ror'] ?? null,
                'lat' => $org['lat'] ?? null,
                'lng' => $org['lng'] ?? null,
            ];
        }
    }

    if (isset($result['image']) && !empty($result['image'])) {
        $project['img'] = $Settings->getRequestScheme() . '://' . $_SERVER['HTTP_HOST'] . ROOTPATH . '/uploads/' . $result['image'];
    }

    $activities_filter = [
        '$or' => [
            ['projects' => localized($result['name'] ?? '', 'en')],
            ['projects' => DB::to_ObjectID($id)]
        ],
        'hide' => ['$ne' => true]
    ];

    if ($Settings->featureEnabled('quality-workflow')) {
        $visibility = $Settings->get('portfolio-workflow-visibility', 'all');
        if ($visibility == 'only-approved') {
            $activities_filter['workflow.status'] = 'verified';
        } elseif ($visibility == 'approved-or-empty') {
            $activities_filter['$or'] = [
                ['workflow' => ['$exists' => false]],
                ['workflow.status' => 'verified'],
                ['workflow.status' => ['$exists' => false]]
            ];
        }
    }

    $project['activities'] = $osiris->activities->count($activities_filter);

    if (!empty($result['persons'])) {

        $persons = DB::doc2Arr($result['persons']);
        // sort project team by role (custom order)
        $roles = ['applicant', 'PI', 'Co-PI', 'worker', 'associate', 'student'];
        usort($persons, function ($a, $b) use ($roles) {
            return array_search($a['role'], $roles) - array_search($b['role'], $roles);
        });

        foreach ($persons as $row) {
            $person = $DB->getPerson($row['user']);
            if (empty($person) || !empty($person['is_functional']) || ($person['hide'] ?? false)) continue;
            unset($row['user']);
            $row['id'] = strval($person['_id']);
            $row['role'] = $Project->personRoleRaw($row['role']);
            $depts = [];
            if (!empty($person['depts'])) {
                foreach ($Groups->deptHierarchies($person['depts']) as $d) {
                    $dept = $Groups->getGroup($d);
                    if ($dept['level'] !== 1) continue;
                    $depts[$d] = apiLocalized($dept['name']);
                }
            }
            $row['depts'] = $depts;

            $project['persons'][] = $row;
        }
    }

    // add parent project
    if (!empty($result['parent'] ?? null)) {
        $parent = $DB->getProject($result['parent']);
        if (!empty($parent) && ($parent['public'] ?? false)) {
            $project['parent'] = [
                'id' => strval($parent['_id']),
                'name' => localized($parent['name'] ?? '', 'en'),
                'title' => localized($parent['title'] ?? '', 'en')
            ];

            // // add inherited fields
            // foreach (Project::INHERITANCE_PUBLIC as $key) {
            //     if (isset($parent[$key]) && empty($project[$key])) {
            //         $project[$key] = $parent[$key];
            //     }
            // }
        }
    }

    // add subprojects
    $subprojects = $osiris->projects->find(['parent_id' => $mongo_id], ['projection' => ['name' => 1, 'title' => 1, 'id' => ['$toString' => '$_id'], 'public' => 1]])->toArray();
    foreach ($subprojects as $sub) {
        if (!($sub['public'] ?? false)) continue;
        $project['subprojects'][] = [
            'id' => $sub['id'],
            'name' => localized($sub['name'] ?? '', 'en'),
            'title' => localized($sub['title'] ?? '', 'en')
        ];
    }

    // add topic details
    if ($Settings->featureEnabled('topics') && !empty($result['topics'])) {
        $topics = $osiris->topics->find(
            ['id' => ['$in' => $result['topics']], 'inactive' => ['$ne' => true]],
            ['projection' => ['_id' => 0, 'id' => 1, 'name' => 1, 'name_de' => 1, 'color' => 1]]
        )->toArray();
        $project['topics'] = $topics;
    }


    if ($Settings->featureEnabled('news', true)) {
        $filter = [
            'date' => ['$lte' => date('Y-m-d')],
            'projects' => $id
        ];
        $news = Portfolio::newsListing($osiris->news->find(
            $Settings->getNewsPortfolioFilter($filter),
            ['sort' => ['date' => -1], 'projection' => Portfolio::newsProjection()]
        ), $Settings->getNewsOutlets());
        $project['news'] = $news;
    }

    require_once BASEPATH . '/php/ProjectForms.php';
    $fields = ProjectForms::fields($project_type, 'project', $Project->FIELDS);
    $project = portfolio_form_output($project, $fields, 'projects', DB::doc2Arr($result), $Project);
    echo rest($project);
});

Route::get('/portfolio/person/([^/]*)', function ($id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET');
    header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization');
    header('Content-Type: application/json');
    include(BASEPATH . '/php/Project.php');
    $Project = new Project;

    $mongo_id = DB::to_ObjectID($id);
    $person = $osiris->persons->findOne(
        ['is_functional' => ['$ne' => true], '_id' => $mongo_id]
    );
    if (empty($person)) {
        echo rest('Person not found', 0, 404);
        die;
    }
    if ($person['hide'] ?? false) {
        echo rest('Person not found', 0, 404);
        die;
    }
    $person = apiLocalizedFields(DB::doc2Arr($person), ['research_profile', 'biography', 'education']);
    $result = [
        'displayname' => $person['displayname'],
        'last' => $person['last'],
        'first' => $person['first'],
        'academic_title' => $person['academic_title'],
        'position' => apiLocalized($person['position'] ?? ''),
        'depts' => [],
        'cv' => $person['cv'] ?? [],
        'contact' => [],
        'biography' => $person['biography'] ?? null,
        'education' => $person['education'] ?? null,
        'research_profile' => $person['research_profile'] ?? null,
    ];

    if (!($person['is_active'] ?? true)) {
        $result['inactive'] = true;
    }

    if ($person['public_email'] ?? true) {
        $result['contact']['mail'] = $person['mail'];
    }
    if ($person['public_phone'] ?? true) {
        $result['contact']['phone'] = $person['telephone'];
    }
    foreach (
        [
            'mail_alternative',
            'mail_alternative_comment',
            'orcid',
            'google_scholar',
            // 'twitter',
            // 'linkedin',
            // 'researchgate',
            // 'matrix',
            // 'webpage'
        ] as $key
    ) {
        if (isset($person[$key]) && !empty($person[$key])) {
            $result['contact'][$key] = $person[$key];
        }
    }
    if (isset($person['socials']) && !empty($person['socials'])) {
        foreach ($person['socials'] as $key => $value) {
            if (empty($value)) continue;
            $result['contact'][$key] = $value;
        }
    }


    if (!empty($person['research'])) {
        $result['research'] = apiLocalizedList($person['research']);
    }

    $user = $person['username'];
    $url = $Settings->getRequestScheme() . '://' . $_SERVER['HTTP_HOST'] . ROOTPATH;
    $result['img'] = $url . "/img/no-photo.png";
    $result['show_image'] = false;
    if ($person['public_image'] ?? false) {
        $result['show_image'] = true;
        if ($Settings->featureEnabled('db_pictures')) {
            $result['img'] = $url . "/image/$user";
        } elseif (file_exists(BASEPATH . "/img/users/$user.jpg")) {
            $result['img'] = $url . "/img/users/$user.jpg";
        } else {
            $result['show_image'] = false;
        }
    }

    $result['id'] = strval($person['_id']);
    if (!empty($person['current_units'])) {
        $unit_ids = DB::doc2Arr($person['current_units']);
        $hierarchy = $Groups->getPersonHierarchyTree($unit_ids);
        $result['depts'] = $Groups->readableHierarchy($hierarchy);
        foreach ($result['depts'] as &$department) {
            $group = $Groups->getGroup($department['id']);
            $unitType = $Groups->getUnit($group['unit'] ?? null);
            $department['name'] = apiLocalized($group['name'] ?? $department['id']);
            $department['unit'] = apiLocalized($unitType['name'] ?? '');
            unset($department['name_en'], $department['name_de'], $department['unit_en'], $department['unit_de']);
        }
        unset($department);
    }

    $visibility = 'all';
    if ($Settings->featureEnabled('quality-workflow')) {
        $visibility = $Settings->get('portfolio-workflow-visibility', 'all');
    }
    if (isset($person['highlighted']) && !empty($person['highlighted'])) {
        $docs = [];
        foreach ($person['highlighted'] as $h_id) {
            $doc = $DB->getActivity($h_id);
            if (!empty($doc) && !($doc['hide'] ?? false)) {
                if ($visibility == 'only-approved' && ($doc['workflow']['status'] ?? '') != 'verified') {
                    continue;
                } elseif ($visibility == 'approved-or-empty' && isset($doc['workflow']['status']) && $doc['workflow']['status'] != 'verified') {
                    continue;
                }
                $docs[] = [
                    'id' => strval($doc['_id']),
                    'icon' => $doc['rendered']['icon'],
                    'html' => str_replace('**PORTAL**', '', $doc['rendered']['portfolio']),
                    'print' => $doc['rendered']['print'] ?? null,
                ];
            }
        }
        $result['highlighted'] = $docs;
    }

    $defaultFilter = [
        'rendered.users' => $person['username'],
        'hide' => ['$ne' => true]
    ];

    if ($Settings->featureEnabled('quality-workflow')) {
        $visibility = $Settings->get('portfolio-workflow-visibility', 'all');
        if ($visibility == 'only-approved') {
            $defaultFilter['workflow.status'] = 'verified';
        } elseif ($visibility == 'approved-or-empty') {
            $defaultFilter['$or'] = [
                ['workflow' => ['$exists' => false]],
                ['workflow.status' => 'verified'],
                ['workflow.status' => ['$exists' => false]]
            ];
        }
    }


    // public_teaching
    $result['numbers'] = [
        'publications' => $osiris->activities->count(array_merge($defaultFilter, ['type' => 'publication'])),
        'activities' => 0,
        'teaching' => 0,
        'projects' => $osiris->projects->count(['persons.user' => $person['username'], "public" => true,]),
        'infrastructures' => 0
    ];
    if ($person['public_other_activities'] ?? true) {
        $result['numbers']['activities'] = $osiris->activities->count(array_merge($defaultFilter, ['subtype' => ['$in' => $Settings->getActivitiesPortfolio()]]));
    }
    $person['teaching'] = [];
    if ($person['public_teaching'] ?? true) {
        $teaching_filter = array_merge($defaultFilter, ['module_id' => ['$ne' => null]]);
        $result['numbers']['teaching'] = $osiris->activities->count($teaching_filter);

        $teaching = $osiris->activities->aggregate([
            ['$match' => $teaching_filter],
            [
                '$group' => [
                    '_id' => '$module_id',
                    'count' => ['$sum' => 1],
                    // 'doc' => ['$push' => '$$ROOT']
                ]
            ],
            ['$sort' => ['count' => -1]]
        ])->toArray();

        foreach ($teaching as $t) {
            $module = $osiris->teaching->findOne(['_id' => DB::to_ObjectID($t['_id'])]);
            if (empty($module)) continue;
            $result['teaching'][] = [
                'id' => strval($module['_id']),
                'name' => $module['module'],
                'title' => $module['title'],
                'affiliation' => $module['affiliation'],
                'count' => $t['count']
            ];
        }
    }

    if ($result['numbers']['projects'] > 0) {
        $raw = $osiris->projects->find(['persons.user' => $person['username'], "public" => true,])->toArray();
        $projects = ['current' => [], 'past' => []];
        foreach ($raw as $project) {
            $Project->setProject($project);
            $past = $Project->inPast();
            if ($past) $key = 'past';
            else $key = 'current';
            $personRole = null;
            foreach ($project['persons'] as $p) {
                if ($p['user'] == $person['username']) {
                    $personRole = $p['role'];
                    break;
                }
            }
            $projects[$key][] = [
                'id' => strval($project['_id']),
                'name' => localized($project['name'] ?? '', 'en'),
                'title' => localized($project['title'] ?? '', 'en'),
                'funder' => $project['funder'] ?? $project['scholarship'] ?? null,
                'funding_organization' => Organization::formatLinks($osiris, $project['funding_organization'] ?? [], false),
                // 'funding_number' => $project['funding_number'] ,
                'role' => $project['role'],
                'start' => $project['start'],
                'end' => $project['end'],
                'personRole' => $Project->personRoleRaw($personRole),
            ];
        }
        $result['projects'] = $projects;
    }
    $result['infrastructures'] = [];
    if ($Settings->featureEnabled('infrastructures')) {

        include_once(BASEPATH . '/php/Infrastructure.php');
        $Infra = new Infrastructure();

        $result['numbers']['infrastructures'] = $osiris->infrastructures->count([
            'persons.user' => $person['username'],
            'public' => true,
        ]);

        $data = $osiris->infrastructures->find(
            [
                'public' => true,
                'persons.user' => $person['username']
            ],
            [
                'sort' => ['name' => 1],
                'projection' => [
                    'id' => 1,
                    'name' => 1,
                    'persons' => 1,
                ]
            ]
        )->toArray();

        foreach ($data as $infrastructure) {
            $self = [];
            if (isset($infrastructure['persons'])) {
                foreach ($infrastructure['persons'] as $p) {
                    if ($p['user'] == $person['username']) {
                        $self = $p;
                        break;
                    }
                }
            }
            $result['infrastructures'][] = [
                'id' => $infrastructure['id'],
                'name' => apiLocalized($infrastructure['name']),
                'role' => $Infra->getRole($self['role'] ?? null),
                'start' => $self['start'] ?? '',
                'end' => $self['end'] ?? '',
            ];
        }
    }

    // add topic details
    if (isset($person['topics']) && !empty($person['topics'])) {
        $topics = $osiris->topics->find(
            ['id' => ['$in' => $person['topics']], 'inactive' => ['$ne' => true]],
            ['projection' => ['_id' => 0, 'id' => 1, 'name' => 1, 'name_de' => 1, 'color' => 1]]
        )->toArray();
        $result['topics'] = $topics;
    }

    if ($Settings->featureEnabled('portfolio-spectrum')) {
        include_once(BASEPATH . '/php/Spectrum.php');
        $result['spectrum'] = Spectrum::retrieve($osiris, 'person', $person['username']);
    }

    if ($Settings->featureEnabled('news', true)) {
        $filter = [
            'date' => ['$lte' => date('Y-m-d')],
            'persons' => $id
        ];
        $news = Portfolio::newsListing($osiris->news->find(
            $Settings->getNewsPortfolioFilter($filter),
            ['sort' => ['date' => -1], 'projection' => Portfolio::newsProjection()]
        ), $Settings->getNewsOutlets());
        $result['news'] = $news;
    }

    echo rest($result);
});


Route::get('/portfolio/unit/([^/]*)/collaborators-by-country', function ($id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    $filter = ['collaborators' => ['$exists' => 1]];
    // only for portal
    $dept = $id;
    $child_ids = $Groups->getChildren($dept);
    $filter = [
        'units' => ['$in' => $child_ids],
        // "public" => true, // experimental: include also non-public projects in aggregation
        'collaborators' => ['$exists' => 1]
    ];
    $data = $osiris->projects->aggregate([
        ['$match' => $filter],
        ['$project' => ['collaborators' => 1]],
        ['$unwind' => '$collaborators'],
        [
            '$group' => [
                '_id' => '$collaborators.country',
                'count' => ['$sum' => 1],
            ]
        ],
        ['$project' => ['iso2' => '$_id', 'count' => 1, '_id' => 0]],
    ])->toArray();
    $institute = $Settings->get('affiliation_details');
    $data = array_map(function ($d) use ($DB) {
        $country = $DB->getCountry($d['iso2']);
        return [
            'iso' => $d['iso2'],
            'iso3' => $country['iso3'],
            'count' => $d['count'],
            'label' => '<b>' . lang($country['name'], $country['name_de']),
            '</b><br/>Projects: ' . $d['count']
        ];
    }, $data);
    $result = [
        'countries' => $data,
        'institute' => $institute
    ];
    echo rest($result, count($result));
});


Route::get('/portfolio/(unit|project|topic)/([^/]*)/collaborators-map', function ($context, $id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }

    $result = [];
    if ($context == 'project') {

        if (DB::is_ObjectID($id)) {
            $mongo_id = $DB->to_ObjectID($id);
            $filter = ['_id' => $mongo_id];
        } else {
            $filter = ['name.en' => $id];
            $id = strval($project['_id'] ?? '');
        }
        $project = $osiris->projects->findOne($filter);
        if (empty($project)) {
            rest("Project could not be found.", 0, 404);
            exit;
        }

        // add parent project
        if (!empty($project['parent'] ?? null)) {
            $parent = $DB->getProject($project['parent']);
            if (!empty($parent) && isset($parent['collaborators'])) {
                $project['collaborators'] = $parent['collaborators'];
            }
        }

        if (empty($project['collaborators'] ?? [])) {
            rest("Project has no collaborators", 0, 404);
        } else {
            $result = [];
            // order by role
            $collabs = $project['collaborators'];
            // usort($collabs, function ($a, $b) {
            //     return $b['role'] <=> $a['role'];
            // });
            foreach ($collabs as $c) {
                $org = $osiris->organizations->findOne(['_id' => DB::to_ObjectID($c['organization'])]);
                if (empty($org)) continue;
                $result[] = [
                    "_id" => strval($org['_id']),
                    "count" => 1,
                    "data" => [
                        'name' => $org['name'],
                        'type' => $org['type'] ?? null,
                        'location' => $org['location'] ?? null,
                        'country' => $org['country'] ?? null,
                        'ror' => $org['ror'] ?? null,
                        'lat' => $org['lat'] ?? null,
                        'lng' => $org['lng'] ?? null,
                        'role' => $c['role'] ?? null
                    ]
                ];
            }
        }
    } else {
        $filter = ['collaborators' => ['$exists' => 1]];
        // only for portal
        if ($context == 'unit') {
            if ($id == '0') {
                // all units
            } else {
                $child_ids = $Groups->getChildren($id);
                $filter['units'] = ['$in' => $child_ids];
            }
        } elseif ($context == 'topic') {
            $filter['topics'] = $id;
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
    }

    $institute = $Settings->get('affiliation_details');
    $institute['role'] = $project['role'] ?? 'coordinator';
    $institute['current'] = true;
    if (isset($institute['lat']) && isset($institute['lng'])) {
        $result[] = [
            '_id' => $institute['ror'] ?? '',
            'count' => 1,
            'data' => $institute,
            'self' => true,
            // 'color' => 'secondary'
        ];
    }
    // if ($institute['role'] == 'coordinator') 
    // $result = array_reverse($result);
    echo rest($result, count($result));
});



Route::get('/portfolio/collaborators-map', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }

    $result = [];
    $filter = ['collaborators' => ['$exists' => 1]];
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
            '_id' => 0,
            'id' => ['$toString' => '$_id'],
            'count' => 1,
            'public_count' => 1,
            'data.name' => '$org.name',
            'data.type' => '$org.type',
            'data.location' => '$org.location',
            'data.country' => '$org.country',
            'data.ror' => '$org.ror',
            'data.lat' => '$org.lat',
            'data.lng' => '$org.lng',
            // 'data.role' => 'partner'
        ]],
        ['$sort' => ['count' => -1]]

    ])->toArray();

    // add all organizations with is_collaborator = true that are not already in the list
    $collaborators = $osiris->organizations->find(
        ['is_collaborator' => true],
        ['projection' => ['_id' => 0, 'id' => ['$toString' => '$_id'], 'name' => 1, 'type' => 1, 'location' => 1, 'country' => 1, 'ror' => 1, 'lat' => 1, 'lng' => 1]]
    )->toArray();
    $existing_ids = array_column($result, 'id');
    foreach ($collaborators as $c) {
        if (!in_array($c['id'], $existing_ids)) {
            $result[] = [
                'id' => $c['id'],
                'count' => 0,
                'data' => [
                    'name' => $c['name'],
                    'type' => $c['type'] ?? null,
                    'location' => $c['location'] ?? null,
                    'country' => $c['country'] ?? null,
                    'ror' => $c['ror'] ?? null,
                    'lat' => $c['lat'] ?? null,
                    'lng' => $c['lng'] ?? null,
                    'role' => 'partner'
                ]
            ];
        }
    }


    $institute = $Settings->get('affiliation_details');
    $institute['role'] = $project['role'] ?? 'coordinator';
    $institute['current'] = true;
    if (isset($institute['lat']) && isset($institute['lng'])) {
        $result[] = [
            '_id' => $institute['ror'] ?? '',
            'count' => 1,
            'data' => $institute,
            'self' => true,
            // 'color' => 'secondary'
        ];
    }
    echo rest($result, count($result));
});


Route::get('/portfolio/unit/([^/]*)/cooperation', function ($id) {
    // error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }

    // select publications from the past five years where the department is involved
    $filter = [
        'type' => 'publication',
        'hide' => ['$ne' => true],
        'year' => ['$gte' => CURRENTYEAR - 4],
        'units' => $id
    ];

    if ($Settings->featureEnabled('quality-workflow')) {
        $visibility = $Settings->get('portfolio-workflow-visibility', 'all');
        if ($visibility == 'only-approved') {
            $filter['workflow.status'] = 'verified';
        } elseif ($visibility == 'approved-or-empty') {
            $filter['$or'] = [
                ['workflow' => ['$exists' => false]],
                ['workflow.status' => 'verified'],
                ['workflow.status' => ['$exists' => false]]
            ];
        }
    }
    $options = [
        'projection' => [
            'depts' => '$units'
        ]
    ];

    $result = $osiris->activities->find($filter, $options)->toArray();

    // get matrix of shared publications between departments
    function combine($array)
    {
        $result = [];
        $n = count($array);
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $result[] = [$array[$i], $array[$j]];
            }
        }
        return $result;
    }

    $arr = [];
    $labels = [];
    foreach ($result as $doc) {
        $depts = $doc['depts'];
        foreach ($depts as $d) {
            if (empty($d)) continue;
            if (!isset($labels[$d])) {
                $g = $Groups->getGroup($d);
                if (empty($g) || ($g['hide'] ?? false)) continue;
                $labels[$d] = [
                    'id' => $d,
                    'name' => apiLocalized($g['name']),
                    'color' => $g['color'],
                    'count' => 0,
                    'selected' => ($id == $d)
                ];
            }
            $labels[$d]['count']++;
        }
        if (count($depts) == 1) {
            $d = $depts[0];
            if (!isset($arr[$d])) {
                $arr[$d] = [];
            }
            if (!isset($arr[$d][$d])) {
                $arr[$d][$d] = 0;
            }
            $arr[$d][$d]++;
        }
        $combinations = combine($depts);
        foreach ($combinations as $c) {
            if (empty($c[0]) || empty($c[1])) continue;
            // if ($c[0] == $c[1]) continue;
            if (!array_key_exists($c[0], $labels) || !array_key_exists($c[1], $labels)) continue;

            if (!isset($arr[$c[0]])) {
                $arr[$c[0]] = [];
            }
            if (!isset($arr[$c[1]])) {
                $arr[$c[1]] = [];
            }
            if (!isset($arr[$c[0]][$c[1]])) {
                $arr[$c[0]][$c[1]] = 0;
            }
            if (!isset($arr[$c[1]][$c[0]])) {
                $arr[$c[1]][$c[0]] = 0;
            }
            $arr[$c[0]][$c[1]]++;
            $arr[$c[1]][$c[0]]++;
        }
    }
    $matrix = []; // numberical matrix n x m
    foreach ($arr as $key => $val) {
        $row = [];
        foreach ($arr as $k => $v) {
            $row[] = $val[$k] ?? 0;
        }
        $matrix[] = $row;
    }

    echo rest([
        'matrix' => $matrix,
        'labels' => $labels,
        // 'warnings' => $warnings
    ], count($labels));
});





// Route::get('/portfolio/unit/([^/]*)/infrastructures', function ($id) {
//     include(BASEPATH . '/php/init.php');
//     if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
//         echo return_permission_denied();
//         die;
//     }

//     // select publications from the past five years where the department is involved
//     $filter = [
//         'type' => 'publication',
//         'hide' => ['$ne' => true],
//         'year' => ['$gte' => CURRENTYEAR - 4],
//         'units' => $id
//     ];


Route::get('/portfolio/infrastructures', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    include(BASEPATH . '/php/Infrastructure.php');
    $Infra = new Infrastructure();
    require_once BASEPATH . '/php/InfrastructureForms.php';
    $fields = InfrastructureForms::fields($osiris);
    $filter = [
        'public' => true,
    ];
    $options = [
        'sort' => ['name.en' => 1],
        'projection' => [
            'id' => 1,
            '_id' => 0,
            'name' => 1,
            'name_de' => 1,
            'subtitle' => 1,
            'subtitle_de' => 1,
            'description' => 1,
            'description_de' => 1,
            'start_date' => 1,
            'end_date' => 1,
            'topics' => 1,
            'image' => 1,
            'type_id' => '$type'
        ]
    ];

    $result = [];
    $data = $osiris->infrastructures->find(
        $filter,
        $options
    )->toArray();
    foreach ($data as $infrastructure) {
        $infrastructure['logo'] = $Infra->getLogo($infrastructure);
        $result[] = portfolio_form_output(portfolio_localized_fields($infrastructure, ['name', 'subtitle', 'description']), $fields, 'infrastructures');
    }

    echo rest($result);
});

Route::get('/portfolio/infrastructure/([^/]*)', function ($id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    include(BASEPATH . '/php/Infrastructure.php');
    $Infra = new Infrastructure();
    include_once(BASEPATH . '/php/Vocabulary.php');
    $Vocabulary = new Vocabulary();

    $infrastructure = $osiris->infrastructures->findOne(['id' => $id, 'public' => true]);
    if (empty($infrastructure)) {
        echo rest('Infrastructure not found', 0, 404);
        die;
    }
    $document = DB::doc2Arr($infrastructure);
    $infrastructure = array_intersect_key($document, array_flip([
        'id', 'name', 'name_de', 'subtitle', 'subtitle_de', 'description', 'description_de',
        'start_date', 'end_date', 'contact_email', 'link', 'image', 'type', 'infrastructure_type',
        'access', 'collaborative', 'coordinator_institute', 'coordinator_organization', 'collaborators', 'persons'
    ]));
    $infrastructure['logo'] = $Infra->getLogo($infrastructure);
    unset($infrastructure['image']);
    $persons = [];
    if (!empty($infrastructure['persons'])) {
        foreach (DB::doc2Arr($infrastructure['persons']) as $p) {
            $person = $DB->getPerson($p['user']);
            if (empty($person) || !empty($person['is_functional']) || ($person['hide'] ?? false)) continue;
            // check if end date is in the past
            if (isset($p['end']) && strtotime($p['end']) < time()) {
                continue;
            }
            $startyear = isset($p['start']) ? date('Y', strtotime($p['start'])) : null;
            $row = [
                'displayname' => $person['displayname'],
                'academic_title' => $person['academic_title'],
                'position' => apiLocalized($person['position'] ?? ''),
                'depts' => [],
                'since' => $startyear
            ];
            // if ($person['public_image'] ?? false) {
            //     $row['img'] = $Settings->printProfilePicture($person['username'], 'profile-img small mr-20');
            // } else {
            //     $row['img'] = $Settings->printProfilePicture(null, 'profile-img small mr-20');
            // }
            $row['id'] = strval($person['_id']);
            $row['role'] = $Infra->getRole($p['role'] ?? null, $raw = true);
            $units = $Groups->getPersonUnit($person, null, true, false);
            if (!empty($units)) {
                foreach ($units as $u) {
                    $dept = $Groups->getGroup($u[0]);
                    if ($dept['level'] === 1) {
                        $row['depts'][$dept['id']] = apiLocalized($dept['name']);
                    }
                }
            }
            $persons[] = $row;
        }
    }
    $infrastructure['persons'] = $persons;

    $infrastructure['type_id'] = $infrastructure['type'] ?? null;

    $infrastructure['category'] = $Vocabulary->getValue('infrastructure-category', $infrastructure['type'] ?? '-');
    $infrastructure['type'] = $Vocabulary->getValue('infrastructure-type', $infrastructure['infrastructure_type'] ?? '-');
    $infrastructure['access'] = $Vocabulary->getValue('infrastructure-access', $infrastructure['access'] ?? '-');

    // collaborative infrastructures
    if ($infrastructure['collaborative'] ?? false) {
        $coordinator = [];
        $collaborators = [];

        $institute = $Settings->get('affiliation_details');
        if ($infrastructure['coordinator_institute']) {
            $coordinator = [
                'name' => $institute['name'],
                'location' => $institute['location'] ?? null,
                'type' => 'self',
                'ror' => $institute['ror'] ?? null
            ];
        } else {
            $org = $osiris->organizations->findOne(['_id' => DB::to_ObjectID($infrastructure['coordinator_organization'])]);
            $coordinator = [
                'name' => $org['name'],
                'location' => $org['location'] ?? null,
                'ror' => $org['ror'] ?? null,
                'type' => $org['type'] ?? null,
            ];
            $collaborators[] = [
                'name' => $institute['name'],
                'location' => $institute['location'] ?? null,
                'type' => 'self',
                'ror' => $institute['ror'] ?? null
            ];
        }

        if (!empty($infrastructure['collaborators'])) {
            foreach ($infrastructure['collaborators'] as $c) {
                $org = $osiris->organizations->findOne(['_id' => DB::to_ObjectID($c)]);
                if (empty($org)) continue;
                $collaborators[] = [
                    'name' => $org['name'],
                    'location' => $org['location'] ?? null,
                    'ror' => $org['ror'] ?? null,
                    'type' => $org['type'] ?? null,
                ];
            }
        }
        $infrastructure['coordinator'] = $coordinator;
        $infrastructure['collaborators'] = $collaborators;
    }


    $infrastructure['n_activities'] = $osiris->activities->count([
        'infrastructures' => $infrastructure['id'],
        'hide' => ['$ne' => true]
    ]);


    if ($Settings->featureEnabled('news', true)) {
        $filter = [
            'date' => ['$lte' => date('Y-m-d')],
            'infrastructures' => $id
        ];
        $news = Portfolio::newsListing($osiris->news->find(
            $Settings->getNewsPortfolioFilter($filter),
            ['sort' => ['date' => -1], 'projection' => Portfolio::newsProjection()]
        ), $Settings->getNewsOutlets());
        $infrastructure['news'] = $news;
    }


    require_once BASEPATH . '/php/InfrastructureForms.php';
    $fields = InfrastructureForms::fields($osiris);
    $infrastructure = portfolio_form_output(portfolio_localized_fields($infrastructure, ['name', 'subtitle', 'description']), $fields, 'infrastructures', $document);
    echo rest($infrastructure);
});


Route::get('/portfolio/(events|conferences)', function ($type) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    if (!$Settings->featureEnabled('events')) {
        echo rest(['message' => 'Feature not enabled'], 0, 404);
        die;
    }
    $filter = [
        'public' => true,
    ];
    $options = [
        'sort' => ['name' => 1]
    ];
    $data = $osiris->conferences->find(
        $filter,
        $options
    );
    include_once BASEPATH . "/php/Vocabulary.php";
    $Vocabulary = new Vocabulary();

    require_once BASEPATH . '/php/EventForms.php';
    $fields = EventForms::fields($osiris);
    $result = [];
    foreach ($data as $doc) {
        $document = DB::doc2Arr($doc);
        $doc = array_intersect_key($document, array_flip(['title', 'title_full', 'description', 'start', 'end', 'location', 'country', 'url', 'type', 'topics']));
        $doc['id'] = (string) $document['_id'];
        $doc['type'] = $Vocabulary->getValue('event-type', $doc['type'], '-');
        if ($Settings->featureEnabled('topics') && !empty($doc['topics'])) {
            $topics = $osiris->topics->find(
                ['id' => ['$in' => $doc['topics']], 'inactive' => ['$ne' => true]],
                ['projection' => ['_id' => 0, 'id' => 1, 'name' => 1, 'name_de' => 1, 'color' => 1]]
            )->toArray();
            $doc['topics'] = $topics;
        }
        if (isset($doc['country'])) {
            $country = $DB->getCountry($doc['country']);
            $doc['country'] = lang($country['name'], $country['name_de']);
        }
        $doc['activities'] = $osiris->activities->find(
            ['conference_id' => $doc['id'], 'hide' => ['$ne' => true]],
            [
                'sort' => ['year' => -1, 'month' => -1],
                'projection' => [
                    '_id' => 0,
                    'id' => ['$toString' => '$_id'],
                    'icon' => '$rendered.icon',
                    'type' => '$rendered.type',
                    'subtype' => '$rendered.subtype',
                    'html' => '$rendered.portfolio',
                    'title' => '$rendered.title',
                    'subtitle' => '$rendered.subtitle',
                    'print' => '$rendered.print',
                ]
            ]
        )->toArray();
        $result[] = portfolio_form_output($doc, $fields, 'events', $document);
    }

    echo rest($result);
});


Route::get('/portfolio/infrastructure/([^/]*)/activities', function ($id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    $filter = [
        'infrastructures' => $id,
        'hide' => ['$ne' => true]
    ];
    if ($Settings->featureEnabled('quality-workflow')) {
        $visibility = $Settings->get('portfolio-workflow-visibility', 'all');
        if ($visibility == 'only-approved') {
            $filter['workflow.status'] = 'verified';
        } elseif ($visibility == 'approved-or-empty') {
            $filter['$or'] = [
                ['workflow' => ['$exists' => false]],
                ['workflow.status' => 'verified'],
                ['workflow.status' => ['$exists' => false]]
            ];
        }
    }
    $options = [
        'sort' => ['year' => -1, 'month' => -1],
        'projection' => [
            'id' => ['$toString' => '$_id'],
            '_id' => 0,
            'html' => '$rendered.portfolio',
            'print' => '$rendered.print',
            'search' => '$rendered.plain',
            'type' => 1,
            'subtype' => 1,
            'year' => 1,
            'month' => 1,
            'day' => 1,
            ...($Settings->featureEnabled('topics') ? ['topics' => 1] : []),
            'start' => 1,
            'end' => 1,
            'start_date' => 1,
            'end_date' => 1,
            'icon' => '$rendered.icon',
            'affiliated' => 1
        ]
    ];
    $result = $osiris->activities->find(
        $filter,
        $options
    )->toArray();
    echo rest($result);
});


// get all projects
Route::get('/portfolio/projects', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    $filter = [
        'public' => true,
    ];

    $options = [
        'sort' => ['year' => -1, 'month' => -1],
        'projection' => [
            '_id' => 0,
            'id' => ['$toString' => '$_id'],
            'name' => 1,
            'title' => 1,
            'funder' => 1,
            'funding_organization' => 1,
            'funding_number' => 1,
            'role' => 1,
            'start' => 1,
            'end' => 1,
            'start_date' => 1,
            'end_date' => 1,
            'topics' => 1,
            'type' => 1,
            'teaser_en' => 1,
            'teaser_de' => 1,
            'image' => 1
        ]
    ];

    $result = $osiris->projects->find(
        $filter,
        $options
    )->toArray();

    require_once BASEPATH . '/php/Project.php';
    require_once BASEPATH . '/php/ProjectForms.php';
    $Project = new Project();
    $forms = [];
    foreach ($result as &$project) {
        $type = $project['type'] ?? 'third-party';
        $forms[$type] ??= ProjectForms::fields($Project->getProjectType($type), 'project', $Project->FIELDS);
        $project = portfolio_form_output(portfolio_localized_fields($project, ['name', 'title']), $forms[$type], 'projects');
    }
    unset($project);
    echo rest($result);
});

// get all persons
Route::get('/portfolio/persons', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    $filter = [
        'hide' => ['$ne' => true]
    ];

    $filter['is_functional'] = ['$ne' => true];
    $persons = $osiris->persons->find(
        $filter,
        [
            'sort' => ['last' => 1],
            'projection' => [
                '_id' => 0,
                'id' => ['$toString' => '$_id'],
                'displayname' => 1,
                'academic_title' => 1,
                'position' => 1,
                'depts' => 1,
                'is_active' => 1,
            ]
        ]
    )->toArray();

    foreach ($persons as &$person) {
        $person = DB::doc2Arr($person);
        $person['position'] = apiLocalized($person['position'] ?? '');
    }
    unset($person);

    echo rest($persons);
});

// get all persons
Route::get('/portfolio/person-images', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    $filter = [
        'hide' => ['$ne' => true],
        'public_image' => true
    ];

    $filter['is_functional'] = ['$ne' => true];
    $persons = $osiris->persons->find(
        $filter,
        [
            'sort' => ['last' => 1],
            'projection' => [
                'username' => 1,
            ]
        ]
    )->toArray();

    $result = [];
    foreach ($persons as $person) {
        $user = $person['username'];
        if ($Settings->featureEnabled('db_pictures')) {
            $img = $Settings->getRequestScheme() . '://' . $_SERVER['HTTP_HOST'] . ROOTPATH . "/image/$user";
        } else {
            if (!file_exists(BASEPATH . "/img/users/$user.jpg")) {
                continue;
            } else {
                $img = $Settings->getRequestScheme() . '://' . $_SERVER['HTTP_HOST'] . ROOTPATH . "/img/users/$user.jpg";
            }
        }

        $result[] = [
            'id' => strval($person['_id']),
            'path' => $img
        ];
    }

    echo rest($result);
});


// Spectrum
Route::get('/portfolio/person/([^/]*)/spectrum', function ($id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    if (!$Settings->featureEnabled('portfolio-spectrum')) {
        echo rest([], 0);
        die;
    }

    $person = $osiris->persons->findOne(['is_functional' => ['$ne' => true], '_id' => $DB->to_ObjectID($id), 'hide' => ['$ne' => true]]);
    if (empty($person)) {
        echo rest('Person not found', 0, 404);
        die;
    }
    include_once(BASEPATH . '/php/Spectrum.php');
    $spectrum = Spectrum::retrieve($osiris, 'persons', $person['username']);

    echo rest($spectrum);
});


Route::get('/portfolio/(unit|topic)/([^/]*)/spectrum', function ($type, $id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    if (!$Settings->featureEnabled('portfolio-spectrum')) {
        echo rest([], 0);
        die;
    }
    if ($type == 'unit' && $id == '0') {
        // base unit
        $id = $osiris->groups->findOne(['level' => 0], ['projection' => ['id' => 1]])['id'] ?? null;
    }
    if ($type == 'unit') $type = 'groups';
    if ($type == 'topic') $type = 'topics';


    include_once(BASEPATH . '/php/Spectrum.php');
    $spectrum = Spectrum::retrieve($osiris, $type, $id);

    echo rest($spectrum);
});


// get all news
Route::get('/portfolio/news', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    if (!$Settings->featureEnabled('news', true)) {
        echo rest([], 0);
        die;
    }
    $filter = [
        'date' => ['$lte' => date('Y-m-d')]
    ];
    $news = Portfolio::newsListing($osiris->news->find(
        $Settings->getNewsPortfolioFilter($filter),
        ['sort' => ['date' => -1], 'projection' => Portfolio::newsProjection()]
    ), $Settings->getNewsOutlets());

    echo rest($news);
});

Route::get('/portfolio/news/([^/]*)', function ($id) {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    if (!$Settings->featureEnabled('news', true)) {
        echo rest([], 0);
        die;
    }
    $filter = [
        '_id' => $DB->to_ObjectID($id),
    ];
    $news = $osiris->news->findOne(
        $Settings->getNewsPortfolioFilter($filter),
        ['projection' => Portfolio::newsProjection(true)]
    );
    if ($news) $news = Portfolio::newsOutput(DB::doc2Arr($news), $Settings->getNewsOutlets(), true);

    if (empty($news)) {
        echo rest('News not found', 0, 404);
        die;
    }

    $featured = DB::doc2Arr($news['featured'] ?? []);
    $featuredId = $featured['id'] ?? null;
    $featuredType = $featured['type'] ?? null;
    $featuredCard = null;
    if (!empty($featured['type']) && !empty($featured['id'])) {
        $featuredCard = [
            'id' => $featured['id'],
            'type' => $featured['type'],
            'type_label' => '',
            'icon' => 'ph-star',
            'title' => '',
            'subtitle' => '',
            'text' => lang($featured['text'] ?? null, $featured['text_de'] ?? null)
        ];
    } else {
        $featured = null;
    }

    if (!empty($news['activities'])) {
        $activities = [];
        foreach ($news['activities'] as $a) {
            $doc = $osiris->activities->findOne(['_id' => $DB->to_ObjectID($a), 'hide' => ['$ne' => true]], [
                'projection' => [
                    '_id' => 0,
                    'id' => ['$toString' => '$_id'],
                    'icon' => '$rendered.icon',
                    'type' => '$rendered.type',
                    'subtype' => '$rendered.subtype',
                    'html' => '$rendered.portfolio',
                    'title' => '$rendered.title',
                    'subtitle' => '$rendered.subtitle',
                    'print' => '$rendered.print',
                ]
            ]);
            if (empty($doc)) continue;
            if ($featured && $featuredType == 'activity' && $doc['id'] == $featuredId) {
                $featuredCard['type_label'] = t('news.research_activity');
                $featuredCard['icon'] = 'ph-article';
                $featuredCard['title'] = ($doc['title'] ?? '');
                $featuredCard['subtitle'] = ($doc['subtitle'] ?? '');
            } else {
                $activities[] = DB::doc2Arr($doc);
            }
        }
        $news['activities'] = $activities;
    }

    if (!empty($news['persons'])) {
        $persons = [];
        foreach ($news['persons'] as $p) {
            $doc = $osiris->persons->findOne(['is_functional' => ['$ne' => true], '_id' => $DB->to_ObjectID($p), 'hide' => ['$ne' => true]], [
                'projection' => [
                    'id' => ['$toString' => '$_id'],
                    'displayname' => 1,
                    'academic_title' => 1,
                    'position' => 1,
                ]
            ]);
            if (empty($doc)) continue;
            if ($featured && $featuredType == 'person' && $doc['id'] == $featuredId) {
                $featuredCard['type_label'] = t('common.person');
                $featuredCard['icon'] = 'ph-user';
                $featuredCard['title'] = ($doc['displayname'] ?? '');
                $featuredCard['subtitle'] = apiLocalized($doc['position'] ?? '');
            } else {
                $person = DB::doc2Arr($doc);
                $person['position'] = apiLocalized($person['position'] ?? '');
                $persons[] = $person;
            }
        }
        $news['persons'] = $persons;
    }

    if (!empty($news['projects'])) {
        $projects = [];
        foreach ($news['projects'] as $p) {
            $doc = $osiris->projects->findOne(['_id' => $DB->to_ObjectID($p), 'public' => true], [
                'projection' => [
                    'id' => ['$toString' => '$_id'],
                    'name' => 1,
                    'title' => 1,
                    'acronym' => 1,
                    'start_date' => 1,
                    'end_date' => 1,
                    'type' => 1,
                ]
            ]);
            if (empty($doc)) continue;
            if ($featured && $featuredType == 'project' && $doc['id'] == $featuredId) {
                $featuredCard['type_label'] = t('common.project');
                $featuredCard['icon'] = 'ph-briefcase';
                $featuredCard['title'] = (!empty($doc['acronym']) ? $doc['acronym'] . ' – ' : '') . localized($doc['name'] ?? '');
                $featuredCard['subtitle'] = localized($doc['title'] ?? '');
            } else {
                $projects[] = portfolio_localized_fields($doc, ['name', 'title', 'abstract']);
            }
        }
        $news['projects'] = $projects;
    }

    if (!empty($news['infrastructures'])) {
        $infrastructures = [];
        foreach ($news['infrastructures'] as $i) {
            $doc = $osiris->infrastructures->findOne(['id' => $i, 'public' => true], [
                'projection' => [
                    'id' => ['$toString' => '$_id'],
                    'name' => 1,
                    'subtitle' => 1,
                    'type' => 1,
                ]
            ]);
            if (empty($doc)) continue;
            if ($featured && $featuredType == 'infrastructure' && $doc['id'] == $featuredId) {
                $featuredCard['type_label'] = $Settings->infrastructureLabel();
                $featuredCard['icon'] = 'ph-microscope';
                $featuredCard['title'] = (apiLocalized($doc['name'] ?? ''));
                $featuredCard['subtitle'] = (apiLocalized($doc['subtitle'] ?? ''));
            } else {
                $infrastructures[] = portfolio_localized_fields($doc, ['name', 'subtitle']);
            }
        }
        $news['infrastructures'] = $infrastructures;
    }

    if (!empty($news['events'])) {
        $events = [];
        foreach ($news['events'] as $e) {
            $doc = $osiris->conferences->findOne(['_id' => $DB->to_ObjectID($e), 'public' => true], [
                'projection' => [
                    'id' => ['$toString' => '$_id'],
                    'title' => 1,
                    'title_full' => 1,
                    'start' => 1,
                    'end' => 1,
                    'location' => 1,
                    'country' => 1,
                ]
            ]);
            if (empty($doc)) continue;
            if ($featured && $featuredType == 'event' && $doc['id'] == $featuredId) {
                $featuredCard['type_label'] = t('common.event');
                $featuredCard['icon'] = 'ph-calendar-blank';
                $featuredCard['title'] = ($doc['title'] ?? '');
                $eventDetails = [];
                if (!empty($doc['start'])) $eventDetails[] = date('d.m.Y', strtotime($doc['start']));
                if (!empty($doc['location'])) $eventDetails[] = $doc['location'];
                $featuredCard['subtitle'] = implode(' · ', $eventDetails);
            } else {
                $events[] = DB::doc2Arr($doc);
            }
        }
        $news['events'] = $events;
    }

    if (!empty($featuredCard['title'])) {
        $news['featured'] = $featuredCard;
    } else {
        $news['featured'] = null;
    }

    echo rest($news);
});


Route::get('/portfolio/search-index', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }

    $buildSearchText = function (...$values) {
        $values = array_filter($values, function ($value) {
            return is_string($value) && trim($value) !== '';
        });
        $text = html_entity_decode(strip_tags(implode(' ', $values)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(mb_strtolower(preg_replace('/\s+/u', ' ', $text)));
    };

    $topics = [];
    $data = $osiris->topics->find(
        ['hide' => ['$ne' => true]],
        [
            'projection' => [
                '_id' => 0,
                'id' => ['$toString' => '$_id'],
                'name' => 1,
                'name_de' => 1,
                'subtitle' => 1,
                'subtitle_de' => 1
            ]
        ]
    );
    foreach ($data as $topic) {
        $topic = DB::doc2Arr($topic);
        $topic['search'] = $buildSearchText(
            $topic['name'] ?? null,
            $topic['name_de'] ?? null,
            $topic['subtitle'] ?? null,
            $topic['subtitle_de'] ?? null
        );
        $topics[] = $topic;
    }

    $activityFilter = ['hide' => ['$ne' => true], 'type' => 'publication', 'affiliated' => true];
    if ($Settings->featureEnabled('quality-workflow')) {
        $visibility = $Settings->get('portfolio-workflow-visibility', 'all');
        if ($visibility === 'only-approved') {
            $activityFilter['workflow.status'] = 'verified';
        } elseif ($visibility === 'approved-or-empty') {
            $activityFilter['$or'] = [
                ['workflow' => ['$exists' => false]],
                ['workflow.status' => 'verified'],
                ['workflow.status' => ['$exists' => false]]
            ];
        }
    }

    $activities = $osiris->activities->find(
        $activityFilter,
        [
            'projection' => [
                '_id' => 0,
                'id' => ['$toString' => '$_id'],
                'search' => '$rendered.plain',
                'type' => 1,
                'subtype' => 1,
                'year' => 1,
                'month' => 1,
                'day' => 1,
                ...($Settings->featureEnabled('topics') ? ['topics' => 1] : []),
                'start' => 1,
                'end' => 1,
                'start_date' => 1,
                'end_date' => 1,
            ]
        ]
    )->toArray();

    $projects = [];
    if ($Settings->featureEnabled('projects')) {
        $data = $osiris->projects->find(
            ['public' => true],
            [
                'projection' => [
                    '_id' => 0,
                    'id' => ['$toString' => '$_id'],
                    'acronym' => 1,
                    'name' => 1,
                    'name_de' => 1,
                    'title' => 1,
                    'title_de' => 1
                ]
            ]
        );
        foreach ($data as $project) {
            $project = DB::doc2Arr($project);
            foreach (['name', 'title'] as $field) {
                $project[$field . '_de'] = localized($project[$field] ?? '', 'de');
                $project[$field] = localized($project[$field] ?? '', 'en');
            }
            $project['search'] = $buildSearchText(
                $project['acronym'] ?? null,
                $project['name'] ?? null,
                $project['name_de'] ?? null,
                $project['title'] ?? null,
                $project['title_de'] ?? null
            );
            $projects[] = $project;
        }
    }

    $persons = [];
    $data = $osiris->persons->find(
        ['is_functional' => ['$ne' => true], 'hide' => ['$ne' => true], 'is_active' => ['$ne' => false]],
        [
            'projection' => [
                '_id' => 0,
                'id' => ['$toString' => '$_id'],
                'displayname' => 1,
                'academic_title' => 1,
                'position' => 1,
            ]
        ]
    );
    foreach ($data as $person) {
        $person = DB::doc2Arr($person);
        $person['position'] = apiLocalized($person['position'] ?? '');
        $positionSearch = is_array($person['position'])
            ? implode(' ', $person['position'])
            : $person['position'];
        $person['search'] = $buildSearchText(
            $person['displayname'] ?? null,
            $person['academic_title'] ?? null,
            $positionSearch
        );
        $persons[] = $person;
    }

    $units = [];
    $data = $osiris->groups->find(
        ['hide' => ['$ne' => true]],
        [
            'projection' => [
                '_id' => 0,
                'id' => 1,
                'name' => 1,
                'name_de' => 1,
                'unit' => 1,
                'level' => 1
            ]
        ]
    );
    foreach ($data as $unit) {
        $unit = DB::doc2Arr($unit);
        $searchNames = $unit['name'] instanceof Traversable
            ? iterator_to_array($unit['name'])
            : $unit['name'];
        $unit = portfolio_localized_fields($unit, ['name']);
        $unit['search'] = $buildSearchText(
            $unit['id'] ?? null,
            is_array($searchNames) ? implode(' ', $searchNames) : $searchNames
        );
        $units[] = $unit;
    }

    $infrastructures = [];
    if ($Settings->featureEnabled('infrastructures')) {
        $data = $osiris->infrastructures->find(
            ['public' => true],
            [
                'projection' => [
                    '_id' => 0,
                    'id' => 1,
                    'name' => 1,
                    'name_de' => 1,
                    'subtitle' => 1,
                    'subtitle_de' => 1
                ]
            ]
        );
        foreach ($data as $infrastructure) {
            $infrastructure = DB::doc2Arr($infrastructure);
            $infrastructure['search'] = $buildSearchText(
                implode(' ', DB::doc2Arr($infrastructure['name'] ?? [])),
                $infrastructure['name_de'] ?? null,
                implode(' ', DB::doc2Arr($infrastructure['subtitle'] ?? [])),
                $infrastructure['subtitle_de'] ?? null
            );
            $infrastructures[] = portfolio_localized_fields($infrastructure, ['name', 'subtitle']);
        }
    }


    $spectrum = [];
    if ($Settings->featureEnabled('portfolio-spectrum')) {
        // spectrum 
        $baseMatch = [
            'openalex.topics' => ['$exists' => true, '$ne' => []],
            'affiliated' => true
        ];
        $data = $osiris->activities->aggregate([
            ['$match' => $baseMatch],
            ['$project' => ['openalex.topics' => 1]],
            ['$unwind' => '$openalex.topics'],
            ['$match' => ['openalex.topics.id' => ['$exists' => true, '$ne' => null]]],
            ['$group' => [
                '_id' => '$openalex.topics.id',
                'count' => ['$sum' => 1],
                'name' => ['$first' => '$openalex.topics.name'],
                'path' => ['$first' => '$openalex.topics.path']
            ]],
            ['$sort' => ['count' => -1, '_id' => 1]],
            ['$project' => [
                '_id' => 0,
                'id' => '$_id',
                'count' => 1,
                'name' => 1,
                'path' => 1
            ]]
        ])->toArray();

        foreach ($data as $row) {
            $row = DB::doc2Arr($row);
            $row['search'] = $buildSearchText($row['path'] ?? null, $row['name'] ?? null);
            $spectrum[] = $row;
        }
    }

    echo rest([
        'publications' => $activities,
        'projects' => $projects,
        'persons' => $persons,
        'units' => $units,
        'infrastructures' => $infrastructures,
        'topics' => $topics,
        'spectrum' => $spectrum
        // 'news' => $news
    ]);
});


Route::get('/portfolio/spectrum', function () {
    error_reporting(E_ERROR | E_PARSE);
    include(BASEPATH . '/php/init.php');
    if (!portfolio_apikey_check($_GET['apikey'] ?? null)) {
        echo return_permission_denied();
        die;
    }
    if (!$Settings->featureEnabled('portfolio-spectrum')) {
        echo rest([], 0);
        die;
    }

    $catalogPath = BASEPATH . '/data/openalex-topics.json';
    if (!file_exists($catalogPath)) {
        echo return_rest('OpenAlex topics data not found', 0, 404);
        die;
    }

    $catalog = json_decode(file_get_contents($catalogPath), true);
    $catalogById = array_column($catalog['topics'] ?? [], null, 'id');
    $relatedLimit = 10;
    $baseMatch = [
        'openalex.topics' => ['$exists' => true, '$ne' => []],
        'affiliated' => true
    ];

    // Aggregate the topic summaries that determine which static pages exist.
    $summaryRows = $osiris->activities->aggregate([
        ['$match' => $baseMatch],
        ['$project' => ['openalex.topics' => 1]],
        ['$unwind' => '$openalex.topics'],
        ['$match' => ['openalex.topics.id' => ['$exists' => true, '$ne' => null]]],
        ['$group' => [
            '_id' => '$openalex.topics.id',
            'count' => ['$sum' => 1],
            'name' => ['$first' => '$openalex.topics.name'],
            'path' => ['$first' => '$openalex.topics.path'],
            'domain_id' => ['$first' => '$openalex.topics.domain_id'],
            'domain' => ['$first' => '$openalex.topics.domain'],
            'field_id' => ['$first' => '$openalex.topics.field_id'],
            'field' => ['$first' => '$openalex.topics.field'],
            'subfield_id' => ['$first' => '$openalex.topics.subfield_id'],
            'subfield' => ['$first' => '$openalex.topics.subfield']
        ]],
        ['$sort' => ['count' => -1, '_id' => 1]]
    ])->toArray();

    $instituteTotal = $osiris->activities->count($baseMatch);
    $topicsById = [];
    foreach ($summaryRows as $row) {
        $row = DB::doc2Arr($row);
        $id = $row['_id'] ?? null;
        if (!$id) continue;

        $topicsById[$id] = [
            'id' => $id,
            'openalex_url' => 'https://openalex.org/' . $id,
            'name' => $row['name'] ?? ($catalogById[$id]['display_name'] ?? null),
            'description' => $catalogById[$id]['description'] ?? null,
            'keywords' => array_values($catalogById[$id]['keywords'] ?? []),
            'path' => $row['path'] ?? null,
            'domain_id' => $row['domain_id'] ?? null,
            'domain' => $row['domain'] ?? null,
            'field_id' => $row['field_id'] ?? null,
            'field' => $row['field'] ?? null,
            'subfield_id' => $row['subfield_id'] ?? null,
            'subfield' => $row['subfield'] ?? null,
            'count' => intval($row['count'] ?? 0),
            'share' => $instituteTotal > 0
                ? round(intval($row['count'] ?? 0) / $instituteTotal, 6)
                : 0,
            'timeline' => [],
            'units' => [],
            'researchers' => []
        ];
    }

    if (empty($topicsById)) {
        echo rest([]);
        die;
    }

    // Add compact yearly publication/activity counts for each topic.
    $timelineRows = $osiris->activities->aggregate([
        ['$match' => $baseMatch + ['year' => ['$ne' => null]]],
        ['$project' => ['openalex.topics.id' => 1, 'year' => 1]],
        ['$unwind' => '$openalex.topics'],
        ['$match' => ['openalex.topics.id' => ['$exists' => true, '$ne' => null]]],
        ['$group' => [
            '_id' => [
                'topic' => '$openalex.topics.id',
                'year' => '$year'
            ],
            'count' => ['$sum' => 1]
        ]],
        ['$sort' => ['_id.topic' => 1, '_id.year' => 1]]
    ])->toArray();
    foreach ($timelineRows as $row) {
        $row = DB::doc2Arr($row);
        $topicId = $row['_id']['topic'] ?? null;
        $year = intval($row['_id']['year'] ?? 0);
        if (!$topicId || !$year || !isset($topicsById[$topicId])) continue;
        $topicsById[$topicId]['timeline'][] = [
            'year' => $year,
            'count' => intval($row['count'] ?? 0)
        ];
    }

    // Resolve only units that can be linked from Portfolio.
    $unitMeta = [];
    $baseUnit = $osiris->groups->findOne(
        ['level' => 0],
        ['projection' => ['_id' => 0, 'id' => 1]]
    );
    $baseUnitId = $baseUnit['id'] ?? null;
    $units = $osiris->groups->find(
        ['hide' => ['$ne' => true]],
        ['projection' => ['_id' => 0, 'id' => 1, 'name' => 1, 'name_de' => 1]]
    );
    foreach ($units as $unit) {
        $unit = portfolio_localized_fields($unit, ['name']);
        if (empty($unit['id']) || $unit['id'] === $baseUnitId) continue;
        $unitMeta[$unit['id']] = $unit;
    }

    $unitRows = $osiris->activities->aggregate([
        ['$match' => $baseMatch + ['units' => ['$exists' => true, '$ne' => []]]],
        ['$project' => ['openalex.topics.id' => 1, 'units' => 1]],
        ['$unwind' => '$openalex.topics'],
        ['$unwind' => '$units'],
        ['$match' => ['openalex.topics.id' => ['$exists' => true, '$ne' => null]]],
        ['$group' => [
            '_id' => [
                'topic' => '$openalex.topics.id',
                'unit' => '$units'
            ],
            'count' => ['$sum' => 1]
        ]],
        ['$sort' => ['_id.topic' => 1, 'count' => -1, '_id.unit' => 1]]
    ])->toArray();
    foreach ($unitRows as $row) {
        $row = DB::doc2Arr($row);
        $topicId = $row['_id']['topic'] ?? null;
        $unitId = $row['_id']['unit'] ?? null;
        if (
            !$topicId || !$unitId ||
            !isset($topicsById[$topicId], $unitMeta[$unitId]) ||
            count($topicsById[$topicId]['units']) >= $relatedLimit
        ) continue;

        $topicsById[$topicId]['units'][] = [
            'id' => $unitId,
            'name' => $unitMeta[$unitId]['name'] ?? $unitId,
            'count' => intval($row['count'] ?? 0)
        ];
    }

    // Resolve active, visible researchers while retaining hidden activities in counts.
    $personMeta = [];
    $persons = $osiris->persons->find(
        [
            'is_functional' => ['$ne' => true],
            'is_active' => ['$ne' => false],
            'hide' => ['$ne' => true]
        ],
        [
            'projection' => [
                '_id' => 0,
                'id' => ['$toString' => '$_id'],
                'username' => 1,
                'displayname' => 1,
                'academic_title' => 1,
                'position' => 1,
            ]
        ]
    );
    foreach ($persons as $person) {
        $person = DB::doc2Arr($person);
        if (empty($person['username'])) continue;
        $personMeta[$person['username']] = $person;
    }

    $researcherRows = $osiris->activities->aggregate([
        ['$match' => $baseMatch + ['rendered.users' => ['$exists' => true, '$ne' => []]]],
        ['$project' => ['openalex.topics.id' => 1, 'rendered.users' => 1]],
        ['$unwind' => '$openalex.topics'],
        ['$unwind' => '$rendered.users'],
        ['$match' => ['openalex.topics.id' => ['$exists' => true, '$ne' => null]]],
        ['$group' => [
            '_id' => [
                'topic' => '$openalex.topics.id',
                'username' => '$rendered.users'
            ],
            'count' => ['$sum' => 1]
        ]],
        ['$sort' => ['_id.topic' => 1, 'count' => -1, '_id.username' => 1]]
    ])->toArray();
    foreach ($researcherRows as $row) {
        $row = DB::doc2Arr($row);
        $topicId = $row['_id']['topic'] ?? null;
        $username = $row['_id']['username'] ?? null;
        if (
            !$topicId || !$username ||
            !isset($topicsById[$topicId], $personMeta[$username]) ||
            count($topicsById[$topicId]['researchers']) >= $relatedLimit
        ) continue;

        $person = $personMeta[$username];
        $topicsById[$topicId]['researchers'][] = [
            'id' => $person['id'] ?? null,
            'displayname' => $person['displayname'] ?? $username,
            'academic_title' => $person['academic_title'] ?? null,
            'position' => apiLocalized($person['position'] ?? ''),
            'count' => intval($row['count'] ?? 0)
        ];
    }

    // add all publications with a score more than 0.8 from the last 5 years to the topics
    $recentYear = intval(date('Y')) - 5;
    $activityRows = $osiris->activities->aggregate([
        ['$match' => $baseMatch + ['year' => ['$gte' => $recentYear]]],
        ['$project' => ['openalex.topics' => 1, 'year' => 1, 'score' => 1, 'id' => ['$toString' => '$_id'], 'html' => '$rendered.portfolio', 'icon' => '$rendered.icon', 'type' => '$rendered.type', 'subtype' => '$rendered.subtype']],
        ['$unwind' => '$openalex.topics'],
        ['$match' => ['openalex.topics.id' => ['$exists' => true, '$ne' => null], 'openalex.topics.score' => ['$gte' => 0.8]]],
        ['$group' => [
            '_id' => [
                'topic' => '$openalex.topics.id',
                'activity' => '$id'
            ],
            'year' => ['$first' => '$year'],
            'score' => ['$first' => '$openalex.topics.score'],
            'icon' => ['$first' => '$icon'],
            'type' => ['$first' => '$type'],
            'subtype' => ['$first' => '$subtype'],
            'html' => ['$first' => '$html']
        ]],
        ['$sort' => ['_id.topic' => 1, 'year' => -1, '_id.activity' => 1]]
    ])->toArray();
    foreach ($activityRows as $row) {
        $row = DB::doc2Arr($row);
        $topicId = $row['_id']['topic'] ?? null;
        $activityId = $row['_id']['activity'] ?? null;
        if (
            !$topicId || !$activityId ||
            !isset($topicsById[$topicId]) ||
            count($topicsById[$topicId]['activities'] ?? []) >= $relatedLimit
        ) continue;

        if (!isset($topicsById[$topicId]['activities'])) {
            $topicsById[$topicId]['activities'] = [];
        }
        $topicsById[$topicId]['activities'][] = [
            'id' => $activityId,
            'year' => $row['year'] ?? null,
            'score' => $row['score'] ?? null,
            'html' => $row['html'] ?? null,
            'icon' => $row['icon'] ?? null,
            'type' => $row['type'] ?? null,
            'subtype' => $row['subtype'] ?? null
        ];
    }

    echo rest(array_values($topicsById));
});
