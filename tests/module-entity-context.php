<?php
// Entity-specific system modules must not capture equally named custom fields.
ob_start(); require __DIR__ . '/initiatives.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
foreach (['event-type', 'event-title'] as $id) {
    $osiris->adminFields->insertOne(['id' => $id, 'name' => 'Legacy ' . $id, 'format' => 'string']);
}
$activity = ['type' => 'lecture', 'subtype' => 'talk', 'event-type' => 'Legacy workshop'];
$modules = new Modules($activity);
ob_start(); $modules->print_module('event-type'); $html = ob_get_clean();
check(str_contains($html, 'name="values[event-type]"') && !str_contains($html, 'name="values[type]"'), 'An event-only module renders the custom activity field without changing its storage key.');
check($modules->get_name('event-type') === 'Legacy event-type', 'The activity field retains its custom label.');
$modules->setFields([['id' => 'event-title', 'type' => 'custom', 'props' => []]]);
check($modules->getPortfolioFields() === [], 'A custom activity field does not inherit the event module\'s always-public setting.');
$modules->setFields([['id' => 'event-title', 'type' => 'custom', 'props' => ['portfolio' => true]]]);
check($modules->getPortfolioFields() === ['event-title'], 'Explicit publication of the custom field remains available.');

$type = (new Vocabulary())->getValues('event-type')[0]['id'];
$events = new Modules(['type' => $type], entity: 'events');
ob_start(); $events->print_module('event-type'); $html = ob_get_clean();
check(str_contains($html, 'name="values[type]"') && !str_contains($html, 'name="values[event-type]"'), 'Events retain the built-in type input despite the equally named custom field.');
check(Modules::isModuleAllowed('event-type', 'events') && !Modules::isModuleAllowed('event-type', 'activities'), 'Allowed entities come from the module catalogue.');
check(Modules::isModuleAllowed('persons-project', 'proposals'), 'Proposals retain access to shared project modules.');

$format = new Document(false, 'print');
$format->setDocument($activity);
$format->subtypeArr['template']['print'] = '{event-type}';
check($format->format('en') === 'Legacy workshop', 'Activity templates render the custom value instead of interpreting the activity category as an event type.');
check($format->getEventField(['type' => $type], 'event-type') === (new Vocabulary())->getValue('event-type', $type), 'The event detail formatter still resolves the built-in event type.');
$format->setDocument($activity);
check($format->get_field('event-type') === 'Legacy workshop' && $format->doc['type'] === 'lecture', 'Rendering an event does not change subsequent activity rendering or stored values.');
check($format->getDeadlineField(['event-type' => 'Deadline note'], 'event-type') === 'Deadline note', 'Deadline formatting uses its own entity rather than the shared event formatter\'s default.');
check($format->getInfrastructureField(['event-type' => 'Infrastructure note'], 'event-type') === 'Infrastructure note', 'Infrastructure formatting retains a similarly named custom value.');
ob_end_clean(); echo $baselineOutput; echo 'Module entity context checks passed (' . ($checks - $baselineChecks) . " checks).\n";
