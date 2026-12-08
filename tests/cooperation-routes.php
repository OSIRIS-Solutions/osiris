<?php

// Real CRUD callbacks and form rendering, using the existing in-memory fixtures.
ob_start(); require __DIR__ . '/cooperation-forms.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
loadIsolated('php/Groups.php');
class Html { public function __construct(public readonly string $value) {} }
class CooperationCollection extends SetupCollection
{
    public function deleteOne(array $filter): void
    {
        $document = $this->findOne($filter);
        if ($document !== null) unset($this->documents[(string) $document['_id']]);
    }
}
$osiris->cooperations = new CooperationCollection();
$osiris->adminGeneral = new SetupCollection();
setupDefaults($osiris, ['cooperations']);
$osiris->adminGeneral->updateOne(['id' => 'cooperation-fields'], ['$set' => ['fields' => new MongoDB\Model\BSONArray(
    array_map(static fn($field) => new MongoDB\Model\BSONDocument([
        'id' => $field['id'], 'type' => $field['type'],
        'props' => new MongoDB\Model\BSONDocument($field['props']),
    ]), setupDefinition('cooperations')['fields'])
)]]);
$organizationId = new MongoDB\BSON\ObjectId();
$osiris->organizations->insertOne(['_id' => $organizationId, 'name' => 'Cooperation partner', 'location' => 'Berlin']);
$input = ['organization' => (string) $organizationId, 'type' => 'cooperation', 'start' => '2026-01-01', 'end' => ''];
$id = str_repeat('a', 24);
loadIsolated('routes/cooperations.php');
$routes = array_filter(Route::$routes, fn($key) => str_starts_with($key, 'GET /cooperations') || str_starts_with($key, 'POST /crud/cooperations'), ARRAY_FILTER_USE_KEY);
check(count($routes) === 14, 'All cooperation routes remain registered.');
$accessChecks = 0;
foreach ($routes as $key => [$callback, $middleware]) {
    check($middleware === 'login', 'The route requires login: ' . $key);
    $documentRoute = str_contains($key, '/documents/');
    $editRoute = !$documentRoute && (str_starts_with($key, 'POST ') || preg_match('#/cooperations/(new|edit|follow-up)(/|$)#', $key));
    $implemented = !str_contains($key, '/follow-up/') && !str_contains($key, '/extend/') && !str_contains($key, '/update-resources/') && !$documentRoute;
    foreach ([false, true] as $enabled) {
        for ($mask = 0; $mask < 8; $mask++) {
            $Settings->enabled = $enabled;
            $Settings->permissions = [];
            foreach (['cooperations.view', 'cooperations.edit', 'cooperations.documents'] as $bit => $permission) {
                if ($mask & (1 << $bit)) $Settings->permissions[] = $permission;
            }
            $osiris->cooperations->insertOne(array_replace($input, ['_id' => DB::to_ObjectID($id), 'end' => null]));
            $_POST = ['values' => $input];
            $before = serialize($osiris->cooperations);
            $allowed = ($mask & 1) && (!$editRoute || ($mask & 2)) && (!$documentRoute || ($mask & 4));
            $expected = !$enabled ? 404 : (!$allowed ? 403 : ($implemented ? (str_starts_with($key, 'POST ') ? 302 : 200) : 501));
            http_response_code(200);
            try {
                $callback(...array_fill(0, substr_count($key, '([a-fA-F0-9]{24})'), $id));
                check(in_array($expected, [200, 302], true) && http_response_code() === $expected, 'Expected successful callback: ' . $key);
            } catch (Aborted $error) {
                check($error->getCode() === $expected && http_response_code() === $expected, 'Expected rejection: ' . $key);
            }
            if (!in_array($expected, [200, 302], true)) check(serialize($osiris->cooperations) === $before, 'Rejected requests do not change cooperation data.');
            $accessChecks++;
        }
    }
}
$Settings->enabled = true;
$Settings->permissions = ['cooperations.view', 'cooperations.edit'];
$osiris->cooperations = new CooperationCollection();
$create = Route::$routes['POST /crud/cooperations/create'][0];
$update = Route::$routes['POST /crud/cooperations/update/([a-fA-F0-9]{24})'][0];
$delete = Route::$routes['POST /crud/cooperations/delete/([a-fA-F0-9]{24})'][0];
$_POST = ['values' => $input + ['_id' => 'forged', 'created_by' => 'forged', 'documents' => ['secret'], 'status' => 'forged']];
$create(); $create();
check(count($osiris->cooperations->documents) === 2, 'The same organisation can have separate, overlapping cooperations.');
$saved = array_values($osiris->cooperations->documents)[0];
$id = (string) $saved['_id'];
check($saved['created_by'] === 'reviewer' && !isset($saved['documents'], $saved['status']), 'Creation sets audit data and ignores forged metadata.');
check($saved['start'] === $input['start'] && $saved['end'] === null, 'Core values retain ISO dates and an open end.');
$before = serialize($osiris->cooperations);
foreach ([['organization' => []], ['organization' => (string) new MongoDB\BSON\ObjectId()], ['type' => []], ['start' => '2026-02-30'], ['end' => '2025-12-31']] as $invalid) {
    $_POST = ['values' => array_replace($input, $invalid)];
    $create(); $update($id);
    check(serialize($osiris->cooperations) === $before && $_SESSION['msg_type'] === 'error', 'Invalid submissions do not create or alter records.');
}
$_POST = ['values' => 'not-an-array']; $create();
check(serialize($osiris->cooperations) === $before, 'Malformed request bodies cannot create records.');

