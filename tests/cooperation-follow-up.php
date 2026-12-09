<?php

ob_start(); require __DIR__ . '/cooperation-routes.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
$Settings->enabled = true;
$Settings->permissions = ['cooperations.view', 'cooperations.edit', 'infrastructures.connect'];
$sourceId = new MongoDB\BSON\ObjectId();
$source = [
    '_id' => $sourceId, 'organization' => (string) $organizationId, 'type' => 'cooperation',
    'start' => '2024-01-01', 'end' => '2026-12-31', 'description' => 'Original description',
    'cooperation-note' => 'Copy configured metadata', 'unconfigured' => 'Do not copy',
    'documents' => ['contract.pdf'], 'infrastructures' => ['follow-up-lab', 'unknown-lab'],
    'activities' => ['activity-id'], 'predecessor' => str_repeat('b', 24),
    'created_by' => 'original-author', 'created' => '2024-01-01', 'updated_by' => 'someone-else',
];
$osiris->cooperations->insertOne($source);
$osiris->infrastructures->insertOne(['id' => 'follow-up-lab', 'name' => 'Lab', 'persons' => []]);
$form = Cooperations::followUpForm($source, $osiris);
check($form['organization'] === $source['organization'] && $form['type'] === $source['type'] && $form['cooperation-note'] === $source['cooperation-note'], 'The form copies the organization, type and configured custom metadata.');
foreach (['_id', 'start', 'end', 'documents', 'activities', 'infrastructures', 'created', 'created_by', 'updated_by', 'predecessor', 'unconfigured'] as $field) {
    check(!array_key_exists($field, $form), 'The prefilled form excludes ' . $field);
}
$activityId = new MongoDB\BSON\ObjectId();
$osiris->activities->insertOne(['_id' => $activityId, 'cooperations' => [(string) $sourceId]]);
$create = Route::$routes['POST /crud/cooperations/create'][0];
$beforeIds = array_keys($osiris->cooperations->documents);
$_POST = ['predecessor' => (string) $sourceId, 'values' => $form + ['start' => '2027-01-01', 'end' => '', 'documents' => ['injected.pdf'], 'predecessor' => str_repeat('c', 24)]];
$create();
$newIds = array_values(array_diff(array_keys($osiris->cooperations->documents), $beforeIds));
check(count($newIds) === 1, 'Creating a follow-up inserts a new independent document.');
$new = $osiris->cooperations->findOne(['_id' => DB::to_ObjectID($newIds[0])]);
check($new['predecessor'] === (string) $sourceId && $new['start'] === '2027-01-01' && $new['end'] === null, 'The follow-up stores its validated predecessor and new period.');
check(!array_key_exists('infrastructures', $new) && !isset($new['documents'], $new['activities']) && $new['created_by'] === $_SESSION['username'], 'Even with infrastructure connection rights, documents and infrastructure and activity links are not copied.');
check($osiris->cooperations->findOne(['_id' => $sourceId]) === $source
    && $osiris->activities->findOne(['_id' => $activityId])['cooperations'] === [(string) $sourceId], 'The predecessor and its activity assignments remain unchanged.');
$_POST = ['predecessor' => (string) $sourceId, 'values' => $form + ['start' => '', 'end' => '2028-01-01']];
$before = serialize($osiris->cooperations);
$create();
check(serialize($osiris->cooperations) === $before && isset($_SESSION['cooperation_form']['follow-up:' . $sourceId]), 'A missing new start date preserves input in a separate follow-up form session without creating data.');
foreach ([[], 'invalid'] as $invalid) {
    $_POST['predecessor'] = $invalid;
    aborts($create, 400);
}
$_POST['predecessor'] = str_repeat('f', 24);
aborts($create, 404);
check(serialize($osiris->cooperations) === $before, 'Invalid or missing predecessor references never create a cooperation.');
$cooperation = $form;
$predecessor = $source;
$editor = preg_replace('/^(?:include_once|require_once) .*;\R/m', '', file_get_contents(BASEPATH . '/pages/cooperations/edit.php'));
ob_start(); eval('?>' . $editor); $html = ob_get_clean();
check(str_contains($html, 'Create follow-up cooperation') && str_contains($html, 'name="predecessor" value="' . $sourceId . '"') && str_contains($html, 'data-existing-cooperations'), 'The shared create form identifies its predecessor and keeps the existing cooperation card.');
check(str_contains($html, 'id="date_start" required value=""') && str_contains($html, 'id="date_end" value=""'), 'Both period fields are initially empty.');
$cooperation = $new;
$Settings->permissions = ['cooperations.view', 'cooperations.edit'];
$view = preg_replace('/^require_once .*;\R/m', '', file_get_contents(BASEPATH . '/pages/cooperations/view.php'));
ob_start(); eval('?>' . $view); $html = ob_get_clean();
check(str_contains($html, 'Predecessor cooperation') && str_contains($html, '/cooperations/view/' . $sourceId), 'The new detail page links back to its predecessor.');
$dom = new DOMDocument(); @$dom->loadHTML($html); $xpath = new DOMXPath($dom);
check($xpath->query('//table//tr[td/span[@class="key" and text()="Predecessor cooperation"]]//a[contains(@href,"' . $sourceId . '")]')->length === 1, 'The predecessor link is part of the detail table.');
$sibling = $new; $sibling['_id'] = new MongoDB\BSON\ObjectId(); $sibling['start'] = '2029-01-01';
$osiris->cooperations->insertOne($sibling);
$beforeView = serialize($osiris->cooperations);
$cooperation = $source;
ob_start(); eval('?>' . $view); $html = ob_get_clean();
$dom = new DOMDocument(); @$dom->loadHTML($html); $xpath = new DOMXPath($dom);
check($xpath->query('//table//tr[td/span[@class="key" and text()="Follow-up cooperations"]]//a')->length === 2
    && str_contains($html, '/cooperations/view/' . $new['_id']) && str_contains($html, '/cooperations/view/' . $sibling['_id']), 'The predecessor detail table displays every follow-up found by its predecessor reference.');
check(serialize($osiris->cooperations) === $beforeView, 'Displaying reverse links does not store a bidirectional relationship.');
$Settings->permissions = ['cooperations.view'];
ob_start(); eval('?>' . $view); $html = ob_get_clean();
check(!str_contains($html, '/cooperations/follow-up/'), 'Read-only users cannot see the follow-up action.');
ob_end_clean(); echo $baselineOutput; echo 'Cooperation follow-up checks passed (' . ($checks - $baselineChecks) . " checks).\n";
