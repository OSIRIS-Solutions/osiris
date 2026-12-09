<?php

// Real CRUD callbacks and form rendering, using the existing in-memory fixtures.
ob_start(); require __DIR__ . '/cooperation-forms.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
loadIsolated('php/Groups.php');
loadIsolated('php/Infrastructure.php');
require_once BASEPATH . '/php/UploadedDocuments.php';
class Html { public function __construct(public readonly string $value) {} }
class CooperationCollection extends SetupCollection
{
    public function countDocuments(array $filter = [])
    {
        if (!isset($filter['cooperations']) || !is_string($filter['cooperations'])) return parent::countDocuments($filter);
        $id = $filter['cooperations'];
        unset($filter['cooperations']);
        return count(array_filter(parent::find($filter)->toArray(),
            fn($document) => in_array($id, DB::doc2Arr($document['cooperations'] ?? []), true)));
    }

    public function updateMany(array $filter, array $update): void
    {
        foreach ($this->documents as &$document) {
            foreach ($update['$pull'] ?? [] as $field => $value) {
                if (!in_array($filter[$field], DB::doc2Arr($document[$field] ?? []), true)) continue;
                $document[$field] = array_values(array_filter(DB::doc2Arr($document[$field]), fn($id) => $id !== $value));
            }
        }
        unset($document);
    }

    public function deleteOne(array $filter): void
    {
        $document = $this->findOne($filter);
        if ($document !== null) unset($this->documents[(string) $document['_id']]);
    }
}
$activityReferences = new CooperationCollection();
$activityReferences->documents = $osiris->activities->documents;
$osiris->activities = $activityReferences;
$osiris->uploads = new CooperationCollection();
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
            $expected = !$enabled ? 404 : (!$allowed ? 403 : ($documentRoute && !str_ends_with($key, '/upload') ? 404 : (str_starts_with($key, 'POST ') ? 302 : 200)));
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
check(str_contains($html, '/crud/cooperations/update/' . $id) && str_contains($html, '/cooperations/view/' . $id), 'The editor offers POST save and cancellation back to the detail page.');
check(str_contains($html, 'data-organization-search') && str_contains($html, 'data-multiple="false"') && str_contains($html, 'ROR'), 'The shared single-organisation chooser and ROR workflow are reused.');
check(str_contains($html, 'Round trip') && str_contains($html, 'value="2026-01-01"'), 'Stored custom fields and dates round-trip through the editor.');
check(!str_contains($html, 'data-existing-cooperations') && !str_contains($html, 'js/cooperation-form.js'), 'The existing-cooperation preview is absent when editing.');
$Settings->permissions[] = 'organizations.edit';
ob_start(); eval('?>' . $editor); $html = ob_get_clean();
check(str_contains($html, 'data-can-create="true"'), 'Creating organisations remains subject to its existing permission.');
$cooperation = [];
ob_start(); eval('?>' . $editor); $html = ob_get_clean();
check(str_contains($html, '/crud/cooperations/create') && !str_contains($html, '/crud/cooperations/delete/'), 'The creation form has no deletion action.');
check(str_contains($html, 'data-existing-cooperations') && str_contains($html, 'js/cooperation-form.js'), 'Only the creation form includes the organization cooperation preview.');

foreach (['GET /cooperations/view/([a-fA-F0-9]{24})', 'GET /cooperations/edit/([a-fA-F0-9]{24})', 'POST /crud/cooperations/update/([a-fA-F0-9]{24})', 'POST /crud/cooperations/delete/([a-fA-F0-9]{24})'] as $key) {
    aborts(fn() => Route::$routes[$key][0](str_repeat('f', 24)), 404);
}
// Real detail rendering: metadata, escaping, role visibility and action permissions.
$cooperation = $updated;
$cooperation['persons'] = [['first' => 'Ada', 'last' => 'Example', 'user' => null]];
$cooperation['cooperation-note'] = '<img src=x onerror=attack()>Plain note';
$cooperation['documents'] = ['secret-contract.pdf'];
$view = preg_replace('/^require_once .*;\R/m', '', file_get_contents(BASEPATH . '/pages/cooperations/view.php'));
ob_start(); eval('?>' . $view); $html = ob_get_clean();
check(str_contains($html, 'Cooperation with Cooperation partner') && str_contains($html, '/organizations/view/' . $organizationId), 'The detail page shows its generated title and links the partner organisation.');
check(str_contains($html, 'Active') && str_contains($html, 'open-ended'), 'The page displays date-derived status and an open-ended duration.');
check(str_contains($html, '/cooperations/edit/' . $id) && str_contains($html, '/crud/cooperations/delete/' . $id), 'Editors receive edit and confirmed POST deletion actions.');
check(str_contains($html, 'Ada Example') && str_contains($html, '&lt;img') && !str_contains($html, '<img src=x'), 'Shared person cards and escaped custom metadata are displayed.');
check(!str_contains($html, 'secret-contract.pdf') && !str_contains($html, 'Safe'), 'Documents and role-restricted metadata stay hidden.');
$Settings->permissions = ['cooperations.view'];
ob_start(); eval('?>' . $view); $html = ob_get_clean();
check(!str_contains($html, '/cooperations/edit/') && !str_contains($html, '/crud/cooperations/delete/'), 'Read-only viewers receive no edit or deletion actions.');
$Settings->permissions = ['cooperations.view', 'cooperations.edit'];
$fields = array_values(array_filter($fields, fn($field) => $field['id'] !== 'description'));
$fields[] = ['id' => 'description', 'type' => 'field', 'props' => ['label' => 'Agreement details']];
$osiris->adminGeneral->updateOne(['id' => 'cooperation-fields'], ['$set' => ['fields' => $fields]]);
$cooperation['description'] = '<p onclick="attack()"><strong>Agreement body</strong><script>attack()</script></p>';
ob_start(); eval('?>' . $view); $html = ob_get_clean();
check(str_contains($html, 'Agreement details') && str_contains($html, '<strong>Agreement body</strong>') && !str_contains($html, 'onclick="attack()"'), 'Configured labels and sanitized rich text use the existing detail renderer.');
$cooperation['start'] = '2099-01-01';
ob_start(); eval('?>' . $view); $html = ob_get_clean();
check(str_contains($html, 'Future'), 'Future cooperations are shown with their own status.');
$cooperation['start'] = '2000-01-01'; $cooperation['end'] = '2001-01-01';
ob_start(); eval('?>' . $view); $html = ob_get_clean();
check(str_contains($html, 'Expired') && !str_contains($html, 'open-ended'), 'Expired cooperations show their finite duration.');

