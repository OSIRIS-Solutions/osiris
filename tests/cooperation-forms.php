<?php

ob_start(); require __DIR__ . '/setup-defaults.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
loadIsolated('php/Cooperations.php');

$config = Cooperations::builder();
$fields = Cooperations::fields($osiris);
check($config->entity === 'cooperations' && $config->errors === [], 'Cooperations have their own builder entity.');
check($config->validateSchema($fields) === [], 'The shipped form contains only available modules and valid system fields.');
check(array_column($fields, 'id') === ['organization', 'cooperation-type', 'date-range-ongoing', 'description'], 'The default form has one organisation, type, open-ended dates and optional description.');
check(!isset($config->modules['organizations'], $config->modules['name'], $config->modules['status']), 'Multiple organisations, manual titles and manual status are not offered.');
check(isset($config->modules['persons'], $config->modules['persons-role'], $config->modules['units'], $config->modules['departments']), 'Existing responsibility widgets are available.');
foreach (array_keys(Cooperations::SYSTEM_FIELDS) as $systemField) {
    $missing = array_values(array_filter($fields, fn($field) => $field['id'] !== $systemField));
    check($config->validateSchema($missing) !== [], 'Cannot remove ' . $systemField);
    $optional = $fields;
    foreach ($optional as &$field) if ($field['id'] === $systemField) $field['props']['required'] = false;
    unset($field);
    check($config->validateSchema($optional) !== [], 'Cannot make ' . $systemField . ' optional.');
}
check($config->validateSchema(array_slice($fields, 0, 3)) === [], 'Description can be removed.');
$storedDatabase = (object) ['adminGeneral' => new MemoryCollection()];
$storedDatabase->adminGeneral->insertOne([
    'id' => 'cooperation-fields',
    'fields' => new MongoDB\Model\BSONArray(array_map(static fn($field) => new MongoDB\Model\BSONDocument([
        'id' => $field['id'], 'type' => $field['type'],
        'props' => new MongoDB\Model\BSONDocument($field['props']),
    ]), setupDefinition('cooperations')['fields'])),
]);
$storedFields = Cooperations::fields($storedDatabase);
check($storedFields === $fields && $config->validateSchema($storedFields) === [], 'MongoDB BSON field definitions and nested properties normalize to a valid form.');
$osiris->adminFields->insertOne(['id' => 'cooperation-note', 'name' => 'Cooperation note', 'format' => 'text']);
$customFields = [...$fields, ['id' => 'cooperation-note', 'type' => 'custom', 'props' => []]];
check(Cooperations::builder()->validateSchema($customFields) === [], 'Existing custom fields can be configured.');

$organization = new MongoDB\BSON\ObjectId();
$osiris->organizations->insertOne(['_id' => $organization, 'name' => 'FIZ Karlsruhe']);
$input = ['organization' => (string) $organization, 'type' => 'cooperation', 'start' => '2026-01-01', 'end' => ''];
$values = Cooperations::coreValues($input, $osiris);
check($values['organization'] === (string) $organization && $values['end'] === null, 'Store an organisation reference and an open end without copying organisation metadata.');
foreach ([['organization' => []], ['organization' => (string) new MongoDB\BSON\ObjectId()], ['type' => 'unknown'], ['start' => ''], ['start' => '2026-02-30'], ['end' => '2025-12-31']] as $invalid) {
    rejects(fn() => Cooperations::coreValues(array_replace($input, $invalid), $osiris), 'Invalid core fields are rejected.');
}
check(Cooperations::status($values, '2025-12-31') === 'future', 'Before the start the cooperation is future.');
check(Cooperations::status($values, '2026-01-01') === 'active', 'The start is inclusive.');
check(Cooperations::status($values, '2099-12-31') === 'active', 'An open end stays active.');
$limited = array_replace($values, ['end' => '2026-12-31']);
check(Cooperations::status($limited, '2026-12-31') === 'active' && Cooperations::status($limited, '2027-01-01') === 'expired', 'The end is inclusive and status is derived per reference date.');
check(Cooperations::title($values, $osiris) === 'Cooperation with FIZ Karlsruhe', 'The title is derived from vocabulary and organisation.');
$osiris->organizations->updateOne(['_id' => $organization], ['$set' => ['name' => 'Updated organisation']]);
check(Cooperations::title($values, $osiris) === 'Cooperation with Updated organisation', 'Renaming an organisation updates the generated title.');

$modules = new Modules([], entity: 'cooperations');
ob_start(); $modules->print_module('cooperation-type', true); $html = ob_get_clean();
$typeDom = new DOMDocument(); @$typeDom->loadHTML($html); $typeXpath = new DOMXPath($typeDom);
check($typeXpath->query('//input[@type="hidden" and @name="values[type]" and @value="cooperation"] | //select[@name="values[type]"]/option[@value="cooperation" and @selected]')->length === 1, 'The single default type is preselected.');
ob_start(); $modules->print_module('date-range-ongoing', true); $html = ob_get_clean();
$dom = new DOMDocument(); @$dom->loadHTML($html); $xpath = new DOMXPath($dom);
check($xpath->query('//input[@name="values[start]" and @required]')->length === 1 && $xpath->query('//input[@name="values[end]" and @required]')->length === 0, 'Start is required and end is optional in the rendered widget.');

// Test admin route guards and the real schema save callback.
$osiris->adminGeneral = new SetupCollection();
loadIsolated('routes/admin.php');
aborts(fn() => Route::$routes['GET /admin/cooperations/fields'][0](), 403);
aborts(fn() => Route::$routes['POST /crud/admin/cooperationsFields'][0](), 403);
$Settings->permissions[] = 'admin.see';
$_POST = ['schema' => json_encode(['items' => array_slice($fields, 1)])];
aborts(fn() => Route::$routes['POST /crud/admin/cooperationsFields'][0](), 400);
$_POST = ['schema' => json_encode(['items' => $customFields])];
Route::$routes['POST /crud/admin/cooperationsFields'][0]();
check(Cooperations::fields($osiris) === $customFields, 'Saving the schema preserves configured custom fields.');
function migrationCard(...$args): void { $GLOBALS['migrationCards'][] = $args; }
loadIsolated('routes/migration/cooperation-forms.php');
loadIsolated('routes/migration/cooperation-forms.php');
check(count($osiris->adminGeneral->documents) === 1 && Cooperations::fields($osiris) === $customFields, 'Repeated migration preserves the existing form.');
$osiris->adminGeneral = new SetupCollection();
$Settings->enabled = false;
loadIsolated('routes/migration/cooperation-forms.php');
check($osiris->adminGeneral->findOne(['id' => 'cooperation-fields'])['fields'] === setupDefinition('cooperations')['fields'] && !$Settings->enabled, 'Migration initializes a missing form without enabling the feature.');
ob_end_clean(); echo $baselineOutput; echo 'Cooperation form checks passed (' . ($checks - $baselineChecks) . " checks).\n";
