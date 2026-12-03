<?php
// Exercise the production Portfolio field policy and renderers without a database.
ob_start(); require __DIR__ . '/initiatives.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
loadIsolated('php/Project.php');
require_once BASEPATH . '/php/RichText.php';
$source = file_get_contents(BASEPATH . '/routes/api/portfolio.php');
$start = strpos($source, 'function portfolio_form_output(');
$end = strpos($source, 'function portfolio_localized_group(', $start);
$helper = preg_replace('/^\s*require_once .*;\R/m', '', substr($source, $start, $end - $start));
eval($helper);
$Translations = $language;
$osiris->adminFields->documents = [];
foreach (['public-note', 'private-note', 'restricted-note', 'rich-note', 'reference-url'] as $id) {
    $osiris->adminFields->insertOne(['id' => $id, 'name' => $id, 'name_de' => 'DE ' . $id,
        'format' => $id === 'rich-note' ? 'text-format' : ($id === 'reference-url' ? 'url' : 'text'),
        'localized' => $id === 'rich-note', 'values' => []]);
}
$field = fn($id, $portfolio = true, $props = [], $type = 'field') => ['id' => $id, 'type' => $type, 'props' => ['portfolio' => $portfolio] + $props];
$custom = [$field('public-note', true, ['label' => 'Public details', 'label_de' => 'Öffentliche Details'], 'custom'),
    $field('private-note', false, [], 'custom'), $field('restricted-note', true, ['roles' => 'admin'], 'custom'),
    $field('rich-note', true, [], 'custom'), $field('reference-url', true, [], 'custom')];
$document = ['id' => 'demo', 'type' => 'facility', 'name' => ['en' => 'Lab', 'de' => 'Labor'],
    'title' => 'A <title>', 'description' => 'Hidden description', 'contact_email' => 'private@example.org',
    'infrastructure_type' => 'service', 'public-note' => '<b>Plain text</b>', 'private-note' => 'PRIVATE',
    'restricted-note' => 'RESTRICTED', 'unconfigured-note' => 'UNCONFIGURED',
    'rich-note' => ['en' => '<p>English <strong>text</strong></p>', 'de' => '<p>Deutscher <strong>Text</strong></p>'],
    'reference-url' => 'javascript:alert(1)'];
class PortfolioFieldProject extends Project {
    public function __construct($document) { $this->project = $document; }
}
$project = new PortfolioFieldProject($document);
foreach (['projects', 'events', 'infrastructures'] as $entity) {
    $title = $entity === 'projects' ? 'title' : ($entity === 'events' ? 'event-title' : 'name-loc');
    $description = $entity === 'events' ? 'event-description' : 'description-loc';
    $fields = [$field($title), $field($description, false), ...$custom];
    $_GET = ['lang' => 'de'];
    $output = portfolio_form_output($document + ['numbers' => ['activities' => 3]], $fields, $entity, $document, $project);
    $rows = array_column($output['fields'], null, 'id');
    check(!isset($output['description'], $output['private-note'], $output['restricted-note'], $output['contact_email']), "$entity excludes disabled, restricted and unconfigured metadata.");
    check(array_keys($rows) === [$title, 'public-note', 'rich-note', 'reference-url'], "$entity publishes only configured and enabled fields, in their configured order.");
    check($rows['public-note']['value'] === '&lt;b&gt;Plain text&lt;/b&gt;' && $rows['public-note']['label'] === 'Öffentliche Details', "$entity escapes plain custom text and honors configured labels.");
    check(str_contains($rows['rich-note']['value'], '<strong>Text</strong>') && !str_contains($rows['rich-note']['value'], 'English'), "$entity renders localized formatted custom fields in the API language.");
    check(!str_contains($rows['reference-url']['value'], '<a'), "$entity does not render unsafe custom URLs as links.");
    check($output['id'] === 'demo' && $output['numbers']['activities'] === 3, "$entity retains structural identifiers and existing relationship data.");
    $list = portfolio_form_output($document, $fields, $entity);
    check(!isset($list['description'], $list['fields']), "$entity list metadata uses the same visibility without requiring detail rendering.");
}
$fields = [$field('infrastructure-category', false), $field('infrastructure-type'), $field('infrastructure-collaborative', false)];
$output = portfolio_form_output(['id' => 'demo', 'type' => 'Service', 'type_id' => 'facility', 'category' => 'Facility',
    'collaborative' => true, 'coordinator' => ['name' => 'Private'], 'coordinator_institute' => true, 'collaborators' => []], $fields, 'infrastructures');
