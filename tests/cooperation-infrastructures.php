<?php

ob_start(); require __DIR__ . '/cooperation-routes.php'; $baselineOutput = ob_get_clean();
ob_start(); $baselineChecks = $checks;
$Settings = new class {
    public bool $cooperations = true;
    public bool $infrastructures = true;
    public array $permissions = ['cooperations.view', 'cooperations.edit'];
    public function featureEnabled($feature): bool { return $feature === 'cooperations' ? $this->cooperations : ($feature === 'infrastructures' && $this->infrastructures); }
    public function hasPermission($permission): bool { return in_array($permission, $this->permissions, true); }
    public function getActivityFilter($filter) { return $filter; }
    public function infrastructureLabel(): string { return t('common.infrastructures'); }
    public function contentLanguages(): array { return ['en', 'de']; }
    public function get($key, $default = null) { return $default; }
};
$osiris = (object) [];
foreach (['uploads', 'persons', 'organizations', 'infrastructures', 'cooperations', 'activities', 'projects', 'adminGeneral', 'adminFields', 'adminTypes'] as $collection) $osiris->$collection = new CooperationCollection();
DB::$database = $osiris; $DB = new DB();
$osiris->persons->insertOne(['username' => 'reviewer', 'roles' => []]);
setupDefaults($osiris, ['cooperations']);
$org = new MongoDB\BSON\ObjectId();
$osiris->organizations->insertOne(['_id' => $org, 'name' => 'Partner']);
$ownId = new MongoDB\BSON\ObjectId(); $hiddenId = new MongoDB\BSON\ObjectId();
$osiris->infrastructures->insertOne(['_id' => $ownId, 'id' => 'INF-A', 'name' => 'Accessible lab', 'persons' => new MongoDB\Model\BSONArray([new MongoDB\Model\BSONDocument(['user' => 'reviewer'])])]);
$osiris->infrastructures->insertOne(['_id' => $hiddenId, 'id' => 'INF-B', 'name' => 'Confidential lab', 'persons' => [['user' => 'someone-else']]]);
$cooperationId = new MongoDB\BSON\ObjectId();
$osiris->cooperations->insertOne(['_id' => $cooperationId, 'organization' => (string) $org, 'type' => 'cooperation', 'start' => '2024-01-01', 'end' => null, 'infrastructures' => new MongoDB\Model\BSONArray(['INF-B']), 'description' => 'Keep metadata']);
$id = (string) $cooperationId;
$cooperation = Cooperations::find($osiris, $id);
check(array_keys(Cooperations::readableInfrastructures($osiris, $Settings)) === ['INF-A'], 'Only readable infrastructures are selectable under the membership rule.');
foreach ([[], ['infrastructures.view'], ['infrastructures.connect'], ['infrastructures.edit']] as $permissions) {
    $Settings->permissions = array_merge(['cooperations.view', 'cooperations.edit'], $permissions);
    $all = in_array('infrastructures.connect', $permissions, true) || in_array('infrastructures.edit', $permissions, true);
    check(array_keys(Infrastructure::connectionOptions($osiris, $Settings)) === ($all ? ['INF-A', 'INF-B'] : ['INF-A']), 'Selection requires connect, edit or own participation; view alone is insufficient.');
}
$Settings->permissions = ['cooperations.view', 'cooperations.edit'];

check(Cooperations::infrastructureLinks(['INF-A', 'INF-A'], $cooperation, $osiris, $Settings) === ['INF-B', 'INF-A'], 'Multiple links are deduplicated and existing invisible links preserved.');
foreach (['invalid', ['INF-B'], ['missing'], [['nested']]] as $input) {
    rejects(fn() => Cooperations::infrastructureLinks($input, $cooperation, $osiris, $Settings), 'Invalid or inaccessible selections are rejected.');
}
$saveLinks = Route::$routes['POST /crud/cooperations/update-resources/([a-fA-F0-9]{24})'][0];
$infrastructuresBefore = serialize($osiris->infrastructures);
$_POST = ['infrastructures' => ['INF-A', 'INF-A'], 'projects' => ['forged']];
$saveLinks($id);
$cooperation = Cooperations::find($osiris, $id);
check($cooperation['infrastructures'] === ['INF-B', 'INF-A'] && !isset($cooperation['projects']) && $cooperation['description'] === 'Keep metadata', 'The endpoint writes only infrastructure links and audit fields.');
check(serialize($osiris->infrastructures) === $infrastructuresBefore, 'Linking does not modify infrastructure partner lists or other source data.');
check(count(iterator_to_array(Cooperations::overviewRows($osiris, $Settings), false)) === 1, 'A resource link creates no automatic infrastructure partnership.');
$before = serialize($osiris->cooperations);
$_POST = ['infrastructures' => ['INF-B']];
aborts(fn() => $saveLinks($id), 400);
check(serialize($osiris->cooperations) === $before, 'Rejected link updates leave every stored link intact.');
$Settings->infrastructures = false;
check(Cooperations::readableInfrastructures($osiris, $Settings) === [], 'Disabled infrastructures are unavailable to the selector.');
aborts(fn() => $saveLinks($id), 404);
$Settings->infrastructures = true;
$Settings->permissions = ['cooperations.view'];
aborts(fn() => $saveLinks($id), 403);
$Settings->permissions = ['cooperations.edit'];
aborts(fn() => $saveLinks($id), 403);
$Settings->permissions = ['cooperations.view', 'cooperations.edit'];
$Settings->cooperations = false;
aborts(fn() => $saveLinks($id), 404);
$Settings->cooperations = true;
$_POST = ['infrastructures' => []]; $saveLinks($id);
check(Cooperations::find($osiris, $id)['infrastructures'] === ['INF-B'], 'Removing visible links does not remove inaccessible existing links.');
$Settings->permissions[] = 'infrastructures.connect';
$_POST = ['infrastructures' => ['INF-A', 'INF-B']]; $saveLinks($id);
check(Cooperations::find($osiris, $id)['infrastructures'] === ['INF-A', 'INF-B'], 'Infrastructure connect rights allow both resources to be selected.');

