<?php

ob_start(); require __DIR__ . '/cooperation-routes.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
loadIsolated('routes/activities.php');
class CooperationActivityCollection extends CooperationCollection
{
    public function find(array $filter = [], array $options = [])
    {
        $cooperation = $filter['cooperations'] ?? null;
        unset($filter['cooperations']);
        $items = parent::find($filter, $options)->toArray();
        if ($cooperation !== null) $items = array_values(array_filter($items, fn($item) => in_array($cooperation, DB::doc2Arr($item['cooperations'] ?? []), true)));
        return new class($items) implements IteratorAggregate {
            public function __construct(private array $items) {}
            public function toArray() { return $this->items; }
            public function getIterator(): Traversable { return new ArrayIterator($this->items); }
        };
    }
}
$Settings = new class {
    public bool $enabled = true;
    public array $permissions = ['cooperations.view'];
    public array $lastFilter = [];
    public function featureEnabled($feature): bool { return $this->enabled && $feature === 'cooperations'; }
    public function hasPermission($permission): bool { return in_array($permission, $this->permissions, true); }
    public function getActivityFilter($filter) { $this->lastFilter = $filter; return $filter + ['visible' => true]; }
    public function get($key, $default = null) { return $default; }
    public function contentLanguages() { return ['en', 'de']; }
};
$osiris = (object) [];
foreach (['uploads', 'activities', 'cooperations', 'organizations', 'persons', 'adminGeneral', 'adminFields', 'adminTypes'] as $collection) $osiris->$collection = new CooperationActivityCollection();
DB::$database = $osiris; $DB = new DB();
$osiris->persons->insertOne(['username' => 'reviewer', 'roles' => []]);
setupDefaults($osiris, ['cooperations']);
$org = new MongoDB\BSON\ObjectId();
$osiris->organizations->insertOne(['_id' => $org, 'name' => 'Partner']);
$first = new MongoDB\BSON\ObjectId(); $second = new MongoDB\BSON\ObjectId();
foreach ([$first, $second] as $i => $cooperationId) $osiris->cooperations->insertOne(['_id' => $cooperationId, 'organization' => (string) $org, 'type' => 'cooperation', 'start' => ($i ? '2027' : '2024') . '-01-01', 'end' => null]);
$activityId = new MongoDB\BSON\ObjectId();
$osiris->activities->insertOne(['_id' => $activityId, 'created_by' => 'reviewer', 'visible' => true, 'rendered' => ['title' => 'Visible activity', 'web' => '<strong>Visible activity</strong>', 'icon' => '<i class="ph ph-book"></i>']]);
$save = Route::$routes['POST /crud/activities/connections/(.*)'][0];
$_POST = ['cooperations' => ['', (string) $first, (string) $second, (string) $first]];
$save((string) $activityId);
$activity = $osiris->activities->findOne(['_id' => $activityId]);
check($activity['cooperations'] === [(string) $first, (string) $second], 'The activity stores multiple unique string references and ignores the empty sentinel.');
check(count(Cooperations::activityConnections($activity, $osiris, $Settings)) === 2, 'The same associations are returned for activity display.');
$before = serialize($osiris->activities);
foreach (['invalid', ['invalid'], [(string) new MongoDB\BSON\ObjectId()], [['nested']]] as $input) {
    $_POST = ['cooperations' => $input];
    aborts(fn() => $save((string) $activityId), 400);
    check(serialize($osiris->activities) === $before, 'Invalid cooperation references cannot partially update the activity.');
}
$Settings->permissions = [];
$_POST = ['cooperations' => []];
aborts(fn() => $save((string) $activityId), 403);
check(Cooperations::activityConnections($activity, $osiris, $Settings) === [], 'Cooperation references are not displayed without view rights.');
$Settings->permissions = ['cooperations.view']; $Settings->enabled = false;
aborts(fn() => $save((string) $activityId), 404);
check(Cooperations::activityConnections($activity, $osiris, $Settings) === [], 'Disabling the module hides cooperation connections.');
$Settings->enabled = true;
$osiris->activities->updateOne(['_id' => $activityId], ['$set' => ['created_by' => 'other']]);
aborts(fn() => $save((string) $activityId), 403);
$Settings->permissions[] = 'activities.edit';
$_POST = ['cooperations' => [(string) $second]];
$save((string) $activityId);
check($osiris->activities->findOne(['_id' => $activityId])['cooperations'] === [(string) $second], 'Activity editors can change the association without cooperation edit rights.');
$osiris->activities->updateOne(['_id' => $activityId], ['$set' => ['locked' => true]]);
aborts(fn() => $save((string) $activityId), 403);
$Settings->permissions[] = 'activities.edit-locked';
$_POST = ['cooperations' => ['']]; $save((string) $activityId);
check($osiris->activities->findOne(['_id' => $activityId])['cooperations'] === [], 'The sentinel clears all associations when edit rights allow the change.');
$_POST = ['cooperations' => [(string) $first, (string) $second]]; $save((string) $activityId);