// Configured custom fields and optional metadata participate in the save workflow.
$fields = setupDefinition('cooperations')['fields'];
$fields[] = ['id' => 'cooperation-note', 'type' => 'custom', 'props' => ['required' => true]];
$fields[] = ['id' => 'persons', 'type' => 'field', 'props' => []];
$osiris->adminGeneral->updateOne(['id' => 'cooperation-fields'], ['$set' => ['fields' => $fields]]);
$_POST = ['values' => $input]; $update($id);
check(serialize($osiris->cooperations) === $before, 'Configured required custom fields are enforced.');
$osiris->cooperations->updateOne(['_id' => $saved['_id']], ['$set' => ['private_metadata' => 'preserve']]);
$_POST = ['values' => $input + ['cooperation-note' => 'Round trip', 'description' => '<p>Safe<script>attack()</script></p>', 'persons' => [['user' => 'reviewer']], 'unconfigured' => 'ignore', 'created_by' => 'forged']];
$update($id);
$updated = $osiris->cooperations->findOne(['_id' => $saved['_id']]);
check($updated['cooperation-note'] === 'Round trip' && $updated['persons'][0]['user'] === 'reviewer', 'Custom fields and the shared persons widget are normalized and saved.');
check(!str_contains($updated['description'], 'attack()') && !isset($updated['unconfigured']), 'Rich text is sanitized and unconfigured fields are ignored.');
check($updated['private_metadata'] === 'preserve' && $updated['created_by'] === 'reviewer' && $updated['updated_by'] === 'reviewer', 'Editing preserves identity, creation data and unrelated metadata.');
$fields = array_values(array_filter($fields, fn($field) => $field['id'] !== 'description'));
$osiris->adminGeneral->updateOne(['id' => 'cooperation-fields'], ['$set' => ['fields' => $fields]]);
$update($id);
check($osiris->cooperations->findOne(['_id' => $saved['_id']])['description'] === $updated['description'], 'Removing a field from the form does not erase its stored data.');

// Preserve role-restricted metadata and validate organisational-unit references.
$fields[] = ['id' => 'units', 'type' => 'field', 'props' => []];
$fields[] = ['id' => 'description', 'type' => 'field', 'props' => ['roles' => 'other-role']];
$osiris->adminGeneral->updateOne(['id' => 'cooperation-fields'], ['$set' => ['fields' => $fields]]);
$osiris->groups->insertOne(['id' => '1', 'name' => 'Unit one', 'level' => 1]);
$_POST['values']['units'] = ['1', 'unknown', '1'];
$_POST['values']['description'] = 'Cannot overwrite hidden metadata';
$update($id);
$updated = $osiris->cooperations->findOne(['_id' => $saved['_id']]);
check($updated['units'] === ['1'] && $updated['description'] !== $_POST['values']['description'], 'Unit references are validated as strings and hidden fields cannot be overwritten.');
// Use a form without the units widget for this render; the widget itself has its own tests.
$fields = array_values(array_filter($fields, fn($field) => $field['id'] !== 'units'));
$osiris->adminGeneral->updateOne(['id' => 'cooperation-fields'], ['$set' => ['fields' => $fields]]);

// Render the real editor, including the shared organisation/ROR chooser.
$cooperation = $updated;
$editor = file_get_contents(BASEPATH . '/pages/cooperations/edit.php');
$editor = preg_replace('/^(?:include_once|require_once) .*;\R/m', '', $editor);
ob_start(); eval('?>' . $editor); $html = ob_get_clean();
check(str_contains($html, '/crud/cooperations/update/' . $id) && str_contains($html, '/crud/cooperations/delete/' . $id), 'The editor offers POST save and a separate confirmed deletion form.');
check(str_contains($html, 'data-organization-search') && str_contains($html, 'data-multiple="false"') && str_contains($html, 'ROR'), 'The shared single-organisation chooser and ROR workflow are reused.');
check(str_contains($html, 'Round trip') && str_contains($html, 'value="2026-01-01"'), 'Stored custom fields and dates round-trip through the editor.');
$Settings->permissions[] = 'organizations.edit';
ob_start(); eval('?>' . $editor); $html = ob_get_clean();
check(str_contains($html, 'data-can-create="true"'), 'Creating organisations remains subject to its existing permission.');
$cooperation = [];
ob_start(); eval('?>' . $editor); $html = ob_get_clean();
check(str_contains($html, '/crud/cooperations/create') && !str_contains($html, '/crud/cooperations/delete/'), 'The creation form has no deletion action.');

foreach (['GET /cooperations/edit/([a-fA-F0-9]{24})', 'POST /crud/cooperations/update/([a-fA-F0-9]{24})', 'POST /crud/cooperations/delete/([a-fA-F0-9]{24})'] as $key) {
    aborts(fn() => Route::$routes[$key][0](str_repeat('f', 24)), 404);
}
$organizationCount = count($osiris->organizations->documents);
$delete($id);
check($osiris->cooperations->findOne(['_id' => $saved['_id']]) === null && count($osiris->cooperations->documents) === 1, 'Deletion removes only the chosen cooperation.');
check(count($osiris->organizations->documents) === $organizationCount, 'Deleting a cooperation preserves its organisation.');
ob_end_clean(); echo $baselineOutput; echo 'Cooperation CRUD checks passed (' . ($checks - $baselineChecks) . " checks, including $accessChecks access combinations).\n";
