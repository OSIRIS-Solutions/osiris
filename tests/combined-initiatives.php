<?php
// Combined selection reuses existing storage and limits only its own initiative picker.
ob_start(); require __DIR__ . '/initiative-links.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
loadIsolated('php/EventForms.php');
loadIsolated('php/DeadlineForms.php');
loadIsolated('php/InfrastructureForms.php');
$Settings->enabled = true;
$Settings->permissions = ['initiatives.view', 'initiatives.edit', 'initiatives.select-outside-period'];
$osiris->initiatives->documents = $osiris->objectives->documents = [];
$parent = new MongoDB\BSON\ObjectId(); $other = new MongoDB\BSON\ObjectId();
$goal = new MongoDB\BSON\ObjectId(); $goal2 = new MongoDB\BSON\ObjectId();
$osiris->initiatives->insertOne(['_id' => $parent, 'name' => 'Climate', 'start_date' => '2026-01-01']);
$osiris->initiatives->insertOne(['_id' => $other, 'name' => 'Water']);
foreach ([$goal, $goal2] as $goalId) $osiris->objectives->insertOne(['_id' => $goalId, 'initiative' => (string) $parent, 'name' => 'Goal', 'start_date' => '2026-01-01']);
foreach (['activities', 'projects', 'proposals', 'events', 'deadlines', 'infrastructures'] as $entity) {
    $builder = new FormBuilder('Test', '', entity: $entity);
    check($builder->modules['initiatives-objectives']['fields'] === ['initiatives', 'objectives'], "Combined selection is available to $entity with established storage keys.");
}
$render = function (array $values = [], bool $required = false) {
    ob_start(); (new Modules($values))->print_module('initiatives-objectives', $required); return ob_get_clean();
};
$html = $render(['initiatives' => [(string) $parent], 'objectives' => [(string) $goal]], true);
$dom = new DOMDocument(); @$dom->loadHTML($html); $xpath = new DOMXPath($dom);
check($xpath->query('//input[@type="radio" and @name="values[initiatives][]"]')->length === 2
    && $xpath->query('//input[@type="radio" and @checked]')->length === 1
    && $xpath->query('//input[@type="checkbox" and @name="values[objectives][]" and @checked]')->length === 1,
    'Editing prefills one initiative and preserves the selected objectives.');
check($xpath->query('//*[@data-combined-selector and @data-required="true"]')->length === 1
    && $xpath->query('//input[@type="checkbox" and @required]')->length === 0
    && $xpath->query('//*[@data-objective-toggle or @data-objective-panel]')->length === 0
    && $xpath->query('//div[@class="module"]')->length === 1,
    'Initiatives and optional objective chips share one box without a dropdown.');
check($xpath->query('//*[@data-objective-group and @data-initiative-id="' . $parent . '"]')->length === 1,
    'Objective groups carry their parent ID for client-side filtering.');
$ambiguous = $render(['initiatives' => [(string) $parent, (string) $other]]);
check(str_contains($ambiguous, 'data-ambiguous="true"') && !str_contains($ambiguous, ' checked'), 'Existing multiple initiatives require an explicit choice instead of silently picking the last radio.');
foreach (['initiatives', 'objectives'] as $conflict) {
    check(FormBuilder::validateFields([['id' => 'initiatives-objectives', 'type' => 'field'], ['id' => $conflict, 'type' => 'field']]) !== [], 'Separate selectors cannot be combined with the new field.');
}
check(FormBuilder::validateFields([['id' => 'initiatives', 'type' => 'field'], ['id' => 'objectives', 'type' => 'field']]) !== [], 'Separate initiative and objective fields cannot be used together.');
foreach (['initiatives', 'objectives', 'initiatives-objectives'] as $module) {
    FormBuilder::validateFields([['id' => $module, 'type' => 'field']]);
    check(true, "The $module field is valid on its own.");
}
$values = validateValues(['initiatives' => [(string) $parent], 'objectives' => [(string) $goal, (string) $goal2]], $DB, entity:'activities');
check($values['initiatives'] === [(string) $parent] && count($values['objectives']) === 2, 'Multiple objectives of one initiative retain one deduplicated parent.');
$cleared = validateValues(['initiatives' => '', 'objectives' => ''], $DB, entity:'activities');
check($cleared['initiatives'] === [] && $cleared['objectives'] === [], 'Clearing the optional selection removes both relationships.');
$format = new Document(false, 'web'); $format->doc = $values;
check(str_contains($format->get_field('initiatives-objectives'), 'Climate') && str_contains($format->get_field('initiatives-objectives'), 'Goal'), 'Combined metadata renders both initiative and objective links.');
$output = $format->get_field('initiatives-objectives');
$dom = new DOMDocument(); @$dom->loadHTML($output); $xpath = new DOMXPath($dom);
check($xpath->query('//div[@class="initiative-relation-heading"]/a')->length === 1
    && $xpath->query('//ul[@class="initiative-relation-objectives"]/li/a')->length === 2,
    'Combined output places optional objectives beneath their initiative as separate links.');
$print = new Document(false, 'print'); $print->doc = $values;
check($print->get_field('initiatives-objectives') === 'Climate; Goal, Goal', 'Print output retains the compact plain-text format.');
$format->doc = [];
check($format->get_field('initiatives-objectives') === '', 'An empty combined field renders no widget.');
$combinedField = ['id' => 'initiatives-objectives', 'type' => 'field', 'props' => ['required' => true]];
foreach (['event' => EventForms::class, 'deadline' => DeadlineForms::class, 'infrastructure' => InfrastructureForms::class] as $kind => $class) {
    $defaults = $class::fields($osiris);
    $osiris->adminGeneral->insertOne(['id' => $kind . '-fields', 'fields' => [...$defaults, $combinedField]]);
    $input = match ($kind) {
        'event' => ['title' => 'Event', 'type' => (new Vocabulary())->getValues('event-type')[0]['id'], 'start' => '2026-01-01', 'location' => 'Ankh'],
        'deadline' => ['title' => 'Deadline', 'type' => (new Vocabulary())->getValues('deadline-type')[0]['id'], 'date' => '2026-01-01'],
        'infrastructure' => ['id' => 'TEST', 'name' => ['en' => 'Lab'], 'start_date' => '2026-01-01'],
    };
    if ($kind === 'infrastructure') {
        foreach (['type' => 'infrastructure-category', 'infrastructure_type' => 'infrastructure-type', 'access' => 'infrastructure-access'] as $key => $vocab) $input[$key] = (new Vocabulary())->getValues($vocab)[0]['id'];
    }
    $input += ['initiatives' => [(string) $parent], 'objectives' => ''];
    $saved = $class::values($input, $osiris, $Settings);
    check($saved['initiatives'] === [(string) $parent] && $saved['objectives'] === [], "A required $kind combined field accepts an initiative without objectives.");
    rejects(fn() => $class::values(array_replace($input, ['initiatives' => '']), $osiris, $Settings), "A required $kind combined field rejects missing initiatives.");
}
ob_end_clean(); echo $baselineOutput; echo 'Combined initiative checks passed (' . ($checks - $baselineChecks) . " checks).\n";