check(isset($output['type']) && !isset($output['type_id'], $output['category'], $output['coordinator'], $output['coordinator_institute'], $output['collaborators']), 'Infrastructure category and collaboration visibility covers their derived aliases without hiding a different module.');
$output = portfolio_form_output(['id' => 'demo', 'img' => 'PRIVATE', 'start_date' => '2026-01-01', 'abstract_de' => 'PRIVATE', 'teaser_en' => 'PRIVATE'], [$field('title')], 'projects');
check(!isset($output['img'], $output['abstract_de'], $output['teaser_en']) && $output['start_date'] === '2026-01-01', 'Optional image and translation aliases are filtered, while project dates remain fixed metadata.');
$osiris->persons->insertOne(['username' => 'public-person', 'displayname' => 'Public Person']);
$osiris->persons->insertOne(['username' => 'hidden-person', 'displayname' => 'Hidden Person', 'hide' => true]);
$members = ['persons' => [['user' => 'public-person', 'first' => 'Public', 'last' => 'Person'], ['user' => 'hidden-person', 'first' => 'Hidden', 'last' => 'Person']]];
$project->project = $members;
$output = portfolio_form_output([], [$field('persons')], 'events', $members);
check(str_contains($output['fields'][0]['value'], 'Public Person') && !str_contains($output['fields'][0]['value'], 'Hidden Person') && !str_contains($output['fields'][0]['value'], '/profile/'), 'Published person fields honor profile visibility and avoid internal profile links.');
$publicMembers = [['id' => 'public-id']];
$output = portfolio_form_output(['persons' => $publicMembers], [$field('persons-project', false)], 'projects');
check($output['persons'] === $publicMembers, 'Project memberships remain structural metadata even with an old disabled module configuration.');
$osiris->topics->insertOne(['id' => 'fixed-topic', 'name' => 'Research topic']);
$period = ['start' => ['year' => 2026, 'month' => 1], 'end' => null, 'start_date' => '2026-01-01', 'end_date' => null];
foreach (['projects' => 'project-date', 'events' => 'date-range', 'infrastructures' => 'infrastructure-date'] as $entity => $dateModule) {
    $core = ['id' => 'demo', 'topics' => ['fixed-topic']] + $period;
    $fields = [$field($dateModule, false), $field('topics', false, ['roles' => 'admin'])];
    $output = portfolio_form_output($core, $fields, $entity);
    check(array_intersect_key($output, $period) === $period && $output['topics'][0]['id'] === 'fixed-topic', "$entity preserves dates and topic links independently of form switches and roles.");
    $output = portfolio_form_output(['id' => 'demo'], [], $entity, $core, $project);
    check(array_intersect_key($output, $period) === $period && $output['topics'][0]['id'] === 'fixed-topic', "$entity includes stored core metadata even without corresponding form modules.");
}
$Settings->enabled = false;
$output = portfolio_form_output(['topics' => ['fixed-topic']] + $period, [], 'projects');
check(!isset($output['topics']) && array_intersect_key($output, $period) === $period, 'Disabling the topics feature omits topics, while dates remain available.');
$Settings->enabled = true;
$output = portfolio_form_output([], [$field('initiatives')], 'projects', ['initiatives' => ['invalid']], $project);
check($output['fields'] === [], 'Impossible modules cannot be enabled through a stored property override.');
$modules = new Modules();
$modules->setFields([$field('title', false), $field('event-select', true), $field('country', false), $field('public-note', true, [], 'custom')]);
check($modules->getPortfolioFields() === ['title', 'public-note'], 'Always fields override stored false, impossible fields override stored true, and optional/custom fields honor their switches.');
$modules->setFields([$field('country')]);
check($modules->getPortfolioFields() === ['country'], 'Optional built-in fields remain switchable.');
$project->project = ['title' => ['en' => '<i>Scientific title</i><script>attack()</script>']];
$output = portfolio_form_output([], [$field('title-loc')], 'projects', $project->project, $project);
check($output['fields'][0]['value'] === '<i>Scientific title</i>', 'Portfolio rich title values preserve scientific HTML and remove executable content instead of escaping the tags.');
$output = portfolio_form_output([], [$field('event-title')], 'events', ['title' => 'A & B']);
check($output['fields'][0]['value'] === 'A &amp; B', 'Plain event titles are escaped once rather than displaying encoded entities.');
ob_end_clean(); echo $baselineOutput; echo 'Portfolio form field checks passed (' . ($checks - $baselineChecks) . " checks).\n";