// Render just the new panel with its actual scripts and existing Selectize presentation.
$source = file_get_contents(BASEPATH . '/pages/activities/connections.php');
$start = strpos($source, "        <?php if ($" . "Settings->featureEnabled('cooperations')");
$end = strpos($source, '        <details class="collapse-panel activity-panel"', $start);
$panel = substr($source, $start, $end - $start);
$panel = preg_replace('/^\s*require_once .*;\R/m', '', $panel);
$cooperations = Cooperations::activityConnections(DB::doc2Arr($osiris->activities->findOne(['_id' => $activityId])), $osiris, $Settings);
ob_start(); eval('?>' . $panel); $html = ob_get_clean();
check(str_contains($html, 'cooperation-select') && substr_count($html, 'name="cooperations[]"') === 3 && str_contains($html, '2027'), 'The shared activity editor renders multiple selected contracts and distinguishes their periods.');
$Settings->permissions = [];
ob_start(); eval('?>' . $panel); $html = ob_get_clean();
check(!str_contains($html, 'cooperation-select'), 'The editor panel disappears without cooperation view rights.');
$Settings->permissions = ['cooperations.view', 'cooperations.edit'];
$hiddenActivity = new MongoDB\BSON\ObjectId();
$osiris->activities->insertOne(['_id' => $hiddenActivity, 'cooperations' => [(string) $first], 'visible' => false, 'rendered' => ['web' => 'Confidential activity']]);
$cooperation = Cooperations::find($osiris, (string) $first);
$view = preg_replace('/^require_once .*;\R/m', '', file_get_contents(BASEPATH . '/pages/cooperations/view.php'));
ob_start(); eval('?>' . $view); $html = ob_get_clean();
check(str_contains($html, 'data-activity-filter="' . e(je(['cooperations' => (string) $first])) . '"') && str_contains($html, '/js/organization.js'), 'The cooperation page uses shared tab navigation and lazy activity initialization with its cooperation filter.');
check(str_contains($html, '<tbody></tbody>') && !str_contains($html, 'Confidential activity') && !str_contains($html, '<strong>Visible activity</strong>'), 'Activity rows are loaded through the shared API rather than rendered separately.');
$dom = new DOMDocument(); @$dom->loadHTML($html); $xpath = new DOMXPath($dom);
check($xpath->query('//*[@data-cooperation-tab="activities"]/span[@class="index"]')->item(0)->textContent === '1', 'The activity tab index counts visible assignments only.');
$delete = Route::$routes['POST /crud/cooperations/delete/([a-fA-F0-9]{24})'][0];
$delete((string) $first);
check($osiris->activities->findOne(['_id' => $activityId])['cooperations'] === [(string) $second] && $osiris->activities->findOne(['_id' => $hiddenActivity])['cooperations'] === [], 'Cooperation deletion removes its references while preserving activities and other associations.');
ob_end_clean(); echo $baselineOutput; echo 'Cooperation activity checks passed (' . ($checks - $baselineChecks) . " checks).\n";
