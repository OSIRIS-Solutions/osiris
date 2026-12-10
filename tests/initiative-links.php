<?php
// Run: php tests/initiative-links.php. No live database required.
ob_start();
require __DIR__ . '/initiatives.php';
$baselineOutput = ob_get_clean();
ob_start();
$baselineChecks = $checks;
$Settings->enabled = true;
$first = new MongoDB\BSON\ObjectId('123456789012345678901234');
$second = new MongoDB\BSON\ObjectId();
$osiris->initiatives->documents = [];
$osiris->initiatives->insertOne(['_id' => $first, 'name' => ['en' => 'Climate & Water', 'de' => 'Klima'], 'title' => ['en' => '<b>Title</b> "quoted"', 'de' => 'Titel']]);
$osiris->initiatives->insertOne(['_id' => $second, 'name' => 'Archived initiative', 'inactive' => true]);
foreach (['activities', 'projects', 'proposals', 'events'] as $entity) {
    $config = new FormBuilder('Test', '', entity: $entity);
    check(isset($config->modules['initiatives']), "Initiative links are available for $entity.");
    $saved = validateValues(['initiatives' => [(string) $first, (string) $second, (string) $first, 'bad', ['nested']]], $DB, entity:$entity);
    check(array_map('strval', $saved['initiatives']) === [(string) $first, (string) $second], 'Valid references survive normalization without numeric conversion or duplicates.');
    check(is_string($saved['initiatives'][0]), 'References are stored as strings.');
}
check(validateValues(['initiatives' => true], $DB)['initiatives'] === true, 'Feature switches are not interpreted as association fields.');
check(validateValues(['initiatives' => ''], $DB)['initiatives'] === [], 'Clearing the selection saves an empty array.');
Initiatives::validateActivitySelection(['year' => 2026, 'initiatives' => [(string) $first]], [], $osiris, $Settings);
check(true, 'Activity period validation resolves string links through the primary ObjectId.');
aborts(fn() => Initiatives::validateActivitySelection(['year' => 2026, 'initiatives' => [(string) $second]], [], $osiris, $Settings), 403);
check(count(Initiatives::normalizeLinks(new ArrayIterator([(string) $first]))) === 1, 'Stored BSON arrays are accepted.');
$jsonLinks = json_decode(json_encode([(string) $first, (string) $second]), true);
check(array_map('strval', Initiatives::normalizeLinks($jsonLinks)) === [(string) $first, (string) $second], 'JSON round trips preserve string references.');
check(Initiatives::normalizeLinks([['$oid' => 'bad'], ['$oid' => ['nested']], ['unexpected' => (string) $first]]) === [], 'Malformed Extended JSON references are ignored.');
$renderer = new Modules(['initiatives' => [(string) $first, (string) $second]]);
ob_start(); $renderer->print_module('initiatives', true, ['help' => 'Selection help']); $html = ob_get_clean();
$dom = new DOMDocument(); @$dom->loadHTML($html); $xpath = new DOMXPath($dom);
check($xpath->query('//input[@type="checkbox" and @name="values[initiatives][]" and @checked]')->length === 2, 'Existing associations, including archived ones, remain selected.');
check($xpath->query('//input[@type="hidden" and @name="values[initiatives]"]')->length === 1, 'The form submits an empty-selection sentinel.');
check($xpath->query('//label[@data-title=\'Title "quoted"\']')->length === 1, 'The chooser tooltip uses the plain localized title.');
check(str_contains($html, 'Climate &amp; Water') && str_contains($html, 'Archived') && str_contains($html, 'Selection help'), 'The chooser escapes names, marks archived initiatives and renders help.');
check(strpos($html, 'Climate &amp; Water') < strpos($html, 'Archived initiative'), 'Active initiatives are listed first.');
check(str_contains($html, 'data-required="true"'), 'Required group validation is enabled.');
if (isset($argv[1])) file_put_contents($argv[1] . '/initiative-module.html', $html);
$format = new Document(false, 'web');
$format->doc = ['initiatives' => [(string) $first, (string) $second]];
$rendered = $format->get_field('initiatives');
$format->doc = json_decode(json_encode($format->doc), true);
check($format->get_field('initiatives') === $rendered, 'Activity detail JSON conversion preserves rendered initiative links and tooltips.');
check(str_contains($rendered, '/initiatives/view/' . $first), 'Rendered names link to initiative details.');
check(str_contains($rendered, 'Climate &amp; Water') && str_contains($rendered, 'title="Title &quot;quoted&quot;"'), 'Document renders the localized escaped name and title tooltip.');
check(substr_count($rendered, ' title=') === 1, 'No tooltip is emitted when the title is absent.');
$format->usecase = 'print';
check($format->get_field('initiatives') === 'Climate &amp; Water, Archived initiative', 'Print rendering uses plain names without internal links.');
$format->usecase = 'word';
check($format->get_field('initiatives') === 'Climate &amp; Water, Archived initiative', 'Word renders initiatives as plain names without links or badge markup.');
$format->usecase = 'portal';
check($format->get_field('initiatives') === '', 'Initiatives are not exposed by the optional portfolio integration yet.');
$format->usecase = 'web';
$format->doc = ['initiatives' => [new MongoDB\BSON\ObjectId(), 'invalid']];
check($format->get_field('initiatives') === '', 'Missing or malformed references are ignored.');
// Objective links use the same reference schema and an independent selection widget.
$objectiveId = new MongoDB\BSON\ObjectId();
$osiris->objectives->documents = [];
$osiris->objectives->insertOne(['_id' => $objectiveId, 'initiative' => (string) $first, 'code' => '26-01', 'name' => 'Climate & water', 'description' => '<b>Evaluate</b> "results"', 'inactive' => true]);
foreach (['activities', 'projects', 'proposals'] as $entity) {
    $config = new FormBuilder('Test', '', entity: $entity);
    $saved = validateValues(['objectives' => [(string) $objectiveId, (string) $objectiveId, 'bad']], $DB, entity:$entity);
    check(isset($config->modules['objectives']) && count($saved['objectives']) === 1 && is_string($saved['objectives'][0]) && array_map('strval', $saved['initiatives']) === [(string) $first], "Objective links are normalized and their parent initiative is stored for $entity.");
}
check(validateValues(['objectives' => ''], $DB)['objectives'] === [], 'Clearing objectives saves an empty array.');
$cleared = validateValues(['objectives' => ''], $DB, entity:'activities');
check($cleared['objectives'] === [] && $cleared['initiatives'] === [], 'Clearing the last objective also clears implicit initiative links.');
$merged = validateValues(['initiatives' => [(string) $second, (string) $first], 'objectives' => [(string) $objectiveId]], $DB, entity:'projects');
check(array_map('strval', $merged['initiatives']) === [(string) $second, (string) $first], 'Explicit and implicit initiatives form one deduplicated list.');
$otherObjective = new MongoDB\BSON\ObjectId();
$osiris->objectives->insertOne(['_id' => $otherObjective, 'initiative' => (string) $second, 'name' => 'Another objective']);
$switched = validateValues(['objectives' => [(string) $otherObjective]], $DB, entity:'projects');
check(array_map('strval', $switched['initiatives']) === [(string) $second], 'A changed objective selection replaces derived initiatives instead of retaining old parents.');
$both = validateValues(['objectives' => [(string) $objectiveId, (string) $otherObjective]], $DB, entity:'activities');
check(count($both['initiatives']) === 2, 'Objectives from different initiatives contribute all their parents.');
check(!array_key_exists('initiatives', validateValues(['comment' => 'Only a comment'], $DB, entity:'activities')), 'Partial updates without association fields leave stored links untouched.');
$objectiveRenderer = new Modules(['objectives' => [(string) $objectiveId]]);
ob_start(); $objectiveRenderer->print_module('objectives', true, ['help' => 'Objective help']); $html = ob_get_clean();
$dom = new DOMDocument(); @$dom->loadHTML($html); $xpath = new DOMXPath($dom);
check($xpath->query('//input[@name="values[objectives][]" and @checked]')->length === 1 && str_contains($html, 'Archived') && str_contains($html, 'Climate &amp; Water') && str_contains($html, 'Objective help'), 'The objective widget retains archived selections, groups by initiative and renders help.');
check(str_contains($html, 'data-required="true"') && str_contains($html, 'ph-target'), 'The objective widget supports required selection and the target icon.');
$format->doc = json_decode(json_encode(['objectives' => [(string) $objectiveId]]), true);
$rendered = $format->get_field('objectives');
check(str_contains($rendered, '/initiatives/objectives/view/' . $objectiveId) && str_contains($rendered, '26-01: Climate &amp; water') && str_contains($rendered, 'title="Evaluate &quot;results&quot;"'), 'Document renders string references as escaped objective links with identifiers and description tooltips.');
$format->usecase = 'print';
check($format->get_field('objectives') === '26-01: Climate &amp; water', 'Printed objectives use plain names.');
$format->usecase = 'word';
check($format->get_field('objectives') === '26-01: Climate &amp; water', 'Word renders objectives as plain names without links or badge markup.');
$format->usecase = 'portal';
check($format->get_field('objectives') === '', 'Objectives are not exposed through the optional portfolio integration.');
$format->usecase = 'web';
$Settings->enabled = false;
ob_start(); $renderer->print_module('initiatives'); $disabled = ob_get_clean();
check($disabled === '', 'A disabled feature emits no clearing input for existing associations.');
$Settings->enabled = true;
$osiris->initiatives->documents = [];
ob_start(); $renderer->print_module('initiatives', true); $empty = ob_get_clean();
check(str_contains($empty, 'No matching entries.') && str_contains($empty, 'data-selection-empty required'), 'An empty required chooser explains why submission is blocked.');
// Institution overrides reach chooser labels and Form Builder metadata.
$originalLanguage = $language;
$originalTranslations = $Translations;
$osiris->languageOverrides = new MemoryCollection();
$osiris->languageOverrides->insertOne(['language' => 'en', 'key' => 'common.initiatives', 'value' => 'Missions']);
$osiris->languageOverrides->insertOne(['language' => 'en', 'key' => 'initiatives.objectives', 'value' => 'Goals']);
$language = new Language(BASEPATH . '/lang');
$language->useDatabase($osiris);
$Translations = $language;
$renamed = new Modules();
ob_start(); $renamed->print_module('initiatives'); $renamed->print_module('objectives'); $renamedHtml = ob_get_clean();
check($renamed->get_name('initiatives') === 'Missions' && $renamed->get_name('objectives') === 'Goals' && str_contains($renamedHtml, '>Missions</label>') && str_contains($renamedHtml, '>Goals</label>'), 'Module names and chooser labels honor institutional terminology overrides.');
$config = new FormBuilder('Test', '', entity: 'activities');
check($config->modules['initiatives']['label'] === 'Missions' && $config->modules['objectives']['label'] === 'Goals', 'The Form Builder exposes the overridden standard labels.');
$rights = json_decode(file_get_contents(BASEPATH . '/roles.json'), true, 512, JSON_THROW_ON_ERROR);
$initiativeRights = array_values(array_filter($rights, fn($group) => ($group['label'] ?? '') === 'common.initiatives'))[0];
check(t($initiativeRights['label']) === 'Missions' && t($initiativeRights['fields'][2]['label'], ['initiatives' => t('common.initiatives'), 'objectives' => t('initiatives.objectives')]) === 'Assign Missions and Goals outside their period', 'Permission labels reuse the renamed entities instead of hard-coded names.');
// A localized project option must not abort rendering of the following association field.
$projectDocuments = $osiris->projects->documents;
$projectPermissions = $Settings->permissions;
$Settings->permissions[] = 'projects.connect';
$osiris->projects->documents = [];
foreach ([
    ['name' => new MongoDB\Model\BSONDocument(['en' => 'BSON project']), 'title' => new MongoDB\Model\BSONDocument(['en' => 'BSON title'])],
    ['name' => ['en' => 'Array & project'], 'title' => ['en' => 'Array <title>']],
    ['name' => 'Plain project', 'title' => 'Plain title'],
] as $project) $osiris->projects->insertOne($project);
foreach (['initiatives', 'objectives'] as $association) {
    ob_start();
    (new Modules())->render_form([
        ['id' => 'projects', 'type' => 'field'],
        ['id' => $association, 'type' => 'field'],
    ]);
    $projectHtml = ob_get_clean();
    $dom = new DOMDocument(); @$dom->loadHTML($projectHtml); $xpath = new DOMXPath($dom);
    check(str_contains($projectHtml, 'BSON project: BSON title')
        && str_contains($projectHtml, 'Array &amp; project: Array ')
        && str_contains($projectHtml, 'Plain project: Plain title')
        && $xpath->query('//*[@data-module="' . $association . '"]')->length === 1,
        "Project options support BSON language maps, arrays and plain text without dropping the trailing $association module.");
}
$osiris->projects->documents = $projectDocuments;
$Settings->permissions = $projectPermissions;
$language = $originalLanguage;
$Translations = $originalTranslations;
ob_end_clean();
echo $baselineOutput;
echo 'Initiative link tests passed (' . ($checks - $baselineChecks) . " checks).\n";
