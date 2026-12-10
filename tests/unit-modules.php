<?php
// Explicit selections and rendering; no live database.
ob_start(); require __DIR__ . '/initiatives.php'; $baseline = ob_get_clean();
ob_start(); $baselineChecks = $checks;
loadIsolated('php/Groups.php');
loadIsolated('php/InfrastructureForms.php');
if (!class_exists('Html')) { class Html { public function __construct(public readonly string $value) {} } }
$osiris->groups = new MemoryCollection();
foreach ([['ROOT', 0, 0, '#000000', 'Institute'], ['D1', 'ROOT', 1, '#125abc', 'Department <test>'], ['D2', 'ROOT', 1, '#000000', 'Second department'], ['LAB', 'D1', 2, '', 'Lab'], ['OLD', 'D1', 2, '', 'Former lab']] as [$id, $parent, $level, $color, $name]) {
    $osiris->groups->insertOne(['id' => $id, 'parent' => $parent, 'level' => $level, 'color' => $color, 'name' => ['en' => $name], 'unit' => 'group', 'inactive' => $id === 'OLD']);
}
foreach (['initiatives', 'infrastructures'] as $entity) {
    $config = new FormBuilder('Units', '', entity: $entity);
    check(isset($config->modules['units'], $config->modules['departments']), "Both selectors are available for $entity.");
}
foreach (['activities', 'projects'] as $entity) {
    $config = new FormBuilder('Units', '', entity: $entity);
    check(!isset($config->modules['units'], $config->modules['departments']), "Derived unit assignments are unchanged for $entity.");
}
check(Groups::normalizeLinks(['', 'D1', 'LAB', 'D1', 'missing', ['invalid']], $osiris) === ['D1', 'LAB'], 'Only known explicit string IDs are stored, without parents or duplicates.');
check(Groups::normalizeLinks(['D1', 'LAB'], $osiris, true) === ['D1'], 'The department variant accepts only level 1.');
$groups = new Groups();
check($groups->selectionColor('LAB') === '#125abc' && $groups->selectionColor('D2') === 'var(--primary-color)' && $groups->selectionColor('ROOT') === '#000000', 'Colours inherit level 1, with primary fallback and a black institute.');
$fields = [['id' => 'name', 'type' => 'field'], ['id' => 'units', 'type' => 'field', 'props' => ['required' => true]]];
$config = new FormBuilder('Units', '', entity: 'initiatives');
$values = Initiatives::formValues(['name' => 'Example', 'units' => ['', 'LAB', 'LAB']], $fields, $config->modules);
check($values['units'] === ['LAB'], 'Initiative forms retain explicit unit IDs.');
rejects(fn() => Initiatives::formValues(['name' => 'Example', 'units' => ['']], $fields, $config->modules), 'Empty required unit selections are rejected on the server.');
check(FormBuilder::validateFields([['id' => 'units', 'type' => 'field'], ['id' => 'departments', 'type' => 'field']]) !== [], 'The two selectors cannot share a form.');
foreach (['units', 'departments'] as $module) {
    $renderer = new Modules(['units' => ['D1']]);
    ob_start(); $renderer->print_module($module, true); $html = ob_get_clean();
    check(str_contains($html, 'name="values[units][]"') && str_contains($html, 'value="D1" selected') && str_contains($html, 'required'), 'The editor restores selections and uses the native required control.');
    check(str_contains($html, '#125abc') && str_contains($html, '&lt;test&gt;'), 'Colours and escaped unit labels are present.');
    check(($module === 'units') === str_contains($html, 'value="LAB"'), 'Only the full hierarchy offers subunits.');
}
$format = new Document(false, 'list'); $format->doc = ['units' => ['D1', 'LAB']];
$output = $format->get_field('units');
check(str_contains($output, '/groups/view/LAB') && str_contains($output, 'Department &lt;test&gt;') && !str_contains($output, '<test>'), 'Detail output links explicit units and escapes names.');
$format = new Document(false, 'print'); $format->doc = ['units' => ['LAB']];
check($format->get_field('units') === 'Lab', 'Print output uses plain unit names.');
$infraFields = FormBuilder::prepareFields([['id' => 'units', 'type' => 'field', 'props' => ['required' => true]]], InfrastructureForms::SYSTEM_FIELDS);
$osiris->adminGeneral->insertOne(['id' => 'infrastructure-fields', 'fields' => $infraFields]);
$input = ['id' => 'INFRA', 'name' => ['en' => 'Lab'], 'start_date' => '2026-01-01', 'units' => ['', 'LAB']];
$values = InfrastructureForms::values($input, $osiris, $Settings);
check($values['units'] === ['LAB'], 'Infrastructure forms retain explicit unit IDs.');
rejects(fn() => InfrastructureForms::values(array_replace($input, ['units' => ['']]), $osiris, $Settings), 'Infrastructure forms also reject empty required selections.');
ob_end_clean(); echo $baseline; echo 'Unit module checks passed (' . ($checks - $baselineChecks) . " checks).\n";
