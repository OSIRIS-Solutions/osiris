<?php
// Form order, field visibility and linked content scope.
ob_start(); require __DIR__ . '/initiatives.php'; $baseline = ob_get_clean();
ob_start(); $baselineChecks = $checks;
loadIsolated('php/Groups.php');
$schema = [
    ['id' => 'name', 'type' => 'field'],
    ['type' => 'heading', 'props' => ['text' => 'Overview']],
    ['id' => 'description-loc', 'type' => 'field'],
    ['id' => 'website', 'type' => 'field'],
    ['type' => 'heading', 'props' => ['text' => 'Hidden section']],
    ['id' => 'comment', 'type' => 'field', 'props' => ['roles' => 'admin']],
    ['type' => 'heading', 'props' => ['text' => 'Empty section']],
    ['id' => 'subtitle', 'type' => 'field'],
    ['type' => 'heading', 'props' => ['text' => 'Memberships']],
    ['id' => 'persons-role', 'type' => 'field'], ['id' => 'units', 'type' => 'field'],
];
$osiris->adminGeneral->updateOne(['id' => 'initiative-fields'], ['$set' => ['fields' => $schema]]);
$osiris->groups->insertOne(['id' => 'ROOT', 'parent' => 0, 'level' => 0, 'name' => ['en' => 'Institute'], 'unit' => 'institute', 'color' => '#000000']);
$osiris->groups->insertOne(['id' => 'D1', 'parent' => 'ROOT', 'level' => 1, 'name' => ['en' => 'Department'], 'unit' => 'department', 'color' => '#125abc']);
$initiative = ['_id' => new MongoDB\BSON\ObjectId(), 'name' => 'Example', 'description' => ['en' => '<p><strong>Description first</strong></p>'], 'website' => 'https://example.org', 'comment' => 'Private information', 'units' => ['D1'], 'persons' => [['first' => 'Alex', 'last' => '<test>', 'role' => 'member'], ['first' => 'Alex', 'last' => '<test>', 'role' => 'member']]];
ob_start(); loadIsolated('pages/initiatives/view.php'); $html = ob_get_clean();
$positions = array_map(fn($text) => strpos($html, $text), ['Overview', 'Description first', 'https://example.org']);
check(!in_array(false, $positions, true) && $positions[0] < $positions[1] && $positions[1] < $positions[2], 'Headings, formatted description and metadata retain their configured order.');
check(!str_contains($html, 'Hidden section') && !str_contains($html, 'Empty section') && !str_contains($html, 'Private information'), 'Role-hidden and empty sections are omitted.');
check(substr_count($html, 'Alex &lt;test&gt;') === 1 && !str_contains($html, 'Alex <test>'), 'Duplicate members are displayed once with their name escaped.');
check(str_contains($html, '/groups/view/D1'), 'Visible units link to their detail page.');
$cardPersons = [['first' => 'Alex', 'last' => 'Example', 'start' => '2024-01-01', 'end' => null]];
$cardRole = null; $cardDates = [];
ob_start(); include BASEPATH . '/components/person-cards.php'; $openPeriod = ob_get_clean();
check(str_contains($openPeriod, '2024 - ' . t('common.today')), 'An open person membership explicitly ends in today.');
foreach ($schema as &$field) if (in_array($field['id'] ?? '', ['persons-role', 'units'], true)) $field['props']['roles'] = 'admin';
unset($field);
$osiris->adminGeneral->updateOne(['id' => 'initiative-fields'], ['$set' => ['fields' => $schema]]);
ob_start(); loadIsolated('pages/initiatives/view.php'); $hidden = ob_get_clean();
check(!str_contains($hidden, 'Alex &lt;test&gt;') && !str_contains($hidden, '/groups/view/D1'), 'Sidebar widgets respect the same role restrictions as the fields.');
$osiris->activities->insertOne(['title' => 'Climate research', 'type' => 'publication', 'initiatives' => (string) $initiative['_id']]);
$osiris->activities->insertOne(['title' => 'Climate workshop', 'type' => 'lecture', 'initiatives' => (string) $initiative['_id'], 'start_date' => '2026-03-10']);
ob_start(); loadIsolated('pages/initiatives/view.php'); $withTimeline = ob_get_clean();
$timelineDom = new DOMDocument(); @$timelineDom->loadHTML($withTimeline); $timelineXpath = new DOMXPath($timelineDom);
check($timelineXpath->query('//*[@data-initiative-section="activities"]//*[@data-initiative-timeline]')->length === 1
    && $timelineXpath->query('//*[@data-initiative-section="publications"]//*[@data-initiative-timeline]')->length === 0,
    'The timeline appears in the activities tab, not in publications.');
check(str_contains($withTimeline, 'data-initiative-wordcloud="' . (string) $initiative['_id'] . '"'), 'The Word Cloud is scoped to the current initiative.');
$publicationTable = $timelineXpath->query('//*[@id="initiative-publications-table"]')->item(0);
$activityTable = $timelineXpath->query('//*[@id="initiative-activities-table"]')->item(0);
check(json_decode($publicationTable->getAttribute('data-activity-filter'), true) === ['initiatives' => (string) $initiative['_id'], 'type' => 'publication']
    && json_decode($activityTable->getAttribute('data-activity-filter'), true) === ['initiatives' => (string) $initiative['_id'], 'type' => ['$ne' => 'publication']],
    'The shared tables keep initiative association and publication/activity separation.');
$Settings->enabled = false;
ob_start(); loadIsolated('pages/initiatives/view.php'); $withoutCloud = ob_get_clean();
check(!str_contains($withoutCloud, 'data-initiative-tab="wordcloud"'), 'Disabling the feature hides the Word Cloud.');
$Settings->enabled = true;
$source = file_get_contents(BASEPATH . '/routes/api/dashboard.php');
$endpointStart = strpos($source, "Route::get('/api/dashboard/wordcloud'");
$filterStart = strpos($source, '$filter = [];', $endpointStart);
$filterEnd = strpos($source, '$result = $osiris->activities->find(', $filterStart);
$_GET = ['initiative' => (string) $initiative['_id']];
$filter = [];
eval(substr($source, $filterStart, $filterEnd - $filterStart));
check($filter === ['initiatives' => (string) $initiative['_id']], 'The shared Word Cloud endpoint filters by the requested initiative.');
$_GET = [];
ob_end_clean(); echo $baseline; echo 'Initiative detail layout checks passed (' . ($checks - $baselineChecks) . " checks).\n";