// The overview lists all independent relationships with ongoing entries first.
$beforeOverview = $osiris->cooperations->documents;
$today = new DateTimeImmutable('today');
foreach (['active' => [$today->format('Y-m-d'), null], 'future' => [$today->modify('+1 year')->format('Y-m-d'), null], 'expired' => [$today->modify('-2 years')->format('Y-m-d'), $today->modify('-1 year')->format('Y-m-d')]] as $state => [$start, $end]) {
    $osiris->cooperations->insertOne(['organization' => (string) $organizationId, 'type' => 'cooperation', 'start' => $start, 'end' => $end, 'documents' => ['overview-secret.pdf']]);
}
$list = file_get_contents(BASEPATH . '/pages/cooperations/list.php');
ob_start(); eval('?>' . $list); $html = ob_get_clean();
$overviewDom = new DOMDocument(); @$overviewDom->loadHTML($html); $overviewXpath = new DOMXPath($overviewDom);
$overviewRows = $overviewXpath->query('//table[@id="cooperations-table"]/tbody/tr');
check($overviewRows->length === count($osiris->cooperations->documents), 'The overview preserves every cooperation, including multiple entries for one organisation.');
$states = array_map(fn($row) => $row->getAttribute('data-status'), iterator_to_array($overviewRows));
$ranks = array_map(fn($row) => (int) $row->lastElementChild->textContent, iterator_to_array($overviewRows));
check($ranks === array_map(fn($state) => match ($state) { 'active' => 0, 'future' => 1, default => 2 }, $states), 'Rows provide the status ranks used by DataTables ordering.');
check($overviewXpath->query('//table[@id="cooperations-table"]/thead/tr/th')->length === 6, 'The four visible columns, hidden type and internal ordering column are present.');
check(str_contains($html, '/cooperations/view/' . $id) && !str_contains($html, '/organizations/view/') && str_contains($html, 'Independent'), 'Detail links and provenance are displayed without a duplicate organisation column.');
check(!str_contains($html, '/cooperations/edit/') && !str_contains($html, '/crud/cooperations/') && !str_contains($html, 'overview-secret.pdf'), 'The overview contains no editing actions or document metadata.');
check(str_contains($html, '/cooperations/new'), 'Editors receive the add button.');
$Settings->permissions = ['cooperations.view'];
ob_start(); eval('?>' . $list); $html = ob_get_clean();
check(!str_contains($html, '/cooperations/new'), 'View-only users do not receive the add button.');
$osiris->cooperations->documents = [];
ob_start(); eval('?>' . $list); $html = ob_get_clean();
check(str_contains($html, 'cooperations-table') && !str_contains($html, '<tr data-status='), 'The empty overview remains a valid table.');
$osiris->cooperations->documents = $beforeOverview;
$Settings->permissions = ['cooperations.view', 'cooperations.edit'];

$organizationCount = count($osiris->organizations->documents);
$delete($id);
check($osiris->cooperations->findOne(['_id' => $saved['_id']]) === null && count($osiris->cooperations->documents) === 1, 'Deletion removes only the chosen cooperation.');
check(count($osiris->organizations->documents) === $organizationCount, 'Deleting a cooperation preserves its organisation.');
ob_end_clean(); echo $baselineOutput; echo 'Cooperation CRUD checks passed (' . ($checks - $baselineChecks) . " checks, including $accessChecks access combinations).\n";