// Render the real detail and shared connection component.
$Settings->permissions = ['cooperations.view', 'cooperations.edit'];
$cooperation = Cooperations::find($osiris, $id);
$view = preg_replace('/^require_once .*;\R/m', '', file_get_contents(BASEPATH . '/pages/cooperations/view.php'));
ob_start(); eval('?>' . $view); $html = ob_get_clean();
check(str_contains($html, '/infrastructures/view/' . $ownId) && str_contains($html, 'Accessible lab') && !str_contains($html, 'Confidential lab'), 'The detail page links readable resources without leaking hidden names.');
check(str_contains($html, '/crud/cooperations/update-resources/' . $id) && str_contains($html, 'name="infrastructures[0]"'), 'The existing infrastructure connection component posts to the cooperation endpoint.');
$Settings->permissions = ['cooperations.view'];
ob_start(); eval('?>' . $view); $html = ob_get_clean();
check(str_contains($html, 'Accessible lab') && !str_contains($html, 'connectInfrastructuresModal'), 'View-only users can read allowed links but cannot change them.');
$Settings->infrastructures = false;
ob_start(); eval('?>' . $view); $html = ob_get_clean();
check(!str_contains($html, 'Accessible lab') && !str_contains($html, 'id="infrastructures"'), 'Disabling the infrastructure module hides its section and editor.');
$Settings->infrastructures = true;
$Settings->permissions = ['cooperations.view', 'cooperations.edit', 'infrastructures.view', 'infrastructures.connect'];
$_POST = []; $saveLinks($id);
check(Cooperations::find($osiris, $id)['infrastructures'] === [], 'Removing every selection clears all visible links.');
aborts(fn() => $saveLinks(str_repeat('f', 24)), 404);
// Deleting a resource removes its references while preserving the cooperation and other links.
class InfrastructureReferenceCollection extends CooperationCollection
{
    public function updateMany(array $filter, array $update): void
    {
        foreach ($this->documents as &$document) {
            foreach ($update['$pull'] as $field => $value) {
                if (!in_array($filter[$field], $document[$field] ?? [], true)) continue;
                $document[$field] = array_values(array_filter($document[$field], fn($id) => $id !== $value));
            }
        }
        unset($document);
    }
}
$references = new InfrastructureReferenceCollection();
$references->documents = $osiris->cooperations->documents;
$osiris->cooperations = $references;
$osiris->activities = new InfrastructureReferenceCollection();
$_POST = ['infrastructures' => ['INF-A', 'INF-B']]; $saveLinks($id);
$Settings->permissions[] = 'infrastructures.delete';
loadIsolated('routes/infrastructures.php');
Route::$routes['POST /crud/infrastructures/delete/([A-Za-z0-9]*)'][0]((string) $ownId);
check(Cooperations::find($osiris, $id)['infrastructures'] === ['INF-B'] && $osiris->infrastructures->findOne(['_id' => $ownId]) === null, 'Infrastructure deletion removes only the deleted resource reference, leaving the cooperation intact.');
// Both activity connection endpoints enforce the identical source-selection rule.
loadIsolated('routes/activities.php');
$activityId = new MongoDB\BSON\ObjectId();
$osiris->activities->insertOne(['_id' => $activityId, 'created_by' => 'reviewer', 'infrastructures' => []]);
foreach (['POST /crud/activities/connections/(.*)', 'POST /crud/activities/update-infrastructure-data/(.*)'] as $route) {
    foreach ([[], ['infrastructures.view'], ['infrastructures.connect'], ['infrastructures.edit']] as $permissions) {
        $osiris->activities->updateOne(['_id' => $activityId], ['$set' => ['infrastructures' => []]]);
        $Settings->permissions = $permissions;
        $_POST = ['infrastructures' => ['INF-B']];
        if (array_intersect($permissions, ['infrastructures.connect', 'infrastructures.edit'])) {
            Route::$routes[$route][0]((string) $activityId);
            check($osiris->activities->findOne(['_id' => $activityId])['infrastructures'] === ['INF-B'], 'Activity connections accept connect and edit permissions.');
        } else {
            aborts(fn() => Route::$routes[$route][0]((string) $activityId), 400);
            check($osiris->activities->findOne(['_id' => $activityId])['infrastructures'] === [], 'Rejected infrastructure assignments do not modify activities.');
        }
    }
    $Settings->permissions = ['infrastructures.connect'];
    $osiris->activities->updateOne(['_id' => $activityId], ['$set' => ['created_by' => 'someone-else']]);
    aborts(fn() => Route::$routes[$route][0]((string) $activityId), 403);
    $osiris->activities->updateOne(['_id' => $activityId], ['$set' => ['created_by' => 'reviewer']]);
    $Settings->infrastructures = false;
    aborts(fn() => Route::$routes[$route][0]((string) $activityId), 404);
    $Settings->infrastructures = true;
}
ob_end_clean(); echo $baselineOutput; echo 'Cooperation infrastructure checks passed (' . ($checks - $baselineChecks) . " checks).\n";
